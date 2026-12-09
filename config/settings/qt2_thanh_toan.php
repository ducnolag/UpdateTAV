<?php
// Tham số vận hành của cụm thanh toán, hoàn tiền và email QT-2 (D-27). Dạng khai báo: xem config/settings/nen.php.
// Hạn thanh toán của đơn chuyển khoản / VNPAY là tham số "payment_expire_minutes" đã có sẵn (mặc định 15 phút).

return [
    'receipt_copy_email' => [
        'default' => '',
        'label'   => 'Email nhận bản sao thư biên nhận thanh toán',
        'group'   => 'Thanh toán',
        'type'    => 'text',
        'min'     => 0,
        'max'     => 255,
        'help'    => 'Mỗi thư biên nhận gửi cho khách có một bản sao ẩn gửi tới địa chỉ này (khách không thấy). Để trống thì dùng email cửa hàng.',
    ],
];
