<?php
// Route của QT-4 Sau bán và chăm sóc khách hàng (UC-4.1 -> UC-4.11).
// File mô-đun: nạp trước các route cũ trong config/routes.php (xem quy ước ở đầu file đó). Trong mỗi nhóm, route tĩnh đứng trước
// route có tham số. Mọi POST đều qua kiểm tra CSRF mặc định của Router.

use App\Controllers\Admin\CommentController;
use App\Controllers\Admin\ContactController as AdminContactController;
use App\Controllers\Admin\CouponGiftController;
use App\Controllers\Admin\CustomerMailController;
use App\Controllers\Admin\IncidentController as AdminIncidentController;
use App\Controllers\Admin\PostController;
use App\Controllers\Admin\ReviewController as AdminReviewController;
use App\Controllers\Web\ContactController;
use App\Controllers\Web\IncidentController;
use App\Controllers\Web\LoyaltyController;
use App\Controllers\Web\NewsController;
use App\Controllers\Web\ReviewController;

// ===== Phía khách =====

// ----- UC-4.1, UC-4.2 Đánh giá ĐƠN đã mua ở trang chi tiết đơn; sửa / xoá đánh giá 1-2 sao của mình -----
$router->post('/don-hang/{code}/danh-gia',     [ReviewController::class, 'store'],   $auth);
$router->post('/don-hang/{code}/danh-gia/xoa', [ReviewController::class, 'destroy'], $auth);

// ----- UC-4.3 Điểm & ưu đãi, đổi điểm lấy mã -----
$router->get('/tai-khoan/diem',                 [LoyaltyController::class, 'index'],  $auth);
$router->post('/tai-khoan/doi-diem/{couponId}', [LoyaltyController::class, 'redeem'], $auth);

// ----- UC-4.10 bước 9: "Sự cố của tôi" (khách có tài khoản xem ticket và kết quả) -----
$router->get('/tai-khoan/su-co',      [IncidentController::class, 'index'], $auth);
$router->get('/tai-khoan/su-co/{id}', [IncidentController::class, 'show'],  $auth);

// ----- UC-4.4 Gửi liên hệ -----
$router->get('/lien-he',  [ContactController::class, 'show']);
$router->post('/lien-he', [ContactController::class, 'submit']);

// ----- UC-4.5 Tin tức và bình luận. /tin-tuc/{slug}/binh-luan (GET) chỉ để đăng nhập xong quay lại đúng ô bình luận -----
$router->get('/tin-tuc',                         [NewsController::class, 'index']);
$router->post('/tin-tuc/binh-luan/{id}/sua',     [NewsController::class, 'updateComment'], $auth);
$router->post('/tin-tuc/binh-luan/{id}/xoa',     [NewsController::class, 'deleteComment'], $auth);
$router->get('/tin-tuc/{slug}',                  [NewsController::class, 'show']);
$router->get('/tin-tuc/{slug}/binh-luan',        [NewsController::class, 'commentForm'], $auth);
$router->post('/tin-tuc/{slug}/binh-luan',       [NewsController::class, 'comment'],     $auth);

// ===== Quản trị =====

// ----- UC-4.9 Đánh giá: danh sách cần xử lý, cho hiện / giữ ẩn / ẩn, ghi kết quả liên hệ (chủ tiệm + nhân viên) -----
$router->get('/admin/danh-gia',                [AdminReviewController::class, 'index'],   $adminAll);
$router->get('/admin/danh-gia/{id}',           [AdminReviewController::class, 'show'],    $adminAll);
$router->post('/admin/danh-gia/{id}/cho-hien', [AdminReviewController::class, 'approve'], $adminAll);
$router->post('/admin/danh-gia/{id}/an',       [AdminReviewController::class, 'hide'],    $adminAll);
$router->post('/admin/danh-gia/{id}/lien-he',  [AdminReviewController::class, 'contact'], $adminAll);

// ----- UC-4.6 Hộp thư liên hệ (chủ tiệm + nhân viên; xoá tin rác chỉ chủ tiệm) -----
$router->get('/admin/lien-he',             [AdminContactController::class, 'index'],   $adminAll);
$router->get('/admin/lien-he/{id}',        [AdminContactController::class, 'show'],    $adminAll);
$router->post('/admin/lien-he/{id}/xu-ly', [AdminContactController::class, 'handled'], $adminAll);
$router->post('/admin/lien-he/{id}/xoa',   [AdminContactController::class, 'destroy'], $adminOwner);

// ----- UC-4.7 Trả lời qua email. {source}: contact | order | customer | review | incident -----
$router->get('/admin/thu-khach/{source}/{id}',  [CustomerMailController::class, 'form'], $adminAll);
$router->post('/admin/thu-khach/{source}/{id}', [CustomerMailController::class, 'send'], $adminAll);

// ----- UC-4.8 Tặng / nâng cấp mã giảm giá cho một khách (mức trần của nhân viên kiểm ở CouponGiftService) -----
$router->get('/admin/tang-ma/{userId}',           [CouponGiftController::class, 'form'],    $adminAll);
$router->post('/admin/tang-ma/{userId}',          [CouponGiftController::class, 'gift'],    $adminAll);
$router->post('/admin/tang-ma/{userId}/nang-cap', [CouponGiftController::class, 'upgrade'], $adminAll);

// ----- UC-4.10 Sổ sự cố (chủ tiệm + nhân viên). Chi tiền của khoản hoàn làm ở /admin/hoan-tien (UC-2.16) -----
$router->get('/admin/su-co',                    [AdminIncidentController::class, 'index'],        $adminAll);
$router->get('/admin/su-co/tao',                [AdminIncidentController::class, 'create'],       $adminAll);
$router->post('/admin/su-co/tao',               [AdminIncidentController::class, 'store'],        $adminAll);
$router->get('/admin/su-co/{id}',               [AdminIncidentController::class, 'show'],         $adminAll);
$router->post('/admin/su-co/{id}/ghi-chu',      [AdminIncidentController::class, 'note'],         $adminAll);
$router->post('/admin/su-co/{id}/kiem-tra',     [AdminIncidentController::class, 'verify'],       $adminAll);
$router->post('/admin/su-co/{id}/khac-phuc',    [AdminIncidentController::class, 'action'],       $adminAll);
$router->post('/admin/su-co/{id}/ket-qua-giao', [AdminIncidentController::class, 'actionResult'], $adminAll);
$router->post('/admin/su-co/{id}/hoan-tien',    [AdminIncidentController::class, 'refund'],       $adminAll);
$router->post('/admin/su-co/{id}/dong',         [AdminIncidentController::class, 'close'],        $adminAll);

// ----- UC-4.11 Tin tức (chỉ chủ tiệm) -----
$router->get('/admin/tin-tuc',            [PostController::class, 'index'],   $adminOwner);
$router->get('/admin/tin-tuc/them',       [PostController::class, 'create'],  $adminOwner);
$router->post('/admin/tin-tuc/them',      [PostController::class, 'store'],   $adminOwner);
$router->get('/admin/tin-tuc/{id}/sua',   [PostController::class, 'edit'],    $adminOwner);
$router->post('/admin/tin-tuc/{id}/sua',  [PostController::class, 'update'],  $adminOwner);
$router->post('/admin/tin-tuc/{id}/dang', [PostController::class, 'publish'], $adminOwner);
$router->post('/admin/tin-tuc/{id}/xoa',  [PostController::class, 'destroy'], $adminOwner);

// ----- UC-4.11 Bình luận: duyệt, ẩn kèm lý do, trả lời (chủ tiệm + nhân viên); khoá / mở quyền bình luận chỉ chủ tiệm.
//       Không có route xoá bình luận của khách (D-56). -----
$router->get('/admin/binh-luan',                                [CommentController::class, 'index'],       $adminAll);
$router->post('/admin/binh-luan/khoa-tai-khoan/{userId}',       [CommentController::class, 'lock'],        $adminOwner);
$router->post('/admin/binh-luan/mo-khoa-tai-khoan/{userId}',    [CommentController::class, 'unlock'],      $adminOwner);
$router->post('/admin/binh-luan/{id}/cho-hien',                 [CommentController::class, 'approve'],     $adminAll);
$router->post('/admin/binh-luan/{id}/an',                       [CommentController::class, 'hide'],        $adminAll);
$router->post('/admin/binh-luan/{id}/tra-loi',                  [CommentController::class, 'reply'],       $adminAll);
$router->post('/admin/binh-luan/{id}/xoa-tra-loi',              [CommentController::class, 'deleteReply'], $adminAll);
