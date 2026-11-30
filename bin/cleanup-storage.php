<?php
// Dọn các file tạm mà website sinh ra trong storage/ để thư mục không lớn dần theo thời gian.
// Không đụng tới CSDL, ảnh tải lên hay bản sao lưu.
//
//   php bin/cleanup-storage.php
//   Đặt lịch: mỗi tuần một lần.
//
// Việc làm:
//   1. Xoá file đếm lượt của bộ giới hạn truy cập (storage/cache/ratelimit) không được ghi quá 1 ngày.
//      Khoảng tính lượt dài nhất là 10 phút, nên file cũ hơn 1 ngày chỉ còn chứa các lượt đã hết hiệu lực.
//   2. Xoay vòng file log: khi storage/logs/app.log vượt 5 MB thì đổi tên thành app-<ngày giờ>.log
//      và giữ 5 file cũ gần nhất.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

const RATE_FILE_MAX_AGE = 86400;        // giây
const LOG_MAX_BYTES     = 5 * 1048576;
const LOG_KEEP          = 5;

// 1. File đếm lượt đã hết hiệu lực
$deleted = 0;
foreach (glob(BASE_PATH . '/storage/cache/ratelimit/*.json') ?: [] as $file) {
    if (time() - (int) filemtime($file) > RATE_FILE_MAX_AGE && @unlink($file)) {
        $deleted++;
    }
}
echo "Đã xoá $deleted file đếm lượt hết hiệu lực.\n";

// 2. Xoay vòng log
$logDir = BASE_PATH . '/storage/logs';
$log    = $logDir . '/app.log';
$size   = is_file($log) ? (int) filesize($log) : 0;
if ($size > LOG_MAX_BYTES) {
    $archive = $logDir . '/app-' . date('Ymd-His') . '.log';
    if (@rename($log, $archive)) {
        printf("File log %.1f MB đã chuyển thành %s.\n", $size / 1048576, basename($archive));
    } else {
        fwrite(STDERR, "Không đổi tên được file log (có thể đang bị chương trình khác mở).\n");
    }
} else {
    printf("File log %.1f KB, chưa cần xoay vòng (ngưỡng %d MB).\n", $size / 1024, LOG_MAX_BYTES / 1048576);
}

$archives = glob($logDir . '/app-*.log') ?: [];
rsort($archives, SORT_STRING);
$removed = 0;
foreach (array_slice($archives, LOG_KEEP) as $old) {
    if (@unlink($old)) {
        $removed++;
    }
}
if ($removed > 0) {
    echo "Đã xoá $removed file log cũ (giữ " . LOG_KEEP . " file gần nhất).\n";
}
