<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Order\AdminOrderService;
use App\Services\Pos\AdminPosService;

/**
 * Bán tại quầy (UC-3.1; chủ tiệm và nhân viên): mở nhiều tab đơn, tìm và gắn tài khoản khách để tích điểm,
 * chọn món, tính tiền ở máy chủ theo giá niêm yết, tạo đơn đã thanh toán rồi mời in hoá đơn.
 */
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
        // ?don=<id>: đơn vừa tạo, để hiện lời báo thành công kèm nút in hoá đơn;
        // ?tab=<id tab>: tab đơn vừa lưu xong, admin-pos.js đóng tab đó, các tab khác giữ nguyên
        $created = null;
        $orderId = $this->id($this->query('don'));
        if ($orderId > 0) {
            $receipt = (new AdminOrderService())->receipt($orderId);
            $created = $receipt === null ? null : $receipt['order'];
        }

        $this->admin('admin/pos/index', $this->pos->screen() + [
            'title'    => 'Bán tại quầy',
            'active'   => 'pos',
            'created'  => $created,
            'savedTab' => $created !== null ? $this->tabId($this->query('tab')) : '',
            'staffId'  => (int) Auth::id(),
        ]);
    }

    /** Tính lại tiền đơn đang soạn ở máy chủ theo giá niêm yết (JSON); admin-pos.js gọi sau mỗi thay đổi. */
    public function preview(): void
    {
        header('Cache-Control: no-store');
        try {
            $result = $this->pos->preview($_POST);
        } catch (ValidationException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
            return;
        }
        $this->json([
            'ok'       => true,
            'lines'    => $result['lines'],
            'total'    => $result['total'],
            'quantity' => $result['quantity'],
            'fee'      => $result['fee'],
            'points'   => $result['points'],
        ]);
    }

    /** Tìm tài khoản khách hàng theo số điện thoại để gắn vào đơn (JSON): tên, email che bớt, số điểm. */
    public function customers(): void
    {
        header('Cache-Control: no-store');
        try {
            $result = $this->pos->findCustomers($_POST['phone'] ?? null);
        } catch (ValidationException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
            return;
        }
        $this->json(['ok' => true] + $result);
    }

    public function store(): void
    {
        try {
            $result = $this->pos->createSale($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            // Báo lỗi và giữ nguyên giỏ đang soạn: các tab đơn nằm ở trình duyệt (admin-pos.js) nên không mất gì;
            // dữ liệu form vẫn gửi lại để dựng lại đơn khi trình duyệt không lưu được tab
            $this->fail(self::BASE, $e->getMessage(), $this->oldInput());
        }
        $order   = $result['order'];
        $message = 'Đã tạo đơn ' . $order->code . ' - ' . money($order->total) . '.';
        if ($result['customer'] !== null) {
            $message .= $result['points'] > 0
                ? ' Đã cộng ' . $result['points'] . ' điểm cho ' . $result['customer']['name'] . '.'
                : ' Đã gắn tài khoản ' . $result['customer']['name'] . ' (đơn này chưa đủ để cộng điểm).';
        }
        flash('success', $message);
        $tab = $this->tabId($this->input('tab_id'));
        redirect(self::BASE . '?don=' . $order->id . ($tab === '' ? '' : '&tab=' . $tab));
    }

    /** Id tab đơn do admin-pos.js sinh (chữ thường và số); sai dạng thì bỏ qua. */
    private function tabId(string $value): string
    {
        return preg_match('/^[a-z0-9]{1,24}$/', $value) ? $value : '';
    }
}
