<?php
namespace App\Services\Account;

use App\Core\Session;
use App\Core\ValidationException;
use App\Services\Shared\CurlTls;

/**
 * Đăng nhập bằng Google theo luồng OAuth 2.0 "authorization code":
 *  1. Chuyển người dùng sang Google kèm tham số state ngẫu nhiên (chống giả mạo yêu cầu).
 *  2. Google chuyển về kèm mã code; server đổi code lấy id_token qua kênh HTTPS riêng.
 *  3. Đọc thông tin người dùng (sub, email, tên, ảnh) từ id_token.
 */
class GoogleOAuthService
{
    private const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function redirectUri(): string
    {
        return app_url('/dang-nhap/google/callback');
    }

    public function authorizationUrl(): string
    {
        $state = bin2hex(random_bytes(16));
        Session::set('google_oauth_state', $state);

        return self::AUTH_URL . '?' . http_build_query([
            'client_id'     => env('GOOGLE_CLIENT_ID'),
            'redirect_uri'  => $this->redirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);
    }

    /** @return array{sub:string,email:string,name:string,picture:?string} */
    public function fetchProfile(string $code, string $state): array
    {
        $expected = (string) Session::get('google_oauth_state', '');
        Session::forget('google_oauth_state');
        if ($expected === '' || !hash_equals($expected, $state)) {
            throw new ValidationException('Phiên đăng nhập Google không hợp lệ, vui lòng thử lại.');
        }

        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => env('GOOGLE_CLIENT_ID'),
                'client_secret' => env('GOOGLE_CLIENT_SECRET'),
                'redirect_uri'  => $this->redirectUri(),
                'grant_type'    => 'authorization_code',
            ]),
        ] + CurlTls::options());
        $body = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $token = json_decode((string) $body, true);
        if (!is_array($token) || empty($token['id_token'])) {
            error_log('Google token error: ' . ($error ?: (string) $body));
            throw new ValidationException('Không lấy được thông tin từ Google, vui lòng thử lại.');
        }

        // id_token nhận trực tiếp từ Google qua HTTPS nên chỉ cần giải mã phần nội dung và kiểm tra các trường
        $parts = explode('.', $token['id_token']);
        $claims = json_decode(base64_decode(strtr($parts[1] ?? '', '-_', '+/')), true);

        $validIssuer = in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true);
        if (!$claims || !$validIssuer
            || ($claims['aud'] ?? '') !== env('GOOGLE_CLIENT_ID')
            || ($claims['exp'] ?? 0) < time()) {
            throw new ValidationException('Thông tin đăng nhập Google không hợp lệ.');
        }
        if (empty($claims['email']) || empty($claims['email_verified'])) {
            throw new ValidationException('Tài khoản Google chưa xác minh email.');
        }

        return [
            'sub'     => (string) $claims['sub'],
            'email'   => mb_strtolower($claims['email']),
            'name'    => (string) ($claims['name'] ?? ''),
            'picture' => $claims['picture'] ?? null,
        ];
    }
}
