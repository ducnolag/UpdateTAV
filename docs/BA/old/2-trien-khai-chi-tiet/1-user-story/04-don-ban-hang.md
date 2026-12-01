# User story — Gói 4: Xử lý đơn và bán hàng

Triển khai 1 · Tách từ `docs/BA/old/1-tai-lieu-chi-tiet/3-dac-ta-use-case/`04-don-ban-hang.md`. Mỗi story có mã `US-<gói>.<UC>.<n>` để truy ngược về use case. Tiêu chí chấp nhận dạng Cho / Khi / Thì (phần kiểm thử dùng lại làm ca kiểm thử).

### UC-4.1 Xử lý đơn hàng

**US-4.1.1** Là nhân viên quầy, tôi muốn chuyển đơn qua từng bước xác nhận → chuẩn bị → giao → hoàn tất để khách biết đơn đang ở đâu. · Ước lượng: M · Trạng thái: Đã có

- Cho đơn COD `pending`, khi tôi bấm "Xác nhận đơn", thì đơn thành "Đã xác nhận" và có thêm một dòng lịch sử ghi tên tôi.
- Cho đơn ở "Đang chuẩn bị" loại giao tận nơi, khi tôi mở chi tiết, thì chỉ thấy nút "Giao hàng" và "Huỷ đơn".
- Cho đơn đến lấy ở "Đang chuẩn bị", khi tôi mở chi tiết, thì thấy thêm nút "Hoàn tất đơn".
- Cho hai nhân viên cùng bấm "Xác nhận đơn" trên một đơn, khi người thứ hai gửi, thì nhận lỗi `Không thể chuyển đơn từ "Đã xác nhận" sang "Đã xác nhận".`

**US-4.1.2** Là nhân viên quầy, tôi muốn huỷ đơn kèm lý do bắt buộc để khách hiểu vì sao đơn bị huỷ. · Ước lượng: S · Trạng thái: Đã có

- Cho đơn chưa hoàn tất, khi tôi để trống lý do, thì hệ thống báo `Vui lòng nhập lý do huỷ đơn.` và đơn không đổi.
- Cho lý do 3–200 ký tự, khi tôi bấm huỷ, thì đơn "Đã huỷ", `cancel_reason` bắt đầu bằng "Tiệm huỷ:" và lượt mã giảm giá được trả lại.
- Cho đơn đã thanh toán, khi tôi huỷ, thì thông báo nhắc hoàn tiền và trạng thái thanh toán vẫn "Đã thanh toán".

**US-4.1.3** Là chủ tiệm, tôi muốn đơn hoàn tất tự trừ kho, cộng lượt bán và tích điểm để không phải nhập tay. · Ước lượng: M · Trạng thái: Đã có

- Cho đơn có món có định mức, khi đơn chuyển "Hoàn tất", thì mỗi nguyên liệu có một dòng `stock_movements` loại `out` tham chiếu đơn.
- Cho đơn đã trừ kho, khi việc hoàn tất bị gọi lại, thì kho không bị trừ lần hai.
- Cho đơn của khách có tài khoản tổng 95.000₫ và cấu hình 10.000₫/điểm, khi hoàn tất, thì khách được 9 điểm.
- Cho đơn COD chưa thanh toán, khi hoàn tất, thì trạng thái thanh toán thành "Đã thanh toán".

**US-4.1.4** Là nhân viên quầy, tôi muốn được báo khi có đơn mới hoặc khách báo đã chuyển khoản để xử lý kịp. · Ước lượng: S · Trạng thái: Đã có

- Cho tôi đang mở trang quản trị, khi khách đặt đơn website mới, thì trong tối đa khoảng 20 giây hiện thanh "Đơn mới" và tiêu đề tab có "(Đơn mới)".
- Cho tôi đã chạm vào trang ít nhất một lần, khi có đơn mới, thì máy phát tiếng báo.
- Cho có khách bấm "Tôi đã chuyển khoản", khi lượt thăm dò tiếp theo chạy, thì huy hiệu số đơn chờ chuyển sang kiểu khẩn.

### UC-4.2 Nhân viên xác nhận giao dịch

**US-4.2.1** Là nhân viên quầy, tôi muốn xác nhận tay đã nhận tiền chuyển khoản để đơn MoMo/QR tĩnh được xử lý tiếp. · Ước lượng: S · Trạng thái: Đã có

- Cho đơn `momo_qr` `pending` có yêu cầu thanh toán đang chờ, khi tôi bấm "Xác nhận đã nhận tiền", thì đơn thành "Đã thanh toán" và "Đã xác nhận", `payments.confirmed_by` là tôi.
- Cho đơn chuyển khoản chưa có tiền, khi tôi mở chi tiết, thì không thấy nút chuyển trạng thái nào ngoài xác nhận tiền và huỷ.
- Cho yêu cầu thanh toán đã hết hạn, khi tôi bấm xác nhận, thì hệ thống báo lỗi và đơn không đổi.

**US-4.2.2** Là nhân viên quầy, tôi muốn gắn giao dịch ngân hàng chưa khớp vào đúng đơn để khách ghi sai nội dung vẫn được xác nhận. · Ước lượng: M · Trạng thái: Đã có

- Cho giao dịch 120.000₫ chưa khớp và đơn đang chờ 120.000₫, khi tôi gắn bằng mã đơn, thì đơn được xác nhận thanh toán và giao dịch biến khỏi danh sách chưa khớp.
- Cho giao dịch 100.000₫ và đơn chờ 120.000₫, khi tôi gắn, thì hệ thống báo giao dịch ít tiền hơn và không gắn.
- Cho giao dịch đã gắn với đơn khác, khi tôi gắn lại, thì báo `Giao dịch này đã được gắn với một đơn khác.`

### UC-4.3 Hoàn tiền, in hoá đơn

**US-4.3.1** Là nhân viên quầy, tôi muốn ghi nhận đã hoàn tiền cho đơn huỷ sau khi thu tiền để sổ sách khớp. · Ước lượng: S · Trạng thái: Đã có

- Cho đơn đã huỷ và đã thanh toán, khi tôi bấm "Đã hoàn tiền" kèm ghi chú, thì trạng thái thanh toán thành "Đã hoàn tiền" và lịch sử ghi số tiền đã hoàn.
- Cho đơn đã hoàn, khi tôi bấm lại, thì báo `Đơn này đã được ghi nhận hoàn tiền trước đó.`
- Cho đơn chưa huỷ, khi tôi gửi yêu cầu hoàn, thì báo `Chỉ ghi nhận hoàn tiền cho đơn đã huỷ.`

**US-4.3.2** Là nhân viên quầy, tôi muốn in hoá đơn khổ 80 mm để đưa khách và dán lên túi hàng. · Ước lượng: S · Trạng thái: Đã có

- Cho một đơn bất kỳ, khi tôi bấm "In hoá đơn", thì tab mới mở trang hoá đơn và hộp thoại in tự hiện.
- Cho chủ tiệm đã đổi tiêu đề hoá đơn trong cấu hình, khi in, thì hoá đơn dùng tiêu đề mới.
- Cho đơn tổng 125.000₫, khi in, thì hoá đơn có dòng số tiền bằng chữ tương ứng.

### UC-4.4 Bán tại quầy

**US-4.4.1** Là nhân viên quầy, tôi muốn chọn món, xem tổng tiền và lưu đơn đã thu tiền để bán nhanh cho khách tại tiệm. · Ước lượng: M · Trạng thái: Đã có

- Cho tôi chọn 2 món kênh "Tại quầy" có khuyến mãi đang chạy, khi giỏ thay đổi, thì phần tính tiền hiện dòng giảm giá và tổng mới.
- Cho giỏ hợp lệ, khi tôi bấm lưu, thì đơn được tạo ở "Hoàn tất" + "Đã thanh toán", phương thức "Tiền mặt", và có nút "In hoá đơn".
- Cho món đang tạm hết, khi tôi cố lưu đơn có món đó, thì báo `Món "<tên>" đang tạm hết hàng.` và giỏ vẫn được giữ.
- Cho tổng tiền hàng trên 50.000.000₫, khi lưu, thì bị từ chối.

**US-4.4.2** Là nhân viên quầy, tôi muốn ghi chi tiết một đơn sàn kèm mã đơn sàn để số liệu món bán và kho đúng. · Ước lượng: S · Trạng thái: Đã có

- Cho kênh GrabFood có giá riêng và phí 25%, khi tôi lưu đơn 100.000₫, thì đơn dùng giá riêng, không giảm, `channel_fee` = 25.000₫.
- Cho mã đơn sàn đã được ghi cho kênh đó, khi tôi lưu lại cùng mã, thì báo trùng và không tạo đơn.
- Cho mã đơn sàn có dấu cách hoặc chữ có dấu, khi lưu, thì báo sai định dạng.

**US-4.4.3** Là nhân viên quầy, tôi muốn tìm khách theo số điện thoại để đơn tại quầy được tích điểm vào tài khoản của khách. · Ước lượng: M · Trạng thái: Cần làm

- Cho khách có tài khoản với số 0901234567, khi tôi nhập số đó, thì hệ thống hiện tên, hạng và điểm của khách.
- Cho tôi đã gắn khách, khi lưu đơn, thì đơn có `user_id` của khách và khách được cộng điểm theo tỉ lệ cấu hình.
- Cho số điện thoại không thuộc tài khoản nào, khi tìm, thì hệ thống báo chưa có tài khoản và đơn vẫn lưu như khách lẻ.
- Cho tài khoản bị khoá, khi tìm, thì không cho gắn.

**US-4.4.4** Là nhân viên quầy, tôi muốn mở nhiều đơn cùng lúc để phục vụ nhiều khách xếp hàng mà không mất giỏ đang soạn. · Ước lượng: M · Trạng thái: Cần làm

- Cho tôi đang soạn Đơn 1, khi tôi mở thêm Đơn 2, thì giỏ Đơn 1 vẫn giữ nguyên.
- Cho có 3 đơn đang mở, khi tôi lưu Đơn 2, thì chỉ Đơn 2 được tạo và đóng; Đơn 1 và 3 còn nguyên.
- Cho tôi tải lại trang, khi màn hình mở lại, thì các đơn đang soạn vẫn còn (trên cùng trình duyệt).

### UC-4.5 Nhập tổng kết doanh thu sàn

**US-4.5.1** Là chủ tiệm, tôi muốn nhập số đơn và doanh thu mỗi sàn mỗi ngày để biết tiền thực nhận sau phí. · Ước lượng: M · Trạng thái: Đã có

- Cho ShopeeFood phí 20%, khi tôi nhập doanh thu 1.000.000₫ và để trống phí, thì phí lưu là 200.000₫ và tiền tiệm nhận là 800.000₫.
- Cho ngày đó đã có tổng kết, khi tôi lưu lại, thì dòng cũ được ghi đè và thông báo "Đã cập nhật tổng kết".
- Cho ngày ở tương lai, khi lưu, thì báo `Ngày tổng kết không được ở tương lai.`
- Cho doanh thu > 0 và số đơn 0, khi lưu, thì báo lỗi.

**US-4.5.2** Là chủ tiệm, tôi muốn nhập tiền sàn thực trả và được nhắc ngày chưa nhập để đối soát không sót. · Ước lượng: S · Trạng thái: Đã có

- Cho net 800.000₫, khi tôi nhập thực nhận 790.000₫, thì hệ thống báo chênh lệch -10.000₫.
- Cho hôm qua sàn đang bật chưa có tổng kết, khi tôi mở trang Tổng quan, thì thấy nhắc (ngày, sàn) đó.
- Cho nhân viên role `staff`, khi mở `/admin/tong-ket-san`, thì bị từ chối truy cập.

### UC-4.6 Giao hàng

**US-4.6.1** Là nhân viên quầy, tôi muốn phân công đơn giao tận nơi cho một người giao để biết ai đang cầm đơn. · Ước lượng: M · Trạng thái: Cần làm (có sẵn ở `btl/php-thuan`, chờ chốt phương án)

- Cho đơn giao tận nơi "Đã xác nhận", khi tôi chọn người giao và bấm phân công, thì đơn có người giao và lịch sử ghi "Phân công giao cho <tên>".
- Cho đơn chưa phân công, khi tôi bấm "Giao hàng", thì hệ thống yêu cầu phân công trước.
- Cho đơn đã "Đang giao", khi tôi đổi người giao, thì bị từ chối.

**US-4.6.2** Là người giao hàng, tôi muốn xem đơn của mình và báo đã giao hoặc giao thất bại để quầy cập nhật đơn. · Ước lượng: M · Trạng thái: Cần làm

- Cho tôi đăng nhập role `shipper`, khi mở `/giao-hang`, thì chỉ thấy đơn được phân công cho tôi.
- Cho đơn "Đang giao" của tôi, khi tôi bấm "Đã giao", thì đơn "Hoàn tất" và (nếu COD) tiền được ghi là tôi đang cầm.
- Cho tôi bấm "Giao thất bại" không nhập lý do, thì bị từ chối; có lý do thì đơn sang "Giao thất bại".
- Cho đơn của người giao khác, khi tôi gửi thao tác với id đó, thì báo không tìm thấy.

**US-4.6.3** Là nhân viên quầy, tôi muốn xác nhận đã nhận tiền COD người giao nộp về để cuối ca tiền mặt khớp. · Ước lượng: S · Trạng thái: Cần làm

- Cho có khoản COD chưa bàn giao, khi tôi bấm "Đã nhận", thì khoản đó có thời điểm bàn giao và tên tôi.
- Cho khoản đã xác nhận, khi bấm lại, thì báo đã xác nhận trước đó.
- Cho một người giao, khi xem màn hình đối soát, thì thấy tổng tiền người đó còn đang cầm.
