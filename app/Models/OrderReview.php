<?php
namespace App\Models;

/**
 * Đánh giá của khách cho CẢ ĐƠN (UC-4.1, UC-4.2, UC-4.9) - bảng order_reviews, mỗi đơn một dòng.
 * Bản chiếu xuống từng món còn bán của đơn nằm ở bảng reviews (trang món đọc từ đó).
 */
class OrderReview
{
    public const STATUS_VISIBLE = 'visible';
    public const STATUS_PENDING = 'pending';
    public const STATUS_HIDDEN  = 'hidden';

    public const STATUS_LABELS = [
        self::STATUS_VISIBLE => 'Đang hiện',
        self::STATUS_PENDING => 'Chờ tiệm xem lại',
        self::STATUS_HIDDEN  => 'Đang ẩn',
    ];

    public const HANDLE_NONE   = 'none';
    public const HANDLE_OPEN   = 'open';
    public const HANDLE_AGREED = 'agreed';
    public const HANDLE_CLOSED = 'closed';

    public const HANDLE_LABELS = [
        self::HANDLE_NONE   => 'Không cần liên hệ',
        self::HANDLE_OPEN   => 'Cần liên hệ khách',
        self::HANDLE_AGREED => 'Khách đồng ý đánh giá lại',
        self::HANDLE_CLOSED => 'Đã xử lý xong',
    ];

    /** Kết quả lúc đóng việc xử lý (handle_result). */
    public const RESULT_LABELS = [
        'agreed'       => 'Khách đồng ý đánh giá lại',
        'declined'     => 'Khách không đồng ý đánh giá lại',
        'self_deleted' => 'Khách tự xoá đánh giá',
        'unreachable'  => 'Không liên lạc được',
        'rereviewed'   => 'Khách đã đánh giá lại',
        'edited'       => 'Khách tự sửa đánh giá',
        'expired'      => 'Hết hạn đánh giá lại',
    ];

    public int $id;
    public int $orderId;
    public int $userId;
    public int $rating;
    public string $comment;
    public string $status;
    /** @var string[] các từ cấm bị vướng trong bản hiện tại */
    public array $bannedWords = [];
    public ?string $hiddenReason;
    public ?int $moderatedBy;
    public ?string $moderatedAt;
    public bool $isRereview;
    public int $editCount;
    public string $firstSubmittedAt;
    public string $submittedAt;
    public ?string $deletedAt;
    public string $handleStatus;
    public ?string $handleResult;
    public ?string $handleNote;
    public int $contactAttempts;
    public ?string $lastContactAt;
    public ?int $handledBy;
    public ?string $handleClosedAt;
    public ?int $rewardedPoints;
    public ?string $rewardedAt;

    /** Các trường nối thêm (trang quản trị, trang đơn). */
    public ?string $orderCode = null;
    public ?int $orderTotal = null;
    public ?string $userName = null;
    public ?string $userEmail = null;
    public ?string $userPhone = null;
    public ?string $moderatorName = null;
    public ?string $handlerName = null;
    public int $pendingGifts = 0;

    public static function fromRow(array $row): self
    {
        $r = new self();
        $r->id               = (int) $row['id'];
        $r->orderId          = (int) $row['order_id'];
        $r->userId           = (int) $row['user_id'];
        $r->rating           = (int) $row['rating'];
        $r->comment          = (string) ($row['comment'] ?? '');
        $r->status           = $row['status'];
        $r->bannedWords      = ($row['banned_words'] ?? '') === '' || $row['banned_words'] === null
            ? [] : array_values(array_filter(array_map('trim', explode(',', $row['banned_words'])), 'strlen'));
        $r->hiddenReason     = $row['hidden_reason'] ?? null;
        $r->moderatedBy      = isset($row['moderated_by']) ? (int) $row['moderated_by'] : null;
        $r->moderatedAt      = $row['moderated_at'] ?? null;
        $r->isRereview       = (bool) $row['is_rereview'];
        $r->editCount        = (int) $row['edit_count'];
        $r->firstSubmittedAt = $row['first_submitted_at'];
        $r->submittedAt      = $row['submitted_at'];
        $r->deletedAt        = $row['deleted_at'] ?? null;
        $r->handleStatus     = $row['handle_status'];
        $r->handleResult     = $row['handle_result'] ?? null;
        $r->handleNote       = $row['handle_note'] ?? null;
        $r->contactAttempts  = (int) $row['contact_attempts'];
        $r->lastContactAt    = $row['last_contact_at'] ?? null;
        $r->handledBy        = isset($row['handled_by']) ? (int) $row['handled_by'] : null;
        $r->handleClosedAt   = $row['handle_closed_at'] ?? null;
        $r->rewardedPoints   = isset($row['rewarded_points']) ? (int) $row['rewarded_points'] : null;
        $r->rewardedAt       = $row['rewarded_at'] ?? null;

        $r->orderCode     = $row['order_code'] ?? null;
        $r->orderTotal    = isset($row['order_total']) ? (int) $row['order_total'] : null;
        $r->userName      = $row['user_name'] ?? null;
        $r->userEmail     = $row['user_email'] ?? null;
        $r->userPhone     = $row['user_phone'] ?? null;
        $r->moderatorName = $row['moderator_name'] ?? null;
        $r->handlerName   = $row['handler_name'] ?? null;
        $r->pendingGifts  = (int) ($row['pending_gifts'] ?? 0);
        return $r;
    }

    public function isDeleted(): bool
    {
        return $this->deletedAt !== null;
    }

    public function isLowStar(): bool
    {
        return $this->rating <= 2;
    }

    public function isVisible(): bool
    {
        return !$this->isDeleted() && $this->status === self::STATUS_VISIBLE;
    }

    public function statusLabel(): string
    {
        if ($this->isDeleted()) {
            return 'Khách đã xoá';
        }
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function handleLabel(): string
    {
        if ($this->handleStatus === self::HANDLE_CLOSED && $this->handleResult !== null) {
            return 'Đã xử lý xong: ' . mb_strtolower(self::RESULT_LABELS[$this->handleResult] ?? $this->handleResult);
        }
        return self::HANDLE_LABELS[$this->handleStatus] ?? $this->handleStatus;
    }

    /** Hạn sửa / xoá / đánh giá lại: N ngày kể từ lần gửi đầu, không đặt lại khi sửa hay xoá (D-74). */
    public function editDeadline(int $days): string
    {
        return date('Y-m-d H:i:s', strtotime($this->firstSubmittedAt) + $days * 86400);
    }

    /** Đang nằm trong "Danh sách cần xử lý": chờ tiệm xem lại (từ cấm) hoặc 1-2 sao cần liên hệ khách. */
    public function inQueue(): bool
    {
        if ($this->isDeleted()) {
            return false;
        }
        return $this->status === self::STATUS_PENDING
            || in_array($this->handleStatus, [self::HANDLE_OPEN, self::HANDLE_AGREED], true);
    }
}
