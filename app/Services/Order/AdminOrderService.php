<?php
namespace App\Services\Order;


use App\Services\Catalog\InventoryService;
use App\Services\System\Settings;
use App\Services\Shared\VietnameseNumber;
use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Models\Order;
use App\Models\Refund;
use App\Repositories\Order\AdminOrderRepository;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PaymentRepository;
use App\Repositories\Promotion\PricingRepository;

/**
 * Nghiệp vụ màn hình Đơn hàng của trang quản trị (UC-2.14): danh sách có bộ lọc, chi tiết đơn, các thao tác của nhân viên
 * (chuyển trạng thái, huỷ, xác nhận đã nhận tiền; hoàn tiền ở RefundService), phân công người giao (UC-2.17), xử lý đơn giao thất bại
 * (UC-2.19: giao lại, kết thúc đơn), báo đơn mới và giao dịch ngân hàng chưa khớp.
 *
 * Lớp này KHÔNG tự đổi trạng thái hay thanh toán: mọi thay đổi đi qua OrderService/PaymentService để luật vòng đời
 * đơn hàng chỉ nằm ở một nơi; ở đây chỉ kiểm tra dữ liệu nhập, ghi nhật ký thao tác và gom dữ liệu cho view.
 */
class AdminOrderService
{
    private const MAX_REASON_LENGTH = 200;
    private const ADDRESS_MIN_LENGTH = 5;
    private const ADDRESS_MAX_LENGTH = 255;

    /**
     * Nhãn nút cho từng bước chuyển trạng thái. "Xác nhận đơn" đưa đơn qua "Đã xác nhận" rồi vào "Đang chuẩn bị" ngay trong
     * một lần bấm (D-109); nút "Bắt đầu chuẩn bị" chỉ còn hiện với đơn cũ đang dừng ở "Đã xác nhận".
     */
    public const ACTION_LABELS = [
        'confirmed' => 'Xác nhận đơn',
        'preparing' => 'Bắt đầu chuẩn bị',
        'shipping'  => 'Đã giao cho tài xế',
        'completed' => 'Hoàn tất',
    ];

    private AdminOrderRepository $repo;
    private OrderRepository $orders;
    private OrderService $orderService;
    private PaymentService $payments;
    private ?DeliveryService $delivery = null;

    /** Số đơn mỗi trang danh sách (tham số "admin_orders_per_page", mặc định 20). */
    public static function perPage(): int
    {
        return max(1, Settings::int('admin_orders_per_page'));
    }

    /** Chu kỳ (giây) trang quản trị hỏi máy chủ để báo đơn mới (tham số "admin_order_pulse_seconds", mặc định 20). */
    public static function pulseSeconds(): int
    {
        return max(1, Settings::int('admin_order_pulse_seconds'));
    }

    /** Độ dài tối thiểu của lý do huỷ / kết thúc đơn (tham số "order_reason_min_length", mặc định 3). */
    public static function reasonMinLength(): int
    {
        return max(1, Settings::int('order_reason_min_length'));
    }

    /** Độ dài tối đa của lý do huỷ / kết thúc đơn (tham số "order_cancel_reason_max_length", mặc định 200). */
    public static function reasonMaxLength(): int
    {
        return max(self::reasonMinLength(), Settings::int('order_cancel_reason_max_length'));
    }

    public function __construct(
        ?AdminOrderRepository $repo = null,
        ?OrderRepository $orders = null,
        ?OrderService $orderService = null,
        ?PaymentService $payments = null
    ) {
        $this->repo         = $repo ?? new AdminOrderRepository();
        $this->orders       = $orders ?? new OrderRepository();
        $this->orderService = $orderService ?? new OrderService($this->orders);
        $this->payments     = $payments ?? new PaymentService(null, $this->orders, $this->orderService);
    }

    // ------------------------------------------------------------------
    // Danh sách
    // ------------------------------------------------------------------

    /**
     * Một trang đơn hàng theo bộ lọc trên URL; giá trị lọc sai dạng thì bỏ qua.
     *
     * @param array $query trang-thai, kenh, thanh-toan, tt-thanh-toan, tu, den, q, cho-kiem-tra
     */
    public function list(array $query, int $page): array
    {
        // Đơn chuyển khoản quá hạn được huỷ trước khi liệt kê, để hàng chờ không còn đơn "ma"
        $this->orderService->expireOverduePayments();

        $channels = [];
        foreach ($this->repo->channels() as $channel) {
            $channels[$channel->id] = $channel;
        }

        $text   = static function ($value): string { return is_string($value) ? trim($value) : ''; };
        $status = $text($query['trang-thai'] ?? '');
        $method = $text($query['thanh-toan'] ?? '');
        $paid   = $text($query['tt-thanh-toan'] ?? '');
        $chan   = $text($query['kenh'] ?? '');
        $filter = [
            'status'         => isset(Order::STATUS_LABELS[$status]) ? $status : null,
            'channel_id'     => ctype_digit($chan) && isset($channels[(int) $chan]) ? (int) $chan : null,
            'payment_method' => isset(Order::PAYMENT_METHOD_LABELS[$method]) ? $method : null,
            'payment_status' => isset(Order::PAYMENT_STATUS_LABELS[$paid]) ? $paid : null,
            'from'           => $this->dateOrNull($text($query['tu'] ?? '')),
            'to'             => $this->dateOrNull($text($query['den'] ?? '')),
            'keyword'        => mb_substr($text($query['q'] ?? ''), 0, 100),
            'awaiting'       => $text($query['cho-kiem-tra'] ?? '') === '1',
        ];

        $perPage    = self::perPage();
        $total      = $this->repo->count($filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);
        // Đơn "Giao thất bại" luôn ở đầu danh sách kèm lý do (UC-2.19), rồi tới đơn khách báo đã chuyển khoản
        $rows       = $total === 0 ? [] : $this->repo->search($filter, $perPage, ($page - 1) * $perPage);

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = $row['order']->id;
        }

        return [
            'rows'         => $rows,
            'summaries'    => $this->orders->itemSummaries($ids),
            'total'        => $total,
            'page'         => $page,
            'totalPages'   => $totalPages,
            'filter'       => $filter,
            'statusCounts' => $this->repo->statusCounts($filter),
            'channels'     => $channels,
            'pulse'        => $this->repo->pulse(),
        ];
    }

    // ------------------------------------------------------------------
    // Chi tiết
    // ------------------------------------------------------------------

    /** Mọi dữ liệu của trang chi tiết đơn; null nếu đơn không tồn tại. */
    public function detail(int $id): ?array
    {
        if ($id < 1 || $this->repo->find($id) === null) {
            return null;
        }
        $this->orderService->expireOverduePayments(null, $id);

        $order   = $this->repo->find($id);
        $payment = $this->repo->latestPayment($id);
        $refunds = new RefundService(null, $this->orders);
        // Đơn chuyển khoản còn chờ tiền: thao tác chính là xác nhận đã nhận tiền, chưa được xử lý các bước khác
        $awaitingMoney = $payment !== null && $payment->isPending() && $order->status !== 'cancelled';

        $allowed = $this->orderService->allowedNextStatuses($order);
        $next    = [];
        if (!$awaitingMoney) {
            foreach ($allowed as $status) {
                if ($status !== 'cancelled' && $this->staffMayMove($order, $status)) {
                    $next[$status] = self::ACTION_LABELS[$status] ?? Order::STATUS_LABELS[$status];
                }
            }
        }
        $failed = $order->status === Order::STATUS_FAILED;

        $items = $this->orders->itemsOf($id);
        return [
            'order'             => $order,
            'items'             => $items,
            // Giá vốn ước tính theo định mức và giá vốn bình quân hiện tại (chỉ món có định mức)
            'cost'              => (new InventoryService())->orderCost($id, $items),
            'payment'           => $payment,
            'canPrintReceipt'   => $this->canPrintReceipt($order),
            'history'           => $this->repo->history($id),
            'bankTransactions'  => $this->repo->bankTransactionsOfOrder($id),
            'nextStatuses'      => $next,
            'canConfirmPayment' => $awaitingMoney,
            // Đơn giao thất bại không huỷ bằng nút "Huỷ đơn" mà đi qua "Kết thúc đơn" (UC-2.19)
            'canCancel'         => !$failed && in_array('cancelled', $allowed, true),
            // Thanh toán và hoàn tiền (UC-2.15, UC-2.16): mọi lần yêu cầu thanh toán, giao dịch chưa khớp nhận ra là của đơn,
            // sổ tiền hoàn (thực trả đã xác minh, đã hoàn, đang giữ, còn được hoàn) và các khoản hoàn của đơn
            'payments'          => (new PaymentRepository())->allOfOrder($id),
            'mismatched'        => (new PaymentRepository())->mismatchedOfOrder($id),
            'refundSummary'     => $refunds->summary($order),
            'refunds'           => $refunds->ofOrder($id),
            'refundMethods'     => array_intersect_key(Refund::METHOD_LABELS, array_flip(RefundService::PAYOUT_METHODS)),
            'refundResults'     => RefundService::RESULT_LABELS,
            'refundNoteMax'     => RefundService::NOTE_MAX_LENGTH,
            // Giữ khoản hoàn mới: chỉ cho đơn đã huỷ có khoản thu đã xác minh (UC-2.16); đơn sàn hoàn qua sàn
            'canRefund'         => $order->status === 'cancelled' && $refunds->collected($order) > 0,
            'reasonMin'         => self::reasonMinLength(),
            'reasonMax'         => self::reasonMaxLength(),
            'delivery'          => $order->isDelivery() ? $this->deliveryDetail($order) : null,
            'failed'            => $failed ? $this->failedDetail($order) : null,
        ];
    }

    /**
     * Phần giao hàng của trang chi tiết đơn giao tận nơi (UC-2.17): người giao đang làm ca kèm số đơn đang cầm,
     * sổ phân công, và đơn đang ở bước nào của việc giao.
     */
    private function deliveryDetail(Order $order): array
    {
        $canAssign = $order->status === Order::STATUS_PREPARING;
        return [
            'canAssign'        => $canAssign,
            'shippers'         => $canAssign ? $this->delivery()->shippersOnShift() : [],
            'maxOrders'        => DeliveryService::maxActiveOrders(),
            'assignments'      => $this->delivery()->assignmentsOf($order->id),
            // Đơn đang giao do người giao của quán cầm: người giao báo kết quả ở trang Giao hàng (UC-2.18)
            'awaitingShipper'  => $order->status === Order::STATUS_SHIPPING && $order->shipperId !== null,
            // Đơn đang giao bằng tài xế ngoài: nhân viên ghi kết quả thay
            'canReportFailure' => $order->status === Order::STATUS_SHIPPING && $order->externalDriver,
            'failReasons'      => DeliveryService::FAIL_REASONS,
            // Tài xế ngoài: hãng để chọn, thông tin lần giao hiện tại và còn sửa được không (trước khi đơn hoàn tất / kết thúc)
            'carriers'         => DeliveryService::EXTERNAL_CARRIERS,
            'external'         => $this->delivery()->externalDriverOf($order),
            'canEditExternal'  => $order->externalDriver
                && in_array($order->status, [Order::STATUS_PREPARING, Order::STATUS_SHIPPING, Order::STATUS_FAILED], true),
            // Đơn COD đang giao bằng tài xế ngoài: số tiền nhân viên phải xác nhận đã nhận từ tài xế khi bấm "Hoàn tất" (0: không hỏi)
            'codToReceive'     => $order->status === Order::STATUS_SHIPPING && $order->externalDriver && $order->paymentMethod === 'cod'
                ? $order->amountToCollect() : 0,
            // Tên nhân viên đã nhận tiền COD từ tài xế ngoài (đơn đã hoàn tất)
            'codReceiverName'  => $this->delivery()->codReceiverName($order),
        ];
    }

    /** Phần xử lý đơn giao thất bại của trang chi tiết (UC-2.19): lý do, lượt giao lại còn lại, khu vực để đổi địa chỉ. */
    private function failedDetail(Order $order): array
    {
        return [
            'reasonLabel'     => DeliveryService::failReasonLabel($order->failureReason, $order->failureNote),
            'canRedeliver'    => $this->orderService->canRedeliver($order),
            'redeliveryCount' => $order->redeliveryCount,
            'maxRedeliveries' => OrderService::maxRedeliveries(),
            'zones'           => (new PricingRepository())->activeZones(),
            'contactResults'  => OrderService::CONTACT_RESULTS,
            // Số lần bom hàng đã ghi cho tài khoản khách (null: đơn không gắn tài khoản)
            'noShowCount'     => $order->userId === null ? null : $this->orders->noShowCountOf($order->userId),
        ];
    }

    /**
     * Nhân viên có được tự bấm chuyển đơn sang $status không (ngoài luật vòng đời của OrderService):
     *  - "Đang giao": chỉ khi đơn đã có người giao (UC-2.17);
     *  - "Hoàn tất" của đơn đang giao do người giao của quán cầm: người giao báo kết quả ở UC-2.18, nhân viên không bấm thay.
     */
    private function staffMayMove(Order $order, string $status): bool
    {
        if ($status === Order::STATUS_SHIPPING) {
            return $order->hasCourier();
        }
        if ($status === Order::STATUS_COMPLETED && $order->status === Order::STATUS_SHIPPING) {
            return $order->shipperId === null;
        }
        return true;
    }

    private function delivery(): DeliveryService
    {
        return $this->delivery ?? ($this->delivery = new DeliveryService(null, $this->orders, $this->orderService));
    }

    /** Dữ liệu in hoá đơn; null nếu đơn không tồn tại. */
    public function receipt(int $id): ?array
    {
        $order = $id < 1 ? null : $this->repo->find($id);
        if ($order === null) {
            return null;
        }
        if (!$this->canPrintReceipt($order)) {
            throw new ValidationException('Chỉ in hoá đơn sau khi đã xác nhận thanh toán đơn trả trước.');
        }
        return [
            'order'  => $order,
            'items'  => $this->orders->itemsOf($id),
            'title'  => Settings::get('receipt_title'),
            'phones' => Settings::get('receipt_phones'),
            'footer' => Settings::get('receipt_footer'),
            'words'  => VietnameseNumber::money($order->total),
        ];
    }

    private function canPrintReceipt(Order $order): bool
    {
        return !$order->isPrepaidTransfer() || $order->hasReceivedMoney();
    }

    // ------------------------------------------------------------------
    // Thao tác của nhân viên
    // ------------------------------------------------------------------

    /**
     * Chuyển đơn sang bước kế tiếp. Luật chuyển do OrderService::changeStatus kiểm tra;
     * huỷ đơn phải dùng cancel() vì cần lý do.
     *
     * @throws ValidationException
     */
    public function changeStatus(int $id, string $status, int $staffId, bool $codReceived = false): Order
    {
        if (!isset(self::ACTION_LABELS[$status])) {
            throw new ValidationException('Trạng thái đơn hàng không hợp lệ.');
        }
        $before = $this->mustFind($id);
        $this->refusePlatformOrder($before);
        if ($status === Order::STATUS_COMPLETED && !$this->staffMayMove($before, $status)) {
            throw new ValidationException('Đơn đang do người giao ' . ($before->shipperName ?? '') . ' giao: người giao báo kết quả ở trang Giao hàng.');
        }
        if ($status === Order::STATUS_COMPLETED && $before->externalDriver) {
            // Đơn đi tài xế ngoài: đơn COD phải xác nhận đã nhận đủ tiền từ tài xế ($codReceived) mới hoàn tất được
            $order = $this->delivery()->completeExternal($id, $staffId, $codReceived)['order'];
        } else {
            $order = $this->orderService->changeStatus($id, $status, $staffId, null);
            if ($status === Order::STATUS_CONFIRMED && in_array(Order::STATUS_PREPARING, $this->orderService->allowedNextStatuses($order), true)) {
                // Một lần bấm "Xác nhận đơn" = nhận đơn và vào bếp luôn (D-109); lịch sử vẫn có đủ hai mốc
                $order = $this->orderService->changeStatus($id, Order::STATUS_PREPARING, $staffId, 'Vào chuẩn bị ngay sau khi xác nhận');
            }
        }
        $this->orders->setStaffIfEmpty($id, $staffId);

        ActivityLog::record('order.status', 'order', $id, $order->code . ': ' . $before->statusLabel() . ' -> ' . $order->statusLabel());
        return $order;
    }

    /** Nhân viên huỷ đơn, bắt buộc có lý do (khách đọc được lý do này trên trang đơn hàng). */
    public function cancel(int $id, $reason, int $staffId): Order
    {
        // Độ dài 3-200 ký tự là tham số "order_reason_min_length" và "order_cancel_reason_max_length"
        $reason = AdminInput::text($reason, 'lý do huỷ đơn', self::reasonMinLength(), self::reasonMaxLength());
        $before = $this->mustFind($id);
        $this->refusePlatformOrder($before);
        if ($before->status === Order::STATUS_FAILED) {
            throw new ValidationException('Đơn đang "Giao thất bại": hãy chọn "Giao lại" hoặc "Kết thúc đơn".');
        }
        $order = $this->orderService->changeStatus($id, 'cancelled', $staffId, 'Tiệm huỷ: ' . $reason, 'staff');
        $this->orders->setStaffIfEmpty($id, $staffId);

        ActivityLog::record('order.cancel', 'order', $id, $order->code . ': ' . $reason . ($order->isPaid() || $order->isPartiallyRefunded() ? ' (đơn đã thanh toán, cần hoàn tiền)' : ''));
        return $order;
    }

    /**
     * "Xác nhận đã nhận tiền" cho đơn trả trước đang chờ (UC-2.15): đánh dấu đã thanh toán, ghi người xác nhận,
     * chuyển đơn sang "Đã xác nhận" và xếp thư biên nhận (UC-2.8).
     */
    public function confirmPayment(int $id, int $staffId): Order
    {
        $order   = $this->mustFind($id);
        $payment = $this->repo->latestPayment($id);
        if ($order->status === Order::STATUS_CANCELLED) {
            throw new ValidationException('Đơn hàng đã bị huỷ nên không xác nhận thanh toán được.');
        }
        if ($order->hasReceivedMoney()) {
            throw new ValidationException('Đơn hàng đã được ghi nhận thanh toán nên không xác nhận thanh toán được.');
        }
        if ($payment === null || !$payment->isPending()) {
            throw new ValidationException('Đơn này không có yêu cầu thanh toán nào đang chờ nên không xác nhận thanh toán được.');
        }
        $this->payments->confirmManually($payment->id, $staffId);
        $this->orders->setStaffIfEmpty($id, $staffId);

        ActivityLog::record('order.payment_confirm', 'order', $id, $order->code . ': đã nhận ' . money($payment->amount));
        return $this->mustFind($id);
    }

    // Hoàn tiền (UC-2.16) nằm ở RefundService / Admin\RefundController: giữ khoản trước khi chi, xác nhận kết quả theo mã khoản hoàn.

    // ------------------------------------------------------------------
    // Phân công người giao (UC-2.17)
    // ------------------------------------------------------------------

    /** Phân công hoặc đổi người giao của quán cho đơn; luật ở DeliveryService::assign(). */
    public function assignShipper(int $id, $shipperId, int $staffId): Order
    {
        $shipperId = is_string($shipperId) && ctype_digit($shipperId) && strlen($shipperId) <= 10 ? (int) $shipperId : 0;
        if ($shipperId < 1) {
            throw new ValidationException('Vui lòng chọn người giao.');
        }
        $order = $this->delivery()->assign($id, $shipperId, $staffId);
        $this->orders->setStaffIfEmpty($id, $staffId);
        return $this->mustFind($order->id);
    }

    /** Không có ai làm ca: chuyển đơn sang tài xế ngoài (hãng bắt buộc; tên, số điện thoại tài xế và phí thuê bổ sung sau được). */
    public function assignExternalDriver(int $id, $carrier, $driverName, $driverPhone, $fee, int $staffId): Order
    {
        $order = $this->delivery()->assignExternal($id, $staffId, $carrier, $driverName, $driverPhone, $fee);
        if ($order->status === Order::STATUS_PREPARING) {
            // Tài xế ngoài được gọi khi món đã xong và nhận hàng ngay: đơn sang "Đang giao" luôn, không cần bấm thêm (D-109)
            $order = $this->orderService->changeStatus($id, Order::STATUS_SHIPPING, $staffId, 'Tài xế ngoài đã nhận hàng');
        }
        $this->orders->setStaffIfEmpty($id, $staffId);
        return $order;
    }

    /** Sửa hãng, tên, số điện thoại tài xế ngoài và phí thuê của lần giao hiện tại (trước khi đơn hoàn tất). */
    public function updateExternalDriver(int $id, $carrier, $driverName, $driverPhone, $fee, int $staffId): Order
    {
        return $this->delivery()->updateExternalDriver($id, $staffId, $carrier, $driverName, $driverPhone, $fee);
    }

    /** Nhân viên ghi "Giao thất bại" thay cho tài xế ngoài. */
    public function reportExternalFailure(int $id, $reason, $note, int $staffId): Order
    {
        return $this->delivery()->failByStaff($id, $staffId, $reason, $note);
    }

    // ------------------------------------------------------------------
    // Xử lý đơn giao thất bại (UC-2.19)
    // ------------------------------------------------------------------

    /**
     * "Giao lại": đơn về "Đang chuẩn bị" để phân công lại. Khách đổi địa chỉ thì nhân viên sửa địa chỉ / khu vực
     * ngay ở form này; khác khu vực thì OrderService tính lại phí giao.
     *
     * @param mixed $address địa chỉ trên form (để trống: giữ địa chỉ cũ)
     * @param mixed $zoneId  khu vực trên form (để trống: giữ khu vực cũ)
     */
    public function redeliver(int $id, $address, $zoneId, int $staffId): Order
    {
        $this->mustFind($id);
        $address = AdminInput::text($address, 'địa chỉ giao hàng', 0, self::ADDRESS_MAX_LENGTH);
        if ($address !== '' && mb_strlen($address) < self::ADDRESS_MIN_LENGTH) {
            throw new ValidationException('Địa chỉ giao hàng quá ngắn, vui lòng ghi rõ số nhà, tên đường.');
        }
        $zoneId = is_string($zoneId) && ctype_digit($zoneId) && strlen($zoneId) <= 10 ? (int) $zoneId : null;

        $order = $this->orderService->redeliver($id, $staffId, $address === '' ? null : $address, $zoneId);
        $this->orders->setStaffIfEmpty($id, $staffId);

        ActivityLog::record(
            'delivery.redeliver',
            'order',
            $id,
            $order->code . ': giao lại lần ' . $order->redeliveryCount . '/' . OrderService::maxRedeliveries() . ', giao tới ' . $order->fullAddress()
        );
        return $order;
    }

    /**
     * "Kết thúc đơn": đơn giao thất bại sang "Đã huỷ" kèm lý do, kết quả liên hệ khách và việc lỗi có do khách không;
     * lỗi do khách thì ghi 1 lần bom hàng vào tài khoản khách (D-74).
     *
     * @param mixed $reason        lý do kết thúc (3-200 ký tự theo tham số)
     * @param mixed $contactResult khoá của OrderService::CONTACT_RESULTS
     * @param mixed $customerFault "1": lỗi do khách; "0": lỗi do tiệm hoặc người giao
     * @return array{order: Order, noShow: bool} noShow: vừa ghi 1 lần bom hàng cho khách
     */
    public function endFailedDelivery(int $id, $reason, $contactResult, $customerFault, int $staffId): array
    {
        $reason        = AdminInput::text($reason, 'lý do kết thúc đơn', self::reasonMinLength(), self::reasonMaxLength());
        $contactResult = AdminInput::choice($contactResult, array_keys(OrderService::CONTACT_RESULTS), 'kết quả liên hệ khách');
        if ($customerFault !== '1' && $customerFault !== '0') {
            throw new ValidationException('Vui lòng chọn lỗi có phải do khách hay không.');
        }
        $this->mustFind($id);
        $hadNoShow = $this->orders->hasNoShow($id);

        $order = $this->orderService->endFailedDelivery($id, $staffId, $reason, $contactResult, $customerFault === '1');
        $this->orders->setStaffIfEmpty($id, $staffId);
        $noShow = !$hadNoShow && $this->orders->hasNoShow($id);

        ActivityLog::record(
            'delivery.end',
            'order',
            $id,
            $order->code . ': ' . OrderService::CONTACT_RESULTS[$contactResult] . ' - ' . $reason . ($order->isPaid() ? ' (đơn đã thanh toán, cần hoàn tiền)' : '')
        );
        if ($noShow) {
            ActivityLog::record('customer.no_show', 'user', $order->userId, 'Đơn ' . $order->code . ': ' . $reason);
        }
        return ['order' => $order, 'noShow' => $noShow];
    }

    // ------------------------------------------------------------------
    // Báo đơn mới
    // ------------------------------------------------------------------

    /** @return array{pending: int, notified: int, latest_id: int, failed: int} xem AdminOrderRepository::pulse() */
    public function pulse(): array
    {
        return $this->repo->pulse();
    }

    // ------------------------------------------------------------------
    // Giao dịch ngân hàng chưa khớp
    // ------------------------------------------------------------------

    /** Một trang giao dịch tiền vào chưa khớp đơn, kèm các đơn đang chờ tiền để chọn khi gắn. */
    public function unmatched(int $page): array
    {
        $perPage    = self::perPage();
        $total      = $this->repo->countUnmatchedTransactions();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);

        $transactions = $total === 0 ? [] : $this->repo->unmatchedTransactions($perPage, ($page - 1) * $perPage);
        return [
            'transactions' => $transactions,
            // Đơn hệ thống nhận ra và lý do không tự khớp của từng giao dịch (theo id giao dịch)
            'mismatches'   => (new PaymentRepository())->mismatchInfo(array_column($transactions, 'id')),
            'waiting'      => $this->repo->ordersAwaitingTransfer(),
            'total'        => $total,
            'page'         => $page,
            'totalPages'   => $totalPages,
        ];
    }

    /**
     * Gắn giao dịch chưa khớp vào đơn có mã $orderCode rồi xác nhận thanh toán cho đơn đó.
     *
     * @throws ValidationException
     */
    public function attachTransaction(int $transactionId, $orderCode, int $staffId): Order
    {
        $code = strtoupper(trim(is_string($orderCode) ? $orderCode : ''));
        if ($code === '') {
            throw new ValidationException('Vui lòng chọn đơn hàng để gắn giao dịch.');
        }
        $orderId = preg_match('/^[A-Z0-9]{6,20}$/', $code) ? $this->repo->idByCode($code) : null;
        if ($orderId === null) {
            throw new ValidationException('Không tìm thấy đơn hàng có mã "' . mb_substr($code, 0, 20) . '".');
        }
        $transaction = $transactionId < 1 ? null : $this->repo->findTransaction($transactionId);
        if ($transaction === null) {
            throw new ValidationException('Không tìm thấy giao dịch ngân hàng.');
        }

        $this->payments->attachBankTransaction($transactionId, $orderId, $staffId);
        $this->orders->setStaffIfEmpty($orderId, $staffId);

        ActivityLog::record(
            'bank.attach',
            'order',
            $orderId,
            'Gắn giao dịch #' . $transactionId . ' (' . money((int) $transaction['amount']) . ') vào đơn ' . $code
        );
        return $this->mustFind($orderId);
    }

    // ------------------------------------------------------------------

    /**
     * Đơn sàn nhận tự động (UC-3.3, orders.via_api = 1) chỉ đổi trạng thái qua luồng riêng của PlatformOrderService
     * (Nhận đơn -> Sẵn sàng -> "Đã giao tài xế", mỗi bước báo về sàn) và chỉ huỷ khi sàn báo huỷ.
     * Các nút chung (chuyển trạng thái, huỷ) bị từ chối ở đây, không chỉ ẩn ở giao diện.
     *
     * @throws ValidationException
     */
    private function refusePlatformOrder(Order $order): void
    {
        if ($order->viaApi) {
            throw new ValidationException(
                'Đơn ' . $order->code . ' nhận tự động từ sàn: chỉ xử lý bằng các nút "Nhận đơn", "Sẵn sàng", "Đã giao tài xế" của đơn sàn; '
                . 'tiệm không tự đổi trạng thái hay huỷ đơn này (đơn chỉ huỷ khi sàn báo huỷ).'
            );
        }
    }

    private function mustFind(int $id): Order
    {
        $order = $id < 1 ? null : $this->repo->find($id);
        if ($order === null) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        return $order;
    }

    private function dateOrNull(string $value): ?string
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
