<?php
use App\Core\View;
use App\Services\CatalogService;

/**
 * @var App\Models\Product[]  $products
 * @var App\Models\Category[] $categories
 * @var App\Models\Category|null $category  Danh mục đang lọc (null: tất cả)
 * @var array<string, string> $sorts        Mã sắp xếp => nhãn
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $sort
 * @var string $keyword
 */

$baseUrl = $category === null ? '/san-pham' : $category->url();

if ($keyword !== '') {
    $heading = 'Kết quả tìm kiếm: "' . $keyword . '"' . ($category === null ? '' : ' trong ' . $category->name);
} else {
    $heading = $category === null ? 'Tất cả sản phẩm' : $category->name;
}

// Đường dẫn tới một trang của danh sách hiện tại, giữ nguyên từ khoá và kiểu sắp xếp
$pageUrl = function (int $number) use ($baseUrl, $keyword, $sort): string {
    $query = [];
    if ($keyword !== '') {
        $query['q'] = $keyword;
    }
    if ($sort !== CatalogService::DEFAULT_SORT) {
        $query['sap-xep'] = $sort;
    }
    if ($number > 1) {
        $query['trang'] = $number;
    }
    return $baseUrl . ($query ? '?' . http_build_query($query) : '');
};

$allCount = 0;
foreach ($categories as $c) {
    $allCount += $c->productCount;
}

$crumbs = [['name' => 'Sản phẩm', 'url' => '/san-pham']];
if ($category !== null) {
    $crumbs[] = ['name' => $category->name, 'url' => $category->url()];
}
?>
<link rel="stylesheet" href="/src/css/layouts/breadcrumb.css">
<link rel="stylesheet" href="/page/category/product/product.css">
<link rel="stylesheet" href="/css/products.css">

<?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>

<h1 class="page-title" id="pageTitle"><?= e($heading) ?></h1>

<!-- Thanh danh mục cuộn ngang, chỉ hiện trên điện thoại -->
<div class="mobile-category-bar">
  <div class="nav-scroll-container">
    <a class="nav-item<?= $category === null ? ' active' : '' ?>" href="/san-pham">Tất cả</a>
    <?php foreach ($categories as $c): ?>
      <a class="nav-item<?= $category !== null && $category->id === $c->id ? ' active' : '' ?>" href="<?= e($c->url()) ?>"><?= e($c->name) ?></a>
    <?php endforeach ?>
  </div>
</div>

<button type="button" class="mobile-menu-toggle" id="menuToggle" aria-label="Mở danh mục">☰</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="container">
  <aside class="sidebar" id="sidebar">
    <h3>Danh Mục</h3>
    <ul id="menu">
      <li class="<?= $category === null ? 'active' : '' ?>">
        <a href="/san-pham">Tất Cả Sản Phẩm <span class="category-count">(<?= e($allCount) ?>)</span></a>
      </li>
      <?php foreach ($categories as $c): ?>
        <li class="<?= $category !== null && $category->id === $c->id ? 'active' : '' ?>">
          <a href="<?= e($c->url()) ?>"><?= e($c->name) ?> <span class="category-count">(<?= e($c->productCount) ?>)</span></a>
        </li>
      <?php endforeach ?>
    </ul>

    <h3 style="margin-top: 30px;">Hướng dẫn</h3>
    <ul>
      <li><a href="/page/Guide/order-guide.html">Hướng dẫn mua hàng</a></li>
      <li><a href="/page/Guide/cancel-guide.html">Hướng dẫn hủy đơn</a></li>
    </ul>
  </aside>

  <main class="main-content">
    <div class="products-header">
      <h2 id="categoryTitle">
        <?= e($heading) ?>
        <span class="result-count">(<?= e($total) ?> sản phẩm)</span>
      </h2>
      <form method="get" action="<?= e($baseUrl) ?>" class="view-options" id="sortForm">
        <?php if ($keyword !== ''): ?>
          <input type="hidden" name="q" value="<?= e($keyword) ?>">
        <?php endif ?>
        <button type="button" class="view-btn active" id="gridView" title="Xem dạng lưới" aria-label="Xem dạng lưới">☷</button>
        <button type="button" class="view-btn" id="listView" title="Xem dạng danh sách" aria-label="Xem dạng danh sách">☰</button>
        <label class="sort-label" for="sortSelect">Sắp xếp:</label>
        <select class="sort-select" id="sortSelect" name="sap-xep">
          <?php foreach ($sorts as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach ?>
        </select>
        <noscript><button type="submit" class="view-btn">Xem</button></noscript>
      </form>
    </div>

    <section id="productsContainer">
      <?php if (!$products): ?>
        <div class="products-empty">
          <p>Không có sản phẩm phù hợp<?= $keyword !== '' ? ' với từ khoá "' . e($keyword) . '"' : '' ?>.</p>
          <a href="/san-pham" class="btn-pill-outline">Xem tất cả sản phẩm</a>
        </div>
      <?php else: ?>
        <div class="products" id="productList">
          <?php foreach ($products as $p): ?>
            <div class="product-item bs-card<?= $p->isSoldOut() ? ' is-sold-out' : '' ?>">
              <a class="bs-img-wrapper" href="<?= e($p->url()) ?>">
                <img src="<?= e($p->imageUrl ?: '/assets/logo.svg') ?>" alt="<?= e($p->name) ?>" loading="lazy">
                <?php if ($p->isSoldOut()): ?>
                  <span class="sold-out-badge">Tạm hết hàng</span>
                <?php endif ?>
              </a>
              <div class="bs-content">
                <h3 class="bs-name"><a href="<?= e($p->url()) ?>"><?= e($p->name) ?></a></h3>
                <div class="bs-price-row">
                  <span class="price-current"><?= e(money($p->price)) ?></span>
                  <?php if ($p->isOnSale()): ?>
                    <span class="price-old"><?= e(money($p->priceOld)) ?></span>
                  <?php endif ?>
                </div>
                <a href="<?= e($p->url()) ?>" class="btn-pill-outline">
                  <?= $p->isSoldOut() ? 'Xem chi tiết' : 'MUA HÀNG' ?>
                </a>
              </div>
            </div>
          <?php endforeach ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <?php
          // Hiện tối đa 2 trang hai bên trang hiện tại, kèm trang đầu và trang cuối
          $from = max(1, $page - 2);
          $to   = min($totalPages, $page + 2);
          ?>
          <nav class="pagination" aria-label="Phân trang">
            <?php if ($page > 1): ?>
              <a class="pagination-btn" href="<?= e($pageUrl($page - 1)) ?>" rel="prev">← Trang trước</a>
            <?php else: ?>
              <span class="pagination-btn is-disabled">← Trang trước</span>
            <?php endif ?>

            <div class="pagination-numbers">
              <?php if ($from > 1): ?>
                <a class="pagination-number" href="<?= e($pageUrl(1)) ?>">1</a>
                <?php if ($from > 2): ?><span class="pagination-ellipsis">...</span><?php endif ?>
              <?php endif ?>

              <?php for ($i = $from; $i <= $to; $i++): ?>
                <?php if ($i === $page): ?>
                  <span class="pagination-number active" aria-current="page"><?= e($i) ?></span>
                <?php else: ?>
                  <a class="pagination-number" href="<?= e($pageUrl($i)) ?>"><?= e($i) ?></a>
                <?php endif ?>
              <?php endfor ?>

              <?php if ($to < $totalPages): ?>
                <?php if ($to < $totalPages - 1): ?><span class="pagination-ellipsis">...</span><?php endif ?>
                <a class="pagination-number" href="<?= e($pageUrl($totalPages)) ?>"><?= e($totalPages) ?></a>
              <?php endif ?>
            </div>

            <?php if ($page < $totalPages): ?>
              <a class="pagination-btn" href="<?= e($pageUrl($page + 1)) ?>" rel="next">Trang sau →</a>
            <?php else: ?>
              <span class="pagination-btn is-disabled">Trang sau →</span>
            <?php endif ?>
          </nav>
        <?php endif ?>
      <?php endif ?>
    </section>
  </main>
</div>

<script src="/js/products.js" defer></script>
