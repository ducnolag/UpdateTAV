<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Order\AdminOrderService;

/**
 * Giao dịch ngân hàng chưa khớp (tiền đã về nhưng hệ thống không tự nhận ra đơn nào, ví dụ khách ghi sai nội dung):
 * nhân viên xem danh sách và gắn từng giao dịch vào đơn đang chờ tiền.
 */
class BankTransactionController extends AdminController
{
    private const BASE = '/admin/giao-dich';

    private AdminOrderService $orders;

    public function __construct()
    {
        $this->orders = new AdminOrderService();
    }

    public function index(): void
    {
        $this->admin('admin/transactions/index', $this->orders->unmatched((int) $this->query('trang')) + [
            'title'  => 'Giao dịch chưa khớp',
            'active' => 'transactions',
        ]);
    }

    public function attach(string $id): void
    {
        try {
            $order = $this->orders->attachTransaction($this->id($id), $_POST['order_code'] ?? null, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã gắn giao dịch vào đơn ' . $order->code . ' và xác nhận thanh toán. Đơn đang ở "' . $order->statusLabel() . '".');
    }
}
