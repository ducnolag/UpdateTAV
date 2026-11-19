<?php
namespace App\Services;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\User;
use App\Repositories\AuthTokenRepository;
use App\Repositories\UserRepository;

/** Nghiệp vụ tài khoản: đăng ký, đăng nhập (mật khẩu, mã OTP, Google), quên mật khẩu. */
class AuthService
{
    private const MAX_FAILS_PER_EMAIL = 5;     // số lần sai tối đa trong LOCK_MINUTES
    private const MAX_FAILS_PER_IP    = 20;
    private const LOCK_MINUTES        = 15;
    private const OTP_TTL_MINUTES     = 10;
    private const OTP_MAX_ATTEMPTS    = 5;
    private const OTP_COOLDOWN_SEC    = 60;
    private const OTP_MAX_PER_HOUR    = 5;
    private const RESET_TTL_MINUTES   = 30;
    private const RESET_MAX_PER_HOUR  = 3;

    private UserRepository $users;
    private AuthTokenRepository $tokens;
    private Mailer $mailer;

    public function __construct(?UserRepository $users = null, ?AuthTokenRepository $tokens = null, ?Mailer $mailer = null)
    {
        $this->users  = $users  ?? new UserRepository();
        $this->tokens = $tokens ?? new AuthTokenRepository();
        $this->mailer = $mailer ?? new Mailer();
    }

    // ------------------------------------------------------------------
    // Đăng ký
    // ------------------------------------------------------------------

    /** Tạo tài khoản chưa xác thực và gửi mã OTP về email. Tài khoản chỉ dùng được sau khi nhập đúng mã. */
    public function register(string $fullName, string $email, string $phone, string $password): void
    {
        $fullName = trim($fullName);
        $email    = $this->normalizeEmail($email);
        $phone    = trim($phone);

        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            throw new ValidationException('Họ tên phải từ 2 đến 100 ký tự.');
        }
        if (!preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.');
        }
        $this->assertStrongPassword($password);

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $existing = $this->users->findByEmail($email);
        if ($existing && $existing->emailVerified) {
            throw new ValidationException('Email này đã được đăng ký. Bạn hãy đăng nhập hoặc dùng "Quên mật khẩu".');
        }
        if ($existing) {
            $this->users->overwriteUnverified($existing->id, $fullName, $phone, $hash);
        } else {
            $this->users->create($fullName, $email, $phone, $hash, false);
        }

        $this->sendLoginCode($email);
    }

    // ------------------------------------------------------------------
    // Đăng nhập bằng mật khẩu
    // ------------------------------------------------------------------

    /**
     * @return string 'ok' nếu đã đăng nhập; 'verify' nếu tài khoản chưa xác thực email (đã gửi mã OTP).
     */
    public function loginWithPassword(string $email, string $password): string
    {
        $email = $this->normalizeEmail($email);
        $ip    = client_ip();

        if ($this->tokens->countFailedByEmail($email, self::LOCK_MINUTES) >= self::MAX_FAILS_PER_EMAIL
            || $this->tokens->countFailedByIp($ip, self::LOCK_MINUTES) >= self::MAX_FAILS_PER_IP) {
            throw new ValidationException('Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau ' . self::LOCK_MINUTES . ' phút.');
        }

        $user = $this->users->findByEmail($email);
        if ($user && $user->hasPassword()) {
            $valid = password_verify($password, $user->passwordHash);
        } else {
            // Vẫn băm một lần để thời gian phản hồi không tiết lộ email có tồn tại hay không
            password_hash($password, PASSWORD_DEFAULT);
            $valid = false;
        }
        if (!$valid) {
            $this->tokens->recordFailedLogin($email, $ip);
            throw new ValidationException('Email hoặc mật khẩu không đúng.');
        }
        if ($user->isLocked()) {
            throw new ValidationException('Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng.');
        }
        if (!$user->emailVerified) {
            $this->sendLoginCode($email);
            return 'verify';
        }

        $this->tokens->clearFailedLogins($email);
        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $this->users->updatePassword($user->id, password_hash($password, PASSWORD_DEFAULT));
        }
        $this->completeLogin($user);
        return 'ok';
    }

    // ------------------------------------------------------------------
    // Mã OTP qua email (đăng nhập không mật khẩu và xác thực email khi đăng ký)
    // ------------------------------------------------------------------

    public function sendLoginCode(string $email): void
    {
        $email = $this->normalizeEmail($email);

        $since = $this->tokens->secondsSinceLastCode($email);
        if ($since !== null && $since < self::OTP_COOLDOWN_SEC) {
            throw new ValidationException('Vui lòng đợi ' . (self::OTP_COOLDOWN_SEC - $since) . ' giây rồi gửi lại mã.');
        }
        if ($this->tokens->countCodesSent($email, 60) >= self::OTP_MAX_PER_HOUR) {
            throw new ValidationException('Bạn đã yêu cầu quá nhiều mã. Vui lòng thử lại sau 1 giờ.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->tokens->createLoginCode($email, $this->hashSecret($code), self::OTP_TTL_MINUTES);
        $this->mailer->sendLoginCode($email, $code, self::OTP_TTL_MINUTES);
    }

    /** Kiểm tra mã OTP; đúng thì đăng nhập (tạo tài khoản nếu email chưa có). */
    public function verifyLoginCode(string $email, string $code): void
    {
        $email  = $this->normalizeEmail($email);
        $record = $this->tokens->activeLoginCode($email);

        if (!$record || $record['attempts'] >= self::OTP_MAX_ATTEMPTS) {
            throw new ValidationException('Mã đã hết hạn hoặc bị khoá do nhập sai nhiều lần. Vui lòng yêu cầu mã mới.');
        }
        if (!hash_equals($record['code_hash'], $this->hashSecret(trim($code)))) {
            $this->tokens->increaseCodeAttempts((int) $record['id']);
            $left = self::OTP_MAX_ATTEMPTS - $record['attempts'] - 1;
            throw new ValidationException($left > 0 ? "Mã không đúng. Bạn còn $left lần thử." : 'Mã không đúng. Vui lòng yêu cầu mã mới.');
        }
        $this->tokens->markCodeUsed((int) $record['id']);

        $user = $this->users->findByEmail($email);
        if (!$user) {
            $id   = $this->users->create($this->nameFromEmail($email), $email, null, null, true);
            $user = $this->users->findById($id);
        }
        if ($user->isLocked()) {
            throw new ValidationException('Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng.');
        }
        $this->users->markEmailVerified($user->id);
        $this->tokens->clearFailedLogins($email);
        $this->completeLogin($user);
    }

    // ------------------------------------------------------------------
    // Đăng nhập bằng Google
    // ------------------------------------------------------------------

    /** @param array{sub:string,email:string,name:string,picture:?string} $profile */
    public function loginWithGoogle(array $profile): void
    {
        $user = $this->users->findByIdentity('google', $profile['sub']);

        if (!$user) {
            $user = $this->users->findByEmail($profile['email']);
            if ($user && !$user->emailVerified) {
                // Tài khoản cùng email nhưng chưa từng chứng minh quyền sở hữu email: có thể do người khác
                // đăng ký trước. Xoá mật khẩu cũ để người đó không đăng nhập được vào tài khoản này.
                $this->users->updatePassword($user->id, null);
                $this->users->markEmailVerified($user->id);
            }
            if (!$user) {
                $name = $profile['name'] !== '' ? $profile['name'] : $this->nameFromEmail($profile['email']);
                $id   = $this->users->create(mb_substr($name, 0, 100), $profile['email'], null, null, true, $profile['picture']);
                $user = $this->users->findById($id);
            }
            $this->users->linkIdentity($user->id, 'google', $profile['sub']);
        }

        if ($user->isLocked()) {
            throw new ValidationException('Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng.');
        }
        $this->users->setAvatarIfEmpty($user->id, $profile['picture']);
        $this->completeLogin($user);
    }

    // ------------------------------------------------------------------
    // Quên mật khẩu
    // ------------------------------------------------------------------

    /** Gửi liên kết đặt lại mật khẩu nếu email có tài khoản. Không báo cho người gọi biết email có tồn tại hay không. */
    public function requestPasswordReset(string $email): void
    {
        $user = $this->users->findByEmail($this->normalizeEmail($email));
        if (!$user || $user->isLocked()) {
            return;
        }
        if ($this->tokens->countPasswordResets($user->id, 60) >= self::RESET_MAX_PER_HOUR) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $this->tokens->createPasswordReset($user->id, hash('sha256', $token), self::RESET_TTL_MINUTES);
        $this->mailer->sendPasswordReset($user->email, app_url('/dat-lai-mat-khau/' . $token), self::RESET_TTL_MINUTES);
    }

    public function isValidResetToken(string $token): bool
    {
        return $this->tokens->activePasswordReset(hash('sha256', $token)) !== null;
    }

    public function resetPassword(string $token, string $password): void
    {
        $record = $this->tokens->activePasswordReset(hash('sha256', $token));
        if (!$record) {
            throw new ValidationException('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
        }
        $this->assertStrongPassword($password);

        $userId = (int) $record['user_id'];
        $this->users->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        $this->users->markEmailVerified($userId);     // mở được thư nghĩa là sở hữu email
        $this->tokens->markPasswordResetUsed((int) $record['id']);
        $user = $this->users->findById($userId);
        $this->tokens->clearFailedLogins($user->email);
    }

    // ------------------------------------------------------------------
    // Hồ sơ
    // ------------------------------------------------------------------

    public function currentUser(): ?User
    {
        $id = Auth::id();
        return $id ? $this->users->findById($id) : null;
    }

    public function updateProfile(int $userId, string $fullName, string $phone): void
    {
        $fullName = trim($fullName);
        $phone    = trim($phone);
        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            throw new ValidationException('Họ tên phải từ 2 đến 100 ký tự.');
        }
        if ($phone !== '' && !preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.');
        }
        $this->users->updateProfile($userId, $fullName, $phone === '' ? null : $phone);
    }

    /** Đổi mật khẩu (hoặc tạo mật khẩu lần đầu với tài khoản Google/OTP chưa có mật khẩu). */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): void
    {
        $user = $this->users->findById($userId);
        if ($user->hasPassword() && !password_verify($currentPassword, $user->passwordHash)) {
            throw new ValidationException('Mật khẩu hiện tại không đúng.');
        }
        $this->assertStrongPassword($newPassword);
        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
    }

    // ------------------------------------------------------------------

    /** Điểm chung của cả ba cách đăng nhập: ghi nhận phiên rồi gộp giỏ hàng lúc còn là khách vào giỏ của thành viên. */
    private function completeLogin(User $user): void
    {
        Auth::login($user->id, $user->role);
        (new CartService())->mergeGuestCartIntoUser($user->id);
    }

    private function normalizeEmail(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            throw new ValidationException('Email không hợp lệ.');
        }
        return $email;
    }

    private function assertStrongPassword(string $password): void
    {
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new ValidationException('Mật khẩu phải từ 8 đến 72 ký tự.');
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new ValidationException('Mật khẩu phải có cả chữ và số.');
        }
    }

    /** Băm mã bí mật ngắn (OTP) kèm khoá của ứng dụng để lộ CSDL cũng không dò ngược được mã. */
    private function hashSecret(string $value): string
    {
        return hash_hmac('sha256', $value, (string) env('APP_KEY', ''));
    }

    private function nameFromEmail(string $email): string
    {
        return mb_substr(strstr($email, '@', true), 0, 100);
    }
}
