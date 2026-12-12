<?php
/**
 * "Sự cố của tôi" (UC-4.10): các ticket sự cố của khách có tài khoản, mới nhất trước. Chỉ xem.
 * Giữ khi làm lại giao diện: id="incident-list", data-incident-id trên từng dòng.
 *
 * @var App\Models\Incident[] $incidents
 */
$tones = ['ok' => 'status-completed', 'warn' => 'status-pending', 'info' => 'status-confirmed', 'muted' => ''];
page_meta(['title' => 'Sự cố của tôi', 'css' => ['/css/account.css', '/css/order.css'], 'noindex' => true]);
?>
<?php App\Core\View::partial('account/_head', ['heading' => 'Sự cố của tôi', 'active' => 'incidents']) ?>

<div class="wrap page-body">
  <?php if (!$incidents): ?>
    <div class="card empty">
      <span class="empty__icon" aria-hidden="true"><?= icon('headset') ?></span>
      <h2>Bạn chưa có sự cố nào</h2>
      <p>Khi đơn của bạn gặp sự cố (giao thất bại, sai hoặc thiếu món, món lỗi) và tiệm đã ghi nhận, bạn theo dõi việc xử lý ở đây.</p>
      <a class="btn" href="/lien-he">Báo sự cố cho tiệm</a>
    </div>
  <?php else: ?>
    <p class="muted orders-count"><?= e(count($incidents)) ?> sự cố, mới nhất ở trên</p>
    <ul class="orders-list" id="incident-list">
      <?php foreach ($incidents as $incident): ?>
        <li class="order-row" data-incident-id="<?= e($incident->id) ?>">
          <div>
            <p class="order-row__code"><a href="/tai-khoan/su-co/<?= e($incident->id) ?>"><?= e($incident->code) ?></a></p>
            <p class="order-row__items"><?= e($incident->typeLabel()) ?><?= $incident->orderCode !== null ? ' · đơn ' . e($incident->orderCode) : '' ?></p>
            <p class="order-row__meta">Ghi nhận lúc <?= e(date('H:i d/m/Y', strtotime($incident->createdAt))) ?></p>
          </div>
          <div class="order-row__badges">
            <span class="status-pill <?= e($tones[$incident->statusTone()] ?? '') ?>"><?= e($incident->statusLabel()) ?></span>
          </div>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
</div>
