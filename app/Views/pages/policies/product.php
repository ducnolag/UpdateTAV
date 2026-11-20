<?php
/**
 * Chính sách về sản phẩm (nội dung của tiệm, trình bày lại theo giao diện chung).
 * @var string $heading
 */
use App\Core\View;

View::partial('pages/_doc_open', [
    'heading' => $heading,
    'lead'    => 'Cách tiệm chọn nguyên liệu, nấu, đóng gói và xử lý khi món vừa hết.',
    'section' => 'policy',
    'current' => '/chinh-sach/san-pham',
]);
?>
<h2>1. Vệ sinh và an toàn thực phẩm</h2>
<ul>
  <li><strong>Tuân thủ quy định:</strong> tiệm hoạt động dưới sự giám sát của chính quyền địa phương và đã thực hiện cam kết đảm bảo an toàn thực phẩm đối với cơ sở kinh doanh theo quy định.</li>
  <li><strong>Nguyên liệu rõ nguồn gốc:</strong> thịt, mì, rau củ, gia vị nhập từ nhà cung cấp, siêu thị có hoá đơn và chứng từ xuất xứ. Tiệm không dùng thực phẩm trôi nổi.</li>
  <li><strong>Chế biến:</strong> theo nguyên tắc một chiều; dụng cụ được vệ sinh, tiệt trùng định kỳ; nhân viên giữ vệ sinh cá nhân khi nấu và đóng gói.</li>
  <li><strong>Đóng gói:</strong> hộp, túi chuyên dụng giữ món nóng hoặc lạnh đúng nhiệt độ khi tới tay bạn.</li>
</ul>

<h2>2. Thông tin món</h2>
<ul>
  <li><strong>Hình ảnh:</strong> ảnh món trên website và Fanpage là ảnh tiệm chụp; cách bày thực tế có thể khác đôi chút.</li>
  <li><strong>Giá và thành phần:</strong> mỗi món niêm yết giá và thành phần chính trên trang món.</li>
  <li><strong>Tuỳ chỉnh khẩu vị:</strong> độ cay (cấp 0 đến 7 với mì cay), cấp độ mì trộn và ghi chú thêm, bớt được chọn ngay khi thêm vào giỏ.</li>
</ul>

<h2>3. Khi món vừa hết</h2>
<p>Website cập nhật món tạm hết ngay khi tiệm đánh dấu. Nếu nguyên liệu hết đột xuất ngay sau khi bạn đặt:</p>
<ul>
  <li>Nhân viên gọi lại cho bạn trong khoảng 5–10 phút từ khi nhận đơn.</li>
  <li>Bạn chọn đổi sang món khác cùng giá trị, hoặc được hoàn tiền món đã hết nếu đã thanh toán trước.</li>
  <li>Tiệm gửi tặng mã giảm giá cho lần đặt sau thay lời xin lỗi.</li>
</ul>
<?php View::partial('pages/_doc_close') ?>
