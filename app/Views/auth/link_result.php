<?php
/**
 * Trang kết quả của các bước qua thư: "đã gửi thư kích hoạt", "liên kết kích hoạt đã hết hạn", "email đã có tài khoản" (UC-1.1)
 * và "liên kết mở khoá đã hết hạn" (UC-1.2). Có thể kèm nút gửi lại thư.
 *
 * @var string      $title
 * @var string      $heading
 * @var string      $message
 * @var string|null $messageType   'ok' | 'err' (mặc định) | 'info'
 * @var string|null $email         email nhận thư (trang "đã gửi thư")
 * @var string|null $resendAction  địa chỉ POST của nút gửi lại; null: không có nút
 * @var string|null $resendLabel   nhãn nút gửi lại
 * @var string|null $token         mã của liên kết cũ, gửi kèm khi bấm gửi lại
 * @var string|null $loginEmail    email điền sẵn cho trang Đăng nhập
 * @var bool|null   $registerLink  hiện liên kết về trang Đăng ký
 */
use App\Core\View;
page_meta(['title' => $title]);
$alertClass = ['ok' => 'alert alert--ok', 'info' => 'alert'][$messageType ?? 'err'] ?? 'alert alert--err';
$loginHref  = '/dang-nhap';
?>
<div class="auth-card">
  <h1 class="h2 auth-title"><?= e($heading) ?></h1>
  <div class="<?= $alertClass ?>" role="status"><span><?= e($message) ?></span></div>
  <?php if (!empty($email)): ?>
    <p class="auth-note">Email nhận thư: <strong><?= e($email) ?></strong>. Chưa thấy thư thì xem cả mục Thư rác.</p>
  <?php endif ?>
  <?php if (!empty($resendAction)): ?>
    <form class="stack-form auth-actions" method="post" action="<?= e($resendAction) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
      <?php if (!empty($email)) View::partial('auth/_messages'); ?>
      <button class="btn btn--lg btn--block" type="submit"><?= e($resendLabel ?? 'Gửi lại thư') ?></button>
    </form>
  <?php endif ?>
  <p class="auth-switch">
    <?php if (!empty($registerLink)): ?><a class="link" href="/dang-ky">Đăng ký lại</a> · <?php endif ?>
    <a class="link" href="<?= e($loginHref) ?>">Đến trang đăng nhập</a>
  </p>
</div>
