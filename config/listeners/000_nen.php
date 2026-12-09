<?php
// Listener của sự kiện nội bộ. Mỗi mô-đun MỘT file riêng trong thư mục này (ví dụ qt4_cham_soc_khach.php),
// app/bootstrap.php nạp mọi file *.php theo thứ tự tên, cho cả website lẫn các lệnh bin/.
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php.
//
// Mẫu (chép sang file của mô-đun, không thêm vào file này):
//
//   use App\Core\Events;
//
//   Events::listen('order.completed', static function (array $payload): void {
//       // Đang ở trong giao dịch CSDL của thao tác hoàn tất đơn: ném ngoại lệ là huỷ cả giao dịch.
//       // $payload['order_id'], $payload['user_id'] (có thể null), $payload['actor_id']
//       // ... gọi Service của mô-đun ở đây
//   });
//
// Chỉ tạo Service bên trong closure, để request không dùng tới sự kiện không phải nạp thêm lớp nào.
// Phần nền chung hiện không đăng ký listener nào.
