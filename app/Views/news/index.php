<?php
/**
 * Danh sách tin tức (bài đã đăng), lọc theo chuyên mục, phân trang. Bố cục như trang tin tức cũ.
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
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="/src/css/layouts/breadcrumb.css">
<link rel="stylesheet" href="<?= e(asset('/css/content/news.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/css/content/news-sidebar.css')) ?>">

  <?php View::partial('partials/breadcrumb', ['items' => $crumbs]) ?>

  <h1 class="page-title" style="text-align: center; margin-top: 8px; color: #333;"><?= e($category === null ? 'TIN TỨC' : mb_strtoupper($category)) ?></h1>
  <div class="page-subtitle" style="text-align: center; margin-top: 8px; margin-bottom: 20px; font-size: 16px; color: #666; font-weight: 400;">Cập nhật thông tin mới nhất và các khuyến mãi hấp dẫn từ cửa hàng</div>

  <main class="container py-4">

    <div class="row">

      <!-- SIDEBAR  -->
      <div class="col-lg-4 col-12">
        <?php View::partial('news/_sidebar', ['categories' => $categories, 'categorySlug' => $categorySlug, 'latest' => $latest]) ?>
      </div>

      <!-- CỘT DANH SÁCH BÀI VIẾT  -->
      <div class="col-lg-8 col-12 mb-4">
        <div id="news-list">
          <?php if (!$posts): ?>
            <div class="alert alert-warning">Chưa có bài viết nào.</div>
          <?php endif ?>

          <?php foreach ($posts as $post): ?>
            <div class="news-card mb-4">
              <div class="news-thumbnail">
                <?php if ($post->thumbnailUrl !== null): ?>
                  <a href="<?= e($post->url()) ?>"><img src="<?= e($post->thumbnailUrl) ?>" alt="<?= e($post->title) ?>" loading="lazy"></a>
                <?php endif ?>
              </div>

              <div class="news-content">
                <div class="news-meta">
                  <span class="meta-item">
                    <i class="fas fa-tag"></i>
                    <a class="post-category" href="/tin-tuc?<?= e(http_build_query(['danh-muc' => $post->categorySlug()])) ?>"><?= e($post->category) ?></a>
                  </span>
                  <span class="meta-item">
                    <i class="fas fa-calendar-alt"></i> <?= e($post->dateLabel()) ?>
                  </span>
                </div>

                <h3 class="news-title">
                  <a href="<?= e($post->url()) ?>"><?= e($post->title) ?></a>
                </h3>

                <p class="news-excerpt"><?= e($post->excerpt) ?></p>

                <a class="btn-read-more" href="<?= e($post->url()) ?>">
                  Đọc tiếp <i class="fas fa-arrow-right"></i>
                </a>
              </div>
            </div>
          <?php endforeach ?>

          <?php if ($totalPages > 1): ?>
            <nav aria-label="Phân trang tin tức">
              <ul class="pagination justify-content-center">
                <?php for ($n = 1; $n <= $totalPages; $n++): ?>
                  <li class="page-item<?= $n === $page ? ' active' : '' ?>">
                    <a class="page-link" href="<?= e($pageUrl($n)) ?>"<?= $n === $page ? ' aria-current="page"' : '' ?>><?= e($n) ?></a>
                  </li>
                <?php endfor ?>
              </ul>
            </nav>
          <?php endif ?>
        </div>
      </div>
    </div>

  </main>
