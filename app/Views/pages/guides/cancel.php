<?php
/**
 * Hướng dẫn hủy đơn: khách tự huỷ trên web khi đơn còn "Chờ xác nhận" (OrderService::canCustomerCancel),
 * sau đó phải gọi tiệm. Số hotline đọc từ cấu hình cửa hàng.
 * @var string $heading
 * @var array  $shop shop_info()
 */
use App\Core\View;

View::partial('pages/_doc_open', [
    'heading' => $heading,
    'lead'    => 'Đổi ý sau khi đặt? Báo tiệm càng sớm càng tốt để bếp chưa kịp nấu, tránh phí nguyên liệu.',
    'section' => 'guide',
    'current' => '/huong-dan/huy-don',
]);
?>
<h2>Tự huỷ trên web khi đơn còn chờ xác nhận</h2>
<ol>
  <li>Mở <a href="/tai-khoan/don-hang">Đơn hàng của tôi</a> và chọn đơn cần huỷ (mã đơn có dạng <strong>TAV…</strong>).</li>
  <li>Khi đơn đang ở trạng thái <strong>Chờ xác nhận</strong>, trang đơn có nút <strong>Huỷ đơn</strong>.</li>
  <li>Ghi lý do huỷ (ví dụ đặt nhầm món, đổi địa chỉ) rồi bấm <strong>Xác nhận huỷ đơn</strong>.</li>
</ol>
<p>Đơn đã chuyển khoản mà huỷ thì tiệm sẽ liên hệ để hoàn tiền. Đơn chuyển khoản chưa trả tiền sẽ tự huỷ khi hết thời gian chờ thanh toán ghi trên trang đơn.</p>

<h2>Khi tiệm đã nhận đơn</h2>
<p>Từ lúc đơn sang <strong>Đã xác nhận</strong>, nút huỷ không còn nữa vì bếp có thể đã lên món. Bạn gọi hotline
  <?php if ($shop['phone'] !== ''): ?><a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a><?php endif ?>
  và đọc mã đơn để tiệm kiểm tra.</p>
<ul>
  <li><strong>Món chưa nấu:</strong> tiệm hỗ trợ huỷ.</li>
  <li><strong>Món đã nấu hoặc đã giao cho shipper:</strong> tiệm xin phép không huỷ, mong bạn thông cảm nhận hàng giúp tiệm.</li>
</ul>

<h2>Nên tránh</h2>
<p>Huỷ đơn qua email thường chậm vì tiệm không trực hộp thư liên tục. Cần gấp, bạn gọi điện hoặc nhắn Fanpage của tiệm.</p>
<?php View::partial('pages/_doc_close') ?>
