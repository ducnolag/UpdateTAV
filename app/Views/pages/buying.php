<?php
/** Trang Phương thức mua hàng: ba kênh mua (tại tiệm, website, ứng dụng giao đồ ăn) và hai gian hàng trên GrabFood/ShopeeFood. */
use App\Core\View;

$stores = [
    ['Mì Trộn Ngon Nhất Thế Giới', 'Mì trộn, mì cay và đồ uống đi kèm',
        'https://food.grab.com/vn/vi/restaurant/m%C3%AC-tr%E1%BB%99n-indomie-m%C3%AC-tr%E1%BB%99n-ngon-nh%E1%BA%A5t-th%E1%BA%BF-gi%E1%BB%9Bi-68-ng%C3%B5-trung-ti%E1%BB%81n-delivery/5-C36BT2AJAXW2LA',
        'https://shopeefood.vn/ha-noi/mi-tron-ngon-nhat-the-gioi-mi-tron-indomie-mi-cay-68-ngo-trung-tien'],
    ['Tiệm Ăn Vặt Ngon Nhất Thế Giới', 'Đồ chiên, ăn vặt và đồ uống',
        'https://food.grab.com/vn/vi/restaurant/ti%E1%BB%87m-%C4%83n-v%E1%BA%B7t-ngon-nh%E1%BA%A5t-th%E1%BA%BF-gi%E1%BB%9Bi-%C4%83n-v%E1%BA%B7t-%C4%91%E1%BB%93-u%E1%BB%91ng-68a-ng%C3%B5-trung-ti%E1%BB%81n-delivery/5-C7DFFE2UFEXYCT',
        'https://shopeefood.vn/ha-noi/tiem-an-vat-ngon-nhat-the-gioi-an-vat-do-uong-trung-tien'],
];
View::partial('pages/_doc_open', [
    'heading' => 'Phương thức mua hàng',
    'lead'    => 'Ăn tại tiệm, đặt trên web hay qua GrabFood, ShopeeFood: chọn cách tiện cho bạn.',
    'section' => 'guide',
    'current' => '/phuong-thuc-mua-hang',
]);
?>
<div class="channel-grid">
  <div class="channel">
    <?= icon('store', 'ico--lg') ?>
    <h2>Mua tại tiệm</h2>
    <p>Ăn tại chỗ khi muốn món nóng nhất, topping và vị chọn theo ý.</p>
  </div>
  <div class="channel channel--main">
    <?= icon('shopping-bag', 'ico--lg') ?>
    <h2>Đặt trên website</h2>
    <p>Dùng được mã giảm giá của tiệm, tích điểm thành viên và giao tận nơi các quận trung tâm.</p>
    <a class="btn btn--sm" href="/san-pham">Đặt món</a>
  </div>
  <div class="channel">
    <?= icon('bike', 'ico--lg') ?>
    <h2>Ứng dụng giao đồ ăn</h2>
    <p>Đặt qua GrabFood hoặc ShopeeFood ở hai gian hàng bên dưới.</p>
  </div>
</div>

<h2>Gian hàng trên ứng dụng giao đồ ăn</h2>
<div class="store-split">
  <ul class="store-list">
    <?php foreach ($stores as [$name, $desc, $grab, $shopee]): ?>
      <li class="store-card">
        <h3><?= e($name) ?></h3>
        <p class="muted"><?= e($desc) ?></p>
        <div class="store-card__links">
          <a class="btn btn--ghost btn--sm" href="<?= e($grab) ?>" target="_blank" rel="noopener">
            <img src="/uploads/pages/ptmh/grabfood.jpg" alt="" width="20" height="20" loading="lazy"> GrabFood
          </a>
          <a class="btn btn--ghost btn--sm" href="<?= e($shopee) ?>" target="_blank" rel="noopener">
            <img src="/uploads/pages/ptmh/shopeefood.jpg" alt="" width="20" height="20" loading="lazy"> ShopeeFood
          </a>
        </div>
      </li>
    <?php endforeach ?>
  </ul>
  <?= img('/uploads/pages/ptmh/mi_tron.jpg', 'Đĩa mì trộn thập cẩm của tiệm với tôm, xúc xích, trứng cút và rau củ', ['sizes' => '(min-width: 1024px) 360px, 100vw', 'class' => 'store-photo']) ?>
</div>

<h2>Mẹo đặt món</h2>
<ul>
  <li>Đặt trên web để dùng mã giảm giá riêng của tiệm và tích điểm đổi mã.</li>
  <li>Xem <a href="/khuyen-mai">Khuyến mãi</a> trước khi đặt: có chương trình chỉ chạy theo khung giờ.</li>
  <li>Muốn món nóng, topping nhiều và chọn vị thoải mái thì ghé ăn tại tiệm.</li>
</ul>
<?php View::partial('pages/_doc_close') ?>
