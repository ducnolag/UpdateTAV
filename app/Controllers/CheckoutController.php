<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Models\PriceBreakdown;
use App\Services\CheckoutService;

/**
 * Bước thanh toán. Request chỉ mang lựa chọn của khách (cách nhận hàng, địa chỉ, phương thức, mã giảm giá, ghi chú);
 * mọi trường giá, phí, tổng tiền nếu có trong request đều bị bỏ qua - CheckoutService tính lại từ CSDL.
 */
class CheckoutController extends Controller
{
    /** Các trường của form được điền lại sau khi gửi lỗi (không có trường tiền nào). */
    private const FORM_FIELDS = [
        'fulfillment', 'address_id', 'receiver_name', 'phone', 'zone_id', 'address_line', 'save_address', 'note', 'payment_method',
    ];

    private CheckoutService $checkout;

    public function __construct()
    {
        $this->checkout = new CheckoutService();
    }

    /** Trang thanh toán; với "Accept: application/json" thì trả bản tính thử theo cách nhận hàng / khu vực đang chọn. */
    public function show(): void
    {
        $userId = Auth::id();
        if ($this->wantsJson()) {
            $preview = $this->checkout->preview($userId, $this->selectionInput($_GET));
            $this->json(['ok' => true, 'summary' => $this->summaryPayload($preview['quote'], $preview['selection'])]);
            return;
        }

        // Sau một lần gửi lỗi: tính lại theo đúng lựa chọn khách vừa chọn
        $input = old('fulfillment') !== '' ? $this->selectionInput([
            'fulfillment' => old('fulfillment'),
            'address_id'  => old('address_id', '0'),
            'zone_id'     => old('zone_id'),
        ]) : [];

        $data = $this->checkout->page($userId, $input);
        if (!$data['lines']) {
            flash('error', $data['unavailable']
                ? 'Các món trong giỏ hiện không đặt được. Vui lòng chọn món khác.'
                : 'Giỏ hàng đang trống. Hãy chọn món trước khi thanh toán.');
            redirect('/gio-hang');
        }
        $this->view('checkout/index', $data + ['title' => 'Thanh toán']);
    }

    /** Đặt hàng. Thành công thì chuyển tới trang đơn (đơn chuyển khoản sẽ thấy mã QR ở đó). */
    public function place(): void
    {
        try {
            $order = $this->checkout->placeOrder(Auth::id(), $_POST);
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
            $this->keepFormInput();
            redirect('/thanh-toan');
        }

        flash('success', 'Đặt hàng thành công! Mã đơn của bạn là ' . $order->code . '.');
        // Email xác nhận gửi sau khi đã trả lời, để khách không phải chờ máy chủ thư
        $checkout = $this->checkout;
        defer(static function () use ($checkout, $order): void {
            $checkout->sendConfirmation($order);
        });
        // Đa hình: COD / chuyển khoản QR -> trang đơn hàng; VNPAY -> sang cổng thanh toán
        try {
            $next = (new \App\Services\PaymentService())->methods()->get($order->paymentMethod)->nextUrl($order);
        } catch (ValidationException $e) {
            $next = $order->url();      // phương thức vừa bị tắt: vẫn đưa khách về trang đơn
        }
        redirect($next);
    }

    /** Áp hoặc gỡ mã giảm giá cho bản xem trước. */
    public function coupon(): void
    {
        $userId    = Auth::id();
        $selection = $this->selectionInput($_POST);
        $ok        = true;

        if (($_POST['coupon_action'] ?? 'apply') === 'remove') {
            $this->checkout->removeCoupon();
            $message = 'Đã gỡ mã giảm giá.';
        } else {
            $code = is_string($_POST['coupon_code'] ?? null) ? $_POST['coupon_code'] : '';
            try {
                $this->checkout->applyCoupon($userId, $code, $selection);
                $message = 'Đã áp dụng mã ' . strtoupper(trim($code)) . '.';
            } catch (ValidationException $e) {
                $ok      = false;
                $message = $e->getMessage();
            }
        }

        if ($this->wantsJson()) {
            $preview = $this->checkout->preview($userId, $selection);
            $this->json([
                'ok'      => $ok,
                'message' => $message,
                'summary' => $this->summaryPayload($preview['quote'], $preview['selection']),
            ], $ok ? 200 : 422);
            return;
        }
        flash($ok ? 'success' : 'error', $message);
        $this->keepFormInput();
        redirect('/thanh-toan');
    }

    // ---------- Dùng chung ----------

    /** Bảng tóm tắt dạng JSON để trang cập nhật mà không tải lại. */
    private function summaryPayload(PriceBreakdown $quote, array $selection): array
    {
        $rows = [];
        foreach ($quote->rows($selection['fulfillment'] === 'delivery') as $row) {
            $rows[] = [
                'kind'   => $row['kind'],
                'label'  => $row['label'],
                'amount' => ($row['amount'] < 0 ? '-' : '') . money(abs($row['amount'])),
            ];
        }
        return [
            'rows'          => $rows,
            'total'         => money($quote->total()),
            'coupon_code'   => $quote->couponCode,
            'coupon_label'  => $quote->coupon ? $quote->coupon->valueLabel() : null,
            'coupon_error'  => $quote->couponError,
            'zone_selected' => $selection['zone_id'] !== null,
        ];
    }

    /** Chỉ lấy các lựa chọn ảnh hưởng tới phí giao hàng; giữ nguyên việc "không gửi address_id" để dùng địa chỉ mặc định. */
    private function selectionInput(array $source): array
    {
        $input = [];
        foreach (['fulfillment', 'address_id', 'zone_id'] as $key) {
            if (isset($source[$key]) && is_string($source[$key])) {
                $input[$key] = $source[$key];
            }
        }
        return $input;
    }

    private function keepFormInput(): void
    {
        $old = [];
        foreach (self::FORM_FIELDS as $key) {
            if (isset($_POST[$key]) && is_string($_POST[$key])) {
                $old[$key] = mb_substr($_POST[$key], 0, 600);
            }
        }
        flash('_old', $old);
    }

    private function wantsJson(): bool
    {
        return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }
}
