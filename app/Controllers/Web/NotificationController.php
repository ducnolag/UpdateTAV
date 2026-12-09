<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\Shared\MailQueue;

/** Tuỳ chọn nhận thông báo của khách trong hồ sơ: bật / tắt email báo đơn đổi trạng thái (UC-2.12). */
class NotificationController extends Controller
{
    /** POST /tai-khoan/thong-bao */
    public function update(): void
    {
        $enabled = ($_POST['order_status_email'] ?? '') === '1';
        (new MailQueue())->setStatusEmailEnabled((int) Auth::id(), $enabled);
        flash('success', $enabled
            ? 'Đã bật email báo trạng thái đơn hàng.'
            : 'Đã tắt email báo trạng thái đơn hàng. Bạn vẫn nhận thư khi đơn bị huỷ và thư biên nhận thanh toán.');
        redirect('/tai-khoan');
    }
}
