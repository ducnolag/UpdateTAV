<?php
namespace App\Controllers\Api;

use App\Middleware\ApiAuthMiddleware;
use App\Models\Order;
use App\Services\OrderService;

/** Đơn hàng của chính người dùng sở hữu token (cần Bearer token). */
class OrderApiController extends ApiController
{
    /** GET /api/v1/don-hang?trang= */
    public function index(): void
    {
        $result = (new OrderService())->listForUser(ApiAuthMiddleware::userId(), $this->queryInt('trang'));
        $data   = [];
        foreach ($result['orders'] as $order) {
            $data[] = $this->order($order) + ['items_summary' => $result['summaries'][$order->id]['names'] ?? ''];
        }
        $this->ok($data, ['page' => $result['page'], 'total_pages' => $result['pages'], 'total' => $result['total']]);
    }

    /** GET /api/v1/don-hang/{code} - đơn của người khác trả 404 như không tồn tại */
    public function show(string $code): void
    {
        $service = new OrderService();
        $order   = $service->findForUser(strtoupper($code), ApiAuthMiddleware::userId());
        if ($order === null) {
            $this->error('not_found', 'Không tìm thấy đơn hàng.', 404);
            return;
        }
        $items = [];
        foreach ($service->itemsOf($order) as $item) {
            $items[] = [
                'name'       => $item->productName,
                'options'    => $item->optionsText,
                'note'       => $item->note,
                'unit_price' => $item->unitPrice,
                'quantity'   => $item->quantity,
                'line_total' => $item->lineTotal,
            ];
        }
        $timeline = [];
        foreach ($service->timelineOf($order) as $step) {
            $timeline[] = $step;
        }
        $this->ok($this->order($order) + ['items' => $items, 'timeline' => $timeline]);
    }

    private function order(Order $o): array
    {
        return [
            'code'           => $o->code,
            'created_at'     => date(DATE_ATOM, strtotime($o->createdAt)),
            'status'         => $o->status,
            'status_label'   => $o->statusLabel(),
            'fulfillment'    => $o->fulfillment,
            'payment_method' => $o->paymentMethod,
            'payment_status' => $o->paymentStatus,
            'subtotal'       => $o->subtotal,
            'shipping_fee'   => $o->shippingFee,
            'discount'       => $o->promotionDiscount + $o->couponDiscount + $o->shippingDiscount,
            'total'          => $o->total,
            'url'            => app_url($o->url()),
        ];
    }
}
