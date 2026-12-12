<?php
/**
 * Danh sách tin tức (bài đã đăng), lọc theo chuyên mục, phân trang.
 *
 * @var App\Models\Post[]     $posts
 * @var int                   $total
 * @var int                   $page
 * @var int                   $totalPages
 * @var string|null           $category     tên chuyên mục đang lọc
 * @var string                $categorySlug
 * @var array<string, string> $categories
 * @var App\Models\Post[]     $latest
 */
use App\Core\View;

$pageUrl = function (int $n) use ($categorySlug): string {
    $query = array_filter(['danh-muc' => $categorySlug, 'trang' => $n > 1 ? $n : null]);
    return '/tin-tuc' . ($query ? '?' . http_build_query($query) : '');
};
$crumbs = $category === null
    ? [['name' => 'Tin tức']]
    : [['name' => 'Tin tức', 'url' => '/tin-tuc'], ['name' => $category]];
page_meta([
    'title'       => $category === null ? 'Tin tức' : $category . ' - Tin tức',
    'description' => 'Tin mới, sự kiện và thông báo của Tiệm Ăn Vặt Ngon Nhất Thế Giới.',
    'css'         => ['/css/content.css'],
    'canonical'   => app_url($pageUrl($page)),
]);
?>
<div class="page-head">
  <div class="wrap">
    <?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>
    <h1 class="h1"><?= e($category ?? 'Tin từ Tiệm') ?></h1>
    <nav class="chip-row" aria-label="Chuyên mục tin">
      <a class="chip" href="/tin-tuc"<?= $categorySlug === '' ? ' aria-current="page"' : '' ?>>Tất cả</a>
      <?php foreach ($categories as $slug => $name): ?>
        <a class="chip" href="/tin-tuc?<?= e(http_build_query(['danh-muc' => $slug])) ?>"<?= $categorySlug === $slug ? ' aria-current="page"' : '' ?>><?= e($name) ?></a>
      <?php endforeach ?>
    </nav>
  </div>
</div>

<div class="wrap page-body" id="news-list">
  <?php if (!$posts): ?>
    <div class="empty">
     
      <h2>Chưa có bài viết</h2>
      <p>Chuyên mục này chưa có bài nào. Bạn xem các tin khác nhé.</p>
      <a class="btn" href="/tin-tuc">Tất cả tin</a>
    </div>
  <?php else: ?>
    <div class="post-grid<?= count($posts) < 3 ? ' post-grid--' . count($posts) : '' ?>">
      <?php foreach ($posts as $post): ?>
        <?php View::partial('news/_card', ['post' => $post, 'headingTag' => 'h2']) ?>
      <?php endforeach ?>
    </div>
    <?php if ($totalPages > 1): ?>
      <nav class="pager" aria-label="Phân trang tin tức">
        <?php for ($n = 1; $n <= $totalPages; $n++): ?>
          <?php if ($n === $page): ?>
            <span aria-current="page"><?= e($n) ?></span>
          <?php else: ?>
            <a href="<?= e($pageUrl($n)) ?>"><?= e($n) ?></a>
          <?php endif ?>
        <?php endfor ?>
      </nav>
    <?php endif ?>
  <?php endif ?>
</div>

<?php // UC-4.5 bước 2: kèm 3 bài mới nhất. Trang 1 không lọc đã bắt đầu bằng chính 3 bài này nên không lặp lại. ?>
<?php if (!empty($latest) && ($categorySlug !== '' || $page > 1)): ?>
  <section class="section section--cream" aria-labelledby="latestNews">
    <div class="wrap">
      <div class="section__head">
        <h2 class="h2" id="latestNews">Tin mới nhất</h2>
        <a class="link-arrow" href="/tin-tuc">Tất cả tin</a>
      </div>
      <div class="post-grid">
        <?php foreach (array_slice($latest, 0, 3) as $item): ?>
          <?php View::partial('news/_card', ['post' => $item]) ?>
        <?php endforeach ?>
      </div>
    </div>
  </section>
<?php endif ?>
