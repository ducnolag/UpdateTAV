<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Models\Order;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\VnpayService;
use App\Services\Support\ReviewService;

/** Các trang đơn hàng của khách: danh sách, chi tiết, trạng thái (JSON), huỷ đơn, đặt lại. */
class OrderController extends Controller
{
    private OrderService $orders;
    private PaymentService $payments;

    public function __construct()
    {
        $this->orders   = new OrderService();
        $this->payments = new PaymentService();
    }

    /** Đơn hàng của tôi. */
    public function index(): void
    {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $this->view('orders/index', $this->orders->listForUser(Auth::id(), $page) + ['title' => 'Đơn hàng của tôi']);
    }

    public function show(string $code): void
    {
        $order = $this->orders->findForUser($code, Auth::id());
        if ($order === null) {
            $this->notFound();
            return;
        }
        $payment = $this->orders->paymentOf($order);
        $waiting = $payment !== null && $payment->isPending() && !$order->hasReceivedMoney() && $order->status !== 'cancelled';

        // UC-2.7 bước 2: đơn chọn VNPAY vừa đặt xong (chưa lần nào sang cổng) thì chuyển khách sang trang VNPAY luôn.
        // Khách quay lại trang đơn sau đó (bấm Back, huỷ, thẻ lỗi) thì thấy nút "Thanh toán qua VNPAY" / "Thử lại".
        if ($waiting) {
            $vnpay = new VnpayService();
            if ($vnpay->shouldRedirectAfterOrder($payment)) {
                try {
                    redirect($vnpay->start($order, client_ip()));
                } catch (ValidationException $e) {
                    // Không tạo được yêu cầu (vừa hết hạn, cổng vừa bị gỡ cấu hình): hiện trang đơn như thường
                }
            }
        }

        $this->view('orders/show', [
            'title'     => 'Đơn hàng ' . $order->code,
            'order'     => $order,
            'items'     => $this->orders->itemsOf($order),
            'timeline'  => $this->orders->timelineOf($order),
            'payment'   => $payment,
            // Thông tin chuyển khoản chỉ hiện khi đơn còn chờ tiền
            'transfer'  => $waiting ? $this->payments->transferInfo($payment) : null,
            'waiting'   => $waiting,
            // Lần thanh toán VNPAY thất bại gần nhất của đơn còn chờ (để báo lý do và mời "Thử lại")
            'failedPayment' => $waiting && $payment->isGateway() ? $this->payments->lastFailedOf($order->id) : null,
            // Đơn tự huỷ vì hết hạn thanh toán (UC-2.12): trang báo riêng cho khách
            'paymentExpired' => $order->status === 'cancelled' && $order->cancelReason === OrderService::PAYMENT_EXPIRED_REASON,
            'canCancel' => $this->orders->canCustomerCancel($order),
            // Khối "Đánh giá đơn hàng" (UC-4.1, UC-4.2): null khi đơn không thuộc diện đánh giá; nháp đang soạn nằm trong phiên
            'reviewPanel' => (new ReviewService())->panel($order, (int) Auth::id()),
            'reviewDraft' => ReviewController::draftOf($order->id, ($_GET['sua-danh-gia'] ?? '') === '0'),
            'reviewEditing' => ($_GET['sua-danh-gia'] ?? '') === '1',
        ]);
    }

    /** Trạng thái hiện tại của đơn; trang chờ thanh toán gọi mỗi vài giây. */
    public function status(string $code): void
    {
        $order = $this->orders->findForUser($code, Auth::id());
        if ($order === null) {
            $this->json(['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'], 404);
            return;
        }
        $payment = $this->orders->paymentOf($order);
        $this->json([
            'ok'                   => true,
            'status'               => $order->status,
            'status_label'         => $order->statusLabel(),
            'payment_status'       => $order->paymentStatus,
            'payment_status_label' => $order->paymentStatusLabel(),
            'paid'                 => $order->hasReceivedMoney(),
            'payment'              => $payment === null ? null : [
                'status'       => $payment->status,
                'seconds_left' => $payment->isPending() ? $payment->secondsLeft() : 0,
                'notified'     => $payment->hasCustomerNotified(),
            ],
        ]);
    }

    /** Khách bấm "Tôi đã chuyển khoản" trên trang chờ thanh toán. */
    public function notifyTransferred(string $code): void
    {
        $order   = $this->orders->findForUser($code, Auth::id());
        $payment = $order === null ? null : $this->orders->paymentOf($order);
        if ($order === null || $payment === null) {
            $this->notFound();
            return;
        }
        try {
            $this->payments->notifyTransferred($payment);
            $this->backToOrder($code, 'success', 'Cảm ơn bạn! Tiệm sẽ kiểm tra và xác nhận đơn ngay khi nhận được tiền.');
        } catch (ValidationException $e) {
            $this->backToOrder($code, 'error', $e->getMessage());
        }
    }

    public function cancel(string $code): void
    {
        if ($this->orders->findForUser($code, Auth::id()) === null) {
            $this->notFound();
            return;
        }
        try {
            $order = $this->orders->cancelByCustomer($code, Auth::id(), (string) $this->stringInput('reason'));
        } catch (ValidationException $e) {
            $this->backToOrder($code, 'error', $e->getMessage());
            return;
        }
        $message = 'Đã huỷ đơn ' . $order->code . '.';
        if ($order->isPaid() || $order->isPartiallyRefunded()) {
            $message .= ' Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán.';
        }
        $this->backToOrder($order->code, 'success', $message);
    }

    /** Đặt lại: thêm các món của đơn vào giỏ rồi sang trang giỏ hàng. */
    public function reorder(string $code): void
    {
        if ($this->orders->findForUser($code, Auth::id()) === null) {
            $this->notFound();
            return;
        }
        try {
            $result = $this->orders->reorder($code, Auth::id());
        } catch (ValidationException $e) {
            $this->backToOrder($code, 'error', $e->getMessage());
            return;
        }

        $skipped = [];
        foreach ($result['skipped'] as $item) {
            $skipped[] = $item['name'] . ' (' . $item['reason'] . ')';
        }
        if (!$result['added']) {
            $this->backToOrder($code, 'error', 'Chưa thêm lại được món nào vào giỏ: ' . implode('; ', $skipped) . '.');
            return;
        }
        flash('success', 'Đã thêm ' . count($result['added']) . ' món của đơn ' . $code . ' vào giỏ hàng.');
        if ($skipped) {
            flash('error', 'Chưa thêm lại được: ' . implode('; ', $skipped) . '.');
        }
        redirect('/gio-hang');
    }

    // ---------- Dùng chung ----------

    /** Đơn không tồn tại hoặc của người khác đều trả 404 như nhau, để không lộ mã đơn nào có thật. */
    private function notFound(): void
    {
        http_response_code(404);
        $this->view('errors/404', ['title' => 'Không tìm thấy trang']);
    }

    /** Chỉ gọi sau khi đã chắc $code là mã một đơn của khách đang đăng nhập. */
    private function backToOrder(string $code, string $type, string $message): void
    {
        flash($type, $message);
        redirect('/don-hang/' . rawurlencode($code));
    }

    private function stringInput(string $key): ?string
    {
        $value = $_POST[$key] ?? null;
        return is_string($value) ? $value : null;
    }
}
