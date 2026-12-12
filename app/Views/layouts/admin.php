<?php
/**
 * Khung trang của khu vực nội bộ (trang quản trị /admin và trang Giao hàng /giao-hang):
 * menu bên trái, thanh trên cùng, thông báo, nội dung trang.
 *
 * @var string                $content   HTML của trang
 * @var string|null           $title
 * @var string|null           $active    khoá của mục menu đang mở ('key' trong config/admin_menu.php)
 * @var App\Models\User|null  $adminUser người đang đăng nhập
 * @var string|null           $adminRole vai trò nội bộ: 'owner', 'staff', 'warehouse' hoặc 'shipper'
 * @var array|null            $orderPulse số đơn đang chờ: pending, notified, latest_id (xem AdminOrderRepository::pulse())
 */

use App\Models\User;
use App\Services\System\AdminMenu;

$role = $adminRole ?? User::ROLE_STAFF;

// Số đơn chờ xác nhận: dùng cho huy hiệu ở mục "Đơn hàng" và phần báo đơn mới của admin.js
$pulse = ($orderPulse ?? []) + ['pending' => 0, 'notified' => 0, 'latest_id' => 0];

// Menu theo nhóm, đã lọc theo vai trò. Thêm màn hình mới: thêm một dòng vào config/admin_menu.php
// (huy hiệu số đếm: config/admin_badges.php).
$menu = AdminMenu::forRole($role, ['orderPulse' => $pulse]);

// Chỉ vai trò thấy mục "Đơn hàng" mới chạy phần báo đơn mới (admin.js hỏi /admin/don-hang/thong-bao định kỳ)
$watchOrders = AdminMenu::has($menu, 'orders');
$homePath    = User::homePath($role);
$confirmActions = in_array($active ?? '', ['products', 'categories', 'prices', 'priceimport', 'tags', 'coupons', 'promotions', 'flash_sales', 'banners', 'posts', 'comments', 'pages', 'tiers', 'theme'], true);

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
<body class="adm"<?php if ($watchOrders): ?> data-pulse-url="/admin/don-hang/thong-bao" data-pulse-latest="<?= e($pulse['latest_id']) ?>"
      data-pulse-notified="<?= e($pulse['notified']) ?>" data-pulse-seconds="<?= e(App\Services\Order\AdminOrderService::pulseSeconds()) ?>"<?php endif ?>>

<aside class="adm-sidebar" id="admSidebar" aria-label="Menu quản trị">
    <a class="adm-brand" href="<?= e($homePath) ?>">
        <img src="/assets/logo.svg" alt="">
        <span><strong>Tiệm Ăn Vặt</strong><small><?= $role === User::ROLE_SHIPPER ? 'Trang giao hàng' : 'Trang quản trị' ?></small></span>
    </a>
    <nav class="adm-nav">
        <?php foreach ($menu as $group => $items): ?>
            <?php if ($group !== ''): ?>
                <div class="adm-nav__group"><?= e($group) ?></div>
            <?php endif ?>
            <?php foreach ($items as $item): ?>
                <?php $isActive = ($active ?? '') === $item['key'] || ($item['key'] === 'theme' && in_array($active ?? '', ['banners', 'posts', 'pages'], true)); $badge = $item['badge']; ?>
                <a class="adm-nav__link<?= $isActive ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <i class="fa-solid <?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span>
                    <?php if ($badge !== null): ?>
                        <span class="adm-nav__badge<?= $badge['urgent'] ? ' is-urgent' : '' ?>"<?= $badge['id'] !== null ? ' id="' . e($badge['id']) . '"' : '' ?>
                              <?= $badge['count'] > 0 ? '' : 'hidden' ?>
                              title="<?= e($badge['title']) ?>"><?= e($badge['count']) ?></span>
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
        <?php
        // ----- Chuông thông báo nội bộ (App\Services\System\Notifier): số chưa đọc + các thông báo mới nhất của người đang đăng nhập -----
        $bellUserId = (int) App\Core\Auth::id();
        $bellUnread = App\Services\System\Notifier::unreadCount($bellUserId);
        $bellItems  = App\Services\System\Notifier::latest($bellUserId);
        $bellBack   = (string) ($_SERVER['REQUEST_URI'] ?? '');
        ?>
        <details class="adm-bell" id="admBell">
            <summary class="adm-bell__btn" title="Thông báo"
                     aria-label="Thông báo<?= $bellUnread > 0 ? ', ' . e($bellUnread) . ' chưa đọc' : '' ?>">
                <i class="fa-solid fa-bell"></i>
                <?php if ($bellUnread > 0): ?>
                    <span class="adm-bell__count"><?= $bellUnread > 99 ? '99+' : e($bellUnread) ?></span>
                <?php endif ?>
            </summary>
            <div class="adm-bell__panel">
                <div class="adm-bell__head">
                    <strong>Thông báo</strong>
                    <?php if ($bellUnread > 0): ?>
                        <form method="post" action="/admin/thong-bao/doc-tat-ca">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_back" value="<?= e($bellBack) ?>">
                            <button type="submit" class="adm-bell__all">Đánh dấu đã đọc tất cả</button>
                        </form>
                    <?php endif ?>
                </div>
                <?php if (!$bellItems): ?>
                    <p class="adm-bell__empty">Chưa có thông báo nào.</p>
                <?php else: ?>
                    <div class="adm-bell__list">
                        <?php foreach ($bellItems as $bellItem): ?>
                            <form method="post" action="/admin/thong-bao/<?= e($bellItem['id']) ?>/mo">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($bellBack) ?>">
                                <button type="submit" class="adm-bell__item<?= $bellItem['read_at'] === null ? ' is-unread' : '' ?>">
                                    <span class="adm-bell__title"><?= e($bellItem['title']) ?></span>
                                    <?php if ($bellItem['body'] !== ''): ?>
                                        <span class="adm-bell__body"><?= e($bellItem['body']) ?></span>
                                    <?php endif ?>
                                    <span class="adm-bell__time"><?= e(date('H:i d/m/Y', strtotime($bellItem['created_at']))) ?><?= $bellItem['read_at'] === null ? ' · chưa đọc' : '' ?></span>
                                </button>
                            </form>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </div>
        </details>
        <div class="adm-user">
            <div class="adm-user__info">
                <span class="adm-user__name"><?= e($adminUser->fullName ?? '') ?></span>
                <span class="adm-user__role"><?= e(User::roleLabelOf($role)) ?></span>
            </div>
            <form method="post" action="/dang-xuat">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--sm" title="Đăng xuất">
                    <i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span>
                </button>
            </form>
        </div>
    </header>

    <main class="adm-content"<?= $confirmActions ? ' data-confirm-actions' : '' ?>>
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
<dialog class="confirm" id="admConfirm" aria-labelledby="admConfirmTitle" aria-describedby="admConfirmText">
    <div class="confirm__body">
        <h3 id="admConfirmTitle">Xác nhận</h3>
        <p id="admConfirmText" data-confirm-text></p>
    </div>
    <div class="confirm__actions">
        <button type="button" class="btn" data-confirm-cancel>Huỷ</button>
        <button type="button" class="btn btn--primary" data-confirm-ok>Đồng ý</button>
    </div>
</dialog>
<dialog class="confirm" id="admError" aria-labelledby="admErrorTitle" aria-describedby="admErrorText">
    <div class="confirm__body">
        <h3 id="admErrorTitle">Không thể thực hiện</h3>
        <p id="admErrorText"></p>
    </div>
    <div class="confirm__actions"><button type="button" class="btn btn--primary" data-error-close>Đã hiểu</button></div>
</dialog>

<script src="/js/app.js"></script>
<script src="/js/admin.js"></script>
<script src="/js/admin-bell.js"></script>
</body>
</html>
