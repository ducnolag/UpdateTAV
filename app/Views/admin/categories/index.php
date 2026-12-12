<?php
/** @var array<int, array{category: App\Models\Category, depth: int}> $tree */
?>
<div class="page-head">
    <div>
        <h2>Danh mục sản phẩm</h2>
        <p>Danh mục đang tắt và các món bên trong sẽ không hiện trên website. Chỉ xoá được danh mục không còn món, không còn danh mục con và không dùng trong khuyến mãi; muốn ngừng bán tạm thời thì tắt danh mục.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/danh-muc/them"><i class="fa-solid fa-plus"></i> Thêm danh mục</a>
    </div>
</div>

<div class="card">
    <?php if (!$tree): ?>
        <div class="empty">
            <i class="fa-solid fa-layer-group"></i>
            <p>Chưa có danh mục nào.</p>
            <a class="btn btn--primary" href="/admin/danh-muc/them">Thêm danh mục đầu tiên</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th style="width:60px">Ảnh</th>
                    <th>Tên danh mục</th>
                    <th>Đường dẫn (slug)</th>
                    <th class="num">Thứ tự</th>
                    <th class="num">Số món</th>
                    <th class="num">Danh mục con</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tree as $node): ?>
                    <?php $category = $node['category']; ?>
                    <tr>
                        <td>
                            <?php if ($category->imageUrl): ?>
                                <img class="table__thumb" src="<?= e($category->imageUrl) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="table__thumb"></span>
                            <?php endif ?>
                        </td>
                        <td>
                            <span style="padding-left: <?= e($node['depth'] * 22) ?>px">
                                <?php if ($node['depth'] > 0): ?><span class="muted">└</span><?php endif ?>
                                <a class="table__title" href="/admin/danh-muc/<?= e($category->id) ?>/sua"><?= e($category->name) ?></a>
                            </span>
                        </td>
                        <td class="muted"><?= e($category->slug) ?></td>
                        <td class="num"><?= e($category->sortOrder) ?></td>
                        <td class="num">
                            <a href="/admin/san-pham?danh-muc=<?= e($category->id) ?>"><?= e($category->productCount) ?></a>
                        </td>
                        <td class="num"><?= $category->childCount > 0 ? e($category->childCount) : '<span class="muted">0</span>' ?></td>
                        <td>
                            <?php if ($category->isActive): ?>
                                <span class="badge badge--green">Đang bật</span>
                            <?php else: ?>
                                <span class="badge" title="Khách không thấy danh mục này và <?= e($category->productCount) ?> món bên trong.">Đang tắt</span>
                            <?php endif ?>
                        </td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/danh-muc/<?= e($category->id) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <?php
                            $blockers = [];
                            if ($category->productCount > 0) {
                                $blockers[] = 'còn ' . $category->productCount . ' sản phẩm';
                            }
                            if ($category->childCount > 0) {
                                $blockers[] = 'còn ' . $category->childCount . ' danh mục con';
                            }
                            ?>
                            <?php if ($blockers): ?>
                                <?php $why = 'Không thể xoá danh mục "' . $category->name . '" vì ' . implode(' và ', $blockers)
                                    . '. Hãy chuyển sản phẩm, danh mục con sang danh mục khác hoặc tắt danh mục.'; ?>
                                <span class="inline-form" title="<?= e($why) ?>">
                                    <button type="button" class="btn btn--sm btn--danger" disabled aria-label="<?= e($why) ?>"><i class="fa-solid fa-trash"></i></button>
                                </span>
                            <?php else: ?>
                                <form class="inline-form" method="post" action="/admin/danh-muc/<?= e($category->id) ?>/xoa"
                                      data-confirm="Xoá danh mục &quot;<?= e($category->name) ?>&quot;? Danh mục không còn món và danh mục con. Thao tác này không hoàn tác được."
                                      data-confirm-label="Xoá">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
