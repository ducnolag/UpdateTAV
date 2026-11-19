<?php
// Nạp các chương trình ưu đãi thật của tiệm: mã giảm giá (coupons) và chương trình tự áp dụng (promotions).
// Chạy: php database/seed_promotions.php
// Chạy lại không tạo trùng: mã / chương trình đã có thì giữ nguyên (kể cả khi chủ tiệm đã sửa trong trang quản trị).
// Hiệu lực: từ đầu ngày chạy script đến hết 31/12/2026.

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$startsAt = date('Y-m-d 00:00:00');
$endsAt   = '2026-12-31 23:59:59';

// ---------- Mã giảm giá ----------
// [mã, mô tả, loại, giá trị, đơn tối thiểu, giảm tối đa, lượt mỗi khách, chỉ khách mới]
$coupons = [
    ['CHAOBANMOI', 'Giảm 10% (tối đa 30.000đ) cho đơn hàng đầu tiên',        'percent',       10,    0,      30000, 1, 1],
    ['MUC10',      'Giảm 10.000đ cho đơn từ 99.000đ',                        'fixed',         10000, 99000,  null,  5, 0],
    ['MUC20',      'Giảm 20.000đ cho đơn từ 169.000đ',                       'fixed',         20000, 169000, null,  5, 0],
    ['MUC30',      'Giảm 30.000đ cho đơn từ 249.000đ',                       'fixed',         30000, 249000, null,  5, 0],
    ['THITOTNHA',  'Miễn phí giao hàng đến 15.000đ cho đơn từ 49.000đ',      'free_shipping', 15000, 49000,  null,  5, 0],
];

// ---------- Chương trình tự áp dụng ----------
// [tên, loại, % giảm, danh mục được giảm, danh mục phải mua kèm, giờ bắt đầu, giờ kết thúc]
// Một chương trình chỉ có một danh mục mua kèm, nên "mua mì cay HOẶC mì trộn" được khai thành hai dòng.
$promotions = [
    ['Xế chiều nạp mood',                    'category_discount', 8,  'douong', null,     '13:30:00', '17:30:00'],
    ['Cú đêm diệt mồi',                      'category_discount', 15, 'anvat',  null,     '22:30:00', '02:30:00'],
    ['Mỳ trộn không khô, mỳ cay không cay',  'buy_x_discount_y',  50, 'douong', 'micay',  null,       null],
    ['Mỳ trộn không khô, mỳ cay không cay',  'buy_x_discount_y',  50, 'douong', 'mitron', null,       null],
];

$categoryIds = Database::run('SELECT slug, id FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR);
foreach ($promotions as $p) {
    foreach ([$p[3], $p[4]] as $slug) {
        if ($slug !== null && !isset($categoryIds[$slug])) {
            fwrite(STDERR, "Thiếu danh mục \"$slug\". Hãy chạy php database/seed.php trước.\n");
            exit(1);
        }
    }
}

$pdo = Database::pdo();
$pdo->beginTransaction();
try {
    $added = ['coupons' => 0, 'promotions' => 0];

    foreach ($coupons as [$code, $description, $type, $value, $minOrder, $maxDiscount, $perUser, $newOnly]) {
        if (Database::run('SELECT 1 FROM coupons WHERE code = ?', [$code])->fetchColumn()) {
            continue;
        }
        Database::run(
            'INSERT INTO coupons (code, description, type, value, min_order, max_discount, usage_limit, per_user_limit,
                                  new_customer_only, points_cost, starts_at, ends_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?, NULL, ?, ?, 1)',
            [$code, $description, $type, $value, $minOrder, $maxDiscount, $perUser, $newOnly, $startsAt, $endsAt]
        );
        $added['coupons']++;
    }

    foreach ($promotions as [$name, $type, $percent, $targetSlug, $triggerSlug, $dailyStart, $dailyEnd]) {
        $targetId  = (int) $categoryIds[$targetSlug];
        $triggerId = $triggerSlug === null ? null : (int) $categoryIds[$triggerSlug];
        $exists    = Database::run(
            // <=> so sánh được cả NULL (chương trình không có danh mục mua kèm)
            'SELECT 1 FROM promotions WHERE name = ? AND type = ? AND target_category_id = ? AND trigger_category_id <=> ?',
            [$name, $type, $targetId, $triggerId]
        )->fetchColumn();
        if ($exists) {
            continue;
        }
        Database::run(
            'INSERT INTO promotions (name, type, discount_percent, target_category_id, trigger_category_id,
                                     daily_start, daily_end, starts_at, ends_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [$name, $type, $percent, $targetId, $triggerId, $dailyStart, $dailyEnd, $startsAt, $endsAt]
        );
        $added['promotions']++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

echo "Đã thêm {$added['coupons']} mã giảm giá và {$added['promotions']} chương trình khuyến mãi"
    . " (hiệu lực $startsAt - $endsAt). Mục đã có từ trước được giữ nguyên.\n";
