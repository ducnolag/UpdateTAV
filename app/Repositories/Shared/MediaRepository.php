<?php
namespace App\Repositories\Shared;

use App\Core\Database;

/**
 * SQL của script chuyển ảnh sang Cloudinary (bin/media-cloudinary.php): tìm mọi ảnh còn trỏ tới /uploads/
 * và ghi lại đường dẫn mới. Tên bảng/cột chỉ lấy từ danh sách cố định TARGETS, không nhận từ bên ngoài.
 */
class MediaRepository
{
    /** khoá => [bảng, cột ảnh, cột mã ảnh Cloudinary (null: bảng không có), thư mục trên Cloudinary] */
    public const TARGETS = [
        'products'   => ['products',   'image_url',     'image_public_id', 'products'],
        'categories' => ['categories', 'image_url',     null,              'categories'],
        'banners'    => ['banners',    'image_url',     null,              'banners'],
        'posts'      => ['posts',      'thumbnail_url', null,              'posts'],
    ];

    /** @return array[] id, url của các dòng có ảnh đang là đường dẫn cục bộ /uploads/... */
    public function localImages(string $target): array
    {
        [$table, $column] = self::TARGETS[$target];
        return Database::run(
            "SELECT id, `$column` AS url FROM `$table` WHERE `$column` LIKE '/uploads/%' ORDER BY id"
        )->fetchAll();
    }

    public function updateImage(string $target, int $id, string $oldUrl, string $url, ?string $publicId): bool
    {
        [$table, $column, $publicIdColumn] = self::TARGETS[$target];
        if ($publicIdColumn !== null) {
            return Database::run(
                "UPDATE `$table` SET `$column` = ?, `$publicIdColumn` = ? WHERE id = ? AND `$column` = ?",
                [$url, $publicId, $id, $oldUrl]
            )->rowCount() === 1;
        }
        // Chỉ ghi khi ảnh vẫn là ảnh cũ: chủ tiệm vừa đổi ảnh trong lúc chạy script thì giữ ảnh mới của chủ tiệm
        return Database::run(
            "UPDATE `$table` SET `$column` = ? WHERE id = ? AND `$column` = ?",
            [$url, $id, $oldUrl]
        )->rowCount() === 1;
    }
}
