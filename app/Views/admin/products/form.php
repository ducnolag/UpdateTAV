<?php
use App\Core\View;

/**
 * @var App\Models\Product|null $product  null: thêm mới
 * @var array<int, array{category: App\Models\Category, depth: int}> $tree
 * @var array<string, string> $statuses  trạng thái chọn được ở form: available (mở bán), hidden (ẩn)
 * @var array[] $groups        nhóm lựa chọn đang lưu (xem AdminProductService::optionGroups())
 * @var App\Models\SalesChannel[] $channels  các sàn có thể đặt giá riêng
 * @var array<int, int> $channelPrices id kênh => giá riêng
 * @var int $maxGroups
 * @var int $maxChoices
 * @var array[] $tags          danh sách nhãn có sẵn: id, name (UC-5.2)
 * @var int[]   $productTagIds id các nhãn đang gắn trên món
 * @var int     $maxTags       số nhãn tối đa mỗi món
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit     = $product !== null;
$action     = $isEdit ? '/admin/san-pham/' . $product->id . '/sua' : '/admin/san-pham/them';
$categoryId = $val('category_id', $product->categoryId ?? '');
$soldOut    = $isEdit && $product->status === 'sold_out';
// "Tạm hết" do hệ thống tự chuyển theo tồn: trên form món đó vẫn là món đang mở bán
$status     = $val('status', $isEdit && $product->status === 'hidden' ? 'hidden' : 'available');
$image      = $product->imageUrl ?? null;

// Form vừa bị trả về vì lỗi: hiện lại đúng các nhóm lựa chọn và giá theo kênh người dùng vừa nhập
if ($submitted) {
    $decoded       = json_decode(old('options_json'), true);
    $groups        = is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    $decoded       = json_decode(old('channel_prices_json'), true);
    $channelPrices = is_array($decoded) ? $decoded : [];
    $decoded       = json_decode(old('tags_json'), true);
    $productTagIds = is_array($decoded) ? array_map('intval', array_filter($decoded, 'is_scalar')) : [];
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

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data"
      data-product-form data-original-status="<?= e($isEdit ? $product->status : '') ?>">
    <?= csrf_field() ?>

    <div class="form-layout">
        <div>
            <div class="card">
                <div class="card__head"><h3>Thông tin món</h3></div>
                <div class="card__body">
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="name">Tên sản phẩm <span class="req">*</span></label>
                            <input class="input" type="text" id="name" name="name" minlength="2" maxlength="150" required
                                   value="<?= e($val('name', $product->name ?? '')) ?>">
                            <span class="field__hint">2–150 ký tự. Tên hiện trên thực đơn, giỏ hàng và hoá đơn.</span>
                        </div>
                        <div class="field field--full">
                            <label for="sku">Mã món</label>
                            <input class="input" type="text" id="sku" name="sku" maxlength="20" pattern="[A-Za-z0-9][A-Za-z0-9\-]{1,19}"
                                   autocomplete="off" spellcheck="false" style="text-transform:uppercase"
                                   placeholder="<?= $isEdit ? '' : 'Để trống: tự sinh theo danh mục, ví dụ MC010' ?>"
                                   value="<?= e($val('sku', $product->sku ?? '')) ?>">
                            <span class="field__hint">Mã riêng của món (2-20 ký tự: chữ không dấu, số, dấu gạch ngang), không trùng món khác. Dùng để tìm món và ở cột "Mã món" của file CSV bảng giá.
                                <?= $isEdit ? 'Để trống: giữ mã đang có.' : 'Để trống: hệ thống tự sinh mã kế tiếp theo danh mục.' ?></span>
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
                            <span class="field__hint">Đang ẩn: không hiện trên website. "Tạm hết" do hệ thống tự chuyển khi thiếu nguyên liệu cho một phần và tự về "Đang bán" khi đủ lại; không bật tay.</span>
                            <?php if ($soldOut): ?>
                                <span class="field__hint"><span class="badge badge--amber">Tạm hết</span> Món đang tạm hết vì thiếu nguyên liệu trong định mức. Nhập hàng hoặc kiểm kho được duyệt làm tồn đủ lại thì món tự mở bán.</span>
                            <?php endif ?>
                        </div>
                        <div class="field" data-price-mode-control hidden>
                            <label for="priceMode">Cách nhập giá bán</label>
                            <select class="select" id="priceMode" data-price-mode>
                                <option value="amount">Nhập giá bán</option>
                                <option value="percent">Tính theo % giảm</option>
                            </select>
                        </div>
                        <div class="field" data-price-percent-control hidden>
                            <label for="pricePercent">Mức giảm (%)</label>
                            <input class="input input--num" type="number" id="pricePercent" min="1" max="99" step="1" data-price-percent>
                            <span class="field__hint" data-price-percent-hint>Phần trăm được tính từ giá gạch ngang và giá bán, làm tròn.</span>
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
                            <span class="field__hint" data-price-discount role="status"></span>
                        </div>
                        <?php /* QT-2 (D-14): số phần còn bán của món trên website */ ?>
                        <div class="field">
                            <label for="portion_left">Số phần còn bán</label>
                            <div class="input-group">
                                <input class="input input--num" type="number" id="portion_left" name="portion_left" min="0" max="100000" step="1"
                                       value="<?= e($val('portion_left', $product->portionLeft ?? '')) ?>">
                                <span class="input-group__addon">phần</span>
                            </div>
                            <span class="field__hint">Để trống nếu không giới hạn. Có số thì mỗi đơn đặt trên website trừ dần, đơn huỷ được trả lại; về 0 thì khách thấy món tạm hết.</span>
                        </div>
                        <div class="field field--full">
                            <label for="description">Mô tả</label>
                            <textarea class="textarea" id="description" name="description" maxlength="5000" rows="4"><?= e($val('description', $product->description ?? '')) ?></textarea>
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
                <div class="card__head">
                    <div>
                        <h3>Nhãn</h3>
                        <p>Chọn tối đa <?= e($maxTags) ?> nhãn. Khách thấy nhãn trên thẻ món (sau "Tạm hết" và "-X%") và lọc thực đơn theo nhãn. Nhãn "Combo" đi theo ô "Đây là combo".</p>
                    </div>
                    <a class="btn btn--sm" href="/admin/nhan">Danh sách nhãn</a>
                </div>
                <div class="card__body">
                    <?php if (!$tags): ?>
                        <p class="muted">Chưa có nhãn nào. Thêm nhãn ở <a href="/admin/nhan">Nhãn món</a>.</p>
                    <?php else: ?>
                        <p class="field__hint" data-tag-counter aria-live="polite">Đã chọn <?= e(count(array_intersect(array_map(static fn (array $t): int => (int) $t['id'], $tags), $productTagIds))) ?>/<?= e($maxTags) ?> nhãn</p>
                        <div class="tag-picks" data-max-tags="<?= e($maxTags) ?>">
                            <?php foreach ($tags as $tag): ?>
                                <label class="check">
                                    <input type="checkbox" name="tags[]" value="<?= e($tag['id']) ?>" <?= in_array((int) $tag['id'], $productTagIds, true) ? 'checked' : '' ?>>
                                    <?= e($tag['name']) ?>
                                </label>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </div>
            </div>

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
          data-confirm="Xoá sản phẩm &quot;<?= e($product->name) ?>&quot;? Món đã có trong đơn hàng, có trong đợt flash sale hoặc đang ghép với món trên sàn sẽ chỉ được chuyển sang &quot;Đang ẩn&quot;; món chưa dùng ở đâu sẽ bị xoá hẳn, không hoàn tác được."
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
<script src="<?= e(asset('/js/admin-catalog.js')) ?>" defer></script>
