<?php
/**
 * @var array<int, array{name: string, size: string, time: string}> $backups
 * @var int $keep
 */
?>
<div class="page-head">
    <div>
        <h2>Sao lưu dữ liệu</h2>
        <p>Bản sao lưu chứa toàn bộ CSDL (món, đơn hàng, khách hàng, cấu hình) ở dạng file .sql.gz.
           Hệ thống giữ <?= e($keep) ?> bản gần nhất. Nên tải về và cất thêm ở nơi khác:
           <strong>3 bản - 2 nơi lưu khác nhau - 1 bản ngoài máy chủ</strong>.</p>
    </div>
    <div class="page-head__actions">
        <form method="post" action="/admin/sao-luu">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-database"></i> Sao lưu ngay</button>
        </form>
    </div>
</div>

<div class="card">
    <?php if (!$backups): ?>
        <div class="empty">
            <i class="fa-solid fa-database"></i>
            <p>Chưa có bản sao lưu nào.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>File</th><th>Thời gian</th><th class="num">Dung lượng</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($backups as $backup): ?>
                    <tr>
                        <td><i class="fa-solid fa-file-zipper"></i> <?= e($backup['name']) ?></td>
                        <td class="nowrap"><?= e($backup['time']) ?></td>
                        <td class="num"><?= e($backup['size']) ?></td>
                        <td class="num">
                            <a class="btn btn--sm" href="/admin/sao-luu/<?= e(rawurlencode($backup['name'])) ?>"><i class="fa-solid fa-download"></i> Tải về</a>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>

<div class="card" style="margin-top:16px">
    <div class="card__head"><h3>Phục hồi</h3></div>
    <div class="card__body">
        <p>Phục hồi sẽ <strong>ghi đè toàn bộ dữ liệu hiện tại</strong>, nên không làm trên trang web mà làm thủ công:</p>
        <ol>
            <li>Tải bản sao lưu cần phục hồi về máy.</li>
            <li>Mở <strong>phpMyAdmin</strong> &gt; chọn CSDL &gt; <strong>Import</strong> &gt; chọn file .sql.gz &gt; Go.</li>
            <li>Hoặc dùng dòng lệnh: <code>gunzip &lt; ten-file.sql.gz | mysql -u root tiem_an_vat</code></li>
        </ol>
        <p class="muted">Đặt lịch tự động (cPanel &gt; Cron Jobs): <code>0 2 * * * php /duong-dan/website/bin/backup.php</code></p>
    </div>
</div>
