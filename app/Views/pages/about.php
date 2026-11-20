<?php
/**
 * Trang Giới thiệu. Nội dung giữ nguyên trang tĩnh cũ (public/page/about/about.html), chỉ bỏ phần
 * "đánh giá khách hàng" có tên và ảnh đại diện giả ("Nguyễn Văn A", ảnh pravatar.cc).
 * Bố cục dùng lưới Bootstrap như trang cũ.
 */
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Satisfy&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('/css/content/about.css')) ?>">

    <!-- ========== WELCOME SECTION ========== -->
    <section class="welcome-intro-section py-3">
        <div class="container">
            <div class="row align-items-center">
                <!-- Nội dung -->
                <div class="col-lg-6">
                    <div class="intro-content">
                        <span class="intro-label">Welcome!</span>
                        <h1 class="intro-title">Tiệm Ăn Vặt Ngon Nhất Thế Giới</h1>
                        <p class="intro-text">Chào mừng bạn đến với Tiệm Ăn Vặt Ngon Nhất Thế Giới. Nơi mỗi món ăn đều là niềm vui trọn vẹn.</p>
                        <p class="intro-description">Với chúng tôi, cái tên này là một lời nhắc nhở, một kim chỉ nam cho mọi hoạt động vận hành. Đó là khát khao và mục tiêu mà Tiệm nỗ lực phấn đấu mỗi ngày: Biến mỗi món ăn trao tay khách hàng đều trở thành niềm vui trọn vẹn nhất.</p>
                        <a href="/lien-he" class="btn-custom">Liên Hệ Ngay</a>
                    </div>
                </div>

                <!-- Grid hình ảnh -->
                <div class="col-lg-6">
                    <div class="intro-image-stack">
                        <!-- ẢNH CHÍNH -->
                        <div class="main-image float-y">
                            <div class="main-image">
                                <img src="https://toplist.vn/images/800px/mi-tron-indomie-158-1192998.jpg"
                                alt="Mì trộn Indomie"
                                class="img-fluid">
                            </div>
                        </div>

                        <!-- ẢNH / SHAPE LỚP DƯỚI -->
                        <div class="sub-image sub-image-1 float-x">
                              <img src="https://hanoi.inhat.vn/wp-content/uploads/2022/06/cung-cap-si-do-xien-que-o-ha-noi.jpg"
                              alt="">
                        </div>

                        <div class="sub-image sub-image-2 float-x">
                              <img src="https://toigingiuvedep.vn/wp-content/uploads/2022/06/tai-anh-mi-cay.jpg"
                              alt="">
                        </div>

                    </div>
                  </div>
              </div>
        </div>
    </section>


<!-- ========== IMAGE SECTION ========== -->
  <section class="image-cta-section">
    <div class="image-overlay"></div>

    <!-- IMAGE BACKGROUND -->
    <img src="/uploads/home/feature/feature3.png" alt="" class="image-bg">

    <div class="container">
      <div class="row">
        <div class="col-12 text-center image-content">
          <h2 class="image-title">Chúng Tôi Là Ai?</h2>
          <p class="image-subtitle">
            Chúng tôi là bốn con người xuất phát từ niềm đam mê chung với ẩm thực đường phố và mong muốn mang lại những trải nghiệm tốt hơn cho mọi khách hàng. Mỗi người một thế mạnh, một câu chuyện riêng, nhưng cùng chia sẻ khát vọng xây dựng một thương hiệu đồ ăn vặt tử tế, chất lượng và đáng tin cậy. Hành trình này bắt đầu từ sự giản dị, được nuôi dưỡng bằng nỗ lực mỗi ngày, và chúng tôi tự hào khi được đồng hành cùng nhau, mang đến những món ngon nhất thế giới khiến bạn cảm thấy vui hơn – dù chỉ một chút.
          </p>
          <a href="/san-pham" class="btn-custom-light">Đặt Món Ngay</a>
        </div>
      </div>
    </div>
  </section>

   <!-- ========== CATEGORIES   ========== -->
<section class="categories py-5">
  <div class="container">
    <div class="text-center mb-4">
      <div class="section-kicker">DANH MỤC NỔI BẬT</div>
      <h2 class="section-title">Thế Giới Ăn Vặt &amp; Đồ Uống</h2>
    </div>

    <div class="row g-4">
      <!-- Card 1 -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="service-card">
          <div class="service-card_media">
            <img src="https://images.unsplash.com/photo-1562967914-608f82629710?w=900" alt="Ăn vặt" loading="lazy" />
          </div>

          <div class="service-card_body">
            <div class="service-card_icon">
              <i class="fa-solid fa-drumstick-bite"></i>
            </div>

            <h3 class="service-card_title">Ăn vặt</h3>
            <p class="service-card_desc">
              Bánh tráng, xiên que, gà giòn… nguyên liệu sạch, đậm vị và cuốn hút.
            </p>

            <a href="/san-pham/danh-muc/anvat" class="service-card_link">
              Xem thêm <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Card 2 -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="service-card">
          <div class="service-card_media">
            <img src="https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=900" alt="Mì cay" loading="lazy" />
          </div>

          <div class="service-card_body">
            <div class="service-card_icon">
              <i class="fa-solid fa-fire"></i>
            </div>

            <h3 class="service-card_title">Thử thách mì cay</h3>
            <p class="service-card_desc">
              7 cấp độ cay rõ ràng, nước dùng hầm xương, hải sản tươi – cực “đã”.
            </p>

            <a href="/san-pham/danh-muc/micay" class="service-card_link">
              Xem thêm <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Card 3 -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="service-card">
          <div class="service-card_media">
            <img src="https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?w=900" alt="Mì trộn" loading="lazy" />
          </div>

          <div class="service-card_body">
            <div class="service-card_icon">
              <i class="fa-solid fa-crown"></i>
            </div>

            <h3 class="service-card_title">Mì trộn độc quyền</h3>
            <p class="service-card_desc">
              Sốt bí truyền đủ vị mặn-ngọt-chua-cay, “best-seller” quay lại hoài.
            </p>

            <a href="/san-pham/danh-muc/mitron" class="service-card_link">
              Xem thêm <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Card 4 -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="service-card">
          <div class="service-card_media">
            <img src="https://images.unsplash.com/photo-1510626176961-4b57d4fbad03?w=900" alt="Đồ uống" loading="lazy" />
          </div>

          <div class="service-card_body">
            <div class="service-card_icon">
              <i class="fa-solid fa-mug-hot"></i>
            </div>

            <h3 class="service-card_title">Đồ uống</h3>
            <p class="service-card_desc">
              Trà trái cây, soda, cacao, sữa tươi… giải nhiệt, cân vị cùng đồ ăn vặt.
            </p>

            <a href="/san-pham/danh-muc/douong" class="service-card_link">
              Xem thêm <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>

    <!-- ========== Ba giá trị cam kết ========== -->
    <section class="values-section py-5">
        <div class="container">
            <div class="text-center mb-5">
                <span class="section-label-center">Always Quality</span>
                <h2 class="section-title-center">Ba Giá Trị Cam Kết</h2>
            </div>

            <div class="row g-4">
                <!-- Value Card 1 -->
                <div class="col-lg-4 col-md-6">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-seedling"></i>
                        </div>
                        <h4>Chất Lượng Nguyên Bản</h4>
                        <p>Tuyệt đối không sử dụng nguyên liệu trôi nổi. Rau phải tươi, thịt phải sạch, nguồn gốc xuất xứ rõ ràng.</p>
                    </div>
                </div>

                <!-- Value Card 2 -->
                <div class="col-lg-4 col-md-6">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-lightbulb"></i>
                        </div>
                        <h4>Đổi Mới Không Ngừng</h4>
                        <p>Đội ngũ R&amp;D của Tiệm luôn làm việc hết công suất để cập nhật xu hướng, giúp Menu luôn mới mẻ và hấp dẫn.</p>
                    </div>
                </div>

                <!-- Value Card 3 -->
                <div class="col-lg-4 col-md-6">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h4>Phục Vụ Tận Tâm</h4>
                        <p>Sự hài lòng của bạn là thước đo thành công của chúng tôi. Chúng tôi phục vụ bằng 100% sự tận tụy.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
