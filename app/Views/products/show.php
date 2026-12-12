<?php
use App\Core\View;

/**
 * @var App\Models\Product $product
 * @var App\Models\Category|null $category
 * @var App\Models\ProductOption[] $options
 * @var App\Models\Product[] $related
 * @var array<int, true> $withOptions
 * @var App\Models\Review[] $reviews
 * @var array{total: int, average: float, counts: array<int, int>} $reviewSummary
 * @var int $maxQuantity  Số lượng tối đa cho một dòng giỏ hàng
 * @var array $reviewForm  khách có được đánh giá không (ReviewService::eligibility), dùng trong products/_reviews
 * @var string|null $reviewOrder  mã đơn để chọn sẵn trong form đánh giá (?don=...)
 */

// Dãy 5 ngôi sao cho một điểm đánh giá; phần lẻ từ 0,5 trở lên hiện nửa sao
$stars = function (float $rating): string {
    $html = '<span class="stars" aria-hidden="true">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= icon('star-fill', 'star is-on');
        } elseif ($rating >= $i - 0.5) {
            $html .= icon('star-half', 'star is-half');
        } else {
            $html .= icon('star', 'star');
        }
    }
    return $html . '</span>';
};

$shop     = shop_info();
$discount = discount_percent($product->price, $product->priceOld);
// UC-6.4: món đang trong đợt flash sale thì trang hiện giá flash, số suất còn lại và đồng hồ đếm ngược (null: giá thường)
$flash      = $product->isSoldOut() ? null : \App\Services\Promotion\FlashSaleService::offer($product->id, $product->price);
$shownPrice = $flash !== null ? $flash['price'] : $product->price;
$crumbs   = [['name' => 'Thực đơn', 'url' => '/san-pham']];
if ($category !== null) {
    $crumbs[] = ['name' => $category->name, 'url' => $category->url()];
}
$crumbs[] = ['name' => $product->name];

$heroSizes = '(min-width: 1024px) 560px, 100vw';
$image     = $product->imageUrl ?: theme_img('brand.placeholder');
$offer     = [
    '@type'         => 'Offer',
    'price'         => (string) $product->price,
    'priceCurrency' => 'VND',
    'availability'  => $product->isSoldOut() ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
    'url'           => app_url($product->url()),
];
$productLd = [
    '@context' => 'https://schema.org',
    '@type'    => 'Product',
    'name'     => $product->name,
    'image'    => [app_url($image)],
    'sku'      => (string) $product->id,
    'brand'    => ['@type' => 'Brand', 'name' => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới'],
    'offers'   => $offer,
];
if ($product->description !== '') {
    $productLd['description'] = $product->description;
}
// Chỉ khai báo điểm đánh giá khi có đánh giá thật của khách đã mua
if ($reviewSummary['total'] > 0) {
    $productLd['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => (string) $reviewSummary['average'],
        'reviewCount' => $reviewSummary['total'],
    ];
}
page_meta([
    'title'       => $product->name . ($category !== null ? ' - ' . $category->name : ''),
    'description' => trim(($product->description !== '' ? $product->description . '. ' : '') . 'Giá ' . money($product->price) . ', đặt trên web, giao tận nơi ở Hà Nội.'),
    'image'       => $product->imageUrl ?: null,
    'ogType'      => 'product',
    'css'         => ['/css/product.css'],
    'js'          => ['/js/products.js'],
    'jsonld'      => [$productLd],
    'preload'     => $product->imageUrl ? [['href' => $product->imageUrl, 'srcset' => img_srcset($product->imageUrl), 'sizes' => $heroSizes]] : [],
    'bodyClass'   => $product->isSoldOut() ? '' : 'has-buybar',
]);
$isSpice = static function (string $groupName): bool {
    return (bool) preg_match('/cay|cấp/iu', $groupName);
};
?>
<div class="wrap pd-crumbs">
  <?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>
</div>

<div class="wrap pd">
  <div class="pd__media">
    <div class="pd__photo">
      <?= img($product->imageUrl, $product->name, ['sizes' => $heroSizes, 'priority' => true]) ?>
      <?php if ($discount > 0 && !$product->isSoldOut()): ?><span class="badge pd__badge">-<?= e($discount) ?>%</span><?php endif ?>
    </div>
  </div>

  <div class="pd__info">
    <h1 class="h1 pd__name"><?= e($product->name) ?></h1>

    <p class="pd__stats">
      <?php if ($reviewSummary['total'] > 0): ?>
        <a href="#review-section" class="pd__rating"><?= $stars($reviewSummary['average']) ?>
          <strong><?= e(number_format($reviewSummary['average'], 1, ',', '.')) ?></strong>
          <span>(<?= e($reviewSummary['total']) ?> đánh giá)</span></a>
      <?php else: ?>
        <a href="#review-section" class="pd__rating">Chưa có đánh giá</a>
      <?php endif ?>
      <?php if ($product->soldCount > 0): ?>
        <span>Đã bán <?= e(number_format($product->soldCount, 0, ',', '.')) ?></span>
      <?php endif ?>
    </p>

    <div class="pd__price">
      <span class="pd__price-now" id="productPrice"><?= e(money($shownPrice)) ?></span>
      <?php if ($flash !== null): ?>
        <s class="price-old"><?= e(money($product->price)) ?></s>
        <span class="badge badge--err">Flash sale -<?= e($flash['percent']) ?>%</span>
      <?php elseif ($product->isOnSale()): ?>
        <s class="price-old"><?= e(money($product->priceOld)) ?></s>
      <?php endif ?>
      <?php if ($product->isSoldOut()): ?>
        <span class="badge badge--dark">Tạm hết</span>
      <?php endif ?>
    </div>
    <?php if ($flash !== null): ?>
      <?php View::partial('partials/flash_tag', ['flash' => $flash, 'class' => 'flash-tag--lg']) ?>
      <?php if ($flash['limit'] !== null): ?><p class="flash-tag__hint">Mỗi khách mua tối đa <?= e($flash['limit']) ?> suất giá flash.</p><?php endif ?>
    <?php endif ?>

    <?php if ($product->description !== ''): ?>
      <p class="pd__desc"><?= nl2br(e($product->description)) ?></p>
    <?php endif ?>

    <?php if ($product->isSoldOut()): ?>
      <div class="alert alert--warn"><span>Món này đang tạm hết. Bạn xem các món khác trong <a href="<?= e($category !== null ? $category->url() : '/san-pham') ?>"><?= e($category !== null ? $category->name : 'thực đơn') ?></a> nhé.</span></div>
    <?php else: ?>
      <!-- Form thêm vào giỏ: gửi được cả khi tắt JS; products.js nâng cấp thành gửi ngầm -->
      <form method="post" action="/gio-hang/them" id="addToCartForm" class="pd__form" data-price="<?= e($shownPrice) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= e($product->id) ?>">

        <?php foreach ($options as $option): ?>
          <?php
          $single = $option->isSingleChoice();
          // Radio cùng "name" là một nhóm, nên mỗi nhóm chọn-một cần khoá riêng: choice_ids[<id nhóm>]
          $inputName   = $single ? 'choice_ids[' . $option->id . ']' : 'choice_ids[]';
          $preselected = false;
          $spice       = $isSpice($option->name);
          if (!$single) {
              $hint = $option->minSelect === $option->maxSelect ? 'Chọn đúng ' . $option->maxSelect
                  : ($option->isRequired() ? 'Chọn ' . $option->minSelect . '–' . $option->maxSelect : 'Chọn tối đa ' . $option->maxSelect);
          } else {
              $hint = 'Chọn 1';
          }
          ?>
          <fieldset class="opt-group option-group<?= $option->isRequired() ? ' is-open' : '' ?>" data-name="<?= e($option->name) ?>" data-min="<?= e($option->minSelect) ?>" data-max="<?= e($option->maxSelect) ?>">
            <legend class="opt-group__legend">
              <button type="button" class="opt-group__head" aria-expanded="<?= $option->isRequired() ? 'true' : 'false' ?>">
                <span class="opt-group__title"><?= e($option->name) ?></span>
                <span class="opt-group__rule<?= $option->isRequired() ? ' opt-group__rule--req' : '' ?>"><?= $option->isRequired() ? 'Bắt buộc' : 'Tuỳ chọn' ?> · <?= e($hint) ?></span>
                <span class="opt-group__picked" data-picked></span>
                <?= icon('chevron-down', 'opt-group__chevron') ?>
              </button>
            </legend>
            <div class="opt-choices">
              <?php foreach ($option->choices as $choice): ?>
                <?php
                // Nhóm bắt buộc chọn một: chọn sẵn lựa chọn đầu tiên còn phục vụ
                $checked = $single && $option->isRequired() && !$preselected && $choice->isAvailable;
                $preselected = $preselected || $checked;
                $level = $spice && preg_match('/(\d+)/', $choice->name, $m) ? min(7, (int) $m[1]) : null;
                ?>
                <label class="opt<?= $single ? '' : ' opt--multi opt--qty' ?><?= $level !== null ? ' spice-' . $level : '' ?>">
                  <input type="<?= $single ? 'radio' : 'checkbox' ?>" name="<?= e($inputName) ?>" value="<?= e($choice->id) ?>"
                         data-delta="<?= e($choice->priceDelta) ?>"<?= $checked ? ' checked' : '' ?>
                         <?= $single && $option->isRequired() ? 'required' : '' ?>
                         <?= $choice->isAvailable ? '' : 'disabled data-unavailable' ?>>
                  <?php if ($level !== null): ?><span class="opt__swatch" aria-hidden="true"></span><?php endif ?>
                  <span class="opt__name"><?= e($choice->name) ?><?php if (!$choice->isAvailable): ?><small>Tạm hết</small><?php endif ?></span>
                  <?php if ($choice->priceDelta !== 0): ?><span class="opt__price"><?= $choice->priceDelta > 0 ? '+' : '−' ?><?= e(money(abs($choice->priceDelta))) ?></span><?php endif ?>
                  <?php if (!$single): ?>
                    <!-- Nhóm chọn nhiều: gọi được nhiều phần cùng một mục; site.js thêm ô ẩn choice_ids[] cho mỗi phần thêm (D-104) -->
                    <span class="opt__qty"><button type="button" data-opt-step="-1" aria-label="Bớt một phần"><?= icon('minus') ?></button><b data-opt-count>1</b><button type="button" data-opt-step="1" aria-label="Thêm một phần"><?= icon('plus') ?></button></span>
                  <?php endif ?>
                  <span class="opt__mark" aria-hidden="true"></span>
                </label>
              <?php endforeach ?>
            </div>
          </fieldset>
        <?php endforeach ?>

        <div class="field pd__note-field">
          <label class="label" for="noteInput">Ghi chú cho món <span class="opt-label">(không bắt buộc)</span></label>
          <input type="text" class="input" id="noteInput" name="note" maxlength="200" placeholder="Ví dụ: không hành, ít đá">
        </div>

        <p class="field-error" id="addError" role="alert" hidden></p>

        <div class="pd__buy">
          <div class="stepper stepper--lg" data-stepper>
            <button type="button" data-step="-1" aria-label="Bớt một phần"><?= icon('minus') ?></button>
            <input type="number" id="qtyInput" name="quantity" value="1" min="1" max="<?= e($maxQuantity) ?>" inputmode="numeric" aria-label="Số lượng" required>
            <button type="button" data-step="1" aria-label="Thêm một phần"><?= icon('plus') ?></button>
          </div>
          <button type="submit" class="btn btn--lg btn-add-cart" data-add-label>
            <?= icon('shopping-bag') ?> <span><span class="hide-xs">Thêm vào giỏ · </span><span class="show-xs">Thêm · </span><span class="js-total"><?= e(money($shownPrice)) ?></span></span>
          </button>
        </div>
        <!-- "Mua ngay" gửi form bình thường, server chuyển sang trang giỏ hàng -->
        <button type="submit" class="btn btn--ghost btn--block pd__buynow" data-buy-now>Mua ngay</button>
      </form>
    <?php endif ?>

    <ul class="pd__facts">
      <li>Nhận đơn <?= e($shop['open']) ?> – <?= e($shop['close']) ?> hằng ngày</li>
      <li>Giao trong 30–45 phút ở các quận tiệm phục vụ</li>
      <li>Đồ nóng giữ nhiệt, đồ uống tách đá riêng</li>
      <li>Hình ảnh món mang tính minh hoạ</li>
    </ul>
  </div>
</div>

<?php if (!$product->isSoldOut()): ?>
  <!-- Thanh mua dưới đáy trên điện thoại: tổng tiền cập nhật theo lựa chọn -->
  <div class="buybar" id="buyBar">
    <div class="buybar__info">
      <small>Tạm tính</small>
      <strong class="js-total"><?= e(money($shownPrice)) ?></strong>
    </div>
    <button type="submit" form="addToCartForm" class="btn btn-add-cart"><?= icon('shopping-bag') ?> Thêm vào giỏ</button>
  </div>
<?php endif ?>

<?php if ($related): ?>
  <section class="section section--alt" aria-labelledby="relatedTitle">
    <div class="wrap">
      <div class="section__head">
        <h2 class="h2" id="relatedTitle">Thêm món cho đủ bữa</h2>
        <?php if ($category !== null): ?>
          <a class="link-arrow" href="<?= e($category->url()) ?>">Cả <?= e($category->name) ?></a>
        <?php endif ?>
      </div>
      <div class="p-grid scroller">
        <?php foreach (array_slice($related, 0, 8) as $p): ?>
          <?php View::partial('partials/product_card', ['p' => $p, 'hasOptions' => isset($withOptions[$p->id])]) ?>
        <?php endforeach ?>
      </div>
    </div>
  </section>
<?php endif ?>

<?php View::partial('products/_reviews', [
    'product'       => $product,
    'reviews'       => $reviews,
    'reviewSummary' => $reviewSummary,
    'reviewForm'    => $reviewForm,
    'reviewOrder'   => $reviewOrder ?? null,
    'stars'         => $stars,
]) ?>
