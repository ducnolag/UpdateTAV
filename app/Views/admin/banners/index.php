<?php
/**
 * @var App\Models\Banner[]   $banners
 * @var string                $type  '' (tất cả), 'slide' hoặc 'popup'
 * @var array<string, string> $types
 * @var int|null              $shownPopupId popup đang hiện cho khách (bật, thứ tự nhỏ nhất)
 */
$shownPopupId = $shownPopupId ?? null;
$bannerUrl = static function (string $type): string {
    $query = ['nhom' => 'trang-chu'];
    if ($type !== '') { $query['loai-banner'] = $type; }
    return '/admin/giao-dien?' . http_build_query($query) . '#banner';
};
$back = $bannerUrl($type);
?>
<?php if (empty($embedded)): ?><?php App\Core\View::partial('admin/partials/theme_tabs', ['themeTab' => 'trang-chu']) ?><?php endif ?>
<div class="page-head" id="banner">
    <div>
        <h2>Banner</h2>
        <p>Ảnh trình chiếu đầu trang chủ và popup quảng cáo. Popup chỉ dùng banner đang bật có thứ tự nhỏ nhất, mỗi khách thấy tối đa một lần mỗi ngày.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/banner/them"><i class="fa-solid fa-plus"></i> Thêm banner</a>
    </div>
</div>

<div class="card">
    <?php if (!$banners): ?>
        <div class="empty">
            <i class="fa-solid fa-images"></i>
            <?php if ($type === 'slide'): ?>
                <p>Chưa có ảnh trình chiếu nào cho trang chủ.</p>
            <?php elseif ($type === 'popup'): ?>
                <p>Chưa có popup nào. Khách sẽ không thấy popup quảng cáo.</p>
            <?php else: ?>
                <p>Chưa có banner nào.</p>
            <?php endif ?>
            <a class="btn btn--primary" href="/admin/banner/them<?= $type !== '' ? '?' . e(http_build_query(['loai' => $type])) : '' ?>">Thêm <?= $type !== '' ? e(mb_strtolower($types[$type])) : 'banner' ?></a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Ảnh</th>
                    <th>Tiêu đề</th>
                    <th>Loại</th>
                    <th>Liên kết</th>
                    <th class="num">Thứ tự</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php $previousType = null; foreach ($banners as $banner): ?>
                    <?php if ($banner->type !== $previousType): $previousType = $banner->type; ?>
                        <tr><th colspan="7" scope="rowgroup"><?= e($types[$banner->type] ?? $banner->type) ?></th></tr>
                    <?php endif ?>
                    <tr>
                        <td><img src="<?= e($banner->imageUrl) ?>" alt="" style="width:120px;height:60px;object-fit:cover;border-radius:6px" loading="lazy"></td>
                        <td><a class="table__title" href="/admin/banner/<?= e($banner->id) ?>/sua"><?= e($banner->title !== '' ? $banner->title : '(không tiêu đề)') ?></a></td>
                        <td><?= e($banner->typeLabel()) ?></td>
                        <td><?= $banner->link !== '' ? '<code>' . e($banner->link) . '</code>' : '<span class="muted">Không có</span>' ?></td>
                        <td class="num"><?= e($banner->sortOrder) ?></td>
                        <td>
                            <span class="badge <?= $banner->isActive ? 'badge--green' : '' ?>"><?= $banner->isActive ? 'Đang bật' : 'Đang tắt' ?></span>
                            <?php if ($banner->type === 'popup'): ?>
                                <?php if ($banner->id === $shownPopupId): ?>
                                    <br><span class="badge badge--blue">Đang hiện cho khách</span>
                                <?php elseif ($banner->isActive): ?>
                                    <br><small class="muted">Chưa hiện: chỉ popup bật có thứ tự nhỏ nhất được hiện.</small>
                                <?php endif ?>
                            <?php endif ?>
                        </td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/banner/<?= e($banner->id) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <form class="inline-form" method="post" action="/admin/banner/<?= e($banner->id) ?>/xoa"
                                  data-confirm="<?= e($banner->id === $shownPopupId ? 'Xoá popup đang hiện cho khách? Popup bật kế tiếp (nếu có) sẽ hiện thay. Thao tác này không hoàn tác được.' : ($banner->type === 'slide' && $banner->isActive ? 'Xoá ảnh trình chiếu này? Ảnh sẽ biến mất khỏi trang chủ ngay. Thao tác này không hoàn tác được.' : 'Xoá banner này? Thao tác này không hoàn tác được.')) ?>" data-confirm-label="Xoá">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
