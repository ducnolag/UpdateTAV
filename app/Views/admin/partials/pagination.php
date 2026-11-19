<?php
/**
 * Thanh phân trang dùng chung của trang quản trị.
 *
 * @var int    $page       trang hiện tại
 * @var int    $totalPages
 * @var int    $total      tổng số dòng khớp bộ lọc
 * @var string $baseUrl    đường dẫn của danh sách, ví dụ /admin/san-pham
 * @var array  $query      các tham số lọc cần giữ khi chuyển trang (không gồm "trang")
 * @var string $unit       tên đơn vị để ghi "12 sản phẩm"
 */
$query = array_filter($query ?? [], function ($value): bool { return $value !== null && $value !== ''; });
$link  = function (int $n) use ($baseUrl, $query): string {
    $params = $n > 1 ? $query + ['trang' => $n] : $query;
    return $baseUrl . ($params ? '?' . http_build_query($params) : '');
};

// Luôn hiện trang đầu, trang cuối và 2 trang quanh trang hiện tại; phần bị lược thay bằng dấu "…"
$pages = [];
for ($n = 1; $n <= $totalPages; $n++) {
    if ($n === 1 || $n === $totalPages || abs($n - $page) <= 2) {
        $pages[] = $n;
    }
}
?>
<span class="pagination-info"><?= e(number_format($total, 0, ',', '.')) ?> <?= e($unit ?? 'dòng') ?></span>
<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Phân trang">
        <?php if ($page > 1): ?>
            <a href="<?= e($link($page - 1)) ?>" aria-label="Trang trước">&lsaquo;</a>
        <?php endif ?>
        <?php $previous = 0; ?>
        <?php foreach ($pages as $n): ?>
            <?php if ($n - $previous > 1): ?><span class="is-gap">&hellip;</span><?php endif ?>
            <?php if ($n === $page): ?>
                <span class="is-current" aria-current="page"><?= e($n) ?></span>
            <?php else: ?>
                <a href="<?= e($link($n)) ?>"><?= e($n) ?></a>
            <?php endif ?>
            <?php $previous = $n; ?>
        <?php endforeach ?>
        <?php if ($page < $totalPages): ?>
            <a href="<?= e($link($page + 1)) ?>" aria-label="Trang sau">&rsaquo;</a>
        <?php endif ?>
    </nav>
<?php endif ?>
