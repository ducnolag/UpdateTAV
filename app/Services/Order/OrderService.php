<?php
namespace App\Services\Order;


use App\Services\Catalog\InventoryService;
use App\Services\System\Settings;
use App\Services\Promotion\PricingService;
use App\Core\Events;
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
 * Vòng đời của đơn hàng: xem đơn, đổi trạng thái (kèm các việc kéo theo), đơn giao thất bại (giao lại, kết thúc đơn),
 * khách tự huỷ, đặt lại, và tự huỷ đơn chuyển khoản đã quá hạn thanh toán.
 */
class OrderService
{
    public const PER_PAGE              = 10;
    public const PAYMENT_EXPIRED_REASON = 'Hết hạn thanh toán';

    /**
     * Trạng thái hiện tại => các trạng thái được phép chuyển tới bằng changeStatus() (UC-2.14: chỉ đi tới, không quay lui).
     * Hai bước của đơn giao thất bại KHÔNG nằm ở đây vì cần dữ liệu riêng và có hàm riêng:
     *   shipping -> failed     markDeliveryFailed()  (người giao báo "Giao thất bại" kèm lý do, UC-2.18)
     *   failed   -> preparing  redeliver()           ("Giao lại", có giới hạn số lần, UC-2.19)
     * "Kết thúc đơn" giao thất bại (failed -> cancelled) đi qua endFailedDelivery() rồi mới tới changeStatus().
     */
    private const TRANSITIONS = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['shipping', 'cancelled'],
        'shipping'  => ['completed', 'cancelled'],
        'failed'    => ['cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    /** Kết quả liên hệ khách khi kết thúc đơn giao thất bại (UC-2.19). */
    public const CONTACT_RESULTS = [
        'refused'         => 'Khách từ chối nhận',
        'unreachable'     => 'Không liên lạc được khách',
        'out_of_attempts' => 'Đã hết lượt giao lại',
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
     * Các trạng thái đơn được phép chuyển tới từ trạng thái hiện tại bằng changeStatus().
     * Đơn đến lấy / tại quán không có chặng giao hàng: bỏ bước "Đang giao", hoàn tất ngay từ "Đang chuẩn bị".
     *
     * @return string[]
     */
    public function allowedNextStatuses(Order $order): array
    {
        $next = self::TRANSITIONS[$order->status] ?? [];
        if ($order->status === 'preparing' && !$order->isDelivery()) {
            $next = ['completed', 'cancelled'];
        }
        return $next;
    }

    /** Số lần giao lại tối đa của một đơn giao thất bại (tham số "delivery_max_redeliveries", D-25). */
    public static function maxRedeliveries(): int
    {
        return max(0, Settings::int('delivery_max_redeliveries'));
    }

    /** Đơn giao thất bại còn lượt giao lại không. */
    public function canRedeliver(Order $order): bool
    {
        return $order->status === 'failed' && $order->redeliveryCount < self::maxRedeliveries();
    }

    /**
     * Đổi trạng thái đơn, ghi lịch sử và thực hiện các việc kéo theo:
     *  - shipping: chỉ khi đơn giao tận nơi đã có người giao (UC-2.17); sổ phân công được cập nhật qua listener
     *    của config/listeners/qt2_giao_hang.php.
     *  - completed: đơn giao tận nơi ghi thời điểm giao xong; đơn COD thành đã thanh toán; cộng lượt bán của món; trừ nguyên liệu theo định mức (InventoryService);
     *    cộng chi tiêu, điểm và xét lại hạng cho khách.
     *  - cancelled: trả lại lượt dùng mã giảm giá, vô hiệu yêu cầu chuyển khoản còn chờ
     *    (đơn đã thanh toán vẫn giữ "đã thanh toán" - việc hoàn tiền do nhân viên xử lý).
     *
     * Sau các việc trên, vẫn trong cùng giao dịch, phát sự kiện order.status_changed rồi order.completed / order.cancelled
     * (xem App\Core\Events) để các mô-đun khác nối việc của mình vào.
     *
     * @param int|null    $actorId     người thực hiện (null: hệ thống)
     * @param string|null $note        ghi chú trong lịch sử; khi huỷ đây cũng là lý do huỷ
     * @param string|null $cancelledBy chỉ dùng khi huỷ: 'customer' | 'staff' | 'system' cho sự kiện order.cancelled;
     *                                 null thì tự suy ra (không có người thực hiện: hệ thống; người thực hiện là chủ đơn: khách; còn lại: tiệm)
     * @throws ValidationException khi không được phép chuyển
     */
    public function changeStatus(int $orderId, string $newStatus, ?int $actorId, ?string $note, ?string $cancelledBy = null): Order
    {
        if (!isset(Order::STATUS_LABELS[$newStatus])) {
            throw new ValidationException('Trạng thái đơn hàng không hợp lệ.');
        }
        $note = $this->cleanText($note, 255);

        return $this->orders->transaction(function () use ($orderId, $newStatus, $actorId, $note, $cancelledBy): Order {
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
            if ($newStatus !== 'cancelled' && $order->isPrepaidTransfer() && !$order->hasReceivedMoney()) {
                throw new ValidationException('Đơn này thanh toán chuyển khoản nhưng chưa nhận được tiền nên chưa thể xử lý tiếp.');
            }
            // Đơn giao tận nơi chưa có người giao thì không sang "Đang giao" được (UC-2.14, UC-2.17)
            if ($newStatus === 'shipping' && !$order->hasCourier()) {
                throw new ValidationException('Đơn giao tận nơi chưa có người giao nên chưa thể chuyển sang "Đang giao". Hãy phân công người giao trước.');
            }

            $now = date('Y-m-d H:i:s');
            $this->orders->updateStatus($order->id, $newStatus, $newStatus === 'cancelled' ? $note : null);
            if ($newStatus === 'completed' && $order->isDelivery()) {
                $this->orders->setDeliveredAt($order->id, $now);
            }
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

            Events::dispatch('order.status_changed', [
                'order_id' => $order->id, 'from' => $order->status, 'to' => $newStatus, 'actor_id' => $actorId,
            ]);
            if ($newStatus === 'completed') {
                Events::dispatch('order.completed', ['order_id' => $order->id, 'user_id' => $order->userId, 'actor_id' => $actorId]);
            }
            if ($newStatus === 'cancelled') {
                Events::dispatch('order.cancelled', [
                    'order_id' => $order->id,
                    'user_id'  => $order->userId,
                    'by'       => $cancelledBy ?? ($actorId === null ? 'system' : ($actorId === $order->userId ? 'customer' : 'staff')),
                    'reason'   => $note,
                    // Đơn còn giữ tiền của khách: "Đã thanh toán" hoặc mới hoàn một phần (sổ hoàn tiền, UC-2.16)
                    'was_paid' => $order->isPaid() || $order->isPartiallyRefunded(),
                ]);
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
        // D-09: đơn hoàn tất KHÔNG tự cộng điểm. Điểm của đơn website chỉ đến từ thưởng đánh giá được duyệt
        // (App\Services\Support\ReviewService, UC-4.1 / UC-4.9); điểm của đơn tại quầy gắn tài khoản do listener QT-3 cộng riêng (D-28).
        // Ở đây chỉ còn cộng chi tiêu và xét hạng thành viên.
        $this->orders->addSpendingAndPoints($order->userId, $order->total, 0);
        $this->orders->promoteToEarnedTier($order->userId);
    }

    // ------------------------------------------------------------------
    // Đơn giao thất bại (UC-2.18, UC-2.19)
    // ------------------------------------------------------------------

    /**
     * "Đang giao" -> "Giao thất bại" kèm lý do (UC-2.18). Chỉ đổi trạng thái, ghi lịch sử và phát order.status_changed;
     * lý do trên đơn, sổ phân công và sự kiện delivery.failed do DeliveryService::fail() (nơi gọi hàm này) ghi
     * trong cùng giao dịch.
     *
     * @throws ValidationException khi đơn không còn "Đang giao" (người khác vừa thao tác)
     */
    public function markDeliveryFailed(int $orderId, ?int $actorId, string $note): Order
    {
        $note = $this->cleanText($note, 255);

        return $this->orders->transaction(function () use ($orderId, $actorId, $note): Order {
            $order = $this->lockInStatus($orderId, 'shipping', 'failed');
            $now   = date('Y-m-d H:i:s');

            $this->orders->updateStatus($order->id, 'failed');
            $this->orders->addHistory($order->id, 'failed', $actorId, $note, $now);
            Events::dispatch('order.status_changed', [
                'order_id' => $order->id, 'from' => 'shipping', 'to' => 'failed', 'actor_id' => $actorId,
            ]);
            return $this->orders->findById($order->id);
        });
    }

    /**
     * "Giao lại" (UC-2.19): đơn giao thất bại còn lượt thì về "Đang chuẩn bị" để phân công lại (UC-2.17).
     * Khách đổi địa chỉ thì ghi địa chỉ mới; sang khu vực khác thì:
     *  - đơn CHƯA thanh toán (COD): tính lại phí giao (và phần giảm phí giao của mã freeship) rồi cộng / trừ phần chênh vào tổng tiền;
     *  - đơn ĐÃ thanh toán: giữ nguyên tổng tiền của khách; phần chênh phí giao dương ghi thành "phí giao phát sinh tiệm chịu"
     *    (orders.extra_shipping_cost), cùng loại chi phí với phí thuê tài xế ngoài.
     *
     * @param string|null $address địa chỉ mới (null: giữ địa chỉ cũ)
     * @param int|null    $zoneId  khu vực mới (null: giữ khu vực cũ)
     * @throws ValidationException khi đơn không còn "Giao thất bại", hết lượt giao lại, hoặc khu vực mới không nhận giao
     */
    public function redeliver(int $orderId, int $actorId, ?string $address = null, ?int $zoneId = null): Order
    {
        $address = $address === null ? null : $this->cleanText($address, 255);

        return $this->orders->transaction(function () use ($orderId, $actorId, $address, $zoneId): Order {
            $order = $this->lockInStatus($orderId, 'failed', 'preparing');
            $max   = self::maxRedeliveries();
            if ($order->redeliveryCount >= $max) {
                throw new ValidationException('Đơn đã giao lại đủ ' . $max . ' lần, chỉ còn có thể kết thúc đơn.');
            }
            $now   = date('Y-m-d H:i:s');
            $notes = ['Giao lại lần ' . ($order->redeliveryCount + 1) . '/' . $max];

            $newAddress = $address !== null && $address !== $order->address ? $address : null;
            $newZoneId  = $zoneId !== null && $zoneId !== $order->zoneId ? $zoneId : null;
            if ($newAddress !== null || $newZoneId !== null) {
                $fee      = $order->shippingFee;
                $discount = $order->shippingDiscount;
                if ($newZoneId !== null) {
                    $zone = $this->pricing->findActiveZone($newZoneId);
                    if ($zone === null) {
                        throw new ValidationException('Khu vực giao hàng mới không hợp lệ hoặc tiệm đã ngừng giao tới đó.');
                    }
                    $notes[] = 'đổi khu vực sang ' . $zone->name;
                    if ($order->isPaid()) {
                        // Đơn ĐÃ thanh toán: giữ nguyên phí giao và tổng tiền của khách, không thu / trả thêm. Phần chênh
                        // (phí khu vực mới - phí giao đã tính cho khách, nếu dương) là chi phí tiệm chịu, ghi riêng trên đơn.
                        $extra = max(0, $zone->shippingFee - $order->shippingFee);
                        $this->orders->setExtraShippingCost($order->id, $extra);
                        if ($extra > 0) {
                            $notes[] = 'đơn đã thanh toán nên không thu thêm; phí giao phát sinh tiệm chịu ' . money($extra);
                        }
                    } else {
                        // Đơn chưa thanh toán: tính lại phí giao theo khu vực mới; mã giảm phí giao (freeship) của đơn giảm tối đa bằng phí mới
                        $fee      = $zone->shippingFee;
                        $discount = min($this->orders->freeShippingValueOfOrder($order->id), $fee);
                        if ($fee !== $order->shippingFee) {
                            $notes[] = 'phí giao ' . money($order->shippingFee) . ' -> ' . money($fee);
                        }
                    }
                }
                if ($newAddress !== null) {
                    $notes[] = 'địa chỉ mới: ' . $newAddress;
                }
                $total = max(0, $order->total - ($order->shippingFee - $order->shippingDiscount) + ($fee - $discount));
                $this->orders->updateDeliveryAddress($order->id, $newAddress ?? (string) $order->address, $newZoneId ?? $order->zoneId, $fee, $discount, $total);
            }

            $this->orders->startRedelivery($order->id);
            $this->orders->addHistory($order->id, 'preparing', $actorId, mb_substr(implode('; ', $notes), 0, 255), $now);

            Events::dispatch('order.status_changed', [
                'order_id' => $order->id, 'from' => 'failed', 'to' => 'preparing', 'actor_id' => $actorId,
            ]);
            Events::dispatch('delivery.redelivery', [
                'order_id'         => $order->id,
                'user_id'          => $order->userId,
                'redelivery_count' => $order->redeliveryCount + 1,
                'address_changed'  => $newAddress !== null || $newZoneId !== null,
                'actor_id'         => $actorId,
            ]);
            return $this->orders->findById($order->id);
        });
    }

    /**
     * "Kết thúc đơn" giao thất bại (UC-2.19): đơn sang "Đã huỷ" kèm lý do, đi đúng đường huỷ của changeStatus()
     * (trả lượt mã, vô hiệu yêu cầu chuyển khoản còn chờ, phát order.cancelled để các mô-đun khác trả suất món / suất flash,
     * nhắc hoàn tiền). Nhân viên xác định lỗi do khách thì ghi 1 lần bom hàng vào tài khoản khách (D-74), mỗi đơn tối đa một lần.
     *
     * @param string $reason        lý do kết thúc (đã được nơi gọi kiểm tra độ dài)
     * @param string $contactResult khoá của CONTACT_RESULTS
     * @param bool   $customerFault nhân viên xác định lỗi do khách
     * @throws ValidationException khi đơn không còn "Giao thất bại"
     */
    public function endFailedDelivery(int $orderId, int $actorId, string $reason, string $contactResult, bool $customerFault): Order
    {
        if (!isset(self::CONTACT_RESULTS[$contactResult])) {
            throw new ValidationException('Kết quả liên hệ khách không hợp lệ.');
        }
        $reason = (string) $this->cleanText($reason, 200);

        return $this->orders->transaction(function () use ($orderId, $actorId, $reason, $contactResult, $customerFault): Order {
            $order = $this->lockInStatus($orderId, 'failed', 'cancelled');
            $now   = date('Y-m-d H:i:s');

            // Ghi bom hàng TRƯỚC khi huỷ: giữ thứ tự khoá "tài khoản khách rồi mới tới mã giảm giá" như lúc đặt hàng
            $noShow = $customerFault && $order->userId !== null
                && $this->orders->recordNoShow($order->userId, $order->id, $reason, $actorId, $now);

            $note   = 'Kết thúc đơn (' . mb_strtolower(self::CONTACT_RESULTS[$contactResult]) . '): ' . $reason;
            $result = $this->changeStatus($order->id, 'cancelled', $actorId, $note, 'staff');

            Events::dispatch('order.delivery_ended', [
                'order_id'         => $order->id,
                'user_id'          => $order->userId,
                'reason'           => $reason,
                'contact_result'   => $contactResult,
                'customer_fault'   => $customerFault,
                'no_show_recorded' => $noShow,
                'was_paid'         => $order->isPaid(),
                'actor_id'         => $actorId,
            ]);
            return $result;
        });
    }

    /**
     * Khoá dòng đơn và bảo đảm đơn đang ở trạng thái $expected; không thì báo đúng câu lỗi chuyển trạng thái
     * (người khác vừa thao tác trước). Phải gọi bên trong giao dịch.
     */
    private function lockInStatus(int $orderId, string $expected, string $target): Order
    {
        $order = $this->orders->findByIdForUpdate($orderId);
        if ($order === null) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        if ($order->status !== $expected) {
            throw new ValidationException(
                'Không thể chuyển đơn từ "' . $order->statusLabel() . '" sang "' . Order::STATUS_LABELS[$target] . '".'
            );
        }
        return $order;
    }

    // ------------------------------------------------------------------
    // Bán tại quầy / ghi đơn sàn
    // ------------------------------------------------------------------

    /**
     * Tạo đơn bán trực tiếp (nhân viên nhập ở màn hình Bán tại quầy, UC-3.1): đơn đã giao và đã thu tiền ngay,
     * nên được ghi thẳng ở trạng thái "Hoàn tất" + "Đã thanh toán" và chạy cùng các việc kéo theo như khi
     * một đơn thường hoàn tất (cộng lượt bán, trừ kho theo định mức).
     * Mọi thứ nằm trong một giao dịch: lỗi ở bước nào thì không có gì được ghi.
     *
     * Bán theo GIÁ NIÊM YẾT (D-28): không áp khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm; đơn sàn không giảm giá.
     * Tổng tiền của đơn = tổng các dòng món.
     *
     * Đơn tại quầy có gắn tài khoản khách ($sale['user_id']): tài khoản chỉ dùng để tích điểm. Điểm KHÔNG cộng ở phần
     * cộng điểm chung của onCompleted() mà do App\Services\Pos\CounterPointsService::awardForOrder() cộng theo cách tính
     * đang cấu hình (listener order.completed ở config/listeners/qt3_quay_san.php, cùng giao dịch này); đơn quầy không
     * cộng chi tiêu, không xét hạng.
     *
     * @param array      $sale  channel_id, payment_method ('cash' | 'channel'), channel_fee, external_code?, receiver_name?, phone?, note?,
     *                          user_id? (tài khoản khách gắn vào đơn tại quầy để tích điểm; đơn sàn không gắn),
     *                          channel_type? ('counter' | 'platform', cho sự kiện order.placed; bỏ trống thì suy từ payment_method)
     * @param CartLine[] $lines các dòng món ĐÃ được kiểm tra và tính giá từ CSDL (CartService::priceSelection)
     * @throws ValidationException khi không có món nào, mã đơn sàn đã được ghi, hoặc tài khoản gắn vào không còn hợp lệ
     */
    public function createCounterSale(array $sale, array $lines, int $staffId, string $historyNote): Order
    {
        if (!$lines) {
            throw new ValidationException('Đơn chưa có món nào.');
        }
        $subtotal = 0;
        foreach ($lines as $line) {
            $subtotal += $line->lineTotal();
        }
        $external    = $sale['external_code'] ?? null;
        $channelType = $sale['channel_type'] ?? ($sale['payment_method'] === 'channel' ? 'platform' : 'counter');
        // Chỉ đơn tại quầy mới gắn tài khoản; đơn sàn không tích điểm (D-28)
        $customerId  = $channelType === 'counter' && !empty($sale['user_id']) ? (int) $sale['user_id'] : null;

        return $this->orders->transaction(function () use ($sale, $lines, $staffId, $historyNote, $subtotal, $external, $channelType, $customerId): Order {
            if ($external !== null && $this->orders->externalCodeExists((int) $sale['channel_id'], $external)) {
                throw new ValidationException('Mã đơn sàn "' . $external . '" đã được ghi cho kênh này rồi.');
            }
            // Khoá tài khoản khách TRƯỚC các món (cùng thứ tự khoá với lúc khách đặt trên website: người dùng rồi mới tới món)
            if ($customerId !== null) {
                $this->orders->lockUser($customerId);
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
                    'user_id'            => $customerId,
                    'staff_id'           => $staffId,
                    'fulfillment'        => 'pickup',
                    'receiver_name'      => $sale['receiver_name'] ?? null,
                    'phone'              => $sale['phone'] ?? null,
                    'note'               => $sale['note'] ?? null,
                    'subtotal'           => $subtotal,
                    'promotion_discount' => 0,          // giá niêm yết: quầy và đơn sàn không giảm giá (D-28)
                    'coupon_discount'    => 0,
                    'coupon_id'          => null,
                    'channel_fee'        => (int) ($sale['channel_fee'] ?? 0),
                    'total'              => $subtotal,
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
            $created = $this->orders->findById($orderId);
            // Đơn quầy / đơn sàn tạo ra đã hoàn tất: phát "đã tạo" rồi "đã hoàn tất" như một đơn thường (xem App\Core\Events)
            Events::dispatch('order.placed', [
                'order_id' => $orderId,
                'user_id'  => $created->userId,
                'channel'  => $channelType,
            ]);
            // Bước hoàn tất chung (cộng lượt bán, trừ kho) chạy như đơn KHÔNG gắn tài khoản: phần cộng điểm / chi tiêu / xét hạng
            // của onCompleted() dành cho đơn website, còn điểm của đơn quầy gắn tài khoản do CounterPointsService cộng riêng
            // theo D-28 (listener order.completed bên dưới), nên không bao giờ cộng hai lần.
            $withoutCustomer         = clone $created;
            $withoutCustomer->userId = null;
            $this->onCompleted($withoutCustomer, $now, $staffId);
            Events::dispatch('order.completed', ['order_id' => $orderId, 'user_id' => $created->userId, 'actor_id' => $staffId]);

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
        // Giới hạn là tham số "order_cancel_reason_max_length" (config/settings/nen.php), mặc định 200
        $maxReason = Settings::int('order_cancel_reason_max_length');
        if (mb_strlen($reason) > $maxReason) {
            throw new ValidationException('Lý do huỷ tối đa ' . $maxReason . ' ký tự.');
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
                    'Tiệm đã nhận đơn nên bạn không tự huỷ được nữa. Vui lòng gọi ' . Settings::get('store_phone') . ' để được hỗ trợ.'
                );
            }
            return $this->changeStatus($order->id, 'cancelled', $userId, 'Khách huỷ: ' . $reason, 'customer');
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
                $cart->add($item->productId, $item->choiceIdList(), min($item->quantity, CartService::maxQuantityPerLine()), $item->note);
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
            if ($order !== null && !$order->hasReceivedMoney() && in_array('cancelled', $this->allowedNextStatuses($order), true)) {
                $this->changeStatus($order->id, 'cancelled', null, self::PAYMENT_EXPIRED_REASON, 'system');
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
