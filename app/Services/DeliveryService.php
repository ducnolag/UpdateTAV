<?php
namespace App\Services;

use App\Core\ValidationException;
use App\Models\Order;
use App\Repositories\DeliveryRepository;
use App\Repositories\OrderRepository;

/**
 * Nghiệp vụ giao hàng và tiền COD.
 *
 *  Quầy:      phân công người giao cho đơn giao tận nơi (đổi người được tới trước khi bắt đầu giao),
 *             xác nhận đã nhận tiền COD người giao nộp về.
 *  Người giao: chỉ thấy và chỉ thao tác được trên đơn ĐƯỢC PHÂN CÔNG CHO MÌNH:
 *             bắt đầu giao -> giao xong (COD: ghi nhận đã thu tiền) hoặc giao thất bại (bắt buộc lý do).
 *
 * Mọi thay đổi trạng thái đều đi qua OrderService::changeStatus nên luật vòng đời đơn chỉ nằm một nơi.
 */
class DeliveryService
{
    private const MAX_REASON_LENGTH = 200;

    private DeliveryRepository $repo;
    private OrderRepository $orders;
    private OrderService $orderService;

    public function __construct(?DeliveryRepository $repo = null, ?OrderRepository $orders = null, ?OrderService $orderService = null)
    {
        $this->repo         = $repo ?? new DeliveryRepository();
        $this->orders       = $orders ?? new OrderRepository();
        $this->orderService = $orderService ?? new OrderService($this->orders);
    }

    // ------------------------------------------------------------------
    // Quầy: phân công
    // ------------------------------------------------------------------

    /** @return array<int, string> */
    public function shippers(): array
    {
        return $this->repo->activeShippers();
    }

    /** Đơn còn được phân công / đổi người giao: giao tận nơi, chưa bắt đầu giao, chưa kết thúc. */
    public function canAssign(Order $order): bool
    {
        return $order->isDelivery() && in_array($order->status, ['confirmed', 'preparing'], true);
    }

    /** @throws ValidationException */
    public function assign(int $orderId, int $shipperId, int $staffId): Order
    {
        if (!$this->repo->isActiveShipper($shipperId)) {
            throw new ValidationException('Vui lòng chọn một nhân viên giao hàng đang hoạt động.');
        }
        return $this->orders->transaction(function () use ($orderId, $shipperId, $staffId): Order {
            $order = $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            if (!$this->canAssign($order)) {
                throw new ValidationException('Chỉ phân công được đơn giao tận nơi đã xác nhận và chưa bắt đầu giao.');
            }
            $name = $this->shippers()[$shipperId] ?? ('#' . $shipperId);
            $this->orders->setShipper($order->id, $shipperId);
            $this->orders->addHistory(
                $order->id,
                $order->status,
                $staffId,
                ($order->shipperId === null ? 'Phân công giao cho ' : 'Đổi người giao sang ') . $name,
                date('Y-m-d H:i:s')
            );
            ActivityLog::record('order.assign', 'order', $order->id, $order->code . ': giao cho ' . $name);
            return $this->orders->findById($order->id);
        });
    }

    // ------------------------------------------------------------------
    // Người giao
    // ------------------------------------------------------------------

    /** Dữ liệu trang "Đơn giao của tôi". */
    public function board(int $shipperId): array
    {
        $active = $this->repo->ordersOfShipper($shipperId, true);
        $ids    = array_map(static function (Order $o): int { return $o->id; }, $active);
        return [
            'active'    => $active,
            'done'      => $this->repo->ordersOfShipper($shipperId, false),
            'summaries' => $this->orders->itemSummaries($ids),
            'cashHeld'  => $this->repo->cashHeldBy($shipperId),
        ];
    }

    /** Nhận hàng đi giao: Đang chuẩn bị -> Đang giao. */
    public function start(int $orderId, int $shipperId): Order
    {
        $this->ownOrder($orderId, $shipperId, 'preparing');
        return $this->orderService->changeStatus($orderId, 'shipping', $shipperId, 'Người giao nhận hàng đi giao');
    }

    /** Giao xong: Đang giao -> Hoàn tất. Đơn COD được ghi nhận "người giao đã thu tiền" (OrderService). */
    public function complete(int $orderId, int $shipperId): Order
    {
        $order = $this->ownOrder($orderId, $shipperId);
        $note  = $order->paymentMethod === 'cod' && !$order->isPaid()
            ? 'Đã giao, người giao thu ' . money($order->total) . ' tiền mặt'
            : 'Đã giao cho khách';
        return $this->orderService->changeStatus($orderId, 'completed', $shipperId, $note);
    }

    /** Giao thất bại (không liên lạc được, khách từ chối nhận...): bắt buộc lý do; quầy sẽ xem và kết thúc đơn. */
    public function fail(int $orderId, int $shipperId, $reason): Order
    {
        $reason = AdminInput::text($reason, 'lý do giao thất bại', 3, self::MAX_REASON_LENGTH);
        $this->ownOrder($orderId, $shipperId);
        $order = $this->orderService->changeStatus($orderId, 'failed', $shipperId, $reason);
        ActivityLog::record('order.delivery_failed', 'order', $orderId, $order->code . ': ' . $reason);
        return $order;
    }

    /** Người giao chỉ thao tác được trên đơn của chính mình (chặn sửa id trên URL/form). */
    private function ownOrder(int $orderId, int $shipperId, string $expectedStatus = 'shipping'): Order
    {
        $order = $orderId > 0 ? $this->orders->findById($orderId) : null;
        if ($order === null || $order->shipperId !== $shipperId) {
            throw new ValidationException('Không tìm thấy đơn được phân công cho bạn.');
        }
        if ($order->status !== $expectedStatus) {
            // Bấm lặp hoặc quầy vừa đổi trạng thái: báo rõ đơn đang ở đâu thay vì lỗi chuyển trạng thái chung chung
            throw new ValidationException('Đơn ' . $order->code . ' đang ở trạng thái "' . $order->statusLabel() . '", thao tác này không còn áp dụng.');
        }
        return $order;
    }

    // ------------------------------------------------------------------
    // Quầy: đối soát tiền COD
    // ------------------------------------------------------------------

    public function codBoard(): array
    {
        return [
            'pending' => $this->repo->handovers(true),
            'recent'  => $this->repo->handovers(false),
            'totals'  => $this->repo->pendingTotals(),
        ];
    }

    /** @throws ValidationException khi khoản này không tồn tại hoặc đã được xác nhận trước đó */
    public function confirmHandover(int $handoverId, int $staffId): array
    {
        $handover = $handoverId > 0 ? $this->repo->findHandover($handoverId) : null;
        if ($handover === null) {
            throw new ValidationException('Không tìm thấy khoản tiền COD này.');
        }
        if (!$this->repo->confirmHandover($handoverId, $staffId, date('Y-m-d H:i:s'))) {
            throw new ValidationException('Khoản tiền của đơn ' . $handover['code'] . ' đã được xác nhận trước đó.');
        }
        ActivityLog::record('cod.handover', 'order', (int) $handover['order_id'], $handover['code'] . ': nhận ' . money((int) $handover['amount']));
        return $handover;
    }
}
