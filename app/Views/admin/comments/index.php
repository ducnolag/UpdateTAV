<?php
use App\Core\View;

/**
 * @var App\Models\PostComment[] $comments
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $keyword
 * @var string $status '' | 'dang-hien' | 'da-an'
 */
$query = array_filter(['q' => $keyword, 'trang-thai' => $status]);
$back  = '/admin/binh-luan' . (($query || $page > 1) ? '?' . http_build_query($query + ($page > 1 ? ['trang' => $page] : [])) : '');
$tabs  = ['' => 'Tất cả', 'dang-hien' => 'Đang hiện', 'da-an' => 'Đã ẩn'];
?>
<div class="page-head">
    <div>
        <h2>Bình luận</h2>
        <p>Bình luận của khách dưới các bài tin tức hiện ngay khi gửi. Ẩn bình luận không phù hợp, hoặc xoá hẳn.</p>
    </div>
</div>

<nav class="tabs" aria-label="Lọc theo trạng thái">
    <?php foreach ($tabs as $code => $label): ?>
        <?php $tabQuery = array_filter(['q' => $keyword, 'trang-thai' => $code]); ?>
        <a class="tabs__item<?= $status === $code ? ' is-active' : '' ?>" href="/admin/binh-luan<?= $tabQuery ? '?' . e(http_build_query($tabQuery)) : '' ?>"><?= e($label) ?></a>
    <?php endforeach ?>
</nav>

<form class="toolbar" method="get" action="/admin/binh-luan">
    <?php if ($status !== ''): ?><input type="hidden" name="trang-thai" value="<?= e($status) ?>"><?php endif ?>
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Nội dung, tên khách hoặc tiêu đề bài" value="<?= e($keyword) ?>">
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-magnifying-glass"></i> Tìm</button>
    <?php if ($keyword !== ''): ?><a class="btn" href="/admin/binh-luan<?= $status !== '' ? '?' . e(http_build_query(['trang-thai' => $status])) : '' ?>">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$comments): ?>
        <div class="empty">
            <i class="fa-solid fa-comments"></i>
            <p><?= $query ? 'Không có bình luận nào khớp bộ lọc.' : 'Chưa có bình luận nào.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Khách</th>
                    <th>Bình luận</th>
                    <th>Bài viết</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($comments as $comment): ?>
                    <tr>
                        <td><?= e($comment->userName) ?><?php if ($comment->userEmail): ?><br><small class="muted"><?= e($comment->userEmail) ?></small><?php endif ?></td>
                        <td style="max-width:420px;white-space:pre-line"><?= e($comment->content) ?></td>
                        <td><a href="/tin-tuc/<?= e(rawurlencode((string) $comment->postSlug)) ?>#binh-luan" target="_blank" rel="noopener"><?= e($comment->postTitle) ?></a></td>
                        <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($comment->createdAt))) ?></td>
                        <td><span class="badge <?= $comment->isVisible ? 'badge--green' : '' ?>"><?= $comment->isVisible ? 'Đang hiện' : 'Đã ẩn' ?></span></td>
                        <td class="actions">
                            <form class="inline-form" method="post" action="/admin/binh-luan/<?= e($comment->id) ?>/an-hien">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <input type="hidden" name="visible" value="<?= $comment->isVisible ? '0' : '1' ?>">
                                <button type="submit" class="btn btn--sm"><?= $comment->isVisible ? 'Ẩn' : 'Hiện lại' ?></button>
                            </form>
                            <form class="inline-form" method="post" action="/admin/binh-luan/<?= e($comment->id) ?>/xoa"
                                  data-confirm="Xoá hẳn bình luận này? Thao tác này không hoàn tác được." data-confirm-label="Xoá">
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
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/binh-luan', 'query' => $query, 'unit' => 'bình luận',
        ]) ?>
    </div>
</div>
