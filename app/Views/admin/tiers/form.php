<?php
/** @var App\Models\MembershipTier|null $tier  null: thêm mới */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $tier !== null;
$action = $isEdit ? '/admin/hang-thanh-vien/' . $tier->id . '/sua' : '/admin/hang-thanh-vien/them';
$isBase = $isEdit && $tier->isBase();
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa hạng thành viên' : 'Thêm hạng thành viên' ?></h2>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/hang-thanh-vien"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="name">Tên hạng <span class="req">*</span></label>
                <input class="input" type="text" id="name" name="name" maxlength="50" required
                       placeholder="Ví dụ: Bạc, Vàng, Kim cương" value="<?= e($val('name', $tier->name ?? '')) ?>">
            </div>
            <div class="field">
                <label for="min_spent">Tổng chi tiêu tối thiểu (đ) <span class="req">*</span></label>
                <input class="input input--num" type="number" id="min_spent" name="min_spent" min="0" step="1" required
                       max="<?= e(App\Services\System\Settings::int('tier_min_spent_max')) ?>"
                       <?= $isBase ? 'readonly' : '' ?> value="<?= e($val('min_spent', $tier->minSpent ?? '')) ?>">
                <span class="field__hint">
                    <?= $isBase ? 'Hạng nền luôn bắt đầu từ 0đ để khách mới đăng ký có hạng.' : 'Khách đã chi từ mức này trở lên sẽ đạt hạng. Không trùng mức của hạng khác.' ?>
                </span>
            </div>
            <div class="field">
                <label for="discount_percent">Chiết khấu (0-100) <span class="req">*</span></label>
                <div class="input-group">
                    <input class="input input--num" type="number" id="discount_percent" name="discount_percent" min="0" max="100" step="1" required
                           value="<?= e($val('discount_percent', $tier->discountPercent ?? 0)) ?>">
                    <span class="input-group__addon">%</span>
                </div>
            </div>
            <div class="field">
                <label for="max_discount">Chiết khấu tối đa mỗi đơn (đ)</label>
                <input class="input input--num" type="number" id="max_discount" name="max_discount" min="1" step="1"
                       value="<?= e($val('max_discount', $tier->maxDiscount ?? '')) ?>">
                <span class="field__hint">Để trống: không giới hạn.</span>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu hạng</button>
            <a class="btn" href="/admin/hang-thanh-vien">Huỷ</a>
        </div>
    </div>
</form>
