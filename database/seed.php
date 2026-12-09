<?php
// Nạp dữ liệu mẫu từ database/seed/product.json (dữ liệu của bản web tĩnh cũ) vào CSDL.
// Chạy: php database/seed.php   (chạy lại sẽ xoá và nạp lại danh mục, sản phẩm)

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$categories = [
    'micay'  => 'Mì Cay',
    'mitron' => 'Mì Trộn',
    'anvat'  => 'Ăn Vặt',
    'ankem'  => 'Ăn Kèm',
    'douong' => 'Nước Uống',   // tên hiển thị; slug 'douong' giữ nguyên để liên kết cũ không gãy
];

// Thứ tự danh mục trên thực đơn của khách (cùng thứ tự với migration 607): Mì Trộn, Mì Cay, Ăn Vặt, Ăn Kèm, Nước Uống
$categoryOrder = ['mitron' => 1, 'micay' => 2, 'anvat' => 3, 'ankem' => 4, 'douong' => 5];

$json = file_get_contents(__DIR__ . '/seed/product.json');
$data = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $json), true);
if (!is_array($data)) {
    exit("Không đọc được product.json\n");
}

$pdo = Database::pdo();
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach (['product_option_choices', 'product_options', 'products', 'categories'] as $t) {
    $pdo->exec("TRUNCATE TABLE $t");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$pdo->beginTransaction();
$order = 0;
$count = 0;
foreach ($data as $slug => $items) {
    Database::run(
        'INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, ?)',
        [$categories[$slug] ?? $slug, $slug, $categoryOrder[$slug] ?? 10 + (++$order)]
    );
    $categoryId = (int) $pdo->lastInsertId();

    foreach ($items as $p) {
        // Giữ nguyên id cũ để các đường dẫn detail.htm?id=... vẫn đúng
        Database::run(
            'INSERT INTO products (id, category_id, name, slug, description, price, price_old, image_url,
                                   status, sold_count, rating_avg, rating_count)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $p['id'], $categoryId, trim($p['title']), slugify($p['title']) . '-' . $p['id'],
                $p['description'] ?? '', $p['price_current'], $p['price_old'] ?? null, $p['image'],
                ($p['status'] ?? 'available') === 'available' ? 'available' : 'sold_out',
                $p['sold'] ?? 0, 0, 0,   // điểm đánh giá chỉ sinh từ đánh giá thật trong bảng reviews
            ]
        );
        foreach ($p['options'] ?? [] as $opt) {
            Database::run('INSERT INTO product_options (product_id, name, min_select, max_select) VALUES (?, ?, 1, 1)', [$p['id'], $opt['name']]);
            $optionId = (int) $pdo->lastInsertId();
            foreach ($opt['choices'] as $choice) {
                Database::run(
                    'INSERT INTO product_option_choices (option_id, name) VALUES (?, ?)',
                    [$optionId, is_array($choice) ? ($choice['name'] ?? '') : $choice]
                );
            }
        }
        $count++;
    }
}
$pdo->commit();

// Mã món (SKU, cột products.sku của migration 608): tiền tố theo danh mục + số thứ tự, ví dụ MC001.
// CSDL chưa chạy php bin/migrate.php thì chưa có cột: bỏ qua, migration 609 sẽ điền mã khi chạy.
if (Database::run("SHOW COLUMNS FROM products LIKE 'sku'")->fetch()) {
    (new App\Services\Catalog\ProductSkuService())->fillMissing();
}

echo "Đã nạp " . count($data) . " danh mục, $count sản phẩm.\n";
