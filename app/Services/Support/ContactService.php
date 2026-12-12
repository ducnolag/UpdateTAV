<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Models\ContactMessage;
use App\Repositories\Support\ContactRepository;
use App\Repositories\Support\CustomerMailRepository;
use App\Services\Shared\Captcha;
use App\Services\Shared\RateLimiter;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Tin nhắn từ trang Liên hệ: khách gửi (UC-4.4), nhân viên / chủ tiệm đọc và đánh dấu đã xử lý (UC-4.6).
 * Lưu tin xong hệ thống gửi email xác nhận "Tiệm đã nhận liên hệ của bạn" cho người gửi (D-41).
 */
class ContactService
{
    /** Ô bẫy ẩn trong form: người thật không thấy nên không điền, máy spam thường điền mọi ô. */
    public const HONEYPOT_FIELD = 'website';

    /** Khoá captcha của form liên hệ (App\Services\Shared\Captcha). */
    public const CAPTCHA_KEY = 'contact';

    private ContactRepository $repo;

    public function __construct(?ContactRepository $repo = null)
    {
        $this->repo = $repo ?? new ContactRepository();
    }

    public static function rateMax(): int
    {
        return max(1, Settings::int('contact_rate_max'));
    }

    /** Số tin tối đa một email gửi được trong 24 giờ (D-112). */
    public static function dailyMaxPerEmail(): int
    {
        return max(1, Settings::int('contact_daily_max_per_email'));
    }

    /** Số liên kết (http, www) tối đa trong một tin; nhiều hơn coi là quảng cáo rác (D-112). */
    public static function maxLinks(): int
    {
        return max(0, Settings::int('contact_max_links'));
    }

    /**
     * Số tin đã gửi / còn gửi được của email và của máy này, để báo cho khách sau khi gửi (D-113).
     *
     * @return array{email_sent: int, email_max: int, email_left: int, ip_sent: int, ip_max: int, ip_left: int, window_minutes: int}
     */
    public function quota(string $email, string $ip): array
    {
        $email     = mb_strtolower(trim($email));
        $emailSent = $email === '' ? 0 : $this->repo->countByEmailSince($email, date('Y-m-d H:i:s', time() - 86400));
        $ipSent    = RateLimiter::count('contact:' . $ip, self::rateWindow());
        return [
            'email_sent' => $emailSent, 'email_max' => self::dailyMaxPerEmail(), 'email_left' => max(0, self::dailyMaxPerEmail() - $emailSent),
            'ip_sent' => $ipSent, 'ip_max' => self::rateMax(), 'ip_left' => max(0, self::rateMax() - $ipSent),
            'window_minutes' => (int) (self::rateWindow() / 60),
        ];
    }

    public static function rateWindow(): int
    {
        return max(1, Settings::int('contact_rate_minutes')) * 60;
    }

    public static function messageMin(): int
    {
        return max(1, Settings::int('contact_message_min_length'));
    }

    public static function messageMax(): int
    {
        return max(self::messageMin(), min(10000, Settings::int('contact_message_max_length')));
    }

    /**
     * Lưu tin nhắn của khách rồi xếp email xác nhận.
     *
     * @param int|null $userId tài khoản đang đăng nhập (tin gắn với tài khoản để quán nối với đơn)
     * @return bool false nếu bị coi là máy spam (ô bẫy có dữ liệu): không lưu, không gửi email nhưng nơi gọi vẫn báo thành công
     *              để máy spam không biết mình bị chặn.
     * @throws FieldValidationException sai dữ liệu (kèm lỗi từng ô)
     * @throws ValidationException gửi quá nhiều lần
     */
    public function submit(array $input, string $ip, ?int $userId = null): bool
    {
        $key = 'contact:' . $ip;
        if (RateLimiter::tooMany($key, self::rateMax(), self::rateWindow())) {
            throw new ValidationException('Bạn đã gửi nhiều tin nhắn trong thời gian ngắn. Vui lòng thử lại sau ít phút hoặc gọi '
                . Settings::get('store_phone') . '.');
        }
        $trap = $input[self::HONEYPOT_FIELD] ?? '';
        if (!is_string($trap) || trim($trap) !== '') {
            RateLimiter::hit($key, self::rateWindow());
            return false;
        }

        $text   = static function ($value): string { return is_string($value) && mb_check_encoding($value, 'UTF-8') ? $value : ''; };
        $errors = [];

        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text($input['name'] ?? '')));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Họ và tên phải từ 2 đến 100 ký tự.';
        }
        $email = mb_strtolower(trim($text($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        $phone = trim($text($input['phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^0\d{9}$/', $phone)) {
            $errors['phone'] = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.';
        }
        $orderCode = strtoupper(trim($text($input['order_code'] ?? '')));
        if ($orderCode !== '' && !preg_match('/^[A-Z0-9-]{4,20}$/', $orderCode)) {
            $errors['order_code'] = 'Mã đơn chỉ gồm chữ và số, từ 4 đến 20 ký tự.';
        }
        $message = str_replace(["\r\n", "\r"], "\n", $text($input['message'] ?? ''));
        $message = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $message));
        if (mb_strlen($message) < self::messageMin() || mb_strlen($message) > self::messageMax()) {
            $errors['message'] = 'Nội dung liên hệ phải từ ' . self::messageMin() . ' đến '
                . number_format(self::messageMax(), 0, ',', '.') . ' ký tự.';
        }
        // Chống spam theo nội dung và theo email (D-112): tin toàn liên kết, gửi lặp cùng nội dung, hoặc một email gửi quá nhiều trong ngày
        if (!isset($errors['message']) && preg_match_all('~https?://|www\.~iu', $message) > self::maxLinks()) {
            $errors['message'] = self::maxLinks() === 0
                ? 'Nội dung liên hệ không được chứa liên kết. Cần gửi đường dẫn thì nhắn qua Zalo hoặc gọi ' . Settings::get('store_phone') . '.'
                : 'Nội dung liên hệ chỉ được chứa tối đa ' . self::maxLinks() . ' liên kết.';
        }
        $dayAgo = date('Y-m-d H:i:s', time() - 86400);
        if (!isset($errors['email']) && $this->repo->countByEmailSince($email, $dayAgo) >= self::dailyMaxPerEmail()) {
            $errors['email'] = 'Email này đã gửi ' . self::dailyMaxPerEmail() . ' tin trong 24 giờ qua. Tiệm sẽ trả lời các tin đã nhận; cần gấp xin gọi '
                . Settings::get('store_phone') . '.';
        } elseif (!isset($errors['email']) && !isset($errors['message']) && $this->repo->hasSameMessageSince($email, $message, $dayAgo)) {
            $errors['message'] = 'Bạn đã gửi đúng nội dung này rồi, tiệm đã nhận và sẽ trả lời qua email. Không cần gửi lại.';
        }
        // Mã captcha dùng một lần: lần gửi nào cũng phải nhập mã mới
        if (!Captcha::check(self::CAPTCHA_KEY, $input['captcha'] ?? '')) {
            // Sai 5 lần liên tiếp thì form bị khoá 10 phút (D-105): báo thời gian chờ thay cho câu "không đúng"
            $errors['captcha'] = Captcha::blockedSeconds(self::CAPTCHA_KEY) > 0 ? Captcha::blockedMessage(self::CAPTCHA_KEY) : Captcha::ERROR;
        }
        if ($errors) {
            throw new FieldValidationException($errors);
        }

        $now = date('Y-m-d H:i:s');
        $id  = $this->repo->insert($userId, $name, $email, $phone === '' ? null : $phone, $orderCode === '' ? null : $orderCode, $message, $now);
        RateLimiter::hit($key, self::rateWindow());
        $this->mailReceived($id, $name, $email, $orderCode, $message);
        return true;
    }

    // ------------------------------------------------------------------
    // Hộp thư ở trang quản trị
    // ------------------------------------------------------------------

    /**
     * @param string $status '' (tất cả), 'moi' hoặc 'da-xu-ly'
     * @return array{messages: ContactMessage[], total: int, page: int, totalPages: int, keyword: string, status: string}
     */
    public function list(string $keyword, string $status, int $page): array
    {
        $keyword  = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $dbStatus = ['moi' => 'new', 'da-xu-ly' => 'handled'][$status] ?? null;
        $status   = $dbStatus === null ? '' : $status;
        $perPage  = max(5, min(100, Settings::int('contacts_per_page')));

        $total      = $this->repo->count($dbStatus, $keyword);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);

        return [
            'messages'   => $total === 0 ? [] : $this->repo->search($dbStatus, $keyword, $perPage, ($page - 1) * $perPage),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'keyword'    => $keyword,
            'status'     => $status,
        ];
    }

    public function find(int $id): ?ContactMessage
    {
        return $this->repo->find($id);
    }

    /**
     * Những gì trang chi tiết tin cần để nối sang đơn và khách: đơn theo mã khách ghi, tài khoản của người gửi.
     *
     * @return array{order: ?array, customer: ?array}
     */
    public function links(ContactMessage $message): array
    {
        $order    = $message->orderCode !== null ? $this->repo->orderByCode($message->orderCode) : null;
        $customer = null;
        if ($message->userId !== null) {
            $user = (new CustomerMailRepository())->user($message->userId);
            if ($user !== null && $user['role'] === 'customer') {
                $customer = ['id' => $user['id'], 'full_name' => $user['full_name']];
            }
        }
        if ($customer === null) {
            $customer = $this->repo->customerByEmail($message->email);
        }
        return ['order' => $order, 'customer' => $customer];
    }

    /** Số tin chưa xử lý, để hiện huy hiệu ở menu quản trị. Lỗi CSDL thì trả 0 để menu vẫn hiện được. */
    public function countNew(): int
    {
        try {
            return $this->repo->countNew();
        } catch (\Throwable $e) {
            error_log('Không đếm được tin nhắn liên hệ mới: ' . $e->getMessage());
            return 0;
        }
    }

    /** Đánh dấu đã xử lý (lưu ai xử lý, lúc nào) hoặc mở lại thành "Mới". */
    public function setHandled(int $id, bool $handled, ?int $actorId = null): ContactMessage
    {
        $message = $this->mustFind($id);
        $status  = $handled ? 'handled' : 'new';
        if ($message->status !== $status) {
            $now = date('Y-m-d H:i:s');
            $this->repo->setStatus($id, $status, $handled ? $actorId : null, $handled ? $now : null);
            $message->status    = $status;
            $message->handledBy = $handled ? $actorId : null;
            $message->handledAt = $handled ? $now : null;
            ActivityLog::record('contact.handled', 'contact', $id, $message->name . ' <' . $message->email . '>'
                . ($handled ? ' -> đã xử lý' : ' -> mở lại'));
        }
        return $message;
    }

    public function delete(int $id): void
    {
        $message = $this->mustFind($id);
        $this->repo->delete($id);
        ActivityLog::record('contact.delete', 'contact', $id, $message->name . ' <' . $message->email . '>');
    }

    private function mustFind(int $id): ContactMessage
    {
        $message = $this->repo->find($id);
        if ($message === null) {
            throw new ValidationException('Tin nhắn không tồn tại hoặc đã bị xoá.');
        }
        return $message;
    }

    /** Email xác nhận đã nhận liên hệ (D-41): mã tin, tóm tắt nội dung. Gửi lỗi chỉ ghi nhật ký, tin vẫn được lưu. */
    private function mailReceived(int $id, string $name, string $email, string $orderCode, string $message): void
    {
        $code    = ContactMessage::codeOf($id);
        $summary = mb_strlen($message) > 300 ? mb_substr($message, 0, 300) . '…' : $message;
        $html    = '<p style="margin:0 0 12px;">Chào ' . e($name) . ',</p>'
            . '<p style="margin:0 0 12px;">Tiệm đã nhận liên hệ của bạn và sẽ phản hồi sớm nhất có thể.</p>'
            . '<p style="margin:0 0 12px;">Mã tin: <strong>' . e($code) . '</strong>'
            . ($orderCode !== '' ? '<br>Đơn liên quan: ' . e($orderCode) : '') . '</p>'
            . '<p style="margin:0 0 6px;">Nội dung bạn đã gửi:</p>'
            . '<blockquote style="margin:0 0 12px;padding:8px 12px;border-left:3px solid #ddd;color:#555;">' . nl2br(e($summary)) . '</blockquote>';
        $queued = SupportMail::queue(
            $email, 'Tiệm đã nhận liên hệ của bạn (' . $code . ')', 'Tiệm đã nhận liên hệ của bạn', $html, null, 'contact-received:' . $id
        );
        if (!$queued) {
            error_log('[qt4-contact] Không xếp được email xác nhận cho tin ' . $code);
            ActivityLog::record('contact.mail_failed', 'contact', $id, 'Không gửi được email xác nhận đã nhận liên hệ ' . $code);
        }
    }
}
