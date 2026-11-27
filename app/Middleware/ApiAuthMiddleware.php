<?php
namespace App\Middleware;

use App\Services\ApiTokenService;

/**
 * Bảo vệ route Web API: đọc header "Authorization: Bearer <token>", kiểm tra token;
 * sai hoặc thiếu thì trả 401 dạng JSON (không chuyển hướng tới trang đăng nhập như website).
 */
class ApiAuthMiddleware
{
    /** @var array{id: int, user_id: int}|null token của request hiện tại */
    private static ?array $current = null;

    public function handle(): void
    {
        $token = self::bearerToken();
        $auth  = (new ApiTokenService())->authenticate($token);
        if ($auth === null) {
            http_response_code(401);
            header('WWW-Authenticate: Bearer realm="api", error="invalid_token"');
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'data'  => null,
                'error' => [
                    'code'    => 'unauthorized',
                    'message' => $token === null ? 'Thiếu header Authorization: Bearer <token>.' : 'Token không hợp lệ, đã hết hạn hoặc đã bị thu hồi.',
                ],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        self::$current = $auth;
    }

    public static function userId(): int
    {
        return (int) (self::$current['user_id'] ?? 0);
    }

    public static function tokenId(): int
    {
        return (int) (self::$current['id'] ?? 0);
    }

    /** Lấy token từ header Authorization (Apache chạy PHP dạng CGI có thể đặt ở REDIRECT_HTTP_AUTHORIZATION). */
    private static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($header === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    $header = $value;
                }
            }
        }
        return preg_match('/^Bearer\s+(\S+)$/i', trim((string) $header), $m) ? $m[1] : null;
    }
}
