<?php
namespace App\Repositories\Order;

use App\Core\Database;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SalesChannel;

/**
 * Mọi câu lệnh SQL của đơn hàng: orders, order_items, order_status_history,
 * cùng các cập nhật kéo theo khi đơn hoàn tất (lượt bán, điểm, hạng thành viên).
 */
class OrderRepository
{
    /** Đơn kèm tên khu vực, mã giảm giá và tên / số điện thoại người giao của quán (trang đơn của khách hiện khi "Đang giao"). */
    private const SELECT = 'SELECT o.*, z.name AS zone_name, c.code AS coupon_code, sh.full_name AS shipper_name, sh.phone AS shipper_phone
                              FROM orders o
                              LEFT JOIN delivery_zones z ON z.id = o.zone_id
                              LEFT JOIN coupons c ON c.id = o.coupon_id
                              LEFT JOIN users sh ON sh.id = o.shipper_id';

    /**
     * Chạy $work trong một giao dịch: lỗi ở bất kỳ bước nào thì huỷ tất cả.
     * Nếu đang ở trong một giao dịch khác thì chạy chung giao dịch đó (không mở lồng).
     *
     * @return mixed giá trị $work trả về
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
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Giao dịch bị CSDL huỷ vì tranh chấp khoá (deadlock) hoặc chờ khoá quá lâu - chạy lại là được. */
    public function isLockConflict(\PDOException $e): bool
    {
        return in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true);
    }

    /**
     * Khoá dòng của người dùng đến hết giao dịch, để hai lần bấm "Đặt hàng" cùng lúc
     * phải chạy lần lượt (lần sau sẽ thấy giỏ đã trống).
     */
    public function lockUser(int $userId): void
    {
        Database::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    }

    /**
     * Khoá các dòng món theo id tăng dần đến hết giao dịch (đơn bán tại quầy ghi dòng món rồi cộng lượt bán trong cùng giao dịch).
     *
     * @param int[] $productIds
     */
    public function lockProducts(array $productIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids) {
            return;
        }
        sort($ids);
        Database::run(
            'SELECT id FROM products WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id FOR UPDATE',
            $ids
        );
    }

    public function channelIdByCode(string $code): ?int
    {
        $id = Database::run('SELECT id FROM sales_channels WHERE code = ?', [$code])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function channelByCode(string $code): ?SalesChannel
    {
        $row = Database::run('SELECT * FROM sales_channels WHERE code = ?', [$code])->fetch();
        return $row ? SalesChannel::fromRow($row) : null;
    }

    public function channelById(int $id): ?SalesChannel
    {
        $row = Database::run('SELECT * FROM sales_channels WHERE id = ?', [$id])->fetch();
        return $row ? SalesChannel::fromRow($row) : null;
    }

    /** Mã đơn trên sàn đã được ghi cho kênh này chưa (khoá duy nhất channel_id + external_code). */
    public function externalCodeExists(int $channelId, string $externalCode): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM orders WHERE channel_id = ? AND external_code = ? LIMIT 1',
            [$channelId, $externalCode]
        )->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Tạo đơn
    // ------------------------------------------------------------------

    /**
     * Thêm đơn mới. Trả về id, hoặc null nếu mã đơn đã tồn tại (nơi gọi sinh mã khác rồi thử lại).
     *
     * @param array $data các cột của bảng orders
     */
    public function insert(array $data): ?int
    {
        $columns = array_keys($data);
        try {
            Database::run(
                'INSERT INTO orders (' . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')',
                array_values($data)
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {     // trùng khoá duy nhất
                return null;
            }
            throw $e;
        }
        return (int) Database::pdo()->lastInsertId();
    }

    /**
     * @param string      $optionsText tên các lựa chọn lúc đặt (chỉ lựa chọn, không kèm ghi chú)
     * @param string      $choiceIds   id các lựa chọn, sắp tăng dần ("3,17") - để đặt lại đúng lựa chọn
     * @param string|null $note        ghi chú của khách cho món
     */
    public function insertItem(
        int $orderId, int $productId, string $productName, string $optionsText, int $unitPrice, int $quantity, int $lineTotal,
        string $choiceIds = '', ?string $note = null
    ): void {
        Database::run(
            'INSERT INTO order_items (order_id, product_id, product_name, options_text, choice_ids, note, unit_price, quantity, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$orderId, $productId, $productName, mb_substr($optionsText, 0, 255), $choiceIds, $note, $unitPrice, $quantity, $lineTotal]
        );
    }

    public function addHistory(int $orderId, string $status, ?int $changedBy, ?string $note, string $now): void
    {
        Database::run(
            'INSERT INTO order_status_history (order_id, status, changed_by, note, created_at) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $status, $changedBy, $note, $now]
        );
    }

    // ------------------------------------------------------------------
    // Đọc đơn
    // ------------------------------------------------------------------

    public function findById(int $id): ?Order
    {
        $row = Database::run(self::SELECT . ' WHERE o.id = ?', [$id])->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    public function findByCode(string $code): ?Order
    {
        $row = Database::run(self::SELECT . ' WHERE o.code = ?', [$code])->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    /** Đọc đơn và khoá dòng đến hết giao dịch, để hai thao tác đổi trạng thái không chồng lên nhau. */
    public function findByIdForUpdate(int $id): ?Order
    {
        $row = Database::run('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    /** @return OrderItem[] */
    public function itemsOf(int $orderId): array
    {
        $rows = Database::run(
            'SELECT i.*, p.slug AS product_slug, p.image_url
               FROM order_items i LEFT JOIN products p ON p.id = i.product_id
              WHERE i.order_id = ? ORDER BY i.id',
            [$orderId]
        )->fetchAll();
        return array_map([OrderItem::class, 'fromRow'], $rows);
    }

    /** @return array[] Lịch sử trạng thái theo thứ tự thời gian: status, note, created_at. */
    public function historyOf(int $orderId): array
    {
        return Database::run(
            'SELECT status, note, created_at FROM order_status_history WHERE order_id = ? ORDER BY id',
            [$orderId]
        )->fetchAll();
    }

    /** @return Order[] Đơn của một khách, mới nhất trước. */
    public function pageOfUser(int $userId, int $limit, int $offset): array
    {
        $rows = Database::run(
            self::SELECT . ' WHERE o.user_id = ? ORDER BY o.id DESC LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        )->fetchAll();
        return array_map([Order::class, 'fromRow'], $rows);
    }

    public function countOfUser(int $userId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$userId])->fetchColumn();
    }

    /**
     * Tóm tắt món của nhiều đơn để hiện trong danh sách.
     *
     * @param int[] $orderIds
     * @return array<int, array{names: string, quantity: int}> theo id đơn
     */
    public function itemSummaries(array $orderIds): array
    {
        if (!$orderIds) {
            return [];
        }
        $rows = Database::run(
            "SELECT order_id, GROUP_CONCAT(product_name ORDER BY id SEPARATOR ', ') AS names, SUM(quantity) AS quantity
               FROM order_items
              WHERE order_id IN (" . implode(',', array_fill(0, count($orderIds), '?')) . ')
              GROUP BY order_id',
            array_values($orderIds)
        )->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['order_id']] = ['names' => (string) $row['names'], 'quantity' => (int) $row['quantity']];
        }
        return $map;
    }

    // ------------------------------------------------------------------
    // Đổi trạng thái và các cập nhật kéo theo
    // ------------------------------------------------------------------

    public function updateStatus(int $orderId, string $status, ?string $cancelReason = null): void
    {
        Database::run(
            'UPDATE orders SET status = ?, cancel_reason = COALESCE(?, cancel_reason) WHERE id = ?',
            [$status, $cancelReason, $orderId]
        );
    }

    public function setPaymentStatus(int $orderId, string $paymentStatus): void
    {
        Database::run('UPDATE orders SET payment_status = ? WHERE id = ?', [$paymentStatus, $orderId]);
    }

    /** Ghi nhân viên xử lý đơn nếu đơn chưa có ai nhận (đơn bán tại quầy đã có sẵn người tạo). */
    public function setStaffIfEmpty(int $orderId, int $staffId): void
    {
        Database::run('UPDATE orders SET staff_id = ? WHERE id = ? AND staff_id IS NULL', [$staffId, $orderId]);
    }

    public function setPointsEarned(int $orderId, int $points): void
    {
        Database::run('UPDATE orders SET points_earned = ? WHERE id = ?', [$points, $orderId]);
    }

    /** Cộng số lượng đã bán của từng món trong đơn (món đã bị xoá thì bỏ qua). */
    public function increaseSoldCounts(int $orderId): void
    {
        Database::run(
            'UPDATE products p
               JOIN (SELECT product_id, SUM(quantity) AS sold
                       FROM order_items WHERE order_id = ? AND product_id IS NOT NULL
                      GROUP BY product_id) i ON i.product_id = p.id
                SET p.sold_count = p.sold_count + i.sold',
            [$orderId]
        );
    }

    /** Cộng chi tiêu và điểm cho khách khi đơn hoàn tất. */
    public function addSpendingAndPoints(int $userId, int $spent, int $points): void
    {
        Database::run(
            'UPDATE users SET total_spent = total_spent + ?, points = points + ? WHERE id = ?',
            [$spent, $points, $userId]
        );
    }

    public function addPointTransaction(int $userId, int $orderId, int $points, string $reason, string $now): void
    {
        Database::run(
            'INSERT INTO point_transactions (user_id, order_id, points, reason, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $orderId, $points, $reason, $now]
        );
    }

    /** Xếp khách vào hạng cao nhất có mức chi tiêu tối thiểu không vượt tổng chi tiêu của khách. */
    public function promoteToEarnedTier(int $userId): void
    {
        Database::run(
            'UPDATE users u
                SET u.tier_id = COALESCE(
                        (SELECT t.id FROM membership_tiers t
                          WHERE t.min_spent <= u.total_spent
                          ORDER BY t.min_spent DESC, t.id DESC LIMIT 1),
                        u.tier_id)
              WHERE u.id = ?',
            [$userId]
        );
    }

    // ------------------------------------------------------------------
    // Giao hàng: giao xong, giao lại, bom hàng (UC-2.18, UC-2.19)
    // ------------------------------------------------------------------

    public function setDeliveredAt(int $orderId, string $now): void
    {
        Database::run('UPDATE orders SET delivered_at = ? WHERE id = ?', [$now, $orderId]);
    }

    /** Mức giảm phí giao tối đa của mã freeship đang áp cho đơn; 0 nếu đơn không dùng mã giảm phí giao. */
    public function freeShippingValueOfOrder(int $orderId): int
    {
        return (int) Database::run(
            "SELECT c.value FROM orders o JOIN coupons c ON c.id = o.coupon_id AND c.type = 'free_shipping'
              WHERE o.id = ? AND o.shipping_discount > 0",
            [$orderId]
        )->fetchColumn();
    }

    /** Ghi địa chỉ giao mới của đơn kèm phí giao, phần giảm phí giao và tổng tiền đã tính lại. */
    public function updateDeliveryAddress(int $orderId, string $address, ?int $zoneId, int $shippingFee, int $shippingDiscount, int $total): void
    {
        Database::run(
            'UPDATE orders SET address = ?, zone_id = ?, shipping_fee = ?, shipping_discount = ?, total = ? WHERE id = ?',
            [$address, $zoneId, $shippingFee, $shippingDiscount, $total, $orderId]
        );
    }

    /** Ghi "phí giao phát sinh tiệm chịu" của đơn (đơn đã thanh toán giao lại sang khu vực phí cao hơn, UC-2.19). */
    public function setExtraShippingCost(int $orderId, int $amount): void
    {
        Database::run('UPDATE orders SET extra_shipping_cost = ? WHERE id = ?', [$amount, $orderId]);
    }

    /**
     * Đơn giao thất bại về "Đang chuẩn bị" để phân công lại: tăng số lần giao lại, bỏ người giao (kể cả thông tin tài xế ngoài
     * của lần giao trước; phí thuê đã ghi thì giữ) và lý do thất bại cũ.
     */
    public function startRedelivery(int $orderId): void
    {
        Database::run(
            "UPDATE orders
                SET status = 'preparing', redelivery_count = redelivery_count + 1,
                    shipper_id = NULL, external_driver = 0, external_carrier = NULL, external_driver_name = NULL,
                    external_driver_phone = NULL, failure_reason = NULL, failure_note = NULL
              WHERE id = ?",
            [$orderId]
        );
    }

    /**
     * Ghi 1 lần bom hàng của đơn vào tài khoản khách kèm lý do (D-74). Mỗi đơn chỉ ghi được một lần
     * (khoá duy nhất customer_no_shows.order_id).
     *
     * @return bool false nếu đơn này đã được ghi bom hàng trước đó
     */
    public function recordNoShow(int $userId, int $orderId, string $reason, ?int $recordedBy, string $now): bool
    {
        $inserted = Database::run(
            'INSERT IGNORE INTO customer_no_shows (user_id, order_id, reason, recorded_by, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $orderId, mb_substr($reason, 0, 255), $recordedBy, $now]
        )->rowCount() === 1;
        if ($inserted) {
            Database::run('UPDATE users SET no_show_count = no_show_count + 1 WHERE id = ?', [$userId]);
        }
        return $inserted;
    }

    /** Đơn này đã được ghi bom hàng chưa. */
    public function hasNoShow(int $orderId): bool
    {
        return (bool) Database::run('SELECT 1 FROM customer_no_shows WHERE order_id = ?', [$orderId])->fetchColumn();
    }

    /** Số lần bom hàng đã ghi vào tài khoản khách (D-25: từ 2 lần trở lên thì lần sau phải trả trước). */
    public function noShowCountOf(int $userId): int
    {
        return (int) Database::run('SELECT no_show_count FROM users WHERE id = ?', [$userId])->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Đơn gần đây cho thông báo "vừa có người đặt" (không có dữ liệu cá nhân)
    // ------------------------------------------------------------------

    /**
     * Các đơn thật đã được tiệm xác nhận (hoặc đã hoàn tất) đặt từ $since, mới nhất trước, của kênh website và tại quầy
     * (đơn sàn bỏ qua). Chỉ lấy những cột không định danh được khách: thời điểm, cách nhận, tên khu vực, tên món đầu tiên.
     *
     * @return array[] created_at, fulfillment, channel_code, zone_name, product_name
     */
    public function recentPublic(string $since, int $limit): array
    {
        return Database::run(
            "SELECT o.created_at, o.fulfillment, c.code AS channel_code, z.name AS zone_name,
                    (SELECT i.product_name FROM order_items i WHERE i.order_id = o.id ORDER BY i.id LIMIT 1) AS product_name
               FROM orders o
               JOIN sales_channels c ON c.id = o.channel_id AND c.type = 'own'
               LEFT JOIN delivery_zones z ON z.id = o.zone_id
              WHERE o.created_at >= ? AND o.status IN ('confirmed', 'preparing', 'shipping', 'completed')
              ORDER BY o.created_at DESC, o.id DESC
              LIMIT ?",
            [$since, $limit]
        )->fetchAll();
    }
}
