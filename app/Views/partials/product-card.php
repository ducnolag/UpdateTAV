<?php
/**
 * Thẻ một món trong lưới sản phẩm (danh sách, món liên quan).
 * @var App\Models\Product $p
 * @var bool   $eager   ảnh nằm ngay màn hình đầu: tải ngay thay vì lazy
 * @var bool   $first   ảnh lớn nhất màn hình đầu: ưu tiên tải
 * @var string $heading thẻ tiêu đề (h2 trong danh sách, h3 trong khối phụ)
 */
$eager   = $eager ?? false;
$first   = $first ?? false;
$heading = $heading ?? 'h2';
$off     = discount_percent($p->price, $p->priceOld);
?>
<li class="pcard<?= $p->isSoldOut() ? ' is-sold-out' : '' ?>">
  <div class="pcard__photo">
    <img src="<?= e($p->imageUrl ?: '/assets/logo.svg') ?>" alt="" width="640" height="640"
         <?= $eager ? '' : 'loading="lazy" ' ?><?= $first ? 'fetchpriority="high" ' : '' ?>decoding="async">
    <?php if ($p->isSoldOut()): ?>
      <span class="pcard__tags"><span class="tag">Tạm hết</span></span>
    <?php elseif ($off > 0): ?>
      <span class="pcard__tags"><span class="tag tag--sale">−<?= e($off) ?>%</span></span>
    <?php endif ?>
  </div>
  <<?= $heading ?> class="pcard__name"><a href="<?= e($p->url()) ?>"><?= e($p->name) ?></a></<?= $heading ?>>
  <p class="pcard__meta">
    <span class="price"><?= e(money($p->price)) ?></span>
    <?php if ($p->isOnSale()): ?>
      <span class="price-old"><span class="sr-only">Giá cũ </span><?= e(money($p->priceOld)) ?></span>
    <?php endif ?>
  </p>
</li>
