<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Models\User;
use App\Services\Catalog\InventoryService;
use App\Services\System\AdminDashboardService;

/** Trang Tổng quan của trang quản trị (UC-7.11): nhân viên, nhân viên kho, chủ tiệm; mỗi vai trò thấy ô của mình. */
class DashboardController extends AdminController
{
    public function index(): void
    {
        $role      = Auth::role();
        $isOwner   = $role === User::ROLE_OWNER;
        $dashboard = new AdminDashboardService();
        $seesStock = $isOwner || $role === User::ROLE_WAREHOUSE;

        $this->admin('admin/dashboard', [
            'title'    => 'Tổng quan',
            'active'   => 'dashboard',
            'tiles'    => $dashboard->tiles($role),
            'channels' => $isOwner ? $dashboard->channelOrders() : [],
            'missing'  => $isOwner ? $dashboard->missingSummaries() : [],
            'topProducts' => $isOwner ? $dashboard->topProducts() : [],
            // Danh sách nguyên liệu tồn <= ngưỡng cảnh báo (kể cả âm kho): chủ tiệm và nhân viên kho
            'lowStock' => $seesStock ? (new InventoryService())->lowStock(8) : ['items' => [], 'total' => 0],
            'refreshSeconds' => AdminDashboardService::refreshSeconds(),
        ]);
    }

    /** Số liệu các ô theo vai trò, dạng JSON: trình duyệt hỏi lại định kỳ và cập nhật các ô, không tải lại cả trang. */
    public function data(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode((new AdminDashboardService())->snapshot(Auth::role()), JSON_UNESCAPED_UNICODE);
    }
}
