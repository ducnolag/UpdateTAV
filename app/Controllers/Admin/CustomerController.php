<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\System\AdminCustomerService;

/** Quản lý khách hàng (chỉ chủ tiệm): tìm, xem, khoá/mở khoá. */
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
        $result = $this->customers->list($this->query('q'), $this->query('trang-thai'), (int) $this->query('trang'));

        $this->admin('admin/customers/index', $result + [
            'title'    => 'Khách hàng',
            'active'   => 'customers',
            'statuses' => AdminCustomerService::STATUSES,
        ]);
    }

    public function show(string $id): void
    {
        $detail = $this->customers->detail($this->id($id));
        if ($detail === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/customers/show', $detail + [
            'title'  => 'Khách hàng: ' . $detail['customer']->fullName,
            'active' => 'customers',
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
}
