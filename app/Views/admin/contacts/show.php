<?php
/**
 * @var App\Models\ContactMessage $message
 * @var string $back
 * @var string|null $adminRole
 */
?>
<div class="page-head">
    <div>
        <h2>Tin nhắn của <?= e($message->name) ?></h2>
        <p>Gửi lúc <?= e(date('H:i d/m/Y', strtotime($message->createdAt))) ?> ·
            <span class="badge <?= $message->isNew() ? 'badge--amber' : 'badge--green' ?>"><?= e($message->statusLabel()) ?></span></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/lien-he"><i class="fa-solid fa-arrow-left"></i> Về hộp thư</a>
    </div>
</div>

<div class="card">
    <div class="card__body">
        <dl class="form-grid">
            <div class="field">
                <dt><strong>Họ và tên</strong></dt>
                <dd><?= e($message->name) ?></dd>
            </div>
            <div class="field">
                <dt><strong>Email</strong></dt>
                <dd><a href="mailto:<?= e($message->email) ?>"><?= e($message->email) ?></a></dd>
            </div>
            <div class="field">
                <dt><strong>Số điện thoại</strong></dt>
                <dd><?= $message->phone !== null ? '<a href="tel:' . e($message->phone) . '">' . e($message->phone) . '</a>' : '<span class="muted">Không để lại</span>' ?></dd>
            </div>
            <div class="field field--full">
                <dt><strong>Nội dung</strong></dt>
                <dd style="white-space:pre-line"><?= e($message->message) ?></dd>
            </div>
        </dl>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <form class="inline-form" method="post" action="/admin/lien-he/<?= e($message->id) ?>/xu-ly">
                <?= csrf_field() ?>
                <input type="hidden" name="handled" value="<?= $message->isNew() ? '1' : '0' ?>">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-check"></i> <?= $message->isNew() ? 'Đánh dấu đã xử lý' : 'Mở lại (chưa xử lý)' ?>
                </button>
            </form>
            <?php if (($adminRole ?? '') === 'owner'): ?>
                <form class="inline-form" method="post" action="/admin/lien-he/<?= e($message->id) ?>/xoa"
                      data-confirm="Xoá tin nhắn này? Thao tác này không hoàn tác được." data-confirm-label="Xoá">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--danger"><i class="fa-solid fa-trash"></i> Xoá</button>
                </form>
            <?php endif ?>
        </div>
    </div>
</div>
