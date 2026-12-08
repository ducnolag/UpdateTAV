<?php
// Tạo tài khoản chủ tiệm đầu tiên (hoặc nâng một tài khoản sẵn có thành chủ tiệm).
// Chạy:  php database/create_owner.php <email> "<Họ tên>"
// Mật khẩu được sinh ngẫu nhiên và CHỈ IN RA MỘT LẦN ở đây; CSDL chỉ lưu bản băm.
// Chạy lại với cùng email sẽ đặt mật khẩu mới (dùng khi chủ tiệm mất mật khẩu và không nhận được email).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\ValidationException;
use App\Services\System\AdminStaffService;

if ($argc !== 3) {
    fwrite(STDERR, "Cách dùng: php database/create_owner.php <email> \"<Họ tên>\"\n");
    exit(1);
}

try {
    $result = (new AdminStaffService())->createOrPromoteOwner($argv[1], $argv[2]);
} catch (ValidationException $e) {
    fwrite(STDERR, 'Lỗi: ' . $e->getMessage() . "\n");
    exit(1);
}

echo $result['created']
    ? "Đã tạo tài khoản chủ tiệm.\n"
    : "Tài khoản đã tồn tại: đã nâng thành chủ tiệm và đặt mật khẩu mới.\n";
echo 'Email:    ' . mb_strtolower(trim($argv[1])) . "\n";
echo 'Mật khẩu: ' . $result['password'] . "\n";
echo "Hãy ghi lại mật khẩu ngay - nó không được lưu ở đâu khác. Đăng nhập tại /dang-nhap rồi đổi mật khẩu ở trang Tài khoản.\n";
