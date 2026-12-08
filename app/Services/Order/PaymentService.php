<?php
namespace App\Services\Order;


use App\Services\System\Settings;
use App\Core\ValidationException;
use App\Models\BankTransfer;
use App\Models\Payment;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PaymentRepository;

/**
 * Thanh toán chuyển khoản bằng mã QR: hai phương thức riêng, khách chọn ở trang thanh toán
 * (cấu hình được cả hai thì hiện cả hai):
 *  - 'momo_qr': ảnh mã QR có sẵn của tiệm (ví dụ MoMo). Khách quét, tự nhập số tiền, bấm "Tôi đã chuyển khoản";
 *    nhân viên kiểm tra tiền về rồi xác nhận -> đơn chuyển sang "Đã xác nhận". Cần Settings payment_qr_image.
 *  - 'bank_qr': mã VietQR tự sinh theo từng đơn; tiền về được dịch vụ ngân hàng (SePay) báo và hệ thống tự xác nhận.
 *    Cần Settings bank_bin, bank_account_no, bank_account_name (và webhook SePay để tự xác nhận).
 */
class PaymentService
{
    public const RESULT_IGNORED   = 'ignored';      // không phải tiền vào
    public const RESULT_DUPLICATE = 'duplicate';    // giao dịch đã được ghi từ lần báo trước
    public const RESULT_UNMATCHED = 'unmatched';    // đã ghi nhưng chưa khớp được đơn nào - nhân viên xử lý sau
    public const RESULT_PAID      = 'paid';

    private const PAID_NOTE = 'Đã nhận thanh toán';
    private const MAX_REFUND_NOTE_LENGTH = 200;

    private PaymentRepository $payments;
    private OrderRepository $orders;
    private OrderService $orderService;
    private VietQrService $vietQr;

    public function __construct(
        ?PaymentRepository $payments = null,
        ?OrderRepository $orders = null,
        ?OrderService $orderService = null,
        ?VietQrService $vietQr = null
    ) {
        $this->payments     = $payments ?? new PaymentRepository();
        $this->orders       = $orders ?? new OrderRepository();
        $this->orderService = $orderService ?? new OrderService($this->orders, $this->payments);
        $this->vietQr       = $vietQr ?? new VietQrService();
    }

    // ------------------------------------------------------------------
    // Phương thức thanh toán
    // ------------------------------------------------------------------

    /** Tiệm dùng ảnh mã QR có sẵn (nhân viên xác nhận tiền về). */
    public function staticQrEnabled(): bool
    {
        return Settings::get('payment_qr_image') !== '';
    }

    /** Tiệm đã khai đủ tài khoản ngân hàng để sinh mã VietQR theo từng đơn. */
    public function vietQrConfigured(): bool
    {
        return Settings::get('bank_bin') !== ''
            && Settings::get('bank_account_no') !== ''
            && Settings::get('bank_account_name') !== '';
    }

    /** Có ít nhất một phương thức chuyển khoản đang dùng được. */
    public function bankQrEnabled(): bool
    {
        return $this->staticQrEnabled() || $this->vietQrConfigured();
    }

    /** Phương thức chuyển khoản $method ('bank_qr' | 'momo_qr') đang được cấu hình đủ để khách chọn. */
    public function methodEnabled(string $method): bool
    {
        if ($method === 'bank_qr') {
            return $this->vietQrConfigured();
        }
        if ($method === 'momo_qr') {
            return $this->staticQrEnabled();
        }
        return false;
    }

    /** @return array<string, array{title: string, description: string}> Các phương thức khách chọn được, theo mã. */
    public function availableMethods(): array
    {
        $methods = [
            'cod' => [
                'title'       => 'Thanh toán khi nhận hàng (COD)',
                'description' => 'Trả tiền mặt cho tiệm lúc nhận món',
            ],
        ];
        if ($this->vietQrConfigured()) {
            $methods['bank_qr'] = [
                'title'       => 'Chuyển khoản ngân hàng (VietQR)',
                'description' => 'Quét mã VietQR bằng app ngân hàng, đơn được xác nhận tự động',
            ];
        }
        if ($this->staticQrEnabled()) {
            $methods['momo_qr'] = [
                'title'       => 'Quét mã QR của tiệm (MoMo)',
                'description' => 'Quét mã QR của tiệm để chuyển khoản; tiệm xác nhận đơn khi nhận được tiền',
            ];
        }
        return $methods;
    }

    // ------------------------------------------------------------------
    // Yêu cầu thanh toán của đơn
    // ------------------------------------------------------------------

    /**
     * Tạo yêu cầu chuyển khoản cho đơn vừa đặt (gọi bên trong giao dịch tạo đơn).
     * Nội dung chuyển khoản chính là mã đơn - chỉ gồm chữ hoa và số vì ngân hàng thường bỏ dấu cách, ký tự đặc biệt -
     * để khi cần đối soát tay nhân viên tìm được đơn ngay.
     */
    public function createForOrder(int $orderId, string $orderCode, int $amount, string $now, string $method = 'bank_qr'): Payment
    {
        if (!$this->methodEnabled($method)) {
            throw new ValidationException('Tiệm hiện chưa nhận thanh toán chuyển khoản. Vui lòng chọn phương thức khác.');
        }
        if ($amount < 1) {
            throw new ValidationException('Đơn 0₫ không cần chuyển khoản. Vui lòng chọn thanh toán khi nhận hàng.');
        }

        $content = $orderCode;
        for ($try = 0; $this->payments->transferContentExists($content); $try++) {
            if ($try >= 5) {
                throw new \RuntimeException('Không sinh được nội dung chuyển khoản duy nhất.');
            }
            $content = OrderService::newCode();
        }

        $minutes   = max(1, Settings::int('payment_expire_minutes'));
        $expiresAt = date('Y-m-d H:i:s', strtotime($now) + $minutes * 60);
        $id        = $this->payments->create($orderId, $method, $content, $amount, $expiresAt, $now);
        return $this->payments->findById($id);
    }

    /**
     * Thông tin để khách chuyển khoản cho một yêu cầu đang chờ. Khoá 'mode' cho biết kiểu hiển thị:
     *  - 'image':  ảnh mã QR của tiệm kèm số tiền và nội dung khách cần nhập
     *  - 'vietqr': tài khoản nhận, số tiền, nội dung và chuỗi mã VietQR đã điền sẵn
     * Chế độ theo phương thức của yêu cầu: 'momo_qr' -> 'image', 'bank_qr' -> 'vietqr'.
     * Trả về null nếu tiệm đã gỡ cấu hình của phương thức đó.
     */
    public function transferInfo(Payment $payment): ?array
    {
        if ($payment->method === 'momo_qr') {
            if (!$this->staticQrEnabled()) {
                return null;
            }
            return [
                'mode'       => 'image',
                'qr_image'   => Settings::get('payment_qr_image'),
                'qr_title'   => Settings::get('payment_qr_title'),
                'qr_caption' => Settings::get('payment_qr_caption'),
                'amount'     => $payment->amount,
                'content'    => $payment->transferContent,
            ];
        }
        if (!$this->vietQrConfigured()) {
            return null;
        }
        try {
            $payload = $this->vietQr->payload(
                Settings::get('bank_bin'),
                Settings::get('bank_account_no'),
                $payment->amount,
                $payment->transferContent
            );
        } catch (\InvalidArgumentException $e) {
            error_log('[thanh-toan] Cấu hình tài khoản nhận tiền không hợp lệ: ' . $e->getMessage());
            return null;
        }
        return [
            'mode'         => 'vietqr',
            'bank_name'    => Settings::get('bank_name'),
            'account_no'   => Settings::get('bank_account_no'),
            'account_name' => Settings::get('bank_account_name'),
            'amount'       => $payment->amount,
            'content'      => $payment->transferContent,
            'qr_payload'   => $payload,
        ];
    }

    /**
     * Khách báo đã chuyển khoản xong. Từ lúc này đơn không tự huỷ khi hết giờ chờ; nhân viên kiểm tra tiền về rồi xác nhận.
     *
     * @throws ValidationException khi yêu cầu không còn chờ
     */
    public function notifyTransferred(Payment $payment): void
    {
        $this->orders->transaction(function () use ($payment): void {
            $order   = $this->orders->findByIdForUpdate($payment->orderId);
            $current = $this->payments->findByIdForUpdate($payment->id);
            if ($order === null || $current === null || !$current->isPending() || $order->status === 'cancelled') {
                throw new ValidationException('Đơn hàng không còn ở trạng thái chờ thanh toán.');
            }
            if ($current->isOverdue()) {
                throw new ValidationException('Đã hết thời gian thanh toán của đơn này. Nếu bạn đã chuyển khoản, vui lòng liên hệ tiệm.');
            }
            $now = date('Y-m-d H:i:s');
            if ($this->payments->markCustomerNotified($current->id, $now)) {
                $this->orders->addHistory($order->id, $order->status, $order->userId, 'Khách báo đã chuyển khoản, chờ tiệm kiểm tra', $now);
            }
        });
    }

    // ------------------------------------------------------------------
    // Giao dịch ngân hàng báo về (webhook)
    // ------------------------------------------------------------------

    /**
     * Ghi nhận một giao dịch ngân hàng và tự xác nhận thanh toán nếu khớp với một yêu cầu đang chờ.
     * Báo lặp cùng một giao dịch chỉ được xử lý một lần. Thiếu tiền, quá hạn hoặc không tìm thấy nội dung
     * thì giao dịch vẫn được lưu nhưng để chưa khớp (payment_id NULL) cho nhân viên xử lý - không bao giờ tự đánh dấu đã trả.
     *
     * @return string một trong các hằng RESULT_*
     */
    public function recordBankTransfer(BankTransfer $transfer): string
    {
        if (!$transfer->incoming) {
            return self::RESULT_IGNORED;
        }

        $result = $this->orders->transaction(function () use ($transfer): string {
            $bankTransactionId = $this->payments->insertBankTransaction(
                $transfer->provider,
                $transfer->providerTxnId,
                $transfer->amount,
                mb_substr($transfer->content, 0, 255),
                $transfer->receivedAt,
                substr($transfer->rawPayload, 0, 60000)
            );
            if ($bankTransactionId === null) {
                return self::RESULT_DUPLICATE;
            }

            // Ngân hàng có thể chèn thêm chữ, dấu chấm, dấu cách quanh nội dung: chỉ giữ chữ và số rồi tìm mã bên trong
            $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $transfer->content));
            $found      = $normalized === '' ? null : $this->payments->findByContent($normalized);
            if ($found === null) {
                return self::RESULT_UNMATCHED;
            }

            // Khoá đơn trước, rồi khoá và đọc lại yêu cầu thanh toán
            $order   = $this->orders->findByIdForUpdate($found->orderId);
            $payment = $this->payments->findByIdForUpdate($found->id);
            if ($order === null || $payment === null || !$payment->isPending() || $order->status === 'cancelled') {
                return self::RESULT_UNMATCHED;
            }
            // Xét hạn theo lúc ngân hàng ghi nhận tiền (webhook có thể đến trễ vài phút so với lúc khách chuyển)
            $paidTime = min(time(), strtotime($transfer->receivedAt) ?: time());
            if ($payment->isOverdue($paidTime)) {
                $this->orderService->expirePayment($payment->id);
                return self::RESULT_UNMATCHED;
            }
            if ($transfer->amount < $payment->amount) {
                return self::RESULT_UNMATCHED;
            }

            $now = date('Y-m-d H:i:s');
            $this->payments->markPaid($payment->id, $now, null);
            $this->orders->setPaymentStatus($order->id, 'paid');
            $this->payments->linkBankTransaction($bankTransactionId, $payment->id);
            $this->orders->addHistory($order->id, $order->status, null, self::PAID_NOTE, $now);
            return self::RESULT_PAID;
        });

        if ($result === self::RESULT_UNMATCHED) {
            error_log(sprintf(
                '[thanh-toan] Giao dịch %s #%s (%s đ) chưa khớp được yêu cầu thanh toán nào, cần nhân viên kiểm tra.',
                $transfer->provider,
                $transfer->providerTxnId,
                number_format($transfer->amount, 0, ',', '.')
            ));
        }
        return $result;
    }

    /**
     * Nhân viên xác nhận đã nhận tiền cho một yêu cầu đang chờ (chế độ ảnh mã QR, hoặc tiền về nhưng sai nội dung).
     * Ghi lại người xác nhận vào payments.confirmed_by; đơn đang "Chờ xác nhận" được chuyển luôn sang "Đã xác nhận".
     *
     * @throws ValidationException khi yêu cầu không còn ở trạng thái chờ hoặc đơn đã huỷ
     */
    public function confirmManually(int $paymentId, int $staffId): void
    {
        $found = $this->payments->findById($paymentId);
        if ($found === null) {
            throw new ValidationException('Không tìm thấy yêu cầu thanh toán.');
        }
        $this->orders->transaction(function () use ($found, $staffId): void {
            $order   = $this->orders->findByIdForUpdate($found->orderId);
            $payment = $this->payments->findByIdForUpdate($found->id);
            if ($order === null || $payment === null || !$payment->isPending()) {
                throw new ValidationException('Yêu cầu thanh toán này không còn ở trạng thái chờ nên không xác nhận được.');
            }
            if ($order->status === 'cancelled') {
                throw new ValidationException('Đơn hàng đã bị huỷ nên không xác nhận thanh toán được.');
            }
            $now = date('Y-m-d H:i:s');
            $this->payments->markPaid($payment->id, $now, $staffId);
            $this->orders->setPaymentStatus($order->id, 'paid');
            $this->orders->addHistory($order->id, $order->status, $staffId, self::PAID_NOTE . ' (nhân viên xác nhận)', $now);
            // Tiền đã về nghĩa là đơn chắc chắn: không cần thêm bước gọi xác nhận
            if ($order->status === 'pending') {
                $this->orders->updateStatus($order->id, 'confirmed');
                $this->orders->addHistory($order->id, 'confirmed', $staffId, 'Xác nhận đơn sau khi nhận thanh toán', $now);
            }
        });
    }

    /**
     * Gắn một giao dịch ngân hàng chưa khớp (tiền về nhưng sai/thiếu nội dung) vào yêu cầu đang chờ của một đơn,
     * rồi xác nhận thanh toán như confirmManually(). Giao dịch ít tiền hơn đơn thì không gắn được.
     *
     * @throws ValidationException khi giao dịch đã được gắn, đơn không còn chờ tiền hoặc số tiền không đủ
     */
    public function attachBankTransaction(int $bankTransactionId, int $orderId, int $staffId): void
    {
        $this->orders->transaction(function () use ($bankTransactionId, $orderId, $staffId): void {
            // Khoá đơn trước rồi mới tới yêu cầu thanh toán và giao dịch (cùng thứ tự với các thao tác khác)
            $order = $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            $payment = $this->payments->pendingOfOrder($order->id);
            if ($payment === null) {
                throw new ValidationException('Đơn ' . $order->code . ' không có yêu cầu chuyển khoản nào đang chờ.');
            }
            $transaction = $this->payments->findBankTransactionForUpdate($bankTransactionId);
            if ($transaction === null) {
                throw new ValidationException('Không tìm thấy giao dịch ngân hàng.');
            }
            if ($transaction['payment_id'] !== null) {
                throw new ValidationException('Giao dịch này đã được gắn với một đơn khác.');
            }
            if ($transaction['amount'] < $payment->amount) {
                throw new ValidationException(
                    'Giao dịch chỉ có ' . money($transaction['amount']) . ', ít hơn số tiền của đơn ' . $order->code
                    . ' (' . money($payment->amount) . '). Nếu khách đã chuyển bù đủ, hãy xác nhận ở trang đơn hàng.'
                );
            }
            $this->confirmManually($payment->id, $staffId);
            $this->payments->linkBankTransaction($transaction['id'], $payment->id);
        });
    }

    // ------------------------------------------------------------------
    // Hoàn tiền
    // ------------------------------------------------------------------

    /**
     * Nhân viên ghi nhận ĐÃ hoàn tiền cho khách của một đơn bị huỷ sau khi đã thanh toán
     * (việc chuyển tiền trả khách làm ngoài hệ thống). Đơn và yêu cầu thanh toán chuyển sang "Đã hoàn tiền".
     *
     * @throws ValidationException khi đơn chưa huỷ hoặc không ở trạng thái đã thanh toán
     */
    public function refund(int $orderId, int $staffId, ?string $note): void
    {
        $note = (string) $note;
        if (!mb_check_encoding($note, 'UTF-8')) {
            throw new ValidationException('Ghi chú hoàn tiền chứa ký tự không hợp lệ.');
        }
        $note = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $note));
        if (mb_strlen($note) > self::MAX_REFUND_NOTE_LENGTH) {
            throw new ValidationException('Ghi chú hoàn tiền tối đa ' . self::MAX_REFUND_NOTE_LENGTH . ' ký tự.');
        }
        $this->orders->transaction(function () use ($orderId, $staffId, $note): void {
            $order = $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            if ($order->status !== 'cancelled') {
                throw new ValidationException('Chỉ ghi nhận hoàn tiền cho đơn đã huỷ.');
            }
            if (!$order->isPaid()) {
                throw new ValidationException(
                    $order->isRefunded() ? 'Đơn này đã được ghi nhận hoàn tiền trước đó.' : 'Đơn này chưa thanh toán nên không có gì để hoàn.'
                );
            }
            $now  = date('Y-m-d H:i:s');
            $paid = $this->payments->paidOfOrder($order->id);
            if ($paid !== null) {
                $this->payments->markRefunded($paid->id, $now, $note === '' ? null : $note);
            }
            $this->orders->setPaymentStatus($order->id, 'refunded');
            $this->orders->addHistory(
                $order->id,
                $order->status,
                $staffId,
                'Đã hoàn ' . money($paid !== null ? $paid->amount : $order->total) . ' cho khách' . ($note === '' ? '' : ': ' . $note),
                $now
            );
        });
    }
}
