<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Repositories\Support\ContactRepository;
use App\Repositories\Support\CustomerMailRepository;
use App\Services\Shared\Mailer;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Email chăm sóc khách hàng (UC-4.7): nhân viên / chủ tiệm trả lời khách từ chi tiết liên hệ, đơn hàng, khách hàng,
 * đánh giá hoặc sự cố.
 *
 * - Người nhận LUÔN lấy từ hệ thống (email của tin liên hệ, của tài khoản khách, hoặc email liên hệ ghi trên ticket sự cố
 *   của khách không có tài khoản - D-75); form không có ô gõ địa chỉ.
 * - Gửi ĐỒNG BỘ qua App\Services\Shared\Mailer để biết ngay kết quả: lỗi (chưa cấu hình, mất kết nối) thì lưu nháp và báo
 *   lỗi; nháp gửi lại được. Thư gửi xong nằm trong lịch sử, hiện ở trang liên hệ, đơn, khách, sự cố.
 * - Thư tự động của QT-4 (báo tặng mã, mời đánh giá lại, báo kết quả sự cố) đi qua sendSystem(): xếp hàng chờ gửi và
 *   cũng ghi vào lịch sử.
 */
class CustomerMailService
{
    public const SOURCES = ['contact', 'order', 'customer', 'review', 'incident'];

    public const SUBJECT_MIN = 3;
    public const SUBJECT_MAX = 150;
    public const BODY_MIN    = 10;

    /** Mẫu thư (UC-4.7 bước 2c). {ten}: tên khách; {tiem}: tên tiệm; {dien_thoai}: điện thoại tiệm. */
    public const TEMPLATES = [
        'xin-loi' => [
            'label' => 'Xin lỗi',
            'body'  => "Chào {ten},\n\n{tiem} xin lỗi vì trải nghiệm chưa tốt vừa rồi của bạn. Tiệm đã ghi nhận và đang xử lý để việc này không lặp lại.\n\nNếu cần hỗ trợ thêm, bạn trả lời thư này hoặc gọi {dien_thoai}.\n\nTrân trọng.",
        ],
        'cam-on' => [
            'label' => 'Cảm ơn',
            'body'  => "Chào {ten},\n\nCảm ơn bạn đã liên hệ và góp ý cho {tiem}. Ý kiến của bạn giúp tiệm phục vụ tốt hơn.\n\nHẹn gặp lại bạn ở những đơn hàng tới.\n\nTrân trọng.",
        ],
        'huong-dan' => [
            'label' => 'Hướng dẫn',
            'body'  => "Chào {ten},\n\n{tiem} gửi bạn hướng dẫn như sau:\n\n1. ...\n2. ...\n\nNếu còn vướng, bạn trả lời thư này hoặc gọi {dien_thoai} để được hỗ trợ.\n\nTrân trọng.",
        ],
    ];

    private CustomerMailRepository $repo;

    public function __construct(?CustomerMailRepository $repo = null)
    {
        $this->repo = $repo ?? new CustomerMailRepository();
    }

    public static function bodyMax(): int
    {
        return max(self::BODY_MIN, min(20000, Settings::int('cskh_mail_body_max_length')));
    }

    /**
     * Ngữ cảnh của một thư: gửi cho ai, gắn với bản ghi nào, tiêu đề gợi ý, quay về trang nào.
     *
     * @return array{source: string, source_id: int, title: string, to_email: string, to_name: string, phone: ?string,
     *               subject: string, contact_id: ?int, order_id: ?int, user_id: ?int, incident_id: ?int, back: string}|null
     *         null khi không tìm thấy bản ghi nguồn; to_email rỗng khi khách không có email trong hệ thống
     */
    public function context(string $source, int $id): ?array
    {
        if (!in_array($source, self::SOURCES, true) || $id <= 0) {
            return null;
        }
        $ctx = [
            'source' => $source, 'source_id' => $id, 'title' => '', 'to_email' => '', 'to_name' => '', 'phone' => null, 'subject' => '',
            'contact_id' => null, 'order_id' => null, 'user_id' => null, 'incident_id' => null, 'back' => '/admin',
        ];
        $withUser = function (?int $userId) use (&$ctx): void {
            $user = $userId !== null ? $this->repo->user($userId) : null;
            if ($user !== null) {
                $ctx['user_id']  = $user['id'];
                $ctx['to_email'] = (string) $user['email'];
                $ctx['to_name']  = (string) $user['full_name'];
                $ctx['phone']    = $ctx['phone'] ?? ((string) $user['phone'] !== '' ? $user['phone'] : null);
            }
        };

        if ($source === 'contact') {
            $contact = (new ContactRepository())->find($id);
            if ($contact === null) {
                return null;
            }
            $ctx['contact_id'] = $id;
            $ctx['user_id']    = $contact->userId;
            $ctx['to_email']   = $contact->email;
            $ctx['to_name']    = $contact->name;
            $ctx['phone']      = $contact->phone;
            $ctx['subject']    = 'Re: Liên hệ từ ' . $contact->name;
            $ctx['title']      = 'Tin liên hệ ' . $contact->code() . ' của ' . $contact->name;
            $ctx['back']       = '/admin/lien-he/' . $id;
        } elseif ($source === 'order') {
            $order = $this->repo->order($id);
            if ($order === null) {
                return null;
            }
            $ctx['order_id'] = $id;
            $ctx['phone']    = (string) $order['phone'] !== '' ? $order['phone'] : null;
            $withUser($order['user_id']);
            if ($ctx['to_name'] === '') {
                $ctx['to_name'] = (string) $order['receiver_name'];
            }
            $ctx['subject'] = 'Về đơn hàng ' . $order['code'];
            $ctx['title']   = 'Đơn hàng ' . $order['code'];
            $ctx['back']    = '/admin/don-hang/' . $id;
        } elseif ($source === 'customer') {
            $user = $this->repo->user($id);
            if ($user === null || $user['role'] !== 'customer') {
                return null;
            }
            $withUser($id);
            $ctx['subject'] = 'Thư từ ' . $this->shopName();
            $ctx['title']   = 'Khách hàng ' . $user['full_name'];
            $ctx['back']    = '/admin/khach-hang/' . $id;
        } elseif ($source === 'review') {
            $review = $this->repo->review($id);
            if ($review === null) {
                return null;
            }
            $ctx['order_id'] = $review['order_id'];
            $withUser($review['user_id']);
            $ctx['subject'] = 'Về đơn hàng ' . $review['order_code'];
            $ctx['title']   = 'Đánh giá đơn ' . $review['order_code'];
            $ctx['back']    = '/admin/danh-gia/' . $id;
        } else {
            $incident = $this->repo->incident($id);
            if ($incident === null) {
                return null;
            }
            $ctx['incident_id'] = $id;
            $ctx['order_id']    = $incident['order_id'];
            $ctx['phone']       = (string) $incident['contact_phone'] !== '' ? $incident['contact_phone'] : null;
            $withUser($incident['user_id']);
            // Khách không có tài khoản: dùng email liên hệ ghi trên ticket (D-75)
            if ($ctx['to_email'] === '' && (string) $incident['contact_email'] !== '') {
                $ctx['to_email'] = (string) $incident['contact_email'];
            }
            if ($ctx['to_name'] === '') {
                $ctx['to_name'] = (string) $incident['contact_name'];
            }
            $ctx['subject'] = $incident['order_code'] !== null ? 'Về đơn hàng ' . $incident['order_code'] : 'Về sự cố ' . $incident['code'];
            $ctx['title']   = 'Sự cố ' . $incident['code'];
            $ctx['back']    = '/admin/su-co/' . $id;
        }
        if (!filter_var($ctx['to_email'], FILTER_VALIDATE_EMAIL)) {
            $ctx['to_email'] = '';
        }
        return $ctx;
    }

    /** Nội dung của một mẫu thư đã điền tên khách và thông tin tiệm; '' nếu không có mẫu đó. */
    public function templateBody(string $key, string $customerName): string
    {
        if (!isset(self::TEMPLATES[$key])) {
            return '';
        }
        $shop = shop_info();
        return strtr(self::TEMPLATES[$key]['body'], [
            '{ten}'        => $customerName !== '' ? $customerName : 'bạn',
            '{tiem}'       => $this->shopName(),
            '{dien_thoai}' => $shop['phone'] !== '' ? $shop['phone'] : 'tiệm',
        ]);
    }

    /** Thư nháp thuộc đúng ngữ cảnh này (để mở lại và gửi tiếp); null nếu không có. */
    public function draft(int $draftId, string $source, int $sourceId): ?array
    {
        $row = $draftId > 0 ? $this->repo->find($draftId) : null;
        if ($row === null || $row['status'] !== 'draft' || $row['source'] !== $source || (int) $row['source_id'] !== $sourceId) {
            return null;
        }
        return $row;
    }

    /** @return array[] lịch sử thư của một tin liên hệ / đơn / khách / sự cố ($kind: contact | order | customer | incident) */
    public function history(string $kind, int $id): array
    {
        try {
            return $this->repo->history($kind, $id);
        } catch (\Throwable $e) {
            error_log('[qt4-mail] Không đọc được lịch sử thư: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Gửi một thư CSKH.
     *
     * @param int $draftId id thư nháp đang gửi lại (0: thư mới)
     * @return array{sent: bool, message: string, to: string, draft_id: int} sent = false: gửi lỗi, đã lưu nháp
     * @throws ValidationException dữ liệu sai, khách không có email, vượt giới hạn mỗi giờ
     */
    public function send(string $source, int $sourceId, $subject, $body, int $staffId, int $draftId = 0): array
    {
        $ctx = $this->context($source, $sourceId);
        if ($ctx === null) {
            throw new ValidationException('Không tìm thấy bản ghi cần gửi thư.');
        }
        if ($ctx['to_email'] === '') {
            throw new ValidationException('Khách không có email trong hệ thống. Vui lòng liên hệ khách qua điện thoại.');
        }
        $subject = is_string($subject) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $subject)) : '';
        if (mb_strlen($subject) < self::SUBJECT_MIN || mb_strlen($subject) > self::SUBJECT_MAX) {
            throw new ValidationException('Tiêu đề phải từ ' . self::SUBJECT_MIN . ' đến ' . self::SUBJECT_MAX . ' ký tự.');
        }
        $body = is_string($body) && mb_check_encoding($body, 'UTF-8') ? $body : '';
        $body = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', str_replace(["\r\n", "\r"], "\n", $body)));
        if (mb_strlen($body) < self::BODY_MIN || mb_strlen($body) > self::bodyMax()) {
            throw new ValidationException(
                'Nội dung thư phải từ ' . self::BODY_MIN . ' đến ' . number_format(self::bodyMax(), 0, ',', '.') . ' ký tự.'
            );
        }
        $maxPerHour = max(1, Settings::int('cskh_mail_max_per_hour'));
        if ($this->repo->sentCountSince($staffId, date('Y-m-d H:i:s', time() - 3600)) >= $maxPerHour) {
            throw new ValidationException('Bạn đã gửi đủ ' . $maxPerHour . ' thư trong một giờ. Vui lòng thử lại sau.');
        }
        $draft = $draftId > 0 ? $this->draft($draftId, $source, $sourceId) : null;

        $now   = date('Y-m-d H:i:s');
        $error = null;
        try {
            (new Mailer())->send($ctx['to_email'], $subject, SupportMail::html($subject, SupportMail::paragraphs($body)));
        } catch (\Throwable $e) {
            $error = trim($e->getMessage()) !== '' ? trim($e->getMessage()) : 'không kết nối được máy chủ thư';
        }

        $status = $error === null ? 'sent' : 'draft';
        if ($draft !== null) {
            $this->repo->update((int) $draft['id'], $subject, $body, $status, $error, $staffId, $error === null ? $now : null);
            $mailId = (int) $draft['id'];
        } else {
            $mailId = $this->repo->insert([
                'source' => $source, 'source_id' => $sourceId, 'contact_id' => $ctx['contact_id'], 'order_id' => $ctx['order_id'],
                'user_id' => $ctx['user_id'], 'incident_id' => $ctx['incident_id'], 'to_email' => $ctx['to_email'], 'to_name' => $ctx['to_name'],
                'subject' => $subject, 'body' => $body, 'status' => $status, 'error' => $error, 'staff_id' => $staffId,
                'created_at' => $now, 'sent_at' => $error === null ? $now : null,
            ]);
        }

        if ($error !== null) {
            ActivityLog::record('cskh.mail_failed', 'customer_email', $mailId, 'Chưa gửi được thư cho ' . $ctx['to_email'] . ': ' . $error);
            return [
                'sent' => false, 'to' => $ctx['to_email'], 'draft_id' => $mailId,
                'message' => 'Chưa gửi được email: ' . rtrim($error, '.') . '. Nội dung đã được lưu nháp.',
            ];
        }
        ActivityLog::record('cskh.mail_sent', 'customer_email', $mailId, 'Gửi thư "' . $subject . '" cho ' . $ctx['to_email']);
        // UC-4.7 bước 5: trả lời xong thì tin liên hệ chuyển "Đã xử lý"
        if ($source === 'contact') {
            try {
                (new ContactService())->setHandled($sourceId, true, $staffId);
            } catch (ValidationException $e) {
                // Tin vừa bị xoá: thư đã gửi, bỏ qua
            }
        }
        return ['sent' => true, 'to' => $ctx['to_email'], 'draft_id' => 0, 'message' => 'Đã gửi email cho ' . $ctx['to_email'] . '.'];
    }

    /**
     * Thư tự động của QT-4 gửi cho khách (báo tặng / nâng cấp mã, mời đánh giá lại, báo kết quả sự cố): xếp vào hàng chờ
     * gửi sau khi trả phản hồi và ghi vào lịch sử thư của khách. Lỗi không làm hỏng nghiệp vụ đang chạy.
     *
     * @param string $source nguồn (khoá của SOURCES); nguồn không hợp lệ hoặc $sourceId = 0 thì gắn theo tài khoản khách
     * @return bool đã xếp được thư
     */
    public function sendSystem(string $source, int $sourceId, ?int $userId, string $toEmail, string $toName, string $subject,
        string $bodyText, ?int $staffId, ?int $orderId = null): bool
    {
        try {
            if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            if (!in_array($source, self::SOURCES, true) || $sourceId <= 0) {
                $source   = 'customer';
                $sourceId = (int) $userId;
            }
            $subject = mb_substr($subject, 0, self::SUBJECT_MAX);
            if (!SupportMail::queue($toEmail, $subject, $subject, SupportMail::paragraphs($bodyText), $orderId)) {
                return false;
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->insert([
                'source' => $source, 'source_id' => $sourceId,
                'contact_id' => $source === 'contact' ? $sourceId : null,
                'order_id' => $orderId, 'user_id' => $userId,
                'incident_id' => $source === 'incident' ? $sourceId : null,
                'to_email' => $toEmail, 'to_name' => $toName, 'subject' => $subject, 'body' => $bodyText, 'status' => 'sent',
                'staff_id' => $staffId, 'created_at' => $now, 'sent_at' => $now,
            ]);
            return true;
        } catch (\Throwable $e) {
            error_log('[qt4-mail] Không xếp được thư tự động "' . $subject . '": ' . $e->getMessage());
            return false;
        }
    }

    private function shopName(): string
    {
        $name = shop_info()['name'] ?? '';
        return $name !== '' ? $name : 'Tiệm';
    }
}
