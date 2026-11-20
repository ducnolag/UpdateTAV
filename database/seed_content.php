<?php
// Nạp nội dung có sẵn của website cũ vào CSDL: banner trang chủ, popup quảng cáo và các bài tin tức.
// Chạy: php database/seed_content.php
// Chạy lại không tạo trùng:
//  - banner: chỉ nạp khi CSDL chưa có banner nào cùng loại (chủ tiệm đã sửa/xoá trong trang quản trị thì giữ nguyên);
//  - bài viết: bài đã có (cùng slug) thì giữ nguyên.
// Ảnh nằm sẵn trong public/uploads (thư mục không đưa lên Git).

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

// ---------- Banner ----------
// Ba ảnh trình chiếu và đường dẫn đúng như trang chủ cũ (trang cũ lặp lại ảnh 1 và 5 để slider chạy vòng;
// việc lặp đó giờ do view tự làm khi có ít ảnh). Popup trỏ tới trang Khuyến mãi như trước.
// [loại, tiêu đề, ảnh, liên kết, thứ tự]
$banners = [
    ['slide', 'Thực đơn của Tiệm',  '/uploads/banners/slide/slider_1.webp', '/san-pham',                10],
    ['slide', 'Mì trộn',            '/uploads/banners/slide/slider_5.webp', '/san-pham/danh-muc/mitron', 20],
    ['slide', 'Thực đơn của Tiệm',  '/uploads/banners/slide/slider_3.webp', '/san-pham',                30],
    ['popup', 'Khuyến mãi',         '/uploads/banners/popup.png',           '/khuyen-mai',              10],
];

$added = ['slide' => 0, 'popup' => 0];
foreach (['slide', 'popup'] as $type) {
    $exists = (int) Database::run('SELECT COUNT(*) FROM banners WHERE type = ?', [$type])->fetchColumn();
    if ($exists > 0) {
        continue;
    }
    foreach ($banners as [$bType, $title, $image, $link, $sort]) {
        if ($bType !== $type) {
            continue;
        }
        Database::run(
            'INSERT INTO banners (type, title, image_url, link, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)',
            [$type, $title, $image, $link, $sort]
        );
        $added[$type]++;
    }
}
echo "Banner: thêm {$added['slide']} ảnh trình chiếu, {$added['popup']} popup.\n";

// ---------- Tin tức ----------
// Nội dung lấy nguyên văn từ trang tin tức cũ (public/page/news/new-detail/news-data.js), soạn lại dạng chữ thuần:
// đoạn cách nhau một dòng trống, dòng "- " là gạch đầu dòng, dòng "> " là trích dẫn (xem App\Models\Post::renderText()).
// Bài "Đối tác uy tín..." được nạp ở dạng BẢN NHÁP (chưa đăng): danh hiệu này chưa kiểm chứng được và ảnh bìa là ảnh
// của trang báo khác; chủ tiệm xác nhận rồi bật "Đăng" trong Quản trị > Tin tức.
$quote = "> Thành công của chúng tôi là nhờ sự ủng hộ nhiệt tình từ quý khách hàng. Cảm ơn vì đã luôn đồng hành!\n> — TAVNNTG";

$posts = [
    [
        'title'     => 'Mừng tiệm lên 3 tuổi',
        'category'  => 'Sự kiện',
        'date'      => '2025-11-09 00:00:00',
        'image'     => '/uploads/news/news1.png',
        'published' => 1,
        'excerpt'   => 'Thời gian thật nhanh! Mới ngày nào TIỆM ĂN VẶT NGON NHẤT THẾ GIỚI còn khởi nghiệp với bao bỡ ngỡ, vậy mà hôm nay chúng mình đã cùng nhau đi qua chặng đường 3 năm đầy nỗ lực.',
        'content'   => <<<TXT
Chào mừng sinh nhật 3 tuổi của cửa hàng chúng tôi! Nhân dịp đặc biệt này, chúng tôi xin gửi lời cảm ơn chân thành đến tất cả khách hàng đã đồng hành cùng chúng tôi trong suốt thời gian qua.

(09/11/2022 – 09/11/2025)

🌟 3 NĂM (1.095 NGÀY) CỦA SỰ NỖ LỰC VÀ TỰ HÀO

Từ một tiệm ăn vặt nhỏ xíu với đội ngũ mỏng và nguồn hàng còn hạn chế, nhìn lại hành trình đã qua, Tiệm tự hào vì đã không ngừng "lớn lên" và hoàn thiện từng ngày, với sự đồng hành của các bạn:

- Tệp khách hàng thân thiết ngày càng đông đảo: Đây là tài sản quý giá nhất của Tiệm!
- Menu liên tục được cập nhật: Món nào cũng được tuyển chọn kỹ càng, đảm bảo tươi – ngon – chuẩn vị.
- Quy trình chuẩn hóa: Đóng gói cẩn thận, giao hàng ngày càng “thần tốc” và tiện lợi hơn qua các kênh Online.

🚀 BƯỚC SANG TUỔI THỨ 4 – CAM KẾT "LỘT XÁC" MẠNH MẼ HƠN

Cột mốc 3 năm không phải là đích đến, mà là đà để Tiệm bật xa hơn nữa! Bước sang tuổi mới, chúng mình cam kết mang đến những trải nghiệm tốt hơn gấp bội:

- Nâng cấp Website: Trải nghiệm đặt món siêu mượt mà, giao diện xịn xò, dễ dàng chốt đơn.
- Đa dạng món ngon hơn: Tiếp tục săn lùng và thêm vào menu nhiều món ăn vặt “bánh cuốn” mới lạ.
- Ưu đãi độc quyền: Chăm sóc khách hàng thân thiết với vô vàn các Deal độc quyền chỉ có trên Website.

💖 LỜI CẢM ƠN TỪ TRÁI TIM

Tài sản lớn nhất sau 3 năm của Tiệm không phải là doanh số, mà là sự tin yêu của các bạn. Cảm ơn bạn đã chọn tụi mình giữa hàng ngàn lựa chọn khác. Mong rằng chặng đường sắp tới, trong mỗi bữa xế chiều hay những lúc buồn miệng, Tiệm vẫn luôn là cái tên đầu tiên bạn nhớ đến!

Love you all, 3000!

$quote
TXT,
    ],
    [
        'title'     => 'Đối tác Uy tín trên ShopeeFood & GrabFood!',
        'category'  => 'Thông báo',
        'date'      => '2025-08-25 00:00:00',
        'image'     => 'https://cdn.brvn.vn/news/1280px/2023/23498_23498-grab-shopeefood-cover_1675411435.jpg',
        'published' => 0,
        'excerpt'   => 'Chúng tôi vô cùng tự hào thông báo về cột mốc quan trọng vừa đạt được: chính thức nhận danh hiệu "Đối tác uy tín" từ các nền tảng giao hàng hàng đầu!',
        'content'   => <<<TXT
Chúng tôi vô cùng tự hào thông báo về cột mốc quan trọng vừa đạt được: chính thức nhận danh hiệu "Đối tác uy tín" từ các nền tảng giao hàng hàng đầu!

Sự ghi nhận này đến từ chính những đánh giá chân thực và sự tin yêu của quý khách hàng qua từng đơn hàng. Đây là những con số biết nói về chất lượng dịch vụ mà chúng tôi đã và đang duy trì.

✨ 4 TIÊU CHÍ VÀNG LÀM NÊN NIỀM TIN

Để đạt được sự tin tưởng vững chắc này, Tiệm luôn nỗ lực duy trì 4 tiêu chí cốt lõi, đảm bảo trải nghiệm của quý khách luôn trọn vẹn, kể cả khi đặt món online:

- Hương vị ổn định: Đảm bảo món ăn luôn ngon chuẩn vị như khi dùng tại quán.
- Đóng gói chỉn chu: Quy trình đóng gói sạch sẽ, cẩn thận, giúp giữ nhiệt và giữ nguyên chất lượng món ăn.
- Giao hàng nhanh chóng: Phối hợp chặt chẽ để tối ưu thời gian, hạn chế tối đa thời gian chờ đợi của khách hàng.
- Phục vụ tận tâm: Luôn lắng nghe mọi phản hồi và sẵn sàng hỗ trợ khách hàng bằng thái độ chuyên nghiệp nhất.

🎁 KẾ HOẠCH SẮP TỚI: MỞ RỘNG MENU HẤP DẪN HƠN NỮA

Không dừng lại ở đây, Tiệm sẽ tiếp tục mở rộng menu với nhiều món ăn vặt mới lạ và hấp dẫn hơn nữa trong thời gian tới để phục vụ nhu cầu đa dạng của quý vị.

Cảm ơn các bạn đã luôn tin tưởng, đồng hành và cho chúng tôi cơ hội được phục vụ!

Hãy tiếp tục ủng hộ tụi mình để cùng nhau chinh phục cột mốc 20k, 50k trong thời gian sắp tới nhé!

$quote
TXT,
    ],
    [
        'title'     => 'Tiệm chính thức cán mốc 10.000 gói mì Indomie được bán ra!',
        'category'  => 'Thông báo',
        'date'      => '2025-08-25 00:00:00',
        'image'     => '/uploads/news/news3.png',
        'published' => 1,
        'excerpt'   => 'WOA! Tiệm xin phép được "khoe" với cả nhà một tin vui cực kỳ "chấn động" trong tuần này: Chúng ta đã chính thức vượt mốc 10.000 gói mì Indomie được ship đi thành công!',
        'content'   => <<<TXT
WOA! Tiệm xin phép được "khoe" với cả nhà một tin vui cực kỳ "chấn động" trong tuần này: Chúng ta đã chính thức vượt mốc 10.000 gói mì Indomie được ship đi thành công!

10.000 gói mì không chỉ là một con số khổng lồ, mà nó mang ý nghĩa vô cùng to lớn đối với Tiệm:

- 🔥 10.000 chiếc bụng đói đã được lấp đầy bằng hương vị Indomie "thần thánh".
- 💛 10.000 sự tin tưởng tuyệt đối mà các bạn đã dành cho Tiệm.
- 💘 Hàng ngàn lời feedback dễ thương, là động lực để tụi mình hoàn thiện và phục vụ tốt hơn mỗi ngày.

💓 Cảm Ơn Các "Đồng Nghiện" Đã Lựa Chọn Tiệm Ăn Vặt Ngon Nhất Thế Giới!

Chúng mình xin gửi lời cảm ơn chân thành nhất đến các "đồng nghiện" Indomie đã luôn ưu ái lựa chọn Tiệm giữa vô vàn các lựa chọn khác ngoài kia. Nhờ có các bạn, chúng mình luôn giữ vững cam kết: Hàng Chuẩn – Date Mới – Ship Siêu Tốc!

✨ Nâng Cấp Trải Nghiệm Lên Tầm Cao Mới

Cột mốc 10.000 gói này chỉ là sự khởi đầu! Tiệm đang tích cực “nâng cấp" để mang đến trải nghiệm mua sắm mượt mà hơn cho các bạn:

- 🌐 Website Xịn Xò: Hệ thống đặt hàng chính thức đang được hoàn thiện, giúp các bạn đặt đơn mượt hơn (tạm biệt nỗi lo trôi tin nhắn!).
- 📋 Menu Update: Bộ sưu tập cực nhiều món ăn vặt "bánh cuốn" để đa dạng hóa "kho tàng" của Tiệm.
- 🎁 Deal Độc Quyền: Vô vàn deal hot, mã giảm giá độc quyền chỉ dành cho khách hàng đặt qua Website.

Hãy tiếp tục ủng hộ tụi mình để cùng nhau chinh phục cột mốc 20k, 50k trong thời gian sắp tới nhé!

$quote
TXT,
    ],
];

$addedPosts = 0;
foreach ($posts as $post) {
    $slug = slugify($post['title']);
    if (Database::run('SELECT 1 FROM posts WHERE slug = ?', [$slug])->fetchColumn()) {
        continue;
    }
    Database::run(
        'INSERT INTO posts (category, title, slug, thumbnail_url, excerpt, content, author_id, is_published, published_at)
         VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?)',
        [$post['category'], $post['title'], $slug, $post['image'], $post['excerpt'], $post['content'], $post['published'], $post['date']]
    );
    $addedPosts++;
    echo "  + bài viết: $slug" . ($post['published'] ? '' : ' (bản nháp)') . "\n";
}
echo "Tin tức: thêm $addedPosts bài.\n";
