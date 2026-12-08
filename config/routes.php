<?php
// Khai báo đường dẫn của ứng dụng. $router được tạo trong public/index.php.

use App\Controllers\Web\AccountController;
use App\Controllers\Web\AuthController;
use App\Controllers\Web\HomeController;
use App\Middleware\AuthMiddleware;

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
$router->post('/quen-mat-khau/xac-nhan', [AuthController::class, 'reset']);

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
// AdminMiddleware đọc lại tài khoản từ CSDL ở mỗi request (tài khoản vừa bị khoá/hạ quyền mất quyền ngay).
// Khách chưa đăng nhập -> /dang-nhap; vai trò không được phép -> 403.
$adminAll   = [new \App\Middleware\AdminMiddleware('owner', 'staff')];   // chủ tiệm + nhân viên
$adminOwner = [new \App\Middleware\AdminMiddleware('owner')];            // chỉ chủ tiệm

$router->get('/admin', [\App\Controllers\Admin\DashboardController::class, 'index'], $adminAll);

// Danh mục
$router->get('/admin/danh-muc',           [\App\Controllers\Admin\CategoryController::class, 'index'],   $adminOwner);
$router->get('/admin/danh-muc/them',      [\App\Controllers\Admin\CategoryController::class, 'create'],  $adminOwner);
$router->post('/admin/danh-muc/them',     [\App\Controllers\Admin\CategoryController::class, 'store'],   $adminOwner);
$router->get('/admin/danh-muc/{id}/sua',  [\App\Controllers\Admin\CategoryController::class, 'edit'],    $adminOwner);
$router->post('/admin/danh-muc/{id}/sua', [\App\Controllers\Admin\CategoryController::class, 'update'],  $adminOwner);
$router->post('/admin/danh-muc/{id}/xoa', [\App\Controllers\Admin\CategoryController::class, 'destroy'], $adminOwner);

// Sản phẩm: nhân viên chỉ được xem danh sách và bật/tắt "tạm hết"
$router->get('/admin/san-pham',                     [\App\Controllers\Admin\ProductController::class, 'index'],   $adminAll);
$router->post('/admin/san-pham/{id}/trang-thai',    [\App\Controllers\Admin\ProductController::class, 'status'],  $adminAll);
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
$router->post('/admin/don-hang/{id}/hoan-tien',           [\App\Controllers\Admin\OrderController::class, 'refund'],         $adminAll);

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

// Tin tức. /tin-tuc/{slug}/binh-luan (GET) chỉ để đăng nhập xong quay lại đúng ô bình luận
$router->get('/tin-tuc',                    [\App\Controllers\Web\NewsController::class, 'index']);
$router->get('/tin-tuc/{slug}',             [\App\Controllers\Web\NewsController::class, 'show']);
$router->get('/tin-tuc/{slug}/binh-luan',   [\App\Controllers\Web\NewsController::class, 'commentForm'], [\App\Middleware\AuthMiddleware::class]);
$router->post('/tin-tuc/{slug}/binh-luan',  [\App\Controllers\Web\NewsController::class, 'comment'],     [\App\Middleware\AuthMiddleware::class]);

// Liên hệ
$router->get('/lien-he',                    [\App\Controllers\Web\ContactController::class, 'show']);
$router->post('/lien-he',                   [\App\Controllers\Web\ContactController::class, 'submit']);

// API JSON cho khung chat và các tiện ích phía trình duyệt
$router->get('/api/tro-ly',                 [\App\Controllers\Web\AssistantController::class, 'ask']);
$router->get('/api/goi-y-mon',              [\App\Controllers\Web\AssistantController::class, 'suggest']);
$router->get('/api/thuc-don',               [\App\Controllers\Web\AssistantController::class, 'menu']);
$router->get('/api/mon/{id}',               [\App\Controllers\Web\ProductController::class, 'quick']);

// Quản trị nội dung: banner, tin tức, bình luận (chủ tiệm); hộp thư liên hệ (chủ tiệm + nhân viên)
$router->get('/admin/banner',                       [\App\Controllers\Admin\BannerController::class, 'index'],   $adminOwner);
$router->get('/admin/banner/them',                  [\App\Controllers\Admin\BannerController::class, 'create'],  $adminOwner);
$router->post('/admin/banner/them',                 [\App\Controllers\Admin\BannerController::class, 'store'],   $adminOwner);
$router->get('/admin/banner/{id}/sua',              [\App\Controllers\Admin\BannerController::class, 'edit'],    $adminOwner);
$router->post('/admin/banner/{id}/sua',             [\App\Controllers\Admin\BannerController::class, 'update'],  $adminOwner);
$router->post('/admin/banner/{id}/xoa',             [\App\Controllers\Admin\BannerController::class, 'destroy'], $adminOwner);

$router->get('/admin/tin-tuc',                      [\App\Controllers\Admin\PostController::class, 'index'],   $adminOwner);
$router->get('/admin/tin-tuc/them',                 [\App\Controllers\Admin\PostController::class, 'create'],  $adminOwner);
$router->post('/admin/tin-tuc/them',                [\App\Controllers\Admin\PostController::class, 'store'],   $adminOwner);
$router->get('/admin/tin-tuc/{id}/sua',             [\App\Controllers\Admin\PostController::class, 'edit'],    $adminOwner);
$router->post('/admin/tin-tuc/{id}/sua',            [\App\Controllers\Admin\PostController::class, 'update'],  $adminOwner);
$router->post('/admin/tin-tuc/{id}/dang',           [\App\Controllers\Admin\PostController::class, 'publish'], $adminOwner);
$router->post('/admin/tin-tuc/{id}/xoa',            [\App\Controllers\Admin\PostController::class, 'destroy'], $adminOwner);

$router->get('/admin/binh-luan',                    [\App\Controllers\Admin\CommentController::class, 'index'],      $adminOwner);
$router->post('/admin/binh-luan/{id}/an-hien',      [\App\Controllers\Admin\CommentController::class, 'visibility'], $adminOwner);
$router->post('/admin/binh-luan/{id}/xoa',          [\App\Controllers\Admin\CommentController::class, 'destroy'],    $adminOwner);

$router->get('/admin/lien-he',                      [\App\Controllers\Admin\ContactController::class, 'index'],   $adminAll);
$router->get('/admin/lien-he/{id}',                 [\App\Controllers\Admin\ContactController::class, 'show'],    $adminAll);
$router->post('/admin/lien-he/{id}/xu-ly',          [\App\Controllers\Admin\ContactController::class, 'handled'], $adminAll);
$router->post('/admin/lien-he/{id}/xoa',            [\App\Controllers\Admin\ContactController::class, 'destroy'], $adminOwner);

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

// Khách: đánh giá món (chỉ món trong đơn đã hoàn tất của chính mình)
$router->post('/san-pham/{slug}/danh-gia',             [\App\Controllers\Web\ReviewController::class, 'store'], $commerceAuth);

// Khách: điểm & ưu đãi, đổi điểm lấy mã
$router->get('/tai-khoan/diem',                        [\App\Controllers\Web\LoyaltyController::class, 'index'],  $commerceAuth);
$router->post('/tai-khoan/doi-diem/{couponId}',        [\App\Controllers\Web\LoyaltyController::class, 'redeem'], $commerceAuth);

// Khách: sổ địa chỉ
$router->get('/tai-khoan/dia-chi',                     [\App\Controllers\Web\AddressController::class, 'index'],       $commerceAuth);
$router->post('/tai-khoan/dia-chi',                    [\App\Controllers\Web\AddressController::class, 'store'],       $commerceAuth);
$router->get('/tai-khoan/dia-chi/{id}/sua',            [\App\Controllers\Web\AddressController::class, 'edit'],        $commerceAuth);
$router->post('/tai-khoan/dia-chi/{id}/sua',           [\App\Controllers\Web\AddressController::class, 'update'],      $commerceAuth);
$router->post('/tai-khoan/dia-chi/{id}/xoa',           [\App\Controllers\Web\AddressController::class, 'destroy'],     $commerceAuth);
$router->post('/tai-khoan/dia-chi/{id}/mac-dinh',      [\App\Controllers\Web\AddressController::class, 'makeDefault'], $commerceAuth);

// Công khai: đơn thật gần đây cho thông báo "vừa có khách đặt" (không dữ liệu cá nhân, lưu đệm 60 giây)
$router->get('/api/don-hang-gan-day',                  [\App\Controllers\Web\RecentOrdersController::class, 'index']);

// Quản trị: đánh giá (chủ tiệm + nhân viên)
$router->get('/admin/danh-gia',                        [\App\Controllers\Admin\ReviewController::class, 'index'],  $commerceAll);
$router->post('/admin/danh-gia/{id}/an-hien',          [\App\Controllers\Admin\ReviewController::class, 'toggle'], $commerceAll);

// Quản trị: tính thử đơn bán tại quầy (khuyến mãi + mã giảm giá), trả JSON
$router->post('/admin/ban-hang/tinh-tien',             [\App\Controllers\Admin\PosController::class, 'preview'], $commerceAll);

// Quản trị: kho. Nhân viên xem tồn/sổ kho, tạo phiếu nhập và phiếu kiểm kho; còn lại chỉ chủ tiệm.
// "/them" phải đứng trước "/{id}" vì router khớp theo thứ tự khai báo.
$router->get('/admin/kho',                             [\App\Controllers\Admin\InventoryController::class, 'index'],             $commerceAll);
$router->get('/admin/kho/nha-cung-cap',                [\App\Controllers\Admin\InventoryController::class, 'suppliers'],         $commerceOwner);
$router->post('/admin/kho/nha-cung-cap/them',          [\App\Controllers\Admin\InventoryController::class, 'storeSupplier'],     $commerceOwner);
$router->get('/admin/kho/nha-cung-cap/{id}/sua',       [\App\Controllers\Admin\InventoryController::class, 'editSupplier'],      $commerceOwner);
$router->post('/admin/kho/nha-cung-cap/{id}/sua',      [\App\Controllers\Admin\InventoryController::class, 'updateSupplier'],    $commerceOwner);
$router->post('/admin/kho/nha-cung-cap/{id}/xoa',      [\App\Controllers\Admin\InventoryController::class, 'destroySupplier'],   $commerceOwner);
$router->get('/admin/kho/nguyen-lieu',                 [\App\Controllers\Admin\InventoryController::class, 'ingredients'],       $commerceOwner);
$router->post('/admin/kho/nguyen-lieu/them',           [\App\Controllers\Admin\InventoryController::class, 'storeIngredient'],   $commerceOwner);
$router->get('/admin/kho/nguyen-lieu/{id}',            [\App\Controllers\Admin\InventoryController::class, 'ledger'],            $commerceAll);
$router->get('/admin/kho/nguyen-lieu/{id}/sua',        [\App\Controllers\Admin\InventoryController::class, 'editIngredient'],    $commerceOwner);
$router->post('/admin/kho/nguyen-lieu/{id}/sua',       [\App\Controllers\Admin\InventoryController::class, 'updateIngredient'],  $commerceOwner);
$router->post('/admin/kho/nguyen-lieu/{id}/xoa',       [\App\Controllers\Admin\InventoryController::class, 'destroyIngredient'], $commerceOwner);
$router->get('/admin/kho/dinh-muc',                    [\App\Controllers\Admin\InventoryController::class, 'recipes'],           $commerceOwner);
$router->get('/admin/kho/dinh-muc/{productId}',        [\App\Controllers\Admin\InventoryController::class, 'editRecipe'],        $commerceOwner);
$router->post('/admin/kho/dinh-muc/{productId}',       [\App\Controllers\Admin\InventoryController::class, 'updateRecipe'],      $commerceOwner);
$router->get('/admin/kho/nhap-hang',                   [\App\Controllers\Admin\InventoryController::class, 'purchases'],         $commerceAll);
$router->get('/admin/kho/nhap-hang/them',              [\App\Controllers\Admin\InventoryController::class, 'createPurchase'],    $commerceAll);
$router->post('/admin/kho/nhap-hang/them',             [\App\Controllers\Admin\InventoryController::class, 'storePurchase'],     $commerceAll);
$router->get('/admin/kho/nhap-hang/{id}',              [\App\Controllers\Admin\InventoryController::class, 'showPurchase'],      $commerceAll);
$router->get('/admin/kho/kiem-kho',                    [\App\Controllers\Admin\InventoryController::class, 'counts'],            $commerceAll);
$router->get('/admin/kho/kiem-kho/them',               [\App\Controllers\Admin\InventoryController::class, 'createCount'],       $commerceAll);
$router->post('/admin/kho/kiem-kho/them',              [\App\Controllers\Admin\InventoryController::class, 'storeCount'],        $commerceAll);
$router->get('/admin/kho/kiem-kho/{id}',               [\App\Controllers\Admin\InventoryController::class, 'showCount'],         $commerceAll);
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
// ----- Hết giao diện -----

// ----- SEO -----
$router->get('/robots.txt',  [\App\Controllers\Web\SeoController::class, 'robots']);
$router->get('/sitemap.xml', [\App\Controllers\Web\SeoController::class, 'sitemap']);
