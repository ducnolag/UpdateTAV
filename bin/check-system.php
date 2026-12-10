<?php
// Kiểm tra máy chủ đã đủ điều kiện chạy website chưa. Chỉ đọc, không sửa gì.
// Dùng sau khi cài đặt, sau khi chuyển máy chủ, hoặc khi website báo lỗi mà chưa rõ nguyên nhân.
//
//   php bin/check-system.php
//
// Ba mức kết quả:
//   [OK]        đạt
//   [CẢNH BÁO]  website vẫn chạy nhưng thiếu một tính năng hoặc có rủi ro
//   [LỖI]       website không chạy được nếu chưa sửa
// Mã thoát: 0 khi không có lỗi, 1 khi có ít nhất một lỗi (để dùng trong script triển khai).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\System\DatabaseBackupService;
use App\Services\System\MigrationService;

$errors = $warnings = 0;

$ok = static function (string $message): void {
    echo '[OK]        ' . $message . "\n";
};
$warn = static function (string $message) use (&$warnings): void {
    $warnings++;
    echo '[CẢNH BÁO]  ' . $message . "\n";
};
$fail = static function (string $message) use (&$errors): void {
    $errors++;
    echo '[LỖI]       ' . $message . "\n";
};
$section = static function (string $title): void {
    echo "\n" . $title . "\n";
};

// ---------------------------------------------------------------- PHP
$section('PHP');
if (PHP_VERSION_ID >= 80000) {
    $ok('PHP ' . PHP_VERSION);
} else {
    $fail('PHP ' . PHP_VERSION . ': cần PHP 8.0 trở lên.');
}

// Extension bắt buộc: thiếu thì website không chạy
foreach (['pdo_mysql' => 'kết nối CSDL', 'mbstring' => 'xử lý chữ tiếng Việt', 'json' => 'trao đổi dữ liệu với trình duyệt'] as $ext => $purpose) {
    extension_loaded($ext) ? $ok("Extension $ext") : $fail("Thiếu extension $ext ($purpose).");
}
// Extension theo tính năng: thiếu thì chỉ tính năng đó không dùng được
$optional = [
    'curl'     => 'đăng nhập Google, tải ảnh lên Cloudinary',
    'openssl'  => 'gửi email qua SMTP có mã hoá',
    'fileinfo' => 'kiểm tra loại file khi tải ảnh lên',
    'zlib'     => 'sao lưu CSDL (bin/db-backup.php)',
    'zip'      => 'đóng gói ảnh (bin/media.php)',
];
foreach ($optional as $ext => $purpose) {
    extension_loaded($ext) ? $ok("Extension $ext") : $warn("Thiếu extension $ext: không dùng được $purpose.");
}
function_exists('imagewebp')
    ? $ok('Extension gd có hỗ trợ WebP')
    : $warn('Thiếu extension gd có WebP: không sinh được ảnh thu nhỏ (bin/images.php, ảnh tải lên ở quản trị).');

// ---------------------------------------------------------------- Cấu hình
$section('Cấu hình (.env)');
if (!is_file(BASE_PATH . '/.env')) {
    $fail('Chưa có file .env. Sao chép .env.example thành .env rồi điền thông tin.');
} else {
    $ok('Có file .env');
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'APP_URL'] as $key) {
        if ((string) env($key, '') === '') {
            $fail("Chưa khai $key trong .env.");
        }
    }
    if ((string) env('APP_KEY', '') === '') {
        $fail('Chưa khai APP_KEY: mã đặt lại mật khẩu và mã OTP không được bảo vệ.');
    } elseif (strlen((string) env('APP_KEY')) < 32) {
        $warn('APP_KEY ngắn hơn 32 ký tự, nên đặt một chuỗi ngẫu nhiên dài hơn.');
    } else {
        $ok('APP_KEY đã khai');
    }
    if (env('APP_DEBUG', 'false') === 'true') {
        $warn('APP_DEBUG đang bật: lỗi sẽ in chi tiết ra màn hình. Đặt false khi đưa lên máy chủ thật.');
    } else {
        $ok('APP_DEBUG đang tắt');
    }

    // Nhóm cấu hình theo tính năng: khai thiếu thì tính năng đó tắt
    $features = [
        'Đăng nhập Google'            => ['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET'],
        'Gửi email'                   => ['MAIL_HOST', 'MAIL_USERNAME', 'MAIL_PASSWORD'],
        'Lưu ảnh trên Cloudinary'     => ['CLOUDINARY_CLOUD_NAME', 'CLOUDINARY_API_KEY', 'CLOUDINARY_API_SECRET'],
        'Tự xác nhận tiền về (SePay)' => ['SEPAY_WEBHOOK_KEY'],
    ];
    foreach ($features as $feature => $keys) {
        $missing = array_values(array_filter($keys, static function (string $key): bool {
            return (string) env($key, '') === '';
        }));
        $missing ? $warn("$feature chưa bật (chưa khai " . implode(', ', $missing) . ').') : $ok("$feature đã cấu hình");
    }
}

// ---------------------------------------------------------------- CSDL
$section('Cơ sở dữ liệu');
$pdo = null;
try {
    $pdo = Database::pdo();
    $ok('Kết nối được CSDL ' . env('DB_NAME', 'tiem_an_vat') . ' (máy chủ ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . ')');
} catch (Throwable $e) {
    $fail('Không kết nối được CSDL: ' . $e->getMessage());
}

if ($pdo !== null) {
    // Đối chiếu danh sách bảng đang có với database/schema.sql
    preg_match_all('/^\s*CREATE TABLE\s+(?:IF NOT EXISTS\s+)?`?(\w+)`?/mi', (string) file_get_contents(BASE_PATH . '/database/schema.sql'), $m);
    $expected = $m[1];
    $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missing  = array_values(array_diff($expected, $existing));
    if ($missing) {
        $fail('Thiếu ' . count($missing) . '/' . count($expected) . ' bảng so với database/schema.sql: ' . implode(', ', $missing));
    } else {
        $ok('Đủ ' . count($expected) . ' bảng theo database/schema.sql');
    }

    // Lược đồ = database/schema.sql (mốc đầy đủ) + các file trong database/migrations/ (thay đổi sau mốc).
    // Còn file chưa áp nghĩa là mã nguồn mới hơn CSDL: website có thể lỗi ở các màn hình dùng cột / bảng mới.
    try {
        $migration = (new MigrationService())->status();
        if ($migration['unapplied']) {
            $fail(MigrationService::unappliedMessage($migration['unapplied']));
        } elseif ($migration['pending']) {
            $fail('Còn ' . count($migration['pending']) . ' file cập nhật CSDL chưa áp (' . implode(', ', $migration['pending'])
                . '). Sao lưu rồi chạy: php bin/migrate.php');
        } else {
            $ok('Lược đồ CSDL đã mới nhất: ' . count($migration['merged']) . ' thay đổi thuộc mốc database/schema.sql, '
                . (count($migration['applied']) - count($migration['merged'])) . ' file trong database/migrations');
        }
        if ($migration['invalid']) {
            $warn('File trong database/migrations đặt tên sai quy ước NNN_<mo-dun>_<mo-ta>.sql nên không được áp: ' . implode(', ', $migration['invalid']));
        }
    } catch (Throwable $e) {
        $fail('Không đọc được trạng thái cập nhật CSDL: ' . $e->getMessage());
    }

    try {
        $owners = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn();
        $owners > 0
            ? $ok("Có $owners tài khoản chủ tiệm")
            : $warn('Chưa có tài khoản chủ tiệm. Tạo bằng: php bin/create-owner.php <email> "<Họ tên>"');

        $products = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        $products > 0
            ? $ok("Có $products món trong thực đơn")
            : $warn('Thực đơn đang trống. Thêm món ở Quản trị > Sản phẩm, hoặc dựng CSDL mới bằng php bin/setup.php để có thực đơn ban đầu.');

        // Ảnh món lưu trên máy chủ (đường dẫn /uploads/...) mà file không còn
        $lost = 0;
        $urls = $pdo->query("SELECT image_url FROM products WHERE image_url LIKE '/uploads/%'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($urls as $url) {
            if (!is_file(BASE_PATH . '/public' . $url)) {
                $lost++;
            }
        }
        if ($lost > 0) {
            $warn("$lost/" . count($urls) . ' ảnh món không có file trong public/uploads. Giải nén ảnh bằng: php bin/media.php unpack <file.zip>');
        } elseif ($urls) {
            $ok('Đủ file cho ' . count($urls) . ' ảnh món lưu trên máy chủ');
        }
    } catch (Throwable $e) {
        // Bảng còn thiếu đã được báo ở trên
    }
}

// ---------------------------------------------------------------- Thư mục và file
$section('Thư mục và file');
foreach (['storage/logs', 'storage/cache', 'storage/backups', 'public/uploads'] as $dir) {
    $path = BASE_PATH . '/' . $dir;
    if (!is_dir($path)) {
        $warn("Chưa có thư mục $dir (website sẽ tự tạo nếu thư mục cha ghi được).");
    } elseif (!is_writable($path)) {
        $fail("Thư mục $dir không ghi được.");
    } else {
        $ok("Thư mục $dir ghi được");
    }
}

$log = BASE_PATH . '/storage/logs/app.log';
if (is_file($log) && filesize($log) > 5 * 1048576) {
    $warn(sprintf('File log đã %.1f MB. Dọn bằng: php bin/cleanup-storage.php', filesize($log) / 1048576));
}

$backups = (new DatabaseBackupService())->all();
if (!$backups) {
    $warn('Chưa có bản sao lưu CSDL nào. Tạo bằng: php bin/db-backup.php');
} else {
    $age = (int) floor((time() - $backups[0]['time']) / 86400);
    $age > 7
        ? $warn("Bản sao lưu CSDL gần nhất đã $age ngày. Nên đặt lịch chạy php bin/db-backup.php mỗi ngày.")
        : $ok('Bản sao lưu CSDL gần nhất: ' . $backups[0]['name']);
}

// ---------------------------------------------------------------- Kết quả
echo "\nKết quả: $errors lỗi, $warnings cảnh báo.\n";
exit($errors > 0 ? 1 : 0);
