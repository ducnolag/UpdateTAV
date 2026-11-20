<?php
use App\Core\View;

/**
 * @var App\Models\Review[] $reviews
 * @var int   $total
 * @var int   $page
 * @var int   $totalPages
 * @var array $filter  keyword, rating, visible, sort
 */
$query = array_filter([
    'q'        => $filter['keyword'],
    'sao'      => $filter['rating'],
    'hien-thi' => $filter['visible'],
    'sap-xep'  => $filter['sort'] !== 'newest' ? $filter['sort'] : null,
], function ($v): bool { return $v !== null && $v !== ''; });
$back  = '/admin/danh-gia' . ($query || $page > 1 ? '?' . http_build_query($query + ($page > 1 ? ['trang' => $page] : [])) : '');
$stars = function (int $n): string { return str_repeat('★', $n) . str_repeat('☆', 5 - $n); };
?>
<div class="page-head">
    <div>
        <h2>Đánh giá</h2>
        <p>Đánh giá của khách sau khi đơn hoàn tất. Ẩn đánh giá thì điểm trung bình của món được tính lại ngay.</p>
    </div>
</div>

<form class="toolbar" method="get" action="/admin/danh-gia">
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Tên món, tên khách, mã đơn, nội dung" value="<?= e($filter['keyword']) ?>">
    </div>
    <div class="field">
        <label for="sao">Số sao</label>
        <select class="select" id="sao" name="sao">
            <option value="">Tất cả</option>
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>"<?= $filter['rating'] === $i ? ' selected' : '' ?>><?= $i ?> sao</option>
            <?php endfor ?>
        </select>
    </div>
    <div class="field">
        <label for="hien-thi">Hiển thị</label>
        <select class="select" id="hien-thi" name="hien-thi">
            <option value="">Tất cả</option>
            <option value="1"<?= $filter['visible'] === '1' ? ' selected' : '' ?>>Đang hiện</option>
            <option value="0"<?= $filter['visible'] === '0' ? ' selected' : '' ?>>Đã ẩn</option>
        </select>
    </div>
    <div class="field">
        <label for="sap-xep">Sắp xếp</label>
        <select class="select" id="sap-xep" name="sap-xep">
            <?php foreach (['newest' => 'Mới nhất', 'oldest' => 'Cũ nhất', 'low' => 'Ít sao trước', 'high' => 'Nhiều sao trước'] as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $filter['sort'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-filter"></i> Lọc</button>
    <?php if ($query): ?><a class="btn" href="/admin/danh-gia">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$reviews): ?>
        <div class="empty">
            <i class="fa-solid fa-star"></i>
            <p><?= $query ? 'Không có đánh giá nào khớp bộ lọc.' : 'Chưa có đánh giá nào.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Món</th>
                    <th>Khách</th>
                    <th>Đánh giá</th>
                    <th>Đơn</th>
                    <th>Ngày</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($reviews as $review): ?>
                    <tr class="<?= $review->isVisible ? '' : 'is-muted' ?>">
                        <td><a class="table__title" href="/san-pham/<?= e(rawurlencode((string) $review->productSlug)) ?>" target="_blank" rel="noopener"><?= e($review->productName) ?></a></td>
                        <td><?= e($review->userName) ?><br><small><?= e($review->userEmail) ?></small></td>
                        <td class="review-cell">
                            <span class="review-stars" aria-label="<?= e($review->rating) ?> sao"><?= e($stars($review->rating)) ?></span>
                            <?php if ($review->comment !== ''): ?><br><small><?= nl2br(e($review->comment)) ?></small><?php endif ?>
                        </td>
                        <td><a href="/admin/don-hang/<?= e($review->orderId) ?>"><?= e($review->orderCode) ?></a></td>
                        <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($review->createdAt))) ?></td>
                        <td><span class="badge <?= $review->isVisible ? 'badge--green' : '' ?>"><?= $review->isVisible ? 'Đang hiện' : 'Đã ẩn' ?></span></td>
                        <td class="actions">
                            <form class="inline-form" method="post" action="/admin/danh-gia/<?= e($review->id) ?>/an-hien">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <input type="hidden" name="visible" value="<?= $review->isVisible ? '0' : '1' ?>">
                                <button type="submit" class="btn btn--sm"><?= $review->isVisible ? '<i class="fa-solid fa-eye-slash"></i> Ẩn' : '<i class="fa-solid fa-eye"></i> Hiện' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/danh-gia', 'query' => $query, 'unit' => 'đánh giá',
        ]) ?>
    </div>
</div>
