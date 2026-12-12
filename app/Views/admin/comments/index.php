<?php
use App\Core\View;
use App\Models\PostComment;
use App\Services\Support\BannedWords;
use App\Services\Support\CommentService;

/**
 * Bình luận dưới bài viết (UC-4.11): duyệt bình luận chờ xem lại, ẩn bình luận vi phạm kèm lý do, trả lời khách.
 * Không có nút xoá bình luận của khách (D-56). Khoá / mở quyền bình luận: chỉ chủ tiệm.
 *
 * @var PostComment[] $comments
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $keyword
 * @var string $filter        khoá của CommentService::ADMIN_FILTERS
 * @var int    $pendingCount  số bình luận chờ xem lại
 * @var array<string, string> $filters
 * @var bool   $isOwner
 */
$labels = ['cho-xem-lai' => 'Chờ xem lại', 'dang-hien' => 'Đang hiện', 'da-an' => 'Đang ẩn', 'khach-xoa' => 'Khách đã xoá', 'tat-ca' => 'Tất cả'];
$query  = array_filter(['loc' => $filter !== 'cho-xem-lai' ? $filter : null, 'q' => $keyword], function ($v): bool { return $v !== null && $v !== ''; });
$back   = '/admin/binh-luan' . ($query || $page > 1 ? '?' . http_build_query($query + ($page > 1 ? ['trang' => $page] : [])) : '');
$badge  = [PostComment::STATUS_VISIBLE => 'badge--green', PostComment::STATUS_PENDING => 'badge--amber', PostComment::STATUS_HIDDEN => ''];
$time   = function (?string $d): string { return $d ? date('H:i d/m/Y', strtotime($d)) : '—'; };
$service = new CommentService();
$historyLabel = [
    'create' => 'Khách gửi', 'edit' => 'Khách sửa', 'delete' => 'Khách xoá', 'show' => 'Cho hiện', 'hide' => 'Ẩn',
    'keep_hidden' => 'Giữ ẩn', 'reply' => 'Tiệm trả lời', 'reply_edit' => 'Sửa câu trả lời', 'reply_delete' => 'Xoá câu trả lời',
];
?>
<div class="page-head">
    <div>
        <h2>Bình luận</h2>
        <p>Bình luận hợp lệ hiện ngay. Bình luận khách chọn "Vẫn gửi" khi vướng từ cấm nằm ở "Chờ xem lại". Tiệm không xoá bình luận của khách, chỉ ẩn bình luận vi phạm kèm lý do.</p>
    </div>
</div>

<nav class="tabs" aria-label="Lọc bình luận">
    <?php foreach ($labels as $key => $label): ?>
        <a class="tabs__item<?= $filter === $key ? ' is-active' : '' ?>" href="/admin/binh-luan<?= $key === 'cho-xem-lai' ? '' : '?loc=' . e($key) ?>">
            <?= e($label) ?><?php if ($key === 'cho-xem-lai'): ?> <span class="tabs__count"><?= e($pendingCount) ?></span><?php endif ?>
        </a>
    <?php endforeach ?>
</nav>

<form class="toolbar" method="get" action="/admin/binh-luan">
    <?php if ($filter !== 'cho-xem-lai'): ?><input type="hidden" name="loc" value="<?= e($filter) ?>"><?php endif ?>
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Nội dung, tên khách, tiêu đề bài viết" value="<?= e($keyword) ?>">
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-magnifying-glass"></i> Tìm</button>
    <?php if ($keyword !== ''): ?><a class="btn" href="/admin/binh-luan<?= $filter !== 'cho-xem-lai' ? '?loc=' . e($filter) : '' ?>">Bỏ tìm</a><?php endif ?>
</form>

<?php if (!$comments): ?>
    <div class="card">
        <div class="empty">
            <i class="fa-solid fa-comments"></i>
            <p><?= $keyword !== '' ? 'Không có bình luận nào khớp từ khoá.' : ($filter === 'cho-xem-lai' ? 'Không có bình luận nào chờ xem lại.' : 'Chưa có bình luận nào.') ?></p>
        </div>
    </div>
<?php endif ?>

<?php $oldFor = old('for'); $oldReply = old('reply_content'); $oldReason = old('hide_reason'); ?>
<?php foreach ($comments as $comment): ?>
    <?php
    $deleted  = $comment->isDeleted();
    $isOldFor = $oldFor !== '' && $oldFor === (string) $comment->id;
    $history  = $service->historyOf($comment->id);
    ?>
    <div class="card" id="binh-luan-<?= e($comment->id) ?>">
        <div class="card__head">
            <h3><?= e($comment->userName) ?>
                <small class="muted">· <?= e($time($comment->createdAt)) ?><?= $comment->isEdited() ? ' · đã sửa ' . e($comment->editCount) . ' lần' : '' ?></small></h3>
            <span class="badge <?= $deleted ? '' : ($badge[$comment->status] ?? '') ?>"><?= e($comment->statusLabel()) ?></span>
        </div>
        <div class="card__body">
            <p><small class="muted">Bài viết:</small>
                <?php if ($comment->postSlug !== null): ?><a href="/tin-tuc/<?= e(rawurlencode($comment->postSlug)) ?>#binh-luan" target="_blank" rel="noopener"><?= e((string) $comment->postTitle) ?></a><?php endif ?>
                · <a href="/admin/khach-hang/<?= e($comment->userId) ?>"><?= e((string) $comment->userEmail) ?></a>
                <?php if ($comment->userLockedAt !== null): ?><span class="badge badge--red">Đang bị khoá bình luận</span><?php endif ?></p>
            <p><?= BannedWords::highlight($comment->content, $comment->bannedWords) ?></p>
            <?php if ($comment->bannedWords): ?><p><small class="muted">Từ bị vướng: <?= e(implode(', ', $comment->bannedWords)) ?></small></p><?php endif ?>
            <?php if ($comment->hiddenReason): ?><p>Lý do ẩn (khách thấy): <strong><?= e($comment->hiddenReason) ?></strong><?= $comment->moderatorName ? ' · ' . e($comment->moderatorName) : '' ?></p><?php endif ?>
            <?php if ($comment->userLockedAt !== null && $comment->userLockedReason): ?><p><small class="muted">Lý do khoá bình luận: <?= e($comment->userLockedReason) ?></small></p><?php endif ?>

            <?php if ($comment->reply !== null): ?>
                <div class="alert alert--info">
                    <strong>Tiệm trả lời</strong> <small>(<?= e((string) $comment->reply['staff_name']) ?> · <?= e($time($comment->reply['updated_at'] ?? $comment->reply['created_at'])) ?>)</small>
                    <p style="white-space:pre-line"><?= e($comment->reply['content']) ?></p>
                </div>
            <?php endif ?>
            <?php if ($history): ?>
                <details>
                    <summary>Lịch sử (<?= e(count($history)) ?>)</summary>
                    <ul>
                        <?php foreach ($history as $h): ?>
                            <li><small class="muted"><?= e($time($h['created_at'])) ?> · <?= e($historyLabel[$h['action']] ?? $h['action']) ?><?= !empty($h['actor_name']) ? ' · ' . e($h['actor_name']) : '' ?></small>
                                <?php if (!empty($h['note'])): ?><br><small><?= e($h['note']) ?></small><?php endif ?>
                                <?php if (!empty($h['content'])): ?><br><small class="muted">“<?= e(mb_strimwidth((string) $h['content'], 0, 200, '…')) ?>”</small><?php endif ?></li>
                        <?php endforeach ?>
                    </ul>
                </details>
            <?php endif ?>
        </div>

        <?php if (!$deleted): ?>
            <div class="card__foot">
                <div class="form-actions">
                    <?php if ($comment->status !== PostComment::STATUS_VISIBLE): ?>
                        <form class="inline-form" method="post" action="/admin/binh-luan/<?= e($comment->id) ?>/cho-hien">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_back" value="<?= e($back) ?>">
                            <button type="submit" class="btn btn--primary btn--sm"><i class="fa-solid fa-eye"></i> <?= $comment->status === PostComment::STATUS_PENDING ? 'Cho hiện' : 'Hiện lại' ?></button>
                        </form>
                    <?php endif ?>
                    <?php if ($comment->status !== PostComment::STATUS_HIDDEN): ?>
                        <form class="inline-form" method="post" action="/admin/binh-luan/<?= e($comment->id) ?>/an"
                              data-confirm="Ẩn bình luận này? Khách sẽ thấy lý do bạn đã nhập." data-confirm-label="Ẩn bình luận">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_back" value="<?= e($back) ?>">
                            <input class="input" type="text" name="reason" required minlength="<?= CommentService::REASON_MIN ?>" maxlength="<?= CommentService::REASON_MAX ?>"
                                   aria-label="Lý do ẩn" placeholder="Lý do vi phạm (khách thấy)" style="min-width:240px"
                                   value="<?= $isOldFor ? e($oldReason) : '' ?>">
                            <button type="submit" class="btn btn--danger btn--sm"><i class="fa-solid fa-eye-slash"></i> <?= $comment->status === PostComment::STATUS_PENDING ? 'Giữ ẩn' : 'Ẩn' ?></button>
                        </form>
                    <?php endif ?>
                    <?php if ($isOwner): ?>
                        <?php if ($comment->userLockedAt === null): ?>
                            <form class="inline-form" method="post" action="/admin/binh-luan/khoa-tai-khoan/<?= e($comment->userId) ?>"
                                  data-confirm="Khoá quyền bình luận của <?= e($comment->userName) ?>? Khách vẫn mua hàng và xoá bình luận của mình được." data-confirm-label="Khoá bình luận">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <input class="input" type="text" name="reason" required minlength="<?= CommentService::REASON_MIN ?>" maxlength="<?= CommentService::REASON_MAX ?>"
                                       aria-label="Lý do khoá bình luận" placeholder="Lý do khoá (spam nhiều lần...)" style="min-width:220px">
                                <button type="submit" class="btn btn--sm"><i class="fa-solid fa-user-lock"></i> Khoá bình luận</button>
                            </form>
                        <?php else: ?>
                            <form class="inline-form" method="post" action="/admin/binh-luan/mo-khoa-tai-khoan/<?= e($comment->userId) ?>"
                                  data-confirm="Mở khoá bình luận cho <?= e($comment->userName) ?>? Khách gửi bình luận lại được ngay." data-confirm-label="Mở khoá">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn--sm"><i class="fa-solid fa-lock-open"></i> Mở khoá</button>
                            </form>
                        <?php endif ?>
                    <?php endif ?>
                </div>

                <?php if ($comment->status !== PostComment::STATUS_VISIBLE): ?>
                    <p><small class="muted">Cho hiện bình luận trước rồi mới trả lời được: câu trả lời chỉ hiện dưới bình luận đang hiện.</small></p>
                <?php endif ?>
                <?php if ($comment->status === PostComment::STATUS_VISIBLE): ?>
                    <details<?= ($comment->reply === null && !$isOldFor) ? '' : ' open' ?>>
                        <summary><?= $comment->reply === null ? 'Trả lời bình luận này' : 'Sửa câu trả lời của tiệm' ?></summary>
                        <form class="stack-form" method="post" action="/admin/binh-luan/<?= e($comment->id) ?>/tra-loi">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_back" value="<?= e($back) ?>">
                            <div class="field">
                                <label class="sr-only" for="reply-<?= e($comment->id) ?>">Câu trả lời</label>
                                <textarea class="input" id="reply-<?= e($comment->id) ?>" name="content" rows="2" required
                                          minlength="<?= CommentService::REPLY_MIN ?>" maxlength="<?= CommentService::REPLY_MAX ?>"
                                          data-count-target="#replyCount<?= e($comment->id) ?>"
                                          placeholder="Câu trả lời hiện ngay dưới bình luận, ghi tên tiệm"><?= e($isOldFor && $oldReply !== '' ? $oldReply : (string) ($comment->reply['content'] ?? '')) ?></textarea>
                                <small class="field__hint">Đã gõ <span id="replyCount<?= e($comment->id) ?>">0</span>/<?= e(number_format(CommentService::REPLY_MAX, 0, ',', '.')) ?> ký tự (ít nhất <?= e(CommentService::REPLY_MIN) ?>).</small>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-reply"></i> <?= $comment->reply === null ? 'Trả lời' : 'Lưu câu trả lời' ?></button>
                            </div>
                        </form>
                        <?php if ($comment->reply !== null): ?>
                            <form class="inline-form" method="post" action="/admin/binh-luan/<?= e($comment->id) ?>/xoa-tra-loi"
                                  data-confirm="Xoá câu trả lời của tiệm?" data-confirm-label="Xoá">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn--sm btn--danger"><i class="fa-solid fa-trash"></i> Xoá câu trả lời</button>
                            </form>
                        <?php endif ?>
                    </details>
                <?php endif ?>
            </div>
        <?php endif ?>
    </div>
<?php endforeach ?>

<div class="card">
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/binh-luan', 'query' => $query, 'unit' => 'bình luận',
        ]) ?>
    </div>
</div>
<script src="/js/admin-comments.js" defer></script>
