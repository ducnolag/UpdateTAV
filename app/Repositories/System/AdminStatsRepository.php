<?php
namespace App\Repositories\System;

use App\Core\Database;
use App\Models\SalesChannel;

/**
 * SQL của màn hình Thống kê. Doanh thu chỉ lấy từ đơn hoàn tất đã thanh toán.
 */
class AdminStatsRepository extends AdminRepository
{
    /** Cột sắp xếp được phép cho bảng món bán chạy. */
    private const TOP_ORDERS = [
        'quantity' => 'quantity DESC, revenue DESC',
        'revenue'  => 'revenue DESC, quantity DESC',
    ];

    /** @return SalesChannel[] */
    public function channels(): array
    {
        $rows = Database::run('SELECT * FROM sales_channels ORDER BY id')->fetchAll();
        return array_map([SalesChannel::class, 'fromRow'], $rows);
    }

    /**
     * Số đơn, doanh thu và phí sàn theo ngày và kênh trong khoảng [from, to] (ngày tính theo lúc đặt đơn).
     * Kênh của tiệm lấy từ đơn hoàn tất đã thanh toán. Kênh sàn ưu tiên tổng kết ngày; chỉ khi chưa có tổng kết
     * mới lấy đơn chi tiết hoàn tất đã thanh toán, tránh cộng trùng hai nguồn.
     * @return array[] day ('Y-m-d'), channel_id, orders, revenue, fee, source ('orders' | 'summary')
     */
    public function dailyByChannel(string $from, string $to): array
    {
        return Database::run(
            "SELECT DATE(o.created_at) AS day, o.channel_id, COUNT(*) AS orders,
                    SUM(o.total) AS revenue, SUM(o.channel_fee) AS fee, 'orders' AS source
               FROM orders o JOIN sales_channels c ON c.id = o.channel_id
              WHERE o.status = 'completed' AND o.payment_status <> 'unpaid'
                AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
                AND (c.type = 'own' OR NOT EXISTS (
                        SELECT 1 FROM channel_daily_summaries s
                         WHERE s.channel_id = o.channel_id AND s.summary_date = DATE(o.created_at)))
              GROUP BY DATE(o.created_at), o.channel_id
             UNION ALL
             SELECT s.summary_date, s.channel_id, s.order_count, s.gross_revenue,
                    s.channel_fee + s.other_deduction, 'summary'
               FROM channel_daily_summaries s JOIN sales_channels c ON c.id = s.channel_id
              WHERE c.type = 'platform' AND s.summary_date BETWEEN ? AND ?
              ORDER BY day, channel_id",
            [$from . ' 00:00:00', $to, $from, $to]
        )->fetchAll();
    }

    /**
     * Tổng số đơn hoàn tất đã thanh toán và doanh thu theo ngày trong khoảng [from, to].
     *
     * @return array[] day ('Y-m-d'), orders, revenue
     */
    public function completedTotalsByDay(string $from, string $to): array
    {
        return Database::run(
            "SELECT DATE(created_at) AS day, COUNT(*) AS orders, SUM(total) AS revenue
               FROM orders
              WHERE status = 'completed' AND payment_status <> 'unpaid'
                AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY DATE(created_at)
              ORDER BY day",
            [$from . ' 00:00:00', $to]
        )->fetchAll();
    }

    /**
     * Món bán chạy trong các đơn hoàn tất đã thanh toán có ghi chi tiết món.
     *
     * @param string $by 'quantity' hoặc 'revenue'
     * @return array[] name, quantity, revenue
     */
    public function topProducts(string $from, string $to, string $by, int $limit): array
    {
        $orderBy = self::TOP_ORDERS[$by] ?? self::TOP_ORDERS['quantity'];
        return Database::run(
            "SELECT i.product_name AS name, SUM(i.quantity) AS quantity, SUM(i.line_total) AS revenue
               FROM order_items i JOIN orders o ON o.id = i.order_id
              WHERE o.status = 'completed' AND o.payment_status <> 'unpaid'
                AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY COALESCE(i.product_id, 0), i.product_name
              ORDER BY $orderBy, name
              LIMIT ?",
            [$from . ' 00:00:00', $to, $limit]
        )->fetchAll();
    }

    /**
     * Doanh thu các đơn hoàn tất của kênh của tiệm theo phương thức thanh toán.
     *
     * @return array[] payment_method, orders, revenue
     */
    public function ownPaymentSplit(string $from, string $to): array
    {
        return Database::run(
            "SELECT o.payment_method, COUNT(*) AS orders, SUM(o.total) AS revenue
               FROM orders o JOIN sales_channels c ON c.id = o.channel_id
              WHERE o.status = 'completed' AND o.payment_status <> 'unpaid' AND c.type = 'own'
                AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY o.payment_method
              ORDER BY revenue DESC",
            [$from . ' 00:00:00', $to]
        )->fetchAll();
    }

    /**
     * Số đơn được ghi trong hệ thống theo trạng thái (để tính tỉ lệ huỷ).
     *
     * @return array<string, int> trạng thái => số đơn
     */
    public function statusCounts(string $from, string $to): array
    {
        $rows = Database::run(
            'SELECT status, COUNT(*) FROM orders
              WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY status',
            [$from . ' 00:00:00', $to]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    // ------------------------------------------------------------------
    // Giá vốn món lúc bán và khoản đã hoàn (UC-7.5, D-69, D-89)
    // ------------------------------------------------------------------

    /**
     * Giá vốn của các đơn hoàn tất được ghi chi tiết = số lượng bán x giá vốn món lúc bán (order_items.unit_cost).
     * Dòng chưa có giá vốn lúc bán (món khi ấy chưa có định mức) thì tạm tính theo định mức và giá vốn bình quân
     * hiện tại; món đến nay vẫn chưa khai báo định mức thì không tính được và được đếm vào "missing".
     *
     * @return array{cogs: int, lines: int, missing: int} missing: số món khác nhau chưa tính được giá vốn
     */
    public function costOfCompleted(string $from, string $to): array
    {
        $row = Database::run(
            "SELECT COALESCE(SUM(i.quantity * COALESCE(i.unit_cost, rc.cost)), 0) AS cogs,
                    COUNT(*) AS line_count,
                    COUNT(DISTINCT CASE WHEN i.unit_cost IS NULL AND rc.cost IS NULL
                                        THEN COALESCE(CONCAT('#', i.product_id), i.product_name) END) AS missing
               FROM order_items i
               JOIN orders o ON o.id = i.order_id
               LEFT JOIN (SELECT pi.product_id, ROUND(SUM(pi.quantity * g.avg_cost)) AS cost
                            FROM product_ingredients pi JOIN ingredients g ON g.id = pi.ingredient_id
                           GROUP BY pi.product_id) rc ON rc.product_id = i.product_id
              WHERE o.status = 'completed' AND o.payment_status <> 'unpaid'
                AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)",
            [$from . ' 00:00:00', $to]
        )->fetch();

        return ['cogs' => (int) $row['cogs'], 'lines' => (int) $row['line_count'], 'missing' => (int) $row['missing']];
    }

    /**
     * Ghi giá vốn món lúc bán cho các dòng của một đơn còn trống giá vốn: giá vốn một phần = tổng (định mức x giá vốn
     * bình quân của nguyên liệu) tại thời điểm gọi. Món chưa có định mức thì giữ NULL.
     */
    public function snapshotItemCosts(int $orderId): void
    {
        Database::run(
            'UPDATE order_items i
               JOIN (SELECT pi.product_id, ROUND(SUM(pi.quantity * g.avg_cost)) AS cost
                       FROM product_ingredients pi JOIN ingredients g ON g.id = pi.ingredient_id
                      GROUP BY pi.product_id) rc ON rc.product_id = i.product_id
                SET i.unit_cost = rc.cost
              WHERE i.order_id = ? AND i.unit_cost IS NULL',
            [$orderId]
        );
    }

    /**
     * Khoản ĐÃ hoàn cho khách của chính nhóm đơn hoàn tất đặt trong khoảng ngày (D-89). Không gồm khoản đang chờ hoàn
     * và khoản hoàn của đơn huỷ.
     *
     * Điểm nối với sổ hoàn tiền của cụm thanh toán: bảng `refunds` có các cột order_id, amount, status
     * (dòng đã chuyển tiền cho khách có status = 'refunded'). Bảng chưa có thì trả 0.
     */
    public function refundedOfCompleted(string $from, string $to): int
    {
        if (!$this->hasRefundLedger()) {
            return 0;
        }
        return (int) Database::run(
            "SELECT COALESCE(SUM(r.amount), 0)
               FROM refunds r JOIN orders o ON o.id = r.order_id
              WHERE r.status = 'refunded' AND o.status = 'completed' AND o.payment_status <> 'unpaid'
                AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)",
            [$from . ' 00:00:00', $to]
        )->fetchColumn();
    }

    /** Đã có sổ hoàn tiền (bảng refunds đủ 3 cột order_id, amount, status) hay chưa. */
    public function hasRefundLedger(): bool
    {
        $columns = (int) Database::run(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'refunds' AND COLUMN_NAME IN ('order_id', 'amount', 'status')"
        )->fetchColumn();
        return $columns === 3;
    }

    /**
     * Số đơn đặt HÔM NAY theo kênh bán, mọi trạng thái (ô "số đơn theo kênh" ở trang Tổng quan, UC-7.11).
     *
     * @return array<int, int> id kênh => số đơn
     */
    public function todayOrdersByChannel(): array
    {
        $rows = Database::run(
            'SELECT channel_id, COUNT(*) FROM orders
              WHERE created_at >= CURDATE() AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
              GROUP BY channel_id'
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }
}
