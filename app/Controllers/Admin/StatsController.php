<?php
namespace App\Controllers\Admin;

use App\Services\System\AdminStatsService;

/** Thống kê doanh thu (chỉ chủ tiệm). */
class StatsController extends AdminController
{
    public function index(): void
    {
        $report = (new AdminStatsService())->report($this->query('tu'), $this->query('den'));

        $this->admin('admin/stats/index', $report + [
            'title'  => 'Thống kê',
            'active' => 'stats',
        ]);
    }
}
