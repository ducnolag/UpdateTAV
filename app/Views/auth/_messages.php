<?php
// Hiển thị thông báo một lần (lỗi / thông tin) do controller đặt bằng flash().
$error = flash('error');
$info  = flash('info');
?>
<?php if ($error): ?>
    <div class="message error" role="alert"><?= e($error) ?></div>
<?php elseif ($info): ?>
    <div class="message info" role="status"><?= e($info) ?></div>
<?php else: ?>
    <div class="message"></div>
<?php endif ?>
