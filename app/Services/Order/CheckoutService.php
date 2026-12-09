<?php
namespace App\Services\Order;


use App\Services\Promotion\FlashSaleService;
use App\Services\Promotion\PricingService;
use App\Services\Shared\Mailer;
use App\Services\System\Settings;
use App\Services\Account\AddressService;
use App\Core\Events;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\Address;
use App\Models\CartLine;
use App\Models\Order;
use App\Models\PriceBreakdown;
use App\Repositories\Account\AddressRepository;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PortionRepository;
use App\Repositories\Promotion\PricingRepository;
use App\Repositories\Account\UserRepository;

/**
 * Bước thanh toán (UC-2.3, UC-2.4, UC-2.6): dựng dữ liệu trang, áp mã giảm giá cho bản xem trước và tạo đơn hàng.
 * Request chỉ mang lựa chọn của khách (cách nhận hàng, địa chỉ, phương thức thanh toán, ghi chú);
 * mọi con số tiền do PricingService tính lại từ CSDL ngay lúc đặt.
 *
 * Hai chế độ: đặt cả giỏ (mặc định, $partial = false) và đặt một phần giỏ (UC-2.4, $partial = true: chỉ các dòng khách đã
 * tích ở trang giỏ hàng, danh sách nhớ trong phiên làm việc).
 */
class CheckoutService
{
    private const SESSION_COUPON   = 'checkout_coupon';          // mã khách đã áp ở trang thanh toán, kiểm tra lại khi đặt
    private const SESSION_SELECTED = 'checkout_selected_lines';  // UC-2.4: khoá các dòng giỏ khách đã tích để đặt một phần
    private const SESSION_DINE_IN  = 'checkout_dine_in';         // khách vào từ mã QR ở quầy / bàn: ['table' => ?string]
    private const SESSION_FLASH    = 'checkout_flash_seen';      // UC-6.4: món khách đã thấy giá flash ở trang thanh toán [id món => id món của đợt]
    private const CHANNEL_CODE     = 'web';

    /** Cách nhận hàng của đơn website (cột orders.fulfillment). */
    public const FULFILLMENTS = ['delivery', 'pickup', 'dine_in'];

    private const TABLE_MAX_LENGTH = 20;

    private OrderRepository $orders;
    private PricingRepository $pricingRepo;
    private AddressRepository $addresses;
    private UserRepository $users;
    private PricingService $pricing;
    private PaymentService $payments;
    private PortionRepository $portions;
    private FlashSaleService $flash;
    private ?Mailer $mailer;

    public function __construct(
        ?OrderRepository $orders = null,
        ?PricingRepository $pricingRepo = null,
        ?AddressRepository $addresses = null,
        ?UserRepository $users = null,
        ?PricingService $pricing = null,
        ?PaymentService $payments = null,
        ?Mailer $mailer = null,
        ?PortionRepository $portions = null,
        ?FlashSaleService $flash = null
    ) {
        $this->orders      = $orders ?? new OrderRepository();
        $this->pricingRepo = $pricingRepo ?? new PricingRepository();
        $this->addresses   = $addresses ?? new AddressRepository();
        $this->users       = $users ?? new UserRepository();
        $this->pricing     = $pricing ?? new PricingService($this->pricingRepo);
        $this->payments    = $payments ?? new PaymentService(null, $this->orders);
        $this->mailer      = $mailer;
        $this->portions    = $portions ?? new PortionRepository();
        $this->flash       = $flash ?? new FlashSaleService();
    }

    // ------------------------------------------------------------------
    // Giờ nhận đơn, kênh web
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

    /**
     * Lý do hiện chưa đặt hàng được trên website, để giỏ hàng và giỏ trượt khoá nút "Thanh toán" (máy chủ vẫn chặn lại
     * ở /thanh-toan và lúc đặt). Kênh web bị tắt được xét trước giờ nhận đơn. Kết quả giữ lại trong request.
     *
     * @return array{reason: string, note: string}|null reason: 'channel_off' | 'closed'; note: dòng chữ hiện dưới nút khoá
     */
    public static function orderingBlock(): ?array
    {
        static $checked = false, $block = null;
        if ($checked) {
            return $block;
        }
        $checked = true;
        try {
            $channel = (new OrderRepository())->channelByCode(self::CHANNEL_CODE);
            if ($channel === null || !$channel->isActive) {
                return $block = ['reason' => 'channel_off', 'note' => 'Tiệm đang tạm ngừng nhận đơn trên website.'];
            }
        } catch (\Throwable $e) {
            // CSDL lỗi thì trang vẫn phải hiện được; việc chặn đặt hàng do /thanh-toan lo
        }
        $shop = shop_info();
        if (!$shop['isOpen']) {
            return $block = ['reason' => 'closed', 'note' => 'Ngoài giờ nhận đơn, mở lại lúc ' . $shop['open'] . '.'];
        }
        return $block;
    }

    // ------------------------------------------------------------------
    // Vào từ mã QR gọi món tại quán (UC-2.3 bước 4)
    // ------------------------------------------------------------------

    /**
     * Ghi nhớ trong phiên rằng khách vào từ mã QR ở quầy / bàn (đường dẫn thực đơn có ?nhan=tai-quan, kèm &ban=<số bàn> nếu
     * mã QR in riêng cho từng bàn): trang thanh toán sẽ chọn sẵn "Tại quán". Tham số khác thì không làm gì.
     */
    public static function rememberDineInEntry(array $query): void
    {
        if (($query['nhan'] ?? null) !== 'tai-quan') {
            return;
        }
        $table = isset($query['ban']) && is_string($query['ban']) ? self::cleanTableNumber($query['ban']) : null;
        Session::set(self::SESSION_DINE_IN, ['table' => $table]);
    }

    /** @return array{table: ?string}|null khách của phiên này vào từ mã QR tại quán (null: không) */
    public static function dineInEntry(): ?array
    {
        $entry = Session::get(self::SESSION_DINE_IN);
        return is_array($entry) ? ['table' => isset($entry['table']) && is_string($entry['table']) ? $entry['table'] : null] : null;
    }

    /** Số bàn khách nhập: bỏ ký tự điều khiển, cắt vừa cột; rỗng thì null. */
    private static function cleanTableNumber(string $value): ?string
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            return null;
        }
        $value = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value));
        return $value === '' ? null : mb_substr($value, 0, self::TABLE_MAX_LENGTH);
    }

    // ------------------------------------------------------------------
    // Đặt một phần giỏ (UC-2.4): danh sách dòng đã chọn, nhớ trong phiên
    // ------------------------------------------------------------------

    /**
     * Ghi nhớ các dòng khách đã tích ở trang giỏ hàng.
     *
     * @param array $lineKeys khoá dòng ("<id món>:<id lựa chọn>") gửi từ form
     * @return bool true: đặt một phần giỏ; false: khách tích hết mọi dòng nên chuyển sang đặt cả giỏ (D-77)
     * @throws ValidationException khi không có dòng nào được chọn
     */
    public function selectLines(array $lineKeys): bool
    {
        $inCart = [];
        foreach ((new CartService())->lines() as $line) {
            $inCart[$line->key] = true;
        }
        $chosen = [];
        foreach ($lineKeys as $key) {
            if (is_string($key) && isset($inCart[$key])) {
                $chosen[$key] = true;
            }
        }
        if (!$chosen) {
            throw new ValidationException('Vui lòng chọn ít nhất một món để thanh toán.');
        }
        if (count($chosen) === count($inCart)) {
            $this->forgetSelectedLines();
            return false;
        }
        Session::set(self::SESSION_SELECTED, array_keys($chosen));
        return true;
    }

    /** @return string[] khoá các dòng đang được nhớ để đặt một phần (rỗng: chưa chọn) */
    public function selectedLineKeys(): array
    {
        $keys = Session::get(self::SESSION_SELECTED);
        return is_array($keys) ? array_values(array_filter($keys, 'is_string')) : [];
    }

    public function forgetSelectedLines(): void
    {
        Session::forget(self::SESSION_SELECTED);
    }

    /**
     * Các dòng giỏ của lần đặt này.
     *
     * @return array{lines: CartLine[], missing: bool, rest: int} lines: dòng sẽ đặt (kể cả dòng không còn đặt được);
     *         missing: đặt một phần mà có dòng đã chọn không còn trong giỏ (D-81); rest: số dòng ở lại giỏ
     */
    private function checkoutLines(CartService $cart, bool $partial): array
    {
        $all = $cart->lines();
        if (!$partial) {
            return ['lines' => $all, 'missing' => false, 'rest' => 0];
        }
        $keys  = $this->selectedLineKeys();
        $lines = array_values(array_filter($all, static function (CartLine $line) use ($keys): bool {
            return in_array($line->key, $keys, true);
        }));
        return ['lines' => $lines, 'missing' => !$keys || count($lines) < count($keys), 'rest' => count($all) - count($lines)];
    }

    // ------------------------------------------------------------------
    // Trang thanh toán và bản xem trước
    // ------------------------------------------------------------------

    /**
     * Mọi dữ liệu của trang thanh toán.
     *
     * @param array $input   lựa chọn hiện tại của khách (fulfillment, address_id, zone_id); để trống thì dùng mặc định
     * @param bool  $partial đang đặt một phần giỏ (UC-2.4)
     */
    public function page(int $userId, array $input, bool $partial = false): array
    {
        $cart      = new CartService();
        $picked    = $this->checkoutLines($cart, $partial);
        $selection = $this->selection($userId, $input, true);
        $quote     = $this->pricing->quote(
            $picked['lines'], $userId, $selection['fulfillment'], $selection['zone_id'], $this->appliedCouponCode()
        );
        $this->rememberFlashSeen($picked['lines']);
        // Kênh web bị tắt thì trang hiện cùng ô cảnh báo "chưa đặt được" như khi ngoài giờ, với lý do riêng
        $channelOn = $this->webChannelActive();
        $dineIn    = self::dineInEntry();

        return [
            'quote'            => $quote,
            'selection'        => $selection,
            'lines'            => array_values(array_filter($picked['lines'], static function (CartLine $l): bool { return $l->available; })),
            'unavailable'      => array_values(array_filter($picked['lines'], static function (CartLine $l): bool { return !$l->available; })),
            'partial'          => $partial,
            'selectionMissing' => $picked['missing'],
            'restCount'        => $picked['rest'],
            'zones'            => $this->pricingRepo->activeZones(),
            'addresses'        => $this->addresses->ofUser($userId),
            'user'             => $this->users->findById($userId),
            'isOpen'           => $channelOn && $this->isOpen(),
            'channelOn'        => $channelOn,
            'closedText'       => $channelOn ? $this->closedMessage() : $this->channelClosedMessage(),
            'methods'          => $this->methodsFor($userId),
            'codBlock'         => $this->codBlockMessage($userId),
            'tableNumber'      => $dineIn['table'] ?? null,
            'store'            => ['address' => Settings::get('store_address'), 'phone' => Settings::get('store_phone')],
        ];
    }

    /**
     * Tính thử đơn hàng theo lựa chọn hiện tại (không ghi gì vào CSDL).
     *
     * @return array{quote: PriceBreakdown, selection: array}
     */
    public function preview(int $userId, array $input, bool $useDefaultAddress = false, bool $partial = false): array
    {
        $selection = $this->selection($userId, $input, $useDefaultAddress);
        $picked    = $this->checkoutLines(new CartService(), $partial);
        $quote     = $this->pricing->quote(
            $picked['lines'],
            $userId,
            $selection['fulfillment'],
            $selection['zone_id'],
            $this->appliedCouponCode()
        );
        $this->rememberFlashSeen($picked['lines']);
        return ['quote' => $quote, 'selection' => $selection];
    }

    /**
     * UC-6.4: ghi nhớ món nào vừa được hiện giá flash ở trang thanh toán / bản tính thử. Lúc đặt, nếu món đó không còn giá
     * flash (vừa hết suất, đợt vừa kết thúc) thì báo cho khách chứ không tự tính giá thường.
     *
     * @param CartLine[] $lines
     */
    private function rememberFlashSeen(array $lines): void
    {
        $seen = $this->flash->flashProducts($lines);
        if ($seen) {
            Session::set(self::SESSION_FLASH, $seen);
        } else {
            Session::forget(self::SESSION_FLASH);
        }
    }

    /** @return array<int, int> id món => id món của đợt flash khách đã thấy ở lần xem trang thanh toán gần nhất */
    private function flashSeen(): array
    {
        $seen = Session::get(self::SESSION_FLASH);
        return is_array($seen) ? array_map('intval', $seen) : [];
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
    public function applyCoupon(int $userId, string $code, array $input, bool $partial = false): void
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            throw new ValidationException('Vui lòng nhập mã giảm giá.');
        }
        $selection = $this->selection($userId, $input, true);
        $picked    = $this->checkoutLines(new CartService(), $partial);
        $quote     = $this->pricing->quote($picked['lines'], $userId, $selection['fulfillment'], $selection['zone_id'], $code);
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
     * Chưa chọn cách nhận: khách vào từ mã QR tại quán thì "Tại quán", còn lại "Giao tận nơi" (UC-2.3 bước 3, 4).
     *
     * @return array{fulfillment: string, address_id: int, zone_id: ?int, zone_stopped: bool, block: ?string}
     *         zone_stopped: địa chỉ đã chọn thuộc khu vực tiệm ngừng giao (D-73); block: câu báo vì sao chưa đặt được với lựa chọn này
     */
    private function selection(int $userId, array $input, bool $useDefaultAddress): array
    {
        $fulfillment = $input['fulfillment'] ?? null;
        if (!is_string($fulfillment) || !in_array($fulfillment, self::FULFILLMENTS, true)) {
            $fulfillment = self::dineInEntry() !== null ? 'dine_in' : 'delivery';
        }
        $addressId   = $this->intValue($input['address_id'] ?? null);
        $zoneId      = null;
        $zoneStopped = false;

        if ($fulfillment === 'delivery') {
            if ($addressId > 0) {
                $address = $this->addresses->findOfUser($addressId, $userId);
                if ($address === null) {
                    $addressId = 0;
                } elseif ($address->zoneActive) {
                    $zoneId = $address->zoneId;
                } else {
                    $zoneStopped = true;        // giữ địa chỉ đang chọn để báo lý do và khoá nút đặt (D-73)
                }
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
        return [
            'fulfillment'  => $fulfillment,
            'address_id'   => $addressId,
            'zone_id'      => $zoneId,
            'zone_stopped' => $zoneStopped,
            'block'        => $zoneStopped ? self::zoneStoppedMessage() : null,
        ];
    }

    public static function zoneStoppedMessage(): string
    {
        return 'Tiệm đã ngừng giao tới khu vực của địa chỉ này. Bạn chọn địa chỉ khác, đến lấy tại tiệm hoặc dùng tại quán nhé.';
    }

    // ------------------------------------------------------------------
    // Phương thức thanh toán (UC-2.6, D-25)
    // ------------------------------------------------------------------

    /** Số lần bom hàng thì khách phải trả trước (tham số "cod_block_no_show_count", mặc định 2). */
    public static function codBlockThreshold(): int
    {
        return max(1, Settings::int('cod_block_no_show_count'));
    }

    /** Khách này đã bom hàng tới ngưỡng nên phải trả trước, không được chọn COD / trả tại quầy (D-25). */
    public function mustPrepay(int $userId): bool
    {
        return $this->orders->noShowCountOf($userId) >= self::codBlockThreshold();
    }

    /** Câu báo cho khách bị bắt trả trước; null nếu khách vẫn được chọn COD. */
    public function codBlockMessage(int $userId): ?string
    {
        if (!$this->mustPrepay($userId)) {
            return null;
        }
        $message = 'Tài khoản của bạn đã có ' . $this->orders->noShowCountOf($userId)
            . ' lần không nhận hàng nên đơn mới cần thanh toán trước, không chọn được trả tiền khi nhận hàng.';
        $prepaid = array_diff(array_keys($this->payments->availableMethods()), ['cod']);
        return $message . ($prepaid
            ? ' Bạn vui lòng chọn chuyển khoản hoặc thanh toán online.'
            : ' Hiện tiệm chưa bật hình thức trả trước nào, bạn vui lòng gọi ' . Settings::get('store_phone') . ' để đặt món.');
    }

    /**
     * Phương thức thanh toán khách này chọn được: mã => [title, description, counter_title, counter_description].
     * COD luôn có sẵn (đứng đầu, là lựa chọn mặc định) trừ khi khách phải trả trước (D-25). Với đơn đến lấy / tại quán,
     * COD hiện là "Trả tại quầy" (counter_title).
     */
    public function methodsFor(int $userId): array
    {
        $methods = $this->payments->availableMethods();
        if (isset($methods['cod'])) {
            if ($this->mustPrepay($userId)) {
                unset($methods['cod']);
            } else {
                $methods['cod'] += [
                    'counter_title'       => Order::COUNTER_PAYMENT_LABEL,
                    'counter_description' => 'Trả tiền tại quầy khi bạn nhận món',
                ];
            }
        }
        return $methods;
    }

    // ------------------------------------------------------------------
    // Đặt hàng
    // ------------------------------------------------------------------

    /**
     * Tạo đơn từ giỏ hàng hiện tại (hoặc từ các dòng đã chọn khi đặt một phần giỏ) trong MỘT giao dịch: đọc lại giỏ,
     * tính lại tiền, giữ lượt dùng mã, trừ số phần còn bán của món, giữ suất flash sale, ghi đơn + món + lịch sử, tạo yêu cầu chuyển khoản
     * (nếu chọn), rồi xoá đúng các dòng đã đặt khỏi giỏ. Lỗi ở bước nào thì không có gì được ghi, giỏ giữ nguyên.
     *
     * @param array $input   fulfillment, address_id | (receiver_name, phone, address_line, zone_id, save_address), table_number,
     *                       note, payment_method
     * @param bool  $partial đặt một phần giỏ (UC-2.4)
     * @throws CartSelectionException các dòng đã chọn không còn trong giỏ: khách phải về giỏ chọn lại (D-81)
     * @throws ValidationException    với thông báo hiển thị cho khách
     */
    public function placeOrder(int $userId, array $input, bool $partial = false): Order
    {
        // Kiểm tra lại lần cuối giờ nhận đơn và kênh web (D-73); khu vực giao được kiểm tra lại trong giao dịch
        if (!$this->webChannelActive()) {
            throw new ValidationException($this->channelClosedMessage());
        }
        if (!$this->isOpen()) {
            throw new ValidationException($this->closedMessage());
        }

        $fulfillment = (string) ($input['fulfillment'] ?? '');
        if (!in_array($fulfillment, self::FULFILLMENTS, true)) {
            throw new ValidationException('Vui lòng chọn cách nhận hàng.');
        }
        $method = is_string($input['payment_method'] ?? null) ? $input['payment_method'] : '';
        if (!isset($this->payments->availableMethods()[$method])) {
            throw new ValidationException('Vui lòng chọn phương thức thanh toán.');
        }
        $note = $this->cleanText($input['note'] ?? null, 'Ghi chú');
        // Giới hạn là tham số "order_note_max_length" (config/settings/nen.php), mặc định 500
        $maxNote = Settings::int('order_note_max_length');
        if ($note !== null && mb_strlen($note) > $maxNote) {
            throw new ValidationException('Ghi chú cho đơn hàng tối đa ' . $maxNote . ' ký tự.');
        }
        // Số bàn: tuỳ chọn, chỉ có nghĩa với đơn tại quán
        $table = null;
        if ($fulfillment === 'dine_in') {
            $table = $this->cleanText($input['table_number'] ?? null, 'Số bàn');
            if ($table !== null && mb_strlen($table) > self::TABLE_MAX_LENGTH) {
                throw new ValidationException('Số bàn tối đa ' . self::TABLE_MAX_LENGTH . ' ký tự.');
            }
        }
        $couponCode = $this->appliedCouponCode();

        try {
            $orderId = $this->createOrder($userId, $input, $fulfillment, $method, $note, $table, $couponCode, $partial);
        } catch (\PDOException $e) {
            if (!$this->orders->isLockConflict($e)) {
                throw $e;
            }
            // CSDL huỷ giao dịch do tranh chấp khoá với một thao tác khác: chưa có gì được ghi, khách chỉ cần bấm lại
            throw new ValidationException('Hệ thống đang bận xử lý một yêu cầu khác. Vui lòng bấm đặt hàng lại.');
        }

        $this->removeCoupon();
        Session::forget(self::SESSION_FLASH);
        if ($partial) {
            $this->forgetSelectedLines();
        }
        return $this->orders->findById($orderId);
    }

    /** Phần ghi CSDL của placeOrder(); trả về id đơn vừa tạo. */
    private function createOrder(
        int $userId, array $input, string $fulfillment, string $method, ?string $note, ?string $table, ?string $couponCode, bool $partial
    ): int {
        return $this->orders->transaction(function () use ($userId, $input, $fulfillment, $method, $note, $table, $couponCode, $partial): int {
            // Hai lần bấm "Đặt hàng" liên tiếp phải chạy lần lượt: lần sau sẽ thấy giỏ đã trống
            $this->orders->lockUser($userId);

            // Khách bom hàng tới ngưỡng thì phải trả trước (D-25); đọc sau khi đã khoá tài khoản
            if ($method === 'cod' && $this->mustPrepay($userId)) {
                throw new ValidationException((string) $this->codBlockMessage($userId));
            }

            $cart   = new CartService();
            $picked = $this->checkoutLines($cart, $partial);
            $lines  = $picked['lines'];
            if ($partial && $picked['missing']) {
                throw new CartSelectionException('Các món bạn đã chọn không còn trong giỏ hàng. Vui lòng chọn lại món muốn thanh toán.');
            }
            if (!$lines) {
                throw new ValidationException('Giỏ hàng đang trống nên chưa thể đặt hàng.');
            }
            foreach ($lines as $line) {
                if (!$line->available) {
                    throw new ValidationException($partial
                        ? 'Món "' . $line->name . '" hiện không đặt được. Vui lòng bỏ chọn món này.'
                        : 'Món "' . $line->name . '" trong giỏ hiện không đặt được. Vui lòng xoá món này khỏi giỏ hàng rồi đặt lại.');
                }
            }

            // UC-6.4: món khách đã thấy giá flash mà nay hết suất / hết giờ thì báo, không tự đổi sang giá thường
            $this->flash->assertStillFlash($lines, $this->flashSeen());

            $receiver = $this->receiver($userId, $fulfillment, $input);
            $quote    = $this->pricing->quote($lines, $userId, $fulfillment, $receiver['zone_id'], $couponCode);
            if ($couponCode !== null && $quote->couponError !== null) {
                // Không âm thầm bỏ mã: khách phải biết vì sao tổng tiền khác với lúc xem
                throw new ValidationException($quote->couponExhausted
                    ? 'Mã ' . $quote->couponCode . ' vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại.'
                    : $quote->couponError . ' Hãy gỡ mã rồi đặt lại.');
            }
            if ($fulfillment === 'delivery' && $quote->zone === null) {
                throw new ValidationException('Tiệm đã ngừng giao tới khu vực này. Vui lòng chọn địa chỉ khác, đến lấy tại tiệm hoặc dùng tại quán.');
            }

            // Giữ lượt dùng mã TRƯỚC khi ghi đơn: câu UPDATE khoá dòng mã ngay, nên hai khách tranh lượt cuối
            // sẽ chờ nhau lần lượt (ghi đơn trước sẽ khiến cả hai cùng giữ khoá đọc của dòng mã rồi kẹt chéo nhau).
            // Thứ tự khoá ở mọi nơi: tài khoản khách -> mã giảm giá -> món (số phần) -> suất flash sale.
            if ($quote->coupon !== null && !$this->pricingRepo->reserveCoupon($quote->coupon->id)) {
                throw new ValidationException('Mã ' . $quote->coupon->code . ' vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại.');
            }

            // Từng món còn bán, trừ số phần còn lại nếu món có giới hạn (D-14, TT-2.3b)
            $limited = $this->takePortions($lines);

            // Dòng giá flash: kiểm tra giới hạn mỗi khách rồi giữ suất (UC-6.4 bước 5, TT-6.4); không giữ được thì không tạo đơn
            $flashHeld = $this->flash->hold($lines, $userId);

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
                    'table_number'       => $table,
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
            // Dòng của món có giới hạn ghi số phần đang giữ, để đơn huỷ / quá hạn trả lại đúng một lần (D-88)
            $this->portions->markHeld($orderId, $limited);
            // Dòng giá flash ghi số suất đang giữ: đơn Hoàn tất thì thành đã dùng, đơn huỷ thì trả lại, đúng một lần (D-88)
            $this->flash->markHeld($orderId, $flashHeld);
            $this->orders->addHistory($orderId, 'pending', $userId, 'Khách đặt hàng trên website', $now);

            if ($quote->coupon !== null) {
                $coupon = $quote->coupon;
                if ($coupon->pointsCost !== null && !$this->pricingRepo->markWalletCouponUsed($userId, $coupon->id, $orderId)) {
                    throw new ValidationException('Mã ' . $coupon->code . ' trong ví của bạn đã được dùng. Hãy gỡ mã rồi đặt lại.');
                }
                $this->pricingRepo->addCouponUsage($coupon->id, $userId, $orderId, $now);
            }

            if (in_array($method, Order::TRANSFER_METHODS, true)) {
                $this->payments->createForOrder($orderId, $code, $total, $now, $method);
            }

            if ($receiver['save'] !== null) {
                $s = $receiver['save'];
                // Sổ đã đầy (AddressService::maxAddresses()) thì bỏ qua việc lưu: đơn vẫn được đặt bình thường
                $saved = $this->addresses->countOfUser($userId);
                if ($saved < AddressService::maxAddresses()
                    && !$this->addresses->exists($userId, $s['receiver_name'], $s['phone'], $s['address_line'], $s['zone_id'])) {
                    $isFirst = $saved === 0;
                    $this->addresses->create($userId, $s['receiver_name'], $s['phone'], $s['address_line'], $s['zone_id'], $isFirst);
                }
            }

            // Đơn đã ghi xong mọi phần: báo cho các mô-đun khác, vẫn trong giao dịch này (xem App\Core\Events)
            Events::dispatch('order.placed', ['order_id' => $orderId, 'user_id' => $userId, 'channel' => 'web']);

            // Chỉ xoá các dòng đã đặt (UC-2.4): món chưa chọn ở lại giỏ
            $cart->removeLines(array_map(static function (CartLine $line): string { return $line->key; }, $lines));
            return $orderId;
        });
    }

    /**
     * Khoá các món của đơn rồi trừ số phần còn bán của những món có giới hạn bằng lệnh có điều kiện (D-14, TT-2.3b):
     * hai khách cùng đặt phần cuối thì người tới sau nhận "Món … vừa hết hàng".
     *
     * @param CartLine[] $lines
     * @return int[] id các món có giới hạn vừa bị trừ phần
     * @throws ValidationException khi có món vừa hết hoặc không còn đủ phần
     */
    private function takePortions(array $lines): array
    {
        $wanted = [];       // id món => tổng số phần của mọi dòng cùng món
        foreach ($lines as $line) {
            $wanted[$line->productId] = ($wanted[$line->productId] ?? 0) + $line->quantity;
        }
        ksort($wanted);
        $products = $this->portions->lockProducts(array_keys($wanted));

        $limited = [];
        foreach ($wanted as $productId => $quantity) {
            $product = $products[$productId] ?? null;
            $name    = $product['name'] ?? $this->lineName($lines, $productId);
            if ($product === null || $product['status'] !== 'available') {
                throw new ValidationException('Món "' . $name . '" vừa hết hàng. Bạn sửa giỏ hàng rồi đặt lại nhé.');
            }
            if ($product['portion_left'] === null) {
                continue;       // để trống = không giới hạn
            }
            if (!$this->portions->take($productId, $quantity)) {
                throw new ValidationException($product['portion_left'] > 0
                    ? 'Món "' . $name . '" chỉ còn ' . $product['portion_left'] . ' phần. Bạn giảm số lượng trong giỏ rồi đặt lại nhé.'
                    : 'Món "' . $name . '" vừa hết hàng. Bạn sửa giỏ hàng rồi đặt lại nhé.');
            }
            $limited[] = $productId;
        }
        return $limited;
    }

    /** @param CartLine[] $lines */
    private function lineName(array $lines, int $productId): string
    {
        foreach ($lines as $line) {
            if ($line->productId === $productId) {
                return $line->name;
            }
        }
        return '';
    }

    /**
     * Thông tin người nhận từ địa chỉ đã lưu hoặc từ form.
     *
     * @return array{receiver_name: string, phone: ?string, address: ?string, zone_id: ?int, save: ?array}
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
        // Đơn tại quán: khách đang ở quán, tiệm gọi tên / số bàn nên số điện thoại không bắt buộc
        if (!($fulfillment === 'dine_in' && $phone === '') && !preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.');
        }
        if ($fulfillment !== 'delivery') {
            return ['receiver_name' => $name, 'phone' => $phone === '' ? null : $phone, 'address' => null, 'zone_id' => null, 'save' => null];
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
        // Sổ địa chỉ đang trống: địa chỉ vừa nhập luôn được lưu vào sổ (UC-2.3 luồng phụ bước 3); đã có địa chỉ thì khách tự chọn lưu
        $save = !empty($input['save_address']) || $this->addresses->countOfUser($userId) === 0;
        return [
            'receiver_name' => $name,
            'phone'         => $phone,
            'address'       => $line,
            'zone_id'       => $zoneId,
            'save'          => $save ? $data : null,
        ];
    }

    private function fromSavedAddress(Address $address): array
    {
        if (!$address->zoneActive) {
            throw new ValidationException(self::zoneStoppedMessage());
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
