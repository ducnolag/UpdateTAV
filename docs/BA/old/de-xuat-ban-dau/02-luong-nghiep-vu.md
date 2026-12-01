# 02. Các luồng nghiệp vụ (F-xx)

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất (mỗi luồng có mục "Câu hỏi mở" cần chốt) | Ngày: 2026-12-01

Ưu tiên đề xuất: P1 = bản phát hành đầu; P2 = làm sau khi P1 chạy ổn; P3 = có thể để lâu. Ký hiệu "R-xx" trỏ tới `03-quy-tac-nghiep-vu.md`, "Q-xx" trỏ tới `05-cau-hoi-can-chot.md`.

## Bảng tổng hợp

| ID | Luồng | Tác nhân chính | Ưu tiên |
|---|---|---|---|
| F-01 | Đăng ký tài khoản | Khách vãng lai | P1 |
| F-02 | Đăng nhập bằng mật khẩu | Khách, thành viên, nhân viên | P1 |
| F-03 | Đăng nhập bằng Google | Khách | P2 |
| F-04 | Quên mật khẩu | Thành viên | P1 |
| F-05 | Hồ sơ cá nhân | Thành viên | P2 |
| F-06 | Sổ địa chỉ | Thành viên | P2 |
| F-07 | Khám phá món | Mọi người | P1 |
| F-08 | Giỏ hàng | Khách, thành viên | P1 |
| F-09 | Đặt hàng | Thành viên (hoặc khách, xem Q-05) | P1 |
| F-10 | Thanh toán | Thành viên, nhân viên, hệ thống | P1 (COD + 1 cách chuyển khoản) |
| F-11 | Hết hạn thanh toán và hoàn tiền | Hệ thống, nhân viên | P1/P2 |
| F-12 | Xử lý đơn | Nhân viên quầy | P1 |
| F-13 | Giao hàng và thu hộ COD | Shipper | P3 (tuỳ Q-02) |
| F-14 | Theo dõi, huỷ, đặt lại đơn | Thành viên | P1 |
| F-15 | Thông báo | Hệ thống | P1 (email), P2 (âm báo) |
| F-16 | Khuyến mãi và mã giảm giá | Chủ tiệm, hệ thống | P1 (mã), P2 (tự động) |
| F-17 | Thành viên: điểm, hạng, đổi điểm | Thành viên, chủ tiệm | P2 |
| F-18 | Đánh giá món | Thành viên, nhân viên | P2 |
| F-19 | Bán tại quầy | Nhân viên quầy | P2 |
| F-20 | Kênh sàn: tổng kết và đối soát | Chủ tiệm | P2 |
| F-21 | Kho và nhập hàng | Nhân viên, chủ tiệm | P3 (xem Q-06) |
| F-22 | Nhân viên và phân quyền | Chủ tiệm | P1 |
| F-23 | Nội dung: banner, tin tức, bình luận, liên hệ | Chủ tiệm, khách | P2 |
| F-24 | Trợ lý trả lời tự động | Khách | P3 |
| F-25 | Cấu hình cửa hàng và giao diện | Chủ tiệm | P1 (cấu hình), P3 (giao diện) |
| F-26 | Thống kê | Chủ tiệm | P2 |
| F-27 | In hoá đơn | Nhân viên | P2 |
| F-28 | Nhật ký thao tác | Chủ tiệm | P2 |
| F-29 | Sao lưu và khôi phục | Chủ tiệm, hệ thống | P1 (sao lưu), P2 (khôi phục) |

---

## Nhóm tài khoản

### F-01 Đăng ký tài khoản (P1)
- Mục tiêu: khách tạo tài khoản để đặt hàng và tích điểm.
- Tác nhân: khách vãng lai. Tiền điều kiện: chưa đăng nhập.
- Luồng chính: (1) nhập họ tên, email, số điện thoại, mật khẩu; (2) hệ thống kiểm tra dữ liệu và email chưa dùng; (3) tạo tài khoản vai trò thành viên, hạng thấp nhất; (4) đăng nhập luôn; (5) gộp giỏ của khách vào giỏ thành viên (F-08).
- Ngoại lệ: email trùng; mật khẩu yếu; số điện thoại sai dạng.
- Quy tắc: R-14 (mật khẩu), R-15 (số điện thoại). Dữ liệu: họ tên, email, điện thoại, mật khẩu băm. Trạng thái tài khoản: hoạt động / khoá.
- Câu hỏi mở: có xác minh email trước khi dùng không (Q-11)? Có bắt buộc số điện thoại không?

### F-02 Đăng nhập bằng mật khẩu (P1)
- Luồng chính: nhập email + mật khẩu; thành công thì đổi mã phiên, gộp giỏ, chuyển về trang đang xem dở.
- Ngoại lệ: sai thông tin (thông báo chung, không lộ email có tồn tại); quá nhiều lần sai thì khoá tạm; tài khoản bị khoá.
- Quy tắc: R-16 (giới hạn thử). Câu hỏi mở: số lần thử và thời gian khoá.

### F-03 Đăng nhập bằng Google (P2, tuỳ chọn)
- Luồng chính: chuyển sang Google, quay lại với mã xác thực; nếu chưa có tài khoản thì tạo mới từ email Google; liên kết tài khoản.
- Ngoại lệ: người dùng từ chối; email trùng với tài khoản đăng ký thủ công chưa xác minh (cần luật xử lý, tránh chiếm tài khoản).
- Câu hỏi mở: có làm không (cần dự án Google Cloud, redirect URI theo tên miền)? Q-11.

### F-04 Quên mật khẩu (P1)
- Luồng chính: nhập email; hệ thống gửi mã ngắn hoặc liên kết có hạn; nhập mã + mật khẩu mới; huỷ các lần thử sai cũ.
- Ngoại lệ: email không tồn tại (vẫn báo như thành công); mã hết hạn/sai quá số lần; gửi quá dày.
- Quy tắc: R-16. Câu hỏi mở: mã số hay liên kết; hạn dùng; cần dịch vụ email nào (Q-10).

### F-05 Hồ sơ cá nhân (P2)
- Đổi họ tên, điện thoại, mật khẩu (yêu cầu mật khẩu cũ nếu có). Tài khoản chỉ dùng Google chưa có mật khẩu thì được đặt lần đầu.

### F-06 Sổ địa chỉ (P2)
- Thêm/sửa/xoá/đặt mặc định; mỗi địa chỉ gắn một khu vực giao; địa chỉ mặc định chọn sẵn khi thanh toán.
- Quy tắc: R-21 (giới hạn số địa chỉ). Ngoại lệ: khu vực bị ngừng giao thì địa chỉ không dùng được cho đặt giao.
- Câu hỏi mở: giới hạn bao nhiêu địa chỉ.

## Nhóm thực đơn và giỏ

### F-07 Khám phá món (P1)
- Mục tiêu: khách tìm và chọn món. Các việc: xem theo danh mục (có thể phân cấp), tìm kiếm theo tên/mô tả, sắp xếp (bán chạy, giá), xem chi tiết (ảnh, mô tả, giá, giá cũ, đánh giá), chọn lựa chọn/topping/combo, thêm nhanh từ danh sách.
- Ngoại lệ: món tạm hết (hiện nhưng không đặt được); món ẩn (không hiện); lựa chọn hết.
- Quy tắc: R-01, R-07. Trạng thái món: đang bán / tạm hết / ẩn.
- Câu hỏi mở: lựa chọn bắt buộc/tuỳ chọn, tối thiểu-tối đa chọn, phụ thu có thể âm không (Q-15).

### F-08 Giỏ hàng (P1)
- Luồng chính: thêm món kèm lựa chọn, số lượng, ghi chú; đổi số lượng; xoá; xoá hết. Cùng món cùng lựa chọn thì cộng dồn.
- Khách vãng lai và thành viên đều có giỏ; khi đăng nhập, giỏ khách được gộp vào giỏ thành viên (cộng dồn số lượng, tôn trọng giới hạn).
- Kiểm tra: giá luôn tính lại từ dữ liệu cửa hàng, không tin giá từ trình duyệt (R-01); món hết/ẩn/lựa chọn đổi thì dòng đó đánh dấu không đặt được và buộc khách xoá.
- Quy tắc: R-01, R-02, R-20 (giới hạn giỏ). Dữ liệu lưu: mã món, các lựa chọn, số lượng, ghi chú (không lưu giá).
- Câu hỏi mở: lưu giỏ ở đâu (Q-03); có cho đặt một phần giỏ không (đề xuất: không ở bản đầu); có kiểm tra tồn nguyên liệu khi thêm không (đề xuất: không, chỉ có trạng thái món).

## Nhóm đặt hàng và thanh toán

### F-09 Đặt hàng (P1)
- Tiền điều kiện: giỏ có ít nhất một dòng đặt được; tiệm đang trong giờ nhận đơn; kênh web đang bật; (đề xuất) đã đăng nhập.
- Luồng chính: (1) chọn giao tận nơi hoặc đến lấy; (2) giao: chọn địa chỉ từ sổ hoặc nhập mới + khu vực; (3) xem tóm tắt giá theo thứ tự R-03; (4) nhập/gỡ mã giảm giá; (5) chọn phương thức thanh toán (F-10); (6) ghi chú; (7) bấm đặt: hệ thống tính lại toàn bộ tiền từ dữ liệu cửa hàng, tạo đơn trạng thái "chờ xác nhận", sao chép tên/giá/lựa chọn vào đơn (chốt giá), giữ lượt dùng mã, xoá giỏ; (8) email xác nhận.
- Ngoại lệ: ngoài giờ; khu vực không giao; mã không hợp lệ (báo lý do, yêu cầu gỡ mã chứ không âm thầm bỏ); món hết trong lúc đặt; mã vừa hết lượt; bấm đặt hai lần; hai khách tranh lượt mã cuối.
- Quy tắc: R-01 đến R-05, R-08 (chống trùng), R-09 (đồng thời). Trạng thái đơn: R-06.
- Dữ liệu ra: mã đơn khó đoán, tổng tiền từng khoản.
- Câu hỏi mở: khách vãng lai có được đặt không (Q-05); giờ nhận đơn; có cho hẹn giờ giao không (đề xuất: không).

### F-10 Thanh toán (P1)
Mỗi phương thức là một lựa chọn; nhóm chọn bật phương thức nào (Q-04).

| Phương thức | Mô tả | Xác nhận tiền | Ưu tiên |
|---|---|---|---|
| COD | Trả tiền mặt khi nhận | Khi đơn hoàn tất, coi như đã thu | P1 |
| QR tĩnh | Khách quét mã QR cố định của tiệm, tự nhập số tiền và nội dung, bấm "Tôi đã chuyển khoản" | Nhân viên đối chiếu và bấm xác nhận | P1 (đơn giản nhất) |
| VietQR + dịch vụ báo tiền | Mã QR có sẵn số tiền, nội dung = mã đơn; dịch vụ ngân hàng gọi về hệ thống khi có tiền | Tự động khi khớp mã đơn và đủ tiền; không khớp thì để nhân viên gắn tay | P2 |
| Cổng thanh toán (ví dụ VNPAY sandbox) | Chuyển sang cổng, nhận kết quả | Tự động | P3, chỉ nếu nhóm muốn (Q-04) |

- Luồng chuyển khoản: đơn tạo kèm yêu cầu thanh toán có hạn; trang đơn hiển thị mã/ảnh QR; trang tự cập nhật khi tiền về.
- Quy tắc: R-10 (đơn chuyển khoản chỉ xử lý tiếp khi tiền về), R-11 (khớp giao dịch, chỉ xử lý một lần), R-12 (hạn thanh toán).
- Ngoại lệ: tiền thiếu; tiền về sau hạn; sai nội dung; giao dịch báo lặp; webhook sai khoá.
- Câu hỏi mở: hạn thanh toán bao lâu; tiền thừa xử lý thế nào; cho đổi phương thức sau khi đặt không.

### F-11 Hết hạn thanh toán và hoàn tiền (P1/P2)
- Hết hạn: đơn chuyển khoản chưa có tiền quá hạn thì huỷ, trả lượt dùng mã. Cần việc định kỳ hoặc kiểm tra khi đơn được mở (có thể cả hai). Nếu khách đã báo "đã chuyển khoản" thì không tự huỷ, chờ nhân viên.
- Hoàn tiền: đơn đã thu tiền mà bị huỷ thì nhân viên chuyển trả ngoài hệ thống rồi ghi nhận "đã hoàn" kèm ghi chú. Hệ thống chỉ ghi sổ, không tự chuyển tiền.
- Quy tắc: R-12, R-13. Câu hỏi mở: hoàn tiền tự động qua cổng có cần không (đề xuất: không).

## Nhóm xử lý đơn

### F-12 Xử lý đơn (P1)
- Tác nhân: nhân viên quầy, chủ tiệm. Luồng chính: danh sách đơn có lọc theo trạng thái/ngày/tìm mã; mở chi tiết; chuyển trạng thái tuần tự: chờ xác nhận -> đã xác nhận -> đang chuẩn bị -> đang giao -> hoàn tất (đơn đến lấy có thể hoàn tất từ "đang chuẩn bị"); huỷ kèm lý do.
- Việc kéo theo khi hoàn tất: COD thành đã thanh toán; tăng lượt bán; (nếu có) cộng điểm, tổng chi tiêu, xét hạng; (nếu có kho) trừ nguyên liệu. Khi huỷ: trả lượt mã, vô hiệu yêu cầu thanh toán còn chờ.
- Ngoại lệ: chuyển trạng thái không hợp lệ bị từ chối; hai nhân viên cùng sửa một đơn (phải tuần tự hoá, R-09); đơn chuyển khoản chưa có tiền không được xử lý tiếp.
- Quy tắc: R-06, R-07, R-10. Mỗi lần đổi trạng thái ghi lịch sử (ai, lúc nào, ghi chú).
- Câu hỏi mở: có trạng thái "giao thất bại"/"từ chối" riêng không (Q-02); khách có xem được ghi chú nội bộ không (đề xuất: không).

### F-13 Giao hàng và thu hộ COD (P3, nếu có shipper)
- Chỉ làm nếu nhóm chốt có vai trò shipper (Q-02). Luồng đề xuất: nhân viên gán đơn cho shipper; shipper thấy danh sách đơn của mình; cập nhật "đã giao" hoặc "giao thất bại" kèm lý do; với COD ghi số tiền đã thu; cuối ca đối chiếu tiền thu hộ với nhân viên.
- Ngoại lệ: không liên lạc được khách; khách từ chối nhận; đơn giao lại.
- Câu hỏi mở: phí/lương shipper có nằm trong hệ thống không (đề xuất: không); shipper là tài khoản riêng hay nhân viên.

### F-14 Theo dõi, huỷ, đặt lại đơn (P1)
- Khách xem danh sách đơn (phân trang), chi tiết và tiến trình; đơn chờ thanh toán tự cập nhật trạng thái.
- Khách tự huỷ khi đơn chưa được tiệm xác nhận (R-17), phải nhập lý do. Sau đó phải gọi tiệm.
- Đặt lại: thêm các món của đơn cũ vào giỏ theo giá hiện tại; món không còn bán hoặc lựa chọn không còn hợp lệ thì bỏ qua và báo lý do.
- Quy tắc: R-17. Ngoại lệ: đơn người khác phải coi như không tồn tại.

### F-15 Thông báo (P1 email, P2 âm báo)
- Email xác nhận đơn, mã quên mật khẩu; có thể thêm email đổi trạng thái (Q-10).
- Quản trị: huy hiệu số đơn chờ, âm/biểu tượng khi có đơn mới hoặc khi khách báo đã chuyển khoản (thăm dò định kỳ hoặc đẩy).
- Ngoại lệ: gửi email lỗi không được làm hỏng đơn đã đặt (gửi sau khi trả phản hồi, ghi log). Câu hỏi mở: dịch vụ email nào; có SMS/Zalo không (đề xuất: không).

## Nhóm ưu đãi và thành viên

### F-16 Khuyến mãi và mã giảm giá (P1 mã, P2 tự động)
- Mã giảm giá: loại phần trăm (có trần), số tiền cố định, miễn phí giao (có mức tối đa); điều kiện: đơn tối thiểu, thời gian hiệu lực, tổng lượt, lượt mỗi khách, chỉ khách mới, mã đổi bằng điểm.
- Khuyến mãi tự động: giảm % theo danh mục, theo khung giờ trong ngày (có thể qua nửa đêm), hoặc "mua kèm danh mục X giảm danh mục Y".
- Chủ tiệm tạo/sửa/bật tắt/xoá; xem trước tác dụng.
- Quy tắc: R-03, R-04, R-05. Ngoại lệ: nhiều chương trình trúng cùng món (đề xuất: lấy mức cao nhất); mã hết lượt giữa chừng.
- Câu hỏi mở: có cộng dồn nhiều mã không (đề xuất: một mã mỗi đơn); mã công khai hay mã riêng.

### F-17 Thành viên: điểm, hạng, đổi điểm (P2)
- Điểm cộng khi đơn hoàn tất theo tỉ lệ cấu hình (R-18); tổng chi tiêu tích luỹ quyết định hạng; hạng cho ưu đãi phần trăm (có trần).
- Đổi điểm lấy mã vào "ví mã"; ví mã dùng một lần. Sổ điểm ghi mọi lần cộng trừ.
- Chủ tiệm cấu hình hạng, tỉ lệ tích điểm, xem khách, khoá/mở khoá.
- Ngoại lệ: hai lần bấm đổi cùng lúc không được trừ quá số dư. Câu hỏi mở: điểm có hết hạn không; đơn hoàn tất rồi bị khiếu nại có thu hồi điểm không.

### F-18 Đánh giá món (P2)
- Chỉ người đã mua món trong đơn hoàn tất của chính mình mới đánh giá, mỗi món mỗi đơn một lần; 1-5 sao + bình luận ngắn.
- Nhân viên/chủ tiệm ẩn/hiện đánh giá; điểm trung bình tính lại. Quy tắc: R-19.

## Nhóm vận hành cửa hàng

### F-19 Bán tại quầy (P2)
- Nhân viên chọn món (cùng luật lựa chọn như giỏ), kênh bán, mã giảm giá, thu tiền mặt; đơn ghi thẳng ở trạng thái hoàn tất và đã thanh toán.
- Khách lẻ không có tài khoản nên không tích điểm, không có hạng, không dùng mã gắn tài khoản.
- Câu hỏi mở: có cần in hoá đơn ngay không (F-27); trần tổng tiền một đơn.

### F-20 Kênh sàn: tổng kết và đối soát (P2)
- Vì không có API (giả định), cuối ngày chủ tiệm nhập mỗi sàn một dòng: số đơn, doanh thu trước phí; hệ thống gợi ý phí theo % của sàn, cho sửa; sau đó nhập số tiền sàn thực chuyển để đối soát chênh lệch.
- Lời nhắc ngày chưa nhập. Có thể ghi chi tiết từng đơn sàn qua màn bán tại quầy với giá riêng theo kênh.
- Quy tắc: R-22. Câu hỏi mở: giá riêng theo kênh có cần không; trùng mã đơn sàn xử lý thế nào.

### F-21 Kho và nhập hàng (P3, xem Q-06)
- Nhà cung cấp; nguyên liệu (đơn vị, ngưỡng cảnh báo); định mức món; phiếu nhập (cập nhật tồn và giá vốn bình quân); phiếu kiểm kho (điều chỉnh về số thực đếm); sổ kho ghi mọi biến động; trừ kho khi đơn hoàn tất; giá vốn và lãi gộp ước tính.
- Số lượng cần độ chính xác thập phân (đề xuất lưu số nguyên theo phần nghìn). Tồn có được âm không là câu hỏi mở (R-23).
- Ngoại lệ: đơn hoàn tất lặp không được trừ kho hai lần.

### F-22 Nhân viên và phân quyền (P1)
- Chủ tiệm tạo/sửa/khoá/đặt lại mật khẩu nhân viên; tài khoản chủ tiệm đầu tiên tạo bằng công cụ dòng lệnh (không có đăng ký công khai).
- Luật tự bảo vệ: chủ tiệm không tự khoá/hạ quyền chính mình; luôn còn ít nhất một chủ tiệm hoạt động.
- Quyền (đề xuất): R-24. Quyền đọc lại ở mỗi request để khoá có hiệu lực ngay.

### F-23 Nội dung (P2)
- Banner trình chiếu và popup; tin tức (nháp/đăng, danh mục, bình luận có thể ẩn); trang chính sách/hướng dẫn; hộp thư liên hệ (mới/đã xử lý) với chống spam (ô bẫy, giới hạn tần suất).
- Câu hỏi mở: ai duyệt bình luận (đề xuất: hiện ngay, chủ tiệm ẩn sau); trang chính sách lưu ở CSDL hay file.

### F-24 Trợ lý trả lời tự động (P3)
- Khung chat trả lời theo từ khoá (giờ mở cửa, ship, thanh toán, khuyến mãi, liên hệ, thực đơn) và tìm món theo tên; nút "Hôm nay ăn gì?" gợi ý ngẫu nhiên. Không dùng mô hình ngôn ngữ ngoài trừ khi nhóm chốt khác.
- Giới hạn số câu hỏi theo phiên. Câu hỏi mở: có làm không; nội dung trả lời do ai duy trì.

### F-25 Cấu hình cửa hàng và giao diện (P1 cấu hình, P3 giao diện)
- Cấu hình: tên, liên hệ, giờ nhận đơn, khu vực và phí giao, kênh bán (bật/tắt, % phí sàn), tài khoản nhận tiền/QR, hạn thanh toán, tỉ lệ tích điểm, thông tin in hoá đơn, mạng xã hội.
- Giao diện: sửa chữ và ảnh khách thấy (logo, khối trang chủ) mà không cần lập trình; luật ảnh (loại file, kích thước), không nhận SVG không lọc.
- Câu hỏi mở: mức độ sửa giao diện cần đến đâu.

### F-26 Thống kê (P2)
- Doanh thu theo ngày/kênh/phương thức, món bán chạy, số đơn theo trạng thái, khách mới; trang tổng quan có số đơn hôm nay và việc cần làm. Chỉ chủ tiệm xem doanh thu.

### F-27 In hoá đơn (P2)
- In khổ nhỏ (ví dụ 80 mm) từ trang đơn: mã đơn, món, giảm giá, tổng, số tiền bằng chữ, thông tin tiệm cấu hình được.

### F-28 Nhật ký thao tác (P2)
- Ghi ai, làm gì, đối tượng, IP, lúc nào cho mọi thao tác quản trị thay đổi dữ liệu; chủ tiệm xem và lọc theo người/ngày. Lỗi ghi nhật ký không làm hỏng thao tác chính.

### F-29 Sao lưu và khôi phục (P1 sao lưu, P2 khôi phục)
- Sao lưu CSDL định kỳ, giữ N bản gần nhất, nên chép thêm ra nơi khác; khôi phục có chạy thử trước và tự sao lưu hiện trạng trước khi ghi đè. Sao lưu cả ảnh tải lên (không nằm trong CSDL).
- Câu hỏi mở: dùng công cụ có sẵn của hosting hay tự viết; tần suất; nơi lưu bản chép ngoài.
