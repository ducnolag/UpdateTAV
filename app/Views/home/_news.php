<?php
/**
 * Tin mới nhất ở cuối trang chủ (bảng posts, chỉ bài đã đăng).
 * Bố cục theo số bài: 1 bài nằm ngang, 2 bài hai cột, từ 3 bài thì bài đầu lớn bên trái và các bài sau xếp dọc bên phải.
 * @var App\Models\Post[] $news
 */
if (!$news) {
    return;
}
?>
<section class="section section--alt" aria-labelledby="newsTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h2" id="newsTitle"><?= e(theme('home.news.title')) ?></h2>
      <a class="link-arrow" href="/tin-tuc">Tất cả tin</a>
    </div>
    <div class="post-grid post-grid--<?= count($news) >= 3 ? 'lead' : count($news) ?>">
      <?php foreach ($news as $post): ?>
        <?php App\Core\View::partial('news/_card', ['post' => $post]) ?>
      <?php endforeach ?>
    </div>
  </div>
</section>
