<?php
// Route của QT-6 Khuyến mãi và nội dung: sửa trang thông tin trong quản trị (UC-6.6).
// File mô-đun: nạp trước các route cũ trong config/routes.php. Các trang công khai /chinh-sach/{slug}, /huong-dan/{slug}
// giữ nguyên route cũ (PageController); ở đây chỉ thêm màn hình quản trị, tiền tố /admin/trang-thong-tin chưa có route cũ nào.

use App\Controllers\Admin\ContentPageController;

// ----- UC-6.6 Trang thông tin: chỉ chủ tiệm sửa nội dung -----
// {section}/{slug} là đường dẫn công khai của trang, ví dụ chinh-sach/thanh-toan, huong-dan/mua-hang.
$router->get('/admin/trang-thong-tin',                             [ContentPageController::class, 'index'],  $adminOwner);
$router->get('/admin/trang-thong-tin/{section}/{slug}',            [ContentPageController::class, 'edit'],   $adminOwner);
$router->post('/admin/trang-thong-tin/{section}/{slug}',           [ContentPageController::class, 'update'], $adminOwner);
$router->post('/admin/trang-thong-tin/{section}/{slug}/khoi-phuc', [ContentPageController::class, 'reset'],  $adminOwner);
