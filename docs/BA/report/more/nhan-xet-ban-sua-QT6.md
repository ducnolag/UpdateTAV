# Nhận xét bản sửa QT-6 của thành viên nhóm

- **Bản được nhận xét:** `QT-6-Khuyen-mai-va-noi-dung.docx`, thành viên nhóm gửi ngày 08/12/2026.
- **Đối chiếu với:**
  - nhận xét của nhóm trong `Bao-cao-phan-tich-QT1-QT7-1.pdf` (trang 99, 107);
  - các quyết định đã chốt trong [quyet-dinh.md](../decision/quyet-dinh.md);
  - nguồn chính [luong-nghiep-vu.md](../../md/luong-nghiep-vu.md).
- **Cách duyệt:** đi lần lượt từng phần của bản sửa, từ HĐQT-6 đến UC cuối cùng. So cả chữ đặc tả lẫn ảnh sơ đồ với bản trong repo.
- **Ảnh minh chứng** chụp từ bản sửa, để trong thư mục [minh-chung-ban-sua-QT6/](minh-chung-ban-sua-QT6/).
- **Lưu ý mã:** mục 1–4 dùng mã lúc nhận xét. Sau bản sửa lần 2 (mục 5, D-68): UC-6.5 cũ nay là UC-4.11, UC-6.6 cũ nay là UC-6.5, UC-6.7 cũ nay là UC-6.6.

## 1. Tóm tắt

| # | Phần | So với repo | Kết quả | Quyết định |
|---|---|---|---|---|
| 1 | HĐQT-6 | Khác ở bước khách xem và cổng bình luận | Lấy cách ghi bước khách và số UC-6.7; không lấy cổng "Muốn bình luận?" | D-60 (2), D-61 |
| 2 | SĐUC-QT6 | Giống, chỉ khác số "UC-6.7" | **Lấy** số mới | D-61 |
| 3 | UC-6.1 Kịch bản khuyến mãi | Giống hệt (sơ đồ và đặc tả) | Không có gì mới | — |
| 4 | UC-6.2 Quản lý mã giảm giá | Giống hệt | Không có gì mới | — |
| 5 | UC-6.3 Quản lý hạng thành viên | Giống hệt | Không có gì mới | — |
| 6 | UC-6.4 Module flash sale: sơ đồ use case | Khác: Khách hàng kế thừa Khách vãng lai | **Lấy** | D-60 (1) |
| 7 | UC-6.4: đặc tả, HĐ-6.4 | Giống hệt | Không có gì mới | — |
| 8 | TT-6.4 | Giống, nhưng ảnh bị cắt | Không lấy; nhắc xuất lại ảnh khi dán Word | — |
| 9 | UC-6.5: sơ đồ use case | Khác: tách việc của khách, thêm trả lời bình luận, khoá quyền bình luận | **Lấy**, bỏ thao tác xoá; thêm Nhân viên duyệt bình luận | D-58, D-62 |
| 10 | UC-6.5: đặc tả | Khác nhiều | **Lấy** gần hết, kể cả các luật bình luận mới (sau khi chốt Q-31); không lấy thao tác xoá | D-60 (3), D-62 |
| 11 | HĐ-6.5 Gửi, sửa, xoá bình luận | Repo chưa có | **Lấy đủ nhánh**, đổi thành HĐ-4.5; thêm nhánh khoá quyền và không đồng ý xoá | D-59, D-62 |
| 12 | UC-6.6 Quản lý banner và giao diện | Giống hệt | Không có gì mới | — |
| 13 | "UC-6.7 Xem trang thông tin" | Giống hệt UC-6.8 cũ trong repo, chỉ khác số | **Lấy** số mới: repo đổi UC-6.8 thành UC-6.7 | D-61 |

Phần lớn bản sửa giống repo. Phần khác thật sự nằm ở HĐQT-6, UC-6.4, UC-6.5, HĐ-6.5 và cách đánh số trang thông tin.

## 2. Duyệt từng phần

### 2.1. HĐQT-6

Minh chứng: [HDQT-6-ban-sua.png](minh-chung-ban-sua-QT6/HDQT-6-ban-sua.png)

Những chỗ khác repo:

**(a) Bước khách xem: hay, đã lấy.**
- Bản sửa ghi "Khách truy cập trang thông tin, tin tức (UC-6.7, UC-4.5)".
- Repo cũ chỉ ghi "Khách xem tin, banner", không có mã UC.
- Bản sửa ghi rõ khách xem gì và nối được sang use case.
- Repo nay ghi: "Khách xem tin tức, banner, trang thông tin (UC-4.5, 6.7); có thể chia sẻ món lên Facebook".
- Repo vẫn giữ câu "có thể chia sẻ…" theo nhận xét trang 99 ("có thể chia sẻ, đừng ghi kiểu bắt ép").

**(b) Cổng "Muốn bình luận? / Không bình luận": không lấy.**
- Đây là việc khách làm nếu muốn. Nó không đổi luồng chính của quy trình khuyến mãi.
- Các điểm rẽ nhánh cần thể hiện của QT-6 là:
  - nhiều ưu đãi cùng áp;
  - hết suất flash sale;
  - mã hết lượt.
- Luồng bình luận đã có sơ đồ riêng (HĐ-4.5).

**(c) Ghi "UC-6.5, 6.6, 6.7" và "UC-6.7, UC-4.5": đã lấy (D-61).**
- Bản sửa đánh số lại trang thông tin thành UC-6.7, lấp chỗ trống của use case "Chia sẻ món lên Facebook" đã bỏ (D-56).
- Lúc đầu repo có quy tắc "giữ mã cũ, không đánh số lại" nên chưa lấy. Sau đó nhóm chốt **D-61**: gộp hay bỏ use case thì đánh số lại cho liền.
- Repo đã đổi UC-6.8 thành UC-6.7. Cùng lúc QT-2 cũng đánh số lại: UC-2.12…2.21 cũ thành UC-2.11…2.20.
- Mã cũ → mã mới ghi ở [quyet-dinh.md](../decision/quyet-dinh.md) mục 3.

**(d) Bước gộp "Chủ tiệm tạo khuyến mãi, mã giảm giá, hạng thành viên, đợt flash sale (UC-6.1–6.4)": đúng nhận xét trang 99.** Repo đã có từ D-56 (1).

Các bước còn lại (đặt hàng, flash sale, mã hết lượt, ưu đãi tự dừng, xem thống kê) giống repo.

### 2.2. SĐUC-QT6

Minh chứng: [SDUC-QT6-ban-sua.png](minh-chung-ban-sua-QT6/SDUC-QT6-ban-sua.png)

Giống repo:
- chủ tiệm nối 6 use case;
- Khách vãng lai nối trang thông tin;
- Khách hàng nối flash sale;
- Khách hàng kế thừa Khách vãng lai.

Chỉ khác ở chỗ ghi "UC-6.7 Xem trang thông tin". Đã lấy theo D-61, xem mục 2.1 (c).

### 2.3. UC-6.1, UC-6.2, UC-6.3

Sơ đồ use case và đặc tả giống hệt repo, từng chữ:
- tác nhân, điều kiện, luồng chính, luồng phụ, quy tắc;
- câu "theo mẫu dùng chung HĐ-MAU, TT-MAU".

Không có gì cần lấy.

### 2.4. UC-6.4 Module flash sale

Minh chứng: [UC-6.4-ban-sua.png](minh-chung-ban-sua-QT6/UC-6.4-ban-sua.png) (bản sửa ghi "sơ đồ đã sửa").

**Sơ đồ use case: hay, đã lấy.**
- Repo cũ nối cả Khách vãng lai lẫn Khách hàng vào "Xem giá flash, còn N suất".
- Bản sửa chỉ nối Khách vãng lai, rồi cho **Khách hàng kế thừa Khách vãng lai**.
- Ý nghĩa giữ nguyên, vì khách hàng vẫn xem được giá flash. Sơ đồ bớt một đường và dùng kế thừa đúng như SĐUC-QT6, UC-4.4, UC-4.5, UC-6.7.

Đặc tả UC-6.4 và HĐ-6.4 giống hệt repo.

### 2.5. TT-6.4

Minh chứng: [TT-6.4-ban-sua.png](minh-chung-ban-sua-QT6/TT-6.4-ban-sua.png)

- Nội dung giống TT-6.4 trong repo.
- Ảnh bị cắt bên phải: không thấy lifeline `tblOrders`, `tblOrderItems`, và nhãn tin nhắn 6, 10, 11 bị mất chữ.
- Bản sửa cũng thiếu khung "opt: về sau đơn bị huỷ hoặc hết hạn thanh toán", tức các tin nhắn 17–18 trả suất mà repo có.
- Không lấy. Khi dán vào báo cáo Word cần xuất lại ảnh cho đủ khung.

### 2.6. UC-6.5 Tạo tin tức và duyệt bình luận: sơ đồ use case (D-58)

Minh chứng: [UC-6.5-ban-sua.png](minh-chung-ban-sua-QT6/UC-6.5-ban-sua.png)

Bản sửa làm đúng hai nhận xét ở trang 107:
- "cover theo đánh giá, khách hàng cũng được sửa xóa bình luận": tách khách thành hai use case "Bình luận dưới bài (UC-4.5)" và "Sửa / xoá bình luận của mình", cả hai «include» kiểm tra chống spam.
- "rep bình luận": thêm "Trả lời bình luận" cho chủ tiệm.

Khi đưa vào repo, đã sửa các chỗ sau:

| Trong bản sửa | Trong repo | Lý do |
|---|---|---|
| "Ẩn / hiện / **xoá** bình luận" | "Ẩn / hiện lại bình luận vi phạm (kèm lý do)" | Chủ tiệm không xoá bình luận của khách: D-39, D-56 |
| "Khoá quyền bình luận của tài khoản" «extend» | "Khoá / mở quyền bình luận của tài khoản", chủ tiệm nối thẳng | Lúc đầu bỏ vì chưa có luật; đã lấy sau khi chốt Q-31 (D-62) |
| "Kiểm tra chống spam, **giới hạn sửa**" | "Kiểm tra chống spam, từ cấm" | Giới hạn sửa thuộc nút "Sửa", không thuộc bước kiểm tra nội dung; ghi ở đặc tả UC-4.5 (D-62) |
| Chủ tiệm "Ẩn / hiện / xoá bình luận" | Thêm tác nhân **Nhân viên** cho "Duyệt, ẩn / hiện lại bình luận (kèm lý do)"; chủ tiệm kế thừa Nhân viên | Bình luận "Vẫn gửi" do nhân viên duyệt như đánh giá (UC-4.9), tránh hệ thống chặn nhầm (D-62) |

### 2.7. UC-6.5: đặc tả

So từng dòng đặc tả của bản sửa với repo:

| Dòng trong bản sửa | Đánh giá | Xử lý |
|---|---|---|
| Tác nhân: "Chủ tiệm (Admin) (chính); Khách hàng (bình luận, sửa / xoá bình luận của mình)" | **Hay.** Khớp sơ đồ use case đã có Khách hàng; repo cũ chỉ ghi chủ tiệm | Lấy (D-60) |
| Điều kiện đầu vào thêm "khách hàng đã đăng nhập khi bình luận" | **Hay**, đủ hơn | Lấy |
| Bước 5 "… hệ thống kiểm tra rồi mới lưu (HĐ-6.5)" | Hay vì có dẫn sơ đồ; mã đổi thành HĐ-4.5 | Lấy, ghi "(HĐ-4.5, D-58)" |
| Bước 6 "trả lời, ẩn, hiện lại hoặc **xoá** bình luận" | Trái D-39, D-56 | Không lấy |
| Luồng 1 "trùng đường dẫn … quay lại bước 2" | **Hay**, ghi rõ quay lại đâu | Lấy |
| Luồng 2 "bài chưa đăng" | Giống repo | — |
| Luồng 3 "tài khoản bị khoá bình luận" | Hay, khi có chức năng khoá quyền | Lấy (D-62); thêm: khách bị khoá vẫn xoá được bình luận của mình |
| Luồng 4 "sai độ dài, lặp, có link, gửi quá nhanh, đủ số bình luận" | Hay | Lấy (D-62) |
| Luồng 5 "có từ cấm, Sửa lại / Vẫn gửi" | Hay: giống đánh giá (D-30); nhân viên xem lại thì tránh chặn nhầm | Lấy (D-62); người xem lại là nhân viên |
| Luồng 6 "hết lượt sửa" | Hay | Lấy (D-62) |
| Luồng 7 "chủ tiệm khoá bình luận" | Hay | Lấy (D-62); thêm: kèm lý do, không thời hạn, chủ tiệm mở khoá khi muốn |
| Quy tắc "không chứa link; 5 mỗi bài, 20 mỗi ngày; không trùng trong 10 phút; từ cấm" | Hay | Lấy (D-62) |
| Quy tắc "Như đánh giá (UC-4.2): … sửa tối đa 3 lần trong 24 giờ" | Luật hay nhưng **dẫn sai nguồn**: theo D-31, đánh giá chỉ 1–2 sao được sửa, trong **7 ngày**; UC-4.2 không có luật 3 lần / 24 giờ | Lấy luật 3 lần / 24 giờ cho bình luận (D-62), bỏ câu "như đánh giá (UC-4.2)" |
| Quy tắc "gắn nhãn (đã sửa); giữ dấu vết sửa, xoá" | Hay | Lấy (D-62) |
| Quy tắc "xoá bình luận thì xoá luôn câu trả lời; xoá bài thì xoá luôn bình luận" | Giống repo | — |
| Quy tắc "Các con số trên là tham số cấu hình ở UC-7.4 (D-27)" | **Hay**, đúng D-27 | Lấy |

Repo có ba điều mà bản sửa **làm mất**, nên giữ của repo:
- bước 7 "ẩn bình luận vi phạm kèm lý do, hoặc hiện lại";
- quy tắc "bình luận chê mà không vi phạm thì luôn hiện";
- quy tắc "câu trả lời của chủ tiệm 2–1.000 ký tự, sửa, xoá được; mọi thao tác ghi nhật ký".

### 2.8. HĐ-6.5 Gửi, sửa, xoá bình luận, đổi thành HĐ-4.5 (D-59)

Minh chứng: [HD-6.5-ban-sua.png](minh-chung-ban-sua-QT6/HD-6.5-ban-sua.png)

**Hay:** repo chưa có sơ đồ hoạt động cho việc khách gửi, sửa, xoá bình luận. Bản sửa vẽ đủ ba việc và có vòng quay lại khi nhập sai.

**Đổi mã.** Sơ đồ tả việc của **khách**, thuộc UC-4.5 (QT-4), không thuộc UC-6.5 là việc của chủ tiệm. Vì vậy sơ đồ được đặt tên **HĐ-4.5**, nằm dưới UC-4.5. UC-6.5 dẫn sang.

Lúc đầu (D-59) chỉ giữ các nhánh đã có luật. Sau khi nhóm chốt Q-31 (D-62), HĐ-4.5 có đủ nhánh như bản sửa:
- gửi mới, sửa, xoá bình luận của mình;
- tài khoản bị khoá quyền bình luận thì không gửi được;
- bình luận hết lượt sửa (đã sửa 3 lần, quá 24 giờ, tiệm đã trả lời) thì ẩn nút "Sửa", vẫn cho xoá;
- vi phạm giới hạn (độ dài, gửi quá nhanh, trùng, có link, quá số bình luận): báo lý do, giữ nội dung, cho nhập lại;
- có từ cấm: "Sửa lại" hoặc "Vẫn gửi"; vẫn gửi thì lưu chưa hiện, chờ nhân viên xem lại;
- hợp lệ: hiện ngay, bản sửa gắn nhãn "(đã sửa)", ghi dấu vết;
- xoá: hỏi xác nhận, gỡ luôn câu trả lời của tiệm, ghi dấu vết.

**Thêm** so với bản sửa:
- bước đầu ghi rõ: chưa đăng nhập thì bấm "Đăng nhập để bình luận" (UC-1.2) rồi quay lại;
- nhánh tài khoản bị khoá quyền khi gửi mới;
- khách bấm "Không" ở hộp hỏi xoá thì giữ nguyên bình luận. Bản sửa gộp hỏi và xoá vào một bước nên không có nhánh này.

Không thêm sơ đồ tuần tự TT-4.5: đánh giá (UC-4.1, 4.2) cũng không có, và bình luận chỉ ghi một bảng.

### 2.9. UC-6.6 Quản lý banner và giao diện

Sơ đồ use case và đặc tả giống hệt repo. Không có gì cần lấy.

### 2.10. "UC-6.7 Xem trang thông tin"

Minh chứng: [UC-6.7-ban-sua.png](minh-chung-ban-sua-QT6/UC-6.7-ban-sua.png)

- Sơ đồ và đặc tả giống hệt UC-6.8 cũ trong repo; chỉ khác số.
- Đã lấy số mới: repo đổi UC-6.8 thành UC-6.7 (D-61), xem mục 2.1 (c).

## 3. Đã sửa trong repo

- [luong-nghiep-vu.md](../../md/luong-nghiep-vu.md):
  - HĐQT-6: bước khách xem (D-60);
  - đánh số lại QT-2 (UC-2.11…2.20) và QT-6 (UC-6.7 Xem trang thông tin), bỏ mục đã gộp / đã bỏ (D-61);
  - UC-6.4: sơ đồ use case dùng kế thừa (D-60);
  - UC-6.5: sơ đồ use case (D-58) và đặc tả (D-60);
  - thêm khối HĐ-4.5 dưới UC-4.5 (D-59), mở rộng đủ nhánh (D-62); viết lại đặc tả, sơ đồ use case UC-4.5 (D-62);
  - UC-6.5: thêm Nhân viên duyệt bình luận, khoá quyền bình luận (D-62); QT-6, SĐUC-QT6 thêm tác nhân Nhân viên;
  - UC-7.4: tham số bình luận, từ cấm dùng cho cả bình luận (D-62);
  - Phụ lục A, B.
- [quyet-dinh.md](../decision/quyet-dinh.md): thêm D-58, D-59, D-60, D-61, D-62 (chốt Q-31); bảng đổi mã mục 3.
- [QUY-TAC.md](../../md/QUY-TAC.md): đổi quy tắc "không đánh số lại" thành "đánh số lại cho liền" (D-61).
- [1-tai-lieu.md](../output/1-tai-lieu.md):
  - thêm dòng HĐ-4.5;
  - sửa tóm tắt UC-4.5, UC-6.5. Dòng cũ còn ghi "chủ tiệm … ẩn, hiện lại hoặc xoá", lệch D-56.
- [dau-viec.md](../output/dau-viec.md): thêm HĐ-4.5.
- Sơ đồ `.drawio` vẽ lại bằng công cụ: HĐQT-6, SĐUC-QT6, UC-6.4, UC-6.5, UC-6.7, UC-4.5, HĐ-4.5; các sơ đồ QT-2 bị đổi số (đổi tên file theo mã mới).
- [Bao-cao-phan-tich-QT1-QT7.pdf](Bao-cao-phan-tich-QT1-QT7.pdf) xuất lại.
- File Word (`Bao-cao-BTL-Lap-trinh-Web.docx`) **chưa sửa**.

## 4. Việc cần nhóm quyết

Không còn. Q-31 đã chốt thành D-62 ngày 08/12/2026. Hai điểm BA tự đề xuất, nhóm xem lại nếu muốn khác:
- khoá quyền bình luận không có thời hạn, chủ tiệm mở khoá khi muốn;
- khách bị khoá vẫn xoá được bình luận của mình.

## 5. Bản sửa lần 2: chuyển tin tức, bình luận sang QT-4 (D-68)

- **Bản được nhận xét:** `QT-6-Khuyen-mai-va-noi-dung (1).docx`, thành viên nhóm gửi ngày 08/12/2026 (sau bản ở mục 1–4).
- **Đề xuất của thành viên nhóm:** đưa cả phần tin tức và bình luận sang QT-4: chủ tiệm đăng tin, nhân viên duyệt, trả lời bình luận, chủ tiệm khoá quyền bình luận.

### 5.1. Bản sửa lần 2 khác bản trước ở đâu

| # | Phần | Bản trước | Bản sửa lần 2 |
|---|---|---|---|
| 1 | UC-6.5 Tạo tin tức và duyệt bình luận | Có sơ đồ, đặc tả | Bỏ khỏi QT-6 |
| 2 | Banner và giao diện | UC-6.6 | UC-6.5 |
| 3 | Xem trang thông tin | UC-6.7 | UC-6.6 |
| 4 | SĐUC-QT6 | Có Nhân viên và use case tin tức | Còn 6 use case, không còn Nhân viên |
| 5 | HĐQT-6 | Có bước tin tức, bình luận | Bỏ; bước chủ tiệm ghi "banner, giao diện, trang thông tin (UC-6.5, 6.6)" |
| 6 | UC-6.1 → UC-6.4 | | Giữ nguyên chữ |

Minh chứng: [HDQT-6-ban-sua-2.png](minh-chung-ban-sua-QT6/HDQT-6-ban-sua-2.png), [SDUC-QT6-ban-sua-2.png](minh-chung-ban-sua-QT6/SDUC-QT6-ban-sua-2.png)

### 5.2. Nhận xét

**Lấy ý chuyển sang QT-4, vì:**
- Cả vòng bình luận về một chỗ. Trước đây khách gửi, sửa, xoá ở UC-4.5 (QT-4), còn duyệt, trả lời, khoá quyền ở UC-6.5 (QT-6).
- Bình luận xử lý như đánh giá (D-62), mà đánh giá đã ở QT-4: UC-4.1, 4.2 (khách) và UC-4.9 Xử lý đánh giá (nhân viên).
- QT-6 gọn đúng việc khuyến mãi, banner, trang thông tin; tác nhân chỉ còn chủ tiệm và khách.
- Bài viết và bình luận dưới bài đi cùng nhau, nên chuyển cả phần đăng tin, không tách lại ở QT-6.

**Không lấy hai hình của bản sửa lần 2,** vì vẽ từ bản trước D-65:
- HĐQT-6 vẫn ghi mã hết lượt thì "báo mã hết lượt, bỏ mã" rồi tạo đơn. Đúng là báo "Hãy gỡ mã rồi đặt lại", chưa tạo đơn (UC-2.3, UC-6.2, D-65).
- SĐUC-QT6 thiếu đường nối Khách hàng với UC-6.1, UC-6.2, banner và Chủ tiệm với Xem trang thông tin (D-65).

### 5.3. Đã sửa trong repo

- [luong-nghiep-vu.md](../../md/luong-nghiep-vu.md):
  - UC-6.5 chuyển nguyên sang QT-4 thành **UC-4.11 Quản lý tin tức và bình luận**;
  - QT-6 đánh số lại (6.6 → 6.5, 6.7 → 6.6), bỏ tác nhân Nhân viên, HĐQT-6 bỏ bước duyệt bình luận, SĐUC-QT6 bỏ use case tin tức;
  - QT-4: mục đích, bước 5, điểm rẽ nhánh, HĐQT-4 (thêm bước nhân viên duyệt, trả lời bình luận), SĐUC-QT4 thêm UC-4.11.
- [quyet-dinh.md](../decision/quyet-dinh.md): thêm D-68, bảng đổi mã lần 3.
- [1-tai-lieu.md](../output/1-tai-lieu.md), [2-trien-khai.md](../output/2-trien-khai.md) (US-6.5.x thành US-4.11.x), [dau-viec.md](../output/dau-viec.md), [ke-hoach.md](../planner/ke-hoach.md), `AGENTS.md`, `QUY-TAC.md`: đổi mã, chuyển dòng sang QT-4.
- Sơ đồ `.drawio`: đổi tên file UC-6.5 → UC-4.11 (sang thư mục QT-4), UC-6.6 → UC-6.5, UC-6.7 → UC-6.6; vẽ lại HĐQT-4, SĐUC-QT4, UC-4.11, HĐQT-6, SĐUC-QT6, UC-6.5, UC-6.6.
- [Bao-cao-phan-tich-QT1-QT7.pdf](Bao-cao-phan-tich-QT1-QT7.pdf) xuất lại. File Word **chưa sửa**.
