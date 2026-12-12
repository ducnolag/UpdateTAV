<?php
namespace App\Repositories\Promotion;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Promotion;
use App\Services\Promotion\RecurringPromotionService;

/** SQL quản lý chương trình khuyến mãi ở trang quản trị (bảng promotions). */
class AdminPromotionRepository extends AdminRepository
{
    private const COLUMNS = [
        'name', 'type', 'discount_percent', 'target_category_id', 'trigger_category_id',
        'daily_start', 'daily_end', 'starts_at', 'ends_at', 'is_active',
    ];

    private const SELECT = 'SELECT p.*, t.name AS target_category_name, x.name AS trigger_category_name
                              FROM promotions p
                              JOIN categories t ON t.id = p.target_category_id
                              LEFT JOIN categories x ON x.id = p.trigger_category_id';

    /** @return Promotion[] Mọi chương trình kèm tên danh mục, mới tạo đứng trước. */
    public function all(): array
    {
        RecurringPromotionService::rollDue();
        $rows = Database::run(self::SELECT . ' ORDER BY p.id DESC')->fetchAll();
        return array_map([Promotion::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?Promotion
    {
        $row = Database::run(self::SELECT . ' WHERE p.id = ?', [$id])->fetch();
        return $row ? Promotion::fromRow($row) : null;
    }

    public function categoryExists(int $categoryId): bool
    {
        return (bool) Database::run('SELECT 1 FROM categories WHERE id = ?', [$categoryId])->fetchColumn();
    }

    /** @param array $data các cột trong COLUMNS */
    public function insert(array $data): int
    {
        Database::run(
            'INSERT INTO promotions (' . implode(', ', self::COLUMNS) . ') VALUES (' . $this->placeholders(self::COLUMNS) . ')',
            $this->params($data)
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        Database::run(
            'UPDATE promotions SET ' . implode(' = ?, ', self::COLUMNS) . ' = ? WHERE id = ?',
            array_merge($this->params($data), [$id])
        );
    }

    public function setActive(int $id, bool $isActive): void
    {
        Database::run('UPDATE promotions SET is_active = ? WHERE id = ?', [(int) $isActive, $id]);
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM promotions WHERE id = ?', [$id]);
    }

    /** Số chương trình đang bật và còn trong thời gian hiệu lực (chưa xét khung giờ trong ngày). */
    public function countRunning(): int
    {
        RecurringPromotionService::rollDue();
        return (int) Database::run(
            'SELECT COUNT(*) FROM promotions WHERE is_active = 1 AND starts_at <= NOW() AND ends_at >= NOW()'
        )->fetchColumn();
    }

    private function params(array $data): array
    {
        $params = [];
        foreach (self::COLUMNS as $column) {
            $value    = $data[$column];
            $params[] = is_bool($value) ? (int) $value : $value;
        }
        return $params;
    }
}
