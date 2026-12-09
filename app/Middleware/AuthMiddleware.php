<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Session;
use App\Models\User;
use App\Repositories\Account\UserRepository;

/**
 * Chỉ cho người đã đăng nhập đi tiếp; chưa đăng nhập thì chuyển tới trang đăng nhập rồi quay lại.
 *
 * Session chỉ nhớ id người dùng, nên tài khoản vừa bị khoá hoặc bị xoá vẫn còn phiên cũ. Vì thế mỗi request
 * vào trang cần đăng nhập đọc lại tài khoản một lần (một câu truy vấn theo khoá chính) và đăng xuất nếu
 * tài khoản không còn dùng được. Kết quả được giữ lại trong request để AdminMiddleware/RoleMiddleware không đọc lại.
 */
class AuthMiddleware
{
    /** Tài khoản đã kiểm tra trong request này. */
    private static ?User $user = null;

    public function handle(): void
    {
        if (!Auth::check()) {
            Session::set('intended_url', $_SERVER['REQUEST_URI'] ?? '/');
            redirect('/dang-nhap');
        }
        if (self::$user !== null && self::$user->id === Auth::id()) {
            return;
        }

        $user = (new UserRepository())->findById((int) Auth::id());
        if ($user === null || $user->isLocked()) {
            Auth::logout();
            flash('error', 'Tài khoản đã bị khoá hoặc không còn tồn tại.');
            redirect('/dang-nhap');
        }
        self::$user = $user;
    }

    /** Tài khoản đang đăng nhập, đã được handle() đọc từ CSDL trong request này (null nếu handle() chưa chạy). */
    public static function user(): ?User
    {
        return self::$user;
    }
}
