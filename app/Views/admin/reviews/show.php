<?php
use App\Core\View;
use App\Models\OrderReview;
use App\Services\Support\BannedWords;
use App\Services\Support\ReviewService;

/**
 * Màn "Xử lý" một đánh giá (UC-4.9): cho hiện / giữ ẩn / ẩn kèm lý do, liên hệ khách đánh giá 1-2 sao và ghi kết quả.
 *
 * @var OrderReview $review
 * @var string[]    $items        tên các món của đơn
 * @var array[]     $history      dấu vết: action, rating, comment, note, created_at, actor_name, actor_role
 * @var string      $deadline     hạn sửa / đánh giá lại của khách
 * @var bool        $canRereview  khách còn sửa / đánh giá lại được
 * @var int         $maxAttempts  số lần thử liên lạc trước khi cần chủ tiệm quyết
 * @var bool        $bonusMode    quà đánh giá lại theo "mức thưởng riêng" (true) hay mã nhân viên tặng / nâng cấp (false)
 * @var array[]     $mails        thư đã gửi / nháp của đơn này (UC-4.7)
 * @var array<string, string> $results  ReviewService::CONTACT_RESULTS
 * @var string|null $adminRole
 */
$stars = function (int $n): string { return str_repeat('★', $n) . str_repeat('☆', 5 - $n); };
$time  = function (?string $d): string { return $d ? date('H:i d/m/Y', strtotime($d)) : '—'; };
$handleOpen = in_array($review->handleStatus, [OrderReview::HANDLE_OPEN, OrderReview::HANDLE_AGREED], true);
$isOwner    = ($adminRole ?? '') === 'owner';
$needOwner  = $review->contactAttempts >= $maxAttempts && !$isOwner;
$actions = [
    'submit' => 'Khách gửi đánh giá', 'create' => 'Khách gửi đánh giá', 'close' => 'Đóng việc xử lý', 'edit' => 'Khách sửa đánh giá', 'resubmit' => 'Khách đánh giá lại', 'delete' => 'Khách xoá đánh giá',
    'show' => 'Cho hiện', 'hide' => 'Ẩn', 'keep_hidden' => 'Giữ ẩn', 'contact' => 'Liên hệ khách', 'reward' => 'Trao thưởng',
    'gift' => 'Trao quà đánh giá lại', 'handle_close' => 'Đóng việc xử lý', 'expire' => 'Hết hạn đánh giá lại',
];
?>
<div class="page-head">
    <div>
        <h2>Đánh giá đơn <?= e($review->orderCode) ?></h2>
        <p>
            <span class="badge <?= $review->isDeleted() ? '' : ($review->isVisible() ? 'badge--green' : ($review->status === OrderReview::STATUS_PENDING ? 'badge--amber' : '')) ?>"><?= e($review->statusLabel()) ?></span>
            <?php if ($review->handleStatus !== OrderReview::HANDLE_NONE): ?><span class="badge <?= $handleOpen ? 'badge--orange' : '' ?>"><?= e($review->handleLabel()) ?></span><?php endif ?>
            · gửi lần đầu <?= e($time($review->firstSubmittedAt)) ?>
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/danh-gia"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Nội dung đánh giá</h3></div>
    <div class="card__body">
        <p><span class="review-stars" aria-label="<?= e($review->rating) ?> sao"><?= e($stars($review->rating)) ?></span>
            <?php if ($review->isRereview): ?><span class="badge badge--blue">Đánh giá lại</span><?php endif ?>
            <?php if ($review->editCount > 0): ?><small class="muted">đã sửa <?= e($review->editCount) ?> lần</small><?php endif ?></p>
        <?php if ($review->comment !== ''): ?>
            <p><?= BannedWords::highlight($review->comment, $review->bannedWords) ?></p>
        <?php else: ?>
            <p class="muted">Khách không viết nhận xét.</p>
        <?php endif ?>
        <?php if ($review->bannedWords): ?><p class="alert alert--warn">Từ bị vướng: <strong><?= e(implode(', ', $review->bannedWords)) ?></strong></p><?php endif ?>
        <?php if ($review->hiddenReason): ?><p>Lý do ẩn (khách thấy): <strong><?= e($review->hiddenReason) ?></strong><?= $review->moderatorName ? ' · ' . e($review->moderatorName) : '' ?></p><?php endif ?>
        <?php if ($review->rewardedPoints): ?><p>Đã thưởng <strong><?= e(number_format($review->rewardedPoints, 0, ',', '.')) ?> điểm</strong> lúc <?= e($time($review->rewardedAt)) ?> (thưởng đã trao không thu hồi).</p><?php endif ?>
    </div>
    <?php if (!$review->isDeleted()): ?>
        <div class="card__foot">
            <div class="form-actions">
                <?php if (!$review->isVisible()): ?>
                    <form class="inline-form" method="post" action="/admin/danh-gia/<?= e($review->id) ?>/cho-hien">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_from" value="detail">
                        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-eye"></i> Cho hiện</button>
                    </form>
                <?php endif ?>
                <?php if ($review->status !== OrderReview::STATUS_HIDDEN): ?>
                    <form class="inline-form" method="post" action="/admin/danh-gia/<?= e($review->id) ?>/an">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_from" value="detail">
                        <label class="sr-only" for="hideReason">Lý do</label>
                        <input class="input" type="text" id="hideReason" name="reason" required minlength="<?= ReviewService::REASON_MIN ?>" maxlength="<?= ReviewService::REASON_MAX ?>"
                               placeholder="Lý do vi phạm (khách thấy lý do này)" value="<?= e(old('reason')) ?>" style="min-width:280px">
                        <button type="submit" class="btn btn--danger"><i class="fa-solid fa-eye-slash"></i> <?= $review->status === OrderReview::STATUS_PENDING ? 'Giữ ẩn' : 'Ẩn' ?></button>
                    </form>
                <?php endif ?>
            </div>
            <p class="muted"><small>Đánh giá xấu mà không vi phạm thì luôn hiện. Ẩn có thể hiện lại; đánh giá đang ẩn không tính vào điểm của món.</small></p>
        </div>
    <?php endif ?>
</div>

<div class="card">
    <div class="card__head"><h3>Đơn hàng và khách</h3></div>
    <div class="card__body">
        <dl class="form-grid">
            <div class="field">
                <dt><strong>Đơn hàng</strong></dt>
                <dd><a href="/admin/don-hang/<?= e($review->orderId) ?>"><?= e($review->orderCode) ?></a><?= $review->orderTotal !== null ? ' · ' . e(money($review->orderTotal)) : '' ?></dd>
            </div>
            <div class="field">
                <dt><strong>Khách</strong></dt>
                <dd><a href="/admin/khach-hang/<?= e($review->userId) ?>"><?= e($review->userName) ?></a></dd>
            </div>
            <div class="field">
                <dt><strong>Email</strong></dt>
                <dd><?= $review->userEmail ? e($review->userEmail) : '<span class="muted">Không có</span>' ?></dd>
            </div>
            <div class="field">
                <dt><strong>Điện thoại</strong></dt>
                <dd><?= $review->userPhone ? '<a href="tel:' . e($review->userPhone) . '">' . e($review->userPhone) . '</a>' : '<span class="muted">Không có</span>' ?></dd>
            </div>
            <div class="field field--full">
                <dt><strong>Món của đơn</strong></dt>
                <dd><?= $items ? e(implode(', ', $items)) : '<span class="muted">Không còn món nào đang bán</span>' ?></dd>
            </div>
        </dl>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <a class="btn" href="/admin/thu-khach/review/<?= e($review->id) ?>"><i class="fa-solid fa-envelope"></i> Trả lời qua email</a>
            <a class="btn" href="/admin/tang-ma/<?= e($review->userId) ?>?nguon=review&amp;id=<?= e($review->id) ?>"><i class="fa-solid fa-gift"></i> Tặng mã / Nâng cấp mã</a>
            <a class="btn" href="/admin/su-co/tao?don=<?= e($review->orderId) ?>"><i class="fa-solid fa-triangle-exclamation"></i> Tạo ticket</a>
        </div>
    </div>
</div>

<?php if ($review->isLowStar() || $review->handleStatus !== OrderReview::HANDLE_NONE): ?>
    <div class="card" id="lien-he">
        <div class="card__head"><h3>Liên hệ khách</h3></div>
        <div class="card__body">
            <p>Đã thử liên lạc <strong><?= e($review->contactAttempts) ?>/<?= e($maxAttempts) ?></strong> lần<?= $review->lastContactAt ? ', lần gần nhất ' . e($time($review->lastContactAt)) : '' ?><?= $review->handlerName ? ' · người xử lý: ' . e($review->handlerName) : '' ?>.
                Hạn khách sửa / đánh giá lại: <strong><?= e($time($deadline)) ?></strong><?= $canRereview ? '' : ' (đã hết hạn hoặc không còn sửa được)' ?>.</p>
            <?php if ($review->handleResult): ?><p>Kết quả đã ghi: <strong><?= e(OrderReview::RESULT_LABELS[$review->handleResult] ?? $review->handleResult) ?></strong><?= $review->handleNote ? ' · ' . e($review->handleNote) : '' ?></p><?php endif ?>
            <?php if ($review->pendingGifts > 0): ?><p class="alert alert--info">Đang giữ <?= e($review->pendingGifts) ?> quà "Chờ đánh giá lại". Khách nhận khi bản đánh giá mới từ 3 sao, không chứa từ cấm.</p><?php endif ?>
            <p class="muted"><small>Quà đánh giá lại:
                <?= $bonusMode ? 'mức thưởng riêng do chủ tiệm cấu hình, hệ thống tự trao khi bản mới đạt.' : 'mã nhân viên tặng / nâng cấp lúc xử lý (bấm "Tặng mã / Nâng cấp mã"), được giữ chờ đến khi bản mới đạt.' ?></small></p>

            <?php if ($handleOpen): ?>
                <?php if ($needOwner): ?>
                    <p class="alert alert--warn">Đã thử liên lạc đủ <?= e($maxAttempts) ?> lần. Cần chủ tiệm quyết định bước tiếp theo.</p>
                <?php else: ?>
                    <form class="stack-form" method="post" action="/admin/danh-gia/<?= e($review->id) ?>/lien-he">
                        <?= csrf_field() ?>
                        <div class="form-grid">
                            <div class="field">
                                <label for="result">Kết quả liên hệ</label>
                                <select class="select" id="result" name="result" required>
                                    <option value="">Chọn kết quả</option>
                                    <?php foreach ($results as $key => $label): ?>
                                        <option value="<?= e($key) ?>"<?= old('result') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="field field--full">
                                <label for="note">Ghi chú</label>
                                <input class="input" type="text" id="note" name="note" maxlength="<?= ReviewService::NOTE_MAX ?>" value="<?= e(old('note')) ?>" placeholder="Đã xin lỗi, hẹn giao bù...">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-check"></i> Ghi kết quả</button>
                        </div>
                        <?php if ($isOwner && $review->contactAttempts >= $maxAttempts): ?>
                            <p class="muted"><small>Đã đủ số lần thử: chọn "Không liên lạc được" để đóng việc, đánh giá vẫn hiện như cũ.</small></p>
                        <?php endif ?>
                    </form>
                <?php endif ?>
            <?php else: ?>
                <p class="muted">Không còn việc liên hệ đang mở cho đánh giá này.</p>
            <?php endif ?>
        </div>
    </div>
<?php endif ?>

<?php View::partial('admin/mail/_history', ['mails' => $mails]) ?>

<div class="card">
    <div class="card__head"><h3>Dấu vết</h3></div>
    <?php if (!$history): ?>
        <div class="card__body"><p class="muted">Chưa có dấu vết.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Thời gian</th><th>Việc</th><th>Nội dung</th><th>Người làm</th></tr></thead>
                <tbody>
                <?php foreach ($history as $row): ?>
                    <tr>
                        <td class="nowrap"><?= e($time($row['created_at'])) ?></td>
                        <td><?= e($actions[$row['action']] ?? $row['action']) ?></td>
                        <td>
                            <?php if ($row['rating'] !== null): ?><span class="review-stars"><?= e($stars((int) $row['rating'])) ?></span><?php endif ?>
                            <?php if ($row['comment'] !== null && $row['comment'] !== ''): ?><br><small><?= nl2br(e($row['comment'])) ?></small><?php endif ?>
                            <?php if ($row['note'] !== null && $row['note'] !== ''): ?><br><small class="muted"><?= e($row['note']) ?></small><?php endif ?>
                        </td>
                        <td><?= $row['actor_name'] !== null ? e($row['actor_name']) . ($row['actor_role'] === 'customer' ? ' (khách)' : '') : 'Hệ thống' ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
