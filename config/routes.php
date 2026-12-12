<?php
// Khai báo đường dẫn của ứng dụng. $router được tạo trong public/index.php.
//
// QUY ƯỚC ROUTE THEO MÔ-ĐUN
// - Route của mô-đun mới đặt trong một file riêng ở config/routes/*.php (mỗi mô-đun một file, ví dụ qt2_giao_hang.php),
//   KHÔNG thêm vào file này. Trong các file đó dùng được $router và các biến nhóm middleware khai báo ngay bên dưới.
// - Router khớp theo thứ tự khai báo. Các file config/routes/*.php được nạp (theo thứ tự tên file) TRƯỚC mọi route
//   trong file này, nên route tĩnh mới (ví dụ /admin/don-hang/xuat-csv) không bị route có tham số cũ
//   (/admin/don-hang/{id}) che mất. Ngược lại, route có tham số trong file mô-đun sẽ che route tĩnh cũ cùng dạng:
//   đừng khai báo kiểu /admin/kho/{slug} ở file mô-đun khi file này đã có /admin/kho/nhap-hang.
// - Trong cùng một file mô-đun vẫn phải đặt route tĩnh trước route có tham số.

use App\Controllers\Web\AccountController;
use App\Controllers\Web\AuthController;
use App\Controllers\Web\HomeController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ShipperMiddleware;

// ----- Nhóm middleware dùng chung (truyền làm tham số thứ ba của $router->get / $router->post) -----
// AdminMiddleware / ShipperMiddleware đọc lại tài khoản từ CSDL ở mỗi request (tài khoản vừa bị khoá / đổi vai trò
// mất quyền ngay). Khách chưa đăng nhập -> /dang-nhap; vai trò không được phép -> 403.
// Chủ tiệm luôn có mọi quyền của các vai trò khác: AdminMiddleware luôn cho chủ tiệm đi tiếp.
// Cần tổ hợp vai trò khác thì tự tạo: [new AdminMiddleware('staff', 'warehouse')].
$auth           = [AuthMiddleware::class];                             // mọi tài khoản đã đăng nhập (trang của khách)
$adminOwner     = [new AdminMiddleware('owner')];                      // chỉ chủ tiệm
$adminAll       = [new AdminMiddleware('owner', 'staff')];             // chủ tiệm + nhân viên
$adminWarehouse = [new AdminMiddleware('owner', 'warehouse')];         // chủ tiệm + nhân viên kho
$adminStock     = [new AdminMiddleware('owner', 'staff', 'warehouse')]; // mọi vai trò vào được /admin
$shipper        = [new ShipperMiddleware()];                           // người giao hàng (+ chủ tiệm), cho /giao-hang

// ----- Route của các mô-đun (nạp trước các route bên dưới, xem quy ước ở đầu file) -----
foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $moduleRoutes) {
    require $moduleRoutes;
}
unset($moduleRoutes);

$router->get('/', [HomeController::class, 'index']);

// ----- Tài khoản -----
$router->get('/dang-nhap',  [AuthController::class, 'showLogin']);
$router->post('/dang-nhap', [AuthController::class, 'login']);
$router->get('/dang-ky',    [AuthController::class, 'showRegister']);
$router->post('/dang-ky',   [AuthController::class, 'register']);
$router->post('/dang-xuat', [AuthController::class, 'logout']);

$router->get('/dang-nhap/google',          [AuthController::class, 'google']);
$router->get('/dang-nhap/google/callback', [AuthController::class, 'googleCallback']);

$router->get('/quen-mat-khau',           [AuthController::class, 'showForgot']);
$router->post('/quen-mat-khau',          [AuthController::class, 'sendResetCode']);
$router->get('/quen-mat-khau/xac-nhan',  [AuthController::class, 'showReset']);
$router->post('/quen-mat-khau/xac-nhan', [AuthController::class, 'verifyResetCode']);

$router->get('/tai-khoan',           [AccountController::class, 'index'],          [AuthMiddleware::class]);
$router->post('/tai-khoan/ho-so',    [AccountController::class, 'updateProfile'],  [AuthMiddleware::class]);
$router->post('/tai-khoan/mat-khau', [AccountController::class, 'changePassword'], [AuthMiddleware::class]);

// ----- Sản phẩm -----
// Router khớp theo thứ tự khai báo: /san-pham/danh-muc/{slug} phải đứng trước /san-pham/{slug}
$router->get('/san-pham',                 [\App\Controllers\Web\ProductController::class, 'index']);
$router->get('/san-pham/danh-muc/{slug}', [\App\Controllers\Web\ProductController::class, 'category']);
$router->get('/san-pham/{slug}',          [\App\Controllers\Web\ProductController::class, 'show']);
// ----- Hết sản phẩm -----

// ----- Giỏ hàng -----
$router->get('/gio-hang',           [\App\Controllers\Web\CartController::class, 'index']);
$router->post('/gio-hang/them',     [\App\Controllers\Web\CartController::class, 'add']);
$router->post('/gio-hang/cap-nhat', [\App\Controllers\Web\CartController::class, 'update']);
$router->post('/gio-hang/xoa',      [\App\Controllers\Web\CartController::class, 'remove']);
$router->post('/gio-hang/xoa-het',  [\App\Controllers\Web\CartController::class, 'clear']);
// ----- Hết giỏ hàng -----

// ----- Đặt hàng - thanh toán -----
$router->get('/thanh-toan',              [\App\Controllers\Web\CheckoutController::class, 'show'],   [\App\Middleware\AuthMiddleware::class]);
$router->post('/thanh-toan',             [\App\Controllers\Web\CheckoutController::class, 'place'],  [\App\Middleware\AuthMiddleware::class]);
$router->post('/thanh-toan/ma-giam-gia', [\App\Controllers\Web\CheckoutController::class, 'coupon'], [\App\Middleware\AuthMiddleware::class]);

$router->get('/tai-khoan/don-hang',          [\App\Controllers\Web\OrderController::class, 'index'],   [\App\Middleware\AuthMiddleware::class]);
$router->get('/don-hang/{code}',             [\App\Controllers\Web\OrderController::class, 'show'],    [\App\Middleware\AuthMiddleware::class]);
$router->get('/don-hang/{code}/trang-thai',  [\App\Controllers\Web\OrderController::class, 'status'],  [\App\Middleware\AuthMiddleware::class]);
$router->post('/don-hang/{code}/da-chuyen-khoan', [\App\Controllers\Web\OrderController::class, 'notifyTransferred'], [\App\Middleware\AuthMiddleware::class]);
$router->post('/don-hang/{code}/huy',        [\App\Controllers\Web\OrderController::class, 'cancel'],  [\App\Middleware\AuthMiddleware::class]);
$router->post('/don-hang/{code}/dat-lai',    [\App\Controllers\Web\OrderController::class, 'reorder'], [\App\Middleware\AuthMiddleware::class]);

// Webhook do máy chủ SePay gọi: không có CSRF token (tham số cuối = false), xác thực bằng khoá SEPAY_WEBHOOK_KEY
$router->post('/webhook/ngan-hang/sepay', [\App\Controllers\Web\WebhookController::class, 'sepay'], [], false);
// ----- Hết đặt hàng - thanh toán -----

// ----- Quản trị -----
// Các nhóm $adminAll, $adminOwner, $adminWarehouse, $adminStock khai báo ở đầu file.

// Tổng quan dành cho chủ tiệm + nhân viên; nhân viên kho mở /admin thì được đưa sang trang mở đầu của mình (/admin/kho)
$router->get('/admin', [\App\Controllers\Admin\DashboardController::class, 'index'], $adminStock);

// Danh mục
$router->get('/admin/danh-muc',           [\App\Controllers\Admin\CategoryController::class, 'index'],   $adminOwner);
$router->get('/admin/danh-muc/them',      [\App\Controllers\Admin\CategoryController::class, 'create'],  $adminOwner);
$router->post('/admin/danh-muc/them',     [\App\Controllers\Admin\CategoryController::class, 'store'],   $adminOwner);
$router->get('/admin/danh-muc/{id}/sua',  [\App\Controllers\Admin\CategoryController::class, 'edit'],    $adminOwner);
$router->post('/admin/danh-muc/{id}/sua', [\App\Controllers\Admin\CategoryController::class, 'update'],  $adminOwner);
$router->post('/admin/danh-muc/{id}/xoa', [\App\Controllers\Admin\CategoryController::class, 'destroy'], $adminOwner);

// Sản phẩm (UC-5.1): chỉ chủ tiệm. "Tạm hết" / "Đang bán" do hệ thống tự chuyển theo tồn nguyên liệu, không ai bật tay (D-57, D-79)
$router->get('/admin/san-pham',                     [\App\Controllers\Admin\ProductController::class, 'index'],   $adminOwner);
$router->get('/admin/san-pham/them',                [\App\Controllers\Admin\ProductController::class, 'create'],  $adminOwner);
$router->post('/admin/san-pham/them',               [\App\Controllers\Admin\ProductController::class, 'store'],   $adminOwner);
$router->get('/admin/san-pham/cap-nhat-gia',        [\App\Controllers\Admin\PriceController::class,   'index'],   $adminOwner);
$router->post('/admin/san-pham/cap-nhat-gia',       [\App\Controllers\Admin\PriceController::class,   'apply'],   $adminOwner);
$router->get('/admin/san-pham/{id}/sua',            [\App\Controllers\Admin\ProductController::class, 'edit'],    $adminOwner);
$router->post('/admin/san-pham/{id}/sua',           [\App\Controllers\Admin\ProductController::class, 'update'],  $adminOwner);
$router->post('/admin/san-pham/{id}/xoa',           [\App\Controllers\Admin\ProductController::class, 'destroy'], $adminOwner);

// Mã giảm giá
$router->get('/admin/ma-giam-gia',                  [\App\Controllers\Admin\CouponController::class, 'index'],   $adminOwner);
$router->get('/admin/ma-giam-gia/them',             [\App\Controllers\Admin\CouponController::class, 'create'],  $adminOwner);
$router->post('/admin/ma-giam-gia/them',            [\App\Controllers\Admin\CouponController::class, 'store'],   $adminOwner);
$router->get('/admin/ma-giam-gia/{id}/sua',         [\App\Controllers\Admin\CouponController::class, 'edit'],    $adminOwner);
$router->post('/admin/ma-giam-gia/{id}/sua',        [\App\Controllers\Admin\CouponController::class, 'update'],  $adminOwner);
$router->post('/admin/ma-giam-gia/{id}/bat-tat',    [\App\Controllers\Admin\CouponController::class, 'toggle'],  $adminOwner);
$router->post('/admin/ma-giam-gia/{id}/xoa',        [\App\Controllers\Admin\CouponController::class, 'destroy'], $adminOwner);

// Khuyến mãi tự áp dụng
$router->get('/admin/khuyen-mai',                   [\App\Controllers\Admin\PromotionController::class, 'index'],   $adminOwner);
$router->get('/admin/khuyen-mai/them',              [\App\Controllers\Admin\PromotionController::class, 'create'],  $adminOwner);
$router->post('/admin/khuyen-mai/them',             [\App\Controllers\Admin\PromotionController::class, 'store'],   $adminOwner);
$router->get('/admin/khuyen-mai/{id}/sua',          [\App\Controllers\Admin\PromotionController::class, 'edit'],    $adminOwner);
$router->post('/admin/khuyen-mai/{id}/sua',         [\App\Controllers\Admin\PromotionController::class, 'update'],  $adminOwner);
$router->post('/admin/khuyen-mai/{id}/bat-tat',     [\App\Controllers\Admin\PromotionController::class, 'toggle'],  $adminOwner);
$router->post('/admin/khuyen-mai/{id}/xoa',         [\App\Controllers\Admin\PromotionController::class, 'destroy'], $adminOwner);

// Khách hàng và hạng thành viên
$router->get('/admin/khach-hang',                   [\App\Controllers\Admin\CustomerController::class, 'index'], $adminOwner);
$router->get('/admin/khach-hang/{id}',              [\App\Controllers\Admin\CustomerController::class, 'show'],  $adminOwner);
$router->post('/admin/khach-hang/{id}/khoa',        [\App\Controllers\Admin\CustomerController::class, 'lock'],  $adminOwner);

$router->get('/admin/hang-thanh-vien',              [\App\Controllers\Admin\TierController::class, 'index'],   $adminOwner);
$router->get('/admin/hang-thanh-vien/them',         [\App\Controllers\Admin\TierController::class, 'create'],  $adminOwner);
$router->post('/admin/hang-thanh-vien/them',        [\App\Controllers\Admin\TierController::class, 'store'],   $adminOwner);
$router->get('/admin/hang-thanh-vien/{id}/sua',     [\App\Controllers\Admin\TierController::class, 'edit'],    $adminOwner);
$router->post('/admin/hang-thanh-vien/{id}/sua',    [\App\Controllers\Admin\TierController::class, 'update'],  $adminOwner);
$router->post('/admin/hang-thanh-vien/{id}/xoa',    [\App\Controllers\Admin\TierController::class, 'destroy'], $adminOwner);

// Nhân viên
$router->get('/admin/nhan-vien',                    [\App\Controllers\Admin\StaffController::class, 'index'],    $adminOwner);
$router->get('/admin/nhan-vien/them',               [\App\Controllers\Admin\StaffController::class, 'create'],   $adminOwner);
$router->post('/admin/nhan-vien/them',              [\App\Controllers\Admin\StaffController::class, 'store'],    $adminOwner);
$router->get('/admin/nhan-vien/{id}/sua',           [\App\Controllers\Admin\StaffController::class, 'edit'],     $adminOwner);
$router->post('/admin/nhan-vien/{id}/sua',          [\App\Controllers\Admin\StaffController::class, 'update'],   $adminOwner);
$router->post('/admin/nhan-vien/{id}/khoa',         [\App\Controllers\Admin\StaffController::class, 'lock'],     $adminOwner);
$router->post('/admin/nhan-vien/{id}/mat-khau',     [\App\Controllers\Admin\StaffController::class, 'password'], $adminOwner);
$router->post('/admin/nhan-vien/{id}/xoa',          [\App\Controllers\Admin\StaffController::class, 'destroy'],  $adminOwner);

// Cấu hình: thông tin cửa hàng, khu vực giao hàng, kênh bán
$router->get('/admin/cau-hinh',                       [\App\Controllers\Admin\SettingsController::class, 'index'],         $adminOwner);
$router->post('/admin/cau-hinh',                      [\App\Controllers\Admin\SettingsController::class, 'update'],        $adminOwner);
$router->post('/admin/cau-hinh/ma-qr',                [\App\Controllers\Admin\SettingsController::class, 'updatePaymentQr'], $adminOwner);
$router->post('/admin/cau-hinh/hoa-don',              [\App\Controllers\Admin\SettingsController::class, 'updateReceipt'], $adminOwner);
$router->post('/admin/cau-hinh/tham-so',              [\App\Controllers\Admin\SettingsController::class, 'updateParams'],  $adminOwner);
$router->post('/admin/cau-hinh/khu-vuc/them',         [\App\Controllers\Admin\SettingsController::class, 'storeZone'],     $adminOwner);
$router->post('/admin/cau-hinh/khu-vuc/{id}/sua',     [\App\Controllers\Admin\SettingsController::class, 'updateZone'],    $adminOwner);
$router->post('/admin/cau-hinh/khu-vuc/{id}/xoa',     [\App\Controllers\Admin\SettingsController::class, 'destroyZone'],   $adminOwner);
$router->post('/admin/cau-hinh/kenh-ban/{id}/sua',    [\App\Controllers\Admin\SettingsController::class, 'updateChannel'], $adminOwner);

// Đơn hàng: chủ tiệm và nhân viên. /thong-bao (JSON báo đơn mới) phải đứng trước /{id}
$router->get('/admin/don-hang',                           [\App\Controllers\Admin\OrderController::class, 'index'],          $adminAll);
$router->get('/admin/don-hang/thong-bao',                 [\App\Controllers\Admin\OrderController::class, 'pulse'],          $adminAll);
$router->get('/admin/don-hang/{id}',                      [\App\Controllers\Admin\OrderController::class, 'show'],           $adminAll);
$router->get('/admin/don-hang/{id}/in',                   [\App\Controllers\Admin\OrderController::class, 'receipt'],        $adminAll);
$router->post('/admin/don-hang/{id}/trang-thai',          [\App\Controllers\Admin\OrderController::class, 'status'],         $adminAll);
$router->post('/admin/don-hang/{id}/huy',                 [\App\Controllers\Admin\OrderController::class, 'cancel'],         $adminAll);
$router->post('/admin/don-hang/{id}/xac-nhan-thanh-toan', [\App\Controllers\Admin\OrderController::class, 'confirmPayment'], $adminAll);
// Hoàn tiền (UC-2.16: /admin/don-hang/{id}/hoan-tien, /admin/hoan-tien) khai báo ở config/routes/qt2_thanh_toan.php.

// Giao dịch ngân hàng chưa khớp đơn
$router->get('/admin/giao-dich',                          [\App\Controllers\Admin\BankTransactionController::class, 'index'],  $adminAll);
$router->post('/admin/giao-dich/{id}/gan',                [\App\Controllers\Admin\BankTransactionController::class, 'attach'], $adminAll);

// Bán tại quầy
$router->get('/admin/ban-hang',                           [\App\Controllers\Admin\PosController::class, 'index'], $adminAll);
$router->post('/admin/ban-hang',                          [\App\Controllers\Admin\PosController::class, 'store'], $adminAll);

// Tổng kết sàn theo ngày và thống kê: chỉ chủ tiệm
$router->get('/admin/tong-ket-san',                       [\App\Controllers\Admin\ChannelSummaryController::class, 'index'],   $adminOwner);
$router->post('/admin/tong-ket-san',                      [\App\Controllers\Admin\ChannelSummaryController::class, 'store'],   $adminOwner);
$router->post('/admin/tong-ket-san/{id}/xoa',             [\App\Controllers\Admin\ChannelSummaryController::class, 'destroy'], $adminOwner);
$router->get('/admin/thong-ke',                           [\App\Controllers\Admin\StatsController::class, 'index'],            $adminOwner);

// Nhật ký thao tác
$router->get('/admin/nhat-ky', [\App\Controllers\Admin\LogController::class, 'index'], $adminOwner);
// ----- Hết quản trị -----

// ----- Nội dung -----
// Trang nội dung cho khách
$router->get('/gioi-thieu',                 [\App\Controllers\Web\PageController::class, 'about']);
$router->get('/phuong-thuc-mua-hang',       [\App\Controllers\Web\PageController::class, 'buying']);
$router->get('/chinh-sach/{slug}',          [\App\Controllers\Web\PageController::class, 'policy']);
$router->get('/huong-dan/{slug}',           [\App\Controllers\Web\PageController::class, 'guide']);
$router->get('/khuyen-mai',                 [\App\Controllers\Web\PageController::class, 'promotions']);

// Tin tức, bình luận, liên hệ (QT-4): khai báo ở config/routes/qt4_sau_ban.php

// API JSON cho khung chat và các tiện ích phía trình duyệt
$router->get('/api/tro-ly',                 [\App\Controllers\Web\AssistantController::class, 'ask']);
$router->get('/api/goi-y-mon',              [\App\Controllers\Web\AssistantController::class, 'suggest']);
$router->get('/api/thuc-don',               [\App\Controllers\Web\AssistantController::class, 'menu']);
$router->get('/api/mon/{id}',               [\App\Controllers\Web\ProductController::class, 'quick']);

// Quản trị nội dung: banner (chủ tiệm). Tin tức, bình luận, hộp thư liên hệ (QT-4): config/routes/qt4_sau_ban.php
$router->get('/admin/banner',                       [\App\Controllers\Admin\BannerController::class, 'index'],   $adminOwner);
$router->get('/admin/banner/them',                  [\App\Controllers\Admin\BannerController::class, 'create'],  $adminOwner);
$router->post('/admin/banner/them',                 [\App\Controllers\Admin\BannerController::class, 'store'],   $adminOwner);
$router->get('/admin/banner/{id}/sua',              [\App\Controllers\Admin\BannerController::class, 'edit'],    $adminOwner);
$router->post('/admin/banner/{id}/sua',             [\App\Controllers\Admin\BannerController::class, 'update'],  $adminOwner);
$router->post('/admin/banner/{id}/xoa',             [\App\Controllers\Admin\BannerController::class, 'destroy'], $adminOwner);

// Cấu hình: mục "Liên hệ và mạng xã hội"
$router->post('/admin/cau-hinh/lien-he',            [\App\Controllers\Admin\SettingsController::class, 'updateContact'], $adminOwner);

// Địa chỉ của các trang HTML tĩnh cũ (/page/...) chuyển hẳn (301) sang trang mới
$router->get('/page/news/new-detail/news-detail.html', [\App\Controllers\Web\PageController::class, 'legacyNewsDetail']);
$router->get('/page/{section}/{file}',                 [\App\Controllers\Web\PageController::class, 'legacy']);
// ----- Hết nội dung -----
// ----- Thương mại mở rộng -----
// Đánh giá, điểm thưởng, sổ địa chỉ, đơn gần đây, kho nguyên liệu. Khối tự khai báo middleware để không phụ thuộc khối khác.
$commerceAuth  = [\App\Middleware\AuthMiddleware::class];
$commerceAll   = [new \App\Middleware\AdminMiddleware('owner', 'staff')];
$commerceOwner = [new \App\Middleware\AdminMiddleware('owner')];

// Khách: đánh giá đơn đã mua, điểm & ưu đãi, đổi điểm lấy mã (QT-4): config/routes/qt4_sau_ban.php

// Khách: sổ địa chỉ
$router->get('/tai-khoan/dia-chi',                     [\App\Controllers\Web\AddressController::class, 'index'],       $commerceAuth);
$router->post('/tai-khoan/dia-chi',                    [\App\Controllers\Web\AddressController::class, 'store'],       $commerceAuth);
$router->get('/tai-khoan/dia-chi/{id}/sua',            [\App\Controllers\Web\AddressController::class, 'edit'],        $commerceAuth);
$router->post('/tai-khoan/dia-chi/{id}/sua',           [\App\Controllers\Web\AddressController::class, 'update'],      $commerceAuth);
$router->post('/tai-khoan/dia-chi/{id}/xoa',           [\App\Controllers\Web\AddressController::class, 'destroy'],     $commerceAuth);
$router->post('/tai-khoan/dia-chi/{id}/mac-dinh',      [\App\Controllers\Web\AddressController::class, 'makeDefault'], $commerceAuth);

// Công khai: đơn thật gần đây cho thông báo "vừa có khách đặt" (không dữ liệu cá nhân, lưu đệm 60 giây)
$router->get('/api/don-hang-gan-day',                  [\App\Controllers\Web\RecentOrdersController::class, 'index']);

// Quản trị: tính thử đơn bán tại quầy (khuyến mãi + mã giảm giá), trả JSON
$router->post('/admin/ban-hang/tinh-tien',             [\App\Controllers\Admin\PosController::class, 'preview'], $commerceAll);

// Quản trị: kho (QT-5). Chỉ chủ tiệm và nhân viên kho ($adminWarehouse, D-12); nhân viên bán hàng không làm việc kho.
// Chủ tiệm thao tác thì áp dụng ngay; nhân viên kho thao tác thì thành yêu cầu chờ chủ tiệm duyệt (UC-5.9, D-43) - luật ở InventoryService.
// Các màn hình mới của QT-5 (yêu cầu nhập hàng, duyệt, nhãn, nhập giá CSV) khai báo ở config/routes/qt5_kho.php.
// "/them" phải đứng trước "/{id}" vì router khớp theo thứ tự khai báo.
$router->get('/admin/kho',                             [\App\Controllers\Admin\InventoryController::class, 'index'],             $adminWarehouse);
$router->get('/admin/kho/nha-cung-cap',                [\App\Controllers\Admin\InventoryController::class, 'suppliers'],         $adminWarehouse);
$router->post('/admin/kho/nha-cung-cap/them',          [\App\Controllers\Admin\InventoryController::class, 'storeSupplier'],     $adminWarehouse);
$router->get('/admin/kho/nha-cung-cap/{id}/sua',       [\App\Controllers\Admin\InventoryController::class, 'editSupplier'],      $adminWarehouse);
$router->post('/admin/kho/nha-cung-cap/{id}/sua',      [\App\Controllers\Admin\InventoryController::class, 'updateSupplier'],    $adminWarehouse);
$router->post('/admin/kho/nha-cung-cap/{id}/xoa',      [\App\Controllers\Admin\InventoryController::class, 'destroySupplier'],   $adminWarehouse);
$router->get('/admin/kho/nguyen-lieu',                 [\App\Controllers\Admin\InventoryController::class, 'ingredients'],       $adminWarehouse);
$router->post('/admin/kho/nguyen-lieu/them',           [\App\Controllers\Admin\InventoryController::class, 'storeIngredient'],   $adminWarehouse);
$router->get('/admin/kho/nguyen-lieu/{id}',            [\App\Controllers\Admin\InventoryController::class, 'ledger'],            $adminWarehouse);
$router->get('/admin/kho/nguyen-lieu/{id}/sua',        [\App\Controllers\Admin\InventoryController::class, 'editIngredient'],    $adminWarehouse);
$router->post('/admin/kho/nguyen-lieu/{id}/sua',       [\App\Controllers\Admin\InventoryController::class, 'updateIngredient'],  $adminWarehouse);
$router->post('/admin/kho/nguyen-lieu/{id}/xoa',       [\App\Controllers\Admin\InventoryController::class, 'destroyIngredient'], $adminWarehouse);
$router->get('/admin/kho/dinh-muc',                    [\App\Controllers\Admin\InventoryController::class, 'recipes'],           $adminWarehouse);
$router->get('/admin/kho/dinh-muc/{productId}',        [\App\Controllers\Admin\InventoryController::class, 'editRecipe'],        $adminWarehouse);
$router->post('/admin/kho/dinh-muc/{productId}',       [\App\Controllers\Admin\InventoryController::class, 'updateRecipe'],      $adminWarehouse);
$router->get('/admin/kho/nhap-hang',                   [\App\Controllers\Admin\InventoryController::class, 'purchases'],         $adminWarehouse);
$router->get('/admin/kho/nhap-hang/them',              [\App\Controllers\Admin\InventoryController::class, 'createPurchase'],    $adminWarehouse);
$router->post('/admin/kho/nhap-hang/them',             [\App\Controllers\Admin\InventoryController::class, 'storePurchase'],     $adminWarehouse);
$router->get('/admin/kho/nhap-hang/{id}',              [\App\Controllers\Admin\InventoryController::class, 'showPurchase'],      $adminWarehouse);
$router->get('/admin/kho/kiem-kho',                    [\App\Controllers\Admin\InventoryController::class, 'counts'],            $adminWarehouse);
$router->get('/admin/kho/kiem-kho/them',               [\App\Controllers\Admin\InventoryController::class, 'createCount'],       $adminWarehouse);
$router->post('/admin/kho/kiem-kho/them',              [\App\Controllers\Admin\InventoryController::class, 'storeCount'],        $adminWarehouse);
$router->get('/admin/kho/kiem-kho/{id}',               [\App\Controllers\Admin\InventoryController::class, 'showCount'],         $adminWarehouse);
// ----- Hết thương mại mở rộng -----

// Địa chỉ trang chủ của bản HTML tĩnh cũ: chuyển hẳn (301) về trang chủ
$router->get('/index.htm', [\App\Controllers\Web\PageController::class, 'legacyHome']);

// ----- Giao diện -----
// Chủ tiệm đổi logo, ảnh và chữ của giao diện khách (App\Services\Promotion\ThemeRegistry). Khối tự khai báo middleware.
$themeOwner = [new \App\Middleware\AdminMiddleware('owner')];
$router->get('/admin/giao-dien',             [\App\Controllers\Admin\ThemeController::class, 'index'],     $themeOwner);
$router->post('/admin/giao-dien/chu',        [\App\Controllers\Admin\ThemeController::class, 'saveTexts'], $themeOwner);
$router->post('/admin/giao-dien/anh',        [\App\Controllers\Admin\ThemeController::class, 'saveImage'], $themeOwner);
$router->post('/admin/giao-dien/khoi-phuc',  [\App\Controllers\Admin\ThemeController::class, 'reset'],     $themeOwner);
$router->post('/admin/giao-dien/nguoi-lap-tiem/them', [\App\Controllers\Admin\ThemeController::class, 'saveFounder'], $themeOwner);
$router->post('/admin/giao-dien/nguoi-lap-tiem/{id}/sua', [\App\Controllers\Admin\ThemeController::class, 'saveFounder'], $themeOwner);
$router->post('/admin/giao-dien/nguoi-lap-tiem/{id}/xoa', [\App\Controllers\Admin\ThemeController::class, 'deleteFounder'], $themeOwner);
// ----- Hết giao diện -----

// ----- SEO -----
$router->get('/robots.txt',  [\App\Controllers\Web\SeoController::class, 'robots']);
$router->get('/sitemap.xml', [\App\Controllers\Web\SeoController::class, 'sitemap']);
