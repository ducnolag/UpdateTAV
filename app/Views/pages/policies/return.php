<?php
/**
 * Chính sách đổi trả. Nội dung giữ nguyên trang tĩnh cũ (public/page/Policy/return-policy.html).
 * @var string $heading
 */
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('/css/content/policy-return.css')) ?>">

  <main class="container">

    <header class="page-header">
      <h1 class="page-title"><?= e($heading) ?></h1>
      <div class="page-divider"></div>
    </header>

    <div class="card">

      <section>
        <p class="text-muted">
          Với đặc thù sản phẩm là thực phẩm chế biến nóng và sử dụng trong ngày, <strong class="text-strong">Tiệm Ăn Vặt Ngon Nhất Thế Giới</strong> áp dụng quy trình xử lý khiếu nại trên nguyên tắc công bằng và đảm bảo vệ sinh an toàn thực phẩm.
        </p>
      </section>

      <!-- 1 -->
      <section class="step">
        <h3 class="step-title">1. Phân loại sự cố và Phương án giải quyết</h3>

        <p class="text-muted mb-4">
          Chúng tôi áp dụng hai hình thức xử lý riêng biệt tùy thuộc vào mức độ nghiêm trọng của sự cố:
        </p>

        <!-- BẢNG - responsive -->
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Hình thức xử lý</th>
                <th>Áp dụng cho các trường hợp</th>
                <th>Cơ chế thực hiện</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>
                  <strong class="text-strong">ĐỔI MÓN MỚI</strong><br>
                  <span class="text-muted">(Giao bù miễn phí)</span>
                </td>
                <td class="text-muted">
                  <strong class="text-strong">Sai/Thiếu món:</strong> Giao không đúng đơn đặt hàng.<br><br>
                  <strong class="text-strong">Lỗi vận chuyển:</strong> Đồ ăn bị đổ, vỡ, biến dạng nặng do quá trình giao hàng.<br><br>
                  <strong class="text-strong">Lỗi chế biến:</strong> Món ăn bị sống, cháy hoặc sai quy cách nghiêm trọng.
                </td>
                <td class="text-muted">
                  Tiệm sẽ giao lại ngay món mới đạt chuẩn đến địa chỉ của Quý khách và thu hồi món lỗi (nếu cần).
                </td>
              </tr>
              <tr>
                <td>
                  <strong class="text-strong">HOÀN TIỀN 100%</strong><br>
                  <span class="text-muted">(Trả hàng)</span>
                </td>
                <td class="text-muted">
                  <strong class="text-strong">Vấn đề vệ sinh:</strong> Sản phẩm có dấu hiệu hư hỏng, ôi thiu hoặc có dị vật.<br><br>
                  <strong class="text-strong">Sự cố không thể khắc phục:</strong> Khi Quý khách không đồng ý phương án đổi món hoặc Tiệm không còn nguyên liệu để làm lại.
                </td>
                <td class="text-muted">
                  Hoàn lại toàn bộ giá trị món lỗi qua chuyển khoản hoặc tiền mặt trong vòng <strong class="text-strong">24h</strong>.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- 2 -->
      <section class="step">
        <h3 class="step-title">2. Điều kiện tiếp nhận khiếu nại (Bắt buộc)</h3>

        <p class="text-muted">
          Để đảm bảo tính xác thực, yêu cầu Đổi/Trả chỉ được chấp nhận khi thỏa mãn đồng thời 03 điều kiện sau:
        </p>

        <ul class="bullet text-muted">
          <li><strong class="text-strong">Thời gian báo lỗi:</strong> Quý khách vui lòng liên hệ trong vòng <strong class="text-strong">15 phút</strong> kể từ khi nhận hàng.</li>
          <li><strong class="text-strong">Bằng chứng:</strong> Cung cấp <strong class="text-strong">Hình ảnh hoặc Video</strong> rõ nét.</li>
          <li><strong class="text-strong">Giữ hiện trạng:</strong> Sản phẩm lỗi phải được giữ lại và chưa bị sử dụng quá 20%.</li>
        </ul>
      </section>

      <!-- 3 -->
      <section class="step">
        <h3 class="step-title">3. Các trường hợp từ chối hỗ trợ</h3>

        <ul class="bullet text-muted">
          <li><strong class="text-strong">Khẩu vị chủ quan:</strong> Khiếu nại do cảm nhận cá nhân.</li>
          <li><strong class="text-strong">Lỗi bảo quản:</strong> Sản phẩm bị hư hỏng do bảo quản sai cách.</li>
          <li><strong class="text-strong">Thay đổi ý định:</strong> Yêu cầu đổi món/hủy đơn sau khi Tiệm đã chế biến hoặc bàn giao cho Shipper.</li>
        </ul>
      </section>

      <!-- 4 -->
      <section class="step">
        <h3 class="step-title">4. Quy định về Hủy đơn &amp; Giao hàng không thành công</h3>

        <p class="text-muted">
          <strong class="text-strong">Hủy đơn:</strong> Không chấp nhận hủy đơn khi món ăn đã được chế biến.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Giao không thành công:</strong> Nếu Shipper liên hệ giao hàng <strong class="text-strong">03 lần</strong> không được (hoặc khách từ chối nhận hàng không có lý do chính đáng), đơn hàng được xem là hủy.
        </p>
      </section>

      <!-- 5 -->
      <section class="step">
        <h3 class="step-title">5. Quy trình xử lý</h3>

        <ul class="bullet text-muted">
          <li><strong class="text-strong">Bước 1:</strong> Khách hàng gửi phản hồi + Hình ảnh/Video qua Fanpage/Hotline.</li>
          <li><strong class="text-strong">Bước 2:</strong> Tiệm tiếp nhận và xác minh lỗi (trong vòng 10 phút).</li>
          <li><strong class="text-strong">Bước 3:</strong> Thống nhất phương án (Đổi món hoặc Hoàn tiền) và thực hiện ngay lập tức.</li>
        </ul>
      </section>

    </div>

    <?php App\Core\View::partial('pages/_support') ?>

  </main>
