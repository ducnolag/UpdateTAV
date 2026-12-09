<?php
namespace App\Services\System;


use App\Services\Pos\AdminSummaryService;
use App\Repositories\Catalog\AdminCategoryRepository;
use App\Repositories\Promotion\AdminCouponRepository;
use App\Repositories\Catalog\AdminProductRepository;
use App\Repositories\Promotion\AdminPromotionRepository;
use App\Repositories\System\AdminUserRepository;

/** Số liệu cho trang Tổng quan: chỉ là các con số đếm thật từ CSDL. */
class AdminDashboardService
{
    /**
     * Số liệu bán hàng trên trang Tổng quan. Nhân viên chỉ thấy số đơn (việc cần làm);
     * doanh thu và lời nhắc nhập tổng kết sàn chỉ dành cho chủ tiệm.
     *
     * @return array{today_orders: int, revenue: ?array, missing: array}
     *         revenue: xem AdminStatsService::dashboard() (null với nhân viên);
     *         missing: xem AdminSummaryService::missing() (rỗng với nhân viên)
     */
    public function sales(bool $isOwner): array
    {
        $stats = (new AdminStatsService())->dashboard();
        return [
            'today_orders' => $stats['today']['orders'],
            'revenue'      => $isOwner ? $stats : null,
            'missing'      => $isOwner ? (new AdminSummaryService())->missing() : [],
        ];
    }

    /**
     * @return array{products: array{available: int, sold_out: int, hidden: int, total: int}, categories: int,
     *               customers: int, staff: int, coupons: int, promotions: int}
     */
    public function summary(): array
    {
        $status = (new AdminProductRepository())->statusCounts() + ['available' => 0, 'sold_out' => 0, 'hidden' => 0];
        $roles  = (new AdminUserRepository())->roleCounts() + ['customer' => 0, 'staff' => 0, 'owner' => 0];

        return [
            'products'   => [
                'available' => $status['available'],
                'sold_out'  => $status['sold_out'],
                'hidden'    => $status['hidden'],
                'total'     => array_sum($status),
            ],
            'categories' => count((new AdminCategoryRepository())->all()),
            'customers'  => $roles['customer'],
            'staff'      => $roles['staff'] + $roles['owner'],
            'coupons'    => (new AdminCouponRepository())->countRunning(),
            'promotions' => (new AdminPromotionRepository())->countRunning(),
        ];
    }
}
