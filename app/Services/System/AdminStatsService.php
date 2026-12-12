<?php
namespace App\Services\System;

use App\Models\Order;
use App\Repositories\System\AdminStatsRepository;

/**
 * Số liệu cho màn hình Thống kê và các ô doanh thu ở trang Tổng quan.
 * Chỉ gom và cộng các con số thật từ AdminStatsRepository; không có dữ liệu thì trả về mảng rỗng/0 để view hiện trạng thái trống.
 */
class AdminStatsService
{
    /** Số ngày mặc định của màn hình Thống kê (tham số stats_default_days, D-27). */
    public static function defaultDays(): int
    {
        return max(1, Settings::int('stats_default_days'));
    }

    /** Khoảng ngày dài nhất được xem và xuất CSV (tham số stats_max_days, dùng chung UC-7.5 và UC-7.10). */
    public static function maxDays(): int
    {
        return max(1, Settings::int('stats_max_days'));
    }

    /** Số món của bảng bán chạy (tham số stats_top_products). */
    public static function topLimit(): int
    {
        return max(1, Settings::int('stats_top_products'));
    }

    private AdminStatsRepository $repo;

    public function __construct(?AdminStatsRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminStatsRepository();
    }

    /**
     * Báo cáo cho một khoảng ngày. Tham số sai dạng thì dùng mặc định (số ngày gần nhất theo tham số);
     * "từ" lớn hơn "đến" thì đổi chỗ; khoảng dài hơn mức tối đa bị cắt bớt từ phía đầu và đánh dấu 'clamped'.
     *
     * @return array xem các khoá ở cuối hàm
     */
    public function report(string $fromInput, string $toInput): array
    {
        [$from, $to, $clamped] = $this->range($fromInput, $toInput);

        $channels = [];
        foreach ($this->repo->channels() as $channel) {
            $channels[$channel->id] = $channel;
        }

        // Khung dữ liệu: mọi ngày trong khoảng x mọi kênh, mặc định 0
        $days = [];
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $days[$d] = ['orders' => 0, 'revenue' => 0, 'fee' => 0, 'channels' => []];
        }
        $perChannel = [];
        foreach ($channels as $id => $channel) {
            $perChannel[$id] = [
                'orders' => 0, 'revenue' => 0, 'fee' => 0, 'net' => 0,
                'summary_days' => 0, 'detail_days' => 0,
            ];
        }
        $total = ['orders' => 0, 'revenue' => 0, 'fee' => 0, 'net' => 0];

        foreach ($this->repo->dailyByChannel($from, $to) as $row) {
            $day = $row['day'];
            $id  = (int) $row['channel_id'];
            if (!isset($days[$day], $perChannel[$id])) {
                continue;
            }
            $orders  = (int) $row['orders'];
            $revenue = (int) $row['revenue'];
            $fee     = (int) $row['fee'];

            $days[$day]['channels'][$id] = ['orders' => $orders, 'revenue' => $revenue, 'fee' => $fee, 'source' => $row['source']];
            $days[$day]['orders']  += $orders;
            $days[$day]['revenue'] += $revenue;
            $days[$day]['fee']     += $fee;

            $perChannel[$id]['orders']  += $orders;
            $perChannel[$id]['revenue'] += $revenue;
            $perChannel[$id]['fee']     += $fee;
            $perChannel[$id]['net']     += $revenue - $fee;
            $perChannel[$id][$row['source'] === 'summary' ? 'summary_days' : 'detail_days']++;

            $total['orders']  += $orders;
            $total['revenue'] += $revenue;
            $total['fee']     += $fee;
            $total['net']     += $revenue - $fee;
        }

        // Phương thức thanh toán: đơn của tiệm theo phương thức đã chọn; toàn bộ doanh thu sàn là "Thanh toán qua sàn"
        $payments     = [];
        $platformPaid = ['orders' => 0, 'revenue' => 0];
        foreach ($channels as $id => $channel) {
            if ($channel->isPlatform()) {
                $platformPaid['orders']  += $perChannel[$id]['orders'];
                $platformPaid['revenue'] += $perChannel[$id]['revenue'];
            }
        }
        foreach ($this->repo->ownPaymentSplit($from, $to) as $row) {
            $payments[] = [
                'label'   => Order::PAYMENT_METHOD_LABELS[$row['payment_method']] ?? $row['payment_method'],
                'orders'  => (int) $row['orders'],
                'revenue' => (int) $row['revenue'],
            ];
        }
        if ($platformPaid['orders'] > 0 || $platformPaid['revenue'] > 0) {
            $payments[] = ['label' => Order::PAYMENT_METHOD_LABELS['channel']] + $platformPaid;
        }
        usort($payments, static function (array $a, array $b): int { return $b['revenue'] <=> $a['revenue']; });

        $status    = $this->repo->statusCounts($from, $to);
        $recorded  = array_sum($status);
        $cancelled = $status['cancelled'] ?? 0;

        // Doanh thu trước hoàn, đã hoàn, sau hoàn (D-89) và lãi gộp ước tính = sau hoàn - giá vốn món lúc bán (D-69)
        $refunded = min($total['revenue'], $this->repo->refundedOfCompleted($from, $to));
        $after    = $total['revenue'] - $refunded;
        $cost     = $this->repo->costOfCompleted($from, $to);
        $summaryRevenue = 0;
        foreach ($days as $row) {
            foreach ($row['channels'] as $part) {
                if ($part['source'] === 'summary') {
                    $summaryRevenue += $part['revenue'];
                }
            }
        }
        return [
            'from'       => $from,
            'to'         => $to,
            'channels'   => $channels,
            'days'       => $days,                 // 'Y-m-d' => orders, revenue, fee, channels[id => orders, revenue, fee, source]
            'perChannel' => $perChannel,           // id kênh => orders, revenue, fee, net, summary_days, detail_days
            'total'      => $total,
            'average'    => $total['orders'] > 0 ? (int) round($total['revenue'] / $total['orders']) : 0,
            'clamped'    => $clamped,              // true: khoảng người dùng chọn dài quá mức tối đa nên đã bị cắt bớt
            'maxDays'    => self::maxDays(),
            'topLimit'   => self::topLimit(),
            'topByQuantity' => $this->castTop($this->repo->topProducts($from, $to, 'quantity', self::topLimit())),
            'topByRevenue'  => $this->castTop($this->repo->topProducts($from, $to, 'revenue', self::topLimit())),
            'payments'   => $payments,
            'cancel'     => [
                'recorded'  => $recorded,           // số đơn được ghi chi tiết trong hệ thống (mọi trạng thái)
                'cancelled' => $cancelled,
                'rate'      => $recorded > 0 ? round($cancelled * 100 / $recorded, 1) : 0.0,
            ],
            'hasData'    => $total['orders'] > 0 || $recorded > 0,
            // Doanh thu trước hoàn / đã hoàn / sau hoàn của nhóm đơn hoàn tất (D-89)
            'revenue'    => ['before' => $total['revenue'], 'refunded' => $refunded, 'after' => $after],
            // Tổng kết sàn không có danh sách món nên không có giá vốn tương ứng.
            'cost'       => [
                'missing'         => $cost['missing'],
                'cogs'            => $cost['missing'] > 0 ? null : $cost['cogs'],
                'gross'           => $cost['missing'] > 0 ? null : $after - $cost['cogs'],
                'summary_revenue' => $summaryRevenue,
            ],
        ];
    }

    /**
     * Doanh thu HÔM NAY của các đơn hoàn tất đã thanh toán.
     *
     * @return array{orders: int, revenue: int}
     */
    public function today(): array
    {
        $today = date('Y-m-d');
        $day   = ['orders' => 0, 'revenue' => 0];
        foreach ($this->repo->dailyByChannel($today, $today) as $row) {
            $day['orders']  += (int) $row['orders'];
            $day['revenue'] += (int) $row['revenue'];
        }
        return $day;
    }

    /**
     * Chỉ số doanh thu cho các ô tổng quan và món bán chạy tháng này.
     *
     * @return array{today: array{orders: int, revenue: int}, week: array{orders: int, revenue: int},
     *               month: array{orders: int, revenue: int}, topProducts: array[]}
     */
    public function dashboardPeriods(): array
    {
        $today     = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $monthStart = date('Y-m-01');
        $totals = [
            'today' => ['orders' => 0, 'revenue' => 0],
            'week'  => ['orders' => 0, 'revenue' => 0],
            'month' => ['orders' => 0, 'revenue' => 0],
        ];

        foreach ($this->repo->completedTotalsByDay(min($weekStart, $monthStart), $today) as $row) {
            $day = $row['day'];
            $value = ['orders' => (int) $row['orders'], 'revenue' => (int) $row['revenue']];
            if ($day === $today) {
                $totals['today']['orders'] += $value['orders'];
                $totals['today']['revenue'] += $value['revenue'];
            }
            if ($day >= $weekStart) {
                $totals['week']['orders'] += $value['orders'];
                $totals['week']['revenue'] += $value['revenue'];
            }
            if ($day >= $monthStart) {
                $totals['month']['orders'] += $value['orders'];
                $totals['month']['revenue'] += $value['revenue'];
            }
        }

        return $totals + [
            'topProducts' => $this->castTop($this->repo->topProducts($monthStart, $today, 'quantity', 5)),
        ];
    }

    // ------------------------------------------------------------------

    /**
     * @return array{0: string, 1: string, 2: bool} [from, to, clamped]: from <= to dạng 'Y-m-d', không dài quá mức tối đa;
     *         clamped = true khi khoảng người dùng chọn dài quá nên "từ ngày" đã bị dời lại
     */
    public function range(string $fromInput, string $toInput): array
    {
        $today = date('Y-m-d');
        $to    = self::dateOrNull($toInput) ?? $today;
        $from  = self::dateOrNull($fromInput) ?? date('Y-m-d', strtotime($to . ' -' . (self::defaultDays() - 1) . ' days'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $earliest = date('Y-m-d', strtotime($to . ' -' . (self::maxDays() - 1) . ' days'));
        return [max($from, $earliest), $to, $from < $earliest];
    }

    /** Ngày dạng 'Y-m-d' hợp lệ (năm 2020-2100), sai dạng trả null. */
    public static function dateOrNull(string $value): ?string
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }
        $year = (int) $date->format('Y');
        return $year >= 2020 && $year <= 2100 ? $value : null;
    }

    private function castTop(array $rows): array
    {
        $list = [];
        foreach ($rows as $row) {
            $list[] = ['name' => $row['name'], 'quantity' => (int) $row['quantity'], 'revenue' => (int) $row['revenue']];
        }
        return $list;
    }
}
