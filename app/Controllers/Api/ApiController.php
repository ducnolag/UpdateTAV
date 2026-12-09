<?php
namespace App\Controllers\Api;

use App\Services\System\ApiException;

/**
 * Phần dùng chung của Web API /api/v1 (UC-7.9): mọi câu trả lời, kể cả lỗi, đều là JSON.
 * Lỗi có dạng {"error": {"status": 401, "code": "invalid_key", "message": "..."}}; các mã lỗi ở ApiException::ERRORS.
 */
abstract class ApiController
{
    /** Tiền tố đường dẫn của Web API. */
    public const PREFIX = '/api/v1';

    /** Đường dẫn $uri có thuộc Web API không (dùng ở public/index.php và khi báo lỗi). */
    public static function handles(string $uri): bool
    {
        $path = (string) parse_url($uri, PHP_URL_PATH);
        return $path === self::PREFIX || strncmp($path, self::PREFIX . '/', strlen(self::PREFIX) + 1) === 0;
    }

    /**
     * Ứng dụng ngoài xác thực bằng khoá API, không dùng phiên đăng nhập: bỏ phiên và cookie phiên mà bootstrap vừa tạo,
     * để mỗi lần gọi API không để lại một file phiên trên máy chủ.
     */
    public static function stateless(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
        if (!headers_sent()) {
            header_remove('Set-Cookie');
        }
    }

    public static function send(array $payload, int $status = 200, array $headers = []): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            foreach ($headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Trả lỗi JSON kèm mã lỗi rõ ràng rồi dừng request. */
    public static function fail(string $code, string $message, array $headers = []): void
    {
        $status = ApiException::ERRORS[$code] ?? 500;
        self::send(['error' => ['status' => $status, 'code' => $code, 'message' => $message]], $status, $headers);
        exit;
    }

    /** Phương thức khác GET: 405 (API chỉ đọc, D-69). Gọi từ public/index.php trước khi tìm route. */
    public static function methodNotAllowed(): void
    {
        self::stateless();
        self::fail('method_not_allowed', 'API chỉ đọc: chỉ nhận phương thức GET.', ['Allow' => 'GET']);
    }
}
