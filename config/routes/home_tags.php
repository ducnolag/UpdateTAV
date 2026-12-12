<?php
// Cấu hình các nhóm nhãn hiển thị trên trang chủ, chỉ chủ tiệm.
$router->post('/admin/giao-dien/nhan-trang-chu', [\App\Controllers\Admin\ThemeController::class, 'saveHomeTags'], $adminOwner);
