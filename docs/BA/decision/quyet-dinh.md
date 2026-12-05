# Quyết định và câu hỏi cần chốt

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Mục 1 đã chốt (ghi rõ ngày, nguồn) · Mục 2 cần chốt | Ngày: 2026-12-04

Đây là nơi **duy nhất** ghi quyết định của nhóm. Khi chốt một câu hỏi ở mục 2: chuyển nó lên mục 1 (mã D-xx mới, ghi ngày, ai quyết), rồi sửa `../output/1-tai-lieu.md` cho khớp. AI agent không tự chuyển câu hỏi sang "đã chốt".

## 1. Đã chốt

| ID | Quyết định | Ngày | Nguồn | Thay cho |
|---|---|---|---|---|
| D-01 | Không dùng framework: PHP 8.2 thuần, mô hình MVC tự xây (Front Controller, Router, Controller, Service, Repository, View, Middleware). Bản thử Laravel lưu ở nhánh `laravel`, không dùng để nộp. | 30/11/2026 | Backlog tiêu chí đồ án bản 2 (Q5) | Q-01 |
| D-02 | Giỏ hàng lưu trong CSDL; khách vãng lai giữ giỏ bằng cookie chứa mã ngẫu nhiên, CSDL chỉ lưu bản băm của mã. Đăng nhập thì gộp vào giỏ tài khoản. | 27/11/2026 | Backlog bản 2 (Q1) | Q-03 |
| D-03 | Thanh toán: COD, chuyển khoản VietQR (SePay báo tiền về), cổng VNPAY (sandbox). | 27/11/2026 | Backlog bản 2 (Q4) | Q-04 |
| D-04 | Có 4 vai trò: khách hàng, nhân viên quầy, người giao hàng, chủ tiệm. (Đã thay bằng D-12.) | 27/11/2026, xác nhận 01/12/2026 | Backlog bản 2 (Q3); người dùng xác nhận | Q-02 |
| D-05 | Người giao hàng là nhân viên của quán, chỉ giao đơn web giao tận nơi; có phân công, báo giao thất bại, bàn giao tiền COD (UC-2.18–2.21). Đơn sàn do tài xế sàn tự lấy. | 01/12/2026 | Người dùng chốt | Q-02 |
| D-06 | Đơn từ GrabFood / ShopeeFood: bản đồ án nhập tay và dùng "sàn giả lập"; kết nối API thật khi quán được sàn cấp quyền (UC-3.3). | 01/12/2026 | Người dùng đồng ý | — |
| D-07 | Quy trình làm: Yêu cầu thô → Sơ đồ hoạt động quy trình → Use case → Đặc tả → Sơ đồ hoạt động → Sơ đồ tuần tự → User story → Code → Kiểm thử. Sơ đồ vẽ ở `docs/business/process/`. | 01/12/2026 | Người dùng chọn | — |
| D-08 | Mã use case khớp quy trình: UC-x.y thì x là số QT. Mã đã đúng QT giữ nguyên; mã lệch được đánh nối tiếp trong QT mới theo thứ tự số cũ (bảng ở mục 3). HĐ, TT, US, KT đổi theo. Tài liệu lưu trữ `../old/` giữ mã cũ. | 03/12/2026 | Người dùng chốt | — |
| D-09 | Thưởng đánh giá (điểm, quà / mã) chỉ trao khi đánh giá **từ 3 sao trở lên được duyệt** (hệ thống tự duyệt, D-23); mỗi đơn một lần. Đánh giá 1–2 sao không nhận thưởng (vẫn được sửa, xoá, đánh giá lại trong 7 ngày, D-31; đánh giá từ 3 sao thì không; sửa lên từ 3 sao và được duyệt thì nhận quà đánh giá lại khi nhân viên đã xử lý và khách đồng ý đánh giá lại, D-29). Đơn hoàn tất **không** tự cộng điểm (ngoại lệ: đơn tại quầy gắn tài khoản, D-28). | 04/12/2026 | Người dùng chốt | Một phần Q-25 |
| D-10 | Có **cả hai** cách tính điểm thưởng, chủ tiệm chọn trong Cấu hình (UC-7.4): theo giá trị đơn (mặc định 10.000đ = 1 điểm) hoặc số điểm cố định mỗi đánh giá. | 04/12/2026 | Người dùng chốt | — |
| D-11 | Đơn bán tại quầy và đơn sàn **không** tích điểm, không đánh giá. Thêm hình thức nhận **"Tại quán (lấy tại quầy)"** khi đặt trên web: khách đang ở quán quét mã QR ở quầy / bàn, tự đặt và trả tiền, nên vẫn đánh giá và nhận thưởng được (ý tưởng gọi món bằng QR).  (Phần đơn tại quầy sửa bởi D-28: đơn quầy gắn tài khoản được tích điểm.) | 04/12/2026 | Người dùng chốt | — |
| D-12 | Có **4 vai trò nội bộ**: **Chủ tiệm (Admin)**, **Nhân viên**, **Nhân viên kho**, **Người giao hàng**. Nhân viên kho chỉ làm việc kho: nhà cung cấp, nguyên liệu, định mức (UC-5.4), phiếu nhập (UC-5.5), kiểm kho (UC-5.6); nhân viên không làm các việc này nữa. Sản phẩm, danh mục, nhãn vẫn do chủ tiệm. Tên gọi thống nhất "Nhân viên" (bỏ "Nhân viên quầy"). Khách hàng và khách vãng lai là người dùng bên ngoài, không phải vai trò nội bộ. | 04/12/2026 | Người dùng chốt | D-04 |
| D-13 | "Nút chọn giá" là chọn size / topping làm đổi giá, giá hiện ngay; máy chủ tính lại giá khi thêm giỏ. Lọc theo khoảng giá để làm sau nếu còn thời gian. | 04/12/2026 | Người dùng chốt | Q-17 |
| D-14 | "Còn 1 món" tính theo cột **số phần còn bán** của món (để trống = không giới hạn); trừ phần bằng lệnh có điều kiện, ai đặt trước người đó được; đơn huỷ / quá hạn thanh toán thì trả phần. Flash sale dùng chung cơ chế giữ / trả. | 04/12/2026 | Người dùng chốt | Q-18 |
| D-15 | VietQR: tiền về khớp (đủ tiền, đúng nội dung, trong hạn) thì đơn **tự chuyển sang "Đã xác nhận"**, như VNPAY. Không khớp thì lưu "chưa khớp" chờ nhân viên (UC-2.16). | 04/12/2026 | Người dùng chốt | — |
| D-16 | Tag sản phẩm: danh sách nhãn cố định do chủ tiệm quản lý (Bán chạy, Mới, Cay, Chay, Combo…), tối đa 3 nhãn / món, khách lọc được; nhãn tự động "Tạm hết", "-X%" giữ nguyên. Không làm nhãn tự động "Bán chạy". | 04/12/2026 | Người dùng chốt | Q-20 |
| D-17 | "Cân kho" chính là kiểm kho (UC-5.6): đếm thực tế, điều chỉnh tồn, ghi chênh lệch kèm lý do. Báo cáo xuất–nhập–tồn theo kỳ là phần thêm, không bắt buộc. | 04/12/2026 | Người dùng chốt | Q-21 |
| D-18 | Flash sale: đặt vượt số suất còn lại thì **từ chối cả dòng**, báo "Chỉ còn N suất giá flash"; mã giảm giá và ưu đãi hạng **không** áp lên dòng flash (món thường trong cùng đơn vẫn áp); số suất flash tính riêng, giữ / trả như D-14, món có giới hạn số phần thì đặt flash cũng trừ số phần còn lại. | 04/12/2026 | Người dùng chốt | — |
| D-19 | Khách vãng lai **không** được đặt hàng, phải đăng nhập; giỏ vẫn dùng được khi chưa đăng nhập. | 04/12/2026 | Người dùng chốt | Q-05 |
| D-20 | Kho làm đủ: nhà cung cấp, nguyên liệu, định mức, phiếu nhập, kiểm kho (UC-5.4–5.6). | 04/12/2026 | Người dùng chốt | Q-06 |
| D-21 | Không bắt xác minh email khi đăng ký; đăng nhập Google có sẵn. | 04/12/2026 | Người dùng chốt | Q-11 |
| D-22 | Món có các nhóm lựa chọn, mỗi nhóm có số chọn tối thiểu / tối đa và phụ thu. | 04/12/2026 | Người dùng chốt | Q-15 |
| D-23 | Đánh giá: một đánh giá cho cả đơn, trong 7 ngày sau khi hoàn tất. **Hệ thống tự duyệt, không có người duyệt**: từ 3 sao và nhận xét không chứa từ cấm thì hiện ngay và trao thưởng; 1–2 sao hoặc chứa từ cấm thì chưa hiện, vào **danh sách đánh giá cần xử lý** của nhân viên (sửa bởi D-32: 1–2 sao vẫn hiện ngay, chỉ đánh giá chứa từ cấm mới chưa hiện). Nhân viên xử lý sau: cho hiện, giữ ẩn kèm lý do, liên hệ khách, xoá khi khách đồng ý (UC-4.9). Danh sách từ cấm do chủ tiệm cấu hình (UC-7.4). Đánh giá 1–2 sao vẫn được sửa, xoá, đánh giá lại (D-09). (Đánh giá lại sau khi nhân viên xử lý và quà đánh giá lại: xem D-29. Kiểm tra từ cấm trước khi gửi: xem D-30. Hạn 7 ngày và chỉ đánh giá 1–2 sao được sửa: xem D-31.) | 04/12/2026 | Người dùng chốt | Q-19 |
| D-24 | Xử lý sự cố là sổ sự cố gắn với đơn: giao thất bại, sai / thiếu món, món lỗi, khách bom hàng, tiền về cho đơn đã huỷ; nhân viên tạo ticket trên tài khoản khách, khách theo dõi được; có bước kiểm tra sự cố đúng / sai; trạng thái Mới → Đang xử lý → (Chờ chuyển tiền) → Đã giải quyết / Từ chối; xử lý bằng hoàn tiền, giao bù, tặng mã. | 04/12/2026 | Người dùng chốt | Q-22 |
| D-25 | Người giao hàng: tối đa 3 đơn cùng lúc; nhắc nộp tiền khi giữ quá 2.000.000đ; giao lại tối đa 2 lần; khách bom hàng từ 2 lần thì bắt trả trước. Các con số là tham số cấu hình (D-27). | 04/12/2026 | Người dùng chốt | Q-23 |
| D-26 | Phiếu nhập, phiếu kiểm kho **không** có bước "Nháp → chủ tiệm xác nhận": lưu là cộng / điều chỉnh tồn ngay. | 04/12/2026 | Người dùng chốt | Q-24 |
| D-27 | Mọi con số chính sách là **tham số cấu hình** trong UC-7.4, chủ tiệm sửa được trên hệ thống; nhóm chỉnh số thật sau. Giá trị mặc định: giờ nhận đơn 10:30–04:00; phí giao 15.000đ mỗi khu vực; thưởng đánh giá theo giá trị đơn 10.000đ = 1 điểm, cách cố định 10 điểm mỗi đánh giá, không tặng mã kèm; hoàn tiền sự cố bằng điểm 1 điểm = 1.000đ, nhân viên chọn hình thức hoàn theo yêu cầu của khách; nhân viên tặng / nâng cấp mã tối đa 50.000đ mỗi lần, 5 lần mỗi tháng, vượt mức thì chủ tiệm làm. | 04/12/2026 | Người dùng chốt (con số do BA đề xuất) | Q-12, Q-25, Q-26, Q-27 |
| D-28 | Bán tại quầy: tài khoản khách **chỉ dùng để tích điểm**. Đơn quầy gắn tài khoản được cộng điểm theo cách tính chủ tiệm chọn ở UC-7.4 (theo giá trị đơn, hoặc số điểm cố định mỗi đơn), không cần đánh giá. Ở quầy **không áp** khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm (bán theo giá niêm yết) để tránh gian lận. Khách muốn dùng ưu đãi hoặc đổi điểm lấy quà thì tự đặt trên website với hình thức "Tại quán (lấy tại quầy)" (D-11). Đơn quầy vẫn không đánh giá; đơn sàn không tích điểm. | 05/12/2026 | Người dùng chốt | Một phần D-09, D-11 |
| D-29 | Đánh giá lại để nhận quà: đánh giá 1–2 sao vào danh sách để nhân viên xử lý (vẫn hiện trên web, D-32). Nhân viên liên hệ, giải quyết vấn đề, mời khách đánh giá lại và đề xuất quà. Khách **đồng ý** đánh giá lại thì bản mới đi qua hệ thống tự duyệt (D-23); đạt **3–5 sao và không chứa từ cấm** thì hiện và khách nhận quà đánh giá lại. Quà có **2 cách, chủ tiệm chọn ở UC-7.4**: (1) mã / điểm nhân viên tặng hoặc nâng cấp lúc xử lý (UC-4.8), giữ ở trạng thái "Chờ đánh giá lại" đến khi đánh giá lại được duyệt; (2) mức thưởng riêng cho đánh giá lại (điểm, mã kèm tuỳ chọn). Khách **không đồng ý** thì đánh giá vẫn hiện như cũ, không quà, để bảo đảm minh bạch. Mỗi đơn vẫn chỉ nhận thưởng một lần (D-09). Giá trị mặc định đề xuất: cách (1); mức riêng 10 điểm, không kèm mã (D-27). | 05/12/2026 | Người dùng chốt (mặc định do BA đề xuất) | Một phần D-09, D-23 |
| D-30 | Kiểm tra từ cấm **trước khi gửi** đánh giá (UC-4.1) và khi sửa (UC-4.2): có từ cấm thì chưa gửi, hệ thống tô sáng đúng từ bị vướng và cho khách chọn "Sửa lại" (để hiện ngay, nhận thưởng) hoặc "Vẫn gửi" (vào danh sách cần xử lý, chưa thưởng đến khi tiệm cho hiện). Khối chính sách thưởng có lưu ý "Nhận xét chứa từ ngữ không phù hợp sẽ được tiệm xem lại trước khi hiện". **Không công khai** cả danh sách từ cấm. So khớp theo **nguyên từ**, không phân biệt chữ hoa, chữ thường, tránh chặn nhầm. | 05/12/2026 | Người dùng chốt (BA đề xuất) | Một phần D-23 |
| D-31 | Chỉ **đánh giá xấu (1–2 sao)** được sửa, xoá hoặc đánh giá lại, và chỉ trong **7 ngày kể từ khi gửi đánh giá** (tham số cấu hình, mặc định 7 ngày). **Đánh giá tốt (từ 3 sao)** không được sửa, xoá hay đánh giá lại, kể cả khi bị giữ ẩn do từ cấm (khách đã được báo trước khi gửi, D-30). Quá hạn thì đánh giá 1–2 sao giữ nguyên. | 05/12/2026 | Người dùng chốt (mốc tính hạn do BA đề xuất) | Một phần D-09, D-23 |
| D-32 | Đánh giá **1–2 sao** không chứa từ cấm được **hiện ngay** trên web để minh bạch (không thưởng), đồng thời vào danh sách cần xử lý để nhân viên liên hệ. Khách không đồng ý đánh giá lại thì đánh giá vẫn hiện như cũ; khách đánh giá lại thì bản mới hiện thay bản cũ. Chỉ đánh giá chứa từ cấm (khách chọn "Vẫn gửi", D-30) mới chưa hiện cho đến khi nhân viên xem lại. | 05/12/2026 | Người dùng chốt | Một phần D-23, D-29 |

## 2. Cần chốt

Cột **Đề xuất** là gợi ý để nhóm có chỗ bắt đầu, không phải quyết định.

| ID | Câu hỏi | Đề xuất | Liên quan | Nhóm chốt |
|---|---|---|---|---|
| Q-07 | Hosting và môi trường chạy? | Hosting có PHP 8.2, MySQL/MariaDB, HTTPS, chạy được cron. Chưa chọn nhà cung cấp. | Tiêu chí G7.1 | ☐ Chọn: |
| Q-08 | Phải nộp những gì? | Báo cáo BTL theo hướng dẫn trong `../input/`, sơ đồ, bộ ca kiểm thử, mã nguồn, bản chạy demo. | Kế hoạch | ☐ Theo đề xuất · ☐ Khác: |
| Q-09 | Ngôn ngữ giao diện? | Chỉ tiếng Việt. | — | ☐ Theo đề xuất · ☐ Khác: |
| Q-10 | Gửi email bằng dịch vụ nào? | Gmail SMTP với mật khẩu ứng dụng (đang dùng). | UC-1.4, 2.8, 2.11, 4.7 | ☐ Theo đề xuất · ☐ Khác: |
| Q-13 | Cơ sở dữ liệu? | MariaDB / MySQL (XAMPP). | — | ☐ Theo đề xuất · ☐ Khác: |
| Q-14 | Lưu ảnh ở đâu? | Thư mục máy chủ, ngoài Git; Cloudinary là tuỳ chọn. | UC-5.1, 6.6 | ☐ Theo đề xuất · ☐ Khác: |
| Q-16 | Cách nhóm làm việc? | Mỗi lát cắt một nhánh, review trước khi gộp; xem `../planner/ke-hoach.md`. | Kế hoạch | ☐ Theo đề xuất · ☐ Khác: |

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
