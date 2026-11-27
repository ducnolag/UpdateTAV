<?php
namespace App\Services;

use App\Core\Session;

/**
 * Captcha ảnh tự tạo bằng thư viện GD của PHP, chống bot gửi form tự động
 * (đăng ký hàng loạt, dò mật khẩu, spam gửi mã đặt lại mật khẩu).
 *
 * Quy trình:
 *  1. Form chèn <img src="/captcha/{form}">: CaptchaController gọi image() -> sinh mã ngẫu nhiên,
 *     lưu vào SESSION (máy chủ), trả về ảnh PNG có nhiễu. Mã không bao giờ gửi về trình duyệt dưới dạng chữ.
 *  2. Khi submit, verify() so mã người dùng nhập với mã trong session bằng hash_equals.
 *  3. Mã chỉ dùng MỘT LẦN và hết hạn sau 5 phút: đúng hay sai đều bị xoá, bot không thử lại được.
 *
 * Mỗi form có khoá session riêng nên mở nhiều form cùng lúc không làm hỏng mã của nhau.
 */
class Captcha
{
    /** Các form được phép xin captcha (tên nằm trong URL /captcha/{form}). */
    public const FORMS = ['login', 'register', 'forgot'];

    private const LENGTH = 5;
    private const TTL_SECONDS = 300;
    /** Bỏ các ký tự dễ nhầm: 0/O, 1/I/L, 5/S, 2/Z, 8/B. */
    private const ALPHABET = 'ACDEFGHJKMNPQRTUVWXY34679';

    /** Đăng nhập sai từ lần thứ mấy thì bắt nhập captcha. */
    public const LOGIN_FAILS_BEFORE_CAPTCHA = 3;

    public static function isValidForm(string $form): bool
    {
        return in_array($form, self::FORMS, true);
    }

    /** Sinh mã mới cho form và trả về nội dung ảnh PNG. */
    public function image(string $form): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        Session::set($this->key($form), ['code' => $code, 'expires' => time() + self::TTL_SECONDS]);
        return $this->render($code);
    }

    /** Kiểm tra mã người dùng nhập. Mã bị xoá ngay sau lần kiểm tra (dùng một lần). */
    public function verify(string $form, ?string $input): bool
    {
        $stored = Session::get($this->key($form));
        Session::forget($this->key($form));

        if (!is_array($stored) || ($stored['expires'] ?? 0) < time()) {
            return false;
        }
        $input = strtoupper(trim((string) $input));
        return $input !== '' && hash_equals((string) $stored['code'], $input);
    }

    /** Form đăng nhập chỉ bắt captcha sau vài lần nhập sai để không làm phiền người dùng thật. */
    public static function loginRequired(): bool
    {
        return (int) Session::get('login_failures', 0) >= self::LOGIN_FAILS_BEFORE_CAPTCHA;
    }

    public static function recordLoginFailure(): void
    {
        Session::set('login_failures', (int) Session::get('login_failures', 0) + 1);
    }

    public static function resetLoginFailures(): void
    {
        Session::forget('login_failures');
    }

    private function key(string $form): string
    {
        return 'captcha_' . $form;
    }

    /**
     * Vẽ mã lên ảnh: chữ dùng font có sẵn của GD vẽ ở cỡ nhỏ rồi phóng to (để không phụ thuộc file font),
     * mỗi ký tự lệch vị trí và màu ngẫu nhiên, thêm đường kẻ và chấm nhiễu để phần mềm đọc chữ khó nhận ra.
     */
    private function render(string $code): string
    {
        $width = 150;
        $height = 50;

        // Vẽ chữ trên ảnh nhỏ
        $small = imagecreatetruecolor(75, 25);
        $bg = imagecolorallocate($small, 255, 248, 240);
        imagefilledrectangle($small, 0, 0, 75, 25, $bg);
        for ($i = 0, $n = strlen($code); $i < $n; $i++) {
            $color = imagecolorallocate($small, random_int(20, 120), random_int(20, 90), random_int(20, 120));
            imagestring($small, 5, 4 + $i * 14 + random_int(-1, 1), random_int(2, 8), $code[$i], $color);
        }

        // Phóng to gấp đôi
        $img = imagecreatetruecolor($width, $height);
        imagecopyresampled($img, $small, 0, 0, 0, 0, $width, $height, 75, 25);
        imagedestroy($small);

        // Nhiễu: đường cong/đường thẳng và chấm
        for ($i = 0; $i < 6; $i++) {
            $color = imagecolorallocate($img, random_int(120, 220), random_int(120, 220), random_int(120, 220));
            imagesetthickness($img, random_int(1, 2));
            imageline($img, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $color);
        }
        for ($i = 0; $i < 300; $i++) {
            $color = imagecolorallocate($img, random_int(100, 255), random_int(100, 255), random_int(100, 255));
            imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $color);
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);
        return (string) ob_get_clean();
    }
}
