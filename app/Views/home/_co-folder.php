<?php
// Bốn người lập ra tiệm. Lời giới thiệu rút gọn từ chính đoạn tự giới thiệu cũ của nhóm.
$founders = [
    ['Trần Tất Đạt', '/assets/co-folder/tatdat.jpg', 206],
    ['Thu Hoài', '/assets/co-folder/thuhoai.jpg', 0],
    ['Nguyễn Mạnh Đức', '/assets/co-folder/manhduc.jpg', 0],
    ['Việt Hằng', '/assets/co-folder/viethang.jpg', 750],
];
?>
<section class="section team" aria-labelledby="team-title">
  <div class="wrap team__in">
    <div class="team__text">
      <h2 class="h2" id="team-title">Bốn người đứng sau tiệm</h2>
      <p class="lead">Chúng tôi là bốn người cùng mê ẩm thực đường phố. Mỗi người một thế mạnh, một câu chuyện riêng, nhưng cùng muốn xây một thương hiệu đồ ăn vặt tử tế, chất lượng và đáng tin cậy.</p>
      <a class="link link-arrow" href="/page/about/about.html">Đọc câu chuyện của tiệm <?= icon('arrow-right') ?></a>
    </div>
    <ul class="team__people">
      <?php foreach ($founders as [$name, $photo]): ?>
        <li>
          <img src="<?= e($photo) ?>" alt="" width="160" height="160" loading="lazy" decoding="async">
          <span><?= e($name) ?></span>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
