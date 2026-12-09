<?php
/**
 * Lịch sử thư chăm sóc khách hàng (UC-4.7) của một tin liên hệ / đơn / khách / ticket sự cố. Dùng chung ở nhiều trang quản trị.
 *
 * @var array[]     $mails  id, source, source_id, to_email, subject, body, status ('sent' | 'draft'), error, created_at, sent_at, staff_name
 * @var string|null $title  tiêu đề thẻ (mặc định "Thư đã gửi cho khách")
 */
$mails = $mails ?? [];
if (!$mails) {
    return;
}
?>
<div class="card" id="thu-khach">
    <div class="card__head"><h3><?= e($title ?? 'Thư đã gửi cho khách') ?></h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Thời gian</th><th>Gửi tới</th><th>Tiêu đề và nội dung</th><th>Người gửi</th><th>Trạng thái</th></tr></thead>
            <tbody>
            <?php foreach ($mails as $mail): ?>
                <tr>
                    <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($mail['sent_at'] ?? $mail['created_at']))) ?></td>
                    <td><?= e($mail['to_email']) ?></td>
                    <td>
                        <details>
                            <summary><?= e($mail['subject']) ?></summary>
                            <p style="white-space:pre-line"><small><?= e($mail['body']) ?></small></p>
                        </details>
                        <?php if ($mail['status'] === 'draft' && $mail['error']): ?><small class="muted">Lỗi: <?= e($mail['error']) ?></small><?php endif ?>
                    </td>
                    <td><?= $mail['staff_name'] !== null ? e($mail['staff_name']) : 'Hệ thống' ?></td>
                    <td>
                        <?php if ($mail['status'] === 'sent'): ?>
                            <span class="badge badge--green">Đã gửi</span>
                        <?php else: ?>
                            <span class="badge badge--amber">Nháp, chưa gửi được</span><br>
                            <a href="/admin/thu-khach/<?= e($mail['source']) ?>/<?= e($mail['source_id']) ?>?nhap=<?= e($mail['id']) ?>">Mở nháp để gửi lại</a>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
