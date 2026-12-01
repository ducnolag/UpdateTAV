# 03. Quy tắc nghiệp vụ (R-xx)

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất. Các con số trong bảng (giới hạn, thời gian) chỉ là giá trị gợi ý để có chỗ bắt đầu, nhóm tự chọn | Ngày: 2026-12-01

Cột "Lựa chọn / câu hỏi" ghi những chỗ nhóm phải chọn. Cột "Luồng" trỏ tới `02-luong-nghiep-vu.md`.

## 1. Tiền và giá

| ID | Quy tắc đề xuất | Lý do | Lựa chọn / câu hỏi | Luồng |
|---|---|---|---|---|
| R-01 | Giá không bao giờ lấy từ trình duyệt. Giỏ chỉ lưu mã món, lựa chọn, số lượng, ghi chú; giá tính lại từ dữ liệu cửa hàng mỗi lần hiển thị và khi đặt. | Chống sửa giá; giá đổi thì giỏ tự đúng. | Không có phương án khác đề xuất. | F-08, F-09 |
| R-02 | Tiền là số nguyên đồng (VND), không dùng số thực. Phần trăm làm tròn xuống đến đồng. | Tránh sai số. | Làm tròn xuống hay gần nhất. | Mọi luồng có tiền |
| R-03 | Thứ tự tính: tiền hàng -> khuyến mãi tự động -> ưu đãi hạng thành viên (trên phần còn lại) -> một mã giảm giá (trên phần còn lại, hoặc giảm phí giao) -> phí giao. | Một thứ tự cố định để mọi nơi cho cùng kết quả. | Thứ tự hạng và mã có thể đổi; có cộng dồn nhiều mã không (đề xuất: một mã). | F-09, F-16, F-19 |
| R-04 | Mỗi khoản giảm không làm tiền âm; tổng cuối không âm. Mỗi món chỉ hưởng một chương trình tự động (lấy mức giảm cao nhất). | Tránh giảm vô lý. | Có cộng dồn chương trình trên một món không. | F-16 |
| R-05 | Mã giảm giá chỉ hợp lệ khi: đang bật, trong thời gian hiệu lực, còn lượt tổng, khách chưa dùng quá lượt cho phép, đạt đơn tối thiểu (tính trên tiền hàng sau khuyến mãi), đúng điều kiện khách mới/đổi điểm. Mã miễn phí giao chỉ áp cho đơn giao có phí. Mã không hợp lệ thì báo lý do cụ thể. | Khách hiểu vì sao không dùng được. | Đơn tối thiểu tính trước hay sau khuyến mãi. | F-09, F-16 |
| R-22 | Phí sàn của một ngày = doanh thu x % phí của sàn (gợi ý, chủ tiệm sửa được); chênh lệch đối soát = tiền thực nhận - (doanh thu - phí). | Chủ tiệm biết thực thu. | Phí có cộng thêm các khoản khác của sàn không. | F-20 |

## 2. Đơn hàng

| ID | Quy tắc đề xuất | Lý do | Lựa chọn / câu hỏi | Luồng |
|---|---|---|---|---|
| R-06 | Vòng đời: chờ xác nhận -> đã xác nhận -> đang chuẩn bị -> đang giao -> hoàn tất. Huỷ được từ mọi trạng thái trước hoàn tất. Đơn đến lấy bỏ bước "đang giao". Hoàn tất và đã huỷ là trạng thái cuối. Mỗi lần chuyển ghi lịch sử. | Tránh nhảy trạng thái. | Cho phép quay lui không; có "giao thất bại"/"từ chối". | F-12, F-13 |
| R-07 | Món có trạng thái đang bán / tạm hết / ẩn. Tạm hết: hiện nhưng không đặt. Ẩn: không hiện. Món đã có trong đơn thì không xoá hẳn, chỉ ẩn. | Giữ lịch sử đơn. | Tạm hết đặt tay hay tự theo kho (Q-06). | F-07 |
| R-08 | Chống đặt trùng: hai lần bấm "Đặt hàng" liên tiếp chỉ tạo một đơn (lần sau thấy giỏ đã trống). Đơn lưu bản sao tên, lựa chọn, đơn giá, nên đổi sản phẩm sau đó không làm đổi đơn cũ. | Tránh trùng đơn và sai lịch sử. | Có thêm mã chống gửi lại biểu mẫu không. | F-09 |
| R-09 | Mọi thao tác nhiều bước trên đơn, mã, kho, điểm chạy trong một giao dịch CSDL. Khi cần khoá nhiều bản ghi thì luôn khoá theo thứ tự cố định (ví dụ người dùng -> mã giảm giá -> đơn -> món; id tăng dần). Lỗi tranh chấp khoá thì báo khách thử lại, không ghi dở. | Hai người cùng mua lượt mã cuối hoặc cùng sửa đơn không được sai. | Thứ tự khoá cụ thể do thiết kế CSDL quyết. | F-09, F-12, F-17 |
| R-10 | Đơn chuyển khoản chỉ được xử lý tiếp (từ chờ xác nhận trở đi) khi đã ghi nhận tiền về (tự động hoặc nhân viên xác nhận); vẫn huỷ được. Khi nhân viên xác nhận tiền, đơn đang chờ xác nhận chuyển luôn sang đã xác nhận. | Không làm món khi chưa có tiền. | Cho phép nhân viên bỏ qua kiểm tra không. | F-10, F-12 |
| R-11 | Mỗi giao dịch ngân hàng chỉ ghi và xử lý một lần dù báo lặp (khoá duy nhất theo nhà cung cấp + mã giao dịch). Khớp đơn theo nội dung chuyển khoản; thiếu tiền, quá hạn hoặc không khớp thì giữ ở danh sách "chưa khớp" cho nhân viên gắn tay, không bao giờ tự đánh dấu đã trả. | Chống cộng tiền hai lần. | Tiền dư xử lý thế nào. | F-10 |
| R-12 | Yêu cầu thanh toán có hạn (đề xuất khoảng 15 phút, chủ tiệm chỉnh được). Quá hạn mà khách chưa báo đã chuyển thì huỷ đơn và trả lượt mã. Khách báo đã chuyển thì không tự huỷ. Hạn xét theo thời điểm ngân hàng ghi nhận tiền, không theo lúc webhook đến. | Giữ lượt mã và hàng không vô hạn. | Hạn bao lâu; việc định kỳ hay kiểm tra khi mở đơn. | F-11 |
| R-13 | Huỷ đơn đã thu tiền: đơn vẫn "đã thanh toán" cho đến khi nhân viên ghi nhận hoàn tiền (kèm ghi chú). Chỉ ghi nhận hoàn cho đơn đã huỷ và đã thanh toán, mỗi đơn một lần. | Việc chuyển tiền ngoài hệ thống. | Có hoàn một phần không. | F-11 |
| R-17 | Khách tự huỷ chỉ khi đơn còn "chờ xác nhận" và phải nhập lý do. Sau đó chỉ tiệm huỷ được. Huỷ trả lại lượt dùng mã. | Tiệm có thể đã làm món. | Mốc khách được huỷ (có thể kéo dài tới "đã xác nhận"). | F-14 |
| R-25 | Mã đơn ngẫu nhiên khó đoán, dễ đọc qua điện thoại (bỏ ký tự dễ nhầm như I, O, 0, 1). Đơn của người khác phải trả như không tồn tại. | Mã đơn nằm trong URL. | Độ dài, tiền tố. | F-14 |
| R-26 | Hoàn tất đơn COD: tự đặt "đã thanh toán". Đơn bán tại quầy ghi thẳng hoàn tất + đã thanh toán. | Tiền mặt thu lúc giao/bán. | Với shipper thu hộ: thanh toán khi shipper báo giao hay khi nhân viên nhận tiền. | F-12, F-13, F-19 |

## 3. Giỏ, địa chỉ, tài khoản

| ID | Quy tắc đề xuất | Lý do | Lựa chọn / câu hỏi | Luồng |
|---|---|---|---|---|
| R-20 | Giỏ có giới hạn: tối đa số dòng và số lượng mỗi dòng (gợi ý 50 và 50); ghi chú một dòng ngắn (gợi ý 255 ký tự). Dòng món đã ẩn bị loại khỏi giỏ. Khi gộp giỏ lúc đăng nhập thì cộng dồn nhưng không vượt giới hạn. | Chặn lạm dụng. | Giá trị giới hạn. | F-08 |
| R-21 | Sổ địa chỉ có giới hạn (gợi ý 10); luôn có đúng một địa chỉ mặc định nếu sổ không rỗng. | Gọn dữ liệu. | Giới hạn. | F-06 |
| R-14 | Mật khẩu 8-72 ký tự, có cả chữ và số (gợi ý); lưu bằng băm có muối của ngôn ngữ/thư viện chuẩn, không tự chế. | Bảo mật cơ bản. | Độ mạnh yêu cầu. | F-01, F-05 |
| R-15 | Số điện thoại Việt Nam: 10 chữ số, bắt đầu bằng 0 (gợi ý). | Liên hệ giao hàng. | Có chấp nhận số bàn/+84 không. | F-01, F-06 |
| R-16 | Giới hạn thử: khoá tạm khi đăng nhập sai nhiều lần theo email và theo IP; mã quên mật khẩu có hạn, giới hạn lần nhập sai, giãn cách giữa hai lần gửi và số lần mỗi giờ. Không để lộ email có tồn tại hay không. | Chống dò mật khẩu và liệt kê tài khoản. | Số lần, thời gian khoá. | F-02, F-04 |
| R-24 | Phân quyền đề xuất: khách = xem + giỏ; thành viên = đặt, tài khoản; nhân viên = đơn, bán quầy, xác nhận tiền, liên hệ, đánh giá, xem kho và lập phiếu nhập/kiểm, đổi "tạm hết"; chủ tiệm = mọi thứ gồm giá, khuyến mãi, nhân sự, cấu hình, nội dung, thống kê, nhật ký. Quyền đọc lại từ CSDL ở mỗi request quản trị. | Giảm rủi ro nhầm lẫn và gian lận. | Có quyền chi tiết hơn vai trò không. | F-22 |

## 4. Điểm, đánh giá, kho

| ID | Quy tắc đề xuất | Lý do | Lựa chọn / câu hỏi | Luồng |
|---|---|---|---|---|
| R-18 | Điểm chỉ cộng khi đơn hoàn tất: điểm = phần nguyên của (tổng đơn / số tiền cho một điểm), tỉ lệ chủ tiệm đặt, 0 là tắt. Cộng chi tiêu tích luỹ rồi xét lên hạng cao nhất đủ điều kiện (không tự xuống hạng). Đổi điểm không trừ quá số dư. | Tránh cộng điểm cho đơn bị huỷ. | Tính trên tổng trước hay sau giảm giá; điểm hết hạn; thu hồi khi khiếu nại. | F-17 |
| R-19 | Chỉ người mua món trong đơn hoàn tất của mình mới đánh giá, mỗi món mỗi đơn một lần; đánh giá ẩn không tính vào điểm trung bình. | Đánh giá thật. | Cho sửa/xoá đánh giá không. | F-18 |
| R-23 | Kho: sổ kho ghi mọi biến động; phiếu nhập cập nhật giá vốn bình quân gia quyền (tồn âm coi là 0 khi tính); trừ kho theo định mức khi đơn hoàn tất, không trừ hai lần cho một đơn. Tồn có được âm không là lựa chọn (cho bán trước nhập sau, kèm cảnh báo, hay chặn). Giá vốn đơn chỉ là ước tính từ định mức và giá vốn hiện tại. | Phản ánh thực tế bếp nhỏ. | Tồn âm; món không có định mức; làm tròn. | F-21 |
