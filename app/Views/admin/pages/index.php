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
<div class="page-head">
    <div>
        <h2>Trang thông tin</h2>
        <p>Sửa tiêu đề, mô tả cho Google và nội dung của các trang Chính sách, Hướng dẫn. Trang chưa sửa dùng nội dung gốc của website.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Trang</th>
                <th>Nhóm</th>
                <th>Trạng thái</th>
                <th>Sửa lần cuối</th>
                <th class="actions">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pages as $page): ?>
                <tr>
                    <td>
                        <a class="table__title" href="/admin/trang-thong-tin/<?= e($page['key']) ?>"><?= e($page['title']) ?></a>
                        <div class="muted"><?= e($page['path']) ?></div>
                    </td>
                    <td><?= e($page['sectionLabel']) ?></td>
                    <td>
                        <?php if ($page['customized']): ?>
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
                        <a class="btn btn--sm" href="<?= e($page['path']) ?>" target="_blank" rel="noopener" title="Xem trên website"><i class="fa-solid fa-eye"></i></a>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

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
