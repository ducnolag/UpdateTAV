<?php
/**
 * Ghép món sàn (UC-3.3 "Đối chiếu món theo mã món trên sàn" và "Ghép tay món sàn chưa gắn"; chủ tiệm + nhân viên):
 * bảng mã món trên sàn -> món của tiệm. Mã sàn gửi về mà chưa ghép được ghi sẵn vào bảng, nằm trên cùng.
 *
 * @var array[] $maps      id, channel_id, channel_name, external_code, external_name, product_id, product_name, updated_at, updated_by_name
 * @var App\Models\SalesChannel[] $channels  các sàn
 * @var array[] $products  id, name: món của tiệm
 * @var int     $unmapped  số mã chưa ghép
 */
$time = function (?string $value): string { return $value ? date('H:i d/m/Y', strtotime($value)) : '—'; };
?>
<div class="page-head">
    <div>
        <h2>Ghép món sàn</h2>
        <p>Mỗi món trên sàn có một mã riêng. Ghép mã đó với món của tiệm để đơn sàn tự về khớp đúng món và trừ kho theo định mức khi hoàn tất.</p>
    </div>
</div>

<?php if ($unmapped > 0): ?>
    <div class="alert alert--warn">
        <i class="fa-solid fa-link-slash"></i>
        <span>Có <strong><?= e($unmapped) ?></strong> mã món sàn đã gửi về mà chưa ghép. Chọn món của tiệm rồi bấm "Ghép": các đơn đang mở có món này cũng được gắn theo.</span>
    </div>
<?php endif ?>

<?php if (!$channels): ?>
    <div class="card"><div class="empty"><i class="fa-solid fa-store"></i><p>Chưa có kênh bán nào thuộc loại sàn.</p></div></div>
<?php else: ?>
<form method="post" action="/admin/ghep-mon-san" class="card" autocomplete="off">
    <?= csrf_field() ?>
    <div class="card__head">
        <div>
            <h3>Thêm dòng ghép</h3>
            <p>Dùng khi muốn ghép trước, lúc sàn chưa gửi đơn nào có món này. Mã đã có trong bảng thì dòng cũ được sửa theo.</p>
        </div>
    </div>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="mapChannel">Sàn <span class="req">*</span></label>
                <select class="select" id="mapChannel" name="channel_id" required>
                    <?php foreach ($channels as $channel): ?>
                        <option value="<?= e($channel->id) ?>" <?= old('channel_id') === (string) $channel->id ? 'selected' : '' ?>><?= e($channel->name) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="mapCode">Mã món trên sàn <span class="req">*</span></label>
                <input class="input" type="text" id="mapCode" name="external_code" maxlength="60" required value="<?= e(old('external_code')) ?>">
            </div>
            <div class="field">
                <label for="mapName">Tên món trên sàn</label>
                <input class="input" type="text" id="mapName" name="external_name" maxlength="150" value="<?= e(old('external_name')) ?>">
            </div>
            <div class="field">
                <label for="mapProduct">Món của tiệm <span class="req">*</span></label>
                <select class="select" id="mapProduct" name="product_id" required>
                    <option value="">Chọn món…</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= e($product['id']) ?>" <?= old('product_id') === (string) $product['id'] ? 'selected' : '' ?>><?= e($product['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-link"></i> Ghép</button>
    </div>
</form>

<div class="card">
    <div class="card__head"><h3>Bảng ghép</h3></div>
    <?php if (!$maps): ?>
        <div class="empty"><i class="fa-solid fa-link"></i><p>Chưa có dòng ghép nào. Mã món sàn gửi về mà chưa ghép sẽ tự hiện ở đây.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Sàn</th>
                    <th>Mã món trên sàn</th>
                    <th>Tên món trên sàn</th>
                    <th>Món của tiệm</th>
                    <th>Sửa lần cuối</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($maps as $map): ?>
                    <?php $formId = 'map-' . $map['id']; ?>
                    <tr class="<?= $map['product_id'] === null ? 'row--urgent' : '' ?>">
                        <td><?= e($map['channel_name']) ?></td>
                        <td><code><?= e($map['external_code']) ?></code></td>
                        <td><?= e($map['external_name'] ?? '—') ?></td>
                        <td>
                            <?php if ($map['product_id'] === null): ?><span class="badge badge--urgent">Chưa ghép</span><br><?php endif ?>
                            <select class="select input--sm" name="product_id" form="<?= e($formId) ?>" required aria-label="Món của tiệm cho mã <?= e($map['external_code']) ?>">
                                <option value="">Chọn món…</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= e($product['id']) ?>" <?= (int) $map['product_id'] === (int) $product['id'] ? 'selected' : '' ?>><?= e($product['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </td>
                        <td>
                            <?php if ($map['updated_by_name'] !== null): ?><?= e($map['updated_by_name']) ?><br><?php endif ?>
                            <small><?= e($time($map['updated_at'])) ?></small>
                        </td>
                        <td class="actions">
                            <form class="inline-form" id="<?= e($formId) ?>" method="post" action="/admin/ghep-mon-san">
                                <?= csrf_field() ?>
                                <input type="hidden" name="channel_id" value="<?= e($map['channel_id']) ?>">
                                <input type="hidden" name="external_code" value="<?= e($map['external_code']) ?>">
                                <button type="submit" class="btn btn--sm <?= $map['product_id'] === null ? 'btn--primary' : '' ?>">
                                    <i class="fa-solid fa-link"></i> <?= $map['product_id'] === null ? 'Ghép' : 'Lưu' ?>
                                </button>
                            </form>
                            <form class="inline-form" method="post" action="/admin/ghep-mon-san/<?= e($map['id']) ?>/xoa"
                                  data-confirm="Xoá dòng ghép mã &quot;<?= e($map['external_code']) ?>&quot;? Đơn sau mang mã này sẽ lại có cảnh báo chưa ghép."
                                  data-confirm-label="Xoá">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
<?php endif ?>
