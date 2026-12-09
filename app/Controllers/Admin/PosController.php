<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Order\AdminOrderService;
use App\Services\Pos\AdminPosService;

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

    /** Tính thử đơn đang soạn (JSON): các dòng khuyến mãi / mã giảm giá và tổng tiền, cùng cách tính với lúc lưu. */
    public function preview(): void
    {
        try {
            $result = $this->pos->preview($_POST);
        } catch (ValidationException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
            return;
        }
        $rows = [];
        foreach ($result['rows'] as $row) {
            $rows[] = [
                'kind'   => $row['kind'],
                'label'  => $row['label'],
                'amount' => ($row['amount'] < 0 ? '-' : '') . money(abs($row['amount'])),
            ];
        }
        $this->json([
            'ok'           => true,
            'rows'         => $rows,
            'total'        => money($result['total']),
            'discount'     => $result['discount'],
            'coupon_error' => $result['coupon_error'],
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
