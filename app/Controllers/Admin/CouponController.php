<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Models\Coupon;
use App\Services\Promotion\AdminCouponService;

/** Quản lý mã giảm giá (chỉ chủ tiệm). */
class CouponController extends AdminController
{
    private const BASE = '/admin/ma-giam-gia';

    private AdminCouponService $coupons;

    public function __construct()
    {
        $this->coupons = new AdminCouponService();
    }

    public function index(): void
    {
        $list = $this->coupons->list($this->query('q'), (int) $this->query('trang'));
        $this->admin('admin/coupons/index', $list + [
            'schedules' => $this->coupons->schedules($list['coupons']),
            'title'  => 'Mã giảm giá',
            'active' => 'coupons',
            'now'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->coupons->create($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã thêm mã giảm giá.');
    }

    public function edit(string $id): void
    {
        $coupon = $this->coupons->find($this->id($id));
        if ($coupon === null) {
            $this->notFound();
            return;
        }
        $this->form($coupon);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->coupons->update($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã cập nhật mã giảm giá.');
    }

    public function toggle(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $coupon = $this->coupons->setActive($this->id($id), $this->input('active') === '1');
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã ' . ($coupon->isActive ? 'bật' : 'tắt') . ' mã ' . $coupon->code . '.');
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo(self::BASE);
        $id   = $this->id($id);
        try {
            $coupon  = $this->coupons->find($id);
            $deleted = $this->coupons->delete($id);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        if (!$deleted) {
            $this->done($back, 'Mã ' . $coupon->code . ' đã có người dùng nên đã tắt, không xoá.');
        }
        $this->done($back, 'Đã xoá mã giảm giá.');
    }

    private function form(?Coupon $coupon): void
    {
        $this->admin('admin/coupons/form', [
            'title'        => $coupon === null ? 'Thêm mã giảm giá' : 'Sửa mã giảm giá',
            'active'       => 'coupons',
            'coupon'       => $coupon,
            'types'        => Coupon::TYPES,
            // Mã đã có người dùng / nằm trong ví: khoá chữ mã; số bản trong ví giúp chủ tiệm đặt tổng lượt cho đúng
            'isUsed'       => $coupon !== null && $this->coupons->isUsed($coupon),
            'walletCopies' => $coupon === null ? 0 : $this->coupons->unusedWalletCopies($coupon->id),
            'schedule'     => $coupon === null ? null : $this->coupons->schedule($coupon->id),
        ]);
    }
}
