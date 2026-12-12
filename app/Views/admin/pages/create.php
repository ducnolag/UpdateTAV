<?php
use App\Services\Promotion\ContentPageService;
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';
?>
<div class="page-head"><div><h2>Thêm trang thông tin</h2><p>Trang mới sẽ xuất hiện ở chân trang theo nhóm và thứ tự đã chọn.</p></div><div class="page-head__actions"><a class="btn" href="/admin/trang-thong-tin">Về danh sách</a></div></div>
<form method="post" action="/admin/trang-thong-tin/them" class="card">
    <?= csrf_field() ?>
    <div class="card__body"><div class="form-grid">
        <div class="field"><label for="section">Nhóm trang <span class="req">*</span></label><select class="select" name="section" id="section"><?php foreach (ContentPageService::SECTIONS as $key => $label): ?><option value="<?= e($key) ?>"<?= $val('section', 'policy') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="sort_order">Thứ tự hiển thị</label><input class="input" type="number" id="sort_order" name="sort_order" min="0" max="9999" value="<?= e($val('sort_order', '100')) ?>" required><span class="field__hint">Số nhỏ hiển thị trước trong cùng nhóm.</span></div>
        <div class="field field--full"><label for="title">Tiêu đề <span class="req">*</span></label><input class="input" id="title" name="title" value="<?= e($val('title', '')) ?>" minlength="3" maxlength="100" required></div>
        <div class="field field--full"><label for="slug">Đường dẫn</label><input class="input" id="slug" name="slug" value="<?= e($val('slug', '')) ?>" maxlength="48"><span class="field__hint">Để trống để tự tạo từ tiêu đề; chỉ dùng chữ thường không dấu, số và dấu gạch ngang.</span></div>
        <div class="field field--full"><label for="description">Mô tả cho Google</label><textarea class="textarea" id="description" name="description" maxlength="300" rows="2"><?= e($val('description', '')) ?></textarea></div>
        <div class="field field--full"><label for="pageBody">Nội dung <span class="req">*</span></label>
            <div class="rich" data-rich-editor>
                <div class="rich__toolbar" role="toolbar" aria-label="Định dạng nội dung" hidden>
                    <button type="button" class="btn btn--sm" data-rich-block="p">Đoạn văn</button><button type="button" class="btn btn--sm" data-rich-block="h2">Tiêu đề</button>
                    <button type="button" class="btn btn--sm" data-rich-cmd="bold">Chữ đậm</button><button type="button" class="btn btn--sm" data-rich-cmd="italic">Chữ nghiêng</button>
                    <button type="button" class="btn btn--sm" data-rich-cmd="insertUnorderedList">Danh sách</button><button type="button" class="btn btn--sm" data-rich-link>Liên kết</button><button type="button" class="btn btn--sm" data-rich-source aria-pressed="false">Mã HTML</button>
                </div>
                <div class="rich__area" data-rich-area contenteditable="true" role="textbox" aria-multiline="true" aria-label="Nội dung trang" hidden></div>
                <textarea class="textarea rich__source" id="pageBody" name="body" rows="18" maxlength="60000" required><?= e($val('body', '')) ?></textarea>
            </div><span class="field__hint">Nội dung được lọc định dạng an toàn khi lưu.</span>
        </div>
    </div></div>
    <div class="card__foot"><div class="form-actions"><button class="btn btn--primary" type="submit">Thêm trang</button><a class="btn" href="/admin/trang-thong-tin">Huỷ</a></div></div>
</form>
<script src="<?= e(asset('/js/admin-pages.js')) ?>" defer></script>
