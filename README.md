# Tiệm Ăn Vặt Ngon Nhất Thế Giới

Website bán hàng và quản lý cửa hàng đồ ăn vặt, viết bằng PHP thuần theo mô hình MVC, CSDL MySQL/MariaDB.

> **Đây là BẢN THỬ (prototype).** Nhóm có thể làm lại từ đầu. Mã hiện tại và các mô tả bên dưới chỉ để tham khảo, không phải đặc tả đã chốt.
> Phân tích nghiệp vụ đề xuất nằm ở `docs/BA/` (tạm thời, nhóm sẽ sửa). AI agent: đọc `AGENTS.md` trước khi làm gì.

## Chạy trên máy (XAMPP)

1. Bật **MySQL** trong XAMPP Control Panel.
2. Sao chép `.env.example` thành `.env`, sửa thông tin kết nối nếu cần.
3. Cài CSDL, chọn một trong hai cách:
   - Dòng lệnh: `php bin/setup.php --owner <email> "<Họ tên>"`. Lệnh tạo CSDL (tên ở `DB_NAME`), chạy `database/schema.sql`
     rồi tạo tài khoản chủ tiệm để vào trang quản trị (`/admin`).
   - phpMyAdmin: chọn *Import* file `database/schema.sql` (file tự tạo CSDL `tiem_an_vat`), rồi tạo chủ tiệm bằng
     `php bin/create-owner.php <email> "<Họ tên>"`.

   Một file `database/schema.sql` dựng đủ 74 bảng kèm dữ liệu ban đầu của tiệm (thực đơn, mã giảm giá và khuyến mãi, banner,
   tin tức). Mật khẩu chủ tiệm là ngẫu nhiên và chỉ in ra một lần; các tài khoản nhân viên khác tạo trong Quản trị > Nhân viên.
   `bin/setup.php` chỉ dành cho CSDL mới: CSDL đã có bảng thì lệnh không chạy lại `schema.sql`.
4. Chạy web: `php -S localhost:8000 -t public public/index.php` rồi mở http://localhost:8000

Website dùng đường dẫn tuyệt đối (`/assets/...`), nên phải chạy ở gốc tên miền:
dùng lệnh ở bước 4, hoặc trỏ DocumentRoot của Apache vào thư mục `public/`.

**Cập nhật CSDL khi lấy mã mới về:** `database/schema.sql` là mốc lược đồ đầy đủ (ngày 10/12/2026) và được giữ nguyên; mọi thay đổi
lược đồ sau mốc là một file `NNN_<mo-dun>_<mo-ta>.sql` trong `database/migrations/`. Mỗi lần lấy mã mới: `php bin/db-backup.php` rồi
`php bin/migrate.php`. `php bin/check-system.php` báo lỗi nếu còn file chưa áp. 69 file cập nhật có trước mốc đã gộp vào `schema.sql`
và không còn trong thư mục; CSDL dựng từ lược đồ cũ mà chưa áp đủ các file đó sẽ được hai lệnh trên báo kèm cách xử lý.

**Chạy bằng Apache của XAMPP (dùng khi kiểm thử):** `C:\xampp\apache\conf\extra\httpd-vhosts.conf` có thêm một VirtualHost
nghe ở `127.0.0.1:8000` và `127.0.0.1:8099`, trỏ vào `D:/PHP/public` (`AllowOverride All` để đọc `public/.htaccess`). Bật Apache và
MySQL trong XAMPP Control Panel rồi mở http://localhost:8000 (trùng `APP_URL` trong `.env`, nên liên kết kích hoạt / mở khoá trong
email mở đúng); cổng 8099 là cổng đã ghi trong hồ sơ kiểm thử Postman và ZAP. Khác với `php -S`, cách này gửi đủ các header bảo mật
khai trong `.htaccess` như trên hosting. Lưu ý: không chạy `php -S` ở cổng 8000 cùng lúc với Apache; và trình duyệt dùng chung cookie
cho mọi cổng của `localhost`, nên chạy hai máy chủ song song thì phiên đăng nhập của bên này làm mất phiên của bên kia.

**Kiểm thử Postman và OWASP ZAP:** kết quả ở `KiemThu_Postman_ZAP.xlsx`, collection và báo cáo ở `KiemThu_MinhChung/`. Collection
dùng 5 tài khoản `kt_<vai trò>@example.test` và 4 khoá API tên `KT ...` có sẵn trong CSDL; file môi trường Postman chứa khoá nên
không đưa lên Git. Chạy bằng Collection Runner theo đúng thứ tự thư mục 1 đến 10.

## Cấu trúc thư mục

| Thư mục | Nội dung |
|---|---|
| `public/` | Thư mục duy nhất lộ ra web: `index.php`, css, js, ảnh |
| `app/Core/` | Lõi: Router, Controller, View, Database, Session, Csrf, Auth, Env |
| `app/Middleware/` | Chạy trước controller: kiểm tra đăng nhập, phân quyền |
| `app/Controllers/` | Nhận request, gọi Service, trả View; không chứa SQL hay luật nghiệp vụ |
| `app/Services/` | Luật nghiệp vụ (tính giá, khuyến mãi, đặt hàng...) |
| `app/Repositories/` | Toàn bộ câu lệnh SQL, dùng PDO prepared statement |
| `app/Models/` | Đối tượng dữ liệu (sản phẩm, đơn hàng...) |
| `app/Views/` | Giao diện: `layouts/`, `partials/` và view theo từng trang |
| `config/routes.php` | Bảng định tuyến URL |
| `database/` | `schema.sql` (lược đồ đầy đủ kèm dữ liệu ban đầu của tiệm, một file dựng được cả CSDL), `migrations/` (các file thay đổi lược đồ có sau mốc `schema.sql`) |
| `bin/` | Lệnh chạy tay bằng dòng lệnh: cài đặt, cập nhật và sao lưu CSDL, tạo chủ tiệm, huỷ đơn quá hạn, xử lý và đóng gói ảnh |
| `storage/` | File sinh ra khi chạy: `logs/` (nhật ký lỗi), `cache/` (dữ liệu lưu đệm), `backups/` (bản sao lưu CSDL) |
| `docs/BA/` | Phân tích nghiệp vụ **đề xuất, tạm thời** (luồng, quy tắc, câu hỏi cần chốt); không phải yêu cầu đã chốt |
| `docs/diagrams/` | Nơi đặt sơ đồ (hiện để trống) |

## Lệnh vận hành (`bin/`)

Các lệnh dành cho người cài đặt và bảo trì, chạy bằng dòng lệnh từ thư mục gốc dự án. Không lệnh nào tự chạy:
muốn chạy định kỳ thì đặt lịch trên máy chủ (cron hoặc Task Scheduler).

| Lệnh | Việc làm | Khi nào chạy |
|---|---|---|
| `php bin/setup.php` | Cài CSDL cho máy mới: tạo CSDL, chạy `database/schema.sql` (đủ bảng và dữ liệu ban đầu), áp các file trong `database/migrations/`; thêm `--owner <email> "<Họ tên>"` để tạo luôn chủ tiệm. CSDL đã có bảng thì không chạy lại `schema.sql`; CSDL đã có tài khoản hoặc đơn hàng thì không tự cập nhật lược đồ. | Một lần, khi cài trên máy mới |
| `php bin/create-owner.php <email> "<Họ tên>"` | Tạo tài khoản chủ tiệm, hoặc nâng tài khoản có sẵn thành chủ tiệm và đặt mật khẩu mới (in ra một lần). | Khi cài đặt, hoặc khi chủ tiệm mất mật khẩu |
| `php bin/check-system.php` | Kiểm tra PHP, extension, `.env`, kết nối CSDL, đủ bảng, đã áp đủ file cập nhật CSDL, quyền ghi thư mục, ảnh món, bản sao lưu. Chỉ đọc. | Sau khi cài đặt, sau khi chuyển máy chủ, khi web báo lỗi |
| `php bin/migrate.php` | Áp các file thay đổi lược đồ trong `database/migrations/` chưa được áp (theo thứ tự tên file); `--status` chỉ liệt kê. File lỗi thì dừng và không ghi là đã áp. | Mỗi lần lấy mã mới về (sao lưu trước); cài mới thì `bin/setup.php` đã chạy sẵn |
| `php bin/db-backup.php` | Sao lưu toàn bộ CSDL thành file `.sql.gz` trong `storage/backups/`, giữ 10 bản gần nhất. Đang có lệnh sao lưu / khôi phục khác chạy thì báo và dừng, không chạy chồng. | Mỗi ngày lúc 03:00 (đặt lịch), và trước mỗi lần cập nhật |
| `php bin/db-restore.php <file>` | Khôi phục CSDL từ một bản sao lưu. Không kèm tên file: liệt kê các bản sao. Mặc định chỉ chạy thử; thêm `--apply` để làm thật: bật chế độ bảo trì (website tạm ngưng nhận thao tác ghi), tự sao lưu hiện trạng, nạp bản cũ rồi tắt bảo trì. Lỗi giữa chừng thì giữ bảo trì và in lệnh quay lại bản an toàn; `--tat-bao-tri` để tắt bảo trì bằng tay. | Khi mất hoặc hỏng dữ liệu |
| `php bin/expire-payments.php` | Huỷ đơn chuyển khoản / VNPAY quá hạn thanh toán, trả lại lượt dùng mã giảm giá | Mỗi 5 phút (đặt lịch) |
| `php bin/roll-recurring.php` | Dời mã giảm giá, khuyến mãi và flash sale có lịch lặp sang đợt kế tiếp khi đợt hiện tại đã hết (website cũng tự làm khi có người mở trang ưu đãi) | Mỗi 5 phút (đặt lịch) |
| `php bin/send-mail.php` | Gửi nốt các thư còn trong hàng chờ (thư biên nhận thanh toán, email báo trạng thái đơn). Website tự gửi sau mỗi request; lệnh này gửi các thư còn sót. Thư lỗi không gửi lại, chỉ ghi nhật ký. | Mỗi 5 phút (đặt lịch) |
| `php bin/cleanup-storage.php` | Xoá file đếm lượt truy cập đã hết hiệu lực, xoay vòng file log khi vượt 5 MB | Mỗi tuần (đặt lịch) |
| `php bin/media.php pack` / `unpack <file.zip>` | Đóng gói ảnh trong `public/uploads/` thành zip, hoặc giải nén zip vào đó | Khi chuyển dự án sang máy khác |
| `php bin/images.php` | Sinh bản WebP thu nhỏ cho ảnh trong `public/uploads/` | Sau khi giải nén hoặc chép ảnh mới |
| `php bin/media-cloudinary.php` | Đưa ảnh lên Cloudinary. Mặc định chỉ chạy thử; thêm `--apply` để làm thật. | Một lần, khi triển khai lên máy chủ thật |

## Trạng thái chuyển đổi

Đã chạy bằng PHP và CSDL: trang chủ, tài khoản (đăng ký, đăng nhập mật khẩu / Google, quên mật khẩu bằng mã 6 số qua email),
danh sách và chi tiết sản phẩm, giỏ hàng, thanh toán (COD / chuyển khoản VietQR), đơn hàng của khách, 
giới thiệu, khuyến mãi (đọc ưu đãi từ CSDL), tin tức + bình luận, liên hệ, chính sách, hướng dẫn, trợ lý trả lời tự động (`/api/tro-ly`).
Địa chỉ `/page/...html` và `/index.htm` của bản HTML tĩnh cũ chuyển hẳn (301) sang địa chỉ mới; mã HTML/CSS/JS cũ đã được gỡ.

## Giao diện phía khách

- Một bộ giao diện chung: `public/css/base.css` (token màu, chữ, nút, ô nhập, thẻ món, header, footer, giỏ trượt, bảng chọn món,
  khung chat, thông báo) và CSS riêng từng trang (`home.css`, `menu.css`, `product.css`, `cart.css`, `checkout.css`, `order.css`,
  `account.css`, `auth.css`, `content.css`). Phông Be Vietnam Pro + Baloo 2 và bộ icon SVG (`public/assets/icons.svg`) tự lưu trên máy chủ.
- JS: `public/js/site.js` (phần chung: menu, giỏ trượt, thêm nhanh qua `GET /api/mon/{id}`, chat, "Hôm nay ăn gì?", popup,
  thông báo đơn gần đây) và JS riêng từng trang. Không có bước build.
- Ảnh: `php bin/images.php` sinh bản WebP 320/480/800... cạnh ảnh gốc trong `public/uploads/` (chạy lại sau khi chép ảnh mới);
  ảnh tải lên qua trang quản trị tự có bản WebP. View in ảnh bằng hàm `img()` (srcset + width/height).

## Thanh toán chuyển khoản (VietQR)

- Bật bằng cách khai tài khoản nhận tiền trong cấu hình cửa hàng (`bank_bin`, `bank_account_no`, `bank_account_name`).
- Tự xác nhận tiền về qua webhook SePay: trỏ webhook tới `POST /webhook/ngan-hang/sepay`, kiểu chứng thực API Key,
  và đặt cùng khoá vào `SEPAY_WEBHOOK_KEY` trong `.env`.
- Tiền về khớp (đủ tiền, đúng nội dung là mã đơn, trong hạn) thì đơn được ghi "Đã thanh toán", tự chuyển sang "Đã xác nhận"
  và khách nhận thư biên nhận kèm hoá đơn. Thiếu tiền, sai nội dung, về sau hạn hoặc về khi đơn đã huỷ thì giao dịch nằm ở
  `/admin/giao-dich` (kèm đơn hệ thống nhận ra và lý do) chờ nhân viên xử lý; đơn đã huỷ không được xác nhận lại.
- Đơn chờ thanh toán quá hạn (tham số `payment_expire_minutes`, mặc định 15 phút) sẽ tự huỷ khi được mở lại; để dọn cả đơn
  không ai mở, đặt lịch chạy `php bin/expire-payments.php`.

## Thanh toán qua cổng VNPAY

- Bật bằng cách khai `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET` (và `VNPAY_URL`, mặc định là bản thử nghiệm sandbox) trong `.env`;
  thiếu thì trang thanh toán không hiện "Thanh toán online qua VNPAY". Chuẩn tích hợp 2.1.0, chữ ký HMAC-SHA512.
- Khai ở trang quản trị VNPAY: IPN URL = `<APP_URL>/webhook/vnpay/ipn`. Khách quay về `GET /thanh-toan/vnpay/ket-qua`.
  Kết quả về hai đường (IPN và trình duyệt) chỉ ghi nhận một lần; sai chữ ký thì từ chối và ghi nhật ký.
- Đặt đơn xong khách được chuyển sang trang VNPAY; huỷ hoặc thẻ lỗi thì trang đơn báo lý do và có nút "Thử lại" cho tới hết hạn.

## Thư biên nhận, email trạng thái đơn, hoàn tiền

- Thư được xếp vào bảng `mail_queue` trong cùng giao dịch ghi tiền / đổi trạng thái và gửi sau khi đã lưu xong
  (`App\Services\Shared\MailQueue`); lệnh `php bin/send-mail.php` gửi nốt thư còn sót. Gửi lỗi chỉ ghi nhật ký.
- Thư biên nhận thanh toán kèm hoá đơn, có bản sao ẩn gửi tới tham số `receipt_copy_email` (trống thì dùng email cửa hàng).
- Khách tắt / bật email báo trạng thái đơn ở trang Tài khoản > Thông báo (thư huỷ đơn và biên nhận vẫn gửi).
- Hoàn tiền (`/admin/don-hang/{id}` khối "Hoàn tiền", sổ ở `/admin/hoan-tien`): giữ khoản và cấp mã trước khi chi, chi bên ngoài
  hệ thống rồi xác nhận "Đã chi" / "Chưa chi" / "Chưa rõ". Số còn được hoàn = thực trả đã xác minh − đã hoàn − đang giữ.

## Quản trị: vận hành đơn hàng

- `/admin/don-hang` (chủ tiệm + nhân viên): danh sách, chi tiết, chuyển trạng thái, huỷ, "Xác nhận đã nhận tiền" cho đơn chuyển khoản,
  hoàn tiền theo sổ hoàn tiền, in hoá đơn khổ 80mm (`/admin/don-hang/{id}/in`). `/admin/giao-dich`: gắn giao dịch chưa khớp vào đơn.
- `/admin/ban-hang`: bán tại quầy và ghi chi tiết đơn của sàn. `/admin/tong-ket-san`, `/admin/thong-ke` (chỉ chủ tiệm): tổng kết sàn theo ngày, thống kê.
- CSDL đã tạo trước khi có hai cột `order_items.choice_ids` và `order_items.note` cần chạy một lần:
  `ALTER TABLE order_items ADD COLUMN choice_ids VARCHAR(255) NOT NULL DEFAULT '' AFTER options_text, ADD COLUMN note VARCHAR(255) NULL AFTER choice_ids;`

## Thanh toán: hai phương thức chuyển khoản

- **Chuyển khoản ngân hàng (VietQR)** – mã `bank_qr`: bật khi khai đủ `bank_bin`, `bank_account_no`, `bank_account_name`
  ở Quản trị > Cấu hình; mỗi đơn có mã VietQR riêng và được xác nhận tự động qua webhook SePay (xem mục trên).
- **Quét mã QR của tiệm (MoMo)** – mã `momo_qr`: bật khi có ảnh mã QR nhận tiền (`payment_qr_image`); khách bấm
  "Tôi đã chuyển khoản", nhân viên kiểm tra rồi bấm "Xác nhận đã nhận tiền".
- Cấu hình cả hai thì khách được chọn một trong hai. CSDL tạo trước khi có `momo_qr` cần chạy một lần:
  `ALTER TABLE orders MODIFY payment_method ENUM('cod','bank_qr','momo_qr','vnpay','cash','channel') NOT NULL DEFAULT 'cod';`
  `ALTER TABLE payments MODIFY method ENUM('bank_qr','momo_qr','vnpay') NOT NULL;`

## Đánh giá, điểm thưởng, sổ địa chỉ, kho

- Khách đánh giá món sau khi đơn **hoàn tất** (mỗi món của mỗi đơn một lần) ở trang món hoặc trang đơn hàng; quản trị ẩn/hiện ở `/admin/danh-gia`.
- `/tai-khoan/diem`: điểm, hạng, đổi điểm lấy mã (mã có "Số điểm để đổi" do chủ tiệm tạo ở Mã giảm giá), ví mã, lịch sử điểm.
  `/tai-khoan/dia-chi`: sổ địa chỉ (tối đa 10), địa chỉ mặc định được chọn sẵn khi thanh toán.
- `/admin/kho`: tồn kho, nhà cung cấp, nguyên liệu, định mức món, phiếu nhập (giá vốn bình quân), phiếu kiểm kho.
  Đơn hoàn tất (kể cả bán tại quầy) tự trừ nguyên liệu theo định mức; tồn được phép âm và được đánh dấu "Âm kho".
- `GET /api/don-hang-gan-day`: tối đa 5 đơn thật đã xác nhận trong 24 giờ (không có dữ liệu cá nhân), lưu đệm 60 giây trong `storage/cache/`.

## Ảnh và Cloudinary

- Ảnh nội dung (món, danh mục, banner, bài viết, mã QR nhận tiền) nằm trong `public/uploads/` và **không** đưa lên Git.
- Chia sẻ ảnh giữa các máy: `php bin/media.php pack` tạo `storage/media-<ngày>.zip`; máy khác chạy `php bin/media.php unpack <file.zip>`.
- Khi triển khai: khai `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET` trong `.env` (ảnh tải lên mới sẽ tự lên Cloudinary),
  rồi chuyển ảnh cũ bằng `php bin/media-cloudinary.php` (chạy thử, chỉ in kế hoạch) và `php bin/media-cloudinary.php --apply`
  (tải lên, ghi `secure_url` vào CSDL; `products.image_public_id` được ghi kèm). Chưa khai Cloudinary thì script chỉ in kế hoạch.
