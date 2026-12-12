<?php
namespace App\Services\Account;

use App\Core\ValidationException;
use App\Repositories\Account\AuthTokenRepository;
use App\Repositories\Account\UserRepository;
use App\Services\Shared\Mailer;
use App\Services\System\Settings;

/**
 * UC-1.4 Quên mật khẩu: gửi mã 6 số qua email (requestCode), kiểm tra mã ở màn nhập mã (verifyCode),
 * rồi đặt mật khẩu mới ở màn riêng (resetPassword) - đúng hai bước 5-6 và 7-8 của đặc tả và HĐ-1.4.
 *
 * Không lộ email nào có tài khoản (D-46): mọi yêu cầu gửi mã đều được ghi theo email, kể cả email không có tài khoản
 * hoặc tài khoản bị chủ tiệm khoá (không có mã nào khớp được). Nhờ vậy giới hạn gửi mã, số lượt thử và mọi câu báo
 * diễn ra giống hệt nhau với mọi email. Captcha do controller kiểm tra trước khi gọi requestCode().
 */
class PasswordResetService
{
    public const CAPTCHA_REQUEST = 'forgot';
    public const CAPTCHA_RESEND  = 'forgot_resend';   // không còn dùng từ D-107 (gửi lại mã không captcha), giữ để tương thích

    public const MSG_SENT          = 'Nếu email này đã đăng ký, mã đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư (kể cả mục Thư rác).';
    public const MSG_TOO_MANY      = 'Bạn đã yêu cầu mã quá nhiều lần. Vui lòng thử lại sau.';
    public const MSG_CODE_EXPIRED  = 'Mã đã hết hạn. Vui lòng bấm Gửi lại mã.';
    public const MSG_MISMATCH      = 'Hai mật khẩu nhập không khớp.';

    private UserRepository $users;
    private AuthTokenRepository $tokens;
    private Mailer $mailer;

    public function __construct(?UserRepository $users = null, ?AuthTokenRepository $tokens = null, ?Mailer $mailer = null)
    {
        $this->users  = $users  ?? new UserRepository();
        $this->tokens = $tokens ?? new AuthTokenRepository();
        $this->mailer = $mailer ?? new Mailer();
    }

    /** Thời hạn của mã (phút), để hiện trên trang nhập mã. */
    public function codeTtlMinutes(): int
    {
        return max(1, Settings::int('qt1_reset_code_ttl_minutes'));
    }

    /** Còn bao nhiêu giây nữa mới được gửi lại mã cho $email (0 = gửi được ngay). Màn nhập mã đếm ngược theo số này (D-105). */
    public function resendWaitSeconds(string $email): int
    {
        $since = $this->tokens->secondsSinceLastResetCode(AccountRules::normalizeEmail($email));
        return $since === null ? 0 : max(0, Settings::int('qt1_reset_resend_seconds') - $since);
    }

    /**
     * Bước 2-3: kiểm tra giới hạn gửi mã rồi, tuỳ email:
     *  - tài khoản đang hoạt động: tạo mã 6 số (chỉ lưu bản băm), gửi thư;
     *  - tài khoản bị chủ tiệm khoá: không gửi mã, gửi thư báo tài khoản đang bị khoá;
     *  - không có tài khoản (kể cả đăng ký chưa kích hoạt): không gửi thư.
     * Người gọi luôn hiện cùng một câu báo MSG_SENT.
     *
     * @return string email đã chuẩn hoá
     * @throws ValidationException email sai dạng, hoặc vượt giới hạn gửi (MSG_TOO_MANY)
     */
    public function requestCode(string $email): string
    {
        $email = AccountRules::normalizeEmail($email);

        // Giới hạn gửi, báo rõ lý do và thời gian chờ (D-108)
        $since   = $this->tokens->secondsSinceLastResetCode($email);
        $gap     = Settings::int('qt1_reset_resend_seconds');
        $perHour = Settings::int('qt1_reset_max_per_hour');
        if ($since !== null && $since < $gap) {
            throw new ValidationException('Bạn vừa yêu cầu mã. Vui lòng chờ ' . ($gap - $since) . ' giây rồi gửi lại.');
        }
        if ($this->tokens->countResetCodes($email, 60) >= $perHour) {
            throw new ValidationException('Bạn đã gửi mã ' . $perHour . ' lần trong 1 giờ. Vui lòng thử lại sau '
                . $this->tokens->minutesUntilResetQuotaFrees($email, 60) . ' phút.');
        }

        $ttl    = $this->codeTtlMinutes();
        $user   = $this->users->findByEmail($email);
        $active = $user !== null && !$user->isLocked();
        $code   = $active ? str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT) : null;

        $this->users->transaction(function () use ($email, $user, $code, $ttl): void {
            $this->tokens->createResetCode(
                $email,
                $code !== null ? $user->id : null,
                $code !== null ? AccountRules::hashSecret($code) : '',
                $ttl
            );
        });

        // Gửi thư sau khi đã trả trang cho người dùng, để họ không phải chờ máy chủ thư
        if ($user !== null) {
            $mailer = $this->mailer;
            defer(function () use ($mailer, $email, $code, $ttl) {
                if ($code !== null) {
                    $mailer->sendPasswordResetCode($email, $code, $ttl);
                } else {
                    $mailer->sendAccountLockedNotice($email);
                }
            });
        }
        return $email;
    }

    /**
     * Bước 5-6 (màn nhập mã): kiểm tra mã 6 số đúng và còn hạn. Mã CHƯA bị huỷ ở bước này; mã chỉ bị huỷ khi đã lưu
     * mật khẩu mới (bước 8), khi sai đủ số lần, hoặc khi có mã mới thay.
     *
     * @return int id của mã vừa kiểm tra đúng; controller giữ trong phiên để mở màn đặt mật khẩu mới (bước 7)
     * @throws ValidationException "Mã không đúng. Bạn còn n lần thử." / "Bạn đã nhập sai N lần..." / "Mã đã hết hạn..."
     */
    public function verifyCode(string $email, string $code): int
    {
        $max    = max(1, Settings::int('qt1_reset_code_max_attempts'));
        $record = $this->tokens->latestResetCode(mb_strtolower(trim($email)));

        if (!$record) {
            throw new ValidationException(self::MSG_CODE_EXPIRED);
        }
        if ($record['used_at'] !== null) {
            // Mã đã bị huỷ: do sai đủ số lần, hoặc đã dùng / đã có mã khác thay
            throw new ValidationException((int) $record['attempts'] >= $max ? $this->tooManyWrongMessage($max) : self::MSG_CODE_EXPIRED);
        }
        if ($record['is_expired']) {
            throw new ValidationException(self::MSG_CODE_EXPIRED);
        }

        $hash = (string) $record['code_hash'];
        if ($hash === '' || !hash_equals($hash, AccountRules::hashSecret(trim($code)))) {
            $attempts = (int) $record['attempts'] + 1;
            $this->users->transaction(function () use ($record, $attempts, $max): void {
                $this->tokens->increaseResetAttempts((int) $record['id']);
                if ($attempts >= $max) {
                    $this->tokens->markResetCodeUsed((int) $record['id']);
                }
            });
            if ($attempts >= $max) {
                throw new ValidationException($this->tooManyWrongMessage($max));
            }
            throw new ValidationException('Mã không đúng. Bạn còn ' . ($max - $attempts) . ' lần thử; sai đủ ' . $max . ' lần, mã sẽ bị huỷ và bạn phải gửi lại mã.');
        }
        return (int) $record['id'];
    }

    /**
     * Số liệu cho màn nhập mã (D-108): đã gửi bao nhiêu mã trong giờ này / tối đa, còn gửi được mấy lần,
     * mã hiện tại đã nhập sai mấy lần / tối đa.
     *
     * @return array{sent: int, send_max: int, send_left: int, wrong: int, wrong_max: int}
     */
    public function status(string $email): array
    {
        $email   = AccountRules::normalizeEmail($email);
        $perHour = max(1, Settings::int('qt1_reset_max_per_hour'));
        $sent    = $this->tokens->countResetCodes($email, 60);
        $record  = $this->tokens->latestResetCode($email);
        $usable  = $record && $record['used_at'] === null && !$record['is_expired'];
        return [
            'sent'      => $sent,
            'send_max'  => $perHour,
            'send_left' => max(0, $perHour - $sent),
            'wrong'     => $usable ? (int) $record['attempts'] : 0,
            'wrong_max' => max(1, Settings::int('qt1_reset_code_max_attempts')),
        ];
    }

    /**
     * Mã $codeId (đã kiểm tra đúng ở verifyCode) có còn dùng được để đặt mật khẩu mới cho $email không:
     * vẫn là mã mới nhất của email, chưa bị huỷ / chưa dùng, còn hạn và tài khoản còn tồn tại.
     */
    public function codeStillUsable(string $email, int $codeId): bool
    {
        return $this->usableRecord($email, $codeId) !== null;
    }

    /**
     * Bước 7-9 (màn đặt mật khẩu mới): kiểm tra mật khẩu mới hợp lệ và hai lần nhập khớp, rồi băm và lưu mật khẩu mới,
     * huỷ mã, coi email là đã xác minh và mở khoá đăng nhập bằng mật khẩu nếu đang khoá (D-33).
     * Mật khẩu yếu hoặc không khớp không đụng tới mã hay số lượt thử mã.
     *
     * @param int $codeId id của mã đã kiểm tra đúng ở verifyCode()
     * @throws ValidationException MSG_CODE_EXPIRED khi mã không còn dùng được (quay lại màn nhập mã);
     *                             AccountRules::WEAK_PASSWORD / MSG_MISMATCH khi mật khẩu mới sai (ở lại màn đặt mật khẩu)
     */
    public function resetPassword(string $email, int $codeId, string $password, string $passwordConfirm): void
    {
        $record = $this->usableRecord($email, $codeId);
        if ($record === null) {
            throw new ValidationException(self::MSG_CODE_EXPIRED);
        }
        AccountRules::assertStrongPassword($password);
        if ($password !== $passwordConfirm) {
            throw new ValidationException(self::MSG_MISMATCH);
        }

        $user = $record['user'];
        $this->users->transaction(function () use ($user, $record, $password): void {
            $this->users->updatePassword($user->id, password_hash($password, PASSWORD_DEFAULT));
            $this->users->markEmailVerified($user->id);     // nhận được mã nghĩa là sở hữu email
            $this->tokens->markResetCodeUsed((int) $record['id']);
            $this->users->unlockPasswordLogin($user->id);
            $this->tokens->clearFailedLogins($user->email);
        });
    }

    /** @return array|null dòng mã kèm 'user' (tài khoản của mã); null khi mã không còn dùng được */
    private function usableRecord(string $email, int $codeId): ?array
    {
        $record = $this->tokens->latestResetCode(mb_strtolower(trim($email)));
        if (!$record || (int) $record['id'] !== $codeId || $record['used_at'] !== null || $record['is_expired']
            || $record['user_id'] === null || (string) $record['code_hash'] === '') {
            return null;
        }
        $user = $this->users->findById((int) $record['user_id']);
        return $user ? $record + ['user' => $user] : null;
    }

    private function tooManyWrongMessage(int $max): string
    {
        return "Bạn đã nhập sai $max lần. Vui lòng bấm Gửi lại mã.";
    }
}
