# 07. Kế hoạch đề xuất

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất (không có ngày; mọi mốc thời gian nếu thêm phải ghi "gợi ý") | Ngày: 2026-12-01

## 1. Nguyên tắc

- Làm theo lát cắt dọc: mỗi lát chạy được từ giao diện đến CSDL và có thể thử tay, thay vì làm hết CSDL rồi mới làm giao diện.
- Chốt các câu hỏi chặn ở `05-cau-hoi-can-chot.md` (Q-01, Q-03, Q-04, Q-05, Q-07, Q-13) trước lát 0.
- Mỗi lát xong thì cập nhật tài liệu liên quan và để nhóm thử trước khi sang lát sau.
- Luồng P2/P3 trong `02-luong-nghiep-vu.md` chỉ bắt đầu khi P1 của lát liên quan đã chạy ổn.

## 2. Thứ tự lát cắt (gợi ý)

| Lát | Nội dung | Luồng | Ghi chú |
|---|---|---|---|
| 0 | Khung dự án: cấu trúc thư mục, cấu hình môi trường, kết nối CSDL, lược đồ khởi tạo, xử lý lỗi, log, kiểm tra môi trường | NFR-07, NFR-15, NFR-21 | Chọn công nghệ (Q-01, Q-13) xong mới làm |
| 1 | Tài khoản và phân quyền cơ bản: đăng ký, đăng nhập, quên mật khẩu, tạo chủ tiệm bằng lệnh | F-01, F-02, F-04, F-22 | Có CSRF, phiên an toàn từ đầu |
| 2 | Thực đơn: danh mục, danh sách, tìm kiếm, chi tiết, lựa chọn; quản trị món và danh mục | F-07 | Dữ liệu mẫu thật từ chủ tiệm |
| 3 | Giỏ hàng, đặt hàng, thanh toán COD, trang đơn của khách | F-08, F-09, F-10 (COD), F-14 | Cấu hình khu vực/giờ/phí (F-25) đi kèm |
| 4 | Xử lý đơn ở quản trị: danh sách, chuyển trạng thái, huỷ, thông báo đơn mới, email | F-12, F-15 | Từ đây shop có thể vận hành thử |
| 5 | Chuyển khoản: QR tĩnh và xác nhận tay, hạn thanh toán, hoàn tiền | F-10, F-11 | VietQR tự động ở lát sau nếu chốt |
| 6 | Mã giảm giá và khuyến mãi | F-16 | Cần thử đồng thời lượt mã cuối (NFR-17) |
| 7 | Bán tại quầy, in hoá đơn, thống kê, nhật ký, sao lưu | F-19, F-27, F-26, F-28, F-29 | |
| 8 | Thành viên, điểm, đánh giá, sổ địa chỉ, Google | F-17, F-18, F-06, F-03, F-05 | |
| 9 | Kênh sàn, kho, nội dung, trợ lý, giao diện, shipper (tuỳ chọn) | F-20, F-21, F-23, F-24, F-25, F-13 | Theo nhu cầu chủ tiệm |

Lát 0-4 tạo ra một cửa hàng bán được COD; đó là mốc "phát hành thử" gợi ý.

## 3. Định nghĩa hoàn thành (cho mỗi lát)

- [ ] Mọi luồng P1 của lát chạy được từ đầu đến cuối bằng tay, gồm các ngoại lệ đã liệt kê.
- [ ] Quy tắc R-xx liên quan được cài đặt và có ít nhất một ca thử chứng minh.
- [ ] Không có SQL nối chuỗi từ dữ liệu người dùng; dữ liệu in ra đã escape; mọi POST có CSRF.
- [ ] Không có lỗi ghi vào log khi chạy luồng chính.
- [ ] Đã thử trên màn hình điện thoại và máy tính.
- [ ] Tài liệu (thư mục này và README gốc) khớp với cái đã làm.
- [ ] Đã được một người khác trong nhóm xem hoặc thử.

## 4. Mẫu checklist cho mỗi luồng

Sao chép khối này khi bắt đầu một luồng F-xx.

```
Luồng: F-__  Tên: ______________   Người làm: ______   Trạng thái: chưa làm / đang làm / xong
- [ ] Thiết kế: đọc F-__ và các R-__ liên quan; ghi chú điều chỉnh (nếu có) vào tài liệu
- [ ] Câu hỏi mở của luồng đã được nhóm chốt (ghi Q-__ và kết quả)
- [ ] CSDL: bảng/cột/chỉ mục/khoá duy nhất cần thiết; script khởi tạo cập nhật
- [ ] Mã: lớp xử lý nghiệp vụ, truy cập dữ liệu, giao diện, route, phân quyền
- [ ] Kiểm tra dữ liệu vào, thông báo lỗi tiếng Việt rõ nghĩa
- [ ] Đồng thời và lặp: thao tác bấm hai lần/hai người cùng lúc cho kết quả đúng (nếu luồng ghi tiền, mã, tồn)
- [ ] Kiểm thử tay: ghi các bước và kết quả mong đợi (thành công + từng ngoại lệ)
- [ ] Nhật ký thao tác (nếu là thao tác quản trị)
- [ ] Tài liệu: cập nhật 02/03/04 nếu hành vi khác đề xuất; đổi trạng thái mục thành "Đã chốt" khi nhóm đồng ý
```
