<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\User;
use App\Services\Account\AuthService;
use App\Services\Account\GoogleOAuthService;
use App\Services\Account\PasswordResetService;
use App\Services\Shared\Captcha;

class AuthController extends Controller
{
    /**
     * Ba trang chỉ hiện form cho người CHƯA đăng nhập (D-49). Khoá là giá trị ô "ve" của nút "Đăng xuất" trên câu báo:
     * đăng xuất xong thì mở lại đúng trang đó (UC-1.7).
     */
    private const GUEST_PAGES = [
        'dang-ky'       => ['Đăng ký', 'Bạn đang đăng nhập. Hãy đăng xuất nếu muốn đăng ký tài khoản khác.'],
        'dang-nhap'     => ['Đăng nhập', 'Bạn đang đăng nhập. Hãy đăng xuất nếu muốn đăng nhập bằng tài khoản khác.'],
        'quen-mat-khau' => ['Quên mật khẩu', 'Bạn đang đăng nhập. Nếu quên mật khẩu, hãy đăng xuất rồi dùng Quên mật khẩu.'],
    ];

    /** Khoá phiên: id yêu cầu đăng ký chờ kích hoạt vừa tạo (trang "đã gửi thư" dùng để gửi lại thư). */
    private const SESSION_PENDING = 'pending_registration_id';
    /** Khoá phiên: email đang đặt lại mật khẩu. */
    private const SESSION_RESET_EMAIL = 'reset_email';
    /** Khoá phiên: id của mã đặt lại mật khẩu đã nhập đúng (mở màn đặt mật khẩu mới). */
    private const SESSION_RESET_CODE = 'reset_code_id';

    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    // ---------- Đăng nhập / đăng ký (chung một trang, hai bảng) ----------

    public function showLogin(): void
    {
        $this->showAuthPage('login');
    }

    public function showRegister(): void
    {
        $this->showAuthPage('register');
    }

    private function showAuthPage(string $panel): void
    {
        if ($panel === 'login' && $this->signedInUser() !== null) {
            // Đang đăng nhập mà mở trang Đăng nhập: vào thẳng trang của vai trò, không hỏi lại (D-106)
            $this->redirectAfterLogin();
        }
        $this->guestOnly($panel === 'login' ? 'dang-nhap' : 'dang-ky');
        $this->view('auth/login', [
            'title'        => $panel === 'login' ? 'Đăng nhập' : 'Đăng ký',
            'panel'        => flash('panel') ?? $panel,
            'loginCaptcha' => $this->auth->loginCaptchaRequired(),
            // Dòng "Đã sai n/5 lần" dưới ô mật khẩu, chỉ khi email vừa nhập đã có lần sai (D-113)
            'loginStatus'  => $this->auth->loginFailStatus((string) (old('email') ?? '')),
        ], 'layouts/auth');
    }

    /** UC-1.2 */
    public function login(): void
    {
        if ($this->signedInUser() !== null) {
            // Gửi form đăng nhập khi phiên đang có người (ví dụ phiên cũ còn sót): bỏ phiên cũ rồi đăng nhập bằng tài khoản vừa nhập (D-106)
            Auth::logout();
        }
        $email = (string) ($_POST['email'] ?? '');
        try {
            $this->auth->loginWithPassword($email, (string) ($_POST['password'] ?? ''), $_POST['captcha'] ?? null);
        } catch (ValidationException $e) {
            $this->fail('/dang-nhap', $e->getMessage(), ['email' => $email], 'login');
        }
        $this->redirectAfterLogin();
    }

    /** Chủ tài khoản bấm liên kết "Đây là tôi, mở khoá" trong email cảnh báo (UC-1.2, D-33). */
    public function unlock(string $token): void
    {
        $result = $this->auth->unlockWithToken($token);
        if ($result['status'] === AuthService::LINK_OK) {
            flash('info', 'Đã mở khoá. Bạn hãy đăng nhập lại.');
            flash('_old', ['email' => $result['email']]);
            redirect('/dang-nhap');
        }
        $this->view('auth/link_result', [
            'title'        => 'Mở khoá đăng nhập',
            'heading'      => 'Mở khoá đăng nhập',
            'message'      => 'Liên kết đã hết hạn',
            'resendAction' => $result['status'] === AuthService::LINK_EXPIRED ? '/dang-nhap/mo-khoa/gui-lai' : null,
            'resendLabel'  => 'Gửi lại email',
            'token'        => $token,
        ], 'layouts/auth');
    }

    /** Gửi lại email mở khoá từ trang "Liên kết đã hết hạn". */
    public function resendUnlock(): void
    {
        if ($this->auth->resendUnlockEmail((string) ($_POST['token'] ?? ''))) {
            flash('info', 'Chúng tôi đã gửi email để bạn xác nhận mở khoá, hoặc bạn có thể dùng Quên mật khẩu.');
        } else {
            flash('error', 'Liên kết đã hết hạn');
        }
        redirect('/dang-nhap');
    }

    /** UC-1.1 bước 3-8 */
    public function register(): void
    {
        $this->guestOnlyPost('/dang-ky');
        $input = [
            'full_name' => (string) ($_POST['full_name'] ?? ''),
            'reg_email' => (string) ($_POST['email'] ?? ''),
            'phone'     => (string) ($_POST['phone'] ?? ''),
        ];
        try {
            Captcha::assertValid(AuthService::CAPTCHA_REGISTER, $_POST['captcha'] ?? '');
            $pendingId = $this->auth->register(
                $input['full_name'],
                $input['reg_email'],
                $input['phone'],
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['password_confirm'] ?? '')
            );
        } catch (ValidationException $e) {
            $this->fail('/dang-ky', $e->getMessage(), $input, 'register');
        }
        Session::set(self::SESSION_PENDING, $pendingId);
        redirect('/dang-ky/da-gui');
    }

    /** Trang báo đã gửi thư kích hoạt, có nút "Gửi lại thư" (UC-1.1 bước 8). */
    public function showRegisterSent(): void
    {
        $pendingId = Session::get(self::SESSION_PENDING);
        $email     = $pendingId !== null && !Auth::check() ? $this->auth->pendingEmail((int) $pendingId) : null;
        if ($email === null) {
            redirect('/dang-ky');
        }
        $this->view('auth/link_result', [
            'title'        => 'Đăng ký',
            'heading'      => 'Kiểm tra hộp thư của bạn',
            'message'      => 'Chúng tôi đã gửi thư kích hoạt tới email của bạn. Hãy mở thư và bấm liên kết để hoàn tất đăng ký.',
            'messageType'  => 'ok',
            'email'        => $email,
            'resendAction' => '/dang-ky/gui-lai',
            'resendLabel'  => 'Gửi lại thư',
            'token'        => '',
        ], 'layouts/auth');
    }

    /** "Gửi lại thư": từ trang "đã gửi thư" (yêu cầu giữ trong phiên) hoặc từ trang "liên kết hết hạn" (kèm mã của liên kết cũ). */
    public function resendActivation(): void
    {
        $token     = (string) ($_POST['token'] ?? '');
        $pendingId = Session::get(self::SESSION_PENDING);
        try {
            $newId = $this->auth->resendActivation($pendingId === null ? null : (int) $pendingId, $token);
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
            if ($e->getMessage() === AuthService::MSG_EMAIL_HAS_USER) {
                redirect('/dang-nhap');
            }
            // Vượt giới hạn gửi thư: báo ngay trên trang đang đứng
            redirect($token !== '' ? '/dang-ky/kich-hoat/' . rawurlencode($token) : ($pendingId !== null ? '/dang-ky/da-gui' : '/dang-ky'));
        }
        Session::set(self::SESSION_PENDING, $newId);
        redirect('/dang-ky/da-gui');
    }

    /** Khách bấm liên kết kích hoạt trong thư (UC-1.1 bước 9-12). Kích hoạt xong không tự đăng nhập (D-49). */
    public function activate(string $token): void
    {
        // Vừa bấm "Gửi lại thư" trên chính trang này mà bị giới hạn gửi: hiện lại trang kèm câu báo, không xử lý lại liên kết
        $resendError = flash('error');
        $result      = $this->auth->activate($token);

        if ($result['status'] === AuthService::LINK_OK) {
            Session::forget(self::SESSION_PENDING);
            flash('info', 'Đã kích hoạt tài khoản. Bạn hãy đăng nhập.');
            flash('_old', ['email' => $result['email']]);
            redirect('/dang-nhap');
        }
        if ($result['status'] === AuthService::LINK_EXISTS) {
            $this->view('auth/link_result', [
                'title'      => 'Kích hoạt tài khoản',
                'heading'    => 'Kích hoạt tài khoản',
                'message'    => AuthService::MSG_EMAIL_HAS_USER,
                'loginEmail' => $result['email'],
            ], 'layouts/auth');
            return;
        }
        $this->view('auth/link_result', [
            'title'        => 'Kích hoạt tài khoản',
            'heading'      => 'Kích hoạt tài khoản',
            'message'      => $resendError ?? 'Liên kết kích hoạt đã hết hạn. Bạn hãy bấm Gửi lại thư.',
            'resendAction' => $result['status'] === AuthService::LINK_EXPIRED ? '/dang-ky/gui-lai' : null,
            'resendLabel'  => 'Gửi lại thư',
            'token'        => $token,
            'registerLink' => $result['status'] !== AuthService::LINK_EXPIRED,
        ], 'layouts/auth');
    }

    /** UC-1.7. Bấm "Đăng xuất" ở câu báo của trang Đăng ký / Đăng nhập / Quên mật khẩu thì mở lại trang đó (D-49). */
    public function logout(): void
    {
        $back = (string) ($_POST['ve'] ?? '');
        Auth::logout();
        redirect(isset(self::GUEST_PAGES[$back]) ? '/' . $back : '/');
    }

    // ---------- Google (UC-1.3) ----------

    public function google(): void
    {
        $this->guestOnlyPost('/dang-nhap');
        if (!env('GOOGLE_CLIENT_ID') || !env('GOOGLE_CLIENT_SECRET')) {
            $this->fail('/dang-nhap', 'Chưa cấu hình đăng nhập Google.');
        }
        redirect((new GoogleOAuthService())->authorizationUrl());
    }

    public function googleCallback(): void
    {
        $this->guestOnlyPost('/dang-nhap');
        if (isset($_GET['error']) || empty($_GET['code'])) {
            $this->fail('/dang-nhap', 'Bạn đã huỷ đăng nhập bằng Google.');
        }
        try {
            $profile = (new GoogleOAuthService())->fetchProfile((string) $_GET['code'], (string) ($_GET['state'] ?? ''));
            $this->auth->loginWithGoogle($profile);
        } catch (ValidationException $e) {
            $this->fail('/dang-nhap', $e->getMessage());
        }
        $this->redirectAfterLogin();
    }

    // ---------- Quên mật khẩu (UC-1.4) ----------
    // Bước 1-4: nhập email + captcha, "Gửi mã"  ->  bước 5-6: màn nhập mã 6 số (/quen-mat-khau/xac-nhan)
    // ->  bước 7-8: mã đúng mới sang màn đặt mật khẩu mới (/quen-mat-khau/mat-khau-moi)  ->  về trang đăng nhập.

    public function showForgot(): void
    {
        $this->guestOnly('quen-mat-khau');
        $this->view('auth/forgot', ['title' => 'Quên mật khẩu'], 'layouts/auth');
    }

    /** "Gửi mã" (form đầu, có captcha) và "Gửi lại mã" (màn nhập mã, email giữ nguyên, không captcha: đã có đếm ngược 60 giây và giới hạn 5 mã mỗi giờ, D-107). */
    public function sendResetCode(): void
    {
        $this->guestOnlyPost('/quen-mat-khau');
        $resend = !empty($_POST['resend']);
        $email  = (string) ($resend ? Session::get(self::SESSION_RESET_EMAIL, '') : ($_POST['email'] ?? ''));
        $back   = $resend && $email !== '' ? '/quen-mat-khau/xac-nhan' : '/quen-mat-khau';
        try {
            if (!$resend) {
                Captcha::assertValid(PasswordResetService::CAPTCHA_REQUEST, $_POST['captcha'] ?? '');
            }
            $email = (new PasswordResetService())->requestCode($email);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage(), ['email' => $email]);
        }
        Session::set(self::SESSION_RESET_EMAIL, $email);
        Session::forget(self::SESSION_RESET_CODE);      // có mã mới thì mã cũ (kể cả mã đã nhập đúng) hết hiệu lực
        // Thông báo giống nhau dù email có tài khoản hay không, để không lộ danh sách tài khoản
        flash('info', PasswordResetService::MSG_SENT);
        redirect('/quen-mat-khau/xac-nhan');
    }

    /** Bước 5: màn nhập mã 6 số, kèm form "Gửi lại mã". */
    public function showReset(): void
    {
        $this->guestOnlyPost('/quen-mat-khau');
        $email = Session::get(self::SESSION_RESET_EMAIL);
        if (!$email) {
            redirect('/quen-mat-khau');
        }
        $service = new PasswordResetService();
        $this->view('auth/reset', [
            'title'      => 'Đặt lại mật khẩu',
            'email'      => $email,
            'ttlMinutes' => $service->codeTtlMinutes(),
            'resendWait' => $service->resendWaitSeconds((string) $email),
            'status'     => $service->status((string) $email),
            'hasError'   => isset($_SESSION['_flash']['error']),
        ], 'layouts/auth');
    }

    /** Bước 6: kiểm tra mã đúng và còn hạn; đúng thì sang màn đặt mật khẩu mới, sai thì ở lại màn nhập mã. */
    public function verifyResetCode(): void
    {
        $this->guestOnlyPost('/quen-mat-khau');
        $email = Session::get(self::SESSION_RESET_EMAIL);
        if (!$email) {
            redirect('/quen-mat-khau');
        }
        Session::forget(self::SESSION_RESET_CODE);
        try {
            $codeId = (new PasswordResetService())->verifyCode((string) $email, (string) ($_POST['code'] ?? ''));
        } catch (ValidationException $e) {
            $this->fail('/quen-mat-khau/xac-nhan', $e->getMessage());
        }
        Session::set(self::SESSION_RESET_CODE, $codeId);
        redirect('/quen-mat-khau/mat-khau-moi');
    }

    /** Bước 7: màn nhập mật khẩu mới và nhập lại; chỉ mở được sau khi đã nhập đúng mã. */
    public function showNewPassword(): void
    {
        $this->guestOnlyPost('/quen-mat-khau');
        [$email, $codeId] = $this->verifiedResetCode();
        if (!(new PasswordResetService())->codeStillUsable($email, $codeId)) {
            $this->resetCodeNoLongerUsable();
        }
        $this->view('auth/new_password', ['title' => 'Đặt lại mật khẩu', 'email' => $email], 'layouts/auth');
    }

    /** Bước 8-10: lưu mật khẩu mới, huỷ mã, mở khoá đăng nhập nếu đang khoá, về trang đăng nhập. */
    public function setNewPassword(): void
    {
        $this->guestOnlyPost('/quen-mat-khau');
        [$email, $codeId] = $this->verifiedResetCode();
        try {
            (new PasswordResetService())->resetPassword(
                $email,
                $codeId,
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['password_confirm'] ?? '')
            );
        } catch (ValidationException $e) {
            if ($e->getMessage() === PasswordResetService::MSG_CODE_EXPIRED) {
                $this->resetCodeNoLongerUsable();
            }
            // Mật khẩu yếu hoặc hai lần nhập không khớp: ở lại màn đặt mật khẩu (quay lại bước 7), mã không bị đụng tới
            $this->fail('/quen-mat-khau/mat-khau-moi', $e->getMessage());
        }
        Session::forget(self::SESSION_RESET_EMAIL);
        Session::forget(self::SESSION_RESET_CODE);
        flash('info', 'Đã đổi mật khẩu. Bạn hãy đăng nhập bằng mật khẩu mới.');
        flash('_old', ['email' => $email]);
        redirect('/dang-nhap');
    }

    /**
     * Email đang đặt lại mật khẩu và id của mã đã nhập đúng (giữ trong phiên). Chưa nhập đúng mã thì quay về bước trước.
     *
     * @return array{0: string, 1: int}
     */
    private function verifiedResetCode(): array
    {
        $email  = Session::get(self::SESSION_RESET_EMAIL);
        $codeId = Session::get(self::SESSION_RESET_CODE);
        if (!$email) {
            redirect('/quen-mat-khau');
        }
        if ($codeId === null) {
            redirect('/quen-mat-khau/xac-nhan');
        }
        return [(string) $email, (int) $codeId];
    }

    /** Mã đã nhập đúng nhưng không còn dùng được (hết hạn hoặc đã có mã khác thay): quay lại màn nhập mã để gửi lại mã. */
    private function resetCodeNoLongerUsable(): void
    {
        Session::forget(self::SESSION_RESET_CODE);
        $this->fail('/quen-mat-khau/xac-nhan', PasswordResetService::MSG_CODE_EXPIRED);
    }

    // ---------- Dùng chung ----------

    /**
     * Trang chỉ dành cho người chưa đăng nhập (D-49): đang đăng nhập thì KHÔNG hiện form mà hiện câu báo kèm email đang dùng,
     * nút "Đăng xuất" (đăng xuất rồi mở lại đúng trang này) và "Về trang chủ", rồi dừng.
     */
    private function guestOnly(string $page): void
    {
        $user = $this->signedInUser();
        if ($user === null) {
            return;
        }
        [$title, $message] = self::GUEST_PAGES[$page];
        $this->view('auth/signed_in', [
            'title'   => $title,
            'message' => $message,
            'email'   => $user->email,
            'back'    => $page,
        ], 'layouts/auth');
        exit;
    }

    /** Các bước sau form của ba trang trên: đang đăng nhập thì quay về trang có câu báo, không xử lý form. */
    private function guestOnlyPost(string $page): void
    {
        if ($this->signedInUser() !== null) {
            redirect($page);
        }
    }

    /** Tài khoản đang đăng nhập; phiên trỏ tới tài khoản đã bị xoá hoặc bị chủ tiệm khoá thì đăng xuất luôn và coi như khách. */
    private function signedInUser(): ?User
    {
        if (!Auth::check()) {
            return null;
        }
        $user = $this->auth->currentUser();
        if ($user === null || $user->isLocked()) {
            $flash = $_SESSION['_flash'] ?? null;
            Auth::logout();
            if ($flash !== null) {
                $_SESSION['_flash'] = $flash;      // giữ câu báo đang chờ hiện (ví dụ "Tài khoản đã bị khoá...")
            }
            return null;
        }
        return $user;
    }

    /** Quay lại form kèm thông báo lỗi và dữ liệu đã nhập (không bao giờ điền lại mật khẩu). */
    private function fail(string $to, string $message, array $old = [], ?string $panel = null): void
    {
        flash('error', $message);
        flash('_old', $old);
        if ($panel) {
            flash('panel', $panel);
        }
        redirect($to);
    }

    /**
     * Đưa người vừa đăng nhập tới trang phù hợp vai trò (UC-1.2 bước 6; luật nằm ở User::landingPath()):
     * khách về trang định vào trước khi bị yêu cầu đăng nhập (mặc định trang chủ); nhân viên, nhân viên kho,
     * chủ tiệm vào trang quản trị; người giao hàng vào /giao-hang. Chỉ nhận đường dẫn nội bộ.
     */
    private function redirectAfterLogin(): void
    {
        $url = (string) Session::get('intended_url', '');
        Session::forget('intended_url');
        if ($url === '' || $url[0] !== '/' || strncmp($url, '//', 2) === 0 || strpbrk($url, "\\\r\n") !== false) {
            $url = '';
        }
        redirect(User::landingPath(Auth::role(), $url));
    }
}
