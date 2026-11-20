<?php
/**
 * Sổ địa chỉ: danh sách, thêm, sửa, xoá, đặt mặc định. Địa chỉ mặc định được chọn sẵn ở trang thanh toán.
 * Giữ nguyên khi làm lại giao diện: id="address-book" (mỗi địa chỉ có data-address-id, data-default="1|0"),
 * id="address-form" với các trường receiver_name / phone / address_line / zone_id / is_default.
 *
 * @var App\Models\Address[]      $addresses
 * @var App\Models\DeliveryZone[] $zones     khu vực tiệm đang giao
 * @var App\Models\Address|null   $editing   địa chỉ đang sửa (null: form thêm mới)
 * @var int                       $max       số địa chỉ tối đa
 */
$success = flash('success');
$error   = flash('error');
$isEdit  = $editing !== null;
// Sau một lần gửi lỗi: điền lại giá trị khách vừa nhập
$field = function (string $key, string $current) { return old('_submitted') === '1' ? old($key) : $current; };
$full  = count($addresses) >= $max;
?>
<link rel="stylesheet" href="/css/account.css">
<section class="account-page">
  <div class="account-wrap">
    <h1>Sổ địa chỉ</h1>
    <?php App\Core\View::partial('account/_nav', ['active' => 'addresses']) ?>

    <?php if ($success): ?><div class="account-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
    <?php if ($error): ?><div class="account-alert err" role="alert"><?= e($error) ?></div><?php endif ?>

    <div class="account-grid address-layout">
      <div class="account-card" id="address-book">
        <h2>Địa chỉ đã lưu (<?= e(count($addresses)) ?>/<?= e($max) ?>)</h2>
        <?php if (!$addresses): ?>
          <p class="account-note">Bạn chưa lưu địa chỉ nào. Thêm địa chỉ để đặt hàng nhanh hơn.</p>
        <?php else: ?>
          <ul class="address-book">
            <?php foreach ($addresses as $address): ?>
              <li class="address-entry<?= $address->isDefault ? ' is-default' : '' ?>" data-address-id="<?= e($address->id) ?>"
                  data-default="<?= $address->isDefault ? '1' : '0' ?>">
                <div class="address-entry__text">
                  <strong><?= e($address->receiverName) ?></strong> · <?= e($address->phone) ?>
                  <?php if ($address->isDefault): ?><em class="address-default-tag">Mặc định</em><?php endif ?>
                  <br><?= e($address->addressLine) ?>, <?= e($address->zoneName) ?>
                  <?php if (!$address->zoneActive): ?><br><small class="address-warn">Tiệm đã ngừng giao tới khu vực này</small><?php endif ?>
                </div>
                <div class="address-entry__actions">
                  <a href="/tai-khoan/dia-chi/<?= e($address->id) ?>/sua" class="account-link">Sửa</a>
                  <?php if (!$address->isDefault): ?>
                    <form method="post" action="/tai-khoan/dia-chi/<?= e($address->id) ?>/mac-dinh">
                      <?= csrf_field() ?>
                      <button type="submit" class="link-button">Đặt mặc định</button>
                    </form>
                  <?php endif ?>
                  <form method="post" action="/tai-khoan/dia-chi/<?= e($address->id) ?>/xoa" onsubmit="return confirm('Xoá địa chỉ này?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button danger">Xoá</button>
                  </form>
                </div>
              </li>
            <?php endforeach ?>
          </ul>
        <?php endif ?>
      </div>

      <div class="account-card">
        <h2><?= $isEdit ? 'Sửa địa chỉ' : 'Thêm địa chỉ' ?></h2>
        <?php if (!$isEdit && $full): ?>
          <p class="account-note">Sổ đã đủ <?= e($max) ?> địa chỉ. Hãy xoá bớt địa chỉ cũ để thêm địa chỉ mới.</p>
        <?php elseif (!$zones): ?>
          <p class="account-note">Tiệm đang tạm ngừng giao hàng nên chưa thêm được địa chỉ.</p>
        <?php else: ?>
          <form method="post" action="<?= $isEdit ? '/tai-khoan/dia-chi/' . e($editing->id) . '/sua' : '/tai-khoan/dia-chi' ?>" id="address-form">
            <?= csrf_field() ?>
            <label>Người nhận
              <input type="text" name="receiver_name" maxlength="100" required autocomplete="name"
                     value="<?= e($field('receiver_name', $isEdit ? $editing->receiverName : '')) ?>">
            </label>
            <label>Số điện thoại
              <input type="tel" name="phone" maxlength="10" pattern="0[0-9]{9}" required autocomplete="tel" title="10 chữ số, bắt đầu bằng 0"
                     value="<?= e($field('phone', $isEdit ? $editing->phone : '')) ?>">
            </label>
            <label>Khu vực giao hàng
              <?php $zoneValue = $field('zone_id', $isEdit ? (string) $editing->zoneId : ''); ?>
              <select name="zone_id" required>
                <option value="">-- Chọn khu vực --</option>
                <?php foreach ($zones as $zone): ?>
                  <option value="<?= e($zone->id) ?>"<?= $zoneValue === (string) $zone->id ? ' selected' : '' ?>><?= e($zone->name) ?></option>
                <?php endforeach ?>
              </select>
            </label>
            <label>Địa chỉ chi tiết
              <input type="text" name="address_line" maxlength="255" required autocomplete="street-address"
                     placeholder="Số nhà, ngõ, tên đường, toà nhà..."
                     value="<?= e($field('address_line', $isEdit ? $editing->addressLine : '')) ?>">
            </label>
            <?php if (!$isEdit || !$editing->isDefault): ?>
              <label class="check-label">
                <input type="checkbox" name="is_default" value="1"<?= old('is_default') !== '' ? ' checked' : '' ?>> Đặt làm địa chỉ mặc định
              </label>
            <?php endif ?>
            <button type="submit"><?= $isEdit ? 'Lưu địa chỉ' : 'Thêm địa chỉ' ?></button>
            <?php if ($isEdit): ?><a href="/tai-khoan/dia-chi" class="account-link">Huỷ</a><?php endif ?>
          </form>
        <?php endif ?>
      </div>
    </div>
  </div>
</section>
