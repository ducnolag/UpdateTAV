# User story — Kho, sản phẩm, khuyến mãi và nội dung

Triển khai 1 · Tách từ `docs/BA/old/1-tai-lieu-chi-tiet/3-dac-ta-use-case/`05-kho-khuyen-mai.md`. Mỗi story có mã `US-<gói>.<UC>.<n>` để truy ngược về use case. Tiêu chí chấp nhận dạng Cho / Khi / Thì (phần kiểm thử dùng lại làm ca kiểm thử).

Ước lượng: S ≈ dưới nửa ngày, M ≈ 1–2 ngày, L ≈ 3 ngày trở lên.

### UC-5.1 Quản lý sản phẩm

**US-5.1.1** — Là chủ tiệm, tôi muốn thêm món kèm ảnh, giá và nhóm lựa chọn để khách đặt được món mới. · M · Đã có
- Cho form hợp lệ có 2 nhóm lựa chọn, Khi bấm Lưu, Thì món, nhóm và lựa chọn được ghi cùng lúc và chuyển tới trang sửa với "Đã thêm sản phẩm."
- Cho giá cũ ≤ giá bán, Khi Lưu, Thì báo "Giá cũ (giá gạch ngang) phải lớn hơn giá bán…" và giữ dữ liệu đã nhập.
- Cho nhóm có min 2 nhưng chỉ 1 lựa chọn đang phục vụ, Khi Lưu, Thì báo lỗi "khách phải chọn ít nhất 2 mục…".
- Cho ảnh 4 MB, Khi Lưu, Thì báo "Ảnh quá lớn. Dung lượng tối đa là 3 MB." và không file nào được lưu.

**US-5.1.2** — Là nhân viên quầy, tôi muốn bật/tắt "Tạm hết" ngay trên danh sách để khách không đặt món bếp đã hết. · S · Đã có
- Cho món đang bán, Khi nhân viên bấm công tắc, Thì món chuyển "Tạm hết" không tải lại trang và nhật ký có `product.status`.
- Cho món đang ẩn, Khi bấm công tắc, Thì báo "Sản phẩm đang ẩn. Chủ tiệm cần mở bán lại…".
- Cho nhân viên mở `/admin/san-pham/them`, Thì nhận 403.

**US-5.1.3** — Là chủ tiệm, tôi muốn xoá món mà không làm hỏng đơn cũ để lịch sử bán hàng còn nguyên. · S · Đã có
- Cho món đã có trong đơn, Khi bấm Xoá, Thì món chuyển "Đang ẩn" với thông báo tương ứng.
- Cho món chưa có đơn, Khi bấm Xoá, Thì món, nhóm lựa chọn, giá theo kênh và ảnh bị xoá.

**US-5.1.4** — Là chủ tiệm, tôi muốn tăng/giảm giá cả danh mục và xem trước để đổi giá nhanh mà không sai. · M · Đã có
- Cho tăng 10%, làm tròn 1.000đ, Khi xem trước, Thì thấy giá cũ/mới từng món và CSDL chưa đổi.
- Cho có người sửa giá một món sau khi xem trước, Khi Áp dụng, Thì báo "Giá sản phẩm đã thay đổi sau khi xem trước…" và không món nào đổi.
- Cho một món sẽ có giá ≤ 0, Khi xem trước, Thì báo "Không thể áp dụng: 1 sản phẩm…" kèm tên món.

### UC-5.2 Sửa tag sản phẩm

**US-5.2.1** — Là chủ tiệm, tôi muốn gắn nhãn "Bán chạy"/"Mới" cho món để khách chú ý món tôi muốn đẩy. · S (P-A) / L (P-B) · Cần làm
- Cho nhóm đã chốt phương án, Khi chủ tiệm chọn nhãn trong form sửa món và Lưu, Thì thẻ món ngoài trang khách hiện nhãn đó.
- Cho món đang "Tạm hết", Thì nhãn "Tạm hết" được ưu tiên hiển thị.
- Cho nhãn không hợp lệ gửi lên, Thì báo "Nhãn không hợp lệ. Vui lòng tải lại trang."

**US-5.2.2** — Là khách, tôi muốn lọc món theo tag (ví dụ "Cay", "Chay") để tìm món hợp khẩu vị. · L · Cần làm (chỉ khi chọn P-B)
- Cho món gắn tag "Cay", Khi khách mở `/san-pham?tag=cay`, Thì chỉ thấy món có tag đó và không thấy món ẩn.
- Cho tag không tồn tại, Thì trang hiện danh sách rỗng kèm gợi ý, không lỗi 500.

### UC-5.3 Quản lý danh mục

**US-5.3.1** — Là chủ tiệm, tôi muốn tạo danh mục cha–con để khách duyệt thực đơn theo nhóm. · S · Đã có
- Cho danh mục mới có cha hợp lệ, Khi Lưu, Thì danh mục hiện thụt vào dưới cha trong danh sách.
- Cho chọn cha là chính con cháu của nó, Khi Lưu, Thì báo "Danh mục cha không được là chính danh mục này hoặc danh mục con của nó."

**US-5.3.2** — Là chủ tiệm, tôi muốn hệ thống chặn xoá danh mục còn dùng để không mất món hay khuyến mãi. · S · Đã có
- Cho danh mục còn 3 món, Khi Xoá, Thì báo "…vì còn 3 sản phẩm. Hãy chuyển các sản phẩm sang danh mục khác hoặc tắt danh mục."
- Cho danh mục đang được khuyến mãi dùng, Khi Xoá, Thì báo "…đang được dùng trong chương trình khuyến mãi."
- Cho tắt danh mục, Thì mọi món trong đó biến mất khỏi trang khách.

### UC-5.4 Nhà cung cấp, nguyên liệu, định mức

**US-5.4.1** — Là chủ tiệm, tôi muốn khai báo nguyên liệu với đơn vị và ngưỡng cảnh báo để biết khi nào cần nhập thêm. · S · Đã có
- Cho nguyên liệu mới, Khi Lưu, Thì tồn = 0 và có thông báo nhắc tạo phiếu nhập.
- Cho tồn ≤ ngưỡng, Thì màn Kho và trang Tổng quan gắn nhãn "Sắp hết"; tồn < 0 gắn "Âm kho".
- Cho nguyên liệu đã có trong sổ kho, Khi Xoá, Thì báo không xoá được.

**US-5.4.2** — Là chủ tiệm, tôi muốn khai định mức nguyên liệu cho từng món để kho tự trừ khi đơn hoàn tất. · M · Đã có
- Cho món có định mức 0,2 kg thịt/phần, Khi đơn 3 phần chuyển Hoàn tất, Thì tồn thịt giảm 0,6 kg và sổ kho có dòng "Xuất theo đơn <mã>".
- Cho đơn đó được xử lý hoàn tất lần nữa, Thì kho không bị trừ lần hai.
- Cho một nguyên liệu nhập hai dòng, Khi Lưu, Thì báo "…bị nhập hai dòng. Hãy gộp lại thành một dòng."
- Cho mở trang định mức, Thì thấy giá vốn ước tính một phần.

**US-5.4.3** — Là nhân viên quầy, tôi muốn xem tồn và sổ kho từng nguyên liệu để trả lời "còn hàng không" mà không cần hỏi chủ. · S · Đã có
- Cho nhân viên mở `/admin/kho/nguyen-lieu/{id}`, Thì thấy các dòng Nhập/Xuất/Điều chỉnh, 30 dòng/trang.
- Cho nhân viên mở `/admin/kho/nguyen-lieu`, Thì nhận 403.

### UC-5.5 Phiếu nhập hàng

**US-5.5.1** — Là nhân viên quầy, tôi muốn lập phiếu nhập khi nhận hàng để tồn kho và giá vốn luôn đúng. · M · Đã có
- Cho tồn 10 kg giá vốn 100.000đ, Khi nhập 10 kg giá 120.000đ, Thì tồn = 20 kg và giá vốn bình quân = 110.000đ.
- Cho tồn đang âm −2 kg, Khi nhập 5 kg giá 90.000đ, Thì giá vốn mới = 90.000đ và tồn = 3 kg.
- Cho phiếu chưa có dòng nào, Khi Lưu, Thì báo "Phiếu nhập chưa có dòng nào…".
- Cho lưu thành công, Thì có mã phiếu dạng `PNyymmdd-XXXX` và mỗi dòng có một dòng sổ kho loại Nhập.

**US-5.5.2** — Là chủ tiệm, tôi muốn xem lại danh sách và chi tiết phiếu nhập để đối chiếu với hoá đơn nhà cung cấp. · S · Đã có
- Cho có 31 phiếu, Thì danh sách chia 2 trang (30 phiếu/trang).
- Cho mở chi tiết, Thì thấy nhà cung cấp, người lập, từng dòng SL × đơn giá và tổng tiền.

### UC-5.6 Phiếu kiểm kho

**US-5.6.1** — Là nhân viên quầy, tôi muốn nhập số đếm thực tế để hệ thống tự điều chỉnh tồn và ghi lý do lệch. · M · Đã có
- Cho tồn hệ thống 5 kg, đếm được 4,5 kg, lý do "hao hụt", Khi Lưu, Thì tồn = 4,5 kg và sổ kho có dòng Điều chỉnh −0,5 kèm "Kiểm kho: hao hụt".
- Cho số đếm bằng tồn hệ thống, Thì phiếu có dòng nhưng sổ kho không có dòng điều chỉnh.
- Cho không nhập ô nào, Khi Lưu, Thì báo "Nhập số đếm thực tế cho ít nhất một nguyên liệu."
- Cho kiểm kho, Thì giá vốn bình quân không đổi.

**US-5.6.2** — Là chủ tiệm, tôi muốn báo cáo xuất–nhập–tồn theo kỳ để "cân kho" cuối tháng. · M · Cần làm (nếu nhóm chốt cách hiểu (b))
- Cho chọn khoảng ngày, Thì mỗi nguyên liệu có tồn đầu kỳ, tổng nhập, tổng xuất, điều chỉnh, tồn cuối kỳ.
- Cho tồn đầu + nhập − xuất ± điều chỉnh, Thì bằng đúng tồn cuối kỳ tính từ `stock_movements`.

### UC-6.1 Kịch bản khuyến mãi

**US-6.1.1** — Là chủ tiệm, tôi muốn giảm % theo danh mục trong khung giờ để kéo khách giờ thấp điểm. · M · Đã có
- Cho chương trình giảm 20% "Đồ uống" 14:00–16:00, Khi khách đặt lúc 15:00, Thì dòng đồ uống được giảm 20% làm tròn xuống tới đồng.
- Cho khung 22:30–02:30, Khi đặt lúc 01:00, Thì vẫn được giảm.
- Cho chỉ nhập giờ bắt đầu, Khi Lưu, Thì báo "Khung giờ trong ngày phải nhập đủ…".

**US-6.1.2** — Là chủ tiệm, tôi muốn "mua món danh mục X giảm danh mục Y" để bán kèm. · M · Đã có
- Cho giỏ có món X và món Y, Thì món Y được giảm; bỏ món X khỏi giỏ thì món Y hết giảm.
- Cho thiếu danh mục X, Khi Lưu, Thì báo "Chương trình "mua X giảm Y" cần chọn danh mục phải mua kèm (X)."

**US-6.1.3** — Là khách, tôi muốn chỉ nhận ưu đãi tốt nhất mỗi món để giá rõ ràng. · S · Đã có
- Cho món trúng hai chương trình 10% và 15%, Thì chỉ áp 15% và trang thanh toán hiện nhãn chương trình 15%.

### UC-6.2 Mã giảm giá

**US-6.2.1** — Là chủ tiệm, tôi muốn tạo mã % có trần, mã tiền cố định và mã miễn phí giao có giới hạn lượt để chạy chiến dịch. · M · Đã có
- Cho mã "giam10" nhập chữ thường, Khi Lưu, Thì mã lưu là "GIAM10".
- Cho mã trùng, Khi Lưu, Thì báo "Mã "GIAM10" đã tồn tại."
- Cho mã đã có lượt dùng, Khi Xoá, Thì báo chỉ có thể tắt mã.

**US-6.2.2** — Là khách, tôi muốn biết vì sao mã không dùng được để sửa đơn cho đúng. · S · Đã có
- Cho tiền hàng sau KM 80.000đ và mã yêu cầu 100.000đ, Thì báo "Mã X áp dụng cho đơn có tiền hàng từ 100.000đ (… là 80.000đ)."
- Cho mã miễn phí giao với đơn đến lấy, Thì báo "…chỉ giảm phí giao hàng, không áp dụng cho đơn đến lấy tại tiệm."
- Cho mã đã hết hạn, Thì báo "Mã X đã hết hạn."

**US-6.2.3** — Là chủ tiệm, tôi muốn mã không bị dùng vượt tổng lượt khi nhiều khách đặt cùng lúc. · S · Đã có
- Cho mã còn 1 lượt và hai khách đặt cùng lúc, Thì chỉ một đơn được tạo với mã; người kia nhận "Mã X vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại."
- Cho đơn dùng mã bị huỷ, Thì `used_count` giảm 1 và khách dùng lại được.

### UC-6.3 Hạng thành viên

**US-6.3.1** — Là chủ tiệm, tôi muốn đặt các hạng theo tổng chi tiêu và % chiết khấu để thưởng khách thân thiết. · S · Đã có
- Cho thêm hạng "Vàng" từ 2.000.000đ giảm 5% tối đa 30.000đ, Thì mọi khách có tổng chi tiêu ≥ 2.000.000đ được xếp hạng Vàng ngay.
- Cho khách hạng Vàng có tiền hàng sau KM 1.000.000đ, Thì ưu đãi hạng = 30.000đ (bị trần).
- Cho xoá hạng nền 0đ, Thì báo "Không thể xoá hạng nền…".

**US-6.3.2** — Là chủ tiệm, tôi muốn được cảnh báo khi đổi mức hạng làm khách bị xuống hạng để tránh khách phàn nàn. · S · Cần làm
- Cho nâng mức hạng Vàng lên 3.000.000đ, Khi Lưu, Thì hệ thống hiện số khách sẽ bị xuống hạng và yêu cầu xác nhận trước khi ghi.

### UC-6.4 Flash sale

**US-6.4.1** — Là chủ tiệm, tôi muốn tạo đợt flash sale với giá đặc biệt, số suất và khung giờ để tạo sự kiện bán hàng. · M · Cần làm
- Cho đợt 11:00–12:00, món A giá 15.000đ, 50 suất, Khi Lưu, Thì đợt hiện ở danh sách với trạng thái "Chưa bắt đầu".
- Cho giá flash ≥ giá bán thường, Khi Lưu, Thì báo lỗi.
- Cho món đã thuộc đợt khác chồng giờ, Khi Lưu, Thì báo lỗi.

**US-6.4.2** — Là khách, tôi muốn mua món giá flash trong khung giờ và thấy số suất còn lại để quyết định nhanh. · M · Cần làm
- Cho đợt đang chạy, Thì thẻ món hiện giá flash, đồng hồ đếm ngược và "còn N suất".
- Cho đặt thành công 2 suất, Thì `sold_qty` tăng 2 và dòng đơn có đơn giá flash.
- Cho ngoài khung giờ, Thì món tính giá thường.

**US-6.4.3** — Là chủ tiệm, tôi muốn hệ thống không bao giờ bán vượt số suất khi nhiều người đặt cùng lúc để không phải huỷ đơn khách. · L · Cần làm
- Cho còn 1 suất và hai khách bấm đặt cùng lúc, Thì đúng một đơn được giá flash; khách kia nhận "Món "x" vừa hết suất giá flash…" và không đơn nào được tạo cho khách đó.
- Cho đơn giữ suất bị huỷ hoặc hết hạn thanh toán, Thì `sold_qty` giảm đúng số suất của đơn, gọi lặp không trả hai lần.
- Cho khách đã mua đủ giới hạn, Thì báo "Mỗi khách chỉ mua tối đa n suất…".
- Cho chạy thử tải 20 phiên đồng thời với quota 5, Thì tổng suất bán ra = 5.

### UC-6.5 Tin tức và bình luận

**US-6.5.1** — Là chủ tiệm, tôi muốn soạn bài, lưu nháp và hẹn giờ đăng để chủ động lịch truyền thông. · S · Đã có
- Cho bài có `published_at` ngày mai, Thì danh sách quản trị gắn "Hẹn giờ đăng" và khách chưa thấy bài.
- Cho nội dung dưới 10 ký tự, Khi Lưu, Thì báo "Nội dung bài viết phải có ít nhất 10 ký tự."
- Cho xoá bài, Thì bình luận của bài cũng bị xoá.

**US-6.5.2** — Là chủ tiệm, tôi muốn ẩn/xoá bình luận không phù hợp để giữ trang sạch. · S · Đã có
- Cho bình luận đang hiện, Khi bấm Ẩn, Thì khách không còn thấy bình luận đó.
- Cho khách gửi hai bình luận cách nhau 10 giây, Thì lần hai báo "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp."

**US-6.5.3** — Là chủ tiệm, tôi muốn bình luận mới phải chờ duyệt mới hiện để không lộ nội dung xấu. · S · Cần làm (nếu nhóm chọn tiền kiểm)
- Cho khách gửi bình luận, Thì bình luận ở trạng thái "Chờ duyệt" và khách khác chưa thấy.
- Cho chủ tiệm bấm Duyệt, Thì bình luận hiện ở bài viết.

### UC-6.6 Banner và giao diện

**US-6.6.1** — Là chủ tiệm, tôi muốn thêm ảnh trình chiếu và popup có liên kết để quảng bá khuyến mãi. · S · Đã có
- Cho banner liên kết `/khuyen-mai`, Khi Lưu, Thì ảnh hiện trên trang chủ theo thứ tự hiển thị.
- Cho liên kết `javascript:alert(1)`, Khi Lưu, Thì báo "Liên kết phải là đường dẫn trong website…".
- Cho popup đang bật, Thì một trình duyệt chỉ thấy popup tối đa một lần mỗi ngày.

**US-6.6.2** — Là chủ tiệm, tôi muốn đổi logo, ảnh và chữ của trang khách mà không cần lập trình viên. · M · Đã có
- Cho sửa tiêu đề khối trang chủ, Khi Lưu, Thì trang chủ hiện chữ mới ngay và báo "Đã lưu 1 mục chữ. Website đã cập nhật."
- Cho tải favicon không vuông, Thì báo "Ảnh phải là ảnh vuông…".
- Cho bấm Khôi phục mặc định, Thì trường quay về giá trị gốc và ảnh đã tải bị xoá.

**US-6.6.3** — Là chủ tiệm, tôi muốn đặt thời gian bắt đầu/kết thúc cho banner để banner tự tắt khi hết đợt. · S · Cần làm
- Cho banner có `ends_at` hôm qua, Thì banner không hiện ở trang khách dù vẫn bật.
