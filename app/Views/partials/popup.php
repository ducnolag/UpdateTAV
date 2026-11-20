<?php
/**
 * Dữ liệu popup quảng cáo (bảng banners, loại 'popup'), đọc bởi /src/js/popup/popup.js.
 * Không hiện ở các trang đang mua hàng/tài khoản để không cản khách đặt đơn. Popup chỉ hiện tối đa
 * một lần mỗi ngày trên một trình duyệt (popup.js tự nhớ).
 */
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
foreach (['/thanh-toan', '/gio-hang', '/don-hang', '/tai-khoan', '/dang-nhap', '/dang-ky', '/quen-mat-khau'] as $prefix) {
    if ($path === $prefix || strncmp($path, $prefix . '/', strlen($prefix) + 1) === 0) {
        return;
    }
}
try {
    $popup = (new App\Services\BannerService())->active('popup')[0] ?? null;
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
     data-link="<?= e($popup->link) ?>"
     data-title="<?= e($popup->title !== '' ? $popup->title : 'Khuyến mãi') ?>"
     data-external="<?= $popup->isExternal() ? '1' : '0' ?>"
     data-key="<?= e($popup->id . ':' . $popup->imageUrl) ?>"></div>
