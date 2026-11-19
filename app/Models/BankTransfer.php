<?php
namespace App\Models;

/**
 * Một giao dịch ngân hàng do dịch vụ báo biến động số dư gửi về, đã đổi sang dạng chung
 * để phần khớp thanh toán không phụ thuộc nhà cung cấp (SePay, payOS...).
 */
class BankTransfer
{
    public string $provider;
    /** Mã giao dịch phía nhà cung cấp - dùng để chống xử lý lặp. */
    public string $providerTxnId;
    public int $amount;
    public string $content;
    /** Thời điểm ngân hàng ghi nhận, dạng "Y-m-d H:i:s". */
    public string $receivedAt;
    /** true: tiền vào tài khoản của tiệm; false: tiền ra (bỏ qua). */
    public bool $incoming;
    public string $rawPayload;
}
