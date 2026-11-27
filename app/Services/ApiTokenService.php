<?php
namespace App\Services;

use App\Core\ValidationException;
use App\Repositories\ApiTokenRepository;

/**
 * Xác thực Web API bằng Bearer token (khác với website dùng session + cookie):
 *  1. Ứng dụng gửi email + mật khẩu tới POST /api/v1/dang-nhap -> nhận token ngẫu nhiên 64 ký tự (chỉ hiện MỘT lần).
 *  2. Mỗi request sau gửi kèm header "Authorization: Bearer <token>"; không cần cookie, không cần CSRF token
 *     (trình duyệt không tự gửi header này nên trang web lạ không giả mạo được request).
 *  3. CSDL chỉ lưu SHA-256 của token, có hạn dùng và thu hồi được (đăng xuất).
 */
class ApiTokenService
{
    private const TTL_DAYS = 30;
    private const MAX_NAME_LENGTH = 100;

    private ApiTokenRepository $repo;

    public function __construct(?ApiTokenRepository $repo = null)
    {
        $this->repo = $repo ?? new ApiTokenRepository();
    }

    /**
     * @return array{token: string, token_type: string, expires_at: string, user: array}
     * @throws ValidationException sai email/mật khẩu, tài khoản bị khoá, sai quá nhiều lần
     */
    public function issue(string $email, string $password, string $deviceName): array
    {
        $user = (new AuthService())->verifyCredentials($email, $password);

        $name      = mb_substr(trim($deviceName) !== '' ? trim($deviceName) : 'Ứng dụng', 0, self::MAX_NAME_LENGTH);
        $token     = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + self::TTL_DAYS * 86400);
        $this->repo->create($user->id, $name, $this->hash($token), $expiresAt);

        return [
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_at' => date(DATE_ATOM, strtotime($expiresAt)),
            'user'       => ['id' => $user->id, 'full_name' => $user->fullName, 'email' => $user->email, 'role' => $user->role],
        ];
    }

    /** @return array{id: int, user_id: int}|null token hợp lệ, hoặc null */
    public function authenticate(?string $token): ?array
    {
        if ($token === null || !preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }
        $row = $this->repo->findValid($this->hash($token));
        if ($row === null) {
            return null;
        }
        $this->repo->touch((int) $row['id']);
        return ['id' => (int) $row['id'], 'user_id' => (int) $row['user_id']];
    }

    public function revoke(int $tokenId): void
    {
        $this->repo->revoke($tokenId);
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
