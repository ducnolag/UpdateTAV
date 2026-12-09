<?php
use App\Core\View;

/**
 * Chi tiết một tin liên hệ (UC-4.6): thông tin người gửi, nội dung và các nút "Trả lời qua email", "Tặng mã", "Tạo ticket".
 *
 * @var App\Models\ContactMessage $message
 * @var array{order: ?array, customer: ?array} $links  đơn theo mã khách ghi, tài khoản của người gửi
 * @var array[] $mails                thư đã gửi / nháp cho tin này (UC-4.7)
 * @var App\Models\Incident[] $incidents  ticket sự cố của đơn khách ghi (UC-4.10)
 * @var bool   $isOwner
 * @var string $back
 */
$time = function (?string $d): string { return $d ? date('H:i d/m/Y', strtotime($d)) : '—'; };
$order    = $links['order'];
$customer = $links['customer'];
$ticketUrl = '/admin/su-co/tao?lien-he=' . $message->id . ($order !== null ? '&don=' . (int) $order['id'] : '');
?>
<div class="page-head">
    <div>
        <h2>Tin nhắn <?= e($message->code()) ?> của <?= e($message->name) ?></h2>
        <p>Gửi lúc <?= e($time($message->createdAt)) ?> ·
            <span class="badge <?= $message->isNew() ? 'badge--amber' : 'badge--green' ?>"><?= e($message->statusLabel()) ?></span>
            <?php if (!$message->isNew() && $message->handledAt !== null): ?>
                · <?= e((string) ($message->handlerName ?? 'Nhân viên')) ?> xử lý lúc <?= e($time($message->handledAt)) ?>
            <?php endif ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/lien-he"><i class="fa-solid fa-arrow-left"></i> Về hộp thư</a>
    </div>
</div>

<div class="card">
    <div class="card__body">
        <dl class="form-grid">
            <div class="field">
                <dt><strong>Họ và tên</strong></dt>
                <dd><?= e($message->name) ?>
                    <?php if ($customer !== null): ?> · <a href="/admin/khach-hang/<?= e($customer['id']) ?>">Tài khoản: <?= e($customer['full_name']) ?></a><?php else: ?> <small class="muted">· chưa có tài khoản</small><?php endif ?></dd>
            </div>
            <div class="field">
                <dt><strong>Email</strong></dt>
                <dd><a href="mailto:<?= e($message->email) ?>"><?= e($message->email) ?></a></dd>
            </div>
            <div class="field">
                <dt><strong>Số điện thoại</strong></dt>
                <dd><?= $message->phone !== null ? '<a href="tel:' . e($message->phone) . '">' . e($message->phone) . '</a>' : '<span class="muted">Không để lại</span>' ?></dd>
            </div>
            <div class="field">
                <dt><strong>Mã đơn liên quan</strong></dt>
                <dd>
                    <?php if ($message->orderCode === null): ?>
                        <span class="muted">Không ghi</span>
                    <?php elseif ($order !== null): ?>
                        <a href="/admin/don-hang/<?= e($order['id']) ?>"><?= e($message->orderCode) ?></a>
                    <?php else: ?>
                        <?= e($message->orderCode) ?> <small class="muted">(không tìm thấy đơn này)</small>
                    <?php endif ?>
                </dd>
            </div>
            <div class="field field--full">
                <dt><strong>Nội dung</strong></dt>
                <dd style="white-space:pre-line"><?= e($message->message) ?></dd>
            </div>
        </dl>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <a class="btn" href="/admin/thu-khach/contact/<?= e($message->id) ?>"><i class="fa-solid fa-envelope"></i> Trả lời qua email</a>
            <?php if ($customer !== null): ?>
                <a class="btn" href="/admin/tang-ma/<?= e($customer['id']) ?>?nguon=contact&amp;id=<?= e($message->id) ?>"><i class="fa-solid fa-gift"></i> Tặng mã</a>
            <?php else: ?>
                <span class="btn is-disabled" aria-disabled="true" title="Khách chưa có tài khoản nên không tặng mã vào ví được. Bạn có thể đọc cho khách một mã công khai qua điện thoại."><i class="fa-solid fa-gift"></i> Tặng mã</span>
            <?php endif ?>
            <a class="btn" href="<?= e($ticketUrl) ?>"><i class="fa-solid fa-triangle-exclamation"></i> Tạo ticket</a>

            <form class="inline-form" method="post" action="/admin/lien-he/<?= e($message->id) ?>/xu-ly">
                <?= csrf_field() ?>
                <input type="hidden" name="_from" value="detail">
                <input type="hidden" name="handled" value="<?= $message->isNew() ? '1' : '0' ?>">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-check"></i> <?= $message->isNew() ? 'Đánh dấu đã xử lý' : 'Mở lại' ?>
                </button>
            </form>
            <?php if ($isOwner): ?>
                <form class="inline-form" method="post" action="/admin/lien-he/<?= e($message->id) ?>/xoa"
                      data-confirm="Xoá tin nhắn này? Thao tác này không hoàn tác được." data-confirm-label="Xoá">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--danger"><i class="fa-solid fa-trash"></i> Xoá</button>
                </form>
            <?php endif ?>
        </div>
        <?php if ($customer === null): ?>
            <p class="muted"><small>Khách chưa có tài khoản nên không tặng mã vào ví được; có thể đọc cho khách một mã công khai qua điện thoại.</small></p>
        <?php endif ?>
    </div>
</div>

<?php if ($incidents): ?>
    <div class="card">
        <div class="card__head"><h3>Ticket sự cố của đơn <?= e((string) $message->orderCode) ?></h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mã</th><th>Loại</th><th>Trạng thái</th><th>Tạo lúc</th></tr></thead>
                <tbody>
                <?php foreach ($incidents as $incident): ?>
                    <tr>
                        <td><a class="table__title" href="/admin/su-co/<?= e($incident->id) ?>"><?= e($incident->code) ?></a></td>
                        <td><?= e($incident->typeLabel()) ?></td>
                        <td><span class="badge <?= $incident->isOpen() ? 'badge--amber' : '' ?>"><?= e($incident->statusLabel()) ?></span></td>
                        <td class="nowrap"><?= e($time($incident->createdAt)) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif ?>

<?php View::partial('admin/mail/_history', ['mails' => $mails]) ?>
