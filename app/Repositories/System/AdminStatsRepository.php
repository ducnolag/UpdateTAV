<?php
namespace App\Repositories\System;

use App\Core\Database;
use App\Models\SalesChannel;

/**
 * SQL của màn hình Thống kê. Mọi con số tính trực tiếp từ đơn hàng và tổng kết sàn.
 *
 * Quy tắc chống đếm trùng cho các sàn: mỗi (sàn, ngày) chỉ lấy MỘT nguồn - tổng kết ngày do chủ tiệm nhập
 * nếu có, còn không mới cộng các đơn sàn được nhân viên ghi chi tiết của ngày đó.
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
     *  - Kênh của tiệm (web, tại quầy): đơn đã hoàn tất.
     *  - Sàn: tổng kết ngày; ngày nào chưa có tổng kết thì lấy các đơn sàn hoàn tất được ghi chi tiết.
     *
     * @return array[] day ('Y-m-d'), channel_id, orders, revenue, fee, source ('orders' | 'summary')
     */
    public function dailyByChannel(string $from, string $to): array
    {
        return Database::run(
            "SELECT DATE(o.created_at) AS day, o.channel_id, COUNT(*) AS orders,
                    SUM(o.total) AS revenue, SUM(o.channel_fee) AS fee, 'orders' AS source
               FROM orders o JOIN sales_channels c ON c.id = o.channel_id
              WHERE o.status = 'completed'
                AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
                AND (c.type = 'own' OR NOT EXISTS (
                        SELECT 1 FROM channel_daily_summaries s
                         WHERE s.channel_id = o.channel_id AND s.summary_date = DATE(o.created_at)))
              GROUP BY DATE(o.created_at), o.channel_id
             UNION ALL
             SELECT s.summary_date, s.channel_id, s.order_count, s.gross_revenue, s.channel_fee, 'summary'
               FROM channel_daily_summaries s JOIN sales_channels c ON c.id = s.channel_id
              WHERE c.type = 'platform' AND s.summary_date BETWEEN ? AND ?
              ORDER BY day, channel_id",
            [$from . ' 00:00:00', $to, $from, $to]
        )->fetchAll();
    }

    /**
     * Món bán chạy trong các đơn hoàn tất được ghi chi tiết (tổng kết sàn không có danh sách món).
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
              WHERE o.status = 'completed'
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
              WHERE o.status = 'completed' AND c.type = 'own'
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
}
