<?php
/**
 * UC-1.6: thẻ Hồ sơ và Đổi mật khẩu cho mọi tài khoản; thẻ Thành viên (hạng, điểm) chỉ cho khách hàng.
 *
 * @var App\Models\User $user
 * @var bool            $isCustomer
 * @var string|null     $tierName       tên hạng thành viên của khách hàng
 * @var bool            $phoneRequired  false: tài khoản tạo từ Google chưa thêm số, được để trống (D-47)
 */
$success = flash('success');
$error   = flash('error');
page_meta(['title' => 'Tài khoản của tôi', 'css' => ['/css/account.css'], 'noindex' => true]);
?>
<?php App\Core\View::partial('account/_head', ['heading' => 'Tài khoản của tôi', 'active' => 'profile', 'success' => $success, 'error' => $error]) ?>

<div class="wrap page-body account-grid">
  <section class="card" aria-labelledby="profileTitle">
    <h2 class="card__title" id="profileTitle">Hồ sơ</h2>
    <form method="post" action="/tai-khoan/ho-so" class="stack-form">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label" for="accEmail">Email</label>
        <input class="input" id="accEmail" type="email" value="<?= e($user->email) ?>" disabled aria-describedby="accEmailHint">
        <p class="hint" id="accEmailHint">Email dùng để đăng nhập, không đổi được.</p>
      </div>
      <div class="field">
        <label class="label" for="accName">Họ và tên</label>
        <input class="input" id="accName" type="text" name="full_name" value="<?= e(old('full_name', $user->fullName)) ?>" required minlength="2" maxlength="100" autocomplete="name">
      </div>
      <div class="field">
        <label class="label" for="accPhone">Số điện thoại</label>
        <input class="input" id="accPhone" type="tel" name="phone" value="<?= e(old('phone', (string) $user->phone)) ?>" pattern="0[0-9]{9}" maxlength="10" inputmode="tel" autocomplete="tel"<?= $phoneRequired ? ' required' : '' ?> aria-describedby="accPhoneHint">
        <p class="hint" id="accPhoneHint">10 chữ số, bắt đầu bằng 0.<?= $phoneRequired ? '' : ' Bạn có thể thêm sau; đã thêm thì không để trống lại được.' ?></p>
      </div>
      <button type="submit" class="btn">Lưu</button>
    </form>
  </section>

  <section class="card" aria-labelledby="pwTitle">
    <h2 class="card__title" id="pwTitle"><?= $user->hasPassword() ? 'Đổi mật khẩu' : 'Tạo mật khẩu' ?></h2>
    <form method="post" action="/tai-khoan/mat-khau" class="stack-form">
      <?= csrf_field() ?>
      <?php if ($user->hasPassword()): ?>
        <div class="field">
          <label class="label" for="pwCurrent">Mật khẩu hiện tại</label>
          <input class="input" id="pwCurrent" type="password" name="current_password" required autocomplete="current-password">
        </div>
      <?php else: ?>
        <p class="callout"><span>Bạn đang đăng nhập bằng Google. Tạo thêm mật khẩu để đăng nhập bằng email.</span></p>
      <?php endif ?>
      <div class="field">
        <label class="label" for="pwNew">Mật khẩu mới</label>
        <input class="input" id="pwNew" type="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="pwNewHint">
        <p class="hint" id="pwNewHint">8–72 ký tự, có cả chữ và số.</p>
      </div>
      <div class="field">
        <label class="label" for="pwConfirm">Nhập lại mật khẩu mới</label>
        <input class="input" id="pwConfirm" type="password" name="new_password_confirm" required minlength="8" maxlength="72" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn--ghost"><?= $user->hasPassword() ? 'Đổi mật khẩu' : 'Tạo mật khẩu' ?></button>
    </form>
  </section>

  <?php if ($isCustomer): ?>
  <section class="card member-card" aria-labelledby="memberTitle">
    <h2 class="card__title" id="memberTitle">Thành viên</h2>
    <dl class="member-stats">
      <div class="member-stats__tier"><dt>Hạng thành viên</dt><dd><?= e($tierName ?? 'Chưa xếp hạng') ?></dd></div>
      <div><dt>Điểm tích luỹ</dt><dd class="num"><?= e(number_format($user->points, 0, ',', '.')) ?></dd></div>
      <div><dt>Tổng chi tiêu</dt><dd class="num"><?= e(money($user->totalSpent)) ?></dd></div>
    </dl>
    <div class="member-links">
      <a class="btn btn--ghost btn--block" href="/tai-khoan/don-hang">Đơn hàng của tôi</a>
      <a class="btn btn--ghost btn--block" href="/tai-khoan/diem">Đổi điểm lấy mã</a>
    </div>
  </section>

  <?php // UC-2.12: khách tắt / bật email báo đơn đổi trạng thái (thư huỷ đơn và biên nhận thanh toán vẫn gửi) ?>
  <?php $statusEmailOn = (new App\Services\Shared\MailQueue())->statusEmailEnabled($user->id); ?>
  <section class="card" aria-labelledby="notifyTitle">
    <h2 class="card__title" id="notifyTitle">Thông báo</h2>
    <form method="post" action="/tai-khoan/thong-bao" class="stack-form">
      <?= csrf_field() ?>
      <label class="check">
        <input type="checkbox" name="order_status_email" value="1"<?= $statusEmailOn ? ' checked' : '' ?>>
        <span>Nhận email khi đơn hàng đổi trạng thái</span>
      </label>
      <p class="hint">Tắt thì tiệm không gửi email khi đơn được xác nhận, đang giao, hoàn tất hoặc giao thất bại. Bạn vẫn nhận thư khi đơn bị huỷ và thư biên nhận thanh toán.</p>
      <button type="submit" class="btn btn--ghost">Lưu</button>
    </form>
  </section>
  <?php endif ?>

  <?php if ($user->isInternal()): ?>
  <?php // Tài khoản nội bộ: lối vào khu làm việc theo vai trò (người giao hàng: /giao-hang; còn lại: trang quản trị) ?>
  <section class="card" aria-labelledby="workTitle">
    <h2 class="card__title" id="workTitle">Khu làm việc</h2>
    <p class="hint">Vai trò: <strong><?= e($user->roleLabel()) ?></strong></p>
    <div class="member-links">
      <a class="btn btn--block" href="<?= e(App\Models\User::homePath($user->role)) ?>"><?= $user->role === App\Models\User::ROLE_SHIPPER ? 'Vào trang giao hàng' : 'Vào trang quản trị' ?></a>
    </div>
  </section>
  <?php endif ?>
</div>
