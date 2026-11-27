<?php
namespace App\Services\Payment;

/**
 * Giao tiếp với cổng thanh toán VNPAY (API phiên bản 2.1.0).
 *
 * Cấu hình trong .env (đăng ký tài khoản thử nghiệm miễn phí tại https://sandbox.vnpayment.vn/devreg/):
 *   VNPAY_TMN_CODE     mã website do VNPAY cấp
 *   VNPAY_HASH_SECRET  chuỗi bí mật dùng ký dữ liệu - KHÔNG BAO GIỜ gửi ra trình duyệt hay ghi vào mã nguồn
 *   VNPAY_URL          trang thanh toán (mặc định là môi trường sandbox)
 *
 * Bảo mật: mọi tham số gửi đi và nhận về đều kèm chữ ký vnp_SecureHash = HMAC-SHA512(chuỗi tham số đã sắp xếp,
 * HASH_SECRET). Kẻ xấu sửa số tiền hay mã đơn trên URL sẽ làm chữ ký không khớp và bị từ chối.
 */
class VnpayGateway
{
    public const SANDBOX_URL = 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

    public function isConfigured(): bool
    {
        return $this->tmnCode() !== '' && $this->secret() !== '';
    }

    /**
     * URL chuyển khách sang trang thanh toán của VNPAY.
     *
     * @param string $txnRef    mã giao dịch phía website, duy nhất (dùng payments.transfer_content)
     * @param int    $amount    số tiền VND
     * @param string $expiresAt hạn thanh toán "Y-m-d H:i:s" (giờ Việt Nam)
     */
    public function paymentUrl(string $txnRef, int $amount, string $orderInfo, string $returnUrl, string $clientIp, string $expiresAt): string
    {
        $params = [
            'vnp_Version'    => '2.1.0',
            'vnp_Command'    => 'pay',
            'vnp_TmnCode'    => $this->tmnCode(),
            'vnp_Amount'     => (string) ($amount * 100),      // VNPAY tính theo đơn vị nhỏ nhất (x100)
            'vnp_CurrCode'   => 'VND',
            'vnp_TxnRef'     => $txnRef,
            'vnp_OrderInfo'  => $orderInfo,
            'vnp_OrderType'  => 'other',
            'vnp_Locale'     => 'vn',
            'vnp_ReturnUrl'  => $returnUrl,
            'vnp_IpAddr'     => $clientIp,
            'vnp_CreateDate' => date('YmdHis'),
            'vnp_ExpireDate' => date('YmdHis', strtotime($expiresAt)),
        ];
        $query = $this->buildQuery($params);
        return $this->baseUrl() . '?' . $query . '&vnp_SecureHash=' . $this->sign($query);
    }

    /**
     * Kiểm tra chữ ký của dữ liệu VNPAY gửi về (Return URL hoặc IPN).
     *
     * @param array $input thường là $_GET
     */
    public function verify(array $input): bool
    {
        $hash = (string) ($input['vnp_SecureHash'] ?? '');
        if ($hash === '' || !$this->isConfigured()) {
            return false;
        }
        $params = [];
        foreach ($input as $key => $value) {
            if (is_string($key) && strncmp($key, 'vnp_', 4) === 0 && $key !== 'vnp_SecureHash' && $key !== 'vnp_SecureHashType') {
                $params[$key] = (string) $value;
            }
        }
        return hash_equals($this->sign($this->buildQuery($params)), strtolower($hash));
    }

    /** Giao dịch thành công: cả mã phản hồi và trạng thái giao dịch đều là "00". */
    public static function isSuccess(array $input): bool
    {
        return ($input['vnp_ResponseCode'] ?? '') === '00' && ($input['vnp_TransactionStatus'] ?? '') === '00';
    }

    /** Số tiền VND trong dữ liệu trả về (VNPAY gửi số tiền x100). */
    public static function amountOf(array $input): int
    {
        return intdiv((int) ($input['vnp_Amount'] ?? 0), 100);
    }

    /** Lời giải thích cho khách theo mã phản hồi thường gặp của VNPAY. */
    public static function responseMessage(string $code): string
    {
        $messages = [
            '00' => 'Giao dịch thành công.',
            '07' => 'Giao dịch bị nghi ngờ gian lận, tiền đã bị trừ và đang chờ ngân hàng xác minh.',
            '09' => 'Thẻ/tài khoản chưa đăng ký dịch vụ Internet Banking.',
            '10' => 'Bạn xác thực thông tin thẻ/tài khoản sai quá 3 lần.',
            '11' => 'Đã hết thời gian chờ thanh toán.',
            '12' => 'Thẻ/tài khoản đang bị khoá.',
            '13' => 'Bạn nhập sai mật khẩu xác thực giao dịch (OTP).',
            '24' => 'Bạn đã huỷ giao dịch.',
            '51' => 'Tài khoản không đủ số dư.',
            '65' => 'Tài khoản đã vượt quá hạn mức giao dịch trong ngày.',
            '75' => 'Ngân hàng thanh toán đang bảo trì.',
            '79' => 'Bạn nhập sai mật khẩu thanh toán quá số lần quy định.',
        ];
        return $messages[$code] ?? 'Giao dịch không thành công (mã ' . $code . ').';
    }

    /** Chuỗi tham số theo đúng quy tắc của VNPAY: sắp xếp theo tên, mã hoá URL từng khoá và giá trị. */
    private function buildQuery(array $params): string
    {
        ksort($params);
        $parts = [];
        foreach ($params as $key => $value) {
            if ($value === '') {
                continue;
            }
            $parts[] = urlencode($key) . '=' . urlencode($value);
        }
        return implode('&', $parts);
    }

    private function sign(string $data): string
    {
        return hash_hmac('sha512', $data, $this->secret());
    }

    private function tmnCode(): string
    {
        return trim((string) env('VNPAY_TMN_CODE', ''));
    }

    private function secret(): string
    {
        return trim((string) env('VNPAY_HASH_SECRET', ''));
    }

    private function baseUrl(): string
    {
        return (string) (env('VNPAY_URL') ?: self::SANDBOX_URL);
    }
}
