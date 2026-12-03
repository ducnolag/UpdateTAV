# Kế hoạch làm việc

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất (ngày tháng, người phụ trách do nhóm điền; không có mốc nào là bắt buộc) | Ngày: 2026-12-01

Nguồn việc: `../output/1-tai-lieu.md` (use case, sơ đồ) · `../output/2-trien-khai.md` (story, kiểm thử) · `../output/dau-viec.md` (phân công chi tiết) · `../decision/quyet-dinh.md` (quyết định).

## 1. Giai đoạn

| Giai đoạn | Việc | Đầu ra | Bắt đầu | Kết thúc | Phụ trách | Trạng thái |
|---|---|---|---|---|---|---|
| G1. Chốt yêu cầu | Trả lời các câu hỏi Q-xx | `decision/quyet-dinh.md` không còn câu chặn việc | | | | ☐ |
| G2. Tài liệu | Đặc tả 67 use case, vẽ sơ đồ, thiết kế giao diện và CSDL (chi tiết: `ke-hoach-so-do-thiet-ke.md`) | File `.drawio` trong `docs/business/process/`, `docs/design/ui/`; `docs/design/csdl/*.md` | | | | ☐ |
| G3. Viết story còn thiếu | Story cho 13 use case mới | `2-trien-khai.md` không còn use case thiếu story | | | | ☐ |
| G4. Triển khai | Code theo lát cắt (mục 2) | Story cần làm đạt hết ca kiểm thử | | | | ☐ |
| G5. Kiểm thử tổng | Chạy lại toàn bộ ca kiểm thử | Bảng kết quả kiểm thử cho báo cáo | | | | ☐ |
| G6. Báo cáo và nộp | Viết báo cáo, xuất Word, chuẩn bị demo, đưa lên hosting | Thư mục `../nop/` đầy đủ | | | | ☐ |

G2 và G3 làm song song được. G4 chỉ bắt đầu một lát khi các câu hỏi liên quan đến lát đó đã chốt.

## 2. Thứ tự lát cắt (gợi ý)

Mỗi lát chạy được từ giao diện tới CSDL và thử tay được ngay. Làm xong lát trước mới sang lát sau.

| Lát | Nội dung | Use case | Câu hỏi cần chốt trước |
|---|---|---|---|
| 0 | Nền tảng kỹ thuật theo tiêu chí đồ án: Composer, PHPMailer, captcha, đóng kết nối CSDL, truyền tham số SQL có kiểu, `.htaccess` | — | Q-13 |
| 1 | Tài khoản và phân quyền 4 vai trò | UC-1.1–1.7, 7.1, 7.2 | Q-11 |
| 2 | Thực đơn: danh mục, món, tuỳ chọn, xem và tìm món | UC-5.3, 5.1, 2.1, 2.9 | Q-15, Q-17 |
| 3 | Giỏ hàng, đặt hàng, COD, đơn của khách, cấu hình khu vực và phí giao | UC-2.2, 2.4, 2.3, 2.6, 2.12–2.14, 7.4 | Q-05, Q-12, Q-18 |
| 4 | Xử lý đơn, người giao hàng, thông báo trạng thái, trang tổng quan | UC-2.15, 2.18–2.21, 2.11, 7.11 | Q-23 |
| 5 | Thanh toán online, xác nhận giao dịch, hoàn tiền | UC-2.5, 2.7, 2.8, 2.16, 2.17 | — |
| 6 | Ưu đãi: khuyến mãi, mã giảm giá, hạng thành viên, flash sale, đổi điểm | UC-6.1–6.4, 4.3 | Q-18 |
| 7 | Bán tại quầy và kênh sàn | UC-3.1, 3.2, 3.3 | — |
| 8 | Sau bán và chăm sóc khách hàng | UC-4.1, 4.2, 4.4, 4.6–4.10 | Q-19, Q-22 |
| 9 | Kho đầy đủ | UC-5.2, 5.4–5.7 | Q-06, Q-20, Q-21 |
| 10 | Nội dung và quản trị còn lại | UC-6.5–6.8, 2.10, 4.5, 7.3, 7.5–7.10 | Q-14 |

**Mốc gợi ý:** xong lát 0–4 là cửa hàng bán được đơn COD có người giao → chạy thử nội bộ.

## 3. Phân công theo quy trình

| Quy trình | Người phụ trách | Đặc tả + sơ đồ | Code | Kiểm thử chéo (người khác) |
|---|---|:-:|:-:|---|
| QT-1 Tài khoản và truy cập | | ☐ | ☐ | |
| QT-2 Bán hàng online | | ☐ | ☐ | |
| QT-3 Bán tại quầy và kênh sàn | | ☐ | ☐ | |
| QT-4 Sau bán và chăm sóc khách hàng | | ☐ | ☐ | |
| QT-5 Vận hành kho và sản phẩm | | ☐ | ☐ | |
| QT-6 Khuyến mãi và nội dung | | ☐ | ☐ | |
| QT-7 Quản trị hệ thống | | ☐ | ☐ | |

Gợi ý: QT-2 nhiều việc nhất (16 use case), nên chia cho 2 người hoặc ghép với QT-3.

## 4. Nhịp làm việc (gợi ý)

- Chu kỳ 1 tuần: đầu tuần chọn việc từ `dau-viec.md`, cuối tuần demo lát vừa xong và cập nhật ☑.
- Mỗi lát một nhánh Git, có người review trước khi gộp (Q-16).
- Việc bị chặn vì chưa chốt câu hỏi: ghi vào `decision/quyet-dinh.md`, làm việc khác trong lúc chờ.

## 5. Định nghĩa hoàn thành (mỗi lát)

- [ ] Mọi use case của lát chạy được từ đầu đến cuối bằng tay, gồm các trường hợp đặc biệt đã liệt kê.
- [ ] Đạt hết ca kiểm thử của các story trong lát (`2-trien-khai.md` mục 4).
- [ ] Không có SQL nối chuỗi từ dữ liệu người dùng; dữ liệu in ra đã escape; mọi POST có CSRF.
- [ ] Không có lỗi mới trong log khi chạy luồng chính.
- [ ] Đã thử trên điện thoại và máy tính.
- [ ] Sơ đồ và đặc tả khớp với cái đã làm.
- [ ] Một người khác trong nhóm đã xem hoặc thử lại.

## 6. Mẫu checklist cho mỗi use case

```
Use case: UC-__  Tên: ______________   Người làm: ______   Trạng thái: chưa làm / đang làm / xong
- [ ] Đọc mô tả UC trong 1-tai-lieu.md; câu hỏi liên quan đã chốt (ghi Q-__ → D-__)
- [ ] Vẽ sơ đồ theo cột "Yêu cầu tài liệu" (hoạt động / tuần tự)
- [ ] CSDL: bảng, cột, chỉ mục, khoá duy nhất cần thiết; script khởi tạo cập nhật
- [ ] Code: route, controller, service, repository, giao diện, phân quyền
- [ ] Kiểm tra dữ liệu vào, thông báo lỗi tiếng Việt rõ nghĩa
- [ ] Bấm hai lần / hai người cùng lúc cho kết quả đúng (nếu ghi tiền, mã, tồn, suất)
- [ ] Chạy các ca KT-__ của story, đánh ☑ / ☒
- [ ] Nhật ký thao tác (nếu là thao tác quản trị)
```
