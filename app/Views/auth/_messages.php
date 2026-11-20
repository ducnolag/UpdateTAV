<?php
// Thông báo một lần (lỗi / thông tin) do controller đặt bằng flash().
$error = flash('error');
$info  = flash('info');
?>
<?php if ($error): ?>
  <div class="alert alert--err message error" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div>
<?php elseif ($info): ?>
  <div class="alert alert--ok message info" role="status"><?= icon('circle-check') ?><span><?= e($info) ?></span></div>
<?php endif ?>
