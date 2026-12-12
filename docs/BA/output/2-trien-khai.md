# Triển khai — Tiệm Ăn Vặt

Cập nhật: 08/12/2026 · Bản kế hoạch. Đầu vào: `1-tai-lieu.md` (tổng hợp) và `docs/md/luong-nghiep-vu.md` (chi tiết luồng/sơ đồ). Tình trạng "Đã có"/"Cần làm" cần đối chiếu lại với code trước khi chia việc.

## 1. Cách làm

```
User story → Code → Kiểm thử
```

- Mỗi use case tách thành vài **user story**, mã `US-<UC>.<n>` (ví dụ US-2.3.1 thuộc UC-2.3).
- Mỗi story có các **tiêu chí chấp nhận** dạng Cho / Khi / Thì. **Mỗi tiêu chí là một ca kiểm thử**, mã `KT-<story>-<n>`; chạy xong thì đổi ☐ thành ☑ (đạt) hoặc ☒ (không đạt).
- Story **Đã có**: code hiện tại đã làm, chỉ cần chạy kiểm thử lại. Story **Cần làm**: phải code rồi mới kiểm thử.
- Cỡ: S ≈ dưới nửa ngày (1 điểm) · M ≈ 1–2 ngày (3 điểm) · L ≈ trên 2 ngày (5 điểm).

**Định nghĩa hoàn thành một story:**

- Đạt hết ca kiểm thử của story.
- Mọi form POST có CSRF; dữ liệu vào được kiểm tra; SQL dùng prepared statement.
- Không có lỗi mới trong log khi chạy luồng chính; thử trên điện thoại và máy tính.
- Một thành viên khác đã thử lại; nếu hành vi khác tài liệu thì sửa `1-tai-lieu.md`.

## 2. Tổng hợp theo quy trình

| Quy trình | Story | Đã có | Cần làm | Điểm cần làm | Ca kiểm thử | Người phụ trách |
|---|--:|--:|--:|--:|--:|---|
| QT-1 Tài khoản và truy cập | 14 | 14 | 0 | 0 | 44 | |
| QT-2 Bán hàng online | 45 | 33 | 12 | 34 | 139 | |
| QT-3 Bán tại quầy và kênh sàn | 6 | 4 | 2 | 6 | 21 | |
| QT-4 Sau bán và chăm sóc khách hàng | 28 | 11 | 17 | 45 | 71 | |
| QT-5 Vận hành kho và sản phẩm | 15 | 12 | 3 | 9 | 43 | |
| QT-6 Khuyến mãi và nội dung | 17 | 11 | 6 | 14 | 45 | |
| QT-7 Quản trị hệ thống | 23 | 17 | 6 | 16 | 61 | |
| **Tổng** | **148** | **102** | **46** | **124** | **424** | |

Lưu ý khi phân việc: bảng mục 3 liệt kê 45 story **còn hiệu lực** cần code; `US-4.9.3` được giữ lại để tra lịch sử nhưng đã bỏ (D-39). Số 46 ở bảng tổng là số liệu cũ, **chưa được cập nhật/kiểm chứng lại**; không dùng làm số story cần giao. Các con số tổng hợp còn lại cũng cần nhóm rà lại trước khi ước lượng.

**Use case chưa có user story (13):** UC-2.10 Hỏi trợ lý gợi ý món, UC-2.18 Nhận và giao đơn, UC-2.19 Xử lý đơn giao thất bại, UC-2.20 Bàn giao tiền COD, UC-3.3 Nhận đơn từ sàn tự động, UC-5.7 Nhập bảng giá từ file CSV, UC-5.8 Tạo yêu cầu nhập hàng, UC-5.9 Duyệt yêu cầu thay đổi kho, UC-6.6 Xem trang thông tin, UC-7.8 Cấp và thu hồi khoá API, UC-7.9 Phản hồi dữ liệu qua API, UC-7.10 Xuất dữ liệu ra file CSV, UC-7.11 Xem trang tổng quan quản trị. Cần viết story trước khi đưa vào sprint.

## 3. Story cần code

| Story | Use case | Nội dung | Cỡ | Ghi chú | Người làm | Code | Kiểm thử |
|---|---|---|:-:|---|---|:-:|:-:|
| US-2.9.2 | UC-2.9 Chọn tuỳ chọn / giá trên món | Là khách, tôi muốn lọc món theo khoảng giá để tìm món vừa túi tiền. | S | Tuỳ chọn, làm sau (D-13) | | ☐ | ☐ |
| US-2.2.3 | UC-2.2 Quản lý giỏ hàng | Là khách vãng lai, tôi muốn giỏ còn nguyên khi đóng trình duyệt mở lại để quay lại mua tiếp. | L | có ở `btl/php-thuan` | | ☐ | ☐ |
| US-2.4.1 | UC-2.4 Đặt một phần giỏ hàng | Là khách hàng, tôi muốn chỉ đặt một số món trong giỏ để để dành món còn lại cho lần sau. | M | có ở `btl/php-thuan` | | ☐ | ☐ |
| US-2.3.3 | UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao) | Là chủ tiệm, tôi muốn khi hai khách cùng đặt món chỉ còn 1 phần thì chỉ một người đặt được để không bán quá số có. | L | chờ chốt phương án ❓ | | ☐ | ☐ |
| US-2.5.3 | UC-2.5 Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán) | Là nhân viên, tôi muốn đơn VietQR đã có tiền tự chuyển sang "Đã xác nhận" để bớt một thao tác. | S | D-15 | | ☐ | ☐ |
| US-2.3.5 | UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao) | Là khách đang ở quán, tôi muốn quét mã QR ở quầy / bàn để tự đặt món "Tại quán" trên web và vẫn được đánh giá, tích điểm. | M | mới, theo D-11 | | ☐ | ☐ |
| US-2.7.1 | UC-2.7 Thanh toán qua cổng VNPAY | Là khách hàng, tôi muốn trả bằng thẻ qua VNPAY để có thêm cách thanh toán online. | L | có ở `btl/php-thuan` | | ☐ | ☐ |
| US-2.7.2 | UC-2.7 Thanh toán qua cổng VNPAY | Là khách hàng, tôi muốn thử lại khi thanh toán VNPAY thất bại để không phải đặt đơn mới. | S | có ở `btl/php-thuan` | | ☐ | ☐ |
| US-2.8.1 | UC-2.8 Nhận mail xác nhận đã thanh toán | Là khách hàng, tôi muốn nhận thư biên nhận kèm hoá đơn khi thanh toán xong để làm chứng từ. | M | có ở `btl/php-thuan` | | ☐ | ☐ |
| US-2.17.1 | UC-2.17 Phân công người giao | Là nhân viên, tôi muốn phân công đơn giao tận nơi cho một người giao để biết ai đang cầm đơn. | M | có sẵn ở `btl/php-thuan`, chờ chốt phương án | | ☐ | ☐ |
| US-2.17.2 | UC-2.17 Phân công người giao | Là người giao hàng, tôi muốn xem đơn của mình và báo đã giao hoặc giao thất bại để quầy cập nhật đơn. | M |  | | ☐ | ☐ |
| US-2.17.3 | UC-2.17 Phân công người giao | Là nhân viên, tôi muốn xác nhận đã nhận tiền COD người giao nộp về để cuối ca tiền mặt khớp. | S |  | | ☐ | ☐ |
| US-3.1.3 | UC-3.1 Bán tại quầy | Là nhân viên, tôi muốn gắn tài khoản khách theo số điện thoại để đơn tại quầy được tích điểm (chỉ tích điểm, không áp ưu đãi, D-28). | M |  | | ☐ | ☐ |
| US-3.1.4 | UC-3.1 Bán tại quầy | Là nhân viên, tôi muốn mở nhiều đơn cùng lúc để phục vụ nhiều khách xếp hàng mà không mất giỏ đang soạn. | M |  | | ☐ | ☐ |
| US-4.1.2 | UC-4.1 Đánh giá món đã mua | Là khách hàng, tôi muốn đánh giá một lần cho cả đơn ngay trong trang đơn để không phải đánh giá từng món. | L |  | | ☐ | ☐ |
| US-4.1.3 | UC-4.1 Đánh giá món đã mua | Là chủ tiệm, tôi muốn dữ liệu đánh giá cũ (từng món) được chuyển sang cấu trúc mới để không mất đánh giá. | M |  | | ☐ | ☐ |
| US-4.1.4 | UC-4.1 Đánh giá món đã mua | Là khách hàng, tôi muốn trang món chỉ dẫn tôi sang trang đơn để biết chỗ đánh giá. | S |  | | ☐ | ☐ |
| US-4.1.5 | UC-4.1 Đánh giá món đã mua | Là chủ tiệm, tôi muốn hệ thống tự duyệt đánh giá theo số sao và từ cấm để không phải duyệt tay. | M | D-23, D-30 | | ☐ | ☐ |
| US-4.2.1 | UC-4.2 Xoá đánh giá (khách tự xoá) | Là khách hàng, tôi muốn tự xoá đánh giá 1–2 sao của mình trong 7 ngày để rút lại ý kiến hoặc đánh giá lại (D-31). | M | D-31 | | ☐ | ☐ |
| US-4.2.2 | UC-4.2 Xoá đánh giá (khách tự xoá) | Là chủ tiệm, tôi muốn biết đánh giá nào do khách tự xoá để theo dõi kết quả chăm sóc. | S |  | | ☐ | ☐ |
| US-4.5.3 | UC-4.5 Xem tin tức, bình luận | Là khách hàng, tôi muốn xoá bình luận của mình để sửa sai sót. | S |  | | ☐ | ☐ |
| US-4.7.1 | UC-4.7 Gửi email CSKH | Là nhân viên, tôi muốn trả lời khách bằng email ngay trong trang liên hệ để không phải chép địa chỉ sang ứng dụng khác. | M |  | | ☐ | ☐ |
| US-4.7.2 | UC-4.7 Gửi email CSKH | Là chủ tiệm, tôi muốn xem lịch sử thư đã gửi cho một khách để biết ai đã nói gì. | S |  | | ☐ | ☐ |
| US-4.8.1 | UC-4.8 Xử lý khách không hài lòng (tặng mã giảm giá) | Là chủ tiệm, tôi muốn tặng riêng một khách mã giảm giá vào ví để bù cho trải nghiệm không tốt. | M |  | | ☐ | ☐ |
| US-4.8.2 | UC-4.8 Xử lý khách không hài lòng (tặng mã giảm giá) | Là khách hàng, tôi muốn nhận email báo có mã quà để biết mà dùng. | S |  | | ☐ | ☐ |
| US-4.9.2 | UC-4.9 Xử lý đánh giá | Là nhân viên, tôi muốn ghi lại kết quả liên hệ khách về một đánh giá xấu để có bằng chứng khách đồng ý. | M |  | | ☐ | ☐ |
| ~~US-4.9.3~~ | UC-4.9 Xử lý đánh giá | ~~Là chủ tiệm, tôi muốn xoá đánh giá khi khách đã đồng ý để tôn trọng ý kiến khách.~~ | M | **Bỏ** (D-39: nhân viên không xoá đánh giá, chỉ ẩn đánh giá vi phạm) | | ☐ | ☐ |
| US-4.9.4 | UC-4.9 Xử lý đánh giá | Là khách hàng đã đánh giá 1–2 sao, tôi muốn sau khi tiệm xử lý xong và tôi đồng ý đánh giá lại thì nhận được quà khi đánh giá mới đạt từ 3 sao, không chứa từ cấm (D-29). | M | D-29 | | ☐ | ☐ |
| US-4.10.1 | UC-4.10 Xử lý sự cố | Là nhân viên, tôi muốn ghi nhận sự cố gắn với một đơn để theo dõi tới khi xử lý xong. | L | chờ nhóm chốt | | ☐ | ☐ |
| US-4.10.2 | UC-4.10 Xử lý sự cố | Là nhân viên, tôi muốn thấy ngay tiền khách chuyển cho đơn đã huỷ để hoàn lại kịp thời. | M | chờ nhóm chốt | | ☐ | ☐ |
| US-4.10.3 | UC-4.10 Xử lý sự cố | Là chủ tiệm, tôi muốn chặn COD với khách bom hàng nhiều lần để giảm thiệt hại. | M | chờ nhóm chốt | | ☐ | ☐ |
| US-4.11.3 | UC-4.11 Quản lý tin tức và bình luận | Là chủ tiệm, tôi muốn bình luận mới phải chờ duyệt mới hiện để không lộ nội dung xấu. | S | nếu nhóm chọn tiền kiểm | | ☐ | ☐ |
| US-5.2.1 | UC-5.2 Sửa tag gắn trên mỗi sản phẩm | Là chủ tiệm, tôi muốn gắn nhãn "Bán chạy"/"Mới" cho món để khách chú ý món tôi muốn đẩy. | S |  | | ☐ | ☐ |
| US-5.2.2 | UC-5.2 Sửa tag gắn trên mỗi sản phẩm | Là khách, tôi muốn lọc món theo tag (ví dụ "Cay", "Chay") để tìm món hợp khẩu vị. | L | chỉ khi chọn P-B | | ☐ | ☐ |
| US-5.6.2 | UC-5.6 Lập phiếu kiểm kho (cân kho) | Là chủ tiệm, tôi muốn báo cáo xuất–nhập–tồn theo kỳ để "cân kho" cuối tháng. | M | phần thêm, không bắt buộc (D-17) | | ☐ | ☐ |
| US-6.3.2 | UC-6.3 Quản lý hạng thành viên | Là chủ tiệm, tôi muốn được cảnh báo khi đổi mức hạng làm khách bị xuống hạng để tránh khách phàn nàn. | S |  | | ☐ | ☐ |
| US-6.4.1 | UC-6.4 Module flash sale | Là chủ tiệm, tôi muốn tạo đợt flash sale với giá đặc biệt, số suất và khung giờ để tạo sự kiện bán hàng. | M |  | | ☐ | ☐ |
| US-6.4.2 | UC-6.4 Module flash sale | Là khách, tôi muốn mua món giá flash trong khung giờ và thấy số suất còn lại để quyết định nhanh. | M |  | | ☐ | ☐ |
| US-6.4.3 | UC-6.4 Module flash sale | Là chủ tiệm, tôi muốn hệ thống không bao giờ bán vượt số suất khi nhiều người đặt cùng lúc để không phải huỷ đơn khách. | L |  | | ☐ | ☐ |
| US-6.5.3 | UC-6.5 Quản lý banner và giao diện | Là chủ tiệm, tôi muốn đặt thời gian bắt đầu/kết thúc cho banner để banner tự tắt khi hết đợt. | S |  | | ☐ | ☐ |
| US-7.1.5 | UC-7.1 Quản lý nhân viên | Là chủ tiệm, tôi muốn nâng một khách đã có tài khoản thành nhân viên để không phải tạo email mới. | M | Đề xuất | | ☐ | ☐ |
| US-7.2.2 | UC-7.2 Thêm role | Là chủ tiệm, tôi muốn có vai trò "Người giao hàng" chỉ thấy đơn được giao cho mình. | L | Đề xuất PA2; có sẵn ở `btl/php-thuan` | | ☐ | ☐ |
| US-7.4.5 | UC-7.4 Cấu hình tiệm | Là chủ tiệm, tôi muốn chọn quà đánh giá lại là mã nhân viên tặng / nâng cấp hoặc mức thưởng riêng để tuỳ chỉnh chính sách (D-29). | S | D-29 | | ☐ | ☐ |
| US-7.5.3 | UC-7.5 Thống kê doanh thu | Là chủ tiệm, tôi muốn thấy số khách mới đăng ký trong kỳ để đo hiệu quả khuyến mãi. | S | Đề xuất theo BA F-26 | | ☐ | ☐ |
| US-7.7.3 | UC-7.7 Sao lưu, khôi phục CSDL | Là chủ tiệm không rành dòng lệnh, tôi muốn bấm nút sao lưu và tải file về trong trang quản trị. | M | Đề xuất; có sẵn ở `btl/php-thuan`: `app/Controllers/Admin/BackupController.php` | | ☐ | ☐ |
| US-7.7.4 | UC-7.7 Sao lưu, khôi phục CSDL | Là chủ tiệm, tôi muốn bản sao lưu có cả ảnh món và banner để khôi phục được đầy đủ. | M | Đề xuất theo BA F-29 | | ☐ | ☐ |

Story ghi "chờ chốt" chỉ làm sau khi nhóm trả lời câu hỏi ở mục 7 của `1-tai-lieu.md`.

## 4. User story và ca kiểm thử

### QT-1 — Tài khoản và truy cập

#### UC-1.1 Đăng ký tài khoản

**US-1.1.1** · S · Cần sửa (D-48: bắt buộc xác minh email)  
Là khách vãng lai, tôi muốn tạo tài khoản bằng email để đặt hàng và tích điểm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.1.1-1 | Cho khách chưa đăng nhập, khi gửi họ tên "Lan Anh", email mới, số "0912345678", mật khẩu "matkhau123", thì hệ thống **chưa** tạo `users`, lưu một yêu cầu chờ kích hoạt, gửi một thư có liên kết kích hoạt và báo "Chúng tôi đã gửi thư kích hoạt tới email của bạn…". | ☐ |
| KT-1.1.1-5 | Cho yêu cầu đăng ký còn hạn, khi bấm liên kết kích hoạt, thì hệ thống tạo `users` vai trò `customer` (email đã xác minh), không tự đăng nhập mà chuyển tới trang Đăng nhập, báo "Đã kích hoạt tài khoản. Bạn hãy đăng nhập."; bấm lại liên kết đó thì báo "Email này đã có tài khoản. Bạn hãy đăng nhập." | ☐ |
| KT-1.1.1-6 | Cho liên kết kích hoạt đã quá 24 giờ, khi bấm, thì hệ thống không tạo `users`, báo "Liên kết kích hoạt đã hết hạn. Bạn hãy bấm Gửi lại thư." và hiện nút "Gửi lại thư". | ☐ |
| KT-1.1.1-7 | Cho đã gửi thư kích hoạt cho một email 30 giây trước, khi bấm "Gửi lại thư", thì hệ thống không gửi thư và báo "Bạn đã yêu cầu quá nhiều lần. Vui lòng thử lại sau." | ☐ |
| KT-1.1.1-8 | Cho email đã đăng ký nhưng chưa kích hoạt, khi đăng nhập bằng email và mật khẩu đó, thì hệ thống báo "Email hoặc mật khẩu không đúng." | ☐ |
| KT-1.1.1-2 | Cho email đã có tài khoản, khi đăng ký, thì hệ thống báo "Email này đã được đăng ký. …" và giữ lại họ tên, email, số điện thoại đã nhập. | ☐ |
| KT-1.1.1-3 | Cho mật khẩu "12345678" (không có chữ), khi đăng ký, thì hệ thống báo "Mật khẩu phải có cả chữ và số." | ☐ |
| KT-1.1.1-4 | Cho số điện thoại "912345678" (9 số), khi đăng ký, thì hệ thống báo "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0." | ☐ |

**US-1.1.2** · S · Cần sửa (D-48)  
Là khách vãng lai đã bỏ món vào giỏ, tôi muốn giỏ vẫn còn sau khi đăng ký để không phải chọn lại.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.1.2-1 | Cho giỏ session có 2 món, khi đăng ký rồi bấm liên kết kích hoạt trên cùng trình duyệt, thì giỏ thành viên (`cart_items`) có đủ 2 món. | ☐ |
| KT-1.1.2-2 | Cho khách bị chuyển tới đăng nhập từ `/thanh-toan`, khi đăng ký và bấm liên kết kích hoạt, thì hệ thống đưa khách về `/thanh-toan`. | ☐ |

#### UC-1.2 Đăng nhập bằng mật khẩu

**US-1.2.1** · S · Đã có  
Là thành viên, tôi muốn đăng nhập bằng email và mật khẩu để dùng tài khoản.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.2.1-1 | Cho email "LAN@Mail.com " (chữ hoa, có khoảng trắng) và mật khẩu đúng, khi đăng nhập, thì đăng nhập thành công. | ☐ |
| KT-1.2.1-2 | Cho mật khẩu sai, hoặc email không tồn tại, khi đăng nhập, thì cả hai trường hợp đều báo "Email hoặc mật khẩu không đúng. Bạn còn n lần thử; …" và dưới ô mật khẩu hiện "Đã sai n/5 lần với email này, còn m lần thử…" (D-113), với cùng cách đếm (D-108). | ☐ |
| KT-1.2.1-3 | Cho tài khoản bị khoá và mật khẩu đúng, khi đăng nhập, thì báo "Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng." | ☐ |

**US-1.2.2** · S · **Cần sửa** · D-33  
Là chủ tài khoản, tôi muốn hệ thống khoá đăng nhập bằng mật khẩu và báo cho tôi qua email khi có người thử mật khẩu liên tục, để tài khoản không bị dò.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.2.2-1 | Cho 4 lần sai liên tiếp với cùng một email, khi sai lần thứ 5, thì tài khoản bị khoá đăng nhập bằng mật khẩu, chủ tài khoản nhận email cảnh báo có liên kết "Đây là tôi, mở khoá", màn hình báo "Bạn đã nhập sai quá nhiều lần. Chúng tôi đã gửi email để bạn xác nhận mở khoá, hoặc bạn có thể dùng Quên mật khẩu." | ☐ |
| KT-1.2.2-2 | Cho tài khoản đang bị khoá do sai nhiều lần, khi nhập đúng mật khẩu, thì vẫn bị chặn với cùng thông báo; đăng nhập Google vẫn vào được. | ☐ |
| KT-1.2.2-3 | Cho chủ tài khoản bấm liên kết mở khoá còn hạn (30 phút), thì tài khoản được mở khoá, liên kết hết tác dụng; liên kết quá hạn thì báo "Liên kết đã hết hạn" và cho gửi lại email. | ☐ |
| KT-1.2.2-4 | Cho đăng nhập đúng, khi thành công, thì các dòng `login_attempts` của email đó bị xoá. | ☐ |
| KT-1.2.2-5 | Cho tài khoản đang bị khoá, khi đặt lại mật khẩu thành công (UC-1.4), thì khoá được mở. | ☐ |
| KT-1.2.2-6 | Cho 20 lần sai từ cùng một IP (với nhiều email) trong 15 phút, khi thử tiếp, thì máy đó bị chặn 15 phút. | ☐ |

#### UC-1.3 Đăng nhập và đăng ký bằng Google

**US-1.3.1** · M · Đã có  
Là khách vãng lai, tôi muốn đăng ký bằng Google để không phải đặt mật khẩu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.3.1-1 | Cho email Google chưa có trong hệ thống, khi quay về từ Google, thì hệ thống tạo tài khoản có `password_hash` NULL, `email_verified_at` có giá trị, ảnh đại diện từ Google, và đăng nhập. | ☐ |
| KT-1.3.1-2 | Cho tài khoản đã liên kết Google, khi đăng nhập Google lần sau, thì vào đúng tài khoản cũ, không tạo tài khoản mới. | ☐ |
| KT-1.3.1-3 | Cho người dùng bấm "Huỷ" trên Google, khi quay về, thì báo "Bạn đã huỷ đăng nhập bằng Google." | ☐ |

**US-1.3.2** · S · Đã có  
Là chủ email thật, tôi muốn người khác không chiếm được tài khoản đã đăng ký trước bằng email của tôi.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.3.2-1 | Cho tài khoản đăng ký thủ công (email chưa xác minh) cùng email Google, khi tôi đăng nhập Google, thì mật khẩu cũ bị xoá và tài khoản được liên kết với Google. | ☐ |
| KT-1.3.2-2 | Cho tham số `state` bị sửa, khi gọi callback, thì báo "Phiên đăng nhập Google không hợp lệ, vui lòng thử lại." | ☐ |

#### UC-1.4 Quên mật khẩu

**US-1.4.1** · M · Đã có  
Là thành viên quên mật khẩu, tôi muốn nhận mã qua email để đặt mật khẩu mới.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.4.1-1 | Cho email có tài khoản, khi gửi yêu cầu, thì hộp thư nhận mã 6 số có hạn 10 phút. | ☐ |
| KT-1.4.1-2 | Cho mã đúng và mật khẩu mới hợp lệ, khi xác nhận, thì mật khẩu đổi, mã bị đánh dấu đã dùng, và về `/dang-nhap` với "Đã đổi mật khẩu. …" | ☐ |
| KT-1.4.1-3 | Cho mã đã quá 10 phút, khi xác nhận, thì báo "Mã không đúng hoặc đã hết hạn. …" | ☐ |
| KT-1.4.1-4 | Cho 5 lần nhập sai mã, khi nhập lần 6 dù đúng mã, thì vẫn bị từ chối và phải yêu cầu mã mới. | ☐ |
| KT-1.4.1-5 | Cho mã đã nhập sai 2 lần, khi mở lại màn nhập mã, thì dưới ô mã ghi "Đã sai 2 lần, còn 3 lần." và lần sai kế tiếp báo "Mã không đúng. Bạn còn 2 lần thử; sai đủ 5 lần, mã sẽ bị huỷ và bạn phải gửi lại mã." (D-108). | ☐ |

**US-1.4.2** · S · Đã có  
Là chủ tiệm, tôi muốn chức năng quên mật khẩu không để lộ email nào có tài khoản và không bị dùng để spam thư.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.4.2-1 | Cho email không tồn tại, khi gửi yêu cầu, thì thông báo giống hệt trường hợp email có tồn tại và không có thư nào được gửi. | ☐ |
| KT-1.4.2-2 | Cho vừa gửi mã chưa đủ 60 giây, khi bấm "Gửi lại", thì không có mã mới và báo "Bạn vừa yêu cầu mã. Vui lòng chờ n giây rồi gửi lại." (D-108). | ☐ |
| KT-1.4.2-3 | Cho đã gửi 5 mã trong 1 giờ, khi yêu cầu lần 6, thì không có mã mới, báo "Bạn đã gửi mã 5 lần trong 1 giờ. Vui lòng thử lại sau n phút." và màn nhập mã ghi "Đã gửi 5/5 mã trong giờ này; hết lượt" với nút Gửi lại mã tắt (D-108). | ☐ |
| KT-1.4.2-4 | Cho tài khoản bị khoá, khi yêu cầu mã, thì không gửi thư. | ☐ |
| KT-1.4.2-5 | Cho vừa gửi mã được 20 giây, khi mở màn nhập mã, thì nút "Gửi lại mã" tắt và đếm ngược từ 40s; hết giờ bấm được ngay, không hỏi captcha (D-105, D-107). | ☐ |
| KT-1.4.2-6 | Cho form "Gửi mã" đầu tiên của Quên mật khẩu, khi nhập sai captcha 5 lần liên tiếp, thì báo `Bạn đã nhập sai captcha 5 lần. Vui lòng thử lại sau 10 phút.`, nút gửi tắt và đếm ngược (D-105). | ☐ |

#### UC-1.6 Quản lý hồ sơ, đổi mật khẩu

**US-1.6.1** · S · Đã có  
Là thành viên, tôi muốn sửa họ tên và số điện thoại để tiệm liên hệ đúng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.6.1-1 | Cho họ tên "A" (1 ký tự), khi lưu, thì báo "Họ tên phải từ 2 đến 100 ký tự." | ☐ |
| KT-1.6.1-2 | Cho ô số điện thoại để trống, khi lưu, thì `users.phone` = NULL và báo "Đã cập nhật hồ sơ." | ☐ |
| KT-1.6.1-3 | Cho trang hồ sơ, khi xem, thì ô email bị khoá, không sửa được. | ☐ |

**US-1.6.2** · S · Đã có  
Là thành viên, tôi muốn đổi mật khẩu khi biết mật khẩu cũ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.6.2-1 | Cho mật khẩu hiện tại sai, khi đổi, thì báo "Mật khẩu hiện tại không đúng." | ☐ |
| KT-1.6.2-2 | Cho hai ô mật khẩu mới khác nhau, khi đổi, thì báo "Hai mật khẩu mới nhập không khớp." | ☐ |
| KT-1.6.2-3 | Cho dữ liệu hợp lệ, khi đổi, thì đăng nhập lại bằng mật khẩu mới thành công. | ☐ |

**US-1.6.3** · S · Đã có  
Là thành viên đăng ký bằng Google, tôi muốn tạo mật khẩu để đăng nhập được cả khi không dùng Google.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.6.3-1 | Cho tài khoản `password_hash` NULL, khi mở `/tai-khoan`, thì thấy thẻ "Tạo mật khẩu", không có ô mật khẩu hiện tại. | ☐ |
| KT-1.6.3-2 | Cho đã tạo mật khẩu, khi đăng nhập bằng email + mật khẩu (UC-1.2), thì thành công. | ☐ |

#### UC-1.5 Quản lý sổ địa chỉ

**US-1.5.1** · M · Đã có  
Là thành viên, tôi muốn lưu nhiều địa chỉ nhận hàng để đặt nhanh cho nhà và cơ quan.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.5.1-1 | Cho sổ trống, khi thêm địa chỉ đầu tiên, thì địa chỉ đó tự thành mặc định. | ☐ |
| KT-1.5.1-2 | Cho sổ đã có 10 địa chỉ, khi mở trang, thì form thêm bị ẩn. Nếu vẫn gửi POST thì báo "Sổ địa chỉ chỉ lưu tối đa 10 địa chỉ. …" | ☐ |
| KT-1.5.1-3 | Cho khu vực đã ngừng giao, khi chọn khu vực đó lúc lưu, thì báo "Vui lòng chọn khu vực giao hàng. …" | ☐ |
| KT-1.5.1-4 | Cho id địa chỉ của khách khác, khi sửa hoặc xoá, thì báo "Không tìm thấy địa chỉ trong sổ địa chỉ của bạn." | ☐ |

**US-1.5.2** · S · Đã có  
Là thành viên, tôi muốn đặt một địa chỉ mặc định để trang thanh toán chọn sẵn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.5.2-1 | Cho 3 địa chỉ, khi đặt địa chỉ B làm mặc định, thì chỉ B có `is_default=1`. | ☐ |
| KT-1.5.2-2 | Cho xoá địa chỉ đang mặc định, khi xoá xong, thì địa chỉ mới nhất còn lại thành mặc định. | ☐ |
| KT-1.5.2-3 | Cho địa chỉ mặc định thuộc khu vực đã ngừng giao, khi mở `/thanh-toan`, thì hệ thống chọn sẵn địa chỉ còn giao đầu tiên. | ☐ |

#### UC-1.7 Đăng xuất

**US-1.7.1** · S · Đã có  
Là người dùng máy chung, tôi muốn đăng xuất để người sau không dùng được tài khoản của tôi.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-1.7.1-1 | Cho đang đăng nhập, khi bấm "Đăng xuất", thì về `/` và mở `/tai-khoan` sẽ bị chuyển tới `/dang-nhap`. | ☐ |
| KT-1.7.1-2 | Cho gửi `POST /dang-xuat` không có CSRF, khi xử lý, thì trả 419 và phiên vẫn còn. | ☐ |
| KT-1.7.1-3 | Cho thành viên có giỏ trong CSDL, khi đăng xuất rồi đăng nhập lại, thì giỏ vẫn còn. | ☐ |

### QT-2 — Bán hàng online

#### UC-2.1 Xem và tìm món

**US-2.1.1** · S · Đã có  
Là khách, tôi muốn xem thực đơn theo danh mục để chọn món nhanh.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.1.1-1 | Cho món `hidden` hoặc danh mục tắt, Khi mở `/san-pham`, Thì món đó không hiện. | ☐ |
| KT-2.1.1-2 | Cho món `sold_out`, Khi mở trang món, Thì thấy nhãn "Tạm hết" và không có nút thêm giỏ. | ☐ |
| KT-2.1.1-3 | Cho danh mục có 13 món, Khi mở danh mục, Thì trang 1 có 12 món và có trang 2. | ☐ |

**US-2.1.2** · S · Đã có  
Là khách, tôi muốn tìm món theo từ khoá để không phải lướt cả thực đơn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.1.2-1 | Cho từ khoá "mì cay", Khi tìm, Thì chỉ hiện món có cả "mì" và "cay" trong tên hoặc mô tả, món có tên chứa "mì cay" đứng trước. | ☐ |
| KT-2.1.2-2 | Cho từ khoá chứa `%`, Khi tìm, Thì `%` được coi là ký tự thường. | ☐ |
| KT-2.1.2-3 | Cho từ khoá không khớp, Khi tìm, Thì thấy danh sách rỗng, không lỗi. | ☐ |

**US-2.1.3** · S · Đã có  
Là khách, tôi muốn thêm nhanh món từ thẻ danh sách để đỡ mở trang chi tiết.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.1.3-1 | Cho món còn bán, Khi bấm "Thêm nhanh", Thì `GET /api/mon/{id}` trả món và nhóm lựa chọn. | ☐ |
| KT-2.1.3-2 | Cho món đã ẩn, Khi gọi API, Thì nhận 404 "Món này không còn trên thực đơn." | ☐ |

#### UC-2.9 Chọn tuỳ chọn / giá trên món

**US-2.9.1** · S · Đã có  
Là khách, tôi muốn chọn size, độ cay, topping và thấy giá đổi theo để biết mình trả bao nhiêu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.9.1-1 | Cho nhóm "Size" bắt buộc chọn một, Khi mở trang món, Thì một lựa chọn được tích sẵn. | ☐ |
| KT-2.9.1-2 | Cho nhóm "Topping" tối đa 2, Khi gửi 3 lựa chọn, Thì báo `Chỉ được chọn tối đa 2 mục cho "Topping".` | ☐ |
| KT-2.9.1-3 | Cho lựa chọn đã tắt, Khi gửi id đó, Thì báo `Lựa chọn "<tên>" hiện không còn phục vụ. Vui lòng chọn lại.` | ☐ |
| KT-2.9.1-4 | Cho lựa chọn có phụ thu +5.000₫, Khi thêm giỏ, Thì đơn giá trong giỏ = giá món + 5.000₫. | ☐ |
| KT-2.9.1-5 | Cho nhóm "Gọi thêm" tối đa 9 và mục "Xúc xích" +5.400₫, Khi gọi 2 phần Xúc xích (gửi id lặp 2 lần) và thêm giỏ, Thì đơn giá = giá món + 10.800₫ và dòng giỏ ghi `Gọi thêm: Xúc xích ×2` (D-104). | ☐ |
| KT-2.9.1-6 | Cho nhóm "Gọi thêm" tối đa 9, Khi tổng số phần các mục gửi lên là 10, Thì báo `Chỉ được chọn tối đa 9 mục cho "Gọi thêm".` (D-104). | ☐ |

**US-2.9.2** · S · **Cần làm** · tuỳ chọn, làm sau (D-13)  
Là khách, tôi muốn lọc món theo khoảng giá để tìm món vừa túi tiền.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.9.2-1 | Cho chọn khoảng giá 30–50k, Khi lọc, Thì chỉ hiện món có giá trong khoảng. | ☐ |

#### UC-2.2 Quản lý giỏ hàng

**US-2.2.1** · M · Đã có  
Là khách, tôi muốn thêm, sửa, xoá món trong giỏ để chuẩn bị đơn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.2.1-1 | Cho món đã có trong giỏ cùng lựa chọn, Khi thêm lại 2 phần, Thì số lượng dòng cộng thêm 2, không tạo dòng mới. | ☐ |
| KT-2.2.1-2 | Cho dòng đang có 49 phần, Khi thêm 2, Thì báo "Mỗi món chỉ đặt tối đa 50 phần (trong giỏ đang có 49)." | ☐ |
| KT-2.2.1-3 | Cho giỏ đủ 50 dòng, Khi thêm món mới, Thì báo "Giỏ hàng chỉ chứa tối đa 50 dòng món…" | ☐ |
| KT-2.2.1-4 | Cho request sửa giá trong form, Khi thêm giỏ, Thì giá trong giỏ vẫn theo CSDL. | ☐ |

**US-2.2.2** · S · Đã có  
Là khách, tôi muốn giỏ lúc chưa đăng nhập được gộp vào tài khoản để không mất món đã chọn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.2.2-1 | Cho giỏ khách có món A (2 phần) và giỏ thành viên có A (3 phần), Khi đăng nhập, Thì giỏ thành viên có A 5 phần và giỏ session bị xoá. | ☐ |
| KT-2.2.2-2 | Cho tổng sau gộp vượt 50, Khi đăng nhập, Thì số lượng dừng ở 50. | ☐ |
| KT-2.2.2-3 | Cho món trong giỏ khách đã bị xoá khỏi CSDL, Khi đăng nhập, Thì dòng đó bị bỏ, việc gộp vẫn thành công. | ☐ |

**US-2.2.3** · L · **Cần làm** · có ở `btl/php-thuan`  
Là khách vãng lai, tôi muốn giỏ còn nguyên khi đóng trình duyệt mở lại để quay lại mua tiếp.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.2.3-1 | Cho khách vãng lai thêm món, Khi đóng và mở lại trình duyệt trong 30 ngày, Thì giỏ vẫn còn (cookie `tav_cart`). | ☐ |
| KT-2.2.3-2 | Cho CSDL bị lộ, Khi đọc bảng `carts`, Thì chỉ thấy `token_hash` SHA-256, không dùng được để mở giỏ. | ☐ |
| KT-2.2.3-3 | Cho giỏ vãng lai không dùng quá 30 ngày, Khi chạy `bin/cleanup-carts.php`, Thì giỏ bị xoá. | ☐ |
| KT-2.2.3-4 | Cho đặt hết giỏ, Khi đặt thành công, Thì giỏ, chi tiết giỏ và cookie đều bị xoá (D3). | ☐ |

**US-2.2.4** · S · Đã có  
Là khách, tôi muốn biết món trong giỏ vừa hết hoặc lựa chọn vừa đổi để xử lý trước khi đặt.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.2.4-1 | Cho món chuyển `sold_out`, Khi mở giỏ, Thì dòng hiện "Món này đang tạm hết hàng." và không sửa được số lượng. | ☐ |
| KT-2.2.4-2 | Cho món chuyển `hidden`, Khi mở giỏ, Thì dòng biến mất. | ☐ |
| KT-2.2.4-3 | Cho giỏ chỉ còn dòng không đặt được, Khi xem giỏ, Thì nút "Thanh toán" bị khoá. | ☐ |

#### UC-2.4 Đặt một phần giỏ hàng

**US-2.4.1** · M · **Cần làm** · có ở `btl/php-thuan`  
Là khách hàng, tôi muốn chỉ đặt một số món trong giỏ để để dành món còn lại cho lần sau.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.4.1-1 | Cho giỏ có A, B, C và khách chọn A, B, Khi đặt, Thì đơn chỉ có A, B và giỏ còn C. | ☐ |
| KT-2.4.1-2 | Cho khách không chọn món nào và bấm "Thanh toán", Khi gửi, Thì báo "Vui lòng chọn ít nhất một món để thanh toán." | ☐ |
| KT-2.4.1-3 | Cho khách chọn món đã hết, Khi gửi, Thì báo `Món "<tên>" hiện không đặt được. Vui lòng bỏ chọn món này.` | ☐ |
| KT-2.4.1-4 | Cho khách chọn tất cả, Khi đặt, Thì giỏ bị xoá hết như đặt cả giỏ. | ☐ |

#### UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao)

**US-2.3.1** · S · Đã có  
Là khách hàng, tôi muốn chọn địa chỉ từ sổ địa chỉ khi đặt để không phải gõ lại.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.1-1 | Cho sổ có địa chỉ mặc định thuộc khu vực còn giao, Khi mở `/thanh-toan`, Thì địa chỉ đó được chọn sẵn. | ☐ |
| KT-2.3.1-2 | Cho địa chỉ thuộc khu vực đã tắt, Khi mở trang, Thì radio bị vô hiệu kèm "Tiệm đã ngừng giao tới khu vực này". | ☐ |
| KT-2.3.1-3 | Cho sổ trống, Khi mở trang, Thì hiện form nhập địa chỉ mới với ô "Lưu địa chỉ". | ☐ |
| KT-2.3.1-4 | Cho sổ đã đủ 10 địa chỉ và khách tích "Lưu địa chỉ", Khi đặt, Thì đơn vẫn thành công, sổ không thêm. | ☐ |

**US-2.3.2** · S · Đã có  
Là khách hàng, tôi muốn hệ thống kiểm tra lại món còn bán lúc bấm đặt để không đặt phải món đã hết.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.2-1 | Cho món chuyển `sold_out` sau khi mở trang thanh toán, Khi bấm đặt, Thì báo `Món "<tên>" trong giỏ hiện không đặt được…` và không tạo đơn. | ☐ |
| KT-2.3.2-2 | Cho khách bấm "Đặt hàng" hai lần liên tiếp, Khi hai request đến gần như cùng lúc, Thì chỉ có 1 đơn, lần sau báo "Giỏ hàng đang trống nên chưa thể đặt hàng." | ☐ |
| KT-2.3.2-3 | Cho deadlock, Khi đặt, Thì báo "Hệ thống đang bận xử lý một yêu cầu khác. Vui lòng bấm đặt hàng lại." và không có dữ liệu ghi dở. | ☐ |

**US-2.3.3** · L · **Cần làm** · chờ chốt phương án ❓  
Là chủ tiệm, tôi muốn khi hai khách cùng đặt món chỉ còn 1 phần thì chỉ một người đặt được để không bán quá số có.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.3-1 | Cho món còn 1 phần và hai khách cùng bấm đặt 1 phần, Khi hai giao dịch chạy đồng thời, Thì đúng 1 đơn được tạo. | ☐ |
| KT-2.3.3-2 | Cho người đặt sau, Khi giao dịch của họ chạy, Thì nhận thông báo món vừa hết và giỏ của họ giữ nguyên. | ☐ |
| KT-2.3.3-3 | Cho tồn về 0, Khi đơn đầu commit, Thì món chuyển `sold_out`. | ☐ |
| KT-2.3.3-4 | Cho đơn bị huỷ hoặc hết hạn thanh toán, Khi huỷ, Thì số phần được cộng trả. | ☐ |

**US-2.3.4** · S · Đã có  
Là khách hàng, tôi muốn nhận thư xác nhận khi đặt hàng để lưu lại mã đơn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.4-1 | Cho đặt thành công, Khi trang đơn đã hiện, Thì thư được gửi sau (không làm chậm trang). | ☐ |
| KT-2.3.4-2 | Cho máy chủ thư lỗi, Khi gửi, Thì đơn vẫn tồn tại, lỗi chỉ ghi log. | ☐ |

**US-2.3.1.1** · S · Đã có  
Là khách hàng, tôi muốn xem trước số tiền giảm khi nhập mã để quyết định có dùng hay không.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.1.1-1 | Cho mã hợp lệ, Khi áp, Thì thấy "Đã áp dụng mã <CODE>." và dòng giảm trong bảng tóm tắt. | ☐ |
| KT-2.3.1.1-2 | Cho mã chưa đạt đơn tối thiểu, Khi áp, Thì thấy lý do kèm số tiền hàng sau khuyến mãi. | ☐ |
| KT-2.3.1.1-3 | Cho mã đã áp nhưng hết hạn trước lúc đặt, Khi bấm đặt, Thì báo lý do kèm "Hãy gỡ mã rồi đặt lại." và không tạo đơn. | ☐ |

**US-2.3.1.2** · S · Đã có  
Là chủ tiệm, tôi muốn lượt cuối của mã chỉ một khách dùng được để không vượt giới hạn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.1.2-1 | Cho mã còn 1 lượt và hai khách cùng đặt, Khi hai giao dịch chạy, Thì một đơn có mã, người còn lại nhận "Mã <CODE> vừa hết lượt sử dụng…" | ☐ |
| KT-2.3.1.2-2 | Cho đơn có mã bị huỷ, Khi huỷ, Thì `used_count` giảm 1 đúng một lần. | ☐ |

**US-2.3.2.1** · S · Đã có  
Là khách hàng, tôi muốn thấy rõ từng khoản (khuyến mãi, hạng, mã, phí giao) để hiểu tổng tiền.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.2.1-1 | Cho món trúng hai chương trình 10% và 20%, Khi tính, Thì chỉ áp 20%. | ☐ |
| KT-2.3.2.1-2 | Cho đổi khu vực giao, Khi trang tính lại, Thì phí giao đổi theo `delivery_zones.shipping_fee` mà không tải lại trang. | ☐ |
| KT-2.3.2.1-3 | Cho chọn "Đến lấy tại tiệm", Khi tính, Thì phí giao bằng 0. | ☐ |
| KT-2.3.2.1-4 | Cho mọi khoản giảm, Khi tính, Thì tổng không âm và phần trăm làm tròn xuống. | ☐ |

**US-2.3.5** · M · **Cần làm** (D-11)  
Là khách đang ở quán, tôi muốn quét mã QR ở quầy / bàn để tự đặt món "Tại quán" trên web và vẫn được đánh giá, tích điểm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.3.5-1 | Cho khách mở trang từ mã QR của quán, Khi tới trang thanh toán, Thì hình thức nhận "Tại quán (lấy tại quầy)" được chọn sẵn và phí giao bằng 0. | ☐ |
| KT-2.3.5-2 | Cho đơn "Tại quán" chọn COD, Khi hiển thị, Thì cách trả ghi "Trả tại quầy". | ☐ |
| KT-2.3.5-3 | Cho đơn "Tại quán" đã xác nhận, Khi nhân viên xử lý, Thì đơn không có bước "Đang giao". | ☐ |
| KT-2.3.5-4 | Cho đơn "Tại quán" hoàn tất, Khi khách mở chi tiết đơn, Thì khách đánh giá được như đơn giao tận nơi. | ☐ |
| KT-2.3.5-5 | Cho khách chưa đăng nhập quét mã QR, Khi bấm "Thanh toán", Thì phải đăng nhập rồi quay lại, hình thức "Tại quán" vẫn giữ. | ☐ |

#### UC-2.6 Thanh toán COD

**US-2.6.1** · S · Đã có  
Là khách hàng, tôi muốn trả tiền khi nhận món để không phải chuyển khoản trước.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.6.1-1 | Cho đặt với COD, Khi đặt xong, Thì đơn `unpaid`, không có dòng `payments`, trang đơn không có QR. | ☐ |
| KT-2.6.1-2 | Cho nhân viên hoàn tất đơn COD, Khi chuyển `completed`, Thì `payment_status = paid`. | ☐ |

#### UC-2.5 Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán)

**US-2.5.1** · S · Đã có  
Là khách hàng, tôi muốn quét mã VietQR đã điền sẵn số tiền và nội dung để chuyển khoản không sai.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.5.1-1 | Cho đơn `bank_qr` vừa đặt, Khi mở trang đơn, Thì thấy QR, số tài khoản, số tiền, nội dung = mã đơn và đồng hồ 15 phút. | ☐ |
| KT-2.5.1-2 | Cho tiệm chưa cấu hình tài khoản, Khi mở trang thanh toán, Thì không có lựa chọn VietQR. | ☐ |
| KT-2.5.1-3 | Cho đơn 0₫, Khi chọn VietQR và đặt, Thì báo "Đơn 0₫ không cần chuyển khoản…" | ☐ |

**US-2.5.2** · M · Đã có  
Là khách hàng, tôi muốn trang đơn tự báo "đã nhận thanh toán" khi tiền về để không phải gọi tiệm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.5.2-1 | Cho SePay báo giao dịch đúng nội dung, đủ tiền, còn hạn, Khi webhook chạy, Thì `payment_status = paid` và trang đổi sang "Đã nhận thanh toán" trong ≤ 3 giây. | ☐ |
| KT-2.5.2-2 | Cho SePay gửi lặp cùng giao dịch, Khi webhook chạy lần 2, Thì không ghi thêm gì. | ☐ |
| KT-2.5.2-3 | Cho khoá Apikey sai, Khi gọi webhook, Thì nhận 401. | ☐ |
| KT-2.5.2-4 | Cho chuyển thiếu tiền hoặc sai nội dung, Khi webhook chạy, Thì giao dịch nằm ở danh sách chưa khớp cho nhân viên. | ☐ |

**US-2.5.3** · S · **Cần làm** · D-15  
Là nhân viên, tôi muốn đơn VietQR đã có tiền tự chuyển sang "Đã xác nhận" để bớt một thao tác.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.5.3-1 | Cho đơn `pending` được webhook ghi nhận đủ tiền, Khi ghi nhận xong, Thì đơn chuyển `confirmed` kèm lịch sử "Xác nhận đơn sau khi nhận thanh toán" rồi `preparing` ngay (D-109). | ☐ |
| KT-2.5.3-2 | Cho đơn đã ở trạng thái khác `pending`, Khi tiền về, Thì chỉ đổi `payment_status`. | ☐ |

**US-2.5.4** · S · Đã có  
Là khách hàng dùng QR ảnh của tiệm, tôi muốn báo "Tôi đã chuyển khoản" để đơn không bị huỷ khi tiệm chưa kịp kiểm tra.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.5.4-1 | Cho đơn `momo_qr` còn hạn, Khi bấm, Thì ghi `customer_notified_at` và hiện "Cảm ơn bạn! Tiệm sẽ kiểm tra…" | ☐ |
| KT-2.5.4-2 | Cho đơn đã quá hạn, Khi bấm, Thì báo "Đã hết thời gian thanh toán của đơn này…" | ☐ |

**US-2.5.1.1** · S · Đã có  
Là chủ tiệm, tôi muốn đơn chuyển khoản quá hạn tự huỷ để trả lại lượt mã giảm giá.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.5.1.1-1 | Cho đơn `bank_qr` quá 15 phút chưa có tiền, Khi khách mở lại trang đơn, Thì đơn `cancelled` với lý do "Hết hạn thanh toán". | ☐ |
| KT-2.5.1.1-2 | Cho đơn không ai mở lại, Khi chạy `php bin/expire-payments.php`, Thì đơn cũng bị huỷ và script in số yêu cầu đã hết hạn. | ☐ |
| KT-2.5.1.1-3 | Cho khách đã báo đã chuyển khoản, Khi quá hạn, Thì đơn không bị huỷ. | ☐ |
| KT-2.5.1.1-4 | Cho tiền về sau hạn, Khi webhook chạy, Thì không tự ghi nhận đã trả, giao dịch để chưa khớp. | ☐ |

#### UC-2.7 Thanh toán qua cổng VNPAY

**US-2.7.1** · L · **Cần làm** · có ở `btl/php-thuan`  
Là khách hàng, tôi muốn trả bằng thẻ qua VNPAY để có thêm cách thanh toán online.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.7.1-1 | Cho đặt với VNPAY, Khi đặt xong, Thì được chuyển sang cổng sandbox với đúng số tiền × 100 và chữ ký HMAC-SHA512. | ☐ |
| KT-2.7.1-2 | Cho thanh toán thành công, Khi IPN tới, Thì đơn `paid` và chuyển `confirmed` rồi `preparing` (D-109), IPN nhận `RspCode 00`. | ☐ |
| KT-2.7.1-3 | Cho IPN và Return cùng tới, Khi xử lý cả hai, Thì chỉ ghi nhận một lần. | ☐ |
| KT-2.7.1-4 | Cho chữ ký sai hoặc sai số tiền, Khi IPN tới, Thì không đổi trạng thái và trả mã lỗi tương ứng. | ☐ |

**US-2.7.2** · S · **Cần làm** · có ở `btl/php-thuan`  
Là khách hàng, tôi muốn thử lại khi thanh toán VNPAY thất bại để không phải đặt đơn mới.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.7.2-1 | Cho khách huỷ trên cổng, Khi quay về, Thì thấy "Thanh toán chưa thành công…" và đơn vẫn chờ. | ☐ |
| KT-2.7.2-2 | Cho còn hạn, Khi bấm "Thanh toán qua VNPAY" lần nữa, Thì nhận URL mới có chữ ký mới. | ☐ |

#### UC-2.8 Nhận mail xác nhận đã thanh toán

**US-2.8.1** · M · **Cần làm** · có ở `btl/php-thuan`  
Là khách hàng, tôi muốn nhận thư biên nhận kèm hoá đơn khi thanh toán xong để làm chứng từ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.8.1-1 | Cho đơn vừa được ghi nhận `paid` qua SePay hoặc VNPAY, Khi giao dịch commit, Thì khách nhận thư "Thanh toán thành công - đơn <mã>" có file hoá đơn đính kèm. | ☐ |
| KT-2.8.1-2 | Cho chủ tiệm, Khi thư gửi đi, Thì chủ tiệm nhận một bản sao, khách không thấy địa chỉ của chủ tiệm (D-35). | ☐ |
| KT-2.8.1-3 | Cho giao dịch bị rollback, Khi xử lý, Thì không có thư nào được gửi. | ☐ |
| KT-2.8.1-4 | Cho máy chủ thư lỗi, Khi gửi, Thì thanh toán vẫn giữ `paid`, lỗi ghi log. | ☐ |

#### UC-2.15 Nhân viên xác nhận giao dịch

**US-2.15.1** · S · Đã có  
Là nhân viên, tôi muốn xác nhận tay đã nhận tiền chuyển khoản để đơn MoMo/QR tĩnh được xử lý tiếp.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.15.1-1 | Cho đơn `momo_qr` `pending` có yêu cầu thanh toán đang chờ, khi tôi bấm "Xác nhận đã nhận tiền", thì đơn thành "Đã thanh toán" và "Đang chuẩn bị" (qua "Đã xác nhận", D-109), `payments.confirmed_by` là tôi. | ☐ |
| KT-2.15.1-2 | Cho đơn chuyển khoản chưa có tiền, khi tôi mở chi tiết, thì không thấy nút chuyển trạng thái nào ngoài xác nhận tiền và huỷ. | ☐ |
| KT-2.15.1-3 | Cho yêu cầu thanh toán đã hết hạn, khi tôi bấm xác nhận, thì hệ thống báo lỗi và đơn không đổi. | ☐ |

**US-2.15.2** · M · Đã có  
Là nhân viên, tôi muốn gắn giao dịch ngân hàng chưa khớp vào đúng đơn để khách ghi sai nội dung vẫn được xác nhận.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.15.2-1 | Cho giao dịch 120.000₫ chưa khớp và đơn đang chờ 120.000₫, khi tôi gắn bằng mã đơn, thì đơn được xác nhận thanh toán và giao dịch biến khỏi danh sách chưa khớp. | ☐ |
| KT-2.15.2-2 | Cho giao dịch 100.000₫ và đơn chờ 120.000₫, khi tôi gắn, thì hệ thống báo giao dịch ít tiền hơn và không gắn. | ☐ |
| KT-2.15.2-3 | Cho giao dịch đã gắn với đơn khác, khi tôi gắn lại, thì báo `Giao dịch này đã được gắn với một đơn khác.` | ☐ |

#### UC-2.14 Xử lý đơn hàng

**US-2.14.1** · M · Đã có  
Là nhân viên, tôi muốn chuyển đơn qua từng bước xác nhận → chuẩn bị → giao → hoàn tất để khách biết đơn đang ở đâu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.14.1-1 | Cho đơn COD `pending`, khi tôi bấm "Xác nhận đơn", thì đơn thành "Đang chuẩn bị" và lịch sử có hai dòng "Đã xác nhận", "Đang chuẩn bị" ghi tên tôi (D-109). | ☐ |
| KT-2.14.1-2 | Cho đơn ở "Đang chuẩn bị" loại giao tận nơi, khi tôi mở chi tiết, thì chỉ thấy nút "Giao hàng" và "Huỷ đơn". | ☐ |
| KT-2.14.1-3 | Cho đơn đến lấy ở "Đang chuẩn bị", khi tôi mở chi tiết, thì thấy thêm nút "Hoàn tất đơn". | ☐ |
| KT-2.14.1-4 | Cho hai nhân viên cùng bấm "Xác nhận đơn" trên một đơn, khi người thứ hai gửi, thì nhận lỗi `Không thể chuyển đơn từ "Đang chuẩn bị" sang "Đã xác nhận".` (D-109) | ☐ |

**US-2.14.2** · S · Đã có  
Là nhân viên, tôi muốn huỷ đơn kèm lý do bắt buộc để khách hiểu vì sao đơn bị huỷ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.14.2-1 | Cho đơn chưa hoàn tất, khi tôi để trống lý do, thì hệ thống báo `Vui lòng nhập lý do huỷ đơn.` và đơn không đổi. | ☐ |
| KT-2.14.2-2 | Cho lý do 3–200 ký tự, khi tôi bấm huỷ, thì đơn "Đã huỷ", `cancel_reason` bắt đầu bằng "Tiệm huỷ:" và lượt mã giảm giá được trả lại. | ☐ |
| KT-2.14.2-3 | Cho đơn đã thanh toán, khi tôi huỷ, thì thông báo nhắc hoàn tiền và trạng thái thanh toán vẫn "Đã thanh toán". | ☐ |

**US-2.14.3** · M · Đã có  
Là chủ tiệm, tôi muốn đơn hoàn tất tự trừ kho, cộng lượt bán và mời khách đánh giá để không phải nhập tay. *(Sửa theo D-09: không cộng điểm lúc hoàn tất; code hiện có cần sửa.)*

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.14.3-1 | Cho đơn có món có định mức, khi đơn chuyển "Hoàn tất", thì mỗi nguyên liệu có một dòng `stock_movements` loại `out` tham chiếu đơn. | ☐ |
| KT-2.14.3-2 | Cho đơn đã trừ kho, khi việc hoàn tất bị gọi lại, thì kho không bị trừ lần hai. | ☐ |
| KT-2.14.3-3 | Cho đơn của khách có tài khoản tổng 95.000₫, khi hoàn tất, thì số điểm của khách **không đổi** và khách nhận thư mời đánh giá. | ☐ |
| KT-2.14.3-4 | Cho đơn COD chưa thanh toán, khi hoàn tất, thì trạng thái thanh toán thành "Đã thanh toán". | ☐ |

**US-2.14.4** · S · Đã có  
Là nhân viên, tôi muốn được báo khi có đơn mới hoặc khách báo đã chuyển khoản để xử lý kịp.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.14.4-1 | Cho tôi đang mở trang quản trị, khi khách đặt đơn website mới, thì trong tối đa khoảng 20 giây hiện thanh "Đơn mới" và tiêu đề tab có "(Đơn mới)". | ☐ |
| KT-2.14.4-2 | Cho tôi đã chạm vào trang ít nhất một lần, khi có đơn mới, thì máy phát tiếng báo. | ☐ |
| KT-2.14.4-3 | Cho có khách bấm "Tôi đã chuyển khoản", khi lượt thăm dò tiếp theo chạy, thì huy hiệu số đơn chờ chuyển sang kiểu khẩn. | ☐ |

#### UC-2.17 Phân công người giao

**US-2.17.1** · M · **Cần làm** · có sẵn ở `btl/php-thuan`, chờ chốt phương án  
Là nhân viên, tôi muốn phân công đơn giao tận nơi cho một người giao để biết ai đang cầm đơn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.17.1-1 | Cho đơn giao tận nơi "Đang chuẩn bị", khi tôi chọn người giao và bấm phân công, thì đơn có người giao và lịch sử ghi "Phân công giao cho <tên>"; người giao bấm "Đã lấy hàng" thì đơn sang "Đang giao" (D-109). | ☐ |
| KT-2.17.1-4 | Cho đơn giao tận nơi "Đang chuẩn bị" và không ai làm ca, khi tôi chuyển tài xế ngoài, thì đơn sang "Đang giao" ngay, lịch sử ghi "Tài xế ngoài đã nhận hàng" (D-109). | ☐ |
| KT-2.17.1-2 | Cho đơn chưa phân công, khi tôi bấm "Giao hàng", thì hệ thống yêu cầu phân công trước. | ☐ |
| KT-2.17.1-3 | Cho đơn đã "Đang giao", khi tôi đổi người giao, thì bị từ chối. | ☐ |

**US-2.17.2** · M · **Cần làm**  
Là người giao hàng, tôi muốn xem đơn của mình và báo đã giao hoặc giao thất bại để quầy cập nhật đơn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.17.2-1 | Cho tôi đăng nhập role `shipper`, khi mở `/giao-hang`, thì chỉ thấy đơn được phân công cho tôi. | ☐ |
| KT-2.17.2-2 | Cho đơn "Đang giao" của tôi, khi tôi bấm "Đã giao", thì đơn "Hoàn tất" và (nếu COD) tiền được ghi là tôi đang cầm. | ☐ |
| KT-2.17.2-3 | Cho tôi bấm "Giao thất bại" không nhập lý do, thì bị từ chối; có lý do thì đơn sang "Giao thất bại". | ☐ |
| KT-2.17.2-4 | Cho đơn của người giao khác, khi tôi gửi thao tác với id đó, thì báo không tìm thấy. | ☐ |

**US-2.17.3** · S · **Cần làm**  
Là nhân viên, tôi muốn xác nhận đã nhận tiền COD người giao nộp về để cuối ca tiền mặt khớp.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.17.3-1 | Cho có khoản COD chưa bàn giao, khi tôi bấm "Đã nhận", thì khoản đó có thời điểm bàn giao và tên tôi. | ☐ |
| KT-2.17.3-2 | Cho khoản đã xác nhận, khi bấm lại, thì báo đã xác nhận trước đó. | ☐ |
| KT-2.17.3-3 | Cho một người giao, khi xem màn hình đối soát, thì thấy tổng tiền người đó còn đang cầm. | ☐ |

#### UC-2.12 Theo dõi trạng thái đơn

**US-2.12.1** · S · Đã có  
Là khách hàng, tôi muốn xem tiến trình đơn kèm thời điểm và ghi chú để biết đơn đang ở đâu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.12.1-1 | Cho đơn đã qua "Chờ xác nhận" → "Đã xác nhận", khi mở chi tiết, thì dòng thời gian có hai mốc kèm giờ. | ☐ |
| KT-2.12.1-2 | Cho đơn bị tiệm huỷ, khi mở chi tiết, thì thấy ghi chú "Tiệm huỷ: <lý do>". | ☐ |

**US-2.12.2** · M · Đã có  
Là khách hàng chuyển khoản, tôi muốn trang tự báo khi tiệm nhận được tiền để không phải tải lại.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.12.2-1 | Cho đơn VietQR đang chờ, khi SePay báo tiền đủ và đúng nội dung, thì trong ≤ 3 giây trang hiện "Đã nhận thanh toán". | ☐ |
| KT-2.12.2-2 | Cho đơn quá 15 phút chưa có tiền và khách chưa bấm "Tôi đã chuyển khoản", khi trang hỏi trạng thái, thì đơn bị huỷ với lý do "Hết hạn thanh toán" và trang hiện "Hết thời gian thanh toán". | ☐ |
| KT-2.12.2-3 | Cho đơn COD, khi mở chi tiết, thì trang không gọi `/trang-thai` định kỳ. | ☐ |

#### UC-2.11 Xem đơn hàng đã mua

**US-2.11.1** · M · Đã có  
Là khách hàng, tôi muốn xem danh sách đơn đã đặt để biết mình đã mua gì và tốn bao nhiêu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.11.1-1 | Cho khách có 12 đơn, khi mở `/tai-khoan/don-hang`, thì trang 1 hiện 10 đơn mới nhất và có phân trang sang trang 2. | ☐ |
| KT-2.11.1-2 | Cho mỗi đơn, khi hiển thị, thì có mã đơn, trạng thái đơn, trạng thái thanh toán, tên món, tổng số lượng, thời điểm và tổng tiền. | ☐ |
| KT-2.11.1-3 | Cho khách chưa đăng nhập, khi mở trang, thì bị chuyển tới `/dang-nhap` và quay lại sau khi đăng nhập. | ☐ |

**US-2.11.2** · S · Đã có  
Là khách hàng, tôi muốn chỉ mình xem được đơn của mình để thông tin không bị lộ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.11.2-1 | Cho đơn của khách A, khi khách B mở `/don-hang/<mã>`, thì nhận 404. | ☐ |
| KT-2.11.2-2 | Cho mã đơn sai dạng (có chữ thường hoặc ký tự lạ), khi mở, thì nhận 404 giống đơn không tồn tại. | ☐ |

#### UC-2.13 Huỷ đơn, đặt lại đơn cũ

**US-2.13.1** · M · Đã có  
Là khách hàng, tôi muốn tự huỷ đơn khi tiệm chưa nhận để đổi ý mà không phải gọi điện.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.13.1-1 | Cho đơn "Chờ xác nhận", khi khách nhập lý do và xác nhận, thì đơn thành "Đã huỷ", lịch sử có "Khách huỷ: <lý do>", lượt mã giảm giá được trả. | ☐ |
| KT-2.13.1-2 | Cho lý do rỗng, khi gửi, thì báo "Vui lòng cho tiệm biết lý do huỷ đơn." và đơn không đổi. | ☐ |
| KT-2.13.1-3 | Cho đơn "Đã xác nhận", khi mở chi tiết, thì không có nút huỷ và hiện hướng dẫn gọi tiệm. | ☐ |
| KT-2.13.1-4 | Cho tiệm vừa xác nhận đơn trước khi khách bấm, khi khách gửi huỷ, thì báo "Đơn đã được tiệm tiếp nhận nên không thể tự huỷ…". | ☐ |

**US-2.13.2** · S · Đã có  
Là khách hàng đã thanh toán, tôi muốn được báo rằng tiệm sẽ hoàn tiền khi tôi huỷ để yên tâm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.13.2-1 | Cho đơn "Chờ xác nhận" đã thanh toán, khi khách huỷ, thì thông báo có câu "Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán." và đơn vẫn "Đã thanh toán" tới khi nhân viên ghi hoàn tiền. | ☐ |

**US-2.13.3** · M · Đã có  
Là khách hàng, tôi muốn đặt lại một đơn cũ bằng một nút để không phải chọn lại từng món.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.13.3-1 | Cho đơn có 3 món đều còn bán, khi bấm "Đặt lại đơn này", thì 3 món vào giỏ với đúng lựa chọn, ghi chú, giá hiện tại và chuyển sang `/gio-hang`. | ☐ |
| KT-2.13.3-2 | Cho đơn có món đã ngừng bán, khi đặt lại, thì món đó bị bỏ qua và có thông báo "Chưa thêm lại được: <tên> (<lý do>)". | ☐ |
| KT-2.13.3-3 | Cho mọi món đều không thêm được, khi đặt lại, thì ở lại trang đơn và báo "Chưa thêm lại được món nào vào giỏ: …". | ☐ |

#### UC-2.16 Hoàn tiền, in hoá đơn

**US-2.16.1** · S · Đã có  
Là nhân viên, tôi muốn ghi nhận đã hoàn tiền cho đơn huỷ sau khi thu tiền để sổ sách khớp.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.16.1-1 | Cho đơn đã huỷ và đã thanh toán, khi tôi bấm "Đã hoàn tiền" kèm ghi chú, thì trạng thái thanh toán thành "Đã hoàn tiền" và lịch sử ghi số tiền đã hoàn. | ☐ |
| KT-2.16.1-2 | Cho đơn đã hoàn, khi tôi bấm lại, thì báo `Đơn này đã được ghi nhận hoàn tiền trước đó.` | ☐ |
| KT-2.16.1-3 | Cho đơn chưa huỷ, khi tôi gửi yêu cầu hoàn, thì báo `Chỉ ghi nhận hoàn tiền cho đơn đã huỷ.` | ☐ |

**US-2.16.2** · S · Đã có  
Là nhân viên, tôi muốn in hoá đơn khổ 80 mm để đưa khách và dán lên túi hàng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-2.16.2-1 | Cho một đơn bất kỳ, khi tôi bấm "In hoá đơn", thì tab mới mở trang hoá đơn và hộp thoại in tự hiện. | ☐ |
| KT-2.16.2-2 | Cho chủ tiệm đã đổi tiêu đề hoá đơn trong cấu hình, khi in, thì hoá đơn dùng tiêu đề mới. | ☐ |
| KT-2.16.2-3 | Cho đơn tổng 125.000₫, khi in, thì hoá đơn có dòng số tiền bằng chữ tương ứng. | ☐ |
| KT-2.16.2-4 | Cho đơn trả trước chưa nhận tiền, khi mở trực tiếp URL `/admin/don-hang/{id}/in`, thì hệ thống từ chối trang in và báo chỉ in sau khi xác nhận thanh toán. | ☐ |

### QT-3 — Bán tại quầy và kênh sàn

#### UC-3.1 Bán tại quầy

**US-3.1.1** · M · Đã có  
Là nhân viên, tôi muốn chọn món, xem tổng tiền và lưu đơn đã thu tiền để bán nhanh cho khách tại tiệm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-3.1.1-1 | Cho tôi chọn 2 món kênh "Tại quầy" khi có khuyến mãi đang chạy, khi giỏ thay đổi, thì phần tính tiền cập nhật tổng theo giá niêm yết và không có dòng giảm giá (D-28). | ☐ |
| KT-3.1.1-2 | Cho giỏ hợp lệ, khi tôi bấm lưu, thì đơn được tạo ở "Hoàn tất" + "Đã thanh toán", phương thức "Tiền mặt", và có nút "In hoá đơn". | ☐ |
| KT-3.1.1-3 | Cho món đang tạm hết, khi tôi cố lưu đơn có món đó, thì báo `Món "<tên>" đang tạm hết hàng.` và giỏ vẫn được giữ. | ☐ |
| KT-3.1.1-4 | Cho tổng tiền hàng trên 50.000.000₫, khi lưu, thì bị từ chối. | ☐ |

**US-3.1.2** · S · Đã có  
Là nhân viên, tôi muốn ghi chi tiết một đơn sàn kèm mã đơn sàn để số liệu món bán và kho đúng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-3.1.2-1 | Cho kênh GrabFood có giá riêng và phí 25%, khi tôi lưu đơn 100.000₫, thì đơn dùng giá riêng, không giảm, `channel_fee` = 25.000₫. | ☐ |
| KT-3.1.2-2 | Cho mã đơn sàn đã được ghi cho kênh đó, khi tôi lưu lại cùng mã, thì báo trùng và không tạo đơn. | ☐ |
| KT-3.1.2-3 | Cho mã đơn sàn có dấu cách hoặc chữ có dấu, khi lưu, thì báo sai định dạng. | ☐ |

**US-3.1.3** · M · **Cần làm**  
Là nhân viên, tôi muốn gắn tài khoản khách theo số điện thoại để đơn tại quầy được tích điểm (chỉ tích điểm, không áp ưu đãi, D-28).

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-3.1.3-1 | Cho khách có tài khoản với số 0901234567, khi tôi nhập số đó, thì hệ thống hiện tên và số điểm của khách. | ☐ |
| KT-3.1.3-2 | Cho tôi đã gắn khách, khi lưu đơn, thì đơn có `user_id` của khách, được cộng điểm theo cách tính đang cấu hình (UC-7.4) và **không** áp ưu đãi hạng. | ☐ |
| KT-3.1.3-3 | Cho số điện thoại không thuộc tài khoản nào, khi tìm, thì hệ thống báo chưa có tài khoản và đơn vẫn lưu như khách lẻ. | ☐ |
| KT-3.1.3-4 | Cho tài khoản bị khoá, khi tìm, thì không cho gắn. | ☐ |

**US-3.1.4** · M · **Cần làm**  
Là nhân viên, tôi muốn mở nhiều đơn cùng lúc để phục vụ nhiều khách xếp hàng mà không mất giỏ đang soạn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-3.1.4-1 | Cho tôi đang soạn Đơn 1, khi tôi mở thêm Đơn 2, thì giỏ Đơn 1 vẫn giữ nguyên. | ☐ |
| KT-3.1.4-2 | Cho có 3 đơn đang mở, khi tôi lưu Đơn 2, thì chỉ Đơn 2 được tạo và đóng; Đơn 1 và 3 còn nguyên. | ☐ |
| KT-3.1.4-3 | Cho tôi tải lại trang, khi màn hình mở lại, thì các đơn đang soạn vẫn còn (trên cùng trình duyệt). | ☐ |

#### UC-3.2 Nhập tổng kết doanh thu sàn

**US-3.2.1** · M · Đã có  
Là chủ tiệm, tôi muốn nhập số đơn và doanh thu mỗi sàn mỗi ngày để biết tiền thực nhận sau phí.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-3.2.1-1 | Cho ShopeeFood phí 20%, khi tôi nhập doanh thu 1.000.000₫ và để trống phí, thì phí lưu là 200.000₫ và tiền tiệm nhận là 800.000₫. | ☐ |
| KT-3.2.1-2 | Cho ngày đó đã có tổng kết, khi tôi lưu lại, thì dòng cũ được ghi đè và thông báo "Đã cập nhật tổng kết". | ☐ |
| KT-3.2.1-3 | Cho ngày ở tương lai, khi lưu, thì báo `Ngày tổng kết không được ở tương lai.` | ☐ |
| KT-3.2.1-4 | Cho doanh thu > 0 và số đơn 0, khi lưu, thì báo lỗi. | ☐ |

**US-3.2.2** · S · Đã có  
Là chủ tiệm, tôi muốn nhập tiền sàn thực trả và được nhắc ngày chưa nhập để đối soát không sót.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-3.2.2-1 | Cho net 800.000₫, khi tôi nhập thực nhận 790.000₫, thì hệ thống báo chênh lệch -10.000₫. | ☐ |
| KT-3.2.2-2 | Cho hôm qua sàn đang bật chưa có tổng kết, khi tôi mở trang Tổng quan, thì thấy nhắc (ngày, sàn) đó. | ☐ |
| KT-3.2.2-3 | Cho nhân viên role `staff`, khi mở `/admin/tong-ket-san`, thì bị từ chối truy cập. | ☐ |

### QT-4 — Sau bán và chăm sóc khách hàng

#### UC-4.1 Đánh giá món đã mua

**US-4.1.1** · S · Đã có  
Là khách hàng, tôi muốn chỉ người đã nhận món mới đánh giá được để đánh giá đáng tin.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.1.1-1 | Cho khách chưa mua món, khi mở trang món, thì thấy "Chỉ khách đã mua và nhận món này mới đánh giá được." và không có form. | ☐ |
| KT-4.1.1-2 | Cho đơn chưa hoàn tất, khi gửi đánh giá, thì báo "Đánh giá sau khi nhận món: đơn <mã> chưa hoàn tất." | ☐ |

**US-4.1.2** · L · **Cần làm**  
Là khách hàng, tôi muốn đánh giá một lần cho cả đơn ngay trong trang đơn để không phải đánh giá từng món.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.1.2-1 | Cho đơn hoàn tất chưa đánh giá, khi mở chi tiết, thì có một khối "Đánh giá đơn hàng" liệt kê các món. | ☐ |
| KT-4.1.2-2 | Cho đơn gồm Mì trộn và Mì cay, khi khách gửi 4 sao kèm nhận xét, thì trang Mì trộn và trang Mì cay đều hiện đánh giá đó và điểm trung bình hai món được tính lại. | ☐ |
| KT-4.1.2-3 | Cho đơn đã đánh giá, khi gửi lại, thì báo "Bạn đã đánh giá đơn <mã> rồi." và không tạo bản ghi mới. | ☐ |
| KT-4.1.2-4 | Cho đơn có hai dòng cùng một món (khác lựa chọn), khi đánh giá, thì món đó chỉ nhận một dòng `reviews`. | ☐ |

**US-4.1.3** · M · **Cần làm**  
Là chủ tiệm, tôi muốn dữ liệu đánh giá cũ (từng món) được chuyển sang cấu trúc mới để không mất đánh giá.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.1.3-1 | Cho các dòng `reviews` cũ cùng `order_id`, khi chạy chuyển đổi, thì mỗi đơn có đúng một `order_reviews` và mọi dòng cũ có `order_review_id`. | ☐ |
| KT-4.1.3-2 | Cho sau chuyển đổi, khi so `products.rating_avg`, thì giá trị không đổi so với trước. | ☐ |

**US-4.1.4** · S · **Cần làm**  
Là khách hàng, tôi muốn trang món chỉ dẫn tôi sang trang đơn để biết chỗ đánh giá.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.1.4-1 | Cho khách có đơn hoàn tất chứa món chưa đánh giá, khi mở trang món, thì thấy liên kết "Đánh giá trong đơn <mã>" thay cho form. | ☐ |

**US-4.1.5** · M · **Cần làm** · D-23, D-30  
Là chủ tiệm, tôi muốn hệ thống tự duyệt đánh giá theo số sao và từ cấm để không phải duyệt tay.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.1.5-1 | Cho đánh giá 4 sao, nhận xét không chứa từ cấm, khi gửi, thì đánh giá hiện ngay ở trang các món và khách được cộng điểm thưởng. | ☐ |
| KT-4.1.5-2 | Cho đánh giá 5 sao, nhận xét chứa một từ trong danh sách từ cấm (viết hoa khác), khi gửi rồi chọn "Vẫn gửi", thì đánh giá chưa hiện, chưa cộng điểm và nằm trong danh sách cần xử lý với lý do "Từ cấm". | ☐ |
| KT-4.1.5-3 | Cho đánh giá 2 sao, nhận xét đúng mực, khi gửi, thì đánh giá hiện ngay ở trang các món, không cộng điểm và đồng thời nằm trong danh sách cần xử lý với lý do "1–2 sao" (D-32). | ☐ |
| KT-4.1.5-4 | Cho nhận xét chứa một từ cấm, khi bấm "Gửi đánh giá", thì đánh giá chưa được gửi, từ bị vướng được tô sáng, có hai lựa chọn "Sửa lại" và "Vẫn gửi"; thông báo chỉ nêu từ bị vướng, không hiện cả danh sách từ cấm (D-30). | ☐ |
| KT-4.1.5-5 | Cho từ cấm "ngu", khi khách gửi nhận xét 5 sao "nguyên liệu tươi", thì không bị coi là chứa từ cấm (so khớp nguyên từ), đánh giá hiện ngay và cộng điểm (D-30). | ☐ |

#### UC-4.2 Xoá đánh giá (khách tự xoá)

**US-4.2.1** · M · **Cần làm** · D-31  
Là khách hàng, tôi muốn tự xoá đánh giá 1–2 sao của mình trong 7 ngày để rút lại ý kiến hoặc đánh giá lại (D-31).

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.2.1-1 | Cho đánh giá 2 sao gửi 3 ngày trước và đang hiện, khi khách bấm "Xoá đánh giá" và xác nhận, thì đánh giá biến mất khỏi trang mọi món trong đơn và điểm các món được tính lại. | ☐ |
| KT-4.2.1-2 | Cho khách B, khi gửi xoá đánh giá đơn của khách A, thì nhận 404. | ☐ |
| KT-4.2.1-3 | Cho đánh giá đã xoá, khi gửi xoá lần nữa, thì báo "Đánh giá này đã được xoá." | ☐ |
| KT-4.2.1-4 | Cho đánh giá 5 sao, khi khách mở chi tiết đơn hoặc gửi thẳng yêu cầu sửa / xoá, thì không có nút "Sửa", "Xoá" và yêu cầu bị từ chối với thông báo "Đánh giá từ 3 sao không sửa, xoá được." (D-31). | ☐ |
| KT-4.2.1-5 | Cho đánh giá 2 sao gửi 8 ngày trước, khi khách mở chi tiết đơn hoặc gửi thẳng yêu cầu sửa / xoá, thì không có nút và yêu cầu bị từ chối với thông báo "Đã hết hạn sửa đánh giá (7 ngày)." (D-31). | ☐ |

**US-4.2.2** · S · **Cần làm**  
Là chủ tiệm, tôi muốn biết đánh giá nào do khách tự xoá để theo dõi kết quả chăm sóc.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.2.2-1 | Cho khách tự xoá, khi chủ tiệm lọc đánh giá đã xoá, thì dòng đó ghi "Khách tự xoá" và thời điểm. | ☐ |

#### UC-4.3 Đổi điểm lấy mã giảm giá

**US-4.3.1** · S · Đã có  
Là khách hàng, tôi muốn được cộng điểm khi đánh giá từ 3 sao của tôi được duyệt để tích luỹ ưu đãi. *(Sửa theo D-09, D-10: code hiện có cộng lúc hoàn tất đơn, cần sửa.)*

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.3.1-1 | Cho cách tính "theo giá trị đơn" 10.000 đ/điểm và đơn tổng 85.000 đ có đánh giá 4 sao, khi đánh giá được hệ thống tự duyệt, thì khách được cộng 8 điểm và sổ điểm có dòng "Thưởng đánh giá đơn <mã>". | ☐ |
| KT-4.3.1-2 | Cho cách tính "cố định" 20 điểm, khi đánh giá 5 sao được duyệt, thì khách được cộng 20 điểm bất kể tổng đơn. | ☐ |
| KT-4.3.1-3 | Cho đánh giá 2 sao, khi nhân viên bấm "Cho hiện", thì đánh giá hiện nhưng không cộng điểm. | ☐ |
| KT-4.3.1-4 | Cho đơn đã hoàn tất chưa đánh giá, khi hoàn tất, thì không cộng điểm. | ☐ |
| KT-4.3.1-5 | Cho đơn đã nhận thưởng, khi đánh giá được duyệt lại, thì không cộng thêm. | ☐ |

**US-4.3.2** · M · Đã có  
Là khách hàng, tôi muốn đổi điểm lấy mã vào ví để dùng khi thanh toán.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.3.2-1 | Cho khách có 120 điểm và mã cần 100 điểm, khi bấm "Đổi", thì còn 20 điểm, sổ điểm có dòng −100, ví có mã chưa dùng. | ☐ |
| KT-4.3.2-2 | Cho khách có 50 điểm, khi đổi mã 100 điểm, thì báo "Bạn chưa đủ điểm: mã <CODE> cần 100 điểm." và điểm không đổi. | ☐ |
| KT-4.3.2-3 | Cho khách đã đổi mã đủ `per_user_limit` lần, khi đổi tiếp, thì bị từ chối. | ☐ |
| KT-4.3.2-4 | Cho mã đổi điểm có tổng 10 lượt, đã dùng 6 và 4 bản chưa dùng trong ví khách khác, khi khách bấm "Đổi", thì báo "…Mã đã hết lượt: 10 lượt đã được dùng hoặc đang nằm trong ví khách khác. Điểm của bạn được giữ nguyên." và điểm không đổi (D-120). | ☐ |
| KT-4.3.2-5 | Cho mã "chỉ khách mới" và khách đã có một đơn chưa huỷ, khi bấm "Đổi", thì báo "Mã X chỉ dành cho khách chưa có đơn hàng nào…" và điểm không đổi (D-120). | ☐ |
| KT-4.3.2-6 | Cho mã còn 3 lượt, khi mở trang Điểm, thì cạnh mã hiện "Còn 3 lượt"; mã trong ví đã bị tiệm tắt có huy hiệu "Mã tạm ngưng" (D-120). | ☐ |

**US-4.3.3** · S · Đã có  
Là khách hàng, tôi muốn bấm đổi hai lần liên tiếp mà không bị trừ quá số dư.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.3.3-1 | Cho khách có 100 điểm, khi gửi đồng thời hai yêu cầu đổi mã 100 điểm, thì chỉ một yêu cầu thành công và điểm không âm. | ☐ |

#### UC-4.4 Gửi liên hệ

**US-4.4.1** · S · Đã có  
Là khách (kể cả chưa đăng nhập), tôi muốn gửi tin nhắn cho tiệm để hỏi hoặc góp ý.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.4.1-1 | Cho form hợp lệ, khi gửi, thì có dòng `contacts` trạng thái `new` và hiện "Đã gửi tin nhắn thành công… Email này đã gửi 1/5 tin trong 24 giờ, còn gửi được 4 tin." (D-113). | ☐ |
| KT-4.4.1-2 | Cho nội dung 5 ký tự, khi gửi, thì báo "Nội dung liên hệ phải có ít nhất 10 ký tự." và form giữ dữ liệu. | ☐ |

**US-4.4.2** · S · Đã có  
Là chủ tiệm, tôi muốn form liên hệ chống spam để hộp thư không bị rác.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.4.2-1 | Cho cùng một IP đã gửi 3 tin trong 10 phút, khi gửi tin thứ 4, thì bị từ chối kèm số điện thoại tiệm. | ☐ |
| KT-4.4.2-2 | Cho ô bẫy `website` có dữ liệu, khi gửi, thì không lưu nhưng vẫn hiện thông báo thành công. | ☐ |
| KT-4.4.2-3 | Cho một email đã gửi 5 tin trong 24 giờ (từ các máy khác nhau), khi gửi tin thứ 6, thì ô email báo "Email này đã gửi 5 tin trong 24 giờ qua…" và không lưu (D-112). | ☐ |
| KT-4.4.2-4 | Cho email đã gửi một nội dung trong 24 giờ, khi gửi lại đúng nội dung đó, thì báo "Bạn đã gửi đúng nội dung này rồi…" và không lưu (D-112). | ☐ |
| KT-4.4.2-5 | Cho nội dung có `http://` hoặc `www.`, khi gửi, thì ô nội dung báo "Nội dung liên hệ không được chứa liên kết…" (D-112). | ☐ |

#### UC-4.5 Xem tin tức, bình luận

**US-4.5.1** · S · Đã có  
Là khách, tôi muốn đọc tin tức theo chuyên mục để biết khuyến mãi và sự kiện.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.5.1-1 | Cho 8 bài đã đăng, khi mở `/tin-tuc`, thì trang 1 có 6 bài mới nhất. | ☐ |
| KT-4.5.1-2 | Cho bài có `published_at` ở tương lai, khi mở theo slug, thì nhận 404. | ☐ |

**US-4.5.2** · S · Đã có  
Là khách hàng đã đăng nhập, tôi muốn bình luận dưới bài để trao đổi với tiệm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.5.2-1 | Cho nội dung hợp lệ, khi gửi, thì bình luận hiện ngay dưới bài. | ☐ |
| KT-4.5.2-2 | Cho khách vừa bình luận 10 giây trước, khi gửi tiếp, thì báo "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp." | ☐ |
| KT-4.5.2-3 | Cho khách chưa đăng nhập, khi bấm "Đăng nhập để bình luận", thì sau khi đăng nhập được đưa về đúng ô bình luận của bài. | ☐ |
| KT-4.5.2-4 | Cho khách vừa bình luận 10 giây trước, khi gửi tiếp, thì báo "Bạn vừa gửi bình luận. Vui lòng đợi thêm 20 giây rồi gửi tiếp." và nút gửi đếm ngược (D-123). | ☐ |
| KT-4.5.2-5 | Cho bình luận của khách đã bị tiệm ẩn, khi khách sửa và lưu, thì bình luận chuyển "Chờ xem lại", báo "Đã lưu bản sửa. Bình luận sẽ hiện sau khi tiệm xem lại." và khách khác chưa thấy (D-123). | ☐ |

**US-4.5.3** · S · **Cần làm**  
Là khách hàng, tôi muốn xoá bình luận của mình để sửa sai sót.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.5.3-1 | Cho bình luận của chính khách, khi bấm "Xoá", thì bình luận không còn hiện; bình luận của người khác không có nút xoá. | ☐ |

#### UC-4.6 Xử lý liên hệ

**US-4.6.1** · S · Đã có  
Là nhân viên, tôi muốn xem và lọc tin liên hệ mới để không bỏ sót khách.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.6.1-1 | Cho 3 tin `new`, khi vào quản trị, thì menu "Liên hệ" có huy hiệu 3. | ☐ |
| KT-4.6.1-2 | Cho lọc `?trang-thai=moi`, khi xem danh sách, thì chỉ có tin chưa xử lý, 20 tin/trang. | ☐ |

**US-4.6.2** · S · Đã có  
Là nhân viên, tôi muốn đánh dấu đã xử lý hoặc mở lại tin để cả nhóm biết tin nào xong.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.6.2-1 | Cho tin `new`, khi bấm "Đánh dấu đã xử lý", thì tin thành `handled` và nhật ký có `contact.handled`. | ☐ |
| KT-4.6.2-2 | Cho nhân viên (không phải chủ tiệm), khi gửi yêu cầu xoá tin, thì bị chặn. | ☐ |

#### UC-4.7 Gửi email CSKH

**US-4.7.1** · M · **Cần làm**  
Là nhân viên, tôi muốn trả lời khách bằng email ngay trong trang liên hệ để không phải chép địa chỉ sang ứng dụng khác.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.7.1-1 | Cho tin liên hệ có email, khi nhân viên soạn và gửi, thì khách nhận thư, `customer_emails` có dòng `sent` và tin thành `handled`. | ☐ |
| KT-4.7.1-2 | Cho SMTP lỗi, khi gửi, thì báo "Chưa gửi được email…", nội dung được lưu với `status = 'failed'` và tin vẫn `new`. | ☐ |
| KT-4.7.1-3 | Cho nội dung dưới 10 ký tự, khi gửi, thì bị từ chối và giữ nội dung đã soạn. | ☐ |

**US-4.7.2** · S · **Cần làm**  
Là chủ tiệm, tôi muốn xem lịch sử thư đã gửi cho một khách để biết ai đã nói gì.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.7.2-1 | Cho khách đã nhận 2 thư, khi mở chi tiết khách hoặc chi tiết liên hệ, thì thấy 2 thư kèm người gửi và thời điểm. | ☐ |

#### UC-4.8 Xử lý khách không hài lòng (tặng mã giảm giá)

**US-4.8.1** · M · **Cần làm**  
Là chủ tiệm, tôi muốn tặng riêng một khách mã giảm giá vào ví để bù cho trải nghiệm không tốt.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.8.1-1 | Cho mã chỉ phát vào ví đang chạy, khi chủ tiệm tặng cho khách A kèm lý do, thì ví khách A có mã đó với nhãn "Quà từ tiệm". | ☐ |
| KT-4.8.1-2 | Cho khách B không có mã trong ví, khi nhập mã đó ở thanh toán, thì bị từ chối. | ☐ |
| KT-4.8.1-3 | Cho mã tặng không có trong danh sách đổi điểm, khi khách mở `/tai-khoan/diem`, thì mã không hiện ở mục "Đổi điểm". | ☐ |
| KT-4.8.1-4 | Cho lý do rỗng, khi tặng, thì báo "Vui lòng nhập lý do tặng mã." | ☐ |

**US-4.8.2** · S · **Cần làm**  
Là khách hàng, tôi muốn nhận email báo có mã quà để biết mà dùng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.8.2-1 | Cho chủ tiệm chọn "Gửi email báo khách", khi tặng thành công, thì khách nhận thư có mã, giá trị và hạn dùng; lỗi gửi thư không làm mất mã đã tặng. | ☐ |

#### UC-4.9 Xử lý đánh giá

**US-4.9.1** · S · Đã có  
Là nhân viên, tôi muốn lọc và ẩn đánh giá vi phạm để trang món sạch sẽ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.9.1-1 | Cho đánh giá đang hiện, khi bấm "Ẩn", thì đánh giá không còn ở trang món và điểm trung bình món được tính lại. | ☐ |
| KT-4.9.1-2 | Cho lọc `?sao=1`, khi xem danh sách, thì chỉ có đánh giá 1 sao. | ☐ |
| KT-4.9.1-3 | Cho đánh giá 4 sao bị chặn do từ cấm nhưng nội dung đúng mực, khi nhân viên bấm "Cho hiện", thì đánh giá hiện ở trang món và khách được cộng điểm thưởng (D-23). | ☐ |

**US-4.9.2** · M · **Cần làm**  
Là nhân viên, tôi muốn ghi lại kết quả liên hệ khách về một đánh giá xấu để có bằng chứng khách đồng ý.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.9.2-1 | Cho đánh giá 1 sao, khi nhân viên chọn "Khách đồng ý đánh giá lại" kèm ghi chú, thì đánh giá lưu kết quả, người ghi và thời điểm. | ☐ |
| KT-4.9.2-2 | Cho kết quả "Không liên lạc được", khi lưu, thì đánh giá vẫn ở hàng chờ xử lý và đếm số lần liên hệ. | ☐ |

**US-4.9.3** · M · **Bỏ** (D-39: nhân viên không xoá đánh giá, chỉ ẩn đánh giá vi phạm)  
~~Là chủ tiệm, tôi muốn xoá đánh giá khi khách đã đồng ý để tôn trọng ý kiến khách.~~

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| ~~KT-4.9.3-1~~ | (Bỏ, D-39) Cho đánh giá có kết quả "Khách đồng ý xoá", khi bấm "Xoá", thì đánh giá thành `deleted`, biến mất khỏi mọi món trong đơn, điểm được tính lại, nhật ký có `review.delete`. | ☐ |
| ~~KT-4.9.3-2~~ | (Bỏ, D-39) Cho đánh giá chưa có kết quả đồng ý, khi bấm "Xoá", thì báo "Cần ghi nhận khách đồng ý xoá trước khi xoá đánh giá." | ☐ |

**US-4.9.4** · M · **Cần làm** · D-29  
Là khách hàng đã đánh giá 1–2 sao, tôi muốn sau khi tiệm xử lý xong và tôi đồng ý đánh giá lại thì nhận được quà khi đánh giá mới đạt từ 3 sao, không chứa từ cấm (D-29).

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.9.4-1 | Cho quà đánh giá lại cấu hình là "mã nhân viên tặng / nâng cấp", đánh giá 2 sao đã ghi "Khách đồng ý đánh giá lại" và có mã tặng 30.000đ đang "Chờ đánh giá lại", khi khách sửa thành 5 sao không chứa từ cấm, thì đánh giá hiện ở trang món và mã vào ví khách. | ☐ |
| KT-4.9.4-2 | Cho quà đánh giá lại cấu hình là "thưởng riêng" 10 điểm, khi đánh giá lại như trên được duyệt, thì khách được cộng 10 điểm và sổ điểm ghi "Quà đánh giá lại". | ☐ |
| KT-4.9.4-3 | Cho đánh giá 1 sao không chứa từ cấm, khi nhân viên lưu kết quả "Khách không đồng ý", thì đánh giá vẫn hiện như cũ ở trang món, không có quà, mã chờ (nếu có) bị huỷ, việc xử lý được đóng. | ☐ |
| KT-4.9.4-4 | Cho khách đã đồng ý đánh giá lại, khi bản mới vẫn 2 sao, thì không có quà: không chứa từ cấm thì bản mới hiện thay bản cũ, chứa từ cấm thì ẩn và vào lại danh sách cần xử lý. | ☐ |
| KT-4.9.4-5 | Cho nhân viên chưa ghi kết quả liên hệ, khi khách tự sửa 2 sao thành 5 sao, thì đánh giá hiện nhưng không có quà đánh giá lại. | ☐ |

#### UC-4.10 Xử lý sự cố

**US-4.10.1** · L · **Cần làm** · chờ nhóm chốt  
Là nhân viên, tôi muốn ghi nhận sự cố gắn với một đơn để theo dõi tới khi xử lý xong.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.10.1-1 | Cho chi tiết đơn, khi nhân viên tạo sự cố loại "Giao thất bại" kèm mô tả, thì có sự cố `open` và lịch sử đơn có dòng "Ghi nhận sự cố". | ☐ |
| KT-4.10.1-2 | Cho sự cố đã chọn cách xử lý, khi đóng với kết quả, thì sự cố thành `resolved` và lưu người, thời điểm. | ☐ |
| KT-4.10.1-3 | Cho sự cố chưa có kết quả, khi đóng, thì báo "Vui lòng ghi kết quả xử lý." | ☐ |

**US-4.10.2** · M · **Cần làm** · chờ nhóm chốt  
Là nhân viên, tôi muốn thấy ngay tiền khách chuyển cho đơn đã huỷ để hoàn lại kịp thời.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.10.2-1 | Cho giao dịch tiền vào có nội dung khớp một đơn đã huỷ, khi SePay báo về, thì hệ thống tạo sự cố "Tiền về cho đơn đã huỷ" gắn đơn và giao dịch. | ☐ |
| KT-4.10.2-2 | Cho sự cố đó, khi nhân viên ghi "Đã hoàn", thì giao dịch không còn ở danh sách chưa khớp. | ☐ |

**US-4.10.3** · M · **Cần làm** · chờ nhóm chốt  
Là chủ tiệm, tôi muốn chặn COD với khách bom hàng nhiều lần để giảm thiệt hại.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.10.3-1 | Cho khách có 2 đơn bị huỷ với lý do "Khách không nhận hàng", khi khách tới bước thanh toán, thì không thấy lựa chọn COD. | ☐ |
| KT-4.10.3-2 | Cho chủ tiệm gỡ cờ, khi khách đặt lại, thì COD hiện lại. | ☐ |

#### UC-4.11 Quản lý tin tức và bình luận

**US-4.11.1** · S · Đã có  
Là chủ tiệm, tôi muốn soạn bài, lưu nháp và hẹn giờ đăng để chủ động lịch truyền thông.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.11.1-1 | Cho bài có `published_at` ngày mai, Thì danh sách quản trị gắn "Hẹn giờ đăng" và khách chưa thấy bài. | ☐ |
| KT-4.11.1-2 | Cho nội dung dưới 10 ký tự, Khi Lưu, Thì báo "Nội dung bài viết phải có ít nhất 10 ký tự." | ☐ |
| KT-4.11.1-3 | Cho xoá bài, Thì bình luận của bài cũng bị xoá. | ☐ |
| KT-4.11.1-4 | Cho một bài hẹn đăng ngày mai, khi chủ tiệm mở tab "Hẹn giờ đăng", thì thấy bài đó; tab "Đã đăng" không có bài đó (D-123). | ☐ |

**US-4.11.2** · S · Đã có  
Là chủ tiệm, tôi muốn ẩn/xoá bình luận không phù hợp để giữ trang sạch.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.11.2-1 | Cho bình luận đang hiện, Khi bấm Ẩn, Thì khách không còn thấy bình luận đó. | ☐ |
| KT-4.11.2-2 | Cho khách gửi hai bình luận cách nhau 10 giây, Thì lần hai báo "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp." | ☐ |

**US-4.11.3** · S · **Cần làm** · nếu nhóm chọn tiền kiểm  
Là chủ tiệm, tôi muốn bình luận mới phải chờ duyệt mới hiện để không lộ nội dung xấu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-4.11.3-1 | Cho khách gửi bình luận, Thì bình luận ở trạng thái "Chờ duyệt" và khách khác chưa thấy. | ☐ |
| KT-4.11.3-2 | Cho chủ tiệm bấm Duyệt, Thì bình luận hiện ở bài viết. | ☐ |

### QT-5 — Vận hành kho và sản phẩm

#### UC-5.3 Quản lý danh mục

**US-5.3.1** · S · Đã có  
Là chủ tiệm, tôi muốn tạo danh mục cha–con để khách duyệt thực đơn theo nhóm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.3.1-1 | Cho danh mục mới có cha hợp lệ, Khi Lưu, Thì danh mục hiện thụt vào dưới cha trong danh sách. | ☐ |
| KT-5.3.1-2 | Cho chọn cha là chính con cháu của nó, Khi Lưu, Thì báo "Danh mục cha không được là chính danh mục này hoặc danh mục con của nó." | ☐ |

**US-5.3.2** · S · Đã có  
Là chủ tiệm, tôi muốn hệ thống chặn xoá danh mục còn dùng để không mất món hay khuyến mãi.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.3.2-1 | Cho danh mục còn 3 món, Khi Xoá, Thì báo "…vì còn 3 sản phẩm. Hãy chuyển các sản phẩm sang danh mục khác hoặc tắt danh mục." | ☐ |
| KT-5.3.2-2 | Cho danh mục đang được khuyến mãi dùng, Khi Xoá, Thì báo "…đang được dùng trong chương trình khuyến mãi." | ☐ |
| KT-5.3.2-3 | Cho tắt danh mục, Thì mọi món trong đó biến mất khỏi trang khách. | ☐ |

#### UC-5.1 Quản lý sản phẩm

**US-5.1.1** · M · Đã có  
Là chủ tiệm, tôi muốn thêm món kèm ảnh, giá và nhóm lựa chọn để khách đặt được món mới.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.1.1-1 | Cho form hợp lệ có 2 nhóm lựa chọn, Khi bấm Lưu, Thì món, nhóm và lựa chọn được ghi cùng lúc và chuyển tới trang sửa với "Đã thêm sản phẩm." | ☐ |
| KT-5.1.1-2 | Cho giá cũ ≤ giá bán, Khi Lưu, Thì báo "Giá cũ (giá gạch ngang) phải lớn hơn giá bán…" và giữ dữ liệu đã nhập. | ☐ |
| KT-5.1.1-3 | Cho nhóm có min 2 nhưng chỉ 1 lựa chọn đang phục vụ, Khi Lưu, Thì báo lỗi "khách phải chọn ít nhất 2 mục…". | ☐ |
| KT-5.1.1-4 | Cho ảnh 4 MB, Khi Lưu, Thì báo "Ảnh quá lớn. Dung lượng tối đa là 3 MB." và không file nào được lưu. | ☐ |

**US-5.1.2** · S · Đã có  
Là nhân viên, tôi muốn bật/tắt "Tạm hết" ngay trên danh sách để khách không đặt món bếp đã hết.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.1.2-1 | Cho món đang bán, Khi nhân viên bấm công tắc, Thì món chuyển "Tạm hết" không tải lại trang và nhật ký có `product.status`. | ☐ |
| KT-5.1.2-2 | Cho món đang ẩn, Khi bấm công tắc, Thì báo "Sản phẩm đang ẩn. Chủ tiệm cần mở bán lại…". | ☐ |
| KT-5.1.2-3 | Cho nhân viên mở `/admin/san-pham/them`, Thì nhận 403. | ☐ |

**US-5.1.3** · S · Đã có  
Là chủ tiệm, tôi muốn xoá món mà không làm hỏng đơn cũ để lịch sử bán hàng còn nguyên.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.1.3-1 | Cho món đã có trong đơn, Khi bấm Xoá, Thì món chuyển "Đang ẩn" với thông báo tương ứng. | ☐ |
| KT-5.1.3-2 | Cho món chưa có đơn, Khi bấm Xoá, Thì món, nhóm lựa chọn, giá theo kênh và ảnh bị xoá. | ☐ |
| KT-5.1.3-3 | Cho món chưa có đơn nhưng nằm trong một đợt flash sale hoặc đang ghép với món trên sàn, Khi bấm Xoá, Thì món chuyển "Đang ẩn" và thông báo nêu lý do "có trong 1 đợt flash sale" / "đang ghép với 1 món trên sàn" (D-117). | ☐ |

**US-5.1.4** · M · Đã có  
Là chủ tiệm, tôi muốn tăng/giảm giá cả danh mục và xem trước để đổi giá nhanh mà không sai.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.1.4-1 | Cho tăng 10%, làm tròn 1.000đ, Khi xem trước, Thì thấy giá cũ/mới từng món và CSDL chưa đổi. | ☐ |
| KT-5.1.4-2 | Cho có người sửa giá một món sau khi xem trước, Khi Áp dụng, Thì báo "Giá sản phẩm đã thay đổi sau khi xem trước…" và không món nào đổi. | ☐ |
| KT-5.1.4-3 | Cho một món sẽ có giá ≤ 0, Khi xem trước, Thì báo "Không thể áp dụng: 1 sản phẩm…" kèm tên món. | ☐ |
| KT-5.1.4-4 | Cho bảng xem trước 5 món và chủ tiệm bỏ tích 2 món, Khi Áp dụng, Thì chỉ 3 món đổi giá, 2 món giữ giá cũ, nhật ký ghi "(chủ tiệm tự chọn)" (D-116). | ☐ |
| KT-5.1.4-5 | Cho một món ra giá ≤ 0 và chủ tiệm bỏ tích món đó, Khi Áp dụng, Thì vẫn báo "Không thể áp dụng…" và không món nào đổi (D-116). | ☐ |
| KT-5.1.4-6 | Cho bỏ tích mọi món, Khi Áp dụng, Thì báo "Chưa chọn món nào để đổi giá. Hãy tích ít nhất một món ở bảng xem trước." (D-116). | ☐ |
| KT-5.7.1-1 | Cho file CSV sai dòng tiêu đề, Khi tải lên, Thì báo "File không đúng mẫu." kèm "Sai tiêu đề cột: dòng đầu phải gồm đúng 4 cột…" (D-116). | ☐ |
| KT-5.7.1-2 | Cho file mà mọi giá mới trùng giá hiện tại, Khi xem trước, Thì nút Áp dụng bị khoá; gửi thẳng lệnh áp dụng thì báo "Không có món nào đổi giá…" (D-116). | ☐ |

#### UC-5.2 Sửa tag gắn trên mỗi sản phẩm

**US-5.2.1** · S · **Cần làm**  
Là chủ tiệm, tôi muốn gắn nhãn "Bán chạy"/"Mới" cho món để khách chú ý món tôi muốn đẩy.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.2.1-1 | Cho nhóm đã chốt phương án, Khi chủ tiệm chọn nhãn trong form sửa món và Lưu, Thì thẻ món ngoài trang khách hiện nhãn đó. | ☐ |
| KT-5.2.1-2 | Cho món đang "Tạm hết", Thì nhãn "Tạm hết" được ưu tiên hiển thị. | ☐ |
| KT-5.2.1-3 | Cho nhãn không hợp lệ gửi lên, Thì báo "Nhãn không hợp lệ. Vui lòng tải lại trang." | ☐ |
| KT-5.2.1-4 | Cho chủ tiệm tích nhãn "Món mới" ở Giao diện → Trang chủ, Khi lưu, Thì trang chủ có mục "Món mới" tối đa 8 món và link "Xem thêm" tới `/san-pham?nhan=mon-moi` (D-118). | ☐ |
| KT-5.2.1-5 | Cho món thuộc danh mục "Combo", Thì món là combo; không còn nhãn Combo tự gắn (D-118). | ☐ |

**US-5.2.2** · L · **Cần làm** · chỉ khi chọn P-B  
Là khách, tôi muốn lọc món theo tag (ví dụ "Cay", "Chay") để tìm món hợp khẩu vị.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.2.2-1 | Cho món gắn tag "Cay", Khi khách mở `/san-pham?tag=cay`, Thì chỉ thấy món có tag đó và không thấy món ẩn. | ☐ |
| KT-5.2.2-2 | Cho tag không tồn tại, Thì trang hiện danh sách rỗng kèm gợi ý, không lỗi 500. | ☐ |

#### UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món

**US-5.4.1** · S · Đã có  
Là nhân viên kho, tôi muốn khai báo nguyên liệu với đơn vị và ngưỡng cảnh báo để biết khi nào cần nhập thêm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.4.1-1 | Cho nguyên liệu mới, Khi Lưu, Thì tồn = 0 và có thông báo nhắc tạo phiếu nhập. | ☐ |
| KT-5.4.1-2 | Cho tồn ≤ ngưỡng, Thì màn Kho và trang Tổng quan gắn nhãn "Sắp hết"; tồn < 0 gắn "Âm kho". | ☐ |
| KT-5.4.1-3 | Cho nguyên liệu đã có trong sổ kho, Khi Xoá, Thì báo không xoá được. | ☐ |

**US-5.4.2** · M · Đã có · **Cần sửa** theo D-43: nhân viên kho sửa định mức thì chờ chủ tiệm duyệt (UC-5.9)  
Là nhân viên kho, tôi muốn khai định mức nguyên liệu cho từng món để kho tự trừ khi đơn hoàn tất.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.4.2-1 | Cho món có định mức 0,2 kg thịt/phần, Khi đơn 3 phần chuyển Hoàn tất, Thì tồn thịt giảm 0,6 kg và sổ kho có dòng "Xuất theo đơn <mã>". | ☐ |
| KT-5.4.2-2 | Cho đơn đó được xử lý hoàn tất lần nữa, Thì kho không bị trừ lần hai. | ☐ |
| KT-5.4.2-3 | Cho một nguyên liệu nhập hai dòng, Khi Lưu, Thì báo "…bị nhập hai dòng. Hãy gộp lại thành một dòng." | ☐ |
| KT-5.4.2-4 | Cho mở trang định mức, Thì thấy giá vốn ước tính một phần. | ☐ |

**US-5.4.3** · S · Đã có  
Là nhân viên, tôi muốn xem tồn và sổ kho từng nguyên liệu để trả lời "còn hàng không" mà không cần hỏi chủ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.4.3-1 | Cho nhân viên mở `/admin/kho/nguyen-lieu/{id}`, Thì thấy các dòng Nhập/Xuất/Điều chỉnh, 30 dòng/trang. | ☐ |
| KT-5.4.3-2 | Cho nhân viên mở `/admin/kho/nguyen-lieu`, Thì nhận 403. | ☐ |

#### UC-5.5 Lập phiếu nhập hàng

**US-5.5.1** · M · Đã có · **Cần sửa** theo D-43: phiếu do nhân viên kho lập ở "Chờ duyệt", chỉ cộng tồn khi chủ tiệm duyệt (UC-5.9); các ca dưới tính tại lúc duyệt  
Là nhân viên kho, tôi muốn lập phiếu nhập khi nhận hàng để tồn kho và giá vốn luôn đúng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.5.1-1 | Cho tồn 10 kg giá vốn 100.000đ, Khi nhập 10 kg giá 120.000đ, Thì tồn = 20 kg và giá vốn bình quân = 110.000đ. | ☐ |
| KT-5.5.1-2 | Cho tồn đang âm −2 kg, Khi nhập 5 kg giá 90.000đ, Thì giá vốn mới = 90.000đ và tồn = 3 kg. | ☐ |
| KT-5.5.1-3 | Cho phiếu chưa có dòng nào, Khi Lưu, Thì báo "Phiếu nhập chưa có dòng nào…". | ☐ |
| KT-5.5.1-4 | Cho lưu thành công, Thì có mã phiếu dạng `PNyymmdd-XXXX` và mỗi dòng có một dòng sổ kho loại Nhập. | ☐ |

**US-5.5.2** · S · Đã có  
Là chủ tiệm, tôi muốn xem lại danh sách và chi tiết phiếu nhập để đối chiếu với hoá đơn nhà cung cấp.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.5.2-1 | Cho có 31 phiếu, Thì danh sách chia 2 trang (30 phiếu/trang). | ☐ |
| KT-5.5.2-2 | Cho mở chi tiết, Thì thấy nhà cung cấp, người lập, từng dòng SL × đơn giá và tổng tiền. | ☐ |

#### UC-5.6 Lập phiếu kiểm kho (cân kho)

**US-5.6.1** · M · Đã có · **Cần sửa** theo D-43: phiếu có lệch chờ chủ tiệm duyệt, khi duyệt cộng / trừ phần chênh lệch (không ghi đè tồn); các ca dưới tính tại lúc duyệt  
Là nhân viên kho, tôi muốn nhập số đếm thực tế để hệ thống tự điều chỉnh tồn và ghi lý do lệch.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.6.1-1 | Cho tồn hệ thống 5 kg, đếm được 4,5 kg, lý do "hao hụt", Khi Lưu, Thì tồn = 4,5 kg và sổ kho có dòng Điều chỉnh −0,5 kèm "Kiểm kho: hao hụt". | ☐ |
| KT-5.6.1-2 | Cho số đếm bằng tồn hệ thống, Thì phiếu có dòng nhưng sổ kho không có dòng điều chỉnh. | ☐ |
| KT-5.6.1-3 | Cho không nhập ô nào, Khi Lưu, Thì báo "Nhập số đếm thực tế cho ít nhất một nguyên liệu." | ☐ |
| KT-5.6.1-4 | Cho kiểm kho, Thì giá vốn bình quân không đổi. | ☐ |

**US-5.6.2** · M · **Cần làm** · phần thêm, không bắt buộc (D-17)  
Là chủ tiệm, tôi muốn báo cáo xuất–nhập–tồn theo kỳ để "cân kho" cuối tháng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-5.6.2-1 | Cho chọn khoảng ngày, Thì mỗi nguyên liệu có tồn đầu kỳ, tổng nhập, tổng xuất, điều chỉnh, tồn cuối kỳ. | ☐ |
| KT-5.6.2-2 | Cho tồn đầu + nhập − xuất ± điều chỉnh, Thì bằng đúng tồn cuối kỳ tính từ `stock_movements`. | ☐ |

### QT-6 — Khuyến mãi và nội dung

#### UC-6.1 Kịch bản khuyến mãi

**US-6.1.1** · M · Đã có  
Là chủ tiệm, tôi muốn giảm % theo danh mục trong khung giờ để kéo khách giờ thấp điểm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.1.1-1 | Cho chương trình giảm 20% "Đồ uống" 14:00–16:00, Khi khách đặt lúc 15:00, Thì dòng đồ uống được giảm 20% làm tròn xuống tới đồng. | ☐ |
| KT-6.1.1-2 | Cho khung 22:30–02:30, Khi đặt lúc 01:00, Thì vẫn được giảm. | ☐ |
| KT-6.1.1-3 | Cho chỉ nhập giờ bắt đầu, Khi Lưu, Thì báo "Khung giờ trong ngày phải nhập đủ…". | ☐ |

**US-6.1.2** · M · Đã có  
Là chủ tiệm, tôi muốn "mua món danh mục X giảm danh mục Y" để bán kèm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.1.2-1 | Cho giỏ có món X và món Y, Thì món Y được giảm; bỏ món X khỏi giỏ thì món Y hết giảm. | ☐ |
| KT-6.1.2-2 | Cho thiếu danh mục X, Khi Lưu, Thì báo "Chương trình "mua X giảm Y" cần chọn danh mục phải mua kèm (X)." | ☐ |

**US-6.1.3** · S · Đã có  
Là khách, tôi muốn chỉ nhận ưu đãi tốt nhất mỗi món để giá rõ ràng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.1.3-1 | Cho món trúng hai chương trình 10% và 15%, Thì chỉ áp 15% và trang thanh toán hiện nhãn chương trình 15%. | ☐ |

**US-6.1.4** · S · Đã có  
Là chủ tiệm, tôi muốn khuyến mãi tự lặp lại theo ngày, tuần hoặc tháng để không phải tạo lại mỗi đợt.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.1.4-1 | Cho khuyến mãi đợt đầu 08:00–10:00 thứ Sáu, lặp hằng tuần, Khi đợt kết thúc và có người mở trang ưu đãi, Thì chương trình dời sang 08:00–10:00 thứ Sáu tuần sau (D-126). | ☐ |
| KT-6.1.4-2 | Cho đợt đầu ngày 31/10, lặp hằng tháng, chọn "Bỏ qua tháng đó", Thì không có đợt tháng 11, đợt kế tiếp là 31/12 (D-126). | ☐ |
| KT-6.1.4-3 | Cho ngày dừng lặp đã qua, Khi đợt cuối kết thúc, Thì không mở đợt mới và danh sách ghi "(đã hết đợt)" (D-126). | ☐ |
| KT-6.1.4-4 | Cho đợt dài 2 ngày mà lặp hằng ngày, Khi Lưu, Thì báo "Mỗi đợt đang dài hơn khoảng cách giữa hai đợt liền nhau…" (D-126). | ☐ |

#### UC-6.2 Quản lý mã giảm giá

**US-6.2.1** · M · Đã có  
Là chủ tiệm, tôi muốn tạo mã % có trần, mã tiền cố định và mã miễn phí giao có giới hạn lượt để chạy chiến dịch.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.2.1-1 | Cho mã "giam10" nhập chữ thường, Khi Lưu, Thì mã lưu là "GIAM10". | ☐ |
| KT-6.2.1-2 | Cho mã trùng, Khi Lưu, Thì báo "Mã "GIAM10" đã tồn tại." | ☐ |
| KT-6.2.1-3 | Cho mã đã có lượt dùng, Khi Xoá, Thì báo chỉ có thể tắt mã. | ☐ |

**US-6.2.2** · S · Đã có  
Là khách, tôi muốn biết vì sao mã không dùng được để sửa đơn cho đúng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.2.2-1 | Cho tiền hàng sau KM 80.000đ và mã yêu cầu 100.000đ, Thì báo "Mã X áp dụng cho đơn có tiền hàng từ 100.000đ (… là 80.000đ)." | ☐ |
| KT-6.2.2-2 | Cho mã miễn phí giao với đơn đến lấy, Thì báo "…chỉ giảm phí giao hàng, không áp dụng cho đơn đến lấy tại tiệm." | ☐ |
| KT-6.2.2-3 | Cho mã đã hết hạn, Thì báo "Mã X đã hết hạn." | ☐ |

**US-6.2.3** · S · Đã có  
Là chủ tiệm, tôi muốn mã không bị dùng vượt tổng lượt khi nhiều khách đặt cùng lúc.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.2.3-1 | Cho mã còn 1 lượt và hai khách đặt cùng lúc, Thì chỉ một đơn được tạo với mã; người kia nhận "Mã X vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại." | ☐ |
| KT-6.2.3-2 | Cho đơn dùng mã bị huỷ, Thì `used_count` giảm 1 và khách dùng lại được. | ☐ |

**US-6.2.4** · S · Đã có  
Là chủ tiệm, tôi muốn mã giảm giá lặp theo lịch với lượt dùng làm mới mỗi đợt để chạy chương trình định kỳ bằng cùng một mã.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.2.4-1 | Cho mã THU6VUI lặp hằng tuần, mỗi khách 1 lượt, khách đã dùng ở đợt trước, Khi sang đợt mới, Thì khách dùng lại được và `used_count` của mã về 0 (D-126). | ☐ |
| KT-6.2.4-2 | Cho đơn dùng mã ở đợt trước bị huỷ sau khi mã đã sang đợt mới, Thì `used_count` của đợt mới không giảm (D-126). | ☐ |
| KT-6.2.4-3 | Cho mã có số điểm để đổi, Khi chọn lặp và Lưu, Thì báo "Mã đổi bằng điểm không đặt lịch lặp được…" (D-126). | ☐ |
| KT-6.2.4-4 | Cho mã đã có người dùng, Khi bấm Xoá, Thì mã bị tắt, báo "Mã X đã có người dùng nên đã tắt, không xoá." và lịch lặp của mã bị xoá (D-120, D-126). | ☐ |
| KT-6.2.4-5 | Cho khách nhập mã khi tiền hàng 80.000đ và mã yêu cầu 100.000đ, Thì câu báo có thêm "Mua thêm 20.000đ để dùng mã." (D-120). | ☐ |

#### UC-6.3 Quản lý hạng thành viên

**US-6.3.1** · S · Đã có  
Là chủ tiệm, tôi muốn đặt các hạng theo tổng chi tiêu và % chiết khấu để thưởng khách thân thiết.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.3.1-1 | Cho thêm hạng "Vàng" từ 2.000.000đ giảm 5% tối đa 30.000đ, Thì mọi khách có tổng chi tiêu ≥ 2.000.000đ được xếp hạng Vàng ngay. | ☐ |
| KT-6.3.1-2 | Cho khách hạng Vàng có tiền hàng sau KM 1.000.000đ, Thì ưu đãi hạng = 30.000đ (bị trần). | ☐ |
| KT-6.3.1-3 | Cho xoá hạng nền 0đ, Thì báo "Không thể xoá hạng nền…". | ☐ |

**US-6.3.2** · S · **Cần làm**  
Là chủ tiệm, tôi muốn được cảnh báo khi đổi mức hạng làm khách bị xuống hạng để tránh khách phàn nàn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.3.2-1 | Cho nâng mức hạng Vàng lên 3.000.000đ, Khi Lưu, Thì hệ thống hiện số khách sẽ bị xuống hạng và yêu cầu xác nhận trước khi ghi. | ☐ |

#### UC-6.4 Module flash sale

**US-6.4.1** · M · **Cần làm**  
Là chủ tiệm, tôi muốn tạo đợt flash sale với giá đặc biệt, số suất và khung giờ để tạo sự kiện bán hàng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.4.1-1 | Cho đợt 11:00–12:00, món A giá 15.000đ, 50 suất, Khi Lưu, Thì đợt hiện ở danh sách với trạng thái "Chưa bắt đầu". | ☐ |
| KT-6.4.1-2 | Cho giá flash ≥ giá bán thường, Khi Lưu, Thì báo lỗi. | ☐ |
| KT-6.4.1-3 | Cho món đã thuộc đợt khác chồng giờ, Khi Lưu, Thì báo lỗi. | ☐ |

**US-6.4.2** · M · **Cần làm**  
Là khách, tôi muốn mua món giá flash trong khung giờ và thấy số suất còn lại để quyết định nhanh.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.4.2-1 | Cho đợt đang chạy, Thì thẻ món hiện giá flash, đồng hồ đếm ngược và "còn N suất". | ☐ |
| KT-6.4.2-2 | Cho đặt thành công 2 suất, Thì `flash_sale_items.held_qty` của món đó tăng 2 và dòng đơn có đơn giá flash; đơn Hoàn tất thì `held_qty` giảm 2, `used_qty` tăng 2 (D-88, D-92). | ☐ |
| KT-6.4.2-3 | Cho ngoài khung giờ, Thì món tính giá thường. | ☐ |
| KT-6.4.2-4 | Cho còn 3 suất, Khi khách đặt 5 suất, Thì từ chối cả dòng, báo "Chỉ còn 3 suất giá flash", không tạo đơn (D-18). | ☐ |
| KT-6.4.2-5 | Cho đơn có một món flash và một món thường, khách nhập mã giảm 10%, Khi tính tiền, Thì mã và ưu đãi hạng chỉ áp cho món thường (D-18). | ☐ |

**US-6.4.3** · L · **Cần làm**  
Là chủ tiệm, tôi muốn hệ thống không bao giờ bán vượt số suất khi nhiều người đặt cùng lúc để không phải huỷ đơn khách.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.4.3-1 | Cho còn 1 suất và hai khách bấm đặt cùng lúc, Thì đúng một đơn được giá flash; khách kia nhận "Món "x" vừa hết suất giá flash…" và không đơn nào được tạo cho khách đó. | ☐ |
| KT-6.4.3-2 | Cho đơn giữ suất bị huỷ hoặc hết hạn thanh toán, Thì `held_qty` giảm đúng số suất của đơn, `used_qty` không đổi, gọi lặp không trả hai lần. | ☐ |
| KT-6.4.3-3 | Cho khách đặt vượt giới hạn mỗi khách của món, Thì báo "Mỗi khách chỉ mua tối đa n suất…" và không tạo đơn; Cho khách đã mua đủ giới hạn từ các đơn trước, Thì dòng đó tính giá thường, giỏ ghi "Bạn đã mua đủ n suất giá flash của món này nên dòng này tính giá thường." và khách vẫn đặt được (D-92). | ☐ |
| KT-6.4.3-4 | Cho chạy thử tải 20 phiên đồng thời với quota 5, Thì tổng suất bán ra = 5. | ☐ |
| KT-6.4.3-5 | Cho món có giới hạn còn 2 phần và đợt flash còn 5 suất, Khi khách đặt 3 suất, Thì bị từ chối vì vượt số phần còn lại; đặt 2 suất thì cả số phần và số suất cùng giảm 2 (D-14, D-18). | ☐ |

**US-6.4.4** · S · Đã có  
Là chủ tiệm, tôi muốn dừng ngay đợt đang chạy và lặp đợt flash sale theo lịch để chạy "giờ vàng" định kỳ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.4.4-1 | Cho đợt đang chạy, Khi bấm "Dừng ngay" và xác nhận, Thì giờ kết thúc = bây giờ, báo "Đã dừng đợt "X". Giá flash đã tắt; đơn đã đặt vẫn giữ giá flash." (D-122). | ☐ |
| KT-6.4.4-2 | Cho khách đang ở trang thanh toán với dòng giá flash và đợt vừa hết suất, Khi bấm đặt hàng, Thì không tạo đơn, báo "Món "x" vừa hết suất giá flash. Giá hiện tại là …" (D-122). | ☐ |
| KT-6.4.4-3 | Cho đợt kết thúc 1 giờ trước và món còn trong giỏ, Thì dòng có ghi chú "Đợt flash sale của món này vừa kết thúc nên dòng này tính giá thường." (D-122). | ☐ |
| KT-6.4.4-4 | Cho đợt 11:00–13:00 lặp hằng ngày, đã giữ 2 và dùng 3 suất, Khi đợt kết thúc, Thì có đợt mới 11:00–13:00 hôm sau với đủ số suất, giữ / dùng bằng 0; đợt cũ giữ nguyên số liệu (D-126). | ☐ |
| KT-6.4.4-5 | Cho đợt A lặp hằng ngày có món X, Khi tạo đợt B có món X chồng giờ với đợt A ngày mai, Thì báo món đã nằm trong đợt "A (đợt lặp lại)" (D-126). | ☐ |
| KT-6.4.4-6 | Cho một món của đợt lặp đã bị ẩn, Khi mở đợt kế tiếp, Thì món đó không được chép sang (D-126). | ☐ |

#### UC-6.5 Quản lý banner và giao diện

**US-6.5.1** · S · Đã có  
Là chủ tiệm, tôi muốn thêm ảnh trình chiếu và popup có liên kết để quảng bá khuyến mãi.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.5.1-1 | Cho banner liên kết `/khuyen-mai`, Khi Lưu, Thì ảnh hiện trên trang chủ theo thứ tự hiển thị. | ☐ |
| KT-6.5.1-2 | Cho liên kết `javascript:alert(1)`, Khi Lưu, Thì báo "Liên kết phải là đường dẫn trong website…". | ☐ |
| KT-6.5.1-3 | Cho popup đang bật, Thì một trình duyệt chỉ thấy popup tối đa một lần mỗi ngày. | ☐ |

**US-6.5.2** · M · Đã có  
Là chủ tiệm, tôi muốn đổi logo, ảnh và chữ của trang khách mà không cần lập trình viên.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.5.2-1 | Cho sửa tiêu đề khối trang chủ, Khi Lưu, Thì trang chủ hiện chữ mới ngay và báo "Đã lưu 1 mục chữ. Website đã cập nhật." | ☐ |
| KT-6.5.2-2 | Cho tải favicon không vuông, Thì báo "Ảnh phải là ảnh vuông…". | ☐ |
| KT-6.5.2-3 | Cho bấm Khôi phục mặc định, Thì trường quay về giá trị gốc và ảnh đã tải bị xoá. | ☐ |

**US-6.5.3** · S · **Cần làm**  
Là chủ tiệm, tôi muốn đặt thời gian bắt đầu/kết thúc cho banner để banner tự tắt khi hết đợt.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.5.3-1 | Cho banner có `ends_at` hôm qua, Thì banner không hiện ở trang khách dù vẫn bật. | ☐ |

**US-6.5.4** · S · Đã có  
Là chủ tiệm, tôi muốn quản lý người lập tiệm, ảnh và cách gộp thẻ ưu đãi, và các trang Chính sách, Hướng dẫn ngay trong Giao diện.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-6.5.4-1 | Cho thêm người lập tiệm "An" kèm ảnh, Khi lưu, Thì trang chủ và trang Giới thiệu hiện thêm "An" theo thứ tự đã đặt (D-125). | ☐ |
| KT-6.5.4-2 | Cho gộp mã A với mã B, Thì trang Khuyến mãi hiện một thẻ của A liệt kê cả hai mã; khách vẫn nhập được từng mã như cũ (D-121). | ☐ |
| KT-6.5.4-3 | Cho thêm trang "Chính sách tích điểm" đường dẫn `tich-diem`, Khi lưu, Thì `/chinh-sach/tich-diem` hiện được và chân trang có link (D-124). | ☐ |
| KT-6.5.4-4 | Cho gỡ trang mặc định "Đổi trả", Thì `/chinh-sach/doi-tra` trả 404 và chân trang không còn link; bấm "Hiện lại" thì có lại (D-124). | ☐ |
| KT-6.5.4-5 | Cho thêm trang trùng đường dẫn đã có, Khi lưu, Thì báo "Đường dẫn trang đã tồn tại. Hãy chọn đường dẫn khác." (D-124). | ☐ |

### QT-7 — Quản trị hệ thống

#### UC-7.1 Quản lý nhân viên

**US-7.1.1** · S · Đã có  
Là chủ tiệm, tôi muốn tạo tài khoản cho nhân viên để họ xử lý đơn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.1.1-1 | Cho email mới và mật khẩu ban đầu hợp lệ, khi tạo, thì có `users` (role `staff`, đã xác minh email) và `staff_profiles`, cùng nhật ký `staff.create`. | ☐ |
| KT-7.1.1-2 | Cho email đã thuộc một khách hàng, khi tạo, thì báo "Email này đã có tài khoản. Hãy dùng email khác." | ☐ |
| KT-7.1.1-3 | Cho nhân viên vừa tạo, khi đăng nhập và mở `/admin/thong-ke`, thì nhận 403. | ☐ |

**US-7.1.2** · S · Đã có  
Là chủ tiệm, tôi muốn khoá nhân viên nghỉ việc ngay lập tức để họ không thao tác tiếp.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.1.2-1 | Cho nhân viên đang mở trang quản trị, khi chủ tiệm khoá, thì request kế tiếp của nhân viên bị đăng xuất với thông báo "Tài khoản đã bị khoá hoặc không còn tồn tại." | ☐ |
| KT-7.1.2-2 | Cho chủ tiệm tự khoá mình qua POST, khi xử lý, thì báo "Bạn không thể tự khoá tài khoản của chính mình." | ☐ |
| KT-7.1.2-3 | Cho chủ tiệm A là chủ tiệm đang hoạt động duy nhất, khi A sửa chính mình thành "Nhân viên", thì báo "Bạn không thể tự hạ quyền của chính mình." và vai trò không đổi. | ☐ |
| KT-7.1.2-4 | Cho trang danh sách nhân viên, khi xem dòng của chính mình, thì không có nút Khoá và Xoá. | ☐ |

**US-7.1.3** · S · Đã có  
Là chủ tiệm, tôi muốn đặt lại mật khẩu khi nhân viên quên.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.1.3-1 | Cho mật khẩu mới hợp lệ và hai ô khớp nhau, khi lưu, thì nhân viên đăng nhập được bằng mật khẩu mới, và có nhật ký `staff.reset_password`. | ☐ |
| KT-7.1.3-2 | Cho hai ô khác nhau, khi lưu, thì báo "Hai mật khẩu nhập không khớp." | ☐ |

**US-7.1.4** · S · Đã có  
Là chủ tiệm, tôi muốn chỉ xoá được tài khoản tạo nhầm, còn tài khoản đã làm việc thì giữ lại để tra lịch sử.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.1.4-1 | Cho tài khoản chưa có dấu vết công việc, khi xoá, thì dòng `users` bị xoá và có nhật ký `staff.delete`. | ☐ |
| KT-7.1.4-2 | Cho tài khoản đã xác nhận một thanh toán, khi xoá, thì báo "… đã có lịch sử thao tác hoặc đơn hàng nên không thể xoá. Hãy khoá tài khoản thay vì xoá." | ☐ |

**US-7.1.5** · M · **Cần làm** · Đề xuất  
Là chủ tiệm, tôi muốn nâng một khách đã có tài khoản thành nhân viên để không phải tạo email mới.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.1.5-1 | Cho khách `customer` có sẵn, khi chủ tiệm chọn "Nâng thành nhân viên" ở trang chi tiết khách, thì `role` đổi thành `staff`, có `staff_profiles` và nhật ký `staff.create`. | ☐ |
| KT-7.1.5-2 | Cho tài khoản đã là nhân viên, khi thao tác, thì không tạo bản trùng. | ☐ |

#### UC-7.2 Thêm role

**US-7.2.1** · S · Đã có · PA1  
Là chủ tiệm, tôi muốn chọn vai trò khi tạo nhân viên để phân quyền đúng việc.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.2.1-1 | Cho form thêm nhân viên, khi mở, thì ô vai trò có đúng 4 lựa chọn: "Nhân viên", "Nhân viên kho", "Người giao hàng", "Chủ tiệm (Admin)" (D-12). | ☐ |
| KT-7.2.1-2 | Cho gửi `role=customer` hoặc giá trị lạ, khi lưu, thì báo "Vai trò không hợp lệ." | ☐ |
| KT-7.2.1-3 | Cho nhân viên kho (tên giá trị đề xuất `warehouse`) đăng nhập, khi mở `/admin/kho/nguyen-lieu`, thì vào được; mở `/admin/don-hang`, thì nhận 403 (D-12). | ☐ |

**US-7.2.2** · L · **Cần làm** · Đề xuất PA2; có sẵn ở `btl/php-thuan`  
Là chủ tiệm, tôi muốn có vai trò "Người giao hàng" chỉ thấy đơn được giao cho mình.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.2.2-1 | Cho nhân viên `shipper`, khi đăng nhập, thì được chuyển tới `/giao-hang`. | ☐ |
| KT-7.2.2-2 | Cho `shipper` mở `/admin/don-hang`, khi xử lý, thì nhận 403. | ☐ |
| KT-7.2.2-3 | Cho chủ tiệm sửa một nhân viên thành `shipper`, khi lưu, thì nhật ký ghi "Nhân viên -> Người giao hàng". | ☐ |

#### UC-7.3 Quản lý khách hàng

**US-7.3.1** · S · Đã có  
Là chủ tiệm, tôi muốn tìm khách theo tên, email hoặc số điện thoại để tra cứu nhanh.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.3.1-1 | Cho từ khoá "0912", khi tìm, thì danh sách chỉ gồm khách có tên, email hoặc số điện thoại chứa "0912". | ☐ |
| KT-7.3.1-2 | Cho lọc "Đã khoá", khi xem, thì chỉ hiện khách `status='locked'`. | ☐ |
| KT-7.3.1-3 | Cho hơn 20 khách, khi xem, thì có phân trang 20 dòng/trang. | ☐ |

**US-7.3.2** · S · Đã có  
Là chủ tiệm, tôi muốn khoá khách gian lận để họ không đặt hàng được nữa.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.3.2-1 | Cho khách đang `active`, khi khoá, thì `status='locked'`, có nhật ký `customer.lock`, và khách không đăng nhập được. | ☐ |
| KT-7.3.2-2 | Cho khách bị khoá đang có phiên, khi khách mở `/tai-khoan`, thì bị đăng xuất. | ☐ |
| KT-7.3.2-3 | Cho khách bị khoá, khi mở khoá, thì khách đăng nhập lại được và đơn, điểm, địa chỉ vẫn nguyên. | ☐ |

**US-7.3.3** · S · Đã có<br>
Là chủ tiệm, tôi muốn xem lịch sử đơn của khách để hỗ trợ tra cứu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.3.3-1 | Cho khách có hơn 20 đơn, khi chủ tiệm mở chi tiết và chuyển trang lịch sử, thì mỗi trang hiện tối đa 20 đơn và trang kế tiếp có các đơn tiếp theo. | ☐ |
| KT-7.3.3-2 | Cho nhân viên mở chi tiết khách có đơn hàng, khi xem, thì không có lịch sử đơn và không truy cập được dữ liệu đó qua tham số trang. | ☐ |

#### UC-7.4 Cấu hình tiệm

**US-7.4.1** · S · Đã có  
Là chủ tiệm, tôi muốn sửa phí giao theo khu vực để tính đúng tiền ship.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.4.1-1 | Cho khu vực "Đống Đa", khi đổi phí từ 15.000đ sang 20.000đ, thì nhật ký `zone.update` ghi "phí 15.000đ -> 20.000đ". | ☐ |
| KT-7.4.1-2 | Cho khu vực đang có địa chỉ khách dùng, khi xoá, thì khu vực chuyển sang ngừng giao, không bị xoá. | ☐ |
| KT-7.4.1-3 | Cho thêm khu vực trùng tên, khi lưu, thì báo "Đã có khu vực tên "…"." | ☐ |

**US-7.4.2** · S · Đã có  
Là chủ tiệm, tôi muốn nhập tài khoản ngân hàng để khách thanh toán bằng VietQR.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.4.2-1 | Cho chỉ nhập 3/4 ô ngân hàng, khi lưu, thì báo "Thông tin tài khoản ngân hàng phải nhập đủ cả 4 ô, …" | ☐ |
| KT-7.4.2-2 | Cho tên chủ tài khoản "nguyen van a", khi lưu, thì hệ thống lưu "NGUYEN VAN A". | ☐ |
| KT-7.4.2-3 | Cho tên có dấu "NGUYỄN", khi lưu, thì báo lỗi "phải viết HOA KHÔNG DẤU". | ☐ |

**US-7.4.3** · S · Đã có  
Là chủ tiệm, tôi muốn đặt giờ nhận đơn và cách tính điểm thưởng đánh giá (theo giá trị đơn hoặc cố định, D-10) mà không cần lập trình viên. *(Code hiện có chỉ có tỉ lệ tiền / điểm, cần thêm cách tính cố định.)*

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.4.3-1 | Cho giờ mở và giờ đóng trùng nhau, khi lưu, thì báo "Giờ mở cửa và giờ đóng cửa không được trùng nhau." | ☐ |
| KT-7.4.3-2 | Cho số tiền mỗi điểm là 500, khi lưu, thì báo "… hoặc từ 1.000đ trở lên." | ☐ |
| KT-7.4.3-3 | Cho bấm lưu mà không đổi gì, khi xử lý, thì không có dòng nhật ký mới. | ☐ |
| KT-7.4.3-4 | Cho chọn cách tính "cố định" và nhập 1.500 điểm, khi lưu, thì báo vượt giới hạn 0–1.000. | ☐ |
| KT-7.4.3-5 | Cho đổi cách tính từ "theo giá trị đơn" sang "cố định", khi duyệt một đánh giá sau đó, thì điểm cộng theo cách mới; đánh giá đã duyệt trước không đổi. | ☐ |
| KT-7.4.3-6 | Cho chủ tiệm thêm từ "xxx" vào danh sách từ cấm, khi khách gửi đánh giá 5 sao chứa "XXX", thì đánh giá vào danh sách cần xử lý, không hiện (D-23). | ☐ |

**US-7.4.4** · S · Đã có  
Là chủ tiệm, tôi muốn chỉnh phí sàn của từng kênh để thống kê ra đúng thực thu.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.4.4-1 | Cho phí "12,5", khi lưu, thì `commission_rate` = 12.50. | ☐ |
| KT-7.4.4-2 | Cho phí "101", khi lưu, thì báo "Phí sàn phải là số từ 0 đến 100 (%), …" | ☐ |

**US-7.4.5** · S · **Cần làm** · D-29  
Là chủ tiệm, tôi muốn chọn quà đánh giá lại là mã nhân viên tặng / nâng cấp hoặc mức thưởng riêng để tuỳ chỉnh chính sách (D-29).

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.4.5-1 | Cho cấu hình mới, khi chủ tiệm mở mục thưởng đánh giá, thì quà đánh giá lại mặc định là "mã nhân viên tặng / nâng cấp"; mức thưởng riêng mặc định 10 điểm, không kèm mã. | ☐ |
| KT-7.4.5-2 | Cho chọn "thưởng riêng" và nhập 1.500 điểm, khi lưu, thì báo vượt giới hạn 0–1.000. | ☐ |

#### UC-7.5 Thống kê doanh thu

**US-7.5.1** · M · Đã có  
Là chủ tiệm, tôi muốn xem doanh thu theo ngày và theo kênh để biết kênh nào bán tốt.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.5.1-1 | Cho không chọn ngày, khi mở trang, thì báo cáo là 30 ngày gần nhất, tính đến hôm nay. | ☐ |
| KT-7.5.1-2 | Cho sàn có cả tổng kết ngày và đơn chi tiết trong cùng ngày, khi xem, thì chỉ tính tổng kết ngày (không cộng trùng). | ☐ |
| KT-7.5.1-3 | Cho chọn "từ" sau "đến", khi xem, thì hệ thống tự đổi chỗ hai ngày. | ☐ |
| KT-7.5.1-4 | Cho nhân viên mở `/admin/thong-ke`, khi xử lý, thì nhận 403. | ☐ |
| KT-7.5.1-5 | Cho ngày sàn chưa có tổng kết và có đơn chi tiết hoàn tất đã thanh toán lẫn đơn chưa thanh toán, khi xem Thống kê/CSV/API, thì chỉ cộng đơn chi tiết đã thanh toán; ngày có tổng kết thì dùng tổng kết thay cho đơn chi tiết. | ☐ |

**US-7.5.2** · S · Đã có  
Là chủ tiệm, tôi muốn biết món bán chạy và tỉ lệ huỷ để điều chỉnh thực đơn.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.5.2-1 | Cho có đơn hoàn tất, khi xem, thì có 2 bảng top 10 (theo số lượng, theo doanh thu). | ☐ |
| KT-7.5.2-2 | Cho 2 đơn huỷ trên 20 đơn ghi nhận, khi xem, thì tỉ lệ huỷ hiện 10,0%. | ☐ |

**US-7.5.3** · S · **Cần làm** · Đề xuất theo BA F-26  
Là chủ tiệm, tôi muốn thấy số khách mới đăng ký trong kỳ để đo hiệu quả khuyến mãi.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.5.3-1 | Cho 5 tài khoản `customer` tạo trong khoảng ngày đã chọn, khi xem thống kê, thì ô "Khách mới" hiện 5. | ☐ |

#### UC-7.6 Xem nhật ký thao tác

**US-7.6.1** · S · Đã có  
Là chủ tiệm, tôi muốn xem ai đã đổi gì trong trang quản trị để truy trách nhiệm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.6.1-1 | Cho nhân viên A vừa huỷ một đơn, khi mở `/admin/nhat-ky`, thì dòng đầu là "Huỷ đơn hàng" của A, kèm IP. | ☐ |
| KT-7.6.1-2 | Cho lọc người = A và ngày = hôm nay, khi xem, thì chỉ hiện thao tác của A trong hôm nay. | ☐ |
| KT-7.6.1-3 | Cho hơn 30 dòng, khi xem, thì có phân trang 30 dòng/trang. | ☐ |
| KT-7.6.1-4 | Cho nhân viên đăng nhập thành công vào trang quản trị, khi chủ tiệm mở nhật ký, thì có dòng "Đăng nhập trang quản trị" của nhân viên kèm thời điểm và IP. | ☐ |

**US-7.6.2** · S · Đã có  
Là chủ tiệm, tôi muốn thao tác chính vẫn thành công khi việc ghi nhật ký bị lỗi.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.6.2-1 | Cho bảng `activity_logs` lỗi ghi, khi khoá một khách, thì khách vẫn bị khoá và lỗi chỉ nằm trong log máy chủ. | ☐ |

#### UC-7.7 Sao lưu, khôi phục CSDL

**US-7.7.1** · S · Đã có  
Là người vận hành, tôi muốn sao lưu CSDL hằng ngày để không mất dữ liệu khi có sự cố.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.7.1-1 | Cho chạy `php bin/db-backup.php`, khi xong, thì có file `<csdl>-YYYYMMDD-HHMMSS.sql.gz` và có nhật ký `backup.create`. | ☐ |
| KT-7.7.1-2 | Cho đã có 10 bản, khi tạo bản thứ 11, thì bản cũ nhất bị xoá. | ☐ |
| KT-7.7.1-3 | Cho mở `/bin/db-backup.php` qua trình duyệt, khi gọi, thì nhận 404 (hoặc không truy cập được vì nằm ngoài `public/`). | ☐ |

**US-7.7.2** · M · Đã có  
Là người vận hành, tôi muốn khôi phục có bước chạy thử và có đường quay lại để không làm hỏng thêm.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.7.2-1 | Cho chạy `php bin/db-restore.php <tên>` không có `--apply`, khi xong, thì chỉ in danh sách bảng, CSDL không đổi. | ☐ |
| KT-7.7.2-2 | Cho chạy với `--apply`, khi xong, thì trước đó có thêm một bản sao lưu an toàn, và nhật ký có `backup.restore`. | ☐ |
| KT-7.7.2-3 | Cho file không có chữ ký `-- tav-db-backup v1`, khi chạy, thì báo "File không phải bản sao lưu do bin/db-backup.php tạo ra." | ☐ |

**US-7.7.3** · M · **Cần làm** · Đề xuất; có sẵn ở `btl/php-thuan`: `app/Controllers/Admin/BackupController.php`  
Là chủ tiệm không rành dòng lệnh, tôi muốn bấm nút sao lưu và tải file về trong trang quản trị.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.7.3-1 | Cho chủ tiệm ở `/admin/sao-luu`, khi bấm "Tạo bản sao lưu", thì danh sách có thêm một bản mới. | ☐ |
| KT-7.7.3-2 | Cho nhân viên mở `/admin/sao-luu`, khi xử lý, thì nhận 403. | ☐ |

**US-7.7.4** · M · **Cần làm** · Đề xuất theo BA F-29  
Là chủ tiệm, tôi muốn bản sao lưu có cả ảnh món và banner để khôi phục được đầy đủ.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.7.4-1 | Cho có ảnh trong thư mục ảnh tải lên, khi sao lưu, thì có thêm file nén ảnh cùng mốc thời gian. | ☐ |

#### UC-7.9 Phản hồi dữ liệu qua API

**US-7.9.1** · S · Đã có<br>
Là ứng dụng ngoài, tôi muốn lấy thống kê doanh thu theo khoảng ngày bằng khoá có quyền đọc đơn hàng.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.9.1-1 | Cho gọi `GET /api/v1/thong-ke/doanh-thu?tu=2026-02-30`, khi gửi ngày không tồn tại, thì nhận HTTP 400 với mã `invalid_parameter`. | ☐ |
| KT-7.9.1-2 | Cho khoảng ngày hợp lệ dài hơn 366 ngày, khi gọi API doanh thu, thì khoảng trả về chỉ còn 366 ngày gần nhất và `data.clamped=true`, không trả lỗi. | ☐ |
| KT-7.9.1-3 | Cho khoá chỉ có quyền đọc thực đơn, khi gọi API doanh thu, thì nhận HTTP 403 với mã `forbidden`. | ☐ |

#### UC-7.11 Xem trang tổng quan quản trị

**US-7.11.1** · S · Đã có<br>
Là chủ tiệm, tôi muốn phân biệt số đơn được đặt với số đơn hoàn tất đã thanh toán trên trang Tổng quan.

| Ca kiểm thử | Tiêu chí (Cho / Khi / Thì) | Kết quả |
|---|---|:-:|
| KT-7.11.1-1 | Cho hôm nay có đơn ở nhiều trạng thái, gồm đơn huỷ và đơn hoàn tất chưa thanh toán, khi xem Tổng quan, thì "Đơn đặt hôm nay" đếm mọi trạng thái còn "Đơn hoàn tất hôm nay" và doanh thu chỉ tính đơn hoàn tất đã thanh toán; doanh thu tuần/tháng và món bán chạy tháng cũng chỉ tính đơn hoàn tất đã thanh toán. | ☐ |
