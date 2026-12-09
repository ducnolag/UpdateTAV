<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Order\AdminOrderService;

/**
 * Giao dịch chưa khớp (UC-2.15): tiền đã về nhưng hệ thống không tự ghi cho đơn nào (khách ghi sai nội dung, chuyển thiếu,
 * tiền về sau hạn hoặc khi đơn đã huỷ). Nhân viên xem danh sách và gắn từng giao dịch vào đơn đang chờ tiền.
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
        $this->done(self::BASE, 'Đã xác nhận thanh toán: giao dịch được gắn vào đơn ' . $order->code . '. Đơn đang ở "' . $order->statusLabel() . '".');
    }
}
