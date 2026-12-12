<?php
/**
 * Trang Khuyến mãi: chương trình tự áp dụng và mã giảm giá ĐANG CHẠY, đọc từ CSDL (OfferService),
 * nên luôn khớp với cách tính tiền lúc đặt hàng.
 *
 * @var array  $coupons    OfferService::coupons()
 * @var array  $promotions OfferService::promotions()
 * @var array{running: array, upcoming: array} $flash OfferService::flashSales(): đợt flash sale đang chạy và sắp chạy
 * @var string $phone
 */
use App\Core\View;
use App\Services\Promotion\FlashSaleService;

$flash = $flash ?? ['running' => [], 'upcoming' => []];
if ($flash['running'] || $flash['upcoming']) {
    FlashSaleService::registerAssets();
}
$timeLabel = function (string $value): string { return date('H:i d/m/Y', strtotime($value)); };

$dateLabel = function (string $value): string { return date('d/m/Y', strtotime($value)); };
page_meta([
    'title'       => 'Khuyến mãi',
    'description' => 'Mã giảm giá và chương trình khuyến mãi đang chạy của Tiệm Ăn Vặt Ngon Nhất Thế Giới. Nhập mã ở bước thanh toán.',
    'css'         => ['/css/content.css'],
    'image'       => theme_img('promotions.hero.photo', 1200),
]);
?>
<section class="page-head promo-head">
  <div class="wrap promo-head__grid">
    <div>
      <?php View::partial('partials/breadcrumb', ['items' => [['name' => 'Khuyến mãi']]]) ?>
      <h1 class="h1"><?= e(theme('promotions.hero.title')) ?></h1>
    </div>
    <?= img(theme_img('promotions.hero.photo'), theme('promotions.hero.photo_alt'), ['sizes' => '(min-width: 1024px) 520px, 100vw', 'priority' => true, 'class' => 'promo-head__img']) ?>
  </div>
</section>

<div class="wrap page-body">
  <?php if (!$promotions && !$coupons && !$flash['running'] && !$flash['upcoming']): ?>
    <div class="empty">
     
      <h2>Chưa có chương trình nào</h2>
      <p>Tiệm chưa chạy khuyến mãi nào lúc này. Bạn quay lại sau, hoặc gọi <a class="link" href="tel:<?= e($phone) ?>"><?= e($phone) ?></a> để được tư vấn.</p>
    </div>
  <?php endif ?>

  <?php foreach (['running' => $flash['running'], 'upcoming' => $flash['upcoming']] as $kind => $sales): ?>
    <?php if (!$sales) continue; ?>
    <section aria-labelledby="flashTitle-<?= e($kind) ?>">
      <div class="section__head">
        <h2 class="h2" id="flashTitle-<?= e($kind) ?>"><?= $kind === 'running' ? 'Flash sale đang chạy' : 'Flash sale sắp diễn ra' ?></h2>
      </div>
      <p class="muted small"><?= $kind === 'running'
          ? 'Giá flash có số suất giới hạn, áp cho đơn đặt trên website trong khung giờ của đợt. Hết suất hoặc hết giờ, món về giá thường.'
          : 'Giá flash chỉ áp khi đợt bắt đầu. Bạn ghé lại đúng giờ để đặt trước khi hết suất.' ?></p>
      <ul class="promo-grid">
        <?php foreach ($sales as $sale): ?>
          <?php $left = $kind === 'running' ? max(0, $sale['ends_ts'] - time()) : max(0, $sale['starts_ts'] - time()); ?>
          <li class="promo-card">
            <?php if (!empty($sale['image'])): ?><div class="promo-card__img"><?= img($sale['image'], '', ['sizes' => '(min-width: 1024px) 400px, 100vw']) ?></div><?php endif ?>
            <div class="promo-card__body">
              <span class="badge<?= $kind === 'running' ? ' badge--err' : ' badge--muted' ?>"><?= $kind === 'running' ? 'Đang diễn ra' : 'Sắp diễn ra' ?></span>
              <h3 class="promo-card__title"><?= e($sale['name']) ?></h3>
              <?php if ($kind === 'running'): ?>
                <p class="flash-tag" data-flash-left="<?= e($left) ?>">
                  <span class="flash-tag__name">Flash sale</span> ·
                  <span data-flash-countdown><?= e(FlashSaleService::countdownText($left)) ?></span>
                </p>
                <p class="muted small">Đến <?= e($timeLabel($sale['ends_at'])) ?></p>
              <?php else: ?>
                <p class="flash-tag" data-flash-starts="<?= e($left) ?>">
                  <span class="flash-tag__name">Flash sale</span> ·
                  <span data-flash-countdown><?= e(ucfirst(FlashSaleService::startCountdownText($left))) ?></span>
                </p>
                <p class="muted small">Từ <?= e($timeLabel($sale['starts_at'])) ?> đến <?= e($timeLabel($sale['ends_at'])) ?></p>
              <?php endif ?>
              <ul>
                <?php foreach ($sale['items'] as $item): ?>
                  <li>
                    <a class="link" href="<?= e($item['url']) ?>"><?= e($item['name']) ?></a>:
                    <strong class="num"><?= e(money($item['price'])) ?></strong>
                    <s class="price-old"><?= e(money($item['regular_price'])) ?></s>
                    <span class="badge badge--err">-<?= e($item['percent']) ?>%</span>
                    <span class="muted small">
                      <?php if ($kind === 'running'): ?>
                        · <?= $item['remaining'] > 0 ? 'còn ' . e($item['remaining']) . ' suất' : 'đã hết suất, đang bán giá thường' ?>
                      <?php else: ?>
                        · <?= e($item['remaining']) ?> suất
                      <?php endif ?>
                      <?php if ($item['limit'] !== null): ?> · mỗi khách tối đa <?= e($item['limit']) ?> suất<?php endif ?>
                    </span>
                  </li>
                <?php endforeach ?>
              </ul>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endforeach ?>

  <?php if ($coupons): ?>
    <section aria-labelledby="couponTitle">
      <div class="section__head">
        <h2 class="h2" id="couponTitle">Mã giảm giá</h2>
      </div>
      <ul class="promo-grid" id="voucher-container">
        <?php foreach ($coupons as $c): ?>
          <?php [$stubSmall, $stubBig] = coupon_stub($c['title']); ?>
          <li class="ticket ticket--big">
            <?php if (!empty($c['image'])): ?><div class="ticket__image"><?= img($c['image'], '', ['sizes' => '(min-width: 1024px) 400px, 100vw']) ?></div><?php endif ?>
            <div class="ticket__value"><small><?= e($stubSmall) ?></small><?= e($stubBig) ?></div>
            <div class="ticket__body">
              <p class="ticket__title"><?= e($c['title']) ?></p>
              <?php if (count($c['members'] ?? []) > 1): ?>
                <div class="ticket__members">
                  <?php foreach ($c['members'] as $member): ?>
                    <div class="ticket__member">
                      <p class="ticket__cond"><strong><?= e($member['title']) ?></strong></p>
                      <?php $memberConditions = array_slice($member['conditions'], 0, -1); ?>
                      <?php if ($memberConditions): ?><p class="ticket__cond"><?= e(implode(' · ', $memberConditions)) ?></p><?php endif ?>
                      <p class="ticket__exp"><?= icon('clock') ?>HSD <?= e(date('d/m/Y H:i', strtotime($member['endsAt']))) ?></p>
                      <div class="ticket__code"><code><?= e($member['code']) ?></code><button type="button" class="btn btn--soft btn--sm" data-copy="<?= e($member['code']) ?>">Chép mã</button></div>
                    </div>
                  <?php endforeach ?>
                </div>
              <?php else: ?>
              <?php // Dòng cuối của conditions luôn là hạn dùng: tách ra thành dòng "HSD" riêng, các điều kiện còn lại gộp một dòng ?>
              <?php $conds = array_slice($c['conditions'], 0, -1); ?>
              <?php if ($conds): ?><p class="ticket__cond"><?= e(implode(' · ', $conds)) ?></p><?php endif ?>
              <p class="ticket__exp"><?= icon('clock') ?>HSD <?= e(date('d/m/Y', strtotime($c['endsAt']))) ?></p>
              <div class="ticket__code">
                <code><?= e($c['code']) ?></code>
                <button type="button" class="btn btn--soft btn--sm" data-copy="<?= e($c['code']) ?>">Chép mã</button>
              </div>
              <?php endif ?>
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
              <?php if (count($p['members'] ?? []) > 1): ?>
                <h3 class="promo-card__title"><?= e($p['name']) ?></h3>
                <div class="promo-card__members">
                  <?php foreach ($p['members'] as $member): ?>
                    <div class="promo-card__member">
                      <span class="badge<?= $member['isNow'] ? '' : ' badge--muted' ?>"><?= $member['isNow'] ? 'Đang áp dụng' : 'Sắp tới trong ngày' ?></span>
                      <?php if ($member['name'] !== $p['name']): ?><h4><?= e($member['name']) ?></h4><?php endif ?>
                      <p><?= e($member['summary']) ?></p>
                      <p class="muted small"><?= $member['window'] !== null ? e($member['window']) . ' hằng ngày' : 'Cả ngày' ?> · đến <?= e($dateLabel($member['endsAt'])) ?></p>
                      <div class="promo-card__links"><?php foreach ($member['links'] as $link): ?><a class="link-arrow" href="<?= e($link['url']) ?>"><?= e($link['label']) ?></a><?php endforeach ?></div>
                    </div>
                  <?php endforeach ?>
                </div>
              <?php else: ?>
              <span class="badge<?= $p['isNow'] ? '' : ' badge--muted' ?>"><?= $p['isNow'] ? 'Đang áp dụng' : 'Sắp tới trong ngày' ?></span>
              <h3 class="promo-card__title"><?= e($p['name']) ?></h3>
              <p><?= e($p['summary']) ?></p>
              <p class="muted small"><?= $p['window'] !== null ? e($p['window']) . ' hằng ngày' : 'Cả ngày' ?> · đến <?= e($dateLabel($p['endsAt'])) ?></p>
              <div class="promo-card__links">
                <?php foreach ($p['links'] as $link): ?>
                  <a class="link-arrow" href="<?= e($link['url']) ?>"><?= e($link['label']) ?></a>
                <?php endforeach ?>
              </div>
              <?php endif ?>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endif ?>

  <p class="promo-foot">Đã chọn được mã? <a class="link" href="/san-pham">Chọn món</a> rồi nhập mã ở trang thanh toán.</p>
</div>
