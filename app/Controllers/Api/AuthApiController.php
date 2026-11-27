<?php
namespace App\Controllers\Api;

use App\Core\ValidationException;
use App\Middleware\ApiAuthMiddleware;
use App\Repositories\UserRepository;
use App\Services\ApiTokenService;

class AuthApiController extends ApiController
{
    /** POST /api/v1/dang-nhap  {"email", "password", "device_name"?} -> token Bearer */
    public function login(): void
    {
        $body = $this->body();
        try {
            $result = (new ApiTokenService())->issue(
                (string) ($body['email'] ?? ''),
                (string) ($body['password'] ?? ''),
                (string) ($body['device_name'] ?? '')
            );
        } catch (ValidationException $e) {
            $this->error('invalid_credentials', $e->getMessage(), 401);
            return;
        }
        $this->ok($result, [], 201);
    }

    /** GET /api/v1/toi: thông tin tài khoản của token */
    public function me(): void
    {
        $user = (new UserRepository())->findById(ApiAuthMiddleware::userId());
        $this->ok([
            'id'        => $user->id,
            'full_name' => $user->fullName,
            'email'     => $user->email,
            'role'      => $user->role,
        ]);
    }

    /** POST /api/v1/dang-xuat: thu hồi token đang dùng */
    public function logout(): void
    {
        (new ApiTokenService())->revoke(ApiAuthMiddleware::tokenId());
        $this->ok(['revoked' => true]);
    }
}
