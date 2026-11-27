<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Services\Payment\VnpayGateway;
use App\Services\PaymentService;

/**
 * Cổng thanh toán VNPAY.
 *  - GET /thanh-toan/vnpay/{code}    khách (đã đăng nhập, chủ đơn) được chuyển sang trang thanh toán của VNPAY
 *  - GET /thanh-toan/vnpay/ket-qua   Return URL: trình duyệt của khách quay về sau khi thanh toán
 *  - GET /thanh-toan/vnpay/ipn       IPN: máy chủ VNPAY gọi thẳng để báo kết quả (trả JSON RspCode/Message)
 * Kết quả chỉ được tin khi chữ ký HMAC-SHA512 hợp lệ; IPN và Return dùng chung một hàm xử lý, gọi lặp không sao.
 */
class VnpayController extends Controller
{
    private PaymentService $payments;

    public function __construct()
    {
        $this->payments = new PaymentService();
    }

    public function pay(string $code): void
    {
        $order = (new OrderRepository())->findByCode($code);
        if ($order === null || $order->userId !== Auth::id()) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy trang']);
            return;
        }
        $payment = (new PaymentRepository())->pendingOfOrder($order->id);
        if ($payment === null || $payment->method !== 'vnpay' || $order->status === 'cancelled' || $order->isPaid()) {
            flash('error', 'Đơn hàng này không còn chờ thanh toán qua VNPAY.');
            redirect($order->url());
        }
        if ($payment->isOverdue()) {
            flash('error', 'Đã hết thời gian thanh toán của đơn này.');
            redirect($order->url());
        }
        redirect($this->payments->vnpayUrl($payment, $order->code));
    }

    /** Khách quay về từ VNPAY: ghi nhận (nếu IPN chưa tới) rồi đưa về trang đơn kèm thông báo. */
    public function return(): void
    {
        $result  = $this->payments->handleVnpayResult($_GET);
        $payment = $result['payment'];
        $order   = $payment !== null ? (new OrderRepository())->findById($payment->orderId) : null;

        switch ($result['code']) {
            case PaymentService::VNPAY_OK:
            case PaymentService::VNPAY_ALREADY:
                flash($payment !== null && $payment->status === 'paid' ? 'success' : 'error',
                    $payment !== null && $payment->status === 'paid'
                        ? 'Thanh toán VNPAY thành công. Cảm ơn bạn!'
                        : 'Giao dịch này đã được xử lý trước đó.');
                break;
            case PaymentService::VNPAY_FAILED:
                flash('error', 'Thanh toán chưa thành công: ' . VnpayGateway::responseMessage((string) ($_GET['vnp_ResponseCode'] ?? ''))
                    . ' Bạn có thể bấm "Thanh toán qua VNPAY" để thử lại.');
                break;
            case PaymentService::VNPAY_BAD_AMOUNT:
                flash('error', 'Số tiền thanh toán không khớp với đơn hàng. Vui lòng liên hệ tiệm.');
                break;
            default:
                flash('error', 'Không xác thực được kết quả thanh toán từ VNPAY.');
        }
        redirect($order !== null ? $order->url() : '/tai-khoan/don-hang');
    }

    /** IPN: phải trả đúng định dạng VNPAY yêu cầu, VNPAY sẽ gọi lại nếu không nhận được "00"/"02". */
    public function ipn(): void
    {
        $code = $this->payments->handleVnpayResult($_GET)['code'];
        $messages = [
            PaymentService::VNPAY_OK         => 'Confirm Success',
            PaymentService::VNPAY_ALREADY    => 'Order already confirmed',
            PaymentService::VNPAY_NOT_FOUND  => 'Order not found',
            PaymentService::VNPAY_BAD_AMOUNT => 'Invalid amount',
            PaymentService::VNPAY_BAD_HASH   => 'Invalid signature',
        ];
        if ($code === PaymentService::VNPAY_FAILED) {
            // Giao dịch thất bại là kết quả hợp lệ: đã nhận thông tin, đơn vẫn chờ thanh toán
            $code = PaymentService::VNPAY_OK;
            $messages[$code] = 'Confirm Success';
        }
        $this->json(['RspCode' => $code, 'Message' => $messages[$code] ?? 'Unknown error']);
    }
}
