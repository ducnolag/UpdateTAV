<?php
/**
 * Chính sách bảo mật thông tin.
 * @var string $heading
 * @var array  $shop shop_info()
 */
use App\Core\View;

View::partial('pages/_doc_open', [
    'heading' => $heading,
    'lead'    => 'Tiệm thu thông tin gì của bạn, dùng vào việc gì, chia sẻ cho ai và bạn có quyền gì với thông tin đó.',
    'section' => 'policy',
    'current' => '/chinh-sach/bao-mat',
]);
?>
<h2>1. Thông tin tiệm thu thập</h2>
<p>Để xử lý đơn nhanh và đúng, tiệm chỉ lấy những thông tin cần thiết:</p>
<ul>
  <li>Họ tên và email của tài khoản (hoặc thông tin cơ bản từ Google nếu bạn đăng nhập bằng Google).</li>
  <li>Tên người nhận, số điện thoại và địa chỉ giao hàng.</li>
</ul>
<p>Thông tin được thu khi bạn tạo tài khoản và đặt hàng trên website, hoặc khi đặt qua Fanpage, hotline của tiệm.</p>

<h2>2. Mục đích sử dụng</h2>
<ul>
  <li><strong>Giao nhận:</strong> dùng tên, số điện thoại và địa chỉ để xác nhận đơn, tính phí giao và giao đúng người, đúng nơi.</li>
  <li><strong>Liên lạc về đơn:</strong> báo tình trạng đơn, thời gian giao hoặc xử lý sự cố nếu có.</li>
  <li><strong>Chăm sóc khách hàng:</strong> giải quyết khiếu nại, gửi ưu đãi khi bạn đồng ý nhận.</li>
</ul>

<h2>3. Chia sẻ cho bên thứ ba</h2>
<p>Tiệm không bán, trao đổi hay chia sẻ thông tin cá nhân của bạn vì mục đích thương mại. Thông tin chỉ được chia sẻ trong hai trường hợp:</p>
<ul>
  <li><strong>Đơn vị giao hàng:</strong> tên, số điện thoại và địa chỉ được đưa cho người giao (shipper của tiệm hoặc đối tác như GrabExpress) để giao món.</li>
  <li><strong>Yêu cầu pháp lý:</strong> khi cơ quan nhà nước có thẩm quyền yêu cầu bằng văn bản theo quy định pháp luật.</li>
</ul>
<p>Thông báo "vừa có khách đặt" trên website chỉ hiện tên món và khu vực, không bao giờ hiện tên hay số điện thoại của khách.</p>

<h2>4. Thời gian lưu trữ</h2>
<p>Thông tin được lưu trên hệ thống quản lý của tiệm để phục vụ đơn hàng, lịch sử mua và điểm thành viên, cho đến khi bạn yêu cầu xoá.</p>

<h2>5. Quyền của bạn</h2>
<ul>
  <li><strong>Xem và sửa:</strong> tự cập nhật họ tên, số điện thoại ở <a href="/tai-khoan">Tài khoản</a> và địa chỉ ở <a href="/tai-khoan/dia-chi">Sổ địa chỉ</a>.</li>
  <li><strong>Yêu cầu xoá:</strong> gọi hotline<?php if ($shop['phone'] !== ''): ?> <a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a><?php endif ?> để tiệm gỡ thông tin của bạn khỏi hệ thống.</li>
</ul>
<?php View::partial('pages/_doc_close') ?>
