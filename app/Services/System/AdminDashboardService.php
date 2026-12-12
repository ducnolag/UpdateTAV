<?php
namespace App\Services\System;

use App\Models\User;
use App\Repositories\System\AdminStatsRepository;
use App\Services\Catalog\InventoryService;
use App\Services\Order\AdminOrderService;
use App\Services\Order\CodHandoverService;
use App\Services\Pos\AdminSummaryService;
use App\Services\Support\ContactService;

/**
 * Số liệu của trang Tổng quan (UC-7.11): các ô việc cần làm theo vai trò, tính theo hiện trạng và ngày hiện tại.
 *  - Nhân viên: đơn chờ xác nhận, đơn chờ xác nhận chuyển khoản, đơn giao thất bại, liên hệ mới, tiền COD chưa bàn giao.
 *  - Nhân viên kho: nguyên liệu dưới mức tối thiểu.
 *  - Chủ tiệm: thêm doanh thu hôm nay/tuần/tháng, tổng số đơn, đơn hoàn tất, món bán chạy và số đơn theo kênh.
 * Nhân viên, nhân viên kho không nhận số liệu doanh thu (không chỉ ẩn ở view: không có trong dữ liệu trả về).
 * Một nguồn số liệu lỗi thì ô đó hiện 0 và lỗi được ghi log, các ô khác vẫn hiện.
 */
class AdminDashboardService
{
    private ?array $salesSummary = null;

    /** Số giây giữa hai lần trình duyệt hỏi lại số liệu (tham số dashboard_refresh_seconds, mặc định 60; D-27). */
    public static function refreshSeconds(): int
    {
        return max(10, Settings::int('dashboard_refresh_seconds'));
    }

    /**
     * Các ô của một vai trò, theo thứ tự hiển thị.
     *
     * @return array<string, array{label: string, icon: string, href: string, value: int, text: string, sub: ?string}>
     *         khoá = mã ô; text = giá trị đã định dạng để in (số hoặc tiền)
     */
    public function tiles(?string $role): array
    {
        $isOwner = $role === User::ROLE_OWNER;
        $tiles   = [];

        if ($isOwner || $role === User::ROLE_STAFF) {
            $pulse = $this->safe(static function (): array {
                return (new AdminOrderService())->pulse();
            }, []) + ['pending' => 0, 'notified' => 0, 'failed' => 0];
            $tiles['pending']  = $this->count('Đơn chờ xác nhận', 'fa-hourglass-half', '/admin/don-hang?trang-thai=pending', (int) $pulse['pending']);
            $tiles['transfer'] = $this->count('Đơn chờ xác nhận chuyển khoản', 'fa-money-bill-transfer', '/admin/don-hang?cho-kiem-tra=1', (int) $pulse['notified']);
            $tiles['failed']   = $this->count('Đơn giao thất bại', 'fa-triangle-exclamation', '/admin/don-hang?trang-thai=failed', (int) $pulse['failed']);
            $tiles['contacts'] = $this->count('Liên hệ mới', 'fa-envelope', '/admin/lien-he', (int) $this->safe(static function (): int {
                return (new ContactService())->countNew();
            }, 0));
            $tiles['cod'] = $this->money('Tiền COD chưa bàn giao', 'fa-hand-holding-dollar', '/admin/tien-cod', (int) $this->safe(static function (): int {
                return (int) ((new CodHandoverService())->outstanding()['held'] ?? 0);
            }, 0));
        }

        if ($isOwner || $role === User::ROLE_WAREHOUSE) {
            $tiles['low_stock'] = $this->count('Nguyên liệu dưới mức tối thiểu', 'fa-boxes-stacked', '/admin/kho', (int) $this->safe(static function (): int {
                return (int) (new InventoryService())->lowStock(1)['total'];
            }, 0));
        }

        if ($isOwner) {
            $today = date('Y-m-d');
            $sales = $this->salesSummary();
            $ordersToday = (int) $this->safe(static function (): int {
                return array_sum((new AdminStatsRepository())->todayOrdersByChannel());
            }, 0);

            $tiles['orders_today'] = $this->count('Đơn đặt hôm nay', 'fa-receipt', '/admin/don-hang?tu=' . $today . '&den=' . $today, $ordersToday);
            $tiles['orders_today']['sub'] = 'Mọi trạng thái, kể cả huỷ';
            $tiles['completed_today'] = $this->count('Đơn hoàn tất hôm nay', 'fa-circle-check', '/admin/thong-ke?tu=' . $today . '&den=' . $today, $sales['today']['orders']);
            $tiles['completed_today']['sub'] = 'Đơn hoàn tất đã thanh toán';
            $tiles['revenue'] = $this->money('Doanh thu hôm nay', 'fa-coins', '/admin/thong-ke?tu=' . $today . '&den=' . $today, $sales['today']['revenue']);
            $tiles['revenue']['sub'] = number_format($sales['today']['orders'], 0, ',', '.') . ' đơn hoàn tất đã thanh toán';
            $tiles['revenue_week'] = $this->money('Doanh thu tuần này', 'fa-calendar-week', '/admin/thong-ke?tu=' . date('Y-m-d', strtotime('monday this week')) . '&den=' . $today, $sales['week']['revenue']);
            $tiles['revenue_week']['sub'] = 'Từ thứ Hai đến hôm nay';
            $tiles['revenue_month'] = $this->money('Doanh thu tháng này', 'fa-calendar-days', '/admin/thong-ke?tu=' . date('Y-m-01') . '&den=' . $today, $sales['month']['revenue']);
            $tiles['revenue_month']['sub'] = 'Từ đầu tháng đến hôm nay';
            $tiles['missing'] = $this->count('Chưa nhập tổng kết sàn', 'fa-calendar-xmark', '/admin/tong-ket-san', count($this->missingSummaries()));
        }

        return $tiles;
    }

    /** Món bán chạy trong tháng hiện tại (chỉ chủ tiệm). */
    public function topProducts(): array
    {
        return $this->salesSummary()['topProducts'];
    }

    /**
     * Số đơn đặt hôm nay theo kênh bán (chỉ chủ tiệm): mọi kênh đang bật, kênh chưa có đơn hiện 0.
     *
     * @return array<int, array{id: int, name: string, orders: int, href: string}>
     */
    public function channelOrders(): array
    {
        return $this->safe(static function (): array {
            $repo   = new AdminStatsRepository();
            $counts = $repo->todayOrdersByChannel();
            $today  = date('Y-m-d');
            $list   = [];
            foreach ($repo->channels() as $channel) {
                if (!$channel->isActive && !isset($counts[$channel->id])) {
                    continue;
                }
                $list[] = [
                    'id'     => $channel->id,
                    'name'   => $channel->name,
                    'orders' => $counts[$channel->id] ?? 0,
                    'href'   => '/admin/don-hang?kenh=' . $channel->id . '&tu=' . $today . '&den=' . $today,
                ];
            }
            return $list;
        }, []);
    }

    /**
     * Các (ngày, sàn) chưa nhập tổng kết, cho lời nhắc của chủ tiệm: xem AdminSummaryService::missing().
     *
     * @return array<int, array{date: string, channel: \App\Models\SalesChannel}>
     */
    public function missingSummaries(): array
    {
        static $missing = null;
        if ($missing === null) {
            $missing = $this->safe(static function (): array {
                return (new AdminSummaryService())->missing();
            }, []);
        }
        return $missing;
    }

    /**
     * Dữ liệu cho lần trình duyệt hỏi lại (không tải lại cả trang): giá trị đã định dạng của từng ô theo vai trò.
     *
     * @return array{tiles: array<string, string>, channels: array<string, string>, time: string}
     */
    public function snapshot(?string $role): array
    {
        $tiles = [];
        foreach ($this->tiles($role) as $key => $tile) {
            $tiles[$key] = $tile['text'];
            if ($tile['sub'] !== null) {
                $tiles[$key . '_sub'] = $tile['sub'];
            }
        }
        $channels = [];
        if ($role === User::ROLE_OWNER) {
            foreach ($this->channelOrders() as $channel) {
                $channels[(string) $channel['id']] = number_format($channel['orders'], 0, ',', '.');
            }
        }
        return ['tiles' => $tiles, 'channels' => $channels, 'time' => date('H:i:s')];
    }

    // ------------------------------------------------------------------

    private function count(string $label, string $icon, string $href, int $value): array
    {
        return ['label' => $label, 'icon' => $icon, 'href' => $href, 'value' => $value, 'text' => number_format($value, 0, ',', '.'), 'sub' => null];
    }

    private function money(string $label, string $icon, string $href, int $value): array
    {
        return ['label' => $label, 'icon' => $icon, 'href' => $href, 'value' => $value, 'text' => money($value), 'sub' => null];
    }

    private function salesSummary(): array
    {
        if ($this->salesSummary === null) {
            $this->salesSummary = $this->safe(static function (): array {
                return (new AdminStatsService())->dashboardPeriods();
            }, [
                'today' => ['orders' => 0, 'revenue' => 0],
                'week' => ['orders' => 0, 'revenue' => 0],
                'month' => ['orders' => 0, 'revenue' => 0],
                'topProducts' => [],
            ]);
        }
        return $this->salesSummary;
    }

    /** Chạy một nguồn số liệu; lỗi thì ghi log và trả giá trị mặc định để các ô khác vẫn hiện. */
    private function safe(callable $load, $default)
    {
        try {
            return $load();
        } catch (\Throwable $e) {
            error_log('Trang Tổng quan: ' . $e->getMessage());
            return $default;
        }
    }
}
