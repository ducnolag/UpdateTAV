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
page_meta(['title' => 'Sổ địa chỉ', 'css' => ['/css/account.css'], 'noindex' => true]);
?>
<?php App\Core\View::partial('account/_head', ['heading' => 'Sổ địa chỉ', 'active' => 'addresses', 'success' => $success, 'error' => $error]) ?>

<div class="wrap page-body address-layout">
  <section class="card" id="address-book" aria-labelledby="bookTitle">
    <h2 class="card__title" id="bookTitle">Địa chỉ đã lưu <span class="muted small">(<?= e(count($addresses)) ?>/<?= e($max) ?>)</span></h2>
    <?php if (!$addresses): ?>
      <div class="empty empty--compact">
        <?= icon('map-pin') ?>
        <p>Bạn chưa lưu địa chỉ nào. Thêm một địa chỉ để lần sau đặt nhanh hơn.</p>
      </div>
    <?php else: ?>
      <ul class="address-book">
        <?php foreach ($addresses as $address): ?>
          <li class="address-entry<?= $address->isDefault ? ' is-default' : '' ?>" data-address-id="<?= e($address->id) ?>"
              data-default="<?= $address->isDefault ? '1' : '0' ?>">
            <div class="address-entry__text">
              <p><strong><?= e($address->receiverName) ?></strong> · <?= e($address->phone) ?>
                <?php if ($address->isDefault): ?><span class="badge badge--soft">Mặc định</span><?php endif ?></p>
              <p class="muted"><?= e($address->addressLine) ?>, <?= e($address->zoneName) ?></p>
              <?php if (!$address->zoneActive): ?><p class="field-error">Tiệm đã ngừng giao tới khu vực này</p><?php endif ?>
            </div>
            <div class="address-entry__actions">
              <a href="/tai-khoan/dia-chi/<?= e($address->id) ?>/sua" class="btn btn--ghost btn--sm">Sửa</a>
              <?php if (!$address->isDefault): ?>
                <form method="post" action="/tai-khoan/dia-chi/<?= e($address->id) ?>/mac-dinh">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn--ghost btn--sm">Đặt mặc định</button>
                </form>
              <?php endif ?>
              <form method="post" action="/tai-khoan/dia-chi/<?= e($address->id) ?>/xoa" data-confirm="Xoá địa chỉ này khỏi sổ?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger btn--sm" aria-label="Xoá địa chỉ <?= e($address->addressLine) ?>">Xoá</button>
              </form>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>

  <section class="card" aria-labelledby="addressFormTitle">
    <h2 class="card__title" id="addressFormTitle"><?= $isEdit ? 'Sửa địa chỉ' : 'Thêm địa chỉ' ?></h2>
    <?php if (!$isEdit && $full): ?>
      <p class="muted">Sổ đã đủ <?= e($max) ?> địa chỉ. Xoá bớt địa chỉ cũ để thêm địa chỉ mới.</p>
    <?php elseif (!$zones): ?>
      <p class="muted">Tiệm đang tạm ngừng giao hàng nên chưa thêm được địa chỉ.</p>
    <?php else: ?>
      <form method="post" action="<?= $isEdit ? '/tai-khoan/dia-chi/' . e($editing->id) . '/sua' : '/tai-khoan/dia-chi' ?>" id="address-form" class="stack-form">
        <?= csrf_field() ?>
        <div class="field">
          <label class="label" for="addrName">Người nhận</label>
          <input class="input" id="addrName" type="text" name="receiver_name" maxlength="100" required autocomplete="name"
                 value="<?= e($field('receiver_name', $isEdit ? $editing->receiverName : '')) ?>">
        </div>
        <div class="field">
          <label class="label" for="addrPhone">Số điện thoại</label>
          <input class="input" id="addrPhone" type="tel" name="phone" maxlength="10" pattern="0[0-9]{9}" required autocomplete="tel" inputmode="tel"
                 aria-describedby="addrPhoneHint" value="<?= e($field('phone', $isEdit ? $editing->phone : '')) ?>">
          <p class="hint" id="addrPhoneHint">10 chữ số, bắt đầu bằng 0.</p>
        </div>
        <div class="field">
          <label class="label" for="addrZone">Quận giao hàng</label>
          <?php $zoneValue = $field('zone_id', $isEdit ? (string) $editing->zoneId : ''); ?>
          <select class="select" id="addrZone" name="zone_id" required>
            <option value="">Chọn quận</option>
            <?php foreach ($zones as $zone): ?>
              <option value="<?= e($zone->id) ?>"<?= $zoneValue === (string) $zone->id ? ' selected' : '' ?>><?= e($zone->name) ?></option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="field">
          <label class="label" for="addrLine">Địa chỉ chi tiết</label>
          <input class="input" id="addrLine" type="text" name="address_line" maxlength="255" required autocomplete="street-address"
                 placeholder="Số nhà, ngõ, tên đường, toà nhà"
                 value="<?= e($field('address_line', $isEdit ? $editing->addressLine : '')) ?>">
        </div>
        <?php if (!$isEdit || !$editing->isDefault): ?>
          <label class="check">
            <input type="checkbox" name="is_default" value="1"<?= old('is_default') !== '' ? ' checked' : '' ?>>
            <span>Đặt làm địa chỉ mặc định</span>
          </label>
        <?php endif ?>
        <div class="form-actions">
          <button type="submit" class="btn"><?= $isEdit ? 'Lưu địa chỉ' : 'Thêm địa chỉ' ?></button>
          <?php if ($isEdit): ?><a href="/tai-khoan/dia-chi" class="btn btn--ghost">Huỷ</a><?php endif ?>
        </div>
      </form>
    <?php endif ?>
  </section>
</div>
