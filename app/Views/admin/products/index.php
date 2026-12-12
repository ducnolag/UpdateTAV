<?php
use App\Core\View;

/**
 * @var App\Models\Product[] $products
 * @var int         $total
 * @var int         $page
 * @var int         $totalPages
 * @var string      $sort
 * @var string      $keyword
 * @var int|null    $categoryId
 * @var string|null $status
 * @var array<int, array{category: App\Models\Category, depth: int}> $tree
 * @var array<string, string> $sorts
 * @var array<string, string> $statuses
 * @var bool        $canManage  chủ tiệm: được thêm/sửa/xoá (màn này chỉ chủ tiệm vào được)
 */
$badges = ['available' => 'badge--green', 'sold_out' => 'badge--amber', 'hidden' => ''];
$statusHints = [
    'available' => 'Khách thấy và đặt được món này.',
    'sold_out'  => 'Hệ thống tự bật khi nguyên liệu trong định mức không đủ cho một phần; khách thấy nhưng không đặt được. Tự về "Đang bán" khi nhập hàng hoặc kiểm kho làm tồn đủ lại.',
    'hidden'    => 'Chủ tiệm đã ẩn món: khách không thấy và không đặt được. Mở bán lại ở trang sửa món.',
];
$filtered = $keyword !== '' || $categoryId !== null || $status !== null;
$query  = ['q' => $keyword, 'danh-muc' => $categoryId, 'trang-thai' => $status, 'sap-xep' => $sort === 'moi-nhat' ? null : $sort];
// Sau khi xoá/đổi trạng thái thì quay lại đúng trang đang xem
$back   = '/admin/san-pham';
$params = array_filter($query + ['trang' => $page > 1 ? $page : null], function ($v): bool { return $v !== null && $v !== ''; });
if ($params) {
    $back .= '?' . http_build_query($params);
}
?>
<div class="page-head">
    <div>
        <h2>Sản phẩm</h2>
        <p>"Tạm hết" / "Đang bán" do hệ thống tự chuyển theo tồn nguyên liệu trong định mức của món; không bật tay. Món chưa có định mức thì không tự chuyển "Tạm hết".</p>
    </div>
    <?php if ($canManage): ?>
        <div class="page-head__actions">
            <a class="btn" href="/admin/san-pham/cap-nhat-gia"><i class="fa-solid fa-tags"></i> Cập nhật giá</a>
            <a class="btn" href="/admin/san-pham/nhap-gia-csv"><i class="fa-solid fa-file-csv"></i> Nhập giá từ CSV</a>
            <a class="btn" href="/admin/san-pham/xuat-csv<?= e(($qs = http_build_query(array_filter($query, static function ($v): bool { return $v !== null && $v !== ''; }))) === '' ? '' : '?' . $qs) ?>" data-export><i class="fa-solid fa-file-export"></i> Xuất CSV</a>
            <a class="btn btn--primary" href="/admin/san-pham/them"><i class="fa-solid fa-plus"></i> Thêm sản phẩm</a>
        </div>
    <?php endif ?>
</div>

<form class="toolbar" method="get" action="/admin/san-pham">
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Tên món, mã món hoặc slug" value="<?= e($keyword) ?>">
    </div>
    <div class="field">
        <label for="filterCategory">Danh mục</label>
        <select class="select" id="filterCategory" name="danh-muc">
            <option value="">Tất cả</option>
            <?php foreach ($tree as $node): ?>
                <option value="<?= e($node['category']->id) ?>" <?= $categoryId === $node['category']->id ? 'selected' : '' ?>>
                    <?= e(str_repeat('— ', $node['depth']) . $node['category']->name) ?>
                </option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="field">
        <label for="filterStatus">Trạng thái</label>
        <select class="select" id="filterStatus" name="trang-thai">
            <option value="">Tất cả</option>
            <?php foreach ($statuses as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $status === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="field">
        <label for="filterSort">Sắp xếp</label>
        <select class="select" id="filterSort" name="sap-xep">
            <?php foreach ($sorts as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $sort === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-filter"></i> Lọc</button>
    <?php if ($keyword !== '' || $categoryId !== null || $status !== null || $sort !== 'moi-nhat'): ?>
        <a class="btn" href="/admin/san-pham">Bỏ lọc</a>
    <?php endif ?>
</form>

<div class="card">
    <?php if (!$products): ?>
        <div class="empty">
            <i class="fa-solid fa-bowl-food"></i>
            <?php if ($filtered): ?>
                <p>Không có món nào khớp bộ lọc. Thử từ khoá khác hoặc bỏ bớt điều kiện lọc.</p>
                <a class="btn" href="/admin/san-pham">Bỏ lọc</a>
            <?php else: ?>
                <p>Chưa có món nào trong thực đơn.</p>
                <?php if ($canManage): ?>
                    <a class="btn btn--primary" href="/admin/san-pham/them">Thêm món đầu tiên</a>
                <?php endif ?>
            <?php endif ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--fit">
                <thead>
                <tr>
                    <th style="width:60px">Ảnh</th>
                    <th>Mã món</th>
                    <th>Tên món</th>
                    <th class="hide-sm">Danh mục</th>
                    <th class="num">Giá bán</th>
                    <th class="num hide-sm">Đã bán</th>
                    <th>Trạng thái</th>
                    <?php if ($canManage): ?><th class="actions">Thao tác</th><?php endif ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><img class="table__thumb" src="<?= e($product->imageUrl ?: '/assets/logo.svg') ?>" alt="" loading="lazy"></td>
                        <td class="nowrap"><?= $product->sku !== null ? '<code>' . e($product->sku) . '</code>' : '—' ?></td>
                        <td>
                            <?php if ($canManage): ?>
                                <a class="table__title" href="/admin/san-pham/<?= e($product->id) ?>/sua"><?= e($product->name) ?></a>
                            <?php else: ?>
                                <span class="table__title"><?= e($product->name) ?></span>
                            <?php endif ?>
                            <?php if ($product->isCombo): ?><span class="badge badge--orange">Combo</span><?php endif ?>
                            <br><small class="hide-sm"><?= e($product->slug) ?></small>
                        </td>
                        <td class="hide-sm"><?= e($product->categoryName) ?></td>
                        <td class="num">
                            <?= e(money($product->price)) ?>
                            <?php if ($product->isOnSale()): ?><br><span class="price-old"><?= e(money($product->priceOld)) ?></span><?php endif ?>
                        </td>
                        <td class="num hide-sm"><?= e(number_format($product->soldCount, 0, ',', '.')) ?></td>
                        <td>
                            <span class="badge <?= e($badges[$product->status] ?? '') ?>" id="status-<?= e($product->id) ?>" title="<?= e($statusHints[$product->status] ?? '') ?>">
                                <?= e($statuses[$product->status] ?? $product->status) ?>
                            </span>
                        </td>
                        <?php if ($canManage): ?>
                            <td class="actions">
                                <?php if ($product->status !== 'hidden'): ?>
                                    <a class="btn btn--sm btn--icon hide-sm" href="<?= e($product->url()) ?>" target="_blank" rel="noopener" title="Xem trên website">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                <?php endif ?>
                                <a class="btn btn--sm" href="/admin/san-pham/<?= e($product->id) ?>/sua" title="Sửa"><i class="fa-solid fa-pen"></i><span class="hide-sm"> Sửa</span></a>
                                <form class="inline-form" method="post" action="/admin/san-pham/<?= e($product->id) ?>/xoa"
                                      data-confirm="Xoá sản phẩm &quot;<?= e($product->name) ?>&quot;? Món đã có trong đơn hàng, có trong đợt flash sale hoặc đang ghép với món trên sàn sẽ chỉ được chuyển sang &quot;Đang ẩn&quot;; món chưa dùng ở đâu sẽ bị xoá hẳn, không hoàn tác được."
                                      data-confirm-label="Xoá">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_back" value="<?= e($back) ?>">
                                    <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/san-pham', 'query' => $query, 'unit' => 'sản phẩm',
        ]) ?>
    </div>
</div>
