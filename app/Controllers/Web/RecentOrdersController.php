<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Services\Order\RecentOrdersService;

/** GET /api/don-hang-gan-day: danh sách đơn thật gần đây (không có dữ liệu cá nhân) cho thông báo ở giao diện khách. */
class RecentOrdersController extends Controller
{
    public function index(): void
    {
        try {
            $feed = (new RecentOrdersService())->feed();
        } catch (\Throwable $e) {
            error_log('[don-gan-day] ' . $e->getMessage());
            $feed = [];         // thông báo phụ: lỗi thì trả danh sách rỗng, không làm hỏng trang
        }
        header('Cache-Control: public, max-age=60');
        $this->json($feed);
    }
}
