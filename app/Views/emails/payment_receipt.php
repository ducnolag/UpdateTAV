<?php
/**
 * UC-2.8: nội dung thư biên nhận "Thanh toán thành công - đơn ..." (Mailer::sendPaymentReceipt bọc trong khung thư chung).
 *
 * @var App\Models\Order   $order
 * @var App\Models\Payment $payment    lần thanh toán đã được ghi nhận
 * @var string             $link       địa chỉ đầy đủ của trang đơn
 * @var bool               $hasInvoice thư có đính kèm hoá đơn
 */
$cell   = 'padding:6px 0;font-size:14px;border-bottom:1px solid #eee;';
$paidAt = $payment->paidAt !== null ? date('H:i d/m/Y', strtotime($payment->paidAt)) : '';
$rows   = [
    'Mã đơn'                => $order->code,
    'Số tiền'               => money($payment->verifiedAmount() > 0 ? $payment->verifiedAmount() : $payment->amount),
    'Phương thức'           => App\Models\Order::PAYMENT_METHOD_LABELS[$payment->method] ?? $order->paymentMethodLabel(),
    'Thời điểm thanh toán'  => $paidAt,
];
?>
<p>Tiệm đã nhận được thanh toán cho đơn hàng của bạn. Cảm ơn bạn!</p>
<table style="width:100%;border-collapse:collapse;">
  <?php foreach ($rows as $label => $value): ?>
    <tr>
      <td style="<?= $cell ?>color:#718096;"><?= e($label) ?></td>
      <td style="<?= $cell ?>text-align:right;font-weight:700;"><?= e($value) ?></td>
    </tr>
  <?php endforeach ?>
</table>
<?php if ($hasInvoice): ?>
  <p style="font-size:14px;margin-top:16px;">Hoá đơn của đơn hàng được đính kèm theo thư này.</p>
<?php endif ?>
<p style="margin:20px 0;"><a href="<?= e($link) ?>" style="background:#ff5722;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:700;">Xem đơn hàng</a></p>
<p style="font-size:12px;color:#888;word-break:break-all;">Nếu nút không bấm được, hãy chép địa chỉ này vào trình duyệt: <?= e($link) ?></p>
