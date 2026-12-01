# 05. Câu hỏi cần chốt (Q-xx)

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Cần chốt (chưa mục nào được quyết) | Ngày: 2026-12-01

Cột "Mặc định đề xuất" là gợi ý của người viết để nhóm có chỗ bắt đầu, không phải quyết định. Cột "Ai quyết" cũng là đề xuất. Khi chốt, ghi vào cột cuối: người quyết, ngày, lựa chọn.

## Bảng tóm tắt

| ID | Câu hỏi | Mặc định đề xuất | Ai quyết (đề xuất) | Kết quả |
|---|---|---|---|---|
| Q-01 | Framework hay PHP thuần? | Tuỳ năng lực nhóm, xem chi tiết | Cả nhóm | (chưa chốt) |
| Q-02 | Có vai trò shipper không? | Chưa có ở bản đầu | Chủ tiệm + nhóm | (chưa chốt) |
| Q-03 | Lưu giỏ ở session, CSDL hay cookie? | Session cho khách + CSDL cho thành viên | Nhóm | (chưa chốt) |
| Q-04 | Phương thức thanh toán nào ở bản đầu? | COD + QR tĩnh; VietQR tự động ở P2 | Chủ tiệm + nhóm | (chưa chốt) |
| Q-05 | Khách vãng lai có được đặt hàng không? | Không, phải đăng nhập | Chủ tiệm | (chưa chốt) |
| Q-06 | Có kho nguyên liệu trong bản 1 không? | Không, làm ở P3 | Chủ tiệm | (chưa chốt) |
| Q-07 | Hosting và môi trường chạy? | Chưa chọn | Nhóm + chủ tiệm | (chưa chốt) |
| Q-08 | Có báo cáo hay tài liệu nào phải nộp/lưu không? | Chưa rõ | Cả nhóm | (chưa chốt) |
| Q-09 | Ngôn ngữ giao diện? | Chỉ tiếng Việt | Chủ tiệm | (chưa chốt) |
| Q-10 | Gửi email bằng dịch vụ nào? | Dịch vụ SMTP có sẵn | Nhóm | (chưa chốt) |
| Q-11 | Xác minh email và đăng nhập Google? | Không xác minh bắt buộc; Google ở P2 | Nhóm | (chưa chốt) |
| Q-12 | Giờ nhận đơn, khu vực giao, phí giao? | Chủ tiệm cung cấp số thật | Chủ tiệm | (chưa chốt) |
| Q-13 | Cơ sở dữ liệu nào? | MariaDB/MySQL | Nhóm | (chưa chốt) |
| Q-14 | Lưu ảnh ở đâu? | Thư mục máy chủ, ngoài Git | Nhóm | (chưa chốt) |
| Q-15 | Cấu trúc lựa chọn của món? | Nhóm lựa chọn có min/max và phụ thu | Nhóm | (chưa chốt) |
| Q-16 | Cách nhóm làm việc: nhánh, review, ngôn ngữ mã? | Nhánh theo luồng, review trước khi gộp | Cả nhóm | (chưa chốt) |

## Chi tiết

### Q-01. Framework hay PHP thuần
| Lựa chọn | Ưu | Nhược |
|---|---|---|
| PHP thuần, tự tổ chức theo lớp | Hiểu rõ từng phần, không phụ thuộc, ít thứ phải học | Phải tự viết định tuyến, kiểm tra dữ liệu, bảo mật cơ bản; dễ lệch kiểu mã giữa các người |
| Framework PHP phổ biến | Có sẵn định tuyến, ORM, bảo mật, kiểm thử; cộng đồng lớn | Phải học; hosting rẻ có thể khó cài; dễ bị che mất cách hoạt động |
| Ngôn ngữ/stack khác | Tuỳ năng lực | Đổi hẳn công nghệ, hosting khác |

Mặc định đề xuất: chọn theo thứ mà cả nhóm đều đọc và sửa được; chưa có lý do kỹ thuật bắt buộc hướng nào. Ảnh hưởng: NFR-16, `07-ke-hoach-de-xuat.md`.

### Q-02. Vai trò shipper
- Có: thêm trạng thái giao, phân đơn, thu hộ COD, đối soát (F-13); nhiều việc hơn, nhiều rủi ro tiền mặt.
- Không: nhân viên quầy hoặc chủ tiệm tự giao rồi bấm "hoàn tất"; đơn giản, ít trạng thái.
- Mặc định đề xuất: không ở bản đầu, thiết kế trạng thái đơn để thêm sau được.

### Q-03. Lưu giỏ hàng
| Lựa chọn | Ưu | Nhược |
|---|---|---|
| Chỉ session | Đơn giản | Mất khi hết phiên, không giữ giữa thiết bị |
| Session (khách) + CSDL (thành viên) + gộp khi đăng nhập | Giỏ theo tài khoản, khách vẫn dùng được | Cần luật gộp, giới hạn dòng |
| Cookie/localStorage phía client | Không tốn máy chủ | Dễ bị sửa, không dùng được khi tắt JS, vẫn phải kiểm tra lại phía máy chủ |
Dù chọn gì: R-01 (không lưu giá, không tin giá). Mặc định đề xuất: dòng thứ hai.

### Q-04. Thanh toán
- COD: luôn có.
- QR tĩnh + xác nhận tay: dễ, không cần đối tác; nhân viên phải đối chiếu.
- VietQR + dịch vụ báo biến động số dư: tự động hơn; phụ thuộc dịch vụ bên thứ ba, cần kiểm thử với giao dịch thật (Chưa kiểm chứng).
- Cổng (VNPAY, MoMo...): tự động; cần đăng ký, thường chỉ kiểm thử được bằng sandbox khi chưa có hợp đồng.
- Mặc định đề xuất: COD + QR tĩnh ở bản đầu, thêm VietQR ở P2. Câu hỏi con: hạn thanh toán, tiền dư/thiếu, đổi phương thức sau khi đặt.

### Q-05. Khách vãng lai đặt hàng
- Bắt buộc đăng nhập: giảm đơn rác, theo dõi đơn dễ, có điểm; nhưng thêm bước cản trở.
- Cho đặt không tài khoản: nhanh; cần cách tra cứu đơn (mã + điện thoại), chống spam.
- Mặc định đề xuất: bắt buộc đăng nhập ở bản đầu.

### Q-06. Kho nguyên liệu
- Có trong bản 1: có giá vốn và cảnh báo hết; tốn công nhập định mức, dữ liệu phải đều đặn mới có ý nghĩa.
- Để sau: bản 1 gọn hơn; trạng thái "tạm hết" đặt tay.
- Mặc định đề xuất: để sau (P3); chủ tiệm cho biết có thật sự cần giá vốn không.

### Q-07. Hosting
- Chưa biết loại hosting (chia sẻ có cPanel, VPS, hay chạy tại tiệm). Ảnh hưởng: phiên bản PHP, extension, cron, quyền chạy lệnh, cấu hình web server (Apache hay Nginx), HTTPS, sao lưu.
- Cần chủ tiệm/nhóm cho biết ngân sách và tên miền.

### Q-08. Báo cáo, tài liệu phải nộp
- Có tài liệu, báo cáo hoặc sản phẩm nào phải bàn giao cho một bên khác không, định dạng gì, hạn nào? Hiện chưa có thông tin nên không giả định.
- Mặc định đề xuất: không giả định gì; chỉ duy trì tài liệu trong thư mục này và README.

### Q-09. Ngôn ngữ
- Chỉ tiếng Việt (đơn giản) hay chuẩn bị dịch (tách chuỗi chữ)? Mặc định đề xuất: chỉ tiếng Việt, mã hoá UTF-8 toàn bộ.

### Q-10. Email
- Cần email cho xác nhận đơn và quên mật khẩu. Lựa chọn: SMTP của nhà cung cấp email có sẵn (hạn mức gửi, mật khẩu ứng dụng), dịch vụ gửi thư chuyên dụng, hoặc tạm bỏ email xác nhận đơn. Gửi phải không chặn phản hồi cho khách.

### Q-11. Xác minh email và Google
- Có bắt xác minh email trước khi đặt không (thêm bước, thêm email)? Có làm đăng nhập Google không (cần cấu hình bên Google, luật gộp tài khoản trùng email)?
- Mặc định đề xuất: không xác minh bắt buộc; Google ở P2.

### Q-12. Thông tin vận hành thật
- Giờ nhận đơn (có qua nửa đêm không), danh sách khu vực giao và phí từng khu vực, hạn thanh toán, tỉ lệ tích điểm, danh sách hạng, phí % của từng sàn. Chủ tiệm phải cung cấp; không tự suy ra.

### Q-13. Cơ sở dữ liệu
- MariaDB/MySQL (phổ biến trên hosting) hay loại khác. Cần hỗ trợ giao dịch và khoá dòng. Mặc định đề xuất: MariaDB/MySQL với bảng InnoDB, mã hoá `utf8mb4`.

### Q-14. Lưu ảnh
- Thư mục máy chủ không đưa vào Git (cần cơ chế chia sẻ ảnh giữa các máy và sao lưu); hoặc dịch vụ lưu ảnh ngoài (tiện, nhưng thêm phụ thuộc và khoá API). Mặc định đề xuất: thư mục máy chủ, có công cụ đóng gói/giải nén ảnh cho nhóm.

### Q-15. Lựa chọn của món
- Mô hình đề xuất: món có nhiều nhóm lựa chọn (độ cay, size, topping, chọn N món của combo), mỗi nhóm có số chọn tối thiểu/tối đa, mỗi lựa chọn có phụ thu và trạng thái còn/hết. Cần chốt: phụ thu có thể âm không, combo là một món có nhóm lựa chọn hay là tập các món.

### Q-16. Cách làm việc nhóm
- Nhánh nào, ai review, cỡ commit, ngôn ngữ đặt tên mã (tiếng Việt không dấu hay tiếng Anh), cách chia luồng cho từng người, cách dùng AI agent (chỉ làm theo chỉ dẫn của người dùng, xem README của thư mục này).
