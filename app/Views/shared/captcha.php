<?php
/**
 * Ô captcha của một form (ảnh + ô nhập + "Đổi mã khác"). Đặt bên trong thẻ <form>.
 * Kiểm tra ở phía máy chủ: App\Services\Shared\Captcha::assertValid($key, $_POST['captcha'] ?? '').
 *
 * @var string      $key   khoá riêng của form: 'register', 'login', 'forgot', 'contact'...
 * @var string|null $name  tên ô nhập (mặc định 'captcha')
 * @var string|null $id    id ô nhập (mặc định 'captcha_<key>')
 */
use App\Services\Shared\Captcha;

$captchaName = $name ?? 'captcha';
$captchaId   = $id ?? 'captcha_' . $key;
$captchaSrc  = '/captcha/' . rawurlencode($key) . '?v=' . bin2hex(random_bytes(4));
$blockedFor  = Captcha::blockedSeconds($key);   // > 0: form đang bị khoá vì sai captcha nhiều lần (D-105); captcha.js khoá nút gửi và đếm ngược
?>
<div class="field captcha-field"<?= $blockedFor > 0 ? ' data-captcha-blocked="' . $blockedFor . '"' : '' ?>>
  <?php if ($blockedFor > 0): ?>
    <div class="alert alert--err" role="alert">Bạn đã nhập sai captcha <?= Captcha::MAX_FAILS ?> lần. Vui lòng thử lại sau <b data-captcha-countdown><?= (int) ceil($blockedFor / 60) ?> phút</b>.</div>
  <?php endif ?>
  <label class="label" for="<?= e($captchaId) ?>">Mã captcha</label>
  <div class="captcha-row" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:8px;">
    <img class="captcha-img" src="<?= e($captchaSrc) ?>" alt="Ảnh chứa mã captcha" width="<?= Captcha::WIDTH ?>" height="<?= Captcha::HEIGHT ?>"
         data-captcha-img="<?= e($key) ?>" style="border-radius:8px;max-width:100%;height:auto;">
    <a class="link small" href="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>" data-captcha-refresh="<?= e($key) ?>">Đổi mã khác</a>
  </div>
  <input class="input" id="<?= e($captchaId) ?>" type="text" name="<?= e($captchaName) ?>" required maxlength="10"
         autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" aria-describedby="<?= e($captchaId) ?>Hint">
  <p class="hint" id="<?= e($captchaId) ?>Hint">Nhập các ký tự trong ảnh, không phân biệt chữ hoa, chữ thường.</p>
</div>
<script src="<?= e(asset('/js/captcha.js')) ?>" defer></script>
