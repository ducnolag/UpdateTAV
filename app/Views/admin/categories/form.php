<?php
/**
 * @var App\Models\Category|null $category  null: thêm mới
 * @var array<int, array{category: App\Models\Category, depth: int}> $tree
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit   = $category !== null;
$action   = $isEdit ? '/admin/danh-muc/' . $category->id . '/sua' : '/admin/danh-muc/them';
$parentId = $val('parent_id', $category->parentId ?? '');
$image    = $category->imageUrl ?? null;

// Danh mục không được chọn làm cha: chính nó và mọi con, cháu (cây xếp cha trước con nên con cháu đứng liền sau nó)
$blocked = [];
if ($isEdit) {
    $ownDepth = null;
    foreach ($tree as $node) {
        if ($ownDepth === null) {
            if ($node['category']->id === $category->id) {
                $ownDepth = $node['depth'];
                $blocked[$node['category']->id] = true;
            }
            continue;
        }
        if ($node['depth'] <= $ownDepth) {
            break;
        }
        $blocked[$node['category']->id] = true;
    }
}
$wasActive = $isEdit ? $category->isActive : false;
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/danh-muc"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="card"
      data-category-form data-was-active="<?= $wasActive ? '1' : '0' ?>"
      data-product-count="<?= e($isEdit ? $category->productCount : 0) ?>">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="name">Tên danh mục <span class="req">*</span></label>
                <input class="input" type="text" id="name" name="name" minlength="2" maxlength="100" required
                       value="<?= e($val('name', $category->name ?? '')) ?>">
                <span class="field__hint">2–100 ký tự.</span>
            </div>
            <div class="field">
                <label for="slug">Đường dẫn (slug)</label>
                <input class="input" type="text" id="slug" name="slug" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*"
                       data-slug-from="#name" value="<?= e($val('slug', $category->slug ?? '')) ?>">
                <span class="field__hint">Để trống sẽ tự tạo từ tên. Hiện trên địa chỉ trang: /san-pham/danh-muc/<b>slug</b></span>
            </div>
            <div class="field">
                <label for="parent_id">Danh mục cha</label>
                <select class="select" id="parent_id" name="parent_id">
                    <option value="">— Không có (nhóm chính) —</option>
                    <?php foreach ($tree as $node): ?>
                        <?php if (isset($blocked[$node['category']->id])) { continue; } ?>
                        <option value="<?= e($node['category']->id) ?>" <?= $parentId === (string) $node['category']->id ? 'selected' : '' ?>>
                            <?= e(str_repeat('— ', $node['depth']) . $node['category']->name) ?>
                        </option>
                    <?php endforeach ?>
                </select>
                <span class="field__hint">Không thể chọn chính danh mục này hoặc danh mục con, cháu của nó làm danh mục cha.</span>
            </div>
            <div class="field">
                <label for="sort_order">Thứ tự hiển thị</label>
                <input class="input input--num" type="number" id="sort_order" name="sort_order" min="0" max="9999" step="1"
                       value="<?= e($val('sort_order', $category->sortOrder ?? 0)) ?>">
                <span class="field__hint">Từ 0 đến 9999, số nhỏ đứng trước.</span>
            </div>
            <div class="field field--full">
                <span class="field__label">Ảnh danh mục</span>
                <div class="image-box">
                    <img class="image-box__preview" id="imagePreview" src="<?= e($image ?? '') ?>" alt="" <?= $image ? '' : 'hidden' ?>>
                    <div class="image-box__body">
                        <input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input="#imagePreview">
                        <span class="field__hint">Ảnh JPG, PNG hoặc WebP, tối đa 3 MB.</span>
                        <?php if ($image): ?>
                            <label class="check" style="margin-top:8px">
                                <input type="checkbox" name="remove_image" value="1"> Bỏ ảnh hiện tại
                            </label>
                        <?php endif ?>
                    </div>
                </div>
            </div>
            <div class="field field--full">
                <label class="check">
                    <input type="checkbox" name="is_active" value="1" <?= $chk('is_active', $category->isActive ?? true) ? 'checked' : '' ?>>
                    Hiển thị danh mục này trên website
                </label>
                <span class="field__hint">Nếu tắt, các món thuộc trực tiếp danh mục này sẽ không hiện trên website.<?php if ($isEdit): ?>
                    Hiện có <?= e($category->productCount) ?> món trong danh mục.<?php endif ?></span>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu danh mục</button>
            <a class="btn" href="/admin/danh-muc">Huỷ</a>
        </div>
    </div>
</form>
<script src="<?= e(asset('/js/admin-catalog.js')) ?>" defer></script>
