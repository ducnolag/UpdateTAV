<?php
namespace App\Services\Promotion;

use App\Core\Database;
use App\Core\ValidationException;
use App\Repositories\Promotion\RecurringScheduleRepository;
use App\Services\System\ActivityLog;
use DateTimeImmutable;

/**
 * Lịch lặp của mã giảm giá, khuyến mãi tự động và flash sale.
 *
 * Mỗi chương trình có tối đa một lịch: lặp mỗi n ngày / tuần / tháng, có thể đặt ngày dừng lặp. Khung giờ chủ tiệm nhập
 * trong form là đợt gốc. Đợt hiện tại luôn nằm ở starts_at / ends_at của chương trình, nên phần tính tiền, trang Khuyến mãi,
 * giỏ hàng... đọc như chương trình thường. Khi đợt hiện tại kết thúc, rollDue() dời chương trình sang đợt kế tiếp:
 *  - mã giảm giá: dời giờ trên cùng dòng (giữ chữ mã), tổng lượt đã dùng về 0; lượt mỗi khách chỉ đếm lượt dùng trong đợt;
 *  - khuyến mãi tự động: dời giờ trên cùng dòng (khung giờ trong ngày, nếu có, vẫn áp trong từng đợt);
 *  - flash sale: tạo đợt mới chép tên, món, giá flash, số suất, giới hạn mỗi khách; số suất đã giữ / đã dùng bắt đầu từ 0.
 *    Đợt cũ giữ nguyên làm lịch sử (đơn cũ vẫn trỏ tới món của đợt cũ). Món đã ẩn, giá flash không còn thấp hơn giá thường
 *    hoặc món đang nằm trong đợt khác chồng giờ thì không chép; không còn món nào thì lịch dừng.
 *
 * rollDue() được gọi khi có người đọc dữ liệu ưu đãi (lần đầu trong mỗi request) và bằng bin/roll-recurring.php.
 */
class RecurringPromotionService
{
    public const TYPES = ['coupon' => 'mã giảm giá', 'promotion' => 'khuyến mãi', 'flash_sale' => 'flash sale'];
    /** Xét chồng giờ flash sale cho các đợt trong khoảng này (hoặc tới ngày dừng lặp nếu sớm hơn). */
    public const FLASH_HORIZON_DAYS = 366;
    private const FLASH_HORIZON_MAX = 400;

    private static bool $rolled = false;

    private RecurringScheduleRepository $repo;

    public function __construct(?RecurringScheduleRepository $repo = null)
    {
        $this->repo = $repo ?? new RecurringScheduleRepository();
    }

    // ------------------------------------------------------------------
    // Form quản trị
    // ------------------------------------------------------------------

    /**
     * Đọc các ô lịch lặp của form (repeat_unit, repeat_interval, repeat_missing_day, repeat_until) và kiểm tra với khung giờ
     * của đợt gốc. Trả null khi chọn "Không lặp".
     *
     * @return array{unit: string, interval: int, missing_day: string, until: ?string}|null
     */
    public static function parse(array $input, string $startsAt, string $endsAt): ?array
    {
        $unit = is_string($input['repeat_unit'] ?? null) ? trim($input['repeat_unit']) : '';
        if ($unit === '') {
            return null;
        }
        if (!isset(RecurringSchedule::UNITS[$unit])) {
            throw new ValidationException('Kiểu lặp không hợp lệ.');
        }
        $rawInterval = is_string($input['repeat_interval'] ?? null) ? trim($input['repeat_interval']) : '';
        if ($rawInterval === '') {
            $rawInterval = '1';
        }
        if (!ctype_digit($rawInterval) || (int) $rawInterval < 1 || (int) $rawInterval > RecurringSchedule::MAX_INTERVAL) {
            throw new ValidationException('Khoảng lặp phải là số nguyên từ 1 đến ' . RecurringSchedule::MAX_INTERVAL . '.');
        }
        $interval = (int) $rawInterval;
        $missing  = ($input['repeat_missing_day'] ?? 'last') === 'skip' ? 'skip' : 'last';
        $until    = is_string($input['repeat_until'] ?? null) ? trim($input['repeat_until']) : '';
        $until    = $until === '' ? null : $until;
        if ($until !== null) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $until);
            if (!$date || $date->format('Y-m-d') !== $until) {
                throw new ValidationException('Ngày dừng lặp không hợp lệ.');
            }
            if ($until < substr($startsAt, 0, 10)) {
                throw new ValidationException('Ngày dừng lặp không được trước ngày bắt đầu của đợt đầu tiên.');
            }
        }
        $spec = ['unit' => $unit, 'interval' => $interval, 'missing_day' => $unit === 'month' ? $missing : 'last', 'until' => $until];
        if (self::schedule($spec, $startsAt, $endsAt)->overlapsItself()) {
            throw new ValidationException(
                'Mỗi đợt đang dài hơn khoảng cách giữa hai đợt liền nhau (' . self::everyText($spec) . '), nên các đợt sẽ chồng lên nhau. '
                . 'Hãy rút ngắn giờ kết thúc của đợt đầu tiên hoặc tăng khoảng lặp.'
            );
        }
        return $spec;
    }

    /** Lưu (hoặc bỏ, khi $spec null) lịch của chương trình; khung giờ đang lưu của chương trình là đợt gốc. */
    public function save(string $type, int $targetId, ?array $spec, string $startsAt, string $endsAt): void
    {
        if ($spec === null) {
            $this->repo->delete($type, $targetId);
            return;
        }
        $this->repo->save($type, $targetId, $spec, $startsAt, $endsAt);
    }

    public function delete(string $type, int $targetId): void
    {
        $this->repo->delete($type, $targetId);
    }

    /** Lịch của một chương trình, dạng dùng cho form và danh sách (xem present()); null nếu không lặp. */
    public function forTarget(string $type, int $targetId): ?array
    {
        $row = $this->repo->find($type, $targetId);
        return $row === null ? null : self::present($row);
    }

    /**
     * @param int[] $targetIds
     * @return array<int, array> lịch (xem present()) theo id chương trình
     */
    public function forTargets(string $type, array $targetIds): array
    {
        return array_map([self::class, 'present'], $this->repo->findMany($type, $targetIds));
    }

    /**
     * @return array{unit: string, interval: int, missing_day: string, until: ?string, index: int, finished: bool,
     *               text: string, upcoming: string[]}
     */
    public static function present(array $row): array
    {
        $spec     = self::specOf($row);
        $index    = (int) $row['occurrence_index'];
        $finished = (bool) $row['is_finished'];
        $upcoming = [];
        if (!$finished) {
            $schedule = self::schedule($spec, (string) $row['base_starts_at'], (string) $row['base_ends_at']);
            $next = $schedule->nextAfter($index, new DateTimeImmutable());
            for ($i = 0; $next !== null && $i < 3; $i++) {
                $upcoming[] = $next['start']->format('H:i d/m/Y') . ' – ' . $next['end']->format('H:i d/m/Y');
                $next = $schedule->nextAfter($next['index'], $next['end']);
            }
        }
        return $spec + [
            'index'    => $index,
            'finished' => $finished,
            'text'     => self::describe($spec) . ($finished ? ' (đã hết đợt)' : ''),
            'upcoming' => $upcoming,
        ];
    }

    /** @return array{unit: string, interval: int, missing_day: string, until: ?string} từ một dòng recurring_schedules */
    private static function specOf(array $row): array
    {
        return [
            'unit' => (string) $row['repeat_unit'], 'interval' => (int) $row['repeat_interval'],
            'missing_day' => (string) $row['missing_day'], 'until' => $row['repeat_until'] === null ? null : (string) $row['repeat_until'],
        ];
    }

    /** "Lặp mỗi 2 tuần, đến hết 31/12/2026" / "Lặp hằng tháng (tháng thiếu ngày thì bỏ qua)". */
    public static function describe(array $spec): string
    {
        $text = 'Lặp ' . self::everyText($spec);
        if ($spec['unit'] === 'month') {
            $text .= $spec['missing_day'] === 'skip' ? ' (tháng không có ngày đó thì bỏ qua)' : ' (tháng không có ngày đó thì lấy ngày cuối tháng)';
        }
        if ($spec['until'] !== null) {
            $text .= ', đợt cuối bắt đầu chậm nhất ngày ' . date('d/m/Y', strtotime($spec['until']));
        }
        return $text;
    }

    private static function everyText(array $spec): string
    {
        $unit = RecurringSchedule::UNITS[$spec['unit']];
        return $spec['interval'] === 1 ? 'hằng ' . $unit : 'mỗi ' . $spec['interval'] . ' ' . $unit;
    }

    private static function schedule(array $spec, string $startsAt, string $endsAt): RecurringSchedule
    {
        return new RecurringSchedule(
            new DateTimeImmutable($startsAt), new DateTimeImmutable($endsAt),
            $spec['unit'], $spec['interval'], $spec['missing_day'], $spec['until']
        );
    }

    // ------------------------------------------------------------------
    // Flash sale: chồng giờ với các đợt sau
    // ------------------------------------------------------------------

    /**
     * Món của đợt flash sale (kể cả các đợt lặp sau, nếu có) không được chồng giờ với đợt khác có cùng món, kể cả các đợt
     * sẽ mở theo lịch lặp của đợt khác. Chỉ xét trong FLASH_HORIZON_DAYS ngày tới.
     *
     * @param array<int, string> $productNames tên món theo id món
     */
    public function assertFlashNoClash(array $productNames, string $startsAt, string $endsAt, ?array $spec, ?int $saleId): void
    {
        $productIds = array_keys($productNames);
        $now     = new DateTimeImmutable();
        $horizon = $now->modify('+' . self::FLASH_HORIZON_DAYS . ' days');
        $mine    = $this->flashWindows($spec, $startsAt, $endsAt, $now, $horizon);

        $others = [];
        foreach ($this->repo->flashWindowsWithProducts($productIds, $now->format('Y-m-d H:i:s'), $saleId) as $row) {
            $others[] = [(int) $row['product_id'], (string) $row['sale_name'], new DateTimeImmutable($row['starts_at']), new DateTimeImmutable($row['ends_at'])];
        }
        $seriesCache = [];
        foreach ($this->repo->flashSchedulesWithProducts($productIds, $saleId) as $row) {
            $key = (int) $row['id'];
            if (!isset($seriesCache[$key])) {
                $other = self::schedule(self::specOf($row), (string) $row['base_starts_at'], (string) $row['base_ends_at']);
                // Đợt hiện tại của lịch kia đã nằm trong flashWindowsWithProducts(); ở đây chỉ lấy các đợt sẽ mở sau
                $seriesCache[$key] = $other->windows($now, $horizon, self::FLASH_HORIZON_MAX, (int) $row['occurrence_index'] + 1);
            }
            foreach ($seriesCache[$key] as $window) {
                $others[] = [(int) $row['product_id'], (string) $row['sale_name'] . ' (đợt lặp lại)', $window['start'], $window['end']];
            }
        }

        foreach ($mine as $window) {
            foreach ($others as [$productId, $saleName, $start, $end]) {
                if (isset($productNames[$productId]) && $start < $window['end'] && $end > $window['start']) {
                    throw new ValidationException(
                        'Món "' . $productNames[$productId] . '" đã nằm trong đợt "' . $saleName . '" từ ' . $start->format('H:i d/m/Y')
                        . ' đến ' . $end->format('H:i d/m/Y') . ', chồng giờ với đợt ' . $window['start']->format('H:i d/m/Y')
                        . ($spec !== null ? ' trong lịch lặp của đợt này' : '') . '.'
                    );
                }
            }
        }
    }

    /** @return array<int, array{start: DateTimeImmutable, end: DateTimeImmutable}> */
    private function flashWindows(?array $spec, string $startsAt, string $endsAt, DateTimeImmutable $now, DateTimeImmutable $horizon): array
    {
        $first = ['start' => new DateTimeImmutable($startsAt), 'end' => new DateTimeImmutable($endsAt)];
        if ($spec === null) {
            return [$first];
        }
        return array_merge([$first], self::schedule($spec, $startsAt, $endsAt)->windows($first['end'], $horizon, self::FLASH_HORIZON_MAX, 1));
    }

    // ------------------------------------------------------------------
    // Dời sang đợt kế tiếp
    // ------------------------------------------------------------------

    /**
     * Dời mọi chương trình lặp đã hết đợt sang đợt kế tiếp. Chạy tối đa một lần mỗi request; bỏ qua khi đang ở trong giao
     * dịch của nơi gọi (lượt đọc trước đó trong cùng request đã dời rồi). Lỗi chỉ ghi log, không làm hỏng trang đang mở.
     *
     * @return int số lịch đã xử lý
     */
    public static function rollDue(bool $force = false): int
    {
        if (self::$rolled && !$force) {
            return 0;
        }
        self::$rolled = true;
        try {
            if (Database::pdo()->inTransaction()) {
                self::$rolled = false;
                return 0;
            }
            return (new self())->rollAll(new DateTimeImmutable());
        } catch (\Throwable $e) {
            error_log('Không dời được chương trình lặp sang đợt mới: ' . $e->getMessage());
            return 0;
        }
    }

    public function rollAll(DateTimeImmutable $now): int
    {
        $count = 0;
        foreach ($this->repo->due($now->format('Y-m-d H:i:s')) as $due) {
            try {
                if ($this->repo->transaction(fn (): bool => $this->rollOne((int) $due['id'], $now))) {
                    $count++;
                }
            } catch (\Throwable $e) {
                error_log('Không dời được lịch lặp #' . $due['id'] . ': ' . $e->getMessage());
            }
        }
        if ($count > 0) {
            FlashSaleService::resetCache();
        }
        return $count;
    }

    /** Dời một lịch (trong giao dịch). Trả false nếu lượt khác vừa dời xong hoặc đợt hiện tại chưa kết thúc. */
    private function rollOne(int $scheduleId, DateTimeImmutable $now): bool
    {
        $row = $this->repo->lock($scheduleId);
        if ($row === null || (int) $row['is_finished'] === 1) {
            return false;
        }
        $type   = (string) $row['target_type'];
        $target = $this->repo->targetWindow($type, (int) $row['target_id']);
        if ($target === null) {
            $this->repo->finish($scheduleId);       // chương trình đã bị xoá
            return true;
        }
        if ((string) $target['ends_at'] > $now->format('Y-m-d H:i:s')) {
            return false;
        }
        $schedule = self::schedule(self::specOf($row), (string) $row['base_starts_at'], (string) $row['base_ends_at']);
        $index    = (int) $row['occurrence_index'];
        $label    = self::TYPES[$type] . ' #' . $row['target_id'];

        // Flash sale: bỏ qua đợt không còn món nào chép được (vd món đang nằm trong đợt khác) và thử đợt sau, tối đa vài lần
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $next = $schedule->nextAfter($index, $now);
            if ($next === null) {
                $this->repo->finish($scheduleId);
                ActivityLog::record('recurring.finish', $type, (int) $row['target_id'], ucfirst($label) . ': hết đợt theo lịch lặp');
                return true;
            }
            $start = $next['start']->format('Y-m-d H:i:s');
            $end   = $next['end']->format('Y-m-d H:i:s');
            if ($type === 'coupon') {
                $this->repo->moveCoupon((int) $row['target_id'], $start, $end);
                $this->repo->advance($scheduleId, (int) $row['target_id'], $next['index']);
            } elseif ($type === 'promotion') {
                $this->repo->movePromotion((int) $row['target_id'], $start, $end);
                $this->repo->advance($scheduleId, (int) $row['target_id'], $next['index']);
            } else {
                $newId = $this->copyFlashSale((int) $row['target_id'], $start, $end);
                if ($newId === null) {
                    $index = $next['index'];
                    continue;
                }
                $this->repo->advance($scheduleId, $newId, $next['index']);
                ActivityLog::record('recurring.roll', 'flash_sale', $newId, 'Mở đợt lặp từ flash sale #' . $row['target_id'] . ': ' . $start . ' – ' . $end);
                return true;
            }
            ActivityLog::record('recurring.roll', $type, (int) $row['target_id'], ucfirst($label) . ' sang đợt mới: ' . $start . ' – ' . $end);
            return true;
        }
        // Năm đợt liền không chép được món nào: dừng lịch để không thử mãi
        $this->repo->finish($scheduleId);
        ActivityLog::record('recurring.finish', $type, (int) $row['target_id'], ucfirst($label) . ': dừng lặp vì không còn món nào đưa được vào đợt mới');
        return true;
    }

    /** Tạo đợt flash sale mới từ đợt cũ; null nếu không còn món nào hợp lệ cho khung giờ mới. */
    private function copyFlashSale(int $oldSaleId, string $startsAt, string $endsAt): ?int
    {
        $items = [];
        foreach ($this->repo->flashItemsToCopy($oldSaleId) as $item) {
            if ($item['status'] === 'hidden' || (int) $item['flash_price'] >= (int) $item['price']
                || $this->repo->flashProductBusy((int) $item['product_id'], $startsAt, $endsAt, $oldSaleId)) {
                continue;
            }
            $items[] = $item;
        }
        if (!$items) {
            return null;
        }
        return $this->repo->copyFlashSale($oldSaleId, $startsAt, $endsAt, $items);
    }
}
