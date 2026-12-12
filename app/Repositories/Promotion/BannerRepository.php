<?php
namespace App\Repositories\Promotion;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Banner;

/** SQL của bảng banners: ảnh trình chiếu trang chủ và popup quảng cáo. */
class BannerRepository extends AdminRepository
{
    private const COLUMNS = ['type', 'title', 'image_url', 'link', 'sort_order', 'is_active'];

    /** @return Banner[] Banner đang bật của một loại, theo thứ tự hiển thị. */
    public function active(string $type): array
    {
        $rows = Database::run(
            'SELECT * FROM banners WHERE type = ? AND is_active = 1 ORDER BY sort_order, id',
            [$type]
        )->fetchAll();
        return array_map([Banner::class, 'fromRow'], $rows);
    }

    /** @return Banner[] Mọi banner cho trang quản trị (lọc theo loại nếu có). */
    public function all(?string $type): array
    {
        if ($type === null) {
            $rows = Database::run("SELECT * FROM banners ORDER BY CASE WHEN type = 'slide' THEN 0 ELSE 1 END, sort_order, id")->fetchAll();
        } else {
            $rows = Database::run('SELECT * FROM banners WHERE type = ? ORDER BY sort_order, id', [$type])->fetchAll();
        }
        return array_map([Banner::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?Banner
    {
        $row = Database::run('SELECT * FROM banners WHERE id = ?', [$id])->fetch();
        return $row ? Banner::fromRow($row) : null;
    }

    /** Số lần một ảnh đang được dùng (để không xoá file ảnh mà banner khác còn dùng). */
    public function countByImage(string $imageUrl, int $exceptId): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM banners WHERE image_url = ? AND id <> ?',
            [$imageUrl, $exceptId]
        )->fetchColumn();
    }

    /** @param array $data các cột trong COLUMNS */
    public function insert(array $data): int
    {
        Database::run(
            'INSERT INTO banners (' . implode(', ', self::COLUMNS) . ') VALUES (' . $this->placeholders(self::COLUMNS) . ')',
            $this->params($data)
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        Database::run(
            'UPDATE banners SET ' . implode(' = ?, ', self::COLUMNS) . ' = ? WHERE id = ?',
            array_merge($this->params($data), [$id])
        );
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM banners WHERE id = ?', [$id]);
    }

    private function params(array $data): array
    {
        $params = [];
        foreach (self::COLUMNS as $column) {
            $value    = $data[$column] ?? null;
            $params[] = is_bool($value) ? (int) $value : $value;
        }
        return $params;
    }
}
