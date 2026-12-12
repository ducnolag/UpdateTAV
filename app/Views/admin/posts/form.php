<?php
/**
 * @var App\Models\Post|null $post  null: thêm mới
 * @var string[]             $categories chuyên mục đã dùng (gợi ý)
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit    = $post !== null;
$action    = $isEdit ? '/admin/tin-tuc/' . $post->id . '/sua' : '/admin/tin-tuc/them';
$published = $submitted ? old('published_at') : $dt($post->publishedAt ?? date('Y-m-d H:i:00'));
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa bài viết' : 'Thêm bài viết' ?></h2>
        <?php if ($isEdit): ?>
            <p>Đường dẫn hiện tại: <code>/tin-tuc/<?= e($post->slug) ?></code> ·
            <?php if (!$post->isPublished): ?>
                <span class="badge">Bản nháp</span> Khách chưa thấy bài này.
            <?php elseif ($post->publishedAt > date('Y-m-d H:i:s')): ?>
                <span class="badge badge--blue">Hẹn giờ</span> Khách chưa thấy, bài tự hiện lúc <?= e(date('H:i d/m/Y', strtotime($post->publishedAt))) ?>.
            <?php else: ?>
                <span class="badge badge--green">Đã đăng</span> Khách đang thấy bài này.
            <?php endif ?></p>
        <?php endif ?>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/tin-tuc"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field field--full">
                <label for="title">Tiêu đề <span class="req">*</span></label>
                <input class="input" type="text" id="title" name="title" minlength="3" maxlength="200" required
                       data-count-target="#titleCount" value="<?= e($val('title', $post->title ?? '')) ?>">
                <span class="field__hint">Từ 3 đến 200 ký tự · đã gõ <span id="titleCount">0</span>.</span>
            </div>
            <div class="field">
                <label for="slug">Đường dẫn (slug)</label>
                <input class="input" type="text" id="slug" name="slug" maxlength="200" pattern="[a-z0-9]+(-[a-z0-9]+)*"<?= $isEdit ? '' : ' data-slug-from="#title"' ?>
                       placeholder="Để trống để tự tạo từ tiêu đề" value="<?= e($val('slug', $post->slug ?? '')) ?>">
                <span class="field__hint">Chữ thường không dấu, số và dấu gạch ngang. Đổi slug của bài đã đăng sẽ làm hỏng liên kết cũ.</span>
            </div>
            <div class="field">
                <label for="category">Chuyên mục <span class="req">*</span></label>
                <input class="input" type="text" id="category" name="category" minlength="2" maxlength="50" required list="postCategories"
                       placeholder="Ví dụ: Sự kiện" value="<?= e($val('category', $post->category ?? '')) ?>">
                <datalist id="postCategories">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category) ?>"></option>
                    <?php endforeach ?>
                </datalist>
            </div>
            <div class="field">
                <label for="published_at">Thời điểm đăng</label>
                <input class="input" type="datetime-local" id="published_at" name="published_at" value="<?= e($published) ?>">
                <span class="field__hint">Chọn "Đăng bài" và đặt thời điểm trong tương lai để hẹn giờ. Nếu lưu bản nháp, bài không tự hiện dù đã tới giờ.</span>
            </div>
            <div class="field">
                <label class="check" style="margin-top:28px">
                    <input type="checkbox" name="is_published" value="1" <?= $chk('is_published', $post->isPublished ?? true) ? 'checked' : '' ?>>
                    Đăng bài (bỏ chọn để lưu bản nháp)
                </label>
            </div>
            <div class="field field--full">
                <label for="excerpt">Tóm tắt</label>
                <textarea class="input" id="excerpt" name="excerpt" rows="2" maxlength="500"><?= e($val('excerpt', $post->excerpt ?? '')) ?></textarea>
                <span class="field__hint">Hiện ở danh sách tin và trang chủ, tối đa 500 ký tự.</span>
            </div>
            <div class="field field--full">
                <label for="content">Nội dung <span class="req">*</span></label>
                <textarea class="input" id="content" name="content" rows="18" required minlength="10" data-count-target="#contentCount" maxlength="<?= e(App\Services\Support\AdminPostService::CONTENT_MAX_LENGTH) ?>"><?= e($val('content', $post->content ?? '')) ?></textarea>
                <span class="field__hint">
                    Từ 10 đến <?= e(number_format(App\Services\Support\AdminPostService::CONTENT_MAX_LENGTH, 0, ',', '.')) ?> ký tự · đã gõ <span id="contentCount">0</span>.
                    Chữ thuần, không dùng HTML. Các đoạn cách nhau bằng một dòng trống.
                    Dòng bắt đầu bằng "- " thành gạch đầu dòng; dòng bắt đầu bằng "&gt; " thành trích dẫn (dòng cuối "&gt; — Tên" là người nói).
                </span>
            </div>
            <div class="field field--full">
                <label for="thumbnail">Ảnh đại diện</label>
                <div class="image-box">
                    <img class="image-box__preview" id="thumbPreview" src="<?= e($post->thumbnailUrl ?? '') ?>" alt="" <?= ($post->thumbnailUrl ?? null) ? '' : 'hidden' ?>>
                    <div class="image-box__body">
                        <input class="input" type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp" data-image-input="#thumbPreview">
                        <span class="field__hint">Ảnh JPG, PNG hoặc WebP, tối đa 3 MB.</span>
                        <?php if ($post->thumbnailUrl ?? null): ?>
                            <label class="check">
                                <input type="checkbox" name="remove_image" value="1"> Bỏ ảnh hiện tại
                            </label>
                        <?php endif ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu bài viết</button>
            <a class="btn" href="/admin/tin-tuc">Huỷ</a>
        </div>
    </div>
</form>
<script src="/js/admin-comments.js" defer></script>
