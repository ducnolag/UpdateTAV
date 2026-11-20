<?php
/**
 * Chính sách giao hàng. Khu vực phục vụ, biểu phí và giờ hoạt động đọc từ cấu hình thật (Quản trị > Cấu hình)
 * để không lệch với lúc đặt hàng.
 * @var string $heading
 * @var array  $shop   shop_info()
 * @var App\Models\DeliveryZone[] $zones khu vực đang nhận giao
 */
use App\Core\View;

$zoneNames = array_map(function ($zone) { return $zone->name; }, $zones);
View::partial('pages/_doc_open', [
    'heading' => $heading,
    'lead'    => 'Tiệm giao nhanh trong bán kính dưới 5 km để món còn nóng, đồ uống tách đá riêng.',
    'section' => 'policy',
    'current' => '/chinh-sach/giao-hang',
]);
?>
<h2>1. Đóng gói để món giữ vị</h2>
<ul>
  <li><strong>Đồ uống lạnh:</strong> đá và nước để riêng cho mọi đơn giao đi, đồ uống không bị nhạt trên đường.</li>
  <li><strong>Đồ ăn nóng:</strong> để trong túi giữ nhiệt từ lúc nấu xong đến lúc trao tay bạn.</li>
</ul>

<h2>2. Khu vực giao qua website</h2>
<?php if ($zoneNames): ?>
  <p>Món cần ăn ngay mới ngon, nên đặt trên web hiện chỉ giao các quận trung tâm Hà Nội: <strong><?= e(implode(', ', $zoneNames)) ?></strong>.</p>
<?php else: ?>
  <p>Đặt trên web hiện tạm ngừng giao hàng. Bạn gọi <a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a> để được hỗ trợ.</p>
<?php endif ?>

<?php if ($zones): ?>
<h2>3. Phí giao hàng</h2>
<p>Phí cố định theo quận, hiện ngay trong bảng tính tiền khi bạn chọn quận ở trang thanh toán.</p>
<table>
  <thead><tr><th scope="col">Quận</th><th scope="col">Phí giao</th></tr></thead>
  <tbody>
    <?php foreach ($zones as $zone): ?>
      <tr><td><?= e($zone->name) ?></td><td><?= $zone->shippingFee === 0 ? 'Miễn phí' : e(money($zone->shippingFee)) ?></td></tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<h2>4. Ở quận khác</h2>
<p>Bạn ở Ba Đình, Thanh Xuân, Cầu Giấy hay quận lân cận: gọi hotline hoặc nhắn Fanpage. Nhân viên kiểm tra vị trí; nếu quãng đường vẫn giữ được chất lượng món, tiệm đặt giúp xe giao ngoài (Grab, Be) và báo phí thực tế cho bạn. Bạn cũng có thể chọn <strong>Đến lấy tại tiệm</strong> khi thanh toán.</p>

<h2>5. Thời gian giao</h2>
<ul>
  <li><strong>Giờ hoạt động:</strong> <?= e($shop['open']) ?> – <?= e($shop['close']) ?><?= $shop['overnight'] ? ' (sáng hôm sau)' : '' ?>, tất cả các ngày kể cả lễ, Tết.</li>
  <li><strong>Thời gian nhận hàng dự kiến:</strong> 30–45 phút từ khi đơn được xác nhận, đã gồm thời gian nấu và đi đường.</li>
</ul>

<h2>6. Lưu ý</h2>
<ul>
  <li>Mưa bão hoặc giờ cao điểm tắc đường, thời gian giao có thể chậm hơn 10–15 phút. Tiệm sẽ gọi báo bạn.</li>
  <li>Bạn kiểm tra món (đồ nóng, túi đá) ngay khi nhận. Có vấn đề gì, tiệm xử lý theo <a href="/chinh-sach/doi-tra">chính sách đổi trả</a>.</li>
</ul>
<?php View::partial('pages/_doc_close') ?>
