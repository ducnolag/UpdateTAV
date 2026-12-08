<?php
namespace App\Controllers\Admin;

use App\Services\System\ActivityLog;

/** Xem nhật ký thao tác (chỉ chủ tiệm). */
class LogController extends AdminController
{
    public function index(): void
    {
        $result = (new ActivityLog())->page(
            $this->query('nguoi'),
            $this->query('tu'),
            $this->query('den'),
            (int) $this->query('trang')
        );

        $this->admin('admin/logs/index', $result + [
            'title'  => 'Nhật ký thao tác',
            'active' => 'logs',
        ]);
    }
}
