<?php
/**
 * Khối chăm sóc khách hàng của QT-4 ở trang chi tiết khách hàng trong quản trị: nút "Tặng mã" (UC-4.8),
 * "Trả lời qua email" (UC-4.7), lịch sử tặng / nâng cấp mã, lịch sử thư, ticket sự cố và quyền bình luận (UC-4.11).
 * Khối tự đọc dữ liệu của mình để trang khách hàng (QT-7) chỉ cần gọi một dòng View::partial.
 *
 * @var App\Models\CustomerAccount $customer
 * @var bool $restricted  người xem là nhân viên (không có nút khoá / mở khoá bình luận)
 */
use App\Core\View;
use App\Repositories\Support\CouponGiftRepository;
use App\Repositories\Support\IncidentRepository;
use App\Repositories\Support\PostCommentRepository;
use App\Services\Support\CommentService;
use App\Services\Support\CustomerMailService;

try {
    $qt4Gifts     = (new CouponGiftRepository())->giftsOfCustomer($customer->id, 10);
    $qt4Incidents = (new IncidentRepository())->ofUser($customer->id, 10);
    $qt4Lock      = (new PostCommentRepository())->userLock($customer->id);
} catch (\Throwable $e) {
    error_log('[qt4] Không đọc được dữ liệu chăm sóc khách: ' . $e->getMessage());
    $qt4Gifts = $qt4Incidents = [];
    $qt4Lock  = null;
}
$qt4Mails  = (new CustomerMailService())->history('customer', $customer->id);
$qt4Locked = $qt4Lock !== null && $qt4Lock['locked_at'] !== null;
$qt4Status = ['done' => 'đã có hiệu lực', 'pending' => 'chờ đánh giá lại', 'cancelled' => 'đã huỷ'];
$qt4Back   = '/admin/khach-hang/' . $customer->id;
?>
<div class="card" id="cham-soc">
    <div class="card__head"><h3>Chăm sóc khách hàng</h3></div>
    <div class="card__body">
        <p>
            <a class="btn" href="/admin/tang-ma/<?= e($customer->id) ?>?nguon=customer"><i class="fa-solid fa-gift"></i> Tặng mã</a>
            <a class="btn" href="/admin/thu-khach/customer/<?= e($customer->id) ?>"><i class="fa-solid fa-envelope"></i> Trả lời qua email</a>
        </p>

        <?php if ($qt4Gifts): ?>
            <p><strong>Mã đã tặng / nâng cấp</strong></p>
            <ul>
                <?php foreach ($qt4Gifts as $qt4Gift): ?>
                    <li><small><?= e(date('d/m/Y', strtotime($qt4Gift['created_at']))) ?> · <?= $qt4Gift['kind'] === 'upgrade' ? 'nâng cấp' : 'tặng' ?> mã <?= e((string) $qt4Gift['code']) ?>
                        · <?= e($qt4Status[$qt4Gift['status']] ?? $qt4Gift['status']) ?> · <?= e($qt4Gift['reason']) ?><?= $qt4Gift['staff_name'] ? ' · ' . e($qt4Gift['staff_name']) : '' ?></small></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>

        <?php if ($qt4Incidents): ?>
            <p><strong>Ticket sự cố</strong></p>
            <ul>
                <?php foreach ($qt4Incidents as $qt4Incident): ?>
                    <li><small><a href="/admin/su-co/<?= e($qt4Incident->id) ?>"><?= e($qt4Incident->code) ?></a> · <?= e($qt4Incident->typeLabel()) ?>
                        · <?= e($qt4Incident->statusLabel()) ?><?= $qt4Incident->orderCode !== null ? ' · đơn ' . e($qt4Incident->orderCode) : '' ?></small></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>

        <p><strong>Quyền bình luận dưới bài viết:</strong>
            <?php if ($qt4Locked): ?>
                <span class="badge badge--red">Đang bị khoá</span>
                <small>từ <?= e(date('H:i d/m/Y', strtotime($qt4Lock['locked_at']))) ?><?= !empty($qt4Lock['locked_reason']) ? ' · ' . e($qt4Lock['locked_reason']) : '' ?></small>
            <?php else: ?>
                <span class="badge badge--green">Bình thường</span>
            <?php endif ?>
        </p>
        <?php if (!$restricted): ?>
            <?php if ($qt4Locked): ?>
                <form class="inline-form" method="post" action="/admin/binh-luan/mo-khoa-tai-khoan/<?= e($customer->id) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_back" value="<?= e($qt4Back) ?>">
                    <button type="submit" class="btn btn--sm"><i class="fa-solid fa-lock-open"></i> Mở khoá</button>
                </form>
            <?php else: ?>
                <form class="inline-form" method="post" action="/admin/binh-luan/khoa-tai-khoan/<?= e($customer->id) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_back" value="<?= e($qt4Back) ?>">
                    <input class="input" type="text" name="reason" required minlength="<?= CommentService::REASON_MIN ?>" maxlength="<?= CommentService::REASON_MAX ?>"
                           aria-label="Lý do khoá bình luận" placeholder="Lý do khoá bình luận (spam nhiều lần...)" style="min-width:260px">
                    <button type="submit" class="btn btn--sm"><i class="fa-solid fa-user-lock"></i> Khoá bình luận</button>
                </form>
                <br><small class="muted">Khách bị khoá bình luận vẫn mua hàng và xoá bình luận của mình được.</small>
            <?php endif ?>
        <?php endif ?>
    </div>
</div>

<?php View::partial('admin/mail/_history', ['mails' => $qt4Mails]) ?>
