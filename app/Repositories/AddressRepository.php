<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Address;

/** Sổ địa chỉ nhận hàng của thành viên (bảng addresses). */
class AddressRepository
{
    private const SELECT = 'SELECT a.*, z.name AS zone_name, z.is_active AS zone_active
                              FROM addresses a JOIN delivery_zones z ON z.id = a.zone_id';

    /** @return Address[] Địa chỉ mặc định đứng đầu. */
    public function ofUser(int $userId): array
    {
        $rows = Database::run(self::SELECT . ' WHERE a.user_id = ? ORDER BY a.is_default DESC, a.id DESC', [$userId])->fetchAll();
        return array_map([Address::class, 'fromRow'], $rows);
    }

    /** Chỉ trả về địa chỉ thuộc đúng người dùng này. */
    public function findOfUser(int $id, int $userId): ?Address
    {
        $row = Database::run(self::SELECT . ' WHERE a.id = ? AND a.user_id = ?', [$id, $userId])->fetch();
        return $row ? Address::fromRow($row) : null;
    }

    /** Đã lưu đúng địa chỉ này rồi thì không lưu thêm bản trùng. */
    public function exists(int $userId, string $receiverName, string $phone, string $addressLine, int $zoneId): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM addresses
              WHERE user_id = ? AND receiver_name = ? AND phone = ? AND address_line = ? AND zone_id = ? LIMIT 1',
            [$userId, $receiverName, $phone, $addressLine, $zoneId]
        )->fetchColumn();
    }

    public function countOfUser(int $userId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM addresses WHERE user_id = ?', [$userId])->fetchColumn();
    }

    public function create(int $userId, string $receiverName, string $phone, string $addressLine, int $zoneId, bool $isDefault): int
    {
        Database::run(
            'INSERT INTO addresses (user_id, receiver_name, phone, address_line, zone_id, is_default) VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $receiverName, $phone, $addressLine, $zoneId, $isDefault ? 1 : 0]
        );
        return (int) Database::pdo()->lastInsertId();
    }
}
