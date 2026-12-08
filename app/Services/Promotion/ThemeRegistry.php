<?php
namespace App\Services\Promotion;

/**
 * Danh mục MỌI ảnh và chữ của giao diện khách mà chủ tiệm được sửa trong Quản trị > Giao diện (giống "theme editor").
 *
 * Mỗi trường lưu thành một dòng trong bảng settings với khoá "theme.<khoá trường>" (ví dụ theme.home.order_band.title).
 * Chưa sửa thì không có dòng nào và view dùng giá trị mặc định khai báo ở đây - mặc định chép đúng nội dung
 * trang đang hiện, nên giao diện giữ nguyên cho tới khi chủ tiệm đổi.
 *
 * Mỗi trường:
 *   label    nhãn trong trang quản trị
 *   type     'image' | 'text' (một dòng) | 'textarea' (đoạn văn, lưu một dòng) | 'url'
 *   default  giá trị mặc định (ảnh: đường dẫn /assets/... hoặc /uploads/...; '' = không có)
 *   where    nơi hiện trên website (gợi ý cho chủ tiệm)
 *   max      số ký tự tối đa (chữ, đường dẫn)
 *   required true: không được để trống (để trống thì báo lỗi); false: để trống = ẩn dòng đó
 *   hint     gợi ý thêm
 *   rules    (ảnh) 'photo' | 'logo' | 'favicon' - xem IMAGE_RULES
 *   size     (ảnh) cỡ khuyên dùng
 *   minWidth (ảnh) bề rộng tối thiểu (px), ghi đè IMAGE_RULES
 *   hosts    (url) tên miền được phép
 */
final class ThemeRegistry
{
    /** Tiền tố khoá trong bảng settings (cột key VARCHAR(50): khoá trường dài tối đa 44 ký tự). */
    public const PREFIX = 'theme.';

    /**
     * Luật cho ảnh tải lên theo loại.
     * types: MIME thật được nhận; variants: có sinh bản WebP thu nhỏ (srcset) không; square: phải là ảnh vuông.
     */
    public const IMAGE_RULES = [
        'photo' => [
            'types'      => ['image/jpeg', 'image/png', 'image/webp'],
            'accept'     => 'image/jpeg,image/png,image/webp',
            'typeError'  => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
            'formats'    => 'JPG, PNG hoặc WebP',
            'min_width'  => 300,
            'max_width'  => 6000,
            'min_height' => 100,
            'max_height' => 6000,
            'variants'   => true,
        ],
        // Logo: chỉ PNG/WebP (nền trong suốt). Không nhận SVG vì SVG chứa được mã JavaScript.
        'logo' => [
            'types'      => ['image/png', 'image/webp'],
            'accept'     => 'image/png,image/webp',
            'typeError'  => 'Logo chỉ nhận ảnh PNG hoặc WebP (nên có nền trong suốt). Không nhận SVG.',
            'formats'    => 'PNG hoặc WebP',
            'min_width'  => 100,
            'max_width'  => 3000,
            'min_height' => 30,
            'max_height' => 3000,
            'variants'   => false,
        ],
        'favicon' => [
            'types'      => ['image/png', 'image/vnd.microsoft.icon'],
            'accept'     => 'image/png,image/x-icon,image/vnd.microsoft.icon,.ico',
            'typeError'  => 'Biểu tượng tab chỉ nhận ảnh PNG hoặc ICO.',
            'formats'    => 'PNG hoặc ICO',
            'min_width'  => 32,
            'max_width'  => 512,
            'min_height' => 32,
            'max_height' => 512,
            'square'     => true,
            'variants'   => false,
        ],
    ];

    /**
     * Các nhóm (thẻ) của trang Giao diện: slug trên URL => [label, icon, intro, preview (trang để xem), fields].
     */
    private const GROUPS = [
        'thuong-hieu' => [
            'label'   => 'Thương hiệu',
            'icon'    => 'fa-copyright',
            'intro'   => 'Logo, biểu tượng trên tab trình duyệt, ảnh khi chia sẻ link lên Facebook/Zalo và dòng mô tả cho Google.',
            'preview' => '/',
            'fields'  => [
                'brand.logo' => [
                    'label' => 'Logo', 'type' => 'image', 'rules' => 'logo', 'default' => '/assets/logo.svg',
                    'where' => 'Đầu trang (máy tính), chân trang, cột ảnh trang đăng nhập',
                    'size'  => 'Ngang khoảng 3:1, ví dụ 600×210 px, nền trong suốt',
                ],
                'brand.logo_small' => [
                    'label' => 'Logo nhỏ', 'type' => 'image', 'rules' => 'logo', 'default' => '/assets/logo.svg',
                    'where' => 'Menu trên điện thoại, đầu trang đăng nhập trên điện thoại',
                    'size'  => 'Ngang khoảng 3:1, ví dụ 360×125 px, nền trong suốt',
                ],
                'brand.favicon' => [
                    'label' => 'Biểu tượng tab trình duyệt (favicon)', 'type' => 'image', 'rules' => 'favicon', 'default' => '/assets/logo.svg',
                    'where' => 'Tab trình duyệt, dấu trang, lối tắt trên màn hình điện thoại',
                    'size'  => 'Ảnh vuông từ 32×32 đến 512×512 px (khuyên dùng 192×192 hoặc 512×512)',
                ],
                'brand.share_image' => [
                    'label' => 'Ảnh khi chia sẻ link', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/banners/slide/slider_1.webp',
                    'where' => 'Ảnh xem trước khi dán link website lên Facebook, Zalo, Messenger (trang không có ảnh riêng)',
                    'size'  => '1200×630 px (tỉ lệ 1,91:1)', 'minWidth' => 600,
                ],
                'brand.placeholder' => [
                    'label' => 'Ảnh thay thế khi chưa có ảnh', 'type' => 'image', 'rules' => 'photo', 'default' => '/assets/logo.svg',
                    'where' => 'Hiện thay cho món hoặc danh mục chưa có ảnh',
                    'size'  => 'Ảnh vuông, ví dụ 800×800 px', 'minWidth' => 100,
                ],
                'brand.title_tagline' => [
                    'label' => 'Khẩu hiệu trên tab trình duyệt của trang chủ', 'type' => 'text', 'max' => 70, 'required' => true,
                    'default' => 'Mì cay, mì trộn, ăn vặt giao tận nơi Hà Nội',
                    'where' => 'Tiêu đề trang chủ trên Google và tab trình duyệt: "<tên tiệm> - <khẩu hiệu>"',
                ],
                'brand.meta_description' => [
                    'label' => 'Mô tả website cho Google', 'type' => 'textarea', 'max' => 300, 'required' => true,
                    'default' => 'Mì cay 8 cấp độ, mì trộn, đồ ăn vặt và đồ uống của Tiệm Ăn Vặt Ngon Nhất Thế Giới. Đặt trên web, giao tận nơi ở Hà Nội.',
                    'where' => 'Dòng mô tả dưới tiêu đề trên Google, ở những trang không có mô tả riêng',
                    'hint'  => 'Nên dài 120-160 ký tự.',
                ],
            ],
        ],
        'trang-chu' => [
            'label'   => 'Trang chủ',
            'icon'    => 'fa-house',
            'intro'   => 'Chữ và ảnh của từng khối trên trang chủ. Ảnh trình chiếu và popup sửa ở mục Banner.',
            'preview' => '/',
            'fields'  => [
                'home.order_band.title' => [
                    'label' => 'Khối đặt món: tiêu đề lớn', 'type' => 'text', 'max' => 90, 'required' => true,
                    'default' => 'Mì cay, mì trộn và ăn vặt giao tận nơi',
                    'where' => 'Dải màu ngay dưới ảnh trình chiếu',
                ],
                'home.order_band.delivery_time' => [
                    'label' => 'Khối đặt món: thời gian giao', 'type' => 'text', 'max' => 60, 'required' => false,
                    'default' => 'Giao trong 30–45 phút',
                    'where' => 'Dòng thứ ba dưới tiêu đề (sau giờ mở cửa và khu vực giao)',
                    'hint'  => 'Để trống thì không hiện dòng này.',
                ],
                'home.order_band.cta' => [
                    'label' => 'Khối đặt món: chữ trên nút', 'type' => 'text', 'max' => 30, 'required' => true,
                    'default' => 'Xem thực đơn',
                    'where' => 'Nút dẫn tới trang thực đơn',
                ],
                'home.menu.title' => [
                    'label' => 'Tiêu đề khối danh mục', 'type' => 'text', 'max' => 50, 'required' => true,
                    'default' => 'Thực đơn',
                ],
                'home.best.title' => [
                    'label' => 'Tiêu đề khối món bán chạy', 'type' => 'text', 'max' => 50, 'required' => true,
                    'default' => 'Món bán chạy nhất',
                ],
                'home.picker.title' => [
                    'label' => 'Khối "Hôm nay ăn gì?": tiêu đề', 'type' => 'text', 'max' => 50, 'required' => true,
                    'default' => 'Hôm nay ăn gì?',
                ],
                'home.picker.text' => [
                    'label' => 'Khối "Hôm nay ăn gì?": đoạn giới thiệu', 'type' => 'textarea', 'max' => 250, 'required' => true,
                    'default' => 'Phân vân giữa mì cay với mì trộn? Bấm một cái, tiệm chọn giúp một món đang bán, thích thì thêm luôn vào giỏ.',
                ],
                'home.picker.button' => [
                    'label' => 'Khối "Hôm nay ăn gì?": chữ trên nút', 'type' => 'text', 'max' => 30, 'required' => true,
                    'default' => 'Chọn giúp tôi',
                ],
                'home.deals.title' => [
                    'label' => 'Tiêu đề khối ưu đãi', 'type' => 'text', 'max' => 50, 'required' => true,
                    'default' => 'Ưu đãi',
                ],
                'home.shop_band.photo' => [
                    'label' => 'Khối giới thiệu tiệm: ảnh nền', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/home/feature/feature2.png',
                    'where' => 'Ảnh nền rộng toàn màn hình phía sau khối giới thiệu tiệm; cũng là ảnh của tiệm gửi cho Google',
                    'size'  => 'Ảnh ngang, rộng từ 1600 px', 'minWidth' => 800,
                ],
                'home.shop_band.title' => [
                    'label' => 'Khối giới thiệu tiệm: tiêu đề', 'type' => 'text', 'max' => 80, 'required' => true,
                    'default' => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
                ],
                'home.shop_band.text' => [
                    'label' => 'Khối giới thiệu tiệm: đoạn văn', 'type' => 'textarea', 'max' => 400, 'required' => true,
                    'default' => 'Tiệm giao nhanh trong 30–45 phút, chỉ nhận đơn trong bán kính dưới 5 km để món còn nóng khi tới tay. Đồ nóng để trong túi giữ nhiệt, đồ uống tách đá riêng',
                    'hint'  => 'Khi mọi khu vực đều miễn phí giao, website tự thêm ", và hiện tiệm miễn phí giao ở cả N quận." vào cuối đoạn.',
                ],
                'home.news.title' => [
                    'label' => 'Tiêu đề khối tin tức', 'type' => 'text', 'max' => 50, 'required' => true,
                    'default' => 'Tin từ Tiệm',
                ],
            ],
        ],
        'nguoi-lap-tiem' => [
            'label'   => 'Người lập tiệm',
            'icon'    => 'fa-people-group',
            'intro'   => 'Khối "Bốn người đứng sau Tiệm" hiện ở cuối trang chủ và trên trang Giới thiệu.',
            'preview' => '/gioi-thieu',
            'fields'  => [
                'home.founders.title' => [
                    'label' => 'Tiêu đề khối', 'type' => 'text', 'max' => 80, 'required' => true,
                    'default' => 'Bốn người đứng sau Tiệm',
                ],
                'home.founders.1.photo' => [
                    'label' => 'Người thứ nhất: ảnh', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/home/co-folder/tatdat.jpg',
                    'size'  => 'Ảnh vuông, từ 400×400 px (hiện dạng tròn)', 'minWidth' => 150,
                ],
                'home.founders.1.name' => [
                    'label' => 'Người thứ nhất: tên', 'type' => 'text', 'max' => 50, 'required' => true, 'default' => 'Trần Tất Đạt',
                ],
                'home.founders.2.photo' => [
                    'label' => 'Người thứ hai: ảnh', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/home/co-folder/thuhoai.jpg',
                    'size'  => 'Ảnh vuông, từ 400×400 px (hiện dạng tròn)', 'minWidth' => 150,
                ],
                'home.founders.2.name' => [
                    'label' => 'Người thứ hai: tên', 'type' => 'text', 'max' => 50, 'required' => true, 'default' => 'Thu Hoài',
                ],
                'home.founders.3.photo' => [
                    'label' => 'Người thứ ba: ảnh', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/home/co-folder/manhduc.jpg',
                    'size'  => 'Ảnh vuông, từ 400×400 px (hiện dạng tròn)', 'minWidth' => 150,
                ],
                'home.founders.3.name' => [
                    'label' => 'Người thứ ba: tên', 'type' => 'text', 'max' => 50, 'required' => true, 'default' => 'Nguyễn Mạnh Đức',
                ],
                'home.founders.4.photo' => [
                    'label' => 'Người thứ tư: ảnh', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/home/co-folder/viethang.jpg',
                    'size'  => 'Ảnh vuông, từ 400×400 px (hiện dạng tròn)', 'minWidth' => 150,
                ],
                'home.founders.4.name' => [
                    'label' => 'Người thứ tư: tên', 'type' => 'text', 'max' => 50, 'required' => true, 'default' => 'Việt Hằng',
                ],
                'home.founders.quote' => [
                    'label' => 'Lời của những người lập tiệm', 'type' => 'textarea', 'max' => 600, 'required' => true,
                    'default' => 'Chúng tôi là bốn con người xuất phát từ niềm đam mê chung với ẩm thực đường phố. Mỗi người một thế mạnh, một câu chuyện riêng, nhưng cùng muốn xây một thương hiệu đồ ăn vặt tử tế, chất lượng và đáng tin cậy, mang đến những món khiến bạn thấy vui hơn, dù chỉ một chút.',
                ],
                'home.founders.link' => [
                    'label' => 'Chữ trên liên kết sang trang Giới thiệu', 'type' => 'text', 'max' => 50, 'required' => true,
                    'default' => 'Đọc câu chuyện của Tiệm',
                ],
            ],
        ],
        'gioi-thieu' => [
            'label'   => 'Giới thiệu',
            'icon'    => 'fa-store',
            'intro'   => 'Trang /gioi-thieu. Khối người lập tiệm sửa ở thẻ "Người lập tiệm".',
            'preview' => '/gioi-thieu',
            'fields'  => [
                'about.hero.photo' => [
                    'label' => 'Ảnh đầu trang', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/pages/ptmh/mi_tron.jpg',
                    'size'  => 'Ảnh ngang 4:3, rộng từ 1200 px', 'minWidth' => 600,
                ],
                'about.hero.photo_alt' => [
                    'label' => 'Mô tả ảnh đầu trang', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Đĩa mì trộn thập cẩm với tôm, xúc xích, trứng cút và rau củ',
                    'hint'  => 'Cho người khiếm thị và Google. Đổi ảnh thì nhớ sửa mô tả.',
                ],
                'about.hero.title' => [
                    'label' => 'Tiêu đề trang', 'type' => 'text', 'max' => 80, 'required' => true,
                    'default' => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
                ],
                'about.hero.lead' => [
                    'label' => 'Đoạn mở đầu', 'type' => 'textarea', 'max' => 300, 'required' => true,
                    'default' => 'Cái tên nghe hơi “to”, nhưng với tiệm đó là lời tự nhắc mỗi ngày: món nào trao tay khách cũng phải là một niềm vui trọn vẹn.',
                ],
                'about.meta_description' => [
                    'label' => 'Mô tả trang cho Google', 'type' => 'textarea', 'max' => 300, 'required' => true,
                    'default' => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới: bốn người bạn mê ẩm thực đường phố, bán mì cay, mì trộn và đồ ăn vặt ở Đống Đa, Hà Nội.',
                ],
                'about.place.photo' => [
                    'label' => 'Khối "Ghé tiệm": ảnh', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/home/feature/feature1.png',
                    'where' => 'Ảnh bên trong tiệm; cũng là ảnh khi chia sẻ link trang Giới thiệu',
                    'size'  => 'Ảnh ngang, rộng từ 1200 px', 'minWidth' => 600,
                ],
                'about.place.photo_alt' => [
                    'label' => 'Khối "Ghé tiệm": mô tả ảnh', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Ảnh ghép bên trong tiệm: quầy, biển hiệu, logo và khách',
                ],
                'about.place.title' => [
                    'label' => 'Khối "Ghé tiệm": tiêu đề', 'type' => 'text', 'max' => 80, 'required' => true,
                    'default' => 'Ghé tiệm ăn tại chỗ',
                ],
                'about.place.lead' => [
                    'label' => 'Khối "Ghé tiệm": đoạn văn', 'type' => 'textarea', 'max' => 300, 'required' => true,
                    'default' => 'Quầy bếp mở, biển hiệu Mì Trộn và chữ neon “Ăn vặt” trên tường. Bạn ghé ăn tại chỗ, hoặc đặt trên web để tiệm giao tận nơi.',
                ],
                'about.menu.title' => [
                    'label' => 'Tiêu đề khối danh mục', 'type' => 'text', 'max' => 50, 'required' => true,
                    'default' => 'Tiệm bán gì',
                ],
                'about.menu.blurb.micay' => [
                    'label' => 'Lời giới thiệu danh mục Mì Cay', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => '8 cấp độ cay từ cấp 0 đến cấp 7, nước dùng hầm xương, hải sản tươi.',
                    'hint'  => 'Để trống thì hiện số món của danh mục.',
                ],
                'about.menu.blurb.mitron' => [
                    'label' => 'Lời giới thiệu danh mục Mì Trộn', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Sốt trộn đủ vị mặn, ngọt, chua, cay; món khách quay lại gọi nhiều nhất.',
                    'hint'  => 'Để trống thì hiện số món của danh mục.',
                ],
                'about.menu.blurb.anvat' => [
                    'label' => 'Lời giới thiệu danh mục Ăn Vặt', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Viên chiên, xiên que, gà giòn, khoai... nóng giòn, chấm tương.',
                    'hint'  => 'Để trống thì hiện số món của danh mục.',
                ],
                'about.menu.blurb.ankem' => [
                    'label' => 'Lời giới thiệu danh mục Ăn Kèm', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Trứng, xúc xích, chả, topping thêm cho tô mì đầy đặn.',
                    'hint'  => 'Để trống thì hiện số món của danh mục.',
                ],
                'about.menu.blurb.douong' => [
                    'label' => 'Lời giới thiệu danh mục Đồ Uống', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Trà trái cây, soda, nước ngọt; đồ uống giao đi luôn tách đá riêng.',
                    'hint'  => 'Để trống thì hiện số món của danh mục.',
                ],
                'about.values.title' => [
                    'label' => 'Khối "Ba điều tiệm giữ": tiêu đề', 'type' => 'text', 'max' => 80, 'required' => true,
                    'default' => 'Ba điều tiệm giữ',
                ],
                'about.values.1.title' => [
                    'label' => 'Điều thứ nhất: tiêu đề', 'type' => 'text', 'max' => 60, 'required' => true, 'default' => 'Nguyên liệu rõ nguồn',
                ],
                'about.values.1.text' => [
                    'label' => 'Điều thứ nhất: nội dung', 'type' => 'textarea', 'max' => 250, 'required' => true,
                    'default' => 'Không dùng nguyên liệu trôi nổi. Rau phải tươi, thịt phải sạch, có nguồn gốc xuất xứ.',
                ],
                'about.values.2.title' => [
                    'label' => 'Điều thứ hai: tiêu đề', 'type' => 'text', 'max' => 60, 'required' => true, 'default' => 'Thực đơn luôn mới',
                ],
                'about.values.2.text' => [
                    'label' => 'Điều thứ hai: nội dung', 'type' => 'textarea', 'max' => 250, 'required' => true,
                    'default' => 'Tiệm thử món mới theo khẩu vị của khách để thực đơn không bị nhàm.',
                ],
                'about.values.3.title' => [
                    'label' => 'Điều thứ ba: tiêu đề', 'type' => 'text', 'max' => 60, 'required' => true, 'default' => 'Phục vụ tận tâm',
                ],
                'about.values.3.text' => [
                    'label' => 'Điều thứ ba: nội dung', 'type' => 'textarea', 'max' => 250, 'required' => true,
                    'default' => 'Khách hài lòng là thước đo của tiệm. Có gì chưa ổn, tiệm sửa ngay.',
                ],
            ],
        ],
        'trang-khac' => [
            'label'   => 'Khuyến mãi, mua hàng',
            'icon'    => 'fa-file-image',
            'intro'   => 'Ảnh đầu trang Khuyến mãi và ảnh minh hoạ trang Phương thức mua hàng.',
            'preview' => '/khuyen-mai',
            'fields'  => [
                'promotions.hero.title' => [
                    'label' => 'Trang Khuyến mãi: tiêu đề', 'type' => 'text', 'max' => 80, 'required' => true,
                    'default' => 'Khuyến mãi đang chạy',
                ],
                'promotions.hero.photo' => [
                    'label' => 'Trang Khuyến mãi: ảnh đầu trang', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/promotions/banner/Design2.png',
                    'where' => 'Đầu trang /khuyen-mai; cũng là ảnh khi chia sẻ link trang này',
                    'size'  => 'Ảnh ngang, rộng từ 1200 px', 'minWidth' => 600,
                ],
                'promotions.hero.photo_alt' => [
                    'label' => 'Trang Khuyến mãi: mô tả ảnh', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Săn deal hời, ăn thả ga',
                ],
                'buying.photo' => [
                    'label' => 'Trang Phương thức mua hàng: ảnh', 'type' => 'image', 'rules' => 'photo', 'default' => '/uploads/pages/ptmh/mi_tron.jpg',
                    'where' => 'Ảnh cạnh danh sách gian hàng GrabFood/ShopeeFood ở /phuong-thuc-mua-hang',
                    'size'  => 'Ảnh dọc hoặc vuông, rộng từ 720 px', 'minWidth' => 360,
                ],
                'buying.photo_alt' => [
                    'label' => 'Trang Phương thức mua hàng: mô tả ảnh', 'type' => 'text', 'max' => 150, 'required' => false,
                    'default' => 'Đĩa mì trộn thập cẩm của tiệm với tôm, xúc xích, trứng cút và rau củ',
                ],
            ],
        ],
        'chan-trang' => [
            'label'   => 'Chân trang',
            'icon'    => 'fa-window-minimize',
            'intro'   => 'Cuối mọi trang. Địa chỉ, số điện thoại, email và mạng xã hội sửa ở Cấu hình.',
            'preview' => '/',
            'fields'  => [
                'footer.blurb' => [
                    'label' => 'Đoạn giới thiệu dưới logo', 'type' => 'textarea', 'max' => 250, 'required' => true,
                    'default' => 'Mì cay 8 cấp độ, mì trộn, đồ ăn vặt và đồ uống. Đặt trên web, tiệm giao tận nơi hoặc bạn ghé tiệm lấy.',
                ],
            ],
        ],
        'nut-noi' => [
            'label'   => 'Nút nổi, trợ lý',
            'icon'    => 'fa-comment-dots',
            'intro'   => 'Nút Messenger và khung chat trợ lý ở góc phải màn hình.',
            'preview' => '/',
            'fields'  => [
                'widgets.messenger_url' => [
                    'label' => 'Đường dẫn Messenger của tiệm', 'type' => 'url', 'max' => 255, 'required' => false,
                    'default' => 'https://www.facebook.com/messages/t/888891197636534',
                    'hosts' => ['facebook.com', 'messenger.com', 'm.me'],
                    'hint'  => 'Bắt đầu bằng https:// và thuộc facebook.com, messenger.com hoặc m.me. Để trống thì ẩn nút Messenger.',
                ],
                'widgets.chat_title' => [
                    'label' => 'Tên khung chat', 'type' => 'text', 'max' => 50, 'required' => true, 'default' => 'Trợ lý của Tiệm',
                ],
                'widgets.chat_subtitle' => [
                    'label' => 'Dòng phụ dưới tên khung chat', 'type' => 'text', 'max' => 80, 'required' => false,
                    'default' => 'Hỏi về món, giờ mở, giao hàng',
                ],
                'widgets.chat_greeting' => [
                    'label' => 'Lời chào đầu tiên của trợ lý', 'type' => 'textarea', 'max' => 200, 'required' => true,
                    'default' => 'Chào bạn, mình là trợ lý của Tiệm. Bạn muốn hỏi gì nè?',
                ],
            ],
        ],
        'dang-nhap' => [
            'label'   => 'Trang đăng nhập',
            'icon'    => 'fa-right-to-bracket',
            'intro'   => 'Cột ảnh bên trái của trang đăng nhập, đăng ký, quên mật khẩu (màn hình máy tính).',
            'preview' => '/dang-nhap',
            'fields'  => [
                'auth.side.photo' => [
                    'label' => 'Ảnh cột trái', 'type' => 'image', 'rules' => 'photo', 'default' => '',
                    'where' => 'Chưa có ảnh riêng thì cột trái hiện 4 ảnh danh mục',
                    'size'  => 'Ảnh dọc hoặc vuông, rộng từ 800 px', 'minWidth' => 400,
                ],
                'auth.side.text' => [
                    'label' => 'Đoạn chữ dưới ảnh', 'type' => 'textarea', 'max' => 250, 'required' => true,
                    'default' => 'Có tài khoản để đặt món nhanh hơn, xem lại đơn, lưu địa chỉ và tích điểm đổi mã giảm giá.',
                ],
            ],
        ],
    ];

    /** @return array<string, array> slug nhóm => thông tin nhóm (kèm fields) */
    public static function groups(): array
    {
        return self::GROUPS;
    }

    public static function group(string $slug): ?array
    {
        return self::GROUPS[$slug] ?? null;
    }

    /** Nhóm chứa một khoá; null nếu khoá không có trong danh mục. */
    public static function groupOf(string $key): ?string
    {
        foreach (self::GROUPS as $slug => $group) {
            if (isset($group['fields'][$key])) {
                return $slug;
            }
        }
        return null;
    }

    /** @return array|null định nghĩa trường (đã điền các giá trị mặc định của định nghĩa) */
    public static function field(string $key): ?array
    {
        static $index = null;
        if ($index === null) {
            $index = [];
            foreach (self::GROUPS as $group) {
                foreach ($group['fields'] as $fieldKey => $field) {
                    $index[$fieldKey] = $field + ['where' => '', 'hint' => '', 'max' => 255, 'required' => false];
                }
            }
        }
        return $index[$key] ?? null;
    }

    public static function has(string $key): bool
    {
        return self::field($key) !== null;
    }

    public static function default(string $key): string
    {
        return (string) (self::field($key)['default'] ?? '');
    }

    /** @return array<string, string> khoá trường => giá trị mặc định */
    public static function defaults(): array
    {
        $defaults = [];
        foreach (self::GROUPS as $group) {
            foreach ($group['fields'] as $key => $field) {
                $defaults[$key] = (string) $field['default'];
            }
        }
        return $defaults;
    }

    /** Luật ảnh của một trường ảnh (đã áp bề rộng tối thiểu riêng của trường). */
    public static function imageRules(string $key): array
    {
        $field = self::field($key);
        $rules = self::IMAGE_RULES[$field['rules'] ?? 'photo'];
        if (isset($field['minWidth'])) {
            $rules['min_width'] = (int) $field['minWidth'];
        }
        return $rules;
    }
}
