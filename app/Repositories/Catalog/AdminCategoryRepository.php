<?php
namespace App\Repositories\Catalog;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Category;

/** SQL quản lý danh mục ở trang quản trị (thấy cả danh mục đang tắt, đếm cả món đang ẩn). */
class AdminCategoryRepository extends AdminRepository
{
    /** @return Category[] Mọi danh mục kèm số món và số danh mục con, theo thứ tự sắp xếp. */
    public function all(): array
    {
        $rows = Database::run(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id)   AS product_count,
                    (SELECT COUNT(*) FROM categories k WHERE k.parent_id = c.id)   AS child_count
               FROM categories c
              ORDER BY c.sort_order, c.id'
        )->fetchAll();

        return array_map([Category::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?Category
    {
        $row = Database::run(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id)   AS product_count,
                    (SELECT COUNT(*) FROM categories k WHERE k.parent_id = c.id)   AS child_count
               FROM categories c
              WHERE c.id = ?',
            [$id]
        )->fetch();

        return $row ? Category::fromRow($row) : null;
    }

    /** Slug đã có danh mục khác dùng chưa ($exceptId: bỏ qua chính danh mục đang sửa). */
    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM categories WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $exceptId ?? 0]
        )->fetchColumn();
    }

    public function insert(?int $parentId, string $name, string $slug, ?string $imageUrl, int $sortOrder, bool $isActive): int
    {
        Database::run(
            'INSERT INTO categories (parent_id, name, slug, image_url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)',
            [$parentId, $name, $slug, $imageUrl, $sortOrder, (int) $isActive]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, ?int $parentId, string $name, string $slug, ?string $imageUrl, int $sortOrder, bool $isActive): void
    {
        Database::run(
            'UPDATE categories SET parent_id = ?, name = ?, slug = ?, image_url = ?, sort_order = ?, is_active = ? WHERE id = ?',
            [$parentId, $name, $slug, $imageUrl, $sortOrder, (int) $isActive, $id]
        );
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM categories WHERE id = ?', [$id]);
    }

    /** Số chương trình khuyến mãi đang trỏ tới danh mục (khoá ngoại không cho xoá danh mục khi còn). */
    public function countPromotions(int $id): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM promotions WHERE target_category_id = ? OR trigger_category_id = ?',
            [$id, $id]
        )->fetchColumn();
    }
}
