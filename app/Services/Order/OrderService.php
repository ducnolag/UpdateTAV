<?php
namespace App\Services\Order;


use App\Services\Catalog\InventoryService;
use App\Services\System\Settings;
use App\Services\Promotion\PricingService;
use App\Core\ValidationException;
use App\Models\CartLine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PriceBreakdown;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PaymentRepository;
use App\Repositories\Promotion\PricingRepository;

/**
 * Vòng đời của đơn hàng: xem đơn, đổi trạng thái (kèm các việc kéo theo), khách tự huỷ, đặt lại,
 * và tự huỷ đơn chuyển khoản đã quá hạn thanh toán.
 */
class OrderService
{
    public const PER_PAGE              = 10;
    public const PAYMENT_EXPIRED_REASON = 'Hết hạn thanh toán';
    private const MAX_REASON_LENGTH    = 200;

    /** Trạng thái hiện tại => các trạng thái được phép chuyển tới. */
    private const TRANSITIONS = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['shipping', 'cancelled'],
        'shipping'  => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    /** Bộ ký tự của mã đơn: chữ hoa và số, bỏ các ký tự dễ nhìn nhầm (I, O, 0, 1). */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private OrderRepository $orders;
    private PaymentRepository $payments;
    private PricingRepository $pricing;
    private InventoryService $inventory;

    public function __construct(
        ?OrderRepository $orders = null,
        ?PaymentRepository $payments = null,
        ?PricingRepository $pricing = null,
        ?InventoryService $inventory = null
    ) {
        $this->orders    = $orders ?? new OrderRepository();
        $this->payments  = $payments ?? new PaymentRepository();
        $this->pricing   = $pricing ?? new PricingRepository();
        $this->inventory = $inventory ?? new InventoryService();
    }

    /** Mã ngẫu nhiên dạng "TAV" + 8 ký tự: đủ khó đoán để dùng trong URL, đủ ngắn để đọc qua điện thoại. */
    public static function newCode(): string
    {
        $code = 'TAV';
        $max  = strlen(self::CODE_ALPHABET) - 1;
        for ($i = 0; $i < 8; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, $max)];
        }
        return $code;
    }

    // ------------------------------------------------------------------
    // Xem đơn
    // ------------------------------------------------------------------

    /**
     * Đơn theo mã, chỉ khi thuộc về đúng khách này (đơn của người khác coi như không tồn tại).
     * Trước khi trả về, đơn chuyển khoản đã quá hạn thanh toán sẽ được huỷ.
     */
    public function findForUser(string $code, int $userId): ?Order
    {
        if (!preg_match('/^[A-Z0-9]{6,20}$/', $code)) {
            return null;
        }
        $order = $this->orders->findByCode($code);
        if ($order === null || $order->userId !== $userId) {
            return null;
        }
        if ($this->expireOverduePayments(null, $order->id) > 0) {
            $order = $this->orders->findById($order->id);
        }
        return $order;
    }

    /** @return OrderItem[] */
    public function itemsOf(Order $order): array
    {
        return $this->orders->itemsOf($order->id);
    }

    /** @return array<int, array{status: string, label: string, note: ?string, created_at: string}> Dòng thời gian của đơn. */
    public function timelineOf(Order $order): array
    {
        $timeline = [];
        foreach ($this->orders->historyOf($order->id) as $row) {
            $timeline[] = [
                'status'     => $row['status'],
                'label'      => Order::STATUS_LABELS[$row['status']] ?? $row['status'],
                'note'       => $row['note'],
                'created_at' => $row['created_at'],
            ];
        }
        return $timeline;
    }

    /** Yêu cầu thanh toán chuyển khoản mới nhất của đơn (null: đơn không thanh toán online). */
    public function paymentOf(Order $order): ?Payment
    {
        return $this->payments->latestOfOrder($order->id);
    }

    /**
     * Một trang đơn hàng của khách, mới nhất trước.
     *
     * @return array{orders: Order[], summaries: array, page: int, pages: int, total: int}
     */
    public function listForUser(int $userId, int $page): array
    {
        $this->expireOverduePayments($userId);

        $total = $this->orders->countOfUser($userId);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = max(1, min($page, $pages));
        $list  = $this->orders->pageOfUser($userId, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        $ids = [];
        foreach ($list as $order) {
            $ids[] = $order->id;
        }
        return [
            'orders'    => $list,
            'summaries' => $this->orders->itemSummaries($ids),
            'page'      => $page,
            'pages'     => $pages,
            'total'     => $total,
        ];
    }

    public function canCustomerCancel(Order $order): bool
    {
        return $order->status === 'pending';
    }

    // ------------------------------------------------------------------
    // Đổi trạng thái
    // ------------------------------------------------------------------

    /**
     * Các trạng thái đơn được phép chuyển tới từ trạng thái hiện tại.
     * Đơn đến lấy không có chặng giao hàng nên được hoàn tất ngay từ "Đang chuẩn bị".
     *
     * @return string[]
     */
    public function allowedNextStatuses(Order $order): array
    {
        $next = self::TRANSITIONS[$order->status] ?? [];
        if ($order->status === 'preparing' && !$order->isDelivery()) {
            $next[] = 'completed';
        }
        return $next;
    }

    /**
     * Đổi trạng thái đơn, ghi lịch sử và thực hiện các việc kéo theo:
     *  - completed: đơn COD thành đã thanh toán; cộng lượt bán của món; trừ nguyên liệu theo định mức (InventoryService);
     *    cộng chi tiêu, điểm và xét lại hạng cho khách.
     *  - cancelled: trả lại lượt dùng mã giảm giá, vô hiệu yêu cầu chuyển khoản còn chờ
     *    (đơn đã thanh toán vẫn giữ "đã thanh toán" - việc hoàn tiền do nhân viên xử lý).
     *
     * @param int|null    $actorId người thực hiện (null: hệ thống)
     * @param string|null $note    ghi chú trong lịch sử; khi huỷ đây cũng là lý do huỷ
     * @throws ValidationException khi không được phép chuyển
     */
    public function changeStatus(int $orderId, string $newStatus, ?int $actorId, ?string $note): Order
    {
        if (!isset(Order::STATUS_LABELS[$newStatus])) {
            throw new ValidationException('Trạng thái đơn hàng không hợp lệ.');
        }
        $note = $this->cleanText($note, 255);

        return $this->orders->transaction(function () use ($orderId, $newStatus, $actorId, $note): Order {
            $order = $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            if (!in_array($newStatus, $this->allowedNextStatuses($order), true)) {
                throw new ValidationException(
                    'Không thể chuyển đơn từ "' . $order->statusLabel() . '" sang "' . Order::STATUS_LABELS[$newStatus] . '".'
                );
            }
            // Đơn chọn chuyển khoản chỉ được xử lý tiếp khi tiền đã về (tự động hoặc nhân viên xác nhận tay)
            if ($newStatus !== 'cancelled' && $order->isPrepaidTransfer() && !$order->isPaid()) {
                throw new ValidationException('Đơn này thanh toán chuyển khoản nhưng chưa nhận được tiền nên chưa thể xử lý tiếp.');
            }

            $now = date('Y-m-d H:i:s');
            $this->orders->updateStatus($order->id, $newStatus, $newStatus === 'cancelled' ? $note : null);
            // Ghi lịch sử trước khi đụng tới dòng mã giảm giá: giữ cùng thứ tự khoá (người dùng rồi mới tới mã)
            // với lúc đặt hàng, để khách vừa huỷ đơn vừa đặt đơn mới cùng một mã không làm hai giao dịch kẹt chéo.
            $this->orders->addHistory($order->id, $newStatus, $actorId, $note, $now);
            if ($newStatus === 'cancelled') {
                $this->pricing->releaseCouponOfOrder($order->id);
                $this->payments->expirePendingOfOrder($order->id);
            }

            if ($newStatus === 'completed') {
                $this->onCompleted($order, $now, $actorId);
            }
            return $this->orders->findById($order->id);
        });
    }

    private function onCompleted(Order $order, string $now, ?int $actorId = null): void
    {
        if ($order->paymentMethod === 'cod' && $order->paymentStatus === 'unpaid') {
            $this->orders->setPaymentStatus($order->id, 'paid');     // khách đã trả tiền mặt khi nhận hàng
        }
        $this->orders->increaseSoldCounts($order->id);
        // Trừ nguyên liệu theo định mức của từng món (đơn website hoàn tất và đơn bán tại quầy/đơn sàn đều đi qua đây)
        $this->inventory->deductForOrder($order->id, $order->code, $actorId ?? $order->staffId, $now);

        if ($order->userId === null) {
            return;
        }
        $spendPerPoint = Settings::int('loyalty_spend_per_point');
        $points        = $spendPerPoint > 0 ? intdiv($order->total, $spendPerPoint) : 0;

        $this->orders->addSpendingAndPoints($order->userId, $order->total, $points);
        if ($points > 0) {
            $this->orders->addPointTransaction($order->userId, $order->id, $points, 'Tích điểm đơn hàng ' . $order->code, $now);
            $this->orders->setPointsEarned($order->id, $points);
        }
        $this->orders->promoteToEarnedTier($order->userId);
    }

    // ------------------------------------------------------------------
    // Bán tại quầy / ghi đơn sàn
    // ------------------------------------------------------------------

    /**
     * Tạo đơn bán trực tiếp (nhân viên nhập ở màn hình Bán tại quầy): đơn đã giao và đã thu tiền ngay,
     * nên được ghi thẳng ở trạng thái "Hoàn tất" + "Đã thanh toán" và chạy cùng các việc kéo theo như khi
     * một đơn thường hoàn tất (cộng lượt bán; không có thành viên nên không tích điểm).
     * Mọi thứ nằm trong một giao dịch: lỗi ở bước nào thì không có gì được ghi.
     *
     * @param array      $sale  channel_id, payment_method ('cash' | 'channel'), channel_fee, external_code?, receiver_name?, phone?, note?
     * @param CartLine[] $lines các dòng món ĐÃ được kiểm tra và tính giá từ CSDL (CartService::priceSelection)
     * @param PriceBreakdown|null $quote bảng tính tiền của PricingService::quoteForCounter() cho đơn tại quầy
     *                                   (khuyến mãi + mã giảm giá); null: đơn sàn, bán đúng giá, không giảm
     * @throws ValidationException khi không có món nào, mã đơn sàn đã được ghi hoặc mã giảm giá vừa hết lượt
     */
    public function createCounterSale(array $sale, array $lines, int $staffId, string $historyNote, ?PriceBreakdown $quote = null): Order
    {
        if (!$lines) {
            throw new ValidationException('Đơn chưa có món nào.');
        }
        $subtotal = 0;
        foreach ($lines as $line) {
            $subtotal += $line->lineTotal();
        }
        $external = $sale['external_code'] ?? null;

        return $this->orders->transaction(function () use ($sale, $lines, $staffId, $historyNote, $subtotal, $external, $quote): Order {
            if ($external !== null && $this->orders->externalCodeExists((int) $sale['channel_id'], $external)) {
                throw new ValidationException('Mã đơn sàn "' . $external . '" đã được ghi cho kênh này rồi.');
            }
            // Giữ lượt dùng mã TRƯỚC khi ghi đơn (cùng thứ tự khoá với lúc khách đặt trên website)
            if ($quote !== null && $quote->coupon !== null && !$this->pricing->reserveCoupon($quote->coupon->id)) {
                throw new ValidationException('Mã ' . $quote->coupon->code . ' vừa hết lượt sử dụng. Hãy bỏ mã rồi lưu lại.');
            }
            // Khoá các món (id tăng dần) trước khi ghi dòng món: nếu không, hai đơn tại quầy cùng món sẽ cùng giữ khoá đọc
            // của dòng món (kiểm tra khoá ngoại) rồi kẹt chéo nhau khi cộng lượt bán lúc hoàn tất.
            $this->orders->lockProducts(array_map(static function (CartLine $line): int { return $line->productId; }, $lines));
            $now     = date('Y-m-d H:i:s');
            $orderId = null;
            for ($try = 0; $orderId === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã đơn hàng duy nhất.');
                }
                $orderId = $this->orders->insert([
                    'code'               => self::newCode(),
                    'channel_id'         => (int) $sale['channel_id'],
                    'external_code'      => $external,
                    'staff_id'           => $staffId,
                    'fulfillment'        => 'pickup',
                    'receiver_name'      => $sale['receiver_name'] ?? null,
                    'phone'              => $sale['phone'] ?? null,
                    'note'               => $sale['note'] ?? null,
                    'subtotal'           => $subtotal,
                    'promotion_discount' => $quote !== null ? $quote->promotionDiscount() : 0,
                    'coupon_discount'    => $quote !== null ? $quote->couponDiscount : 0,
                    'coupon_id'          => $quote !== null && $quote->coupon !== null ? $quote->coupon->id : null,
                    'channel_fee'        => (int) ($sale['channel_fee'] ?? 0),
                    'total'              => $quote !== null ? $quote->total() : $subtotal,
                    'payment_method'     => $sale['payment_method'],
                    'payment_status'     => 'paid',
                    'status'             => 'completed',
                    'created_at'         => $now,
                ]);
            }
            foreach ($lines as $line) {
                $this->orders->insertItem(
                    $orderId, $line->productId, $line->name, $line->optionsText(),
                    $line->unitPrice, $line->quantity, $line->lineTotal(), $line->choiceIds, $line->note
                );
            }
            $this->orders->addHistory($orderId, 'completed', $staffId, $historyNote, $now);
            $this->onCompleted($this->orders->findById($orderId), $now, $staffId);

            return $this->orders->findById($orderId);
        });
    }

    // ------------------------------------------------------------------
    // Khách tự thao tác trên đơn của mình
    // ------------------------------------------------------------------

    /** Khách chỉ tự huỷ được khi tiệm chưa xác nhận đơn. */
    public function cancelByCustomer(string $code, int $userId, string $reason): Order
    {
        $order = $this->findForUser($code, $userId);
        if ($order === null) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        $reason = (string) $this->cleanText($reason, 1000);
        if ($reason === '') {
            throw new ValidationException('Vui lòng cho tiệm biết lý do huỷ đơn.');
        }
        if (mb_strlen($reason) > self::MAX_REASON_LENGTH) {
            throw new ValidationException('Lý do huỷ tối đa ' . self::MAX_REASON_LENGTH . ' ký tự.');
        }

        return $this->orders->transaction(function () use ($order, $userId, $reason): Order {
            // Khoá và đọc lại: tiệm có thể vừa xác nhận đơn trong lúc khách bấm huỷ
            $current = $this->orders->findByIdForUpdate($order->id);
            if ($current === null || !$this->canCustomerCancel($current)) {
                if ($current !== null && $current->status === 'cancelled') {
                    throw new ValidationException('Đơn này đã được huỷ trước đó.');
                }
                if ($current !== null && $current->status === 'completed') {
                    throw new ValidationException('Đơn đã hoàn tất nên không thể huỷ.');
                }
                throw new ValidationException(
                    'Đơn đã được tiệm tiếp nhận nên không thể tự huỷ. Vui lòng gọi ' . Settings::get('store_phone') . ' để được hỗ trợ.'
                );
            }
            return $this->changeStatus($order->id, 'cancelled', $userId, 'Khách huỷ: ' . $reason);
        });
    }

    /**
     * Đặt lại: thêm các món của đơn cũ vào giỏ theo giá hiện tại, kèm đúng các lựa chọn và ghi chú đã lưu.
     * Giỏ hàng kiểm tra lại từ đầu, nên lựa chọn đã bị xoá/ngừng phục vụ thì món đó bị bỏ qua kèm lý do.
     * Đơn đặt trước khi hệ thống lưu id lựa chọn chỉ có tên lựa chọn, nên món có lựa chọn của các đơn đó phải chọn lại tay.
     *
     * @return array{added: string[], skipped: array<int, array{name: string, reason: string}>}
     */
    public function reorder(string $code, int $userId, ?CartService $cart = null): array
    {
        $order = $this->findForUser($code, $userId);
        if ($order === null) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        $cart   = $cart ?? new CartService();
        $result = ['added' => [], 'skipped' => []];

        foreach ($this->orders->itemsOf($order->id) as $item) {
            if ($item->productId === null) {
                $result['skipped'][] = ['name' => $item->productName, 'reason' => 'món không còn bán'];
                continue;
            }
            if ($item->hasOptions() && $item->choiceIds === '') {
                $result['skipped'][] = ['name' => $item->productName, 'reason' => 'món có lựa chọn, vui lòng chọn lại ở trang sản phẩm'];
                continue;
            }
            try {
                $cart->add($item->productId, $item->choiceIdList(), min($item->quantity, CartService::MAX_QUANTITY_PER_LINE), $item->note);
                $result['added'][] = $item->productName;
            } catch (ValidationException $e) {
                // Thông báo của giỏ hàng là một câu hoàn chỉnh; đổi thành vế câu để ghép vào danh sách
                $reason = rtrim($e->getMessage(), '.');
                $result['skipped'][] = [
                    'name'   => $item->productName,
                    'reason' => mb_strtolower(mb_substr($reason, 0, 1)) . mb_substr($reason, 1),
                ];
            }
        }
        return $result;
    }

    // ------------------------------------------------------------------
    // Hết hạn thanh toán (không cần cron: chạy mỗi khi đơn được chạm tới)
    // ------------------------------------------------------------------

    /**
     * Huỷ các đơn chuyển khoản đã quá hạn mà chưa nhận được tiền.
     * Không truyền tham số: xét mọi đơn (dùng cho bin/expire-payments.php).
     *
     * @return int số yêu cầu thanh toán vừa bị cho hết hạn
     */
    public function expireOverduePayments(?int $userId = null, ?int $orderId = null): int
    {
        $expired = 0;
        foreach ($this->payments->overdueIds(date('Y-m-d H:i:s'), $userId, $orderId) as $paymentId) {
            if ($this->expirePayment($paymentId)) {
                $expired++;
            }
        }
        return $expired;
    }

    /** Cho một yêu cầu thanh toán quá hạn hết hiệu lực và huỷ đơn của nó (trả lại lượt dùng mã). */
    public function expirePayment(int $paymentId): bool
    {
        $found = $this->payments->findById($paymentId);
        if ($found === null) {
            return false;
        }
        return $this->orders->transaction(function () use ($found): bool {
            // Luôn khoá đơn trước rồi mới khoá yêu cầu thanh toán (cùng thứ tự ở mọi nơi để không chờ chéo)
            $order   = $this->orders->findByIdForUpdate($found->orderId);
            $payment = $this->payments->findByIdForUpdate($found->id);
            if ($payment === null || !$payment->isOverdue()) {
                return false;       // vừa được thanh toán hoặc đã xử lý ở request khác
            }
            $this->payments->markExpired($payment->id);
            if ($order !== null && !$order->isPaid() && in_array('cancelled', $this->allowedNextStatuses($order), true)) {
                $this->changeStatus($order->id, 'cancelled', null, self::PAYMENT_EXPIRED_REASON);
            }
            return true;
        });
    }

    /** Bỏ ký tự điều khiển, khoảng trắng thừa và cắt cho vừa cột; chuỗi rỗng thành null. */
    private function cleanText(?string $text, int $maxLength): ?string
    {
        $text = (string) $text;
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new ValidationException('Nội dung chứa ký tự không hợp lệ.');
        }
        $text = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text));
        return $text === '' ? null : mb_substr($text, 0, $maxLength);
    }
}
