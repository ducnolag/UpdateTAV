<?php
namespace App\Models;

/** Đánh giá của khách về một món, kèm tên và ảnh đại diện của người viết. */
class Review
{
    public int $id;
    public int $rating;
    public string $comment;
    public string $createdAt;
    public string $userName;
    public ?string $userAvatarUrl;

    public static function fromRow(array $row): self
    {
        $r = new self();
        $r->id            = (int) $row['id'];
        $r->rating        = (int) $row['rating'];
        $r->comment       = (string) ($row['comment'] ?? '');
        $r->createdAt     = $row['created_at'];
        $r->userName      = $row['user_name'];
        $r->userAvatarUrl = $row['user_avatar_url'] ?? null;
        return $r;
    }
}
