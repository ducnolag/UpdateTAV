<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\View;

/** Chỉ cho các vai trò được liệt kê đi tiếp, ví dụ: new RoleMiddleware('owner', 'staff'). */
class RoleMiddleware
{
    private array $roles;

    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }

    public function handle(): void
    {
        (new AuthMiddleware())->handle();

        if (!in_array(Auth::role(), $this->roles, true)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Không có quyền truy cập']);
            exit;
        }
    }
}
