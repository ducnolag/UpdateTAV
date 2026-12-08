<?php
namespace App\Services\Shared;

/**
 * Gửi email qua SMTP (Gmail) bằng kết nối mã hoá STARTTLS.
 * Tự viết gọn để không phụ thuộc thư viện ngoài; cấu hình lấy từ file .env.
 */
class Mailer
{
    /** @var resource */
    private $socket;

    public function send(string $to, string $subject, string $htmlBody): void
    {
        $host = env('MAIL_HOST', 'smtp.gmail.com');
        $port = (int) env('MAIL_PORT', '587');
        $user = (string) env('MAIL_USERNAME', '');
        $pass = str_replace(' ', '', (string) env('MAIL_PASSWORD', ''));   // mật khẩu ứng dụng thường được chép kèm dấu cách
        $from = env('MAIL_FROM_NAME', 'Tiệm Ăn Vặt');

        if ($user === '' || $pass === '') {
            throw new \RuntimeException('Chưa cấu hình MAIL_USERNAME / MAIL_PASSWORD trong .env');
        }

        $this->socket = @stream_socket_client("tcp://$host:$port", $errno, $errstr, 15);
        if (!$this->socket) {
            throw new \RuntimeException("Không kết nối được máy chủ thư: $errstr");
        }
        stream_set_timeout($this->socket, 15);

        try {
            $this->expect(220);
            $this->command('EHLO localhost', 250);
            $this->command('STARTTLS', 220);
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('Không bật được mã hoá TLS với máy chủ thư');
            }
            $this->command('EHLO localhost', 250);
            $this->command('AUTH LOGIN', 334);
            $this->command(base64_encode($user), 334);
            $this->command(base64_encode($pass), 235);
            $this->command("MAIL FROM:<$user>", 250);
            $this->command("RCPT TO:<$to>", 250);
            $this->command('DATA', 354);

            $boundary = 'tav-' . bin2hex(random_bytes(12));
            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->encodeHeader($from) . " <$user>",
                "To: <$to>",
                'Subject: ' . $this->encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($user, '@'), 1) . '>',
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];
            // Gửi kèm bản chữ thuần bên cạnh bản HTML: thư chỉ có HTML dễ bị bộ lọc xếp vào thư rác
            $text = trim(preg_replace('/\n\s*\n+/', "\n\n", html_entity_decode(strip_tags(
                preg_replace('#<(br|/p|/h[1-6]|/div|/tr)\b[^>]*>#i', "\n", $htmlBody)
            ), ENT_QUOTES, 'UTF-8')));
            $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($text))
                . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody))
                . "--$boundary--";
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
            $this->command($message . "\r\n.", 250);
            $this->command('QUIT', 221);
        } finally {
            fclose($this->socket);
        }
    }

    private function command(string $line, int $expectedCode): void
    {
        fwrite($this->socket, $line . "\r\n");
        $this->expect($expectedCode);
    }

    /** Đọc trả lời của máy chủ (có thể nhiều dòng) và kiểm tra mã trạng thái. */
    private function expect(int $code): void
    {
        $response = '';
        while (($line = fgets($this->socket, 1024)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        if ((int) substr($response, 0, 3) !== $code) {
            throw new \RuntimeException('Máy chủ thư từ chối: ' . trim($response));
        }
    }

    private function encodeHeader(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }

    // ---------- Các mẫu thư ----------

    public function sendPasswordResetCode(string $to, string $code, int $ttlMinutes): void
    {
        $this->send($to, 'Đặt lại mật khẩu tài khoản của bạn', $this->layout(
            'Đặt lại mật khẩu',
            '<p>Bạn vừa yêu cầu đặt lại mật khẩu. Nhập mã dưới đây trên trang đặt lại mật khẩu:</p>'
            . '<p style="font-size:32px;font-weight:700;letter-spacing:8px;color:#ff5722;margin:16px 0;">' . e($code) . '</p>'
            . "<p>Mã có hiệu lực trong $ttlMinutes phút và chỉ dùng được một lần.</p>"
            . '<p>Nếu bạn không yêu cầu, hãy bỏ qua thư này; mật khẩu của bạn không thay đổi.</p>'
        ));
    }

    /**
     * Thư xác nhận sau khi khách đặt hàng: mã đơn, các món, các khoản tiền, cách thanh toán và link xem đơn.
     *
     * @param \App\Models\OrderItem[] $items
     */
    public function sendOrderConfirmation(string $to, \App\Models\Order $order, array $items): void
    {
        $cell = 'padding:8px 0;border-bottom:1px solid #eee;font-size:14px;';
        $rows = '';
        foreach ($items as $item) {
            $rows .= '<tr><td style="' . $cell . '">' . e($item->productName) . ' × ' . e($item->quantity)
                . ($item->optionsText !== '' ? '<br><span style="color:#888;font-size:12px;">' . e($item->optionsText) . '</span>' : '')
                . ($item->note !== null ? '<br><span style="color:#888;font-size:12px;">Ghi chú: ' . e($item->note) . '</span>' : '')
                . '</td><td style="' . $cell . 'text-align:right;white-space:nowrap;">' . e(money($item->lineTotal)) . '</td></tr>';
        }

        $amounts = [['Tạm tính', $order->subtotal]];
        if ($order->promotionDiscount > 0) {
            $amounts[] = ['Khuyến mãi', -$order->promotionDiscount];
        }
        if ($order->couponDiscount > 0) {
            $amounts[] = ['Mã giảm giá' . ($order->couponCode ? ' ' . $order->couponCode : ''), -$order->couponDiscount];
        }
        if ($order->isDelivery()) {
            $amounts[] = ['Phí giao hàng', $order->shippingFee];
            if ($order->shippingDiscount > 0) {
                $amounts[] = ['Giảm phí giao hàng', -$order->shippingDiscount];
            }
        }
        $totals = '';
        foreach ($amounts as [$label, $amount]) {
            $totals .= '<tr><td style="padding:4px 0;font-size:14px;">' . e($label) . '</td>'
                . '<td style="padding:4px 0;font-size:14px;text-align:right;">' . ($amount < 0 ? '-' : '') . e(money(abs($amount))) . '</td></tr>';
        }
        $totals .= '<tr><td style="padding:8px 0;font-weight:700;">Tổng cộng</td>'
            . '<td style="padding:8px 0;font-weight:700;text-align:right;color:#ff5722;">' . e(money($order->total)) . '</td></tr>';

        $delivery = $order->isDelivery()
            ? 'Giao đến: ' . e($order->fullAddress())
            : 'Đến lấy tại tiệm';
        $payment = e($order->paymentMethodLabel());
        if ($order->isPrepaidTransfer() && !$order->isPaid()) {
            $payment .= '<br><strong>Đơn chỉ được xử lý sau khi bạn chuyển khoản.</strong> Mở trang đơn hàng để quét mã QR thanh toán.';
        }
        $link = app_url($order->url());

        $this->send($to, 'Đã nhận đơn hàng ' . $order->code, $this->layout(
            'Đã nhận đơn hàng ' . $order->code,
            '<p>Cảm ơn bạn đã đặt hàng. Tiệm sẽ xác nhận đơn trong ít phút.</p>'
            . '<table style="width:100%;border-collapse:collapse;">' . $rows . '</table>'
            . '<table style="width:100%;border-collapse:collapse;margin-top:8px;">' . $totals . '</table>'
            . '<p style="font-size:14px;margin-top:16px;">Người nhận: ' . e($order->receiverName) . ' - ' . e($order->phone) . '<br>'
            . $delivery . '<br>Thanh toán: ' . $payment . '</p>'
            . '<p style="margin:20px 0;"><a href="' . e($link) . '" style="background:#ff5722;color:#fff;'
            . 'padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:700;">Xem đơn hàng</a></p>'
        ));
    }

    private function layout(string $title, string $content): string
    {
        return '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#2d3748;">'
            . '<h2 style="color:#ff5722;">Tiệm Ăn Vặt Ngon Nhất Thế Giới</h2>'
            . '<h3>' . e($title) . '</h3>' . $content
            . '<hr style="border:none;border-top:1px solid #eee;margin:24px 0;">'
            . '<p style="font-size:12px;color:#888;">Thư tự động, vui lòng không trả lời.</p></div>';
    }
}
