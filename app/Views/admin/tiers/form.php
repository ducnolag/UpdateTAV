<?php
/**
 * @var App\Models\MembershipTier|null $tier  null: thêm mới
 * @var int  $customerCount  số tài khoản khách sẽ được xếp lại hạng khi lưu
 * @var bool $hasBase        đã có hạng nền mức 0đ chưa
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $tier !== null;
$action = $isEdit ? '/admin/hang-thanh-vien/' . $tier->id . '/sua' : '/admin/hang-thanh-vien/them';
$isBase = $isEdit && $tier->isBase();
// Chưa có hạng nền: hạng thêm mới phải là hạng nền (mức 0đ)
$needBase      = !$isEdit && !($hasBase ?? true);
$customerCount = $customerCount ?? 0;
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa hạng thành viên' : 'Thêm hạng thành viên' ?></h2>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/hang-thanh-vien"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card"
      data-confirm="Lưu sẽ xếp lại hạng cho toàn bộ <?= e(number_format($customerCount, 0, ',', '.')) ?> khách theo tổng chi tiêu và các mức hạng sau khi lưu."
      data-confirm-label="Lưu hạng">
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
                       <?= $isBase || $needBase ? 'readonly' : '' ?> value="<?= e($needBase ? '0' : $val('min_spent', $tier->minSpent ?? '')) ?>">
                <span class="field__hint">
                    <?php if ($isBase): ?>
                        Hạng nền luôn bắt đầu từ 0đ để khách mới đăng ký có hạng.
                    <?php elseif ($needBase): ?>
                        Chưa có hạng nền (mức 0đ) nên hạng này sẽ là hạng nền, mức chi tiêu tối thiểu cố định 0đ để mọi khách đều có hạng.
                    <?php else: ?>
                        Khách đã chi từ mức này trở lên sẽ đạt hạng. Không trùng mức của hạng khác.
                    <?php endif ?>
                </span>
            </div>
            <div class="field">
                <label for="discount_percent">Chiết khấu (0-100) <span class="req">*</span></label>
                <div class="input-group">
                    <input class="input input--num" type="number" id="discount_percent" name="discount_percent" min="0" max="100" step="1" required
                           value="<?= e($val('discount_percent', $tier->discountPercent ?? 0)) ?>">
                    <span class="input-group__addon">%</span>
                </div>
                <span class="field__hint">Áp dụng trên tiền hàng sau khuyến mãi tự động; không áp dụng cho dòng flash sale hoặc đơn tại quầy.</span>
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
        <p class="field__hint">Sau khi lưu, hệ thống xếp lại hạng của khách theo tổng chi tiêu và các mức hạng hiện có.</p>
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu hạng</button>
            <a class="btn" href="/admin/hang-thanh-vien">Huỷ</a>
        </div>
    </div>
</form>
