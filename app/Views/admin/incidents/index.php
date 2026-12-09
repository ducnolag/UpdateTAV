<?php
use App\Core\View;
use App\Models\Incident;

/**
 * Sổ sự cố (UC-4.10). Mặc định lọc ticket đang mở.
 *
 * @var Incident[] $incidents
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $state      dang-mo | tat-ca | moi | dang-xu-ly | cho-chuyen-tien | da-giai-quyet | tu-choi
 * @var string $type       khoá của Incident::TYPES hoặc ''
 * @var string $keyword
 * @var int    $openCount
 */
$tabs = ['dang-mo' => 'Đang mở', 'moi' => 'Mới', 'dang-xu-ly' => 'Đang xử lý', 'cho-chuyen-tien' => 'Chờ chuyển tiền',
         'da-giai-quyet' => 'Đã giải quyết', 'tu-choi' => 'Từ chối', 'tat-ca' => 'Tất cả'];
$query = array_filter(['trang-thai' => $state !== 'dang-mo' ? $state : null, 'loai' => $type, 'q' => $keyword], function ($v): bool { return $v !== null && $v !== ''; });
$badge = [Incident::STATUS_NEW => 'badge--urgent', Incident::STATUS_PROCESSING => 'badge--blue', Incident::STATUS_AWAITING => 'badge--amber',
          Incident::STATUS_RESOLVED => 'badge--green', Incident::STATUS_REJECTED => ''];
$time  = function (?string $d): string { return $d ? date('H:i d/m/Y', strtotime($d)) : '—'; };
?>
<div class="page-head">
    <div>
        <h2>Sự cố</h2>
        <p>Ticket sự cố của đơn web, đơn quầy và đơn sàn. Ticket được mở từ trang đơn hoặc tin liên hệ; hệ thống tự mở khi giao thất bại, tiền về cho đơn đã huỷ, tiền COD nộp lệch.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/su-co/tao"><i class="fa-solid fa-plus"></i> Tạo ticket</a>
    </div>
</div>

<nav class="tabs" aria-label="Lọc theo trạng thái">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="tabs__item<?= $state === $key ? ' is-active' : '' ?>" href="/admin/su-co<?= $key === 'dang-mo' ? '' : '?trang-thai=' . e($key) ?>">
            <?= e($label) ?><?php if ($key === 'dang-mo'): ?> <span class="tabs__count"><?= e($openCount) ?></span><?php endif ?>
        </a>
    <?php endforeach ?>
</nav>

<form class="toolbar" method="get" action="/admin/su-co">
    <?php if ($state !== 'dang-mo'): ?><input type="hidden" name="trang-thai" value="<?= e($state) ?>"><?php endif ?>
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Mã ticket, mã đơn, tên khách, số điện thoại, mô tả" value="<?= e($keyword) ?>">
    </div>
    <div class="field">
        <label for="loai">Loại sự cố</label>
        <select class="select" id="loai" name="loai">
            <option value="">Tất cả</option>
            <?php foreach (Incident::TYPES as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $type === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-filter"></i> Lọc</button>
    <?php if ($type !== '' || $keyword !== ''): ?><a class="btn" href="/admin/su-co<?= $state !== 'dang-mo' ? '?trang-thai=' . e($state) : '' ?>">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$incidents): ?>
        <div class="empty">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <p><?= $type !== '' || $keyword !== '' ? 'Không có ticket nào khớp bộ lọc.' : ($state === 'dang-mo' ? 'Không có ticket nào đang mở.' : 'Chưa có ticket nào.') ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Ticket</th><th>Loại sự cố</th><th>Đơn</th><th>Khách</th><th>Trạng thái</th><th>Tạo lúc</th><th>Cập nhật</th></tr>
                </thead>
                <tbody>
                <?php foreach ($incidents as $incident): ?>
                    <tr>
                        <td><a class="table__title" href="/admin/su-co/<?= e($incident->id) ?>"><?= e($incident->code) ?></a>
                            <br><small class="muted"><?= e($incident->sourceLabel()) ?></small></td>
                        <td><?= e($incident->typeLabel()) ?><br><small><?= e(mb_strimwidth($incident->description, 0, 90, '…')) ?></small></td>
                        <td><?= $incident->orderId !== null ? '<a href="/admin/don-hang/' . e($incident->orderId) . '">' . e((string) $incident->orderCode) . '</a>' : '<span class="muted">Không gắn đơn</span>' ?></td>
                        <td><?= e($incident->customerName() !== '' ? $incident->customerName() : '—') ?>
                            <?php if ($incident->userId === null && $incident->orderId !== null): ?><br><small class="muted">Không có tài khoản</small><?php endif ?></td>
                        <td><span class="badge <?= e($badge[$incident->status] ?? '') ?>"><?= e($incident->statusLabel()) ?></span>
                            <?php if ($incident->pendingAction !== 'none'): ?><br><small><?= e(Incident::ACTIONS[$incident->pendingAction] ?? '') ?> đang dở</small><?php endif ?></td>
                        <td class="nowrap"><?= e($time($incident->createdAt)) ?></td>
                        <td class="nowrap"><?= e($time($incident->updatedAt)) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/su-co', 'query' => $query, 'unit' => 'ticket',
        ]) ?>
    </div>
</div>
