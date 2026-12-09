<?php
namespace App\Middleware;

use App\Controllers\Api\ApiController;
use App\Services\Shared\RateLimiter;
use App\Services\System\ApiKeyService;
use App\Services\System\Settings;

/**
 * Cổng vào Web API /api/v1 (UC-7.9), chạy trước ApiV1Controller. Thứ tự kiểm tra theo HĐ-7.9:
 *   1. phương thức phải là GET                                   -> 405
 *   2. header "Authorization: Bearer <khoá>": khoá có, chưa thu hồi, chưa hết hạn -> 401
 *   3. khoá đủ quyền với địa chỉ này                             -> 403
 *   4. khoá chưa vượt số yêu cầu mỗi phút (tham số api_rate_limit_per_minute, mặc định 60) -> 429
 *
 *   new ApiAuthMiddleware('menu')     địa chỉ cần quyền đọc thực đơn
 *   new ApiAuthMiddleware('orders')   địa chỉ cần quyền đọc đơn hàng
 *   new ApiAuthMiddleware()           chỉ cần khoá hợp lệ (địa chỉ không tồn tại, trả 404 sau khi đã kiểm tra khoá)
 */
class ApiAuthMiddleware
{
    private const WINDOW_SECONDS = 60;

    /** Khoá đã qua kiểm tra trong request này: id, name, scope. */
    private static ?array $key = null;

    private ?string $scope;

    public function __construct(?string $scope = null)
    {
        $this->scope = $scope;
    }

    public function handle(): void
    {
        ApiController::stateless();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            ApiController::methodNotAllowed();
        }

        $plain = $this->bearerToken();
        if ($plain === null) {
            ApiController::fail(
                'missing_key',
                'Thiếu khoá API. Gửi kèm header "Authorization: Bearer <khoá>".',
                ['WWW-Authenticate' => 'Bearer']
            );
        }

        $keys   = new ApiKeyService();
        $result = $keys->verify($plain);
        if (!$result['ok']) {
            $messages = [
                'invalid_key' => 'Khoá API không đúng.',
                'key_revoked' => 'Khoá API đã bị thu hồi.',
                'key_expired' => 'Khoá API đã hết hạn. Hãy xin chủ tiệm cấp khoá mới.',
            ];
            ApiController::fail($result['error'], $messages[$result['error']], ['WWW-Authenticate' => 'Bearer']);
        }
        $key = $result['key'];

        if ($this->scope !== null && !ApiKeyService::allows($key['scope'], $this->scope)) {
            ApiController::fail('forbidden', 'Khoá API này không có quyền đọc dữ liệu ở địa chỉ này.');
        }

        // Đếm theo từng khoá, trong 60 giây gần nhất
        $limit   = max(1, Settings::int('api_rate_limit_per_minute'));
        $counter = 'api-key:' . $key['id'];
        if (RateLimiter::tooMany($counter, $limit, self::WINDOW_SECONDS)) {
            ApiController::fail(
                'rate_limited',
                'Khoá API đã gửi quá ' . $limit . ' yêu cầu trong một phút. Hãy thử lại sau.',
                ['Retry-After' => (string) self::WINDOW_SECONDS]
            );
        }
        RateLimiter::hit($counter, self::WINDOW_SECONDS);

        self::$key = $key;
    }

    /** Khoá đã qua kiểm tra trong request này (null nếu handle() chưa chạy). */
    public static function key(): ?array
    {
        return self::$key;
    }

    /** Khoá trong header "Authorization: Bearer <khoá>"; null nếu không có hoặc sai dạng. */
    private function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        if ($header === null && function_exists('getallheaders')) {
            foreach (getallheaders() ?: [] as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    $header = $value;
                    break;
                }
            }
        }
        if (!is_string($header) || !preg_match('/^Bearer\s+(\S+)\s*$/i', $header, $m)) {
            return null;
        }
        return $m[1];
    }
}
