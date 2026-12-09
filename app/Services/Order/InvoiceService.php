<?php
namespace App\Services\Order;

use App\Models\Order;
use App\Models\Payment;
use App\Repositories\Order\OrderRepository;
use App\Services\Shared\VietnameseNumber;
use App\Services\System\Settings;

/**
 * Tạo file hoá đơn của một đơn để đính kèm thư biên nhận thanh toán (UC-2.8).
 * Hoá đơn là một file HTML đứng riêng (mẫu app/Views/emails/invoice.php), cùng nội dung với hoá đơn in khổ 80mm
 * của trang quản trị: tên tiệm, số điện thoại, chân trang lấy từ cấu hình.
 */
class InvoiceService
{
    private OrderRepository $orders;

    public function __construct(?OrderRepository $orders = null)
    {
        $this->orders = $orders ?? new OrderRepository();
    }

    /**
     * @param Payment|null $payment lần thanh toán đã ghi nhận, để in thời điểm và số tiền đã trả
     * @return array{name: string, mime: string, content: string} file đính kèm cho Mailer::send()
     */
    public function attachmentFor(Order $order, ?Payment $payment = null): array
    {
        return [
            'name'    => 'hoa-don-' . $order->code . '.html',
            'mime'    => 'text/html; charset=UTF-8',
            'content' => $this->html($order, $payment),
        ];
    }

    /** Nội dung HTML của hoá đơn. */
    public function html(Order $order, ?Payment $payment = null): string
    {
        $data = [
            'order'   => $order,
            'items'   => $this->orders->itemsOf($order->id),
            'payment' => $payment,
            'title'   => Settings::get('receipt_title'),
            'phones'  => Settings::get('receipt_phones'),
            'footer'  => Settings::get('receipt_footer'),
            'words'   => VietnameseNumber::money($order->total),
        ];
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require BASE_PATH . '/app/Views/emails/invoice.php';
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
