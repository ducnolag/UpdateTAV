<?php
use App\Core\View;
use App\Services\System\ActivityLog;

/**
 * @var App\Models\ActivityLogEntry[] $logs
 * @var int         $total
 * @var int         $page
 * @var int         $totalPages
 * @var int|null    $userId
 * @var string|null $from   'Y-m-d'
 * @var string|null $to     'Y-m-d'
 * @var array<int, string> $actors  id => họ tên
 */
$entities = [
    'product' => 'Sản phẩm', 'category' => 'Danh mục', 'coupon' => 'Mã giảm giá', 'promotion' => 'Khuyến mãi',
    'user' => 'Tài khoản', 'membership_tier' => 'Hạng thành viên', 'settings' => 'Cấu hình',
    'delivery_zone' => 'Khu vực giao hàng', 'sales_channel' => 'Kênh bán',
    'order' => 'Đơn hàng', 'channel_summary' => 'Tổng kết sàn', 'cod_handover' => 'Phiếu bàn giao COD',
    'banner' => 'Banner', 'post' => 'Bài viết', 'post_comment' => 'Bình luận', 'contact' => 'Liên hệ', 'review' => 'Đánh giá',
    'supplier' => 'Nhà cung cấp', 'ingredient' => 'Nguyên liệu', 'purchase_order' => 'Phiếu nhập kho', 'stock_count' => 'Phiếu kiểm kho',
    'stock_request' => 'Yêu cầu nhập hàng', 'change_request' => 'Yêu cầu thay đổi kho', 'tag' => 'Nhãn món',
    'theme' => 'Giao diện', 'api_key' => 'Khoá API',
];
$filtered = $userId !== null || $from !== null || $to !== null;
?>
<div class="page-head">
    <div>
        <h2>Nhật ký thao tác</h2>
        <p>Ghi lại mọi thay đổi được thực hiện trong trang quản trị.</p>
    </div>
</div>

<form class="toolbar" method="get" action="/admin/nhat-ky">
    <div class="field">
        <label for="logUser">Người thao tác</label>
        <select class="select" id="logUser" name="nguoi">
            <option value="">Tất cả</option>
            <?php foreach ($actors as $id => $name): ?>
                <option value="<?= e($id) ?>" <?= $userId === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="field">
        <label for="logFrom">Từ ngày</label>
        <input class="input" type="date" id="logFrom" name="tu" value="<?= e($from ?? '') ?>">
    </div>
    <div class="field">
        <label for="logTo">Đến ngày</label>
        <input class="input" type="date" id="logTo" name="den" value="<?= e($to ?? '') ?>">
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-filter"></i> Lọc</button>
    <?php if ($filtered): ?><a class="btn" href="/admin/nhat-ky">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$logs): ?>
        <div class="empty">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <p><?= $filtered ? 'Không có thao tác nào khớp bộ lọc.' : 'Chưa có thao tác nào được ghi lại.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Người thao tác</th>
                    <th>Thao tác</th>
                    <th>Đối tượng</th>
                    <th>Chi tiết</th>
                    <th>Địa chỉ IP</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="nowrap"><?= e(date('d/m/Y H:i:s', strtotime($log->createdAt))) ?></td>
                        <?php // Thao tác chạy bằng lệnh trên máy chủ: IP ghi "cli", tên người làm để trống (UC-7.6) ?>
                        <td><?= $log->userName !== null ? e($log->userName) : ($log->ip === 'cli' ? '' : '<span class="muted">Đã xoá</span>') ?></td>
                        <td><?= e(ActivityLog::label($log->action)) ?></td>
                        <td class="nowrap">
                            <?php if ($log->entity !== null): ?>
                                <?= e($entities[$log->entity] ?? $log->entity) ?>
                                <?php if ($log->entityId !== null): ?><small>#<?= e($log->entityId) ?></small><?php endif ?>
                            <?php endif ?>
                        </td>
                        <td><?= e($log->detail ?? '') ?></td>
                        <td class="nowrap muted"><?= e($log->ip ?? '') ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/nhat-ky', 'query' => ['nguoi' => $userId, 'tu' => $from, 'den' => $to], 'unit' => 'thao tác',
        ]) ?>
    </div>
</div>
