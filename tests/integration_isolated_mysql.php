<?php
// Chỉ chạy với MariaDB thử nghiệm riêng trên localhost:33376, KHÔNG dùng cấu hình dự án.
// Cần nạp database/schema.sql vào máy chủ thử nghiệm trước khi chạy.
if (getenv('RUN_ISOLATED_MYSQL_TESTS') !== '1') {
    fwrite(STDERR, "Bỏ qua: cần RUN_ISOLATED_MYSQL_TESTS=1 và MariaDB thử nghiệm tại localhost:33376.\n");
    exit(1);
}
define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});
require BASE_PATH . '/app/helpers.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
$pdo = new PDO('mysql:host=127.0.0.1;port=33376;dbname=tiem_an_vat;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false,
]);
$expectedDataDir = realpath('C:/Users/Acer/AppData/Local/Temp/opencode/dat-huhu-test-db');
$serverDataDir = realpath((string) $pdo->query('SELECT @@datadir')->fetchColumn());
if ($expectedDataDir === false || $serverDataDir === false || strcasecmp($expectedDataDir, $serverDataDir) !== 0) {
    throw new RuntimeException('Từ chối chạy: thư mục dữ liệu MariaDB không phải thư mục thử nghiệm riêng.');
}
$database = new ReflectionProperty(App\Core\Database::class, 'pdo');
$database->setAccessible(true);
$database->setValue(null, $pdo);
$check = static function (bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } };
$suffix = strtoupper(bin2hex(random_bytes(4)));
$pdo->prepare("INSERT INTO users (full_name, email, role, points) VALUES (?, ?, ?, ?)")->execute(['Chủ thử', 'owner-' . $suffix . '@example.test', 'owner', 0]);
$owner = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO users (full_name, email, role, points) VALUES (?, ?, ?, ?)")->execute(['Khách thử', 'customer-' . $suffix . '@example.test', 'customer', 100]);
$customer = (int) $pdo->lastInsertId();
$_SESSION = ['user_id' => $owner, 'user_role' => 'owner'];

$categories = new App\Services\Catalog\AdminCategoryService();
$categoryId = $categories->create(['name' => 'Danh mục thử ' . $suffix, 'slug' => 'danh-muc-thu-' . strtolower($suffix),
    'parent_id' => '', 'sort_order' => '1', 'is_active' => '1'], null);
$tags = new App\Services\Catalog\ProductTagService();
$tagId = $tags->create('Nhãn thử ' . $suffix);
$products = new App\Services\Catalog\AdminProductService();
$productId = $products->create([
    'name' => 'Món thử tích hợp ' . $suffix, 'sku' => 'TEST' . $suffix, 'slug' => 'mon-thu-' . strtolower($suffix),
    'category_id' => (string) $categoryId, 'price' => '25000', 'price_old' => '', 'description' => '', 'status' => 'available',
    'tags' => [(string) $tagId],
    'options' => [['name' => 'Chọn size', 'min_select' => '1', 'max_select' => '1',
        'choices' => [['name' => 'Size lớn', 'price_delta' => '3000', 'is_available' => '1']]]],
], null);
$product = (new App\Repositories\Catalog\ProductRepository())->findVisibleById($productId);
$check($product !== null && $product->price === 25000, 'Món tạo trong quản trị phải đọc được ở phía khách.');
$check(in_array($tagId, $tags->idsOfProduct($productId), true), 'Nhãn phải được gắn vào món.');
$groups = (new App\Repositories\Catalog\ProductRepository())->optionsOf($productId);
$check(count($groups) === 1 && $groups[0]->choices[0]->priceDelta === 3000, 'Lựa chọn và phụ thu phải lưu đúng.');

$imports = new App\Services\Catalog\PriceImportService();
$previewId = $imports->previewContent("Mã món,Tên món,Giá hiện tại,Giá mới\nTEST{$suffix},Món thử,25000,27000\n", 'thu.csv', $owner);
$check($imports->apply($previewId) === 1, 'CSV hợp lệ phải cập nhật một món.');
$product = (new App\Repositories\Catalog\ProductRepository())->findVisibleById($productId);
$check($product !== null && $product->price === 27000, 'Giá mới phải hiện khi đọc món phía khách.');

$promotions = new App\Services\Promotion\AdminPromotionService();
$promotions->create(['name' => 'Ưu đãi thử ' . $suffix, 'type' => 'category_discount', 'target_category_id' => (string) $categoryId,
    'discount_percent' => '10', 'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00', 'is_active' => '1']);
$offers = (new App\Services\Promotion\OfferService())->promotions();
$check(count(array_filter($offers, static fn (array $offer): bool => $offer['name'] === 'Ưu đãi thử ' . $suffix)) === 1,
    'Ưu đãi tạo trong quản trị phải đọc được ở trang khách.');

$flash = new App\Services\Promotion\AdminFlashSaleService();
$flash->create(['name' => 'Flash thử ' . $suffix, 'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00',
    'items' => [['product_id' => (string) $productId, 'flash_price' => '20000', 'quantity' => '3', 'limit' => '2']]]);
$flashOffer = App\Services\Promotion\FlashSaleService::offer($productId, 27000);
$check($flashOffer !== null && $flashOffer['price'] === 20000 && $flashOffer['remaining'] === 3, 'Giá và suất flash phải hiện đúng phía khách.');

$coupons = new App\Services\Promotion\AdminCouponService();
$couponId = $coupons->create([
    'code' => 'TEST' . $suffix, 'description' => 'Mã thử', 'type' => 'fixed', 'value' => '10000', 'min_order' => '0',
    'per_user_limit' => '1', 'points_cost' => '50', 'starts_at' => '2020-01-01 00:00:00',
    'ends_at' => '2099-01-01 00:00:00', 'is_active' => '1',
]);
(new App\Services\Support\LoyaltyService())->redeem($customer, $couponId);
$check((int) $pdo->query('SELECT points FROM users WHERE id = ' . $customer)->fetchColumn() === 50, 'Đổi mã phải trừ đúng điểm.');
$check((int) $pdo->query('SELECT COUNT(*) FROM user_coupons WHERE user_id = ' . $customer . ' AND coupon_id = ' . $couponId)->fetchColumn() === 1, 'Mã phải vào ví.');

$posts = new App\Services\Support\AdminPostService();
$slug = 'tin-thu-' . strtolower($suffix);
$postId = $posts->create(['title' => 'Bài thử ' . $suffix, 'category' => 'Tin tức', 'slug' => $slug,
    'excerpt' => '', 'content' => 'Nội dung kiểm thử tích hợp.', 'is_published' => '1', 'published_at' => '2020-01-01 00:00:00'], null);
$comments = new App\Services\Support\CommentService();
$result = $comments->add($slug, $customer, 'Món ăn rất ngon.', false);
$check($result['saved'], 'Khách phải gửi được bình luận.');
try {
    $comments->add($slug, $customer, 'Một bình luận khác.', false);
    throw new RuntimeException('Không được gửi liên tiếp khi chưa hết thời gian chờ.');
} catch (App\Core\ValidationException $e) {
    $check((bool) preg_match('/đợi thêm [1-9][0-9]* giây/u', $e->getMessage()), 'Phải báo số giây còn lại trước khi gửi tiếp.');
}
$commentId = (int) $pdo->query('SELECT id FROM post_comments WHERE post_id = ' . $postId . ' AND user_id = ' . $customer)->fetchColumn();
$comments->reply($commentId, 'Cảm ơn bạn đã ghé tiệm.', $owner);
$comments->hide($commentId, 'Nội dung vi phạm thử nghiệm', $owner);
$row = $pdo->query('SELECT status, hidden_reason FROM post_comments WHERE id = ' . $commentId)->fetch();
$check($row['status'] === 'hidden' && $row['hidden_reason'] !== '', 'Ẩn bình luận phải lưu lý do.');
echo "Kiểm thử MariaDB riêng: món, đổi điểm, tin tức và bình luận thành công.\n";
