<?php
// Tham số vận hành của QT-7 Quản trị hệ thống (D-27). Dạng khai báo: xem config/settings/nen.php.

return [
    // ----- UC-7.3 Quản lý khách hàng, UC-7.6 Nhật ký thao tác -----
    'customers_per_page' => [
        'default' => 20,
        'label'   => 'Số khách hàng mỗi trang ở màn hình Khách hàng',
        'group'   => 'Quản trị hệ thống',
        'type'    => 'int',
        'min'     => 5,
        'max'     => 100,
        'unit'    => 'khách',
    ],
    'activity_logs_per_page' => [
        'default' => 30,
        'label'   => 'Số dòng mỗi trang ở màn hình Nhật ký',
        'group'   => 'Quản trị hệ thống',
        'type'    => 'int',
        'min'     => 10,
        'max'     => 200,
        'unit'    => 'dòng',
    ],

    // ----- UC-7.4 Cấu hình tiệm -----
    'zone_default_shipping_fee' => [
        'default' => 15000,
        'label'   => 'Phí giao mặc định của khu vực mới',
        'group'   => 'Quản trị hệ thống',
        'type'    => 'int',
        'min'     => 0,
        'max'     => 1000000,
        'unit'    => 'đ',
        'help'    => 'Điền sẵn vào ô phí giao khi thêm khu vực giao hàng; mỗi khu vực vẫn sửa được phí riêng.',
    ],

    // ----- UC-7.5 Thống kê doanh thu, UC-7.10 Xuất CSV -----
    'stats_default_days' => [
        'default' => 30,
        'label'   => 'Số ngày gần nhất màn hình Thống kê lấy mặc định',
        'group'   => 'Thống kê và xuất dữ liệu',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 366,
        'unit'    => 'ngày',
    ],
    'stats_max_days' => [
        'default' => 366,
        'label'   => 'Khoảng ngày tối đa của Thống kê và Xuất CSV',
        'group'   => 'Thống kê và xuất dữ liệu',
        'type'    => 'int',
        'min'     => 31,
        'max'     => 1100,
        'unit'    => 'ngày',
    ],
    'stats_top_products' => [
        'default' => 10,
        'label'   => 'Số món trong bảng món bán chạy',
        'group'   => 'Thống kê và xuất dữ liệu',
        'type'    => 'int',
        'min'     => 3,
        'max'     => 50,
        'unit'    => 'món',
    ],

    // ----- UC-7.11 Trang tổng quan -----
    'dashboard_refresh_seconds' => [
        'default' => 60,
        'label'   => 'Trang Tổng quan tự cập nhật số liệu mỗi',
        'group'   => 'Quản trị hệ thống',
        'type'    => 'int',
        'min'     => 10,
        'max'     => 3600,
        'unit'    => 'giây',
        'help'    => 'Khi trang đang mở, trình duyệt tự hỏi lại máy chủ theo chu kỳ này và cập nhật các ô, không tải lại cả trang.',
    ],

    // ----- UC-7.7 Sao lưu -----
    'backup_keep_count' => [
        'default' => 10,
        'label'   => 'Số bản sao lưu CSDL giữ lại',
        'group'   => 'Quản trị hệ thống',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 100,
        'unit'    => 'bản',
        'help'    => 'Lệnh sao lưu tự xoá các bản cũ hơn. Lịch sao lưu đặt trên máy chủ, không đặt ở đây.',
    ],

    // ----- UC-7.8 Khoá API, UC-7.9 Web API -----
    'api_key_ttl_days' => [
        'default' => 30,
        'label'   => 'Khoá API hết hạn sau',
        'group'   => 'Khoá API và Web API',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 365,
        'unit'    => 'ngày',
        'help'    => 'Áp dụng cho khoá tạo sau khi đổi; khoá đã tạo giữ nguyên ngày hết hạn.',
    ],
    'api_key_expiring_days' => [
        'default' => 7,
        'label'   => 'Đánh dấu "Sắp hết hạn" khi khoá còn dưới',
        'group'   => 'Khoá API và Web API',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 60,
        'unit'    => 'ngày',
    ],
    'api_rate_limit_per_minute' => [
        'default' => 60,
        'label'   => 'Số yêu cầu tối đa mỗi phút của một khoá API',
        'group'   => 'Khoá API và Web API',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 600,
        'unit'    => 'yêu cầu',
    ],
    'api_page_size' => [
        'default' => 20,
        'label'   => 'Số dòng mỗi trang mặc định của Web API',
        'group'   => 'Khoá API và Web API',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 100,
        'unit'    => 'dòng',
    ],
    'api_page_size_max' => [
        'default' => 100,
        'label'   => 'Số dòng mỗi trang tối đa ứng dụng ngoài được xin',
        'group'   => 'Khoá API và Web API',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 500,
        'unit'    => 'dòng',
    ],
];
