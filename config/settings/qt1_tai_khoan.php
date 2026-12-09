<?php
// Tham số vận hành của QT-1 Tài khoản và truy cập (UC-1.1, UC-1.2, UC-1.4) và của captcha dùng chung.
// Cách khai báo: xem config/settings/nen.php. Đọc trong mã bằng Settings::int('khoá').

return [
    // ----- Captcha dùng chung (App\Services\Shared\Captcha) -----
    'captcha_ttl_minutes' => [
        'default' => 5,
        'label'   => 'Captcha hết hạn sau',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 60,
        'unit'    => 'phút',
        'help'    => 'Áp dụng cho mọi form có captcha (đăng ký, đăng nhập, quên mật khẩu, liên hệ).',
    ],

    // ----- UC-1.1 Đăng ký: thư kích hoạt (D-48) -----
    'qt1_activation_ttl_hours' => [
        'default' => 24,
        'label'   => 'Liên kết kích hoạt tài khoản có hạn',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 168,
        'unit'    => 'giờ',
    ],
    'qt1_activation_resend_seconds' => [
        'default' => 60,
        'label'   => 'Hai lần gửi thư kích hoạt cách nhau ít nhất',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 10,
        'max'     => 3600,
        'unit'    => 'giây',
    ],
    'qt1_activation_max_per_hour' => [
        'default' => 5,
        'label'   => 'Số thư kích hoạt tối đa mỗi giờ cho một email',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 50,
        'unit'    => 'thư',
    ],

    // ----- UC-1.2 Đăng nhập bằng mật khẩu (D-33) -----
    'qt1_login_captcha_after_fails' => [
        'default' => 3,
        'label'   => 'Hiện captcha ở form đăng nhập từ lần sai thứ',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 20,
        'unit'    => 'lần',
    ],
    'qt1_login_max_fails' => [
        'default' => 5,
        'label'   => 'Khoá đăng nhập bằng mật khẩu khi sai liên tiếp',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 2,
        'max'     => 50,
        'unit'    => 'lần',
        'help'    => 'Khoá theo email, không tự hết: chủ tài khoản bấm liên kết mở khoá trong email hoặc đặt lại mật khẩu.',
    ],
    'qt1_login_unlock_ttl_minutes' => [
        'default' => 30,
        'label'   => 'Liên kết mở khoá đăng nhập có hạn',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 5,
        'max'     => 1440,
        'unit'    => 'phút',
    ],
    'qt1_login_ip_max_fails' => [
        'default' => 20,
        'label'   => 'Khoá tạm một máy (theo IP) khi đăng nhập sai',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 5,
        'max'     => 1000,
        'unit'    => 'lần',
    ],
    'qt1_login_ip_window_minutes' => [
        'default' => 15,
        'label'   => 'Khoảng thời gian đếm lần sai theo IP, cũng là thời gian khoá tạm',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 1440,
        'unit'    => 'phút',
    ],

    // ----- UC-1.4 Quên mật khẩu -----
    'qt1_reset_code_ttl_minutes' => [
        'default' => 10,
        'label'   => 'Mã đặt lại mật khẩu có hạn',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 120,
        'unit'    => 'phút',
    ],
    'qt1_reset_code_max_attempts' => [
        'default' => 5,
        'label'   => 'Số lần nhập sai mã đặt lại mật khẩu tối đa',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 20,
        'unit'    => 'lần',
    ],
    'qt1_reset_resend_seconds' => [
        'default' => 60,
        'label'   => 'Hai lần gửi mã đặt lại mật khẩu cách nhau ít nhất',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 10,
        'max'     => 3600,
        'unit'    => 'giây',
    ],
    'qt1_reset_max_per_hour' => [
        'default' => 5,
        'label'   => 'Số mã đặt lại mật khẩu tối đa mỗi giờ cho một email',
        'group'   => 'Tài khoản và đăng nhập',
        'type'    => 'int',
        'min'     => 1,
        'max'     => 50,
        'unit'    => 'mã',
    ],
];
