<?php
use App\Core\View;

/**
 * @var App\Models\Product $product
 * @var App\Models\Category|null $category
 * @var App\Models\ProductOption[] $options
 * @var App\Models\Product[] $related
 * @var App\Models\Review[] $reviews
 * @var array{total: int, average: float, counts: array<int, int>} $reviewSummary
 * @var int $maxQuantity  Số lượng tối đa cho một dòng giỏ hàng
 */

// Dãy 5 ngôi sao cho một điểm đánh giá; phần lẻ từ 0,5 trở lên hiện nửa sao
$stars = function (float $rating): string {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="fa-solid fa-star"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
        } else {
            $html .= '<i class="fa-regular fa-star"></i>';
        }
    }
    return $html;
};

$image = $product->imageUrl ?: '/assets/logo.svg';

// Thông tin chia sẻ lên mạng xã hội (layout in thành thẻ Open Graph)
$shareDescription = trim(preg_replace('/\s+/u', ' ', strip_tags($product->description)));
page_meta([
    'description' => $shareDescription !== '' ? mb_substr($shareDescription, 0, 160) : $product->name . ' - ' . money($product->price),
    'og_image'    => $image,
    'og_type'     => 'product',
]);
$shareUrl = app_url('/san-pham/' . rawurlencode($product->slug));

$crumbs = [];
if ($category !== null) {
    $crumbs[] = ['name' => $category->name, 'url' => $category->url()];
}
$crumbs[] = ['name' => $product->name];
?>
<link rel="stylesheet" href="/src/css/layouts/breadcrumb.css">
<link rel="stylesheet" href="/page/category/detail/detail.css">
<link rel="stylesheet" href="/css/products.css">

<div class="container product-detail-page">
  <?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>

  <h1 class="page-main-title"><?= e($product->name) ?></h1>

  <section class="product-detail-wrapper">
    <div class="pd-left">
      <div class="main-image-frame">
        <img src="<?= e($image) ?>" alt="<?= e($product->name) ?>">
      </div>
    </div>

    <div class="pd-right">
      <h2 class="pd-name"><?= e($product->name) ?></h2>

      <div class="pd-price-group">
        <span class="price-new" id="productPrice"><?= e(money($product->price)) ?></span>
        <?php if ($product->isOnSale()): ?>
          <span class="price-old"><?= e(money($product->priceOld)) ?></span>
        <?php endif ?>
        <?php if ($product->isSoldOut()): ?>
          <span class="stock-badge out-of-stock">Tạm hết hàng</span>
        <?php else: ?>
          <span class="stock-badge">Còn hàng</span>
        <?php endif ?>
      </div>

      <!-- Chia sẻ lên mạng xã hội: dùng link chia sẻ chính thức, không cần nạp Facebook SDK -->
      <div class="pd-share">
        <span>Chia sẻ:</span>
        <a class="share-btn share-facebook" target="_blank" rel="noopener"
           href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($shareUrl)) ?>"
           aria-label="Chia sẻ lên Facebook"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
        <a class="share-btn share-messenger" target="_blank" rel="noopener"
           href="https://www.facebook.com/dialog/send?link=<?= e(rawurlencode($shareUrl)) ?>&amp;app_id=<?= e(env('FACEBOOK_APP_ID', '')) ?>&amp;redirect_uri=<?= e(rawurlencode($shareUrl)) ?>"
           aria-label="Gửi qua Messenger"<?= env('FACEBOOK_APP_ID') ? '' : ' hidden' ?>><i class="fa-brands fa-facebook-messenger"></i> Messenger</a>
        <button type="button" class="share-btn share-copy" data-copy="<?= e($shareUrl) ?>"
                onclick="navigator.clipboard&&navigator.clipboard.writeText(this.dataset.copy).then(()=>{this.textContent='Đã chép link';})">
          <i class="fa-solid fa-link"></i> Chép link
        </button>
      </div>

      <div class="product-rating-overview">
        <div class="rating-group">
          <?php if ($product->ratingCount > 0): ?>
            <div class="rating-stars"><?= $stars($product->ratingAvg) ?></div>
            <span class="rating-number"><?= e(number_format($product->ratingAvg, 1, ',', '.')) ?></span>
            <span class="separator">|</span>
            <a href="#review-section" class="scroll-link">Xem <?= e($product->ratingCount) ?> đánh giá</a>
          <?php else: ?>
            <a href="#review-section" class="scroll-link">Chưa có đánh giá</a>
          <?php endif ?>
          <span class="separator">|</span>
          <span>Đã bán <?= e(number_format($product->soldCount, 0, ',', '.')) ?></span>
        </div>
      </div>

      <div class="description-box">
        <h3 class="desc-heading">Mô tả sản phẩm</h3>
        <div class="desc-text">
          <i>* Hình ảnh mang tính chất minh họa.</i>
          <?php if ($product->description !== ''): ?>
            <p><?= nl2br(e($product->description)) ?></p>
          <?php endif ?>
        </div>
      </div>

      <?php if ($product->isSoldOut()): ?>
        <div class="action-buttons-group">
          <button type="button" class="btn-buy-now" disabled><span>TẠM HẾT HÀNG</span></button>
        </div>
      <?php else: ?>
        <!-- Form thêm vào giỏ: gửi được cả khi tắt JS; products.js chỉ nâng cấp thành gửi ngầm -->
        <form method="post" action="/gio-hang/them" id="addToCartForm" data-price="<?= e($product->price) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= e($product->id) ?>">

          <?php if ($options): ?>
            <div class="options-container">
              <?php foreach ($options as $option): ?>
                <?php
                $single = $option->isSingleChoice();
                // Radio cùng "name" là một nhóm, nên mỗi nhóm chọn-một cần khoá riêng: choice_ids[<id nhóm>]
                $inputName  = $single ? 'choice_ids[' . $option->id . ']' : 'choice_ids[]';
                $preselected = false;
                ?>
                <div class="option-group" data-name="<?= e($option->name) ?>"
                     data-min="<?= e($option->minSelect) ?>" data-max="<?= e($option->maxSelect) ?>">
                  <span class="option-title">
                    <?= e($option->name) ?>:
                    <?php if (!$single): ?>
                      <small class="option-hint">
                        <?php if ($option->minSelect === $option->maxSelect): ?>
                          (chọn đúng <?= e($option->maxSelect) ?>)
                        <?php elseif ($option->isRequired()): ?>
                          (chọn từ <?= e($option->minSelect) ?> đến <?= e($option->maxSelect) ?>)
                        <?php else: ?>
                          (chọn tối đa <?= e($option->maxSelect) ?>)
                        <?php endif ?>
                      </small>
                    <?php elseif (!$option->isRequired()): ?>
                      <small class="option-hint">(không bắt buộc)</small>
                    <?php endif ?>
                  </span>
                  <div class="tags-wrapper">
                    <?php foreach ($option->choices as $choice): ?>
                      <?php
                      // Nhóm bắt buộc chọn một: chọn sẵn lựa chọn đầu tiên còn phục vụ
                      $checked = $single && $option->isRequired() && !$preselected && $choice->isAvailable;
                      $preselected = $preselected || $checked;
                      ?>
                      <label class="tag-item<?= $choice->isAvailable ? '' : ' is-unavailable' ?>">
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
                            (<?= $choice->priceDelta > 0 ? '+' : '-' ?><?= e(money(abs($choice->priceDelta))) ?>)
                          <?php endif ?>
                          <?php if (!$choice->isAvailable): ?>- tạm hết<?php endif ?>
                        </span>
                      </label>
                    <?php endforeach ?>
                  </div>
                </div>
              <?php endforeach ?>
            </div>
          <?php endif ?>

          <div class="qty-row">
            <label class="qty-label" for="qtyInput">Số Lượng:</label>
            <div class="qty-wrapper">
              <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Giảm số lượng">-</button>
              <input type="number" class="qty-input" id="qtyInput" name="quantity" value="1" min="1" max="<?= e($maxQuantity) ?>" required>
              <button type="button" class="qty-btn" data-qty-step="1" aria-label="Tăng số lượng">+</button>
            </div>
          </div>

          <div class="note-row">
            <label class="qty-label" for="noteInput">Ghi chú:</label>
            <input type="text" class="note-input" id="noteInput" name="note" maxlength="200"
                   placeholder="Ví dụ: không hành, ít đá...">
          </div>

          <div class="action-buttons-group">
            <button type="submit" class="btn-add-cart">
              <i class="fa-solid fa-cart-plus"></i>
              <span>Thêm vào giỏ</span>
            </button>
            <!-- "Mua ngay" gửi form bình thường, server chuyển sang trang giỏ hàng -->
            <button type="submit" class="btn-buy-now" data-buy-now>
              <span>MUA NGAY</span>
            </button>
          </div>
        </form>
      <?php endif ?>
    </div>
  </section>

  <?php if ($related): ?>
    <section class="best-seller-section">
      <div class="bs-header-container">
        <div class="bs-subtitle">SẢN PHẨM LIÊN QUAN</div>
        <h2 class="page-title">CÓ THỂ BẠN SẼ THÍCH</h2>
        <div class="bs-divider">
          <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
          <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
          <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
        </div>
      </div>

      <div class="bs-wrapper-container">
        <div class="bs-button-prev"><i class="fa-solid fa-chevron-left"></i></div>
        <div class="bs-button-next"><i class="fa-solid fa-chevron-right"></i></div>

        <!-- Lớp swiper_product_sale: slider được khởi tạo bởi /page/home/js/bestseller.js (đã nạp trong layout) -->
        <div class="swiper swiper-best-seller swiper_product_sale">
          <div class="swiper-wrapper">
            <?php foreach ($related as $p): ?>
              <div class="swiper-slide bs-card">
                <a class="bs-img-wrapper" href="<?= e($p->url()) ?>">
                  <img src="<?= e($p->imageUrl ?: '/assets/logo.svg') ?>" alt="<?= e($p->name) ?>" loading="lazy">
                </a>
                <div class="bs-content">
                  <h3 class="bs-name"><?= e($p->name) ?></h3>
                  <div class="bs-price-row">
                    <span class="price-current"><?= e(money($p->price)) ?></span>
                    <?php if ($p->isOnSale()): ?>
                      <span class="price-old"><?= e(money($p->priceOld)) ?></span>
                    <?php endif ?>
                  </div>
                  <a href="<?= e($p->url()) ?>" class="btn-pill-outline">Xem Chi Tiết</a>
                </div>
              </div>
            <?php endforeach ?>
          </div>
        </div>
      </div>
    </section>
  <?php endif ?>

  <section class="review-section container" id="review-section">
    <div class="review-header-container">
      <h3 class="review-title">Đánh giá thực tế từ khách hàng</h3>
      <div class="review-decor-line"></div>
    </div>

    <div class="review-box-wrapper">
      <?php if (!$reviews): ?>
        <div class="empty-reviews">
          <i class="fa-regular fa-comment-dots"></i>
          <p>Chưa có đánh giá</p>
        </div>
      <?php else: ?>
        <div class="review-dashboard">
          <div class="rd-summary">
            <div class="rd-average">
              <span class="rd-score-big"><?= e(number_format($reviewSummary['average'], 1, ',', '.')) ?></span>
              <div class="rd-stars-big"><?= $stars($reviewSummary['average']) ?></div>
              <p class="rd-total-text">Dựa trên <b><?= e($reviewSummary['total']) ?></b> nhận xét</p>
            </div>
          </div>

          <div class="rd-progress">
            <?php foreach ($reviewSummary['counts'] as $star => $count): ?>
              <?php $percent = round($count / $reviewSummary['total'] * 100); ?>
              <div class="progress-row">
                <span style="width: 30px;"><?= e($star) ?> <i class="fa-solid fa-star" style="font-size:10px"></i></span>
                <div class="progress-bar-bg">
                  <div class="progress-bar-fill" style="width: <?= e($percent) ?>%"></div>
                </div>
                <span style="width: 30px; text-align: right;"><?= e($count) ?></span>
              </div>
            <?php endforeach ?>
          </div>
        </div>

        <div class="review-list-container">
          <?php foreach ($reviews as $review): ?>
            <div class="review-card">
              <div class="rc-header">
                <div class="rc-user">
                  <?php if ($review->userAvatarUrl): ?>
                    <img src="<?= e($review->userAvatarUrl) ?>" class="rc-avatar" alt="<?= e($review->userName) ?>">
                  <?php else: ?>
                    <div class="rc-avatar rc-avatar-letter"><?= e(mb_strtoupper(mb_substr($review->userName, 0, 1))) ?></div>
                  <?php endif ?>
                  <div class="rc-info">
                    <h4><?= e($review->userName) ?></h4>
                    <!-- Mỗi đánh giá đều gắn với một đơn hàng nên người viết chắc chắn đã mua -->
                    <div class="rc-verified"><i class="fa-solid fa-circle-check"></i> Đã mua hàng</div>
                    <div class="rc-rating"><?= $stars((float) $review->rating) ?></div>
                  </div>
                </div>
                <div class="rc-date"><?= e(date('d/m/Y', strtotime($review->createdAt))) ?></div>
              </div>
              <?php if ($review->comment !== ''): ?>
                <div class="rc-content"><?= nl2br(e($review->comment)) ?></div>
              <?php endif ?>
            </div>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>
  </section>

  <!-- Khung phóng to ảnh, điều khiển bởi image-zoom.js -->
  <div id="img-lightbox" class="lightbox-overlay" onclick="closeZoom()">
    <img id="lightbox-src" class="lightbox-img" alt="Ảnh phóng to">
  </div>

  <?php if (!$product->isSoldOut()): ?>
    <!-- Thanh mua nhanh hiện khi nút mua chính bị cuộn khuất (sticky.js) -->
    <div id="sticky-bar" class="sticky-bar">
      <div class="sticky-content">
        <img id="sticky-img" src="<?= e($image) ?>" alt="<?= e($product->name) ?>" class="sticky-img">
        <div class="sticky-info">
          <div id="sticky-name" class="sticky-name"><?= e($product->name) ?></div>
          <div id="sticky-price" class="sticky-price"><?= e(money($product->price)) ?></div>
        </div>
      </div>
      <button type="submit" form="addToCartForm" class="sticky-btn" data-buy-now>MUA NGAY</button>
    </div>
  <?php endif ?>
</div>

<script src="/page/category/detail/js_detail/image-zoom.js" defer></script>
<?php if (!$product->isSoldOut()): ?>
  <script src="/page/category/detail/js_detail/sticky.js" defer></script>
<?php endif ?>
<script src="/js/products.js" defer></script>
