<?php
namespace App\Services;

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

            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->encodeHeader($from) . " <$user>",
                "To: <$to>",
                'Subject: ' . $this->encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($user, '@'), 1) . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody));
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

    public function sendLoginCode(string $to, string $code, int $ttlMinutes): void
    {
        $this->send($to, "Mã xác nhận của bạn: $code", $this->layout(
            'Mã xác nhận đăng nhập',
            '<p>Nhập mã dưới đây để tiếp tục:</p>'
            . '<p style="font-size:32px;font-weight:700;letter-spacing:8px;color:#ff5722;margin:16px 0;">' . e($code) . '</p>'
            . "<p>Mã có hiệu lực trong $ttlMinutes phút và chỉ dùng được một lần. "
            . 'Nếu bạn không yêu cầu, hãy bỏ qua thư này.</p>'
        ));
    }

    public function sendPasswordReset(string $to, string $link, int $ttlMinutes): void
    {
        $this->send($to, 'Đặt lại mật khẩu', $this->layout(
            'Đặt lại mật khẩu',
            '<p>Bạn vừa yêu cầu đặt lại mật khẩu. Bấm nút dưới đây để tạo mật khẩu mới:</p>'
            . '<p style="margin:20px 0;"><a href="' . e($link) . '" style="background:#ff5722;color:#fff;'
            . 'padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:700;">Đặt lại mật khẩu</a></p>'
            . "<p>Liên kết có hiệu lực trong $ttlMinutes phút. Nếu bạn không yêu cầu, hãy bỏ qua thư này; "
            . 'mật khẩu của bạn không thay đổi.</p>'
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
