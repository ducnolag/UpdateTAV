<?php
namespace App\Services;

use App\Core\Session;
use App\Core\ValidationException;
use App\Models\Address;
use App\Models\CartLine;
use App\Models\Order;
use App\Models\PriceBreakdown;
use App\Repositories\AddressRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PricingRepository;
use App\Repositories\UserRepository;

/**
 * Bước thanh toán: dựng dữ liệu trang, áp mã giảm giá cho bản xem trước và tạo đơn hàng.
 * Request chỉ mang lựa chọn của khách (cách nhận hàng, địa chỉ, phương thức thanh toán, ghi chú);
 * mọi con số tiền do PricingService tính lại từ CSDL ngay lúc đặt.
 */
class CheckoutService
{
    private const SESSION_COUPON  = 'checkout_coupon';      // mã khách đã áp ở trang thanh toán, kiểm tra lại khi đặt
    private const CHANNEL_CODE    = 'web';
    private const MAX_NOTE_LENGTH = 500;

    private OrderRepository $orders;
    private PricingRepository $pricingRepo;
    private AddressRepository $addresses;
    private UserRepository $users;
    private PricingService $pricing;
    private PaymentService $payments;
    private ?Mailer $mailer;

    public function __construct(
        ?OrderRepository $orders = null,
        ?PricingRepository $pricingRepo = null,
        ?AddressRepository $addresses = null,
        ?UserRepository $users = null,
        ?PricingService $pricing = null,
        ?PaymentService $payments = null,
        ?Mailer $mailer = null
    ) {
        $this->orders      = $orders ?? new OrderRepository();
        $this->pricingRepo = $pricingRepo ?? new PricingRepository();
        $this->addresses   = $addresses ?? new AddressRepository();
        $this->users       = $users ?? new UserRepository();
        $this->pricing     = $pricing ?? new PricingService($this->pricingRepo);
        $this->payments    = $payments ?? new PaymentService(null, $this->orders);
        $this->mailer      = $mailer;
    }

    // ------------------------------------------------------------------
    // Giờ nhận đơn
    // ------------------------------------------------------------------

    /** Tiệm có đang nhận đơn online không (giờ đóng nhỏ hơn giờ mở nghĩa là mở qua nửa đêm). */
    public function isOpen(?\DateTimeImmutable $now = null): bool
    {
        $open  = Settings::get('open_time');
        $close = Settings::get('close_time');
        $valid = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (!preg_match($valid, $open) || !preg_match($valid, $close) || $open === $close) {
            return true;        // cấu hình trống hoặc sai dạng: không chặn khách
        }
        $time = ($now ?? new \DateTimeImmutable())->format('H:i');
        if ($open < $close) {
            return $time >= $open && $time < $close;
        }
        return $time >= $open || $time < $close;
    }

    /** Kênh bán "web" đang bật trong phần cấu hình (chủ tiệm tắt kênh này để tạm ngừng nhận đơn online). */
    public function webChannelActive(): bool
    {
        $channel = $this->orders->channelByCode(self::CHANNEL_CODE);
        return $channel !== null && $channel->isActive;
    }

    public function channelClosedMessage(): string
    {
        return 'Tiệm đang tạm ngừng nhận đơn trên website. Bạn vui lòng gọi ' . Settings::get('store_phone')
            . ' để đặt món hoặc quay lại sau nhé.';
    }

    public function closedMessage(): string
    {
        $open  = Settings::get('open_time');
        $close = Settings::get('close_time');
        return 'Tiệm nhận đơn online từ ' . $open . ' đến ' . $close . ($close < $open ? ' hôm sau' : '')
            . '. Hiện đang ngoài giờ nhận đơn, bạn vui lòng quay lại sau nhé.';
    }

    // ------------------------------------------------------------------
    // Trang thanh toán và bản xem trước
    // ------------------------------------------------------------------

    /**
     * Mọi dữ liệu của trang thanh toán.
     *
     * @param array $input lựa chọn hiện tại của khách (fulfillment, address_id, zone_id); để trống thì dùng mặc định
     */
    public function page(int $userId, array $input): array
    {
        $preview = $this->preview($userId, $input, true);
        $cart    = new CartService();
        $lines   = $cart->linesForCheckout();
        // Kênh web bị tắt thì trang hiện cùng ô cảnh báo "chưa đặt được" như khi ngoài giờ, với lý do riêng
        $channelOn = $this->webChannelActive();

        return $preview + [
            'lines'       => array_values(array_filter($lines, static function (CartLine $l): bool { return $l->available; })),
            'unavailable' => array_values(array_filter($lines, static function (CartLine $l): bool { return !$l->available; })),
            'partial'     => $cart->isPartialCheckout(),      // đang đặt một phần giỏ (TH2)
            'zones'       => $this->pricingRepo->activeZones(),
            'addresses'   => $this->addresses->ofUser($userId),
            'user'        => $this->users->findById($userId),
            'isOpen'      => $channelOn && $this->isOpen(),
            'closedText'  => $channelOn ? $this->closedMessage() : $this->channelClosedMessage(),
            'methods'     => $this->payments->availableMethods(),
            'store'       => ['address' => Settings::get('store_address'), 'phone' => Settings::get('store_phone')],
        ];
    }

    /**
     * Tính thử đơn hàng theo lựa chọn hiện tại (không ghi gì vào CSDL).
     *
     * @return array{quote: PriceBreakdown, selection: array{fulfillment: string, address_id: int, zone_id: ?int}}
     */
    public function preview(int $userId, array $input, bool $useDefaultAddress = false): array
    {
        $selection = $this->selection($userId, $input, $useDefaultAddress);
        $quote     = $this->pricing->quote(
            (new CartService())->linesForCheckout(),
            $userId,
            $selection['fulfillment'],
            $selection['zone_id'],
            $this->appliedCouponCode()
        );
        return ['quote' => $quote, 'selection' => $selection];
    }

    public function appliedCouponCode(): ?string
    {
        $code = Session::get(self::SESSION_COUPON);
        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * Áp một mã cho bản xem trước. Mã chỉ được nhớ trong session khi đang hợp lệ với giỏ hiện tại;
     * lúc đặt hàng mã được kiểm tra lại từ đầu.
     *
     * @throws ValidationException kèm lý do mã không dùng được
     */
    public function applyCoupon(int $userId, string $code, array $input): void
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            throw new ValidationException('Vui lòng nhập mã giảm giá.');
        }
        $selection = $this->selection($userId, $input, true);
        $quote     = $this->pricing->quote((new CartService())->linesForCheckout(), $userId, $selection['fulfillment'], $selection['zone_id'], $code);
        if ($quote->couponError !== null) {
            throw new ValidationException($quote->couponError);
        }
        Session::set(self::SESSION_COUPON, $code);
    }

    public function removeCoupon(): void
    {
        Session::forget(self::SESSION_COUPON);
    }

    /**
     * Cách nhận hàng và khu vực đang chọn, đã đối chiếu với CSDL.
     *
     * @return array{fulfillment: string, address_id: int, zone_id: ?int}
     */
    private function selection(int $userId, array $input, bool $useDefaultAddress): array
    {
        $fulfillment = ($input['fulfillment'] ?? 'delivery') === 'pickup' ? 'pickup' : 'delivery';
        $addressId   = $this->intValue($input['address_id'] ?? null);
        $zoneId      = null;

        if ($fulfillment === 'delivery') {
            if ($addressId > 0) {
                $address   = $this->addresses->findOfUser($addressId, $userId);
                $addressId = $address && $address->zoneActive ? $address->id : 0;
                $zoneId    = $addressId ? $address->zoneId : null;
            } elseif ($useDefaultAddress && !array_key_exists('address_id', $input)) {
                // Lần đầu mở trang: chọn sẵn địa chỉ mặc định (danh sách đã xếp địa chỉ mặc định lên đầu)
                foreach ($this->addresses->ofUser($userId) as $address) {
                    if ($address->zoneActive) {
                        $addressId = $address->id;
                        $zoneId    = $address->zoneId;
                        break;
                    }
                }
            }
            if ($addressId === 0) {
                $candidate = $this->intValue($input['zone_id'] ?? null);
                $zoneId    = $candidate > 0 && $this->pricingRepo->findActiveZone($candidate) ? $candidate : null;
            }
        } else {
            $addressId = 0;
        }
        return ['fulfillment' => $fulfillment, 'address_id' => $addressId, 'zone_id' => $zoneId];
    }

    // ------------------------------------------------------------------
    // Đặt hàng
    // ------------------------------------------------------------------

    /**
     * Tạo đơn từ giỏ hàng hiện tại trong MỘT giao dịch: đọc lại giỏ, tính lại tiền, ghi đơn + món + lịch sử,
     * giữ lượt dùng mã, tạo yêu cầu chuyển khoản (nếu chọn), rồi xoá giỏ. Lỗi ở bước nào thì không có gì được ghi.
     *
     * @param array $input fulfillment, address_id | (receiver_name, phone, address_line, zone_id, save_address), note, payment_method
     * @throws ValidationException với thông báo hiển thị cho khách
     */
    public function placeOrder(int $userId, array $input): Order
    {
        if (!$this->webChannelActive()) {
            throw new ValidationException($this->channelClosedMessage());
        }
        if (!$this->isOpen()) {
            throw new ValidationException($this->closedMessage());
        }

        $fulfillment = (string) ($input['fulfillment'] ?? '');
        if (!in_array($fulfillment, ['delivery', 'pickup'], true)) {
            throw new ValidationException('Vui lòng chọn cách nhận hàng.');
        }
        $method = (string) ($input['payment_method'] ?? '');
        if (!isset($this->payments->availableMethods()[$method])) {
            throw new ValidationException('Vui lòng chọn phương thức thanh toán.');
        }
        $note = $this->cleanText($input['note'] ?? null, 'Ghi chú');
        if ($note !== null && mb_strlen($note) > self::MAX_NOTE_LENGTH) {
            throw new ValidationException('Ghi chú cho đơn hàng tối đa ' . self::MAX_NOTE_LENGTH . ' ký tự.');
        }
        $couponCode = $this->appliedCouponCode();

        try {
            $orderId = $this->createOrder($userId, $input, $fulfillment, $method, $note, $couponCode);
        } catch (\PDOException $e) {
            if (!$this->orders->isLockConflict($e)) {
                throw $e;
            }
            // CSDL huỷ giao dịch do tranh chấp khoá với một thao tác khác: chưa có gì được ghi, khách chỉ cần bấm lại
            throw new ValidationException('Hệ thống đang bận xử lý một yêu cầu khác. Vui lòng bấm đặt hàng lại.');
        }

        $this->removeCoupon();
        return $this->orders->findById($orderId);
    }

    /** Phần ghi CSDL của placeOrder(); trả về id đơn vừa tạo. */
    private function createOrder(int $userId, array $input, string $fulfillment, string $method, ?string $note, ?string $couponCode): int
    {
        return $this->orders->transaction(function () use ($userId, $input, $fulfillment, $method, $note, $couponCode): int {
            // Hai lần bấm "Đặt hàng" liên tiếp phải chạy lần lượt: lần sau sẽ thấy giỏ đã trống
            $this->orders->lockUser($userId);

            // Chỉ các món khách đã chọn ở trang giỏ (TH2), hoặc cả giỏ nếu khách không chọn riêng (TH1)
            $cart  = new CartService();
            $lines = $cart->linesForCheckout();
            if (!$lines) {
                throw new ValidationException('Giỏ hàng đang trống nên chưa thể đặt hàng.');
            }
            foreach ($lines as $line) {
                if (!$line->available) {
                    throw new ValidationException(
                        'Món "' . $line->name . '" trong giỏ hiện không đặt được. Vui lòng xoá món này khỏi giỏ hàng rồi đặt lại.'
                    );
                }
            }

            $receiver = $this->receiver($userId, $fulfillment, $input);
            $quote    = $this->pricing->quote($lines, $userId, $fulfillment, $receiver['zone_id'], $couponCode);
            if ($couponCode !== null && $quote->couponError !== null) {
                // Không âm thầm bỏ mã: khách phải biết vì sao tổng tiền khác với lúc xem
                throw new ValidationException($quote->couponError . ' Hãy gỡ mã rồi đặt lại.');
            }
            if ($fulfillment === 'delivery' && $quote->zone === null) {
                throw new ValidationException('Tiệm chưa giao hàng tới khu vực này. Vui lòng chọn khu vực khác hoặc đến lấy tại tiệm.');
            }

            // Giữ lượt dùng mã TRƯỚC khi ghi đơn: câu UPDATE khoá dòng mã ngay, nên hai khách tranh lượt cuối
            // sẽ chờ nhau lần lượt (ghi đơn trước sẽ khiến cả hai cùng giữ khoá đọc của dòng mã rồi kẹt chéo nhau).
            if ($quote->coupon !== null && !$this->pricingRepo->reserveCoupon($quote->coupon->id)) {
                throw new ValidationException('Mã ' . $quote->coupon->code . ' vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại.');
            }

            $now     = date('Y-m-d H:i:s');
            $total   = $quote->total();
            $orderId = null;
            $code    = '';
            $channel = $this->orders->channelIdByCode(self::CHANNEL_CODE);
            if ($channel === null) {
                throw new \RuntimeException('Thiếu kênh bán "' . self::CHANNEL_CODE . '" trong bảng sales_channels.');
            }
            if (!$this->webChannelActive()) {
                // Chủ tiệm vừa tắt kênh trong lúc khách đang bấm đặt
                throw new ValidationException($this->channelClosedMessage());
            }
            for ($try = 0; $orderId === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã đơn hàng duy nhất.');
                }
                $code    = OrderService::newCode();
                $orderId = $this->orders->insert([
                    'code'               => $code,
                    'channel_id'         => $channel,
                    'user_id'            => $userId,
                    'fulfillment'        => $fulfillment,
                    'receiver_name'      => $receiver['receiver_name'],
                    'phone'              => $receiver['phone'],
                    'address'            => $receiver['address'],
                    'zone_id'            => $receiver['zone_id'],
                    'note'               => $note,
                    'subtotal'           => $quote->subtotal,
                    'promotion_discount' => $quote->promotionDiscount(),
                    'coupon_discount'    => $quote->couponDiscount,
                    'shipping_fee'       => $quote->shippingFee,
                    'shipping_discount'  => $quote->shippingDiscount,
                    'total'              => $total,
                    'coupon_id'          => $quote->coupon ? $quote->coupon->id : null,
                    'payment_method'     => $method,
                    'payment_status'     => 'unpaid',
                    'status'             => 'pending',
                    'created_at'         => $now,
                ]);
            }

            foreach ($lines as $line) {
                // Chép tên, lựa chọn và giá vào đơn để đơn cũ không đổi khi sản phẩm bị sửa;
                // id các lựa chọn và ghi chú lưu riêng để đặt lại được đúng món
                $this->orders->insertItem(
                    $orderId,
                    $line->productId,
                    $line->name,
                    $line->optionsText(),
                    $line->unitPrice,
                    $line->quantity,
                    $line->lineTotal(),
                    $line->choiceIds,
                    $line->note
                );
            }
            $this->orders->addHistory($orderId, 'pending', $userId, 'Khách đặt hàng trên website', $now);

            if ($quote->coupon !== null) {
                $coupon = $quote->coupon;
                if ($coupon->pointsCost !== null && !$this->pricingRepo->markWalletCouponUsed($userId, $coupon->id, $orderId)) {
                    throw new ValidationException('Mã ' . $coupon->code . ' trong ví của bạn đã được dùng. Hãy gỡ mã rồi đặt lại.');
                }
                $this->pricingRepo->addCouponUsage($coupon->id, $userId, $orderId, $now);
            }

            // Đa hình: mỗi phương thức tự biết cần làm gì sau khi tạo đơn
            // (COD: không làm gì; chuyển khoản QR / VNPAY: tạo yêu cầu thanh toán có hạn)
            $this->payments->methods()->get($method)->onOrderCreated($orderId, $code, $total, $now);

            if ($receiver['save'] !== null) {
                $s = $receiver['save'];
                if (!$this->addresses->exists($userId, $s['receiver_name'], $s['phone'], $s['address_line'], $s['zone_id'])) {
                    $isFirst = $this->addresses->countOfUser($userId) === 0;
                    $this->addresses->create($userId, $s['receiver_name'], $s['phone'], $s['address_line'], $s['zone_id'], $isFirst);
                }
            }

            // TH1: xoá giỏ + chi tiết giỏ + cookie mã giỏ; TH2: chỉ xoá chi tiết giỏ của các món vừa đặt
            $cart->removeOrderedLines($lines);
            return $orderId;
        });
    }

    /**
     * Thông tin người nhận từ địa chỉ đã lưu hoặc từ form.
     *
     * @return array{receiver_name: string, phone: string, address: ?string, zone_id: ?int, save: ?array}
     */
    private function receiver(int $userId, string $fulfillment, array $input): array
    {
        $addressId = $this->intValue($input['address_id'] ?? null);
        if ($fulfillment === 'delivery' && $addressId > 0) {
            $address = $this->addresses->findOfUser($addressId, $userId);
            if ($address === null) {
                throw new ValidationException('Địa chỉ đã chọn không còn trong sổ địa chỉ của bạn. Vui lòng chọn lại.');
            }
            return $this->fromSavedAddress($address);
        }

        $name = (string) $this->cleanText($input['receiver_name'] ?? null, 'Tên người nhận');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw new ValidationException('Vui lòng nhập tên người nhận (2 - 100 ký tự).');
        }
        $phone = trim((string) (is_string($input['phone'] ?? null) ? $input['phone'] : ''));
        if (!preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.');
        }
        if ($fulfillment === 'pickup') {
            return ['receiver_name' => $name, 'phone' => $phone, 'address' => null, 'zone_id' => null, 'save' => null];
        }

        $line = (string) $this->cleanText($input['address_line'] ?? null, 'Địa chỉ');
        if (mb_strlen($line) < 5 || mb_strlen($line) > 255) {
            throw new ValidationException('Vui lòng nhập địa chỉ nhận hàng (số nhà, ngõ, tên đường...).');
        }
        $zoneId = $this->intValue($input['zone_id'] ?? null);
        if ($zoneId < 1 || $this->pricingRepo->findActiveZone($zoneId) === null) {
            throw new ValidationException('Vui lòng chọn khu vực giao hàng. Tiệm chỉ giao trong các khu vực có trong danh sách.');
        }
        $data = ['receiver_name' => $name, 'phone' => $phone, 'address_line' => $line, 'zone_id' => $zoneId];
        return [
            'receiver_name' => $name,
            'phone'         => $phone,
            'address'       => $line,
            'zone_id'       => $zoneId,
            'save'          => !empty($input['save_address']) ? $data : null,
        ];
    }

    private function fromSavedAddress(Address $address): array
    {
        if (!$address->zoneActive) {
            throw new ValidationException('Tiệm đã ngừng giao tới khu vực của địa chỉ này. Vui lòng chọn địa chỉ khác.');
        }
        return [
            'receiver_name' => $address->receiverName,
            'phone'         => $address->phone,
            'address'       => $address->addressLine,
            'zone_id'       => $address->zoneId,
            'save'          => null,
        ];
    }

    // ------------------------------------------------------------------
    // Email xác nhận
    // ------------------------------------------------------------------

    /** Gửi thư xác nhận đơn. Thư lỗi chỉ ghi nhật ký - đơn đã đặt xong không được hỏng vì email. */
    public function sendConfirmation(Order $order): void
    {
        try {
            $user = $order->userId !== null ? $this->users->findById($order->userId) : null;
            if ($user === null) {
                return;
            }
            $mailer = $this->mailer ?? new Mailer();
            $mailer->sendOrderConfirmation($user->email, $order, $this->orders->itemsOf($order->id));
        } catch (\Throwable $e) {
            error_log('[don-hang] Không gửi được email xác nhận đơn ' . $order->code . ': ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------
    // Dùng chung
    // ------------------------------------------------------------------

    private function intValue($value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);
        return $int === false || $int === null ? 0 : $int;
    }

    /** Một dòng chữ người dùng nhập: bỏ ký tự điều khiển và khoảng trắng thừa; rỗng thì trả về null. */
    private function cleanText($value, string $fieldName): ?string
    {
        $text = is_string($value) ? $value : '';
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new ValidationException($fieldName . ' chứa ký tự không hợp lệ.');
        }
        $text = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text));
        return $text === '' ? null : $text;
    }
}
