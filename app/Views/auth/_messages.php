<?php
// Hiển thị thông báo một lần (lỗi / thông tin) do controller đặt bằng flash().
// Khối lỗi có id "form-error" để các ô nhập gắn aria-describedby vào đúng thông báo.
$error = flash('error');
$info  = flash('info');
?>
<?php if ($error): ?>
    <p class="alert alert--err" role="alert" id="form-error"><?= icon('circle-alert') ?> <span><?= e($error) ?></span></p>
<?php elseif ($info): ?>
    <p class="alert alert--ok" role="status"><?= icon('circle-check') ?> <span><?= e($info) ?></span></p>
<?php endif ?>
