<?php
namespace App\Services\Promotion;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Lịch lặp của một chương trình ưu đãi (mã giảm giá, khuyến mãi tự động, flash sale): đợt gốc [start, end) lặp lại
 * mỗi n ngày / tuần / tháng, giữ nguyên thời lượng, dừng sau ngày $until (nếu có). Lớp chỉ tính giờ của từng đợt;
 * không đọc hoặc thay đổi lượt sử dụng hay số suất.
 *
 * Lặp theo tháng lấy ngày của đợt gốc; tháng không có ngày đó (31/4, 29/2...) thì dùng ngày cuối tháng ('last')
 * hoặc bỏ qua tháng đó ('skip'). Các đợt luôn tính từ đợt gốc nên ngày 31 không bị "trôi" về 28, 30.
 */
final class RecurringSchedule
{
    public const UNITS = ['day' => 'ngày', 'week' => 'tuần', 'month' => 'tháng'];
    public const MAX_INTERVAL = 365;
    /** Số đợt tối đa được xét khi tìm đợt kế tiếp hoặc liệt kê đợt (chặn vòng lặp vô hạn). */
    private const MAX_INDEX = 100000;

    private DateTimeImmutable $start;
    private int $duration;
    private string $unit;
    private int $interval;
    private string $missingDay;
    private ?string $until;

    public function __construct(DateTimeImmutable $start, DateTimeImmutable $end, string $unit, int $interval, string $missingDay = 'last', ?string $until = null)
    {
        if ($end <= $start || !isset(self::UNITS[$unit]) || $interval < 1 || $interval > self::MAX_INTERVAL
            || !in_array($missingDay, ['last', 'skip'], true)) {
            throw new InvalidArgumentException('Lịch lặp không hợp lệ.');
        }
        if ($until !== null) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $until, $start->getTimezone());
            if (!$date || $date->format('Y-m-d') !== $until || $until < $start->format('Y-m-d')) {
                throw new InvalidArgumentException('Ngày kết thúc lặp không hợp lệ.');
            }
        }
        $this->start = $start;
        $this->duration = $end->getTimestamp() - $start->getTimestamp();
        $this->unit = $unit;
        $this->interval = $interval;
        $this->missingDay = $missingDay;
        $this->until = $until;
    }

    /**
     * Thời lượng một đợt dài hơn khoảng cách ngắn nhất giữa hai đợt liền nhau thì các đợt chồng lên nhau.
     * Lặp theo tháng tính khoảng cách ngắn nhất là 28 ngày mỗi tháng (tháng Hai).
     */
    public function overlapsItself(): bool
    {
        $days = ['day' => 1, 'week' => 7, 'month' => 28][$this->unit] * $this->interval;
        return $this->duration > $days * 86400;
    }

    /** Đợt thứ $index (0 là đợt gốc); null nếu tháng đó không có ngày gốc ('skip') hoặc đợt bắt đầu sau ngày dừng. */
    public function occurrence(int $index): ?array
    {
        if ($index < 0 || $index > self::MAX_INDEX) { throw new InvalidArgumentException('Chỉ số đợt không hợp lệ.'); }
        $start = $this->startOf($index);
        if ($start === null || $this->pastUntil($start)) { return null; }
        return ['start' => $start, 'end' => $this->endOf($start)];
    }

    /**
     * Đợt đầu tiên có chỉ số lớn hơn $after và chưa kết thúc tại $now; null nếu lịch đã hết (quá ngày dừng).
     *
     * @return array{index: int, start: DateTimeImmutable, end: DateTimeImmutable}|null
     */
    public function nextAfter(int $after, DateTimeImmutable $now): ?array
    {
        $index = max(0, $after + 1);
        if ($this->unit !== 'month') {
            // Ngày, tuần: nhảy thẳng tới đợt có thể còn chạy thay vì đếm từng đợt (trang lâu không ai mở)
            $period = ($this->unit === 'week' ? 7 : 1) * $this->interval * 86400;
            $passed = $now->getTimestamp() - $this->start->getTimestamp() - $this->duration;
            if ($passed >= 0) {
                $index = max($index, intdiv($passed, $period));
            }
        }
        for (; $index <= self::MAX_INDEX; $index++) {
            $start = $this->startOf($index);
            if ($start === null) { continue; }
            if ($this->pastUntil($start)) { return null; }
            $end = $this->endOf($start);
            if ($end > $now) {
                return ['index' => $index, 'start' => $start, 'end' => $end];
            }
        }
        return null;
    }

    /**
     * Các đợt (từ chỉ số $fromIndex) có phần nằm trong [$from, $to), tối đa $limit đợt: dùng để kiểm tra chồng giờ
     * và để hiện "các đợt sắp tới".
     *
     * @return array<int, array{index: int, start: DateTimeImmutable, end: DateTimeImmutable}>
     */
    public function windows(DateTimeImmutable $from, DateTimeImmutable $to, int $limit, int $fromIndex = 0): array
    {
        $found = [];
        $next  = $this->nextAfter($fromIndex - 1, $from);
        while ($next !== null && $next['start'] < $to && count($found) < $limit) {
            $found[] = $next;
            $next = $this->nextAfter($next['index'], $next['end']);
        }
        return $found;
    }

    private function startOf(int $index): ?DateTimeImmutable
    {
        $step = $index * $this->interval;
        if ($this->unit === 'month') {
            $month = $this->start->modify('first day of this month')->modify('+' . $step . ' months');
            $day = (int) $this->start->format('j');
            $last = (int) $month->format('t');
            if ($day > $last && $this->missingDay === 'skip') { return null; }
            return $month->setDate((int) $month->format('Y'), (int) $month->format('n'), min($day, $last));
        }
        return $this->start->modify('+' . ($step * ($this->unit === 'week' ? 7 : 1)) . ' days');
    }

    private function endOf(DateTimeImmutable $start): DateTimeImmutable
    {
        return $start->setTimestamp($start->getTimestamp() + $this->duration);
    }

    private function pastUntil(DateTimeImmutable $start): bool
    {
        return $this->until !== null && $start->format('Y-m-d') > $this->until;
    }
}
