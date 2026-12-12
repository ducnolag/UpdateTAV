<?php
$router->post('/admin/giao-dien/anh-uu-dai', [\App\Controllers\Admin\ThemeController::class, 'saveOfferImage'], $adminOwner);
$router->post('/admin/giao-dien/anh-uu-dai/xoa', [\App\Controllers\Admin\ThemeController::class, 'removeOfferImage'], $adminOwner);
$router->post('/admin/giao-dien/anh-uu-dai/gop', [\App\Controllers\Admin\ThemeController::class, 'groupOffers'], $adminOwner);
$router->post('/admin/giao-dien/anh-uu-dai/bo-gop', [\App\Controllers\Admin\ThemeController::class, 'ungroupOffers'], $adminOwner);
