<?php
/** @var App\Models\Order[] $orders     một trang đơn hàng, mới nhất trước */
/** @var array              $summaries  [id đơn => ['names' => tên các món, 'quantity' => tổng số lượng]] */
/** @var int                $page */
/** @var int                $pages */
/** @var int                $total */
$success = flash('success');
$error   = flash('error');
?>
<link rel="stylesheet" href="/css/orders.css">
<link rel="stylesheet" href="/css/account.css">

<div class="order-page">
  <div class="order-wrap">
    <a href="/tai-khoan" class="order-back"><i class="fa-solid fa-arrow-left"></i> Tài khoản của tôi</a>
    <?php App\Core\View::partial('account/_nav', ['active' => 'orders']) ?>

    <div class="order-head">
      <div>
        <h1>Đơn hàng của tôi</h1>
        <p class="order-sub">Tổng số: <?= e($total) ?> đơn hàng</p>
      </div>
    </div>

    <?php if ($success): ?><div class="order-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
    <?php if ($error): ?><div class="order-alert err" role="alert"><?= e($error) ?></div><?php endif ?>

    <?php if (!$orders): ?>
      <div class="order-card order-empty">
        <i class="fas fa-shopping-basket"></i>
        <p>Bạn chưa có đơn hàng nào.</p>
        <a href="/san-pham" class="order-btn primary">Mua sắm ngay</a>
      </div>
    <?php else: ?>
      <div class="order-card order-table-card">
        <table class="order-table">
          <thead>
            <tr>
              <th>Mã đơn</th>
              <th>Món</th>
              <th>Ngày đặt</th>
              <th class="text-right">Tổng tiền</th>
              <th>Thanh toán</th>
              <th>Trạng thái</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $order): ?>
              <?php $summary = $summaries[$order->id] ?? ['names' => '', 'quantity' => 0]; ?>
              <tr>
                <td data-label="Mã đơn"><a href="<?= e($order->url()) ?>" class="order-code"><?= e($order->code) ?></a></td>
                <td data-label="Món" class="order-names">
                  <span><?= e($summary['names']) ?></span>
                  <small><?= e($summary['quantity']) ?> món</small>
                </td>
                <td data-label="Ngày đặt"><?= e(date('H:i d/m/Y', strtotime($order->createdAt))) ?></td>
                <td data-label="Tổng tiền" class="text-right"><strong><?= e(money($order->total)) ?></strong></td>
                <td data-label="Thanh toán"><span class="pay-badge pay-<?= e($order->paymentStatus) ?>"><?= e($order->paymentStatusLabel()) ?></span></td>
                <td data-label="Trạng thái"><span class="order-badge status-<?= e($order->status) ?>"><?= e($order->statusLabel()) ?></span></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>

      <?php if ($pages > 1): ?>
        <nav class="order-pagination" aria-label="Phân trang đơn hàng">
          <?php if ($page > 1): ?>
            <a href="/tai-khoan/don-hang?page=<?= e($page - 1) ?>" rel="prev">&laquo; Trước</a>
          <?php endif ?>
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?>
              <span class="current" aria-current="page"><?= e($i) ?></span>
            <?php elseif ($i === 1 || $i === $pages || abs($i - $page) <= 2): ?>
              <a href="/tai-khoan/don-hang?page=<?= e($i) ?>"><?= e($i) ?></a>
            <?php elseif (abs($i - $page) === 3): ?>
              <span class="gap">…</span>
            <?php endif ?>
          <?php endfor ?>
          <?php if ($page < $pages): ?>
            <a href="/tai-khoan/don-hang?page=<?= e($page + 1) ?>" rel="next">Sau &raquo;</a>
          <?php endif ?>
        </nav>
      <?php endif ?>
    <?php endif ?>
  </div>
</div>
