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

    /**
     * @param array $options 'bcc' => string[] địa chỉ nhận bản sao ẩn (chỉ thêm vào phong bì SMTP, không ghi vào tiêu đề thư
     *                       nên người nhận chính không thấy - D-35);
     *                       'attachments' => array<int, array{name: string, mime: string, content: string}> file đính kèm
     */
    public function send(string $to, string $subject, string $htmlBody, array $options = []): void
    {
        $bcc = [];
        foreach ((array) ($options['bcc'] ?? []) as $address) {
            $address = is_string($address) ? trim($address) : '';
            if ($address !== '' && filter_var($address, FILTER_VALIDATE_EMAIL) && strcasecmp($address, $to) !== 0) {
                $bcc[strtolower($address)] = $address;
            }
        }
        $bcc         = array_values($bcc);
        $attachments = [];
        foreach ((array) ($options['attachments'] ?? []) as $file) {
            if (is_array($file) && isset($file['name'], $file['content'])) {
                $attachments[] = [
                    'name'    => (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $file['name']),
                    'mime'    => (string) ($file['mime'] ?? 'application/octet-stream'),
                    'content' => (string) $file['content'],
                ];
            }
        }

        // Địa chỉ thuộc tên miền dành riêng cho thử nghiệm (RFC 2606 / 6761: .invalid, .test, .example, .localhost)
        // không bao giờ có hộp thư thật: không gửi qua SMTP, chỉ ghi thư vào storage/logs/mail.log để kiểm thử.
        if ($this->isTestAddress($to)) {
            $this->logInsteadOfSending($to, $subject, $htmlBody, $bcc, $attachments);
            return;
        }
        // Bản sao ẩn tới địa chỉ thử nghiệm thì bỏ khỏi phong bì (máy chủ thư sẽ từ chối tên miền không có thật)
        $bcc = array_values(array_filter($bcc, function (string $address): bool { return !$this->isTestAddress($address); }));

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
            foreach ($bcc as $address) {
                $this->command("RCPT TO:<$address>", 250);
            }
            $this->command('DATA', 354);

            $boundary = 'tav-' . bin2hex(random_bytes(12));
            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->encodeHeader($from) . " <$user>",
                "To: <$to>",
                'Subject: ' . $this->encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($user, '@'), 1) . '>',
                'MIME-Version: 1.0',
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
            if ($attachments) {
                // Có file đính kèm: bọc phần nội dung (chữ thuần + HTML) và từng file trong một khối multipart/mixed
                $mixed = 'tav-mix-' . bin2hex(random_bytes(12));
                $body  = "--$mixed\r\nContent-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n" . $body . "\r\n";
                foreach ($attachments as $file) {
                    $body .= "--$mixed\r\nContent-Type: {$file['mime']}; name=\"{$file['name']}\"\r\n"
                        . "Content-Disposition: attachment; filename=\"{$file['name']}\"\r\n"
                        . "Content-Transfer-Encoding: base64\r\n\r\n"
                        . chunk_split(base64_encode($file['content']));
                }
                $body     .= "--$mixed--";
                $headers[] = 'Content-Type: multipart/mixed; boundary="' . $mixed . '"';
            } else {
                $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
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

    private function isTestAddress(string $address): bool
    {
        return (bool) preg_match('/\.(invalid|test|example|localhost)$/i', $address);
    }

    /**
     * Ghi thư gửi tới địa chỉ thử nghiệm vào storage/logs/mail.log (thư mục này không mở ra web).
     *
     * @param string[] $bcc         địa chỉ nhận bản sao ẩn
     * @param array[]  $attachments file đính kèm (chỉ ghi tên và dung lượng)
     */
    private function logInsteadOfSending(string $to, string $subject, string $htmlBody, array $bcc = [], array $attachments = []): void
    {
        $links = [];
        preg_match_all('/href="([^"]+)"/', $htmlBody, $m);
        foreach ($m[1] as $href) {
            $links[] = html_entity_decode($href, ENT_QUOTES, 'UTF-8');
        }
        $text = trim(preg_replace('/\s*\n\s*/', "\n", html_entity_decode(strip_tags(
            preg_replace('#<(br|/p|/h[1-6]|/div|/tr)\b[^>]*>#i', "\n", $htmlBody)
        ), ENT_QUOTES, 'UTF-8')));
        $files = [];
        foreach ($attachments as $file) {
            $files[] = $file['name'] . ' (' . strlen($file['content']) . ' byte)';
        }
        $entry = '[' . date('Y-m-d H:i:s') . "] To: $to\n"
            . ($bcc ? 'Bcc: ' . implode(', ', $bcc) . "\n" : '')
            . "Subject: $subject\n" . $text . "\n"
            . ($links ? 'Links: ' . implode(' ', $links) . "\n" : '')
            . ($files ? 'Attachments: ' . implode(', ', $files) . "\n" : '') . "----\n";
        @file_put_contents(BASE_PATH . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX);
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

    // ----- QT-1 Tài khoản và truy cập -----

    /** UC-1.1 (D-48): thư có liên kết kích hoạt; tài khoản chỉ được tạo khi khách bấm liên kết. */
    public function sendActivationLink(string $to, string $fullName, string $link, int $ttlHours): void
    {
        $this->send($to, 'Kích hoạt tài khoản của bạn', $this->layout(
            'Kích hoạt tài khoản',
            '<p>Chào ' . e($fullName) . ',</p>'
            . '<p>Bạn vừa đăng ký tài khoản bằng email này. Bấm nút dưới đây để hoàn tất đăng ký:</p>'
            . $this->button($link, 'Kích hoạt tài khoản')
            . "<p>Liên kết có hiệu lực trong $ttlHours giờ và chỉ dùng được một lần. Tài khoản chỉ được tạo sau khi bạn bấm liên kết.</p>"
            . '<p>Nếu bạn không đăng ký, hãy bỏ qua thư này.</p>'
        ));
    }

    /** UC-1.2 (D-33): thư cảnh báo khi đăng nhập bằng mật khẩu bị khoá do sai nhiều lần, kèm liên kết mở khoá. */
    public function sendLoginLockedWarning(string $to, string $link, int $maxFails, int $ttlMinutes): void
    {
        $this->send($to, 'Cảnh báo: đăng nhập bằng mật khẩu đã bị khoá', $this->layout(
            'Đăng nhập bằng mật khẩu đã bị khoá',
            "<p>Có người vừa nhập sai mật khẩu của tài khoản này $maxFails lần liên tiếp, nên tiệm đã khoá đăng nhập bằng mật khẩu.</p>"
            . '<p>Nếu đó là bạn, bấm nút dưới đây để mở khoá rồi đăng nhập lại:</p>'
            . $this->button($link, 'Đây là tôi, mở khoá')
            . "<p>Liên kết có hiệu lực trong $ttlMinutes phút và chỉ dùng được một lần. Bạn cũng có thể mở khoá bằng cách dùng "
            . '<a href="' . e(app_url('/quen-mat-khau')) . '">Quên mật khẩu</a> để đặt mật khẩu mới.</p>'
            . '<p>Nếu không phải bạn, bạn không cần làm gì: mật khẩu của bạn chưa bị lộ và tài khoản vẫn đang được khoá.</p>'
        ));
    }

    /** UC-1.3 (D-45): báo cho chủ tài khoản biết tài khoản vừa được liên kết với Google (mật khẩu giữ nguyên). */
    public function sendGoogleLinkedNotice(string $to): void
    {
        $this->send($to, 'Tài khoản của bạn vừa được liên kết với Google', $this->layout(
            'Tài khoản của bạn vừa được liên kết với Google',
            '<p>Từ nay bạn đăng nhập được bằng Google với email này. Mật khẩu của bạn vẫn giữ nguyên.</p>'
            . '<p>Nếu không phải bạn, hãy đổi mật khẩu ngay và liên hệ cửa hàng.</p>'
        ));
    }

    /** UC-1.4 (D-46): tài khoản bị chủ tiệm khoá yêu cầu đặt lại mật khẩu thì không gửi mã, chỉ gửi thư báo này. */
    public function sendAccountLockedNotice(string $to): void
    {
        $this->send($to, 'Tài khoản của bạn đang bị khoá', $this->layout(
            'Tài khoản đang bị khoá',
            '<p>Bạn vừa yêu cầu đặt lại mật khẩu. Tài khoản của bạn đang bị khoá, vui lòng liên hệ cửa hàng.</p>'
            . '<p>Nếu bạn không yêu cầu, hãy bỏ qua thư này.</p>'
        ));
    }

    /** Nút bấm (liên kết) trong thư, kèm địa chỉ dạng chữ để chép khi nút không bấm được. */
    private function button(string $link, string $label): string
    {
        return '<p style="margin:20px 0;"><a href="' . e($link) . '" style="background:#ff5722;color:#fff;'
            . 'padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:700;">' . e($label) . '</a></p>'
            . '<p style="font-size:12px;color:#888;word-break:break-all;">Nếu nút không bấm được, hãy chép địa chỉ này vào trình duyệt: ' . e($link) . '</p>';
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
            : e($order->fulfillmentLabel());
        $payment = e($order->paymentMethodLabel());
        if ($order->paymentMethod === 'vnpay' && !$order->isPaid()) {
            $payment .= '<br><strong>Đơn chỉ được xử lý sau khi bạn thanh toán.</strong> Mở trang đơn hàng để thanh toán qua VNPAY.';
        } elseif ($order->isPrepaidTransfer() && !$order->isPaid()) {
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

    // ----- QT-2 Thanh toán và trạng thái đơn (UC-2.8, UC-2.12). Nội dung thư ở app/Views/emails/. -----

    /**
     * UC-2.8: thư biên nhận "Thanh toán thành công - đơn ..." kèm hoá đơn, gửi cho khách và một bản sao ẩn cho chủ tiệm (D-35).
     *
     * @param string|null $copyTo  địa chỉ nhận bản sao ẩn (null: không gửi bản sao)
     * @param array|null  $invoice file hoá đơn đính kèm: ['name' => ..., 'mime' => ..., 'content' => ...]
     */
    public function sendPaymentReceipt(string $to, \App\Models\Order $order, \App\Models\Payment $payment, ?string $copyTo, ?array $invoice): void
    {
        $subject = 'Thanh toán thành công - đơn ' . $order->code;
        $this->send(
            $to,
            $subject,
            $this->layout($subject, $this->template('payment_receipt', [
                'order'      => $order,
                'payment'    => $payment,
                'link'       => app_url($order->url()),
                'hasInvoice' => $invoice !== null,
            ])),
            ['bcc' => $copyTo === null ? [] : [$copyTo], 'attachments' => $invoice === null ? [] : [$invoice]]
        );
    }

    /**
     * UC-2.12: email ngắn báo đơn đổi trạng thái (đã xác nhận, đang giao, hoàn tất, bị huỷ, giao thất bại):
     * trạng thái mới, mã đơn, link xem đơn; khi đang giao kèm tên và số điện thoại người giao.
     *
     * @param string $status trạng thái mới của đơn (khoá của Order::STATUS_LABELS)
     */
    public function sendOrderStatus(string $to, \App\Models\Order $order, string $status): void
    {
        $label = \App\Models\Order::STATUS_LABELS[$status] ?? $status;
        $this->send($to, 'Đơn hàng ' . $order->code . ': ' . $label, $this->layout(
            'Đơn hàng ' . $order->code . ': ' . $label,
            $this->template('order_status', [
                'order'  => $order,
                'status' => $status,
                'label'  => $label,
                'link'   => app_url($order->url()),
            ])
        ));
    }

    /** Dựng nội dung thư từ một mẫu trong app/Views/emails/ (mẫu tự escape dữ liệu bằng e()). */
    private function template(string $name, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require BASE_PATH . '/app/Views/emails/' . $name . '.php';
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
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
