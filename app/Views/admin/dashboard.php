<?php
/**
 * Trang Tổng quan (UC-7.11): các ô việc cần làm theo vai trò. Giá trị các ô được admin.js hỏi lại máy chủ
 * mỗi $refreshSeconds giây (/admin/tong-quan/so-lieu) và cập nhật tại chỗ, không tải lại cả trang.
 *
 * @var array<string, array> $tiles    mã ô => label, icon, href, value, text, sub (xem AdminDashboardService::tiles())
 * @var array[]     $channels  số đơn hôm nay theo kênh (chỉ chủ tiệm): id, name, orders, href
 * @var array[]     $topProducts món bán chạy tháng này (chỉ chủ tiệm): name, quantity, revenue
 * @var array[]     $missing   các (ngày, sàn) chưa nhập tổng kết (chỉ chủ tiệm): date, channel
 * @var array       $lowStock  items, total: nguyên liệu dưới mức tối thiểu (chủ tiệm, nhân viên kho)
 * @var int         $refreshSeconds
 * @var string|null $adminRole
 * @var App\Models\User|null $adminUser
 */
$role    = $adminRole ?? '';
$isOwner = $role === 'owner';

// Nhắc nhập tổng kết sàn: gom các ngày còn thiếu theo từng sàn
$missingByChannel = [];
foreach ($missing as $item) {
    $missingByChannel[$item['channel']->id]['channel'] = $item['channel'];
    $missingByChannel[$item['channel']->id]['dates'][] = $item['date'];
}

if ($isOwner) {
    $shortcuts = [
        ['fa-cash-register', 'Bán tại quầy', '/admin/ban-hang'],
        ['fa-calendar-check', 'Nhập tổng kết sàn', '/admin/tong-ket-san'],
        ['fa-plus', 'Thêm sản phẩm', '/admin/san-pham/them'],
        ['fa-tags', 'Cập nhật giá hàng loạt', '/admin/san-pham/cap-nhat-gia'],
        ['fa-ticket', 'Tạo mã giảm giá', '/admin/ma-giam-gia/them'],
        ['fa-bullhorn', 'Tạo khuyến mãi', '/admin/khuyen-mai/them'],
        ['fa-user-plus', 'Thêm nhân viên', '/admin/nhan-vien/them'],
        ['fa-gear', 'Cấu hình cửa hàng', '/admin/cau-hinh'],
    ];
} elseif ($role === 'warehouse') {
    $shortcuts = [
        ['fa-boxes-stacked', 'Tồn kho', '/admin/kho'],
        ['fa-cart-flatbed', 'Tạo yêu cầu nhập hàng', '/admin/kho/yeu-cau-nhap/them'],
        ['fa-clipboard-check', 'Kiểm kho', '/admin/kho/kiem-kho'],
    ];
} else {
    $shortcuts = [
        ['fa-receipt', 'Xử lý đơn hàng', '/admin/don-hang'],
        ['fa-cash-register', 'Bán tại quầy', '/admin/ban-hang'],
        ['fa-users', 'Tìm khách hàng', '/admin/khach-hang'],
    ];
}
?>
<div class="page-head">
    <div>
        <h2>Xin chào, <?= e($adminUser->fullName ?? '') ?></h2>
        <p>Việc cần làm hôm nay <?= e(date('d/m/Y')) ?>. <span class="muted" id="dashboardUpdated" aria-live="polite"></span></p>
    </div>
</div>

<?php if ($missingByChannel): ?>
    <div class="alert alert--warn" role="status" id="summaryReminder">
        <i class="fa-solid fa-calendar-xmark"></i>
        <div>
            <strong>Chưa nhập tổng kết sàn: còn <?= e(count($missing)) ?> tổng kết trong <?= e(App\Services\Pos\AdminSummaryService::remindDays()) ?> ngày qua.</strong>
            <ul class="reminder-list">
                <?php foreach ($missingByChannel as $group): ?>
                    <li>
                        <?= e($group['channel']->name) ?>:
                        <?php foreach ($group['dates'] as $i => $date): ?>
                            <a href="/admin/tong-ket-san?<?= e(http_build_query(['kenh' => $group['channel']->id, 'ngay-tk' => $date])) ?>#nhap"><?= e(date('d/m', strtotime($date))) ?></a><?= $i < count($group['dates']) - 1 ? ',' : '' ?>
                        <?php endforeach ?>
                    </li>
                <?php endforeach ?>
            </ul>
            <span>Sàn không bán ngày nào thì nhập 0 đơn; sàn không còn dùng thì tắt trong Cấu hình &gt; Kênh bán.</span>
        </div>
    </div>
<?php endif ?>

<div class="stat-grid" id="dashboardTiles" data-refresh-url="/admin/tong-quan/so-lieu" data-refresh-seconds="<?= e($refreshSeconds) ?>">
    <?php foreach ($tiles as $key => $tile): ?>
        <a href="<?= e($tile['href']) ?>" class="stat">
            <span class="stat__icon"><i class="fa-solid <?= e($tile['icon']) ?>"></i></span>
            <span>
                <span class="stat__value stat__value--money" data-tile="<?= e($key) ?>"><?= e($tile['text']) ?></span>
                <span class="stat__label"><?= e($tile['label']) ?></span>
                <?php if ($tile['sub'] !== null): ?><span class="stat__sub" data-tile="<?= e($key) ?>_sub"><?= e($tile['sub']) ?></span><?php endif ?>
            </span>
        </a>
    <?php endforeach ?>
</div>

<?php if ($isOwner): ?>
    <div class="card" id="channelOrders">
        <div class="card__head">
            <div>
                <h3>Số đơn hôm nay theo kênh</h3>
                <p>Đơn đặt trong ngày <?= e(date('d/m/Y')) ?> ở mọi trạng thái.</p>
            </div>
        </div>
        <?php if (!$channels): ?>
            <div class="empty"><p>Chưa có kênh bán nào đang bật.</p></div>
        <?php else: ?>
            <div class="card__body">
                <div class="stat-grid">
                    <?php foreach ($channels as $channel): ?>
                        <a href="<?= e($channel['href']) ?>" class="stat">
                            <span class="stat__icon"><i class="fa-solid fa-store"></i></span>
                            <span>
                                <span class="stat__value" data-channel="<?= e($channel['id']) ?>"><?= e(number_format($channel['orders'], 0, ',', '.')) ?></span>
                                <span class="stat__label"><?= e($channel['name']) ?></span>
                            </span>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>
    </div>
<?php endif ?>

<?php if ($isOwner && $topProducts): ?>
    <div class="card" id="topProducts">
        <div class="card__head">
            <div>
                <h3>Món bán chạy tháng này</h3>
                <p>Chỉ tính món trong đơn hoàn tất đã thanh toán.</p>
            </div>
            <a class="btn btn--sm" href="/admin/thong-ke?tu=<?= e(date('Y-m-01')) ?>&amp;den=<?= e(date('Y-m-d')) ?>">Xem thống kê</a>
        </div>
        <div class="table-wrap">
            <table class="table table--fit">
                <thead><tr><th>Món</th><th class="num">Số lượng</th><th class="num">Doanh thu</th></tr></thead>
                <tbody>
                <?php foreach ($topProducts as $product): ?>
                    <tr>
                        <td><?= e($product['name']) ?></td>
                        <td class="num"><?= e(number_format($product['quantity'], 0, ',', '.')) ?></td>
                        <td class="num"><?= e(money($product['revenue'])) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif ?>

<?php if (!empty($lowStock['items'])): ?>
    <!-- Nguyên liệu dưới mức tối thiểu (tồn <= ngưỡng cảnh báo) hoặc đang âm kho: chủ tiệm và nhân viên kho -->
    <div class="card" id="lowStock">
        <div class="card__head">
            <div>
                <h3>Nguyên liệu dưới mức tối thiểu</h3>
                <p><?= e($lowStock['total']) ?> nguyên liệu có tồn kho từ ngưỡng cảnh báo trở xuống.</p>
            </div>
            <a class="btn btn--sm" href="/admin/kho/yeu-cau-nhap/them"><i class="fa-solid fa-cart-flatbed"></i> Tạo yêu cầu nhập hàng</a>
        </div>
        <div class="table-wrap">
            <table class="table table--fit">
                <thead><tr><th>Nguyên liệu</th><th class="num">Tồn</th><th class="num">Ngưỡng</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($lowStock['items'] as $item): ?>
                    <tr class="<?= $item['negative'] ? 'is-negative' : 'is-low' ?>">
                        <td><a href="/admin/kho/nguyen-lieu/<?= e($item['id']) ?>"><?= e($item['name']) ?></a></td>
                        <td class="num"><?= e(App\Services\Catalog\InventoryService::qty($item['stock'])) ?> <small><?= e($item['unit']) ?></small></td>
                        <td class="num"><?= e(App\Services\Catalog\InventoryService::qty($item['min'])) ?></td>
                        <td><span class="badge <?= $item['negative'] ? 'badge--red' : 'badge--amber' ?>"><?= $item['negative'] ? 'Âm kho' : 'Sắp hết' ?></span></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php if ($lowStock['total'] > count($lowStock['items'])): ?>
            <div class="card__foot"><a href="/admin/kho">Xem tất cả trong Tồn kho</a></div>
        <?php endif ?>
    </div>
<?php endif ?>

<div class="card">
    <div class="card__head"><h3>Lối tắt</h3></div>
    <div class="card__body">
        <div class="shortcut-grid">
            <?php foreach ($shortcuts as [$icon, $label, $href]): ?>
                <a class="shortcut" href="<?= e($href) ?>"><i class="fa-solid <?= e($icon) ?>"></i><?= e($label) ?></a>
            <?php endforeach ?>
        </div>
    </div>
</div>
