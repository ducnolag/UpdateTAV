import Swiper from 'https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.mjs';

// Danh sách sản phẩm bán chạy đã được PHP in sẵn trong trang (lấy từ CSDL);
// file này chỉ còn khởi tạo slider.
document.addEventListener('htmlIncluded', function () {
  if (!document.querySelector('.swiper_product_sale .swiper-slide')) return;

  new Swiper('.swiper_product_sale', {
    slidesPerView: 4,
    spaceBetween: 20,
    speed: 600,
    loop: true,
    navigation: {
      nextEl: '.bs-button-next',
      prevEl: '.bs-button-prev',
    },
    grabCursor: true,
    breakpoints: {
      320:  { slidesPerView: 1, spaceBetween: 10 },
      640:  { slidesPerView: 2, spaceBetween: 15 },
      992:  { slidesPerView: 3, spaceBetween: 15 },
      1200: { slidesPerView: 4, spaceBetween: 20 }
    }
  });
});
