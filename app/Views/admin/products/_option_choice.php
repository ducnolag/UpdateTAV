<?php
/**
 * Một dòng lựa chọn trong nhóm (dùng cho cả dữ liệu có sẵn và mẫu để admin.js nhân bản).
 *
 * @var string $gKey   khoá của nhóm trong tên trường: options[<gKey>]...
 * @var string $cKey   khoá của lựa chọn: ...[choices][<cKey>]
 * @var array  $choice id, name, price_delta, is_available ('1' nếu đang phục vụ)
 */
$base = 'options[' . $gKey . '][choices][' . $cKey . ']';
?>
<div class="choice-row">
    <input type="hidden" name="<?= e($base) ?>[id]" value="<?= e($choice['id'] ?? '') ?>">
    <input class="input input--sm" type="text" name="<?= e($base) ?>[name]" maxlength="100" required
           placeholder="Tên lựa chọn, ví dụ: Cấp 3" aria-label="Tên lựa chọn" value="<?= e($choice['name'] ?? '') ?>">
    <div class="input-group">
        <input class="input input--sm input--num" type="number" name="<?= e($base) ?>[price_delta]" step="1"
               aria-label="Phụ thu" value="<?= e($choice['price_delta'] ?? 0) ?>">
        <span class="input-group__addon">đ</span>
    </div>
    <label class="check" title="Bỏ tích khi tạm thời không phục vụ lựa chọn này">
        <input type="checkbox" name="<?= e($base) ?>[is_available]" value="1"
            <?= !empty($choice['is_available']) && $choice['is_available'] !== '0' ? 'checked' : '' ?>> Phục vụ
    </label>
    <button type="button" class="btn btn--sm btn--icon btn--danger" data-action="remove-choice" title="Xoá lựa chọn này">
        <i class="fa-solid fa-xmark"></i>
    </button>
</div>
