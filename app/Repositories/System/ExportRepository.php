<?php
namespace App\Repositories\System;

use App\Core\Database;

/**
 * SQL chỉ đọc cho việc xuất CSV (UC-7.10). Không câu lệnh nào lấy mật khẩu, mã xác thực hay khoá API (D-69).
 */
class ExportRepository extends AdminRepository
{
    /** Chặn trên số dòng một lần xuất, để một file không làm cạn bộ nhớ máy chủ. */
    public const MAX_ROWS = 50000;

    /** Thứ tự sắp xếp của màn hình Sản phẩm (cùng khoá với AdminProductService::SORTS). */
    private const PRODUCT_SORTS = [
        'moi-nhat' => 'p.id DESC',
        'ten'      => 'p.name, p.id',
        'gia-tang' => 'p.price, p.id',
        'gia-giam' => 'p.price DESC, p.id',
        'ban-chay' => 'p.sold_count DESC, p.id',
    ];

    /**
     * Đơn hàng theo bộ lọc của màn hình Đơn hàng, đơn cũ trước.
     *
     * @param array $filter status, channel_id, payment_method, payment_status, from ('Y-m-d'), to ('Y-m-d'), keyword,
     *                      awaiting (bool: chỉ đơn khách đã báo chuyển khoản, chờ kiểm tra tiền)
     * @return array[]
     */
    public function orders(array $filter): array
    {
        $where  = ['o.created_at >= ?', 'o.created_at < DATE_ADD(?, INTERVAL 1 DAY)'];
        $params = [$filter['from'] . ' 00:00:00', $filter['to']];
        foreach (['status' => 'o.status', 'channel_id' => 'o.channel_id', 'payment_method' => 'o.payment_method', 'payment_status' => 'o.payment_status'] as $key => $column) {
            if (!empty($filter[$key])) {
                $where[]  = $column . ' = ?';
                $params[] = $filter[$key];
            }
        }
        if (!empty($filter['awaiting'])) {
            $where[] = "(o.status = 'pending' AND EXISTS (
                            SELECT 1 FROM payments p
                             WHERE p.id = (SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id)
                               AND p.status = 'pending' AND p.customer_notified_at IS NOT NULL))";
        }
        $keyword = (string) ($filter['keyword'] ?? '');
        if ($keyword !== '') {
            $where[] = '(o.code LIKE ? OR o.phone LIKE ? OR o.receiver_name LIKE ? OR o.external_code LIKE ?)';
            $like    = $this->likePattern($keyword);
            array_push($params, $like, $like, $like, $like);
        }

        return Database::run(
            'SELECT o.code, o.external_code, o.created_at, o.fulfillment, o.receiver_name, o.phone, o.address, o.note,
                    o.subtotal, o.promotion_discount, o.coupon_discount, o.shipping_fee, o.shipping_discount, o.channel_fee, o.total,
                    o.payment_method, o.payment_status, o.status, o.cancel_reason,
                    ch.name AS channel_name, z.name AS zone_name,
                    (SELECT GROUP_CONCAT(CONCAT(i.quantity, " x ", i.product_name) ORDER BY i.id SEPARATOR "; ")
                       FROM order_items i WHERE i.order_id = o.id) AS items
               FROM orders o
               JOIN sales_channels ch ON ch.id = o.channel_id
               LEFT JOIN delivery_zones z ON z.id = o.zone_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY o.id
              LIMIT ' . self::MAX_ROWS,
            $params
        )->fetchAll();
    }

    /**
     * Sản phẩm theo bộ lọc của màn hình Sản phẩm.
     *
     * @return array[]
     */
    public function products(?int $categoryId, ?string $status, string $keyword, string $sort): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($categoryId !== null) {
            $where[]  = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($status !== null) {
            $where[]  = 'p.status = ?';
            $params[] = $status;
        }
        if ($keyword !== '') {
            $where[]  = '(p.name LIKE ? OR p.slug LIKE ? OR p.sku LIKE ?)';   // cùng điều kiện tìm với màn Sản phẩm (có mã món)
            $params[] = $this->likePattern($keyword);
            $params[] = $this->likePattern($keyword);
            $params[] = $this->likePattern($keyword);
        }
        $orderBy = self::PRODUCT_SORTS[$sort] ?? self::PRODUCT_SORTS['moi-nhat'];

        return Database::run(
            'SELECT p.id, p.sku, p.name, p.slug, p.price, p.price_old, p.is_combo, p.status, p.sold_count, p.rating_avg, p.rating_count,
                    p.created_at, c.name AS category_name
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE ' . implode(' AND ', $where) . "
              ORDER BY $orderBy
              LIMIT " . self::MAX_ROWS,
            $params
        )->fetchAll();
    }

    /** @return array<int, string> id kênh bán => tên */
    public function channelNames(): array
    {
        return Database::run('SELECT id, name FROM sales_channels ORDER BY id')->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}
