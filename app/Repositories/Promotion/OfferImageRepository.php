<?php
namespace App\Repositories\Promotion;

use App\Core\Database;
use App\Core\ValidationException;
use App\Repositories\System\AdminRepository;

class OfferImageRepository extends AdminRepository
{
    private const TABLES = ['promotion' => 'promotions', 'coupon' => 'coupons', 'flash' => 'flash_sales'];

    public function all(): array
    {
        $images = [];
        foreach (Database::run('SELECT offer_type, offer_id, image_url FROM offer_images')->fetchAll() as $row) {
            $images[$row['offer_type']][(int) $row['offer_id']] = $row['image_url'];
        }
        return $images;
    }

    public function choices(): array
    {
        $groups = [];
        foreach (self::TABLES as $type => $table) {
            $name = $type === 'coupon' ? 'code' : 'name';
            $extra = $type === 'promotion' ? ', t.type AS promotion_type, c.slug AS category_slug' : '';
            $join = $type === 'promotion' ? ' LEFT JOIN categories c ON c.id = t.target_category_id' : '';
            $groups[$type] = Database::run("SELECT t.id, t.$name AS name, t.starts_at, t.ends_at, i.image_url $extra
                FROM $table t LEFT JOIN offer_images i ON i.offer_type = ? AND i.offer_id = t.id $join
                ORDER BY t.id DESC", [$type])->fetchAll();
        }
        return $groups;
    }

    public function exists(string $type, int $id): bool
    {
        $table = self::TABLES[$type] ?? null;
        return $table !== null && (bool) Database::run("SELECT 1 FROM $table WHERE id = ?", [$id])->fetchColumn();
    }

    public function save(string $type, int $id, string $url): void
    {
        Database::run('INSERT INTO offer_images (offer_type, offer_id, image_url) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE image_url = VALUES(image_url)', [$type, $id, $url]);
    }

    public function remove(string $type, int $id): void
    {
        Database::run('DELETE FROM offer_images WHERE offer_type = ? AND offer_id = ?', [$type, $id]);
    }

    public function displayGroups(): array
    {
        $groups = [];
        foreach (Database::run('SELECT offer_type, offer_id, root_id FROM offer_display_groups')->fetchAll() as $row) {
            $groups[$row['offer_type']][(int) $row['offer_id']] = (int) $row['root_id'];
        }
        return $groups;
    }

    public function createDisplayGroup(string $type, int $root, array $ids): void
    {
        $table = self::TABLES[$type] ?? null;
        if ($table === null) throw new ValidationException('Loại ưu đãi không hợp lệ.');
        $this->transaction(function () use ($type, $root, $ids, $table): void {
            sort($ids);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $found = Database::run("SELECT id FROM $table WHERE id IN ($marks) ORDER BY id FOR UPDATE", $ids)->fetchAll(\PDO::FETCH_COLUMN);
            if (count($found) !== count($ids)) throw new ValidationException('Có ưu đãi không còn tồn tại. Hãy tải lại trang.');
            $taken = Database::run("SELECT offer_id FROM offer_display_groups WHERE offer_type = ? AND offer_id IN ($marks)", array_merge([$type], $ids))->fetchAll();
            if ($taken) throw new ValidationException('Có ưu đãi đã thuộc nhóm khác. Hãy bỏ gộp nhóm đó trước.');
            foreach ($ids as $id) {
                Database::run('INSERT INTO offer_display_groups (offer_type, offer_id, root_id) VALUES (?, ?, ?)', [$type, $id, $root]);
            }
        });
    }

    public function removeDisplayGroup(string $type, int $root): void
    {
        Database::run('DELETE FROM offer_display_groups WHERE offer_type = ? AND root_id = ?', [$type, $root]);
    }
}
