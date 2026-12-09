<?php
namespace App\Repositories\System;

use App\Core\Database;

/**
 * SQL chỉ đọc của Web API /api/v1 (UC-7.9): thực đơn và đơn hàng.
 * Các câu lệnh đọc đơn KHÔNG lấy cột thông tin cá nhân của khách (receiver_name, phone, address, note, user_id; D-69).
 */
class ApiDataRepository extends AdminRepository
{
    /** Món khách đang thấy trên thực đơn: không ẩn và thuộc danh mục đang bật (kể cả món tạm hết). */
    private const VISIBLE = "p.status <> 'hidden' AND c.is_active = 1";

    private const PRODUCT_COLUMNS = 'p.id, p.sku, p.name, p.slug, p.description, p.price, p.price_old, p.image_url, p.is_combo, p.status,
                                     p.sold_count, p.rating_avg, p.rating_count, c.id AS category_id, c.name AS category_name';

    /** Cột của đơn được phép trả qua API: mã đơn, thời điểm, kênh, khu vực giao, tiền, trạng thái. */
    private const ORDER_COLUMNS = 'o.id, o.code, o.created_at, o.fulfillment, o.subtotal, o.promotion_discount, o.coupon_discount,
                                   o.shipping_fee, o.shipping_discount, o.total, o.payment_method, o.payment_status, o.status,
                                   ch.code AS channel_code, ch.name AS channel_name, z.name AS zone_name';

    // ------------------------------------------------------------------
    // Thực đơn
    // ------------------------------------------------------------------

    public function countProducts(?int $categoryId): int
    {
        [$where, $params] = $this->productFilter($categoryId);
        return (int) Database::run(
            "SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE $where",
            $params
        )->fetchColumn();
    }

    /** @return array[] một trang món đang bán, theo thứ tự danh mục rồi id */
    public function products(?int $categoryId, int $limit, int $offset): array
    {
        [$where, $params] = $this->productFilter($categoryId);
        return Database::run(
            'SELECT ' . self::PRODUCT_COLUMNS . "
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE $where
              ORDER BY c.sort_order, c.id, p.id
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
    }

    public function findProduct(int $id): ?array
    {
        $row = Database::run(
            'SELECT ' . self::PRODUCT_COLUMNS . '
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.id = ? AND ' . self::VISIBLE,
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public function categoryExists(int $id): bool
    {
        return (bool) Database::run('SELECT 1 FROM categories WHERE id = ? AND is_active = 1', [$id])->fetchColumn();
    }

    /** @return array[] nhóm lựa chọn và các lựa chọn của một món: option_id, option_name, min_select, max_select, choice_name, price_delta, is_available */
    public function optionsOf(int $productId): array
    {
        return Database::run(
            'SELECT o.id AS option_id, o.name AS option_name, o.min_select, o.max_select,
                    ch.name AS choice_name, ch.price_delta, ch.is_available
               FROM product_options o JOIN product_option_choices ch ON ch.option_id = o.id
              WHERE o.product_id = ?
              ORDER BY o.id, ch.id',
            [$productId]
        )->fetchAll();
    }

    private function productFilter(?int $categoryId): array
    {
        $where  = [self::VISIBLE];
        $params = [];
        if ($categoryId !== null) {
            $where[]  = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        return [implode(' AND ', $where), $params];
    }

    // ------------------------------------------------------------------
    // Đơn hàng
    // ------------------------------------------------------------------

    public function countOrders(string $date, ?string $status): int
    {
        [$where, $params] = $this->orderFilter($date, $status);
        return (int) Database::run("SELECT COUNT(*) FROM orders o WHERE $where", $params)->fetchColumn();
    }

    /** @return array[] một trang đơn đặt trong ngày $date ('Y-m-d'), đơn cũ trước */
    public function orders(string $date, ?string $status, int $limit, int $offset): array
    {
        [$where, $params] = $this->orderFilter($date, $status);
        return Database::run(
            'SELECT ' . self::ORDER_COLUMNS . "
               FROM orders o
               JOIN sales_channels ch ON ch.id = o.channel_id
               LEFT JOIN delivery_zones z ON z.id = o.zone_id
              WHERE $where
              ORDER BY o.id
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
    }

    public function findOrderByCode(string $code): ?array
    {
        $row = Database::run(
            'SELECT ' . self::ORDER_COLUMNS . '
               FROM orders o
               JOIN sales_channels ch ON ch.id = o.channel_id
               LEFT JOIN delivery_zones z ON z.id = o.zone_id
              WHERE o.code = ?',
            [$code]
        )->fetch();
        return $row ?: null;
    }

    /**
     * Các dòng món của nhiều đơn (không lấy ghi chú của khách cho món).
     *
     * @param int[] $orderIds
     * @return array<int, array[]> id đơn => các dòng: product_name, options_text, quantity, unit_price, line_total
     */
    public function itemsOf(array $orderIds): array
    {
        if (!$orderIds) {
            return [];
        }
        $rows = Database::run(
            'SELECT order_id, product_name, options_text, quantity, unit_price, line_total
               FROM order_items
              WHERE order_id IN (' . $this->placeholders($orderIds) . ')
              ORDER BY order_id, id',
            array_values($orderIds)
        )->fetchAll();

        $items = [];
        foreach ($rows as $row) {
            $items[(int) $row['order_id']][] = $row;
        }
        return $items;
    }

    private function orderFilter(string $date, ?string $status): array
    {
        $where  = ['o.created_at >= ?', 'o.created_at < DATE_ADD(?, INTERVAL 1 DAY)'];
        $params = [$date . ' 00:00:00', $date];
        if ($status !== null) {
            $where[]  = 'o.status = ?';
            $params[] = $status;
        }
        return [implode(' AND ', $where), $params];
    }
}
