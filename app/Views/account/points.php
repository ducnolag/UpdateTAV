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
 * @var array[] $wallet   id, redeemed_at, used_order_id, used_order_code, coupon
 * @var array<int, int> $ownedCounts  id mã => số lần đã đổi
 * @var string $now
 */
$success = flash('success');
$error   = flash('error');
$n       = function (int $v): string { return number_format($v, 0, ',', '.'); };
$date    = function (string $d): string { return date('d/m/Y', strtotime($d)); };
?>
<link rel="stylesheet" href="/css/account.css">
<section class="account-page">
  <div class="account-wrap">
    <h1>Điểm &amp; ưu đãi</h1>
    <?php App\Core\View::partial('account/_nav', ['active' => 'points']) ?>

    <?php if ($success): ?><div class="account-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
    <?php if ($error): ?><div class="account-alert err" role="alert"><?= e($error) ?></div><?php endif ?>

    <div class="account-grid">
      <div class="account-card points-card">
        <h2>Điểm của bạn</h2>
        <p class="points-balance" id="points-balance"><strong><?= e($n($points)) ?></strong> điểm</p>
        <p class="account-note">Mỗi đơn hoàn tất được cộng điểm theo số tiền đã trả. Dùng điểm để đổi mã giảm giá bên dưới.</p>
      </div>

      <div class="account-card tier-card">
        <h2>Hạng thành viên</h2>
        <p>Hạng hiện tại: <strong><?= e($tier !== null ? $tier->name : 'Chưa có hạng') ?></strong>
          <?php if ($tier !== null && $tier->discountPercent > 0): ?>(giảm <?= e($tier->discountPercent) ?>% mỗi đơn)<?php endif ?></p>
        <p>Tổng chi tiêu: <strong><?= e(money($totalSpent)) ?></strong></p>
        <?php if ($nextTier !== null): ?>
          <progress id="tier-progress" class="tier-progress" max="100" value="<?= e($progress) ?>"><?= e($progress) ?>%</progress>
          <p class="account-note">Chi tiêu thêm <strong><?= e(money($toNext)) ?></strong> để lên hạng <strong><?= e($nextTier->name) ?></strong>
            <?php if ($nextTier->discountPercent > 0): ?>(giảm <?= e($nextTier->discountPercent) ?>% mỗi đơn)<?php endif ?>.</p>
        <?php else: ?>
          <p class="account-note">Bạn đang ở hạng cao nhất của tiệm.</p>
        <?php endif ?>
      </div>
    </div>

    <div class="account-card account-section" id="redeem-list">
      <h2>Đổi điểm lấy mã giảm giá</h2>
      <?php if (!$redeemable): ?>
        <p class="account-note">Hiện tiệm chưa có mã nào đổi bằng điểm. Bạn quay lại sau nhé!</p>
      <?php else: ?>
        <ul class="coupon-list">
          <?php foreach ($redeemable as $coupon): ?>
            <?php $limitReached = ($ownedCounts[$coupon->id] ?? 0) >= $coupon->perUserLimit; ?>
            <li class="coupon-item" data-coupon-id="<?= e($coupon->id) ?>">
              <div class="coupon-item__info">
                <strong><?= e($coupon->valueLabel()) ?></strong>
                <?php if ($coupon->description !== ''): ?><span><?= e($coupon->description) ?></span><?php endif ?>
                <small>
                  <?= $coupon->minOrder > 0 ? 'Đơn từ ' . e(money($coupon->minOrder)) . ' · ' : '' ?>Hạn dùng đến <?= e($date($coupon->endsAt)) ?>
                </small>
              </div>
              <form method="post" action="/tai-khoan/doi-diem/<?= e($coupon->id) ?>" class="coupon-item__action">
                <?= csrf_field() ?>
                <button type="submit"<?= $points < (int) $coupon->pointsCost || $limitReached ? ' disabled' : '' ?>>
                  Đổi <?= e($n((int) $coupon->pointsCost)) ?> điểm
                </button>
                <?php if ($limitReached): ?>
                  <small>Đã đổi đủ số lần cho phép</small>
                <?php elseif ($points < (int) $coupon->pointsCost): ?>
                  <small>Còn thiếu <?= e($n((int) $coupon->pointsCost - $points)) ?> điểm</small>
                <?php endif ?>
              </form>
            </li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>

    <div class="account-card account-section" id="coupon-wallet">
      <h2>Ví mã của tôi</h2>
      <?php if (!$wallet): ?>
        <p class="account-note">Bạn chưa đổi mã nào.</p>
      <?php else: ?>
        <ul class="coupon-list">
          <?php foreach ($wallet as $entry): ?>
            <?php
            $coupon  = $entry['coupon'];
            $used    = $entry['used_order_id'] !== null;
            $expired = !$used && $coupon->endsAt < $now;
            ?>
            <li class="coupon-item<?= $used || $expired ? ' is-used' : '' ?>" data-wallet-id="<?= e($entry['id']) ?>">
              <div class="coupon-item__info">
                <strong class="coupon-code"><?= e($coupon->code) ?></strong>
                <span><?= e($coupon->valueLabel()) ?><?= $coupon->minOrder > 0 ? ' · đơn từ ' . e(money($coupon->minOrder)) : '' ?></span>
                <small>
                  <?php if ($used): ?>
                    Đã dùng cho đơn <a href="/don-hang/<?= e(rawurlencode((string) $entry['used_order_code'])) ?>"><?= e($entry['used_order_code']) ?></a>
                  <?php elseif ($expired): ?>
                    Đã hết hạn ngày <?= e($date($coupon->endsAt)) ?>
                  <?php else: ?>
                    Dùng đến <?= e(date('H:i d/m/Y', strtotime($coupon->endsAt))) ?> · nhập mã ở trang thanh toán
                  <?php endif ?>
                </small>
              </div>
            </li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>

    <div class="account-card account-section" id="points-history">
      <h2>Lịch sử điểm</h2>
      <?php if (!$history): ?>
        <p class="account-note">Chưa có giao dịch điểm nào.</p>
      <?php else: ?>
        <table class="points-table">
          <thead><tr><th>Thời gian</th><th>Nội dung</th><th class="num">Điểm</th></tr></thead>
          <tbody>
            <?php foreach ($history as $row): ?>
              <?php $p = (int) $row['points']; ?>
              <tr>
                <td><?= e(date('H:i d/m/Y', strtotime($row['created_at']))) ?></td>
                <td><?= e($row['reason']) ?></td>
                <td class="num <?= $p < 0 ? 'is-minus' : 'is-plus' ?>"><?= $p > 0 ? '+' : '' ?><?= e($n($p)) ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
        <?php if ($pages > 1): ?>
          <nav class="account-pages" aria-label="Phân trang lịch sử điểm">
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
    </div>
  </div>
</section>
