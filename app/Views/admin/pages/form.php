<?php
/**
 * Sửa một trang thông tin (UC-6.6): tiêu đề, mô tả cho Google, nội dung.
 * Ô nội dung là HTML; /js/admin-pages.js dựng trình soạn thảo trực quan trên ô đó (tắt JavaScript thì sửa thẳng mã HTML).
 * Máy chủ lọc lại nội dung bằng App\Services\Shared\HtmlSanitizer khi lưu và khi in ra trang khách.
 *
 * @var array $page  ContentPageService::forEdit()
 */
use App\Services\Promotion\ContentPageService;
use App\Services\Shared\HtmlSanitizer;

require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$action     = '/admin/trang-thong-tin/' . $page['key'];
$customized = empty($page['isNewPage']) && ($page['customTitle'] || $page['customDescription'] || $page['customBody']);
// Form vừa bị trả về vì lỗi: điền lại nội dung đang soạn, lọc trước khi in vào trang quản trị
$body       = $submitted ? HtmlSanitizer::clean(old('body')) : $page['body'];
?>
<div class="page-head">
    <div>
        <h2>Sửa trang: <?= e($page['title']) ?></h2>
        <p>
            <?= e($page['sectionLabel']) ?> · đường dẫn <code><?= e($page['path']) ?></code>
            <?php if ($page['updatedAt'] !== null): ?>
                · sửa lần cuối <?= e(date('d/m/Y H:i', strtotime($page['updatedAt']))) ?><?= $page['updatedBy'] !== null ? ' bởi ' . e($page['updatedBy']) : '' ?>
            <?php endif ?>
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/trang-thong-tin"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
        <a class="btn" href="<?= e($page['path']) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-eye"></i> Xem trên website</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field field--full">
                <label for="title">
                    Tiêu đề trang <span class="req">*</span>
                    <?php if ($page['customTitle']): ?><span class="badge badge--green">Đã sửa</span><?php endif ?>
                </label>
                <input class="input" type="text" id="title" name="title" required
                       minlength="<?= e(ContentPageService::TITLE_MIN) ?>" maxlength="<?= e(ContentPageService::TITLE_MAX) ?>"
                       value="<?= e($val('title', $page['title'])) ?>" data-count-hint="#titleCount">
                <span class="field__hint">
                    Hiện ở đầu trang, trên tab trình duyệt và trong kết quả tìm kiếm Google. Từ <?= e(ContentPageService::TITLE_MIN) ?> đến <?= e(ContentPageService::TITLE_MAX) ?> ký tự.
                    <span id="titleCount" aria-live="polite"></span>
                    <?php if ($page['customTitle']): ?>Gốc: “<?= e($page['defaultTitle']) ?>”.<?php endif ?>
                </span>
            </div>
            <div class="field field--full">
                <label for="description">
                    Mô tả trang cho Google
                    <?php if ($page['customDescription']): ?><span class="badge badge--green">Đã sửa</span><?php endif ?>
                </label>
                <textarea class="textarea" id="description" name="description" rows="2"
                          maxlength="<?= e(ContentPageService::DESCRIPTION_MAX) ?>" data-count-hint="#descriptionCount"
                          placeholder="<?= e($page['defaultDescription']) ?>"><?= e($val('description', $page['description'])) ?></textarea>
                <span class="field__hint">
                    Dòng mô tả dưới tiêu đề trong kết quả tìm kiếm. Nên dài 120-160 ký tự, tối đa <?= e(ContentPageService::DESCRIPTION_MAX) ?> ký tự.
                    Để trống thì trang dùng mô tả mặc định.
                    <span id="descriptionCount" aria-live="polite"></span>
                    <?php if ($page['customDescription']): ?>Gốc: “<?= e($page['defaultDescription']) ?>”.<?php endif ?>
                </span>
            </div>
            <div class="field field--full">
                <label for="pageBody">
                    Nội dung <span class="req">*</span>
                    <?php if ($page['customBody']): ?><span class="badge badge--green">Đã sửa</span><?php else: ?><span class="badge">Mặc định</span><?php endif ?>
                </label>
                <div class="rich" data-rich-editor>
                    <div class="rich__toolbar" role="toolbar" aria-label="Định dạng nội dung" hidden>
                        <button type="button" class="btn btn--sm" data-rich-block="p" title="Đoạn văn thường">Đoạn văn</button>
                        <button type="button" class="btn btn--sm" data-rich-block="h2" title="Tiêu đề mục">Tiêu đề</button>
                        <button type="button" class="btn btn--sm" data-rich-block="h3" title="Tiêu đề nhỏ">Tiêu đề nhỏ</button>
                        <span class="rich__sep" aria-hidden="true"></span>
                        <button type="button" class="btn btn--sm" data-rich-cmd="bold" title="Chữ đậm" aria-label="Chữ đậm"><i class="fa-solid fa-bold"></i></button>
                        <button type="button" class="btn btn--sm" data-rich-cmd="italic" title="Chữ nghiêng" aria-label="Chữ nghiêng"><i class="fa-solid fa-italic"></i></button>
                        <button type="button" class="btn btn--sm" data-rich-cmd="insertUnorderedList" title="Danh sách gạch đầu dòng" aria-label="Danh sách gạch đầu dòng"><i class="fa-solid fa-list-ul"></i></button>
                        <button type="button" class="btn btn--sm" data-rich-cmd="insertOrderedList" title="Danh sách đánh số" aria-label="Danh sách đánh số"><i class="fa-solid fa-list-ol"></i></button>
                        <span class="rich__sep" aria-hidden="true"></span>
                        <button type="button" class="btn btn--sm" data-rich-link title="Gắn liên kết cho chữ đang chọn"><i class="fa-solid fa-link"></i> Liên kết</button>
                        <button type="button" class="btn btn--sm" data-rich-cmd="unlink" title="Bỏ liên kết" aria-label="Bỏ liên kết"><i class="fa-solid fa-link-slash"></i></button>
                        <button type="button" class="btn btn--sm" data-rich-cmd="removeFormat" title="Bỏ đậm, nghiêng của chữ đang chọn" aria-label="Bỏ định dạng"><i class="fa-solid fa-eraser"></i></button>
                        <span class="rich__sep" aria-hidden="true"></span>
                        <button type="button" class="btn btn--sm" data-rich-source aria-pressed="false" title="Xem và sửa mã HTML"><i class="fa-solid fa-code"></i> Mã HTML</button>
                    </div>
                    <div class="rich__area" data-rich-area contenteditable="true" role="textbox" aria-multiline="true" aria-label="Nội dung trang" hidden></div>
                    <textarea class="textarea rich__source" id="pageBody" name="body" rows="24" required
                              maxlength="<?= e(ContentPageService::BODY_MAX) ?>" spellcheck="false"><?= e($body) ?></textarea>
                </div>
                <span class="field__hint">
                    Dùng được: đoạn văn, tiêu đề, chữ đậm / nghiêng, danh sách, bảng và liên kết (đường dẫn trong website như /lien-he, hoặc https://...).
                    Ảnh, mã nhúng và định dạng khác bị bỏ khi lưu.
                    <?php if (!empty($page['isNewPage'])): ?>
                        Đây là trang do chủ tiệm tạo.
                    <?php elseif (!$page['customBody']): ?>
                        Nội dung gốc tự lấy số liệu của tiệm (khu vực và phí giao, giờ mở cửa, cách thanh toán đang bật); sau khi bạn sửa, trang hiện đúng
                        bản bạn lưu và các số liệu đó không còn tự cập nhật theo Cấu hình.
                    <?php else: ?>
                        Trang đang hiện bản bạn đã lưu; số liệu trong bài (phí giao, giờ mở cửa...) không tự cập nhật theo Cấu hình.
                        Bấm "Khôi phục mặc định" để dùng lại nội dung gốc tự cập nhật.
                    <?php endif ?>
                </span>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu trang</button>
            <a class="btn" href="/admin/trang-thong-tin">Huỷ</a>
        </div>
        <?php if ($customized): ?>
            <button type="submit" class="btn" form="pageReset"><i class="fa-solid fa-rotate-left"></i> Khôi phục mặc định</button>
        <?php endif ?>
    </div>
</form>

<?php if ($customized): ?>
    <?php // Form khôi phục nằm ngoài form chính (form không được lồng nhau); nút "Khôi phục mặc định" trỏ tới bằng thuộc tính form= ?>
    <form method="post" action="<?= e($action) ?>/khoi-phuc" id="pageReset" hidden
          data-confirm="Dùng lại tiêu đề, mô tả và nội dung gốc cho trang &quot;<?= e($page['title']) ?>&quot;? Phần bạn đã sửa sẽ mất." data-confirm-label="Khôi phục">
        <?= csrf_field() ?>
    </form>
<?php endif ?>

<script src="<?= e(asset('/js/admin-pages.js')) ?>" defer></script>
