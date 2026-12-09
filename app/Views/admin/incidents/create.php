<?php
use App\Models\Incident;
use App\Services\Support\IncidentService;

/**
 * Form "Tạo ticket" sự cố (UC-4.10 bước 2), mở từ một đơn hoặc một tin liên hệ.
 *
 * @var array|null $order         IncidentRepository::orderBrief()
 * @var App\Models\ContactMessage|null $contact
 * @var Incident[] $open          ticket đang mở của đơn (để ghi tiếp thay vì tạo trùng)
 * @var bool       $needsContact  đơn không gắn tài khoản: cần tên và số điện thoại / email để báo kết quả
 * @var array      $prefill       contact_name, contact_phone, contact_email, source, description
 * @var array<string, string> $types
 * @var array<string, string> $sources
 */
$val = function (string $key) use ($prefill): string { return old($key, (string) ($prefill[$key] ?? '')); };
?>
<div class="page-head">
    <div>
        <h2>Tạo ticket sự cố</h2>
        <p><?php if ($order !== null): ?>Đơn <a href="/admin/don-hang/<?= e($order['id']) ?>"><?= e($order['code']) ?></a>
            <?= $order['channel_name'] ? ' · ' . e($order['channel_name']) : '' ?> · <?= e(money($order['total'])) ?><?php endif ?>
            <?php if ($contact !== null): ?><?= $order !== null ? ' · ' : '' ?>từ tin liên hệ <a href="/admin/lien-he/<?= e($contact->id) ?>"><?= e($contact->code()) ?></a><?php endif ?>
            <?php if ($order === null && $contact === null): ?>Nhập mã đơn có sự cố.<?php endif ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/su-co"><i class="fa-solid fa-arrow-left"></i> Về sổ sự cố</a>
    </div>
</div>

<?php if ($open): ?>
    <div class="alert alert--warn" role="status">
        Đơn này đang có ticket mở:
        <?php foreach ($open as $i => $incident): ?><?= $i > 0 ? ', ' : ' ' ?><a href="/admin/su-co/<?= e($incident->id) ?>"><strong><?= e($incident->code) ?></strong> (<?= e($incident->typeLabel()) ?>)</a><?php endforeach ?>.
        Cùng một sự cố thì mở ticket đó và ghi bổ sung, không tạo ticket mới. Nếu vẫn tạo với cùng loại sự cố, thông tin sẽ được ghi tiếp vào ticket đang mở.
    </div>
<?php endif ?>

<div class="card">
    <div class="card__body">
        <form class="stack-form" method="post" action="/admin/su-co/tao">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= e($order['id'] ?? '') ?>">
            <input type="hidden" name="contact_id" value="<?= e($contact !== null ? $contact->id : '') ?>">
            <div class="form-grid">
                <?php if ($order === null): ?>
                    <div class="field">
                        <label for="order_code">Mã đơn hàng</label>
                        <input class="input" type="text" id="order_code" name="order_code" maxlength="20" autocapitalize="characters"
                               value="<?= e(old('order_code', $contact !== null ? (string) $contact->orderCode : '')) ?>"<?= $contact === null ? ' required' : '' ?>>
                        <small class="muted"><?= $contact === null ? 'Ticket phải gắn với một đơn hoặc mở từ một tin liên hệ.' : 'Không bắt buộc khi mở từ tin liên hệ.' ?></small>
                    </div>
                <?php endif ?>
                <div class="field">
                    <label for="type">Loại sự cố</label>
                    <select class="select" id="type" name="type" required>
                        <option value="">Chọn loại</option>
                        <?php foreach ($types as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= old('type') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="field">
                    <label for="source">Nguồn báo</label>
                    <select class="select" id="source" name="source" required>
                        <?php foreach ($sources as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $val('source') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="field field--full">
                    <label for="description">Mô tả sự cố</label>
                    <textarea class="input" id="description" name="description" rows="5" required minlength="<?= IncidentService::DESCRIPTION_MIN ?>"
                              maxlength="<?= IncidentService::DESCRIPTION_MAX ?>"><?= e($val('description')) ?></textarea>
                </div>
                <div class="field field--full">
                    <strong>Liên hệ để báo kết quả</strong>
                    <br><small class="muted"><?= $needsContact
                        ? 'Đơn không gắn tài khoản khách: bắt buộc nhập tên và số điện thoại hoặc email. Khách không có tài khoản nhận kết quả qua liên hệ này.'
                        : 'Đơn gắn tài khoản: khách thấy ticket ở "Sự cố của tôi". Có thể ghi thêm liên hệ khác nếu cần.' ?></small>
                </div>
                <div class="field">
                    <label for="contact_name">Tên khách</label>
                    <input class="input" type="text" id="contact_name" name="contact_name" maxlength="100" value="<?= e($val('contact_name')) ?>"<?= $needsContact ? ' required' : '' ?>>
                </div>
                <div class="field">
                    <label for="contact_phone">Số điện thoại</label>
                    <input class="input" type="tel" id="contact_phone" name="contact_phone" maxlength="10" pattern="0[0-9]{9}" value="<?= e($val('contact_phone')) ?>">
                </div>
                <div class="field">
                    <label for="contact_email">Email</label>
                    <input class="input" type="email" id="contact_email" name="contact_email" maxlength="150" value="<?= e($val('contact_email')) ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><i class="fa-solid fa-plus"></i> Tạo ticket</button>
                <a class="btn" href="<?= $order !== null ? '/admin/don-hang/' . e($order['id']) : '/admin/su-co' ?>">Huỷ</a>
            </div>
        </form>
    </div>
</div>
