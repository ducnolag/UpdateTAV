<?php
namespace App\Services\Order;

use App\Core\Events;
use App\Core\ValidationException;
use App\Models\Order;
use App\Models\Payment;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PaymentRepository;
use App\Services\System\ActivityLog;

/**
 * Cổng thanh toán VNPAY (UC-2.7), theo chuẩn tích hợp bản 2.1.0: tham số vnp_*, chữ ký HMAC-SHA512.
 *
 * Cấu hình trong .env (thiếu mã website hoặc khoá bí mật thì phương thức này không hiện ở trang thanh toán):
 *   VNPAY_TMN_CODE     mã website (vnp_TmnCode) VNPAY cấp
 *   VNPAY_HASH_SECRET  khoá bí mật dùng để ký và kiểm tra chữ ký
 *   VNPAY_URL          địa chỉ trang thanh toán của cổng (mặc định: bản thử nghiệm sandbox)
 * Khai ở trang quản trị của VNPAY: IPN URL = <APP_URL>/webhook/vnpay/ipn; địa chỉ quay về do hệ thống tự gửi kèm
 * mỗi yêu cầu (<APP_URL>/thanh-toan/vnpay/ket-qua).
 *
 * Luật:
 *  - Chỉ tin kết quả có chữ ký đúng; số tiền gửi VNPAY = tổng đơn × 100.
 *  - Hạn thanh toán của đơn như chuyển khoản (tham số payment_expire_minutes); quá hạn đơn tự huỷ.
 *  - Kết quả về hai lần (IPN từ máy chủ VNPAY và trình duyệt của khách quay về) chỉ ghi nhận một lần:
 *    cả hai đi qua handleResult(), khoá đơn rồi khoá lần thanh toán trước khi ghi.
 *  - Mỗi lần chuyển khách sang cổng dùng một mã tham chiếu riêng (vnp_TxnRef = <mã đơn>P<id lần thanh toán>N<lần thứ>).
 *    Cổng báo thất bại thì lần thanh toán đó thành "Thất bại" và hệ thống mở một lần mới cho khách bấm "Thử lại";
 *    đơn vẫn chờ tới hết hạn.
 */
class VnpayService
{
    public const PROVIDER = 'vnpay';
    public const METHOD   = 'vnpay';

    private const VERSION     = '2.1.0';
    private const DEFAULT_URL = 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

    // Kết quả của handleResult()
    public const RESULT_INVALID_SIGNATURE = 'invalid_signature';   // sai chữ ký: từ chối
    public const RESULT_NOT_FOUND         = 'not_found';           // không có lần thanh toán nào theo mã tham chiếu
    public const RESULT_AMOUNT_MISMATCH   = 'amount_mismatch';     // số tiền không khớp tổng đơn
    public const RESULT_PAID              = 'paid';                // vừa ghi "Đã thanh toán"
    public const RESULT_ALREADY_PAID      = 'already_paid';        // kết quả này đã ghi nhận ở lần báo trước
    public const RESULT_FAILED            = 'failed';              // khách huỷ / thẻ lỗi
    public const RESULT_ORPHAN            = 'orphan';              // tiền về nhưng đơn đã huỷ / hết hạn / đã trả bằng lần khác

    public const AMOUNT_MISMATCH_MESSAGE = 'Số tiền thanh toán không khớp với đơn hàng. Vui lòng liên hệ tiệm.';
    public const SUCCESS_MESSAGE         = 'Thanh toán VNPAY thành công. Cảm ơn bạn!';
    public const FAILURE_PREFIX          = 'Thanh toán chưa thành công: ';

    /** Lý do thất bại theo mã kết quả vnp_ResponseCode (tài liệu VNPAY). */
    private const FAILURE_REASONS = [
        '07' => 'giao dịch bị nghi ngờ gian lận',
        '09' => 'thẻ / tài khoản chưa đăng ký dịch vụ Internet Banking',
        '10' => 'xác thực thông tin thẻ / tài khoản sai quá 3 lần',
        '11' => 'đã hết hạn chờ thanh toán',
        '12' => 'thẻ / tài khoản bị khoá',
        '13' => 'nhập sai mật khẩu xác thực giao dịch (OTP)',
        '24' => 'bạn đã huỷ giao dịch',
        '51' => 'tài khoản không đủ số dư',
        '65' => 'tài khoản đã vượt hạn mức giao dịch trong ngày',
        '75' => 'ngân hàng thanh toán đang bảo trì',
        '79' => 'nhập sai mật khẩu thanh toán quá số lần quy định',
    ];

    private PaymentRepository $payments;
    private OrderRepository $orders;
    private PaymentService $paymentService;

    public function __construct(?PaymentRepository $payments = null, ?OrderRepository $orders = null, ?PaymentService $paymentService = null)
    {
        $this->payments       = $payments ?? new PaymentRepository();
        $this->orders         = $orders ?? new OrderRepository();
        $this->paymentService = $paymentService ?? new PaymentService($this->payments, $this->orders);
    }

    // ------------------------------------------------------------------
    // Cấu hình
    // ------------------------------------------------------------------

    /** Tiệm đã cấu hình cổng VNPAY (D-03): đủ mã website và khoá bí mật trong .env. */
    public static function configured(): bool
    {
        return trim((string) env('VNPAY_TMN_CODE', '')) !== '' && trim((string) env('VNPAY_HASH_SECRET', '')) !== '';
    }

    private static function secret(): string
    {
        return trim((string) env('VNPAY_HASH_SECRET', ''));
    }

    public static function gatewayUrl(): string
    {
        $url = trim((string) env('VNPAY_URL', ''));
        return $url !== '' ? $url : self::DEFAULT_URL;
    }

    // ------------------------------------------------------------------
    // Tạo yêu cầu thanh toán có ký số
    // ------------------------------------------------------------------

    /**
     * Khách bấm "Thanh toán qua VNPAY" / "Thử lại": ghi một lần chuyển sang cổng cho lần thanh toán đang chờ của đơn
     * rồi trả về địa chỉ trang VNPAY (đã ký) để chuyển khách tới.
     *
     * @throws ValidationException khi cổng chưa cấu hình, đơn không còn chờ thanh toán hoặc đã hết hạn
     */
    public function start(Order $order, string $ip): string
    {
        if (!self::configured()) {
            throw new ValidationException('Tiệm hiện chưa nhận thanh toán qua VNPAY. Vui lòng liên hệ tiệm.');
        }
        return $this->orders->transaction(function () use ($order, $ip): string {
            $current = $this->orders->findByIdForUpdate($order->id);
            $pending = $current === null ? null : $this->payments->pendingOfOrder($current->id);
            $payment = $pending === null ? null : $this->payments->findByIdForUpdate($pending->id);
            if ($current === null || $payment === null || !$payment->isPending() || !$payment->isGateway()
                || $current->status === 'cancelled' || $current->hasReceivedMoney()) {
                throw new ValidationException('Đơn hàng không còn ở trạng thái chờ thanh toán.');
            }
            if ($payment->isOverdue()) {
                throw new ValidationException('Đã hết thời gian thanh toán của đơn này.');
            }
            $now = date('Y-m-d H:i:s');
            $this->payments->markGatewayRequested($payment->id, $now);
            return $this->paymentUrl($current, $payment, $payment->gatewayAttempts + 1, $ip, $now);
        });
    }

    /** Đơn VNPAY đang chờ mà chưa lần nào được chuyển sang cổng (vừa đặt xong): hệ thống tự chuyển khách đi (UC-2.7 bước 2). */
    public function shouldRedirectAfterOrder(?Payment $payment): bool
    {
        return self::configured() && $payment !== null && $payment->isGateway() && $payment->isPending()
            && $payment->gatewayAttempts === 0 && !$payment->isOverdue();
    }

    /** Mã tham chiếu gửi sang cổng cho lần chuyển thứ $attempt của một lần thanh toán. */
    public static function txnRef(string $orderCode, int $paymentId, int $attempt): string
    {
        return $orderCode . 'P' . $paymentId . 'N' . $attempt;
    }

    /** Địa chỉ trang thanh toán VNPAY kèm tham số đã ký (số tiền = tổng đơn × 100, hạn = hạn thanh toán của đơn). */
    private function paymentUrl(Order $order, Payment $payment, int $attempt, string $ip, string $now): string
    {
        $params = [
            'vnp_Version'    => self::VERSION,
            'vnp_Command'    => 'pay',
            'vnp_TmnCode'    => trim((string) env('VNPAY_TMN_CODE', '')),
            'vnp_Amount'     => (string) ($payment->amount * 100),
            'vnp_CurrCode'   => 'VND',
            'vnp_TxnRef'     => self::txnRef($order->code, $payment->id, $attempt),
            'vnp_OrderInfo'  => 'Thanh toan don hang ' . $order->code,
            'vnp_OrderType'  => 'other',
            'vnp_Locale'     => 'vn',
            'vnp_ReturnUrl'  => app_url('/thanh-toan/vnpay/ket-qua'),
            'vnp_IpAddr'     => $ip !== '' ? $ip : '127.0.0.1',
            'vnp_CreateDate' => date('YmdHis', strtotime($now)),
            'vnp_ExpireDate' => date('YmdHis', strtotime($payment->expiresAt)),
        ];
        return self::gatewayUrl() . '?' . self::signedQuery($params, self::secret());
    }

    // ------------------------------------------------------------------
    // Chữ ký
    // ------------------------------------------------------------------

    /**
     * Chuỗi dữ liệu để ký theo chuẩn 2.1.0: các tham số vnp_* (trừ chữ ký) sắp theo tên, mỗi cặp "tên=giá trị" đã mã hoá URL,
     * nối bằng "&".
     */
    public static function hashData(array $params): string
    {
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            if (strncmp((string) $key, 'vnp_', 4) !== 0 || !is_scalar($value) || (string) $value === '') {
                continue;
            }
            $pairs[] = urlencode((string) $key) . '=' . urlencode((string) $value);
        }
        return implode('&', $pairs);
    }

    public static function sign(array $params, string $secret): string
    {
        return hash_hmac('sha512', self::hashData($params), $secret);
    }

    /** Chuỗi truy vấn đã ký (dùng khi tạo yêu cầu; script kiểm thử cũng dùng để tự ký kết quả giả). */
    public static function signedQuery(array $params, string $secret): string
    {
        return self::hashData($params) . '&vnp_SecureHash=' . self::sign($params, $secret);
    }

    /** Kết quả cổng gửi về có chữ ký đúng không. Chưa cấu hình khoá bí mật thì từ chối tất cả. */
    public function verifySignature(array $params): bool
    {
        $secret = self::secret();
        $given  = $params['vnp_SecureHash'] ?? null;
        if ($secret === '' || !is_string($given) || $given === '') {
            return false;
        }
        return hash_equals(self::sign($params, $secret), strtolower($given));
    }

    // ------------------------------------------------------------------
    // Kết quả cổng báo về (IPN và trang quay về)
    // ------------------------------------------------------------------

    /**
     * Xử lý kết quả thanh toán do VNPAY báo về máy chủ (IPN) hoặc do trình duyệt của khách mang về (trang quay về).
     * Kiểm tra chữ ký, mã tham chiếu, số tiền, mã kết quả; chỉ ghi "Đã thanh toán" một lần.
     *
     * @param array  $params các tham số vnp_* nhận được
     * @param string $source 'ipn' | 'return' (ghi nhật ký)
     * @return array{result: string, order_code: ?string, reason: ?string}
     *         result: một hằng RESULT_*; order_code: mã đơn tìm được (để đưa khách về trang đơn);
     *         reason: lý do thất bại (khi result = RESULT_FAILED)
     */
    public function handleResult(array $params, string $source): array
    {
        $ref = is_string($params['vnp_TxnRef'] ?? null) ? $params['vnp_TxnRef'] : '';
        if (!$this->verifySignature($params)) {
            // Từ chối kết quả, ghi nhật ký (UC-2.7). Mã đơn chỉ dùng để đưa khách về đúng trang, không ghi gì vào đơn.
            error_log('[vnpay] Từ chối kết quả sai chữ ký (' . $source . '), mã tham chiếu: ' . substr($ref, 0, 60));
            if (self::configured()) {
                // Cổng chưa cấu hình thì không có kết quả nào để đối chiếu: chỉ ghi log máy chủ, không làm đầy nhật ký thao tác.
                ActivityLog::record('payment.vnpay_rejected', null, null, 'Kết quả VNPAY sai chữ ký (' . $source . '), mã tham chiếu ' . mb_substr($ref, 0, 60));
            }
            $found = $this->locate($ref);
            return ['result' => self::RESULT_INVALID_SIGNATURE, 'order_code' => $found === null ? null : $found['order']->code, 'reason' => null];
        }
        $found = $this->locate($ref);
        if ($found === null) {
            return ['result' => self::RESULT_NOT_FOUND, 'order_code' => null, 'reason' => null];
        }

        $code    = is_string($params['vnp_ResponseCode'] ?? null) ? $params['vnp_ResponseCode'] : '';
        $state   = is_string($params['vnp_TransactionStatus'] ?? null) ? $params['vnp_TransactionStatus'] : $code;
        $success = $code === '00' && $state === '00';
        $amount  = is_string($params['vnp_Amount'] ?? null) && ctype_digit($params['vnp_Amount']) ? $params['vnp_Amount'] : '';
        $txnNo   = is_string($params['vnp_TransactionNo'] ?? null) ? substr($params['vnp_TransactionNo'], 0, 50) : '';
        $paidAt  = $this->payDate($params['vnp_PayDate'] ?? null);

        $outcome = $this->orders->transaction(function () use ($found, $ref, $success, $code, $amount, $txnNo, $paidAt, $params): array {
            // Khoá đơn trước rồi mới khoá lần thanh toán (cùng thứ tự với mọi thao tác thanh toán khác)
            $order   = $this->orders->findByIdForUpdate($found['order']->id);
            $payment = $this->payments->findByIdForUpdate($found['payment']->id);
            if ($order === null || $payment === null) {
                return ['result' => self::RESULT_NOT_FOUND, 'reason' => null];
            }

            if ($amount !== (string) ($payment->amount * 100)) {
                // Sai số tiền: không ghi đã trả. Cổng báo đã thu tiền thì giữ giao dịch ở "chưa khớp" để nhân viên đối soát.
                if ($success) {
                    $this->recordUnmatched($ref, $txnNo, (int) floor(((int) $amount) / 100), $paidAt, $params, $order->id, 'amount');
                }
                return ['result' => self::RESULT_AMOUNT_MISMATCH, 'reason' => null];
            }

            if (!$success) {
                $reason = self::failureReason($code);
                // Chỉ kết quả của lần chuyển mới nhất mới đóng lần thanh toán; kết quả cũ về muộn không đụng tới lần đang chờ
                if ($payment->isPending() && $found['attempt'] === $payment->gatewayAttempts) {
                    $this->payments->markFailed($payment->id, $code === '' ? null : substr($code, 0, 10), $reason);
                    if ($order->status !== 'cancelled' && !$order->hasReceivedMoney()) {
                        $this->openRetry($order, $payment);
                    }
                }
                return ['result' => self::RESULT_FAILED, 'reason' => $reason];
            }

            // ----- Cổng báo thành công, đúng số tiền -----
            if ($payment->isPaid()) {
                return ['result' => self::RESULT_ALREADY_PAID, 'reason' => null];      // báo lần 2: bỏ qua, không ghi lần hai
            }
            $paidTime = min(time(), strtotime($paidAt) ?: time());
            if ($payment->isPending() && $order->status !== 'cancelled' && !$order->hasReceivedMoney() && !$payment->isOverdue($paidTime)) {
                $this->payments->setGatewayResult($payment->id, $txnNo === '' ? null : $txnNo, '00');
                $this->paymentService->settle($order, $payment, $payment->amount, null, 'vnpay', date('Y-m-d H:i:s'));
                return ['result' => self::RESULT_PAID, 'reason' => null];
            }

            // Tiền về nhưng không ghi cho đơn được: đơn đã huỷ / lần thanh toán đã hết hiệu lực hoặc thất bại / đơn đã trả bằng lần khác /
            // tiền về sau hạn. Không xác nhận lại đơn: giữ giao dịch "chưa khớp" và báo cho mô-đun sự cố (UC-4.10).
            if ($payment->isOverdue($paidTime)) {
                $this->paymentService->expireOverdue($payment->id);
                $reasonCode = 'late';
            } else {
                $reasonCode = $order->status === 'cancelled' ? 'cancelled' : 'not_pending';
            }
            $bankTransactionId = $this->recordUnmatched($ref, $txnNo, $payment->amount, $paidAt, $params, $order->id, $reasonCode);
            if ($bankTransactionId !== null) {
                Events::dispatch('payment.orphan_transfer', [
                    'bank_transaction_id' => $bankTransactionId, 'order_id' => $order->id, 'amount' => $payment->amount,
                    'reason' => $reasonCode, 'source' => 'vnpay',
                ]);
            }
            return ['result' => self::RESULT_ORPHAN, 'reason' => null];
        });

        return $outcome + ['order_code' => $found['order']->code];
    }

    /** Câu báo cho khách khi cổng trả về mã không thành công. */
    public static function failureReason(string $code): string
    {
        return self::FAILURE_REASONS[$code] ?? ('giao dịch không thành công' . ($code !== '' ? ' (mã ' . $code . ')' : ''));
    }

    /**
     * Tìm lần thanh toán theo mã tham chiếu "<mã đơn>P<id lần thanh toán>N<lần thứ>" (không khoá dòng).
     *
     * @return array{order: Order, payment: Payment, attempt: int}|null
     */
    private function locate(string $ref): ?array
    {
        if (!preg_match('/^([A-Z0-9]{6,20})P(\d{1,10})N(\d{1,5})$/', $ref, $m)) {
            return null;
        }
        $payment = $this->payments->findById((int) $m[2]);
        if ($payment === null || !$payment->isGateway()) {
            return null;
        }
        $order = $this->orders->findById($payment->orderId);
        if ($order === null || $order->code !== $m[1]) {
            return null;
        }
        return ['order' => $order, 'payment' => $payment, 'attempt' => (int) $m[3]];
    }

    /** Cổng báo thất bại: mở một lần thanh toán mới (cùng hạn của đơn) để khách bấm "Thử lại". */
    private function openRetry(Order $order, Payment $failed): void
    {
        $base    = $order->code . 'V';
        $number  = $this->payments->countOfOrder($order->id) + 1;
        $content = $base . $number;
        for ($try = 0; $this->payments->transferContentExists($content); $try++) {
            if ($try >= 5) {
                throw new \RuntimeException('Không sinh được mã tham chiếu thanh toán duy nhất.');
            }
            $content = $base . (++$number);
        }
        $this->payments->create($order->id, self::METHOD, $content, $failed->amount, $failed->expiresAt, date('Y-m-d H:i:s'));
    }

    /**
     * Giữ bằng chứng một khoản cổng báo đã thu nhưng không ghi cho đơn được, ở sổ giao dịch chưa khớp (bank_transactions).
     *
     * @return int|null id giao dịch vừa ghi; null nếu giao dịch này đã được ghi ở lần báo trước
     */
    private function recordUnmatched(string $ref, string $txnNo, int $amount, string $paidAt, array $params, int $orderId, string $reason): ?int
    {
        unset($params['vnp_SecureHash']);
        $id = $this->payments->insertBankTransaction(
            self::PROVIDER,
            substr($txnNo !== '' && $txnNo !== '0' ? $txnNo : $ref, 0, 100),
            max(0, $amount),
            mb_substr($ref, 0, 255),
            $paidAt,
            substr((string) json_encode($params, JSON_UNESCAPED_UNICODE), 0, 60000)
        );
        if ($id !== null) {
            $this->payments->setBankTransactionMismatch($id, $orderId, $reason);
        }
        return $id;
    }

    /** vnp_PayDate dạng yyyyMMddHHmmss (giờ Việt Nam) -> "Y-m-d H:i:s"; thiếu hoặc sai dạng thì lấy giờ hiện tại. */
    private function payDate($value): string
    {
        if (is_string($value) && preg_match('/^\d{14}$/', $value)) {
            $date = \DateTime::createFromFormat('YmdHis', $value);
            if ($date !== false) {
                return $date->format('Y-m-d H:i:s');
            }
        }
        return date('Y-m-d H:i:s');
    }
}
