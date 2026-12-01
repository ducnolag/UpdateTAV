# Triển khai 2 — Đưa story lên Jira, chia việc, code

Nguồn: các file ở `../1-user-story/`. File `jira-import.csv` nhập thẳng vào Jira (Jira → Settings → System → External system import → CSV; khi map cột chọn Epic Name = Epic, Story Points = Story point estimate). Story "Đã có" nhập với trạng thái Done để làm ca kiểm thử hồi quy.

Điểm story: S = 1, M = 3, L = 5. Ưu tiên lấy theo use case (P1 → High, P2 → Medium, P3 → Low; use case không ghi ưu tiên thì mặc định P2).

## 1. Tổng hợp theo epic (gói)

| Epic | Story | Đã có | Cần làm | Điểm cần làm |
|---|--:|--:|--:|--:|
| Gói 1 — Tài khoản | 14 | 14 | 0 | 0 |
| Gói 2 — Mua hàng | 26 | 18 | 8 | 24 |
| Gói 3 — Sau mua hàng | 21 | 15 | 6 | 14 |
| Gói 4 — Xử lý đơn và bán hàng | 17 | 12 | 5 | 13 |
| Gói 5 — Kho và sản phẩm | 15 | 12 | 3 | 9 |
| Gói 6 — Khuyến mãi và nội dung | 17 | 11 | 6 | 14 |
| Gói 7 — Chăm sóc khách hàng | 12 | 3 | 9 | 25 |
| Gói 8 — Hệ thống và phân quyền | 22 | 17 | 5 | 15 |
| **Tổng** | **144** | **102** | **42** | **114** |

## 2. Story cần làm, theo ưu tiên

### P1

| Story | Use case | Nội dung | Cỡ | Ghi chú |
|---|---|---|:-:|---|
| US-8.1.5 | UC-8.1 Quản lý nhân viên | Là chủ tiệm, tôi muốn nâng một khách đã có tài khoản thành nhân viên để không phải tạo email mới. | M | Đề xuất |
| US-8.7.3 | UC-8.7 Sao lưu, khôi phục CSDL (bổ sung) | Là chủ tiệm không rành dòng lệnh, tôi muốn bấm nút sao lưu và tải file về trong trang quản trị. | M | Đề xuất; có sẵn ở `btl/php-thuan`: `app/Controllers/Admin/BackupController.php` |
| US-8.7.4 | UC-8.7 Sao lưu, khôi phục CSDL (bổ sung) | Là chủ tiệm, tôi muốn bản sao lưu có cả ảnh món và banner để khôi phục được đầy đủ. | M | Đề xuất theo BA F-29 |
| US-2.2.3 | UC-2.2 Quản lý giỏ hàng | Là khách vãng lai, tôi muốn giỏ còn nguyên khi đóng trình duyệt mở lại để quay lại mua tiếp. | L | có ở `btl/php-thuan` |
| US-2.3.3 | UC-2.3 Đặt hàng | Là chủ tiệm, tôi muốn khi hai khách cùng đặt món chỉ còn 1 phần thì chỉ một người đặt được để không bán quá số có. | L | chờ chốt phương án ❓ |
| US-2.4.1 | UC-2.4 Đặt một phần giỏ hàng — **Đề xuất** | Là khách hàng, tôi muốn chỉ đặt một số món trong giỏ để để dành món còn lại cho lần sau. | M | có ở `btl/php-thuan` |
| US-2.5.3 | UC-2.5 Thanh toán chuyển khoản VietQR | Là nhân viên, tôi muốn đơn VietQR đã có tiền tự chuyển sang "Đã xác nhận" để bớt một thao tác. | S | chờ nhóm chốt |
| US-2.7.1 | UC-2.7 Thanh toán qua cổng VNPAY — **Đề xuất** | Là khách hàng, tôi muốn trả bằng thẻ qua VNPAY để có thêm cách thanh toán online. | L | có ở `btl/php-thuan` |
| US-2.7.2 | UC-2.7 Thanh toán qua cổng VNPAY — **Đề xuất** | Là khách hàng, tôi muốn thử lại khi thanh toán VNPAY thất bại để không phải đặt đơn mới. | S | có ở `btl/php-thuan` |
| US-2.8.1 | UC-2.8 Nhận mail xác nhận đã thanh toán — **Đề xuất** | Là khách hàng, tôi muốn nhận thư biên nhận kèm hoá đơn khi thanh toán xong để làm chứng từ. | M | có ở `btl/php-thuan` |
| US-3.4.2 | UC-3.4 Đánh giá món đã mua | Là khách hàng, tôi muốn đánh giá một lần cho cả đơn ngay trong trang đơn để không phải đánh giá từng món. | L |  |
| US-3.4.3 | UC-3.4 Đánh giá món đã mua | Là chủ tiệm, tôi muốn dữ liệu đánh giá cũ (từng món) được chuyển sang cấu trúc mới để không mất đánh giá. | M |  |
| US-3.4.4 | UC-3.4 Đánh giá món đã mua | Là khách hàng, tôi muốn trang món chỉ dẫn tôi sang trang đơn để biết chỗ đánh giá. | S |  |
| US-3.5.1 | UC-3.5 Xoá đánh giá (khách tự xoá) | Là khách hàng, tôi muốn tự xoá đánh giá của mình để rút lại ý kiến. | M |  |
| US-3.5.2 | UC-3.5 Xoá đánh giá (khách tự xoá) | Là chủ tiệm, tôi muốn biết đánh giá nào do khách tự xoá để theo dõi kết quả chăm sóc. | S |  |

### P2

| Story | Use case | Nội dung | Cỡ | Ghi chú |
|---|---|---|:-:|---|
| US-8.5.3 | UC-8.5 Thống kê doanh thu (bổ sung) | Là chủ tiệm, tôi muốn thấy số khách mới đăng ký trong kỳ để đo hiệu quả khuyến mãi. | S | Đề xuất theo BA F-26 |
| US-2.9.2 | UC-2.9 Chọn tuỳ chọn / giá trên món | Là khách, tôi muốn <chức năng "chọn giá" theo cách hiểu nhóm chốt> để <…>. | S | ❓ chờ chốt H1–H4 |
| US-3.8.3 | UC-3.8 Xem tin tức, bình luận | Là khách hàng, tôi muốn xoá bình luận của mình để sửa sai sót. | S |  |
| US-7.2.1 | UC-7.2 Gửi email CSKH | Là nhân viên, tôi muốn trả lời khách bằng email ngay trong trang liên hệ để không phải chép địa chỉ sang ứng dụng khác. | M |  |
| US-7.2.2 | UC-7.2 Gửi email CSKH | Là chủ tiệm, tôi muốn xem lịch sử thư đã gửi cho một khách để biết ai đã nói gì. | S |  |
| US-7.3.1 | UC-7.3 Xử lý khách không hài lòng (tặng mã giảm giá) | Là chủ tiệm, tôi muốn tặng riêng một khách mã giảm giá vào ví để bù cho trải nghiệm không tốt. | M |  |
| US-7.3.2 | UC-7.3 Xử lý khách không hài lòng (tặng mã giảm giá) | Là khách hàng, tôi muốn nhận email báo có mã quà để biết mà dùng. | S |  |
| US-7.4.2 | UC-7.4 Xử lý đánh giá | Là nhân viên, tôi muốn ghi lại kết quả liên hệ khách về một đánh giá xấu để có bằng chứng khách đồng ý. | M |  |
| US-7.4.3 | UC-7.4 Xử lý đánh giá | Là chủ tiệm, tôi muốn xoá đánh giá khi khách đã đồng ý để tôn trọng ý kiến khách. | M |  |
| US-4.4.3 | UC-4.4  | Là nhân viên quầy, tôi muốn tìm khách theo số điện thoại để đơn tại quầy được tích điểm vào tài khoản của khách. | M |  |
| US-4.4.4 | UC-4.4  | Là nhân viên quầy, tôi muốn mở nhiều đơn cùng lúc để phục vụ nhiều khách xếp hàng mà không mất giỏ đang soạn. | M |  |
| US-4.6.1 | UC-4.6  | Là nhân viên quầy, tôi muốn phân công đơn giao tận nơi cho một người giao để biết ai đang cầm đơn. | M | có sẵn ở `btl/php-thuan`, chờ chốt phương án |
| US-4.6.2 | UC-4.6  | Là người giao hàng, tôi muốn xem đơn của mình và báo đã giao hoặc giao thất bại để quầy cập nhật đơn. | M |  |
| US-4.6.3 | UC-4.6  | Là nhân viên quầy, tôi muốn xác nhận đã nhận tiền COD người giao nộp về để cuối ca tiền mặt khớp. | S |  |
| US-5.2.1 | UC-5.2 Sửa tag gắn trên mỗi sản phẩm | Là chủ tiệm, tôi muốn gắn nhãn "Bán chạy"/"Mới" cho món để khách chú ý món tôi muốn đẩy. | S |  |
| US-5.2.2 | UC-5.2 Sửa tag gắn trên mỗi sản phẩm | Là khách, tôi muốn lọc món theo tag (ví dụ "Cay", "Chay") để tìm món hợp khẩu vị. | L | chỉ khi chọn P-B |
| US-6.3.2 | UC-6.3 Quản lý hạng thành viên | Là chủ tiệm, tôi muốn được cảnh báo khi đổi mức hạng làm khách bị xuống hạng để tránh khách phàn nàn. | S |  |
| US-6.4.1 | UC-6.4 Module flash sale (Đề xuất) | Là chủ tiệm, tôi muốn tạo đợt flash sale với giá đặc biệt, số suất và khung giờ để tạo sự kiện bán hàng. | M |  |
| US-6.4.2 | UC-6.4 Module flash sale (Đề xuất) | Là khách, tôi muốn mua món giá flash trong khung giờ và thấy số suất còn lại để quyết định nhanh. | M |  |
| US-6.4.3 | UC-6.4 Module flash sale (Đề xuất) | Là chủ tiệm, tôi muốn hệ thống không bao giờ bán vượt số suất khi nhiều người đặt cùng lúc để không phải huỷ đơn khách. | L |  |
| US-6.5.3 | UC-6.5 Tạo tin tức và duyệt bình luận | Là chủ tiệm, tôi muốn bình luận mới phải chờ duyệt mới hiện để không lộ nội dung xấu. | S | nếu nhóm chọn tiền kiểm |
| US-6.6.3 | UC-6.6 Quản lý banner và giao diện | Là chủ tiệm, tôi muốn đặt thời gian bắt đầu/kết thúc cho banner để banner tự tắt khi hết đợt. | S |  |

### P3

| Story | Use case | Nội dung | Cỡ | Ghi chú |
|---|---|---|:-:|---|
| US-8.2.2 | UC-8.2 Thêm role ❓ | Là chủ tiệm, tôi muốn có vai trò "Nhân viên giao hàng" chỉ thấy đơn được giao cho mình. | L | Đề xuất PA2; có sẵn ở `btl/php-thuan` |
| US-7.5.1 | UC-7.5 Xử lý sự cố | Là nhân viên, tôi muốn ghi nhận sự cố gắn với một đơn để theo dõi tới khi xử lý xong. | L | chờ nhóm chốt |
| US-7.5.2 | UC-7.5 Xử lý sự cố | Là nhân viên, tôi muốn thấy ngay tiền khách chuyển cho đơn đã huỷ để hoàn lại kịp thời. | M | chờ nhóm chốt |
| US-7.5.3 | UC-7.5 Xử lý sự cố | Là chủ tiệm, tôi muốn chặn COD với khách bom hàng nhiều lần để giảm thiệt hại. | M | chờ nhóm chốt |
| US-5.6.2 | UC-5.6 Lập phiếu kiểm kho (cân kho) | Là chủ tiệm, tôi muốn báo cáo xuất–nhập–tồn theo kỳ để "cân kho" cuối tháng. | M | nếu nhóm chốt cách hiểu (b |

## 3. Gợi ý chia việc

Mỗi thành viên nhận trọn một hoặc hai epic: vừa code story "Cần làm", vừa vẽ sơ đồ của gói đó (mục 6 của `1-tai-lieu.md`), vừa chạy ca kiểm thử của gói đó (`../3-kiem-thu/`).

| Người | Epic | Story cần làm | Điểm |
|---|---|--:|--:|
| TV1 | Gói 1, Gói 8 | 5 | 15 |
| TV2 | Gói 2 | 8 | 24 |
| TV3 | Gói 3, Gói 7 | 15 | 39 |
| TV4 | Gói 4 | 5 | 13 |
| TV5 | Gói 5, Gói 6 | 9 | 23 |

Story còn ghi "chờ chốt" chỉ đưa vào sprint sau khi nhóm trả lời câu hỏi tương ứng (mục IV trong mục 7 của `docs/BA/output/1-tai-lieu.md`).

## 4. Định nghĩa hoàn thành (cho mỗi story)

- Đạt hết tiêu chí chấp nhận (ca kiểm thử ở `../3-kiem-thu/` đều Đạt).
- Mọi form POST có CSRF; dữ liệu vào được kiểm tra; SQL dùng prepared statement.
- Không có lỗi mới trong `storage/logs/app.log` khi chạy luồng chính.
- Thử trên điện thoại và máy tính.
- Một thành viên khác đã thử lại; đặc tả use case (`1-tai-lieu.md`) được cập nhật nếu hành vi khác.
