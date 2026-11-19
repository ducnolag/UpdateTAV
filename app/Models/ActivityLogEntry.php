<?php
namespace App\Models;

/** Một dòng nhật ký thao tác trong trang quản trị (bảng activity_logs). */
class ActivityLogEntry
{
    public int $id;
    public ?int $userId;
    /** Tên người thao tác; null nếu tài khoản đã bị xoá hoặc thao tác chạy từ dòng lệnh. */
    public ?string $userName;
    public string $action;
    public ?string $entity;
    public ?int $entityId;
    public ?string $detail;
    public ?string $ip;
    public string $createdAt;

    public static function fromRow(array $row): self
    {
        $l = new self();
        $l->id        = (int) $row['id'];
        $l->userId    = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $l->userName  = $row['user_name'] ?? null;
        $l->action    = $row['action'];
        $l->entity    = $row['entity'] ?? null;
        $l->entityId  = isset($row['entity_id']) ? (int) $row['entity_id'] : null;
        $l->detail    = $row['detail'] ?? null;
        $l->ip        = $row['ip'] ?? null;
        $l->createdAt = $row['created_at'];
        return $l;
    }
}
