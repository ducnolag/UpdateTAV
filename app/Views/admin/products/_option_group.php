<?php
use App\Core\View;

/**
 * Một nhóm lựa chọn của sản phẩm (Độ cay, Size...) trong form sửa sản phẩm.
 *
 * @var string $gKey  khoá của nhóm trong tên trường: options[<gKey>]...
 * @var array  $group id, name, min_select, max_select, choices[]
 */
$base = 'options[' . $gKey . ']';
?>
<div class="option-group" data-key="<?= e($gKey) ?>">
    <div class="option-group__head">
        <div class="field">
            <label>Tên nhóm <span class="req">*</span></label>
            <input type="hidden" name="<?= e($base) ?>[id]" value="<?= e($group['id'] ?? '') ?>">
            <input class="input input--sm" type="text" name="<?= e($base) ?>[name]" maxlength="100" required
                   placeholder="Ví dụ: Độ cay" value="<?= e($group['name'] ?? '') ?>">
        </div>
        <div class="field">
            <label title="0: khách không bắt buộc phải chọn">Chọn ít nhất</label>
            <input class="input input--sm input--num" type="number" name="<?= e($base) ?>[min_select]" min="0" max="255" step="1" required
                   value="<?= e($group['min_select'] ?? 1) ?>">
        </div>
        <div class="field">
            <label>Chọn nhiều nhất</label>
            <input class="input input--sm input--num" type="number" name="<?= e($base) ?>[max_select]" min="1" max="255" step="1" required
                   value="<?= e($group['max_select'] ?? 1) ?>">
        </div>
        <button type="button" class="btn btn--sm btn--danger" data-action="remove-group"><i class="fa-solid fa-trash"></i> Xoá nhóm</button>
    </div>
    <div class="option-group__body">
        <div class="choice-head">
            <span>Lựa chọn</span><span>Phụ thu (cộng vào giá món)</span><span>Trạng thái</span><span></span>
        </div>
        <div data-choices>
            <?php foreach (array_values($group['choices'] ?? []) as $i => $choice): ?>
                <?php View::partial('admin/products/_option_choice', [
                    'gKey' => $gKey, 'cKey' => 'c' . $i, 'choice' => is_array($choice) ? $choice : [],
                ]) ?>
            <?php endforeach ?>
        </div>
        <button type="button" class="btn btn--sm" data-action="add-choice"><i class="fa-solid fa-plus"></i> Thêm lựa chọn</button>
    </div>
</div>
