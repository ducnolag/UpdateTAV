<?php
/**
 * Phần mở đầu chung của trang chính sách và hướng dẫn: tiêu đề, đường dẫn, mục lục các trang cùng loại.
 * Dùng cặp với pages/_doc_close.
 *
 * @var string $heading
 * @var string $lead
 * @var string $section  'policy' | 'guide'
 * @var string $current  đường dẫn trang hiện tại
 */
$docLinks = [
    'Hướng dẫn' => [
        '/huong-dan/mua-hang'   => 'Hướng dẫn mua hàng',
        '/huong-dan/huy-don'    => 'Hướng dẫn hủy đơn',
        '/phuong-thuc-mua-hang' => 'Phương thức mua hàng',
    ],
    'Chính sách' => [
        '/chinh-sach/thanh-toan' => 'Thanh toán',
        '/chinh-sach/giao-hang'  => 'Giao hàng',
        '/chinh-sach/doi-tra'    => 'Đổi trả',
        '/chinh-sach/san-pham'   => 'Về sản phẩm',
        '/chinh-sach/bao-mat'    => 'Bảo mật thông tin',
    ],
];
page_meta(['title' => $heading, 'description' => $lead, 'css' => ['/css/content.css']]);
?>
<div class="page-head">
  <div class="wrap">
    <?php App\Core\View::partial('partials/breadcrumb', ['items' => [
        ['name' => $section === 'guide' ? 'Hướng dẫn' : 'Chính sách'],
        ['name' => $heading],
    ]]) ?>
    <h1 class="h1"><?= e($heading) ?></h1>
    <p class="lead"><?= e($lead) ?></p>
  </div>
</div>
<div class="wrap page-body doc-layout">
  <nav class="doc-nav" aria-label="Hướng dẫn và chính sách">
    <?php foreach ($docLinks as $group => $links): ?>
      <p class="doc-nav__group"><?= e($group) ?></p>
      <ul>
        <?php foreach ($links as $href => $label): ?>
          <li><a href="<?= e($href) ?>"<?= $href === $current ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach ?>
      </ul>
    <?php endforeach ?>
  </nav>
  <article class="prose doc-body">
