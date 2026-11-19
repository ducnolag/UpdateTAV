<?php
page_meta(['title' => 'Không tìm thấy trang', 'description' => 'Trang bạn tìm không có trên Tiệm Ăn Vặt Ngon Nhất Thế Giới.', 'noindex' => true]);

// Gợi ý các nhóm món; lỗi CSDL thì bỏ qua phần gợi ý
$groups = [];
try {
    $groups = array_filter((new \App\Services\CatalogService())->categories(), static function ($c) { return $c->productCount > 0; });
} catch (\Throwable $e) {
    error_log($e);
}
?>
<div class="wrap errpage">
  <p class="errpage__code" aria-hidden="true">404</p>
  <h1 class="h1">Trang này không có trong thực đơn</h1>
  <p class="lead">Đường dẫn có thể đã đổi hoặc món đã ngừng bán. Bạn tìm món khác nhé.</p>

  <form class="errpage__search" action="/san-pham" method="get" role="search">
    <label class="sr-only" for="errSearch">Tìm món</label>
    <input class="input" type="search" id="errSearch" name="q" placeholder="Tìm món" maxlength="100" required>
    <button class="btn btn--primary" type="submit">Tìm</button>
  </form>

  <?php if ($groups): ?>
    <ul class="errpage__links">
      <?php foreach ($groups as $group): ?>
        <li><a class="chip" href="<?= e($group->url()) ?>"><?= e($group->name) ?></a></li>
      <?php endforeach ?>
      <li><a class="chip" href="/">Trang chủ</a></li>
    </ul>
  <?php endif ?>
</div>
