<?php
/** Trang Phương thức mua hàng. Nội dung giữ nguyên trang tĩnh cũ (public/page/ptmh/phuongthucmuahang.html). */
use App\Core\View;
?>
<link rel="stylesheet" href="/src/css/layouts/breadcrumb.css">
<link rel="stylesheet" href="<?= e(asset('/css/content/buying.css')) ?>">

<?php View::partial('partials/breadcrumb', ['items' => [['name' => 'Phương thức mua hàng']]]) ?>

<div class="container">

<h1>Phương thức mua hàng</h1>
<p class="subtitle">Nhanh gọn – Tiện lợi – Giao tận tay</p>

<!-- ================= KHU VỰC CÁC KÊNH MUA SẮM ================= -->
<div class="section">
    <div class="section-title">
        <!-- Icon quả địa cầu -->
        <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <path d="M2 12h20M12 2a15 15 0 010 20M12 2a15 15 0 000 20"/>
        </svg>
        Các kênh mua sắm
    </div>

    <div class="methods">
        <div class="method-card">
            <h3>
                <!-- Icon cửa hàng -->
                <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                    <path d="M3 9l1-5h16l1 5"/>
                    <path d="M5 22V9h14v13"/>
                </svg>
                Mua trực tiếp
            </h3>
            <p>Trải nghiệm sản phẩm và dịch vụ tận nơi tại cửa hàng.</p>
        </div>

        <div class="method-card">
            <h3>
                <!-- Icon website -->
                <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                    <rect x="2" y="3" width="20" height="14"/>
                    <path d="M8 21h8"/>
                </svg>
                Website
            </h3>
            <p>Kênh đặt hàng trực tuyến tiện lợi và tối ưu chi phí.</p>
        </div>

        <div class="method-card">
            <h3>
                <!-- Icon giao hàng -->
                <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                    <path d="M3 3h13v13H3z"/>
                    <path d="M16 8h5l-2 5h-3z"/>
                    <circle cx="7.5" cy="18.5" r="1.5"/>
                    <circle cx="17.5" cy="18.5" r="1.5"/>
                </svg>
                Ứng dụng giao hàng
            </h3>
            <p>Đặt món nhanh chóng qua GrabFood và ShopeeFood.</p>
        </div>
    </div>
</div>

<!-- ================= KHU VỰC GIAN HÀNG ================= -->
<div class="section">
    <div class="store-wrapper">

        <!-- CỘT TRÁI: DANH SÁCH GIAN HÀNG -->
        <div>
            <div class="store">
                <h3>
                    <!-- Icon tô mì -->
                    <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path d="M4 11h16a6 6 0 01-16 0z"/>
                        <path d="M6 3v4M10 3v4M14 3v4"/>
                    </svg>
                    Gian hàng: MỲ TRỘN NGON NHẤT THẾ GIỚI
                </h3>
                <p>Mỳ trộn – Mỳ cay – Đồ uống đi kèm</p>

                <div class="brand-buttons">
                    <a class="brand-btn" target="_blank" rel="noopener" href="https://food.grab.com/vn/vi/restaurant/m%C3%AC-tr%E1%BB%99n-indomie-m%C3%AC-tr%E1%BB%99n-ngon-nh%E1%BA%A5t-th%E1%BA%BF-gi%E1%BB%9Bi-68-ng%C3%B5-trung-ti%E1%BB%81n-delivery/5-C36BT2AJAXW2LA">
                        <img src="/uploads/pages/ptmh/grabfood.jpg" alt="">
                        GrabFood
                    </a>
                    <a class="brand-btn" target="_blank" rel="noopener" href="https://shopeefood.vn/ha-noi/mi-tron-ngon-nhat-the-gioi-mi-tron-indomie-mi-cay-68-ngo-trung-tien">
                        <img src="/uploads/pages/ptmh/shopeefood.jpg" alt="">
                        ShopeeFood
                    </a>
                </div>
            </div>

            <div class="store">
                <h3>
                    <!-- Icon túi đồ ăn -->
                    <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path d="M5 3h14l-2 18H7L5 3z"/>
                        <path d="M9 8h6"/>
                    </svg>
                    Gian hàng: TIỆM ĂN VẶT NGON NHẤT THẾ GIỚI
                </h3>
                <p>Đồ chiên – Ăn vặt – Đồ uống</p>

                <div class="brand-buttons">
                    <a class="brand-btn" target="_blank" rel="noopener" href="https://food.grab.com/vn/vi/restaurant/ti%E1%BB%87m-%C4%83n-v%E1%BA%B7t-ngon-nh%E1%BA%A5t-th%E1%BA%BF-gi%E1%BB%9Bi-%C4%83n-v%E1%BA%B7t-%C4%91%E1%BB%93-u%E1%BB%91ng-68a-ng%C3%B5-trung-ti%E1%BB%81n-delivery/5-C7DFFE2UFEXYCT">
                        <img src="/uploads/pages/ptmh/grabfood.jpg" alt="">
                        GrabFood
                    </a>
                    <a class="brand-btn" target="_blank" rel="noopener" href="https://shopeefood.vn/ha-noi/tiem-an-vat-ngon-nhat-the-gioi-an-vat-do-uong-trung-tien">
                        <img src="/uploads/pages/ptmh/shopeefood.jpg" alt="">
                        ShopeeFood
                    </a>
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI: ẢNH MINH HỌA DUY NHẤT -->
        <img class="store-image"
             src="/uploads/pages/ptmh/mi_tron.jpg"
             alt="Ăn vặt và mỳ trộn">
    </div>
</div>

<!-- ================= KHU VỰC LỜI KHUYÊN ================= -->
<div class="highlight">
    <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
        <path d="M12 2l3 7 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/>
    </svg>
    <strong>Lời khuyên khi mua hàng:</strong>
    <ul>
        <li>Đặt hàng vào khung giờ trưa hoặc tối để dễ săn mã giảm giá.</li>
        <li>Ăn tại cửa hàng nếu muốn món nóng, topping nhiều và chọn vị theo ý thích.</li>
        <li>Đặt qua website để áp dụng đầy đủ các mã giảm giá độc quyền, tích điểm thành viên và miễn phí vận chuyển mà các nền tảng khác không có.</li>
    </ul>
</div>
</div>
