# Quyết định và câu hỏi cần chốt

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Mục 1 đã chốt (ghi rõ ngày, nguồn) · Mục 2 cần chốt | Ngày: 2026-12-01

Đây là nơi **duy nhất** ghi quyết định của nhóm. Khi chốt một câu hỏi ở mục 2: chuyển nó lên mục 1 (mã D-xx mới, ghi ngày, ai quyết), rồi sửa `../output/1-tai-lieu.md` cho khớp. AI agent không tự chuyển câu hỏi sang "đã chốt".

## 1. Đã chốt

| ID | Quyết định | Ngày | Nguồn | Thay cho |
|---|---|---|---|---|
| D-01 | Không dùng framework: PHP 8.2 thuần, mô hình MVC tự xây (Front Controller, Router, Controller, Service, Repository, View, Middleware). Bản thử Laravel lưu ở nhánh `laravel`, không dùng để nộp. | 30/11/2026 | Backlog tiêu chí đồ án bản 2 (Q5) | Q-01 |
| D-02 | Giỏ hàng lưu trong CSDL; khách vãng lai giữ giỏ bằng cookie chứa mã ngẫu nhiên, CSDL chỉ lưu bản băm của mã. Đăng nhập thì gộp vào giỏ tài khoản. | 27/11/2026 | Backlog bản 2 (Q1) | Q-03 |
| D-03 | Thanh toán: COD, chuyển khoản VietQR (SePay báo tiền về), cổng VNPAY (sandbox). | 27/11/2026 | Backlog bản 2 (Q4) | Q-04 |
| D-04 | Có 4 vai trò: khách hàng, nhân viên quầy, người giao hàng, chủ tiệm. | 27/11/2026, xác nhận 01/12/2026 | Backlog bản 2 (Q3); người dùng xác nhận | Q-02 |
| D-05 | Người giao hàng là nhân viên của quán, chỉ giao đơn web giao tận nơi; có phân công, báo giao thất bại, bàn giao tiền COD (UC-2.18–2.21). Đơn sàn do tài xế sàn tự lấy. | 01/12/2026 | Người dùng chốt | Q-02 |
| D-06 | Đơn từ GrabFood / ShopeeFood: bản đồ án nhập tay và dùng "sàn giả lập"; kết nối API thật khi quán được sàn cấp quyền (UC-3.3). | 01/12/2026 | Người dùng đồng ý | — |
| D-07 | Quy trình làm: Yêu cầu thô → Sơ đồ hoạt động quy trình → Use case → Đặc tả → Sơ đồ hoạt động → Sơ đồ tuần tự → User story → Code → Kiểm thử. Sơ đồ vẽ ở `docs/business/process/`. | 01/12/2026 | Người dùng chọn | — |
| D-08 | Mã use case khớp quy trình: UC-x.y thì x là số QT. Mã đã đúng QT giữ nguyên; mã lệch được đánh nối tiếp trong QT mới theo thứ tự số cũ (bảng ở mục 3). HĐ, TT, US, KT đổi theo. Tài liệu lưu trữ `../old/` giữ mã cũ. | 03/12/2026 | Người dùng chốt | — |

## 2. Cần chốt

Cột **Đề xuất** là gợi ý để nhóm có chỗ bắt đầu, không phải quyết định.

| ID | Câu hỏi | Đề xuất | Liên quan | Nhóm chốt |
|---|---|---|---|---|
| Q-05 | Khách vãng lai có được đặt hàng không? | Không, phải đăng nhập (giỏ vẫn dùng được khi chưa đăng nhập). | UC-2.3 | ☐ Theo đề xuất · ☐ Khác: |
| Q-06 | Kho nguyên liệu làm ở mức nào? | Làm đủ: nhà cung cấp, nguyên liệu, định mức, phiếu nhập, kiểm kho (đã có trong kế hoạch QT-5). | UC-5.4–5.6 | ☐ Theo đề xuất · ☐ Khác: |
| Q-07 | Hosting và môi trường chạy? | Hosting có PHP 8.2, MySQL/MariaDB, HTTPS, chạy được cron. Chưa chọn nhà cung cấp. | Tiêu chí G7.1 | ☐ Chọn: |
| Q-08 | Phải nộp những gì? | Báo cáo BTL theo hướng dẫn trong `../input/`, sơ đồ, bộ ca kiểm thử, mã nguồn, bản chạy demo. | Kế hoạch | ☐ Theo đề xuất · ☐ Khác: |
| Q-09 | Ngôn ngữ giao diện? | Chỉ tiếng Việt. | — | ☐ Theo đề xuất · ☐ Khác: |
| Q-10 | Gửi email bằng dịch vụ nào? | Gmail SMTP với mật khẩu ứng dụng (đang dùng). | UC-1.4, 2.8, 2.11, 4.7 | ☐ Theo đề xuất · ☐ Khác: |
| Q-11 | Có bắt xác minh email khi đăng ký không? | Không bắt buộc; đăng nhập Google có sẵn. | UC-1.1, 1.3 | ☐ Theo đề xuất · ☐ Khác: |
| Q-12 | Giờ nhận đơn, khu vực giao, phí giao? | Chủ tiệm cung cấp số thật (hiện dữ liệu mẫu phí giao = 0). | UC-2.3, 7.4 | ☐ Số liệu: |
| Q-13 | Cơ sở dữ liệu? | MariaDB / MySQL (XAMPP). | — | ☐ Theo đề xuất · ☐ Khác: |
| Q-14 | Lưu ảnh ở đâu? | Thư mục máy chủ, ngoài Git; Cloudinary là tuỳ chọn. | UC-5.1, 6.6 | ☐ Theo đề xuất · ☐ Khác: |
| Q-15 | Cấu trúc lựa chọn của món? | Nhóm lựa chọn có số chọn tối thiểu / tối đa và phụ thu. | UC-2.9, 5.1 | ☐ Theo đề xuất · ☐ Khác: |
| Q-16 | Cách nhóm làm việc? | Mỗi lát cắt một nhánh, review trước khi gộp; xem `../planner/ke-hoach.md`. | Kế hoạch | ☐ Theo đề xuất · ☐ Khác: |
| Q-17 | "Nút bấm chọn giá trên website" nghĩa là gì? | Chọn size / topping làm đổi giá, giá hiện ngay; máy chủ tính lại giá khi thêm giỏ. | UC-2.9 | ☐ Theo đề xuất · ☐ Khác: |
| Q-18 | "Còn 1 món mà 2 người cùng đặt": tính theo đâu? | Thêm "số suất còn lại" cho món (để trống = không giới hạn); trừ suất bằng lệnh có điều kiện, ai trước người đó được; huỷ / quá hạn thì trả suất. Flash sale dùng chung cơ chế. | UC-2.3, 6.4 | ☐ Theo đề xuất · ☐ Khác: |
| Q-19 | Đánh giá theo đơn hay theo món? | Một form trong đơn: chấm sao từng món + một nhận xét chung; chỉ trong 7 ngày sau khi hoàn tất; mỗi đơn một lần. | UC-4.1, 4.2, 4.9 | ☐ Theo đề xuất · ☐ Khác: |
| Q-20 | "Tag sản phẩm" là gì? | Danh sách nhãn cố định (Bán chạy, Mới, Cay, Chay, Combo…), tối đa 3 nhãn / món, khách lọc được; nhãn tự động ("Tạm hết", "-20%") giữ nguyên. | UC-5.2 | ☐ Theo đề xuất · ☐ Khác: |
| Q-21 | "Cân kho" là gì? | Chính là kiểm kho: đếm thực tế, điều chỉnh tồn, ghi chênh lệch kèm lý do; gộp vào UC-5.6. | UC-5.6 | ☐ Theo đề xuất · ☐ Khác: |
| Q-22 | "Xử lý sự cố" gồm những gì? | Sổ sự cố gắn với đơn: giao thất bại, sai / thiếu món, món lỗi, khách bom hàng, tiền về cho đơn đã huỷ; trạng thái Mở → Đang xử lý → Đóng; xử lý bằng hoàn tiền, giao bù, tặng mã. | UC-4.10, 2.20 | ☐ Theo đề xuất · ☐ Khác: |
| Q-23 | Các con số của người giao hàng? | Tối đa 3 đơn / người cùng lúc; nhắc nộp khi giữ quá 2.000.000đ; giao lại tối đa 2 lần; bom hàng từ 2 lần thì bắt trả trước. | UC-2.18–2.21 | ☐ Theo đề xuất · ☐ Khác: |
| Q-24 | Phiếu nhập, phiếu kiểm kho có bước "Nháp → Chủ tiệm xác nhận" không? | Không: lưu là cộng tồn ngay như `1-tai-lieu.md` (UC-5.5, 5.6), sơ đồ hiện vẽ theo cách này. Phương án khác (Đức nêu ở nhánh `ducbeo`): nhân viên lưu Nháp, chủ tiệm xác nhận mới cộng tồn; chặt hơn nhưng thêm trạng thái, màn duyệt và luồng trả sửa / huỷ. | UC-5.5, 5.6, 7.11 | ☐ Theo đề xuất · ☐ Khác: |

Chi tiết các phương án của Q-05 → Q-16 (ưu / nhược): `../old/de-xuat-ban-dau/05-cau-hoi-can-chot.md`.

## 3. Bảng đổi mã use case (D-08)

Dùng để đọc commit, issue, tin nhắn và tài liệu `../old/` còn mã cũ. Mã không có trong bảng thì không đổi (QT-1, QT-5, QT-6, UC-2.1 → 2.11).

| QT | Mã cũ → mã mới |
|---|---|
| QT-2 | 3.1 → 2.12 · 3.2 → 2.13 · 3.3 → 2.14 · 4.1 → 2.15 · 4.2 → 2.16 · 4.3 → 2.17 · 4.6 → 2.18 · 4.7 → 2.19 · 4.8 → 2.20 · 4.9 → 2.21 |
| QT-3 | 4.4 → 3.1 · 4.5 → 3.2 · 4.10 → 3.3 |
| QT-4 | 3.4 → 4.1 · 3.5 → 4.2 · 3.6 → 4.3 · 3.7 → 4.4 · 3.8 → 4.5 · 7.1 → 4.6 · 7.2 → 4.7 · 7.3 → 4.8 · 7.4 → 4.9 · 7.5 → 4.10 |
| QT-7 | 8.1 → 7.1 · 8.2 → 7.2 · … · 8.11 → 7.11 (bỏ số 8, giữ số sau) |

Ví dụ: UC-7.2 cũ (Gửi email CSKH) nay là UC-4.7; US-7.2.1 → US-4.7.1; KT-7.2.1-1 → KT-4.7.1-1.
