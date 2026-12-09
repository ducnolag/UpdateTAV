<?php
// Bài viết không tồn tại, chưa tới giờ đăng hoặc đã bị gỡ (UC-4.5, UC-4.11). Mã phản hồi 404 đặt ở NewsController.
page_meta(['title' => 'Không tìm thấy bài viết', 'css' => ['/css/content.css'], 'noindex' => true]);
?>
<section class="wrap error-page">
  <p class="error-page__code" aria-hidden="true">404</p>
  <h1 class="h1">Không tìm thấy bài viết</h1>
  <p class="lead">Bài viết không tồn tại hoặc đã bị gỡ.</p>
  <p class="error-page__links"><a class="btn btn--ghost" href="/tin-tuc">Xem tin tức</a> <a class="btn btn--ghost" href="/">Về trang chủ</a></p>
</section>
