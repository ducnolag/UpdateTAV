<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Models\User;
use App\Services\System\Notifier;

/**
 * Chuông thông báo ở thanh đầu trang quản trị (App\Services\System\Notifier): bấm một thông báo thì đánh dấu đã đọc
 * rồi mở liên kết của nó; "Đánh dấu đã đọc tất cả". Mỗi người chỉ thao tác được trên thông báo của chính mình.
 */
class NotificationController extends AdminController
{
    /** POST /admin/thong-bao/{id}/mo */
    public function open(string $id): void
    {
        $link = Notifier::open($this->id($id), (int) Auth::id());
        redirect($link ?? $this->back());
    }

    /** POST /admin/thong-bao/doc-tat-ca */
    public function readAll(): void
    {
        Notifier::markAllRead((int) Auth::id());
        redirect($this->back());
    }

    /** Trang đang xem lúc bấm (ô ẩn _back); chỉ nhận đường dẫn nội bộ, sai thì về trang mở đầu của vai trò. */
    private function back(): string
    {
        $back = $this->input('_back');
        $ok   = $back !== '' && $back[0] === '/' && strncmp($back, '//', 2) !== 0
            && strlen($back) <= 500 && strpbrk($back, "\r\n\\") === false;
        return $ok ? $back : User::homePath(Auth::role());
    }
}
