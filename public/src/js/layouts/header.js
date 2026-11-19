document.addEventListener("htmlIncluded", function () {
  // ============================================================
  // 1. QUẢN LÝ TRẠNG THÁI ĐĂNG NHẬP (AUTH STATE)
  // ============================================================
  // Trạng thái đăng nhập do PHP quyết định và in sẵn trong header (lớp "show"); JS không tự kiểm tra nữa.

  // ============================================================
  // 2. XỬ LÝ ĐĂNG XUẤT (NEW: SỬ DỤNG MODAL POPUP)
  // ============================================================
  const logoutBtn = document.getElementById("logoutBtn");
  const logoutModal = document.getElementById("headerLogoutModal");
  const closeLogoutModal = document.getElementById("closeLogoutModal");
  const cancelLogoutBtn = document.getElementById("cancelLogoutBtn");
  const confirmLogoutBtn = document.getElementById("confirmLogoutBtn");

  // Hàm mở Modal đăng xuất
  function openLogoutPopup() {
    if (logoutModal) {
      logoutModal.classList.add("active");
    }
  }

  // Hàm đóng Modal
  function closeLogoutPopup() {
    if (logoutModal) {
      logoutModal.classList.remove("active");
    }
  }

  // Hàm thực hiện đăng xuất thật sự
  function performLogout() {
    // Gửi form POST có CSRF token tới server; server huỷ phiên rồi chuyển về trang chủ
    const form = document.getElementById("logoutForm");
    if (form) form.submit();
  }

  // Gán sự kiện click cho nút "Đăng xuất" trên menu
  if (logoutBtn) {
    logoutBtn.addEventListener("click", function(e) {
      e.preventDefault(); // Chặn hành động mặc định
      openLogoutPopup();// Mở popup xác nhận đăng xuất
    });
  }

  // Gán sự kiện cho các nút bên trong Modal
  if (closeLogoutModal) closeLogoutModal.addEventListener("click", closeLogoutPopup);// Nút X đóng
  if (cancelLogoutBtn) cancelLogoutBtn.addEventListener("click", closeLogoutPopup);// Nút Hủy
  
  if (confirmLogoutBtn) {// Nút Xác nhận
    confirmLogoutBtn.addEventListener("click", performLogout);
  }

  // Click ra ngoài vùng trắng (overlay) thì đóng modal
  if (logoutModal) {
    logoutModal.addEventListener("click", function(e) {
      if (e.target === logoutModal) {
        closeLogoutPopup();
      }
    });
  }

  // ============================================================
  // 3. HIỆU ỨNG CUỘN TRANG (SCROLL EFFECT)
  // ============================================================
  // Thêm hoặc loại bỏ class "scrolled" khi cuộn trang để hiển thị mượt hơn
  window.addEventListener("scroll", function () {
    const header = document.querySelector(".header-main");
    if (header && window.scrollY > 50) {
      header.classList.add("scrolled");
    } else if (header) {
      header.classList.remove("scrolled");
    }
  });

  // ============================================================
  // 4. MOBILE MENU
  // ============================================================
  const mobileToggle = document.getElementById("mobileToggle");
  const mobileMenu = document.getElementById("mobileMenu");
  const mobileClose = document.getElementById("mobileClose");
  const mobileOverlay = document.getElementById("mobileOverlay");
  // Hàm mở menu mobile
  function openMobileMenu() {
    if (mobileMenu) mobileMenu.classList.add("active");
    if (mobileOverlay) mobileOverlay.classList.add("active");
    document.body.style.overflow = "hidden"; // Khóa cuộn trang chính
  }
  // Hàm đóng menu mobile
  function closeMobileMenu() {
    if (mobileMenu) mobileMenu.classList.remove("active");
    if (mobileOverlay) mobileOverlay.classList.remove("active");
    document.body.style.overflow = ""; // Mở lại cuộn
  }

  if (mobileToggle) mobileToggle.addEventListener("click", openMobileMenu);// Mở menu
  if (mobileClose) mobileClose.addEventListener("click", closeMobileMenu);// Đóng menu
  if (mobileOverlay) mobileOverlay.addEventListener("click", closeMobileMenu);// Đóng khi click ra ngoài

  // Đóng menu khi nhấn phím Escape
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      closeMobileMenu();
      closeLogoutPopup(); // Tiện thể đóng luôn popup logout nếu đang mở
    }
  });

  // ============================================================
  // 5. MEGA MENU
  // ============================================================
  // Danh mục trong mega menu do PHP in sẵn từ CSDL (app/Views/partials/header.php); JS không tải nữa.

  // ============================================================
  // 6. GIỎ HÀNG (CART COUNT)
  // ============================================================
  // Giỏ hàng nằm trên server: số món trong .cart-count do PHP in sẵn trong header.
  // Khi giỏ thay đổi, trang gọi App.setCartCount(n) (public/js/app.js) với con số server trả về.
  // ============================================================
  // ============================================================
  // 7. HIGHLIGHT ACTIVE MENU
  // ============================================================
  // Hàm highlight menu hiện tại dựa trên URL
  function highlightActiveMenu() {
    const currentPath = window.location.pathname;// Lấy đường dẫn hiện tại
    // Chỉ lấy mục của menu chính: trang sản phẩm cũng có .nav-item riêng (thanh danh mục trên điện thoại)
    const navItems = document.querySelectorAll('.nav-menu .nav-item');
    
    // Xóa active từ tất cả items
    navItems.forEach(el => el.classList.remove('active'));
    
    // Không highlight menu nếu đang ở trang cart
    if (currentPath.startsWith('/gio-hang')) {
      return;
    }
    // Duyệt qua từng mục để kiểm tra và gán class active
    navItems.forEach(item => {
      const link = item.querySelector('.nav-link');// Lấy thẻ a bên trong nav-item
      if (link) {// Kiểm tra tồn tại
        const href = link.getAttribute('href');// Lấy href của thẻ a
        let isActive = false; //tạo hàm kiểm tra
        
        // Chuẩn hóa đường dẫn
        const normalizedPath = currentPath.toLowerCase();
        const normalizedHref = href.toLowerCase();
        
        // Trang chủ
        if ((normalizedPath === '/' || normalizedPath.endsWith('index.htm') || normalizedPath === '') && 
            (normalizedHref === '/index.htm' || normalizedHref === '/')) {
          isActive = true;
        }
        // Trang sản phẩm (danh sách, danh mục và chi tiết) và trang thanh toán cũ
        else if ((normalizedPath.startsWith('/san-pham') || normalizedPath.includes('/page/checkout/')) &&
                 normalizedHref.startsWith('/san-pham')) {
          isActive = true;
        }
        // Trang khuyến mãi
        else if (normalizedPath.includes('/page/promotion/') && 
                 normalizedHref.includes('/page/promotion/')) {
          isActive = true;
        }
        // Trang giới thiệu
        else if (normalizedPath.includes('/page/about/') && 
                 normalizedHref.includes('/page/about/')) {
          isActive = true;
        }
        // Trang tin tức
        else if (normalizedPath.includes('/page/news/') && 
                 normalizedHref.includes('/page/news/')) {
          isActive = true;
        }
        // Trang phương thức mua hàng
        else if (normalizedPath.includes('/page/ptmh/') && 
                 normalizedHref.includes('/page/ptmh/')) {
          isActive = true;
        }
        // Trang liên hệ
        else if (normalizedPath.includes('/page/lienhe/') && 
                 normalizedHref.includes('/page/lienhe/')) {
          isActive = true;
        }
        
        if (isActive) {
          item.classList.add('active');// Gán class active
        }
      }
    });
  }
  
  // Chạy khi load trang
  highlightActiveMenu();
  
  // Chạy lại khi có thay đổi URL (dùng cho SPA hoặc khi navigate)
  window.addEventListener('hashchange', highlightActiveMenu);
  window.addEventListener('popstate', highlightActiveMenu);
});

// Ô tìm kiếm ở header là form GET /san-pham?q=... thông thường, không cần JS xử lý.