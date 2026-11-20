<?php
/**
 * Danh sách món và số nguyên liệu trong định mức; bấm vào món để sửa định mức.
 *
 * @var array[] $products id, name, status, category_name, recipe_count
 */
$withRecipe = count(array_filter($products, function (array $p): bool { return (int) $p['recipe_count'] > 0; }));
?>
<div class="page-head">
    <div>
        <h2>Định mức món</h2>
        <p>Mỗi phần của món dùng bao nhiêu nguyên liệu. Đơn hoàn tất tự trừ kho theo định mức, và giá vốn ước tính cũng dựa trên đây.
            Đã có định mức: <strong><?= e($withRecipe) ?>/<?= e(count($products)) ?></strong> món.</p>
    </div>
</div>

<div class="card">
    <div class="toolbar">
        <div class="field field--grow">
            <label for="recipeFilter">Lọc theo tên</label>
            <input class="input" type="search" id="recipeFilter" placeholder="Gõ tên món…" data-filter-table="#recipeTable" autocomplete="off">
        </div>
    </div>
    <div class="table-wrap">
        <table class="table" id="recipeTable">
            <thead><tr><th>Món</th><th>Danh mục</th><th class="num">Nguyên liệu</th><th class="actions">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr data-filter-text="<?= e(mb_strtolower($p['name'])) ?>">
                    <td><span class="table__title"><?= e($p['name']) ?></span><?php if ($p['status'] === 'hidden'): ?> <span class="badge">Đang ẩn</span><?php endif ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td class="num"><?= (int) $p['recipe_count'] > 0 ? e($p['recipe_count']) : '<span class="muted">Chưa có</span>' ?></td>
                    <td class="actions"><a class="btn btn--sm" href="/admin/kho/dinh-muc/<?= e($p['id']) ?>"><i class="fa-solid fa-pen"></i> Định mức</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<script src="/js/admin-inventory.js" defer></script>
