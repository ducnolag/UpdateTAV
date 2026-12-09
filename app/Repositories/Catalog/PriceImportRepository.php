<?php
namespace App\Repositories\Catalog;

use App\Core\Database;
use App\Repositories\System\AdminRepository;

/** Truy vấn cho UC-5.7 Nhập bảng giá từ CSV: bảng price_imports (bản xem trước / lịch sử) và giá hiện tại của món. */
class PriceImportRepository extends AdminRepository
{
    /** @return array[] sku, name, price - mọi món đã có mã món, theo danh mục rồi mã món (cho file mẫu) */
    public function productsForTemplate(): array
    {
        return Database::run(
            'SELECT p.sku, p.name, p.price
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.sku IS NOT NULL
              ORDER BY c.sort_order, c.id, p.sku, p.id'
        )->fetchAll();
    }

    /**
     * Món theo mã món (cột "Mã món" của file CSV). Mã so không phân biệt hoa thường; khoá của mảng trả về là mã viết hoa.
     *
     * @param string[] $skus
     * @return array<string, array{id: int, sku: string, name: string, price: int, price_old: ?int}>
     */
    public function pricesBySku(array $skus): array
    {
        if (!$skus) {
            return [];
        }
        $rows = Database::run(
            'SELECT id, sku, name, price, price_old FROM products WHERE sku IN (' . $this->placeholders($skus) . ')',
            array_values($skus)
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[mb_strtoupper((string) $row['sku'])] = [
                'id'        => (int) $row['id'],
                'sku'       => (string) $row['sku'],
                'name'      => $row['name'],
                'price'     => (int) $row['price'],
                'price_old' => $row['price_old'] === null ? null : (int) $row['price_old'],
            ];
        }
        return $map;
    }

    /**
     * Giá hiện tại của các món theo id. $lock = true: khoá các dòng (FOR UPDATE), chỉ dùng trong giao dịch áp dụng.
     *
     * @param int[] $ids
     * @return array<int, array{id: int, name: string, price: int, price_old: ?int}>
     */
    public function prices(array $ids, bool $lock): array
    {
        if (!$ids) {
            return [];
        }
        $rows = Database::run(
            'SELECT id, name, price, price_old FROM products WHERE id IN (' . $this->placeholders($ids) . ') ORDER BY id'
                . ($lock ? ' FOR UPDATE' : ''),
            array_values($ids)
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id']] = [
                'id'        => (int) $row['id'],
                'name'      => $row['name'],
                'price'     => (int) $row['price'],
                'price_old' => $row['price_old'] === null ? null : (int) $row['price_old'],
            ];
        }
        return $map;
    }

    public function updatePrice(int $id, int $price, ?int $priceOld): void
    {
        Database::run('UPDATE products SET price = ?, price_old = ? WHERE id = ?', [$price, $priceOld, $id]);
    }

    public function insert(string $fileName, int $rowCount, int $changedCount, int $errorCount, string $rowsJson, ?int $createdBy, string $now): int
    {
        Database::run(
            "INSERT INTO price_imports (file_name, status, row_count, changed_count, error_count, rows_json, created_by, created_at)
             VALUES (?, 'preview', ?, ?, ?, ?, ?, ?)",
            [$fileName, $rowCount, $changedCount, $errorCount, $rowsJson, $createdBy, $now]
        );
        return $this->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $row = Database::run(
            'SELECT i.*, u.full_name AS creator_name FROM price_imports i LEFT JOIN users u ON u.id = i.created_by WHERE i.id = ?',
            [$id]
        )->fetch();
        return $row ?: null;
    }

    /** Khoá một bản xem trước để áp dụng (hai lần bấm "Áp dụng" cùng lúc chỉ một lần được chạy). */
    public function lock(int $id): ?array
    {
        $row = Database::run('SELECT * FROM price_imports WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ?: null;
    }

    public function markApplied(int $id, string $now): void
    {
        Database::run("UPDATE price_imports SET status = 'applied', applied_at = ? WHERE id = ?", [$now, $id]);
    }

    /** @return array[] các lần tải file gần đây (không kèm rows_json) */
    public function recent(int $limit): array
    {
        return Database::run(
            'SELECT i.id, i.file_name, i.status, i.row_count, i.changed_count, i.error_count, i.created_at, i.applied_at,
                    u.full_name AS creator_name
               FROM price_imports i LEFT JOIN users u ON u.id = i.created_by
              ORDER BY i.id DESC
              LIMIT ?',
            [$limit]
        )->fetchAll();
    }
}
