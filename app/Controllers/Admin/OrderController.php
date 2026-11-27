<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\Order;
use App\Services\AdminOrderService;

/**
 * Quản lý đơn hàng (chủ tiệm và nhân viên): danh sách, chi tiết, chuyển trạng thái, huỷ, xác nhận đã nhận tiền,
 * ghi nhận hoàn tiền, in hoá đơn, và số liệu báo đơn mới cho admin.js.
 */
class OrderController extends AdminController
{
    private const BASE = '/admin/don-hang';

    private AdminOrderService $orders;

    public function __construct()
    {
        $this->orders = new AdminOrderService();
    }

    public function index(): void
    {
        $result = $this->orders->list($_GET, (int) $this->query('trang'));

        $this->admin('admin/orders/index', $result + [
            'title'          => 'Đơn hàng',
            'active'         => 'orders',
            'statuses'       => Order::STATUS_LABELS,
            'paymentMethods' => Order::PAYMENT_METHOD_LABELS,
            'paymentStatuses' => Order::PAYMENT_STATUS_LABELS,
            'orderPulse'     => $result['pulse'],
        ]);
    }

    public function show(string $id): void
    {
        $detail = $this->orders->detail($this->id($id));
        if ($detail === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/orders/show', $detail + [
            'title'  => 'Đơn ' . $detail['order']->code,
            'active' => 'orders',
        ]);
    }

    /** Trang in hoá đơn khổ 80mm: không có khung quản trị, tự mở hộp thoại in. */
    public function receipt(string $id): void
    {
        $receipt = $this->orders->receipt($this->id($id));
        if ($receipt === null) {
            $this->notFound();
            return;
        }
        $this->view('admin/orders/receipt', $receipt, null);
    }

    /** Số đơn đang chờ, số đơn khách đã báo chuyển khoản và id đơn mới nhất; admin.js gọi mỗi ~20 giây. */
    public function pulse(): void
    {
        header('Cache-Control: no-store');
        $this->json(['ok' => true] + $this->orders->pulse());
    }

    public function status(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = $this->orders->changeStatus($id, $this->input('status'), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $this->done($this->back($id), 'Đơn ' . $order->code . ' đã chuyển sang "' . $order->statusLabel() . '".');
    }

    public function cancel(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = $this->orders->cancel($id, $_POST['reason'] ?? null, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $message = 'Đã huỷ đơn ' . $order->code . '.';
        if ($order->isPaid()) {
            $message .= ' Đơn đã thanh toán: hãy hoàn tiền cho khách rồi bấm "Đã hoàn tiền".';
        }
        $this->done($this->back($id), $message);
    }

    public function confirmPayment(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = $this->orders->confirmPayment($id, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $this->done($this->back($id), 'Đã xác nhận nhận tiền cho đơn ' . $order->code . '. Đơn chuyển sang "' . $order->statusLabel() . '".');
    }

    public function refund(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = $this->orders->refund($id, $_POST['note'] ?? null, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $this->done($this->back($id), 'Đã ghi nhận hoàn tiền cho đơn ' . $order->code . '.');
    }

    /** Phân công / đổi nhân viên giao hàng cho đơn giao tận nơi. */
    public function assign(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = (new \App\Services\DeliveryService())->assign($id, (int) $this->input('shipper_id'), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $this->done($this->back($id), 'Đã phân công giao đơn ' . $order->code . '.');
    }

    /** Sau thao tác: quay lại danh sách (giữ bộ lọc) nếu thao tác từ danh sách, còn không thì về trang chi tiết đơn. */
    private function back(int $id): string
    {
        if ($this->input('_back') !== '' || $id < 1) {
            return $this->backTo(self::BASE);
        }
        return self::BASE . '/' . $id;
    }
}
