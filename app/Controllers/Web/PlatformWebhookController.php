<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Services\Pos\PlatformWebhookService;

/**
 * Địa chỉ nhận đơn của tiệm do sàn gọi tới (UC-3.3): POST /webhook/san/{mã kênh}. Không có phiên và CSRF token
 * (máy chủ của sàn gọi), nên mỗi lần gọi được xác thực bằng bộ kết nối của sàn đó trước khi dữ liệu được xử lý (D-51).
 */
class PlatformWebhookController extends Controller
{
    public function receive(string $code): void
    {
        header('Cache-Control: no-store');
        // Đọc quá giới hạn 1 byte là đủ để biết nội dung vượt cỡ, không nạp cả nội dung lớn vào bộ nhớ
        $rawBody = (string) file_get_contents('php://input', false, null, 0, PlatformWebhookService::maxBytes() + 1);
        $result  = (new PlatformWebhookService())->handle($code, $this->headers(), $rawBody);
        $this->json($result['body'], $result['status']);
    }

    /** @return array<string, string> tên header viết thường => giá trị */
    private function headers(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (strncmp($key, 'HTTP_', 5) === 0 && is_string($value)) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
            }
        }
        // Apache có thể không chuyển header Authorization vào $_SERVER
        if (!isset($headers['authorization']) && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    $headers['authorization'] = $value;
                }
            }
        }
        return $headers;
    }
}
