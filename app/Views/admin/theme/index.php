<?php
/**
 * Trang Giao diện: mỗi thẻ là một nhóm trong App\Services\Promotion\ThemeRegistry.
 *
 * @var array<string, array> $groups       mọi nhóm (slug => label, icon, intro, preview, fields)
 * @var string               $group        slug nhóm đang mở
 * @var array<string, array> $rows         ThemeService::fieldsOf(): khoá => field, value, isDefault
 * @var string               $imageDriver  'cloudinary' hoặc 'local'
 */
use App\Services\Shared\ImageStorage;
use App\Services\Promotion\ThemeRegistry;
use App\Services\Promotion\ThemeService;

require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$current = $groups[$group];
$images  = array_filter($rows, static function (array $row): bool { return $row['field']['type'] === 'image'; });
$texts   = array_diff_key($rows, $images);
$anchor  = static function (string $key): string { return 'f-' . str_replace('.', '-', $key); };
$maxMb   = ImageStorage::MAX_BYTES / 1048576;

// Các ảnh khác của website đã có màn hình sửa riêng: gom về đây để chủ tiệm tìm một chỗ là thấy
$elsewhere = [
    ['fa-bowl-food',   'Ảnh món',                             'Sản phẩm',  '/admin/san-pham'],
    ['fa-layer-group', 'Ảnh danh mục (thực đơn, menu, trang đăng nhập)', 'Danh mục', '/admin/danh-muc'],
    ['fa-images',      'Ảnh trình chiếu trang chủ, popup quảng cáo', 'Banner', '/admin/banner'],
    ['fa-newspaper',   'Ảnh bài viết tin tức',                'Tin tức',   '/admin/tin-tuc'],
    ['fa-qrcode',      'Ảnh mã QR nhận tiền',                 'Cấu hình',  '/admin/cau-hinh#ma-qr'],
    ['fa-gear',        'Tên tiệm, điện thoại, địa chỉ, giờ mở cửa, mạng xã hội', 'Cấu hình', '/admin/cau-hinh'],
];
?>
<div class="page-head">
    <div>
        <h2>Giao diện website</h2>
        <p>Đổi logo, ảnh và chữ trên website mà không cần sửa mã. Mục nào chưa đổi thì website dùng nội dung gốc.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Xem trang chủ</a>
        <?php if ($current['preview'] !== '/'): ?>
            <a class="btn" href="<?= e($current['preview']) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-eye"></i> Xem trang <?= e($current['label']) ?></a>
        <?php endif ?>
    </div>
</div>

<details class="card theme-elsewhere">
    <summary class="card__head"><h3><i class="fa-solid fa-circle-info"></i> Ảnh khác của website sửa ở đâu?</h3></summary>
    <ul class="theme-elsewhere__list">
        <?php foreach ($elsewhere as [$icon, $what, $screen, $href]): ?>
            <li><i class="fa-solid <?= e($icon) ?>"></i> <span><?= e($what) ?>:</span> <a href="<?= e($href) ?>">sửa trong <?= e($screen) ?></a></li>
        <?php endforeach ?>
    </ul>
</details>

<nav class="tabs" aria-label="Nhóm giao diện">
    <?php foreach ($groups as $slug => $info): ?>
        <a class="tabs__item<?= $slug === $group ? ' is-active' : '' ?>" href="/admin/giao-dien?<?= e(http_build_query(['nhom' => $slug])) ?>"
           <?= $slug === $group ? 'aria-current="page"' : '' ?>><i class="fa-solid <?= e($info['icon']) ?>"></i> <?= e($info['label']) ?></a>
    <?php endforeach ?>
</nav>

<p class="muted theme-intro"><?= e($current['intro']) ?></p>

<?php if ($images): ?>
<div class="card">
    <div class="card__head">
        <div>
            <h3>Ảnh</h3>
            <p><?= e(ThemeRegistry::IMAGE_RULES['photo']['formats']) ?>, tối đa <?= e($maxMb) ?> MB. Ảnh lưu <?= $imageDriver === 'cloudinary' ? 'trên Cloudinary' : 'trên máy chủ' ?>; thay ảnh thì ảnh cũ đã tải lên bị xoá.</p>
        </div>
    </div>
    <div class="theme-images">
        <?php foreach ($images as $key => $row): ?>
            <?php
            $field   = $row['field'];
            $rules   = ThemeRegistry::imageRules($key);
            $id      = $anchor($key);
            $preview = $row['value'];
            ?>
            <section class="theme-image" id="<?= e($id) ?>">
                <div class="theme-image__preview<?= ($field['rules'] ?? '') !== 'photo' ? ' theme-image__preview--logo' : '' ?>">
                    <img id="<?= e($id) ?>-img" <?= $preview === '' ? 'hidden' : 'src="' . e($preview) . '"' ?> alt="Ảnh đang dùng: <?= e($field['label']) ?>">
                    <?php if ($preview === ''): ?>
                        <span class="theme-image__empty"><?= e($field['where']) ?></span>
                    <?php endif ?>
                </div>
                <div class="theme-image__body">
                    <h4>
                        <?= e($field['label']) ?>
                        <?php if ($row['isDefault']): ?>
                            <span class="badge">Mặc định</span>
                        <?php else: ?>
                            <span class="badge badge--green">Đã thay</span>
                        <?php endif ?>
                    </h4>
                    <?php if ($field['where'] !== '' && $preview !== ''): ?><p class="muted"><?= e($field['where']) ?></p><?php endif ?>
                    <p class="field__hint">
                        <?= e($rules['formats']) ?>, tối đa <?= e($maxMb) ?> MB<?= isset($field['size']) ? '. Khuyên dùng: ' . e($field['size']) : '' ?>.
                        <?php if (!empty($rules['square'])): ?>Ảnh vuông từ <?= e($rules['min_width']) ?> đến <?= e($rules['max_width']) ?> px.<?php else: ?>Rộng ít nhất <?= e($rules['min_width']) ?> px.<?php endif ?>
                    </p>
                    <form method="post" action="/admin/giao-dien/anh" enctype="multipart/form-data" class="theme-image__form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="key" value="<?= e($key) ?>">
                        <label class="sr-only" for="<?= e($id) ?>-file">Chọn ảnh mới cho <?= e($field['label']) ?></label>
                        <input class="input" type="file" id="<?= e($id) ?>-file" name="image" accept="<?= e($rules['accept']) ?>" required
                               data-image-input="#<?= e($id) ?>-img">
                        <button type="submit" class="btn btn--primary btn--sm"><i class="fa-solid fa-upload"></i> <?= $preview === '' ? 'Tải ảnh lên' : 'Thay ảnh' ?></button>
                    </form>
                    <?php if (!$row['isDefault']): ?>
                        <form method="post" action="/admin/giao-dien/khoi-phuc" class="theme-image__reset"
                              data-confirm="Bỏ ảnh đã tải lên và dùng lại ảnh gốc cho &quot;<?= e($field['label']) ?>&quot;?" data-confirm-label="Khôi phục">
                            <?= csrf_field() ?>
                            <input type="hidden" name="key" value="<?= e($key) ?>">
                            <button type="submit" class="btn btn--sm"><i class="fa-solid fa-rotate-left"></i> Khôi phục ảnh mặc định</button>
                        </form>
                    <?php endif ?>
                </div>
            </section>
        <?php endforeach ?>
    </div>
</div>
<?php endif ?>

<?php if ($texts): ?>
<div class="card" id="chu">
    <div class="card__head">
        <div>
            <h3>Chữ</h3>
            <p>Sửa xong bấm "Lưu chữ" ở cuối. Đoạn văn hiện thành một đoạn (xuống dòng được đổi thành dấu cách).</p>
        </div>
    </div>
    <form method="post" action="/admin/giao-dien/chu">
        <?= csrf_field() ?>
        <input type="hidden" name="nhom" value="<?= e($group) ?>">
        <div class="card__body">
            <div class="form-grid">
                <?php foreach ($texts as $key => $row): ?>
                    <?php
                    $field = $row['field'];
                    $id    = $anchor($key);
                    $name  = ThemeService::inputName($key);
                    $value = $val($name, $row['value']);
                    $long  = $field['type'] === 'textarea';
                    ?>
                    <div class="field<?= $long || $field['type'] === 'url' ? ' field--full' : '' ?>" id="<?= e($id) ?>">
                        <label for="<?= e($id) ?>-input">
                            <?= e($field['label']) ?><?= $field['required'] ? ' <span class="req">*</span>' : '' ?>
                            <?php if (!$row['isDefault']): ?><span class="badge badge--green">Đã sửa</span><?php endif ?>
                        </label>
                        <?php if ($long): ?>
                            <textarea class="textarea" id="<?= e($id) ?>-input" name="<?= e($name) ?>" rows="3" maxlength="<?= e($field['max']) ?>"
                                      <?= $field['required'] ? 'required' : '' ?>><?= e($value) ?></textarea>
                        <?php else: ?>
                            <input class="input" type="<?= $field['type'] === 'url' ? 'url' : 'text' ?>" id="<?= e($id) ?>-input" name="<?= e($name) ?>"
                                   maxlength="<?= e($field['max']) ?>" value="<?= e($value) ?>" <?= $field['required'] ? 'required' : '' ?>>
                        <?php endif ?>
                        <span class="field__hint">
                            <?= $field['where'] !== '' ? e($field['where']) . '. ' : '' ?><?= $field['hint'] !== '' ? e($field['hint']) . ' ' : '' ?>Tối đa <?= e($field['max']) ?> ký tự.
                        </span>
                        <?php if (!$row['isDefault']): ?>
                            <span class="field__hint theme-default">
                                Gốc: “<?= e(ThemeRegistry::default($key) === '' ? '(trống)' : ThemeRegistry::default($key)) ?>”
                                <button type="submit" class="btn btn--sm" form="<?= e($id) ?>-reset"><i class="fa-solid fa-rotate-left"></i> Dùng lại chữ gốc</button>
                            </span>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu chữ</button>
            <a class="btn" href="<?= e($current['preview']) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-eye"></i> Xem trên website</a>
        </div>
    </form>
</div>

<?php // Form khôi phục từng ô chữ: nằm ngoài form chính (form không được lồng nhau), nút "Dùng lại chữ gốc" trỏ tới bằng thuộc tính form= ?>
<?php foreach ($texts as $key => $row): ?>
    <?php if (!$row['isDefault']): ?>
        <form method="post" action="/admin/giao-dien/khoi-phuc" id="<?= e($anchor($key)) ?>-reset" hidden
              data-confirm="Dùng lại chữ gốc cho &quot;<?= e($row['field']['label']) ?>&quot;? Chữ đang sửa sẽ mất." data-confirm-label="Khôi phục">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($key) ?>">
        </form>
    <?php endif ?>
<?php endforeach ?>
<?php endif ?>
