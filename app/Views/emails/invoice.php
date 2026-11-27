<?php
/**
 * Hoá đơn bán hàng dạng file HTML độc lập - được ĐÍNH KÈM vào thư biên nhận thanh toán.
 * Khách mở bằng trình duyệt để xem hoặc in (Ctrl+P -> Lưu PDF). Không dùng CSS/ảnh bên ngoài để mở được khi không có mạng.
 *
 * @var App\Models\Order        $order
 * @var App\Models\OrderItem[]  $items
 * @var App\Models\Payment|null $payment
 * @var array                   $shop   shop_info()
 */
$amounts = [['Tạm tính', $order->subtotal]];
if ($order->promotionDiscount > 0) {
    $amounts[] = ['Khuyến mãi', -$order->promotionDiscount];
}
if ($order->couponDiscount > 0) {
    $amounts[] = ['Mã giảm giá' . ($order->couponCode ? ' ' . $order->couponCode : ''), -$order->couponDiscount];
}
if ($order->isDelivery()) {
    $amounts[] = ['Phí giao hàng', $order->shippingFee];
    if ($order->shippingDiscount > 0) {
        $amounts[] = ['Giảm phí giao hàng', -$order->shippingDiscount];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hoá đơn <?= e($order->code) ?></title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #1f2937; margin: 0; padding: 24px; background: #f3f4f6; }
  .invoice { max-width: 640px; margin: auto; background: #fff; padding: 32px; border-radius: 8px; }
  h1 { margin: 0; color: #ff5722; font-size: 22px; }
  .muted { color: #6b7280; font-size: 13px; }
  .row { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-top: 16px; }
  table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px; }
  th { text-align: left; border-bottom: 2px solid #e5e7eb; padding: 8px 4px; font-size: 13px; color: #6b7280; }
  td { border-bottom: 1px solid #f3f4f6; padding: 8px 4px; vertical-align: top; }
  .num { text-align: right; white-space: nowrap; }
  .totals td { border: none; padding: 4px; }
  .grand td { font-weight: 700; font-size: 16px; border-top: 2px solid #e5e7eb; padding-top: 10px; }
  .paid { display: inline-block; margin-top: 16px; padding: 6px 14px; border: 2px solid #16a34a; color: #16a34a; border-radius: 6px; font-weight: 700; }
  @media print { body { background: #fff; padding: 0; } .invoice { padding: 0; } }
</style>
</head>
<body>
<div class="invoice">
  <div class="row" style="margin-top:0">
    <div>
      <h1>Tiệm Ăn Vặt Ngon Nhất Thế Giới</h1>
      <div class="muted"><?= e($shop['address'] ?? '') ?></div>
      <div class="muted">ĐT: <?= e($shop['phone'] ?? '') ?> · <?= e($shop['email'] ?? '') ?></div>
    </div>
    <div style="text-align:right">
      <strong style="font-size:18px">HOÁ ĐƠN BÁN HÀNG</strong>
      <div class="muted">Mã đơn: <strong><?= e($order->code) ?></strong></div>
      <div class="muted">Ngày đặt: <?= e(date('H:i d/m/Y', strtotime($order->createdAt))) ?></div>
    </div>
  </div>

  <div class="row">
    <div>
      <div class="muted">Khách hàng</div>
      <strong><?= e($order->receiverName) ?></strong> · <?= e($order->phone) ?><br>
      <span class="muted"><?= $order->isDelivery() ? 'Giao đến: ' . e($order->fullAddress()) : 'Nhận tại tiệm' ?></span>
    </div>
    <div style="text-align:right">
      <div class="muted">Thanh toán</div>
      <strong><?= e($order->paymentMethodLabel()) ?></strong>
      <?php if ($payment !== null && $payment->paidAt): ?>
        <div class="muted">Lúc <?= e(date('H:i d/m/Y', strtotime($payment->paidAt))) ?> · Mã GD <?= e($payment->transferContent) ?></div>
      <?php endif ?>
    </div>
  </div>

  <table>
    <thead><tr><th>Món</th><th class="num">Đơn giá</th><th class="num">SL</th><th class="num">Thành tiền</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr>
        <td>
          <?= e($item->productName) ?>
          <?php if ($item->optionsText !== ''): ?><br><span class="muted"><?= e($item->optionsText) ?></span><?php endif ?>
          <?php if ($item->note !== null): ?><br><span class="muted">Ghi chú: <?= e($item->note) ?></span><?php endif ?>
        </td>
        <td class="num"><?= e(money($item->unitPrice)) ?></td>
        <td class="num"><?= e($item->quantity) ?></td>
        <td class="num"><?= e(money($item->lineTotal)) ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>

  <table class="totals">
    <?php foreach ($amounts as [$label, $amount]): ?>
      <tr><td><?= e($label) ?></td><td class="num"><?= $amount < 0 ? '-' : '' ?><?= e(money(abs($amount))) ?></td></tr>
    <?php endforeach ?>
    <tr class="grand"><td>Tổng cộng</td><td class="num"><?= e(money($order->total)) ?></td></tr>
  </table>

  <?php if ($order->isPaid()): ?><div class="paid">ĐÃ THANH TOÁN</div><?php endif ?>
  <p class="muted" style="margin-top:24px">Cảm ơn quý khách! Hoá đơn được tạo tự động từ website của tiệm.</p>
</div>
</body>
</html>
