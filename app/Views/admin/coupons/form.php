<?php
/**
 * @var App\Models\Coupon|null $coupon  null: thêm mới
 * @var array<string, string>  $types
 * @var bool $isUsed        mã đã có người dùng hoặc đã nằm trong ví khách: khoá chữ mã
 * @var int  $walletCopies  số bản mã đang nằm trong ví khách, chưa dùng
 * @var array|null $schedule lịch lặp đang lưu (RecurringPromotionService::present())
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $coupon !== null;
$action = $isEdit ? '/admin/ma-giam-gia/' . $coupon->id . '/sua' : '/admin/ma-giam-gia/them';
$type   = $val('type', $coupon->type ?? 'percent');
// Mã mới mặc định chạy từ bây giờ trong 30 ngày để chủ tiệm chỉ cần chỉnh lại
$starts = $submitted ? old('starts_at') : $dt($coupon->startsAt ?? date('Y-m-d H:i:00'));
$ends   = $submitted ? old('ends_at') : $dt($coupon->endsAt ?? date('Y-m-d 23:59:00', strtotime('+30 days')));
// Giới hạn độ dài mã và số lượt là tham số vận hành (Quản trị > Cấu hình)
[$codeMin, $codeMax] = App\Services\Promotion\AdminCouponService::codeLengths();
$usageMax   = App\Services\System\Settings::int('coupon_usage_limit_max');
$perUserMax = App\Services\System\Settings::int('coupon_per_user_limit_max');
$isUsed       = $isUsed ?? false;
$walletCopies = $walletCopies ?? 0;
$num          = function (int $v): string { return number_format($v, 0, ',', '.'); };
$schedule     = $schedule ?? null;
$repeatNote   = 'Mỗi đợt mới: chữ mã giữ nguyên, tổng lượt đã dùng tính lại từ 0 và mỗi khách lại có đủ số lượt. Mã đổi bằng điểm không lặp được.';
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa mã giảm giá' : 'Thêm mã giảm giá' ?></h2>
        <?php if ($isEdit): ?>
            <p>Đã dùng <?= e($num($coupon->usedCount)) ?> / <?= $coupon->usageLimit === null ? 'không giới hạn' : e($num($coupon->usageLimit)) ?> lượt<?php if ($walletCopies > 0): ?>
                · <?= e($num($walletCopies)) ?> mã đang nằm trong ví khách, chưa dùng (mỗi mã sẽ lấy một lượt khi khách đặt đơn)<?php endif ?>.</p>
        <?php endif ?>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/ma-giam-gia"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card" id="couponForm"
      data-was-active="<?= $isEdit && $coupon->isActive ? '1' : '0' ?>"
      data-used="<?= $isEdit ? e($coupon->usedCount) : '0' ?>" data-wallet="<?= e($walletCopies) ?>">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="code">Mã <span class="req">*</span></label>
                <input class="input" type="text" id="code" name="code" maxlength="<?= e($codeMax) ?>" required pattern="[A-Za-z0-9]{<?= e($codeMin) ?>,<?= e($codeMax) ?>}"
                       style="text-transform:uppercase" autocapitalize="characters" autocomplete="off"
                       <?= $isUsed ? 'readonly aria-describedby="codeLocked"' : '' ?>
                       value="<?= e($isUsed ? $coupon->code : $val('code', $coupon->code ?? '')) ?>">
                <?php if ($isUsed): ?>
                    <span class="field__hint" id="codeLocked">Không đổi được chữ mã: mã đã có người dùng hoặc đã nằm trong ví khách, đơn cũ và ví khách đang giữ đúng chữ này. Muốn dùng chữ mã khác, hãy tạo mã mới và tắt mã này.</span>
                <?php else: ?>
                    <span class="field__hint"><?= e($codeMin) ?>-<?= e($codeMax) ?> ký tự, chỉ chữ A-Z và số. Ví dụ: CHAOBANMOI</span>
                <?php endif ?>
            </div>
            <div class="field">
                <label for="type">Loại mã <span class="req">*</span></label>
                <select class="select" id="type" name="type" data-toggle-group="coupon">
                    <?php foreach ($types as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $type === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="value" data-label-for="coupon"
                       data-label-percent="Phần trăm giảm (1-100)"
                       data-label-fixed="Số tiền giảm (đ)"
                       data-label-free-shipping="Phí giao hàng được miễn tối đa (đ)">Mức giảm</label>
                <input class="input input--num" type="number" id="value" name="value" min="1" step="1" required
                       value="<?= e($val('value', $coupon->value ?? '')) ?>">
            </div>
            <div class="field" data-toggle-for="coupon" data-toggle-values="percent">
                <label for="max_discount">Giảm tối đa (đ)</label>
                <input class="input input--num" type="number" id="max_discount" name="max_discount" min="1" step="1"
                       value="<?= e($val('max_discount', $coupon->maxDiscount ?? '')) ?>">
                <span class="field__hint">Để trống: không giới hạn.</span>
            </div>
            <div class="field">
                <label for="min_order">Giá trị đơn tối thiểu (đ)</label>
                <input class="input input--num" type="number" id="min_order" name="min_order" min="0" step="1"
                       value="<?= e($val('min_order', $coupon->minOrder ?? 0)) ?>">
                <span class="field__hint">So với tiền hàng giá thường sau khuyến mãi tự động và ưu đãi hạng; không tính món giá flash hay phí giao hàng.</span>
            </div>
            <div class="field">
                <label for="usage_limit">Tổng lượt dùng</label>
                <input class="input input--num" type="number" id="usage_limit" name="usage_limit" min="1" max="<?= e($usageMax) ?>" step="1"
                       value="<?= e($val('usage_limit', $coupon->usageLimit ?? '')) ?>">
                <span class="field__hint">Từ 1 đến <?= e(number_format($usageMax, 0, ',', '.')) ?>. Để trống: không giới hạn.<?php if ($isEdit): ?> Đã dùng <?= e($num($coupon->usedCount)) ?> lượt.<?php endif ?></span>
                <p class="alert alert--warn" id="couponUsageWarn" hidden></p>
            </div>
            <div class="field">
                <label for="per_user_limit">Số lượt mỗi khách <span class="req">*</span></label>
                <input class="input input--num" type="number" id="per_user_limit" name="per_user_limit" min="1" max="<?= e($perUserMax) ?>" step="1" required
                       value="<?= e($val('per_user_limit', $coupon->perUserLimit ?? 1)) ?>">
                <span class="field__hint">Từ 1 đến <?= e(number_format($perUserMax, 0, ',', '.')) ?>. Với mã đổi bằng điểm, đây cũng là số lần tối đa mỗi khách được đổi mã này.</span>
            </div>
            <div class="field">
                <label for="points_cost">Số điểm để đổi mã</label>
                <input class="input input--num" type="number" id="points_cost" name="points_cost" min="1" step="1"
                       value="<?= e($val('points_cost', $coupon->pointsCost ?? '')) ?>">
                <span class="field__hint">Để trống: mã công khai, ai cũng nhập được. Có giá trị: khách phải đổi bằng điểm tích luỹ.</span>
            </div>
            <div class="field">
                <label for="starts_at">Bắt đầu <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="starts_at" name="starts_at" required value="<?= e($starts) ?>">
            </div>
            <div class="field">
                <label for="ends_at">Kết thúc <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="ends_at" name="ends_at" required value="<?= e($ends) ?>">
            </div>
            <?php require BASE_PATH . '/app/Views/admin/partials/repeat_fields.php'; ?>
            <div class="field field--full">
                <label for="description">Mô tả</label>
                <input class="input" type="text" id="description" name="description" maxlength="255"
                       placeholder="Ví dụ: Giảm 10% cho đơn từ 100.000đ" value="<?= e($val('description', $coupon->description ?? '')) ?>">
            </div>
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="new_customer_only" value="1" <?= $chk('new_customer_only', $coupon->newCustomerOnly ?? false) ? 'checked' : '' ?>>
                    Chỉ dành cho khách chưa từng đặt hàng
                </label>
            </div>
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="is_active" value="1" <?= $chk('is_active', $coupon->isActive ?? true) ? 'checked' : '' ?>>
                    Bật mã này
                </label>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <p class="alert alert--info" id="couponPreview" aria-live="polite" hidden></p>
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu mã giảm giá</button>
            <a class="btn" href="/admin/ma-giam-gia">Huỷ</a>
        </div>
    </div>
</form>
<script src="/js/admin-promo.js" defer></script>
