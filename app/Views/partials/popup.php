<?php
/**
 * Dữ liệu popup quảng cáo (bảng banners, loại 'popup'), /js/site.js đọc và dựng hộp thoại.
 * Không hiện ở trang đang mua hàng/tài khoản (layout không gọi partial này ở đó, và kiểm tra lại ở đây).
 * Popup hiện tối đa một lần mỗi ngày trên một trình duyệt (tham số popup_max_per_day, UC-6.5).
 */
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
foreach (['/thanh-toan', '/gio-hang', '/don-hang', '/tai-khoan', '/dang-nhap', '/dang-ky', '/quen-mat-khau'] as $prefix) {
    if ($path === $prefix || strncmp($path, $prefix . '/', strlen($prefix) + 1) === 0) {
        return;
    }
}
try {
    $popup = (new App\Services\Promotion\BannerService())->active('popup')[0] ?? null;
} catch (\Throwable $e) {
    error_log('Không đọc được popup: ' . $e->getMessage());
    $popup = null;
}
if ($popup === null) {
    return;
}
?>
<div id="sitePopupData" hidden
     data-image="<?= e($popup->imageUrl) ?>"
     data-srcset="<?= e(img_srcset($popup->imageUrl)) ?>"
     data-link="<?= e($popup->link) ?>"
     data-title="<?= e($popup->title !== '' ? $popup->title : 'Khuyến mãi') ?>"
     data-external="<?= $popup->isExternal() ? '1' : '0' ?>"
     data-max-per-day="<?= max(1, App\Services\System\Settings::int('popup_max_per_day')) ?>"
     data-key="<?= e($popup->id . ':' . $popup->imageUrl) ?>"></div>
