<?php
/**
 * Người đang đăng nhập mở trang Đăng ký / Đăng nhập / Quên mật khẩu (D-49): không hiện form, chỉ hiện câu báo
 * kèm email đang dùng, nút "Đăng xuất" (đăng xuất xong mở lại đúng trang đó, UC-1.7) và "Về trang chủ".
 *
 * @var string $title
 * @var string $message
 * @var string $email
 * @var string $back   'dang-ky' | 'dang-nhap' | 'quen-mat-khau'
 */
page_meta(['title' => $title]);
?>
<div class="auth-card">
  <h1 class="h2 auth-title"><?= e($title) ?></h1>
  <div class="alert" role="status"><span><?= e($message) ?></span></div>
  <p class="auth-note">Email đang dùng: <strong><?= e($email) ?></strong></p>
  <form class="stack-form auth-actions" method="post" action="/dang-xuat">
    <?= csrf_field() ?>
    <input type="hidden" name="ve" value="<?= e($back) ?>">
    <button class="btn btn--lg btn--block" type="submit">Đăng xuất</button>
    <a class="btn btn--ghost btn--lg btn--block" href="/">Về trang chủ</a>
  </form>
</div>
