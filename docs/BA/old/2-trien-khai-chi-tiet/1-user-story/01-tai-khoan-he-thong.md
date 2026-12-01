# User story — Gói 1 Tài khoản và Gói 8 Hệ thống & phân quyền

Triển khai 1 · Tách từ `docs/BA/old/1-tai-lieu-chi-tiet/3-dac-ta-use-case/`01-tai-khoan-he-thong.md`. Mỗi story có mã `US-<gói>.<UC>.<n>` để truy ngược về use case. Tiêu chí chấp nhận dạng Cho / Khi / Thì (phần kiểm thử dùng lại làm ca kiểm thử).

Ước lượng: S ≤ 0,5 ngày · M 1–2 ngày · L > 2 ngày. "Đã có" = dùng làm ca kiểm thử trên `main`.

### UC-1.1 Đăng ký tài khoản

**US-1.1.1** — Là khách vãng lai, tôi muốn tạo tài khoản bằng email để đặt hàng và tích điểm. · S · Đã có
- Cho khách chưa đăng nhập, khi gửi họ tên "Lan Anh", email mới, số "0912345678", mật khẩu "matkhau123", thì hệ thống tạo `users` vai trò `customer`, đăng nhập luôn và chuyển về `/`.
- Cho email đã có tài khoản, khi đăng ký, thì hệ thống báo "Email này đã được đăng ký. …" và giữ lại họ tên, email, số điện thoại đã nhập.
- Cho mật khẩu "12345678" (không có chữ), khi đăng ký, thì hệ thống báo "Mật khẩu phải có cả chữ và số."
- Cho số điện thoại "912345678" (9 số), khi đăng ký, thì hệ thống báo "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0."

**US-1.1.2** — Là khách vãng lai đã bỏ món vào giỏ, tôi muốn giỏ vẫn còn sau khi đăng ký để không phải chọn lại. · S · Đã có
- Cho giỏ session có 2 món, khi đăng ký thành công, thì giỏ thành viên (`cart_items`) có đủ 2 món.
- Cho khách bị chuyển tới đăng nhập từ `/thanh-toan`, khi đăng ký xong, thì hệ thống đưa khách về `/thanh-toan`.

### UC-1.2 Đăng nhập bằng mật khẩu

**US-1.2.1** — Là thành viên, tôi muốn đăng nhập bằng email và mật khẩu để dùng tài khoản. · S · Đã có
- Cho email "LAN@Mail.com " (chữ hoa, có khoảng trắng) và mật khẩu đúng, khi đăng nhập, thì đăng nhập thành công.
- Cho mật khẩu sai, hoặc email không tồn tại, khi đăng nhập, thì cả hai trường hợp đều báo "Email hoặc mật khẩu không đúng."
- Cho tài khoản bị khoá và mật khẩu đúng, khi đăng nhập, thì báo "Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng."

**US-1.2.2** — Là chủ tiệm, tôi muốn hệ thống khoá tạm khi có người thử mật khẩu liên tục để tài khoản không bị dò. · S · Đã có
- Cho 5 lần sai với cùng một email trong 15 phút, khi thử lần thứ 6 (kể cả đúng mật khẩu), thì báo "Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau 15 phút."
- Cho 20 lần sai từ cùng một IP (với nhiều email) trong 15 phút, khi thử tiếp, thì bị chặn với cùng thông báo.
- Cho lần sai cũ nhất đã quá 15 phút, khi thử lại, thì được kiểm tra mật khẩu bình thường.
- Cho đăng nhập đúng, khi thành công, thì các dòng `login_attempts` của email đó bị xoá.

### UC-1.3 Đăng nhập và đăng ký bằng Google

**US-1.3.1** — Là khách vãng lai, tôi muốn đăng ký bằng Google để không phải đặt mật khẩu. · M · Đã có
- Cho email Google chưa có trong hệ thống, khi quay về từ Google, thì hệ thống tạo tài khoản có `password_hash` NULL, `email_verified_at` có giá trị, ảnh đại diện từ Google, và đăng nhập.
- Cho tài khoản đã liên kết Google, khi đăng nhập Google lần sau, thì vào đúng tài khoản cũ, không tạo tài khoản mới.
- Cho người dùng bấm "Huỷ" trên Google, khi quay về, thì báo "Bạn đã huỷ đăng nhập bằng Google."

**US-1.3.2** — Là chủ email thật, tôi muốn người khác không chiếm được tài khoản đã đăng ký trước bằng email của tôi. · S · Đã có
- Cho tài khoản đăng ký thủ công (email chưa xác minh) cùng email Google, khi tôi đăng nhập Google, thì mật khẩu cũ bị xoá và tài khoản được liên kết với Google.
- Cho tham số `state` bị sửa, khi gọi callback, thì báo "Phiên đăng nhập Google không hợp lệ, vui lòng thử lại."

### UC-1.4 Quên mật khẩu

**US-1.4.1** — Là thành viên quên mật khẩu, tôi muốn nhận mã qua email để đặt mật khẩu mới. · M · Đã có
- Cho email có tài khoản, khi gửi yêu cầu, thì hộp thư nhận mã 6 số có hạn 10 phút.
- Cho mã đúng và mật khẩu mới hợp lệ, khi xác nhận, thì mật khẩu đổi, mã bị đánh dấu đã dùng, và về `/dang-nhap` với "Đã đổi mật khẩu. …"
- Cho mã đã quá 10 phút, khi xác nhận, thì báo "Mã không đúng hoặc đã hết hạn. …"
- Cho 5 lần nhập sai mã, khi nhập lần 6 dù đúng mã, thì vẫn bị từ chối và phải yêu cầu mã mới.

**US-1.4.2** — Là chủ tiệm, tôi muốn chức năng quên mật khẩu không để lộ email nào có tài khoản và không bị dùng để spam thư. · S · Đã có
- Cho email không tồn tại, khi gửi yêu cầu, thì thông báo giống hệt trường hợp email có tồn tại và không có thư nào được gửi.
- Cho vừa gửi mã chưa đủ 60 giây, khi bấm "Gửi lại", thì không có mã mới.
- Cho đã gửi 5 mã trong 1 giờ, khi yêu cầu lần 6, thì không có mã mới.
- Cho tài khoản bị khoá, khi yêu cầu mã, thì không gửi thư.

### UC-1.5 Quản lý sổ địa chỉ

**US-1.5.1** — Là thành viên, tôi muốn lưu nhiều địa chỉ nhận hàng để đặt nhanh cho nhà và cơ quan. · M · Đã có
- Cho sổ trống, khi thêm địa chỉ đầu tiên, thì địa chỉ đó tự thành mặc định.
- Cho sổ đã có 10 địa chỉ, khi mở trang, thì form thêm bị ẩn. Nếu vẫn gửi POST thì báo "Sổ địa chỉ chỉ lưu tối đa 10 địa chỉ. …"
- Cho khu vực đã ngừng giao, khi chọn khu vực đó lúc lưu, thì báo "Vui lòng chọn khu vực giao hàng. …"
- Cho id địa chỉ của khách khác, khi sửa hoặc xoá, thì báo "Không tìm thấy địa chỉ trong sổ địa chỉ của bạn."

**US-1.5.2** — Là thành viên, tôi muốn đặt một địa chỉ mặc định để trang thanh toán chọn sẵn. · S · Đã có
- Cho 3 địa chỉ, khi đặt địa chỉ B làm mặc định, thì chỉ B có `is_default=1`.
- Cho xoá địa chỉ đang mặc định, khi xoá xong, thì địa chỉ mới nhất còn lại thành mặc định.
- Cho địa chỉ mặc định thuộc khu vực đã ngừng giao, khi mở `/thanh-toan`, thì hệ thống chọn sẵn địa chỉ còn giao đầu tiên.

### UC-1.6 Quản lý hồ sơ, đổi mật khẩu

**US-1.6.1** — Là thành viên, tôi muốn sửa họ tên và số điện thoại để tiệm liên hệ đúng. · S · Đã có
- Cho họ tên "A" (1 ký tự), khi lưu, thì báo "Họ tên phải từ 2 đến 100 ký tự."
- Cho ô số điện thoại để trống, khi lưu, thì `users.phone` = NULL và báo "Đã cập nhật hồ sơ."
- Cho trang hồ sơ, khi xem, thì ô email bị khoá, không sửa được.

**US-1.6.2** — Là thành viên, tôi muốn đổi mật khẩu khi biết mật khẩu cũ. · S · Đã có
- Cho mật khẩu hiện tại sai, khi đổi, thì báo "Mật khẩu hiện tại không đúng."
- Cho hai ô mật khẩu mới khác nhau, khi đổi, thì báo "Hai mật khẩu mới nhập không khớp."
- Cho dữ liệu hợp lệ, khi đổi, thì đăng nhập lại bằng mật khẩu mới thành công.

**US-1.6.3** — Là thành viên đăng ký bằng Google, tôi muốn tạo mật khẩu để đăng nhập được cả khi không dùng Google. · S · Đã có
- Cho tài khoản `password_hash` NULL, khi mở `/tai-khoan`, thì thấy thẻ "Tạo mật khẩu", không có ô mật khẩu hiện tại.
- Cho đã tạo mật khẩu, khi đăng nhập bằng email + mật khẩu (UC-1.2), thì thành công.

### UC-1.7 Đăng xuất

**US-1.7.1** — Là người dùng máy chung, tôi muốn đăng xuất để người sau không dùng được tài khoản của tôi. · S · Đã có
- Cho đang đăng nhập, khi bấm "Đăng xuất", thì về `/` và mở `/tai-khoan` sẽ bị chuyển tới `/dang-nhap`.
- Cho gửi `POST /dang-xuat` không có CSRF, khi xử lý, thì trả 419 và phiên vẫn còn.
- Cho thành viên có giỏ trong CSDL, khi đăng xuất rồi đăng nhập lại, thì giỏ vẫn còn.

### UC-8.1 Quản lý nhân viên

**US-8.1.1** — Là chủ tiệm, tôi muốn tạo tài khoản cho nhân viên quầy để họ xử lý đơn. · S · Đã có
- Cho email mới và mật khẩu ban đầu hợp lệ, khi tạo, thì có `users` (role `staff`, đã xác minh email) và `staff_profiles`, cùng nhật ký `staff.create`.
- Cho email đã thuộc một khách hàng, khi tạo, thì báo "Email này đã có tài khoản. Hãy dùng email khác."
- Cho nhân viên vừa tạo, khi đăng nhập và mở `/admin/thong-ke`, thì nhận 403.

**US-8.1.2** — Là chủ tiệm, tôi muốn khoá nhân viên nghỉ việc ngay lập tức để họ không thao tác tiếp. · S · Đã có
- Cho nhân viên đang mở trang quản trị, khi chủ tiệm khoá, thì request kế tiếp của nhân viên bị đăng xuất với thông báo "Tài khoản đã bị khoá hoặc không còn tồn tại."
- Cho chủ tiệm tự khoá mình qua POST, khi xử lý, thì báo "Bạn không thể tự khoá tài khoản của chính mình."
- Cho chủ tiệm A là chủ tiệm đang hoạt động duy nhất, khi A sửa chính mình thành "Nhân viên", thì báo "Bạn không thể tự hạ quyền của chính mình." và vai trò không đổi.
- Cho trang danh sách nhân viên, khi xem dòng của chính mình, thì không có nút Khoá và Xoá.

**US-8.1.3** — Là chủ tiệm, tôi muốn đặt lại mật khẩu khi nhân viên quên. · S · Đã có
- Cho mật khẩu mới hợp lệ và hai ô khớp nhau, khi lưu, thì nhân viên đăng nhập được bằng mật khẩu mới, và có nhật ký `staff.reset_password`.
- Cho hai ô khác nhau, khi lưu, thì báo "Hai mật khẩu nhập không khớp."

**US-8.1.4** — Là chủ tiệm, tôi muốn chỉ xoá được tài khoản tạo nhầm, còn tài khoản đã làm việc thì giữ lại để tra lịch sử. · S · Đã có
- Cho tài khoản chưa có dấu vết công việc, khi xoá, thì dòng `users` bị xoá và có nhật ký `staff.delete`.
- Cho tài khoản đã xác nhận một thanh toán, khi xoá, thì báo "… đã có lịch sử thao tác hoặc đơn hàng nên không thể xoá. Hãy khoá tài khoản thay vì xoá."

**US-8.1.5** — Là chủ tiệm, tôi muốn nâng một khách đã có tài khoản thành nhân viên để không phải tạo email mới. · M · Cần làm (Đề xuất)
- Cho khách `customer` có sẵn, khi chủ tiệm chọn "Nâng thành nhân viên" ở trang chi tiết khách, thì `role` đổi thành `staff`, có `staff_profiles` và nhật ký `staff.create`.
- Cho tài khoản đã là nhân viên, khi thao tác, thì không tạo bản trùng.

### UC-8.2 Thêm role

**US-8.2.1** — Là chủ tiệm, tôi muốn chọn vai trò khi tạo nhân viên để phân quyền đúng việc. · S · Đã có (PA1)
- Cho form thêm nhân viên, khi mở, thì ô vai trò có đúng 2 lựa chọn: "Nhân viên", "Chủ tiệm".
- Cho gửi `role=customer` hoặc giá trị lạ, khi lưu, thì báo "Vai trò không hợp lệ."

**US-8.2.2** — Là chủ tiệm, tôi muốn có vai trò "Nhân viên giao hàng" chỉ thấy đơn được giao cho mình. · L · Cần làm (Đề xuất PA2; có sẵn ở `btl/php-thuan`)
- Cho nhân viên `shipper`, khi đăng nhập, thì được chuyển tới `/giao-hang`.
- Cho `shipper` mở `/admin/don-hang`, khi xử lý, thì nhận 403.
- Cho chủ tiệm sửa một nhân viên thành `shipper`, khi lưu, thì nhật ký ghi "Nhân viên quầy -> Nhân viên giao hàng".

### UC-8.3 Quản lý khách hàng

**US-8.3.1** — Là chủ tiệm, tôi muốn tìm khách theo tên, email hoặc số điện thoại để tra cứu nhanh. · S · Đã có
- Cho từ khoá "0912", khi tìm, thì danh sách chỉ gồm khách có tên, email hoặc số điện thoại chứa "0912".
- Cho lọc "Đã khoá", khi xem, thì chỉ hiện khách `status='locked'`.
- Cho hơn 20 khách, khi xem, thì có phân trang 20 dòng/trang.

**US-8.3.2** — Là chủ tiệm, tôi muốn khoá khách gian lận để họ không đặt hàng được nữa. · S · Đã có
- Cho khách đang `active`, khi khoá, thì `status='locked'`, có nhật ký `customer.lock`, và khách không đăng nhập được.
- Cho khách bị khoá đang có phiên, khi khách mở `/tai-khoan`, thì bị đăng xuất.
- Cho khách bị khoá, khi mở khoá, thì khách đăng nhập lại được và đơn, điểm, địa chỉ vẫn nguyên.

### UC-8.4 Cấu hình tiệm

**US-8.4.1** — Là chủ tiệm, tôi muốn sửa phí giao theo khu vực để tính đúng tiền ship. · S · Đã có
- Cho khu vực "Đống Đa", khi đổi phí từ 15.000đ sang 20.000đ, thì nhật ký `zone.update` ghi "phí 15.000đ -> 20.000đ".
- Cho khu vực đang có địa chỉ khách dùng, khi xoá, thì khu vực chuyển sang ngừng giao, không bị xoá.
- Cho thêm khu vực trùng tên, khi lưu, thì báo "Đã có khu vực tên "…"."

**US-8.4.2** — Là chủ tiệm, tôi muốn nhập tài khoản ngân hàng để khách thanh toán bằng VietQR. · S · Đã có
- Cho chỉ nhập 3/4 ô ngân hàng, khi lưu, thì báo "Thông tin tài khoản ngân hàng phải nhập đủ cả 4 ô, …"
- Cho tên chủ tài khoản "nguyen van a", khi lưu, thì hệ thống lưu "NGUYEN VAN A".
- Cho tên có dấu "NGUYỄN", khi lưu, thì báo lỗi "phải viết HOA KHÔNG DẤU".

**US-8.4.3** — Là chủ tiệm, tôi muốn đặt giờ nhận đơn và tỉ lệ tích điểm mà không cần lập trình viên. · S · Đã có
- Cho giờ mở và giờ đóng trùng nhau, khi lưu, thì báo "Giờ mở cửa và giờ đóng cửa không được trùng nhau."
- Cho số tiền mỗi điểm là 500, khi lưu, thì báo "… hoặc từ 1.000đ trở lên."
- Cho bấm lưu mà không đổi gì, khi xử lý, thì không có dòng nhật ký mới.

**US-8.4.4** — Là chủ tiệm, tôi muốn chỉnh phí sàn của từng kênh để thống kê ra đúng thực thu. · S · Đã có
- Cho phí "12,5", khi lưu, thì `commission_rate` = 12.50.
- Cho phí "101", khi lưu, thì báo "Phí sàn phải là số từ 0 đến 100 (%), …"

### UC-8.5 Thống kê doanh thu

**US-8.5.1** — Là chủ tiệm, tôi muốn xem doanh thu theo ngày và theo kênh để biết kênh nào bán tốt. · M · Đã có
- Cho không chọn ngày, khi mở trang, thì báo cáo là 30 ngày gần nhất, tính đến hôm nay.
- Cho sàn có cả tổng kết ngày và đơn chi tiết trong cùng ngày, khi xem, thì chỉ tính tổng kết ngày (không cộng trùng).
- Cho chọn "từ" sau "đến", khi xem, thì hệ thống tự đổi chỗ hai ngày.
- Cho nhân viên mở `/admin/thong-ke`, khi xử lý, thì nhận 403.

**US-8.5.2** — Là chủ tiệm, tôi muốn biết món bán chạy và tỉ lệ huỷ để điều chỉnh thực đơn. · S · Đã có
- Cho có đơn hoàn tất, khi xem, thì có 2 bảng top 10 (theo số lượng, theo doanh thu).
- Cho 2 đơn huỷ trên 20 đơn ghi nhận, khi xem, thì tỉ lệ huỷ hiện 10,0%.

**US-8.5.3** — Là chủ tiệm, tôi muốn thấy số khách mới đăng ký trong kỳ để đo hiệu quả khuyến mãi. · S · Cần làm (Đề xuất theo BA F-26)
- Cho 5 tài khoản `customer` tạo trong khoảng ngày đã chọn, khi xem thống kê, thì ô "Khách mới" hiện 5.

### UC-8.6 Xem nhật ký thao tác

**US-8.6.1** — Là chủ tiệm, tôi muốn xem ai đã đổi gì trong trang quản trị để truy trách nhiệm. · S · Đã có
- Cho nhân viên A vừa huỷ một đơn, khi mở `/admin/nhat-ky`, thì dòng đầu là "Huỷ đơn hàng" của A, kèm IP.
- Cho lọc người = A và ngày = hôm nay, khi xem, thì chỉ hiện thao tác của A trong hôm nay.
- Cho hơn 30 dòng, khi xem, thì có phân trang 30 dòng/trang.

**US-8.6.2** — Là chủ tiệm, tôi muốn thao tác chính vẫn thành công khi việc ghi nhật ký bị lỗi. · S · Đã có
- Cho bảng `activity_logs` lỗi ghi, khi khoá một khách, thì khách vẫn bị khoá và lỗi chỉ nằm trong log máy chủ.

### UC-8.7 Sao lưu, khôi phục CSDL

**US-8.7.1** — Là người vận hành, tôi muốn sao lưu CSDL hằng ngày để không mất dữ liệu khi có sự cố. · S · Đã có
- Cho chạy `php bin/db-backup.php`, khi xong, thì có file `<csdl>-YYYYMMDD-HHMMSS.sql.gz` và có nhật ký `backup.create`.
- Cho đã có 10 bản, khi tạo bản thứ 11, thì bản cũ nhất bị xoá.
- Cho mở `/bin/db-backup.php` qua trình duyệt, khi gọi, thì nhận 404 (hoặc không truy cập được vì nằm ngoài `public/`).

**US-8.7.2** — Là người vận hành, tôi muốn khôi phục có bước chạy thử và có đường quay lại để không làm hỏng thêm. · M · Đã có
- Cho chạy `php bin/db-restore.php <tên>` không có `--apply`, khi xong, thì chỉ in danh sách bảng, CSDL không đổi.
- Cho chạy với `--apply`, khi xong, thì trước đó có thêm một bản sao lưu an toàn, và nhật ký có `backup.restore`.
- Cho file không có chữ ký `-- tav-db-backup v1`, khi chạy, thì báo "File không phải bản sao lưu do bin/db-backup.php tạo ra."

**US-8.7.3** — Là chủ tiệm không rành dòng lệnh, tôi muốn bấm nút sao lưu và tải file về trong trang quản trị. · M · Cần làm (Đề xuất; có sẵn ở `btl/php-thuan`: `app/Controllers/Admin/BackupController.php`)
- Cho chủ tiệm ở `/admin/sao-luu`, khi bấm "Tạo bản sao lưu", thì danh sách có thêm một bản mới.
- Cho nhân viên mở `/admin/sao-luu`, khi xử lý, thì nhận 403.

**US-8.7.4** — Là chủ tiệm, tôi muốn bản sao lưu có cả ảnh món và banner để khôi phục được đầy đủ. · M · Cần làm (Đề xuất theo BA F-29)
- Cho có ảnh trong thư mục ảnh tải lên, khi sao lưu, thì có thêm file nén ảnh cùng mốc thời gian.
