<?php
namespace App\Services\Order;


use App\Services\Shared\MailQueue;
use App\Services\System\Settings;
use App\Core\Events;
use App\Core\ValidationException;
use App\Models\BankTransfer;
use App\Models\Order;
use App\Models\Payment;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PaymentRepository;

/**
 * Thanh toán trả trước của đơn web: ba phương thức riêng, khách chọn ở trang thanh toán (cấu hình được cái nào thì hiện cái đó):
 *  - 'momo_qr': ảnh mã QR có sẵn của tiệm (ví dụ MoMo). Khách quét, tự nhập số tiền, bấm "Tôi đã chuyển khoản";
 *    nhân viên kiểm tra tiền về rồi xác nhận (UC-2.15). Cần Settings payment_qr_image.
 *  - 'bank_qr': mã VietQR tự sinh theo từng đơn; tiền về được dịch vụ ngân hàng (SePay) báo và hệ thống tự xác nhận (UC-2.5).
 *    Cần Settings bank_bin, bank_account_no, bank_account_name (và webhook SePay để tự xác nhận).
 *  - 'vnpay': cổng VNPAY (UC-2.7), xem VnpayService. Cần VNPAY_TMN_CODE, VNPAY_HASH_SECRET trong .env.
 *
 * Mọi đường ghi "Đã thanh toán" (webhook ngân hàng, cổng VNPAY, nhân viên xác nhận, gắn giao dịch chưa khớp) đều đi qua settle():
 * ghi lần thanh toán đã trả, đơn "Đã thanh toán", đơn "Chờ xác nhận" tự sang "Đã xác nhận" (D-15), xếp thư biên nhận (UC-2.8).
 * Hoàn tiền nằm ở RefundService (sổ hoàn tiền, UC-2.16).
 */
class PaymentService
{
    public const RESULT_IGNORED   = 'ignored';      // không phải tiền vào
    public const RESULT_DUPLICATE = 'duplicate';    // giao dịch đã được ghi từ lần báo trước
    public const RESULT_UNMATCHED = 'unmatched';    // đã ghi nhưng chưa khớp được đơn nào - nhân viên xử lý sau
    public const RESULT_PAID      = 'paid';

    private const PAID_NOTE = 'Đã nhận thanh toán';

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

    /** Tiệm đã cấu hình cổng VNPAY trong .env (D-03). */
    public function vnpayConfigured(): bool
    {
        return VnpayService::configured();
    }

    /** Có ít nhất một phương thức chuyển khoản đang dùng được. */
    public function bankQrEnabled(): bool
    {
        return $this->staticQrEnabled() || $this->vietQrConfigured();
    }

    /** Phương thức trả trước $method ('bank_qr' | 'momo_qr' | 'vnpay') đang được cấu hình đủ để khách chọn. */
    public function methodEnabled(string $method): bool
    {
        if ($method === 'bank_qr') {
            return $this->vietQrConfigured();
        }
        if ($method === 'momo_qr') {
            return $this->staticQrEnabled();
        }
        if ($method === 'vnpay') {
            return $this->vnpayConfigured();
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
        if ($this->vnpayConfigured()) {
            $methods['vnpay'] = [
                'title'       => 'Thanh toán online qua VNPAY',
                'description' => 'Trả bằng thẻ ATM, Visa/Master/JCB hoặc QR ngân hàng trên trang VNPAY, đơn được xác nhận tự động',
            ];
        }
        return $methods;
    }

    // ------------------------------------------------------------------
    // Yêu cầu thanh toán của đơn
    // ------------------------------------------------------------------

    /**
     * Tạo yêu cầu thanh toán có hạn cho đơn vừa đặt (gọi bên trong giao dịch tạo đơn): chuyển khoản hoặc cổng VNPAY.
     * Nội dung chuyển khoản chính là mã đơn - chỉ gồm chữ hoa và số vì ngân hàng thường bỏ dấu cách, ký tự đặc biệt -
     * để khi cần đối soát tay nhân viên tìm được đơn ngay.
     */
    public function createForOrder(int $orderId, string $orderCode, int $amount, string $now, string $method = 'bank_qr'): Payment
    {
        if (!$this->methodEnabled($method)) {
            throw new ValidationException(
                $method === 'vnpay'
                    ? 'Tiệm hiện chưa nhận thanh toán qua VNPAY. Vui lòng chọn phương thức khác.'
                    : 'Tiệm hiện chưa nhận thanh toán chuyển khoản. Vui lòng chọn phương thức khác.'
            );
        }
        if ($amount < 1) {
            throw new ValidationException(
                $method === 'vnpay'
                    ? 'Đơn 0₫ không cần thanh toán online. Vui lòng chọn thanh toán khi nhận hàng.'
                    : 'Đơn 0₫ không cần chuyển khoản. Vui lòng chọn thanh toán khi nhận hàng.'
            );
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
     *  - 'vnpay':  đơn trả qua cổng VNPAY: số tiền (khách bấm nút để sang trang VNPAY, không có mã QR của tiệm)
     * Chế độ theo phương thức của yêu cầu: 'momo_qr' -> 'image', 'bank_qr' -> 'vietqr', 'vnpay' -> 'vnpay'.
     * Trả về null nếu tiệm đã gỡ cấu hình của phương thức đó.
     */
    public function transferInfo(Payment $payment): ?array
    {
        if ($payment->isGateway()) {
            if (!$this->vnpayConfigured()) {
                return null;
            }
            return ['mode' => 'vnpay', 'amount' => $payment->amount, 'content' => $payment->transferContent];
        }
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
            if ($current->isGateway()) {
                // Kết quả của cổng do VNPAY báo về có chữ ký; lời báo của khách không thay được (UC-2.7)
                throw new ValidationException('Đơn này thanh toán qua cổng VNPAY nên không cần báo đã chuyển khoản.');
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
    // Ghi nhận đã thanh toán (dùng chung cho webhook ngân hàng, cổng VNPAY, nhân viên xác nhận)
    // ------------------------------------------------------------------

    /**
     * Ghi một lần thanh toán đang chờ thành ĐÃ TRẢ và làm các việc kéo theo. Chỉ gọi BÊN TRONG giao dịch CSDL,
     * sau khi đã khoá đơn rồi khoá lần thanh toán (theo đúng thứ tự đó) và đã kiểm tra đủ điều kiện.
     *
     *  - Lần thanh toán: "Đã trả", lưu số tiền thực nhận (khách chuyển dư thì phần dư được ghi lại để đối soát).
     *  - Đơn: "Đã thanh toán"; đơn đang "Chờ xác nhận" tự sang "Đã xác nhận" (D-15) - tiền đã về nghĩa là đơn chắc chắn.
     *  - Xếp thư biên nhận vào hàng chờ (UC-2.8): cùng giao dịch, nên việc ghi tiền bị huỷ thì thư cũng không gửi;
     *    thư chỉ được gửi sau khi giao dịch đã lưu xong. Lỗi khi xếp thư không làm hỏng việc ghi tiền.
     *  - Phát payment.paid rồi order.status_changed (xem App\Core\Events).
     *
     * @param int      $received số tiền thực nhận (>= số tiền của đơn)
     * @param int|null $staffId  nhân viên xác nhận (null: hệ thống tự ghi theo webhook / cổng)
     * @param string   $source   'webhook' | 'vnpay' | 'staff'
     */
    public function settle(Order $order, Payment $payment, int $received, ?int $staffId, string $source, string $now): void
    {
        $received = max($received, $payment->amount);
        $excess   = $received - $payment->amount;

        $this->payments->markPaid($payment->id, $now, $staffId, $received);
        $this->orders->setPaymentStatus($order->id, 'paid');

        $note = self::PAID_NOTE;
        if ($source === 'staff') {
            $note .= ' (nhân viên xác nhận)';
        } elseif ($source === 'vnpay') {
            $note .= ' qua VNPAY';
        }
        if ($excess > 0) {
            $note .= '. Khách chuyển dư ' . money($excess) . ', tiệm cần đối soát phần chênh lệch';
        }
        $this->orders->addHistory($order->id, $order->status, $staffId, $note, $now);

        $confirmed = $order->status === 'pending';
        if ($confirmed) {
            $this->orders->updateStatus($order->id, 'confirmed');
            $this->orders->addHistory($order->id, 'confirmed', $staffId, 'Xác nhận đơn sau khi nhận thanh toán', $now);
            // Đơn đã có tiền thì vào bếp luôn, nhân viên không phải bấm thêm (D-109)
            $this->orders->updateStatus($order->id, 'preparing');
            $this->orders->addHistory($order->id, 'preparing', $staffId, 'Vào chuẩn bị ngay sau khi nhận thanh toán', $now);
        }

        try {
            MailQueue::push('payment_receipt', ['payment_id' => $payment->id], $order->id, 'receipt:' . $payment->id);
        } catch (\Throwable $e) {
            error_log('[thu] Không xếp được thư biên nhận của đơn ' . $order->code . ' vào hàng chờ: ' . $e->getMessage());
        }

        Events::dispatch('payment.paid', [
            'order_id' => $order->id, 'payment_id' => $payment->id, 'source' => $source,
            'amount'   => $received, 'excess' => $excess,
        ]);
        if ($confirmed) {
            Events::dispatch('order.status_changed', [
                'order_id' => $order->id, 'from' => 'pending', 'to' => 'confirmed', 'actor_id' => $staffId,
            ]);
            Events::dispatch('order.status_changed', [
                'order_id' => $order->id, 'from' => 'confirmed', 'to' => 'preparing', 'actor_id' => $staffId,
            ]);
        }
    }

    /** Lần thanh toán qua cổng thất bại gần nhất của đơn (lý do để báo khách ở trang đơn), null nếu chưa có. */
    public function lastFailedOf(int $orderId): ?Payment
    {
        return $this->payments->lastFailedOfOrder($orderId);
    }

    /** Cho một lần thanh toán quá hạn hết hiệu lực và tự huỷ đơn của nó (xem OrderService::expirePayment()). */
    public function expireOverdue(int $paymentId): bool
    {
        return $this->orderService->expirePayment($paymentId);
    }

    // ------------------------------------------------------------------
    // Giao dịch ngân hàng báo về (webhook)
    // ------------------------------------------------------------------

    /**
     * Ghi nhận một giao dịch ngân hàng và tự xác nhận thanh toán nếu khớp với một yêu cầu đang chờ
     * (đủ tiền, đúng nội dung, trong hạn, đơn chưa huỷ): đơn "Đã thanh toán" và tự sang "Đã xác nhận" (D-15).
     * Báo lặp cùng một giao dịch chỉ được xử lý một lần. Thiếu tiền, quá hạn, sai nội dung hoặc đơn đã huỷ
     * thì giao dịch vẫn được lưu nhưng để "chưa khớp" (payment_id NULL, kèm đơn nhận ra và lý do) cho nhân viên xử lý (UC-2.15)
     * - không bao giờ tự đánh dấu đã trả, không xác nhận lại đơn đã huỷ.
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

            // Tiền về nhưng không khớp được vì không tìm ra đơn, đơn đã huỷ / đã trả hoặc đã quá hạn: ghi lý do vào giao dịch và
            // báo cho các mô-đun khác (sự kiện payment.orphan_transfer, xem App\Core\Events; mô-đun sự cố mở sự cố UC-4.10),
            // vẫn trong giao dịch này.
            $orphan = function (?int $orderId, string $reason) use ($bankTransactionId, $transfer): string {
                $this->payments->setBankTransactionMismatch($bankTransactionId, $orderId, $reason);
                Events::dispatch('payment.orphan_transfer', [
                    'bank_transaction_id' => $bankTransactionId, 'order_id' => $orderId, 'amount' => $transfer->amount,
                    'reason' => $reason, 'source' => 'webhook',
                ]);
                return self::RESULT_UNMATCHED;
            };

            // Ngân hàng có thể chèn thêm chữ, dấu chấm, dấu cách quanh nội dung: chỉ giữ chữ và số rồi tìm mã bên trong
            $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $transfer->content));
            $found      = $normalized === '' ? null : $this->payments->findByContent($normalized);
            if ($found === null) {
                return $orphan(null, 'no_order');
            }

            // Khoá đơn trước, rồi khoá và đọc lại yêu cầu thanh toán
            $order   = $this->orders->findByIdForUpdate($found->orderId);
            $payment = $this->payments->findByIdForUpdate($found->id);
            if ($order === null || $payment === null) {
                return $orphan($found->orderId, 'no_order');
            }
            if ($order->status === 'cancelled') {
                return $orphan($order->id, 'cancelled');      // tiền về cho đơn đã (tự) huỷ: không xác nhận lại đơn
            }
            if (!$payment->isPending() || $order->hasReceivedMoney()) {
                return $orphan($order->id, 'not_pending');    // đơn đã được ghi nhận tiền trước đó: khoản này là thu dư
            }
            // Xét hạn theo lúc ngân hàng ghi nhận tiền (webhook có thể đến trễ vài phút so với lúc khách chuyển)
            $paidTime = min(time(), strtotime($transfer->receivedAt) ?: time());
            if ($payment->isOverdue($paidTime)) {
                $this->orderService->expirePayment($payment->id);
                return $orphan($order->id, 'late');
            }
            if ($transfer->amount < $payment->amount) {
                // Chuyển thiếu: không tự xác nhận, lưu "chưa khớp" chờ nhân viên. Đơn vẫn còn chờ, khách chuyển bù được
                // nên không coi là tiền mồ côi (không phát sự kiện).
                $this->payments->setBankTransactionMismatch($bankTransactionId, $order->id, 'underpaid');
                return self::RESULT_UNMATCHED;
            }

            $this->payments->linkBankTransaction($bankTransactionId, $payment->id);
            $this->settle($order, $payment, $transfer->amount, null, 'webhook', date('Y-m-d H:i:s'));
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

    // ------------------------------------------------------------------
    // Nhân viên xác nhận giao dịch (UC-2.15)
    // ------------------------------------------------------------------

    /**
     * Nhân viên xác nhận đã nhận tiền cho một yêu cầu đang chờ (ảnh mã QR của tiệm, hoặc tiền về nhưng sai nội dung).
     * Ghi lại người xác nhận vào payments.confirmed_by; đơn đang "Chờ xác nhận" được chuyển luôn sang "Đã xác nhận";
     * xếp thư biên nhận (UC-2.8).
     *
     * @throws ValidationException khi đơn đã huỷ / đã thanh toán hoặc yêu cầu không còn chờ ("... không xác nhận thanh toán được")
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
            if ($order === null || $payment === null) {
                throw new ValidationException('Không tìm thấy yêu cầu thanh toán.');
            }
            if ($order->status === 'cancelled') {
                throw new ValidationException('Đơn hàng đã bị huỷ nên không xác nhận thanh toán được.');
            }
            if ($order->hasReceivedMoney() || $payment->isPaid()) {
                throw new ValidationException('Đơn hàng đã được ghi nhận thanh toán nên không xác nhận thanh toán được.');
            }
            if (!$payment->isPending()) {
                throw new ValidationException('Yêu cầu thanh toán này không còn ở trạng thái chờ nên không xác nhận thanh toán được.');
            }
            $this->settle($order, $payment, $payment->amount, $staffId, 'staff', date('Y-m-d H:i:s'));
        });
    }

    /**
     * Gắn một giao dịch chưa khớp (tiền về nhưng sai / thiếu nội dung) vào yêu cầu đang chờ của một đơn,
     * rồi ghi đã thanh toán như confirmManually(). Một giao dịch chỉ gắn vào một đơn; giao dịch ít tiền hơn đơn thì không gắn được.
     *
     * Đơn đã huỷ: không xác nhận thanh toán; giao dịch được giữ ở "chưa khớp", ghi lại đơn đã nhận ra và phát
     * payment.orphan_transfer để mô-đun sự cố mở sự cố (UC-4.10). Việc ghi này ĐƯỢC LƯU rồi mới báo lỗi cho nhân viên.
     *
     * @throws ValidationException khi giao dịch đã được gắn, đơn đã huỷ / đã thanh toán / không còn chờ tiền hoặc số tiền không đủ
     */
    public function attachBankTransaction(int $bankTransactionId, int $orderId, int $staffId): void
    {
        $refused = $this->orders->transaction(function () use ($bankTransactionId, $orderId, $staffId): ?string {
            // Khoá đơn trước rồi mới tới yêu cầu thanh toán và giao dịch (cùng thứ tự với các thao tác khác)
            $order = $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            $transaction = $this->payments->findBankTransactionForUpdate($bankTransactionId);
            if ($transaction === null) {
                throw new ValidationException('Không tìm thấy giao dịch ngân hàng.');
            }
            if ($transaction['payment_id'] !== null) {
                throw new ValidationException('Giao dịch này đã được gắn với một đơn khác.');
            }
            if ($order->status === 'cancelled') {
                // Tiền về cho đơn đã huỷ: không xác nhận lại đơn. Chỉ báo sự cố một lần cho mỗi cặp giao dịch - đơn.
                $known = ($transaction['mismatch'] ?? null) === 'cancelled' && (int) ($transaction['order_id'] ?? 0) === $order->id;
                if (!$known) {
                    $this->payments->setBankTransactionMismatch((int) $transaction['id'], $order->id, 'cancelled');
                    Events::dispatch('payment.orphan_transfer', [
                        'bank_transaction_id' => (int) $transaction['id'], 'order_id' => $order->id,
                        'amount' => (int) $transaction['amount'], 'reason' => 'cancelled', 'source' => 'staff',
                    ]);
                }
                return 'Đơn ' . $order->code . ' đã bị huỷ nên không xác nhận thanh toán được. '
                    . 'Giao dịch được giữ ở "chưa khớp" để tiệm xử lý trả lại tiền cho khách.';
            }
            if ($order->hasReceivedMoney()) {
                throw new ValidationException('Đơn ' . $order->code . ' đã được ghi nhận thanh toán nên không xác nhận thanh toán được.');
            }
            $pending = $this->payments->pendingOfOrder($order->id);
            $payment = $pending === null ? null : $this->payments->findByIdForUpdate($pending->id);
            if ($payment === null || !$payment->isPending()) {
                throw new ValidationException('Đơn ' . $order->code . ' không có yêu cầu thanh toán nào đang chờ nên không xác nhận thanh toán được.');
            }
            if ($transaction['amount'] < $payment->amount) {
                throw new ValidationException(
                    'Giao dịch chỉ có ' . money($transaction['amount']) . ', ít hơn số tiền của đơn ' . $order->code
                    . ' (' . money($payment->amount) . '). Nếu khách đã chuyển bù đủ, hãy xác nhận ở trang đơn hàng.'
                );
            }
            $this->payments->linkBankTransaction((int) $transaction['id'], $payment->id);
            $this->settle($order, $payment, (int) $transaction['amount'], $staffId, 'staff', date('Y-m-d H:i:s'));
            return null;
        });
        if ($refused !== null) {
            throw new ValidationException($refused);
        }
    }
}
