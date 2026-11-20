<?php page_meta(['title' => 'Không tìm thấy trang', 'css' => ['/css/content.css'], 'noindex' => true]); ?>
<section class="wrap error-page">
  <p class="error-page__code" aria-hidden="true">404</p>
  <h1 class="h1">Không tìm thấy trang này</h1>
  <p class="lead">Trang bạn tìm không tồn tại hoặc đã chuyển đi. Thử tìm món, hoặc quay lại thực đơn.</p>
  <form class="error-page__search" action="/san-pham" method="get" role="search">
    <label class="sr-only" for="notFoundSearch">Tìm món</label>
    <input class="input" id="notFoundSearch" type="search" name="q" placeholder="Tìm mì cay, gà rán, trà..." maxlength="100">
    <button class="btn" type="submit"><?= icon('search') ?> Tìm</button>
  </form>
  <p class="error-page__links"><a class="btn btn--ghost" href="/san-pham">Xem thực đơn</a> <a class="btn btn--ghost" href="/">Về trang chủ</a></p>
</section>
