<?php
use App\Core\View;

/**
 * Trang chi tiết món: giúp quyết định nhanh. Ảnh, giá, lựa chọn, và nút thêm vào giỏ luôn trong tầm tay
 * (trên điện thoại nút nằm ở thanh cố định cuối màn hình).
 *
 * @var App\Models\Product $product
 * @var App\Models\Category|null $category
 * @var App\Models\ProductOption[] $options
 * @var App\Models\Product[] $related
 * @var App\Models\Review[] $reviews
 * @var array{total: int, average: float, counts: array<int, int>} $reviewSummary
 * @var int $maxQuantity  Số lượng tối đa cho một dòng giỏ hàng
 */

// Dãy 5 ngôi sao cho một điểm đánh giá (làm tròn tới sao gần nhất; con số chính xác luôn in bên cạnh)
$stars = function (float $rating): string {
    $html = '<span class="stars" aria-hidden="true">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= icon('star', $rating >= $i - 0.5 ? 'is-on' : '');
    }
    return $html . '</span>';
};

$image   = $product->imageUrl ?: '/assets/logo.svg';
$off     = discount_percent($product->price, $product->priceOld);
$soldOut = $product->isSoldOut();

$crumbs = [['name' => 'Thực đơn', 'url' => '/san-pham']];
if ($category !== null) {
    $crumbs[] = ['name' => $category->name, 'url' => $category->url()];
}
$crumbs[] = ['name' => $product->name];

$summary = $product->description !== ''
    ? mb_strimwidth(preg_replace('/\s+/u', ' ', $product->description), 0, 150, '…')
    : $product->name . ' của Tiệm Ăn Vặt Ngon Nhất Thế Giới.';

// Dữ liệu có cấu trúc: chỉ thêm điểm đánh giá khi món thật sự có đánh giá
$ld = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $product->name,
    'image'       => [preg_match('#^https?://#', $image) ? $image : app_url($image)],
    'description' => $summary,
    'sku'         => (string) $product->id,
    'brand'       => ['@type' => 'Brand', 'name' => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới'],
    'offers'      => [
        '@type'         => 'Offer',
        'url'           => app_url($product->url()),
        'price'         => $product->price,
        'priceCurrency' => 'VND',
        'availability'  => $soldOut ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
    ],
];
if ($category !== null) {
    $ld['category'] = $category->name;
}
if ($product->ratingCount > 0) {
    $ld['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => round($product->ratingAvg, 1),
        'reviewCount' => $product->ratingCount,
    ];
}

page_meta([
    'title'       => $product->name . ' giá ' . money($product->price),
    'description' => $summary . ' Giá ' . money($product->price) . ', giao tại Đống Đa, Hoàn Kiếm, Hai Bà Trưng.',
    'canonical'   => $product->url(),
    'image'       => $image,
    'ogType'      => 'product',
    'css'         => ['/css/catalog.css'],
    'js'          => ['/js/products.js'],
    'preload'     => [$image],
    'jsonld'      => [$ld],
    // Thanh mua cố định trên điện thoại: chừa chỗ cho nó ở cuối trang
    'bodyClass'   => $soldOut ? '' : 'has-buybar',
]);
?>
<div class="wrap detail">
  <?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>

  <article class="detail__grid">
    <div class="detail__photo">
      <img src="<?= e($image) ?>" alt="<?= e($product->name) ?>" width="640" height="640" fetchpriority="high" decoding="async">
    </div>

    <div class="detail__info">
      <h1 class="h1"><?= e($product->name) ?></h1>

      <p class="detail__price">
        <span class="price detail__now" id="productPrice"><?= e(money($product->price)) ?></span>
        <?php if ($product->isOnSale()): ?>
          <span class="price-old"><span class="sr-only">Giá cũ </span><?= e(money($product->priceOld)) ?></span>
          <span class="tag tag--sale">−<?= e($off) ?>%</span>
        <?php endif ?>
      </p>

      <ul class="detail__facts">
        <?php if ($soldOut): ?>
          <li class="lamp" data-open="0">Tạm hết món</li>
        <?php else: ?>
          <li class="lamp" data-open="1">Đang có món</li>
        <?php endif ?>
        <?php if ($product->soldCount > 0): ?>
          <li>Đã bán <span class="num"><?= e(number_format($product->soldCount, 0, ',', '.')) ?></span> phần</li>
        <?php endif ?>
        <?php if ($product->ratingCount > 0): ?>
          <li>
            <a class="link" href="#review-section">
              <?= $stars($product->ratingAvg) ?>
              <?= e(number_format($product->ratingAvg, 1, ',', '.')) ?>/5 từ <?= e($product->ratingCount) ?> đánh giá
            </a>
          </li>
        <?php endif ?>
      </ul>

      <?php if ($product->description !== ''): ?>
        <p class="detail__desc"><?= nl2br(e($product->description)) ?></p>
      <?php endif ?>

      <?php if ($soldOut): ?>
        <p class="alert">Món này tạm hết. Bạn xem các món khác cùng nhóm ở bên dưới nhé.</p>
      <?php else: ?>
        <!-- Form thêm vào giỏ: gửi được cả khi tắt JS; products.js chỉ nâng cấp thành gửi ngầm -->
        <form method="post" action="/gio-hang/them" id="addToCartForm" class="buy" data-price="<?= e($product->price) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= e($product->id) ?>">

          <?php foreach ($options as $option): ?>
            <?php
            $single = $option->isSingleChoice();
            // Radio cùng "name" là một nhóm, nên mỗi nhóm chọn-một cần khoá riêng: choice_ids[<id nhóm>]
            $inputName   = $single ? 'choice_ids[' . $option->id . ']' : 'choice_ids[]';
            $preselected = false;
            if (!$single) {
                if ($option->minSelect === $option->maxSelect) {
                    $hint = 'chọn đúng ' . $option->maxSelect;
                } elseif ($option->isRequired()) {
                    $hint = 'chọn từ ' . $option->minSelect . ' đến ' . $option->maxSelect;
                } else {
                    $hint = 'chọn tối đa ' . $option->maxSelect;
                }
            } else {
                $hint = $option->isRequired() ? 'chọn 1' : 'không bắt buộc';
            }
            ?>
            <fieldset class="option-group opts" data-name="<?= e($option->name) ?>"
                      data-min="<?= e($option->minSelect) ?>" data-max="<?= e($option->maxSelect) ?>">
              <legend class="opts__title"><?= e($option->name) ?> <small><?= e($hint) ?></small></legend>
              <div class="opts__list">
                <?php foreach ($option->choices as $choice): ?>
                  <?php
                  // Nhóm bắt buộc chọn một: chọn sẵn lựa chọn đầu tiên còn phục vụ
                  $checked = $single && $option->isRequired() && !$preselected && $choice->isAvailable;
                  $preselected = $preselected || $checked;
                  ?>
                  <label class="tag-item opt<?= $choice->isAvailable ? '' : ' is-unavailable' ?>">
                    <input type="<?= $single ? 'radio' : 'checkbox' ?>"
                           name="<?= e($inputName) ?>"
                           value="<?= e($choice->id) ?>"
                           data-delta="<?= e($choice->priceDelta) ?>"
                           <?= $checked ? 'checked' : '' ?>
                           <?= $single && $option->isRequired() ? 'required' : '' ?>
                           <?= $choice->isAvailable ? '' : 'disabled data-unavailable' ?>>
                    <span>
                      <?= e($choice->name) ?>
                      <?php if ($choice->priceDelta !== 0): ?>
                        <small><?= $choice->priceDelta > 0 ? '+' : '−' ?><?= e(money(abs($choice->priceDelta))) ?></small>
                      <?php endif ?>
                      <?php if (!$choice->isAvailable): ?><small>tạm hết</small><?php endif ?>
                    </span>
                  </label>
                <?php endforeach ?>
              </div>
              <p class="field__error opts__error" role="alert" hidden></p>
            </fieldset>
          <?php endforeach ?>

          <div class="buy__row">
            <div class="buy__qty">
              <label class="field__label" for="qtyInput">Số lượng</label>
              <div class="stepper">
                <button type="button" class="stepper__btn" data-qty-step="-1" aria-label="Giảm số lượng"><?= icon('minus') ?></button>
                <input type="number" class="stepper__value qty-input" id="qtyInput" name="quantity" value="1" min="1"
                       max="<?= e($maxQuantity) ?>" inputmode="numeric" required>
                <button type="button" class="stepper__btn" data-qty-step="1" aria-label="Tăng số lượng"><?= icon('plus') ?></button>
              </div>
            </div>
            <div class="field buy__note">
              <label class="field__label" for="noteInput">Ghi chú cho tiệm <small>không bắt buộc</small></label>
              <input type="text" class="input" id="noteInput" name="note" maxlength="200" placeholder="Ví dụ: không hành, ít đá">
            </div>
          </div>

          <div class="buy__actions">
            <button type="submit" class="btn btn--primary btn-add-cart buy__add"><?= icon('shopping-bag') ?> Thêm vào giỏ</button>
            <!-- "Mua ngay" gửi form bình thường, server chuyển sang trang giỏ hàng -->
            <button type="submit" class="btn" data-buy-now>Mua ngay</button>
          </div>
        </form>
      <?php endif ?>

      <p class="detail__note">Hình ảnh mang tính chất minh hoạ.</p>
    </div>
  </article>

  <?php if ($related): ?>
    <section class="section detail__related" aria-labelledby="related-title">
      <div class="section__head">
        <h2 class="h2" id="related-title">Món cùng nhóm<?= $category !== null ? ' ' . e($category->name) : '' ?></h2>
        <?php if ($category !== null): ?>
          <a class="link link-arrow" href="<?= e($category->url()) ?>">Xem cả nhóm <?= icon('arrow-right') ?></a>
        <?php endif ?>
      </div>
      <ul class="pgrid">
        <?php foreach (array_slice($related, 0, 4) as $p): ?>
          <?php View::partial('partials/product-card', ['p' => $p, 'heading' => 'h3']) ?>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endif ?>

  <section class="reviews" id="review-section" aria-labelledby="review-title">
    <h2 class="h2" id="review-title">Đánh giá của khách đã mua</h2>

    <?php if (!$reviews): ?>
      <p class="text-2 reviews__none">Món này chưa có đánh giá. Chỉ khách đã đặt món mới viết được đánh giá.</p>
    <?php else: ?>
      <div class="reviews__summary">
        <p class="reviews__score">
          <span class="reviews__avg num"><?= e(number_format($reviewSummary['average'], 1, ',', '.')) ?></span>
          <?= $stars($reviewSummary['average']) ?>
          <span class="text-2">trên 5, từ <?= e($reviewSummary['total']) ?> đánh giá</span>
        </p>
        <ul class="reviews__bars">
          <?php foreach ($reviewSummary['counts'] as $star => $count): ?>
            <li>
              <span class="num"><?= e($star) ?> sao</span>
              <progress max="<?= e($reviewSummary['total']) ?>" value="<?= e($count) ?>"><?= e($count) ?></progress>
              <span class="num"><?= e($count) ?></span>
            </li>
          <?php endforeach ?>
        </ul>
      </div>

      <ul class="reviews__list">
        <?php foreach ($reviews as $review): ?>
          <li class="review">
            <?php if ($review->userAvatarUrl): ?>
              <img src="<?= e($review->userAvatarUrl) ?>" class="review__avatar" alt="" width="44" height="44" loading="lazy" decoding="async">
            <?php else: ?>
              <span class="review__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($review->userName, 0, 1))) ?></span>
            <?php endif ?>
            <div>
              <p class="review__who">
                <strong><?= e($review->userName) ?></strong>
                <!-- Mỗi đánh giá đều gắn với một đơn hàng nên người viết chắc chắn đã mua -->
                <span class="text-3">đã mua món này · <?= e(date('d/m/Y', strtotime($review->createdAt))) ?></span>
              </p>
              <p><?= $stars((float) $review->rating) ?> <span class="sr-only"><?= e($review->rating) ?> trên 5 sao</span></p>
              <?php if ($review->comment !== ''): ?>
                <p class="review__text"><?= nl2br(e($review->comment)) ?></p>
              <?php endif ?>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>
</div>

<?php if (!$soldOut): ?>
  <!-- Thanh mua cố định trên điện thoại: nút gửi chính form ở trên nên không cần JS -->
  <div class="buybar" id="buybar">
    <p class="buybar__price">
      <span class="text-2">Tạm tính</span>
      <span class="price" id="stickyPrice"><?= e(money($product->price)) ?></span>
    </p>
    <button type="submit" form="addToCartForm" class="btn btn--primary btn-add-cart"><?= icon('shopping-bag') ?> Thêm vào giỏ</button>
  </div>
<?php endif ?>
