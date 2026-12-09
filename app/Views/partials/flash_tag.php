<?php
/**
 * Dòng thông tin đợt flash sale của một món (UC-6.4 bước 3): "Flash sale · còn N suất · kết thúc sau 01:23:45".
 * Dùng ở thẻ món, trang món, giỏ hàng. Đồng hồ do /js/flash-sale.js đếm ngược; không có JS vẫn thấy thời gian lúc tải trang.
 *
 * @var array{remaining: int, ends_ts: int} $flash  xem App\Services\Promotion\FlashSaleService::offer()
 * @var string|null $class  lớp thêm cho thẻ <p>
 */
$left = max(0, (int) $flash['ends_ts'] - time());
\App\Services\Promotion\FlashSaleService::registerAssets();
?>
<p class="flash-tag<?= empty($class) ? '' : ' ' . e($class) ?>" data-flash-left="<?= e($left) ?>">
  <span class="flash-tag__name">Flash sale</span> · còn <strong><?= e($flash['remaining']) ?></strong> suất ·
  <span data-flash-countdown><?= e(\App\Services\Promotion\FlashSaleService::countdownText($left)) ?></span>
</p>
