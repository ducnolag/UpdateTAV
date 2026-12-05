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

$featured = $categorySlug === '' && $page === 1 ? $latest : [];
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
    'css'         => ['/css/slider.css', '/css/content.css'],
    'js'          => ['/js/home.js'],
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
  <?php if ($featured): ?>
    <section class="news-featured" aria-labelledby="featuredTitle">
      <h2 class="h2" id="featuredTitle">Tin nổi bật</h2>
      <div class="slider slider--news" data-slider aria-roledescription="băng chuyền" aria-label="Bài viết nổi bật">
        <div class="slider__frame">
          <div class="slider__track" data-track>
            <?php foreach ($featured as $i => $post): ?>
              <article class="slider__slide news-featured__slide" role="group" aria-roledescription="trang chiếu" aria-label="<?= e(($i + 1) . ' / ' . count($featured)) ?>">
                <a class="news-featured__photo" href="<?= e($post->url()) ?>" aria-label="<?= e($post->title) ?>" tabindex="-1">
                  <?= img($post->thumbnailUrl, '', ['sizes' => '(min-width: 900px) 640px, 100vw', 'priority' => $i === 0]) ?>
                </a>
                <div class="news-featured__copy">
                  <p class="news-featured__meta"><?= e($post->category) ?> · <time datetime="<?= e(date('Y-m-d', strtotime($post->publishedAt))) ?>"><?= e($post->dateLabel()) ?></time></p>
                  <h3><a href="<?= e($post->url()) ?>"><?= e($post->title) ?></a></h3>
                  <?php if ($post->excerpt !== ''): ?><p class="news-featured__excerpt"><?= e($post->excerpt) ?></p><?php endif ?>
                  <a class="link-arrow" href="<?= e($post->url()) ?>">Đọc bài viết<span class="sr-only">: <?= e($post->title) ?></span></a>
                </div>
              </article>
            <?php endforeach ?>
          </div>
          <?php if (count($featured) > 1): ?>
            <button type="button" class="slider__btn slider__btn--prev" data-prev aria-label="Bài viết trước"><?= icon('chevron-left') ?></button>
            <button type="button" class="slider__btn slider__btn--next" data-next aria-label="Bài viết sau"><?= icon('chevron-right') ?></button>
            <div class="slider__controls">
              <div class="slider__dots" role="group" aria-label="Chọn bài viết nổi bật">
                <?php foreach ($featured as $i => $post): ?>
                  <button type="button" class="slider__dot" data-dot="<?= $i ?>" aria-label="<?= e('Bài ' . ($i + 1) . ': ' . $post->title) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
                <?php endforeach ?>
              </div>
              <button type="button" class="slider__pause" data-pause aria-label="Tạm dừng tự chuyển"><?= icon('pause') ?></button>
            </div>
          <?php endif ?>
        </div>
      </div>
    </section>
  <?php endif ?>
  <?php if (!$posts): ?>
    <div class="empty">
     
      <h2>Chưa có bài viết</h2>
      <p>Chuyên mục này chưa có bài nào. Bạn xem các tin khác nhé.</p>
      <a class="btn" href="/tin-tuc">Tất cả tin</a>
    </div>
  <?php else: ?>
    <div class="post-grid">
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
