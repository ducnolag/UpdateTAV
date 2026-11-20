<?php
/**
 * Phần đánh giá của trang chi tiết món: tổng kết sao, danh sách đánh giá và form viết đánh giá.
 *
 * Giữ nguyên khi làm lại giao diện: id="review-section" (liên kết #review-section ở đầu trang),
 * id="review-form" + các trường order_id / rating / comment của form, data-review-state
 * (guest | not_bought | not_completed | reviewed | eligible) trên #danh-gia và lớp .review-alert--ok / --err.
 *
 * @var App\Models\Product   $product
 * @var App\Models\Review[]  $reviews
 * @var array{total: int, average: float, counts: array<int, int>} $reviewSummary
 * @var array{state: string, message: string, orders: array[]}     $reviewForm  xem ReviewService::eligibility()
 * @var string|null          $reviewOrder  mã đơn khách bấm "Đánh giá" từ trang đơn hàng (?don=...), để chọn sẵn
 * @var callable             $stars        dãy 5 ngôi sao cho một điểm
 */
$reviewSuccess = flash('review_success');
$reviewError   = flash('review_error');
$state         = $reviewForm['state'];
?>
<section class="section reviews" id="review-section" aria-labelledby="reviewTitle">
  <div class="wrap">
    <div class="section__head">
      <div>
        <h2 class="h2" id="reviewTitle">Đánh giá của khách đã mua</h2>
        <p>Chỉ khách có đơn hoàn tất chứa món này mới viết được đánh giá.</p>
      </div>
    </div>

    <?php if ($reviewSuccess): ?><div class="alert alert--ok review-alert review-alert--ok" role="status"><?= icon('circle-check') ?><span><?= e($reviewSuccess) ?></span></div><?php endif ?>
    <?php if ($reviewError): ?><div class="alert alert--err review-alert review-alert--err" role="alert"><?= icon('circle-alert') ?><span><?= e($reviewError) ?></span></div><?php endif ?>

    <div class="reviews__grid">
      <div class="reviews__summary">
        <?php if ($reviews): ?>
          <p class="reviews__score"><?= e(number_format($reviewSummary['average'], 1, ',', '.')) ?><small>/5</small></p>
          <?= $stars($reviewSummary['average']) ?>
          <p class="muted small">Từ <?= e($reviewSummary['total']) ?> đánh giá</p>
          <ul class="reviews__bars">
            <?php foreach ($reviewSummary['counts'] as $star => $count): ?>
              <?php $percent = (int) round($count / max(1, $reviewSummary['total']) * 100); ?>
              <li>
                <span><?= e($star) ?> sao</span>
                <span class="bar" role="img" aria-label="<?= e($percent) ?>%"><span style="width: <?= e($percent) ?>%"></span></span>
                <span class="num"><?= e($count) ?></span>
              </li>
            <?php endforeach ?>
          </ul>
        <?php else: ?>
          <p class="reviews__empty"><?= icon('star', 'ico--lg') ?> Món này chưa có đánh giá.</p>
        <?php endif ?>

        <div class="review-write" id="danh-gia" data-review-state="<?= e($state) ?>">
          <?php if ($state === 'eligible'): ?>
            <form method="post" action="<?= e($product->url()) ?>/danh-gia" class="review-form" id="review-form">
              <?= csrf_field() ?>
              <h3 class="review-form__title">Viết đánh giá của bạn</h3>

              <?php if (count($reviewForm['orders']) > 1): ?>
                <div class="field">
                  <label class="label" for="reviewOrderSelect">Đánh giá cho đơn</label>
                  <select class="select" id="reviewOrderSelect" name="order_id">
                    <?php foreach ($reviewForm['orders'] as $o): ?>
                      <option value="<?= e($o['id']) ?>"<?= $reviewOrder === $o['code'] ? ' selected' : '' ?>>
                        <?= e($o['code']) ?> - <?= e(date('d/m/Y', strtotime($o['created_at']))) ?>
                      </option>
                    <?php endforeach ?>
                  </select>
                </div>
              <?php else: ?>
                <input type="hidden" name="order_id" value="<?= e($reviewForm['orders'][0]['id']) ?>">
              <?php endif ?>

              <fieldset class="rating-input">
                <legend class="label">Chấm điểm</legend>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                  <label class="opt">
                    <input type="radio" name="rating" value="<?= $i ?>" required<?= $i === 5 ? ' checked' : '' ?>>
                    <span><?= icon('star', 'ico--sm') ?> <?= $i ?></span>
                  </label>
                <?php endfor ?>
              </fieldset>

              <div class="field">
                <label class="label" for="reviewComment">Nhận xét <span class="opt-label">(không bắt buộc)</span></label>
                <textarea class="textarea" id="reviewComment" name="comment" rows="3" maxlength="<?= e(App\Services\ReviewService::MAX_COMMENT) ?>"
                          placeholder="Món có ngon không, có đúng như mô tả không..."></textarea>
              </div>

              <button type="submit" class="btn review-form__submit">Gửi đánh giá</button>
            </form>
          <?php elseif ($state === 'guest'): ?>
            <p class="review-note"><a class="link" href="/dang-nhap">Đăng nhập</a> để đánh giá món bạn đã mua.</p>
          <?php else: ?>
            <p class="review-note"><?= e($reviewForm['message']) ?></p>
          <?php endif ?>
        </div>
      </div>

      <?php if ($reviews): ?>
        <ul class="reviews__list">
          <?php foreach ($reviews as $review): ?>
            <li class="review-card">
              <div class="review-card__head">
                <?php if ($review->userAvatarUrl): ?>
                  <img src="<?= e($review->userAvatarUrl) ?>" class="review-card__avatar" alt="" width="40" height="40" loading="lazy">
                <?php else: ?>
                  <span class="review-card__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($review->userName, 0, 1))) ?></span>
                <?php endif ?>
                <div>
                  <p class="review-card__name"><?= e($review->userName) ?> <span class="badge badge--ok"><?= icon('circle-check', 'ico--sm') ?> Đã mua</span></p>
                  <p class="review-card__meta"><?= $stars((float) $review->rating) ?><span class="sr-only"><?= e($review->rating) ?> trên 5 sao</span> · <time><?= e(date('d/m/Y', strtotime($review->createdAt))) ?></time></p>
                </div>
              </div>
              <?php if ($review->comment !== ''): ?>
                <p class="review-card__text"><?= nl2br(e($review->comment)) ?></p>
              <?php endif ?>
            </li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>
  </div>
</section>
