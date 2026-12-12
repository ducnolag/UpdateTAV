<?php
namespace App\Repositories\Promotion;

use App\Core\Database;
use App\Repositories\System\AdminRepository;

/** SQL của bảng recurring_schedules (lịch lặp mã giảm giá, khuyến mãi, flash sale) và việc dời chương trình sang đợt mới. */
class RecurringScheduleRepository extends AdminRepository
{
    /** Bảng của từng loại chương trình (tên bảng không bao giờ lấy từ dữ liệu người dùng). */
    private const TABLES = ['coupon' => 'coupons', 'promotion' => 'promotions', 'flash_sale' => 'flash_sales'];

    public function find(string $type, int $targetId, bool $forUpdate = false): ?array
    {
        $row = Database::run(
            'SELECT * FROM recurring_schedules WHERE target_type = ? AND target_id = ?' . ($forUpdate ? ' FOR UPDATE' : ''),
            [$type, $targetId]
        )->fetch();
        return $row ?: null;
    }

    /**
     * @param int[] $targetIds
     * @return array<int, array> lịch theo id chương trình
     */
    public function findMany(string $type, array $targetIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $targetIds)));
        if (!$ids) {
            return [];
        }
        $rows = Database::run(
            'SELECT * FROM recurring_schedules WHERE target_type = ? AND target_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            array_merge([$type], $ids)
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['target_id']] = $row;
        }
        return $map;
    }

    /** Lưu lịch mới cho chương trình (thay lịch cũ nếu có): đợt đang nhập trong form thành đợt gốc, số thứ tự về 0. */
    public function save(string $type, int $targetId, array $spec, string $baseStart, string $baseEnd): void
    {
        Database::run(
            'INSERT INTO recurring_schedules (target_type, target_id, repeat_unit, repeat_interval, missing_day, repeat_until,
                                              base_starts_at, base_ends_at, occurrence_index, is_finished)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0)
             ON DUPLICATE KEY UPDATE repeat_unit = VALUES(repeat_unit), repeat_interval = VALUES(repeat_interval),
                                     missing_day = VALUES(missing_day), repeat_until = VALUES(repeat_until),
                                     base_starts_at = VALUES(base_starts_at), base_ends_at = VALUES(base_ends_at),
                                     occurrence_index = 0, is_finished = 0',
            [$type, $targetId, $spec['unit'], $spec['interval'], $spec['missing_day'], $spec['until'], $baseStart, $baseEnd]
        );
    }

    public function delete(string $type, int $targetId): void
    {
        Database::run('DELETE FROM recurring_schedules WHERE target_type = ? AND target_id = ?', [$type, $targetId]);
    }

    /**
     * Lịch còn chạy mà đợt hiện tại của chương trình đã kết thúc tại $now.
     *
     * @return array<int, array{id: int, target_type: string, target_id: int}>
     */
    public function due(string $now): array
    {
        $parts = [];
        $params = [];
        foreach (self::TABLES as $type => $table) {
            $parts[] = "SELECT r.id, r.target_type, r.target_id FROM recurring_schedules r JOIN $table t ON t.id = r.target_id
                         WHERE r.target_type = ? AND r.is_finished = 0 AND t.ends_at <= ?";
            array_push($params, $type, $now);
        }
        return Database::run(implode(' UNION ALL ', $parts) . ' ORDER BY id', $params)->fetchAll();
    }

    public function lock(int $id): ?array
    {
        $row = Database::run('SELECT * FROM recurring_schedules WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ?: null;
    }

    /** Giờ hiện tại của chương trình (khoá dòng tới hết giao dịch). */
    public function targetWindow(string $type, int $targetId): ?array
    {
        $table = self::TABLES[$type];
        $row = Database::run("SELECT id, starts_at, ends_at FROM $table WHERE id = ? FOR UPDATE", [$targetId])->fetch();
        return $row ?: null;
    }

    public function advance(int $id, int $targetId, int $index): void
    {
        Database::run('UPDATE recurring_schedules SET target_id = ?, occurrence_index = ? WHERE id = ?', [$targetId, $index, $id]);
    }

    public function finish(int $id): void
    {
        Database::run('UPDATE recurring_schedules SET is_finished = 1 WHERE id = ?', [$id]);
    }

    /** Mã giảm giá sang đợt mới: dời giờ và làm mới tổng lượt đã dùng (lượt mỗi khách tính theo coupon_usages trong đợt). */
    public function moveCoupon(int $couponId, string $startsAt, string $endsAt): void
    {
        Database::run('UPDATE coupons SET starts_at = ?, ends_at = ?, used_count = 0 WHERE id = ?', [$startsAt, $endsAt, $couponId]);
    }

    public function movePromotion(int $promotionId, string $startsAt, string $endsAt): void
    {
        Database::run('UPDATE promotions SET starts_at = ?, ends_at = ? WHERE id = ?', [$startsAt, $endsAt, $promotionId]);
    }

    // ------------------------------------------------------------------
    // Flash sale
    // ------------------------------------------------------------------

    /**
     * Món của các lịch lặp flash sale còn chạy (trừ lịch của đợt $exceptSaleId), có chứa một trong các món đã cho.
     *
     * @param int[] $productIds
     * @return array<int, array> mỗi dòng: lịch (các cột recurring_schedules) + product_id, sale_name
     */
    public function flashSchedulesWithProducts(array $productIds, ?int $exceptSaleId): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return [];
        }
        return Database::run(
            "SELECT r.*, i.product_id, s.name AS sale_name
               FROM recurring_schedules r
               JOIN flash_sales s ON s.id = r.target_id
               JOIN flash_sale_items i ON i.flash_sale_id = s.id
              WHERE r.target_type = 'flash_sale' AND r.is_finished = 0 AND s.id <> ?
                AND i.product_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')',
            array_merge([$exceptSaleId ?? 0], $ids)
        )->fetchAll();
    }

    /**
     * Các đợt flash sale khác chưa kết thúc tại $now có chứa một trong các món đã cho.
     *
     * @param int[] $productIds
     * @return array<int, array{product_id: int, sale_name: string, starts_at: string, ends_at: string}>
     */
    public function flashWindowsWithProducts(array $productIds, string $now, ?int $exceptSaleId): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return [];
        }
        return Database::run(
            'SELECT i.product_id, s.name AS sale_name, s.starts_at, s.ends_at
               FROM flash_sale_items i JOIN flash_sales s ON s.id = i.flash_sale_id
              WHERE s.id <> ? AND s.ends_at > ? AND i.product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            array_merge([$exceptSaleId ?? 0, $now], $ids)
        )->fetchAll();
    }

    /** Món của đợt cũ kèm giá và trạng thái hiện tại của món, để chép sang đợt mới. */
    public function flashItemsToCopy(int $saleId): array
    {
        return Database::run(
            'SELECT i.product_id, i.flash_price, i.quantity, i.per_customer_limit, p.name AS product_name, p.price, p.status
               FROM flash_sale_items i JOIN products p ON p.id = i.product_id
              WHERE i.flash_sale_id = ? ORDER BY i.id',
            [$saleId]
        )->fetchAll();
    }

    /** Có đợt khác chứa món này chồng giờ với [$startsAt, $endsAt) không. */
    public function flashProductBusy(int $productId, string $startsAt, string $endsAt, int $exceptSaleId): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM flash_sale_items i JOIN flash_sales s ON s.id = i.flash_sale_id
              WHERE i.product_id = ? AND s.id <> ? AND s.starts_at < ? AND s.ends_at > ? LIMIT 1',
            [$productId, $exceptSaleId, $endsAt, $startsAt]
        )->fetchColumn();
    }

    /** Tạo đợt mới của chuỗi: cùng tên, người tạo, món, giá flash, số suất, giới hạn mỗi khách; số suất đã giữ / đã dùng về 0. */
    public function copyFlashSale(int $oldSaleId, string $startsAt, string $endsAt, array $items): int
    {
        Database::run(
            'INSERT INTO flash_sales (name, starts_at, ends_at, created_by) SELECT name, ?, ?, created_by FROM flash_sales WHERE id = ?',
            [$startsAt, $endsAt, $oldSaleId]
        );
        $newId = $this->lastInsertId();
        foreach ($items as $item) {
            Database::run(
                'INSERT INTO flash_sale_items (flash_sale_id, product_id, flash_price, quantity, per_customer_limit) VALUES (?, ?, ?, ?, ?)',
                [$newId, (int) $item['product_id'], (int) $item['flash_price'], (int) $item['quantity'],
                 $item['per_customer_limit'] === null ? null : (int) $item['per_customer_limit']]
            );
        }
        return $newId;
    }
}
