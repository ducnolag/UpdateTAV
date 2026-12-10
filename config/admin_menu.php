<?php
// Menu bên trái của khu vực nội bộ (app/Views/layouts/admin.php đọc qua App\Services\System\AdminMenu).
// Thêm màn hình mới: thêm MỘT dòng vào cuối nhóm tương ứng (hoặc cuối file với tên nhóm mới). Chỉ liệt kê màn hình ĐÃ có.
//
// Mỗi mục:
//   'key'    khoá của mục; controller truyền 'active' => <key> cho view để tô đậm mục đang mở
//   'label'  nhãn hiển thị
//   'icon'   lớp biểu tượng Font Awesome (fa-...)
//   'href'   đường dẫn
//   'roles'  các vai trò THẤY mục này, ghi rõ từng vai trò kể cả chủ tiệm: 'owner', 'staff', 'warehouse', 'shipper'
//            (hằng ở App\Models\User). Menu chỉ để hiển thị; quyền vào trang do middleware ở route quyết định,
//            nên 'roles' ở đây phải khớp với nhóm middleware của route đó.
//   'group'  tên nhóm ('' = không có tiêu đề nhóm). Nhóm hiện theo thứ tự xuất hiện lần đầu trong file.
//   'badge'  (tuỳ chọn) tên huy hiệu số đếm khai báo ở config/admin_badges.php

return [
    ['key' => 'dashboard',    'label' => 'Tổng quan',           'icon' => 'fa-gauge-high',          'href' => '/admin',                       'roles' => ['owner', 'staff', 'warehouse'], 'group' => ''],

    ['key' => 'orders',       'label' => 'Đơn hàng',            'icon' => 'fa-receipt',             'href' => '/admin/don-hang',              'roles' => ['owner', 'staff'],              'group' => 'Bán hàng', 'badge' => 'orders'],
    ['key' => 'pos',          'label' => 'Bán tại quầy',        'icon' => 'fa-cash-register',       'href' => '/admin/ban-hang',              'roles' => ['owner', 'staff'],              'group' => 'Bán hàng'],
    ['key' => 'transactions', 'label' => 'Giao dịch chưa khớp', 'icon' => 'fa-money-bill-transfer', 'href' => '/admin/giao-dich',             'roles' => ['owner', 'staff'],              'group' => 'Bán hàng'],
    ['key' => 'cod',          'label' => 'Tiền COD',            'icon' => 'fa-hand-holding-dollar', 'href' => '/admin/tien-cod',              'roles' => ['owner', 'staff'],              'group' => 'Bán hàng'],
    ['key' => 'refunds',      'label' => 'Sổ hoàn tiền',        'icon' => 'fa-rotate-left',         'href' => '/admin/hoan-tien',             'roles' => ['owner', 'staff'],              'group' => 'Bán hàng', 'badge' => 'refunds_open'],
    ['key' => 'platform-maps', 'label' => 'Ghép món sàn',       'icon' => 'fa-link',                'href' => '/admin/ghep-mon-san',          'roles' => ['owner', 'staff'],              'group' => 'Bán hàng', 'badge' => 'platform_unmapped'],

    ['key' => 'summaries',    'label' => 'Tổng kết sàn',        'icon' => 'fa-calendar-check',      'href' => '/admin/tong-ket-san',          'roles' => ['owner'],                       'group' => 'Báo cáo'],
    ['key' => 'stats',        'label' => 'Thống kê',            'icon' => 'fa-chart-column',        'href' => '/admin/thong-ke',              'roles' => ['owner'],                       'group' => 'Báo cáo'],

    ['key' => 'products',     'label' => 'Sản phẩm',            'icon' => 'fa-bowl-food',           'href' => '/admin/san-pham',              'roles' => ['owner'],                       'group' => 'Thực đơn'],
    ['key' => 'categories',   'label' => 'Danh mục',            'icon' => 'fa-layer-group',         'href' => '/admin/danh-muc',              'roles' => ['owner'],                       'group' => 'Thực đơn'],
    ['key' => 'prices',       'label' => 'Cập nhật giá',        'icon' => 'fa-tags',                'href' => '/admin/san-pham/cap-nhat-gia', 'roles' => ['owner'],                       'group' => 'Thực đơn'],
    ['key' => 'priceimport',  'label' => 'Nhập giá từ CSV',     'icon' => 'fa-file-csv',            'href' => '/admin/san-pham/nhap-gia-csv', 'roles' => ['owner'],                       'group' => 'Thực đơn'],
    ['key' => 'tags',         'label' => 'Nhãn món',            'icon' => 'fa-tag',                 'href' => '/admin/nhan',                  'roles' => ['owner'],                       'group' => 'Thực đơn'],

    ['key' => 'coupons',      'label' => 'Mã giảm giá',         'icon' => 'fa-ticket',              'href' => '/admin/ma-giam-gia',           'roles' => ['owner'],                       'group' => 'Ưu đãi'],
    ['key' => 'promotions',   'label' => 'Khuyến mãi',          'icon' => 'fa-bullhorn',            'href' => '/admin/khuyen-mai',            'roles' => ['owner'],                       'group' => 'Ưu đãi'],
    ['key' => 'flash_sales',  'label' => 'Flash sale',          'icon' => 'fa-bolt',                'href' => '/admin/flash-sale',            'roles' => ['owner'],                       'group' => 'Ưu đãi'],

    ['key' => 'banners',      'label' => 'Banner',              'icon' => 'fa-images',              'href' => '/admin/banner',                'roles' => ['owner'],                       'group' => 'Nội dung'],
    ['key' => 'posts',        'label' => 'Tin tức',             'icon' => 'fa-newspaper',           'href' => '/admin/tin-tuc',               'roles' => ['owner'],                       'group' => 'Nội dung'],
    ['key' => 'comments',     'label' => 'Bình luận',           'icon' => 'fa-comments',            'href' => '/admin/binh-luan',             'roles' => ['owner', 'staff'],              'group' => 'Nội dung', 'badge' => 'comments_pending'],
    ['key' => 'contacts',     'label' => 'Liên hệ',             'icon' => 'fa-envelope',            'href' => '/admin/lien-he',               'roles' => ['owner', 'staff'],              'group' => 'Nội dung', 'badge' => 'contacts'],
    ['key' => 'pages',        'label' => 'Trang thông tin',     'icon' => 'fa-file-lines',          'href' => '/admin/trang-thong-tin',       'roles' => ['owner'],                       'group' => 'Nội dung'],

    ['key' => 'customers',    'label' => 'Khách hàng',          'icon' => 'fa-users',               'href' => '/admin/khach-hang',            'roles' => ['owner', 'staff'],              'group' => 'Khách hàng'],
    ['key' => 'tiers',        'label' => 'Hạng thành viên',     'icon' => 'fa-medal',               'href' => '/admin/hang-thanh-vien',       'roles' => ['owner'],                       'group' => 'Khách hàng'],
    ['key' => 'reviews',      'label' => 'Đánh giá',            'icon' => 'fa-star',                'href' => '/admin/danh-gia',              'roles' => ['owner', 'staff'],              'group' => 'Khách hàng', 'badge' => 'reviews_queue'],
    ['key' => 'incidents',    'label' => 'Sự cố',               'icon' => 'fa-triangle-exclamation', 'href' => '/admin/su-co',                'roles' => ['owner', 'staff'],              'group' => 'Khách hàng', 'badge' => 'incidents_open'],

    ['key' => 'inventory',    'label' => 'Tồn kho',             'icon' => 'fa-boxes-stacked',       'href' => '/admin/kho',                   'roles' => ['owner', 'warehouse'],          'group' => 'Kho'],
    ['key' => 'purchases',    'label' => 'Nhập hàng',           'icon' => 'fa-truck-ramp-box',      'href' => '/admin/kho/nhap-hang',         'roles' => ['owner', 'warehouse'],          'group' => 'Kho'],
    ['key' => 'stockcounts',  'label' => 'Kiểm kho',            'icon' => 'fa-clipboard-check',     'href' => '/admin/kho/kiem-kho',          'roles' => ['owner', 'warehouse'],          'group' => 'Kho'],
    ['key' => 'ingredients',  'label' => 'Nguyên liệu',         'icon' => 'fa-carrot',              'href' => '/admin/kho/nguyen-lieu',       'roles' => ['owner', 'warehouse'],          'group' => 'Kho'],
    ['key' => 'recipes',      'label' => 'Định mức món',        'icon' => 'fa-scale-balanced',      'href' => '/admin/kho/dinh-muc',          'roles' => ['owner', 'warehouse'],          'group' => 'Kho'],
    ['key' => 'suppliers',    'label' => 'Nhà cung cấp',        'icon' => 'fa-handshake',           'href' => '/admin/kho/nha-cung-cap',      'roles' => ['owner', 'warehouse'],          'group' => 'Kho'],
    ['key' => 'stockrequests','label' => 'Yêu cầu nhập hàng',   'icon' => 'fa-cart-flatbed',        'href' => '/admin/kho/yeu-cau-nhap',      'roles' => ['owner', 'warehouse'],          'group' => 'Kho'],
    ['key' => 'approvals',    'label' => 'Yêu cầu chờ duyệt',   'icon' => 'fa-list-check',          'href' => '/admin/kho/duyet',             'roles' => ['owner'],                       'group' => 'Kho', 'badge' => 'stock_approvals'],
    ['key' => 'myrequests',   'label' => 'Yêu cầu của tôi',     'icon' => 'fa-inbox',               'href' => '/admin/kho/yeu-cau-cua-toi',   'roles' => ['warehouse'],                   'group' => 'Kho'],   // kết quả duyệt mới: chuông thông báo ở đầu trang

    ['key' => 'staff',        'label' => 'Nhân viên',           'icon' => 'fa-id-badge',            'href' => '/admin/nhan-vien',             'roles' => ['owner'],                       'group' => 'Hệ thống'],
    ['key' => 'settings',     'label' => 'Cấu hình',            'icon' => 'fa-gear',                'href' => '/admin/cau-hinh',              'roles' => ['owner'],                       'group' => 'Hệ thống'],
    ['key' => 'theme',        'label' => 'Giao diện',           'icon' => 'fa-palette',             'href' => '/admin/giao-dien',             'roles' => ['owner'],                       'group' => 'Hệ thống'],
    ['key' => 'logs',         'label' => 'Nhật ký',             'icon' => 'fa-clock-rotate-left',   'href' => '/admin/nhat-ky',               'roles' => ['owner'],                       'group' => 'Hệ thống'],
    ['key' => 'api_keys',     'label' => 'Khoá API',            'icon' => 'fa-key',                 'href' => '/admin/khoa-api',              'roles' => ['owner'],                       'group' => 'Hệ thống'],
    ['key' => 'platform-connections', 'label' => 'Kết nối sàn', 'icon' => 'fa-plug',                'href' => '/admin/ket-noi-san',           'roles' => ['owner'],                       'group' => 'Hệ thống'],

    // Trang Giao hàng: menu riêng của người giao hàng
    ['key' => 'delivery',     'label' => 'Giao hàng',           'icon' => 'fa-motorcycle',          'href' => '/giao-hang',                   'roles' => ['shipper'],                     'group' => ''],
];
