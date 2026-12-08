<?php
namespace App\Services\Support;


use App\Services\Shared\RateLimiter;
use App\Services\System\Settings;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Core\ValidationException;
use App\Models\ContactMessage;
use App\Repositories\Support\ContactRepository;

/** Tin nhắn từ trang Liên hệ: khách gửi, chủ tiệm/nhân viên đọc và đánh dấu đã xử lý. */
class ContactService
{
    public const PER_PAGE = 20;

    /** Mỗi địa chỉ IP gửi tối đa RATE_MAX tin trong RATE_WINDOW giây. */
    public const RATE_MAX    = 3;
    public const RATE_WINDOW = 600;

    /** Ô bẫy ẩn trong form: người thật không thấy nên không điền, máy spam thường điền mọi ô. */
    public const HONEYPOT_FIELD = 'website';

    private ContactRepository $repo;

    public function __construct(?ContactRepository $repo = null)
    {
        $this->repo = $repo ?? new ContactRepository();
    }

    /**
     * Lưu tin nhắn của khách.
     *
     * @return bool false nếu bị coi là máy spam (ô bẫy có dữ liệu): không lưu nhưng nơi gọi vẫn báo thành công
     *              để máy spam không biết mình bị chặn.
     * @throws ValidationException dữ liệu sai hoặc gửi quá nhiều lần
     */
    public function submit(array $input, string $ip): bool
    {
        $key = 'contact:' . $ip;
        if (RateLimiter::tooMany($key, self::RATE_MAX, self::RATE_WINDOW)) {
            throw new ValidationException('Bạn đã gửi nhiều tin nhắn trong thời gian ngắn. Vui lòng thử lại sau ít phút hoặc gọi '
                . Settings::get('store_phone') . '.');
        }
        $trap = $input[self::HONEYPOT_FIELD] ?? '';
        if (!is_string($trap) || trim($trap) !== '') {
            RateLimiter::hit($key, self::RATE_WINDOW);
            return false;
        }

        $name    = AdminInput::text($input['name'] ?? null, 'họ và tên', 2, 100);
        $email   = AdminInput::email($input['email'] ?? null);
        $phone   = AdminInput::nullablePhone($input['phone'] ?? null);
        $message = AdminInput::multiline($input['message'] ?? null, 'nội dung liên hệ', 2000);
        if (mb_strlen($message) < 10) {
            throw new ValidationException('Nội dung liên hệ phải có ít nhất 10 ký tự.');
        }

        $this->repo->insert($name, $email, $phone, $message);
        RateLimiter::hit($key, self::RATE_WINDOW);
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
        $keyword = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $dbStatus = ['moi' => 'new', 'da-xu-ly' => 'handled'][$status] ?? null;
        $status   = $dbStatus === null ? '' : $status;

        $total      = $this->repo->count($dbStatus, $keyword);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'messages'   => $total === 0 ? [] : $this->repo->search($dbStatus, $keyword, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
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

    /** Đánh dấu đã xử lý (hoặc mở lại thành "mới"). */
    public function setHandled(int $id, bool $handled): ContactMessage
    {
        $message = $this->mustFind($id);
        $status  = $handled ? 'handled' : 'new';
        if ($message->status !== $status) {
            $this->repo->setStatus($id, $status);
            $message->status = $status;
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
}
