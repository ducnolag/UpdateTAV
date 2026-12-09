<?php
// Tham số vận hành của QT-6 Khuyến mãi và nội dung, và của trợ lý gợi ý món UC-2.10 (D-27).
// Dạng khai báo: xem config/settings/nen.php.

return [
    // ----- UC-6.2 Quản lý mã giảm giá -----
    'coupon_code_min_length' => [
        'default' => 3,
        'label'   => 'Mã giảm giá dài ít nhất',
        'group'   => 'Khuyến mãi và nội dung',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 10,
        'unit'    => 'ký tự',
        'help'    => 'Mã chỉ gồm chữ cái A-Z và chữ số. Áp dụng khi thêm, sửa mã; mã đã có giữ nguyên.',
    ],
    'coupon_code_max_length' => [
        'default' => 30,
        'label'   => 'Mã giảm giá dài tối đa',
        'group'   => 'Khuyến mãi và nội dung',
        'type'    => 'int',
        'min'     => 10,
        'max'     => 30,
        'unit'    => 'ký tự',
    ],
    'coupon_usage_limit_max' => [
        'default' => 1000000,
        'label'   => 'Tổng lượt dùng lớn nhất của một mã',
        'group'   => 'Khuyến mãi và nội dung',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 100000000,
        'unit'    => 'lượt',
        'help'    => 'Ô "Tổng lượt dùng" của mã nhận từ 1 đến số này, hoặc để trống là không giới hạn.',
    ],
    'coupon_per_user_limit_max' => [
        'default' => 1000,
        'label'   => 'Số lượt mỗi khách lớn nhất của một mã',
        'group'   => 'Khuyến mãi và nội dung',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 100000,
        'unit'    => 'lượt',
    ],

    // ----- UC-6.3 Quản lý hạng thành viên -----
    'tier_min_spent_max' => [
        'default' => 2000000000,
        'label'   => 'Mức chi tiêu tối thiểu lớn nhất của một hạng',
        'group'   => 'Khuyến mãi và nội dung',
        'type'    => 'int',
        'min'     => 1000000,
        'max'     => 2000000000,
        'unit'    => 'đ',
    ],

    // ----- UC-6.5 Quản lý banner và giao diện -----
    'popup_max_per_day' => [
        'default' => 1,
        'label'   => 'Popup quảng cáo hiện tối đa mỗi ngày',
        'group'   => 'Khuyến mãi và nội dung',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 10,
        'unit'    => 'lần',
        'help'    => 'Tính trên một trình duyệt, cho mọi popup. Popup không hiện ở các trang mua hàng, tài khoản.',
    ],

    // ----- UC-2.10 Hỏi trợ lý gợi ý món -----
    'assistant_question_max_length' => [
        'default' => 200,
        'label'   => 'Câu hỏi gửi trợ lý dài tối đa',
        'group'   => 'Trợ lý gợi ý món',
        'type'    => 'int',
        'min'     => 20,
        'max'     => 200,
        'unit'    => 'ký tự',
        'help'    => 'Phần vượt quá bị cắt bỏ trước khi trợ lý tìm câu trả lời.',
    ],
    'assistant_rate_limit_per_minute' => [
        'default' => 20,
        'label'   => 'Số câu hỏi tối đa mỗi phút của một khách',
        'group'   => 'Trợ lý gợi ý món',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 120,
        'unit'    => 'câu',
        'help'    => 'Vượt mức thì trợ lý tạm từ chối và mời khách thử lại sau (chống spam).',
    ],
    'assistant_max_products' => [
        'default' => 5,
        'label'   => 'Số thẻ món tối đa trong một câu trả lời của trợ lý',
        'group'   => 'Trợ lý gợi ý món',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 6,
        'unit'    => 'món',
    ],
];
