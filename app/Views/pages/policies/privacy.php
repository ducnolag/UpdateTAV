<?php
/**
 * Chính sách bảo mật. Nội dung giữ nguyên trang tĩnh cũ (public/page/Policy/privacy-policy.html);
 * số Hotline đọc từ cấu hình cửa hàng (trang cũ ghi một số khác với số của tiệm).
 * @var string $heading
 * @var array  $shop shop_info()
 */
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('/css/content/policy-product-privacy.css')) ?>">

  <main class="container">

    <!-- Header -->
    <header class="page-header">
      <h1 class="page-title"><?= e($heading) ?></h1>
      <div class="page-divider"></div>
    </header>

    <!-- Card  -->
    <div class="card">

      <section>
        <p class="text-muted">
          Tại <strong class="text-strong">Tiệm Ăn Vặt Ngon Nhất Thế Giới</strong>, chúng tôi hiểu rằng Quý khách quan tâm đến việc thông tin cá nhân của mình được sử dụng và chia sẻ như thế nào. Tiệm cam kết tôn trọng và bảo vệ quyền riêng tư của Quý khách theo các quy định dưới đây.
        </p>
      </section>

      <!-- 1 -->
      <section class="step">
        <h3 class="step-title">1. Phạm vi thu thập thông tin</h3>

        <p class="text-muted">
          Để xử lý đơn hàng nhanh chóng và chính xác, chúng tôi thu thập các thông tin cơ bản và cần thiết nhất từ Quý khách, bao gồm:
        </p>

        <ul class="bullet text-muted">
          <li><strong class="text-strong">Họ và tên người nhận.</strong></li>
          <li><strong class="text-strong">Số điện thoại liên hệ.</strong></li>
          <li><strong class="text-strong">Địa chỉ giao hàng chi tiết.</strong></li>
        </ul>

        <p class="text-muted">
          Mọi thông tin trên đều được thu thập khi Quý khách thực hiện đặt hàng trực tiếp qua Website, Fanpage hoặc Hotline của Tiệm.
        </p>
      </section>

      <!-- 2 -->
      <section class="step">
        <h3 class="step-title">2. Mục đích sử dụng thông tin</h3>

        <p class="text-muted">
          Thông tin cá nhân của Quý khách chỉ được sử dụng cho các mục đích phục vụ trực tiếp cho đơn hàng và trải nghiệm dịch vụ:
        </p>

        <p class="text-muted">
          <strong class="text-strong">Xử lý giao nhận:</strong>
          Sử dụng tên, số điện thoại và địa chỉ để xác nhận đơn hàng, tính phí vận chuyển và giao món ăn đến đúng người, đúng nơi.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Duy trì liên lạc:</strong>
          Thông báo tới Quý khách về tình trạng đơn hàng, xác nhận thời gian giao hoặc xử lý các vấn đề phát sinh (nếu có).
        </p>

        <p class="text-muted">
          <strong class="text-strong">Chăm sóc khách hàng:</strong>
          Giải quyết khiếu nại hoặc gửi các thông tin ưu đãi đặc biệt (thực hiện khi được Quý khách đồng ý).
        </p>
      </section>

      <!-- 3 -->
      <section class="step">
        <h3 class="step-title">3. Chia sẻ thông tin với bên thứ ba</h3>

        <p class="text-muted">
          Tiệm cam kết <strong class="text-strong">không</strong> bán, trao đổi hoặc chia sẻ thông tin cá nhân của Quý khách cho bất kỳ bên thứ ba nào vì mục đích thương mại. Thông tin chỉ được chia sẻ trong 02 trường hợp duy nhất:
        </p>

        <p class="text-muted">
          <strong class="text-strong">Đối tác vận chuyển:</strong>
          Cung cấp Tên, Số điện thoại và Địa chỉ cho đội ngũ giao hàng (Shipper nội bộ hoặc đối tác GrabExpress) để hoàn tất việc giao nhận.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Yêu cầu pháp lý:</strong>
          Cung cấp thông tin khi có yêu cầu bằng văn bản từ cơ quan nhà nước có thẩm quyền theo quy định của pháp luật.
        </p>
      </section>

      <!-- 4 -->
      <section class="step">
        <h3 class="step-title">4. Thời gian lưu trữ</h3>

        <p class="text-muted">
          Thông tin cá nhân của Quý khách sẽ được lưu trữ trên hệ thống quản lý nội bộ của Tiệm cho đến khi hoàn tất đơn hàng hoặc khi Quý khách có yêu cầu hủy bỏ thông tin.
        </p>
      </section>

      <!-- 5 -->
      <section class="step">
        <h3 class="step-title">5. Quyền lợi của khách hàng</h3>

        <p class="text-muted">
          Quý khách có toàn quyền đối với thông tin cá nhân của mình:
        </p>

        <p class="text-muted">
          <strong class="text-strong">Yêu cầu kiểm tra, chỉnh sửa:</strong>
          Quý khách có thể yêu cầu nhân viên cập nhật lại số điện thoại hoặc địa chỉ mới bất cứ lúc nào.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Yêu cầu xóa bỏ:</strong>
          Quý khách có quyền yêu cầu Tiệm gỡ bỏ thông tin cá nhân khỏi hệ thống lưu trữ bằng cách liên hệ qua Hotline.
        </p>
      </section>

      <!-- 6 -->
      <section class="step">
        <h3 class="step-title">6. Thông tin liên hệ</h3>

        <p class="text-muted">
          Nếu Quý khách có bất kỳ thắc mắc hoặc góp ý nào liên quan đến Chính sách bảo mật, vui lòng liên hệ với chúng tôi:
        </p>

        <p class="text-muted">
          <strong class="text-strong">Hotline:</strong> <a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a>
        </p>

        <p class="text-muted">
          <strong class="text-strong">Fanpage:</strong> Tiệm Ăn Vặt Ngon Nhất Thế Giới
        </p>
      </section>

    </div>

    <?php App\Core\View::partial('pages/_support') ?>

  </main>
