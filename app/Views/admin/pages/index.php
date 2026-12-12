<?php
/**
 * Trang thông tin (UC-6.6): danh sách các trang Chính sách, Hướng dẫn chủ tiệm sửa được, và nơi sửa các trang còn lại.
 *
 * @var array<int, array{key: string, path: string, section: string, sectionLabel: string, title: string,
 *                       customized: string[], updatedAt: ?string, updatedBy: ?string}> $pages  ContentPageService::list()
 */

// Các trang thông tin khác đã có màn hình sửa riêng: gom về đây để chủ tiệm tìm một chỗ là thấy
$elsewhere = [
    ['Giới thiệu',           '/gioi-thieu',           'Chữ và ảnh sửa ở Giao diện, thẻ "Giới thiệu"',         '/admin/giao-dien?nhom=gioi-thieu'],
    ['Khuyến mãi',           '/khuyen-mai',           'Tiêu đề, ảnh sửa ở Giao diện; danh sách tự lấy chương trình và mã đang chạy', '/admin/giao-dien?nhom=trang-khac'],
    ['Phương thức mua hàng', '/phuong-thuc-mua-hang', 'Ảnh minh hoạ sửa ở Giao diện, thẻ "Khuyến mãi, mua hàng"', '/admin/giao-dien?nhom=trang-khac'],
];
?>
<?php App\Core\View::partial('admin/partials/theme_tabs', ['themeTab' => 'pages']) ?>
<div class="page-head">
    <div>
        <h2>Trang thông tin</h2>
        <p>Sửa tiêu đề, mô tả cho Google và nội dung của các trang Chính sách, Hướng dẫn. Trang chưa sửa dùng nội dung gốc của website.</p>
    </div>
    <div class="page-head__actions"><a class="btn btn--primary" href="/admin/trang-thong-tin/them"><i class="fa-solid fa-plus"></i> Thêm trang thông tin</a></div>
</div>

<form class="card" method="post" action="/admin/trang-thong-tin/sap-xep">
    <?= csrf_field() ?>
    <div class="card__head"><p>Số nhỏ hiển thị trước trong từng nhóm ở chân trang.</p><button class="btn btn--primary" type="submit">Lưu thứ tự</button></div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Trang</th>
                <th>Nhóm</th>
                <th>Thứ tự</th>
                <th>Trạng thái</th>
                <th>Sửa lần cuối</th>
                <th class="actions">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pages as $pageIndex => $page): ?>
                <tr>
                    <td>
                        <a class="table__title" href="/admin/trang-thong-tin/<?= e($page['key']) ?>"><?= e($page['title']) ?></a>
                        <div class="muted"><?= e($page['path']) ?></div>
                    </td>
                    <td><?= e($page['sectionLabel']) ?></td>
                    <td><input class="input" type="number" name="order[<?= e($page['key']) ?>]" value="<?= e($page['sortOrder']) ?>" min="0" max="9999" required aria-label="Thứ tự <?= e($page['title']) ?>" style="width: 90px"></td>
                    <td>
                        <?php if ($page['isHidden']): ?>
                            <span class="badge">Đã gỡ khỏi website</span>
                        <?php elseif ($page['customized']): ?>
                            <span class="badge badge--green">Đã sửa</span>
                            <span class="muted"><?= e(implode(', ', $page['customized'])) ?></span>
                        <?php else: ?>
                            <span class="badge">Mặc định</span>
                        <?php endif ?>
                    </td>
                    <td>
                        <?php if ($page['updatedAt'] !== null): ?>
                            <?= e(date('d/m/Y H:i', strtotime($page['updatedAt']))) ?>
                            <?php if ($page['updatedBy'] !== null): ?><div class="muted"><?= e($page['updatedBy']) ?></div><?php endif ?>
                        <?php else: ?>
                            <span class="muted">Chưa sửa</span>
                        <?php endif ?>
                    </td>
                    <td class="actions">
                        <a class="btn btn--sm" href="/admin/trang-thong-tin/<?= e($page['key']) ?>"><i class="fa-solid fa-pen"></i> Sửa</a>
                        <?php if (!$page['isHidden']): ?><a class="btn btn--sm" href="<?= e($page['path']) ?>" target="_blank" rel="noopener" title="Xem trên website"><i class="fa-solid fa-eye"></i></a><?php endif ?>
                        <?php if ($page['isNewPage']): ?><button class="btn btn--sm" type="submit" form="delete-page-<?= e($pageIndex) ?>"><i class="fa-solid fa-trash"></i> Xoá</button><?php endif ?>
                        <?php if (!$page['isNewPage']): ?><button class="btn btn--sm" type="submit" form="visibility-page-<?= e($pageIndex) ?>"><?= $page['isHidden'] ? 'Hiện lại' : 'Gỡ khỏi web' ?></button><?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</form>
<?php foreach ($pages as $pageIndex => $page): ?>
    <?php if ($page['isNewPage']): ?>
        <form method="post" id="delete-page-<?= e($pageIndex) ?>" action="/admin/trang-thong-tin/<?= e($page['key']) ?>/xoa" data-confirm="Xoá trang &quot;<?= e($page['title']) ?>&quot;? Trang sẽ bị gỡ khỏi website và không thể hoàn tác." data-confirm-label="Xoá"><?= csrf_field() ?></form>
    <?php else: ?>
        <form method="post" id="visibility-page-<?= e($pageIndex) ?>" action="/admin/trang-thong-tin/<?= e($page['key']) ?>/<?= $page['isHidden'] ? 'hien-lai' : 'go' ?>"<?php if (!$page['isHidden']): ?> data-confirm="Gỡ trang &quot;<?= e($page['title']) ?>&quot; khỏi website? Bạn có thể hiện lại trong danh sách này." data-confirm-label="Gỡ trang"<?php endif ?>><?= csrf_field() ?></form>
    <?php endif ?>
<?php endforeach ?>

<div class="card">
    <div class="card__head">
        <div>
            <h3>Các trang thông tin khác</h3>
            <p>Những trang này có bố cục riêng (ảnh, khối giới thiệu, danh sách ưu đãi) nên sửa ở màn hình Giao diện.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <tbody>
            <?php foreach ($elsewhere as [$name, $path, $where, $href]): ?>
                <tr>
                    <td>
                        <span class="table__title"><?= e($name) ?></span>
                        <div class="muted"><?= e($path) ?></div>
                    </td>
                    <td><?= e($where) ?></td>
                    <td class="actions">
                        <a class="btn btn--sm" href="<?= e($href) ?>"><i class="fa-solid fa-palette"></i> Mở Giao diện</a>
                        <a class="btn btn--sm" href="<?= e($path) ?>" target="_blank" rel="noopener" title="Xem trên website"><i class="fa-solid fa-eye"></i></a>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
