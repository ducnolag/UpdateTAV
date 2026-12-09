<?php
// Khởi động ứng dụng: tự nạp lớp, đọc cấu hình, bật xử lý lỗi và session.

define('BASE_PATH', dirname(__DIR__));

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

App\Core\Env::load(BASE_PATH . '/.env');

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

// Listener của các mô-đun: mỗi file config/listeners/*.php gọi App\Core\Events::listen() (nạp theo thứ tự tên file).
// Nạp ở đây để cả website lẫn các lệnh bin/ đều có.
(static function (): void {
    foreach (glob(BASE_PATH . '/config/listeners/*.php') ?: [] as $file) {
        require $file;
    }
})();

App\Core\Session::start();
