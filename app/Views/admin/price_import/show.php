<?php
/**
 * UC-5.7 Bảng xem trước giá cũ / giá mới và các dòng lỗi của một lần tải file; nút "Áp dụng" bị khoá khi còn dòng lỗi.
 *
 * @var array   $import id, file_name, status, row_count, changed_count, error_count, created_at, applied_at, creator_name
 * @var array[] $rows   line, product_id, code, name, old, new, new_text, old_price_old, new_price_old, changed, error
 * @var array<string,string> $statuses
 * @var bool    $stale  giá món đã đổi sau lúc xem trước: bản này không áp dụng được nữa
 */
$errors  = (int) $import['error_count'];
$changed = (int) $import['changed_count'];
$applied = $import['status'] === 'applied';
$stale    = !empty($stale);
$canApply = !$applied && $errors === 0 && $changed > 0 && !$stale;
?>
<div class="page-head">
    <div>
        <h2>Xem trước bảng giá <span class="badge <?= $applied ? 'badge--green' : '' ?>"><?= e($statuses[$import['status']] ?? $import['status']) ?></span></h2>
        <p>File <?= e($import['file_name']) ?> · tải lên <?= e(date('H:i d/m/Y', strtotime($import['created_at']))) ?><?= $import['creator_name'] ? ' bởi ' . e($import['creator_name']) : '' ?>
            · <?= e($import['row_count']) ?> dòng · <?= e($changed) ?> món đổi giá<?= $applied && $import['applied_at'] ? ' · áp dụng lúc ' . e(date('H:i d/m/Y', strtotime($import['applied_at']))) : '' ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/san-pham/nhap-gia-csv"><i class="fa-solid fa-arrow-left"></i> Nhập giá từ CSV</a>
    </div>
</div>

<?php if ($applied): ?>
    <div class="alert alert--success" role="status"><i class="fa-solid fa-circle-check"></i><span>Bảng giá này đã được áp dụng. Bảng dưới là giá cũ / giá mới lúc áp dụng.</span></div>
<?php elseif ($errors > 0): ?>
    <div class="alert alert--error" role="status"><i class="fa-solid fa-circle-xmark"></i>
        <span><strong>Có <?= e($errors) ?> dòng lỗi</strong> nên không áp dụng được dòng nào. Sửa các dòng tô đỏ trong file rồi tải lên lại.</span></div>
<?php elseif ($stale): ?>
    <div class="alert alert--error" role="status"><i class="fa-solid fa-circle-xmark"></i>
        <span><strong>Bản xem trước này đã cũ:</strong> giá của một số món đã thay đổi sau lúc xem trước (sửa tay, đổi giá hàng loạt hoặc áp dụng file khác), nên không áp dụng được nữa.
            Hãy tải file mẫu mới hoặc tải lại file để xem trước giá cũ / giá mới theo giá hiện tại.</span></div>
<?php elseif ($changed === 0): ?>
    <div class="alert alert--info" role="status"><i class="fa-solid fa-circle-info"></i><span>Không có món nào đổi giá: mọi giá mới trong file trùng giá hiện tại.</span></div>
<?php else: ?>
    <div class="alert alert--warn" role="status"><i class="fa-solid fa-triangle-exclamation"></i>
        <span>Kiểm tra giá cũ / giá mới rồi bấm "Áp dụng". Tất cả <?= e($changed) ?> món đổi giá cùng lúc; đơn cũ giữ giá lúc đặt.</span></div>
<?php endif ?>

<div class="card">
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th class="num">Dòng</th><th>Mã món</th><th>Tên món</th><th class="num">Giá cũ</th><th class="num">Giá mới</th><th class="num">Chênh lệch</th><th>Ghi chú</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <?php $diff = $row['error'] === null ? (int) $row['new'] - (int) $row['old'] : 0; ?>
                <tr class="<?= $row['error'] !== null ? 'is-negative' : '' ?>">
                    <td class="num"><?= e($row['line']) ?></td>
                    <td><?= e($row['code']) ?></td>
                    <td><?= e($row['name']) ?></td>
                    <td class="num"><?= $row['old'] === null ? '—' : e(money((int) $row['old'])) ?></td>
                    <td class="num"><?php if ($row['error'] !== null): ?><?= e($row['new_text'] ?? '') ?><?php elseif ($diff !== 0): ?><strong><?= e(money((int) $row['new'])) ?></strong><?php else: ?><?= e(money((int) $row['new'])) ?><?php endif ?></td>
                    <td class="num"><?= $row['error'] !== null || $diff === 0 ? '—' : e(($diff > 0 ? '+' : '-') . money(abs($diff))) ?></td>
                    <td>
                        <?php if ($row['error'] !== null): ?>
                            <span class="badge badge--red">Lỗi</span> <?= e($row['error']) ?>
                        <?php elseif ($diff === 0 && empty($row['changed'])): ?>
                            <span class="muted">Không đổi</span>
                        <?php elseif ($row['old_price_old'] !== null && $row['new_price_old'] === null): ?>
                            <span class="muted">Bỏ giá gạch ngang <?= e(money((int) $row['old_price_old'])) ?> (không còn lớn hơn giá bán)</span>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if (!$applied): ?>
        <div class="card__foot">
            <?php if (!$stale): ?>
                <form method="post" action="/admin/san-pham/nhap-gia-csv/<?= e($import['id']) ?>/ap-dung" class="inline-form"
                      <?= $canApply ? 'data-confirm="Áp dụng giá mới cho ' . e($changed) . ' món? Giá trên website đổi ngay; đơn đã đặt giữ giá lúc đặt." data-confirm-label="Áp dụng"' : '' ?>>
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--primary" <?= $canApply ? '' : 'disabled' ?>><i class="fa-solid fa-check"></i> Áp dụng</button>
                </form>
                <?php if ($errors > 0): ?>
                    <span class="field__hint">Nút "Áp dụng" bị khoá vì còn <?= e($errors) ?> dòng lỗi.</span>
                <?php elseif ($changed === 0): ?>
                    <span class="field__hint">Không có món nào đổi giá.</span>
                <?php endif ?>
            <?php endif ?>
            <a class="btn <?= $stale ? 'btn--primary' : '' ?>" href="/admin/san-pham/nhap-gia-csv">Tải file khác</a>
        </div>
    <?php endif ?>
</div>
