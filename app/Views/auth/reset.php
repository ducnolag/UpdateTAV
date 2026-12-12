<?php
/**
 * UC-1.4 bước 5-6: màn nhập mã 6 số. Mã đúng mới sang màn đặt mật khẩu mới (auth/new_password).
 * Bên dưới là phần "Gửi lại mã": nút đếm ngược theo giới hạn gửi lại (D-105), hết giờ là bấm gửi lại được, không captcha (D-107).
 *
 * @var string $email
 * @var int    $ttlMinutes  thời hạn của mã (phút)
 * @var int    $resendWait  số giây còn phải chờ trước khi được gửi lại mã (0 = gửi được ngay)
 * @var bool   $hasError    đang có câu báo lỗi (mã sai / hết hạn) để tô đỏ ô nhập
 * @var array  $status      sent, send_max, send_left, wrong, wrong_max (PasswordResetService::status, D-108)
 */
use App\Core\View;
page_meta(['title' => 'Đặt lại mật khẩu']);
$resendWait = (int) ($resendWait ?? 0);
?>
<div class="auth-card">
  <h1 class="h2 auth-title">Nhập mã xác nhận</h1>
  <p class="auth-sub">Nhập mã 6 số đã gửi tới <strong><?= e($email) ?></strong>. Mã có hiệu lực trong <?= (int) $ttlMinutes ?> phút.</p>
  <form class="stack-form" method="post" action="/quen-mat-khau/xac-nhan">
    <?= csrf_field() ?>
    <div class="field">
      <label class="label" for="resetCode">Mã xác nhận</label>
      <input class="input code-input" id="resetCode" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
             required autofocus autocomplete="one-time-code" aria-describedby="resetCodeHint"<?= !empty($hasError) ? ' aria-invalid="true"' : '' ?>>
      <p class="hint" id="resetCodeHint">6 chữ số trong email. Nhập sai <?= (int) $status['wrong_max'] ?> lần thì mã bị huỷ và phải gửi lại.<?php if ($status['wrong'] > 0): ?>
        <strong class="text-danger">Đã sai <?= (int) $status['wrong'] ?> lần, còn <?= (int) ($status['wrong_max'] - $status['wrong']) ?> lần.</strong><?php endif ?></p>
    </div>
    <?php View::partial('auth/_messages') ?>
    <button class="btn btn--lg btn--block" type="submit">Xác nhận mã</button>
  </form>

  <p class="auth-divider"><span>chưa nhận được mã?</span></p>
  <div class="auth-resend" data-resend-wait="<?= $resendWait ?>">
    <button class="btn btn--ghost btn--block" type="button" disabled data-resend-timer hidden>Gửi lại mã sau <b>--</b></button>
    <form class="stack-form" method="post" action="/quen-mat-khau" data-resend-form>
      <?= csrf_field() ?>
      <input type="hidden" name="resend" value="1">
      <button class="btn btn--ghost btn--block" type="submit"<?= $status['send_left'] <= 0 ? ' disabled' : '' ?>>Gửi lại mã</button>
    </form>
    <p class="hint auth-quota">Đã gửi <?= (int) $status['sent'] ?>/<?= (int) $status['send_max'] ?> mã trong giờ này<?= $status['send_left'] > 0 ? ', còn gửi được ' . (int) $status['send_left'] . ' lần' : '; hết lượt, vui lòng chờ sang giờ sau' ?>.</p>
  </div>
  <p class="auth-switch"><a class="link" href="/dang-nhap">Quay lại đăng nhập</a></p>
</div>
