<?php
/**
 * Thẻ món dùng ở mọi danh sách (trang chủ, thực đơn, món liên quan).
 * Nút "+": món không có lựa chọn là form POST /gio-hang/them (chạy cả khi tắt JS; có JS thì site.js mở bảng chọn nhanh);
 * món có lựa chọn (độ cay, cấp độ...) là liên kết tới trang món, site.js mở bảng chọn thay vì chuyển trang.
 *
 * @var App\Models\Product $p
 * @var bool   $hasOptions
 * @var string $sizes     thuộc tính sizes của ảnh
 * @var bool   $priority  ảnh trong màn hình đầu (không lazy)
 * @var string $headingTag
 */
$tag      = $headingTag ?? 'h3';
$discount = discount_percent($p->price, $p->priceOld);
// UC-6.4: món đang trong đợt flash sale thì thẻ hiện giá flash, số suất còn lại và đồng hồ đếm ngược (null: giá thường)
$flash    = $p->isSoldOut() ? null : \App\Services\Promotion\FlashSaleService::offer($p->id, $p->price);
?>
<article class="p-card<?= $p->isSoldOut() ? ' is-soldout' : '' ?>">
  <div class="p-card__media">
    <?= img($p->imageUrl, $p->name, ['sizes' => $sizes ?? '(min-width: 1024px) 280px, 50vw', 'priority' => !empty($priority), 'lazy' => empty($priority)]) ?>
    <div class="p-card__badges">
      <?php if ($p->isSoldOut()): ?>
        <span class="badge badge--dark">Tạm hết</span>
      <?php elseif ($flash !== null): ?>
        <span class="badge badge--err">Flash -<?= e($flash['percent']) ?>%</span>
      <?php elseif ($discount > 0): ?>
        <span class="badge">-<?= e($discount) ?>%</span>
      <?php endif ?>
      <?php foreach (\App\Services\Catalog\ProductTagService::tagsOf($p->id) as $manualTag): ?>
        <span class="badge badge--soft"><?= e($manualTag['name']) ?></span>
      <?php endforeach ?>
    </div>
  </div>
  <div class="p-card__body">
    <<?= $tag ?> class="p-card__name"><a href="<?= e($p->url()) ?>"><?= e($p->name) ?></a></<?= $tag ?>>
    <?php if ($p->soldCount > 0): ?>
      <p class="p-card__meta">Đã bán <?= e(number_format($p->soldCount, 0, ',', '.')) ?></p>
    <?php endif ?>
    <?php if ($flash !== null) \App\Core\View::partial('partials/flash_tag', ['flash' => $flash]) ?>
    <div class="p-card__foot">
      <p class="p-card__price">
        <?php if ($flash !== null): ?>
          <?= price_tag($flash['price']) ?>
          <s class="price-old"><?= e(money($p->price)) ?></s>
        <?php else: ?>
        <?= price_tag($p->price) ?>
        <?php if ($p->isOnSale()): ?><s class="price-old"><?= e(money($p->priceOld)) ?></s><?php endif ?>
        <?php endif ?>
      </p>
      <?php if ($p->isSoldOut()): ?>
        <span class="p-card__soldout">Tạm hết</span>
      <?php elseif (!empty($hasOptions)): ?>
        <a class="add-btn p-card__add" href="<?= e($p->url()) ?>" data-quick-add="<?= e($p->id) ?>" aria-label="Chọn và thêm <?= e($p->name) ?> vào giỏ">
          <?= icon('plus') ?>
        </a>
      <?php else: ?>
        <form class="p-card__add" method="post" action="/gio-hang/them" data-add-form>
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= e($p->id) ?>">
          <input type="hidden" name="quantity" value="1">
          <button class="add-btn" type="submit" aria-label="Thêm <?= e($p->name) ?> vào giỏ"><?= icon('plus') ?></button>
        </form>
      <?php endif ?>
    </div>
  </div>
</article>
