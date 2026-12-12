<?php
/** Bốn người lập tiệm: ảnh và lời của chính họ (trang Giới thiệu dùng lại). Bố cục giữa trang: hàng ảnh tròn, lời trích bên dưới. */
try {
    $founders = array_map(static fn ($person) => [$person['image_url'], $person['name']], (new App\Services\Promotion\FounderService())->all());
} catch (\Throwable $e) {
    error_log('Không đọc được người lập tiệm: ' . $e->getMessage());
    $founders = [];
    foreach ([1, 2, 3, 4] as $n) { $founders[] = [theme_img("home.founders.$n.photo"), theme("home.founders.$n.name")]; }
}
?>
<section class="section team-section" aria-labelledby="teamTitle">
  <div class="wrap team">
    <div class="section__head section__head--center">
      <h2 class="h2" id="teamTitle"><?= e(theme('home.founders.title')) ?></h2>
    </div>
    <ul class="team__list">
      <?php foreach ($founders as [$photo, $name]): ?>
        <li>
          <?php if ($photo !== null && $photo !== ''): ?><?= img($photo, $name, ['sizes' => '(min-width: 768px) 132px, 20vw', 'width' => 206, 'height' => 206]) ?><?php endif ?>
          <span><?= e($name) ?></span>
        </li>
      <?php endforeach ?>
    </ul>
    <blockquote class="team__quote">
      <p><?= e(theme('home.founders.quote')) ?></p>
      <a class="link-arrow" href="/gioi-thieu"><?= e(theme('home.founders.link')) ?></a>
    </blockquote>
  </div>
</section>
