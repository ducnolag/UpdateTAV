<?php
namespace App\Models;

/** Bình luận của khách dưới một bài viết (bảng post_comments). */
class PostComment
{
    public int $id;
    public int $postId;
    public int $userId;
    public string $content;
    public bool $isVisible;
    public string $createdAt;
    /** Các trường JOIN thêm: tên người bình luận, tiêu đề và slug bài viết (trang quản trị). */
    public string $userName = '';
    public ?string $userEmail = null;
    public ?string $postTitle = null;
    public ?string $postSlug = null;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id        = (int) $row['id'];
        $c->postId    = (int) $row['post_id'];
        $c->userId    = (int) $row['user_id'];
        $c->content   = $row['content'];
        $c->isVisible = (bool) $row['is_visible'];
        $c->createdAt = $row['created_at'];
        $c->userName  = (string) ($row['user_name'] ?? '');
        $c->userEmail = $row['user_email'] ?? null;
        $c->postTitle = $row['post_title'] ?? null;
        $c->postSlug  = $row['post_slug'] ?? null;
        return $c;
    }

    /** Chữ cái đầu của tên để làm ảnh đại diện. */
    public function initial(): string
    {
        $name = trim($this->userName);
        return $name === '' ? '?' : mb_strtoupper(mb_substr($name, 0, 1));
    }
}
