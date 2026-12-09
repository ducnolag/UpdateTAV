<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\Order\OrderService;
use App\Services\Order\VnpayService;

/**
 * Thanh toán qua cổng VNPAY (UC-2.7):
 *  - start():    khách bấm "Thanh toán qua VNPAY" / "Thử lại" ở trang đơn -> chuyển sang trang VNPAY (yêu cầu có hạn, đã ký);
 *  - ipn():      máy chủ VNPAY báo kết quả về máy chủ của tiệm (không có CSRF token; xác thực bằng chữ ký);
 *  - returned(): trình duyệt của khách quay về sau khi thanh toán.
 * Kết quả về hai đường chỉ được ghi nhận một lần (VnpayService::handleResult()).
 */
class PaymentController extends Controller
{
    private VnpayService $vnpay;

    public function __construct()
    {
        $this->vnpay = new VnpayService();
    }

    /** POST /don-hang/{code}/vnpay */
    public function start(string $code): void
    {
        $order = (new OrderService())->findForUser($code, (int) Auth::id());
        if ($order === null) {
            // Đơn không tồn tại hoặc của người khác đều trả 404 như nhau
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy trang']);
            return;
        }
        try {
            $url = $this->vnpay->start($order, client_ip());
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
            redirect($order->url());
        }
        redirect($url);
    }

    /** GET /thanh-toan/vnpay/ket-qua: khách quay về từ trang VNPAY. */
    public function returned(): void
    {
        $outcome = $this->vnpay->handleResult($this->vnpParams(), 'return');
        $to      = $outcome['order_code'] === null ? '/tai-khoan/don-hang' : '/don-hang/' . rawurlencode($outcome['order_code']);

        switch ($outcome['result']) {
            case VnpayService::RESULT_PAID:
            case VnpayService::RESULT_ALREADY_PAID:
                flash('success', VnpayService::SUCCESS_MESSAGE);
                break;
            case VnpayService::RESULT_FAILED:
                flash('error', VnpayService::FAILURE_PREFIX . $outcome['reason'] . '.');
                break;
            case VnpayService::RESULT_AMOUNT_MISMATCH:
                flash('error', VnpayService::AMOUNT_MISMATCH_MESSAGE);
                break;
            case VnpayService::RESULT_ORPHAN:
                flash('error', 'Đơn đã huỷ hoặc đã hết hạn thanh toán nên khoản tiền này không được ghi cho đơn. Tiệm đã ghi nhận và sẽ liên hệ để trả lại tiền cho bạn.');
                break;
            case VnpayService::RESULT_INVALID_SIGNATURE:
                flash('error', VnpayService::FAILURE_PREFIX . 'không xác minh được kết quả do VNPAY gửi về.');
                break;
            default:
                flash('error', VnpayService::FAILURE_PREFIX . 'không tìm thấy đơn hàng của giao dịch.');
        }
        redirect($to);
    }

    /** GET /webhook/vnpay/ipn: VNPAY báo kết quả về máy chủ. Trả JSON {RspCode, Message} theo tài liệu VNPAY. */
    public function ipn(): void
    {
        try {
            $outcome = $this->vnpay->handleResult($this->vnpParams(), 'ipn');
        } catch (\Throwable $e) {
            error_log('[vnpay] Lỗi khi xử lý kết quả VNPAY báo về: ' . $e);
            $this->json(['RspCode' => '99', 'Message' => 'Unknown error']);      // VNPAY sẽ gửi lại
            return;
        }
        switch ($outcome['result']) {
            case VnpayService::RESULT_INVALID_SIGNATURE:
                $this->json(['RspCode' => '97', 'Message' => 'Invalid signature']);
                return;
            case VnpayService::RESULT_NOT_FOUND:
                $this->json(['RspCode' => '01', 'Message' => 'Order not found']);
                return;
            case VnpayService::RESULT_AMOUNT_MISMATCH:
                $this->json(['RspCode' => '04', 'Message' => 'Invalid amount']);
                return;
            case VnpayService::RESULT_ALREADY_PAID:
                $this->json(['RspCode' => '02', 'Message' => 'Order already confirmed']);
                return;
            default:
                // Đã ghi nhận kết quả (thành công, thất bại, hoặc tiền về cho đơn đã huỷ được giữ để đối soát)
                $this->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
        }
    }

    /** @return array<string, string> các tham số vnp_* trên URL (bỏ tham số dạng mảng) */
    private function vnpParams(): array
    {
        $params = [];
        foreach ($_GET as $key => $value) {
            if (is_string($key) && strncmp($key, 'vnp_', 4) === 0 && is_string($value)) {
                $params[$key] = $value;
            }
        }
        return $params;
    }
}
