<?php
/**
 * @var App\Models\Promotion|null $promotion  null: thêm mới
 * @var array<string, string>     $types
 * @var array<int, array{category: App\Models\Category, depth: int}> $tree
 * @var array|null $schedule lịch lặp đang lưu (RecurringPromotionService::present())
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit    = $promotion !== null;
$action    = $isEdit ? '/admin/khuyen-mai/' . $promotion->id . '/sua' : '/admin/khuyen-mai/them';
$type      = $val('type', $promotion->type ?? 'category_discount');
$targetId  = $val('target_category_id', $promotion->targetCategoryId ?? '');
$triggerId = $val('trigger_category_id', $promotion->triggerCategoryId ?? '');
$starts    = $submitted ? old('starts_at') : $dt($promotion->startsAt ?? date('Y-m-d 00:00:00'));
$ends      = $submitted ? old('ends_at') : $dt($promotion->endsAt ?? date('Y-m-d 23:59:00', strtotime('+7 days')));
$time      = function (?string $value): string { return $value === null ? '' : substr($value, 0, 5); };
$schedule   = $schedule ?? null;
$repeatNote = 'Khung giờ trong ngày (nếu có) vẫn áp trong từng đợt.';

$categoryOptions = function (string $selected) use ($tree): void {
    foreach ($tree as $node) {
        echo '<option value="' . e($node['category']->id) . '"' . ($selected === (string) $node['category']->id ? ' selected' : '') . '>'
            . e(str_repeat('— ', $node['depth']) . $node['category']->name) . '</option>';
    }
};
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa khuyến mãi' : 'Thêm khuyến mãi' ?></h2>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/khuyen-mai"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card" id="promotionForm"
      data-was-active="<?= $isEdit && $promotion->isActive ? '1' : '0' ?>">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field field--full">
                <label for="name">Tên chương trình <span class="req">*</span></label>
                <input class="input" type="text" id="name" name="name" maxlength="150" required
                       placeholder="Ví dụ: Giờ vàng đồ uống giảm 20%" value="<?= e($val('name', $promotion->name ?? '')) ?>">
            </div>
            <div class="field">
                <label for="type">Loại chương trình <span class="req">*</span></label>
                <select class="select" id="type" name="type" data-toggle-group="promotion">
                    <?php foreach ($types as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $type === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="discount_percent">Phần trăm giảm (1-100) <span class="req">*</span></label>
                <div class="input-group">
                    <input class="input input--num" type="number" id="discount_percent" name="discount_percent" min="1" max="100" step="1" required
                           value="<?= e($val('discount_percent', $promotion->discountPercent ?? '')) ?>">
                    <span class="input-group__addon">%</span>
                </div>
            </div>
            <div class="field">
                <label for="target_category_id">Danh mục được giảm <span class="req">*</span></label>
                <select class="select" id="target_category_id" name="target_category_id" required>
                    <option value="">— Chọn danh mục —</option>
                    <?php $categoryOptions($targetId) ?>
                </select>
                <span class="field__hint">Danh mục cha áp dụng cho cả các danh mục con trực tiếp. Mỗi món chỉ nhận chương trình có mức giảm cao nhất.</span>
            </div>
            <div class="field" data-toggle-for="promotion" data-toggle-values="buy_x_discount_y">
                <label for="trigger_category_id">Danh mục phải mua kèm <span class="req">*</span></label>
                <select class="select" id="trigger_category_id" name="trigger_category_id">
                    <option value="">— Chọn danh mục —</option>
                    <?php $categoryOptions($triggerId) ?>
                </select>
                <span class="field__hint">Chỉ cần một món thuộc danh mục này trong giỏ để các món thuộc "danh mục được giảm" được giảm.
                    Ví dụ: X = Nước uống, Y = Mì cay, giảm 20%: giỏ có 1 ly trà đào và 2 tô mì cay thì cả 2 tô mì cay được giảm 20%, ly trà đào giữ giá.</span>
            </div>
            <div class="field">
                <label for="starts_at">Ngày bắt đầu <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="starts_at" name="starts_at" required value="<?= e($starts) ?>">
            </div>
            <div class="field">
                <label for="ends_at">Ngày kết thúc <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="ends_at" name="ends_at" required value="<?= e($ends) ?>">
            </div>
            <div class="field">
                <label for="daily_start">Khung giờ trong ngày: từ</label>
                <input class="input" type="time" id="daily_start" name="daily_start" value="<?= e($val('daily_start', $time($promotion->dailyStart ?? null))) ?>">
                <span class="field__hint">Để trống cả hai ô: áp dụng cả ngày.</span>
            </div>
            <div class="field">
                <label for="daily_end">đến</label>
                <input class="input" type="time" id="daily_end" name="daily_end" value="<?= e($val('daily_end', $time($promotion->dailyEnd ?? null))) ?>">
                <span class="field__hint">Giờ kết thúc nhỏ hơn giờ bắt đầu nghĩa là qua nửa đêm, ví dụ 22:30–02:30 (qua nửa đêm).</span>
            </div>
            <?php require BASE_PATH . '/app/Views/admin/partials/repeat_fields.php'; ?>
            <div class="field field--full">
                <label class="check">
                    <input type="checkbox" name="is_active" value="1" <?= $chk('is_active', $promotion->isActive ?? true) ? 'checked' : '' ?>>
                    Bật chương trình này
                </label>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <p class="alert alert--info" id="promotionPreview" aria-live="polite" hidden></p>
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu chương trình</button>
            <a class="btn" href="/admin/khuyen-mai">Huỷ</a>
        </div>
        <p class="field__hint">Áp dụng tự động cho đơn trên website, không áp dụng tại quầy hoặc trên dòng giá flash. Ưu đãi hạng và mã giảm giá được xét sau khuyến mãi tự động.</p>
    </div>
</form>
<script src="/js/admin-promo.js" defer></script>
