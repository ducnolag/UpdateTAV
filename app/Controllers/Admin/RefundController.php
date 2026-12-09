<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\Refund;
use App\Models\User;
use App\Services\Order\AdminOrderService;
use App\Services\Order\RefundService;

/**
 * Hoàn tiền (UC-2.16; chủ tiệm và nhân viên): giữ khoản hoàn cho đơn đã huỷ trước khi chi, xác nhận kết quả chi theo mã
 * khoản hoàn, và sổ hoàn tiền dùng chung với sự cố (UC-4.10, D-86). Hệ thống chỉ ghi sổ, không tự chuyển tiền.
 */
class RefundController extends AdminController
{
    private const BASE       = '/admin/hoan-tien';
    private const ORDER_BASE = '/admin/don-hang';

    private RefundService $refunds;

    public function __construct()
    {
        $this->refunds = new RefundService();
    }

    /** Sổ hoàn tiền: mọi khoản hoàn, lọc theo trạng thái. */
    public function index(): void
    {
        $this->admin('admin/refunds/index', $this->refunds->ledger($this->query('trang-thai'), (int) $this->query('trang'), AdminOrderService::perPage()) + [
            'title'    => 'Sổ hoàn tiền',
            'active'   => 'refunds',
            'statuses' => Refund::STATUS_LABELS,
            'results'  => RefundService::RESULT_LABELS,
            'isOwner'  => Auth::role() === User::ROLE_OWNER,
        ]);
    }

    /** Giữ một khoản hoàn cho đơn đã huỷ (nhập số tiền, hình thức, ghi chú) và cấp mã khoản hoàn trước khi chi. */
    public function store(string $id): void
    {
        $id   = $this->id($id);
        $back = self::ORDER_BASE . '/' . $id;
        try {
            $refund = $this->refunds->hold($id, $this->input('amount'), $this->input('method'), $this->input('note'), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($id < 1 ? self::ORDER_BASE : $back, $e->getMessage(), $this->oldInput());
        }
        $this->done($back, 'Đã giữ khoản hoàn ' . $refund->code . ' (' . money($refund->amount) . ', ' . $refund->methodLabel()
            . '). Hãy chi đúng một lần theo mã này rồi xác nhận kết quả.');
    }

    /** Xác nhận kết quả chi của một khoản đã giữ: Đã chi / Chưa chi / Chưa rõ. */
    public function resolve(string $id): void
    {
        $id   = $this->id($id);
        $back = $this->backAfterResolve();
        try {
            $outcome = $this->refunds->resolve($id, $this->input('result'), $this->input('reference'), (int) Auth::id(), Auth::role() === User::ROLE_OWNER);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $refund = $outcome['refund'];
        $label  = $refund->code . ' (' . money($refund->amount) . ')';
        if (!$outcome['changed']) {
            $this->done($back, 'Khoản hoàn ' . $label . ' đã ở trạng thái "' . $refund->statusLabel() . '" từ trước, không ghi sổ lần hai.');
        }
        if ($refund->status === Refund::STATUS_REFUNDED) {
            $this->done($back, 'Đã ghi "Đã hoàn" cho khoản ' . $label . '.');
        }
        if ($refund->status === Refund::STATUS_RELEASED) {
            $this->done($back, 'Đã huỷ khoản giữ ' . $label . ' sau khi xác nhận chưa chi.');
        }
        $this->done($back, 'Khoản hoàn ' . $label . ' chuyển sang "Chờ đối soát": vẫn giữ hạn mức, không chi lại.');
    }

    /** Quay lại trang đơn hàng (thao tác từ trang đơn) hoặc sổ hoàn tiền (giữ bộ lọc). Chỉ nhận đường dẫn nội bộ. */
    private function backAfterResolve(): string
    {
        $back = $this->input('_back');
        if (preg_match('#^' . self::ORDER_BASE . '/\d{1,10}$#', $back)) {
            return $back;
        }
        return $this->backTo(self::BASE);
    }
}
