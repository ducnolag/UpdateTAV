<?php
namespace App\Repositories\Catalog;

use App\Core\Database;
use App\Repositories\System\AdminRepository;

/**
 * Truy vấn nhãn món (UC-5.2): bảng tags (danh sách nhãn có sẵn) và product_tags (nhãn gắn tay trên từng món).
 * Nhãn có source = 'combo' không gắn tay: món nào products.is_combo = 1 thì thuộc nhãn đó (một nguồn duy nhất cho mục "Combo").
 */
class TagRepository extends AdminRepository
{
    /** @return array[] id, name, slug, sort_order, source, product_count - theo thứ tự hiển thị (sort_order rồi id) */
    public function all(): array
    {
        return Database::run(
            "SELECT t.id, t.name, t.slug, t.sort_order, t.source, t.show_home,
                    CASE WHEN t.source = 'combo'
                         THEN (SELECT COUNT(*) FROM products p WHERE p.is_combo = 1)
                         ELSE (SELECT COUNT(*) FROM product_tags pt WHERE pt.tag_id = t.id)
                    END AS product_count
               FROM tags t
              ORDER BY t.sort_order, t.id"
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $row = Database::run('SELECT id, name, slug, sort_order, source, show_home FROM tags WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $row = Database::run('SELECT id, name, slug, sort_order, source FROM tags WHERE slug = ?', [$slug])->fetch();
        return $row ?: null;
    }

    /** Thứ tự cho nhãn mới: đứng sau mọi nhãn đang có. */
    public function nextSortOrder(): int
    {
        return (int) Database::run('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM tags')->fetchColumn();
    }

    /** Tên nhãn so không phân biệt hoa thường / dấu cách thừa (theo bảng mã so sánh của cột). */
    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM tags WHERE name = ? AND id <> ? LIMIT 1',
            [$name, $exceptId ?? 0]
        )->fetchColumn();
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM tags WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $exceptId ?? 0]
        )->fetchColumn();
    }

    public function insert(string $name, string $slug, int $sortOrder, string $now): int
    {
        Database::run(
            "INSERT INTO tags (name, slug, sort_order, source, created_at) VALUES (?, ?, ?, 'manual', ?)",
            [$name, $slug, $sortOrder, $now]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, string $name, string $slug, int $sortOrder): void
    {
        Database::run('UPDATE tags SET name = ?, slug = ?, sort_order = ? WHERE id = ?', [$name, $slug, $sortOrder, $id]);
    }

    public function setHome(int $id, bool $show): void
    {
        Database::run('UPDATE tags SET show_home = ? WHERE id = ? AND source = ?', [(int) $show, $id, 'manual']);
    }

    public function forHome(): array
    {
        return array_values(array_filter($this->forMenu(), static fn (array $tag): bool => (bool) $tag['show_home']));
    }

    public function updateHomeSelection(array $shown, array $selected): void
    {
        $this->transaction(function () use ($shown, $selected): void {
            $selected = array_fill_keys($selected, true);
            foreach ($shown as $id) {
                $this->setHome($id, isset($selected[$id]));
            }
        });
    }

    /** Xoá nhãn; các dòng product_tags của nhãn tự xoá theo khoá ngoại. */
    public function delete(int $id): void
    {
        Database::run('DELETE FROM tags WHERE id = ?', [$id]);
    }

    /**
     * Trong các id đưa vào, những id nào là nhãn gắn tay đang tồn tại (nhãn theo "Là combo" không gắn tay được).
     *
     * @param int[] $ids
     * @return int[]
     */
    public function existingIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        return array_map('intval', Database::run(
            "SELECT id FROM tags WHERE source = 'manual' AND id IN ($marks)", array_values($ids)
        )->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** @return int[] id các nhãn gắn tay đang gắn trên món */
    public function idsOfProduct(int $productId): array
    {
        return array_map('intval', Database::run(
            'SELECT tag_id FROM product_tags WHERE product_id = ? ORDER BY tag_id', [$productId]
        )->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Đặt lại các nhãn của một món đúng bằng danh sách đưa vào (gọi bên trong giao dịch lưu món).
     *
     * @param int[] $tagIds
     */
    public function replaceProductTags(int $productId, array $tagIds): void
    {
        Database::run('DELETE FROM product_tags WHERE product_id = ?', [$productId]);
        foreach ($tagIds as $tagId) {
            Database::run('INSERT INTO product_tags (product_id, tag_id) VALUES (?, ?)', [$productId, $tagId]);
        }
    }

    /**
     * Mọi nhãn của từng món, theo thứ tự hiển thị của nhãn: nhãn gắn tay (product_tags) và nhãn theo "Là combo" (products.is_combo).
     *
     * @return array[] product_id, name, slug
     */
    public function allProductTags(): array
    {
        return Database::run(
            "SELECT x.product_id, x.name, x.slug
               FROM (
                     SELECT pt.product_id, t.name, t.slug, t.sort_order, t.id
                       FROM product_tags pt
                       JOIN tags t ON t.id = pt.tag_id AND t.source = 'manual'
                     UNION ALL
                     SELECT p.id AS product_id, t.name, t.slug, t.sort_order, t.id
                       FROM products p
                       JOIN tags t ON t.source = 'combo'
                      WHERE p.is_combo = 1
                    ) x
              ORDER BY x.sort_order, x.id"
        )->fetchAll();
    }

    /**
     * Các nhãn trên thanh lọc thực đơn của khách, theo thứ tự hiển thị.
     * Nhãn chưa có món nào đang hiện trên thực đơn thì không lên thanh lọc (khách bấm vào sẽ gặp trang trống).
     *
     * @return array[] id, name, slug
     */
    public function forMenu(): array
    {
        return Database::run(
            "SELECT t.id, t.name, t.slug, t.show_home
               FROM tags t
              WHERE CASE WHEN t.source = 'combo'
                         THEN EXISTS (SELECT 1 FROM products p
                                        JOIN categories c ON c.id = p.category_id
                                       WHERE p.is_combo = 1 AND p.status <> 'hidden' AND c.is_active = 1)
                         ELSE EXISTS (SELECT 1 FROM product_tags pt
                                        JOIN products p ON p.id = pt.product_id
                                        JOIN categories c ON c.id = p.category_id
                                       WHERE pt.tag_id = t.id AND p.status <> 'hidden' AND c.is_active = 1)
                    END
              ORDER BY t.sort_order, t.id"
        )->fetchAll();
    }
}
