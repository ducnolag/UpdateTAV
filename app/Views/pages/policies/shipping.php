<?php
/**
 * Chính sách giao hàng. Nội dung giữ theo trang tĩnh cũ (public/page/Policy/shipping-policy.html), riêng khu vực phục vụ,
 * biểu phí và giờ hoạt động đọc từ cấu hình thật (Quản trị > Cấu hình) để không lệch với lúc đặt hàng.
 * @var string $heading
 * @var array  $shop   shop_info()
 * @var App\Models\DeliveryZone[] $zones khu vực đang nhận giao
 */
$zoneNames = array_map(function ($zone) { return $zone->name; }, $zones);
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('/css/content/policy-shipping.css')) ?>">

  <main class="container">

    <header class="page-header">
      <h1 class="page-title"><?= e($heading) ?></h1>
      <div class="page-divider"></div>
    </header>

    <div class="card">

      <section>
        <p class="text-muted">
          Với định hướng <strong class="text-strong">"Chất lượng món ăn là ưu tiên hàng đầu"</strong>, Tiệm áp dụng các tiêu chuẩn khắt khe về phạm vi và quy cách giao nhận nhằm đảm bảo 100% sản phẩm đến tay Quý khách luôn giữ được độ ngon như và đúng vị trọn vẹn nhất.
        </p>
      </section>

      <!-- 1 -->
      <section class="step">
        <h3 class="step-title">1. Cam kết chất lượng giao hàng</h3>

        <p class="text-muted">
          Để khắc phục nhược điểm của việc vận chuyển đồ ăn, chúng tôi tuân thủ tiêu chuẩn riêng:
        </p>

        <p class="text-muted">
          <strong class="text-strong">Đối với đồ uống lạnh:</strong>
          Áp dụng quy cách tách đá riêng (đá và nước để riêng biệt) cho toàn bộ đơn hàng giao đi. Điều này giúp đồ uống giữ nguyên vị ngon độc đáo và hạn chế bay nhạt vị trong quá trình di chuyển.
        </p>

        <p class="text-muted">
          <strong class="text-strong">Đối với đồ ăn nóng:</strong>
          Sản phẩm luôn được bảo quản trong túi giữ nhiệt chuyên dụng từ khi chế biến xong cho đến khi trao tay Quý khách.
        </p>
      </section>

      <!-- 2 -->
      <section class="step">
        <h3 class="step-title">2. Khu vực phục vụ trên Website</h3>

        <p class="text-muted">
          <?php if ($zoneNames): ?>
            Do đặc thù sản phẩm cần sử dụng ngay để đảm bảo chất lượng, hệ thống đặt hàng trực tuyến của Tiệm hiện chỉ mới giới hạn cho các khu vực trung tâm sau của Hà Nội (bán kính tối ưu dưới 5km):
            <strong class="text-strong"><?= e(implode(', ', $zoneNames)) ?></strong>.
          <?php else: ?>
            Hệ thống đặt hàng trực tuyến của Tiệm hiện tạm ngừng nhận giao hàng. Quý khách vui lòng liên hệ Hotline <strong class="text-strong"><?= e($shop['phone']) ?></strong> để được hỗ trợ.
          <?php endif ?>
        </p>
      </section>

      <!-- 3 -->
      <section class="step">
        <h3 class="step-title">3. Biểu phí giao hàng</h3>

        <p class="text-muted mb-4">
          Chúng tôi áp dụng mức phí vận chuyển cố định và minh bạch theo khu vực để Quý khách an tâm đặt hàng:
        </p>

        <!--  bảng phí ship: đọc từ khu vực giao hàng đang bật -->
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Khu vực</th>
                <th>Phí vận chuyển</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($zones as $zone): ?>
                <tr>
                  <td class="text-muted"><?= e($zone->name) ?></td>
                  <td class="text-muted"><?= $zone->shippingFee === 0 ? 'Miễn phí' : e(money($zone->shippingFee)) ?></td>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- 4 -->
      <section class="step">
        <h3 class="step-title">4. Hỗ trợ giao hàng các khu vực khác</h3>

        <p class="text-muted">
          Đối với Quý khách hàng ở các quận lân cận (như Ba Đình, Thanh Xuân, Cầu Giấy...) có nhu cầu thưởng thức:
        </p>

        <ul class="bullet text-muted">
          <li>Vui lòng liên hệ trực tiếp qua <strong class="text-strong">Hotline</strong> hoặc nhắn tin qua <strong class="text-strong">Fanpage</strong>.</li>
          <li>Nhân viên sẽ kiểm tra vị trí cụ thể. Nếu khoảng cách đảm bảo thời gian di chuyển an toàn cho chất lượng món ăn, chúng tôi sẽ hỗ trợ đặt dịch vụ giao hàng ngoài (Grab/Be) và thông báo phí ship thực tế tới Quý khách.</li>
        </ul>
      </section>

      <!-- 5 -->
      <section class="step">
        <h3 class="step-title">5. Thời gian giao hàng</h3>

        <p class="text-muted">
          <strong class="text-strong">Khung giờ hoạt động:</strong> <?= e($shop['open']) ?> - <?= e($shop['close']) ?><?= $shop['overnight'] ? ' (sáng hôm sau)' : '' ?> tất cả các ngày trong tuần (bao gồm cả các ngày lễ, ngày Tết).
        </p>

        <p class="text-muted">
          <strong class="text-strong">Thời gian nhận hàng dự kiến:</strong>
          Từ <strong class="text-strong">30 – 45 phút</strong> kể từ khi đơn hàng được xác nhận thành công (đã bao gồm thời gian chế biến và di chuyển).
        </p>
      </section>

      <!-- 6 -->
      <section class="step">
        <h3 class="step-title">6. Lưu ý chung</h3>

        <p class="text-muted">
          Trong trường hợp điều kiện thời tiết bất lợi (mưa bão) hoặc giờ cao điểm tắc đường, thời gian giao hàng có thể chênh lệch từ <strong class="text-strong">10 – 15 phút</strong> so với dự kiến. Tiệm sẽ chủ động liên hệ để thông báo tới Quý khách.
        </p>

        <p class="text-muted">
          Quý khách vui lòng kiểm tra kỹ tình trạng sản phẩm (món đồ nóng, bao bì tách đá) ngay khi nhận hàng. Mọi phản hồi về chất lượng sẽ được Tiệm hỗ trợ xử lý ngay lập tức.
        </p>
      </section>

    </div>

    <?php App\Core\View::partial('pages/_support') ?>

  </main>
