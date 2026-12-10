<?php
// Huy hiệu số đếm trên menu khu vực nội bộ. Mục menu ghi 'badge' => <tên> (config/admin_menu.php) thì hàm cùng tên
// ở đây được gọi mỗi lần vẽ menu, CHỈ khi người đang xem thấy mục đó. Thêm huy hiệu mới: thêm một phần tử vào mảng này.
//
// Mỗi hàm nhận $context = ['role' => vai trò đang xem, 'orderPulse' => số đơn đang chờ do AdminController truyền cho layout]
// và trả về mảng:
//   'count'   int     số hiện trên huy hiệu
//   'title'   string  chú thích khi rê chuột
//   'urgent'  bool    (tuỳ chọn) tô màu khẩn
//   'id'      string  (tuỳ chọn) id của thẻ, khi JS cần tự cập nhật số
//   'always'  bool    (tuỳ chọn) true: luôn in thẻ, số 0 thì ẩn bằng thuộc tính hidden (để JS hiện lại);
//                     mặc định false: số 0 thì không in gì
// Hàm nên chỉ chạy một câu truy vấn đếm nhẹ vì được gọi ở mọi trang.

return [
    // Đơn chờ xác nhận; đổi màu khi có khách đã báo chuyển khoản. public/js/admin.js tự cập nhật thẻ #admOrderBadge.
    'orders' => static function (array $context): array {
        $pulse = $context['orderPulse'];
        return [
            'count'  => (int) $pulse['pending'],
            'title'  => 'Đơn chờ xác nhận' . ($pulse['notified'] > 0 ? ' - có khách báo đã chuyển khoản' : ''),
            'urgent' => $pulse['notified'] > 0,
            'id'     => 'admOrderBadge',
            'always' => true,
        ];
    },

    // Tin nhắn khách gửi qua trang Liên hệ chưa xử lý
    'contacts' => static function (array $context): array {
        return [
            'count' => (new \App\Services\Support\ContactService())->countNew(),
            'title' => 'Tin nhắn liên hệ chưa xử lý',
        ];
    },

    // UC-5.9: số yêu cầu thay đổi kho đang chờ chủ tiệm duyệt
    'stock_approvals' => static function (array $context): array {
        return [
            'count'  => (new \App\Repositories\Catalog\ChangeRequestRepository())->pendingCount(),
            'title'  => 'Yêu cầu thay đổi kho chờ duyệt',
            'urgent' => true,
        ];
    },

    // UC-2.16: số khoản hoàn đang giữ chờ chi hoặc chờ đối soát
    'refunds_open' => static function (array $context): array {
        return [
            'count' => (new \App\Repositories\Order\RefundRepository())->openCount(),
            'title' => 'Khoản hoàn đang giữ chờ chi hoặc chờ đối soát',
        ];
    },

    // UC-3.3: số mã món sàn đã gửi về mà chưa ghép với món của tiệm (đơn có món này đang mang cảnh báo)
    'platform_unmapped' => static function (array $context): array {
        return [
            'count'  => (new \App\Repositories\Pos\PlatformRepository())->unmappedCodeCount(),
            'title'  => 'Mã món trên sàn chưa ghép với món của tiệm',
            'urgent' => true,
        ];
    },

    // QT-4 (UC-4.9): đánh giá trong "Danh sách cần xử lý" (vướng từ cấm chờ xem lại, 1-2 sao cần liên hệ khách)
    'reviews_queue' => static function (array $context): array {
        try {
            $count = (new \App\Repositories\Support\ReviewRepository())->queueCount();
        } catch (\Throwable $e) {
            $count = 0;
        }
        return ['count' => $count, 'title' => 'Đánh giá cần xử lý'];
    },

    // QT-4 (UC-4.11): bình luận khách chọn "Vẫn gửi" đang chờ xem lại
    'comments_pending' => static function (array $context): array {
        try {
            $count = (new \App\Repositories\Support\PostCommentRepository())->pendingCount();
        } catch (\Throwable $e) {
            $count = 0;
        }
        return ['count' => $count, 'title' => 'Bình luận chờ xem lại'];
    },

    // QT-4 (UC-4.10): ticket sự cố đang mở; tô khẩn khi có ticket "Mới" chưa kiểm tra
    'incidents_open' => static function (array $context): array {
        try {
            $repo  = new \App\Repositories\Support\IncidentRepository();
            $count = $repo->openCount();
            $new   = $count > 0 ? $repo->newCount() : 0;
        } catch (\Throwable $e) {
            $count = 0;
            $new   = 0;
        }
        return ['count' => $count, 'title' => 'Ticket sự cố đang mở' . ($new > 0 ? ' - ' . $new . ' ticket mới chưa kiểm tra' : ''), 'urgent' => $new > 0];
    },
];
