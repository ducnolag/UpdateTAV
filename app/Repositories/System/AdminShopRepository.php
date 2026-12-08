<?php
namespace App\Repositories\System;

use App\Core\Database;
use App\Models\DeliveryZone;
use App\Models\SalesChannel;

/** SQL cho phần cấu hình cửa hàng: khu vực giao hàng và kênh bán. */
class AdminShopRepository extends AdminRepository
{
    // ------------------------------------------------------------------
    // Khu vực giao hàng
    // ------------------------------------------------------------------

    /** @return DeliveryZone[] */
    public function zones(): array
    {
        $rows = Database::run('SELECT * FROM delivery_zones ORDER BY id')->fetchAll();
        return array_map([DeliveryZone::class, 'fromRow'], $rows);
    }

    public function findZone(int $id): ?DeliveryZone
    {
        $row = Database::run('SELECT * FROM delivery_zones WHERE id = ?', [$id])->fetch();
        return $row ? DeliveryZone::fromRow($row) : null;
    }

    public function zoneNameExists(string $name, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM delivery_zones WHERE name = ? AND id <> ? LIMIT 1',
            [$name, $exceptId ?? 0]
        )->fetchColumn();
    }

    public function insertZone(string $name, int $shippingFee, bool $isActive): int
    {
        Database::run(
            'INSERT INTO delivery_zones (name, shipping_fee, is_active) VALUES (?, ?, ?)',
            [$name, $shippingFee, (int) $isActive]
        );
        return $this->lastInsertId();
    }

    public function updateZone(int $id, string $name, int $shippingFee, bool $isActive): void
    {
        Database::run(
            'UPDATE delivery_zones SET name = ?, shipping_fee = ?, is_active = ? WHERE id = ?',
            [$name, $shippingFee, (int) $isActive, $id]
        );
    }

    public function setZoneActive(int $id, bool $isActive): void
    {
        Database::run('UPDATE delivery_zones SET is_active = ? WHERE id = ?', [(int) $isActive, $id]);
    }

    public function deleteZone(int $id): void
    {
        Database::run('DELETE FROM delivery_zones WHERE id = ?', [$id]);
    }

    /** Số đơn hàng và địa chỉ của khách đang dùng khu vực này. */
    public function countZoneReferences(int $id): int
    {
        return (int) Database::run(
            'SELECT (SELECT COUNT(*) FROM orders WHERE zone_id = ?) + (SELECT COUNT(*) FROM addresses WHERE zone_id = ?)',
            [$id, $id]
        )->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Kênh bán
    // ------------------------------------------------------------------

    /** @return SalesChannel[] */
    public function channels(): array
    {
        $rows = Database::run('SELECT * FROM sales_channels ORDER BY id')->fetchAll();
        return array_map([SalesChannel::class, 'fromRow'], $rows);
    }

    public function findChannel(int $id): ?SalesChannel
    {
        $row = Database::run('SELECT * FROM sales_channels WHERE id = ?', [$id])->fetch();
        return $row ? SalesChannel::fromRow($row) : null;
    }

    /** Mã kênh (code) và loại kênh (type) được mã nguồn dùng để nhận diện nên không cho sửa ở đây. */
    public function updateChannel(int $id, string $name, string $commissionRate, bool $isActive): void
    {
        Database::run(
            'UPDATE sales_channels SET name = ?, commission_rate = ?, is_active = ? WHERE id = ?',
            [$name, $commissionRate, (int) $isActive, $id]
        );
    }
}
