# Nhận xét bản sửa QT-7 của thành viên nhóm

- **Bản được nhận xét:** `QT7_FINAL.docx`, thành viên nhóm gửi ngày 08/12/2026, sửa từ nhận xét cũ.
- **Đối chiếu với:**
  - nhận xét của nhóm trong `Dat.pdf` (trang 109–122, phần QT-7);
  - các quyết định đã chốt trong [quyet-dinh.md](../decision/quyet-dinh.md), nhất là D-55;
  - nguồn chính [luong-nghiep-vu.md](../../md/luong-nghiep-vu.md).
- **Cách duyệt:** đọc hết 11 đặc tả và 31 hình của bản sửa, so từng use case với bản trong repo.
- **Ảnh minh chứng** để trong thư mục [minh-chung-ban-sua-QT7/](minh-chung-ban-sua-QT7/).
- **Kết luận:** giữ cấu trúc QT-7 hiện tại, lấy 7 điểm hay của bản sửa (D-69).

## 1. Nhận xét QT-7 trong Dat.pdf đã xử lý chưa

Dat.pdf là bản cũ. Cả 9 nhận xét đã chốt ở D-55 (07/12/2026), bản hiện tại đã sửa hết.

| Trang | Nhận xét | Bản hiện tại |
|---|---|---|
| 109 | "kiểm tra lại nội dung gateway": hình thoi không ghi câu hỏi | Hình thoi ghi câu hỏi, ví dụ "Thao tác có nhắm vào chính tài khoản của mình không?" |
| 110 | "Phản hồi dữ liệu qua API" | UC-7.9 đã đổi tên |
| 110, 117 | Gạch tác nhân "Bộ lập lịch"; "Sao lại người lập lịch" | Bỏ tác nhân; "Sao lưu theo lịch" là «extend» của UC-7.7 |
| 112 | "Thêm role sao lại có người giao hàng", tác nhân không đồng nhất | Đổi tên "Gán vai trò", chỉ Chủ tiệm là tác nhân |
| 113 | UC-7.3 "Có cả nhân viên" | Nhân viên tìm, xem khách |
| 116 | UC-7.6 "tại sao ko được nối?" | Nhân viên nối vào "Thao tác quản trị", «include» "Ghi nhật ký" |
| 118 | UC-7.8 "Có cả hệ thống ngoài, phải có liên kết 2 tác nhân" | Ứng dụng ngoài nối vào "Quản lý khoá API" |
| 119 | "hành động là Phản hồi" | Như trang 110 |

Minh chứng: [Dat-trang-110.png](minh-chung-ban-sua-QT7/Dat-trang-110.png), [Dat-trang-112.png](minh-chung-ban-sua-QT7/Dat-trang-112.png), [Dat-trang-118.png](minh-chung-ban-sua-QT7/Dat-trang-118.png)

## 2. Điểm hay của bản sửa: đã lấy (D-69)

Bảy điểm này bản repo còn thiếu, phần lớn về an toàn dữ liệu.

| # | Use case | Bản sửa viết | Đã sửa trong repo |
|---|---|---|---|
| 1 | UC-7.10 Xuất CSV | Chống CSV Injection: ô văn bản bắt đầu bằng =, +, -, @ phải xử lý. Nếu không, mở file bằng Excel thì công thức khách nhập (ví dụ ở ghi chú đơn) sẽ chạy | Thêm quy tắc: thêm dấu ' trước ô đó; ô có dấu phẩy, nháy, xuống dòng bọc nháy kép; không xuất mật khẩu, mã xác thực, khoá API |
| 2 | UC-7.9 API | Không trả tên, số điện thoại, email, địa chỉ chi tiết, ghi chú trong JSON đơn; chỉ nhận GET (405); tham số sai 400; không có đối tượng 404 | Thêm quy tắc, luồng phụ; HĐ-7.9 thêm nhánh 405, 400, 404; TT-7.9 ghi chú thêm |
| 3 | UC-7.7 Sao lưu, khôi phục | Không chạy chồng tác vụ; bật bảo trì, khoá ghi khi khôi phục; lỗi thì giữ bảo trì | Thêm vào đặc tả; HĐ-7.7 thêm cổng "Có tác vụ khác đang chạy không?", bước bật / tắt bảo trì |
| 4 | UC-7.5 Thống kê | Ghi công thức doanh thu, tỉ lệ huỷ, giá vốn, lãi gộp; lỗi truy vấn thì báo lỗi, không trả 0 | Thêm công thức; thêm luồng phụ lỗi tải số liệu và món chưa có định mức |
| 5 | UC-7.6 Nhật ký | Không ghi mật khẩu, token, khoá gốc vào nhật ký | Thêm quy tắc |
| 6 | UC-7.3 Khách hàng | Nhân viên không thấy email, số liệu tài chính của khách | Nhân viên thấy email che bớt (như UC-3.1), không thấy tổng chi tiêu, liên kết Google |
| 7 | UC-7.11 Tổng quan | Mỗi vai trò thấy ô riêng: bán hàng thấy đơn, liên hệ; kho thấy nguyên liệu dưới mức | Thêm tác nhân Nhân viên kho (UC-7.11, SĐUC-QT7); đặc tả chia ô theo vai trò |

## 3. Điểm không lấy

| # | Phần | Bản sửa | Vì sao không lấy |
|---|---|---|---|
| 1 | UC-7.1, UC-7.2 | Gộp thành "UC-7.1–7.2 Quản lý nhân viên và phân quyền" | Ngược D-55: "Gán vai trò" là use case riêng. Mã dạng "7.1–7.2" phá cách đánh số. Sơ đồ tổng còn thêm use case không mã "CLI: khởi tạo / phục hồi Chủ tiệm" |
| 2 | HĐQT-7 | Sơ đồ chung: "Tiếp nhận yêu cầu → Được phép? → Thực hiện nghiệp vụ (UC-7.1–7.11) → Xử lý thành công?" | Không còn là quy trình: mất thứ tự việc (tạo chủ tiệm bằng lệnh → cấu hình → tạo nhân viên…) và hai điểm rẽ nhánh bắt buộc (tự khoá / hạ quyền / xoá chính mình; khôi phục ghi đè) |
| 3 | Mọi use case | Vẽ cả HĐ và TT cho từng use case | Ngược QUY-TAC: thêm / sửa / xoá đơn giản dùng HĐ-MAU, TT-MAU. Các sơ đồ gần giống nhau, chỉ có câu hỏi kỹ thuật "Được phép? / Đọc được? / Lưu thành công?", mất rẽ nhánh nghiệp vụ (email trùng, tự khoá mình, xoá người đã có đơn) |
| 4 | Đặc tả | Viết chung: "Tác nhân chọn thao tác, nhập dữ liệu và xác nhận"; quy tắc dồn một đoạn nhiều dấu "/" | Mất đường dẫn trang, ô nhập, câu báo lỗi cụ thể; khó dùng để code và kiểm thử |
| 5 | UC-7.7 | Chủ tiệm làm sao lưu, khôi phục; chạy thử trên môi trường riêng, hậu kiểm | Ngược D-55: Người vận hành máy chủ làm bằng lệnh. Môi trường riêng cần CSDL thứ hai, quá nặng cho prototype. Chỉ lấy ý "không chạy chồng" và "bảo trì" |
| 6 | SĐUC-QT7 | Ứng dụng ngoài không nối với UC-7.8; Gán vai trò gộp mất (không còn «extend») | Làm sai lại đúng chỗ nhóm đã nhận xét ở Dat.pdf trang 118 (D-55) |

Minh chứng: [SDUC-QT7-ban-sua.png](minh-chung-ban-sua-QT7/SDUC-QT7-ban-sua.png), [HDQT-7-ban-sua.png](minh-chung-ban-sua-QT7/HDQT-7-ban-sua.png), [HD-7.1-7.2-ban-sua.png](minh-chung-ban-sua-QT7/HD-7.1-7.2-ban-sua.png), [HD-7.7-ban-sua.png](minh-chung-ban-sua-QT7/HD-7.7-ban-sua.png)

## 4. Đã sửa trong repo

- [luong-nghiep-vu.md](../../md/luong-nghiep-vu.md):
  - đặc tả UC-7.3, UC-7.5, UC-7.6, UC-7.7, UC-7.9, UC-7.10, UC-7.11 thêm 7 điểm ở mục 2;
  - HĐ-7.7, HĐ-7.9, TT-7.9 thêm nhánh tương ứng;
  - UC-7.11, SĐUC-QT7 thêm tác nhân Nhân viên kho;
  - mô tả QT-7: dòng tác nhân ghi thêm Nhân viên kho và Người vận hành máy chủ (trước thiếu dù sơ đồ đã có); bước 6, HĐQT-7 ghi mỗi vai trò thấy ô riêng, khôi phục có bật bảo trì.
- [quyet-dinh.md](../decision/quyet-dinh.md): thêm D-69.
- [1-tai-lieu.md](../output/1-tai-lieu.md): tác nhân QT-7, bước 6, tóm tắt 7 use case.
- Sơ đồ `.drawio` vẽ lại bằng công cụ: HĐQT-7, SĐUC-QT7, UC-7.11, HĐ-7.7, HĐ-7.9, TT-7.9.
- [Bao-cao-phan-tich-QT1-QT7.pdf](Bao-cao-phan-tich-QT1-QT7.pdf) xuất lại. File Word **chưa sửa**.

## 5. Việc cần nhóm quyết

Không có câu hỏi mở. Hai điểm BA tự chọn khi viết, nhóm xem lại nếu muốn khác:
- CSV Injection xử lý bằng cách thêm dấu ' trước ô (cách phổ biến, Excel hiện đúng chữ);
- giá vốn tính từ định mức nguyên liệu lúc bán; món chưa khai báo định mức thì ghi "chưa đủ dữ liệu".
