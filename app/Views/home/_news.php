<?php
/**
 * Tin mới nhất ở cuối trang chủ (bảng posts, chỉ bài đã đăng).
 * @var App\Models\Post[] $news
 */
if (!$news) {
    return;
}
?>
<div class="section-news">
  <div class="news-container">
    <!-- Tiêu đề -->
    <div class="news-header news-header-container">
      <div class="news-subtitle">TIN TỨC</div>
      <h2 class="page-title">BÀI VIẾT & KHUYẾN MÃI</h2>
      <div class="news-divider">
        <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
        <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
        <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
      </div>
    </div>

    <!-- Danh sách tin tức -->
    <div class="news-grid-custom">
      <?php foreach ($news as $post): ?>
        <a href="<?= e($post->url()) ?>" class="news-card-custom">
          <div class="card-thumb">
            <?php if ($post->thumbnailUrl !== null): ?>
              <img src="<?= e($post->thumbnailUrl) ?>" alt="<?= e($post->title) ?>" loading="lazy">
            <?php endif ?>
          </div>
          <div class="card-body">
            <h3 class="card-title"><?= e(mb_strtoupper($post->title)) ?></h3>
            <p class="card-desc"><?= e($post->excerpt) ?></p>
          </div>
          <div class="card-footer">
            <div class="meta-info"><?= e($post->authorLabel()) ?> - <?= e($post->category) ?></div>
            <div class="meta-date"><?= e($post->dateLabel()) ?></div>
          </div>
        </a>
      <?php endforeach ?>
    </div>
  </div>
</div>
