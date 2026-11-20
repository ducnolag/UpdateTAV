<?php
use App\Core\View;

/**
 * @var App\Models\ContactMessage[] $messages
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $keyword
 * @var string $status '' | 'moi' | 'da-xu-ly'
 * @var string|null $adminRole
 */
$query = array_filter(['q' => $keyword, 'trang-thai' => $status]);
$back  = '/admin/lien-he' . (($query || $page > 1) ? '?' . http_build_query($query + ($page > 1 ? ['trang' => $page] : [])) : '');
$tabs  = ['' => 'Tất cả', 'moi' => 'Mới', 'da-xu-ly' => 'Đã xử lý'];
?>
<div class="page-head">
    <div>
        <h2>Hộp thư liên hệ</h2>
        <p>Tin nhắn khách gửi từ trang Liên hệ. Trả lời khách qua email hoặc điện thoại rồi đánh dấu "Đã xử lý".</p>
    </div>
</div>

<nav class="tabs" aria-label="Lọc theo trạng thái">
    <?php foreach ($tabs as $code => $label): ?>
        <?php $tabQuery = array_filter(['q' => $keyword, 'trang-thai' => $code]); ?>
        <a class="tabs__item<?= $status === $code ? ' is-active' : '' ?>" href="/admin/lien-he<?= $tabQuery ? '?' . e(http_build_query($tabQuery)) : '' ?>"><?= e($label) ?></a>
    <?php endforeach ?>
</nav>

<form class="toolbar" method="get" action="/admin/lien-he">
    <?php if ($status !== ''): ?><input type="hidden" name="trang-thai" value="<?= e($status) ?>"><?php endif ?>
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Tên, email, số điện thoại hoặc nội dung" value="<?= e($keyword) ?>">
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-magnifying-glass"></i> Tìm</button>
    <?php if ($keyword !== ''): ?><a class="btn" href="/admin/lien-he<?= $status !== '' ? '?' . e(http_build_query(['trang-thai' => $status])) : '' ?>">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$messages): ?>
        <div class="empty">
            <i class="fa-solid fa-envelope-open"></i>
            <p><?= $query ? 'Không có tin nhắn nào khớp bộ lọc.' : 'Chưa có tin nhắn nào.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Người gửi</th>
                    <th>Nội dung</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($messages as $message): ?>
                    <tr>
                        <td>
                            <a class="table__title" href="/admin/lien-he/<?= e($message->id) ?>"><?= e($message->name) ?></a>
                            <br><small class="muted"><?= e($message->email) ?><?= $message->phone !== null ? ' · ' . e($message->phone) : '' ?></small>
                        </td>
                        <td style="max-width:420px"><?= e(mb_strimwidth($message->message, 0, 140, '…')) ?></td>
                        <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($message->createdAt))) ?></td>
                        <td><span class="badge <?= $message->isNew() ? 'badge--amber' : 'badge--green' ?>"><?= e($message->statusLabel()) ?></span></td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/lien-he/<?= e($message->id) ?>"><i class="fa-solid fa-eye"></i> Xem</a>
                            <form class="inline-form" method="post" action="/admin/lien-he/<?= e($message->id) ?>/xu-ly">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <input type="hidden" name="handled" value="<?= $message->isNew() ? '1' : '0' ?>">
                                <button type="submit" class="btn btn--sm"><?= $message->isNew() ? 'Đã xử lý' : 'Mở lại' ?></button>
                            </form>
                            <?php if (($adminRole ?? '') === 'owner'): ?>
                                <form class="inline-form" method="post" action="/admin/lien-he/<?= e($message->id) ?>/xoa"
                                      data-confirm="Xoá tin nhắn của <?= e($message->name) ?>? Thao tác này không hoàn tác được." data-confirm-label="Xoá">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_back" value="<?= e($back) ?>">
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
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/lien-he', 'query' => $query, 'unit' => 'tin nhắn',
        ]) ?>
    </div>
</div>
