<?php
/** @var App\Models\Order[] $orders     một trang đơn hàng, mới nhất trước */
/** @var array              $summaries  [id đơn => ['names' => tên các món, 'quantity' => tổng số lượng]] */
/** @var int                $page */
/** @var int                $pages */
/** @var int                $total */
$success = flash('success');
$error   = flash('error');
page_meta(['title' => 'Đơn hàng của tôi', 'css' => ['/css/account.css', '/css/order.css'], 'noindex' => true]);
?>
<?php App\Core\View::partial('account/_head', ['heading' => 'Đơn hàng của tôi', 'active' => 'orders', 'success' => $success, 'error' => $error]) ?>

<div class="wrap page-body">
  <?php if (!$orders): ?>
    <div class="card empty">
      <span class="empty__icon" aria-hidden="true"><?= icon('receipt') ?></span>
      <h2>Bạn chưa có đơn nào</h2>
      <p>Đơn bạn đặt trên web sẽ hiện ở đây để theo dõi, đặt lại hoặc đánh giá món.</p>
      <a class="btn" href="/san-pham">Xem thực đơn</a>
    </div>
  <?php else: ?>
    <p class="muted orders-count"><?= e($total) ?> đơn, mới nhất ở trên</p>
    <ul class="orders-list">
      <?php foreach ($orders as $order): ?>
        <?php $summary = $summaries[$order->id] ?? ['names' => '', 'quantity' => 0]; ?>
        <li class="order-row">
          <div>
            <p class="order-row__code"><a href="<?= e($order->url()) ?>"><?= e($order->code) ?></a></p>
            <p class="order-row__items"><?= e($summary['names']) ?></p>
            <p class="order-row__meta"><?= e($summary['quantity']) ?> món · <?= e(date('H:i d/m/Y', strtotime($order->createdAt))) ?></p>
          </div>
          <div class="order-row__badges">
            <span class="status-pill status-<?= e($order->status) ?>"><?= e($order->statusLabel()) ?></span>
            <span class="status-pill pay-<?= e($order->paymentStatus) ?>"><?= e($order->paymentStatusLabel()) ?></span>
          </div>
          <p class="order-row__total num"><?= e(money($order->total)) ?></p>
        </li>
      <?php endforeach ?>
    </ul>

    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Phân trang đơn hàng">
        <?php if ($page > 1): ?>
          <a href="/tai-khoan/don-hang?page=<?= e($page - 1) ?>" rel="prev" aria-label="Trang trước"><?= icon('chevron-left') ?></a>
        <?php endif ?>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php if ($i === $page): ?>
            <span aria-current="page"><?= e($i) ?></span>
          <?php elseif ($i === 1 || $i === $pages || abs($i - $page) <= 2): ?>
            <a href="/tai-khoan/don-hang?page=<?= e($i) ?>"><?= e($i) ?></a>
          <?php elseif (abs($i - $page) === 3): ?>
            <span class="is-gap">…</span>
          <?php endif ?>
        <?php endfor ?>
        <?php if ($page < $pages): ?>
          <a href="/tai-khoan/don-hang?page=<?= e($page + 1) ?>" rel="next" aria-label="Trang sau"><?= icon('chevron-right') ?></a>
        <?php endif ?>
      </nav>
    <?php endif ?>
  <?php endif ?>
</div>
