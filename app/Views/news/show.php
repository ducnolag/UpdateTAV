<?php
/**
 * Chi tiết bài viết + bình luận. Nội dung bài là chữ thuần, được Post::contentHtml() escape rồi mới dựng đoạn văn.
 *
 * @var App\Models\Post          $post
 * @var App\Models\Post[]        $related
 * @var App\Models\PostComment[] $comments      bình luận đang hiện + bình luận của chính người xem (kể cả đang chờ xem lại / bị ẩn)
 * @var int                      $commentCount  số bình luận đang hiện
 * @var array<int, array>        $rights        id bình luận của người xem => canEdit, canDelete, lockMessage
 * @var bool                     $commentLocked tài khoản đang bị khoá quyền bình luận
 * @var array|null               $commentDraft  bình luận vướng từ cấm đang chờ chọn "Sửa lại" / "Vẫn gửi": comment_id, content, banned
 * @var App\Models\PostComment|null $editing    bình luận người xem đang sửa
 * @var int|null                 $viewerId
 * @var array<string, string>    $categories
 * @var App\Models\Post[]        $latest
 * @var bool                     $loggedIn
 * @var int                      $waitSeconds   số giây còn phải đợi trước khi gửi bình luận tiếp
 * @var string                   $shopName      tên tiệm ghi ở câu trả lời (D-64)
 */
use App\Core\View;
use App\Services\Support\BannedWords;
use App\Services\Support\CommentService;

$commentError   = flash('comment_error');
$commentSuccess = flash('comment_success');
$commentInfo    = flash('comment_info');
$minLength      = CommentService::minLength();
$maxLength      = CommentService::maxLength();
$waitSeconds    = (int) ($waitSeconds ?? 0);
$shopName       = (string) ($shopName ?? 'Tiệm');
$interval       = App\Services\System\Settings::int('comment_interval_seconds');
$perPost        = App\Services\System\Settings::int('comment_max_per_post');
$perDay         = App\Services\System\Settings::int('comment_max_per_day');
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
    'js'          => ['/js/qt4.js', '/js/news.js'],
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
      <h2 class="h3" id="commentsTitle">Bình luận <span class="muted">(<?= e($commentCount) ?>)</span></h2>

      <?php if ($commentError): ?><div class="alert alert--err" role="alert"><span><?= e($commentError) ?></span></div><?php endif ?>
      <?php if ($commentSuccess): ?><div class="alert alert--ok" role="status"><span><?= e($commentSuccess) ?></span></div><?php endif ?>
      <?php if ($commentInfo): ?><div class="alert" role="status"><span><?= e($commentInfo) ?></span></div><?php endif ?>

      <?php if (!$loggedIn): ?>
        <p class="callout"><span><a class="link" href="<?= e($post->url()) ?>/binh-luan">Đăng nhập để bình luận</a> về bài này.</span></p>
      <?php elseif ($commentLocked): ?>
        <p class="callout" id="comment-locked"><span><?= e(CommentService::LOCKED_MESSAGE) ?></span></p>
      <?php elseif ($commentDraft !== null && (int) $commentDraft['comment_id'] === 0): ?>
        <?php // Bình luận mới vướng từ cấm: chưa lưu, tô sáng từ bị vướng, cho chọn "Sửa lại" / "Vẫn gửi" (D-30, D-62) ?>
        <div class="comment-ask" role="alertdialog" aria-labelledby="commentAskText">
          <p class="comment__text"><?= BannedWords::highlight((string) $commentDraft['content'], (array) $commentDraft['banned']) ?></p>
          <p class="alert alert--err" id="commentAskText">Bình luận có từ ngữ không phù hợp: <strong><?= e(implode(', ', (array) $commentDraft['banned'])) ?></strong>.
            Sửa lại để bình luận hiện ngay, hoặc vẫn gửi để tiệm xem lại trước khi hiện.</p>
          <form method="post" action="<?= e($post->url()) ?>/binh-luan" class="comment-ask__actions">
            <?= csrf_field() ?>
            <button type="submit" name="step" value="back" class="btn btn--sm">Sửa lại</button>
            <button type="submit" name="step" value="force" class="btn btn--soft btn--sm">Vẫn gửi</button>
          </form>
        </div>
      <?php else: ?>
        <form id="news-comments" class="comment-form" method="post" action="<?= e($post->url()) ?>/binh-luan">
          <?= csrf_field() ?>
          <div class="field">
            <label class="label" for="comment-content">Bình luận của bạn</label>
            <textarea id="comment-content" name="content" class="textarea" rows="3"
                      minlength="<?= e($minLength) ?>" maxlength="<?= e($maxLength) ?>"
                      data-count-target="#commentCount"
                      aria-describedby="commentHint" required><?= e(old('content')) ?></textarea>
            <p class="hint" id="commentHint">Đã gõ <span id="commentCount">0</span>/<?= e(number_format($maxLength, 0, ',', '.')) ?> ký tự (ít nhất <?= e($minLength) ?>), không chứa đường link.
              <?php if ($interval > 0 || $perPost > 0): ?>Mỗi bình luận cách nhau <?= e($interval) ?> giây, tối đa <?= e($perPost) ?> bình luận mỗi bài và <?= e($perDay) ?> bình luận mỗi ngày.<?php endif ?></p>
          </div>
          <button type="submit" class="btn" data-wait-seconds="<?= e($waitSeconds) ?>">Gửi bình luận</button>
          <p class="hint" data-wait-hint<?= $waitSeconds > 0 ? '' : ' hidden' ?>>Bạn vừa gửi bình luận. Gửi tiếp được sau <strong data-wait-left><?= e($waitSeconds) ?></strong> giây.</p>
        </form>
      <?php endif ?>

      <ul id="comments-list" class="comment-list">
        <?php if (!$comments): ?>
          <li class="muted">Chưa có bình luận nào.</li>
        <?php endif ?>
        <?php foreach ($comments as $comment): ?>
          <?php
          $mine    = $viewerId !== null && $comment->userId === $viewerId;
          $right   = $rights[$comment->id] ?? null;
          $isEdit  = $editing !== null && $editing->id === $comment->id;
          $asking  = $isEdit && $commentDraft !== null && (int) $commentDraft['comment_id'] === $comment->id;
          ?>
          <li class="comment" id="binh-luan-<?= e($comment->id) ?>">
            <span class="comment__avatar" aria-hidden="true"><?= e($comment->initial()) ?></span>
            <div>
              <p class="comment__head"><strong><?= e($comment->userName) ?></strong>
                <time class="muted small"><?= e(date('H:i d/m/Y', strtotime($comment->createdAt))) ?></time>
                <?php if ($comment->isEdited()): ?><span class="muted small">(đã sửa)</span><?php endif ?>
                <?php if ($mine && !$comment->isVisible): ?><span class="badge badge--muted"><?= e($comment->statusLabel()) ?></span><?php endif ?>
              </p>

              <?php if ($asking): ?>
                <p class="comment__text"><?= BannedWords::highlight((string) $commentDraft['content'], (array) $commentDraft['banned']) ?></p>
                <p class="alert alert--err">Bình luận có từ ngữ không phù hợp: <strong><?= e(implode(', ', (array) $commentDraft['banned'])) ?></strong>.
                  Sửa lại để bình luận hiện ngay, hoặc vẫn gửi để tiệm xem lại trước khi hiện.</p>
                <form method="post" action="/tin-tuc/binh-luan/<?= e($comment->id) ?>/sua" class="comment-ask__actions">
                  <?= csrf_field() ?>
                  <button type="submit" name="step" value="back" class="btn btn--sm">Sửa lại</button>
                  <button type="submit" name="step" value="force" class="btn btn--soft btn--sm">Vẫn gửi</button>
                </form>
              <?php elseif ($isEdit): ?>
                <form method="post" action="/tin-tuc/binh-luan/<?= e($comment->id) ?>/sua" class="comment-form comment-edit">
                  <?= csrf_field() ?>
                  <label class="sr-only" for="comment-edit-<?= e($comment->id) ?>">Sửa bình luận</label>
                  <textarea id="comment-edit-<?= e($comment->id) ?>" name="content" class="textarea" rows="3"
                            data-count-target="#commentEditCount<?= e($comment->id) ?>"
                            minlength="<?= e($minLength) ?>" maxlength="<?= e($maxLength) ?>" required><?= e(old('edit_content', $comment->content)) ?></textarea>
                  <p class="hint">Đã gõ <span id="commentEditCount<?= e($comment->id) ?>">0</span>/<?= e(number_format($maxLength, 0, ',', '.')) ?> ký tự.
                    <?php if ($right !== null): ?>Còn <?= e($right['editsLeft']) ?> lần sửa, sửa được đến <?= e(date('H:i d/m/Y', $right['editUntil'])) ?>.<?php endif ?>
                    <?php if ($comment->status === App\Models\PostComment::STATUS_HIDDEN): ?>Bình luận đang bị ẩn: bản sửa sẽ chờ tiệm xem lại trước khi hiện.<?php endif ?></p>
                  <div class="comment__actions">
                    <button type="submit" class="btn btn--sm">Lưu</button>
                    <a class="btn btn--soft btn--sm" href="<?= e($post->url()) ?>#binh-luan-<?= e($comment->id) ?>">Thôi</a>
                  </div>
                </form>
              <?php else: ?>
                <p class="comment__text"><?= nl2br(e($comment->content)) ?></p>
                <?php if ($mine && $comment->status === App\Models\PostComment::STATUS_HIDDEN): ?>
                  <p class="hint">Tiệm đã ẩn bình luận này, người khác không thấy.<?= $comment->hiddenReason ? ' Lý do: ' . e($comment->hiddenReason) : '' ?></p>
                <?php elseif ($mine && $comment->status === App\Models\PostComment::STATUS_PENDING): ?>
                  <p class="hint">Bình luận sẽ hiện sau khi tiệm xem lại.</p>
                <?php endif ?>
                <?php if ($mine && $right !== null): ?>
                  <div class="comment__actions">
                    <?php if ($right['canEdit']): ?>
                      <a class="link small" href="<?= e($post->url()) ?>?sua-binh-luan=<?= e($comment->id) ?>#binh-luan-<?= e($comment->id) ?>">Sửa</a>
                    <?php endif ?>
                    <form method="post" action="/tin-tuc/binh-luan/<?= e($comment->id) ?>/xoa"
                          data-ask="Xoá bình luận này?<?= $comment->reply !== null ? ' Câu trả lời của tiệm cũng sẽ bị xoá.' : '' ?>" data-ask-ok="Xoá" data-ask-cancel="Huỷ">
                      <?= csrf_field() ?>
                      <button type="submit" class="link small comment__delete">Xoá</button>
                    </form>
                    <?php if (!$right['canEdit']): ?><span class="muted small"><?= e($right['lockMessage']) ?></span><?php endif ?>
                  </div>
                <?php endif ?>
              <?php endif ?>

              <?php if ($comment->reply !== null && $comment->isVisible): ?>
                <div class="comment__reply">
                  <p class="comment__head"><strong><?= e($shopName) ?> trả lời</strong>
                    <time class="muted small"><?= e(date('H:i d/m/Y', strtotime($comment->reply['created_at']))) ?></time></p>
                  <p class="comment__text"><?= nl2br(e($comment->reply['content'])) ?></p>
                </div>
              <?php endif ?>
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
        <a class="link-arrow" href="/tin-tuc">Tất cả tin</a>
      </div>
      <div class="post-grid">
        <?php foreach (array_slice($others, 0, 3) as $item): ?>
          <?php View::partial('news/_card', ['post' => $item]) ?>
        <?php endforeach ?>
      </div>
    </div>
  </section>
<?php endif ?>
