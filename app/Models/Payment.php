<?php
namespace App\Models;

/**
 * Một lần yêu cầu thanh toán trả trước của đơn (bảng payments): chuyển khoản VietQR, ảnh mã QR của tiệm hoặc cổng VNPAY.
 *
 * Trạng thái (cột status):
 *   pending  chờ kết quả (khách đã báo chuyển khoản hoặc có giao dịch lệch thì là "cần đối soát", xem needsReconcile())
 *   paid     đã xác minh thành công: tiền đã ghi cho đơn đúng một lần
 *   failed   thất bại đã xác định (cổng VNPAY báo không thành công); khách thử lại bằng một lần yêu cầu mới
 *   expired  hết hiệu lực (quá hạn hoặc đơn bị huỷ); tiền về muộn không tự khớp nữa
 *   refunded dữ liệu cũ của nút "Đã hoàn tiền" một bước; từ nay khoản hoàn nằm ở sổ hoàn tiền (bảng refunds)
 */
class Payment
{
    public const STATUS_LABELS = [
        'pending'  => 'Chờ kết quả',
        'paid'     => 'Đã xác minh thành công',
        'failed'   => 'Thất bại',
        'expired'  => 'Hết hiệu lực',
        'refunded' => 'Đã xác minh thành công',
    ];

    public int $id;
    public int $orderId;
    public string $method;
    public string $transferContent;
    public int $amount;
    /** Số tiền thực nhận đã xác minh (null: chưa nhận). Khách chuyển dư thì lớn hơn $amount. */
    public ?int $receivedAmount = null;
    public string $status;
    public string $expiresAt;
    /** Lúc tạo lần yêu cầu thanh toán này. */
    public ?string $createdAt = null;
    public ?string $customerNotifiedAt;
    public ?string $paidAt;
    public ?int $confirmedBy;
    public ?string $refundedAt = null;
    public ?string $refundNote = null;
    /** Số lần đã tạo yêu cầu gửi sang cổng VNPAY cho dòng này. */
    public int $gatewayAttempts = 0;
    public ?string $gatewayRequestedAt = null;
    /** Mã giao dịch phía cổng thanh toán (vnp_TransactionNo). */
    public ?string $gatewayTxnNo = null;
    /** Mã kết quả cổng trả về (vnp_ResponseCode). */
    public ?string $gatewayCode = null;
    public ?string $failureReason = null;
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
        $p->receivedAmount  = isset($row['received_amount']) ? (int) $row['received_amount'] : null;
        $p->status          = $row['status'];
        $p->expiresAt       = $row['expires_at'];
        $p->createdAt       = $row['created_at'] ?? null;
        $p->customerNotifiedAt = $row['customer_notified_at'] ?? null;
        $p->paidAt          = $row['paid_at'];
        $p->confirmedBy     = isset($row['confirmed_by']) ? (int) $row['confirmed_by'] : null;
        $p->refundedAt      = $row['refunded_at'] ?? null;
        $p->refundNote      = $row['refund_note'] ?? null;
        $p->gatewayAttempts = (int) ($row['gateway_attempts'] ?? 0);
        $p->gatewayRequestedAt = $row['gateway_requested_at'] ?? null;
        $p->gatewayTxnNo    = $row['gateway_txn_no'] ?? null;
        $p->gatewayCode     = $row['gateway_code'] ?? null;
        $p->failureReason   = $row['failure_reason'] ?? null;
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

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /** Thanh toán qua cổng VNPAY (không phải chuyển khoản vào tài khoản của tiệm). */
    public function isGateway(): bool
    {
        return $this->method === 'vnpay';
    }

    /** Số tiền đã xác minh của lần thanh toán này (0 nếu chưa nhận). Dòng cũ chưa ghi số thực nhận thì lấy số phải trả. */
    public function verifiedAmount(): int
    {
        if (!in_array($this->status, ['paid', 'refunded'], true)) {
            return 0;
        }
        return $this->receivedAmount ?? $this->amount;
    }

    /** Phần khách trả dư so với số phải trả (0 nếu không dư). */
    public function excessAmount(): int
    {
        return max(0, $this->verifiedAmount() - $this->amount);
    }

    /** Nhãn trạng thái của lần thanh toán; đang chờ mà khách đã báo chuyển thì là "Cần đối soát". */
    public function statusLabel(): string
    {
        if ($this->awaitsStaffCheck()) {
            return 'Cần đối soát';
        }
        return self::STATUS_LABELS[$this->status] ?? $this->status;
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
