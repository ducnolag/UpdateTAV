<?php
namespace App\Services\System;

use App\Core\ValidationException;
use App\Models\CustomerAccount;
use App\Repositories\System\AdminUserRepository;

/** Nghiệp vụ quản lý khách hàng ở trang quản trị: tìm, xem, khoá/mở khoá. */
class AdminCustomerService
{
    public const PER_PAGE = 20;
    public const STATUSES = ['active' => 'Đang hoạt động', 'locked' => 'Đã khoá'];

    private AdminUserRepository $repo;

    public function __construct(?AdminUserRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminUserRepository();
    }

    /** @return array{customers: CustomerAccount[], total: int, page: int, totalPages: int, keyword: string, status: ?string} */
    public function list(string $keyword, string $status, int $page): array
    {
        $keyword    = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $status     = isset(self::STATUSES[$status]) ? $status : null;
        $total      = $this->repo->countCustomers($keyword, $status);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'customers'  => $total === 0 ? [] : $this->repo->searchCustomers(
                $keyword, $status, self::PER_PAGE, ($page - 1) * self::PER_PAGE
            ),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'keyword'    => $keyword,
            'status'     => $status,
        ];
    }

    /**
     * Thông tin một khách để xem chi tiết; null nếu không có (hoặc không phải tài khoản khách).
     * @return array{customer: CustomerAccount, orderCount: int, addresses: array[], hasGoogle: bool}|null
     */
    public function detail(int $id): ?array
    {
        $customer = $this->repo->findCustomer($id);
        if ($customer === null) {
            return null;
        }
        return [
            'customer'   => $customer,
            'orderCount' => $this->repo->countOrdersOf($id),
            'addresses'  => $this->repo->addressesOf($id),
            'hasGoogle'  => $this->repo->hasGoogleIdentity($id),
        ];
    }

    /** Khoá: khách không đăng nhập được nữa; mở khoá thì dùng lại bình thường. Dữ liệu của khách giữ nguyên. */
    public function setLocked(int $id, bool $locked): CustomerAccount
    {
        $customer = $this->repo->findCustomer($id);
        if ($customer === null) {
            throw new ValidationException('Khách hàng không tồn tại.');
        }
        $status = $locked ? 'locked' : 'active';
        if ($customer->status !== $status) {
            $this->repo->setStatus($id, $status);
            $customer->status = $status;
            ActivityLog::record($locked ? 'customer.lock' : 'customer.unlock', 'user', $id, $customer->fullName . ' <' . $customer->email . '>');
        }
        return $customer;
    }
}
