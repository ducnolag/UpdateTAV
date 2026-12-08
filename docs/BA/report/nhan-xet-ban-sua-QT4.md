# Nhận xét bản sửa QT-4 của thành viên nhóm

- **Bản được nhận xét:** `QT4_FINAL.docx`, thành viên nhóm gửi ngày 08/12/2026, sửa từ nhận xét cũ.
- **Đối chiếu với:**
  - nhận xét của nhóm trong `Bao-cao-phan-tich-QT1-QT7-1.pdf` (trang 66–86, phần QT-4);
  - các quyết định đã chốt trong [quyet-dinh.md](../decision/quyet-dinh.md), nhất là D-39 đến D-42;
  - nguồn chính [luong-nghiep-vu.md](../../md/luong-nghiep-vu.md).
- **Cách duyệt:** đọc hết 10 đặc tả và 31 hình của bản sửa, so từng use case với bản trong repo.
- **Ảnh minh chứng** để trong thư mục [minh-chung-ban-sua-QT4/](minh-chung-ban-sua-QT4/).
- **Kết luận:** giữ cấu trúc QT-4 hiện tại, lấy 6 điểm của bản sửa (D-73). Mã D-70, D-71, D-72 đã dùng cho quyết định khác (sơ đồ tuần tự; chốt QT-7).

## 1. Nhận xét QT-4 trong file PDF cũ đã xử lý chưa

File PDF là bản cũ. Cả 5 nhận xét đã chốt ở D-39 đến D-42 (06/12/2026), bản hiện tại đã sửa hết.

| Trang | Nhận xét | Bản hiện tại |
|---|---|---|
| 66 | "có gửi liên hệ hay ko" | HĐQT-4 có câu hỏi "Khách có liên hệ tiệm không?" (D-41) |
| 67 | "gửi liên hệ là cũng sẽ gửi email để confirm" | UC-4.4 «include» "Gửi email xác nhận đã nhận liên hệ" qua Gmail (D-41) |
| 70 | Gạch nhánh "gợi ý liên hệ nhân viên trước khi đánh giá" | Đã bỏ (D-40) |
| 82, 84 | "nhân viên không được xoá… chỉ quyền ẩn đánh giá vi phạm" | Nhân viên chỉ ẩn, khách tự xoá (D-39) |
| 86 | UC-4.10 "làm kỹ hơn, chia trường hợp rõ ràng hơn; hoàn trả, bom hàng có liên hệ" | Xử lý theo từng loại sự cố (D-42); D-73 làm kỹ thêm |

Minh chứng: [PDF-cu-trang-66.png](minh-chung-ban-sua-QT4/PDF-cu-trang-66.png), [PDF-cu-trang-70.png](minh-chung-ban-sua-QT4/PDF-cu-trang-70.png), [PDF-cu-trang-82.png](minh-chung-ban-sua-QT4/PDF-cu-trang-82.png), [PDF-cu-trang-86.png](minh-chung-ban-sua-QT4/PDF-cu-trang-86.png)

## 2. Điểm của bản sửa: đã lấy (D-73)

Phần lớn luật bản sửa viết thì repo đã có (ô bẫy chống spam, gửi email lỗi vẫn lưu tin, 1 mã / 30 ngày, 3 lần không liên lạc được…). Sáu điểm dưới đây là chỗ repo còn thiếu hoặc lệch.

| # | Use case | Bản sửa viết | Repo trước khi sửa | Đã sửa trong repo |
|---|---|---|---|---|
| 1 | UC-4.1, UC-4.2 | Lần đầu đánh giá trong 7 ngày từ khi hoàn tất; xoá rồi gửi lại vẫn trong 7 ngày **từ lần gửi đầu, không đặt lại mốc** | Hai use case lệch nhau: UC-4.1 ghi "7 ngày sau khi hoàn tất", UC-4.2 ghi "xoá rồi đánh giá lại được trong hạn 7 ngày", không rõ tính từ mốc nào. Khách có thể xoá rồi gửi lại để kéo dài hạn | Ghi rõ hai mốc; câu hỏi xoá báo hạn cụ thể; UC-4.1 thêm luồng phụ hết hạn; HĐ-4.1 thêm nhánh "Hết hạn" |
| 2 | UC-4.10 | **Còn được hoàn = thực thu − đã hoàn − đang chờ hoàn**, chung mọi ticket của đơn | Chỉ chặn "không lớn hơn số khách đã trả" trong từng ticket; đơn có 2 ticket có thể hoàn quá số đã thu | Thêm quy tắc, tính cả khoản hoàn ở UC-2.16; câu báo mới |
| 3 | UC-4.10, UC-2.19 | Chỉ ghi bom hàng khi xác định lỗi do khách, kèm lý do | Không liên lạc được là ghi bom hàng, kể cả khi lỗi do tiệm ghi sai số hoặc người giao | Nhân viên chọn lỗi do khách hay không; lỗi không do khách thì huỷ đơn, không ghi; mỗi đơn tối đa một lần |
| 4 | UC-4.10 | Chỉ đóng ticket khi đã khắc phục xong; giao bù thất bại thì xử lý tiếp | Giao bù xong là đóng, không có nhánh giao lại / giao bù thất bại | Ticket giữ "Đang xử lý" đến khi khách nhận món; thất bại thì giao bù lại hoặc hoàn tiền; SePay báo lặp không tạo ticket mới, không hoàn trùng |
| 5 | SĐUC-QT4 | Khách hàng và SePay nối vào UC-4.10 | Sơ đồ con UC-4.10 có Khách hàng (theo dõi ticket), SePay (báo tiền về), sơ đồ tổng chỉ nối Nhân viên | Thêm tác nhân SePay; nối Khách hàng, SePay vào UC-4.10; dòng tác nhân QT-4 ghi thêm SePay |
| 6 | UC-4.10 | Sự cố cho cả đơn quầy, đơn sàn, khách không có tài khoản; khách lẻ nhận kết quả qua liên hệ; điểm, ví mã chỉ cho tài khoản; đơn sàn hoàn qua sàn | Ticket chỉ tạo "trên tài khoản khách" | Mở rộng phạm vi; khách không có tài khoản ghi số điện thoại / email trên ticket, chỉ chuyển khoản hoặc giao bù; đơn sàn tiệm không hoàn, ghi kết quả sàn xử lý |

Minh chứng: [UC-4.10-ban-sua.png](minh-chung-ban-sua-QT4/UC-4.10-ban-sua.png), [HD-4.10-ban-sua.png](minh-chung-ban-sua-QT4/HD-4.10-ban-sua.png), [SDUC-QT4-ban-sua.png](minh-chung-ban-sua-QT4/SDUC-QT4-ban-sua.png)

## 3. Điểm không lấy

| # | Phần | Bản sửa | Vì sao không lấy |
|---|---|---|---|
| 1 | UC-4.5, HĐ-4.5 | Bình luận hiện ngay; chủ tiệm ẩn / xoá; HĐ-4.5 chỉ còn "Xem tin tức" | Ngược D-56, D-62: tiệm không xoá bình luận; có kiểm tra từ cấm, "Sửa lại / Vẫn gửi"; khách tự sửa, xoá. Sơ đồ mất phần gửi, sửa, xoá bình luận |
| 2 | Danh sách use case | Không có UC-4.11 Quản lý tin tức và bình luận | Chính bản sửa QT-6 lần 2 của nhóm đã chuyển phần này sang QT-4 (D-68) |
| 3 | Mã quyết định | Ghi D-58, D-54–D-59 với nghĩa khác | Ở sổ quyết định của nhóm, D-58 là sơ đồ UC-6.5, D-54 là QT-2. Chép vào sẽ dẫn sai |
| 4 | HĐQT-4 | Chuỗi câu hỏi "Nhu cầu…?", nhánh nào cũng kết thúc riêng | Mất luồng chính: từ cấm → tự duyệt theo sao → 1–2 sao thì liên hệ → đánh giá lại → nhận thưởng → đổi điểm |
| 5 | Mọi use case | Vẽ cả HĐ và TT cho từng use case; đặc tả viết gọn | Ngược QUY-TAC và D-70. Đặc tả mất đường dẫn trang, câu báo cụ thể; không có gì mới để lấy |
| 6 | Tên hệ thống | "Hệ thống Tiệm Ăn Vặt Ngon Nhất Thế Giới" | Tên dùng chung là "Hệ thống Tiệm Ăn Vặt" |

Minh chứng: [HDQT-4-ban-sua.png](minh-chung-ban-sua-QT4/HDQT-4-ban-sua.png), [HD-4.5-ban-sua.png](minh-chung-ban-sua-QT4/HD-4.5-ban-sua.png)

## 4. Đã sửa trong repo

- [luong-nghiep-vu.md](../../md/luong-nghiep-vu.md):
  - mô tả QT-4: tác nhân thêm SePay; bước 3 (hạn đánh giá), bước 6 (phạm vi sự cố, đóng khi khắc phục xong); điểm rẽ nhánh thêm 3 ý; HĐQT-4 bước xử lý sự cố;
  - SĐUC-QT4 nối Khách hàng, SePay vào UC-4.10;
  - UC-4.1 (đặc tả, HĐ-4.1, TT-4.1), UC-4.2 (sơ đồ con, đặc tả, HĐ-4.2): hạn 7 ngày tính từ lần gửi đầu;
  - UC-4.10: sơ đồ con, đặc tả viết lại theo 6 điểm, HĐ-4.10 thêm nhánh lỗi do khách, giao lại / giao bù thất bại, đơn sàn;
  - UC-2.19 (QT-2, chưa chốt): sơ đồ con, đặc tả, HĐ-2.19, TT-2.19 chỉ ghi bom hàng khi lỗi do khách;
  - sửa ghi chú UC-4.11 "Chuyển từ QT-6 (UC-4.11 cũ)" thành "(UC-6.5 cũ)".
- [quyet-dinh.md](../decision/quyet-dinh.md): thêm D-73.
- [1-tai-lieu.md](../output/1-tai-lieu.md): tác nhân QT-4, bước 3 và 6, UC-2.19, UC-4.1, UC-4.2, UC-4.10.
- Sơ đồ `.drawio` vẽ lại bằng công cụ: HĐQT-4, SĐUC-QT4, UC-4.1, HĐ-4.1, TT-4.1, UC-4.2, HĐ-4.2, UC-4.10, HĐ-4.10, UC-2.19, HĐ-2.19, TT-2.19.
- [Bao-cao-phan-tich-QT1-QT7.pdf](Bao-cao-phan-tich-QT1-QT7.pdf) xuất lại. File Word **chưa sửa**.
- Không đụng QT-1, QT-3, QT-6 (đã chốt).

## 5. Việc cần nhóm quyết

Không có câu hỏi mở. Ba điểm BA tự chọn khi viết, nhóm xem lại nếu muốn khác:
- khách không có tài khoản chỉ được hoàn bằng chuyển khoản hoặc giao bù (không hoàn tiền mặt tại quầy);
- đơn sàn: tiệm không hoàn, chỉ ghi kết quả sàn đã xử lý vào kết luận ticket;
- "lỗi do khách" do nhân viên chọn khi kết thúc đơn, gồm: từ chối nhận đơn COD, không liên lạc được dù số điện thoại đúng.
- Câu chuyện người dùng và ca kiểm thử UC-4.10 trong [2-trien-khai.md](../output/2-trien-khai.md) (đang "chờ nhóm chốt") chưa cập nhật theo D-73.

## 6. Rà đồng nhất QT-4 sau khi sửa (D-74)

Sau D-73, rà lại phần tổng, sơ đồ tổng và từng use case con của QT-4, sửa thêm 8 chỗ:

| # | Chỗ | Đã sửa |
|---|---|---|
| 1 | HĐ-4.5 | Khách chưa đăng nhập thì đăng nhập bằng mật khẩu hoặc Google (UC-1.2 hoặc UC-1.3); trước chỉ ghi UC-1.2 |
| 2 | Tác nhân QT-4 | Thêm Khách vãng lai (đã có trong SĐUC-QT4, UC-4.4, UC-4.5) |
| 3 | UC-4.6 | Nút "Ghi nhận sự cố" đổi thành "Tạo ticket" như UC-4.10 |
| 4 | UC-4.8, UC-4.9 | Hết hạn đánh giá lại mà khách chưa làm: tự đóng việc, huỷ quà đang giữ chờ; HĐ-4.9 thêm nhánh |
| 5 | UC-4.8 | Thêm câu báo khi khách đã nhận mã tặng trong 30 ngày; HĐ-4.8, TT-4.8 thêm nhánh |
| 6 | HĐQT-4 | Thêm nhánh khách tự xoá đánh giá |
| 7 | SĐUC-QT4 | Tên UC-4.2, UC-4.8, UC-4.10 ghi đúng tên chuẩn |
| 8 | UC-4.7, TT-4.7, HĐQT-4 | Gửi email tới địa chỉ ghi trên ticket của khách không có tài khoản; HĐQT-4 có lối vào thẳng xử lý sự cố cho đơn quầy, đơn sàn, đơn giao thất bại |
