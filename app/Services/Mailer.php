<?php
namespace App\Services;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Gửi email qua SMTP (Gmail) bằng kết nối mã hoá STARTTLS. Cấu hình lấy từ file .env
 * (không ghi cứng tài khoản trong mã nguồn): MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_NAME.
 *
 * - Cách chính: thư viện PHPMailer (cài qua Composer) - HTML kèm bản chữ thuần, CC, BCC, file đính kèm.
 * - Dự phòng: khi máy chưa chạy "composer install", dùng bộ gửi SMTP tự viết bên dưới (cùng các tính năng đó).
 *
 * Tuỳ chọn của send():
 *   'cc'          => ['email', ...]   đồng gửi (mọi người nhận đều thấy)
 *   'bcc'         => ['email', ...]   gửi ẩn (người nhận chính không thấy) - vd chủ tiệm nhận bản sao hoá đơn
 *   'attachments' => [['content' => chuỗi byte, 'name' => 'hoa-don.html', 'type' => 'text/html'], ...]
 */
class Mailer
{
    /** @var resource */
    private $socket;

    public function send(string $to, string $subject, string $htmlBody, array $options = []): void
    {
        $options += ['cc' => [], 'bcc' => [], 'attachments' => []];

        // MAIL_DRIVER=log: không gửi đi mà GHI thư hoàn chỉnh (chuẩn MIME .eml, mở được bằng Outlook/Thunderbird)
        // vào storage/logs/mail/ - dùng khi phát triển, demo không có mạng hoặc chưa có tài khoản Gmail.
        if (env('MAIL_DRIVER') === 'log' && class_exists(PHPMailer::class)) {
            $this->writeToFile($to, $subject, $htmlBody, $options);
            return;
        }

        $user = (string) env('MAIL_USERNAME', '');
        $pass = str_replace(' ', '', (string) env('MAIL_PASSWORD', ''));   // mật khẩu ứng dụng thường được chép kèm dấu cách
        if ($user === '' || $pass === '') {
            throw new \RuntimeException('Chưa cấu hình MAIL_USERNAME / MAIL_PASSWORD trong .env');
        }
        if (class_exists(PHPMailer::class)) {
            $this->sendWithPhpMailer($to, $subject, $htmlBody, $options, $user, $pass);
        } else {
            $this->sendWithSocket($to, $subject, $htmlBody, $options, $user, $pass);
        }
    }

    /** Người nhận bản sao ẩn (BCC) của thư về đơn hàng: MAIL_SHOP_BCC trong .env, nếu trống thì email cửa hàng. */
    public static function shopCopyAddress(): ?string
    {
        $email = (string) (env('MAIL_SHOP_BCC') ?: (shop_info()['email'] ?? ''));
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function sendWithPhpMailer(string $to, string $subject, string $htmlBody, array $options, string $user, string $pass): void
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = (string) env('MAIL_HOST', 'smtp.gmail.com');
            $mail->Port       = (int) env('MAIL_PORT', '587');
            $mail->SMTPAuth   = true;
            $mail->Username   = $user;
            $mail->Password   = $pass;
            $mail->SMTPSecure = $mail->Port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Timeout    = 15;
            $mail->CharSet    = PHPMailer::CHARSET_UTF8;

            $mail->setFrom($user, (string) env('MAIL_FROM_NAME', 'Tiệm Ăn Vặt'));
            $mail->addAddress($to);
            foreach ($options['cc'] as $cc) {
                $mail->addCC($cc);
            }
            foreach ($options['bcc'] as $bcc) {
                $mail->addBCC($bcc);
            }
            foreach ($options['attachments'] as $file) {
                $mail->addStringAttachment($file['content'], $file['name'], PHPMailer::ENCODING_BASE64, $file['type'] ?? 'application/octet-stream');
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            // Bản chữ thuần đi kèm: thư chỉ có HTML dễ bị bộ lọc xếp vào thư rác
            $mail->AltBody = $this->plainText($htmlBody);
            $mail->send();
        } catch (MailException $e) {
            throw new \RuntimeException('Gửi thư thất bại: ' . $mail->ErrorInfo, 0, $e);
        }
    }

    /** Dựng thư bằng PHPMailer như khi gửi thật rồi ghi ra file .eml (fopen/fwrite) thay vì gửi qua SMTP. */
    private function writeToFile(string $to, string $subject, string $htmlBody, array $options): void
    {
        $mail = new PHPMailer(true);
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom((string) (env('MAIL_USERNAME') ?: 'no-reply@tiem-an-vat.local'), (string) env('MAIL_FROM_NAME', 'Tiệm Ăn Vặt'));
        $mail->addAddress($to);
        foreach ($options['cc'] as $cc) {
            $mail->addCC($cc);
        }
        foreach ($options['bcc'] as $bcc) {
            $mail->addBCC($bcc);
        }
        foreach ($options['attachments'] as $file) {
            $mail->addStringAttachment($file['content'], $file['name'], PHPMailer::ENCODING_BASE64, $file['type'] ?? 'application/octet-stream');
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $this->plainText($htmlBody);
        $mail->preSend();

        $dir = BASE_PATH . '/storage/logs/mail';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Không tạo được thư mục ' . $dir);
        }
        // BCC không nằm trong phần đầu thư thật (người nhận không thấy); ghi riêng một dòng để người kiểm tra biết
        $header = $options['bcc'] ? 'X-Logged-Bcc: ' . implode(', ', $options['bcc']) . "\r\n" : '';
        $file = $dir . '/' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '-' . slugify($subject) . '.eml';
        $handle = fopen($file, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Không ghi được file thư ' . $file);
        }
        try {
            fwrite($handle, $header . $mail->getSentMIMEMessage());
        } finally {
            fclose($handle);
        }
    }

    private function plainText(string $html): string
    {
        return trim(preg_replace('/\n\s*\n+/', "\n\n", html_entity_decode(strip_tags(
            preg_replace('#<(br|/p|/h[1-6]|/div|/tr)\b[^>]*>#i', "\n", $html)
        ), ENT_QUOTES, 'UTF-8')));
    }

    // ---------- Bộ gửi dự phòng: tự trao đổi với máy chủ SMTP qua socket ----------

    private function sendWithSocket(string $to, string $subject, string $htmlBody, array $options, string $user, string $pass): void
    {
        $host = env('MAIL_HOST', 'smtp.gmail.com');
        $port = (int) env('MAIL_PORT', '587');
        $from = env('MAIL_FROM_NAME', 'Tiệm Ăn Vặt');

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
            // Người nhận chính, CC và BCC đều khai báo bằng RCPT TO; BCC không ghi vào phần đầu thư nên không ai thấy
            foreach (array_merge([$to], $options['cc'], $options['bcc']) as $rcpt) {
                $this->command("RCPT TO:<$rcpt>", 250);
            }
            $this->command('DATA', 354);

            $alt = 'tav-alt-' . bin2hex(random_bytes(8));
            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->encodeHeader($from) . " <$user>",
                "To: <$to>",
                'Subject: ' . $this->encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($user, '@'), 1) . '>',
                'MIME-Version: 1.0',
            ];
            if ($options['cc']) {
                $headers[] = 'Cc: <' . implode('>, <', $options['cc']) . '>';
            }
            // Gửi kèm bản chữ thuần bên cạnh bản HTML: thư chỉ có HTML dễ bị bộ lọc xếp vào thư rác
            $alternative = "--$alt\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($this->plainText($htmlBody)))
                . "--$alt\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody))
                . "--$alt--";

            if ($options['attachments']) {
                $mixed = 'tav-mix-' . bin2hex(random_bytes(8));
                $headers[] = 'Content-Type: multipart/mixed; boundary="' . $mixed . '"';
                $body = "--$mixed\r\nContent-Type: multipart/alternative; boundary=\"$alt\"\r\n\r\n" . $alternative . "\r\n";
                foreach ($options['attachments'] as $file) {
                    $name = $this->encodeHeader($file['name']);
                    $body .= "--$mixed\r\nContent-Type: " . ($file['type'] ?? 'application/octet-stream') . "; name=\"$name\"\r\n"
                        . "Content-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$name\"\r\n\r\n"
                        . chunk_split(base64_encode($file['content']));
                }
                $body .= "--$mixed--";
            } else {
                $headers[] = 'Content-Type: multipart/alternative; boundary="' . $alt . '"';
                $body = $alternative;
            }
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
        if ($order->paymentMethod === 'bank_qr' && !$order->isPaid()) {
            $payment .= '<br><strong>Đơn chỉ được xử lý sau khi bạn chuyển khoản.</strong> Mở trang đơn hàng để quét mã VietQR.';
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

    /**
     * Thư xác thực THANH TOÁN THÀNH CÔNG: gửi khi tiền về (webhook SePay), khi VNPAY báo thành công,
     * hoặc khi nhân viên xác nhận đã nhận tiền.
     *  - Đính kèm hoá đơn (file HTML in được) - kỹ thuật gửi file đính kèm.
     *  - BCC cho chủ tiệm để lưu bản sao mà khách không thấy địa chỉ chủ tiệm.
     *
     * @param \App\Models\OrderItem[] $items
     */
    public function sendPaymentReceipt(string $to, \App\Models\Order $order, array $items, ?\App\Models\Payment $payment): void
    {
        $paidAt = $payment !== null && $payment->paidAt ? date('H:i d/m/Y', strtotime($payment->paidAt)) : date('H:i d/m/Y');
        $amount = $payment !== null ? $payment->amount : $order->total;
        $link   = app_url($order->url());

        $html = $this->layout(
            'Thanh toán thành công - đơn ' . $order->code,
            '<p>Tiệm đã nhận được khoản thanh toán của bạn:</p>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px;">'
            . '<tr><td style="padding:6px 0;color:#888;">Mã đơn</td><td style="padding:6px 0;text-align:right;font-weight:700;">' . e($order->code) . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#888;">Số tiền</td><td style="padding:6px 0;text-align:right;font-weight:700;color:#16a34a;">' . e(money($amount)) . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#888;">Phương thức</td><td style="padding:6px 0;text-align:right;">' . e($order->paymentMethodLabel()) . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#888;">Thời gian</td><td style="padding:6px 0;text-align:right;">' . e($paidAt) . '</td></tr>'
            . '</table>'
            . '<p>Hoá đơn chi tiết được <strong>đính kèm</strong> trong thư này (mở bằng trình duyệt để xem hoặc in).</p>'
            . '<p style="margin:20px 0;"><a href="' . e($link) . '" style="background:#ff5722;color:#fff;'
            . 'padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:700;">Theo dõi đơn hàng</a></p>'
        );

        $invoice = $this->renderView('emails/invoice', [
            'order' => $order, 'items' => $items, 'payment' => $payment, 'shop' => shop_info(),
        ]);
        $bcc = self::shopCopyAddress();

        $this->send($to, 'Thanh toán thành công - đơn ' . $order->code, $html, [
            'bcc'         => $bcc !== null && strcasecmp($bcc, $to) !== 0 ? [$bcc] : [],
            'attachments' => [['content' => $invoice, 'name' => 'hoa-don-' . $order->code . '.html', 'type' => 'text/html']],
        ]);
    }

    /** Dựng một view thành chuỗi (không bọc layout) - dùng cho file đính kèm. */
    private function renderView(string $view, array $data): string
    {
        ob_start();
        try {
            \App\Core\View::render($view, $data, null);
        } finally {
            $html = (string) ob_get_clean();
        }
        return $html;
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
