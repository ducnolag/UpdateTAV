<?php
/**
 * Khối "Đánh giá đơn hàng" ở trang chi tiết đơn của khách (UC-4.1 gửi đánh giá, UC-4.2 sửa / xoá đánh giá 1-2 sao).
 *
 * Các bước hỏi lại do máy chủ dẫn (bản nháp trong phiên): 'confirm' hỏi xác nhận chính sách thưởng,
 * 'banned' tô sáng từ không phù hợp và cho chọn "Sửa lại" / "Vẫn gửi". Chạy được khi tắt JavaScript.
 * Giữ khi làm lại giao diện: id="danh-gia", các trường rating / comment / step / mode, data-review-state.
 *
 * @var App\Models\Order $order
 * @var array            $panel    ReviewService::panel()
 * @var array|null       $draft    bản nháp trong phiên: rating, comment, mode, stage (edit | confirm | banned), banned
 * @var bool             $editing  khách vừa bấm "Sửa" (?sua-danh-gia=1)
 */
use App\Services\Support\BannedWords;

$ok    = flash('review_success');
$info  = flash('review_info');
$err   = flash('review_error');
$state = $panel['state'];
/** @var App\Models\OrderReview|null $review */
$review  = $panel['review'];
$policy  = $panel['policy'];
$action  = $order->url() . '/danh-gia';
$when    = static function (?string $datetime): string {
    return $datetime === null ? '' : date('H:i d/m/Y', strtotime($datetime));
};
$starText = static function (int $rating): string {
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
};

// Nháp chỉ dùng khi còn khớp với việc khách đang được làm (gửi mới / sửa)
$canWrite = $state === 'form' || ($state === 'reviewed' && $panel['canEdit']);
$mode     = $state === 'reviewed' ? 'edit' : 'new';
if ($draft !== null && (!$canWrite || ($draft['mode'] ?? '') !== $mode)) {
    $draft = null;
}
$stage    = $draft['stage'] ?? '';
$showForm = $state === 'form' || ($state === 'reviewed' && $panel['canEdit'] && ($editing || $draft !== null));
$rating   = (int) ($draft['rating'] ?? ($mode === 'edit' && $review !== null ? $review->rating : 0));
$comment  = (string) ($draft['comment'] ?? ($mode === 'edit' && $review !== null ? $review->comment : ''));
$editDays = $policy['editDays'] ?? App\Services\Support\ReviewService::editDays();
?>
<section class="card review-panel" id="danh-gia" aria-labelledby="reviewPanelTitle" data-review-state="<?= e($state) ?>">
  <h2 class="card__title" id="reviewPanelTitle">Đánh giá đơn hàng</h2>

  <?php if ($ok): ?><div class="alert alert--ok" role="status"><?= e($ok) ?></div><?php endif ?>
  <?php if ($info): ?><div class="alert" role="status"><?= e($info) ?></div><?php endif ?>
  <?php if ($err): ?><div class="alert alert--err" role="alert"><?= e($err) ?></div><?php endif ?>

  <?php if ($state === 'not_completed' || $state === 'expired'): ?>
    <p class="hint"><?= e($panel['message']) ?></p>

  <?php else: ?>
    <?php if ($state === 'reviewed'): ?>
      <p class="review-panel__lead"><?= e($panel['message']) ?></p>
      <div class="review-panel__current">
        <p class="review-panel__stars" role="img" aria-label="<?= e($review->rating) ?> trên 5 sao"><?= e($starText($review->rating)) ?></p>
        <?php if ($review->comment !== ''): ?><p class="review-panel__text"><?= nl2br(e($review->comment)) ?></p><?php endif ?>
        <p class="review-panel__meta">
          <span class="badge <?= $review->isVisible() ? 'badge--ok' : 'badge--muted' ?>"><?= e($review->statusLabel()) ?></span>
          <span>Gửi lúc <?= e($when($review->firstSubmittedAt)) ?><?= $review->editCount > 0 ? ' · đã sửa ' . e($review->editCount) . ' lần' : '' ?></span>
        </p>
        <?php if (!$review->isVisible() && $review->hiddenReason !== null && $review->hiddenReason !== ''): ?>
          <p class="hint">Lý do chưa hiện: <?= e($review->hiddenReason) ?></p>
        <?php elseif ($review->status === App\Models\OrderReview::STATUS_PENDING): ?>
          <p class="hint">Đánh giá của bạn sẽ được tiệm xem lại trước khi hiện.</p>
        <?php endif ?>
        <?php if ($review->rewardedPoints > 0): ?>
          <p class="hint">Bạn đã nhận <?= e(number_format($review->rewardedPoints, 0, ',', '.')) ?> điểm cho đánh giá này.</p>
        <?php endif ?>
      </div>

      <?php if ($panel['canEdit']): ?>
        <p class="hint">Bạn được sửa, xoá đánh giá này đến <strong><?= e($when($panel['deadline'])) ?></strong> (<?= e($editDays) ?> ngày kể từ lần gửi đầu).</p>
        <?php if ($panel['pendingGifts']): ?>
          <p class="alert alert--ok">Quà đang chờ bạn đánh giá lại từ 3 sao: <strong><?= e(implode(', ', $panel['pendingGifts'])) ?></strong>.</p>
        <?php endif ?>
        <?php if (!$showForm): ?>
          <div class="review-panel__actions">
            <a class="btn btn--soft btn--sm" href="<?= e($order->url()) ?>?sua-danh-gia=1#danh-gia">Sửa</a>
            <form method="post" action="<?= e($action) ?>/xoa"
                  data-ask="Xoá đánh giá này? Bạn có thể đánh giá lại đơn này đến <?= e($when($panel['deadline'])) ?> (<?= e($editDays) ?> ngày kể từ lần gửi đầu)."
                  data-ask-ok="Xoá" data-ask-cancel="Huỷ">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--danger btn--sm">Xoá</button>
            </form>
          </div>
        <?php endif ?>
      <?php else: ?>
        <p class="hint"><?= e($panel['lockMessage']) ?></p>
      <?php endif ?>
    <?php endif ?>

    <?php if ($showForm && $stage === 'confirm'): ?>
      <?php // UC-4.1 bước 5-6: hỏi xác nhận chính sách thưởng trước khi gửi ?>
      <div class="review-panel__ask" role="alertdialog" aria-labelledby="reviewAskText">
        <p class="review-panel__stars" role="img" aria-label="<?= e($rating) ?> trên 5 sao"><?= e($starText($rating)) ?></p>
        <?php if ($comment !== ''): ?><p class="review-panel__text"><?= nl2br(e($comment)) ?></p><?php endif ?>
        <p class="alert alert--warn" id="reviewAskText">
          <?php if ($policy['rewardable']): ?>
            Đánh giá từ 3 sao sẽ hiện ngay, nhận thưởng và không sửa, xoá được nữa. Đánh giá 1–2 sao không nhận thưởng, được sửa hoặc đánh giá lại trong <?= e($editDays) ?> ngày kể từ lần gửi đầu. Gửi đánh giá?
          <?php else: ?>
            Đánh giá từ 3 sao sẽ hiện ngay và không sửa, xoá được nữa. Đánh giá 1–2 sao được sửa hoặc đánh giá lại đến <?= e($when($panel['deadline'])) ?> (<?= e($editDays) ?> ngày kể từ lần gửi đầu). Gửi đánh giá?
          <?php endif ?>
        </p>
        <form method="post" action="<?= e($action) ?>" class="review-panel__actions">
          <?= csrf_field() ?>
          <button type="submit" name="step" value="confirm" class="btn btn--sm">Xác nhận gửi</button>
          <button type="submit" name="step" value="back" class="btn btn--soft btn--sm">Quay lại</button>
        </form>
      </div>

    <?php elseif ($showForm && $stage === 'banned'): ?>
      <?php // Nhận xét vướng từ cấm: tô sáng đúng từ bị vướng, cho chọn "Sửa lại" / "Vẫn gửi" (D-30) ?>
      <div class="review-panel__ask" role="alertdialog" aria-labelledby="reviewBannedText">
        <p class="review-panel__stars" role="img" aria-label="<?= e($rating) ?> trên 5 sao"><?= e($starText($rating)) ?></p>
        <p class="review-panel__text"><?= BannedWords::highlight($comment, (array) $draft['banned']) ?></p>
        <p class="alert alert--err" id="reviewBannedText">
          Nhận xét có từ ngữ không phù hợp: <strong><?= e(implode(', ', (array) $draft['banned'])) ?></strong>.
          <?php if ($mode === 'edit'): ?>
            Sửa lại để đánh giá hiện ngay, hoặc vẫn lưu để tiệm xem lại trước khi hiện.
          <?php else: ?>
            Sửa lại để đánh giá hiện ngay và nhận thưởng, hoặc vẫn gửi để tiệm xem lại (chưa có thưởng đến khi tiệm cho hiện).
          <?php endif ?>
        </p>
        <form method="post" action="<?= e($action) ?>" class="review-panel__actions">
          <?= csrf_field() ?>
          <button type="submit" name="step" value="back" class="btn btn--sm">Sửa lại</button>
          <button type="submit" name="step" value="force" class="btn btn--soft btn--sm"><?= $mode === 'edit' ? 'Vẫn lưu' : 'Vẫn gửi' ?></button>
        </form>
      </div>

    <?php elseif ($showForm): ?>
      <?php if ($state === 'form'): ?>
        <?php if ($panel['items']): ?>
          <p class="review-panel__lead">Đánh giá của bạn sẽ hiện ở các món:
            <?php foreach ($panel['items'] as $i => $item): ?><?= $i > 0 ? ', ' : ' ' ?><strong><?= e($item['name']) ?></strong><?php endforeach ?>.
          </p>
        <?php else: ?>
          <p class="review-panel__lead">Các món của đơn hiện không còn bán nên đánh giá sẽ không hiện ở trang món, tiệm vẫn nhận được góp ý của bạn.</p>
        <?php endif ?>
        <ul class="review-panel__policy">
          <?php if ($policy['rewardable']): ?>
            <li>Chính sách thưởng: đánh giá từ 3 sao được cộng
              <strong><?= e(number_format($policy['points'], 0, ',', '.')) ?> điểm</strong> (dự kiến; <?= e($policy['rule']) ?>)<?php if ($policy['coupon'] !== null): ?>
              kèm mã giảm giá <strong><?= e($policy['coupon']) ?></strong><?php endif ?>.</li>
          <?php elseif ($panel['mode'] === 'resubmit'): ?>
            <li>Bạn đang đánh giá lại đơn này, hạn đến <strong><?= e($when($panel['deadline'])) ?></strong>.</li>
          <?php else: ?>
            <li>Đơn này đã được cộng điểm nên không có thêm thưởng đánh giá.</li>
          <?php endif ?>
          <li>Nhận xét chứa từ ngữ không phù hợp sẽ được tiệm xem lại trước khi hiện.</li>
          <?php if ($panel['mode'] === 'new'): ?><li>Hạn đánh giá: <?= e($when($panel['deadline'])) ?>.</li><?php endif ?>
        </ul>
      <?php endif ?>

      <form method="post" action="<?= e($action) ?>" class="review-panel__form" data-review-form>
        <?= csrf_field() ?>
        <input type="hidden" name="mode" value="<?= e($mode) ?>">
        <fieldset class="review-panel__rating">
          <legend class="label">Số sao</legend>
          <?php $starWords = [1 => 'Rất tệ', 2 => 'Tệ', 3 => 'Bình thường', 4 => 'Ngon', 5 => 'Tuyệt vời']; ?>
          <div class="star-pick" data-star-pick data-words="<?= e(json_encode($starWords, JSON_UNESCAPED_UNICODE)) ?>">
            <div class="star-pick__row" role="radiogroup" aria-label="Số sao">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <label class="star-pick__star<?= $rating >= $i ? ' is-on' : '' ?>" title="<?= $i ?> sao">
                  <input type="radio" name="rating" value="<?= $i ?>" required<?= $rating === $i ? ' checked' : '' ?> aria-label="<?= $i ?> sao – <?= e($starWords[$i]) ?>">
                  <?= icon('star-fill') ?>
                </label>
              <?php endfor ?>
            </div>
            <p class="star-pick__text" data-star-text aria-live="polite"><?= $rating >= 1 ? e($rating . ' sao · ' . $starWords[$rating]) : 'Chạm vào sao để chấm điểm' ?></p>
          </div>
          <p class="hint review-panel__low" data-low-star-note<?= $rating >= 1 && $rating <= 2 ? '' : ' hidden' ?>>Đánh giá 1–2 sao không nhận thưởng.</p>
          <noscript><p class="hint">Đánh giá 1–2 sao không nhận thưởng.</p></noscript>
        </fieldset>
        <div class="field">
          <label class="label" for="reviewComment">Nhận xét <span class="opt-label">(không bắt buộc)</span></label>
          <textarea class="textarea" id="reviewComment" name="comment" rows="3" maxlength="<?= e($panel['maxComment']) ?>"
                    placeholder="Món có ngon không, giao có đúng hẹn không..."><?= e($comment) ?></textarea>
          <p class="hint">Tối đa <?= e(number_format($panel['maxComment'], 0, ',', '.')) ?> ký tự.</p>
        </div>
        <div class="review-panel__actions">
          <button type="submit" class="btn btn--sm"><?= $mode === 'edit' ? 'Lưu' : 'Gửi đánh giá' ?></button>
          <?php if ($mode === 'edit'): ?><a class="btn btn--soft btn--sm" href="<?= e($order->url()) ?>?sua-danh-gia=0#danh-gia">Thôi</a><?php endif ?>
        </div>
      </form>
    <?php endif ?>
  <?php endif ?>
</section>
