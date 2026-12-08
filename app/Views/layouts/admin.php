<?php
/**
 * Khung trang quản trị: menu bên trái, thanh trên cùng, thông báo, nội dung trang.
 *
 * @var string                $content   HTML của trang
 * @var string|null           $title
 * @var string|null           $active    khoá của mục menu đang mở
 * @var App\Models\User|null  $adminUser người đang đăng nhập
 * @var string|null           $adminRole 'owner' hoặc 'staff'
 * @var array|null            $orderPulse số đơn đang chờ: pending, notified, latest_id (xem AdminOrderRepository::pulse())
 */

$role = $adminRole ?? 'staff';

// Menu theo nhóm. Chỉ liệt kê màn hình ĐÃ có; màn hình mới thì thêm một dòng vào đây.
// Mỗi mục: [khoá, nhãn, biểu tượng Font Awesome, đường dẫn, các vai trò được thấy]
$menu = [
    '' => [
        ['dashboard', 'Tổng quan', 'fa-gauge-high', '/admin', ['owner', 'staff']],
    ],
    'Bán hàng' => [
        ['orders',       'Đơn hàng',            'fa-receipt',            '/admin/don-hang',  ['owner', 'staff']],
        ['pos',          'Bán tại quầy',        'fa-cash-register',      '/admin/ban-hang',  ['owner', 'staff']],
        ['transactions', 'Giao dịch chưa khớp', 'fa-money-bill-transfer', '/admin/giao-dich', ['owner', 'staff']],
    ],
    'Báo cáo' => [
        ['summaries', 'Tổng kết sàn', 'fa-calendar-check', '/admin/tong-ket-san', ['owner']],
        ['stats',     'Thống kê',     'fa-chart-column',   '/admin/thong-ke',     ['owner']],
    ],
    'Thực đơn' => [
        ['products',   'Sản phẩm',     'fa-bowl-food',  '/admin/san-pham',              ['owner', 'staff']],
        ['categories', 'Danh mục',     'fa-layer-group', '/admin/danh-muc',             ['owner']],
        ['prices',     'Cập nhật giá', 'fa-tags',       '/admin/san-pham/cap-nhat-gia', ['owner']],
    ],
    'Ưu đãi' => [
        ['coupons',    'Mã giảm giá', 'fa-ticket',   '/admin/ma-giam-gia', ['owner']],
        ['promotions', 'Khuyến mãi',  'fa-bullhorn', '/admin/khuyen-mai',  ['owner']],
    ],
    'Nội dung' => [
        ['banners',  'Banner',    'fa-images',    '/admin/banner',    ['owner']],
        ['posts',    'Tin tức',   'fa-newspaper', '/admin/tin-tuc',   ['owner']],
        ['comments', 'Bình luận', 'fa-comments',  '/admin/binh-luan', ['owner']],
        ['contacts', 'Liên hệ',   'fa-envelope',  '/admin/lien-he',   ['owner', 'staff']],
    ],
    'Khách hàng' => [
        ['customers', 'Khách hàng',      'fa-users', '/admin/khach-hang',      ['owner']],
        ['tiers',     'Hạng thành viên', 'fa-medal', '/admin/hang-thanh-vien', ['owner']],
        ['reviews',   'Đánh giá',        'fa-star',  '/admin/danh-gia',        ['owner', 'staff']],
    ],
    'Kho' => [
        ['inventory',   'Tồn kho',       'fa-boxes-stacked',  '/admin/kho',              ['owner', 'staff']],
        ['purchases',   'Nhập hàng',     'fa-truck-ramp-box', '/admin/kho/nhap-hang',    ['owner', 'staff']],
        ['stockcounts', 'Kiểm kho',      'fa-clipboard-check', '/admin/kho/kiem-kho',    ['owner', 'staff']],
        ['ingredients', 'Nguyên liệu',   'fa-carrot',         '/admin/kho/nguyen-lieu',  ['owner']],
        ['recipes',     'Định mức món',  'fa-scale-balanced', '/admin/kho/dinh-muc',     ['owner']],
        ['suppliers',   'Nhà cung cấp',  'fa-handshake',      '/admin/kho/nha-cung-cap', ['owner']],
    ],
    'Hệ thống' => [
        ['staff',    'Nhân viên', 'fa-id-badge',          '/admin/nhan-vien', ['owner']],
        ['settings', 'Cấu hình',  'fa-gear',              '/admin/cau-hinh',  ['owner']],
        ['theme',    'Giao diện', 'fa-palette',           '/admin/giao-dien', ['owner']],
        ['logs',     'Nhật ký',   'fa-clock-rotate-left', '/admin/nhat-ky',   ['owner']],
    ],
];

// Huy hiệu ở mục "Liên hệ": số tin nhắn khách gửi chưa xử lý
$newContacts = (new \App\Services\Support\ContactService())->countNew();

// Huy hiệu ở mục "Đơn hàng": số đơn chờ xác nhận; đổi màu khi có khách đã báo chuyển khoản
$pulse = ($orderPulse ?? []) + ['pending' => 0, 'notified' => 0, 'latest_id' => 0];

$roleLabels = ['owner' => 'Chủ tiệm', 'staff' => 'Nhân viên'];
$flashes    = [
    'success' => ['alert--success', 'fa-circle-check', flash('success')],
    'error'   => ['alert--error', 'fa-circle-exclamation', flash('error')],
    'info'    => ['alert--info', 'fa-circle-info', flash('info')],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ?? 'Quản trị') ?> | Quản trị Tiệm Ăn Vặt</title>
    <link rel="icon" type="image/x-icon" href="/assets/logo.svg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body class="adm" data-pulse-url="/admin/don-hang/thong-bao" data-pulse-latest="<?= e($pulse['latest_id']) ?>"
      data-pulse-notified="<?= e($pulse['notified']) ?>">

<aside class="adm-sidebar" id="admSidebar" aria-label="Menu quản trị">
    <a class="adm-brand" href="/admin">
        <img src="/assets/logo.svg" alt="">
        <span><strong>Tiệm Ăn Vặt</strong><small>Trang quản trị</small></span>
    </a>
    <nav class="adm-nav">
        <?php foreach ($menu as $group => $items): ?>
            <?php $visible = array_filter($items, function (array $item) use ($role): bool { return in_array($role, $item[4], true); }); ?>
            <?php if (!$visible) { continue; } ?>
            <?php if ($group !== ''): ?>
                <div class="adm-nav__group"><?= e($group) ?></div>
            <?php endif ?>
            <?php foreach ($visible as [$key, $label, $icon, $href]): ?>
                <a class="adm-nav__link<?= ($active ?? '') === $key ? ' is-active' : '' ?>" href="<?= e($href) ?>"
                   <?= ($active ?? '') === $key ? 'aria-current="page"' : '' ?>>
                    <i class="fa-solid <?= e($icon) ?>"></i><span><?= e($label) ?></span>
                    <?php if ($key === 'orders'): ?>
                        <span class="adm-nav__badge<?= $pulse['notified'] > 0 ? ' is-urgent' : '' ?>" id="admOrderBadge"
                              <?= $pulse['pending'] > 0 ? '' : 'hidden' ?>
                              title="Đơn chờ xác nhận<?= $pulse['notified'] > 0 ? ' - có khách báo đã chuyển khoản' : '' ?>"><?= e($pulse['pending']) ?></span>
                    <?php endif ?>
                    <?php if ($key === 'contacts' && $newContacts > 0): ?>
                        <span class="adm-nav__badge" title="Tin nhắn liên hệ chưa xử lý"><?= e($newContacts) ?></span>
                    <?php endif ?>
                </a>
            <?php endforeach ?>
        <?php endforeach ?>
    </nav>
    <div class="adm-sidebar__foot">
        <a href="/"><i class="fa-solid fa-arrow-up-right-from-square"></i> Xem website</a>
    </div>
</aside>
<div class="adm-overlay" id="admOverlay"></div>

<div class="adm-main">
    <header class="adm-topbar">
        <button type="button" class="adm-menu-btn" id="admMenuBtn" aria-label="Mở menu" aria-controls="admSidebar" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>
        <h1 class="adm-topbar__title"><?= e($title ?? 'Quản trị') ?></h1>
        <div class="adm-user">
            <div class="adm-user__info">
                <span class="adm-user__name"><?= e($adminUser->fullName ?? '') ?></span>
                <span class="adm-user__role"><?= e($roleLabels[$role] ?? $role) ?></span>
            </div>
            <form method="post" action="/dang-xuat">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--sm" title="Đăng xuất">
                    <i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span>
                </button>
            </form>
        </div>
    </header>

    <main class="adm-content">
        <?php foreach ($flashes as [$class, $icon, $message]): ?>
            <?php if ($message): ?>
                <div class="alert <?= e($class) ?>" role="alert">
                    <i class="fa-solid <?= e($icon) ?>"></i><span><?= e($message) ?></span>
                </div>
            <?php endif ?>
        <?php endforeach ?>

        <?= $content ?>
    </main>
</div>

<!-- Hộp xác nhận dùng chung: form nào có data-confirm sẽ hỏi lại trước khi gửi (xem admin.js) -->
<dialog class="confirm" id="admConfirm">
    <div class="confirm__body">
        <h3>Xác nhận</h3>
        <p data-confirm-text></p>
    </div>
    <div class="confirm__actions">
        <button type="button" class="btn" data-confirm-cancel>Huỷ</button>
        <button type="button" class="btn btn--primary" data-confirm-ok>Đồng ý</button>
    </div>
</dialog>

<script src="/js/app.js"></script>
<script src="/js/admin.js"></script>
</body>
</html>
