<?php
namespace App\Controllers\Api;

use App\Core\Controller;

/**
 * Phần chung của Web API (/api/v1/...): mọi phản hồi là JSON cùng một dạng
 *   thành công: {"data": ..., "error": null}           (kèm "meta" khi có phân trang)
 *   thất bại:   {"data": null, "error": {"code", "message"}} với mã HTTP tương ứng (400, 401, 404, 422...)
 */
abstract class ApiController extends Controller
{
    protected function ok($data, array $meta = [], int $status = 200): void
    {
        header('Cache-Control: no-store');
        $this->json(['data' => $data, 'error' => null] + ($meta ? ['meta' => $meta] : []), $status);
    }

    protected function error(string $code, string $message, int $status): void
    {
        header('Cache-Control: no-store');
        $this->json(['data' => null, 'error' => ['code' => $code, 'message' => $message]], $status);
    }

    /** Thân request dạng JSON (Content-Type: application/json); gửi dạng form thì đọc $_POST. */
    protected function body(): array
    {
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            $data = json_decode((string) file_get_contents('php://input'), true);
            return is_array($data) ? $data : [];
        }
        return $_POST;
    }

    protected function queryInt(string $key, int $default = 1): int
    {
        $value = filter_var($_GET[$key] ?? $default, FILTER_VALIDATE_INT);
        return $value === false ? $default : $value;
    }
}
