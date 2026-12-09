<?php
/**
 * UC-2.12: nội dung email ngắn báo đơn đổi trạng thái (Mailer::sendOrderStatus bọc trong khung thư chung).
 *
 * @var App\Models\Order $order  đơn đọc lúc gửi thư (kèm tên, số điện thoại người giao của quán nếu có)
 * @var string           $status trạng thái mới: confirmed | shipping | completed | cancelled | failed
 * @var string           $label  nhãn tiếng Việt của trạng thái mới
 * @var string           $link   địa chỉ đầy đủ của trang đơn
 */
$messages = [
    'confirmed' => 'Tiệm đã xác nhận đơn hàng của bạn và sẽ sớm chuẩn bị món.',
    'shipping'  => 'Đơn hàng đang được giao tới bạn.',
    'completed' => 'Đơn hàng đã hoàn tất. Cảm ơn bạn đã ủng hộ tiệm!',
    'cancelled' => 'Đơn hàng đã bị huỷ.',
    'failed'    => 'Tiệm chưa giao được đơn hàng cho bạn. Tiệm sẽ liên hệ với bạn để giao lại.',
];
?>
<p>Trạng thái mới của đơn <strong><?= e($order->code) ?></strong>: <strong><?= e($label) ?></strong>.</p>
<p><?= e($messages[$status] ?? '') ?></p>
<?php if ($status === 'shipping' && $order->shipperName): ?>
  <p style="font-size:14px;">Người giao: <strong><?= e($order->shipperName) ?></strong><?php if ($order->shipperPhone): ?> · <?= e($order->shipperPhone) ?><?php endif ?></p>
<?php endif ?>
<?php if ($status === 'cancelled'): ?>
  <?php if ($order->cancelReason): ?><p style="font-size:14px;">Lý do: <?= e($order->cancelReason) ?></p><?php endif ?>
  <?php if ($order->isPaid()): ?><p style="font-size:14px;">Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán.</p><?php endif ?>
<?php endif ?>
<p style="margin:20px 0;"><a href="<?= e($link) ?>" style="background:#ff5722;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:700;">Xem đơn hàng</a></p>
<p style="font-size:12px;color:#888;word-break:break-all;">Nếu nút không bấm được, hãy chép địa chỉ này vào trình duyệt: <?= e($link) ?></p>
