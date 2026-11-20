<?php
/**
 * Hướng dẫn hủy đơn. Nội dung giữ nguyên trang tĩnh cũ (public/page/Guide/cancel-guide.html);
 * số Hotline đọc từ cấu hình cửa hàng (trang cũ ghi một số khác với số của tiệm).
 * @var string $heading
 * @var array  $shop shop_info()
 */
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('/css/content/guide.css')) ?>">

  <main class="container">

    <!--  Header  -->
    <header class="page-header">
      <h1 class="page-title"><?= e($heading) ?></h1>
      <div class="page-divider"></div>
    </header>

    <!-- Card  -->
    <div class="card">

      <section>
        <p class="text-muted">
          Trong trường hợp thay đổi nhu cầu sau khi đặt hàng, Tiệm rất tiếc và mong Quý khách hỗ trợ thông báo hủy càng sớm càng tốt để tránh lãng phí nguyên liệu. Quy trình cụ thể như sau:
        </p>
      </section>

      <!--  Mục 1 -->
      <section class="step">
        <h3 class="step-title">
          <span class="step-badge">01</span>
          1. Các hình thức hủy đơn hàng
        </h3>

        <p class="text-muted">
          <strong class="text-strong">Cách 1: Hủy qua cuộc gọi xác nhận (Khuyến dùng)</strong>
          Nhân viên của Tiệm sẽ gọi điện xác nhận trong vòng <strong class="text-strong">10-15 phút</strong> sau khi đơn hàng được tạo. Đây là thời điểm vàng để hủy đơn nhanh chóng nhất. Quý khách vui lòng thông báo trực tiếp cho nhân viên ngay trong cuộc gọi.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Cách 2: Chủ động liên hệ</strong>
          Nếu Quý khách là cúc gọi hoặc muốn hủy gấp trước khi nhân viên liên hệ, vui lòng sử dụng các kênh sau:
        </p>

        <ul class="step-list">
          <li>
            <strong class="text-strong">Hotline:</strong>
            <span class="text-muted"><a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a> (Ưu tiên xử lý ngay lập tức).</span>
          </li>
          <li>
            <strong class="text-strong">Fanpage:</strong>
            <span class="text-muted">Nhắn tin trực tiếp tới Fanpage chính thức của Tiệm.</span>
          </li>
          <li>
            <strong class="text-strong">Lưu ý:</strong>
            <span class="text-muted">Không khuyến khích hủy đơn qua Email do thời gian phản hồi có thể chậm trễ.</span>
          </li>
        </ul>
      </section>

      <!--  Mục 2 -->
      <section class="step">
        <h3 class="step-title">
          <span class="step-badge">02</span>
          2. Thông tin cần cung cấp
        </h3>

        <p class="text-muted">
          Để việc hủy đơn diễn ra chính xác, Quý khách vui lòng cung cấp <strong class="text-strong">Mã đơn hàng</strong> (Ví dụ: <strong class="text-strong">#10234</strong>).
        </p>

        <p class="text-muted">
          Quý khách có thể xem Mã đơn hàng tại mục <a href="/tai-khoan/don-hang"><strong class="text-strong">Tài khoản &gt; Đơn hàng của tôi</strong></a> trên Website.
        </p>
      </section>

      <!--  Mục 3 -->
      <section class="step">
        <h3 class="step-title">
          <span class="step-badge">03</span>
          3. Quy định về thời điểm hủy
        </h3>

        <p class="text-muted">
          Để đảm bảo món ăn luôn tươi ngon và nóng hổi, Tiệm hoạt động theo quy trình chế biến ngay sau khi xác nhận. Do đó:
        </p>

        <ul class="step-list">
          <li>
            <strong class="text-strong">Trước khi xác nhận:</strong>
            <span class="text-muted">Quý khách được hủy miễn phí hoàn toàn.</span>
          </li>
          <li>
            <strong class="text-strong">Sau khi đã xác nhận &amp; Chế biến:</strong>
            <span class="text-muted">
              Khi đơn hàng đã chuyển sang trạng thái “Đang chế biến” (Bếp đã lên món), Tiệm xin phép từ chối hủy đơn. Mong Quý khách thông cảm và nhận hàng giúp Tiệm.
            </span>
          </li>
        </ul>
      </section>

    </div>

    <?php App\Core\View::partial('pages/_support') ?>

  </main>
