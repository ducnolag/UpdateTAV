<?php
/**
 * Phần đánh giá của trang chi tiết món: tổng kết sao, danh sách đánh giá và form viết đánh giá.
 * Tách riêng để người làm giao diện thay kiểu dáng mà không đụng phần mua hàng của trang.
 *
 * Giữ nguyên khi làm lại giao diện: id="review-section" (liên kết #review-section ở đầu trang),
 * id="review-form" + các trường order_id / rating / comment của form, và data-review-state
 * (guest | not_bought | not_completed | reviewed | eligible).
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
<section class="review-section container" id="review-section">
  <div class="review-header-container">
    <h3 class="review-title">Đánh giá thực tế từ khách hàng</h3>
    <div class="review-decor-line"></div>
  </div>

  <?php if ($reviewSuccess): ?><div class="review-alert review-alert--ok" role="status"><?= e($reviewSuccess) ?></div><?php endif ?>
  <?php if ($reviewError): ?><div class="review-alert review-alert--err" role="alert"><?= e($reviewError) ?></div><?php endif ?>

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
                  <!-- Mỗi đánh giá đều gắn với một đơn hàng đã hoàn tất nên người viết chắc chắn đã mua -->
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

  <div class="review-write" id="danh-gia" data-review-state="<?= e($state) ?>">
    <?php if ($state === 'eligible'): ?>
      <form method="post" action="<?= e($product->url()) ?>/danh-gia" class="review-form" id="review-form">
        <?= csrf_field() ?>
        <h4 class="review-form__title">Viết đánh giá của bạn</h4>

        <?php if (count($reviewForm['orders']) > 1): ?>
          <label class="review-form__field">Đánh giá cho đơn
            <select name="order_id">
              <?php foreach ($reviewForm['orders'] as $o): ?>
                <option value="<?= e($o['id']) ?>"<?= $reviewOrder === $o['code'] ? ' selected' : '' ?>>
                  <?= e($o['code']) ?> - <?= e(date('d/m/Y', strtotime($o['created_at']))) ?>
                </option>
              <?php endforeach ?>
            </select>
          </label>
        <?php else: ?>
          <input type="hidden" name="order_id" value="<?= e($reviewForm['orders'][0]['id']) ?>">
        <?php endif ?>

        <fieldset class="review-form__stars">
          <legend>Chấm điểm</legend>
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <label class="review-star">
              <input type="radio" name="rating" value="<?= $i ?>" required<?= $i === 5 ? ' checked' : '' ?>>
              <span><?= $i ?> sao</span>
            </label>
          <?php endfor ?>
        </fieldset>

        <label class="review-form__field">Nhận xét (không bắt buộc)
          <textarea name="comment" rows="3" maxlength="<?= e(App\Services\ReviewService::MAX_COMMENT) ?>"
                    placeholder="Món có ngon không, có đúng như mô tả không..."></textarea>
        </label>

        <button type="submit" class="review-form__submit">Gửi đánh giá</button>
      </form>
    <?php elseif ($state === 'guest'): ?>
      <p class="review-note"><a href="/dang-nhap">Đăng nhập</a> để đánh giá món bạn đã mua.</p>
    <?php else: ?>
      <p class="review-note"><?= e($reviewForm['message']) ?></p>
    <?php endif ?>
  </div>
</section>
