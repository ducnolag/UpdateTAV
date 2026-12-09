<?php
// Tham số của cụm xử lý đơn và giao hàng QT-2 (UC-2.14, UC-2.17 - UC-2.20). Giá trị mặc định theo D-25, D-27.
// Dạng khai báo: xem config/settings/nen.php.

return [
    // ----- UC-2.14 Xử lý đơn hàng -----
    'admin_orders_per_page' => [
        'default' => 20,
        'label'   => 'Số đơn trên một trang danh sách đơn (quản trị)',
        'group'   => 'Đơn hàng',
        'type'    => 'int',
        'min'     => 5,
        'max'     => 100,
        'unit'    => 'đơn',
    ],
    'admin_order_pulse_seconds' => [
        'default' => 20,
        'label'   => 'Chu kỳ kiểm tra đơn mới ở trang quản trị',
        'group'   => 'Đơn hàng',
        'type'    => 'int',
        'min'     => 5,
        'max'     => 300,
        'unit'    => 'giây',
        'help'    => 'Trang quản trị hỏi máy chủ theo chu kỳ này để hiện thanh "Đơn mới" và phát tiếng báo.',
    ],
    'order_reason_min_length' => [
        'default' => 3,
        'label'   => 'Lý do huỷ / kết thúc đơn dài tối thiểu',
        'group'   => 'Đơn hàng',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 20,
        'unit'    => 'ký tự',
        'help'    => 'Áp dụng khi tiệm huỷ đơn, kết thúc đơn giao thất bại và ghi lý do lệch tiền COD.',
    ],

    // ----- UC-2.17 - UC-2.20 Giao hàng -----
    'delivery_max_active_orders' => [
        'default' => 3,
        'label'   => 'Số đơn chưa giao xong tối đa mỗi người giao được cầm',
        'group'   => 'Giao hàng',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 20,
        'unit'    => 'đơn',
    ],
    'delivery_max_redeliveries' => [
        'default' => 2,
        'label'   => 'Số lần giao lại tối đa của một đơn giao thất bại',
        'group'   => 'Giao hàng',
        'type'    => 'int',
        'min'     => 0,
        'max'     => 10,
        'unit'    => 'lần',
    ],
    'delivery_cod_reminder_threshold' => [
        'default' => 2000000,
        'label'   => 'Nhắc người giao nộp tiền khi tiền COD đang giữ vượt',
        'group'   => 'Giao hàng',
        'type'    => 'int',
        'min'     => 0,
        'max'     => 100000000,
        'unit'    => 'đ',
    ],
    'cod_handovers_per_page' => [
        'default' => 20,
        'label'   => 'Số phiếu trên một trang lịch sử bàn giao tiền COD',
        'group'   => 'Giao hàng',
        'type'    => 'int',
        'min'     => 5,
        'max'     => 100,
        'unit'    => 'phiếu',
    ],
];
