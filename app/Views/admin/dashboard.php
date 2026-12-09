<?php
/**
 * @var array       $summary   xem AdminDashboardService::summary()
 * @var array       $sales     xem AdminDashboardService::sales(): today_orders, revenue (null với nhân viên), missing
 * @var array       $orderPulse pending, notified, latest_id
 * @var string|null $adminRole
 * @var App\Models\User|null $adminUser
 */
$isOwner = ($adminRole ?? '') === 'owner';
$n       = function (int $value): string { return number_format($value, 0, ',', '.'); };

// Chủ tiệm bấm vào ô số liệu để mở màn hình tương ứng; nhân viên chỉ xem được danh sách sản phẩm
$stats = [
    ['fa-bowl-food',  $summary['products']['available'], 'Sản phẩm đang bán',
        'Tổng ' . $n($summary['products']['total']) . ' sản phẩm', '/admin/san-pham?trang-thai=available', true],
    ['fa-ban',        $summary['products']['sold_out'], 'Sản phẩm tạm hết', null, '/admin/san-pham?trang-thai=sold_out', true],
    ['fa-eye-slash',  $summary['products']['hidden'], 'Sản phẩm đang ẩn', null, '/admin/san-pham?trang-thai=hidden', true],
    ['fa-layer-group', $summary['categories'], 'Danh mục', null, '/admin/danh-muc', $isOwner],
    ['fa-users',      $summary['customers'], 'Khách hàng', null, '/admin/khach-hang', $isOwner],
    ['fa-id-badge',   $summary['staff'], 'Nhân viên và chủ tiệm', null, '/admin/nhan-vien', $isOwner],
    ['fa-ticket',     $summary['coupons'], 'Mã giảm giá đang chạy', null, '/admin/ma-giam-gia', $isOwner],
    ['fa-bullhorn',   $summary['promotions'], 'Khuyến mãi đang chạy', null, '/admin/khuyen-mai', $isOwner],
];

// Việc bán hàng trong ngày: ai cũng thấy số đơn; doanh thu chỉ chủ tiệm thấy
$pulse      = ($orderPulse ?? []) + ['pending' => 0, 'notified' => 0];
$orderStats = [
    ['fa-hourglass-half', $n($pulse['pending']), 'Đơn chờ xác nhận', null, '/admin/don-hang?trang-thai=pending'],
    ['fa-money-bill-transfer', $n($pulse['notified']), 'Khách báo đã chuyển khoản', 'Chờ kiểm tra tiền', '/admin/don-hang?cho-kiem-tra=1'],
    ['fa-circle-check', $n($sales['today_orders']), 'Đơn hoàn tất hôm nay', 'Gồm cả số đơn trong tổng kết sàn', '/admin/don-hang?trang-thai=completed&tu=' . date('Y-m-d')],
];
if ($sales['revenue'] !== null) {
    $orderStats[] = ['fa-coins', money($sales['revenue']['today']['revenue']), 'Doanh thu hôm nay',
        'Thực nhận ' . money($sales['revenue']['today']['net']), '/admin/thong-ke?tu=' . date('Y-m-d') . '&den=' . date('Y-m-d')];
    $orderStats[] = ['fa-chart-column', money($sales['revenue']['week']['revenue']), 'Doanh thu 7 ngày',
        $n($sales['revenue']['week']['orders']) . ' đơn · thực nhận ' . money($sales['revenue']['week']['net']),
        '/admin/thong-ke?tu=' . date('Y-m-d', strtotime('-6 days')) . '&den=' . date('Y-m-d')];
}

// Nhắc nhập tổng kết sàn: gom các ngày còn thiếu theo từng sàn
$missingByChannel = [];
foreach ($sales['missing'] as $item) {
    $missingByChannel[$item['channel']->id]['channel'] = $item['channel'];
    $missingByChannel[$item['channel']->id]['dates'][] = $item['date'];
}

$shortcuts = $isOwner
    ? [
        ['fa-cash-register', 'Bán tại quầy', '/admin/ban-hang'],
        ['fa-calendar-check', 'Nhập tổng kết sàn', '/admin/tong-ket-san'],
        ['fa-plus', 'Thêm sản phẩm', '/admin/san-pham/them'],
        ['fa-tags', 'Cập nhật giá hàng loạt', '/admin/san-pham/cap-nhat-gia'],
        ['fa-ticket', 'Tạo mã giảm giá', '/admin/ma-giam-gia/them'],
        ['fa-bullhorn', 'Tạo khuyến mãi', '/admin/khuyen-mai/them'],
        ['fa-user-plus', 'Thêm nhân viên', '/admin/nhan-vien/them'],
        ['fa-gear', 'Cấu hình cửa hàng', '/admin/cau-hinh'],
    ]
    : [
        ['fa-receipt', 'Xử lý đơn hàng', '/admin/don-hang'],
        ['fa-cash-register', 'Bán tại quầy', '/admin/ban-hang'],
        ['fa-bowl-food', 'Bật/tắt món tạm hết', '/admin/san-pham'],
    ];
?>
<div class="page-head">
    <div>
        <h2>Xin chào, <?= e($adminUser->fullName ?? '') ?></h2>
        <p>Số liệu hiện tại của cửa hàng.</p>
    </div>
</div>

<?php if ($missingByChannel): ?>
    <div class="alert alert--warn" role="status" id="summaryReminder">
        <i class="fa-solid fa-calendar-xmark"></i>
        <div>
            <strong>Còn <?= e(count($sales['missing'])) ?> tổng kết sàn chưa nhập trong <?= e(App\Services\Pos\AdminSummaryService::REMIND_DAYS) ?> ngày qua:</strong>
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

<div class="stat-grid">
    <?php foreach ($orderStats as [$icon, $value, $label, $sub, $href]): ?>
        <a href="<?= e($href) ?>" class="stat">
            <span class="stat__icon"><i class="fa-solid <?= e($icon) ?>"></i></span>
            <span>
                <span class="stat__value stat__value--money"><?= e($value) ?></span>
                <span class="stat__label"><?= e($label) ?></span>
                <?php if ($sub !== null): ?><span class="stat__sub"><?= e($sub) ?></span><?php endif ?>
            </span>
        </a>
    <?php endforeach ?>
</div>

<div class="stat-grid">
    <?php foreach ($stats as [$icon, $value, $label, $sub, $href, $linked]): ?>
        <<?= $linked ? 'a href="' . e($href) . '"' : 'div' ?> class="stat">
            <span class="stat__icon"><i class="fa-solid <?= e($icon) ?>"></i></span>
            <span>
                <span class="stat__value"><?= e($n($value)) ?></span>
                <span class="stat__label"><?= e($label) ?></span>
                <?php if ($sub !== null): ?><span class="stat__sub"><?= e($sub) ?></span><?php endif ?>
            </span>
        </<?= $linked ? 'a' : 'div' ?>>
    <?php endforeach ?>
</div>

<?php if (!empty($lowStock['items'])): ?>
    <!-- Nguyên liệu sắp hết (tồn <= ngưỡng cảnh báo) hoặc đang âm kho -->
    <div class="card" id="lowStock">
        <div class="card__head">
            <div>
                <h3>Nguyên liệu sắp hết</h3>
                <p><?= e($lowStock['total']) ?> nguyên liệu có tồn kho từ ngưỡng cảnh báo trở xuống.</p>
            </div>
            <a class="btn btn--sm" href="/admin/kho/nhap-hang/them"><i class="fa-solid fa-truck-ramp-box"></i> Nhập hàng</a>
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
