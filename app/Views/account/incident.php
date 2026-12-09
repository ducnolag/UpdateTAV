<?php
/**
 * Chi tiết một ticket sự cố của khách (UC-4.10 bước 9): trạng thái, kết quả và diễn biến tiệm công khai. Chỉ xem.
 *
 * @var App\Models\Incident $incident
 * @var array[]             $events  diễn biến công khai: note, created_at
 */
use App\Models\Incident;

$tones = ['ok' => 'status-completed', 'warn' => 'status-pending', 'info' => 'status-confirmed', 'muted' => ''];
$time  = static function (?string $d): string { return $d === null ? '' : date('H:i d/m/Y', strtotime($d)); };
page_meta(['title' => 'Sự cố ' . $incident->code, 'css' => ['/css/account.css', '/css/order.css'], 'noindex' => true]);
?>
<?php App\Core\View::partial('account/_head', ['heading' => 'Sự cố ' . $incident->code, 'active' => 'incidents']) ?>

<div class="wrap page-body">
  <p><a class="link" href="/tai-khoan/su-co"><?= icon('arrow-left', 'ico--sm') ?> Tất cả sự cố</a></p>

  <section class="card" aria-labelledby="incidentTitle">
    <h2 class="card__title" id="incidentTitle"><?= e($incident->typeLabel()) ?></h2>
    <ul class="info-list">
      <li><span><span class="status-pill <?= e($tones[$incident->statusTone()] ?? '') ?>" id="incident-status"><?= e($incident->statusLabel()) ?></span></span></li>
      <?php if ($incident->orderCode !== null): ?>
        <li><span>Đơn hàng <a class="link" href="/don-hang/<?= e(rawurlencode($incident->orderCode)) ?>"><?= e($incident->orderCode) ?></a></span></li>
      <?php endif ?>
      <li><span>Tiệm ghi nhận lúc <?= e($time($incident->createdAt)) ?></span></li>
    </ul>

    <?php if ($incident->status === Incident::STATUS_REJECTED && $incident->rejectReason !== null): ?>
      <p class="alert alert--err">Tiệm đã kiểm tra và từ chối sự cố này. Lý do: <strong><?= e($incident->rejectReason) ?></strong></p>
    <?php elseif ($incident->status === Incident::STATUS_RESOLVED && $incident->conclusion !== null): ?>
      <p class="alert alert--ok">Tiệm đã giải quyết xong lúc <?= e($time($incident->closedAt)) ?>. Kết quả: <?= nl2br(e($incident->conclusion)) ?></p>
    <?php elseif ($incident->status === Incident::STATUS_AWAITING): ?>
      <p class="alert alert--warn">Tiệm đang chuyển tiền hoàn cho bạn.</p>
    <?php elseif ($incident->status === Incident::STATUS_NEW): ?>
      <p class="alert">Tiệm đã ghi nhận và đang kiểm tra sự cố.</p>
    <?php else: ?>
      <p class="alert">Tiệm đang xử lý sự cố này.</p>
    <?php endif ?>
  </section>

  <section class="card" aria-labelledby="incidentEvents">
    <h2 class="card__title" id="incidentEvents">Diễn biến</h2>
    <?php if (!$events): ?>
      <p class="muted">Chưa có diễn biến nào.</p>
    <?php else: ?>
      <ol class="timeline">
        <?php foreach (array_reverse($events) as $event): ?>
          <li class="timeline__item">
            <p class="timeline__label"><?= nl2br(e($event['note'])) ?></p>
            <time class="timeline__time" datetime="<?= e(date('c', strtotime($event['created_at']))) ?>"><?= e($time($event['created_at'])) ?></time>
          </li>
        <?php endforeach ?>
      </ol>
    <?php endif ?>
  </section>

  <p class="hint">Cần bổ sung thông tin? Bạn <a class="link" href="/lien-he">gửi liên hệ</a> kèm mã đơn hoặc gọi tiệm<?php $shopPhone = shop_info()['phone']; if ($shopPhone !== ''): ?> số <a class="link" href="tel:<?= e($shopPhone) ?>"><?= e($shopPhone) ?></a><?php endif ?>.</p>
</div>
