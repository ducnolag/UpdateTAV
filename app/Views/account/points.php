<?php
/**
 * Điểm & ưu đãi của khách: số dư điểm, hạng thành viên và tiến độ lên hạng, mã đổi bằng điểm, ví mã, sổ điểm.
 * Giữ nguyên khi làm lại giao diện: id="points-balance", id="tier-progress" (thẻ <progress>),
 * id="redeem-list" (mỗi mã có data-coupon-id và form POST /tai-khoan/doi-diem/{id}), id="coupon-wallet", id="points-history".
 *
 * @var int $points
 * @var int $totalSpent
 * @var App\Models\MembershipTier|null $tier
 * @var App\Models\MembershipTier|null $nextTier
 * @var int $progress   0-100
 * @var int $toNext     số tiền còn thiếu để lên hạng kế tiếp
 * @var array[] $history  points, reason, created_at, order_code
 * @var int $historyTotal
 * @var int $page
 * @var int $pages
 * @var App\Models\Coupon[] $redeemable
 * @var array[] $wallet   id, redeemed_at, used_order_id, used_order_code, coupon, source (redeem | gift | review | refund), note, upgraded_at
 * @var array[] $pendingGifts  quà đang giữ chờ khách đánh giá lại (UC-4.8): id, kind, reason, code, description, order_code
 * @var array<int, int> $ownedCounts  id mã => số lần đã đổi
 * @var array<int, int|null> $remainingUses  id mã => số lượt còn đổi được (null: không giới hạn)
 * @var bool $hasActiveOrder  khách đã có đơn chưa huỷ (không đổi được mã chỉ khách mới)
 * @var string $now
 */
$success = flash('success');
$error   = flash('error');
$n       = function (int $v): string { return number_format($v, 0, ',', '.'); };
$date    = function (string $d): string { return date('d/m/Y', strtotime($d)); };
$rewardRule   = App\Services\Support\LoyaltyService::rewardRuleText();
$pendingGifts = $pendingGifts ?? [];
$sourceLabels = ['gift' => 'Quà từ tiệm', 'review' => 'Thưởng đánh giá', 'refund' => 'Tiệm hoàn tiền sự cố'];
$remainingUses  = $remainingUses ?? [];
$hasActiveOrder = $hasActiveOrder ?? false;
page_meta(['title' => 'Điểm và ưu đãi', 'css' => ['/css/account.css'], 'js' => ['/js/qt4.js'], 'noindex' => true]);
?>
<?php App\Core\View::partial('account/_head', ['heading' => 'Điểm và ưu đãi', 'active' => 'points', 'success' => $success, 'error' => $error]) ?>

<div class="wrap page-body">
  <div class="points-top">
    <section class="points-hero" aria-labelledby="pointsTitle">
      <h2 class="points-hero__label" id="pointsTitle">Điểm của bạn</h2>
      <p class="points-balance" id="points-balance"><strong class="num"><?= e($n($points)) ?></strong> điểm</p>
      <p class="points-hero__note">Điểm có từ thưởng đánh giá đơn đã mua (<?= e($rewardRule) ?>), từ đơn mua tại quầy có gắn tài khoản và từ điểm tiệm hoàn khi xử lý sự cố. Điểm không hết hạn. Dùng điểm đổi mã giảm giá bên dưới.</p>
    </section>

    <section class="card tier-card" aria-labelledby="tierTitle">
      <h2 class="card__title" id="tierTitle">Hạng thành viên</h2>
      <p class="tier-card__name"><?= e($tier !== null ? $tier->name : 'Chưa có hạng') ?>
        <?php if ($tier !== null && $tier->discountPercent > 0): ?><span class="badge">Giảm <?= e($tier->discountPercent) ?>% mỗi đơn</span><?php endif ?></p>
      <p class="muted small">Tổng chi tiêu <strong class="num"><?= e(money($totalSpent)) ?></strong></p>
      <?php if ($nextTier !== null): ?>
        <label class="sr-only" for="tier-progress">Tiến độ lên hạng <?= e($nextTier->name) ?></label>
        <progress id="tier-progress" class="tier-progress" max="100" value="<?= e($progress) ?>"><?= e($progress) ?>%</progress>
        <p class="small">Chi tiêu thêm <strong class="num"><?= e(money($toNext)) ?></strong> để lên <strong><?= e($nextTier->name) ?></strong>
          <?php if ($nextTier->discountPercent > 0): ?>(giảm <?= e($nextTier->discountPercent) ?>% mỗi đơn)<?php endif ?>.</p>
      <?php else: ?>
        <p class="small">Bạn đang ở hạng cao nhất của tiệm.</p>
      <?php endif ?>
    </section>
  </div>

  <section class="account-section" id="redeem-list" aria-labelledby="redeemTitle">
    <h2 class="h3" id="redeemTitle">Đổi điểm lấy mã giảm giá</h2>
    <?php if (!$redeemable): ?>
      <p class="muted">Hiện tiệm chưa có mã nào đổi bằng điểm. Bạn quay lại sau nhé.</p>
    <?php else: ?>
      <ul class="coupon-list">
        <?php foreach ($redeemable as $coupon): ?>
          <?php
          $limitReached = ($ownedCounts[$coupon->id] ?? 0) >= $coupon->perUserLimit;
          $left         = $remainingUses[$coupon->id] ?? null;      // null: không giới hạn tổng lượt
          $soldOut      = $left !== null && $left <= 0;
          $notNewbie    = $coupon->newCustomerOnly && $hasActiveOrder;
          $shortPoints  = $points < (int) $coupon->pointsCost;
          [$stubSmall, $stubBig] = coupon_stub($coupon->valueLabel());
          ?>
          <li class="ticket coupon-item" data-coupon-id="<?= e($coupon->id) ?>">
            <div class="ticket__value"><small><?= e($stubSmall) ?></small><?= e($stubBig) ?></div>
            <div class="ticket__body">
              <p class="ticket__title"><?= e($coupon->valueLabel()) ?></p>
              <p class="ticket__cond">Mã: <strong><?= e($coupon->code) ?></strong> · Đã đổi <?= e($ownedCounts[$coupon->id] ?? 0) ?>/<?= e($coupon->perUserLimit) ?> lần<?php if ($left !== null): ?> · Còn <?= e($n($left)) ?> lượt<?php endif ?></p>
              <?php if ($coupon->description !== ''): ?><p class="ticket__cond"><?= e($coupon->description) ?></p><?php endif ?>
              <p class="ticket__cond"><?= $coupon->minOrder > 0 ? 'Đơn từ ' . e(money($coupon->minOrder)) . ' tiền hàng hợp lệ · ' : '' ?>Hạn dùng đến <?= e(date('H:i d/m/Y', strtotime($coupon->endsAt))) ?></p>
              <?php if ($coupon->newCustomerOnly): ?><p class="ticket__cond">Chỉ áp dụng cho khách chưa từng có đơn chưa huỷ.</p><?php endif ?>
              <?php if ($coupon->minOrder > 0): ?><p class="ticket__cond">Tiền hàng hợp lệ không gồm món giá flash, sau khuyến mãi tự động và ưu đãi hạng; không tính phí giao hàng.</p><?php endif ?>
              <?php // UC-4.3 bước 4-5: hỏi xác nhận trước khi trừ điểm (hộp hỏi có nút "Xác nhận" / "Huỷ", public/js/qt4.js) ?>
              <form method="post" action="/tai-khoan/doi-diem/<?= e($coupon->id) ?>" class="coupon-item__action"
                    data-ask="Đổi <?= e($n((int) $coupon->pointsCost)) ?> điểm lấy mã <?= e($coupon->code) ?>? Điểm đã đổi không hoàn lại. Sau khi đổi còn <?= e($n(max(0, $points - (int) $coupon->pointsCost))) ?> điểm."
                    data-ask-ok="Xác nhận" data-ask-cancel="Huỷ">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--sm"<?= $shortPoints || $limitReached || $soldOut || $notNewbie ? ' disabled' : '' ?>>
                  Đổi <?= e($n((int) $coupon->pointsCost)) ?> điểm
                </button>
                <noscript><small class="hint">Điểm đã đổi không hoàn lại.</small></noscript>
                <?php if ($soldOut): ?>
                  <small class="hint">Mã đã hết lượt: các lượt đã được dùng hoặc đang nằm trong ví khách khác</small>
                <?php elseif ($notNewbie): ?>
                  <small class="hint">Chỉ dành cho khách chưa có đơn; tài khoản của bạn đã có đơn (không tính đơn đã huỷ)</small>
                <?php elseif ($limitReached): ?>
                  <small class="hint">Đã đổi <?= e($ownedCounts[$coupon->id] ?? 0) ?>/<?= e($coupon->perUserLimit) ?> lần cho phép</small>
                <?php elseif ($shortPoints): ?>
                  <small class="hint">Còn thiếu <?= e($n((int) $coupon->pointsCost - $points)) ?> điểm</small>
                <?php endif ?>
              </form>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>

  <section class="account-section" id="coupon-wallet" aria-labelledby="walletTitle">
    <h2 class="h3" id="walletTitle">Ví mã của tôi</h2>
    <?php foreach ($pendingGifts as $gift): ?>
      <?php // Quà nhân viên dành sẵn khi khách đồng ý đánh giá lại (UC-4.8): chỉ vào ví khi bản đánh giá mới từ 3 sao ?>
      <p class="alert gift-pending" data-gift-id="<?= e($gift['id']) ?>">
        <span class="badge badge--soft">Chờ đánh giá lại</span>
        <?php
        $giftUp    = $gift['kind'] === 'upgrade';
        $giftMax   = $giftUp ? $gift['new_max_discount'] : $gift['max_discount'];
        $giftLevel = $gift['type'] === null ? '' : App\Services\Support\CouponGiftService::levelText(
            $gift['type'], (int) ($giftUp ? $gift['new_value'] : $gift['value']), $giftMax === null ? null : (int) $giftMax
        );
        ?>
        Tiệm dành cho bạn <?= $giftUp ? 'phần nâng cấp mã ' . e((string) $gift['code']) : 'mã giảm giá' ?>
        <?php if ($giftLevel !== ''): ?><strong>(<?= e($giftLevel) ?>)</strong><?php endif ?>
        <?php if (!empty($gift['order_code'])): ?>
          khi bạn đánh giá lại đơn <a class="link" href="/don-hang/<?= e(rawurlencode((string) $gift['order_code'])) ?>#danh-gia"><?= e($gift['order_code']) ?></a> từ 3 sao.
        <?php endif ?>
      </p>
    <?php endforeach ?>
    <?php if (!$wallet): ?>
      <p class="muted">Ví của bạn chưa có mã nào.</p>
    <?php else: ?>
      <ul class="coupon-list">
        <?php foreach ($wallet as $entry): ?>
          <?php
          $coupon  = $entry['coupon'];
          $used    = $entry['used_order_id'] !== null;
          $expired = !$used && $coupon->endsAt < $now;
          // Mã trong ví chưa dùng nhưng tiệm đã tắt hoặc mã đã hết lượt chung: không cho chép, nói rõ lý do
          $walletState = $used || $expired ? null : $coupon->state($now);
          $paused      = $walletState === 'off';
          $exhausted   = $walletState === 'exhausted';
          [$stubSmall, $stubBig] = coupon_stub($coupon->valueLabel());
          ?>
          <li class="ticket coupon-item<?= $used || $expired ? ' is-used' : '' ?>" data-wallet-id="<?= e($entry['id']) ?>">
            <div class="ticket__value"><small><?= e($stubSmall) ?></small><?= e($stubBig) ?></div>
            <div class="ticket__body">
              <p class="ticket__title"><?= e($coupon->valueLabel()) ?><?= $coupon->minOrder > 0 ? ' · đơn từ ' . e(money($coupon->minOrder)) : '' ?>
                <?php if (isset($sourceLabels[$entry['source'] ?? ''])): ?><span class="badge badge--soft"><?= e($sourceLabels[$entry['source']]) ?></span><?php endif ?>
                <?php if (!empty($entry['upgraded_at'])): ?><span class="badge badge--ok">Đã nâng cấp</span><?php endif ?></p>
              <?php if (!empty($entry['note'])): ?><p class="ticket__cond"><?= e($entry['note']) ?></p><?php endif ?>
              <div class="ticket__code">
                <code class="coupon-code"><?= e($coupon->code) ?></code>
                <?php if ($paused): ?>
                  <span class="badge badge--soft">Mã tạm ngưng</span>
                <?php elseif ($exhausted): ?>
                  <span class="badge badge--soft">Mã đã hết lượt</span>
                <?php elseif ($expired): ?>
                  <span class="badge badge--soft">Đã hết hạn</span>
                <?php elseif (!$used): ?><button type="button" class="btn btn--soft btn--sm" data-copy="<?= e($coupon->code) ?>">Chép mã</button><?php endif ?>
              </div>
              <p class="ticket__cond">
                <?php if ($used): ?>
                  Đã dùng cho đơn <a class="link" href="/don-hang/<?= e(rawurlencode((string) $entry['used_order_code'])) ?>"><?= e($entry['used_order_code']) ?></a>
                <?php elseif ($expired): ?>
                  Đã hết hạn ngày <?= e($date($coupon->endsAt)) ?>
                <?php elseif ($paused): ?>
                  Tiệm đang tạm ngưng mã này nên chưa dùng được. Mã vẫn nằm trong ví và dùng lại được khi tiệm bật lại (hạn đến <?= e(date('H:i d/m/Y', strtotime($coupon->endsAt))) ?>).
                <?php elseif ($exhausted): ?>
                  Mã đã hết lượt sử dụng chung của tiệm nên hiện không dùng được.
                <?php else: ?>
                  Dùng đến <?= e(date('H:i d/m/Y', strtotime($coupon->endsAt))) ?> · nhập mã ở trang thanh toán
                <?php endif ?>
              </p>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>

  <section class="account-section card" id="points-history" aria-labelledby="historyTitle">
    <h2 class="card__title" id="historyTitle">Lịch sử điểm</h2>
    <?php if (!$history): ?>
      <p class="muted">Chưa có giao dịch điểm nào.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th scope="col">Thời gian</th><th scope="col">Nội dung</th><th scope="col" class="num-col">Điểm</th></tr></thead>
          <tbody>
            <?php foreach ($history as $row): ?>
              <?php $p = (int) $row['points']; ?>
              <tr>
                <td><?= e(date('H:i d/m/Y', strtotime($row['created_at']))) ?></td>
                <td><?= e($row['reason']) ?></td>
                <td class="num-col <?= $p < 0 ? 'is-minus' : 'is-plus' ?>"><?= $p > 0 ? '+' : '' ?><?= e($n($p)) ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Phân trang lịch sử điểm">
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?>
              <span aria-current="page"><?= $i ?></span>
            <?php else: ?>
              <a href="/tai-khoan/diem?trang=<?= $i ?>#points-history"><?= $i ?></a>
            <?php endif ?>
          <?php endfor ?>
        </nav>
      <?php endif ?>
    <?php endif ?>
  </section>
</div>
