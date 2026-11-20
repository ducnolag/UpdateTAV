<?php
/** Bốn người lập tiệm: ảnh và lời của chính họ (trang Giới thiệu dùng lại). */
$founders = [];
foreach ([1, 2, 3, 4] as $n) {
    $founders[] = [theme_img("home.founders.$n.photo"), theme("home.founders.$n.name")];
}
?>
<section class="section" aria-labelledby="teamTitle">
  <div class="wrap team">
    <div class="team__people">
      <h2 class="h2" id="teamTitle"><?= e(theme('home.founders.title')) ?></h2>
      <ul class="team__list">
        <?php foreach ($founders as [$photo, $name]): ?>
          <li>
            <?php if ($photo !== ''): ?><?= img($photo, $name, ['sizes' => '(min-width: 1024px) 140px, 22vw', 'width' => 206, 'height' => 206]) ?><?php endif ?>
            <span><?= e($name) ?></span>
          </li>
        <?php endforeach ?>
      </ul>
    </div>
    <blockquote class="team__quote">
      <p><?= e(theme('home.founders.quote')) ?></p>
      <a class="link-arrow" href="/gioi-thieu"><?= e(theme('home.founders.link')) ?></a>
    </blockquote>
  </div>
</section>
