<?php
// Tạo (hoặc đặt lại) các tài khoản DEMO cho từng vai trò, phục vụ chấm bài và kiểm thử.
// Chạy:  php database/seed_demo_accounts.php
// CHỈ dùng trên máy phát triển / môi trường demo. Không chạy trên website thật: mật khẩu demo là công khai.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

if (env('APP_ENV', 'local') === 'production') {
    fwrite(STDERR, "Đang ở môi trường production (APP_ENV=production): không tạo tài khoản demo.\n");
    exit(1);
}

$password = 'Demo@12345';
$accounts = [
    ['owner',    'Chủ tiệm (demo)',         'chutiem@demo.local',  '0900000001'],
    ['staff',    'Nhân viên quầy (demo)',   'quay@demo.local',     '0900000002'],
    ['shipper',  'Nhân viên giao (demo)',   'giaohang@demo.local', '0900000003'],
    ['customer', 'Khách hàng (demo)',       'khach@demo.local',    '0900000004'],
];

// Vai trò "shipper" chỉ có sau khi chạy migration; CSDL cũ thì bỏ qua tài khoản này
$roleColumn = (string) Database::run("SHOW COLUMNS FROM users LIKE 'role'")->fetch()['Type'];

$hash = password_hash($password, PASSWORD_DEFAULT);
foreach ($accounts as [$role, $name, $email, $phone]) {
    if (strpos($roleColumn, "'$role'") === false) {
        echo "Bỏ qua $email: CSDL chưa có vai trò '$role' (hãy chạy php database/migrate.php).\n";
        continue;
    }
    Database::run(
        'INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified_at)
         VALUES (?, ?, ?, ?, ?, \'active\', NOW())
         ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password_hash = VALUES(password_hash),
                                 role = VALUES(role), status = \'active\'',
        [$name, $email, $phone, $hash, $role]
    );
    printf("%-9s %-22s\n", $role, $email);
}
echo "Mật khẩu chung: $password\n";
Database::close();
