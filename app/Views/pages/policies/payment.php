<?php
/**
 * Chính sách thanh toán: mô tả đúng các phương thức website đang dùng (COD, VietQR khi tiệm cấu hình tài khoản,
 * mã QR MoMo của tiệm với nút "Tôi đã chuyển khoản"), thời gian chờ thanh toán và hoàn tiền khi huỷ.
 * @var string $heading
 * @var array  $shop shop_info()
 */
use App\Core\View;

$payment = new App\Services\Order\PaymentService();
$methods = $payment->availableMethods();
$expire  = App\Services\System\Settings::int('payment_expire_minutes');

View::partial('pages/_doc_open', [
    'heading' => $heading,
    'lead'    => 'Các cách trả tiền khi đặt món trên web, và tiệm xác nhận tiền như thế nào.',
    'section' => 'policy',
    'current' => '/chinh-sach/thanh-toan',
]);
?>
<p>Chọn cách thanh toán ở bước <strong>Thanh toán</strong> trước khi bấm <strong>Đặt hàng</strong>. Giá, phí giao và các khoản giảm do hệ thống tính lại khi đặt, nên số tiền trên trang đơn hàng là số tiền chính xác cần trả.</p>

<h2>1. Thanh toán khi nhận hàng (COD)</h2>
<p>Bạn trả tiền mặt cho tiệm lúc nhận món (giao tận nơi) hoặc lúc lấy món tại tiệm. Vui lòng đối chiếu số tiền với <strong>Tổng cộng</strong> trên trang đơn hàng.</p>

<?php if (isset($methods['bank_qr'])): ?>
<h2>2. Chuyển khoản ngân hàng (VietQR)</h2>
<ul>
  <li>Đặt xong, trang đơn hàng hiện mã VietQR đã có sẵn số tài khoản, số tiền và nội dung chuyển khoản là mã đơn.</li>
  <li>Mở app ngân hàng, quét mã và chuyển <strong>đúng số tiền, đúng nội dung</strong>.</li>
  <li>Hệ thống nhận báo có từ ngân hàng và tự xác nhận đơn, trang đơn chuyển sang <strong>Đã nhận thanh toán</strong> mà không cần tải lại.</li>
</ul>
<?php endif ?>

<?php if (isset($methods['momo_qr'])): ?>
<h2><?= isset($methods['bank_qr']) ? '3' : '2' ?>. Quét mã QR của tiệm (MoMo)</h2>
<ul>
  <li>Đặt xong, trang đơn hàng hiện mã QR nhận tiền của tiệm, kèm số tiền và lời nhắn cần ghi (mã đơn).</li>
  <li>Mở ví MoMo hoặc app ngân hàng, quét mã, nhập đúng số tiền và ghi mã đơn vào lời nhắn.</li>
  <li>Chuyển xong, bấm <strong>Tôi đã chuyển khoản</strong>. Nhân viên kiểm tra tiền về rồi xác nhận đơn; trang đơn tự cập nhật.</li>
</ul>
<?php endif ?>

<?php if (isset($methods['bank_qr']) || isset($methods['momo_qr'])): ?>
<h2>Thời gian chờ chuyển khoản</h2>
<p>Đơn chuyển khoản được giữ trong <?= e($expire > 0 ? $expire . ' phút' : 'thời gian ghi trên trang đơn') ?>. Hết thời gian mà tiệm chưa nhận được tiền (hoặc bạn chưa bấm "Tôi đã chuyển khoản" với mã QR của tiệm), đơn tự huỷ. Nếu bạn đã chuyển nhưng đơn bị huỷ, gọi tiệm kèm mã đơn để được hỗ trợ.</p>
<?php endif ?>

<h2>Mã giảm giá và ưu đãi</h2>
<p>Mã giảm giá nhập ở ô <strong>Mã giảm giá</strong> trên trang thanh toán. Khuyến mãi tự động và ưu đãi theo hạng thành viên được trừ sẵn. Mỗi khoản giảm hiện thành một dòng riêng trong bảng tính tiền.</p>

<h2>Hoàn tiền</h2>
<p>Đơn đã thanh toán mà bị huỷ (bạn tự huỷ khi đơn còn chờ xác nhận, hoặc tiệm huỷ), tiệm sẽ liên hệ theo số điện thoại trên đơn để hoàn lại tiền. Các trường hợp đổi món, hoàn tiền vì món lỗi xem ở <a href="/chinh-sach/doi-tra">Chính sách đổi trả</a>.</p>
<?php View::partial('pages/_doc_close') ?>
