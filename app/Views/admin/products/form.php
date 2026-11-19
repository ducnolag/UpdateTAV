<?php
use App\Core\View;

/**
 * @var App\Models\Product|null $product  null: thêm mới
 * @var array<int, array{category: App\Models\Category, depth: int}> $tree
 * @var array<string, string> $statuses
 * @var array[] $groups        nhóm lựa chọn đang lưu (xem AdminProductService::optionGroups())
 * @var App\Models\SalesChannel[] $channels  các sàn có thể đặt giá riêng
 * @var array<int, int> $channelPrices id kênh => giá riêng
 * @var int $maxGroups
 * @var int $maxChoices
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit     = $product !== null;
$action     = $isEdit ? '/admin/san-pham/' . $product->id . '/sua' : '/admin/san-pham/them';
$categoryId = $val('category_id', $product->categoryId ?? '');
$status     = $val('status', $product->status ?? 'available');
$image      = $product->imageUrl ?? null;

// Form vừa bị trả về vì lỗi: hiện lại đúng các nhóm lựa chọn và giá theo kênh người dùng vừa nhập
if ($submitted) {
    $decoded       = json_decode(old('options_json'), true);
    $groups        = is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    $decoded       = json_decode(old('channel_prices_json'), true);
    $channelPrices = is_array($decoded) ? $decoded : [];
}
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h2>
        <?php if ($isEdit): ?><p><?= e($product->name) ?></p><?php endif ?>
    </div>
    <div class="page-head__actions">
        <?php if ($isEdit && $product->status !== 'hidden'): ?>
            <a class="btn" href="<?= e($product->url()) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Xem trên website</a>
        <?php endif ?>
        <a class="btn" href="/admin/san-pham"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="form-layout">
        <div>
            <div class="card">
                <div class="card__head"><h3>Thông tin món</h3></div>
                <div class="card__body">
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="name">Tên sản phẩm <span class="req">*</span></label>
                            <input class="input" type="text" id="name" name="name" maxlength="150" required
                                   value="<?= e($val('name', $product->name ?? '')) ?>">
                        </div>
                        <div class="field field--full">
                            <label for="slug">Đường dẫn (slug)</label>
                            <input class="input" type="text" id="slug" name="slug" maxlength="170" pattern="[a-z0-9]+(-[a-z0-9]+)*"
                                   data-slug-from="#name" value="<?= e($val('slug', $product->slug ?? '')) ?>">
                            <span class="field__hint">Để trống sẽ tự tạo từ tên. Địa chỉ trang món: /san-pham/<b>slug</b></span>
                        </div>
                        <div class="field">
                            <label for="category_id">Danh mục <span class="req">*</span></label>
                            <select class="select" id="category_id" name="category_id" required>
                                <option value="">— Chọn danh mục —</option>
                                <?php foreach ($tree as $node): ?>
                                    <option value="<?= e($node['category']->id) ?>" <?= $categoryId === (string) $node['category']->id ? 'selected' : '' ?>>
                                        <?= e(str_repeat('— ', $node['depth']) . $node['category']->name . ($node['category']->isActive ? '' : ' (đang tắt)')) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="status">Trạng thái <span class="req">*</span></label>
                            <select class="select" id="status" name="status" required>
                                <?php foreach ($statuses as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $status === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach ?>
                            </select>
                            <span class="field__hint">Đang ẩn: không hiện trên website.</span>
                        </div>
                        <div class="field">
                            <label for="price">Giá bán trên website <span class="req">*</span></label>
                            <div class="input-group">
                                <input class="input input--num" type="number" id="price" name="price" min="1" max="100000000" step="1" required
                                       value="<?= e($val('price', $product->price ?? '')) ?>">
                                <span class="input-group__addon">đ</span>
                            </div>
                        </div>
                        <div class="field">
                            <label for="price_old">Giá cũ (gạch ngang)</label>
                            <div class="input-group">
                                <input class="input input--num" type="number" id="price_old" name="price_old" min="1" max="100000000" step="1"
                                       value="<?= e($val('price_old', $product->priceOld ?? '')) ?>">
                                <span class="input-group__addon">đ</span>
                            </div>
                            <span class="field__hint">Phải lớn hơn giá bán. Để trống nếu không giảm giá.</span>
                        </div>
                        <div class="field field--full">
                            <label for="description">Mô tả</label>
                            <textarea class="textarea" id="description" name="description" maxlength="5000" rows="4"><?= e($val('description', $product->description ?? '')) ?></textarea>
                        </div>
                        <div class="field field--full">
                            <label class="check">
                                <input type="checkbox" name="is_combo" value="1" <?= $chk('is_combo', $product->isCombo ?? false) ? 'checked' : '' ?>>
                                Đây là combo (gồm nhiều món)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <div>
                        <h3>Nhóm lựa chọn</h3>
                        <p>Ví dụ: Độ cay (chọn 1), Topping thêm (chọn 0-3). Phụ thu được cộng vào giá món.</p>
                    </div>
                    <button type="button" class="btn btn--sm" id="addOptionGroup"><i class="fa-solid fa-plus"></i> Thêm nhóm</button>
                </div>
                <div class="card__body">
                    <p class="muted" id="optionEmpty" <?= $groups ? 'hidden' : '' ?>>Món này chưa có nhóm lựa chọn nào.</p>
                    <div id="optionEditor" data-max-groups="<?= e($maxGroups) ?>" data-max-choices="<?= e($maxChoices) ?>">
                        <?php foreach ($groups as $i => $group): ?>
                            <?php View::partial('admin/products/_option_group', ['gKey' => 'g' . $i, 'group' => $group]) ?>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__head"><h3>Ảnh sản phẩm</h3></div>
                <div class="card__body">
                    <div class="image-box">
                        <img class="image-box__preview" id="imagePreview" src="<?= e($image ?? '') ?>" alt="" <?= $image ? '' : 'hidden' ?>>
                        <div class="image-box__body">
                            <input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input="#imagePreview">
                            <span class="field__hint">Ảnh JPG, PNG hoặc WebP, tối đa 3 MB. Chọn ảnh mới sẽ thay ảnh hiện tại.</span>
                            <?php if ($image): ?>
                                <label class="check" style="margin-top:8px">
                                    <input type="checkbox" name="remove_image" value="1"> Bỏ ảnh hiện tại
                                </label>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($channels): ?>
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h3>Giá riêng trên sàn</h3>
                            <p>Để trống: dùng giá bán trên website.</p>
                        </div>
                    </div>
                    <div class="card__body">
                        <?php foreach ($channels as $channel): ?>
                            <div class="field" style="margin-bottom:12px">
                                <label for="channel-<?= e($channel->id) ?>">
                                    <?= e($channel->name) ?>
                                    <?php if (!$channel->isActive): ?><span class="badge">Đang tắt</span><?php endif ?>
                                </label>
                                <div class="input-group">
                                    <input class="input input--num" type="number" id="channel-<?= e($channel->id) ?>"
                                           name="channel_prices[<?= e($channel->id) ?>]" min="1" max="100000000" step="1"
                                           value="<?= e($channelPrices[$channel->id] ?? '') ?>">
                                    <span class="input-group__addon">đ</span>
                                </div>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>

            <div class="card">
                <div class="card__body">
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu sản phẩm</button>
                        <a class="btn" href="/admin/san-pham">Huỷ</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
    <form method="post" action="/admin/san-pham/<?= e($product->id) ?>/xoa"
          data-confirm="Xoá sản phẩm &quot;<?= e($product->name) ?>&quot;? Món đã có trong đơn hàng sẽ chỉ được chuyển sang &quot;Đang ẩn&quot;."
          data-confirm-label="Xoá">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--danger"><i class="fa-solid fa-trash"></i> Xoá sản phẩm này</button>
    </form>
<?php endif ?>

<!-- Mẫu để admin.js nhân bản khi bấm "Thêm nhóm" / "Thêm lựa chọn"; __G__ và __C__ được thay bằng khoá tạm -->
<template id="tplOptionGroup">
    <?php View::partial('admin/products/_option_group', [
        'gKey' => '__G__', 'group' => ['min_select' => 1, 'max_select' => 1, 'choices' => []],
    ]) ?>
</template>
<template id="tplOptionChoice">
    <?php View::partial('admin/products/_option_choice', [
        'gKey' => '__G__', 'cKey' => '__C__', 'choice' => ['price_delta' => 0, 'is_available' => '1'],
    ]) ?>
</template>
