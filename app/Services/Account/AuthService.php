<?php
namespace App\Services\Account;

use App\Core\Auth;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\User;
use App\Repositories\Account\AuthTokenRepository;
use App\Repositories\Account\PendingRegistrationRepository;
use App\Repositories\Account\UserRepository;
use App\Services\Order\CartService;
use App\Services\Shared\Captcha;
use App\Services\Shared\Mailer;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Nghiệp vụ tài khoản của QT-1: đăng ký có xác minh email (UC-1.1), đăng nhập bằng mật khẩu và khoá / mở khoá (UC-1.2),
 * đăng nhập bằng Google (UC-1.3), hồ sơ và đổi mật khẩu (UC-1.6). Quên mật khẩu (UC-1.4) nằm ở PasswordResetService.
 *
 * Mọi con số (hạn liên kết, số lần sai, giới hạn gửi thư...) đọc từ Settings, khai báo ở config/settings/qt1_tai_khoan.php (D-27).
 */
class AuthService
{
    // Kết quả của activate() và unlockWithToken()
    public const LINK_OK      = 'ok';
    public const LINK_EXPIRED = 'expired';     // hết hạn hoặc đã bị thay bằng liên kết mới: còn gửi lại được
    public const LINK_EXISTS  = 'exists';      // email đã có tài khoản
    public const LINK_INVALID = 'invalid';     // không có liên kết nào như vậy (sai hoặc đã dùng xong)

    public const CAPTCHA_REGISTER = 'register';
    public const CAPTCHA_LOGIN    = 'login';

    public const MSG_EMAIL_TAKEN    = 'Email này đã được đăng ký. Bạn hãy đăng nhập hoặc dùng Quên mật khẩu.';
    public const MSG_EMAIL_HAS_USER = 'Email này đã có tài khoản. Bạn hãy đăng nhập.';
    public const MSG_TOO_MANY_MAILS = 'Bạn đã yêu cầu quá nhiều lần. Vui lòng thử lại sau.';
    public const MSG_LOGIN_LOCKED   = 'Bạn đã nhập sai quá nhiều lần. Chúng tôi đã gửi email để bạn xác nhận mở khoá, hoặc bạn có thể dùng Quên mật khẩu.';
    public const MSG_WRONG_LOGIN    = 'Email hoặc mật khẩu không đúng.';
    public const MSG_ACCOUNT_LOCKED = 'Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng.';
    public const MSG_INTERNAL_GOOGLE = 'Tài khoản nội bộ hãy đăng nhập bằng mật khẩu.';

    /** Khoá phiên: form đăng nhập đang hiện captcha (từ lần sai thứ 3, UC-1.2). */
    private const SESSION_LOGIN_CAPTCHA = 'login_captcha';

    private UserRepository $users;
    private AuthTokenRepository $tokens;
    private PendingRegistrationRepository $pending;
    private Mailer $mailer;

    public function __construct(
        ?UserRepository $users = null,
        ?AuthTokenRepository $tokens = null,
        ?Mailer $mailer = null,
        ?PendingRegistrationRepository $pending = null
    ) {
        $this->users   = $users   ?? new UserRepository();
        $this->tokens  = $tokens  ?? new AuthTokenRepository();
        $this->mailer  = $mailer  ?? new Mailer();
        $this->pending = $pending ?? new PendingRegistrationRepository();
    }

    // ------------------------------------------------------------------
    // UC-1.1 Đăng ký: yêu cầu chờ kích hoạt -> thư kích hoạt -> bấm liên kết mới tạo tài khoản (D-48)
    // ------------------------------------------------------------------

    /**
     * Kiểm tra dữ liệu, lưu yêu cầu đăng ký chờ kích hoạt (CHƯA tạo tài khoản) và gửi thư có liên kết kích hoạt.
     * Captcha do controller kiểm tra trước khi gọi.
     *
     * @return int id của yêu cầu chờ kích hoạt (để trang "đã gửi thư" gửi lại thư)
     */
    public function register(string $fullName, string $email, string $phone, string $password, string $passwordConfirm): int
    {
        $fullName = trim($fullName);
        $phone    = trim($phone);

        AccountRules::assertFullName($fullName);
        $email = AccountRules::normalizeEmail($email);
        AccountRules::assertPhone($phone);
        AccountRules::assertStrongPassword($password);
        if ($password !== $passwordConfirm) {
            throw new ValidationException('Hai mật khẩu nhập không khớp.');
        }

        if ($this->users->findByEmail($email)) {
            throw new ValidationException(self::MSG_EMAIL_TAKEN);
        }
        $this->assertCanSendActivation($email);

        return $this->createPendingAndSend($email, $fullName, $phone, password_hash($password, PASSWORD_DEFAULT));
    }

    /**
     * "Gửi lại thư": dùng lại thông tin của yêu cầu đã lưu, tạo liên kết mới (liên kết cũ hết hiệu lực).
     * Yêu cầu được xác định bằng id giữ trong phiên (trang "đã gửi thư") hoặc bằng mã của liên kết cũ (trang "liên kết hết hạn").
     *
     * @return int id của yêu cầu mới
     */
    public function resendActivation(?int $pendingId, string $oldToken = ''): int
    {
        $request = null;
        if ($oldToken !== '') {
            $request = $this->pending->findByTokenHash(AccountRules::hashSecret($oldToken));
        } elseif ($pendingId !== null) {
            $request = $this->pending->findById($pendingId);
        }
        if (!$request) {
            throw new ValidationException('Không tìm thấy yêu cầu đăng ký. Bạn hãy đăng ký lại.');
        }
        if ($this->users->findByEmail($request['email'])) {
            throw new ValidationException(self::MSG_EMAIL_HAS_USER);
        }
        $this->assertCanSendActivation($request['email']);

        return $this->createPendingAndSend($request['email'], $request['full_name'], $request['phone'], $request['password_hash']);
    }

    /**
     * Khách bấm liên kết kích hoạt: liên kết còn hạn, chưa dùng và email chưa có tài khoản thì tạo tài khoản khách hàng
     * (email đã xác minh, hạng thấp nhất), huỷ mọi yêu cầu của email, xoá lần đăng nhập sai / khoá cũ của email (D-49).
     * Không đăng nhập hộ: khách tự đăng nhập ở UC-1.2.
     *
     * @return array{status: string, email: ?string} status là một trong các hằng LINK_*
     */
    public function activate(string $token): array
    {
        $request = $token === '' ? null : $this->pending->findByTokenHash(AccountRules::hashSecret($token));
        if (!$request) {
            return ['status' => self::LINK_INVALID, 'email' => null];
        }
        $email = $request['email'];

        // Email đã có tài khoản trong lúc chờ (đã kích hoạt bằng liên kết trước, hoặc vừa đăng ký bằng Google)
        if ($this->users->findByEmail($email)) {
            return ['status' => self::LINK_EXISTS, 'email' => $email];
        }
        if ($request['used_at'] !== null || $request['cancelled_at'] !== null || $request['is_expired']) {
            return ['status' => self::LINK_EXPIRED, 'email' => $email];
        }

        try {
            $this->users->transaction(function () use ($request, $email): void {
                $this->users->create($request['full_name'], $email, $request['phone'], $request['password_hash'], true);
                $this->pending->markUsed((int) $request['id'], $email);
                $this->tokens->clearFailedLogins($email);
            });
        } catch (\PDOException $e) {
            // Hai lần bấm cùng lúc: khoá duy nhất của users.email chặn tài khoản trùng
            if ($e->getCode() === '23000' && $this->users->findByEmail($email)) {
                return ['status' => self::LINK_EXISTS, 'email' => $email];
            }
            throw $e;
        }
        return ['status' => self::LINK_OK, 'email' => $email];
    }

    /** Email của một yêu cầu chờ kích hoạt (cho trang "đã gửi thư"); null nếu không còn. */
    public function pendingEmail(int $pendingId): ?string
    {
        $request = $this->pending->findById($pendingId);
        return $request ? $request['email'] : null;
    }

    /** Giới hạn gửi thư kích hoạt cho một email: cách nhau tối thiểu N giây, tối đa M thư mỗi giờ (kể cả gửi lại). */
    private function assertCanSendActivation(string $email): void
    {
        $since = $this->pending->secondsSinceLast($email);
        if (($since !== null && $since < Settings::int('qt1_activation_resend_seconds'))
            || $this->pending->countByEmail($email, 60) >= Settings::int('qt1_activation_max_per_hour')) {
            throw new ValidationException(self::MSG_TOO_MANY_MAILS);
        }
    }

    private function createPendingAndSend(string $email, string $fullName, string $phone, string $passwordHash): int
    {
        $token = AccountRules::newToken();
        $ttl   = max(1, Settings::int('qt1_activation_ttl_hours'));
        $id    = $this->users->transaction(function () use ($email, $fullName, $phone, $passwordHash, $token, $ttl): int {
            return $this->pending->create($email, $fullName, $phone, $passwordHash, AccountRules::hashSecret($token), $ttl);
        });

        // Gửi thư sau khi đã trả trang cho người dùng, để họ không phải chờ máy chủ thư
        $mailer = $this->mailer;
        $link   = app_url('/dang-ky/kich-hoat/' . $token);
        defer(function () use ($mailer, $email, $fullName, $link, $ttl) {
            $mailer->sendActivationLink($email, $fullName, $link, $ttl);
        });
        return $id;
    }

    // ------------------------------------------------------------------
    // UC-1.2 Đăng nhập bằng mật khẩu
    // ------------------------------------------------------------------

    /** Form đăng nhập có đang phải hiện captcha không (đã sai từ lần thứ 3 trở lên trong phiên này). */
    public function loginCaptchaRequired(): bool
    {
        return (bool) Session::get(self::SESSION_LOGIN_CAPTCHA, false);
    }

    /**
     * Thứ tự kiểm tra theo UC-1.2: (2) email đang bị khoá do sai nhiều lần, máy đang bị khoá tạm theo IP;
     * (3) captcha khi form đang hiện captcha, mật khẩu, tài khoản không bị chủ tiệm khoá.
     *
     * @param mixed $captcha nội dung ô captcha của form (null khi form không có ô này)
     */
    /**
     * Số lần đã sai mật khẩu của email này / tối đa, để trang đăng nhập hiện dòng "Đã sai n/5 lần, còn m lần" (D-113).
     *
     * @return array{fails: int, max: int, left: int}
     */
    public function loginFailStatus(string $email): array
    {
        $max = max(1, Settings::int('qt1_login_max_fails'));
        try {
            $fails = $this->tokens->countFailedByEmail(AccountRules::normalizeEmail($email));
        } catch (ValidationException $e) {
            $fails = 0;
        }
        return ['fails' => min($fails, $max), 'max' => $max, 'left' => max(0, $max - $fails)];
    }

    public function loginWithPassword(string $email, string $password, $captcha = null): void
    {
        try {
            $email = AccountRules::normalizeEmail($email);
        } catch (ValidationException $e) {
            throw new ValidationException(self::MSG_WRONG_LOGIN);   // email sai dạng thì không thể có tài khoản
        }
        $ip       = client_ip();
        $maxFails = max(1, Settings::int('qt1_login_max_fails'));
        $user     = $this->users->findByEmail($email);
        $fails    = $this->tokens->countFailedByEmail($email);

        // Bước 2. Email có tài khoản: xem cờ khoá của tài khoản. Email chưa có tài khoản: đã sai đủ số lần liên tiếp chưa (D-49).
        $locked = $user ? $this->users->isPasswordLoginLocked($user->id) : $fails >= $maxFails;
        if ($locked) {
            throw new ValidationException(self::MSG_LOGIN_LOCKED);
        }
        $ipWindow = max(1, Settings::int('qt1_login_ip_window_minutes'));
        if ($this->tokens->countFailedByIp($ip, $ipWindow) >= Settings::int('qt1_login_ip_max_fails')) {
            throw new ValidationException("Vui lòng thử lại sau $ipWindow phút.");
        }

        // Bước 3. Captcha: CHỈ kiểm tra khi form đang hiện captcha (đúng đặc tả UC-1.2 bước 3). Form hiện captcha từ lần sai
        // thứ 3 của email (cờ trong phiên, đặt ở nhánh sai mật khẩu bên dưới). Sai captcha không tính là sai mật khẩu.
        $captchaAfter = max(1, Settings::int('qt1_login_captcha_after_fails'));
        if ($this->loginCaptchaRequired()) {
            Captcha::assertValid(self::CAPTCHA_LOGIN, $captcha);   // sai: "Mã captcha không đúng."; sai 5 lần: khoá form 10 phút (D-105)
        }

        if ($user && $user->hasPassword()) {
            $valid = password_verify($password, $user->passwordHash);
        } else {
            // Vẫn băm một lần để thời gian phản hồi không tiết lộ email có tồn tại hay không
            password_hash($password, PASSWORD_DEFAULT);
            $valid = false;
        }

        if (!$valid) {
            $fails++;
            $lockNow = $fails >= $maxFails;
            $token   = $lockNow && $user ? AccountRules::newToken() : null;
            $ttl     = max(1, Settings::int('qt1_login_unlock_ttl_minutes'));

            $this->users->transaction(function () use ($email, $ip, $user, $token, $ttl): void {
                $this->tokens->recordFailedLogin($email, $ip);
                if ($token !== null) {
                    $this->users->lockPasswordLogin($user->id, AccountRules::hashSecret($token), $ttl);
                }
            });
            if ($fails >= $captchaAfter) {
                Session::set(self::SESSION_LOGIN_CAPTCHA, true);
            }
            if ($lockNow) {
                // Email có tài khoản: gửi thư cảnh báo kèm liên kết mở khoá. Email chưa có tài khoản: chỉ khoá, không gửi thư (D-49).
                if ($token !== null) {
                    $this->sendUnlockMail($user->email, $token, $maxFails, $ttl);
                }
                throw new ValidationException(self::MSG_LOGIN_LOCKED);
            }
            // Báo số lần còn lại (D-108): email chưa có tài khoản cũng được đếm (D-49) nên không lộ email nào có tài khoản
            $left = $maxFails - $fails;
            throw new ValidationException(self::MSG_WRONG_LOGIN . ' Bạn còn ' . $left . ' lần thử; sai đủ ' . $maxFails
                . ' lần, đăng nhập bằng mật khẩu sẽ bị khoá và phải mở khoá qua email.');
        }

        if ($user->isLocked()) {
            throw new ValidationException(self::MSG_ACCOUNT_LOCKED);
        }

        $this->users->transaction(function () use ($user, $email, $password): void {
            $this->tokens->clearFailedLogins($email);
            if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
                $this->users->updatePassword($user->id, password_hash($password, PASSWORD_DEFAULT));
            }
        });
        Session::forget(self::SESSION_LOGIN_CAPTCHA);
        $this->completeLogin($user);
    }

    /**
     * Chủ tài khoản bấm liên kết "Đây là tôi, mở khoá" trong email: còn hạn và chưa dùng thì mở khoá, xoá bộ đếm sai.
     *
     * @return array{status: string, email: ?string} LINK_OK | LINK_EXPIRED (cho gửi lại email) | LINK_INVALID
     */
    public function unlockWithToken(string $token): array
    {
        $found = $token === '' ? null : $this->users->findByUnlockHash(AccountRules::hashSecret($token));
        if (!$found || !$found['locked']) {
            return ['status' => self::LINK_INVALID, 'email' => null];
        }
        /** @var User $user */
        $user = $found['user'];
        if ($found['expired']) {
            return ['status' => self::LINK_EXPIRED, 'email' => $user->email];
        }
        $this->users->transaction(function () use ($user): void {
            $this->users->unlockPasswordLogin($user->id);
            $this->tokens->clearFailedLogins($user->email);
        });
        Session::forget(self::SESSION_LOGIN_CAPTCHA);
        return ['status' => self::LINK_OK, 'email' => $user->email];
    }

    /**
     * Gửi lại email mở khoá từ trang "Liên kết đã hết hạn": người gửi phải có mã của liên kết mới nhất (lấy từ email).
     * Liên kết cũ hết hiệu lực. Trả về false khi mã không khớp tài khoản nào đang bị khoá.
     */
    public function resendUnlockEmail(string $oldToken): bool
    {
        $found = $oldToken === '' ? null : $this->users->findByUnlockHash(AccountRules::hashSecret($oldToken));
        if (!$found || !$found['locked']) {
            return false;
        }
        /** @var User $user */
        $user  = $found['user'];
        $token = AccountRules::newToken();
        $ttl   = max(1, Settings::int('qt1_login_unlock_ttl_minutes'));
        $this->users->lockPasswordLogin($user->id, AccountRules::hashSecret($token), $ttl);
        $this->sendUnlockMail($user->email, $token, max(1, Settings::int('qt1_login_max_fails')), $ttl);
        return true;
    }

    private function sendUnlockMail(string $to, string $token, int $maxFails, int $ttlMinutes): void
    {
        $mailer = $this->mailer;
        $link   = app_url('/dang-nhap/mo-khoa/' . $token);
        defer(function () use ($mailer, $to, $link, $maxFails, $ttlMinutes) {
            $mailer->sendLoginLockedWarning($to, $link, $maxFails, $ttlMinutes);
        });
    }

    // ------------------------------------------------------------------
    // UC-1.3 Đăng nhập và đăng ký bằng Google
    // ------------------------------------------------------------------

    /**
     * Chỉ khách hàng dùng Google (D-66). Email Google đã có tài khoản: dùng tài khoản đó, chưa liên kết thì liên kết,
     * giữ nguyên mật khẩu và gửi email báo (D-45). Chưa có: tạo tài khoản khách hàng mới, xoá lần đăng nhập sai cũ của email (D-49).
     * Không tính vào bộ đếm sai và vẫn dùng được khi đăng nhập bằng mật khẩu đang bị khoá (D-33).
     *
     * @param array{sub:string,email:string,name:string,picture:?string} $profile
     */
    public function loginWithGoogle(array $profile): void
    {
        $email     = mb_strtolower($profile['email']);
        $linkedNow = false;

        $user = $this->users->transaction(function () use ($profile, $email, &$linkedNow): User {
            $user     = $this->users->findByIdentity('google', $profile['sub']);
            $existing = $user ?? $this->users->findByEmail($email);

            if ($existing) {
                // Từ chối TRƯỚC khi liên kết: tài khoản nội bộ không đăng nhập, không liên kết Google; tài khoản bị chủ tiệm khoá
                if ($existing->isInternal()) {
                    throw new ValidationException(self::MSG_INTERNAL_GOOGLE);
                }
                if ($existing->isLocked()) {
                    throw new ValidationException(self::MSG_ACCOUNT_LOCKED);
                }
            }

            if (!$user) {
                if ($existing) {
                    $user      = $existing;
                    $linkedNow = true;
                    $this->users->markEmailVerified($user->id);     // Google đã xác minh email này
                } else {
                    $name = $profile['name'] !== '' ? $profile['name'] : (string) strstr($email, '@', true);
                    $id   = $this->users->create(mb_substr($name, 0, 100), $email, null, null, true, $profile['picture']);
                    $user = $this->users->findById($id);
                    $this->tokens->clearFailedLogins($email);
                    $this->pending->cancelByEmail($email);         // liên kết kích hoạt đang chờ của email này hết hiệu lực (D-48)
                }
                $this->users->linkIdentity($user->id, 'google', $profile['sub']);
            }
            $this->users->setAvatarIfEmpty($user->id, $profile['picture']);
            return $user;
        });

        if ($linkedNow) {
            $mailer = $this->mailer;
            $to     = $user->email;
            defer(function () use ($mailer, $to) {
                $mailer->sendGoogleLinkedNotice($to);
            });
        }
        $this->completeLogin($user);
    }

    // ------------------------------------------------------------------
    // UC-1.6 Hồ sơ, đổi mật khẩu
    // ------------------------------------------------------------------

    public function currentUser(): ?User
    {
        $id = Auth::id();
        return $id ? $this->users->findById($id) : null;
    }

    /** Tên hạng thành viên của khách hàng (thẻ Thành viên); null nếu chưa xếp hạng. */
    public function tierName(int $userId): ?string
    {
        return $this->users->tierName($userId);
    }

    /**
     * Số điện thoại bắt buộc. Riêng tài khoản tạo từ Google (chưa từng có số) được để trống cho đến khi tự thêm;
     * đã có số thì không xoá trống được (D-47).
     */
    public function phoneRequired(User $user): bool
    {
        return ($user->phone !== null && $user->phone !== '') || !$this->users->hasIdentity($user->id, 'google');
    }

    public function updateProfile(int $userId, string $fullName, string $phone): void
    {
        $fullName = trim($fullName);
        $phone    = trim($phone);
        AccountRules::assertFullName($fullName);

        $user = $this->users->findById($userId);
        if ($phone !== '' || $this->phoneRequired($user)) {
            AccountRules::assertPhone($phone);
        }
        $this->users->updateProfile($userId, $fullName, $phone === '' ? null : $phone);
    }

    /** Đổi mật khẩu, hoặc tạo mật khẩu lần đầu với tài khoản tạo bằng Google (không hỏi mật khẩu hiện tại). */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $newPasswordConfirm): void
    {
        $user = $this->users->findById($userId);
        if ($user->hasPassword() && !password_verify($currentPassword, $user->passwordHash)) {
            throw new ValidationException('Mật khẩu hiện tại không đúng.');
        }
        AccountRules::assertStrongPassword($newPassword);
        if ($newPassword !== $newPasswordConfirm) {
            throw new ValidationException('Hai mật khẩu mới nhập không khớp.');
        }
        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
    }

    // ------------------------------------------------------------------

    /** Điểm chung của các cách đăng nhập: tạo phiên mới rồi gộp giỏ hàng lúc còn là khách vào giỏ của tài khoản. */
    private function completeLogin(User $user): void
    {
        Auth::login($user->id, $user->role);
        (new CartService())->mergeGuestCartIntoUser($user->id);
        if (in_array($user->role, User::ADMIN_ROLES, true)) {
            ActivityLog::record('admin.login', 'user', $user->id, User::roleLabelOf($user->role));
        }
    }
}
