<?php
namespace App\Services;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\User;
use App\Repositories\AuthTokenRepository;
use App\Repositories\UserRepository;

/** Nghiệp vụ tài khoản: đăng ký, đăng nhập (mật khẩu, Google), quên mật khẩu bằng mã gửi qua email. */
class AuthService
{
    private const MAX_FAILS_PER_EMAIL = 5;     // số lần sai tối đa trong LOCK_MINUTES
    private const MAX_FAILS_PER_IP    = 20;
    private const LOCK_MINUTES        = 15;
    private const RESET_CODE_TTL_MINUTES  = 10;
    private const RESET_CODE_MAX_ATTEMPTS = 5;
    private const RESET_COOLDOWN_SEC      = 60;    // khoảng cách tối thiểu giữa hai lần gửi mã
    private const RESET_MAX_PER_HOUR      = 5;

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

    /** Tạo tài khoản và đăng nhập luôn; không cần bước xác nhận qua email. */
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

        if ($this->users->findByEmail($email)) {
            throw new ValidationException('Email này đã được đăng ký. Bạn hãy đăng nhập hoặc dùng "Quên mật khẩu".');
        }

        $id = $this->users->create($fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT), false);
        $this->completeLogin($this->users->findById($id));
    }

    // ------------------------------------------------------------------
    // Đăng nhập bằng mật khẩu
    // ------------------------------------------------------------------

    public function loginWithPassword(string $email, string $password): void
    {
        $this->completeLogin($this->verifyCredentials($email, $password));
    }

    /**
     * Kiểm tra email + mật khẩu (có giới hạn số lần sai theo email và theo IP) mà KHÔNG tạo phiên đăng nhập.
     * Dùng chung cho form đăng nhập (tạo session) và Web API (cấp Bearer token).
     *
     * @throws ValidationException
     */
    public function verifyCredentials(string $email, string $password): User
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
        $this->tokens->clearFailedLogins($email);
        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $this->users->updatePassword($user->id, password_hash($password, PASSWORD_DEFAULT));
        }
        return $user;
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

    /**
     * Gửi mã 6 số đặt lại mật khẩu nếu email có tài khoản. Không báo cho người gọi biết email có tồn tại hay không,
     * kể cả khi bị giới hạn tần suất, để không lộ danh sách tài khoản.
     */
    public function requestPasswordReset(string $email): void
    {
        $user = $this->users->findByEmail($this->normalizeEmail($email));
        if (!$user || $user->isLocked()) {
            return;
        }
        $since = $this->tokens->secondsSinceLastResetCode($user->id);
        if (($since !== null && $since < self::RESET_COOLDOWN_SEC)
            || $this->tokens->countResetCodes($user->id, 60) >= self::RESET_MAX_PER_HOUR) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->tokens->createResetCode($user->id, $this->hashSecret($code), self::RESET_CODE_TTL_MINUTES);

        // Gửi thư sau khi đã trả trang cho người dùng, để họ không phải chờ máy chủ thư
        $mailer = $this->mailer;
        $to     = $user->email;
        defer(function () use ($mailer, $to, $code) {
            $mailer->sendPasswordResetCode($to, $code, self::RESET_CODE_TTL_MINUTES);
        });
    }

    /** Kiểm tra mã 6 số và đặt mật khẩu mới. */
    public function resetPasswordWithCode(string $email, string $code, string $password): void
    {
        $this->assertStrongPassword($password);    // kiểm tra trước để mật khẩu sai dạng không làm mất lượt thử mã

        $invalid = 'Mã không đúng hoặc đã hết hạn. Vui lòng kiểm tra lại hoặc yêu cầu mã mới.';
        $user    = $this->users->findByEmail($this->normalizeEmail($email));
        $record  = $user ? $this->tokens->activeResetCode($user->id) : null;

        if (!$record || $record['attempts'] >= self::RESET_CODE_MAX_ATTEMPTS) {
            throw new ValidationException($invalid);
        }
        if (!hash_equals($record['code_hash'], $this->hashSecret(trim($code)))) {
            $this->tokens->increaseResetAttempts((int) $record['id']);
            throw new ValidationException($invalid);
        }

        $this->users->updatePassword($user->id, password_hash($password, PASSWORD_DEFAULT));
        $this->users->markEmailVerified($user->id);     // nhận được mã nghĩa là sở hữu email
        $this->tokens->markResetCodeUsed((int) $record['id']);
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

    /** Băm mã bí mật ngắn (mã 6 số) kèm khoá của ứng dụng để lộ CSDL cũng không dò ngược được mã. */
    private function hashSecret(string $value): string
    {
        return hash_hmac('sha256', $value, (string) env('APP_KEY', ''));
    }

    private function nameFromEmail(string $email): string
    {
        return mb_substr(strstr($email, '@', true), 0, 100);
    }
}
