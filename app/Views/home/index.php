<?php use App\Core\View; ?>
<?php View::partial('home/_slide') ?>
<?php View::partial('home/_feature') ?>

<!-- SẢN PHẨM BÁN CHẠY: lấy từ CSDL -->
<section class="section_product_sale">
  <div class="container">
    <div class="row">
      <div class="col-lg-12">
        <div class="bestseller-header bs-header-container">
          <div class="bs-subtitle">BEST SELLER</div>
          <h2 class="page-title">SẢN PHẨM BÁN CHẠY NHẤT</h2>
          <div class="bs-divider">
            <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
            <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
            <i class="fa-solid fa-heart" style="font-size: 8px; color: #ddd;"></i>
          </div>
        </div>

        <div class="bs-wrapper-container">
          <div class="bs-button-prev"><i class="fa-solid fa-chevron-left"></i></div>
          <div class="bs-button-next"><i class="fa-solid fa-chevron-right"></i></div>

          <div class="swiper swiper_product_sale">
            <div class="swiper-wrapper">
              <?php foreach ($bestSellers as $p): ?>
                <?php $link = '/page/category/detail/detail.htm?id=' . (int) $p['id']; ?>
                <div class="swiper-slide bs-card">
                  <div class="bs-img-wrapper">
                    <a href="<?= e($link) ?>" style="text-decoration: none; color: inherit; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                      <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                    </a>
                  </div>
                  <div class="bs-content">
                    <h3 class="bs-name"><?= e($p['name']) ?></h3>
                    <div class="bs-price-row">
                      <span class="price-current"><?= money((int) $p['price']) ?></span>
                      <?php if ($p['price_old']): ?>
                        <span class="price-old"><?= money((int) $p['price_old']) ?></span>
                      <?php endif ?>
                    </div>
                    <a href="<?= e($link) ?>" class="btn-pill-outline">
                      <?= $p['status'] === 'sold_out' ? 'XEM CHI TIẾT' : 'MUA HÀNG' ?>
                    </a>
                  </div>
                </div>
              <?php endforeach ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php View::partial('home/_co-folder') ?>
<?php View::partial('home/_news') ?>
