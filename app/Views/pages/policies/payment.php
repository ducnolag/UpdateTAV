<?php
/**
 * Chính sách thanh toán. Nội dung giữ nguyên trang tĩnh cũ (public/page/Policy/payment-policy.html).
 * @var string $heading
 */
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('/css/content/policy-payment.css')) ?>">

  <main class="container">

    <!-- Header  -->
    <header class="page-header">
      <h1 class="page-title"><?= e($heading) ?></h1>
      <div class="page-divider"></div>
    </header>

    <!-- Card  -->
    <div class="card">

      <section>
        <p class="text-muted">
          Để mang lại trải nghiệm mua sắm thuận tiện nhất,
          <strong class="text-strong">Tiệm Ăn Vặt Ngon Nhất Thế Giới</strong>
          hỗ trợ đa dạng các phương thức thanh toán linh hoạt và an toàn dưới đây:
        </p>
      </section>

      <!-- Mục 1  -->
      <section class="step">
        <h3 class="step-title">
          1. Thanh toán khi nhận hàng (COD)
        </h3>

        <p class="text-muted">
          <strong class="text-strong">Hình thức:</strong>
          Quý khách thanh toán bằng tiền mặt trực tiếp cho nhân viên giao hàng (Shipper) ngay tại thời điểm nhận món ăn.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Lưu ý:</strong>
          Quý khách vui lòng kiểm tra kỹ số tiền cần thanh toán trên hóa đơn hoặc xác nhận từ nhân viên Tiệm trước khi giao tiền cho Shipper.
        </p>
      </section>

      <!--Mục 2 -->
      <section class="step">
        <h3 class="step-title">
          2. Chuyển khoản ngân hàng (Quét mã QR)
        </h3>

        <p class="text-muted">
          <strong class="text-strong">Hình thức:</strong>
          Khách hàng chuyển khoản trực tiếp vào tài khoản ngân hàng của Tiệm.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Tiện ích:</strong>
          Chúng tôi khuyến khích sử dụng hình thức quét mã QR (VietQR) được cung cấp trên website hoặc do nhân viên gửi để đảm bảo chính xác thông tin tài khoản và số tiền, giúp đơn hàng được xác nhận nhanh chóng.
        </p>
      </section>

      <!-- Mục 3 -->
      <section class="step">
        <h3 class="step-title">
          3. Thanh toán qua Ví điện tử
        </h3>

        <p class="text-muted">
          <strong class="text-strong">Đơn vị chấp nhận:</strong>
          Tiệm hỗ trợ thanh toán qua ví điện tử <strong class="text-strong">MoMo</strong>.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Quy trình:</strong>
          Quý khách có thể chọn phương thức này tại bước thanh toán trên website hoặc quét mã thanh toán do nhân viên cung cấp.
        </p>
      </section>

    </div>

    <?php App\Core\View::partial('pages/_support') ?>

  </main>
