<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\AdminOrderService;
use App\Services\AdminPosService;

/** Bán tại quầy (chủ tiệm và nhân viên): chọn món, tạo đơn đã thanh toán, rồi in hoá đơn. */
class PosController extends AdminController
{
    private const BASE = '/admin/ban-hang';

    private AdminPosService $pos;

    public function __construct()
    {
        $this->pos = new AdminPosService();
    }

    public function index(): void
    {
        // ?don=<id>: đơn vừa tạo, để hiện lời báo thành công kèm nút in hoá đơn
        $created = null;
        $orderId = $this->id($this->query('don'));
        if ($orderId > 0) {
            $receipt = (new AdminOrderService())->receipt($orderId);
            $created = $receipt === null ? null : $receipt['order'];
        }

        $this->admin('admin/pos/index', $this->pos->screen() + [
            'title'   => 'Bán tại quầy',
            'active'  => 'pos',
            'created' => $created,
        ]);
    }

    public function store(): void
    {
        try {
            $order = $this->pos->createSale($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            // Giữ lại giỏ đang soạn (items_json) và các ô đã nhập để nhân viên không phải chọn lại món
            $this->fail(self::BASE, $e->getMessage(), $this->oldInput());
        }
        flash('success', 'Đã tạo đơn ' . $order->code . ' - ' . money($order->total) . '.');
        redirect(self::BASE . '?don=' . $order->id);
    }
}
