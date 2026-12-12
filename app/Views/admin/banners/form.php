<?php
/**
 * @var App\Models\Banner|null $banner  null: thêm mới
 * @var array<string, string>  $types
 * @var string                 $imageDriver 'cloudinary' hoặc 'local'
 * @var int|null               $shownPopupId popup đang hiện cho khách (bật, thứ tự nhỏ nhất)
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $banner !== null;
$action = $isEdit ? '/admin/banner/' . $banner->id . '/sua' : '/admin/banner/them';
$askType = is_string($_GET['loai'] ?? null) && isset($types[$_GET['loai']]) ? $_GET['loai'] : 'slide';
$type   = $val('type', $banner->type ?? $askType);
$shownPopupId = $shownPopupId ?? null;
// Gợi ý kích thước ảnh theo loại (JS đổi theo ô "Loại"; không có JS thì hiện cả hai)
$imageHints = [
    'slide' => 'Ảnh trình chiếu: ảnh ngang tỉ lệ khoảng 2:1, nên rộng từ 1600 px để không bị mờ trên màn hình lớn.',
    'popup' => 'Popup: ảnh vuông, nên từ 880 × 880 px.',
];
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa banner' : 'Thêm banner' ?></h2>
        <p>Ảnh trình chiếu nên có tỉ lệ ngang (khoảng 2:1). Ảnh lưu <?= $imageDriver === 'cloudinary' ? 'trên Cloudinary' : 'trên máy chủ' ?>.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/giao-dien?nhom=trang-chu#banner"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="type">Loại <span class="req">*</span></label>
                <select class="select" id="type" name="type">
                    <?php foreach ($types as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $type === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
                <span class="field__hint">Ảnh trình chiếu xuất hiện ở trang chủ. Popup hiện theo giới hạn cấu hình và không hiện ở trang mua hàng hoặc tài khoản.</span>
                <span class="field__hint" data-banner-type-hint="popup"<?= $type === 'popup' ? '' : ' hidden' ?>>Chỉ popup bật có thứ tự nhỏ nhất được hiện.<?php if ($isEdit && $banner->type === 'popup'): ?> <?= $banner->id === $shownPopupId ? 'Popup này đang hiện cho khách.' : 'Popup này hiện chưa được hiện cho khách.' ?><?php endif ?></span>
            </div>
            <div class="field">
                <label for="title">Tiêu đề</label>
                <input class="input" type="text" id="title" name="title" maxlength="150" value="<?= e($val('title', $banner->title ?? '')) ?>">
                <span class="field__hint">Không hiện trên ảnh; dùng làm mô tả ảnh cho trình đọc màn hình.</span>
            </div>
            <div class="field">
                <label for="link">Liên kết khi bấm vào ảnh</label>
                <input class="input" type="text" id="link" name="link" maxlength="255" placeholder="/khuyen-mai"
                       value="<?= e($val('link', $banner->link ?? '')) ?>">
                <span class="field__hint">Đường dẫn trong website (bắt đầu bằng /) hoặc địa chỉ https://... Để trống: ảnh không bấm được.</span>
            </div>
            <div class="field">
                <label for="sort_order">Thứ tự hiển thị <span class="req">*</span></label>
                <input class="input input--num" type="number" id="sort_order" name="sort_order" min="0" max="9999" step="1" required
                       value="<?= e($val('sort_order', $banner->sortOrder ?? 0)) ?>">
                <span class="field__hint">Số nhỏ hiện trước. Với popup: chỉ popup bật có số nhỏ nhất được hiện.</span>
            </div>
            <div class="field field--full">
                <label for="image">Ảnh <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
                <div class="image-box">
                    <img class="image-box__preview" id="bannerPreview" src="<?= e($banner->imageUrl ?? '') ?>" alt="" <?= $isEdit ? '' : 'hidden' ?>>
                    <div class="image-box__body">
                        <input class="input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-image-input="#bannerPreview" <?= $isEdit ? '' : 'required' ?>>
                        <span class="field__hint">Ảnh JPG, PNG hoặc WebP, tối đa 3 MB.<?= $isEdit ? ' Chọn ảnh mới sẽ thay ảnh hiện tại.' : '' ?></span>
                        <?php foreach ($imageHints as $code => $hint): ?>
                            <span class="field__hint" data-banner-type-hint="<?= e($code) ?>"<?= $type === $code ? '' : ' hidden' ?>><?= e($hint) ?></span>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="is_active" value="1" <?= $chk('is_active', $banner->isActive ?? true) ? 'checked' : '' ?>>
                    Bật banner này
                </label>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu banner</button>
            <a class="btn" href="/admin/giao-dien?nhom=trang-chu#banner">Huỷ</a>
        </div>
    </div>
</form>
<script src="<?= e(asset('/js/admin-flash.js')) ?>" defer></script>
