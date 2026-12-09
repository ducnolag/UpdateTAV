<?php
/**
 * Thanh điều hướng của khu vực tài khoản, dùng ở mọi trang tài khoản.
 * Giữ nguyên khi làm lại giao diện: class "account-nav", data-account-nav="<khoá>" trên từng liên kết
 * và aria-current="page" ở mục đang mở.
 *
 * @var string $active  'profile' | 'orders' | 'points' | 'addresses' | 'incidents'
 */
$accountLinks = [
    'profile'   => ['/tai-khoan', 'user-round', 'Hồ sơ'],
    'orders'    => ['/tai-khoan/don-hang', 'receipt', 'Đơn hàng'],
    'points'    => ['/tai-khoan/diem', 'gift', 'Điểm & ưu đãi'],
    'addresses' => ['/tai-khoan/dia-chi', 'map-pin', 'Sổ địa chỉ'],
    'incidents' => ['/tai-khoan/su-co', 'headset', 'Sự cố của tôi'], // QT-4 (UC-4.10): ticket sự cố của khách
];
?>
<nav class="account-nav" aria-label="Tài khoản của tôi">
  <?php foreach ($accountLinks as $key => [$href, $iconName, $label]): ?>
    <a href="<?= e($href) ?>" class="account-nav__link<?= ($active ?? '') === $key ? ' is-active' : '' ?>"
       data-account-nav="<?= e($key) ?>"<?= ($active ?? '') === $key ? ' aria-current="page"' : '' ?>>
      <?= icon($iconName) ?> <?= e($label) ?>
    </a>
  <?php endforeach ?>
</nav>
