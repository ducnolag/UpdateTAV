<?php
// Tham số của cụm đặt hàng và giỏ QT-2 (UC-2.2, UC-2.3, UC-2.6). Giá trị mặc định theo đặc tả và D-25, D-27.
// Dạng khai báo: xem config/settings/nen.php. Phí giao mặc định của khu vực là "zone_default_shipping_fee" (qt7_quan_tri.php).

return [
    // ----- UC-2.2 Giỏ hàng -----
    'cart_max_lines' => [
        'default' => 50,
        'label'   => 'Số dòng món tối đa trong một giỏ hàng',
        'group'   => 'Giỏ hàng',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 200,
        'unit'    => 'dòng',
    ],
    'cart_max_quantity_per_line' => [
        'default' => 50,
        'label'   => 'Số phần tối đa của một món trong giỏ',
        'group'   => 'Giỏ hàng',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 500,
        'unit'    => 'phần',
        'help'    => 'Áp dụng cho giỏ hàng trên website và mỗi dòng món của đơn bán tại quầy.',
    ],
    'cart_guest_days' => [
        'default' => 30,
        'label'   => 'Giữ giỏ hàng của khách chưa đăng nhập',
        'group'   => 'Giỏ hàng',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 365,
        'unit'    => 'ngày',
        'help'    => 'Tính từ lần cuối khách đổi giỏ. Quá hạn thì giỏ bị xoá (D-02).',
    ],

    // ----- UC-2.6 Thanh toán COD -----
    'cod_block_no_show_count' => [
        'default' => 2,
        'label'   => 'Số lần bom hàng thì bắt khách trả trước',
        'group'   => 'Thanh toán',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 100,
        'unit'    => 'lần',
        'help'    => 'Khách đã bị ghi bom hàng từ số lần này trở lên không được chọn trả tiền khi nhận hàng / trả tại quầy (D-25).',
    ],
];
