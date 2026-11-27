<?php
namespace App\Services;

use App\Core\ValidationException;
use App\Models\Order;
use App\Repositories\AdminOrderRepository;
use App\Repositories\OrderRepository;

/**
 * Nghiệp vụ màn hình Đơn hàng của trang quản trị: danh sách có bộ lọc, chi tiết đơn, các thao tác của nhân viên
 * (chuyển trạng thái, huỷ, xác nhận đã nhận tiền, ghi nhận hoàn tiền), báo đơn mới và giao dịch ngân hàng chưa khớp.
 *
 * Lớp này KHÔNG tự đổi trạng thái hay thanh toán: mọi thay đổi đi qua OrderService/PaymentService để luật vòng đời
 * đơn hàng chỉ nằm ở một nơi; ở đây chỉ kiểm tra dữ liệu nhập, ghi nhật ký thao tác và gom dữ liệu cho view.
 */
class AdminOrderService
{
    public const PER_PAGE = 20;
    private const MAX_REASON_LENGTH = 200;

    /** Nhãn nút cho từng bước chuyển trạng thái. */
    public const ACTION_LABELS = [
        'confirmed' => 'Xác nhận đơn',
        'preparing' => 'Bắt đầu chuẩn bị',
        'shipping'  => 'Giao hàng',
        'completed' => 'Hoàn tất đơn',
    ];

    private AdminOrderRepository $repo;
    private OrderRepository $orders;
    private OrderService $orderService;
    private PaymentService $payments;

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

        $channels = $this->channelMap();
        $filter   = $this->filterFromQuery($query, $channels);

        $total      = $this->repo->count($filter);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);
        $rows       = $total === 0 ? [] : $this->repo->search($filter, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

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

    /**
     * Mọi đơn khớp bộ lọc hiện tại (tối đa $limit đơn) - dùng khi xuất file CSV.
     *
     * @return array[] mỗi phần tử: ['order' => Order, ...] như search()
     */
    public function rowsForExport(array $query, int $limit = 5000): array
    {
        return $this->repo->search($this->filterFromQuery($query, $this->channelMap()), $limit, 0);
    }

    private function channelMap(): array
    {
        $channels = [];
        foreach ($this->repo->channels() as $channel) {
            $channels[$channel->id] = $channel;
        }
        return $channels;
    }

    /** Bộ lọc danh sách đơn từ tham số URL; giá trị sai dạng thì bỏ qua. */
    private function filterFromQuery(array $query, array $channels): array
    {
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
        return $filter;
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

        $order    = $this->repo->find($id);
        $payment  = $this->repo->latestPayment($id);
        $delivery = new DeliveryService(null, $this->orders, $this->orderService);
        // Đơn chuyển khoản còn chờ tiền: thao tác chính là xác nhận đã nhận tiền, chưa được xử lý các bước khác
        $awaitingMoney = $payment !== null && $payment->isPending() && $order->status !== 'cancelled';

        $next = [];
        if (!$awaitingMoney) {
            foreach ($this->orderService->allowedNextStatuses($order) as $status) {
                // Huỷ có form riêng (cần lý do); "Giao thất bại" chỉ người giao được báo
                // Đơn giao tận nơi chưa có người giao: phải phân công trước rồi mới hiện nút "Giao hàng"
                $needsShipper = $status === 'shipping' && $order->isDelivery() && $order->shipperId === null;
                if ($status !== 'cancelled' && $status !== 'failed' && !$needsShipper) {
                    $next[$status] = self::ACTION_LABELS[$status] ?? Order::STATUS_LABELS[$status];
                }
            }
        }

        return [
            'order'             => $order,
            'items'             => $this->orders->itemsOf($id),
            'payment'           => $payment,
            'history'           => $this->repo->history($id),
            'bankTransactions'  => $this->repo->bankTransactionsOfOrder($id),
            'nextStatuses'      => $next,
            'canConfirmPayment' => $awaitingMoney,
            'canCancel'         => in_array('cancelled', $this->orderService->allowedNextStatuses($order), true),
            'canRefund'         => $order->status === 'cancelled' && $order->isPaid(),
            'canAssign'         => $delivery->canAssign($order),
            'shippers'          => $delivery->shippers(),
        ];
    }

    /** Dữ liệu in hoá đơn; null nếu đơn không tồn tại. */
    public function receipt(int $id): ?array
    {
        $order = $id < 1 ? null : $this->repo->find($id);
        if ($order === null) {
            return null;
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

    // ------------------------------------------------------------------
    // Thao tác của nhân viên
    // ------------------------------------------------------------------

    /**
     * Chuyển đơn sang bước kế tiếp. Luật chuyển do OrderService::changeStatus kiểm tra;
     * huỷ đơn phải dùng cancel() vì cần lý do.
     *
     * @throws ValidationException
     */
    public function changeStatus(int $id, string $status, int $staffId): Order
    {
        if (!isset(self::ACTION_LABELS[$status])) {
            throw new ValidationException('Trạng thái đơn hàng không hợp lệ.');
        }
        $before = $this->mustFind($id);
        $order  = $this->orderService->changeStatus($id, $status, $staffId, null);
        $this->orders->setStaffIfEmpty($id, $staffId);

        ActivityLog::record('order.status', 'order', $id, $order->code . ': ' . $before->statusLabel() . ' -> ' . $order->statusLabel());
        return $order;
    }

    /**
     * Nhân viên huỷ đơn, bắt buộc có lý do (khách đọc được lý do này trên trang đơn hàng).
     * Đơn còn "Chờ xác nhận" thì đây là TỪ CHỐI đơn; đơn "Giao thất bại" thì đây là KẾT THÚC đơn sau khi giao hỏng.
     */
    public function cancel(int $id, $reason, int $staffId): Order
    {
        $reason = AdminInput::text($reason, 'lý do huỷ đơn', 3, self::MAX_REASON_LENGTH);
        $before = $this->mustFind($id);
        $prefix = ['pending' => 'Tiệm từ chối: ', 'failed' => 'Giao thất bại, tiệm kết thúc đơn: '][$before->status] ?? 'Tiệm huỷ: ';
        $order  = $this->orderService->changeStatus($id, 'cancelled', $staffId, $prefix . $reason);
        $this->orders->setStaffIfEmpty($id, $staffId);

        $action = $before->status === 'pending' ? 'order.reject' : 'order.cancel';
        ActivityLog::record($action, 'order', $id, $order->code . ': ' . $reason . ($order->isPaid() ? ' (đơn đã thanh toán, cần hoàn tiền)' : ''));
        return $order;
    }

    /** "Xác nhận đã nhận tiền" cho đơn chuyển khoản đang chờ: đánh dấu đã thanh toán và xác nhận đơn. */
    public function confirmPayment(int $id, int $staffId): Order
    {
        $order   = $this->mustFind($id);
        $payment = $this->repo->latestPayment($id);
        if ($payment === null || !$payment->isPending()) {
            throw new ValidationException('Đơn này không có yêu cầu chuyển khoản nào đang chờ xác nhận.');
        }
        $this->payments->confirmManually($payment->id, $staffId);
        $this->orders->setStaffIfEmpty($id, $staffId);

        ActivityLog::record('order.payment_confirm', 'order', $id, $order->code . ': đã nhận ' . money($payment->amount));
        return $this->mustFind($id);
    }

    /** Ghi nhận đã hoàn tiền cho đơn bị huỷ sau khi đã thanh toán. */
    public function refund(int $id, $note, int $staffId): Order
    {
        $order = $this->mustFind($id);
        $note  = AdminInput::text($note, 'ghi chú hoàn tiền', 0, self::MAX_REASON_LENGTH);
        $this->payments->refund($id, $staffId, $note);

        ActivityLog::record('order.refund', 'order', $id, $order->code . ': hoàn ' . money($order->total) . ($note === '' ? '' : ' - ' . $note));
        return $this->mustFind($id);
    }

    // ------------------------------------------------------------------
    // Báo đơn mới
    // ------------------------------------------------------------------

    /** @return array{pending: int, notified: int, latest_id: int} xem AdminOrderRepository::pulse() */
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
        $total      = $this->repo->countUnmatchedTransactions();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'transactions' => $total === 0 ? [] : $this->repo->unmatchedTransactions(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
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
