# User story — Gói 2: Mua hàng

Triển khai 1 · Tách từ `docs/BA/old/1-tai-lieu-chi-tiet/3-dac-ta-use-case/`02-mua-hang.md`. Mỗi story có mã `US-<gói>.<UC>.<n>` để truy ngược về use case. Tiêu chí chấp nhận dạng Cho / Khi / Thì (phần kiểm thử dùng lại làm ca kiểm thử).

Ước lượng: S ≈ ≤ 0,5 ngày, M ≈ 1–2 ngày, L ≈ > 2 ngày.

### UC-2.1 Xem và tìm món

**US-2.1.1** — Là khách, tôi muốn xem thực đơn theo danh mục để chọn món nhanh. · S · Đã có
- Cho món `hidden` hoặc danh mục tắt, Khi mở `/san-pham`, Thì món đó không hiện.
- Cho món `sold_out`, Khi mở trang món, Thì thấy nhãn "Tạm hết" và không có nút thêm giỏ.
- Cho danh mục có 13 món, Khi mở danh mục, Thì trang 1 có 12 món và có trang 2.

**US-2.1.2** — Là khách, tôi muốn tìm món theo từ khoá để không phải lướt cả thực đơn. · S · Đã có
- Cho từ khoá "mì cay", Khi tìm, Thì chỉ hiện món có cả "mì" và "cay" trong tên hoặc mô tả, món có tên chứa "mì cay" đứng trước.
- Cho từ khoá chứa `%`, Khi tìm, Thì `%` được coi là ký tự thường.
- Cho từ khoá không khớp, Khi tìm, Thì thấy danh sách rỗng, không lỗi.

**US-2.1.3** — Là khách, tôi muốn thêm nhanh món từ thẻ danh sách để đỡ mở trang chi tiết. · S · Đã có
- Cho món còn bán, Khi bấm "Thêm nhanh", Thì `GET /api/mon/{id}` trả món và nhóm lựa chọn.
- Cho món đã ẩn, Khi gọi API, Thì nhận 404 "Món này không còn trên thực đơn."

### UC-2.2 Quản lý giỏ hàng

**US-2.2.1** — Là khách, tôi muốn thêm, sửa, xoá món trong giỏ để chuẩn bị đơn. · M · Đã có
- Cho món đã có trong giỏ cùng lựa chọn, Khi thêm lại 2 phần, Thì số lượng dòng cộng thêm 2, không tạo dòng mới.
- Cho dòng đang có 49 phần, Khi thêm 2, Thì báo "Mỗi món chỉ đặt tối đa 50 phần (trong giỏ đang có 49)."
- Cho giỏ đủ 50 dòng, Khi thêm món mới, Thì báo "Giỏ hàng chỉ chứa tối đa 50 dòng món…"
- Cho request sửa giá trong form, Khi thêm giỏ, Thì giá trong giỏ vẫn theo CSDL.

**US-2.2.2** — Là khách, tôi muốn giỏ lúc chưa đăng nhập được gộp vào tài khoản để không mất món đã chọn. · S · Đã có
- Cho giỏ khách có món A (2 phần) và giỏ thành viên có A (3 phần), Khi đăng nhập, Thì giỏ thành viên có A 5 phần và giỏ session bị xoá.
- Cho tổng sau gộp vượt 50, Khi đăng nhập, Thì số lượng dừng ở 50.
- Cho món trong giỏ khách đã bị xoá khỏi CSDL, Khi đăng nhập, Thì dòng đó bị bỏ, việc gộp vẫn thành công.

**US-2.2.3** — Là khách vãng lai, tôi muốn giỏ còn nguyên khi đóng trình duyệt mở lại để quay lại mua tiếp. · L · Cần làm (có ở `btl/php-thuan`)
- Cho khách vãng lai thêm món, Khi đóng và mở lại trình duyệt trong 30 ngày, Thì giỏ vẫn còn (cookie `tav_cart`).
- Cho CSDL bị lộ, Khi đọc bảng `carts`, Thì chỉ thấy `token_hash` SHA-256, không dùng được để mở giỏ.
- Cho giỏ vãng lai không dùng quá 30 ngày, Khi chạy `bin/cleanup-carts.php`, Thì giỏ bị xoá.
- Cho đặt hết giỏ, Khi đặt thành công, Thì giỏ, chi tiết giỏ và cookie đều bị xoá (D3).

**US-2.2.4** — Là khách, tôi muốn biết món trong giỏ vừa hết hoặc lựa chọn vừa đổi để xử lý trước khi đặt. · S · Đã có
- Cho món chuyển `sold_out`, Khi mở giỏ, Thì dòng hiện "Món này đang tạm hết hàng." và không sửa được số lượng.
- Cho món chuyển `hidden`, Khi mở giỏ, Thì dòng biến mất.
- Cho giỏ chỉ còn dòng không đặt được, Khi xem giỏ, Thì nút "Thanh toán" bị khoá.

### UC-2.3 Đặt hàng

**US-2.3.1** — Là khách hàng, tôi muốn chọn địa chỉ từ sổ địa chỉ khi đặt để không phải gõ lại. · S · Đã có
- Cho sổ có địa chỉ mặc định thuộc khu vực còn giao, Khi mở `/thanh-toan`, Thì địa chỉ đó được chọn sẵn.
- Cho địa chỉ thuộc khu vực đã tắt, Khi mở trang, Thì radio bị vô hiệu kèm "Tiệm đã ngừng giao tới khu vực này".
- Cho sổ trống, Khi mở trang, Thì hiện form nhập địa chỉ mới với ô "Lưu địa chỉ".
- Cho sổ đã đủ 10 địa chỉ và khách tích "Lưu địa chỉ", Khi đặt, Thì đơn vẫn thành công, sổ không thêm.

**US-2.3.2** — Là khách hàng, tôi muốn hệ thống kiểm tra lại món còn bán lúc bấm đặt để không đặt phải món đã hết. · S · Đã có
- Cho món chuyển `sold_out` sau khi mở trang thanh toán, Khi bấm đặt, Thì báo `Món "<tên>" trong giỏ hiện không đặt được…` và không tạo đơn.
- Cho khách bấm "Đặt hàng" hai lần liên tiếp, Khi hai request đến gần như cùng lúc, Thì chỉ có 1 đơn, lần sau báo "Giỏ hàng đang trống nên chưa thể đặt hàng."
- Cho deadlock, Khi đặt, Thì báo "Hệ thống đang bận xử lý một yêu cầu khác. Vui lòng bấm đặt hàng lại." và không có dữ liệu ghi dở.

**US-2.3.3** — Là chủ tiệm, tôi muốn khi hai khách cùng đặt món chỉ còn 1 phần thì chỉ một người đặt được để không bán quá số có. · L · Cần làm (chờ chốt phương án ❓)
- Cho món còn 1 phần và hai khách cùng bấm đặt 1 phần, Khi hai giao dịch chạy đồng thời, Thì đúng 1 đơn được tạo.
- Cho người đặt sau, Khi giao dịch của họ chạy, Thì nhận thông báo món vừa hết và giỏ của họ giữ nguyên.
- Cho tồn về 0, Khi đơn đầu commit, Thì món chuyển `sold_out`.
- Cho đơn bị huỷ hoặc hết hạn thanh toán, Khi huỷ, Thì số phần được cộng trả.

**US-2.3.4** — Là khách hàng, tôi muốn nhận thư xác nhận khi đặt hàng để lưu lại mã đơn. · S · Đã có
- Cho đặt thành công, Khi trang đơn đã hiện, Thì thư được gửi sau (không làm chậm trang).
- Cho máy chủ thư lỗi, Khi gửi, Thì đơn vẫn tồn tại, lỗi chỉ ghi log.

### UC-2.3.1 Áp / gỡ mã giảm giá

**US-2.3.1.1** — Là khách hàng, tôi muốn xem trước số tiền giảm khi nhập mã để quyết định có dùng hay không. · S · Đã có
- Cho mã hợp lệ, Khi áp, Thì thấy "Đã áp dụng mã <CODE>." và dòng giảm trong bảng tóm tắt.
- Cho mã chưa đạt đơn tối thiểu, Khi áp, Thì thấy lý do kèm số tiền hàng sau khuyến mãi.
- Cho mã đã áp nhưng hết hạn trước lúc đặt, Khi bấm đặt, Thì báo lý do kèm "Hãy gỡ mã rồi đặt lại." và không tạo đơn.

**US-2.3.1.2** — Là chủ tiệm, tôi muốn lượt cuối của mã chỉ một khách dùng được để không vượt giới hạn. · S · Đã có
- Cho mã còn 1 lượt và hai khách cùng đặt, Khi hai giao dịch chạy, Thì một đơn có mã, người còn lại nhận "Mã <CODE> vừa hết lượt sử dụng…"
- Cho đơn có mã bị huỷ, Khi huỷ, Thì `used_count` giảm 1 đúng một lần.

### UC-2.3.2 Tính tiền đơn

**US-2.3.2.1** — Là khách hàng, tôi muốn thấy rõ từng khoản (khuyến mãi, hạng, mã, phí giao) để hiểu tổng tiền. · S · Đã có
- Cho món trúng hai chương trình 10% và 20%, Khi tính, Thì chỉ áp 20%.
- Cho đổi khu vực giao, Khi trang tính lại, Thì phí giao đổi theo `delivery_zones.shipping_fee` mà không tải lại trang.
- Cho chọn "Đến lấy tại tiệm", Khi tính, Thì phí giao bằng 0.
- Cho mọi khoản giảm, Khi tính, Thì tổng không âm và phần trăm làm tròn xuống.

### UC-2.4 Đặt một phần giỏ hàng

**US-2.4.1** — Là khách hàng, tôi muốn chỉ đặt một số món trong giỏ để để dành món còn lại cho lần sau. · M · Cần làm (có ở `btl/php-thuan`)
- Cho giỏ có A, B, C và khách chọn A, B, Khi đặt, Thì đơn chỉ có A, B và giỏ còn C.
- Cho khách không chọn món nào và bấm "Thanh toán", Khi gửi, Thì báo "Vui lòng chọn ít nhất một món để thanh toán."
- Cho khách chọn món đã hết, Khi gửi, Thì báo `Món "<tên>" hiện không đặt được. Vui lòng bỏ chọn món này.`
- Cho khách chọn tất cả, Khi đặt, Thì giỏ bị xoá hết như đặt cả giỏ.

### UC-2.5 Thanh toán chuyển khoản VietQR

**US-2.5.1** — Là khách hàng, tôi muốn quét mã VietQR đã điền sẵn số tiền và nội dung để chuyển khoản không sai. · S · Đã có
- Cho đơn `bank_qr` vừa đặt, Khi mở trang đơn, Thì thấy QR, số tài khoản, số tiền, nội dung = mã đơn và đồng hồ 15 phút.
- Cho tiệm chưa cấu hình tài khoản, Khi mở trang thanh toán, Thì không có lựa chọn VietQR.
- Cho đơn 0₫, Khi chọn VietQR và đặt, Thì báo "Đơn 0₫ không cần chuyển khoản…"

**US-2.5.2** — Là khách hàng, tôi muốn trang đơn tự báo "đã nhận thanh toán" khi tiền về để không phải gọi tiệm. · M · Đã có
- Cho SePay báo giao dịch đúng nội dung, đủ tiền, còn hạn, Khi webhook chạy, Thì `payment_status = paid` và trang đổi sang "Đã nhận thanh toán" trong ≤ 3 giây.
- Cho SePay gửi lặp cùng giao dịch, Khi webhook chạy lần 2, Thì không ghi thêm gì.
- Cho khoá Apikey sai, Khi gọi webhook, Thì nhận 401.
- Cho chuyển thiếu tiền hoặc sai nội dung, Khi webhook chạy, Thì giao dịch nằm ở danh sách chưa khớp cho nhân viên.

**US-2.5.3** — Là nhân viên, tôi muốn đơn VietQR đã có tiền tự chuyển sang "Đã xác nhận" để bớt một thao tác. · S · Cần làm (chờ nhóm chốt)
- Cho đơn `pending` được webhook ghi nhận đủ tiền, Khi ghi nhận xong, Thì đơn chuyển `confirmed` kèm lịch sử "Xác nhận đơn sau khi nhận thanh toán".
- Cho đơn đã ở trạng thái khác `pending`, Khi tiền về, Thì chỉ đổi `payment_status`.

**US-2.5.4** — Là khách hàng dùng QR ảnh của tiệm, tôi muốn báo "Tôi đã chuyển khoản" để đơn không bị huỷ khi tiệm chưa kịp kiểm tra. · S · Đã có
- Cho đơn `momo_qr` còn hạn, Khi bấm, Thì ghi `customer_notified_at` và hiện "Cảm ơn bạn! Tiệm sẽ kiểm tra…"
- Cho đơn đã quá hạn, Khi bấm, Thì báo "Đã hết thời gian thanh toán của đơn này…"

### UC-2.5.1 Hết hạn thanh toán

**US-2.5.1.1** — Là chủ tiệm, tôi muốn đơn chuyển khoản quá hạn tự huỷ để trả lại lượt mã giảm giá. · S · Đã có
- Cho đơn `bank_qr` quá 15 phút chưa có tiền, Khi khách mở lại trang đơn, Thì đơn `cancelled` với lý do "Hết hạn thanh toán".
- Cho đơn không ai mở lại, Khi chạy `php bin/expire-payments.php`, Thì đơn cũng bị huỷ và script in số yêu cầu đã hết hạn.
- Cho khách đã báo đã chuyển khoản, Khi quá hạn, Thì đơn không bị huỷ.
- Cho tiền về sau hạn, Khi webhook chạy, Thì không tự ghi nhận đã trả, giao dịch để chưa khớp.

### UC-2.6 Thanh toán COD

**US-2.6.1** — Là khách hàng, tôi muốn trả tiền khi nhận món để không phải chuyển khoản trước. · S · Đã có
- Cho đặt với COD, Khi đặt xong, Thì đơn `unpaid`, không có dòng `payments`, trang đơn không có QR.
- Cho nhân viên hoàn tất đơn COD, Khi chuyển `completed`, Thì `payment_status = paid`.

### UC-2.7 Thanh toán qua cổng VNPAY

**US-2.7.1** — Là khách hàng, tôi muốn trả bằng thẻ qua VNPAY để có thêm cách thanh toán online. · L · Cần làm (có ở `btl/php-thuan`)
- Cho đặt với VNPAY, Khi đặt xong, Thì được chuyển sang cổng sandbox với đúng số tiền × 100 và chữ ký HMAC-SHA512.
- Cho thanh toán thành công, Khi IPN tới, Thì đơn `paid` và chuyển `confirmed`, IPN nhận `RspCode 00`.
- Cho IPN và Return cùng tới, Khi xử lý cả hai, Thì chỉ ghi nhận một lần.
- Cho chữ ký sai hoặc sai số tiền, Khi IPN tới, Thì không đổi trạng thái và trả mã lỗi tương ứng.

**US-2.7.2** — Là khách hàng, tôi muốn thử lại khi thanh toán VNPAY thất bại để không phải đặt đơn mới. · S · Cần làm (có ở `btl/php-thuan`)
- Cho khách huỷ trên cổng, Khi quay về, Thì thấy "Thanh toán chưa thành công…" và đơn vẫn chờ.
- Cho còn hạn, Khi bấm "Thanh toán qua VNPAY" lần nữa, Thì nhận URL mới có chữ ký mới.

### UC-2.8 Nhận mail xác nhận đã thanh toán

**US-2.8.1** — Là khách hàng, tôi muốn nhận thư biên nhận kèm hoá đơn khi thanh toán xong để làm chứng từ. · M · Cần làm (có ở `btl/php-thuan`)
- Cho đơn vừa được ghi nhận `paid` qua SePay hoặc VNPAY, Khi giao dịch commit, Thì khách nhận thư "Thanh toán thành công - đơn <mã>" có file hoá đơn đính kèm.
- Cho chủ tiệm, Khi thư gửi đi, Thì chủ tiệm nhận bản BCC, khách không thấy địa chỉ BCC.
- Cho giao dịch bị rollback, Khi xử lý, Thì không có thư nào được gửi.
- Cho máy chủ thư lỗi, Khi gửi, Thì thanh toán vẫn giữ `paid`, lỗi ghi log.

### UC-2.9 Chọn tuỳ chọn / giá trên món

**US-2.9.1** — Là khách, tôi muốn chọn size, độ cay, topping và thấy giá đổi theo để biết mình trả bao nhiêu. · S · Đã có
- Cho nhóm "Size" bắt buộc chọn một, Khi mở trang món, Thì một lựa chọn được tích sẵn.
- Cho nhóm "Topping" tối đa 2, Khi gửi 3 lựa chọn, Thì báo `Chỉ được chọn tối đa 2 mục cho "Topping".`
- Cho lựa chọn đã tắt, Khi gửi id đó, Thì báo `Lựa chọn "<tên>" hiện không còn phục vụ. Vui lòng chọn lại.`
- Cho lựa chọn có phụ thu +5.000₫, Khi thêm giỏ, Thì đơn giá trong giỏ = giá món + 5.000₫.

**US-2.9.2** — Là khách, tôi muốn <chức năng "chọn giá" theo cách hiểu nhóm chốt> để <…>. · S–M · Cần làm (❓ chờ chốt H1–H4)
- Cho nhóm chốt H2 (lọc theo khoảng giá), Khi chọn khoảng 30–50k, Thì chỉ hiện món có giá trong khoảng.
- Cho nhóm chốt H1, Khi rà soát, Thì đánh dấu US này trùng US-2.9.1 và đóng.

---

Tổng: 12 khối đặc tả (9 use case theo note.md + 3 use case con), 26 user story.
