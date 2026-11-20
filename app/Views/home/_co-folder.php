<?php
/** Bốn người lập tiệm: ảnh và lời của chính họ (trang Giới thiệu dùng lại). */
$founders = [
    ['tatdat.jpg', 'Trần Tất Đạt'],
    ['thuhoai.jpg', 'Thu Hoài'],
    ['manhduc.jpg', 'Nguyễn Mạnh Đức'],
    ['viethang.jpg', 'Việt Hằng'],
];
?>
<section class="section" aria-labelledby="teamTitle">
  <div class="wrap team">
    <div class="team__people">
      <h2 class="h2" id="teamTitle">Bốn người đứng sau Tiệm</h2>
      <ul class="team__list">
        <?php foreach ($founders as [$file, $name]): ?>
          <li>
            <?= img('/uploads/home/co-folder/' . $file, $name, ['sizes' => '96px', 'width' => 96, 'height' => 96]) ?>
            <span><?= e($name) ?></span>
          </li>
        <?php endforeach ?>
      </ul>
    </div>
    <blockquote class="team__quote">
      <p>Chúng tôi là bốn con người xuất phát từ niềm đam mê chung với ẩm thực đường phố. Mỗi người một thế mạnh, một câu chuyện riêng, nhưng cùng muốn xây một thương hiệu đồ ăn vặt tử tế, chất lượng và đáng tin cậy, mang đến những món khiến bạn thấy vui hơn, dù chỉ một chút.</p>
      <a class="link-arrow" href="/gioi-thieu">Đọc câu chuyện của Tiệm <?= icon('arrow-right', 'ico--sm') ?></a>
    </blockquote>
  </div>
</section>
