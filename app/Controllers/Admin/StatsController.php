<?php
namespace App\Controllers\Admin;

use App\Services\System\AdminStatsService;

/** Thống kê doanh thu (chỉ chủ tiệm), UC-7.5. */
class StatsController extends AdminController
{
    public function index(): void
    {
        $from = $this->query('tu');
        $to   = $this->query('den');
        $view = ['title' => 'Thống kê', 'active' => 'stats', 'loadError' => false];

        try {
            $report = (new AdminStatsService())->report($from, $to);
        } catch (\Throwable $e) {
            // Lỗi tải số liệu: báo lỗi, không hiện 0 để tránh hiểu nhầm (D-69)
            error_log('Thống kê: ' . $e->getMessage());
            [$from, $to] = (new AdminStatsService())->range($from, $to);
            $this->admin('admin/stats/index', ['loadError' => true, 'from' => $from, 'to' => $to] + $view);
            return;
        }

        $this->admin('admin/stats/index', $report + $view);
    }
}
