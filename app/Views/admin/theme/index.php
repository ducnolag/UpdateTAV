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
$legacyFounderNames = [];
foreach ($rows as $key => $row) {
    if (preg_match('/^home\.founders\.[1-4]\.(name|photo)$/', $key, $match)) {
        if ($match[1] === 'name') { $legacyFounderNames[$key] = $row; }
        unset($images[$key], $texts[$key]);
    }
}
$anchor  = static function (string $key): string { return 'f-' . str_replace('.', '-', $key); };
$maxMb   = ImageStorage::MAX_BYTES / 1048576;

// Các ảnh khác của website đã có màn hình sửa riêng: gom về đây để chủ tiệm tìm một chỗ là thấy
$elsewhere = [
    ['fa-bowl-food',   'Ảnh món',                             'Sản phẩm',  '/admin/san-pham'],
    ['fa-layer-group', 'Ảnh danh mục (thực đơn, menu, trang đăng nhập)', 'Danh mục', '/admin/danh-muc'],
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

<?php App\Core\View::partial('admin/partials/theme_tabs', ['themeTab' => $group]) ?>

<p class="muted theme-intro"><?= e($current['intro']) ?></p>

<?php if ($group === 'trang-chu'): ?>
<?php App\Core\View::partial('admin/banners/index', ['banners' => $banners, 'type' => '', 'types' => $bannerTypes, 'shownPopupId' => $shownPopupId, 'embedded' => true]) ?>
<section class="card" id="nguoi-lap-tiem">
    <div class="card__head"><div><h3>Người lập tiệm</h3><p>Danh sách xuất hiện ở trang chủ và trang Giới thiệu. Số thứ tự nhỏ hiển thị trước.</p></div></div>
    <div class="card__body">
        <?php if (!$founders): ?><p>Chưa có người lập tiệm.</p><?php endif ?>
        <?php foreach ($founders as $founder): ?>
            <div class="card">
                <form method="post" action="/admin/giao-dien/nguoi-lap-tiem/<?= e($founder['id']) ?>/sua" enctype="multipart/form-data" class="card__body">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <?php if (!empty($founder['image_url'])): ?><div class="field"><img src="<?= e($founder['image_url']) ?>" alt="" width="90" height="90" style="object-fit:cover;border-radius:50%"></div><?php endif ?>
                        <div class="field"><label for="founder-name-<?= e($founder['id']) ?>">Tên</label><input class="input" id="founder-name-<?= e($founder['id']) ?>" name="name" value="<?= e($founder['name']) ?>" maxlength="50" required></div>
                        <div class="field"><label for="founder-order-<?= e($founder['id']) ?>">Thứ tự</label><input class="input" id="founder-order-<?= e($founder['id']) ?>" name="sort_order" type="number" min="0" max="9999" value="<?= e($founder['sort_order']) ?>" required></div>
                        <div class="field"><label for="founder-image-<?= e($founder['id']) ?>">Thay ảnh</label><input class="input" id="founder-image-<?= e($founder['id']) ?>" name="image" type="file" accept="image/jpeg,image/png,image/webp"></div>
                    </div><button class="btn btn--primary btn--sm" type="submit">Lưu</button>
                </form>
                <form class="card__foot" method="post" action="/admin/giao-dien/nguoi-lap-tiem/<?= e($founder['id']) ?>/xoa" data-confirm="Xoá &quot;<?= e($founder['name']) ?>&quot; khỏi danh sách người lập tiệm?" data-confirm-label="Xoá"><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit">Xoá người này</button></form>
            </div>
        <?php endforeach ?>
        <details><summary><strong>Thêm người lập tiệm</strong></summary>
            <form method="post" action="/admin/giao-dien/nguoi-lap-tiem/them" enctype="multipart/form-data">
                <?= csrf_field() ?><div class="form-grid">
                    <div class="field"><label for="founder-new-name">Tên</label><input class="input" id="founder-new-name" name="name" maxlength="50" required></div>
                    <div class="field"><label for="founder-new-order">Thứ tự</label><input class="input" id="founder-new-order" name="sort_order" type="number" min="0" max="9999" value="100" required></div>
                    <div class="field"><label for="founder-new-image">Ảnh (không bắt buộc)</label><input class="input" id="founder-new-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"></div>
                </div><p class="field__hint">Ảnh JPG, PNG hoặc WebP, tối đa 3 MB.</p><button class="btn btn--primary" type="submit">Thêm người</button>
            </form>
        </details>
    </div>
</section>
<div class="card" id="nhan-trang-chu">
    <div class="card__head"><div><h3>Nhãn món trên trang chủ</h3>
        <p>Chọn các nhóm món muốn giới thiệu. Mỗi nhãn có món đang hiển thị sẽ xuất hiện thành một mục riêng trên trang chủ.</p></div></div>
    <?php if ($homeTags): ?>
        <form method="post" action="/admin/giao-dien/nhan-trang-chu">
            <?= csrf_field() ?>
            <div class="card__body">
                <div class="form-grid">
                    <?php foreach ($homeTags as $homeTag): ?>
                        <label class="check">
                            <input type="hidden" name="shown_tags[]" value="<?= e($homeTag['id']) ?>">
                            <input type="checkbox" name="home_tags[]" value="<?= e($homeTag['id']) ?>" <?= !empty($homeTag['show_home']) ? 'checked' : '' ?>>
                            <?= e($homeTag['name']) ?> <span class="muted">(<?= e($homeTag['product_count']) ?> món)</span>
                        </label>
                    <?php endforeach ?>
                </div>
            </div>
            <div class="card__foot"><button type="submit" class="btn btn--primary">Lưu nhãn trang chủ</button></div>
        </form>
    <?php else: ?>
        <div class="card__body"><p>Chưa có nhãn món. <a href="/admin/nhan">Tạo nhãn món</a> trước khi chọn hiển thị.</p></div>
    <?php endif ?>
</div>
<?php endif ?>

<?php if ($group === 'trang-khac'): ?>
<div class="card" id="anh-uu-dai">
    <div class="card__head"><div><h3>Ảnh từng ưu đãi</h3>
        <p>Chọn ảnh riêng cho chương trình khuyến mãi, mã giảm giá hoặc đợt Flash sale. Ảnh xuất hiện trên trang Khuyến mãi khi ưu đãi đủ điều kiện hiển thị. JPG, PNG hoặc WebP; tối đa 3 MB.</p></div></div>
    <div class="card__body">
        <?php foreach (['promotion' => 'Khuyến mãi tự động', 'coupon' => 'Mã giảm giá', 'flash' => 'Flash sale'] as $type => $label): ?>
            <details>
                <summary><strong><?= e($label) ?></strong> · <?= count($offerImages[$type] ?? []) ?> mục</summary>
                <?php if (empty($offerImages[$type])): ?><p class="field__hint">Chưa có ưu đãi nào.</p><?php else: ?>
                    <?php
                    $groupMap = $offerGroups[$type] ?? [];
                    $offerNames = [];
                    foreach ($offerImages[$type] as $item) $offerNames[(int) $item['id']] = $item['name'];
                    $freeOffers = array_values(array_filter($offerImages[$type], static fn ($item) => !isset($groupMap[(int) $item['id']])));
                    ?>
                    <?php if (count($freeOffers) >= 2): ?>
                        <details><summary>Gộp ưu đãi cùng loại</summary>
                            <form method="post" action="/admin/giao-dien/anh-uu-dai/gop" data-confirm="Gộp cách hiển thị? Trang khách chỉ dùng ảnh, nội dung và đường dẫn của mục gốc. Quy tắc áp dụng từng ưu đãi vẫn giữ nguyên." data-confirm-label="Gộp hiển thị">
                                <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>">
                                <div class="field"><label for="offer-root-<?= e($type) ?>">Ưu đãi gốc</label>
                                    <select class="select" id="offer-root-<?= e($type) ?>" name="root_id" required><option value="">— Chọn ưu đãi gốc —</option>
                                        <?php foreach ($freeOffers as $item): ?><option value="<?= e($item['id']) ?>"><?= e($item['name']) ?> (#<?= e($item['id']) ?>)</option><?php endforeach ?>
                                    </select>
                                </div>
                                <p class="field__hint">Chọn thêm ít nhất một mục để gộp. Chỉ nên gộp khi nội dung, điều kiện và thời gian thể hiện ở mục gốc phù hợp với các mục còn lại.</p>
                                <div class="form-grid">
                                    <?php foreach ($freeOffers as $item): ?><label class="check"><input type="checkbox" name="members[]" value="<?= e($item['id']) ?>"> <?= e($item['name']) ?> (#<?= e($item['id']) ?>)</label><?php endforeach ?>
                                </div>
                                <p><button class="btn btn--sm btn--primary" type="submit">Gộp cách hiển thị</button></p>
                            </form>
                        </details>
                    <?php endif ?>
                    <div class="table-wrap"><table class="table"><thead><tr><th>Ưu đãi</th><th>Ảnh tùy chỉnh</th><th>Chọn ảnh</th></tr></thead><tbody>
                    <?php foreach ($offerImages[$type] as $offer): ?>
                        <?php
                        $id = (int) $offer['id'];
                        $root = $groupMap[$id] ?? $id;
                        if ($root !== $id && isset($offerNames[$root])) continue;
                        $groupedNames = [];
                        foreach ($groupMap as $memberId => $rootId) {
                            if ($rootId === $root && $memberId !== $root && $memberId !== $id && isset($offerNames[$memberId])) $groupedNames[] = $offerNames[$memberId] . ' (#' . $memberId . ')';
                        }
                        $offerId = $type . '-' . $id;
                        ?>
                        <tr>
                            <td><strong><?= e($offer['name']) ?></strong><br><small class="muted"><?= e(date('d/m/Y H:i', strtotime($offer['starts_at']))) ?> – <?= e(date('d/m/Y H:i', strtotime($offer['ends_at']))) ?></small>
                                <?php if ($groupedNames): ?><br><small class="field__hint">Gộp với: <?= e(implode(', ', $groupedNames)) ?></small><?php endif ?>
                                <?php if (isset($groupMap[$id])): ?><form method="post" action="/admin/giao-dien/anh-uu-dai/bo-gop" data-confirm="Bỏ gộp nhóm này? Các ưu đãi sẽ hiển thị riêng trở lại." data-confirm-label="Bỏ gộp"><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="root_id" value="<?= e($root) ?>"><button type="submit" class="btn btn--sm">Bỏ gộp</button></form><?php endif ?>
                            </td>
                            <td><?php $offerImage = $offer['image_url'] ?: ($offer['default_image'] ?? null); ?><?php if ($offerImage): ?><img src="<?= e($offerImage) ?>" alt="Ảnh <?= e($offer['name']) ?>" style="width:96px;height:64px;object-fit:cover"><br><small class="muted"><?= !empty($offer['image_url']) ? 'Ảnh tùy chỉnh' : 'Ảnh có sẵn' ?></small><?php else: ?><span class="muted">Chưa có ảnh</span><?php endif ?></td>
                            <td>
                                <form method="post" action="/admin/giao-dien/anh-uu-dai" enctype="multipart/form-data">
                                    <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= e($offer['id']) ?>">
                                    <label class="sr-only" for="offer-image-<?= e($offerId) ?>">Chọn ảnh cho <?= e($offer['name']) ?></label>
                                    <input class="input" type="file" id="offer-image-<?= e($offerId) ?>" name="image" accept="image/jpeg,image/png,image/webp" required>
                                    <button class="btn btn--sm btn--primary" type="submit">Lưu ảnh</button>
                                </form>
                                <?php if (!empty($offer['image_url'])): ?>
                                    <form method="post" action="/admin/giao-dien/anh-uu-dai/xoa" data-confirm="Bỏ ảnh tùy chỉnh của ưu đãi này?" data-confirm-label="Bỏ ảnh">
                                        <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= e($offer['id']) ?>">
                                        <button class="btn btn--sm" type="submit">Bỏ ảnh tùy chỉnh</button>
                                    </form>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody></table></div>
                <?php endif ?>
            </details>
        <?php endforeach ?>
        <p class="field__hint">Khi bỏ ảnh tùy chỉnh, chương trình có thể trở lại ảnh minh họa mặc định; các ưu đãi khác không có ảnh sẽ hiển thị như trước.</p>
    </div>
</div>
<?php endif ?>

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
            <?php if ($group === 'trang-chu' && $key === 'home.founders.1.photo'): ?>
                <div class="card__head"><div><h3>Người lập tiệm</h3><p>Ảnh và nội dung này cũng xuất hiện trên trang Giới thiệu.</p></div></div>
            <?php endif ?>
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
                              data-confirm="Khôi phục mặc định sẽ xoá hẳn ảnh đã tải lên của &quot;<?= e($field['label']) ?>&quot; và website dùng lại ảnh gốc ngay." data-confirm-label="Khôi phục">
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
        <?php foreach ($legacyFounderNames as $key => $row): ?><input type="hidden" name="<?= e(ThemeService::inputName($key)) ?>" value="<?= e($row['value']) ?>"><?php endforeach ?>
        <div class="card__body">
            <div class="form-grid">
                <?php foreach ($texts as $key => $row): ?>
                    <?php if ($group === 'trang-chu' && $key === 'home.founders.title'): ?>
                        <div class="field field--full"><h4>Người lập tiệm</h4><span class="field__hint">Nội dung này cũng xuất hiện trên trang Giới thiệu.</span></div>
                    <?php endif ?>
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
