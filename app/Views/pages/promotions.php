<?php
/**
 * Trang Khuyến mãi: chương trình tự áp dụng và mã giảm giá ĐANG CHẠY, đọc từ CSDL (OfferService),
 * nên luôn khớp với cách tính tiền lúc đặt hàng.
 *
 * @var array  $coupons    OfferService::coupons()
 * @var array  $promotions OfferService::promotions()
 * @var string $phone
 */
use App\Core\View;

$dateLabel = function (string $value): string { return date('d/m/Y', strtotime($value)); };
page_meta([
    'title'       => 'Khuyến mãi',
    'description' => 'Mã giảm giá và chương trình khuyến mãi đang chạy của Tiệm Ăn Vặt Ngon Nhất Thế Giới. Nhập mã ở bước thanh toán.',
    'css'         => ['/css/content.css'],
    'image'       => '/uploads/promotions/banner/Design2-1200.webp',
]);
?>
<section class="page-head promo-head">
  <div class="wrap promo-head__grid">
    <div>
      <?php View::partial('partials/breadcrumb', ['items' => [['name' => 'Khuyến mãi']]]) ?>
      <h1 class="h1">Khuyến mãi đang chạy</h1>
      <p class="lead">Mã giảm giá nhập ở bước thanh toán. Chương trình tự động thì tiệm trừ sẵn khi giỏ đủ điều kiện, không cần nhập mã.</p>
    </div>
    <?= img('/uploads/promotions/banner/Design2.png', 'Săn deal hời, ăn thả ga', ['sizes' => '(min-width: 1024px) 520px, 100vw', 'priority' => true, 'class' => 'promo-head__img']) ?>
  </div>
</section>

<div class="wrap page-body">
  <?php if (!$promotions && !$coupons): ?>
    <div class="empty">
      <?= icon('ticket') ?>
      <h2>Chưa có chương trình nào</h2>
      <p>Tiệm chưa chạy khuyến mãi nào lúc này. Bạn quay lại sau, hoặc gọi <a class="link" href="tel:<?= e($phone) ?>"><?= e($phone) ?></a> để được tư vấn.</p>
    </div>
  <?php endif ?>

  <?php if ($coupons): ?>
    <section aria-labelledby="couponTitle">
      <div class="section__head">
        <h2 class="h2" id="couponTitle">Mã giảm giá</h2>
      </div>
      <ul class="promo-grid" id="voucher-container">
        <?php foreach ($coupons as $c): ?>
          <?php [$stubSmall, $stubBig] = coupon_stub($c['title']); ?>
          <li class="ticket ticket--big">
            <div class="ticket__value"><small><?= e($stubSmall) ?></small><?= e($stubBig) ?></div>
            <div class="ticket__body">
              <p class="ticket__title"><?= e($c['title']) ?></p>
              <?php if ($c['description'] !== ''): ?><p class="small"><?= e($c['description']) ?></p><?php endif ?>
              <ul class="ticket__conds">
                <?php foreach ($c['conditions'] as $condition): ?><li><?= e($condition) ?></li><?php endforeach ?>
              </ul>
              <div class="ticket__code">
                <code><?= e($c['code']) ?></code>
                <button type="button" class="btn btn--soft btn--sm" data-copy="<?= e($c['code']) ?>">Chép mã</button>
              </div>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endif ?>

  <?php if ($promotions): ?>
    <section class="promo-auto" aria-labelledby="autoTitle">
      <div class="section__head">
        <h2 class="h2" id="autoTitle">Tự động giảm, không cần mã</h2>
      </div>
      <ul class="promo-grid" id="program-container">
        <?php foreach ($promotions as $p): ?>
          <li class="promo-card">
            <?php if ($p['image'] !== null): ?>
              <div class="promo-card__img"><?= img($p['image'], '', ['sizes' => '(min-width: 1024px) 400px, 100vw']) ?></div>
            <?php endif ?>
            <div class="promo-card__body">
              <span class="badge<?= $p['isNow'] ? '' : ' badge--muted' ?>"><?= $p['isNow'] ? 'Đang áp dụng' : 'Sắp tới trong ngày' ?></span>
              <h3 class="promo-card__title"><?= e($p['name']) ?></h3>
              <p><?= e($p['summary']) ?></p>
              <p class="muted small"><?= icon('clock', 'ico--sm') ?> <?= $p['window'] !== null ? e($p['window']) . ' hằng ngày' : 'Cả ngày' ?> · đến <?= e($dateLabel($p['endsAt'])) ?></p>
              <div class="promo-card__links">
                <?php foreach ($p['links'] as $link): ?>
                  <a class="link-arrow" href="<?= e($link['url']) ?>"><?= e($link['label']) ?> <?= icon('arrow-right', 'ico--sm') ?></a>
                <?php endforeach ?>
              </div>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endif ?>

  <p class="promo-foot">Đã chọn được mã? <a class="link" href="/san-pham">Chọn món</a> rồi nhập mã ở trang thanh toán.</p>
</div>
