<?php
/**
 * Hướng dẫn mua hàng: mô tả đúng quy trình đặt món hiện tại của website (tài khoản email/Google, giỏ hàng,
 * trang thanh toán một bước, COD / VietQR / QR MoMo, theo dõi và huỷ đơn khi còn chờ xác nhận).
 * @var string $heading
 * @var array  $shop shop_info()
 * @var App\Models\DeliveryZone[] $zones
 */
use App\Core\View;

View::partial('pages/_doc_open', [
    'heading' => $heading,
    'lead'    => 'Đặt món trên web trong vài bước: chọn món, kiểm tra giỏ, điền nơi nhận, chọn cách trả tiền rồi theo dõi đơn.',
    'section' => 'guide',
    'current' => '/huong-dan/mua-hang',
]);
?>
<ol class="doc-steps">
  <li>
    <h2>Chọn món</h2>
    <p>Vào <a href="/san-pham">Thực đơn</a>, lướt theo danh mục (Mì Cay, Mì Trộn, Ăn Vặt, Ăn Kèm, Đồ Uống) hoặc gõ tên món vào ô tìm kiếm.</p>
    <ul>
      <li>Bấm <strong>+</strong> trên thẻ món để thêm nhanh. Món có lựa chọn bắt buộc như <strong>độ cay</strong> của mì cay (cấp 0 đến 7) hay <strong>cấp độ</strong> của mì trộn sẽ mở bảng để bạn chọn trước.</li>
      <li>Muốn dặn riêng cho món (không hành, ít đá...), ghi vào ô <strong>Ghi chú cho món</strong>.</li>
      <li>Mỗi món đặt tối đa 50 phần trong một đơn.</li>
    </ul>
  </li>
  <li>
    <h2>Kiểm tra giỏ hàng</h2>
    <p>Bấm biểu tượng <strong>Giỏ hàng</strong> ở đầu trang (trên điện thoại là thanh giỏ ở cuối màn hình) để xem lại món, tăng giảm số lượng hoặc xoá món. Giỏ hàng lưu trên máy chủ nên đăng nhập ở máy khác vẫn thấy.</p>
  </li>
  <li>
    <h2>Đăng nhập để thanh toán</h2>
    <p>Bấm <strong>Thanh toán</strong>. Nếu chưa đăng nhập, bạn <a href="/dang-ky">tạo tài khoản bằng email</a> hoặc đăng nhập bằng Google. Không cần xác nhận email; món đã chọn trước khi đăng nhập vẫn nằm trong giỏ.</p>
  </li>
  <li>
    <h2>Điền thông tin nhận hàng</h2>
    <ul>
      <li><strong>Giao tận nơi:</strong> chọn địa chỉ đã lưu trong <a href="/tai-khoan/dia-chi">Sổ địa chỉ</a> hoặc nhập địa chỉ mới, chọn quận và có thể lưu lại cho lần sau. Tiệm giao các quận <?= e(implode(', ', array_map(static function ($z) { return $z->name; }, $zones))) ?>.</li>
      <li><strong>Đến lấy tại tiệm:</strong> nhập tên và số điện thoại, tiệm gọi khi món sẵn sàng.</li>
      <li>Có thể ghi chú chung cho đơn, ví dụ "gọi trước khi giao".</li>
    </ul>
  </li>
  <li>
    <h2>Chọn cách thanh toán và áp mã</h2>
    <ul>
      <li><strong>Thanh toán khi nhận hàng (COD):</strong> trả tiền mặt lúc nhận món.</li>
      <li><strong>Chuyển khoản VietQR</strong> (khi tiệm bật): trang đơn hiện mã VietQR có sẵn số tiền và nội dung, đơn tự xác nhận khi tiền về.</li>
      <li><strong>Quét mã QR của tiệm (MoMo):</strong> trang đơn hiện mã QR của tiệm cùng số tiền và lời nhắn cần nhập. Chuyển xong bấm <strong>Tôi đã chuyển khoản</strong>, tiệm kiểm tra rồi xác nhận.</li>
      <li>Nhập mã giảm giá vào ô <strong>Mã giảm giá</strong> rồi bấm <strong>Áp dụng</strong>. Khuyến mãi tự động và ưu đãi hạng thành viên được trừ sẵn trong bảng tính tiền.</li>
    </ul>
    <p>Kiểm tra <strong>Tạm tính</strong>, phí giao, các khoản giảm và <strong>Tổng cộng</strong>, rồi bấm <strong>Đặt hàng</strong>. Tiệm chỉ nhận đơn trong giờ mở cửa (<?= e($shop['open']) ?> – <?= e($shop['close']) ?>).</p>
  </li>
  <li>
    <h2>Theo dõi đơn</h2>
    <p>Đặt xong, bạn được đưa tới trang đơn hàng và nhận email xác nhận. Đơn đi qua các bước <strong>Chờ xác nhận → Đã xác nhận → Đang chuẩn bị → Đang giao → Hoàn tất</strong>. Xem lại mọi đơn ở <a href="/tai-khoan/don-hang">Đơn hàng của tôi</a>.</p>
    <ul>
      <li>Đơn chuyển khoản được giữ trong thời gian chờ thanh toán ghi trên trang đơn; quá hạn mà chưa trả tiền (hoặc chưa báo đã chuyển) thì đơn tự huỷ.</li>
      <li>Đơn còn <strong>Chờ xác nhận</strong> thì bạn tự huỷ được ở trang đơn. Xem <a href="/huong-dan/huy-don">Hướng dẫn hủy đơn</a>.</li>
      <li>Đơn hoàn tất được cộng điểm thành viên để <a href="/tai-khoan/diem">đổi mã giảm giá</a>, và bạn có thể đánh giá từng món.</li>
    </ul>
  </li>
</ol>
<?php View::partial('pages/_doc_close') ?>
