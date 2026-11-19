<?php
/**
 * Thanh đường dẫn (breadcrumb). Mục cuối là trang hiện tại nên không có liên kết.
 * @var array<int, array{name: string, url?: string}> $items
 */
$last = count($items) - 1;
?>
<nav aria-label="breadcrumb" class="breadcrumb-wrapper">
  <ol class="breadcrumb-list">
    <li class="breadcrumb-item">
      <a href="/"><i class="fa-solid fa-house"></i> Trang chủ</a>
    </li>
    <?php foreach ($items as $i => $item): ?>
      <li class="breadcrumb-separator"><i class="fa-solid fa-chevron-right"></i></li>
      <?php if ($i === $last || empty($item['url'])): ?>
        <li class="breadcrumb-item active" aria-current="page"><?= e($item['name']) ?></li>
      <?php else: ?>
        <li class="breadcrumb-item"><a href="<?= e($item['url']) ?>"><?= e($item['name']) ?></a></li>
      <?php endif ?>
    <?php endforeach ?>
  </ol>
</nav>
