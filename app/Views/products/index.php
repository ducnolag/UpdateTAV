<?php
use App\Core\View;
use App\Services\CatalogService;

/**
 * Trang danh sách món: ưu tiên lướt nhanh và lọc nhanh (nhóm món, tìm, sắp xếp ngay trên đầu).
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
 */

$baseUrl = $category === null ? '/san-pham' : $category->url();

if ($keyword !== '') {
    $heading = 'Kết quả cho "' . $keyword . '"' . ($category === null ? '' : ' trong ' . $category->name);
} else {
    $heading = $category === null ? 'Tất cả món' : $category->name;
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

// Danh mục chưa có món thì không hiện trong thanh lọc
$shownCategories = array_filter($categories, static function ($c) { return $c->productCount > 0; });
$allCount = 0;
foreach ($shownCategories as $c) {
    $allCount += $c->productCount;
}

$crumbs = [['name' => 'Thực đơn', 'url' => '/san-pham']];
if ($category !== null) {
    $crumbs[] = ['name' => $category->name, 'url' => $category->url()];
}

$firstImage = $products && $products[0]->imageUrl ? $products[0]->imageUrl : null;
page_meta([
    'title' => $keyword !== ''
        ? 'Tìm "' . $keyword . '"'
        : ($category === null ? 'Thực đơn: mì cay, mì trộn, đồ ăn vặt, đồ uống' : $category->name . ': ' . $total . ' món') . ($page > 1 ? ' (trang ' . $page . ')' : ''),
    'description' => $category === null
        ? 'Toàn bộ ' . $allCount . ' món của Tiệm Ăn Vặt Ngon Nhất Thế Giới: mì cay, mì trộn, đồ ăn vặt, đồ ăn kèm và đồ uống, kèm giá.'
        : $total . ' món ' . $category->name . ' của Tiệm Ăn Vặt Ngon Nhất Thế Giới, kèm giá. Giao tại Đống Đa, Hoàn Kiếm, Hai Bà Trưng.',
    // URL chuẩn bỏ kiểu sắp xếp; trang kết quả tìm kiếm không cho lập chỉ mục
    'canonical' => $baseUrl . ($page > 1 ? '?trang=' . $page : ''),
    'noindex'   => $keyword !== '',
    'css'       => ['/css/catalog.css'],
    'js'        => ['/js/products.js'],
    'preload'   => $firstImage ? [$firstImage] : [],
    'image'     => $firstImage ?? '/assets/product/micay/1.png',
]);
?>
<div class="wrap listing">
  <?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>

  <header class="listing__head">
    <h1 class="h1" id="pageTitle"><?= e($heading) ?></h1>
    <p class="text-2 num"><?= e($total) ?> món</p>
  </header>

  <div class="listing__body">
    <nav class="catnav" aria-label="Nhóm món">
      <ul class="catnav__list">
        <li><a class="chip" href="/san-pham"<?= $category === null ? ' aria-current="page"' : '' ?>>Tất cả <span><?= e($allCount) ?></span></a></li>
        <?php foreach ($shownCategories as $c): ?>
          <li>
            <a class="chip" href="<?= e($c->url()) ?>"<?= $category !== null && $category->id === $c->id ? ' aria-current="page"' : '' ?>>
              <?= e($c->name) ?> <span><?= e($c->productCount) ?></span>
            </a>
          </li>
        <?php endforeach ?>
      </ul>
    </nav>

    <div class="listing__main">
      <div class="toolbar">
        <form class="toolbar__search" method="get" action="<?= e($baseUrl) ?>" role="search" id="tim-mon">
          <label class="sr-only" for="listSearch">Tìm món<?= $category === null ? '' : ' trong ' . e($category->name) ?></label>
          <input class="input" type="search" id="listSearch" name="q" value="<?= e($keyword) ?>" maxlength="100"
                 placeholder="Tìm món<?= $category === null ? '' : ' trong ' . e($category->name) ?>">
          <?php if ($sort !== CatalogService::DEFAULT_SORT): ?>
            <input type="hidden" name="sap-xep" value="<?= e($sort) ?>">
          <?php endif ?>
          <button type="submit" class="toolbar__go" aria-label="Tìm"><?= icon('search') ?></button>
        </form>

        <form class="toolbar__sort" method="get" action="<?= e($baseUrl) ?>" id="sortForm">
          <?php if ($keyword !== ''): ?>
            <input type="hidden" name="q" value="<?= e($keyword) ?>">
          <?php endif ?>
          <label class="sr-only" for="sortSelect">Sắp xếp</label>
          <select class="select" id="sortSelect" name="sap-xep">
            <?php foreach ($sorts as $key => $label): ?>
              <option value="<?= e($key) ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
          </select>
          <!-- Không có JS thì cần nút này để gửi kiểu sắp xếp; products.js ẩn nó đi và tự gửi khi đổi lựa chọn -->
          <button type="submit" class="btn btn--sm" data-sort-submit>Xếp</button>
        </form>

        <!-- Kiểu xem chỉ đổi được bằng JS nên mặc định ẩn; products.js bật lên -->
        <div class="viewtoggle" role="group" aria-label="Kiểu xem" hidden>
          <button type="button" class="viewtoggle__btn" id="gridView" aria-pressed="true" aria-label="Xem dạng lưới"><?= icon('layout-grid') ?></button>
          <button type="button" class="viewtoggle__btn" id="listView" aria-pressed="false" aria-label="Xem dạng danh sách"><?= icon('list') ?></button>
        </div>
      </div>

      <?php if ($keyword !== ''): ?>
        <p class="listing__clear"><a class="link" href="<?= e($baseUrl) ?>">Bỏ tìm kiếm</a></p>
      <?php endif ?>

      <section id="productsContainer" aria-labelledby="pageTitle">
        <?php if (!$products): ?>
          <div class="empty">
            <p class="h3">Tiệm chưa có món nào khớp<?= $keyword !== '' ? ' với "' . e($keyword) . '"' : '' ?></p>
            <p class="text-2">Bạn thử từ khác ngắn hơn, ví dụ "mì cay" hoặc "trà".</p>
            <a href="/san-pham" class="btn">Xem tất cả món</a>
          </div>
        <?php else: ?>
          <ul class="pgrid pgrid--listing" id="productList">
            <?php foreach ($products as $i => $p): ?>
              <?php View::partial('partials/product-card', ['p' => $p, 'eager' => $i < 4, 'first' => $i === 0]) ?>
            <?php endforeach ?>
          </ul>

          <?php if ($totalPages > 1): ?>
            <?php
            // Hiện tối đa 1 trang hai bên trang hiện tại (đủ chỗ trên điện thoại), kèm trang đầu và trang cuối
            $from = max(1, $page - 1);
            $to   = min($totalPages, $page + 1);
            ?>
            <nav class="pager" aria-label="Phân trang">
              <?php if ($page > 1): ?>
                <a class="pager__item" href="<?= e($pageUrl($page - 1)) ?>" rel="prev" aria-label="Trang trước"><?= icon('chevron-left') ?></a>
              <?php else: ?>
                <span class="pager__item is-disabled" aria-hidden="true"><?= icon('chevron-left') ?></span>
              <?php endif ?>

              <?php if ($from > 1): ?>
                <a class="pager__item" href="<?= e($pageUrl(1)) ?>" aria-label="Trang 1">1</a>
                <?php if ($from > 2): ?><span class="pager__gap" aria-hidden="true">…</span><?php endif ?>
              <?php endif ?>

              <?php for ($i = $from; $i <= $to; $i++): ?>
                <?php if ($i === $page): ?>
                  <span class="pager__item" aria-current="page" aria-label="Trang <?= e($i) ?>, đang xem"><?= e($i) ?></span>
                <?php else: ?>
                  <a class="pager__item" href="<?= e($pageUrl($i)) ?>" aria-label="Trang <?= e($i) ?>"><?= e($i) ?></a>
                <?php endif ?>
              <?php endfor ?>

              <?php if ($to < $totalPages): ?>
                <?php if ($to < $totalPages - 1): ?><span class="pager__gap" aria-hidden="true">…</span><?php endif ?>
                <a class="pager__item" href="<?= e($pageUrl($totalPages)) ?>" aria-label="Trang <?= e($totalPages) ?>"><?= e($totalPages) ?></a>
              <?php endif ?>

              <?php if ($page < $totalPages): ?>
                <a class="pager__item" href="<?= e($pageUrl($page + 1)) ?>" rel="next" aria-label="Trang sau"><?= icon('chevron-right') ?></a>
              <?php else: ?>
                <span class="pager__item is-disabled" aria-hidden="true"><?= icon('chevron-right') ?></span>
              <?php endif ?>
            </nav>
          <?php endif ?>
        <?php endif ?>
      </section>
    </div>
  </div>
</div>
