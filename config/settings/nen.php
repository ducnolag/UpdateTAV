<?php
// Tham số vận hành của phần nền chung (D-27: con số chính sách là tham số cấu hình, không viết cứng trong mã).
// Mỗi mô-đun thêm MỘT file riêng trong config/settings/ (ví dụ qt2_giao_hang.php) theo đúng dạng dưới đây;
// khối "Tham số vận hành" ở Quản trị > Cấu hình tự hiện ô nhập theo 'group'. Đọc trong mã:
//   Settings::int('address_max_per_user')   Settings::get('khoa_text')   Settings::bool('khoa_bool')
//
// 'khoá' => [
//     'default' => giá trị mặc định (dùng khi chủ tiệm chưa lưu lần nào),
//     'label'   => nhãn ô nhập,
//     'group'   => tên nhóm trên trang Cấu hình,
//     'type'    => 'int' | 'text' | 'bool',
//     'min', 'max' => khoảng giá trị (int) hoặc số ký tự (text); bỏ qua với bool,
//     'help'    => (tuỳ chọn) dòng giải thích dưới ô nhập,
//     'unit'    => (tuỳ chọn) đơn vị hiện cạnh ô nhập: 'phút', 'đ', 'ký tự'...
// ]
// Khoá: chữ thường, số, gạch dưới, tối đa 50 ký tự, không trùng khoá nào khác (kể cả Settings::DEFAULTS).

return [
    'order_note_max_length' => [
        'default' => 500,
        'label'   => 'Ghi chú đơn hàng dài tối đa',
        'group'   => 'Đơn hàng',
        'type'    => 'int',
        'min'     => 50,
        'max'     => 500,
        'unit'    => 'ký tự',
        'help'    => 'Ghi chú khách nhập ở trang thanh toán.',
    ],
    'order_cancel_reason_max_length' => [
        'default' => 200,
        'label'   => 'Lý do huỷ đơn dài tối đa',
        'group'   => 'Đơn hàng',
        'type'    => 'int',
        'min'     => 20,
        'max'     => 200,
        'unit'    => 'ký tự',
        'help'    => 'Áp dụng cho cả khách tự huỷ và tiệm huỷ đơn.',
    ],
    'address_max_per_user' => [
        'default' => 10,
        'label'   => 'Số địa chỉ tối đa trong sổ địa chỉ của một khách',
        'group'   => 'Tài khoản khách hàng',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 50,
        'unit'    => 'địa chỉ',
    ],
];
