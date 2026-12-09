<?php
/**
 * Hoá đơn đính kèm thư biên nhận (UC-2.8): một file HTML đứng riêng, kiểu chữ viết sẵn trong file vì khách mở ngoài website.
 * Cùng nội dung với hoá đơn in khổ 80mm của trang quản trị (app/Views/admin/orders/receipt.php).
 *
 * @var App\Models\Order        $order
 * @var App\Models\OrderItem[]  $items
 * @var App\Models\Payment|null $payment lần thanh toán đã ghi nhận (null: chưa có)
 * @var string $title   tên tiệm in đầu hoá đơn (Settings 'receipt_title')
 * @var string $phones  các số điện thoại (Settings 'receipt_phones')
 * @var string $footer  lời chào cuối hoá đơn (Settings 'receipt_footer')
 * @var string $words   tổng tiền viết bằng chữ
 */
$num = function (int $amount): string { return number_format($amount, 0, '.', ','); };
$adjustments = array_filter([
    'Giảm giá'           => -$order->discountTotal(),
    'Phí giao hàng'      => $order->shippingFee,
    'Giảm phí giao hàng' => -$order->shippingDiscount,
]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hoá đơn <?= e($order->code) ?></title>
<style>
  body { font-family: Arial, sans-serif; color: #111; margin: 0; padding: 16px; background: #f4f4f4; }
  .rc { width: 80mm; max-width: 100%; margin: 0 auto; background: #fff; padding: 12px; font-size: 13px; box-sizing: border-box; }
  .rc-shop { text-align: center; font-weight: 700; font-size: 15px; }
  .rc-phones { text-align: center; font-size: 12px; margin-top: 2px; }
  h1 { text-align: center; font-size: 15px; margin: 12px 0 8px; }
  p { margin: 2px 0; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  th, td { padding: 3px 2px; text-align: left; vertical-align: top; }
  th { border-bottom: 1px dashed #111; font-size: 12px; }
  .num { text-align: right; white-space: nowrap; }
  .opt { display: block; font-size: 11px; color: #555; }
  .totals td { border-top: 1px dashed #111; }
  .grand td { font-weight: 700; font-size: 14px; }
  .words { font-style: italic; margin-top: 6px; }
  .foot { text-align: center; margin-top: 12px; font-size: 12px; }
  @media print { body { background: #fff; padding: 0; } }
</style>
</head>
<body>
<main class="rc">
  <div class="rc-shop"><?= e(mb_strtoupper($title)) ?></div>
  <?php if ($phones !== ''): ?><div class="rc-phones">SĐT: <?= e($phones) ?></div><?php endif ?>

  <h1>HOÁ ĐƠN BÁN HÀNG</h1>

  <p><strong>Mã đơn:</strong> <?= e($order->code) ?></p>
  <p><strong>Khách hàng:</strong> <?= e($order->receiverName ?: 'Khách lẻ') ?></p>
  <p><strong>Ngày đặt:</strong> <?= e(date('d/m/Y H:i', strtotime($order->createdAt))) ?></p>
  <p><strong>Thanh toán:</strong> <?= e($order->paymentMethodLabel()) ?></p>
  <?php if ($payment !== null && $payment->paidAt !== null): ?>
    <p><strong>Đã thanh toán lúc:</strong> <?= e(date('d/m/Y H:i', strtotime($payment->paidAt))) ?></p>
  <?php endif ?>

  <table>
    <thead>
    <tr><th>Tên hàng hoá</th><th class="num">SL</th><th class="num">Giá</th><th class="num">T.Tiền</th></tr>
    </thead>
    <tbody>
    <?php foreach ($items as $index => $item): ?>
      <tr>
        <td>
          <?= e(($index + 1) . '. ' . $item->productName) ?>
          <?php if ($item->detailText() !== ''): ?><span class="opt"><?= e($item->detailText()) ?></span><?php endif ?>
        </td>
        <td class="num"><?= e($item->quantity) ?></td>
        <td class="num"><?= e($num($item->unitPrice)) ?></td>
        <td class="num"><?= e($num($item->lineTotal)) ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>

  <table class="totals">
    <tr><td>Tổng tiền đơn hàng</td><td class="num"><?= e($num($order->subtotal)) ?></td></tr>
    <?php foreach ($adjustments as $label => $amount): ?>
      <tr><td><?= e($label) ?></td><td class="num"><?= $amount < 0 ? '-' : '' ?><?= e($num(abs($amount))) ?></td></tr>
    <?php endforeach ?>
    <tr class="grand"><td>Tổng phải trả</td><td class="num"><?= e($num($order->total)) ?></td></tr>
    <?php if ($payment !== null && $payment->verifiedAmount() > 0): ?>
      <tr><td>Đã thanh toán</td><td class="num"><?= e($num($payment->verifiedAmount())) ?></td></tr>
    <?php endif ?>
  </table>

  <p class="words"><?= e($words) ?></p>
  <?php if ($footer !== ''): ?><p class="foot"><?= e($footer) ?></p><?php endif ?>
</main>
</body>
</html>
