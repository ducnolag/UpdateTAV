<?php
/**
 * Trang Liên hệ: form gửi tin nhắn (lưu vào bảng contacts), thông tin cửa hàng lấy từ cấu hình và bản đồ.
 *
 * @var array  $shop     shop_info()
 * @var array  $info     phone2, map, facebook, instagram, tiktok
 * @var string $honeypot tên ô bẫy chống spam
 */
use App\Core\View;

$error   = flash('contact_error');
$success = flash('contact_success');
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
    <?php if ($success): ?><div class="alert alert--ok" id="successMsg" role="status"><span><?= e($success) ?></span></div><?php endif ?>

    <form id="contactForm" method="post" action="/lien-he" class="stack-form">
      <?= csrf_field() ?>
      <div class="field-row field-row--2">
        <div class="field">
          <label class="label" for="contact-name">Họ và tên</label>
          <input class="input" type="text" id="contact-name" name="name" required minlength="2" maxlength="100" autocomplete="name" value="<?= e(old('name')) ?>">
        </div>
        <div class="field">
          <label class="label" for="contact-email">Email</label>
          <input class="input" type="email" id="contact-email" name="email" required maxlength="150" autocomplete="email" inputmode="email" value="<?= e(old('email')) ?>">
        </div>
      </div>
      <div class="field">
        <label class="label" for="contact-phone">Số điện thoại <span class="opt-label">(không bắt buộc)</span></label>
        <input class="input" type="tel" id="contact-phone" name="phone" pattern="0[0-9]{9}" maxlength="10" inputmode="tel" autocomplete="tel"
               aria-describedby="contactPhoneHint" value="<?= e(old('phone')) ?>">
        <p class="hint" id="contactPhoneHint">10 chữ số, bắt đầu bằng 0.</p>
      </div>
      <div class="field">
        <label class="label" for="contact-message">Nội dung</label>
        <textarea class="textarea" id="contact-message" name="message" rows="5" required minlength="10" maxlength="2000" aria-describedby="contactMessageHint"><?= e(old('message')) ?></textarea>
        <p class="hint" id="contactMessageHint">Ít nhất 10 ký tự. Hỏi về đơn hàng thì ghi kèm mã đơn.</p>
      </div>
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
        <?php if ($shop['phone'] !== '' || $info['phone2'] !== ''): ?>
          <li><span><?php if ($shop['phone'] !== ''): ?><a class="link" href="tel:<?= e(preg_replace('/[^+0-9]/', '', $shop['phone'])) ?>"><?= e($shop['phone']) ?></a><?php endif ?>
            <?php if ($info['phone2'] !== ''): ?><?= $shop['phone'] !== '' ? ' · ' : '' ?>Tổng đài <a class="link" href="tel:<?= e(preg_replace('/[^+0-9]/', '', $info['phone2'])) ?>"><?= e($phone2Label) ?></a><?php endif ?></span></li>
        <?php endif ?>
        <?php if ($shop['email'] !== ''): ?>
          <li><span><a class="link" href="mailto:<?= e($shop['email']) ?>"><?= e($shop['email']) ?></a></span></li>
        <?php endif ?>
        <?php if ($shop['address'] !== ''): ?>
          <li><span><?= e($shop['address']) ?></span></li>
        <?php endif ?>
        <li><span>Thứ Hai – Chủ nhật: <?= e($shop['open']) ?> – <?= e($shop['close']) ?><?= $shop['overnight'] ? ' (sáng hôm sau)' : '' ?></span></li>
      </ul>
      <?php
      $socials = array_filter([
          ['facebook', 'Facebook', $info['facebook']],
          ['instagram', 'Instagram', $info['instagram']],
          ['tiktok', 'TikTok', $info['tiktok']],
      ], static function (array $item): bool { return $item[2] !== ''; });
      ?>
      <?php if ($socials): ?>
        <div class="contact-socials">
          <?php foreach ($socials as [$ico, $label, $url]): ?>
            <a class="contact-social" href="<?= e($url) ?>" target="_blank" rel="noopener">
              <span class="contact-social__ico"><?= icon($ico, 'ico--sm') ?></span>
              <span><?= e($label) ?></span>
            </a>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>
    <?php if ($info['map'] !== ''): ?>
      <div class="map-frame">
        <iframe src="<?= e($info['map']) ?>" title="Bản đồ đường tới <?= e($shop['address']) ?>" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade" width="600" height="360"></iframe>
      </div>
    <?php endif ?>
    <?php if ($shop['address'] !== ''): ?>
      <a class="link-arrow" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($shop['address'])) ?>" target="_blank" rel="noopener">Mở đường đi trên Google Maps</a>
    <?php endif ?>
  </aside>
</div>
