<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\Support\LoyaltyService;

/** Trang "Điểm & ưu đãi" của khách và thao tác đổi điểm lấy mã giảm giá. */
class LoyaltyController extends Controller
{
    public function index(): void
    {
        $page = filter_var($_GET['trang'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $this->view('account/points', (new LoyaltyService())->page((int) Auth::id(), $page) + ['title' => 'Điểm & ưu đãi']);
    }

    public function redeem(string $couponId): void
    {
        $id = ctype_digit($couponId) && strlen($couponId) <= 10 ? (int) $couponId : 0;
        try {
            $coupon = (new LoyaltyService())->redeem((int) Auth::id(), $id);
            flash('success', 'Đã đổi điểm lấy mã ' . $coupon->code . '. Mã đã nằm trong ví, nhập mã ở trang thanh toán để dùng.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/tai-khoan/diem');
    }
}
