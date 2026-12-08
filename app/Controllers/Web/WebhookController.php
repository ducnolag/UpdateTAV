<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Services\Order\BankWebhookProvider;
use App\Services\Order\PaymentService;
use App\Services\Order\SepayWebhook;

/**
 * Nhận thông báo giao dịch từ dịch vụ ngân hàng. Các route này không có CSRF token (máy chủ khác gọi tới)
 * nên mỗi nhà cung cấp phải tự xác thực bằng khoá bí mật trước khi dữ liệu được xử lý.
 */
class WebhookController extends Controller
{
    public function sepay(): void
    {
        $this->handle(new SepayWebhook());
    }

    private function handle(BankWebhookProvider $provider): void
    {
        $rawBody = (string) file_get_contents('php://input');
        if (!$provider->isAuthorized($this->headers(), $rawBody)) {
            $this->json(['success' => false, 'message' => 'Unauthorized'], 401);
            return;
        }

        $transfer = $provider->parse($rawBody);
        if ($transfer === null) {
            // Dữ liệu không đọc được: gửi lại cũng vô ích nên vẫn báo đã nhận, chỉ ghi nhật ký để kiểm tra
            error_log('[thanh-toan] Webhook ngân hàng gửi dữ liệu không đọc được: ' . substr($rawBody, 0, 500));
        } else {
            (new PaymentService())->recordBankTransfer($transfer);
        }
        // Đã ghi nhận (kể cả giao dịch lặp hay không khớp đơn nào) thì luôn báo thành công để nhà cung cấp không gửi lại
        $this->json(['success' => true]);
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
