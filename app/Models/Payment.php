<?php
namespace App\Models;

/** Yêu cầu thanh toán chuyển khoản của một đơn (bảng payments). */
class Payment
{
    public int $id;
    public int $orderId;
    public string $method;
    public string $transferContent;
    public int $amount;
    public string $status;
    public string $expiresAt;
    public ?string $customerNotifiedAt;
    public ?string $paidAt;
    public ?int $confirmedBy;
    public ?string $refundedAt = null;
    public ?string $refundNote = null;
    /** Tên nhân viên xác nhận - chỉ có khi câu truy vấn JOIN bảng users (trang quản trị). */
    public ?string $confirmedByName = null;

    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id              = (int) $row['id'];
        $p->orderId         = (int) $row['order_id'];
        $p->method          = $row['method'];
        $p->transferContent = $row['transfer_content'];
        $p->amount          = (int) $row['amount'];
        $p->status          = $row['status'];
        $p->expiresAt       = $row['expires_at'];
        $p->customerNotifiedAt = $row['customer_notified_at'] ?? null;
        $p->paidAt          = $row['paid_at'];
        $p->confirmedBy     = isset($row['confirmed_by']) ? (int) $row['confirmed_by'] : null;
        $p->refundedAt      = $row['refunded_at'] ?? null;
        $p->refundNote      = $row['refund_note'] ?? null;
        $p->confirmedByName = $row['confirmed_by_name'] ?? null;
        return $p;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** Đang chờ và khách đã báo chuyển khoản: việc cần nhân viên kiểm tra tiền về. */
    public function awaitsStaffCheck(): bool
    {
        return $this->isPending() && $this->hasCustomerNotified();
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Số giây còn lại trước khi hết hạn (0 nếu đã quá hạn). */
    public function secondsLeft(?int $now = null): int
    {
        return max(0, strtotime($this->expiresAt) - ($now ?? time()));
    }

    /** Khách đã báo là chuyển khoản xong; đơn chờ nhân viên kiểm tra tiền về. */
    public function hasCustomerNotified(): bool
    {
        return $this->customerNotifiedAt !== null;
    }

    /** Đang chờ nhưng đã quá hạn chuyển khoản. Khách đã báo chuyển khoản thì không tính là quá hạn. */
    public function isOverdue(?int $now = null): bool
    {
        return $this->isPending() && !$this->hasCustomerNotified() && strtotime($this->expiresAt) < ($now ?? time());
    }
}
