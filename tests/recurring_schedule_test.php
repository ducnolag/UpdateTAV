<?php
// Kiểm thử lịch lặp của ưu đãi (tính đợt, đọc form), không dùng CSDL.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/helpers.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

use App\Core\ValidationException;
use App\Services\Promotion\RecurringPromotionService;
use App\Services\Promotion\RecurringSchedule;

$tz = new DateTimeZone('Asia/Ho_Chi_Minh');
$date = static fn (string $s) => new DateTimeImmutable($s, $tz);
$check = static function (bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } };
$fails = static function (callable $work, string $needle) use ($check): void {
    try { $work(); } catch (ValidationException $e) {
        $check(str_contains($e->getMessage(), $needle), 'Sai câu báo: ' . $e->getMessage());
        return;
    }
    throw new RuntimeException('Phải báo lỗi: ' . $needle);
};

// Tính đợt
$daily = new RecurringSchedule($date('2026-01-01 08:00'), $date('2026-01-01 10:00'), 'day', 3);
$check($daily->occurrence(2)['start']->format('Y-m-d H:i') === '2026-01-07 08:00', 'Lặp ba ngày.');
$weekly = new RecurringSchedule($date('2026-01-01 08:00'), $date('2026-01-02 10:00'), 'week', 2, 'last', '2026-01-29');
$check($weekly->occurrence(2)['end']->format('Y-m-d H:i') === '2026-01-30 10:00', 'Giữ thời lượng qua ngày.');
$check($weekly->occurrence(3) === null, 'Không bắt đầu sau ngày dừng.');
$monthly = new RecurringSchedule($date('2028-01-31 08:00'), $date('2028-01-31 10:00'), 'month', 1, 'last');
$check($monthly->occurrence(1)['start']->format('Y-m-d') === '2028-02-29', 'Ngày cuối tháng năm nhuận.');
$check($monthly->occurrence(2)['start']->format('Y-m-d') === '2028-03-31', 'Tháng tiếp theo lấy ngày gốc.');
$skip = new RecurringSchedule($date('2027-01-31 08:00'), $date('2027-01-31 10:00'), 'month', 1, 'skip');
$check($skip->occurrence(1) === null && $skip->occurrence(2)['start']->format('Y-m-d') === '2027-03-31', 'Bỏ tháng thiếu ngày.');

// Đợt kế tiếp
$next = $daily->nextAfter(0, $date('2026-01-01 12:00'));
$check($next['index'] === 1 && $next['start']->format('Y-m-d H:i') === '2026-01-04 08:00', 'Đợt kế tiếp sau đợt gốc.');
$next = $daily->nextAfter(0, $date('2026-03-01 09:00'));
$check($next['start']->format('Y-m-d H:i') === '2026-03-02 08:00' && $next['index'] === 20, 'Lâu không ai mở: nhảy tới đợt còn chạy.');
$next = $daily->nextAfter(0, $date('2026-01-07 09:00'));
$check($next['index'] === 2, 'Đợt đang chạy dở vẫn được mở (còn trong giờ).');
$check($weekly->nextAfter(2, $date('2026-01-31 00:00')) === null, 'Quá ngày dừng thì hết đợt.');
$next = $skip->nextAfter(0, $date('2027-02-15 00:00'));
$check($next['index'] === 2 && $next['start']->format('Y-m-d') === '2027-03-31', 'Bỏ tháng Hai khi tìm đợt kế tiếp.');
// "Dừng ngay" giữa đợt 1: đợt kế tiếp phải là đợt 2, không mở lại đợt 1
$next = $daily->nextAfter(1, $date('2026-01-04 09:00'));
$check($next['index'] === 2, 'Không mở lại đợt vừa dừng.');

// Liệt kê đợt
$windows = $daily->windows($date('2026-01-01 00:00'), $date('2026-01-10 00:00'), 10);
$check(count($windows) === 3 && $windows[2]['start']->format('Y-m-d') === '2026-01-07', 'Ba đợt trong 9 ngày (1, 4, 7).');
$check(count($daily->windows($date('2026-01-01 00:00'), $date('2027-01-01 00:00'), 5)) === 5, 'Giới hạn số đợt liệt kê.');
$check($daily->windows($date('2026-01-01 00:00'), $date('2026-01-10 00:00'), 10, 1)[0]['index'] === 1, 'Liệt kê từ đợt thứ hai.');

// Chồng giờ với chính nó
$check((new RecurringSchedule($date('2026-01-01 08:00'), $date('2026-01-02 09:00'), 'day', 1))->overlapsItself(), 'Đợt dài hơn một ngày mà lặp hằng ngày.');
$check(!(new RecurringSchedule($date('2026-01-01 00:00'), $date('2026-01-02 00:00'), 'day', 1))->overlapsItself(), 'Đúng một ngày thì không chồng.');
$check((new RecurringSchedule($date('2026-01-01 00:00'), $date('2026-01-30 00:00'), 'month', 1))->overlapsItself(), 'Đợt 29 ngày lặp hằng tháng có thể chồng (tháng Hai).');

// Đọc form
$check(RecurringPromotionService::parse([], '2026-01-01 08:00:00', '2026-01-01 10:00:00') === null, 'Không chọn lặp.');
$check(RecurringPromotionService::parse(['repeat_unit' => ''], '2026-01-01 08:00:00', '2026-01-01 10:00:00') === null, 'Chọn "Không lặp".');
$spec = RecurringPromotionService::parse(['repeat_unit' => 'week', 'repeat_interval' => '', 'repeat_missing_day' => 'skip', 'repeat_until' => '2026-03-01'],
    '2026-01-02 11:00:00', '2026-01-02 13:00:00');
$check($spec === ['unit' => 'week', 'interval' => 1, 'missing_day' => 'last', 'until' => '2026-03-01'], 'Khoảng lặp trống là 1; bỏ "tháng thiếu ngày" khi lặp theo tuần.');
$check(RecurringPromotionService::describe($spec) === 'Lặp hằng tuần, đợt cuối bắt đầu chậm nhất ngày 01/03/2026', 'Mô tả lịch hằng tuần.');
$spec = RecurringPromotionService::parse(['repeat_unit' => 'month', 'repeat_interval' => '2', 'repeat_missing_day' => 'skip'], '2026-01-31 00:00:00', '2026-01-31 23:59:00');
$check(RecurringPromotionService::describe($spec) === 'Lặp mỗi 2 tháng (tháng không có ngày đó thì bỏ qua)', 'Mô tả lịch theo tháng.');
$fails(fn () => RecurringPromotionService::parse(['repeat_unit' => 'year'], '2026-01-01 08:00:00', '2026-01-01 10:00:00'), 'Kiểu lặp không hợp lệ');
$fails(fn () => RecurringPromotionService::parse(['repeat_unit' => 'day', 'repeat_interval' => '0'], '2026-01-01 08:00:00', '2026-01-01 10:00:00'), 'từ 1 đến 365');
$fails(fn () => RecurringPromotionService::parse(['repeat_unit' => 'day', 'repeat_interval' => '1.5'], '2026-01-01 08:00:00', '2026-01-01 10:00:00'), 'từ 1 đến 365');
$fails(fn () => RecurringPromotionService::parse(['repeat_unit' => 'day', 'repeat_until' => '2026-02-30'], '2026-01-01 08:00:00', '2026-01-01 10:00:00'), 'Ngày dừng lặp không hợp lệ');
$fails(fn () => RecurringPromotionService::parse(['repeat_unit' => 'day', 'repeat_until' => '2025-12-31'], '2026-01-01 08:00:00', '2026-01-01 10:00:00'), 'không được trước ngày bắt đầu');
$fails(fn () => RecurringPromotionService::parse(['repeat_unit' => 'week'], '2026-01-01 08:00:00', '2026-01-31 10:00:00'), 'chồng lên nhau');

echo "OK\n";
