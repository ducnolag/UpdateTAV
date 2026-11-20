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
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="/src/css/layouts/breadcrumb.css">
<link rel="stylesheet" href="<?= e(asset('/css/content/news.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/css/content/news-sidebar.css')) ?>">

  <?php View::partial('partials/breadcrumb', ['items' => [
      ['name' => 'Tin tức', 'url' => '/tin-tuc'],
      ['name' => $post->title],
  ]]) ?>

  <main class="container py-4">
    <div class="row">
     <!-- SIDEBAR -->
      <div class="col-lg-4 col-12">
        <?php View::partial('news/_sidebar', ['categories' => $categories, 'categorySlug' => $post->categorySlug(), 'latest' => $latest]) ?>
      </div>

      <!-- NỘI DUNG BÀI VIẾT -->
      <div class="col-lg-8 col-12 mb-4">
        <article class="news-detail-wrapper">

          <!-- HEADER -->
          <div class="news-detail-header">
            <h1 class="news-detail-title" id="post-title"><?= e($post->title) ?></h1>

            <div class="news-detail-meta">
              <span class="meta-item">
                <i class="far fa-calendar-alt"></i>
                <span id="post-date"><?= e($post->dateLabel()) ?></span>
              </span>

              <span class="meta-item">
                <i class="far fa-user"></i>
                <span id="post-author"><?= e($post->authorLabel()) ?></span>
              </span>

              <span class="meta-item">
                <i class="far fa-folder-open"></i>
                <a id="post-category" href="/tin-tuc?<?= e(http_build_query(['danh-muc' => $post->categorySlug()])) ?>"><?= e($post->category) ?></a>
              </span>
            </div>
          </div>

          <?php if ($post->thumbnailUrl !== null): ?>
          <!-- ẢNH ĐẠI DIỆN -->
          <div class="news-detail-image">
            <img id="post-image" src="<?= e($post->thumbnailUrl) ?>" alt="<?= e($post->title) ?>">
          </div>
          <?php endif ?>

          <!-- NỘI DUNG -->
          <div class="news-detail-content" id="post-content"><?= $post->contentHtml() /* đã escape trong Post::renderText() */ ?></div>

          <?php if ($related): ?>
          <div class="highlight-box">
            <h3>Bài viết cùng chuyên mục</h3>
            <ul>
              <?php foreach ($related as $item): ?>
                <li><a href="<?= e($item->url()) ?>"><?= e($item->title) ?></a> <small class="text-muted">(<?= e($item->dateLabel()) ?>)</small></li>
              <?php endforeach ?>
            </ul>
          </div>
          <?php endif ?>

          <!-- BÌNH LUẬN -->
          <div class="comments-section" id="binh-luan">
            <h3 class="section-title">
              <i class="far fa-comments"></i> Bình luận (<?= e(count($comments)) ?>)
            </h3>

            <!-- Danh sách bình luận -->
            <div id="comments-list" class="comments-list mb-4">
              <?php if (!$comments): ?>
                <div class="text-center text-muted py-4">Chưa có bình luận nào. Hãy là người đầu tiên chia sẻ cảm nghĩ!</div>
              <?php endif ?>
              <?php foreach ($comments as $comment): ?>
                <div class="comment-item">
                  <div class="comment-avatar"><?= e($comment->initial()) ?></div>
                  <div class="comment-content">
                    <div class="comment-header">
                      <span class="comment-author"><?= e($comment->userName) ?></span>
                      <span class="comment-date"><i class="far fa-clock me-1"></i><?= e(date('H:i d/m/Y', strtotime($comment->createdAt))) ?></span>
                    </div>
                    <div class="comment-text"><?= nl2br(e($comment->content)) ?></div>
                  </div>
                </div>
              <?php endforeach ?>
            </div>

            <?php if ($commentError): ?>
              <div class="alert alert-danger" role="alert"><?= e($commentError) ?></div>
            <?php endif ?>
            <?php if ($commentSuccess): ?>
              <div class="alert alert-success" role="status"><?= e($commentSuccess) ?></div>
            <?php endif ?>

            <?php if ($loggedIn): ?>
              <form id="news-comments" class="comment-form" method="post" action="<?= e($post->url()) ?>/binh-luan">
                <?= csrf_field() ?>
                <div class="mb-3">
                  <label for="comment-content" class="visually-hidden">Nội dung bình luận</label>
                  <textarea id="comment-content" name="content" class="form-control comment-text" rows="4"
                            minlength="<?= e(PostService::COMMENT_MIN_LENGTH) ?>" maxlength="<?= e(PostService::COMMENT_MAX_LENGTH) ?>"
                            placeholder="Nội dung bình luận *" required><?= e(old('content')) ?></textarea>
                </div>

                <button type="submit" class="btn-submit-comment">
                  <i class="fas fa-paper-plane"></i> Gửi bình luận
                </button>
              </form>
            <?php else: ?>
              <p class="text-muted">
                <a class="btn-submit-comment" style="display:inline-block;text-decoration:none" href="<?= e($post->url()) ?>/binh-luan">
                  <i class="fas fa-sign-in-alt"></i> Đăng nhập để bình luận
                </a>
              </p>
            <?php endif ?>
          </div>

        </article>
      </div>

    </div>
  </main>
