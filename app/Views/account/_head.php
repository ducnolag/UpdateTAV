<?php
/**
 * Đầu trang của khu vực tài khoản: tiêu đề, thanh điều hướng, thông báo một lần.
 * @var string      $heading
 * @var string      $active
 * @var string|null $success
 * @var string|null $error
 */
?>
<div class="page-head account-head">
  <div class="wrap">
    <h1 class="h1"><?= e($heading) ?></h1>
    <?php App\Core\View::partial('account/_nav', ['active' => $active]) ?>
  </div>
</div>
<?php if (!empty($success) || !empty($error)): ?>
  <div class="wrap account-alerts">
    <?php if (!empty($success)): ?><div class="alert alert--ok account-alert ok" role="status"><?= icon('circle-check') ?><span><?= e($success) ?></span></div><?php endif ?>
    <?php if (!empty($error)): ?><div class="alert alert--err account-alert err" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div><?php endif ?>
  </div>
<?php endif ?>
