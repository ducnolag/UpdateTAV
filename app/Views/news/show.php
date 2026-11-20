<?php
/**
 * Chi tiết bài viết + bình luận. Nội dung bài là chữ thuần, được Post::contentHtml() escape rồi mới dựng đoạn văn.
 *
 * @var App\Models\Post          $post
 * @var App\Models\Post[]        $related
 * @var App\Models\PostComment[] $comments
 * @var array<string, string>    $categories
 * @var App\Models\Post[]        $latest
 * @var bool                     $loggedIn
 */
use App\Core\View;
use App\Services\PostService;

$commentError   = flash('comment_error');
$commentSuccess = flash('comment_success');
$article = [
    '@context'      => 'https://schema.org',
    '@type'         => 'BlogPosting',
    'headline'      => $post->title,
    'datePublished' => date('c', strtotime($post->publishedAt)),
    'author'        => ['@type' => 'Organization', 'name' => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới'],
    'mainEntityOfPage' => app_url($post->url()),
];
if ($post->thumbnailUrl !== null) {
    $article['image'] = strncmp($post->thumbnailUrl, 'http', 4) === 0 ? $post->thumbnailUrl : app_url($post->thumbnailUrl);
}
page_meta([
    'title'       => $post->title,
    'description' => $post->excerpt !== '' ? mb_strimwidth($post->excerpt, 0, 160, '…') : $post->title,
    'image'       => $post->thumbnailUrl,
    'ogType'      => 'article',
    'css'         => ['/css/content.css'],
    'jsonld'      => [$article],
]);
$others = array_values(array_filter($latest, static function ($p) use ($post) { return $p->url() !== $post->url(); }));
?>
<article class="post">
  <header class="wrap--narrow post__head">
    <?php View::partial('partials/breadcrumb', ['items' => [
        ['name' => 'Tin tức', 'url' => '/tin-tuc'],
        ['name' => $post->title],
    ]]) ?>
    <p class="post__meta">
      <a class="badge badge--soft" id="post-category" href="/tin-tuc?<?= e(http_build_query(['danh-muc' => $post->categorySlug()])) ?>"><?= e($post->category) ?></a>
      <time id="post-date"><?= e($post->dateLabel()) ?></time>
      <span id="post-author"><?= e($post->authorLabel()) ?></span>
    </p>
    <h1 class="h1" id="post-title"><?= e($post->title) ?></h1>
  </header>

  <?php if ($post->thumbnailUrl !== null): ?>
    <div class="wrap post__cover">
      <?= img($post->thumbnailUrl, $post->title, ['sizes' => '(min-width: 1024px) 960px, 100vw', 'priority' => true, 'attrs' => 'id="post-image"']) ?>
    </div>
  <?php endif ?>

  <div class="wrap--narrow">
    <div class="prose post__body" id="post-content"><?= $post->contentHtml() /* đã escape trong Post::renderText() */ ?></div>

    <?php if ($related): ?>
      <aside class="post__related" aria-labelledby="relatedTitle">
        <h2 class="h3" id="relatedTitle">Cùng chuyên mục</h2>
        <ul>
          <?php foreach ($related as $item): ?>
            <li><a class="link" href="<?= e($item->url()) ?>"><?= e($item->title) ?></a> <span class="muted small"><?= e($item->dateLabel()) ?></span></li>
          <?php endforeach ?>
        </ul>
      </aside>
    <?php endif ?>

    <section class="comments" id="binh-luan" aria-labelledby="commentsTitle">
      <h2 class="h3" id="commentsTitle">Bình luận <span class="muted">(<?= e(count($comments)) ?>)</span></h2>

      <?php if ($commentError): ?><div class="alert alert--err" role="alert"><?= icon('circle-alert') ?><span><?= e($commentError) ?></span></div><?php endif ?>
      <?php if ($commentSuccess): ?><div class="alert alert--ok" role="status"><?= icon('circle-check') ?><span><?= e($commentSuccess) ?></span></div><?php endif ?>

      <?php if ($loggedIn): ?>
        <form id="news-comments" class="comment-form" method="post" action="<?= e($post->url()) ?>/binh-luan">
          <?= csrf_field() ?>
          <div class="field">
            <label class="label" for="comment-content">Bình luận của bạn</label>
            <textarea id="comment-content" name="content" class="textarea" rows="3"
                      minlength="<?= e(PostService::COMMENT_MIN_LENGTH) ?>" maxlength="<?= e(PostService::COMMENT_MAX_LENGTH) ?>"
                      aria-describedby="commentHint" required><?= e(old('content')) ?></textarea>
            <p class="hint" id="commentHint">Từ <?= e(PostService::COMMENT_MIN_LENGTH) ?> đến <?= e(PostService::COMMENT_MAX_LENGTH) ?> ký tự.</p>
          </div>
          <button type="submit" class="btn"><?= icon('send') ?> Gửi bình luận</button>
        </form>
      <?php else: ?>
        <p class="callout"><?= icon('message-circle') ?><span><a class="link" href="<?= e($post->url()) ?>/binh-luan">Đăng nhập để bình luận</a> về bài này.</span></p>
      <?php endif ?>

      <ul id="comments-list" class="comment-list">
        <?php if (!$comments): ?>
          <li class="muted">Chưa có bình luận nào.</li>
        <?php endif ?>
        <?php foreach ($comments as $comment): ?>
          <li class="comment">
            <span class="comment__avatar" aria-hidden="true"><?= e($comment->initial()) ?></span>
            <div>
              <p class="comment__head"><strong><?= e($comment->userName) ?></strong> <time class="muted small"><?= e(date('H:i d/m/Y', strtotime($comment->createdAt))) ?></time></p>
              <p class="comment__text"><?= nl2br(e($comment->content)) ?></p>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    </section>
  </div>
</article>

<?php if ($others): ?>
  <section class="section section--cream" aria-labelledby="moreNews">
    <div class="wrap">
      <div class="section__head">
        <h2 class="h2" id="moreNews">Tin khác</h2>
        <a class="link-arrow" href="/tin-tuc">Tất cả tin <?= icon('arrow-right', 'ico--sm') ?></a>
      </div>
      <div class="post-grid">
        <?php foreach (array_slice($others, 0, 3) as $item): ?>
          <?php View::partial('news/_card', ['post' => $item]) ?>
        <?php endforeach ?>
      </div>
    </div>
  </section>
<?php endif ?>
