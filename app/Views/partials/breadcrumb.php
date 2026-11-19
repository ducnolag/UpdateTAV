<?php
/**
 * Thanh đường dẫn (breadcrumb). Mục cuối là trang hiện tại nên không có liên kết.
 * Kèm dữ liệu có cấu trúc BreadcrumbList để máy tìm kiếm hiện đường dẫn trong kết quả.
 * @var array<int, array{name: string, url?: string}> $items
 */
$last = count($items) - 1;

$ld = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => app_url('/')]];
foreach ($items as $i => $item) {
    $entry = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $item['name']];
    if (!empty($item['url'])) {
        $entry['item'] = app_url($item['url']);
    }
    $ld[] = $entry;
}
page_meta(['jsonld' => [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ld]]]);
?>
<nav class="crumbs" aria-label="Đường dẫn">
  <ol class="crumbs__list">
    <li><a href="/">Trang chủ</a></li>
    <?php foreach ($items as $i => $item): ?>
      <li>
        <?= icon('chevron-right') ?>
        <?php if ($i === $last || empty($item['url'])): ?>
          <span aria-current="page"><?= e($item['name']) ?></span>
        <?php else: ?>
          <a href="<?= e($item['url']) ?>"><?= e($item['name']) ?></a>
        <?php endif ?>
      </li>
    <?php endforeach ?>
  </ol>
</nav>
