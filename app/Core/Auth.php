<?php
namespace App\Core;

/** Trạng thái đăng nhập của phiên hiện tại. Session chỉ giữ id và vai trò của người dùng. */
class Auth
{
    public static function check(): bool
    {
        return Session::get('user_id') !== null;
    }

    public static function id(): ?int
    {
        $id = Session::get('user_id');
        return $id === null ? null : (int) $id;
    }

    public static function role(): ?string
    {
        return Session::get('user_role');
    }

    public static function login(int $userId, string $role): void
    {
        Session::regenerate();              // đổi mã phiên để chống chiếm phiên
        Session::set('user_id', $userId);
        Session::set('user_role', $role);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        Session::regenerate();
    }
}
