<?php
namespace App\Repositories\Order;

use App\Core\Database;

/**
 * "Số phần còn bán" của món (D-14): cột products.portion_left (NULL = không giới hạn) và số phần mỗi dòng đơn đang giữ
 * (order_items.portion_held). Trừ phần khi khách đặt trên website, trả phần khi đơn huỷ / quá hạn thanh toán (D-88).
 * Mọi hàm ở đây phải được gọi BÊN TRONG giao dịch của thao tác đặt / huỷ đơn.
 */
class PortionRepository
{
    /**
     * Khoá các dòng món (id tăng dần) đến hết giao dịch và trả về tình trạng hiện tại của từng món.
     * Khoá mọi món của đơn - không chỉ món có giới hạn - để dòng món sắp ghi (kiểm tra khoá ngoại) không kẹt chéo
     * với một đơn khác đang cộng lượt bán cùng món.
     *
     * @param int[] $productIds
     * @return array<int, array{name: string, status: string, portion_left: ?int}> theo id món
     */
    public function lockProducts(array $productIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return [];
        }
        sort($ids);
        $rows = Database::run(
            'SELECT id, name, status, portion_left FROM products
              WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id FOR UPDATE',
            $ids
        )->fetchAll();

        $products = [];
        foreach ($rows as $row) {
            $products[(int) $row['id']] = [
                'name'         => (string) $row['name'],
                'status'       => (string) $row['status'],
                'portion_left' => $row['portion_left'] === null ? null : (int) $row['portion_left'],
            ];
        }
        return $products;
    }

    /**
     * Trừ $quantity phần của món bằng lệnh có điều kiện (TT-2.3b): chỉ trừ khi món đang bán và còn đủ phần.
     *
     * @return bool false nếu không còn đủ phần (không có dòng nào bị đổi)
     */
    public function take(int $productId, int $quantity): bool
    {
        return Database::run(
            "UPDATE products SET portion_left = portion_left - ?
              WHERE id = ? AND status = 'available' AND portion_left IS NOT NULL AND portion_left >= ?",
            [$quantity, $productId, $quantity]
        )->rowCount() === 1;
    }

    /**
     * Ghi số phần đang giữ vào các dòng món của đơn vừa tạo: dòng của món có giới hạn giữ đúng số lượng đã đặt.
     *
     * @param int[] $productIds các món có giới hạn số phần vừa bị trừ
     */
    public function markHeld(int $orderId, array $productIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return;
        }
        Database::run(
            'UPDATE order_items SET portion_held = quantity
              WHERE order_id = ? AND product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            array_merge([$orderId], $ids)
        );
    }

    /**
     * Trả lại số phần đơn đang giữ cho từng món rồi xoá dấu giữ, nên gọi lặp cũng chỉ trả một lần.
     * Món đã chuyển sang "không giới hạn" (portion_left NULL) hoặc đã bị xoá thì không cộng gì.
     *
     * @return int tổng số phần vừa trả
     */
    public function releaseOfOrder(int $orderId): int
    {
        $held = Database::run(
            'SELECT product_id, SUM(portion_held) AS held
               FROM order_items
              WHERE order_id = ? AND portion_held > 0 AND product_id IS NOT NULL
              GROUP BY product_id ORDER BY product_id',
            [$orderId]
        )->fetchAll();

        $total = 0;
        foreach ($held as $row) {
            Database::run(
                'UPDATE products SET portion_left = portion_left + ? WHERE id = ? AND portion_left IS NOT NULL',
                [(int) $row['held'], (int) $row['product_id']]
            );
            $total += (int) $row['held'];
        }
        Database::run('UPDATE order_items SET portion_held = 0 WHERE order_id = ? AND portion_held > 0', [$orderId]);
        return $total;
    }

    /** Ghi số phần còn bán của món do chủ tiệm nhập ở form sản phẩm (null: không giới hạn). */
    public function setPortionLeft(int $productId, ?int $portionLeft): void
    {
        Database::run('UPDATE products SET portion_left = ? WHERE id = ?', [$portionLeft, $productId]);
    }

    public function portionLeftOf(int $productId): ?int
    {
        $value = Database::run('SELECT portion_left FROM products WHERE id = ?', [$productId])->fetchColumn();
        return $value === false || $value === null ? null : (int) $value;
    }
}
