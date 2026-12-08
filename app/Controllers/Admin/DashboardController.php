<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Services\System\AdminDashboardService;

/** Trang Tổng quan của trang quản trị (chủ tiệm và nhân viên). */
class DashboardController extends AdminController
{
    public function index(): void
    {
        $this->admin('admin/dashboard', [
            'title'   => 'Tổng quan',
            'active'  => 'dashboard',
            'summary' => (new AdminDashboardService())->summary(),
            'sales'   => (new AdminDashboardService())->sales(Auth::role() === 'owner'),
            // Nguyên liệu tồn <= ngưỡng cảnh báo (kể cả âm kho), cho cả chủ tiệm và nhân viên
            'lowStock' => (new \App\Services\Catalog\InventoryService())->lowStock(8),
        ]);
    }
}
