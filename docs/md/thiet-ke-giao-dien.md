# Thiết kế giao diện — Tiệm Ăn Vặt

## Phạm vi và phương pháp

Tài liệu ánh xạ các màn hình đại diện đang có trong prototype sang wireframe mức thấp. Nguồn đối chiếu là `app/Views`, route trong `config/routes.php` và `config/routes/`, cùng CSS trong `public/css`. Đây là bản mô tả giao diện hiện có, không phải đặc tả nghiệp vụ mới hay xác nhận các chức năng đã được kiểm thử.

Mỗi dòng trong danh mục tạo một tab trong tệp Draw.io của nhóm và một hình trong báo cáo. Mã màn hình dùng để tìm hình, không thay cho mã use case. Cột Mẫu chọn bố cục do công cụ vẽ; nếu thay đổi cấu trúc hiển thị, cập nhật mẫu tương ứng trong `cong-cu/xuat_uiux.py`.

## Quy ước wireframe

Các hình chỉ dùng đen, trắng và các mức xám. Mỗi hình có một viền ngoài bao quanh toàn bộ khung giao diện; chú thích hình trong báo cáo nằm ngoài viền.

Ô nền đậm biểu thị thao tác chính hoặc mục đang chọn; ô ghi “ẢNH” thay cho nội dung ảnh; viền đứt biểu thị khối chỉ xuất hiện theo điều kiện hoặc ghi chú trạng thái. Số liệu, thẻ món và các dòng bảng chỉ minh hoạ hình thức trình bày; bảng dài và biểu mẫu nhiều biến thể được rút gọn.

## Điều hướng và bố cục co giãn

- Khách mua: Trang chủ → Thực đơn → Chi tiết món → Giỏ hàng → Thanh toán → Chi tiết đơn. Khách chưa đăng nhập phải xác thực trước khi vào thanh toán.
- Tài khoản: Đăng nhập và Đăng ký là hai tab cùng mẫu. Nhánh quên mật khẩu đi qua yêu cầu mã, xác nhận mã rồi đặt mật khẩu mới.
- Nội bộ: Quản trị mở chức năng từ menu theo vai trò. Người giao dùng khu Giao hàng với đơn được phân công, không dùng màn hình quản trị đơn của tiệm.
- Dưới 960 px, xác thực ẩn cột ảnh và dùng một cột; dưới 1024 px, thanh toán xếp khối tóm tắt dưới phần nhập và có thanh đặt hàng. Từ 900 px trở xuống, menu quản trị thu về nút mở; bảng nhiều cột có thể cuộn ngang trên màn hẹp. Mốc lấy từ `auth.css`, `checkout.css` và `admin.css`, không suy ra mọi màn hình đều dùng cùng breakpoint.

## Danh mục màn hình

| Tệp | Mã | Màn hình | Route | View dưới app/Views | Mẫu | Trạng thái và ghi chú |
| --- | --- | --- | --- | --- | --- | --- |
| web | W01 | Trang chủ | / | home/index | home | Banner, danh mục, món bán chạy và ưu đãi có thể đổi theo dữ liệu; hình giữ thứ tự các vùng. |
| web | W02 | Thực đơn | /san-pham | products/index | menu | Có tìm món, chọn danh mục và sắp xếp. Không có kết quả thì hiện thông báo thay cho lưới món. |
| web | W03 | Chi tiết món | /san-pham/{slug} | products/show | product | Tuỳ món có nhóm lựa chọn hoặc thành phần combo. Trạng thái tạm hết thay đổi khả năng đặt món. |
| web | W04 | Giỏ hàng | /gio-hang | cart/index | cart | Giỏ có món cho phép đổi số lượng và xoá. Giỏ trống có lối quay lại chọn món. |
| web | W05 | Thanh toán | /thanh-toan | checkout/index | checkout | Yêu cầu đăng nhập. Các trường nhận hàng đổi theo lựa chọn; hình minh hoạ nhánh giao tận nơi. |
| web | W06 | Chi tiết đơn online | /don-hang/{code} | orders/show | order | Vùng thanh toán và các nút huỷ, đặt lại hoặc phản hồi chỉ hiện theo trạng thái và phương thức. |
| web | W07 | Khuyến mãi | /khuyen-mai | pages/promotions | deals | Tách mã cần sao chép khỏi ưu đãi tự áp dụng; có thông báo khi chưa có chương trình. |
| web | W08 | Danh sách tin tức | /tin-tuc | news/index | news | Thẻ bài dẫn tới chi tiết; có thông báo khi chưa có bài viết. |
| web | W09 | Chi tiết bài viết | /tin-tuc/{slug} | news/show | article | Có nội dung, bài cùng chuyên mục và bình luận. Form gửi bình luận phụ thuộc đăng nhập. |
| web | W10 | Liên hệ | /lien-he | contact/index | contact | Form có CAPTCHA; số điện thoại và mã đơn liên quan không bắt buộc. |
| dang-nhap | X01 | Đăng nhập | /dang-nhap | auth/login | login | Dùng chung view với đăng ký. CAPTCHA chỉ hiện khi controller bật cờ loginCaptcha. |
| dang-nhap | X01-M | Đăng nhập trên màn hẹp | /dang-nhap | auth/login | login-mobile | Cột ảnh ẩn; logo nhỏ và lối về trang chủ nằm trên form. |
| dang-ky | X02 | Đăng ký | /dang-ky | auth/login | register | Luôn có CAPTCHA. Sau khi gửi hợp lệ, khách được nhắc kiểm tra email để kích hoạt. |
| dang-ky | X02-M | Đăng ký trên màn hẹp | /dang-ky | auth/login | register-mobile | Giữ đầy đủ các trường và CAPTCHA khi chuyển sang bố cục một cột. |
| dang-ky | X03 | Thông báo gửi thư kích hoạt | /dang-ky/da-gui | auth/link_result | sent | Thông báo sau khi gửi đăng ký, không có nghĩa tài khoản đã được kích hoạt. |
| khoi-phuc-mat-khau | X04 | Yêu cầu mã xác nhận | /quen-mat-khau | auth/forgot | forgot | Nhập email và CAPTCHA để yêu cầu mã; dùng vùng thông báo xác thực. |
| khoi-phuc-mat-khau | X05 | Nhập mã xác nhận | /quen-mat-khau/xac-nhan | auth/reset | reset | Gửi lại mã là form riêng có CAPTCHA; chỉ tới bước đặt mật khẩu mới khi mã hợp lệ. |
| khoi-phuc-mat-khau | X06 | Đặt mật khẩu mới | /quen-mat-khau/mat-khau-moi | auth/new_password | password | Hai trường mật khẩu và xác nhận; không trộn vào form nhập mã. |
| tai-khoan | T01 | Hồ sơ | /tai-khoan | account/index | profile | Đổi mật khẩu, tuỳ chọn nhận email và khu làm việc hiện theo điều kiện của tài khoản. |
| tai-khoan | T02 | Đơn hàng của tôi | /tai-khoan/don-hang | orders/index | history | Danh sách dẫn tới chi tiết từng đơn; có trạng thái chưa có đơn. |
| tai-khoan | T03 | Sổ địa chỉ | /tai-khoan/dia-chi | account/addresses | address | Có đặt mặc định hoặc xoá; biểu mẫu thêm và sửa dùng chung kiểu trường. |
| tai-khoan | T04 | Điểm và ưu đãi | /tai-khoan/diem | account/points | points | Tách số dư và hạng thành viên, đổi điểm, ví mã và lịch sử điểm. |
| admin | A01 | Tổng quan quản trị | /admin | admin/dashboard | dashboard | Minh hoạ góc nhìn chủ tiệm. Thẻ việc và menu thay đổi theo vai trò; nhân viên kho vào /admin được chuyển sang /admin/kho. |
| admin | A02 | Danh sách đơn hàng | /admin/don-hang | admin/orders/index | adminorders | Hành động mỗi dòng phụ thuộc tình trạng đơn và tiền. |
| admin | A03 | Xử lý chi tiết đơn | /admin/don-hang/{id} | admin/orders/show | adminorder | Nhóm nút xử lý, giao hàng và xác nhận tiền hiện theo trạng thái, không phải trình tự nghiệp vụ. |
| admin | A04 | Bán tại quầy | /admin/ban-hang | admin/pos/index | pos | Mỗi tab có giỏ riêng. Khi lưu thành công có lối tới chi tiết đơn và in hoá đơn. |
| admin | A05 | Danh sách sản phẩm | /admin/san-pham | admin/products/index | adminproducts | Mẫu bộ lọc + bảng + thao tác. Trang dùng quyền chủ tiệm theo route. |
| admin | A06 | Thêm hoặc sửa sản phẩm | /admin/san-pham/them | admin/products/form | adminform | Trang sửa /admin/san-pham/{id}/sua dùng cùng view. Món combo có cấu hình thành phần. |
| admin | A07 | Tồn kho | /admin/kho | admin/inventory/index | stock | Bảng có tồn, ngưỡng, giá vốn và tình trạng; từ dòng nguyên liệu có thể mở sổ kho. |
| admin | A08 | Thống kê | /admin/thong-ke | admin/stats/index | stats | Chủ tiệm chọn kỳ xem; tách doanh thu theo thời gian, kênh và phương thức thanh toán. |
| giao-hang | G01 | Ca và đơn được giao | /giao-hang | shipper/index | delivery | Chỉ hiện đơn được phân công. Có trạng thái chưa có đơn và cảnh báo khi giữ COD vượt ngưỡng. |
| giao-hang | G02 | Chi tiết đơn giao | /giao-hang/don/{id} | shipper/show | deliveryshow | Dùng lại shipper/_order.php. Các nút lấy hàng, giao thành công và báo thất bại phụ thuộc trạng thái đơn. |

## Xuất lại tài liệu

Từ thư mục gốc, chạy `python docs/md/cong-cu/xuat_uiux.py`. Lệnh ghi lại các tệp cùng tên trong `docs/design/uiux/` và xuất báo cáo `Bao-cao-thiet-ke-giao-dien.pdf` vào `docs/BA/report/`. Không cần chạy ứng dụng hoặc kết nối cơ sở dữ liệu.

Phụ thuộc: draw.io Desktop, Python với `pymupdf`, `fonttools`; cấu hình `DRAWIO` nếu draw.io không nằm ở vị trí mặc định trên Windows. Dùng `--drawio-only` để chỉ sinh XML. Khi cần thử một biến thể bằng Draw.io, nên lưu bản sao; sửa trực tiếp trên tệp sinh có thể bị lần xuất sau ghi đè.
