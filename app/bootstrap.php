<?php
// Khởi động ứng dụng: tự nạp lớp, đọc cấu hình, bật xử lý lỗi và session.

define('BASE_PATH', dirname(__DIR__));

if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    // Cách chính: autoload PSR-4 do Composer sinh ra (composer.json: "App\\" => "app/"),
    // đồng thời nạp thư viện bên ngoài (PHPMailer) và file hàm dùng chung app/helpers.php.
    require BASE_PATH . '/vendor/autoload.php';
} else {
    // Dự phòng khi máy chưa chạy "composer install": tự nạp lớp theo đúng quy ước PSR-4
    // (namespace App\Xxx\Yyy -> app/Xxx/Yyy.php). Khi đó Mailer dùng bộ gửi SMTP tự viết.
    spl_autoload_register(function (string $class): void {
        if (strncmp($class, 'App\\', 4) !== 0) {
            return;
        }
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
    require BASE_PATH . '/app/helpers.php';
}

App\Core\Env::load(BASE_PATH . '/.env');

// Đóng kết nối CSDL khi request kết thúc. Đăng ký lồng bên trong một hàm shutdown để chắc chắn chạy SAU CÙNG,
// sau cả các việc chạy ngầm defer() (gửi thư...) vốn cũng dùng register_shutdown_function và có thể cần CSDL.
register_shutdown_function(static function (): void {
    register_shutdown_function([App\Core\Database::class, 'close']);
});

date_default_timezone_set('Asia/Ho_Chi_Minh');
mb_internal_encoding('UTF-8');

$debug = env('APP_DEBUG', 'false') === 'true';
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/app.log');

set_exception_handler(function (Throwable $e) use ($debug): void {
    error_log($e);
    http_response_code(500);
    if ($debug) {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        App\Core\View::render('errors/500', [], null);
    }
});

App\Core\Session::start();
