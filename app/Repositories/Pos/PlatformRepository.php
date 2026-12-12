<?php
namespace App\Repositories\Pos;

use App\Core\Database;
use App\Models\SalesChannel;
use App\Repositories\System\AdminRepository;

/**
 * SQL của phần nhận đơn từ sàn tự động (UC-3.3): kết nối của từng sàn (channel_connections), bảng ghép mã món
 * (channel_product_maps), các cột riêng của đơn nhận qua API và sổ trao đổi với sàn (platform_order_events).
 */
class PlatformRepository extends AdminRepository
{
    // ------------------------------------------------------------------
    // Kênh sàn và kết nối
    // ------------------------------------------------------------------

    /** Kênh sàn theo mã (đoạn cuối của địa chỉ nhận đơn); null nếu không có hoặc không phải sàn. */
    public function platformChannelByCode(string $code): ?SalesChannel
    {
        $row = Database::run("SELECT * FROM sales_channels WHERE code = ? AND type = 'platform'", [$code])->fetch();
        return $row ? SalesChannel::fromRow($row) : null;
    }

    public function platformChannelById(int $id): ?SalesChannel
    {
        $row = Database::run("SELECT * FROM sales_channels WHERE id = ? AND type = 'platform'", [$id])->fetch();
        return $row ? SalesChannel::fromRow($row) : null;
    }

    /** @return SalesChannel[] mọi kênh sàn, kể cả sàn đang tắt */
    public function platformChannels(): array
    {
        $rows = Database::run("SELECT * FROM sales_channels WHERE type = 'platform' ORDER BY id")->fetchAll();
        return array_map([SalesChannel::class, 'fromRow'], $rows);
    }

    /** @return array|null channel_id, connector, secret, is_enabled, last_event_at, updated_at, updated_by_name */
    public function connectionOf(int $channelId): ?array
    {
        $row = Database::run(
            'SELECT c.*, u.full_name AS updated_by_name
               FROM channel_connections c LEFT JOIN users u ON u.id = c.updated_by
              WHERE c.channel_id = ?',
            [$channelId]
        )->fetch();
        return $row ? $this->castConnection($row) : null;
    }

    /** @return array<int, array> id kênh => kết nối (xem connectionOf) */
    public function connections(): array
    {
        $rows = Database::run(
            'SELECT c.*, u.full_name AS updated_by_name
               FROM channel_connections c LEFT JOIN users u ON u.id = c.updated_by'
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['channel_id']] = $this->castConnection($row);
        }
        return $map;
    }

    /** @return int[] id các sàn đang kết nối API (kết nối đang bật) */
    public function connectedChannelIds(): array
    {
        return array_map('intval', Database::run('SELECT channel_id FROM channel_connections WHERE is_enabled = 1')->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function saveConnection(int $channelId, string $connector, string $secret, bool $enabled, ?int $userId, string $now): void
    {
        Database::run(
            'INSERT INTO channel_connections (channel_id, connector, secret, is_enabled, updated_by, updated_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE connector = VALUES(connector), secret = VALUES(secret), is_enabled = VALUES(is_enabled),
                    updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)',
            [$channelId, $connector, $secret, $enabled ? 1 : 0, $userId, $now]
        );
    }

    public function touchConnection(int $channelId, string $now): void
    {
        Database::run('UPDATE channel_connections SET last_event_at = ? WHERE channel_id = ?', [$now, $channelId]);
    }

    private function castConnection(array $row): array
    {
        return [
            'channel_id'      => (int) $row['channel_id'],
            'connector'       => $row['connector'],
            'secret'          => $row['secret'],
            'is_enabled'      => (bool) $row['is_enabled'],
            'last_event_at'   => $row['last_event_at'],
            'updated_at'      => $row['updated_at'],
            'updated_by_name' => $row['updated_by_name'] ?? null,
        ];
    }

    // ------------------------------------------------------------------
    // Bảng ghép mã món của sàn với món của tiệm
    // ------------------------------------------------------------------

    /**
     * Món của tiệm ứng với các mã món trên sàn.
     *
     * @param string[] $codes
     * @return array<string, array{product_id: int, product_name: string}> chỉ gồm các mã ĐÃ ghép với món còn tồn tại
     */
    public function mappedProducts(int $channelId, array $codes): array
    {
        $codes = array_values(array_unique($codes));
        if (!$codes) {
            return [];
        }
        $rows = Database::run(
            'SELECT m.external_code, p.id AS product_id, p.name AS product_name
               FROM channel_product_maps m JOIN products p ON p.id = m.product_id
              WHERE m.channel_id = ? AND m.external_code IN (' . $this->placeholders($codes) . ')',
            array_merge([$channelId], $codes)
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['external_code']] = ['product_id' => (int) $row['product_id'], 'product_name' => $row['product_name']];
        }
        return $map;
    }

    /** Ghi nhớ một mã món sàn vừa gửi mà chưa ai ghép (đã có dòng thì chỉ bổ sung tên nếu đang trống). */
    public function rememberCode(int $channelId, string $code, string $name, string $now): void
    {
        Database::run(
            'INSERT INTO channel_product_maps (channel_id, external_code, external_name, product_id, updated_at)
             VALUES (?, ?, ?, NULL, ?)
             ON DUPLICATE KEY UPDATE external_name = COALESCE(external_name, VALUES(external_name))',
            [$channelId, $code, $name, $now]
        );
    }

    /** Ghép (hoặc đổi) món của tiệm cho một mã món trên sàn. $name null: giữ tên món trên sàn đang lưu. */
    public function saveMap(int $channelId, string $code, ?string $name, ?int $productId, ?int $userId, string $now): void
    {
        Database::run(
            'INSERT INTO channel_product_maps (channel_id, external_code, external_name, product_id, updated_by, updated_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE external_name = COALESCE(VALUES(external_name), external_name), product_id = VALUES(product_id),
                    updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)',
            [$channelId, $code, $name, $productId, $userId, $now]
        );
    }

    /** @return array|null id, channel_id, external_code, external_name, product_id */
    public function findMap(int $id): ?array
    {
        $row = Database::run('SELECT * FROM channel_product_maps WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    public function deleteMap(int $id): void
    {
        Database::run('DELETE FROM channel_product_maps WHERE id = ?', [$id]);
    }

    /**
     * Mọi dòng ghép, mã chưa ghép lên trước.
     *
     * @return array[] id, channel_id, channel_name, external_code, external_name, product_id, product_name, updated_at, updated_by_name
     */
    public function maps(): array
    {
        return Database::run(
            'SELECT m.id, m.channel_id, ch.name AS channel_name, m.external_code, m.external_name, m.product_id,
                    p.name AS product_name, m.updated_at, u.full_name AS updated_by_name
               FROM channel_product_maps m
               JOIN sales_channels ch ON ch.id = m.channel_id
               LEFT JOIN products p ON p.id = m.product_id
               LEFT JOIN users u ON u.id = m.updated_by
              ORDER BY (m.product_id IS NOT NULL), ch.id, m.external_code'
        )->fetchAll();
    }

    /** Số mã món sàn đã gửi về mà chưa ghép (cho huy hiệu ở menu). */
    public function unmappedCodeCount(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM channel_product_maps WHERE product_id IS NULL')->fetchColumn();
    }

    /** @return array[] id, name: món của tiệm để chọn khi ghép (không gồm món đã ẩn) */
    public function productsForMapping(): array
    {
        return Database::run("SELECT id, name FROM products WHERE status <> 'hidden' ORDER BY TRIM(name), id")->fetchAll();
    }

    /**
     * Vài món đang bán của tiệm để sàn giả lập dựng đơn mẫu (D-06): giá theo giá riêng của kênh nếu có,
     * mã món trên sàn theo bảng ghép (null: món chưa có mã trên sàn này).
     *
     * @return array[] id, name, price, external_code
     */
    public function sampleProducts(int $channelId, int $limit): array
    {
        return Database::run(
            "SELECT p.id, p.name, COALESCE(cp.price, p.price) AS price,
                    (SELECT m.external_code FROM channel_product_maps m
                      WHERE m.channel_id = ? AND m.product_id = p.id ORDER BY m.id LIMIT 1) AS external_code
               FROM products p
               LEFT JOIN product_channel_prices cp ON cp.product_id = p.id AND cp.channel_id = ?
              WHERE p.status = 'available'
              ORDER BY RAND() LIMIT ?",
            [$channelId, $channelId, $limit]
        )->fetchAll();
    }

    public function productName(int $productId): ?string
    {
        $name = Database::run("SELECT name FROM products WHERE id = ? AND status <> 'hidden'", [$productId])->fetchColumn();
        return $name === false ? null : (string) $name;
    }

    // ------------------------------------------------------------------
    // Đơn nhận qua API
    // ------------------------------------------------------------------

    /**
     * Id của đơn theo kênh + mã đơn sàn (TT-3.3 bước 6); null nếu chưa có.
     * $current = true: đọc bản mới nhất đã commit (khoá đọc), dùng sau khi INSERT báo trùng khoá để thấy đơn một request khác vừa tạo.
     */
    public function orderIdByExternal(int $channelId, string $externalCode, bool $current = false): ?int
    {
        $id = Database::run(
            'SELECT id FROM orders WHERE channel_id = ? AND external_code = ? LIMIT 1' . ($current ? ' LOCK IN SHARE MODE' : ''),
            [$channelId, $externalCode]
        )->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Thêm một dòng món của đơn sàn; $productId null: món sàn chưa ghép với món của tiệm. */
    public function insertItem(int $orderId, ?int $productId, string $externalCode, string $name, int $unitPrice, int $quantity, ?string $note): void
    {
        Database::run(
            'INSERT INTO order_items (order_id, product_id, external_item_code, product_name, options_text, choice_ids, note, unit_price, quantity, line_total)
             VALUES (?, ?, ?, ?, \'\', \'\', ?, ?, ?, ?)',
            [$orderId, $productId, $externalCode, $name, $note, $unitPrice, $quantity, $unitPrice * $quantity]
        );
    }

    /** @return array|null id, order_id, product_id, external_item_code, product_name */
    public function findItem(int $orderId, int $itemId): ?array
    {
        $row = Database::run(
            'SELECT id, order_id, product_id, external_item_code, product_name FROM order_items WHERE id = ? AND order_id = ?',
            [$itemId, $orderId]
        )->fetch();
        return $row ?: null;
    }

    /** Kiểm tra dòng món thực tế, không dựa vào cờ đếm trên đơn khi chốt xuất kho. */
    public function hasUnmappedItems(int $orderId): bool
    {
        return (bool) Database::run(
            'SELECT EXISTS (SELECT 1 FROM order_items WHERE order_id = ? AND product_id IS NULL)',
            [$orderId]
        )->fetchColumn();
    }

    /**
     * Gắn món của tiệm cho mọi dòng món CHƯA ghép mang mã $code trong các đơn sàn CHƯA kết thúc của kênh
     * (đơn đã hoàn tất thì kho đã chốt, đơn đã huỷ thì không cần), rồi tính lại cờ cảnh báo của các đơn đó.
     *
     * @return int[] id các đơn vừa được cập nhật
     */
    public function attachProductToOpenItems(int $channelId, string $code, int $productId): array
    {
        $orderIds = array_map('intval', Database::run(
            "SELECT DISTINCT o.id
               FROM orders o JOIN order_items i ON i.order_id = o.id
              WHERE o.channel_id = ? AND o.via_api = 1 AND o.status NOT IN ('completed', 'cancelled')
                AND i.external_item_code = ? AND i.product_id IS NULL
              ORDER BY o.id",
            [$channelId, $code]
        )->fetchAll(\PDO::FETCH_COLUMN));

        foreach ($orderIds as $orderId) {
            Database::run(
                'UPDATE order_items SET product_id = ? WHERE order_id = ? AND external_item_code = ? AND product_id IS NULL',
                [$productId, $orderId, $code]
            );
            $this->recountUnmapped($orderId);
        }
        return $orderIds;
    }

    /** Tính lại số dòng món sàn chưa ghép của đơn (cờ cảnh báo unmapped_count). */
    public function recountUnmapped(int $orderId): void
    {
        Database::run(
            'UPDATE orders o
                SET o.unmapped_count = (SELECT COUNT(*) FROM order_items i
                                         WHERE i.order_id = o.id AND i.external_item_code IS NOT NULL AND i.product_id IS NULL)
              WHERE o.id = ?',
            [$orderId]
        );
    }

    public function markReady(int $orderId, string $now): void
    {
        Database::run('UPDATE orders SET platform_ready_at = ? WHERE id = ? AND platform_ready_at IS NULL', [$now, $orderId]);
    }

    public function markLateCancel(int $orderId, string $now): void
    {
        Database::run('UPDATE orders SET platform_late_cancel_at = COALESCE(platform_late_cancel_at, ?) WHERE id = ?', [$now, $orderId]);
    }

    /** Đơn sàn nhận qua API đã hoàn tất: khách trả tiền qua sàn nên ghi "Đã thanh toán". */
    public function markPaidIfChannelOrder(int $orderId): void
    {
        Database::run(
            "UPDATE orders SET payment_status = 'paid'
              WHERE id = ? AND via_api = 1 AND payment_method = 'channel' AND payment_status = 'unpaid' AND status = 'completed'",
            [$orderId]
        );
    }

    /** @return array|null id, code, external_code, channel_id, status, via_api: các cột cần khi báo trạng thái về sàn */
    public function orderBrief(int $orderId): ?array
    {
        $row = Database::run('SELECT id, code, external_code, channel_id, status, via_api FROM orders WHERE id = ?', [$orderId])->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'            => (int) $row['id'],
            'code'          => $row['code'],
            'external_code' => $row['external_code'],
            'channel_id'    => (int) $row['channel_id'],
            'status'        => $row['status'],
            'via_api'       => (bool) $row['via_api'],
        ];
    }

    // ------------------------------------------------------------------
    // Sổ trao đổi với sàn
    // ------------------------------------------------------------------

    public function addEvent(int $orderId, int $channelId, string $direction, string $type, bool $delivered, ?string $note, string $now): void
    {
        Database::run(
            'INSERT INTO platform_order_events (order_id, channel_id, direction, type, delivered, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$orderId, $channelId, $direction, $type, $delivered ? 1 : 0, $note === null ? null : mb_substr($note, 0, 255), $now]
        );
    }

    public function hasEvent(int $orderId, string $direction, string $type): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM platform_order_events WHERE order_id = ? AND direction = ? AND type = ? LIMIT 1',
            [$orderId, $direction, $type]
        )->fetchColumn();
    }

    /** @return array[] direction, type, delivered, note, created_at: mọi trao đổi với sàn của một đơn, cũ trước */
    public function eventsOfOrder(int $orderId): array
    {
        return Database::run(
            'SELECT direction, type, delivered, note, created_at FROM platform_order_events WHERE order_id = ? ORDER BY id',
            [$orderId]
        )->fetchAll();
    }

    /**
     * Trao đổi gần đây của một sàn kèm mã đơn, mới nhất trước (mục "Sàn giả lập" ở trang Kết nối sàn).
     *
     * @return array[] id, order_id, order_code, external_code, order_status, direction, type, delivered, note, created_at
     */
    public function recentEvents(int $channelId, int $limit): array
    {
        return Database::run(
            'SELECT e.id, e.order_id, o.code AS order_code, o.external_code, o.status AS order_status,
                    e.direction, e.type, e.delivered, e.note, e.created_at
               FROM platform_order_events e JOIN orders o ON o.id = e.order_id
              WHERE e.channel_id = ?
              ORDER BY e.id DESC LIMIT ?',
            [$channelId, $limit]
        )->fetchAll();
    }

    /**
     * Các đơn nhận qua API của một sàn còn huỷ được (chưa hoàn tất, chưa huỷ), để sàn giả lập chọn khi báo huỷ.
     *
     * @return array[] id, code, external_code, status
     */
    public function openApiOrders(int $channelId, int $limit): array
    {
        return Database::run(
            "SELECT id, code, external_code, status FROM orders
              WHERE channel_id = ? AND via_api = 1 AND status NOT IN ('completed', 'cancelled')
              ORDER BY id DESC LIMIT ?",
            [$channelId, $limit]
        )->fetchAll();
    }
}
