<?php
namespace App\Services\Order;

use App\Models\BankTransfer;

/**
 * Một dịch vụ báo biến động số dư ngân hàng qua webhook (SePay, sau này có thể thêm payOS).
 * Mỗi nhà cung cấp có cách xác thực và định dạng dữ liệu riêng; phần khớp thanh toán chỉ làm việc với BankTransfer.
 */
interface BankWebhookProvider
{
    /**
     * Request có đúng do nhà cung cấp gửi không.
     *
     * @param array<string, string> $headers tên header viết thường => giá trị
     */
    public function isAuthorized(array $headers, string $rawBody): bool;

    /** Đổi nội dung webhook thành giao dịch dạng chung; null nếu dữ liệu không đọc được. */
    public function parse(string $rawBody): ?BankTransfer;
}
