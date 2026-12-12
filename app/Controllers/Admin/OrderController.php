<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\Order;
use App\Services\Order\AdminOrderService;

/**
 * Quản lý đơn hàng (chủ tiệm và nhân viên, UC-2.14): danh sách, chi tiết, chuyển trạng thái, huỷ, xác nhận đã nhận tiền
 * (UC-2.15; hoàn tiền UC-2.16 ở RefundController), in hoá đơn, số liệu báo đơn mới cho admin.js; phân công người giao (UC-2.17) và xử lý đơn
 * giao thất bại (UC-2.19: giao lại, kết thúc đơn).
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
        $orderId = $this->id($id);
        try {
            $receipt = $this->orders->receipt($orderId);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $orderId, $e->getMessage());
            return;
        }
        if ($receipt === null) {
            $this->notFound();
            return;
        }
        $this->view('admin/orders/receipt', $receipt, null);
    }

    /** Số đơn đang chờ, số đơn khách đã báo chuyển khoản và id đơn mới nhất; admin.js gọi theo chu kỳ của tham số admin_order_pulse_seconds. */
    public function pulse(): void
    {
        header('Cache-Control: no-store');
        $this->json(['ok' => true] + $this->orders->pulse());
    }

    public function status(string $id): void
    {
        $id = $this->id($id);
        try {
            // cod_received: ô "Đã nhận đủ ... từ tài xế" của đơn COD đi tài xế ngoài khi bấm "Hoàn tất"
            $order = $this->orders->changeStatus($id, $this->input('status'), (int) Auth::id(), $this->input('cod_received') === '1');
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $this->done($this->back($id), 'Đã cập nhật trạng thái. Đơn ' . $order->code . ' đang ở "' . $order->statusLabel() . '".');
    }

    // ----- UC-2.17 Phân công người giao -----

    /** Phân công hoặc đổi người giao của quán cho đơn giao tận nơi đang chuẩn bị. */
    public function assign(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = $this->orders->assignShipper($id, $this->input('shipper_id'), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $this->done($this->back($id), 'Đã phân công đơn ' . $order->code . ' cho ' . $order->shipperName . '. Đơn hiện trên trang Giao hàng của người giao.');
    }

    /** Không có người giao nào làm ca: chuyển đơn sang tài xế ngoài (hãng bắt buộc; tài xế và phí thuê bổ sung sau được). */
    public function assignExternal(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = $this->orders->assignExternalDriver(
                $id, $_POST['carrier'] ?? null, $_POST['driver_name'] ?? null, $_POST['driver_phone'] ?? null, $_POST['driver_fee'] ?? null, (int) Auth::id()
            );
        } catch (ValidationException $e) {
            $this->fail($this->back($id) . '#giao-hang', $e->getMessage(), $this->oldInput());
        }
        $this->done(
            $this->back($id),
            'Đã chuyển đơn ' . $order->code . ' cho tài xế ngoài (hãng: ' . (Order::EXTERNAL_CARRIERS[$order->externalCarrier] ?? 'Khác')
            . '). Nhân viên bấm các bước giao của đơn này ở đây.'
        );
    }

    /** Sửa hãng, tài xế và phí thuê của tài xế ngoài (trước khi đơn hoàn tất). */
    public function updateExternal(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->orders->updateExternalDriver(
                $id, $_POST['carrier'] ?? null, $_POST['driver_name'] ?? null, $_POST['driver_phone'] ?? null, $_POST['driver_fee'] ?? null, (int) Auth::id()
            );
        } catch (ValidationException $e) {
            $this->fail($this->back($id) . '#giao-hang', $e->getMessage(), $this->oldInput());
        }
        $this->done($this->back($id), 'Đã lưu thông tin tài xế ngoài.');
    }

    /** Nhân viên ghi "Giao thất bại" thay cho tài xế ngoài. */
    public function deliveryFailed(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->orders->reportExternalFailure($id, $_POST['reason'] ?? null, $_POST['note'] ?? null, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage());
        }
        $this->done($this->back($id), 'Đã ghi giao thất bại. Hãy gọi khách rồi chọn "Giao lại" hoặc "Kết thúc đơn".');
    }

    // ----- UC-2.19 Xử lý đơn giao thất bại -----

    public function redeliver(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = $this->orders->redeliver($id, $_POST['address'] ?? null, $_POST['zone_id'] ?? null, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->back($id), $e->getMessage(), ['address' => mb_substr($this->input('address'), 0, 255)]);
        }
        $this->done($this->back($id), 'Đơn ' . $order->code . ' đã về "' . $order->statusLabel() . '", chờ phân công lại người giao.');
    }

    public function endDelivery(string $id): void
    {
        $id = $this->id($id);
        try {
            $result = $this->orders->endFailedDelivery(
                $id, $_POST['reason'] ?? null, $_POST['contact_result'] ?? null, $_POST['customer_fault'] ?? null, (int) Auth::id()
            );
        } catch (ValidationException $e) {
            // Lý do sai độ dài: quay lại form kèm dữ liệu vừa nhập
            $this->fail($this->back($id), $e->getMessage(), [
                'reason'         => mb_substr($this->input('reason'), 0, 500),
                'contact_result' => $this->input('contact_result'),
                'customer_fault' => $this->input('customer_fault'),
            ]);
        }
        $message = 'Đã kết thúc đơn ' . $result['order']->code . '.';
        if ($result['noShow']) {
            $message .= ' Đã ghi 1 lần bom hàng vào tài khoản khách.';
        }
        if ($result['order']->isPaid()) {
            $message .= ' Đơn đã thanh toán: hãy lập khoản hoàn tiền cho khách ở khối "Hoàn tiền" của đơn.';
        }
        $this->done($this->back($id), $message);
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
            $message .= ' Đơn đã thanh toán: hãy lập khoản hoàn tiền cho khách ở khối "Hoàn tiền" của đơn.';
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
        $this->done($this->back($id), 'Đã xác nhận thanh toán cho đơn ' . $order->code . '. Đơn đang ở "' . $order->statusLabel() . '".');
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
