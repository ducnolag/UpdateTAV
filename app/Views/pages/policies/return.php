<?php
/**
 * Chính sách đổi trả (nội dung của tiệm, trình bày lại theo giao diện chung).
 * @var string $heading
 */
use App\Core\View;

View::partial('pages/_doc_open', [
    'heading' => $heading,
    'lead'    => 'Món nấu nóng dùng trong ngày nên tiệm xử lý khiếu nại nhanh, công bằng và giữ vệ sinh an toàn thực phẩm.',
    'section' => 'policy',
    'current' => '/chinh-sach/doi-tra',
]);
?>
<h2>1. Sự cố và cách giải quyết</h2>
<table>
  <thead><tr><th scope="col">Cách xử lý</th><th scope="col">Áp dụng khi</th><th scope="col">Tiệm làm gì</th></tr></thead>
  <tbody>
    <tr>
      <td><strong>Đổi món mới</strong><br>giao bù miễn phí</td>
      <td>Sai hoặc thiếu món; món đổ, vỡ, biến dạng nặng khi giao; món sống, cháy hoặc sai quy cách nghiêm trọng.</td>
      <td>Giao ngay món mới đạt chuẩn tới địa chỉ của bạn, thu lại món lỗi nếu cần.</td>
    </tr>
    <tr>
      <td><strong>Hoàn tiền 100%</strong><br>trả hàng</td>
      <td>Món có dấu hiệu hư hỏng, ôi thiu hoặc có dị vật; bạn không đồng ý đổi món hoặc tiệm hết nguyên liệu để làm lại.</td>
      <td>Hoàn lại toàn bộ giá trị món lỗi bằng chuyển khoản hoặc tiền mặt trong vòng 24 giờ.</td>
    </tr>
  </tbody>
</table>

<h2>2. Điều kiện tiếp nhận</h2>
<p>Yêu cầu đổi, trả được nhận khi đủ cả ba điều kiện:</p>
<ol>
  <li>Báo lỗi trong vòng <strong>15 phút</strong> kể từ khi nhận hàng.</li>
  <li>Có <strong>ảnh hoặc video</strong> rõ nét.</li>
  <li>Món lỗi được giữ lại và <strong>chưa dùng quá 20%</strong>.</li>
</ol>

<h2>3. Trường hợp tiệm không hỗ trợ</h2>
<ul>
  <li>Khiếu nại do khẩu vị cá nhân.</li>
  <li>Món hỏng do bảo quản sai cách sau khi nhận.</li>
  <li>Đổi ý muốn đổi món hoặc huỷ đơn sau khi tiệm đã nấu hoặc đã giao cho shipper.</li>
</ul>

<h2>4. Huỷ đơn và giao không thành công</h2>
<ul>
  <li><strong>Huỷ đơn:</strong> bạn tự huỷ được khi đơn còn chờ xác nhận; món đã nấu thì không huỷ được. Xem <a href="/huong-dan/huy-don">Hướng dẫn hủy đơn</a>.</li>
  <li><strong>Giao không thành công:</strong> shipper gọi 3 lần không được, hoặc bạn từ chối nhận không có lý do chính đáng, đơn được xem là huỷ.</li>
</ul>

<h2>5. Các bước xử lý</h2>
<ol>
  <li>Gửi phản hồi kèm ảnh hoặc video qua Fanpage hoặc hotline.</li>
  <li>Tiệm tiếp nhận và xác minh trong khoảng 10 phút.</li>
  <li>Hai bên thống nhất đổi món hoặc hoàn tiền, tiệm làm ngay.</li>
</ol>
<?php View::partial('pages/_doc_close') ?>
