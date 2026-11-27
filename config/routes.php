<?php
// Khai báo đường dẫn của ứng dụng. $router được tạo trong public/index.php.

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\CompatController;
use App\Controllers\HomeController;
use App\Middleware\AuthMiddleware;

$router->get('/', [HomeController::class, 'index']);

// ----- Tài khoản -----
$router->get('/dang-nhap',  [AuthController::class, 'showLogin']);
$router->post('/dang-nhap', [AuthController::class, 'login']);
$router->get('/dang-ky',    [AuthController::class, 'showRegister']);
$router->post('/dang-ky',   [AuthController::class, 'register']);
$router->post('/dang-xuat', [AuthController::class, 'logout']);

// Ảnh captcha (PHP GD) cho form đăng nhập/đăng ký/quên mật khẩu
$router->get('/captcha/{form}', [\App\Controllers\CaptchaController::class, 'image']);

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
$router->get('/san-pham',                 [\App\Controllers\ProductController::class, 'index']);
$router->get('/san-pham/danh-muc/{slug}', [\App\Controllers\ProductController::class, 'category']);
$router->get('/san-pham/{slug}',          [\App\Controllers\ProductController::class, 'show']);
// ----- Hết sản phẩm -----

// ----- Giỏ hàng -----
$router->get('/gio-hang',           [\App\Controllers\CartController::class, 'index']);
$router->post('/gio-hang/them',     [\App\Controllers\CartController::class, 'add']);
$router->post('/gio-hang/cap-nhat', [\App\Controllers\CartController::class, 'update']);
$router->post('/gio-hang/xoa',      [\App\Controllers\CartController::class, 'remove']);
$router->post('/gio-hang/xoa-het',  [\App\Controllers\CartController::class, 'clear']);
$router->post('/gio-hang/chon',     [\App\Controllers\CartController::class, 'pick']);   // chọn món để đặt (cả giỏ / một phần)
// ----- Hết giỏ hàng -----

// ----- Đặt hàng - thanh toán -----
$router->get('/thanh-toan',              [\App\Controllers\CheckoutController::class, 'show'],   [\App\Middleware\AuthMiddleware::class]);
$router->post('/thanh-toan',             [\App\Controllers\CheckoutController::class, 'place'],  [\App\Middleware\AuthMiddleware::class]);
$router->post('/thanh-toan/ma-giam-gia', [\App\Controllers\CheckoutController::class, 'coupon'], [\App\Middleware\AuthMiddleware::class]);

$router->get('/tai-khoan/don-hang',          [\App\Controllers\OrderController::class, 'index'],   [\App\Middleware\AuthMiddleware::class]);
$router->get('/don-hang/{code}',             [\App\Controllers\OrderController::class, 'show'],    [\App\Middleware\AuthMiddleware::class]);
$router->get('/don-hang/{code}/trang-thai',  [\App\Controllers\OrderController::class, 'status'],  [\App\Middleware\AuthMiddleware::class]);
$router->post('/don-hang/{code}/da-chuyen-khoan', [\App\Controllers\OrderController::class, 'notifyTransferred'], [\App\Middleware\AuthMiddleware::class]);
$router->post('/don-hang/{code}/huy',        [\App\Controllers\OrderController::class, 'cancel'],  [\App\Middleware\AuthMiddleware::class]);
$router->post('/don-hang/{code}/dat-lai',    [\App\Controllers\OrderController::class, 'reorder'], [\App\Middleware\AuthMiddleware::class]);

// Cổng VNPAY: ket-qua (trình duyệt quay về) và ipn (máy chủ VNPAY gọi) phải khai báo trước /{code}.
// Cả hai là GET, không cần đăng nhập: kết quả chỉ được tin khi chữ ký HMAC-SHA512 hợp lệ.
$router->get('/thanh-toan/vnpay/ket-qua', [\App\Controllers\VnpayController::class, 'return']);
$router->get('/thanh-toan/vnpay/ipn',     [\App\Controllers\VnpayController::class, 'ipn']);
$router->get('/thanh-toan/vnpay/{code}',  [\App\Controllers\VnpayController::class, 'pay'], [\App\Middleware\AuthMiddleware::class]);

// Webhook do máy chủ SePay gọi: không có CSRF token (tham số cuối = false), xác thực bằng khoá SEPAY_WEBHOOK_KEY
$router->post('/webhook/ngan-hang/sepay', [\App\Controllers\WebhookController::class, 'sepay'], [], false);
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
$router->get('/admin/san-pham/xuat-csv',            [\App\Controllers\Admin\CsvController::class, 'products'],     $adminOwner);
$router->post('/admin/san-pham/nhap-csv',           [\App\Controllers\Admin\CsvController::class, 'importPrices'], $adminOwner);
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
$router->get('/admin/don-hang/xuat-csv',                  [\App\Controllers\Admin\CsvController::class, 'orders'],           $adminAll);
$router->get('/admin/don-hang/thong-bao',                 [\App\Controllers\Admin\OrderController::class, 'pulse'],          $adminAll);
$router->get('/admin/don-hang/{id}',                      [\App\Controllers\Admin\OrderController::class, 'show'],           $adminAll);
$router->get('/admin/don-hang/{id}/in',                   [\App\Controllers\Admin\OrderController::class, 'receipt'],        $adminAll);
$router->post('/admin/don-hang/{id}/trang-thai',          [\App\Controllers\Admin\OrderController::class, 'status'],         $adminAll);
$router->post('/admin/don-hang/{id}/huy',                 [\App\Controllers\Admin\OrderController::class, 'cancel'],         $adminAll);
$router->post('/admin/don-hang/{id}/xac-nhan-thanh-toan', [\App\Controllers\Admin\OrderController::class, 'confirmPayment'], $adminAll);
$router->post('/admin/don-hang/{id}/hoan-tien',           [\App\Controllers\Admin\OrderController::class, 'refund'],         $adminAll);
$router->post('/admin/don-hang/{id}/phan-cong',           [\App\Controllers\Admin\OrderController::class, 'assign'],         $adminAll);

// Đối soát tiền COD người giao nộp về quầy
$router->get('/admin/tien-cod',                           [\App\Controllers\Admin\CodController::class, 'index'],   $adminAll);
$router->post('/admin/tien-cod/{id}/da-nhan',             [\App\Controllers\Admin\CodController::class, 'confirm'], $adminAll);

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

// Sao lưu dữ liệu: chỉ chủ tiệm
$router->get('/admin/sao-luu',          [\App\Controllers\Admin\BackupController::class, 'index'],    $adminOwner);
$router->post('/admin/sao-luu',         [\App\Controllers\Admin\BackupController::class, 'store'],    $adminOwner);
$router->get('/admin/sao-luu/{name}',   [\App\Controllers\Admin\BackupController::class, 'download'], $adminOwner);

// Nhật ký thao tác
$router->get('/admin/nhat-ky', [\App\Controllers\Admin\LogController::class, 'index'], $adminOwner);
// ----- Hết quản trị -----

// ----- Nhân viên giao hàng (vai trò shipper): chỉ thấy đơn được phân công cho mình -----
$shipperOnly = [new \App\Middleware\AdminMiddleware('shipper')];
$router->get('/giao-hang',                  [\App\Controllers\DeliveryController::class, 'index'],    $shipperOnly);
$router->post('/giao-hang/{id}/bat-dau',    [\App\Controllers\DeliveryController::class, 'start'],    $shipperOnly);
$router->post('/giao-hang/{id}/da-giao',    [\App\Controllers\DeliveryController::class, 'complete'], $shipperOnly);
$router->post('/giao-hang/{id}/that-bai',   [\App\Controllers\DeliveryController::class, 'fail'],     $shipperOnly);

// ----- Web API v1 (JSON). Không dùng session/cookie nên không cần CSRF (tham số cuối = false);
//       route cần đăng nhập xác thực bằng header "Authorization: Bearer <token>" (ApiAuthMiddleware). Xem docs/api.md -----
$api = [\App\Middleware\ApiAuthMiddleware::class];
$router->post('/api/v1/dang-nhap',        [\App\Controllers\Api\AuthApiController::class, 'login'],   [], false);
$router->post('/api/v1/dang-xuat',        [\App\Controllers\Api\AuthApiController::class, 'logout'],  $api, false);
$router->get('/api/v1/toi',               [\App\Controllers\Api\AuthApiController::class, 'me'],      $api);
$router->get('/api/v1/san-pham',          [\App\Controllers\Api\ProductApiController::class, 'index']);
$router->get('/api/v1/san-pham/{slug}',   [\App\Controllers\Api\ProductApiController::class, 'show']);
$router->get('/api/v1/don-hang',          [\App\Controllers\Api\OrderApiController::class, 'index'],  $api);
$router->get('/api/v1/don-hang/{code}',   [\App\Controllers\Api\OrderApiController::class, 'show'],   $api);
// ----- Hết Web API -----

// ----- Tương thích TẠM THỜI với các trang tĩnh cũ, xoá khi chuyển đổi xong -----
$router->get('/index.htm', [HomeController::class, 'index']);
$router->get('/data/product.json', [CompatController::class, 'productJson']);
$router->get('/src/components/header.htm', [CompatController::class, 'header']);
