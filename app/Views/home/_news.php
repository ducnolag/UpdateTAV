<?php
/**
 * Tin mới nhất ở cuối trang chủ (bảng posts, chỉ bài đã đăng).
 * @var App\Models\Post[] $news
 */
if (!$news) {
    return;
}
?>
<section class="section section--cream" aria-labelledby="newsTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h2" id="newsTitle">Tin từ Tiệm</h2>
      <a class="link-arrow" href="/tin-tuc">Tất cả tin <?= icon('arrow-right', 'ico--sm') ?></a>
    </div>
    <div class="post-grid">
      <?php foreach ($news as $post): ?>
        <?php App\Core\View::partial('news/_card', ['post' => $post]) ?>
      <?php endforeach ?>
    </div>
  </div>
</section>
