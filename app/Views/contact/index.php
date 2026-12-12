<?php
/**
 * Trang Liên hệ: form gửi tin nhắn (lưu vào bảng contacts), thông tin cửa hàng lấy từ cấu hình và bản đồ.
 *
 * @var array  $shop     shop_info()
 * @var array  $info     phone2, map, facebook, instagram, tiktok
 * @var string $honeypot tên ô bẫy chống spam
 * @var array{min: int, max: int} $limits  độ dài nội dung (tham số cấu hình)
 * @var App\Models\User|null $account  tài khoản đang đăng nhập (điền sẵn họ tên, email, số điện thoại)
 */
use App\Core\View;

$error   = flash('contact_error');
$success = flash('contact_success');
$errors  = flash('contact_errors');
$errors  = is_array($errors) ? $errors : [];
$account = $account ?? null;
// Lỗi của từng ô (UC-4.4 bước 5): in ngay dưới ô đó
$fieldError = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<p class="field-error" id="contact-' . e($key) . '-error" role="alert">' . e($errors[$key]) . '</p>' : '';
};
$invalid = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' aria-invalid="true"' : '';
};
$phone2Label = preg_replace('/^(1[89]00)(\d+)$/', '$1-$2', $info['phone2']);
page_meta([
    'title'       => 'Liên hệ',
    'description' => 'Liên hệ Tiệm Ăn Vặt Ngon Nhất Thế Giới: hotline, email, địa chỉ ' . $shop['address'] . ', mở ' . $shop['open'] . ' – ' . $shop['close'] . '.',
    'css'         => ['/css/content.css'],
]);
?>
<div class="page-head">
  <div class="wrap">
    <?php View::partial('partials/breadcrumb', ['items' => [['name' => 'Liên hệ']]]) ?>
    <h1 class="h1">Liên hệ với tiệm</h1>
  </div>
</div>

<div class="wrap page-body contact-layout">
  <section class="card contact-form" id="lien-he-form" aria-labelledby="formTitle">
    <h2 class="card__title" id="formTitle">Gửi tin nhắn</h2>
    <?php if ($error): ?><div class="alert alert--err" role="alert"><span><?= e($error) ?></span></div><?php endif ?>
    <?php if ($errors): ?><div class="alert alert--err" role="alert"><span>Vui lòng kiểm tra lại các ô được đánh dấu bên dưới.</span></div><?php endif ?>
    <?php if ($success): ?><div class="alert alert--ok" id="successMsg" role="status"><span><?= e($success) ?></span></div><?php endif ?>

    <?php $cs = App\Services\Support\ContactService::class; ?>
    <ul class="contact-rules" aria-label="Quy định gửi tin">
      <li>Mỗi tin tiệm đều đọc và trả lời qua email trong giờ mở cửa, bạn <strong>không cần gửi lại</strong> cùng một nội dung.</li>
      <li>Để tránh tin rác: tối đa <strong><?= e($cs::rateMax()) ?> tin mỗi <?= e((int) ($cs::rateWindow() / 60)) ?> phút</strong> trên một máy
        và <strong><?= e($cs::dailyMaxPerEmail()) ?> tin mỗi email trong 24 giờ</strong>; nội dung trùng với tin đã gửi
        <?= $cs::maxLinks() === 0 ? 'hoặc có chứa liên kết' : 'hoặc có quá ' . e($cs::maxLinks()) . ' liên kết' ?> sẽ không được nhận.</li>
      <li>Cần gấp, gọi <a href="tel:<?= e(preg_replace('/\D+/', '', $shop['phone'])) ?>"><?= e($shop['phone']) ?></a>.</li>
    </ul>
    <form id="contactForm" method="post" action="/lien-he" class="stack-form" novalidate>
      <?= csrf_field() ?>
      <div class="field-row field-row--2">
        <div class="field">
          <label class="label" for="contact-name">Họ và tên</label>
          <input class="input" type="text" id="contact-name" name="name" required minlength="2" maxlength="100" autocomplete="name"
                 value="<?= e(old('name', $account !== null ? (string) $account->fullName : '')) ?>"<?= $invalid('name') ?>>
          <?= $fieldError('name') ?>
        </div>
        <div class="field">
          <label class="label" for="contact-email">Email</label>
          <input class="input" type="email" id="contact-email" name="email" required maxlength="150" autocomplete="email" inputmode="email"
                 value="<?= e(old('email', $account !== null ? (string) $account->email : '')) ?>"<?= $invalid('email') ?>>
          <?= $fieldError('email') ?>
        </div>
      </div>
      <div class="field-row field-row--2">
        <div class="field">
          <label class="label" for="contact-phone">Số điện thoại <span class="opt-label">(không bắt buộc)</span></label>
          <input class="input" type="tel" id="contact-phone" name="phone" pattern="0[0-9]{9}" maxlength="10" inputmode="tel" autocomplete="tel"
                 aria-describedby="contactPhoneHint" value="<?= e(old('phone', $account !== null ? (string) ($account->phone ?? '') : '')) ?>"<?= $invalid('phone') ?>>
          <p class="hint" id="contactPhoneHint">10 chữ số, bắt đầu bằng 0.</p>
          <?= $fieldError('phone') ?>
        </div>
        <div class="field">
          <label class="label" for="contact-order">Mã đơn liên quan <span class="opt-label">(không bắt buộc)</span></label>
          <input class="input" type="text" id="contact-order" name="order_code" maxlength="20" autocomplete="off" autocapitalize="characters"
                 aria-describedby="contactOrderHint" value="<?= e(old('order_code')) ?>"<?= $invalid('order_code') ?>>
          <p class="hint" id="contactOrderHint">Hỏi về đơn hàng thì ghi mã đơn để tiệm tra nhanh hơn.</p>
          <?= $fieldError('order_code') ?>
        </div>
      </div>
      <div class="field">
        <label class="label" for="contact-message">Nội dung</label>
        <textarea class="textarea" id="contact-message" name="message" rows="5" required minlength="<?= e($limits['min']) ?>" maxlength="<?= e($limits['max']) ?>"
                  aria-describedby="contactMessageHint"<?= $invalid('message') ?>><?= e(old('message')) ?></textarea>
        <p class="hint" id="contactMessageHint">Từ <?= e($limits['min']) ?> đến <?= e(number_format($limits['max'], 0, ',', '.')) ?> ký tự.</p>
        <?= $fieldError('message') ?>
      </div>
      <?php View::partial('shared/captcha', ['key' => App\Services\Support\ContactService::CAPTCHA_KEY]) ?>
      <?= $fieldError('captcha') ?>
      <!-- Ô bẫy chống spam: người dùng thật không nhìn thấy nên để trống -->
      <div class="hp-field" aria-hidden="true">
        <label for="contact-<?= e($honeypot) ?>">Không điền ô này</label>
        <input type="text" id="contact-<?= e($honeypot) ?>" name="<?= e($honeypot) ?>" tabindex="-1" autocomplete="off" value="">
      </div>
      <button type="submit" class="btn btn--lg">Gửi tin nhắn</button>
    </form>
  </section>

  <aside class="contact-info" aria-labelledby="infoTitle">
    <div class="card">
      <h2 class="card__title" id="infoTitle">Thông tin tiệm</h2>
      <ul class="info-list">
        <?php if ($shop['phone'] !== ''): ?>
          <li><span><a class="link" href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a>
            <?php if ($info['phone2'] !== ''): ?> · tổng đài <a class="link" href="tel:<?= e($info['phone2']) ?>"><?= e($phone2Label) ?></a><?php endif ?></span></li>
        <?php endif ?>
        <?php if ($shop['email'] !== ''): ?>
          <li><span><a class="link" href="mailto:<?= e($shop['email']) ?>"><?= e($shop['email']) ?></a></span></li>
        <?php endif ?>
        <?php if ($shop['address'] !== ''): ?>
          <li><span><?= e($shop['address']) ?></span></li>
        <?php endif ?>
        <li><span>Thứ Hai – Chủ nhật: <?= e($shop['open']) ?> – <?= e($shop['close']) ?><?= $shop['overnight'] ? ' (sáng hôm sau)' : '' ?></span></li>
      </ul>
      <?php if ($info['facebook'] !== '' || $info['instagram'] !== '' || $info['tiktok'] !== ''): ?>
        <div class="contact-socials">
          <?php if ($info['facebook'] !== ''): ?><a class="btn btn--ghost btn--sm" href="<?= e($info['facebook']) ?>" target="_blank" rel="noopener"><?= icon('facebook', 'ico--sm') ?> Facebook</a><?php endif ?>
          <?php if ($info['instagram'] !== ''): ?><a class="btn btn--ghost btn--sm" href="<?= e($info['instagram']) ?>" target="_blank" rel="noopener"><?= icon('instagram', 'ico--sm') ?> Instagram</a><?php endif ?>
          <?php if ($info['tiktok'] !== ''): ?><a class="btn btn--ghost btn--sm" href="<?= e($info['tiktok']) ?>" target="_blank" rel="noopener"><?= icon('tiktok', 'ico--sm') ?> TikTok</a><?php endif ?>
        </div>
      <?php endif ?>
    </div>
    <?php if ($info['map'] !== ''): ?>
      <div class="map-frame">
        <iframe src="<?= e($info['map']) ?>" title="Bản đồ đường tới <?= e($shop['address']) ?>" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade" width="600" height="360"></iframe>
      </div>
    <?php endif ?>
  </aside>
</div>
