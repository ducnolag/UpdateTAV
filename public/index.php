<?php
// Cổng vào duy nhất của website (front controller).

// Khi chạy bằng "php -S", để server tự trả file tĩnh (css, js, ảnh) nếu file tồn tại.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\Api\ApiController;
use App\Services\System\MaintenanceMode;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = $_SERVER['REQUEST_URI'] ?? '/';
$isApi  = ApiController::handles($uri);

// Web API chỉ đọc (UC-7.9): phương thức khác GET nhận 405 dạng JSON, trước cả khi tìm route
if ($isApi && $method !== 'GET') {
    ApiController::methodNotAllowed();
}

// Chế độ bảo trì (UC-7.7): đang khôi phục CSDL thì tạm ngưng nhận thao tác ghi ở cả trang khách lẫn trang quản trị.
// Yêu cầu chỉ đọc (GET) vẫn được phục vụ; nếu đọc lỗi vì CSDL đang dở dang thì hiện trang bảo trì thay cho trang lỗi.
$maintenance     = MaintenanceMode::isActive();
$showMaintenance = static function () use ($isApi): void {
    if ($isApi) {
        ApiController::stateless();
        ApiController::fail('maintenance', 'Hệ thống đang bảo trì. Hãy thử lại sau ít phút.', ['Retry-After' => '120']);
    }
    http_response_code(503);
    header('Retry-After: 120');
    header('Cache-Control: no-store');
    $wantsJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Hệ thống đang bảo trì, tạm ngưng nhận thao tác. Hãy thử lại sau ít phút.'], JSON_UNESCAPED_UNICODE);
    } else {
        App\Core\View::render('errors/maintenance', [], null);
    }
};
if ($maintenance && !in_array($method, ['GET', 'HEAD'], true)) {
    $showMaintenance();
    exit;
}

$router = new App\Core\Router();
require BASE_PATH . '/config/routes.php';

if (!$maintenance && !$isApi) {
    $router->dispatch($method, $uri);
    return;
}

// Web API và mọi request trong lúc bảo trì: giữ đầu ra trong bộ đệm để khi có lỗi vẫn trả được đúng dạng
// (JSON có mã lỗi cho API, trang bảo trì cho trang web) thay vì trang lỗi HTML dở dang.
$level = ob_get_level();
ob_start();
try {
    $router->dispatch($method, $uri);
} catch (Throwable $e) {
    while (ob_get_level() > $level) {
        ob_end_clean();
    }
    error_log($e);
    if ($maintenance) {
        $showMaintenance();
    } else {
        ApiController::stateless();
        ApiController::fail('server_error', 'Máy chủ gặp lỗi khi xử lý yêu cầu. Hãy thử lại sau.');
    }
    exit;
}
while (ob_get_level() > $level) {
    ob_end_flush();
}
