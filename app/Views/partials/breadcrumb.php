<?php
/**
 * Thanh đường dẫn (breadcrumb) + dữ liệu BreadcrumbList cho máy tìm kiếm. Mục cuối là trang hiện tại.
 * @var array<int, array{name: string, url?: string}> $items
 */
$last  = count($items) - 1;
$trail = array_merge([['name' => 'Trang chủ', 'url' => '/']], $items);
$list  = [];
foreach ($trail as $i => $item) {
    $entry = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item['name']];
    if (!empty($item['url'])) {
        $entry['item'] = app_url($item['url']);
    }
    $list[] = $entry;
}
page_meta(['jsonld' => [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list]]]);
?>
<nav class="crumbs" aria-label="Đường dẫn">
  <ol>
    <li><a href="/">Trang chủ</a></li>
    <?php foreach ($items as $i => $item): ?>
      <?php if ($i === $last || empty($item['url'])): ?>
        <li><span aria-current="page"><?= e($item['name']) ?></span></li>
      <?php else: ?>
        <li><a href="<?= e($item['url']) ?>"><?= e($item['name']) ?></a></li>
      <?php endif ?>
    <?php endforeach ?>
  </ol>
</nav>
