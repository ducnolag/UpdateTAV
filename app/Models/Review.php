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
    /** Các trường dưới đây chỉ có ở trang quản trị (câu truy vấn JOIN thêm món và đơn). */
    public bool $isVisible = true;
    public ?int $productId = null;
    public ?string $productName = null;
    public ?string $productSlug = null;
    public ?int $orderId = null;
    public ?string $orderCode = null;
    public ?string $userEmail = null;

    public static function fromRow(array $row): self
    {
        $r = new self();
        $r->id            = (int) $row['id'];
        $r->rating        = (int) $row['rating'];
        $r->comment       = (string) ($row['comment'] ?? '');
        $r->createdAt     = $row['created_at'];
        $r->userName      = $row['user_name'];
        $r->userAvatarUrl = $row['user_avatar_url'] ?? null;
        $r->isVisible     = (bool) ($row['is_visible'] ?? true);
        $r->productId     = isset($row['product_id']) ? (int) $row['product_id'] : null;
        $r->productName   = $row['product_name'] ?? null;
        $r->productSlug   = $row['product_slug'] ?? null;
        $r->orderId       = isset($row['order_id']) ? (int) $row['order_id'] : null;
        $r->orderCode     = $row['order_code'] ?? null;
        $r->userEmail     = $row['user_email'] ?? null;
        return $r;
    }
}
