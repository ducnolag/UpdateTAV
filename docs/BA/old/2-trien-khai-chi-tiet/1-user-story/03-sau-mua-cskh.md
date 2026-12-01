# User story — Gói 3 Sau mua hàng và Gói 7 Chăm sóc khách hàng

Triển khai 1 · Tách từ `docs/BA/old/1-tai-lieu-chi-tiet/3-dac-ta-use-case/`03-sau-mua-cskh.md`. Mỗi story có mã `US-<gói>.<UC>.<n>` để truy ngược về use case. Tiêu chí chấp nhận dạng Cho / Khi / Thì (phần kiểm thử dùng lại làm ca kiểm thử).

Ước lượng: S ≤ 0,5 ngày · M 1–2 ngày · L ≥ 3 ngày. Trạng thái: **Đã có** (code main đáp ứng) / **Cần làm**.

### UC-3.1 Xem đơn hàng đã mua

**US-3.1.1** — Là khách hàng, tôi muốn xem danh sách đơn đã đặt để biết mình đã mua gì và tốn bao nhiêu. · M · Đã có
- Cho khách có 12 đơn, khi mở `/tai-khoan/don-hang`, thì trang 1 hiện 10 đơn mới nhất và có phân trang sang trang 2.
- Cho mỗi đơn, khi hiển thị, thì có mã đơn, trạng thái đơn, trạng thái thanh toán, tên món, tổng số lượng, thời điểm và tổng tiền.
- Cho khách chưa đăng nhập, khi mở trang, thì bị chuyển tới `/dang-nhap` và quay lại sau khi đăng nhập.

**US-3.1.2** — Là khách hàng, tôi muốn chỉ mình xem được đơn của mình để thông tin không bị lộ. · S · Đã có
- Cho đơn của khách A, khi khách B mở `/don-hang/<mã>`, thì nhận 404.
- Cho mã đơn sai dạng (có chữ thường hoặc ký tự lạ), khi mở, thì nhận 404 giống đơn không tồn tại.

### UC-3.2 Theo dõi trạng thái đơn

**US-3.2.1** — Là khách hàng, tôi muốn xem tiến trình đơn kèm thời điểm và ghi chú để biết đơn đang ở đâu. · S · Đã có
- Cho đơn đã qua "Chờ xác nhận" → "Đã xác nhận", khi mở chi tiết, thì dòng thời gian có hai mốc kèm giờ.
- Cho đơn bị tiệm huỷ, khi mở chi tiết, thì thấy ghi chú "Tiệm huỷ: <lý do>".

**US-3.2.2** — Là khách hàng chuyển khoản, tôi muốn trang tự báo khi tiệm nhận được tiền để không phải tải lại. · M · Đã có
- Cho đơn VietQR đang chờ, khi SePay báo tiền đủ và đúng nội dung, thì trong ≤ 3 giây trang hiện "Đã nhận thanh toán".
- Cho đơn quá 15 phút chưa có tiền và khách chưa bấm "Tôi đã chuyển khoản", khi trang hỏi trạng thái, thì đơn bị huỷ với lý do "Hết hạn thanh toán" và trang hiện "Hết thời gian thanh toán".
- Cho đơn COD, khi mở chi tiết, thì trang không gọi `/trang-thai` định kỳ.

### UC-3.3 Huỷ đơn, đặt lại đơn cũ

**US-3.3.1** — Là khách hàng, tôi muốn tự huỷ đơn khi tiệm chưa nhận để đổi ý mà không phải gọi điện. · M · Đã có
- Cho đơn "Chờ xác nhận", khi khách nhập lý do và xác nhận, thì đơn thành "Đã huỷ", lịch sử có "Khách huỷ: <lý do>", lượt mã giảm giá được trả.
- Cho lý do rỗng, khi gửi, thì báo "Vui lòng cho tiệm biết lý do huỷ đơn." và đơn không đổi.
- Cho đơn "Đã xác nhận", khi mở chi tiết, thì không có nút huỷ và hiện hướng dẫn gọi tiệm.
- Cho tiệm vừa xác nhận đơn trước khi khách bấm, khi khách gửi huỷ, thì báo "Đơn đã được tiệm tiếp nhận nên không thể tự huỷ…".

**US-3.3.2** — Là khách hàng đã thanh toán, tôi muốn được báo rằng tiệm sẽ hoàn tiền khi tôi huỷ để yên tâm. · S · Đã có
- Cho đơn "Chờ xác nhận" đã thanh toán, khi khách huỷ, thì thông báo có câu "Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán." và đơn vẫn "Đã thanh toán" tới khi nhân viên ghi hoàn tiền.

**US-3.3.3** — Là khách hàng, tôi muốn đặt lại một đơn cũ bằng một nút để không phải chọn lại từng món. · M · Đã có
- Cho đơn có 3 món đều còn bán, khi bấm "Đặt lại đơn này", thì 3 món vào giỏ với đúng lựa chọn, ghi chú, giá hiện tại và chuyển sang `/gio-hang`.
- Cho đơn có món đã ngừng bán, khi đặt lại, thì món đó bị bỏ qua và có thông báo "Chưa thêm lại được: <tên> (<lý do>)".
- Cho mọi món đều không thêm được, khi đặt lại, thì ở lại trang đơn và báo "Chưa thêm lại được món nào vào giỏ: …".

### UC-3.4 Đánh giá món đã mua

**US-3.4.1** — Là khách hàng, tôi muốn chỉ người đã nhận món mới đánh giá được để đánh giá đáng tin. · S · Đã có
- Cho khách chưa mua món, khi mở trang món, thì thấy "Chỉ khách đã mua và nhận món này mới đánh giá được." và không có form.
- Cho đơn chưa hoàn tất, khi gửi đánh giá, thì báo "Đánh giá sau khi nhận món: đơn <mã> chưa hoàn tất."

**US-3.4.2** — Là khách hàng, tôi muốn đánh giá một lần cho cả đơn ngay trong trang đơn để không phải đánh giá từng món. · L · Cần làm
- Cho đơn hoàn tất chưa đánh giá, khi mở chi tiết, thì có một khối "Đánh giá đơn hàng" liệt kê các món.
- Cho đơn gồm Mì trộn và Mì cay, khi khách gửi 4 sao kèm nhận xét, thì trang Mì trộn và trang Mì cay đều hiện đánh giá đó và điểm trung bình hai món được tính lại.
- Cho đơn đã đánh giá, khi gửi lại, thì báo "Bạn đã đánh giá đơn <mã> rồi." và không tạo bản ghi mới.
- Cho đơn có hai dòng cùng một món (khác lựa chọn), khi đánh giá, thì món đó chỉ nhận một dòng `reviews`.

**US-3.4.3** — Là chủ tiệm, tôi muốn dữ liệu đánh giá cũ (từng món) được chuyển sang cấu trúc mới để không mất đánh giá. · M · Cần làm
- Cho các dòng `reviews` cũ cùng `order_id`, khi chạy chuyển đổi, thì mỗi đơn có đúng một `order_reviews` và mọi dòng cũ có `order_review_id`.
- Cho sau chuyển đổi, khi so `products.rating_avg`, thì giá trị không đổi so với trước.

**US-3.4.4** — Là khách hàng, tôi muốn trang món chỉ dẫn tôi sang trang đơn để biết chỗ đánh giá. · S · Cần làm
- Cho khách có đơn hoàn tất chứa món chưa đánh giá, khi mở trang món, thì thấy liên kết "Đánh giá trong đơn <mã>" thay cho form.

### UC-3.5 Xoá đánh giá

**US-3.5.1** — Là khách hàng, tôi muốn tự xoá đánh giá của mình để rút lại ý kiến. · M · Cần làm
- Cho đơn có đánh giá đang hiện, khi khách bấm "Xoá đánh giá" và xác nhận, thì đánh giá biến mất khỏi trang mọi món trong đơn và điểm các món được tính lại.
- Cho khách B, khi gửi xoá đánh giá đơn của khách A, thì nhận 404.
- Cho đánh giá đã xoá, khi gửi xoá lần nữa, thì báo "Đánh giá này đã được xoá."

**US-3.5.2** — Là chủ tiệm, tôi muốn biết đánh giá nào do khách tự xoá để theo dõi kết quả chăm sóc. · S · Cần làm
- Cho khách tự xoá, khi chủ tiệm lọc đánh giá đã xoá, thì dòng đó ghi "Khách tự xoá" và thời điểm.

### UC-3.6 Đổi điểm lấy mã giảm giá

**US-3.6.1** — Là khách hàng, tôi muốn được cộng điểm khi đơn hoàn tất để tích luỹ ưu đãi. · S · Đã có
- Cho tỉ lệ 10.000 đ/điểm và đơn tổng 85.000 đ, khi đơn hoàn tất, thì khách được cộng 8 điểm và sổ điểm có dòng "Tích điểm đơn hàng <mã>".
- Cho tỉ lệ đặt 0, khi đơn hoàn tất, thì không cộng điểm.

**US-3.6.2** — Là khách hàng, tôi muốn đổi điểm lấy mã vào ví để dùng khi thanh toán. · M · Đã có
- Cho khách có 120 điểm và mã cần 100 điểm, khi bấm "Đổi", thì còn 20 điểm, sổ điểm có dòng −100, ví có mã chưa dùng.
- Cho khách có 50 điểm, khi đổi mã 100 điểm, thì báo "Bạn chưa đủ điểm: mã <CODE> cần 100 điểm." và điểm không đổi.
- Cho khách đã đổi mã đủ `per_user_limit` lần, khi đổi tiếp, thì bị từ chối.

**US-3.6.3** — Là khách hàng, tôi muốn bấm đổi hai lần liên tiếp mà không bị trừ quá số dư. · S · Đã có
- Cho khách có 100 điểm, khi gửi đồng thời hai yêu cầu đổi mã 100 điểm, thì chỉ một yêu cầu thành công và điểm không âm.

### UC-3.7 Gửi liên hệ

**US-3.7.1** — Là khách (kể cả chưa đăng nhập), tôi muốn gửi tin nhắn cho tiệm để hỏi hoặc góp ý. · S · Đã có
- Cho form hợp lệ, khi gửi, thì có dòng `contacts` trạng thái `new` và hiện "Đã gửi tin nhắn thành công…".
- Cho nội dung 5 ký tự, khi gửi, thì báo "Nội dung liên hệ phải có ít nhất 10 ký tự." và form giữ dữ liệu.

**US-3.7.2** — Là chủ tiệm, tôi muốn form liên hệ chống spam để hộp thư không bị rác. · S · Đã có
- Cho cùng một IP đã gửi 3 tin trong 10 phút, khi gửi tin thứ 4, thì bị từ chối kèm số điện thoại tiệm.
- Cho ô bẫy `website` có dữ liệu, khi gửi, thì không lưu nhưng vẫn hiện thông báo thành công.

### UC-3.8 Xem tin tức, bình luận

**US-3.8.1** — Là khách, tôi muốn đọc tin tức theo chuyên mục để biết khuyến mãi và sự kiện. · S · Đã có
- Cho 8 bài đã đăng, khi mở `/tin-tuc`, thì trang 1 có 6 bài mới nhất.
- Cho bài có `published_at` ở tương lai, khi mở theo slug, thì nhận 404.

**US-3.8.2** — Là khách hàng đã đăng nhập, tôi muốn bình luận dưới bài để trao đổi với tiệm. · S · Đã có
- Cho nội dung hợp lệ, khi gửi, thì bình luận hiện ngay dưới bài.
- Cho khách vừa bình luận 10 giây trước, khi gửi tiếp, thì báo "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp."
- Cho khách chưa đăng nhập, khi bấm "Đăng nhập để bình luận", thì sau khi đăng nhập được đưa về đúng ô bình luận của bài.

**US-3.8.3** — Là khách hàng, tôi muốn xoá bình luận của mình để sửa sai sót. · S · Cần làm
- Cho bình luận của chính khách, khi bấm "Xoá", thì bình luận không còn hiện; bình luận của người khác không có nút xoá.

### UC-7.1 Xử lý liên hệ

**US-7.1.1** — Là nhân viên, tôi muốn xem và lọc tin liên hệ mới để không bỏ sót khách. · S · Đã có
- Cho 3 tin `new`, khi vào quản trị, thì menu "Liên hệ" có huy hiệu 3.
- Cho lọc `?trang-thai=moi`, khi xem danh sách, thì chỉ có tin chưa xử lý, 20 tin/trang.

**US-7.1.2** — Là nhân viên, tôi muốn đánh dấu đã xử lý hoặc mở lại tin để cả nhóm biết tin nào xong. · S · Đã có
- Cho tin `new`, khi bấm "Đánh dấu đã xử lý", thì tin thành `handled` và nhật ký có `contact.handled`.
- Cho nhân viên (không phải chủ tiệm), khi gửi yêu cầu xoá tin, thì bị chặn.

### UC-7.2 Gửi email CSKH

**US-7.2.1** — Là nhân viên, tôi muốn trả lời khách bằng email ngay trong trang liên hệ để không phải chép địa chỉ sang ứng dụng khác. · M · Cần làm
- Cho tin liên hệ có email, khi nhân viên soạn và gửi, thì khách nhận thư, `customer_emails` có dòng `sent` và tin thành `handled`.
- Cho SMTP lỗi, khi gửi, thì báo "Chưa gửi được email…", nội dung được lưu với `status = 'failed'` và tin vẫn `new`.
- Cho nội dung dưới 10 ký tự, khi gửi, thì bị từ chối và giữ nội dung đã soạn.

**US-7.2.2** — Là chủ tiệm, tôi muốn xem lịch sử thư đã gửi cho một khách để biết ai đã nói gì. · S · Cần làm
- Cho khách đã nhận 2 thư, khi mở chi tiết khách hoặc chi tiết liên hệ, thì thấy 2 thư kèm người gửi và thời điểm.

### UC-7.3 Xử lý khách không hài lòng

**US-7.3.1** — Là chủ tiệm, tôi muốn tặng riêng một khách mã giảm giá vào ví để bù cho trải nghiệm không tốt. · M · Cần làm
- Cho mã chỉ phát vào ví đang chạy, khi chủ tiệm tặng cho khách A kèm lý do, thì ví khách A có mã đó với nhãn "Quà từ tiệm".
- Cho khách B không có mã trong ví, khi nhập mã đó ở thanh toán, thì bị từ chối.
- Cho mã tặng không có trong danh sách đổi điểm, khi khách mở `/tai-khoan/diem`, thì mã không hiện ở mục "Đổi điểm".
- Cho lý do rỗng, khi tặng, thì báo "Vui lòng nhập lý do tặng mã."

**US-7.3.2** — Là khách hàng, tôi muốn nhận email báo có mã quà để biết mà dùng. · S · Cần làm
- Cho chủ tiệm chọn "Gửi email báo khách", khi tặng thành công, thì khách nhận thư có mã, giá trị và hạn dùng; lỗi gửi thư không làm mất mã đã tặng.

### UC-7.4 Xử lý đánh giá

**US-7.4.1** — Là nhân viên, tôi muốn lọc và ẩn đánh giá vi phạm để trang món sạch sẽ. · S · Đã có
- Cho đánh giá đang hiện, khi bấm "Ẩn", thì đánh giá không còn ở trang món và điểm trung bình món được tính lại.
- Cho lọc `?sao=1`, khi xem danh sách, thì chỉ có đánh giá 1 sao.

**US-7.4.2** — Là nhân viên, tôi muốn ghi lại kết quả liên hệ khách về một đánh giá xấu để có bằng chứng khách đồng ý. · M · Cần làm
- Cho đánh giá 1 sao, khi nhân viên chọn "Khách đồng ý xoá" kèm ghi chú, thì đánh giá lưu kết quả, người ghi và thời điểm.
- Cho kết quả "Không liên lạc được", khi lưu, thì đánh giá vẫn ở hàng chờ xử lý và đếm số lần liên hệ.

**US-7.4.3** — Là chủ tiệm, tôi muốn xoá đánh giá khi khách đã đồng ý để tôn trọng ý kiến khách. · M · Cần làm
- Cho đánh giá có kết quả "Khách đồng ý xoá", khi bấm "Xoá", thì đánh giá thành `deleted`, biến mất khỏi mọi món trong đơn, điểm được tính lại, nhật ký có `review.delete`.
- Cho đánh giá chưa có kết quả đồng ý, khi bấm "Xoá", thì báo "Cần ghi nhận khách đồng ý xoá trước khi xoá đánh giá."

### UC-7.5 Xử lý sự cố

**US-7.5.1** — Là nhân viên, tôi muốn ghi nhận sự cố gắn với một đơn để theo dõi tới khi xử lý xong. · L · Cần làm (chờ nhóm chốt)
- Cho chi tiết đơn, khi nhân viên tạo sự cố loại "Giao thất bại" kèm mô tả, thì có sự cố `open` và lịch sử đơn có dòng "Ghi nhận sự cố".
- Cho sự cố đã chọn cách xử lý, khi đóng với kết quả, thì sự cố thành `resolved` và lưu người, thời điểm.
- Cho sự cố chưa có kết quả, khi đóng, thì báo "Vui lòng ghi kết quả xử lý."

**US-7.5.2** — Là nhân viên, tôi muốn thấy ngay tiền khách chuyển cho đơn đã huỷ để hoàn lại kịp thời. · M · Cần làm (chờ nhóm chốt)
- Cho giao dịch tiền vào có nội dung khớp một đơn đã huỷ, khi SePay báo về, thì hệ thống tạo sự cố "Tiền về cho đơn đã huỷ" gắn đơn và giao dịch.
- Cho sự cố đó, khi nhân viên ghi "Đã hoàn", thì giao dịch không còn ở danh sách chưa khớp.

**US-7.5.3** — Là chủ tiệm, tôi muốn chặn COD với khách bom hàng nhiều lần để giảm thiệt hại. · M · Cần làm (chờ nhóm chốt)
- Cho khách có 2 đơn bị huỷ với lý do "Khách không nhận hàng", khi khách tới bước thanh toán, thì không thấy lựa chọn COD.
- Cho chủ tiệm gỡ cờ, khi khách đặt lại, thì COD hiện lại.
