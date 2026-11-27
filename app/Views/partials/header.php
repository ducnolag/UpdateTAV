
<!-- TOPBAR -->
<section>
<div class="header-topbar">
  <div class="container">
    <div class="topbar-contact">
      <a href="tel:0343130254">
        <i class="fas fa-phone-alt"></i>
        0343130254
      </a>
      <a href="mailto:tavntg@gmail.com">
        <i class="far fa-envelope"></i>
        tavntg@gmail.com
      </a>
    </div>

    <div class="topbar-account">
      <!-- Phần hiển thị KHI ĐÃ ĐĂNG NHẬP -->
      <div class="logged-in-section<?= \App\Core\Auth::check() ? ' show' : '' ?>" id="loggedInSection">

        <?php if (\App\Core\Auth::role() === 'shipper'): ?>
          <a href="/giao-hang"><i class="fas fa-motorcycle"></i> Đơn giao</a>
        <?php endif ?>
        <?php if (in_array(\App\Core\Auth::role(), ['staff', 'owner'], true)): ?>
          <a href="/admin"><i class="fas fa-gauge"></i> Quản trị</a>
        <?php endif ?>
        <a href="/tai-khoan">
          <i class="fas fa-user"></i> Tài khoản
        </a>
        <button id="logoutBtn">
          <i class="fas fa-sign-out-alt"></i> Đăng xuất
        </button>
      </div>

      <!-- Phần hiển thị KHI CHƯA ĐĂNG NHẬP -->
      <div class="auth-dropdown<?= \App\Core\Auth::check() ? '' : ' show' ?>" id="authDropdown">
        <a href="/dang-nhap">
          <i class="fas fa-sign-in-alt"></i> Đăng nhập
        </a>
        <a href="/dang-ky">
          <i class="fas fa-user-plus"></i> Đăng ký
        </a>
      </div>
    </div>
  </div>
</div>

    <!-- MAIN HEADER -->
    <header class="header-main">
      <div class="container">
        <!-- Logo -->
        <div class="header-logo">
          <a href="/">
            <img src="/assets/logo.svg" alt="Logo" />
          </a>
        </div>

        <!-- Desktop Navigation -->
        <nav class="header-nav">
          <ul class="nav-menu">
            <li class="nav-item active">
              <a href="/" class="nav-link">Trang chủ</a>
            </li>
            <li class="nav-item">
              <a href="/page/about/about.html" class="nav-link">Giới thiệu</a>
            </li>
            <li class="nav-item has-mega">
              <a href="/san-pham" class="nav-link">
                Sản phẩm
                <i class="fas fa-chevron-down"></i>
              </a>
              <div class="mega-menu">
                <!-- Danh mục lấy từ CSDL; header có ở mọi trang nên tự gọi service thay vì bắt từng controller truyền vào -->
                <div class="mega-grid" id="megaCategory">
                  <?php foreach ((new \App\Services\CatalogService())->categories() as $megaCategory): ?>
                    <a href="<?= e($megaCategory->url()) ?>" class="mega-category-link"><?= e($megaCategory->name) ?></a>
                  <?php endforeach ?>
                </div>
              </div>
            </li>
            <li class="nav-item">
              <a href="/page/promotion/promotion.html" class="nav-link">Khuyến mãi</a>
            </li>
            <li class="nav-item">
              <a href="/page/news/news.html" class="nav-link">Tin tức</a>
            </li>
            <li class="nav-item">
              <a href="/page/ptmh/phuongthucmuahang.html" class="nav-link">Phương thức mua hàng</a>
            </li>
            <li class="nav-item">
              <a href="/page/lienhe/lienhe.html" class="nav-link">Liên hệ</a>
            </li>
          </ul>
        </nav>

        <!-- Header Actions -->
        <div class="header-actions">
          <!-- Search -->
          <form action="/san-pham" method="get" class="search-box">
            <input
              type="text"
              name="q"
              class="search-input"
              placeholder="Tìm kiếm sản phẩm..."
              maxlength="100"
              required
            />
            <button type="submit" class="search-btn">
              <i class="fas fa-search"></i>
            </button>
          </form>

          <!-- Cart -->
          <!-- Số món do PHP in sẵn (lưu trong session); JS cập nhật qua App.setCartCount() khi giỏ thay đổi -->
          <a href="/gio-hang" class="cart-btn" aria-label="Giỏ hàng">
            <p class="cart-count"><?= e((new \App\Services\CartService())->count()) ?></p>
            <i class="fas fa-shopping-cart"></i>
          </a>

          <!-- Mobile Menu Toggle -->
          <button class="mobile-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
          </button>
        </div>
      </div>
    </header>

    <!-- MOBILE SEARCH -->
    <div class="mobile-search-bar">
      <form action="/san-pham" method="get">
        <input type="text" name="q" placeholder="Tìm kiếm sản phẩm..." maxlength="100" required />
        <button type="submit"><i class="fas fa-search"></i></button>
      </form>
    </div>

    <!-- MOBILE MENU -->
    <div class="mobile-menu" id="mobileMenu">
      <div class="mobile-menu-header">
        <h3 style="color: #fff;">Menu</h3>
        <button class="mobile-close" id="mobileClose">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <ul class="mobile-nav-list">
        <li class="mobile-nav-item">
          <a href="/">Trang chủ</a>
        </li>
        <li class="mobile-nav-item">
          <a href="/page/about/about.html">Giới thiệu</a>
        </li>
        <li class="mobile-nav-item">
          <a href="/san-pham">Sản phẩm</a>
        </li>
        <li class="mobile-nav-item">
          <a href="/page/promotion/promotion.html">Khuyến mãi</a>
        </li>
        <li class="mobile-nav-item">
          <a href="/page/news/news.html">Tin tức</a>
        </li>
        <li class="mobile-nav-item">
          <a href="/page/ptmh/phuongthucmuahang.html">Phương thức mua hàng</a>
        </li>
        <li class="mobile-nav-item">
          <a href="/page/lienhe/lienhe.html">Liên hệ</a>
        </li>
      </ul>
    </div>

    <div class="mobile-overlay" id="mobileOverlay"></div>

    <form id="logoutForm" method="post" action="/dang-xuat" hidden><?= csrf_field() ?></form>

    <div class="header-modal" id="headerLogoutModal">
      <div class="header-modal-content">
        <div class="header-modal-header">
          <h2>Xác nhận đăng xuất</h2>
          <button class="header-close-btn" id="closeLogoutModal">&times;</button>
        </div>
        <div class="header-modal-body">
          <p>Bạn có chắc chắn muốn đăng xuất khỏi tài khoản không?</p>
        </div>
        <div class="header-modal-actions">
          <button class="header-modal-btn" id="cancelLogoutBtn">Hủy</button>
          <button class="header-modal-btn header-btn-primary" id="confirmLogoutBtn">Đăng xuất</button>
        </div>
      </div>
    </div>

</section>
