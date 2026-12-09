<?php
namespace App\Repositories\Account;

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

    public function update(int $id, int $userId, string $receiverName, string $phone, string $addressLine, int $zoneId): void
    {
        Database::run(
            'UPDATE addresses SET receiver_name = ?, phone = ?, address_line = ?, zone_id = ? WHERE id = ? AND user_id = ?',
            [$receiverName, $phone, $addressLine, $zoneId, $id, $userId]
        );
    }

    public function delete(int $id, int $userId): void
    {
        Database::run('DELETE FROM addresses WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** Đặt một địa chỉ làm mặc định, bỏ mặc định ở các địa chỉ còn lại của cùng người dùng. */
    public function setDefault(int $id, int $userId): void
    {
        Database::run('UPDATE addresses SET is_default = (id = ?) WHERE user_id = ?', [$id, $userId]);
    }

    /** Địa chỉ mới nhất của người dùng (để làm mặc định khi địa chỉ mặc định bị xoá); null nếu sổ trống. */
    public function latestIdOfUser(int $userId): ?int
    {
        $id = Database::run('SELECT id FROM addresses WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Khoá dòng người dùng đến hết giao dịch: các thao tác trên sổ địa chỉ của cùng một khách chạy lần lượt. */
    public function lockUser(int $userId): void
    {
        Database::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    }

    /**
     * Chạy $work trong một giao dịch; đang ở trong giao dịch khác thì chạy chung.
     *
     * @return mixed
     */
    public function transaction(callable $work)
    {
        $pdo = Database::pdo();
        if ($pdo->inTransaction()) {
            return $work();
        }
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
