<?php
namespace App\Repositories\Promotion;

use App\Core\Database;
use App\Repositories\System\AdminRepository;

/**
 * SQL của bảng content_pages: phần nội dung trang thông tin (Chính sách, Hướng dẫn) chủ tiệm đã sửa.
 * Khoá trang luôn lấy từ danh mục ContentPageService::PAGES, không nhận trực tiếp từ URL hay form.
 */
class ContentPageRepository extends AdminRepository
{
    /** @return array{page_key: string, title: ?string, meta_description: ?string, body: ?string, updated_at: string, updated_by_name: ?string}|null */
    public function find(string $pageKey): ?array
    {
        $row = Database::run(
            'SELECT p.page_key, p.title, p.meta_description, p.body, p.updated_at, u.full_name AS updated_by_name
               FROM content_pages p LEFT JOIN users u ON u.id = p.updated_by
              WHERE p.page_key = ?',
            [$pageKey]
        )->fetch();
        return $row ?: null;
    }

    /**
     * Trạng thái sửa của mọi trang (không kèm nội dung), cho màn hình danh sách.
     * @return array<string, array{title: ?string, has_description: int, has_body: int, updated_at: string, updated_by_name: ?string}> khoá trang => dòng
     */
    public function summaries(): array
    {
        $rows = Database::run(
            'SELECT p.page_key, p.title, p.meta_description IS NOT NULL AS has_description, p.body IS NOT NULL AS has_body,
                    p.updated_at, u.full_name AS updated_by_name
               FROM content_pages p LEFT JOIN users u ON u.id = p.updated_by'
        )->fetchAll();

        $byKey = [];
        foreach ($rows as $row) {
            $byKey[$row['page_key']] = $row;
        }
        return $byKey;
    }

    /** Ghi phần đã sửa của một trang; cột NULL nghĩa là dùng nội dung mặc định. */
    public function save(string $pageKey, ?string $title, ?string $description, ?string $body, ?int $userId): void
    {
        Database::run(
            'INSERT INTO content_pages (page_key, title, meta_description, body, updated_by) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), meta_description = VALUES(meta_description),
                                     body = VALUES(body), updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP',
            [$pageKey, $title, $description, $body, $userId]
        );
    }

    /** Xoá phần đã sửa: trang quay về nội dung mặc định. Trả về false khi trang vốn chưa sửa. */
    public function delete(string $pageKey): bool
    {
        return Database::run('DELETE FROM content_pages WHERE page_key = ?', [$pageKey])->rowCount() > 0;
    }
}
