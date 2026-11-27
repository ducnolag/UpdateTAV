
<footer class="footer">
  <div class="footer_container">
    <div class="footer_grid">
      <!-- Cột 1: Logo + Liên hệ -->
      <div class="footer_col box1">
        <a class="footer_logo" href="/" aria-label="Trang chủ">
          <img src="/assets/logo.svg" alt="Tiệm Ăn Vặt Ngon Nhất Thế Giới">
        </a>
        <ul class="footer_contact">
          <li>
            <i class="fa-solid fa-location-dot"></i>
            <span>68 Ngõ Trung Tiền, P. Khâm Thiên, Q. Đống Đa, Hà Nội, Việt Nam</span>
          </li>
          <li>
            <i class="fa-solid fa-phone"></i>
            <a href="tel:0343130254">0343130254</a>
          </li>
          <li>
            <i class="fa-solid fa-headset"></i>
            <a href="tel:19001533">1900-1533</a>
          </li>

          <li>
            <i class="fa-solid fa-envelope"></i>
            <a href="mailto:tavnntg@gmail.com">tavnntg@gmail.com</a>
          </li>
        </ul>
      </div>


      <!-- Cột 2: Giờ mở cửa -->
      <div class="footer_col box2">
        <span class="footer_title">Giờ mở cửa</span>
        <p class="footer_text">
          Từ 10:30 a.m - 4:00 a.m tất cả các ngày trong tuần (bao gồm cả các ngày lễ, ngày Tết).
        </p>
      </div>

      <!-- Cột 3: Chính sách (desktop list / mobile dropdown) -->
      <div class="footer_col box3">
        <button class="footer_acc" type="button" aria-expanded="false" aria-controls="ft-policy">
          <span class="footer_title">Chính sách</span>
          <span class="footer_acc-ico" aria-hidden="true">+</span>
        </button>

        <div id="ft-policy" class="footer_panel">
          <ul class="footer_list">
            <li><a href="/page/Policy/payment-policy.html">Chính sách thanh toán khi đặt hàng</a></li>
            <li><a href="/page/Policy/shipping-policy.html">Chính sách giao hàng</a></li>
            <li><a href="/page/Policy/privacy-policy.html">Chính sách bảo mật thông tin</a></li>
            <li><a href="/page/Policy/product-policy.html">Chính sách về sản phẩm</a></li>
            <li><a href="/page/Policy/return-policy.html">Chính sách đổi trả</a></li>
          </ul>
        </div>
      </div>

      <!-- Cột 4: Kết nối + Hướng dẫn -->
      <div class="footer_col box4">
        <div class="hd1">
          <span class="footer_title">Kết nối với chúng tôi</span>

          <div class="footer_social">
            <a class="footer_social-btn" href="https://www.facebook.com/profile.php?id=61584098903755" aria-label="Facebook">
              <i class="fa-brands fa-facebook-f"></i>
            </a>
            <a class="footer_social-btn" href="https://www.instagram.com/tiem_an_vat_ngon_nhat_the_gioi/" aria-label="Instagram">
              <i class="fa-brands fa-instagram"></i>
            </a>
            <a class="footer_social-btn" href="https://www.tiktok.com/@tiemanvatntg?lang=en" aria-label="TikTok">
              <i class="fa-brands fa-tiktok"></i>
            </a>
          </div>

          <?php $fbPage = 'https://www.facebook.com/profile.php?id=61584098903755'; ?>
          <!-- Facebook Page Plugin (nhúng bằng iframe chính thức, không cần SDK); tải chậm để không làm nặng trang -->
          <div class="footer_fb-page">
            <iframe title="Trang Facebook của tiệm" loading="lazy" width="300" height="130" style="border:none;overflow:hidden"
                    scrolling="no" frameborder="0" allow="encrypted-media"
                    src="https://www.facebook.com/plugins/page.php?href=<?= e(rawurlencode($fbPage)) ?>&amp;tabs&amp;width=300&amp;height=130&amp;small_header=false&amp;adapt_container_width=true&amp;hide_cover=false&amp;show_facepile=true"></iframe>
          </div>
        </div>
        <div class="hd2">
            <button class="footer_acc footer_acc--mt" type="button" aria-expanded="false" aria-controls="ft-more">
              <span class="footer_title">Hướng dẫn</span>
              <span class="footer_acc-ico" aria-hidden="true">+</span>
            </button>

            <div id="ft-more" class="footer_panel">
              <ul class="footer_list">
                <li><a href="/page/lienhe/lienhe.html">Liên hệ</a></li>
                <li><a href="/page/Guide/order-guide.html">Hướng dẫn mua hàng</a></li>
                <li><a href="/page/Guide/cancel-guide.html">Hướng dẫn hủy đơn</a></li>
              </ul>
            </div>
          </div>
        </div>
    </div>

    <div class="footer_bottom">
      © 2022 <strong>Tiệm Ăn Vặt Ngon Nhất Thế Giới</strong>
    </div>
  </div>
</footer>

