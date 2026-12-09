<?php
/**
 * UC-5.7 Nhập bảng giá từ file CSV: tải file mẫu, tải file lên để xem trước, lịch sử các lần tải.
 *
 * @var array[]  $history  id, file_name, status, row_count, changed_count, error_count, created_at, applied_at, creator_name
 * @var array<string,string> $statuses
 * @var string[] $headers  tên 4 cột của file mẫu
 * @var int      $maxKb    dung lượng tối đa của file (KB)
 */
?>
<div class="page-head">
    <div>
        <h2>Nhập giá từ CSV</h2>
        <p>Đổi giá nhiều món cùng lúc bằng file CSV. Hệ thống luôn cho xem trước giá cũ / giá mới; có một dòng lỗi thì không áp dụng dòng nào.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/san-pham/cap-nhat-gia"><i class="fa-solid fa-tags"></i> Cập nhật giá theo % / số tiền</a>
        <a class="btn" href="/admin/san-pham"><i class="fa-solid fa-arrow-left"></i> Sản phẩm</a>
    </div>
</div>

<div class="form-layout">
    <div class="card">
        <div class="card__head"><h3>1. Tải file mẫu</h3></div>
        <div class="card__body">
            <p>File mẫu có sẵn mọi món với các cột: <strong><?= e(implode(', ', $headers)) ?></strong>. Cột "Giá mới" điền sẵn giá hiện tại.</p>
            <p>Mở bằng Excel, chỉ sửa cột <strong>Giá mới</strong> (số nguyên dương, đơn vị đồng) của những món cần đổi, giữ nguyên dòng tiêu đề và cột "Mã món" (mã riêng của từng món, ví dụ MC001; xem ở danh sách Sản phẩm),
                rồi lưu lại dạng <strong>CSV UTF-8</strong>.</p>
            <a class="btn btn--primary" href="/admin/san-pham/nhap-gia-csv/mau"><i class="fa-solid fa-download"></i> Tải file mẫu</a>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h3>2. Tải file lên để xem trước</h3></div>
        <form method="post" action="/admin/san-pham/nhap-gia-csv" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="card__body">
                <div class="field">
                    <label for="priceFile">File CSV bảng giá <span class="req">*</span></label>
                    <input class="input" type="file" id="priceFile" name="file" accept=".csv,text/csv" required>
                    <span class="field__hint">Tối đa <?= e(number_format($maxKb, 0, ',', '.')) ?> KB, mã hoá UTF-8, đúng 4 cột của file mẫu. Tải lên chưa làm đổi giá.</span>
                </div>
            </div>
            <div class="card__foot">
                <button type="submit" class="btn btn--primary"><i class="fa-solid fa-upload"></i> Tải lên và xem trước</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Lịch sử tải bảng giá</h3></div>
    <?php if (!$history): ?>
        <div class="empty"><i class="fa-solid fa-file-csv"></i><p>Chưa có lần tải bảng giá nào.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>File</th><th>Thời gian</th><th>Người tải</th><th class="num">Số dòng</th><th class="num">Món đổi giá</th><th class="num">Dòng lỗi</th><th>Trạng thái</th></tr></thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td><a class="table__title" href="/admin/san-pham/nhap-gia-csv/<?= e($h['id']) ?>"><?= e($h['file_name']) ?></a></td>
                        <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($h['created_at']))) ?></td>
                        <td><?= e($h['creator_name'] ?? '—') ?></td>
                        <td class="num"><?= e($h['row_count']) ?></td>
                        <td class="num"><?= e($h['changed_count']) ?></td>
                        <td class="num"><?= (int) $h['error_count'] > 0 ? '<span class="badge badge--red">' . e($h['error_count']) . '</span>' : '0' ?></td>
                        <td><span class="badge <?= $h['status'] === 'applied' ? 'badge--green' : '' ?>"><?= e($statuses[$h['status']] ?? $h['status']) ?></span>
                            <?php if ($h['applied_at']): ?><br><small><?= e(date('H:i d/m/Y', strtotime($h['applied_at']))) ?></small><?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
