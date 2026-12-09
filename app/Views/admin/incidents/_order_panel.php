<?php
/**
 * Khối chăm sóc khách hàng của QT-4 ở trang chi tiết đơn trong quản trị: nút "Tạo ticket" (UC-4.10),
 * "Trả lời qua email" (UC-4.7), các ticket sự cố của đơn và thư đã gửi về đơn này.
 * Khối tự đọc dữ liệu của mình để trang đơn (QT-2) chỉ cần gọi một dòng View::partial.
 *
 * @var App\Models\Order $order
 */
use App\Models\Incident;
use App\Services\Support\CustomerMailService;
use App\Services\Support\IncidentService;

$qt4Incidents = (new IncidentService())->ofOrder($order->id);
$qt4Mails     = (new CustomerMailService())->history('order', $order->id);
$qt4Badge     = [Incident::STATUS_NEW => 'badge--urgent', Incident::STATUS_PROCESSING => 'badge--blue', Incident::STATUS_AWAITING => 'badge--amber',
                 Incident::STATUS_RESOLVED => 'badge--green', Incident::STATUS_REJECTED => ''];
$qt4Open      = array_filter($qt4Incidents, static function (Incident $i): bool { return $i->isOpen(); });
?>
<div class="card" id="su-co">
    <div class="card__head"><h3>Sự cố và chăm sóc khách</h3></div>
    <div class="card__body">
        <?php if (!$qt4Incidents): ?>
            <p class="muted">Đơn này chưa có ticket sự cố nào.</p>
        <?php else: ?>
            <dl class="detail-list">
                <?php foreach ($qt4Incidents as $qt4Incident): ?>
                    <dt><a href="/admin/su-co/<?= e($qt4Incident->id) ?>"><?= e($qt4Incident->code) ?></a></dt>
                    <dd><?= e($qt4Incident->typeLabel()) ?> <span class="badge <?= e($qt4Badge[$qt4Incident->status] ?? '') ?>"><?= e($qt4Incident->statusLabel()) ?></span>
                        <br><small><?= e(date('H:i d/m/Y', strtotime($qt4Incident->createdAt))) ?></small></dd>
                <?php endforeach ?>
            </dl>
        <?php endif ?>
        <?php if ($qt4Open): ?>
            <p class="muted"><small>Cùng một sự cố thì mở ticket đang có và ghi bổ sung, không tạo ticket mới.</small></p>
        <?php endif ?>
        <p>
            <a class="btn btn--sm" href="/admin/su-co/tao?don=<?= e($order->id) ?>"><i class="fa-solid fa-triangle-exclamation"></i> Tạo ticket</a>
            <a class="btn btn--sm" href="/admin/thu-khach/order/<?= e($order->id) ?>"><i class="fa-solid fa-envelope"></i> Trả lời qua email</a>
        </p>
        <?php if ($qt4Mails): ?>
            <p><strong>Thư đã gửi về đơn này</strong></p>
            <ul>
                <?php foreach ($qt4Mails as $qt4Mail): ?>
                    <li><small><?= e(date('H:i d/m/Y', strtotime($qt4Mail['sent_at'] ?? $qt4Mail['created_at']))) ?> ·
                        <?= e($qt4Mail['subject']) ?> · <?= $qt4Mail['status'] === 'sent' ? 'đã gửi' : 'nháp, chưa gửi được' ?>
                        <?php if ($qt4Mail['status'] !== 'sent'): ?>
                            · <a href="/admin/thu-khach/<?= e($qt4Mail['source']) ?>/<?= e($qt4Mail['source_id']) ?>?nhap=<?= e($qt4Mail['id']) ?>">mở nháp</a>
                        <?php endif ?></small></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </div>
</div>
