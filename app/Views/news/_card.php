<?php
/**
 * Thẻ bài viết (trang chủ, trang tin tức).
 * @var App\Models\Post $post
 * @var string|null $headingTag
 */
$tag = $headingTag ?? 'h3';
?>
<article class="post-card">
  <div class="post-card__media">
    <?php if ($post->thumbnailUrl !== null): ?>
      <?= img($post->thumbnailUrl, '', ['sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw', 'width' => 800, 'height' => 450]) ?>
    <?php endif ?>
  </div>
  <div class="post-card__body">
    <p class="post-card__meta"><span class="badge badge--soft"><?= e($post->category) ?></span> <time><?= e($post->dateLabel()) ?></time></p>
    <<?= $tag ?> class="post-card__title"><a href="<?= e($post->url()) ?>"><?= e($post->title) ?></a></<?= $tag ?>>
    <p class="post-card__excerpt"><?= e($post->excerpt) ?></p>
  </div>
</article>
