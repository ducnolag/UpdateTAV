<?php
use App\Core\View;
use App\Services\Support\CustomerMailService;

/**
 * Form "Trả lời qua email" (UC-4.7).
 *
 * @var array       $ctx        CustomerMailService::context(): source, source_id, title, to_email, to_name, phone, back...
 * @var array|null  $draft      thư nháp đang mở lại (gửi lỗi lần trước)
 * @var string      $subject
 * @var string      $body
 * @var string      $template   mẫu đang chọn ('' nếu không)
 * @var array<string, array{label: string, body: string}> $templates
 * @var int         $bodyMax
 * @var array[]     $history
 */
$formUrl  = '/admin/thu-khach/' . $ctx['source'] . '/' . $ctx['source_id'];
$hasEmail = $ctx['to_email'] !== '';
$subject  = old('subject', $subject);
$body     = old('body', $body);
?>
<div class="page-head">
    <div>
        <h2>Trả lời qua email</h2>
        <p><?= e($ctx['title']) ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="<?= e($ctx['back']) ?>"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
</div>

<?php if (!$hasEmail): ?>
    <div class="alert alert--warn" role="alert">
        Khách không có email trong hệ thống. Vui lòng liên hệ khách qua điện thoại<?= $ctx['phone'] ? ': <a href="tel:' . e($ctx['phone']) . '"><strong>' . e($ctx['phone']) . '</strong></a>' : '' ?>.
    </div>
<?php else: ?>
    <div class="card">
        <div class="card__head"><h3>Soạn thư</h3></div>
        <div class="card__body">
            <?php if ($draft !== null): ?>
                <p class="alert alert--warn">Đây là thư nháp lưu lúc <?= e(date('H:i d/m/Y', strtotime($draft['created_at']))) ?> do lần gửi trước bị lỗi<?= $draft['error'] ? ' (' . e($draft['error']) . ')' : '' ?>. Kiểm tra lại rồi bấm "Gửi".</p>
            <?php endif ?>

            <?php // Chọn mẫu câu: tải lại form với mẫu đã điền tên khách (thư nháp thì không đổi mẫu) ?>
            <?php if ($draft === null): ?>
                <form class="toolbar" method="get" action="<?= e($formUrl) ?>">
                    <div class="field">
                        <label for="mau">Mẫu câu có sẵn</label>
                        <select class="select" id="mau" name="mau">
                            <option value="">Không dùng mẫu</option>
                            <?php foreach ($templates as $key => $tpl): ?>
                                <option value="<?= e($key) ?>"<?= $template === $key ? ' selected' : '' ?>><?= e($tpl['label']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <button type="submit" class="btn">Dùng mẫu này</button>
                </form>
            <?php endif ?>

            <form class="stack-form" method="post" action="<?= e($formUrl) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="draft_id" value="<?= e($draft['id'] ?? 0) ?>">
                <div class="form-grid">
                    <div class="field field--full">
                        <label>Gửi tới</label>
                        <p><strong><?= e($ctx['to_name']) ?></strong> &lt;<?= e($ctx['to_email']) ?>&gt;
                            <small class="muted">· địa chỉ lấy từ hệ thống, không sửa được</small></p>
                    </div>
                    <div class="field field--full">
                        <label for="subject">Tiêu đề</label>
                        <input class="input" type="text" id="subject" name="subject" required minlength="<?= CustomerMailService::SUBJECT_MIN ?>"
                               maxlength="<?= CustomerMailService::SUBJECT_MAX ?>" value="<?= e($subject) ?>">
                    </div>
                    <div class="field field--full">
                        <label for="body">Nội dung</label>
                        <textarea class="input" id="body" name="body" rows="12" required minlength="<?= CustomerMailService::BODY_MIN ?>" maxlength="<?= e($bodyMax) ?>"><?= e($body) ?></textarea>
                        <small class="muted">Từ <?= CustomerMailService::BODY_MIN ?> đến <?= e(number_format($bodyMax, 0, ',', '.')) ?> ký tự, chữ thuần.
                            Không gửi mật khẩu, mã OTP hay thông tin thanh toán đầy đủ qua email.</small>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-paper-plane"></i> Gửi</button>
                    <a class="btn" href="<?= e($ctx['back']) ?>">Huỷ</a>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>

<?php View::partial('admin/mail/_history', ['mails' => $history, 'title' => 'Thư đã gửi trước đó']) ?>
