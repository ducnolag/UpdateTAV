<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\User;
use App\Services\System\AdminCustomerService;

/**
 * Quản lý khách hàng (UC-7.3). Chủ tiệm: tìm, xem, khoá/mở khoá. Nhân viên: chỉ tìm và xem, email che bớt,
 * không có tổng chi tiêu, liên kết Google và nút Khoá / Mở khoá (D-38, D-69).
 */
class CustomerController extends AdminController
{
    private const BASE = '/admin/khach-hang';

    private AdminCustomerService $customers;

    public function __construct()
    {
        $this->customers = new AdminCustomerService();
    }

    public function index(): void
    {
        $restricted = $this->restricted();
        $result     = $this->customers->list($this->query('q'), $this->query('trang-thai'), (int) $this->query('trang'), $restricted);

        $this->admin('admin/customers/index', $result + [
            'title'      => 'Khách hàng',
            'active'     => 'customers',
            'statuses'   => AdminCustomerService::STATUSES,
            'restricted' => $restricted,
        ]);
    }

    public function show(string $id): void
    {
        $restricted = $this->restricted();
        $detail     = $this->customers->detail($this->id($id), $restricted, (int) $this->query('trang'));
        if ($detail === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/customers/show', $detail + [
            'title'      => 'Khách hàng: ' . $detail['customer']->fullName,
            'active'     => 'customers',
            'restricted' => $restricted,
        ]);
    }

    public function lock(string $id): void
    {
        $id   = $this->id($id);
        $back = $this->input('_back') === 'show' ? self::BASE . '/' . $id : $this->backTo(self::BASE);
        try {
            $customer = $this->customers->setLocked($id, $this->input('locked') === '1');
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done($back, ($customer->isLocked() ? 'Đã khoá' : 'Đã mở khoá') . ' tài khoản ' . $customer->fullName . '.');
    }

    /** Người xem không phải chủ tiệm: chỉ được xem phần thông tin cần để phục vụ khách. */
    private function restricted(): bool
    {
        return Auth::role() !== User::ROLE_OWNER;
    }
}
