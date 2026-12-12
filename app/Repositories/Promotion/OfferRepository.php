<?php
namespace App\Repositories\Promotion;

use App\Core\Database;
use App\Models\Coupon;
use App\Models\Promotion;
use App\Services\Promotion\RecurringPromotionService;

/** Đọc các ưu đãi đang chạy để giới thiệu cho khách (trang Khuyến mãi, trợ lý trả lời tự động). */
class OfferRepository
{
    /**
     * Mã giảm giá công khai đang dùng được tại $now: đang bật, trong thời hạn, chưa hết lượt.
     * Mã phải đổi bằng điểm (points_cost) không công khai nên không liệt kê.
     *
     * @return Coupon[] đơn tối thiểu thấp trước
     */
    public function publicCouponsRunning(string $now): array
    {
        RecurringPromotionService::rollDue();
        $rows = Database::run(
            'SELECT * FROM coupons
              WHERE is_active = 1 AND points_cost IS NULL AND starts_at <= ? AND ends_at >= ?
                AND (usage_limit IS NULL OR used_count < usage_limit)
              ORDER BY new_customer_only DESC, min_order, id',
            [$now, $now]
        )->fetchAll();
        return array_map([Coupon::class, 'fromRow'], $rows);
    }

    /**
     * Chương trình tự áp dụng đang bật và còn thời hạn tại $now (khung giờ trong ngày do nơi gọi tự hiển thị).
     *
     * @return array<int, array{promotion: Promotion, targetSlug: string, triggerSlug: ?string}>
     */
    public function promotionsRunning(string $now): array
    {
        RecurringPromotionService::rollDue();
        $rows = Database::run(
            'SELECT p.*, t.name AS target_category_name, t.slug AS target_slug,
                    x.name AS trigger_category_name, x.slug AS trigger_slug
               FROM promotions p
               JOIN categories t ON t.id = p.target_category_id
               LEFT JOIN categories x ON x.id = p.trigger_category_id
              WHERE p.is_active = 1 AND p.starts_at <= ? AND p.ends_at >= ?
              ORDER BY p.id',
            [$now, $now]
        )->fetchAll();

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'promotion'   => Promotion::fromRow($row),
                'targetSlug'  => $row['target_slug'],
                'triggerSlug' => $row['trigger_slug'] ?? null,
            ];
        }
        return $list;
    }
}
