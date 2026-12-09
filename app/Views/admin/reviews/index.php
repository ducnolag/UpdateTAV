<?php
use App\Core\View;
use App\Models\OrderReview;
use App\Services\Support\BannedWords;

/**
 * Đánh giá theo đơn (UC-4.9). Mặc định mở "Danh sách cần xử lý": đánh giá chứa từ cấm bị chặn và đánh giá 1-2 sao cần liên hệ khách.
 *
 * @var OrderReview[] $reviews
 * @var array<int, string[]> $itemNames  id đơn => tên các món của đơn
 * @var int   $total
 * @var int   $page
 * @var int   $totalPages
 * @var array $filter      view (queue | all), reason (banned | low | ''), state, keyword, rating, sort
 * @var int   $queueCount  số đánh giá đang trong danh sách cần xử lý
 * @var int   $editDays    hạn sửa / đánh giá lại (ngày)
 */
$isQueue = $filter['view'] === 'queue';
$query   = array_filter([
    'xem'        => $isQueue ? null : 'tat-ca',
    'ly-do'      => $filter['reason'],
    'trang-thai' => $filter['state'],
    'q'          => $filter['keyword'],
    'sao'        => $filter['rating'],
    'sap-xep'    => $filter['sort'] !== 'newest' ? $filter['sort'] : null,
], function ($v): bool { return $v !== null && $v !== ''; });
$filtered = array_diff_key($query, ['xem' => 1]) !== [];
$back  = '/admin/danh-gia' . ($query || $page > 1 ? '?' . http_build_query($query + ($page > 1 ? ['trang' => $page] : [])) : '');
$stars = function (int $n): string { return str_repeat('★', $n) . str_repeat('☆', 5 - $n); };
$time  = function (?string $d): string { return $d ? date('H:i d/m/Y', strtotime($d)) : '—'; };
$statusBadge = [OrderReview::STATUS_VISIBLE => 'badge--green', OrderReview::STATUS_PENDING => 'badge--amber', OrderReview::STATUS_HIDDEN => ''];
?>
<div class="page-head">
    <div>
        <h2>Đánh giá</h2>
        <p>Hệ thống tự duyệt: đánh giá không chứa từ cấm hiện ngay. Ở đây tiệm xem lại đánh giá bị chặn do từ cấm và liên hệ khách đánh giá 1–2 sao.
            Tiệm không xoá đánh giá, chỉ ẩn đánh giá vi phạm kèm lý do.</p>
    </div>
</div>

<nav class="tabs" aria-label="Chọn danh sách">
    <a class="tabs__item<?= $isQueue ? ' is-active' : '' ?>" href="/admin/danh-gia">Danh sách cần xử lý <span class="tabs__count"><?= e($queueCount) ?></span></a>
    <a class="tabs__item<?= $isQueue ? '' : ' is-active' ?>" href="/admin/danh-gia?xem=tat-ca">Tất cả đánh giá</a>
</nav>

<form class="toolbar" method="get" action="/admin/danh-gia">
    <?php if (!$isQueue): ?><input type="hidden" name="xem" value="tat-ca"><?php endif ?>
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Tên khách, email, mã đơn, nội dung" value="<?= e($filter['keyword']) ?>">
    </div>
    <div class="field">
        <label for="ly-do">Lý do vào danh sách</label>
        <select class="select" id="ly-do" name="ly-do">
            <option value="">Tất cả</option>
            <option value="banned"<?= $filter['reason'] === 'banned' ? ' selected' : '' ?>>Bị chặn do từ cấm</option>
            <option value="low"<?= $filter['reason'] === 'low' ? ' selected' : '' ?>>1–2 sao cần liên hệ</option>
        </select>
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
    <?php if (!$isQueue): ?>
        <div class="field">
            <label for="trang-thai">Trạng thái</label>
            <select class="select" id="trang-thai" name="trang-thai">
                <option value="">Tất cả</option>
                <?php foreach (['visible' => 'Đang hiện', 'pending' => 'Chờ xem lại', 'hidden' => 'Đang ẩn', 'deleted' => 'Khách đã xoá'] as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $filter['state'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach ?>
            </select>
        </div>
    <?php endif ?>
    <div class="field">
        <label for="sap-xep">Sắp xếp</label>
        <select class="select" id="sap-xep" name="sap-xep">
            <?php foreach (['newest' => 'Mới nhất', 'oldest' => 'Cũ nhất', 'low' => 'Ít sao trước', 'high' => 'Nhiều sao trước'] as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $filter['sort'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-filter"></i> Lọc</button>
    <?php if ($filtered): ?><a class="btn" href="/admin/danh-gia<?= $isQueue ? '' : '?xem=tat-ca' ?>">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$reviews): ?>
        <div class="empty">
            <i class="fa-solid fa-star"></i>
            <p><?= $filtered ? 'Không có đánh giá nào khớp bộ lọc.' : ($isQueue ? 'Không còn đánh giá nào cần xử lý.' : 'Chưa có đánh giá nào.') ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Đơn và món</th>
                    <th>Khách</th>
                    <th>Đánh giá</th>
                    <th>Gửi lúc</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($reviews as $review): ?>
                    <?php
                    $pending = $review->status === OrderReview::STATUS_PENDING && !$review->isDeleted();
                    $names   = $itemNames[$review->orderId] ?? [];
                    ?>
                    <tr class="<?= $review->isVisible() ? '' : 'is-muted' ?>">
                        <td>
                            <a class="table__title" href="/admin/don-hang/<?= e($review->orderId) ?>"><?= e($review->orderCode) ?></a>
                            <?php if ($names): ?><br><small><?= e(implode(', ', array_slice($names, 0, 3))) ?><?= count($names) > 3 ? ' và ' . e(count($names) - 3) . ' món khác' : '' ?></small><?php endif ?>
                        </td>
                        <td><?= e($review->userName) ?><br><small><?= e($review->userEmail) ?></small></td>
                        <td class="review-cell">
                            <span class="review-stars" aria-label="<?= e($review->rating) ?> sao"><?= e($stars($review->rating)) ?></span>
                            <?php if ($review->isRereview): ?> <span class="badge badge--blue">Đánh giá lại</span><?php endif ?>
                            <?php if ($review->comment !== ''): ?><br><small><?= BannedWords::highlight($review->comment, $review->bannedWords) ?></small><?php endif ?>
                            <?php if ($review->bannedWords): ?><br><small class="muted">Từ bị vướng: <?= e(implode(', ', $review->bannedWords)) ?></small><?php endif ?>
                        </td>
                        <td class="nowrap"><?= e($time($review->submittedAt)) ?></td>
                        <td>
                            <span class="badge <?= $review->isDeleted() ? '' : ($statusBadge[$review->status] ?? '') ?>"><?= e($review->statusLabel()) ?></span>
                            <?php if ($review->handleStatus !== OrderReview::HANDLE_NONE): ?>
                                <br><span class="badge <?= in_array($review->handleStatus, [OrderReview::HANDLE_OPEN, OrderReview::HANDLE_AGREED], true) ? 'badge--orange' : '' ?>"><?= e($review->handleLabel()) ?></span>
                            <?php endif ?>
                            <?php if ($review->pendingGifts > 0): ?><br><small>Quà đang giữ chờ: <?= e($review->pendingGifts) ?></small><?php endif ?>
                            <?php if ($review->rewardedPoints): ?><br><small>Đã thưởng <?= e(number_format($review->rewardedPoints, 0, ',', '.')) ?> điểm</small><?php endif ?>
                        </td>
                        <td class="actions">
                            <?php if (!$review->isDeleted() && !$review->isVisible()): ?>
                                <form class="inline-form" method="post" action="/admin/danh-gia/<?= e($review->id) ?>/cho-hien">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_back" value="<?= e($back) ?>">
                                    <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-eye"></i> Cho hiện</button>
                                </form>
                            <?php endif ?>
                            <a class="btn btn--sm" href="/admin/danh-gia/<?= e($review->id) ?>"><i class="fa-solid fa-headset"></i> <?= $pending ? 'Giữ ẩn / Xử lý' : 'Xử lý' ?></a>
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
