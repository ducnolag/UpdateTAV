<?php
/**
 * Slider đầu trang chủ: ảnh lấy từ bảng banners (loại 'slide'), chủ tiệm quản lý ở Quản trị > Banner.
 * @var App\Models\Banner[] $slides
 */
if (!$slides) {
    return;
}
// Slider chạy vòng và hiện 1,5 ảnh mỗi lần nên cần đủ số ảnh: ít ảnh thì lặp lại cả bộ (bản lặp ẩn với trình đọc màn hình)
$items = [];
foreach ($slides as $slide) {
    $items[] = [$slide, false];
}
if (count($slides) > 1) {
    while (count($items) < 5) {
        foreach ($slides as $slide) {
            $items[] = [$slide, true];
        }
    }
}
?>
<!-- ============================
     SLIDER HTML
============================ -->
<div class="section_slider">
  <div class="swiper-container home-hero-slider">
    <div class="swiper-wrapper">

      <?php foreach ($items as $i => [$slide, $isCopy]): ?>
        <!-- Slide <?= e($i + 1) ?> -->
        <div class="swiper-slide"<?= $isCopy ? ' aria-hidden="true"' : '' ?>>
          <?php $bg = '<div class="slide-bg" role="img" aria-label="' . e($slide->title) . '" style="background-image:url(\'' . e($slide->imageUrl) . '\')"></div>'; ?>
          <?php if ($slide->link !== ''): ?>
            <a href="<?= e($slide->link) ?>"<?= $slide->isExternal() ? ' target="_blank" rel="noopener"' : '' ?><?= $isCopy ? ' tabindex="-1"' : '' ?>><?= $bg ?></a>
          <?php else: ?>
            <?= $bg ?>
          <?php endif ?>
        </div>
      <?php endforeach ?>

    </div>

    <!-- Pagination -->
    <div class="swiper-pagination"></div>

    <!-- Navigation -->
    <div class="swiper-button-prev"></div>
    <div class="swiper-button-next"></div>

  </div>
</div>
