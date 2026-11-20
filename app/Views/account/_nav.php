<?php
/**
 * Thanh điều hướng của khu vực tài khoản, dùng ở mọi trang tài khoản.
 * Giữ nguyên khi làm lại giao diện: class "account-nav", data-account-nav="<khoá>" trên từng liên kết
 * và aria-current="page" ở mục đang mở.
 *
 * @var string $active  'profile' | 'orders' | 'points' | 'addresses'
 */
$accountLinks = [
    'profile'   => ['/tai-khoan', 'fa-user', 'Hồ sơ'],
    'orders'    => ['/tai-khoan/don-hang', 'fa-receipt', 'Đơn hàng'],
    'points'    => ['/tai-khoan/diem', 'fa-star', 'Điểm & ưu đãi'],
    'addresses' => ['/tai-khoan/dia-chi', 'fa-location-dot', 'Sổ địa chỉ'],
];
?>
<nav class="account-nav" aria-label="Tài khoản của tôi">
  <?php foreach ($accountLinks as $key => [$href, $iconName, $label]): ?>
    <a href="<?= e($href) ?>" class="account-nav__link<?= ($active ?? '') === $key ? ' is-active' : '' ?>"
       data-account-nav="<?= e($key) ?>"<?= ($active ?? '') === $key ? ' aria-current="page"' : '' ?>>
      <i class="fa-solid <?= e($iconName) ?>" aria-hidden="true"></i> <?= e($label) ?>
    </a>
  <?php endforeach ?>
</nav>
