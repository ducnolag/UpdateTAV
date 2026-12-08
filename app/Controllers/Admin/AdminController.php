<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\Order\AdminOrderService;
use App\Services\Account\AuthService;

/**
 * Phần dùng chung của các controller trang quản trị: bọc view trong layout quản trị,
 * đọc dữ liệu form/URL, quay lại form kèm thông báo và dữ liệu vừa nhập.
 * Việc kiểm tra quyền nằm ở middleware khai báo trong config/routes.php.
 */
abstract class AdminController extends Controller
{
    /**
     * Hiển thị một view quản trị; layout cần biết người đang đăng nhập để in tên và lọc menu theo vai trò,
     * và số đơn đang chờ để in sẵn huy hiệu ở mục "Đơn hàng" (sau đó admin.js tự cập nhật).
     */
    protected function admin(string $view, array $data = []): void
    {
        $this->view($view, $data + [
            'adminUser'  => (new AuthService())->currentUser(),
            'adminRole'  => Auth::role(),
            'orderPulse' => (new AdminOrderService())->pulse(),
        ], 'layouts/admin');
    }

    protected function notFound(): void
    {
        http_response_code(404);
        $this->admin('admin/not_found', ['title' => 'Không tìm thấy']);
    }

    /** Tham số {id} trên URL -> số nguyên dương; sai dạng trả về 0 (không bản ghi nào có id 0). */
    protected function id(string $value): int
    {
        return ctype_digit($value) && strlen($value) <= 10 ? (int) $value : 0;
    }

    /** Tham số trên URL dạng chuỗi; bỏ qua nếu bị gửi dạng mảng (?q[]=...). */
    protected function query(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    protected function input(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    protected function wantsJson(): bool
    {
        return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }

    protected function done(string $to, string $message): void
    {
        flash('success', $message);
        redirect($to);
    }

    /** Quay lại form kèm thông báo lỗi và dữ liệu đã nhập để điền lại. */
    protected function fail(string $to, string $message, array $old = []): void
    {
        flash('error', $message);
        if ($old) {
            flash('_old', $old);
        }
        redirect($to);
    }

    /**
     * Dữ liệu form vừa gửi để điền lại khi có lỗi: mọi trường dạng chuỗi, trừ token và mật khẩu.
     * "_submitted" giúp view phân biệt ô đánh dấu bị bỏ trống với lần mở form đầu tiên.
     */
    protected function oldInput(array $extra = []): array
    {
        $old = ['_submitted' => '1'];
        foreach ($_POST as $key => $value) {
            if (is_string($value) && $key !== '_csrf' && stripos((string) $key, 'password') === false) {
                $old[$key] = mb_substr($value, 0, 6000);
            }
        }
        return $extra + $old;
    }

    /**
     * Trang để quay về sau thao tác trên danh sách (giữ nguyên bộ lọc, số trang đang xem).
     * Chỉ nhận đường dẫn nội bộ bắt đầu bằng $default để không bị lợi dụng chuyển hướng ra ngoài.
     */
    protected function backTo(string $default): string
    {
        $back = $this->input('_back');
        $ok   = $back === $default || strncmp($back, $default . '?', strlen($default) + 1) === 0;
        return $ok && strpbrk($back, "\r\n\\") === false ? $back : $default;
    }
}
