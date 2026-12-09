<?php
namespace App\Models;

/** Bình luận của khách dưới một bài viết (bảng post_comments) - UC-4.5, UC-4.11. */
class PostComment
{
    public const STATUS_VISIBLE = 'visible';
    public const STATUS_PENDING = 'pending';
    public const STATUS_HIDDEN  = 'hidden';

    public const STATUS_LABELS = [
        self::STATUS_VISIBLE => 'Đang hiện',
        self::STATUS_PENDING => 'Chờ xem lại',
        self::STATUS_HIDDEN  => 'Đang ẩn',
    ];

    public int $id;
    public int $postId;
    public int $userId;
    public string $content;
    public bool $isVisible;
    public string $status;
    /** @var string[] các từ cấm bị vướng trong nội dung hiện tại */
    public array $bannedWords = [];
    public ?string $hiddenReason;
    public ?string $moderatedAt;
    public int $editCount;
    public ?string $editedAt;
    public ?string $deletedAt;
    public string $createdAt;

    /** Các trường JOIN thêm: người bình luận, bài viết (trang quản trị), người duyệt. */
    public string $userName = '';
    public ?string $userEmail = null;
    public ?string $userLockedAt = null;
    public ?string $userLockedReason = null;
    public ?string $postTitle = null;
    public ?string $postSlug = null;
    public ?string $moderatorName = null;

    /** Câu trả lời đang có của tiệm: id, content, created_at, updated_at, staff_name; null nếu chưa trả lời. */
    public ?array $reply = null;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id           = (int) $row['id'];
        $c->postId       = (int) $row['post_id'];
        $c->userId       = (int) $row['user_id'];
        $c->content      = $row['content'];
        $c->isVisible    = (bool) $row['is_visible'];
        $c->status       = $row['status'] ?? ($c->isVisible ? self::STATUS_VISIBLE : self::STATUS_HIDDEN);
        $c->bannedWords  = ($row['banned_words'] ?? null) === null || $row['banned_words'] === ''
            ? [] : array_values(array_filter(array_map('trim', explode(',', $row['banned_words'])), 'strlen'));
        $c->hiddenReason = $row['hidden_reason'] ?? null;
        $c->moderatedAt  = $row['moderated_at'] ?? null;
        $c->editCount    = (int) ($row['edit_count'] ?? 0);
        $c->editedAt     = $row['edited_at'] ?? null;
        $c->deletedAt    = $row['deleted_at'] ?? null;
        $c->createdAt    = $row['created_at'];

        $c->userName         = (string) ($row['user_name'] ?? '');
        $c->userEmail        = $row['user_email'] ?? null;
        $c->userLockedAt     = $row['user_locked_at'] ?? null;
        $c->userLockedReason = $row['user_locked_reason'] ?? null;
        $c->postTitle        = $row['post_title'] ?? null;
        $c->postSlug         = $row['post_slug'] ?? null;
        $c->moderatorName    = $row['moderator_name'] ?? null;
        if (isset($row['reply_id'])) {
            $c->reply = [
                'id'         => (int) $row['reply_id'],
                'content'    => (string) $row['reply_content'],
                'created_at' => $row['reply_created_at'],
                'updated_at' => $row['reply_updated_at'] ?? null,
                'staff_name' => $row['reply_staff_name'] ?? null,
            ];
        }
        return $c;
    }

    public function isDeleted(): bool
    {
        return $this->deletedAt !== null;
    }

    public function isEdited(): bool
    {
        return $this->editCount > 0;
    }

    public function statusLabel(): string
    {
        if ($this->isDeleted()) {
            return 'Khách đã xoá';
        }
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** Chữ cái đầu của tên để làm ảnh đại diện. */
    public function initial(): string
    {
        $name = trim($this->userName);
        return $name === '' ? '?' : mb_strtoupper(mb_substr($name, 0, 1));
    }
}
