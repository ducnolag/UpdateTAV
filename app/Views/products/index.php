<?php
use App\Core\View;
use App\Services\Catalog\CatalogService;

/**
 * Thực đơn: /san-pham (cả thực đơn chia theo danh mục), /san-pham/danh-muc/{slug} và kết quả tìm kiếm (có phân trang).
 *
 * @var App\Models\Product[]  $products
 * @var App\Models\Category[] $categories
 * @var App\Models\Category|null $category  Danh mục đang lọc (null: tất cả)
 * @var array<string, string> $sorts        Mã sắp xếp => nhãn
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $sort
 * @var string $keyword
 * @var array|null $fullMenu  [['category' => Category, 'products' => Product[]], ...] khi xem cả thực đơn
 * @var array<int, true> $withOptions
 * @var array|null $tag   Nhãn đang lọc (id, name, slug); null: không lọc theo nhãn (UC-5.2)
 * @var array[]    $tags  Các nhãn khách lọc được: id, name, slug
 */

$baseUrl = $category === null ? '/san-pham' : $category->url();
$allCount = 0;
foreach ($categories as $c) {
    $allCount += $c->productCount;
}

$tagSlug = $tag['slug'] ?? '';
$byId = [];
$children = [];
foreach ($categories as $c) { $byId[$c->id] = $c; }
foreach ($categories as $c) {
    $parent = $c->parentId !== null && isset($byId[$c->parentId]) ? $c->parentId : 0;
    $children[$parent][] = $c;
}
$pathCategories = [];
$cursor = $category;
while ($cursor !== null && !isset($pathCategories[$cursor->id])) {
    $pathCategories[$cursor->id] = $cursor;
    $cursor = $cursor->parentId !== null ? ($byId[$cursor->parentId] ?? null) : null;
}
$pathCategories = array_reverse($pathCategories, true);
$rootCategory = $pathCategories ? reset($pathCategories) : null;
$filterUrl = static function (string $url, string $selectedTag) use ($keyword, $sort): string {
    $query = [];
    if ($keyword !== '') { $query['q'] = $keyword; }
    if ($sort !== CatalogService::DEFAULT_SORT) { $query['sap-xep'] = $sort; }
    if ($selectedTag !== '') { $query['nhan'] = $selectedTag; }
    return $url . ($query ? '?' . http_build_query($query) : '');
};
if ($keyword !== '') {
    $heading = 'Kết quả cho “' . $keyword . '”' . ($category === null ? '' : ' trong ' . $category->name);
    $intro   = $total > 0 ? 'Tìm thấy ' . $total . ' món.' : 'Không có món nào khớp. Thử từ khoá ngắn hơn, ví dụ “gà” hoặc “trà”.';
} elseif ($tag !== null) {
    $heading = $tag['name'] . ($category === null ? '' : ' trong ' . $category->name);
    $intro   = '';
} elseif ($category !== null) {
    $heading = $category->name;
    $intro   = 'Bấm + để thêm nhanh, món có độ cay hoặc cấp độ sẽ hỏi bạn chọn trước.';
} else {
    $heading = 'Thực đơn';
    $intro   = 'Bấm + để thêm nhanh vào giỏ.';
}

// Đường dẫn tới một trang của danh sách hiện tại, giữ nguyên từ khoá và kiểu sắp xếp
$pageUrl = function (int $number) use ($baseUrl, $keyword, $sort, $tagSlug): string {
    $query = [];
    if ($keyword !== '') {
        $query['q'] = $keyword;
    }
    if ($tagSlug !== '') {
        $query['nhan'] = $tagSlug;
    }
    if ($sort !== CatalogService::DEFAULT_SORT) {
        $query['sap-xep'] = $sort;
    }
    if ($number > 1) {
        $query['trang'] = $number;
    }
    return $baseUrl . ($query ? '?' . http_build_query($query) : '');
};

$crumbs = [['name' => 'Thực đơn', 'url' => '/san-pham']];
if ($category !== null) {
    $crumbs[] = ['name' => $category->name, 'url' => $category->url()];
}
if ($keyword !== '') {
    $crumbs[] = ['name' => 'Tìm kiếm'];
}

$meta = [
    'title'       => $keyword !== '' ? 'Tìm “' . $keyword . '”' : ($category !== null ? $category->name . ' - Thực đơn' : 'Thực đơn'),
    'description' => $category !== null
        ? $category->name . ' của Tiệm Ăn Vặt Ngon Nhất Thế Giới, đặt trên web, giao tận nơi ở Hà Nội.'
        : 'Thực đơn đầy đủ: mì cay 8 cấp độ, mì trộn, đồ ăn vặt, đồ ăn kèm và đồ uống. Giá niêm yết, đặt trên web, giao tận nơi.',
    'css'         => ['/css/menu.css'],
    'js'          => ['/js/products.js'],
    'canonical'   => app_url($pageUrl($page)),
];
if ($keyword !== '') {
    $meta['noindex'] = true;
}
page_meta($meta);

$cardSizes = '(min-width: 1240px) 290px, (min-width: 1024px) 23vw, (min-width: 640px) 31vw, 47vw';
$firstRow = 0;
?>
<div class="page-head menu-head">
  <div class="wrap">
    <?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>
    <div class="menu-head__row">
      <div>
        <h1 class="h1"><?= e($heading) ?></h1>
        <?php if ($keyword !== '' && $total === 0): ?><p class="lead"><?= e($intro) ?></p><?php endif ?>
      </div>
      <form class="menu-tools" method="get" action="<?= e($baseUrl) ?>" id="menuTools" role="search">
        <div class="input-wrap menu-tools__search">
          <label class="sr-only" for="menuSearch">Tìm món<?= $category !== null ? ' trong ' . e($category->name) : '' ?></label>
          <input class="input" id="menuSearch" type="search" name="q" value="<?= e($keyword) ?>" maxlength="100"
                 placeholder="<?= $category !== null ? 'Tìm trong ' . e($category->name) : 'Tìm món' ?>" enterkeyhint="search">
          <button class="icon-btn input-wrap__btn" type="submit" aria-label="Tìm"><?= icon('search') ?></button>
        </div>
        <div class="menu-tools__sort">
          <label class="sr-only" for="sortSelect">Sắp xếp</label>
          <select class="select" id="sortSelect" name="sap-xep">
            <?php foreach ($sorts as $key => $label): ?>
              <option value="<?= e($key) ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
          </select>
          <noscript><button type="submit" class="btn btn--ghost btn--sm">Áp dụng</button></noscript>
        </div>
        <div class="menu-tools__view" role="group" aria-label="Kiểu xem">
          <button type="button" class="view-btn" data-view="grid" aria-pressed="true" title="Xem dạng lưới" aria-label="Xem dạng lưới"><?= icon('layout-grid') ?></button>
          <button type="button" class="view-btn" data-view="list" aria-pressed="false" title="Xem dạng danh sách" aria-label="Xem dạng danh sách"><?= icon('list') ?></button>
        </div>
        <?php if ($tagSlug !== ''): ?><input type="hidden" name="nhan" value="<?= e($tagSlug) ?>"><?php endif ?>
      </form>
    </div>
  </div>
</div>

<nav class="menu-tabs" aria-label="Danh mục món" id="menuTabs">
  <div class="wrap menu-filters">
    <div class="menu-filter-row"><span class="menu-filter-row__label">Danh mục</span><div class="menu-tabs__inner">
      <a class="chip" href="<?= e($filterUrl('/san-pham', $tagSlug)) ?>"<?= $category === null ? ' aria-current="page"' : '' ?>>Tất cả</a>
      <?php foreach ($children[0] ?? [] as $c): ?>
        <a class="chip" href="<?= e($filterUrl($c->url(), $tagSlug)) ?>"<?= $rootCategory !== null && $rootCategory->id === $c->id ? ' aria-current="page"' : '' ?>><?= e($c->name) ?></a>
      <?php endforeach ?>
    </div></div>
    <?php foreach ($pathCategories as $parent): ?>
      <?php if (!empty($children[$parent->id])): ?>
        <div class="menu-filter-row menu-filter-row--sub"><span class="menu-filter-row__label">Loại</span><div class="menu-tabs__inner">
          <a class="chip" href="<?= e($filterUrl($parent->url(), $tagSlug)) ?>"<?= $category !== null && $category->id === $parent->id ? ' aria-current="page"' : '' ?>>Tất cả <?= e($parent->name) ?></a>
          <?php foreach ($children[$parent->id] as $c): ?>
            <a class="chip" href="<?= e($filterUrl($c->url(), $tagSlug)) ?>"<?= isset($pathCategories[$c->id]) ? ' aria-current="page"' : '' ?>><?= e($c->name) ?></a>
          <?php endforeach ?>
        </div></div>
      <?php endif ?>
    <?php endforeach ?>
    <?php if ($tags): ?><div class="menu-filter-row menu-filter-row--tags"><span class="menu-filter-row__label">Nhãn</span><div class="menu-tabs__inner">
      <a class="chip" href="<?= e($filterUrl($baseUrl, '')) ?>"<?= $tagSlug === '' ? ' aria-current="page"' : '' ?>>Tất cả</a>
      <?php foreach ($tags as $t): ?><a class="chip" href="<?= e($filterUrl($baseUrl, $t['slug'])) ?>"<?= $tagSlug === $t['slug'] ? ' aria-current="page"' : '' ?>><?= e($t['name']) ?></a><?php endforeach ?>
    </div></div><?php endif ?>
  </div>
</nav>

<div class="wrap menu-body">
  <?php if ($fullMenu !== null): ?>
    <?php foreach ($fullMenu as $i => $group): ?>
      <section class="menu-group" id="dm-<?= e($group['category']->slug) ?>" aria-labelledby="dm-<?= e($group['category']->slug) ?>-h">
        <div class="menu-group__head">
          <h2 class="h3" id="dm-<?= e($group['category']->slug) ?>-h"><?= e($group['category']->name) ?></h2>
          <a class="link-arrow" href="<?= e($group['category']->url()) ?>">Trang <?= e($group['category']->name) ?></a>
        </div>
        <div class="p-grid">
          <?php foreach ($group['products'] as $j => $p): ?>
            <?php View::partial('partials/product_card', [
                'p' => $p, 'hasOptions' => isset($withOptions[$p->id]), 'sizes' => $cardSizes, 'priority' => $i === 0 && $j < 2,
            ]) ?>
          <?php endforeach ?>
        </div>
      </section>
    <?php endforeach ?>
  <?php elseif (!$products): ?>
    <div class="empty">
      <?= icon('search') ?>
      <h2>Chưa tìm thấy món nào</h2>
      <p><?= $keyword !== '' ? 'Không có món nào khớp “' . e($keyword) . '”. Bạn thử từ khoá ngắn hơn hoặc xem cả thực đơn.' : ($tag !== null ? 'Mục “' . e($tag['name']) . '” hiện chưa có món' . ($category !== null ? ' trong danh mục này.' : '.') : 'Danh mục này hiện chưa có món.') ?></p>
      <a class="btn" href="/san-pham">Xem cả thực đơn</a>
    </div>
  <?php else: ?>
    <div class="p-grid">
      <?php foreach ($products as $j => $p): ?>
        <?php View::partial('partials/product_card', [
            'p' => $p, 'hasOptions' => isset($withOptions[$p->id]), 'sizes' => $cardSizes, 'priority' => $j < 2, 'headingTag' => 'h2',
        ]) ?>
      <?php endforeach ?>
    </div>

    <?php if ($totalPages > 1): ?>
      <?php
      // Hiện tối đa 2 trang hai bên trang hiện tại, kèm trang đầu và trang cuối
      $from = max(1, $page - 2);
      $to   = min($totalPages, $page + 2);
      ?>
      <nav class="pager" aria-label="Phân trang">
        <?php if ($page > 1): ?>
          <a href="<?= e($pageUrl($page - 1)) ?>" rel="prev" aria-label="Trang trước"><?= icon('chevron-left') ?></a>
        <?php endif ?>
        <?php if ($from > 1): ?>
          <a href="<?= e($pageUrl(1)) ?>">1</a>
          <?php if ($from > 2): ?><span class="is-gap">…</span><?php endif ?>
        <?php endif ?>
        <?php for ($i = $from; $i <= $to; $i++): ?>
          <?php if ($i === $page): ?>
            <span aria-current="page"><?= e($i) ?></span>
          <?php else: ?>
            <a href="<?= e($pageUrl($i)) ?>"><?= e($i) ?></a>
          <?php endif ?>
        <?php endfor ?>
        <?php if ($to < $totalPages): ?>
          <?php if ($to < $totalPages - 1): ?><span class="is-gap">…</span><?php endif ?>
          <a href="<?= e($pageUrl($totalPages)) ?>"><?= e($totalPages) ?></a>
        <?php endif ?>
        <?php if ($page < $totalPages): ?>
          <a href="<?= e($pageUrl($page + 1)) ?>" rel="next" aria-label="Trang sau"><?= icon('chevron-right') ?></a>
        <?php endif ?>
      </nav>
    <?php endif ?>
  <?php endif ?>

  <aside class="menu-help">
   
    <p>Lần đầu đặt trên web? Xem <a class="link" href="/huong-dan/mua-hang">hướng dẫn mua hàng</a> hoặc <a class="link" href="/huong-dan/huy-don">cách hủy đơn</a>.</p>
  </aside>
</div>
