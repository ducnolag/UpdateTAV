<?php
namespace App\Repositories\Promotion;

use App\Core\Database;

/**
 * SQL của mô-đun flash sale (UC-6.4): đợt (flash_sales), món của đợt (flash_sale_items) và dấu giữ suất trên dòng đơn
 * (order_items.flash_sale_item_id, order_items.flash_held).
 *
 * Số suất: còn N suất = quantity - held_qty - used_qty. Giữ / dùng / trả suất đều là lệnh UPDATE có điều kiện, gọi BÊN TRONG
 * giao dịch của thao tác đặt đơn / đổi trạng thái đơn (D-88). Thứ tự khoá ở mọi nơi: tài khoản khách -> mã giảm giá ->
 * món (products) -> món của đợt flash (flash_sale_items).
 */
class FlashSaleRepository
{
    private const ITEM_SELECT = 'SELECT i.id, i.flash_sale_id, i.product_id, i.flash_price, i.quantity, i.per_customer_limit,
                                        i.held_qty, i.used_qty, s.name AS sale_name, s.starts_at, s.ends_at
                                   FROM flash_sale_items i
                                   JOIN flash_sales s ON s.id = i.flash_sale_id';

    // ------------------------------------------------------------------
    // Trang khách và lúc đặt hàng
    // ------------------------------------------------------------------

    /**
     * Món của các đợt đang chạy tại thời điểm $at (starts_at <= $at < ends_at). Một món không thể nằm trong hai đợt chồng giờ
     * nên mỗi món có nhiều nhất một dòng.
     *
     * @return array<int, array> theo id món; mỗi phần tử là một dòng đã chuẩn hoá (xem normalize())
     */
    public function runningItems(string $at): array
    {
        $rows = Database::run(self::ITEM_SELECT . ' WHERE s.starts_at <= ? AND s.ends_at > ? ORDER BY i.id', [$at, $at])->fetchAll();
        $items = [];
        foreach ($rows as $row) {
            $items[(int) $row['product_id']] = $this->normalize($row);
        }
        return $items;
    }

    /**
     * Khoá các dòng món flash (id tăng dần) cùng dòng đợt của chúng đến hết giao dịch và đọc số suất hiện tại (TT-6.4 bước 5).
     *
     * @param int[] $itemIds
     * @return array<int, array> theo id dòng flash_sale_items
     */
    public function lockItems(array $itemIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $itemIds)));
        if (!$ids) {
            return [];
        }
        sort($ids);
        $rows = Database::run(
            self::ITEM_SELECT . ' WHERE i.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY i.id FOR UPDATE',
            $ids
        )->fetchAll();
        $items = [];
        foreach ($rows as $row) {
            $items[(int) $row['id']] = $this->normalize($row);
        }
        return $items;
    }

    /**
     * Số suất khách này đã mua của từng món flash (TT-6.4 bước 6): cộng số lượng các dòng đơn giá flash của khách,
     * trừ đơn đã huỷ (đơn huỷ đã trả suất).
     *
     * @param int[] $itemIds
     * @return array<int, int> id dòng flash_sale_items => số suất
     */
    public function boughtByUser(int $userId, array $itemIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $itemIds)));
        if (!$ids || $userId <= 0) {
            return [];
        }
        $rows = Database::run(
            "SELECT oi.flash_sale_item_id AS item_id, SUM(oi.quantity) AS bought
               FROM order_items oi
               JOIN orders o ON o.id = oi.order_id
              WHERE o.user_id = ? AND o.status <> 'cancelled'
                AND oi.flash_sale_item_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')
              GROUP BY oi.flash_sale_item_id',
            array_merge([$userId], $ids)
        )->fetchAll();
        $bought = [];
        foreach ($rows as $row) {
            $bought[(int) $row['item_id']] = (int) $row['bought'];
        }
        return $bought;
    }

    /**
     * Giữ $quantity suất bằng lệnh có điều kiện (TT-6.4 bước 8): chỉ giữ khi còn đủ suất.
     *
     * @return bool false nếu không còn đủ suất (không có dòng nào bị đổi)
     */
    public function hold(int $itemId, int $quantity): bool
    {
        return Database::run(
            'UPDATE flash_sale_items SET held_qty = held_qty + ?
              WHERE id = ? AND quantity >= held_qty + used_qty + ?',
            [$quantity, $itemId, $quantity]
        )->rowCount() === 1;
    }

    /** Đánh dấu các dòng của đơn vừa tạo là dòng giá flash và ghi số suất đang giữ (= số lượng của dòng). */
    public function markHeld(int $orderId, int $productId, int $itemId): void
    {
        Database::run(
            'UPDATE order_items SET flash_sale_item_id = ?, flash_held = quantity WHERE order_id = ? AND product_id = ?',
            [$itemId, $orderId, $productId]
        );
    }

    /**
     * Các dòng của đơn còn giữ suất flash, đã khoá đến hết giao dịch.
     *
     * @return array<int, array{id: int, item_id: int, held: int}>
     */
    public function heldLinesOfOrder(int $orderId): array
    {
        $rows = Database::run(
            'SELECT id, flash_sale_item_id, flash_held FROM order_items
              WHERE order_id = ? AND flash_held > 0 AND flash_sale_item_id IS NOT NULL ORDER BY flash_sale_item_id, id FOR UPDATE',
            [$orderId]
        )->fetchAll();
        return array_map(static function (array $row): array {
            return ['id' => (int) $row['id'], 'item_id' => (int) $row['flash_sale_item_id'], 'held' => (int) $row['flash_held']];
        }, $rows);
    }

    /** Xoá dấu giữ suất trên một dòng đơn (sau khi suất đã được trả hoặc đã chuyển thành đã dùng). */
    public function clearHeld(int $orderItemId): void
    {
        Database::run('UPDATE order_items SET flash_held = 0 WHERE id = ?', [$orderItemId]);
    }

    /** Trả $quantity suất đang giữ: suất quay lại khả dụng (TT-6.4 bước 18). */
    public function release(int $itemId, int $quantity): void
    {
        Database::run('UPDATE flash_sale_items SET held_qty = held_qty - LEAST(held_qty, ?) WHERE id = ?', [$quantity, $itemId]);
    }

    /** Chuyển $quantity suất đang giữ thành đã dùng; không tăng suất khả dụng (TT-6.4 bước 20). */
    public function consume(int $itemId, int $quantity): void
    {
        Database::run(
            'UPDATE flash_sale_items SET used_qty = used_qty + ?, held_qty = held_qty - LEAST(held_qty, ?) WHERE id = ?',
            [$quantity, $quantity, $itemId]
        );
    }

    // ------------------------------------------------------------------
    // Trang quản trị
    // ------------------------------------------------------------------

    /** @return array<int, array> mọi đợt, đợt mới tạo đứng trước, kèm số món và tổng số suất */
    public function allSales(): array
    {
        return Database::run(
            'SELECT s.id, s.name, s.starts_at, s.ends_at,
                    COUNT(i.id) AS item_count, COALESCE(SUM(i.quantity), 0) AS quantity,
                    COALESCE(SUM(i.held_qty), 0) AS held_qty, COALESCE(SUM(i.used_qty), 0) AS used_qty
               FROM flash_sales s
               LEFT JOIN flash_sale_items i ON i.flash_sale_id = s.id
              GROUP BY s.id, s.name, s.starts_at, s.ends_at
              ORDER BY s.id DESC'
        )->fetchAll();
    }

    public function findSale(int $id, bool $forUpdate = false): ?array
    {
        $row = Database::run('SELECT id, name, starts_at, ends_at FROM flash_sales WHERE id = ?' . ($forUpdate ? ' FOR UPDATE' : ''), [$id])->fetch();
        return $row ?: null;
    }

    /** @return array<int, array> món của một đợt kèm tên, giá thường, trạng thái của món; theo id món */
    public function itemsOfSale(int $saleId, bool $forUpdate = false): array
    {
        $rows = Database::run(
            'SELECT i.id, i.product_id, i.flash_price, i.quantity, i.per_customer_limit, i.held_qty, i.used_qty,
                    p.name AS product_name, p.price AS product_price, p.status AS product_status
               FROM flash_sale_items i
               JOIN products p ON p.id = i.product_id
              WHERE i.flash_sale_id = ? ORDER BY i.id' . ($forUpdate ? ' FOR UPDATE' : ''),
            [$saleId]
        )->fetchAll();
        $items = [];
        foreach ($rows as $row) {
            $items[(int) $row['product_id']] = $row;
        }
        return $items;
    }

    /** @return array<int, array{id: int, name: string, price: int, status: string, category: string}> món chưa ẩn, để chọn vào đợt */
    public function productChoices(): array
    {
        return Database::run(
            "SELECT p.id, p.name, p.price, p.status, c.name AS category
               FROM products p
               JOIN categories c ON c.id = p.category_id
              WHERE p.status <> 'hidden'
              ORDER BY c.name, p.name"
        )->fetchAll();
    }

    /**
     * Khoá các món (id tăng dần) rồi đọc tên, giá thường, trạng thái. Hai lần lưu đợt đụng cùng một món sẽ chạy lần lượt,
     * nên việc kiểm tra "món nằm trong hai đợt chồng giờ" không bị lọt.
     *
     * @param int[] $productIds
     * @return array<int, array{name: string, price: int, status: string}>
     */
    public function lockProducts(array $productIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return [];
        }
        sort($ids);
        $rows = Database::run(
            'SELECT id, name, price, status FROM products WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id FOR UPDATE',
            $ids
        )->fetchAll();
        $products = [];
        foreach ($rows as $row) {
            $products[(int) $row['id']] = ['name' => (string) $row['name'], 'price' => (int) $row['price'], 'status' => (string) $row['status']];
        }
        return $products;
    }

    /**
     * Đợt KHÁC (không phải $exceptSaleId) có chứa một trong các món này và chồng giờ với khoảng [$startsAt, $endsAt).
     *
     * @param int[] $productIds
     * @return array{product_id: int, sale_name: string}|null xung đột đầu tiên tìm thấy
     */
    public function overlapping(array $productIds, string $startsAt, string $endsAt, ?int $exceptSaleId): ?array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return null;
        }
        $row = Database::run(
            'SELECT i.product_id, s.name AS sale_name
               FROM flash_sale_items i
               JOIN flash_sales s ON s.id = i.flash_sale_id
              WHERE i.product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
                AND s.id <> ? AND s.starts_at < ? AND s.ends_at > ?
              ORDER BY s.starts_at, i.product_id LIMIT 1',
            array_merge($ids, [$exceptSaleId ?? 0, $endsAt, $startsAt])
        )->fetch();
        return $row ? ['product_id' => (int) $row['product_id'], 'sale_name' => (string) $row['sale_name']] : null;
    }

    public function insertSale(string $name, string $startsAt, string $endsAt, ?int $createdBy): int
    {
        Database::run('INSERT INTO flash_sales (name, starts_at, ends_at, created_by) VALUES (?, ?, ?, ?)', [$name, $startsAt, $endsAt, $createdBy]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function updateSale(int $id, string $name, string $startsAt, string $endsAt): void
    {
        Database::run('UPDATE flash_sales SET name = ?, starts_at = ?, ends_at = ? WHERE id = ?', [$name, $startsAt, $endsAt, $id]);
    }

    public function deleteSale(int $id): void
    {
        Database::run('DELETE FROM flash_sales WHERE id = ?', [$id]);
    }

    public function insertItem(int $saleId, int $productId, int $flashPrice, int $quantity, ?int $limit): void
    {
        Database::run(
            'INSERT INTO flash_sale_items (flash_sale_id, product_id, flash_price, quantity, per_customer_limit) VALUES (?, ?, ?, ?, ?)',
            [$saleId, $productId, $flashPrice, $quantity, $limit]
        );
    }

    public function updateItem(int $itemId, int $flashPrice, int $quantity, ?int $limit): void
    {
        Database::run(
            'UPDATE flash_sale_items SET flash_price = ?, quantity = ?, per_customer_limit = ? WHERE id = ?',
            [$flashPrice, $quantity, $limit, $itemId]
        );
    }

    public function deleteItem(int $itemId): void
    {
        Database::run('DELETE FROM flash_sale_items WHERE id = ?', [$itemId]);
    }

    /** Có dòng đơn nào đang trỏ tới món của đợt này không (đợt đã có người mua thì không xoá được). */
    public function saleHasOrders(int $saleId): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM order_items oi JOIN flash_sale_items i ON i.id = oi.flash_sale_item_id WHERE i.flash_sale_id = ? LIMIT 1',
            [$saleId]
        )->fetchColumn();
    }

    /** Có dòng đơn nào đang trỏ tới một món của đợt không. */
    public function itemHasOrders(int $itemId): bool
    {
        return (bool) Database::run('SELECT 1 FROM order_items WHERE flash_sale_item_id = ? LIMIT 1', [$itemId])->fetchColumn();
    }

    /** Chạy $work trong một giao dịch; đang ở trong giao dịch khác thì chạy chung giao dịch đó. */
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
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private function normalize(array $row): array
    {
        $quantity = (int) $row['quantity'];
        $held     = (int) $row['held_qty'];
        $used     = (int) $row['used_qty'];
        return [
            'id'                 => (int) $row['id'],
            'flash_sale_id'      => (int) $row['flash_sale_id'],
            'product_id'         => (int) $row['product_id'],
            'flash_price'        => (int) $row['flash_price'],
            'quantity'           => $quantity,
            'held_qty'           => $held,
            'used_qty'           => $used,
            'remaining'          => max(0, $quantity - $held - $used),
            'per_customer_limit' => $row['per_customer_limit'] === null ? null : (int) $row['per_customer_limit'],
            'sale_name'          => (string) $row['sale_name'],
            'starts_at'          => (string) $row['starts_at'],
            'ends_at'            => (string) $row['ends_at'],
        ];
    }
}
