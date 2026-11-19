<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Session;

/** Chỉ cho người đã đăng nhập đi tiếp; chưa đăng nhập thì chuyển tới trang đăng nhập rồi quay lại. */
class AuthMiddleware
{
    public function handle(): void
    {
        if (!Auth::check()) {
            Session::set('intended_url', $_SERVER['REQUEST_URI'] ?? '/');
            redirect('/dang-nhap');
        }
    }
}
