<?php
/**
 * Thanh bên của trang tin tức: chuyên mục, bài mới, ảnh ưu đãi (bố cục như trang tin tức cũ).
 * @var array<string, string> $categories dạng không dấu => tên
 * @var string                $categorySlug chuyên mục đang xem ('' = tất cả)
 * @var App\Models\Post[]     $latest
 */
$icons = ['su-kien' => 'fas fa-calendar-check', 'thong-bao' => 'fas fa-bullhorn'];
?>
<div class="sidebar">
          <!-- DANH MỤC -->
          <div class="sidebar-widget">
            <h3 class="widget-title">Danh mục</h3>
       <ul class="category-menu">
          <li<?= $categorySlug === '' ? ' class="active"' : '' ?>>
            <a href="/tin-tuc"><i class="fa fa-align-justify"></i> Tất cả</a>
          </li>
          <?php foreach ($categories as $slug => $name): ?>
            <li<?= $categorySlug === $slug ? ' class="active"' : '' ?>>
              <a href="/tin-tuc?<?= e(http_build_query(['danh-muc' => $slug])) ?>"><i class="<?= e($icons[$slug] ?? 'fas fa-tag') ?>"></i> <?= e($name) ?></a>
            </li>
          <?php endforeach ?>
        </ul>
          </div>

          <?php if ($latest): ?>
          <!-- BÀI VIẾT MỚI -->
          <div class="sidebar-widget">
            <h3 class="widget-title">Bài viết nổi bật</h3>
            <div class="recent-posts">
              <?php foreach ($latest as $item): ?>
              <div class="recent-post-item">
                <div class="recent-post-thumb">
                  <?php if ($item->thumbnailUrl !== null): ?>
                    <img src="<?= e($item->thumbnailUrl) ?>" alt="" loading="lazy">
                  <?php endif ?>
                </div>
                <div class="recent-post-info">
                  <h4 class="recent-post-title">
                    <a href="<?= e($item->url()) ?>"><?= e($item->title) ?></a>
                  </h4>
                  <span class="recent-post-date"><?= e($item->dateLabel()) ?></span>
                </div>
              </div>
              <?php endforeach ?>
            </div>
          </div>
          <?php endif ?>

          <!-- BANNER QUẢNG CÁO -->
          <div class="sidebar-widget widget-banner">
            <h3 class="widget-title"> Ưu đãi nổi bật</h3>
            <div class="banner-wrapper">
              <a href="/khuyen-mai">
                <img src="/uploads/promotions/banner/Design1.png" alt="Xem chương trình khuyến mãi" loading="lazy">
              </a>
            </div>
          </div>
</div>
