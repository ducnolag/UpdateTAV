<?php
namespace App\Services\System;


use App\Services\Catalog\InventoryService;
use App\Models\Order;
use App\Repositories\System\AdminStatsRepository;

/**
 * Số liệu cho màn hình Thống kê và các ô doanh thu ở trang Tổng quan.
 * Chỉ gom và cộng các con số thật từ AdminStatsRepository; không có dữ liệu thì trả về mảng rỗng/0 để view hiện trạng thái trống.
 */
class AdminStatsService
{
    public const DEFAULT_DAYS = 30;
    public const MAX_DAYS     = 366;
    private const TOP_LIMIT   = 10;

    private AdminStatsRepository $repo;

    public function __construct(?AdminStatsRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminStatsRepository();
    }

    /**
     * Báo cáo cho một khoảng ngày. Tham số sai dạng thì dùng mặc định (30 ngày gần nhất);
     * khoảng dài hơn MAX_DAYS ngày bị cắt bớt từ phía đầu.
     *
     * @return array xem các khoá ở cuối hàm
     */
    public function report(string $fromInput, string $toInput): array
    {
        [$from, $to] = $this->range($fromInput, $toInput);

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
            $perChannel[$id] = ['orders' => 0, 'revenue' => 0, 'fee' => 0, 'net' => 0, 'summary_days' => 0, 'detail_days' => 0];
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

        return [
            'from'       => $from,
            'to'         => $to,
            'channels'   => $channels,
            'days'       => $days,                 // 'Y-m-d' => orders, revenue, fee, channels[id => orders, revenue, fee, source]
            'perChannel' => $perChannel,           // id kênh => orders, revenue, fee, net, summary_days, detail_days
            'total'      => $total,
            'average'    => $total['orders'] > 0 ? (int) round($total['revenue'] / $total['orders']) : 0,
            'topByQuantity' => $this->castTop($this->repo->topProducts($from, $to, 'quantity', self::TOP_LIMIT)),
            'topByRevenue'  => $this->castTop($this->repo->topProducts($from, $to, 'revenue', self::TOP_LIMIT)),
            'payments'   => $payments,
            'cancel'     => [
                'recorded'  => $recorded,           // số đơn được ghi chi tiết trong hệ thống (mọi trạng thái)
                'cancelled' => $cancelled,
                'rate'      => $recorded > 0 ? round($cancelled * 100 / $recorded, 1) : 0.0,
            ],
            'hasData'    => $total['orders'] > 0 || $recorded > 0,
            // Giá vốn và lãi gộp ước tính của các đơn hoàn tất ghi chi tiết (chỉ món có định mức), xem InventoryService::costSummary()
            'cost'       => (new InventoryService())->costSummary($from, $to),
        ];
    }

    /**
     * Số liệu doanh thu cho trang Tổng quan của chủ tiệm: hôm nay và 7 ngày gần nhất (gồm hôm nay).
     *
     * @return array{today: array{orders: int, revenue: int, net: int}, week: array{orders: int, revenue: int, net: int},
     *               days: array<string, int>} days: 'Y-m-d' => doanh thu
     */
    public function dashboard(): array
    {
        $today  = date('Y-m-d');
        $report = $this->report(date('Y-m-d', strtotime($today . ' -6 days')), $today);
        $day    = $report['days'][$today];

        $series = [];
        foreach ($report['days'] as $date => $row) {
            $series[$date] = $row['revenue'];
        }
        return [
            'today' => ['orders' => $day['orders'], 'revenue' => $day['revenue'], 'net' => $day['revenue'] - $day['fee']],
            'week'  => ['orders' => $report['total']['orders'], 'revenue' => $report['total']['revenue'], 'net' => $report['total']['net']],
            'days'  => $series,
        ];
    }

    // ------------------------------------------------------------------

    /** @return array{0: string, 1: string} [from, to] dạng 'Y-m-d', from <= to, không dài quá MAX_DAYS ngày */
    private function range(string $fromInput, string $toInput): array
    {
        $today = date('Y-m-d');
        $to    = $this->dateOrNull($toInput) ?? $today;
        $from  = $this->dateOrNull($fromInput) ?? date('Y-m-d', strtotime($to . ' -' . (self::DEFAULT_DAYS - 1) . ' days'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $earliest = date('Y-m-d', strtotime($to . ' -' . (self::MAX_DAYS - 1) . ' days'));
        return [max($from, $earliest), $to];
    }

    private function dateOrNull(string $value): ?string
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
