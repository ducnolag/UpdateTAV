<?php
namespace App\Services\Order;

use App\Models\BankTransfer;

/**
 * Webhook của SePay (https://docs.sepay.vn): mỗi giao dịch ngân hàng được gửi dạng JSON,
 * xác thực bằng header "Authorization: Apikey <khoá>" - khoá đặt ở SEPAY_WEBHOOK_KEY trong .env.
 * Mọi chi tiết riêng của SePay chỉ nằm trong lớp này.
 */
class SepayWebhook implements BankWebhookProvider
{
    public const PROVIDER = 'sepay';

    public function isAuthorized(array $headers, string $rawBody): bool
    {
        $key = (string) env('SEPAY_WEBHOOK_KEY', '');
        if ($key === '') {
            return false;       // chưa cấu hình khoá thì từ chối tất cả, không để webhook mở cho mọi người
        }
        $header = trim($headers['authorization'] ?? '');
        if (!preg_match('/^Apikey\s+(.+)$/i', $header, $m)) {
            return false;
        }
        return hash_equals($key, trim($m[1]));
    }

    public function parse(string $rawBody): ?BankTransfer
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data) || !isset($data['id']) || !is_scalar($data['id']) || (string) $data['id'] === '') {
            return null;
        }
        $amount = $data['transferAmount'] ?? null;
        if (!is_numeric($amount) || $amount < 0) {
            return null;
        }

        $time = strtotime((string) ($data['transactionDate'] ?? ''));

        $transfer = new BankTransfer();
        $transfer->provider      = self::PROVIDER;
        $transfer->providerTxnId = substr((string) $data['id'], 0, 100);
        $transfer->amount        = (int) min((float) $amount, 4294967295);      // vừa cột INT UNSIGNED
        $transfer->content       = is_string($data['content'] ?? null) ? $data['content'] : '';
        $transfer->receivedAt    = date('Y-m-d H:i:s', $time ?: time());
        $transfer->incoming      = ($data['transferType'] ?? '') === 'in';
        $transfer->rawPayload    = $rawBody;
        return $transfer;
    }
}
