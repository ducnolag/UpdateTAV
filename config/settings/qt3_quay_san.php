<?php
// Tham số của QT-3 Bán tại quầy và kênh sàn (UC-3.1, UC-3.2, UC-3.3). Giá trị mặc định theo đặc tả và D-27.
// Dạng khai báo: xem config/settings/nen.php.

return [
    // ----- UC-3.1 Bán tại quầy: "Tối đa 50 dòng/đơn, 1-50 phần/dòng, tổng <= 50.000.000đ" -----
    'pos_max_lines' => [
        'default' => 50,
        'label'   => 'Số dòng món tối đa của một đơn bán tại quầy / đơn sàn ghi tay',
        'group'   => 'Bán tại quầy',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 200,
        'unit'    => 'dòng',
    ],
    'pos_max_quantity_per_line' => [
        'default' => 50,
        'label'   => 'Số phần tối đa của một dòng món',
        'group'   => 'Bán tại quầy',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 50,
        'unit'    => 'phần',
        'help'    => 'Không vượt quá 50 phần, là mức trần chung của giỏ hàng.',
    ],
    'pos_max_order_total' => [
        'default' => 50000000,
        'label'   => 'Tổng tiền tối đa của một đơn bán tại quầy / đơn sàn ghi tay',
        'group'   => 'Bán tại quầy',
        'type'    => 'int',
        'min'     => 100000,
        'max'     => 100000000,
        'unit'    => 'đ',
    ],
    'pos_max_open_tabs' => [
        'default' => 10,
        'label'   => 'Số tab đơn mở cùng lúc ở màn hình Bán hàng',
        'group'   => 'Bán tại quầy',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 30,
        'unit'    => 'tab',
    ],
    'pos_customer_lookup_limit' => [
        'default' => 10,
        'label'   => 'Số tài khoản tối đa hiện ra khi tìm khách theo số điện thoại',
        'group'   => 'Bán tại quầy',
        'type'    => 'int',
        'min'     => 2,
        'max'     => 50,
        'unit'    => 'tài khoản',
        'help'    => 'Số điện thoại không bắt buộc duy nhất nên một số có thể khớp nhiều tài khoản (D-52).',
    ],

    // ----- Cách tính điểm (UC-7.4): dùng cho đơn tại quầy gắn tài khoản (D-28) và thưởng đánh giá -----
    // "Theo giá trị đơn" dùng ô "Số tiền cho mỗi điểm" có sẵn ở Cấu hình (loyalty_spend_per_point, 0 = tắt).
    'loyalty_fixed_mode' => [
        'default' => false,
        'label'   => 'Tính điểm theo số điểm cố định (tắt: tính theo giá trị đơn)',
        'group'   => 'Điểm thưởng',
        'type'    => 'bool',
        'help'    => 'Áp dụng cho đơn tại quầy có gắn tài khoản khách. Tắt: cứ mỗi "số tiền cho mỗi điểm" của đơn được 1 điểm.',
    ],
    'loyalty_fixed_points' => [
        'default' => 10,
        'label'   => 'Số điểm cố định mỗi lần cộng',
        'group'   => 'Điểm thưởng',
        'type'    => 'int',
        'min'     => 0,
        'max'     => 1000,
        'unit'    => 'điểm',
        'help'    => 'Chỉ dùng khi bật cách tính cố định.',
    ],

    // ----- UC-3.2 Nhập tổng kết doanh thu sàn: "Số đơn 0-10.000" -----
    'summary_max_orders' => [
        'default' => 10000,
        'label'   => 'Số đơn tối đa của một dòng tổng kết sàn',
        'group'   => 'Kênh sàn',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 100000,
        'unit'    => 'đơn',
    ],
    'summary_remind_days' => [
        'default' => 7,
        'label'   => 'Số ngày đã qua còn nhắc nhập tổng kết sàn ở trang Tổng quan',
        'group'   => 'Kênh sàn',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 60,
        'unit'    => 'ngày',
        'help'    => 'Ngày đã qua mà sàn đang bật chưa có tổng kết thì được nhắc; quá số ngày này thì thôi nhắc.',
    ],

    // ----- UC-3.3 Nhận đơn từ sàn tự động -----
    'platform_webhook_max_kb' => [
        'default' => 64,
        'label'   => 'Dung lượng tối đa của một lần sàn gửi dữ liệu tới địa chỉ nhận đơn',
        'group'   => 'Kênh sàn',
        'type'    => 'int',
        'min'     => 4,
        'max'     => 1024,
        'unit'    => 'KB',
    ],
    'platform_max_lines' => [
        'default' => 50,
        'label'   => 'Số dòng món tối đa của một đơn sàn gửi về',
        'group'   => 'Kênh sàn',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 200,
        'unit'    => 'dòng',
    ],
];
