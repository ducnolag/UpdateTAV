# Kế hoạch sắp xếp lại `app/` và chia việc team 5 người

> **Trạng thái:** Đề xuất phân công để nhóm duyệt trước khi tách nhánh.  
> **Phạm vi đối chiếu:** **67 use case thuộc QT-1 → QT-7**. Tài liệu nghiệp vụ đã chốt theo **D-90**, ở mốc sau D-89; không đồng nghĩa prototype đã đạt đặc tả hay các câu hỏi mở đã có đáp án. Nguồn nghiệm thu: [đặc tả đã chốt](../../md/luong-nghiep-vu.md) và [sổ quyết định](../decision/quyet-dinh.md).

---

## 1. Mục tiêu

- Giữ MVC và cách gom `app/` đã có trong cây làm việc; không di chuyển lại chỉ để chia việc. `Models/` và `Views/` giữ cấu trúc hiện tại.
- Mỗi UC có một đầu mối triển khai; mỗi nghiệp vụ dùng chung có một nơi chịu trách nhiệm. Người 5 điều phối file chung, duyệt tích hợp và nghiệm thu luồng chéo.

---

## 2. Cấu trúc `app/` dùng làm mốc đối chiếu

### 2.1. `app/Controllers/`
- **`Controllers/Web/`** (17 controller khách/public/webhook hiện có):
  - `AccountController`, `AddressController`, `AssistantController`, `AuthController`, `CartController`, `CheckoutController`, `ContactController`, `HomeController`, `LoyaltyController`, `NewsController`, `OrderController`, `PageController`, `ProductController`, `RecentOrdersController`, `ReviewController`, `SeoController`, `WebhookController`.
- **`Controllers/Admin/`** (24 file hiện có).

### 2.2. `app/Services/` và `app/Repositories/`

| Thư mục con | Quy trình | `Services/<Nhóm>/` | `Repositories/<Nhóm>/` |
| :--- | :--- | :--- | :--- |
| **`Account/`** | **QT-1** Tài khoản & truy cập | `AuthService`, `GoogleOAuthService`, `AddressService` | `UserRepository`, `AuthTokenRepository`, `AddressRepository` |
| **`Order/`** | **QT-2** Bán hàng online | `CartService`, `CheckoutService`, `OrderService`, `PaymentService`, `VietQrService`, `SepayWebhook`, `BankWebhookProvider`, `RecentOrdersService`, `AssistantService`, `AdminOrderService` | `CartRepository`, `OrderRepository`, `PaymentRepository`, `AdminOrderRepository` |
| **`Pos/`** | **QT-3** Bán tại quầy & kênh sàn | `AdminPosService`, `AdminSummaryService` | `AdminPosRepository`, `AdminSummaryRepository` |
| **`Support/`** | **QT-4** Sau bán & CSKH | `ReviewService`, `ContactService`, `PostService`, `AdminPostService`, `LoyaltyService` | `ReviewRepository`, `ContactRepository`, `PostRepository`, `PostCommentRepository`, `LoyaltyRepository` |
| **`Catalog/`** | **QT-5** Kho & sản phẩm | `CatalogService`, `InventoryService`, `AdminProductService`, `AdminCategoryService`, `AdminPriceService` | `ProductRepository`, `CategoryRepository`, `MenuRepository`, `InventoryRepository`, `AdminProductRepository`, `AdminCategoryRepository` |
| **`Promotion/`** | **QT-6** Khuyến mãi & nội dung | `OfferService`, `PricingService`, `AdminPromotionService`, `AdminCouponService`, `AdminTierService`, `BannerService`, `ThemeService`, `ThemeRegistry` | `OfferRepository`, `PricingRepository`, `AdminPromotionRepository`, `AdminCouponRepository`, `AdminTierRepository`, `BannerRepository`, `ThemeRepository` |
| **`System/`** | **QT-7** Quản trị hệ thống | `AdminStaffService`, `AdminCustomerService`, `AdminSettingsService`, `Settings`, `AdminStatsService`, `ActivityLog`, `AdminDashboardService`, `DatabaseBackupService` | `AdminUserRepository`, `AdminShopRepository`, `AdminStatsRepository`, `ActivityLogRepository`, `AdminRepository` |
| **`Shared/`** | Dùng chung nhiều QT | `Mailer`, `RateLimiter`, `ImageStorage`, `ImageVariants`, `VietnameseNumber`, `AdminInput` | `MediaRepository` |

---

## 3. Phân công team 5 người (đủ 7 QT)

| Thành viên | Phụ trách | Phạm vi chính |
| :--- | :--- | :--- |
| **Coder 1** | **QT-1 + giao hàng/COD + quản lý người dùng** | `UC-1.1..1.7`, `UC-2.17..2.20` (phân công, nhận/giao đơn, giao thất bại, bàn giao COD), `UC-7.1..7.3`; phụ trách `Core/Auth.php` và `Middleware/*`. |
| **Coder 2** | **Đơn online, thanh toán + QT-3** | `UC-2.1..2.16` và `UC-3.1..3.3`. Giữ lõi đơn hàng, thanh toán, sổ hoàn tiền dùng chung và bộ kết nối sàn giả lập. |
| **Coder 3** | **QT-5 + QT-6** | `Catalog/` (`UC-5.1..5.9`: sản phẩm, danh mục, NCC/nguyên liệu, nhập/kiểm kho, bảng giá CSV) + `Promotion/` (`UC-6.1..6.6`: KM, mã giảm giá, hạng thành viên, flash sale, banner, theme, trang thông tin). |
| **Coder 4** | **QT-4 + QT-7 (Vận hành)** | `UC-4.1..4.11` và `UC-7.4..7.11`; giữ `ActivityLog`, ticket sự cố và báo cáo. `UC-7.7` chỉ CLI trong đồ án. |
| **Người 5** | **Test + tích hợp + điều phối file chung** | Phụ trách mốc code chung, review PR, nghiệm thu và điều phối file ở mục 6. Các coder tự chạy test phần mình trước khi bàn giao. |

---

## 4. Checklist chốt mốc code chung trước khi tách nhánh

- [ ] Rà cây làm việc và các thay đổi di chuyển hiện có; kiểm `namespace`, `use` và autoload ở `app/`, `config/routes.php`, `public/`, `bin/`, `database/`. Không trộn dọn khung với thay đổi nghiệp vụ.
- [ ] Kiểm thứ tự route tránh route động che route tĩnh; chạy `php -l` toàn bộ PHP dự án và mở thử trang chủ, đăng nhập, trang admin trên CSDL thử nghiệm.
- [ ] Nhóm duyệt phân công và các điểm nối ở mục 8. Người 5 đối chiếu với 4 coder để thống nhất commit làm mốc; chỉ tách nhánh khi cả nhóm dùng cùng commit đó.

---

## 5. Sơ đồ luồng triển khai team 5 người

```mermaid
flowchart LR
    P5["Người 5: Kiểm tra và chốt mốc code chung"] --> C1["Coder 1: QT-1 + UC-2.17..2.20 + UC-7.1..7.3"]
    P5 --> C2["Coder 2: UC-2.1..2.16 + QT-3"]
    P5 --> C3["Coder 3: QT-5 + QT-6"]
    P5 --> C4["Coder 4: QT-4 + UC-7.4..7.11"]

    C1 --> INT["Người 5: Nối luồng chéo & Test theo UC"]
    C2 --> INT
    C3 --> INT
    C4 --> INT
```

---

## 6. Quy ước code (bắt buộc)

1. **Tầng xử lý:** `Controller` (nhận request, validate, trả view/JSON) → `Service` (nghiệp vụ) → `Repository` (SQL/PDO) → `Model`. Không viết SQL trong Controller/View.
2. **Bảo mật:** `POST` từ trình duyệt dùng phiên phải có CSRF. Webhook máy chủ không dùng CSRF của trình duyệt; xác thực đúng nguồn gửi theo đặc tả. Route quản trị phải kiểm quyền theo vai trò; API ngoài dùng cơ chế khoá API theo `UC-7.8..7.9`, không lẫn với phiên quản trị.
3. **Log & Mail:** Các phần gọi chung `ActivityLog` và `Mailer`; Coder 4 giữ phần triển khai `ActivityLog`. Không tạo cơ chế ghi log hoặc gửi mail riêng cho từng QT.
4. **Git & File chung:**
    - Đề xuất mở nhánh theo lát cắt và UC, ví dụ `feat/uc-2-16-hoan-tien`, `feat/uc-2-17-20-giao-hang`. Không dồn cả phần của một người vào một PR lớn.
    - Cần thêm route hoặc sửa DB (`config/routes.php`, `database/schema.sql`) → báo **Người 5** hoặc thống nhất trước khi sửa.
    - Không commit `.env` và `public/uploads/`.

### Quy tắc phối hợp trước khi chia việc (đề xuất, chờ nhóm duyệt)

- **Điểm xuất phát chung:** Người 5 rà khung, nhóm xem lại planner và thống nhất một mốc code chung trước khi mỗi coder tách nhánh. Không tự gộp nhánh hoặc đẩy code thay người khác.
- **Phạm vi phụ trách:** Mỗi coder ưu tiên sửa phần được giao ở mục 3 và 7. Khi cần sửa phần của coder khác, trao đổi với người đó và Người 5 trước để tránh làm trùng hoặc ghi đè.
- **File chung do Người 5 điều phối:** `config/routes.php`, `database/schema.sql`, `app/Core/*` (trừ `Auth.php` do Coder 1 phụ trách), `app/helpers.php`, `app/Views/layouts/*` và các partial/tài nguyên toàn trang khi có nhiều người cùng sửa. Coder cần thay đổi thì gửi rõ route, phương thức, quyền; hoặc thay đổi bảng/cột và tác động tới dữ liệu. Thống nhất cách tích hợp trước khi sửa.
- **Điểm nối giữa các QT:** Khi một phần cần gọi service/repository của phần khác, thống nhất tên lớp, dữ liệu vào/ra và người chịu trách nhiệm trước khi nối; không tự sao chép nghiệp vụ hoặc sửa trực tiếp thư mục người khác.
- **Bàn giao thay đổi:** Mỗi PR ghi mã UC, file đã sửa, thay đổi DB (nếu có), cách chạy thử, kết quả ca chính/ca lỗi và phụ thuộc chưa xong. Người 5 kiểm tra cú pháp, route và xung đột file chung trước khi nhóm quyết định tích hợp.
- **An toàn dữ liệu và bí mật:** Không đưa `.env`, khoá truy cập, ảnh trong `public/uploads/` lên Git. Sao lưu CSDL trước khi thử thao tác có nguy cơ làm mất hoặc ghi đè dữ liệu; không chạy khôi phục hay seed lại trên dữ liệu chung khi chưa thống nhất.

> Đây là quy ước phối hợp **đề xuất** cho nhóm duyệt, không phải quyết định nghiệp vụ đã chốt. Các phân công và tên nhánh ở trên cũng cần được nhóm xác nhận trước khi áp dụng.

---

## 7. Backlog từng bước cho 4 coder (chi tiết file & view)

Khi nhận việc, ghi trạng thái **từng UC** ngay trên issue hoặc bảng công việc: `Tận dụng` (đã đối chiếu và thử theo đặc tả), `Cần sửa`, `Cần làm mới`, hoặc `Ngoài phạm vi` (dẫn quyết định). File/liên kết hiện có bên dưới chỉ là điểm bắt đầu, không phải bằng chứng đã hoàn thành. Phần làm mới được ghi rõ khi đã nhận diện; tên lớp mới do người phụ trách thống nhất với Người 5.

### Coder 1 (`QT-1` + `UC-2.17..2.20` + `UC-7.1..7.3`)
- [ ] **Bước 1 (Khung Auth — `UC-1.1, 1.2, 1.7`):**
  - *Controller:* `Controllers/Web/AuthController`
  - *Service / Core:* `Services/Account/AuthService`, `Core/Auth`, `Middleware/{AuthMiddleware, RoleMiddleware, AdminMiddleware}`; dùng `RateLimiter`, `Session`, `Csrf` qua khung chung. Kiểm kích hoạt email và hạn chế đăng nhập theo đặc tả, gồm khoá ngay lần sai thứ 5 liên tiếp theo email (D-80).
  - *Repo / Model:* `Repositories/Account/{UserRepository, AuthTokenRepository}`, `Models/User`
  - *View:* `Views/auth/{login, _messages}`, `Views/layouts/auth`
- [ ] **Bước 2 (OAuth, Quên MK & Hồ sơ — `UC-1.3..1.6`):**
  - *Controller:* `Controllers/Web/{AuthController, AccountController, AddressController}`
  - *Service:* `Services/Account/{GoogleOAuthService, AddressService}`, `Services/Shared/Mailer`
  - *Repo / Model:* `Repositories/Account/AddressRepository`, `Models/{CustomerAccount, Address}`
  - *View:* `Views/auth/{forgot, reset}` (và view hồ sơ/địa chỉ khách)
- [ ] **Bước 3 (Quản trị User — `UC-7.1, 7.2, 7.3`):**
  - *Controller:* `Controllers/Admin/{StaffController, CustomerController}`
  - *Service / CLI:* `Services/System/{AdminStaffService, AdminCustomerService}`; gọi `ActivityLog` của Coder 4. Rà `database/create_owner.php` cho bước tạo chủ tiệm đầu tiên (UC-7.1, D-85).
  - *Repo / Model:* `Repositories/System/AdminUserRepository`, `Models/{StaffMember, CustomerAccount}`
  - *View:* `Views/admin/staff/{index, form}` (và view quản lý khách hàng)
- [ ] **Bước 4 (Giao hàng & bàn giao COD — `UC-2.17..2.20`):**
  - Tách phần giao hàng thành controller/service riêng dưới `Controllers/Admin/` và `Services/Order/`; làm màn phân công, màn người giao và bàn giao COD. Coder 1 giữ các file mới này; thay đổi trên màn đơn admin hiện có gửi Coder 2 ghép.
  - Dùng đầu gọi cập nhật trạng thái đơn và ghi nhận tiền của Coder 2; khi giao thất bại, nối ticket của Coder 4. Bàn giao COD không ghi nhận lần hai khoản tiền đã thu từ khách.

### Coder 2 (`UC-2.1..2.16` + `QT-3`)
- [ ] **Bước 1 (Mua hàng & Giỏ — `UC-2.1, 2.2, 2.4, 2.9, 2.10`):**
  - *Controller:* `Controllers/Web/{HomeController, ProductController, CartController, AssistantController}`
  - *Service:* `Services/Order/{CartService, AssistantService}`, `Services/Catalog/CatalogService` *(đọc món)*
  - *Repo / Model:* `Repositories/Order/CartRepository`, `Models/{CartLine, Product, ProductOption, ProductOptionChoice}`
  - *View:* `Views/home/*`, `Views/products/{index, show}`, `Views/cart/index`, `Views/partials/product_card`
- [ ] **Bước 2 (Thanh toán & Đơn online — `UC-2.3, 2.5..2.8, 2.11..2.13`):**
  - *Controller:* `Controllers/Web/{CheckoutController, OrderController, RecentOrdersController, WebhookController}`
  - *Service:* `Services/Order/{CheckoutService, OrderService, PaymentService, VietQrService, SepayWebhook, BankWebhookProvider, RecentOrdersService}`
  - *Repo / Model:* `Repositories/Order/{OrderRepository, PaymentRepository}`, `Models/{Order, OrderItem, Payment, BankTransfer, DeliveryZone}`
  - *View:* `Views/checkout/index`, `Views/orders/{index, show}`
  - *Phạm vi:* VNPAY **sandbox** (D-03); dùng bản tích hợp SePay hiện có làm điểm rà, không tự chốt phương án kỹ thuật còn mở ở Q-29. Kiểm hủy đơn quá hạn qua `bin/expire-payments.php` và hai chế độ đặt giỏ theo D-77/D-81.
- [ ] **Bước 3 (Xử lý đơn, xác nhận giao dịch & hoàn tiền — `UC-2.14..2.16`):**
  - *Controller:* `Controllers/Admin/{OrderController, BankTransactionController}`
  - *Service:* `Services/Order/AdminOrderService`
  - *Repo / Model:* `Repositories/Order/AdminOrderRepository`, `Models/{Order, Payment, BankTransfer}`
  - *View:* `Views/admin/orders/{index, show, receipt}`, `Views/admin/transactions/index`
  - *Cần bổ sung:* Sổ hoàn dùng chung theo D-86. `PaymentService::refund()` hiện chỉ ghi nhận đã hoàn cho đơn đã huỷ; không dùng nguyên trạng cho luồng giữ hạn mức/đối soát.
- [ ] **Bước 4 (Tại quầy & Kênh sàn — `UC-3.1..3.3`):**
  - *Controller:* `Controllers/Admin/{PosController, ChannelSummaryController}`; bổ sung đầu nhận sự kiện sàn, tách khỏi bộ xử lý SePay.
  - *Service:* `Services/Pos/{AdminPosService, AdminSummaryService}`
  - *Repo / Model:* `Repositories/Pos/{AdminPosRepository, AdminSummaryRepository}`, `Models/SalesChannel`
  - *View:* `Views/admin/pos/index`, `Views/admin/summaries/index`, `Views/admin/orders/receipt`
  - *Phạm vi:* Nhập tay đơn sàn và nhận đơn từ **sàn giả lập** cho đồ án (D-06/D-51). Không triển khai kết nối đối tác thật khi chưa được cấp quyền. Xử lý kho khi hủy đơn sàn theo D-82, không tự trừ theo định mức lúc hủy.

### Coder 3 (`QT-5` + `QT-6`)
- [ ] **Bước 1 (Sản phẩm, Danh mục & Giá — `UC-5.1..5.3, 5.7`):**
  - *Controller:* `Controllers/Admin/{ProductController, CategoryController, PriceController}`
  - *Service:* `Services/Catalog/{CatalogService, AdminProductService, AdminCategoryService, AdminPriceService}`
  - *Repo / Model:* `Repositories/Catalog/{ProductRepository, CategoryRepository, MenuRepository, AdminProductRepository, AdminCategoryRepository}`, `Models/{Product, Category, ProductOption, ProductOptionChoice, PriceBreakdown}`
  - *View:* `Views/admin/products/{index, form, bulk_price, _option_choice, _option_group}` (và view danh mục)
- [ ] **Bước 2 (Kho & Định mức — `UC-5.4..5.6, 5.8, 5.9`):**
  - *Controller:* `Controllers/Admin/InventoryController`
  - *Service:* `Services/Catalog/InventoryService`
  - *Repo / Model:* `Repositories/Catalog/InventoryRepository`
  - *View:* `Views/admin/inventory/*` *(gồm `purchase_show.php` và các màn kho)*
  - *Cần bổ sung/rà:* Luồng yêu cầu mua và duyệt; phân biệt duyệt yêu cầu với áp phiếu nhập. Chỉ áp tối đa một phiếu cho mỗi yêu cầu, ghi số thực nhận và đóng yêu cầu trong cùng giao dịch (D-79/D-87).
- [ ] **Bước 3 (Khuyến mãi & Hạng — `UC-6.1..6.4`):**
  - *Controller:* `Controllers/Admin/{PromotionController, CouponController, TierController}`
  - *Service:* `Services/Promotion/{OfferService, PricingService, AdminPromotionService, AdminCouponService, AdminTierService}`
  - *Repo / Model:* `Repositories/Promotion/{OfferRepository, PricingRepository, AdminPromotionRepository, AdminCouponRepository, AdminTierRepository}`, `Models/{Promotion, Coupon, MembershipTier}`
  - *View:* `Views/admin/promotions/{index, form}`, `Views/admin/coupons/*`, `Views/admin/tiers/{index, form}`, `Views/pages/promotions`
  - *Cần bổ sung/rà:* Luồng giữ, dùng, trả suất flash và đầu gọi cho Coder 2 (D-88, mục 8).
- [ ] **Bước 4 (Nội dung & Giao diện — `UC-6.5, 6.6`):**
  - *Controller:* `Controllers/Admin/{BannerController, ThemeController}`, `Controllers/Web/{PageController, SeoController}`
  - *Service:* `Services/Promotion/{BannerService, ThemeService, ThemeRegistry}`
  - *Repo / Model:* `Repositories/Promotion/{BannerRepository, ThemeRepository}`, `Models/Banner`
  - *View:* `Views/admin/theme/index`, `Views/pages/{about, buying, guides/*, policies/*}` (và view banner)

### Coder 4 (`QT-4` + `UC-7.4..7.11`)
- [ ] **Bước 1 (Nền tảng hệ thống — `UC-7.4, 7.6`):**
  - *Controller:* `Controllers/Admin/{SettingsController, LogController}`
  - *Service:* `Services/System/{AdminSettingsService, Settings, ActivityLog}`
  - *Repo / Model:* `Repositories/System/{AdminShopRepository, ActivityLogRepository}`, `Models/ActivityLogEntry`
  - *View:* `Views/admin/settings/index` (và view nhật ký)
- [ ] **Bước 2 (CSKH phía khách — `UC-4.1..4.5`):**
  - *Controller:* `Controllers/Web/{ReviewController, LoyaltyController, ContactController, NewsController}`
  - *Service:* `Services/Support/{ReviewService, LoyaltyService, ContactService, PostService}`
  - *Repo / Model:* `Repositories/Support/{ReviewRepository, LoyaltyRepository, ContactRepository, PostRepository, PostCommentRepository}`, `Models/{Review, ContactMessage, Post, PostComment}`
  - *View:* `Views/products/_reviews`, `Views/contact/index`, `Views/news/{index, show, _card}`
- [ ] **Bước 3 (CSKH phía tiệm — `UC-4.6..4.11`):**
  - *Controller:* `Controllers/Admin/{ReviewController, ContactController, PostController, CommentController}`
  - *Service:* `Services/Support/AdminPostService`; bổ sung nghiệp vụ CSKH/ticket, gọi sổ hoàn tiền của Coder 2 thay vì tính hạn mức riêng.
  - *Repo / Model:* dùng chung nhóm `Repositories/Support/*`
  - *View:* `Views/admin/reviews/index`, `Views/admin/posts/{index, form}` (và view liên hệ, bình luận, sự cố)
- [ ] **Bước 4 (Báo cáo, CSV & API — `UC-7.5, 7.7..7.11`):**
  - *Controller:* `Controllers/Admin/{StatsController, DashboardController, AdminController}` *(+ API key/response)*
  - *Service:* `Services/System/{AdminStatsService, AdminDashboardService, DatabaseBackupService}`
  - *Repo / Model:* `Repositories/System/{AdminStatsRepository, AdminRepository}`
  - *View / CLI:* `Views/admin/{stats/index, dashboard}.php`; `UC-7.7` kiểm tra `bin/{db-backup.php, db-restore.php}` trên CSDL thử nghiệm. **Không làm trang sao lưu/khôi phục web** trong đồ án (D-71).
  - *Cần bổ sung/rà:* `UC-7.8..7.9` cấp/thu hồi khoá và phản hồi dữ liệu API ngoài; không coi các route JSON phục vụ giao diện là UC này. `UC-7.5/7.10` dùng cùng số liệu doanh thu theo D-89.

---

## 8. Điểm nối phải thống nhất trước khi viết phần phụ thuộc

| Điểm nối | Ai làm, ai dùng | Ca nghiệm thu chéo tối thiểu |
| :--- | :--- | :--- |
| Tài khoản ↔ giỏ (`UC-1.1..1.3`, `UC-2.2`) | Coder 1 gọi nghiệp vụ gộp giỏ do Coder 2 giữ. | Đăng nhập có giỏ khách thì gộp đúng; các dòng đã chọn bị xóa ở tab khác thì báo và quay lại giỏ, không tự đặt cả giỏ (D-81). |
| Giao hàng ↔ tiền đơn ↔ sự cố (`UC-2.17..2.20`, `UC-4.10`) | Coder 1 giữ phân công/giao/COD; Coder 2 giữ trạng thái đơn và ghi nhận thu; Coder 4 giữ ticket. | Giao thất bại mở lại ticket đang mở của cùng sự cố nếu đã có; bàn giao tiền không ghi thu lần hai (D-83). |
| Sổ hoàn chung (`UC-2.16`, `UC-4.10`) | Coder 2 giữ sổ và hạn mức; Coder 4 gọi từ ticket. | Hai yêu cầu hoàn trên cùng đơn không vượt **thực trả đã xác minh − đã hoàn − đang giữ**. Giữ khoản trước khi chi; chưa rõ thì đối soát, không chi lại; chỉ giải phóng khi xác nhận chưa chi. Đơn sàn hoàn qua sàn (D-86). |
| Hoàn tất đơn ↔ kho ↔ flash (`QT-2/3/5/6`) | Coder 3 giữ nguồn giá, kho và suất flash; Coder 2 nối khi tạo/hoàn tất/hủy đơn. | Tạo đơn giữ suất flash; hoàn tất mới dùng, kể cả COD; hủy hợp lệ chỉ trả phần còn giữ đúng một lần. Không gộp suất flash với lượt mã, suất món hay hoàn nguyên liệu (D-88). Đơn sàn đã chế biến bị hủy thì kiểm kho thủ công kèm mã đơn theo D-82. |
| Điểm/mã CSKH ↔ bán hàng và ưu đãi (`UC-3.1`, `UC-4.3/4.8`, `QT-6`) | Coder 4 giữ nghiệp vụ điểm/CSKH, Coder 3 giữ luật mã và hạng, Coder 2 gọi khi bán. | POS cộng điểm đúng tài khoản đã chọn; bán khách lẻ không cộng điểm. Đổi/tặng mã không phát trùng khi gửi lại cùng thao tác. |
| Sổ hoàn ↔ thống kê/CSV (`UC-7.5`, `UC-7.10`) | Coder 4 lấy số liệu từ sổ của Coder 2. | Tách doanh thu trước hoàn, tiền đã hoàn của cùng nhóm đơn hoàn tất và doanh thu sau hoàn; không trừ tiền chờ hoàn hoặc tiền hoàn của đơn đã huỷ (D-89). |

**Thứ tự tích hợp đề xuất:** mốc code chung → thống nhất đầu gọi và thay đổi dữ liệu cho các điểm nối → tích hợp đường đi chính (tài khoản, món, giỏ, đơn, kho) → tích hợp giao/COD, hoàn tiền, ticket, flash và báo cáo. Coder có thể làm song song sau khi đã thống nhất dữ liệu vào/ra, lỗi cần xử lý và ai ghi dữ liệu.

**Ngoài phạm vi hoặc chờ quyết định:** Sao lưu web, kết nối sàn thật và xác minh điện thoại bằng SMS không thuộc bản đồ án hiện tại. Q-29 (phương án kỹ thuật SePay) không tự sinh thêm việc hay luật nghiệp vụ. Q-32 đã chốt ở D-82 và D-92: đơn huỷ khi món đã làm thì không tự điều chỉnh kho, chênh lệch xử lý khi kiểm kho (UC-5.6).
