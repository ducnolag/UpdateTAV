<?php
namespace App\Services\System;

use App\Core\ValidationException;
use App\Models\CustomerAccount;
use App\Repositories\System\AdminUserRepository;

/**
 * Nghiệp vụ quản lý khách hàng ở trang quản trị (UC-7.3): tìm, xem, khoá/mở khoá.
 * Chủ tiệm đủ quyền. Nhân viên chỉ xem và tìm ($restricted = true): email che bớt, không có tổng chi tiêu
 * và liên kết Google (D-38, D-69); dữ liệu bị bỏ ngay ở đây chứ không chỉ ẩn ở view.
 */
class AdminCustomerService
{
    /** Số khách mỗi trang khi chưa đọc được tham số customers_per_page. */
    public const PER_PAGE = 20;
    public const ORDER_HISTORY_PER_PAGE = 20;
    public const STATUSES = ['active' => 'Hoạt động', 'locked' => 'Bị khoá'];

    /** Số khách mỗi trang (tham số customers_per_page, mặc định 20; D-27). */
    public static function perPage(): int
    {
        return max(1, Settings::int('customers_per_page'));
    }

    /**
     * Email che bớt cho nhân viên: giữ 2 ký tự đầu của phần tên và nguyên tên miền, ví dụ "ng***@gmail.com".
     * Phần tên chỉ 1-2 ký tự thì giữ 1 ký tự.
     */
    public static function maskEmail(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false || $at === 0) {
            return '***';
        }
        $local = substr($email, 0, $at);
        $keep  = mb_strlen($local) > 2 ? 2 : 1;
        return mb_substr($local, 0, $keep) . '***' . substr($email, $at);
    }

    private AdminUserRepository $repo;

    public function __construct(?AdminUserRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminUserRepository();
    }

    /**
     * @param bool $restricted true: người xem là nhân viên
     * @return array{customers: CustomerAccount[], total: int, page: int, totalPages: int, keyword: string, status: ?string}
     */
    public function list(string $keyword, string $status, int $page, bool $restricted = false): array
    {
        $keyword    = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $status     = isset(self::STATUSES[$status]) ? $status : null;
        $perPage    = self::perPage();
        $total      = $this->repo->countCustomers($keyword, $status);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);

        $customers = $total === 0 ? [] : $this->repo->searchCustomers($keyword, $status, $perPage, ($page - 1) * $perPage);
        if ($restricted) {
            array_walk($customers, [$this, 'restrict']);
        }

        return [
            'customers'  => $customers,
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'keyword'    => $keyword,
            'status'     => $status,
        ];
    }

    /**
     * Thông tin một khách để xem chi tiết; null nếu không có (hoặc không phải tài khoản khách).
     *
     * @param bool $restricted true: người xem là nhân viên (hasGoogle luôn false, email che bớt, tổng chi tiêu bị bỏ)
     * @return array{customer: CustomerAccount, orderCount: int, orderHistory: array[], orderHistoryPage: int,
     *               orderHistoryTotalPages: int, addresses: array[], hasGoogle: bool}|null
     */
    public function detail(int $id, bool $restricted = false, int $orderHistoryPage = 1): ?array
    {
        $customer = $this->repo->findCustomer($id);
        if ($customer === null) {
            return null;
        }
        if ($restricted) {
            $this->restrict($customer);
        }
        $orderCount             = $this->repo->countOrdersOf($id);
        $orderHistoryTotalPages = max(1, (int) ceil($orderCount / self::ORDER_HISTORY_PER_PAGE));
        $orderHistoryPage       = min(max(1, $orderHistoryPage), $orderHistoryTotalPages);

        return [
            'customer'               => $customer,
            'orderCount'             => $orderCount,
            'orderHistory'           => $restricted ? [] : $this->repo->ordersOf(
                $id,
                self::ORDER_HISTORY_PER_PAGE,
                ($orderHistoryPage - 1) * self::ORDER_HISTORY_PER_PAGE
            ),
            'orderHistoryPage'       => $orderHistoryPage,
            'orderHistoryTotalPages' => $orderHistoryTotalPages,
            'addresses'              => $this->repo->addressesOf($id),
            'hasGoogle'              => $restricted ? false : $this->repo->hasGoogleIdentity($id),
        ];
    }

    /** Bỏ phần nhân viên không được thấy khỏi một tài khoản khách (D-69). */
    private function restrict(CustomerAccount $customer): void
    {
        $customer->email       = self::maskEmail($customer->email);
        $customer->totalSpent  = 0;
        $customer->hasPassword = false;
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
