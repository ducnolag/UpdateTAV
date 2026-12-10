# Luồng nghiệp vụ tổng — Tiệm Ăn Vặt

Cập nhật: 06/12/2026 · Bản kế hoạch, mô tả hệ thống như nhóm muốn có. Khi có mâu thuẫn, người dùng quyết định.

**Trạng thái tài liệu (08/12/2026): QT-1 đến QT-7 đã chốt theo D-90.** Phạm vi và quy tắc mở khoá xem [QUY-TAC.md, mục 0](QUY-TAC.md#0-quy-trình-đã-chốt-không-sửa-nội-dung). Đây không phải xác nhận đã triển khai.

## 0. Đọc file này thế nào

### 0.1. Mục đích

File này gom **toàn bộ luồng nghiệp vụ của 7 quy trình** (QT-1 → QT-7) vào một chỗ, viết bằng chữ có cấu trúc, để:

- **AI viết code** chỉ cần đọc file này là hiểu đủ mọi sơ đồ: ai làm gì, theo thứ tự nào, rẽ nhánh ở đâu, quy tắc gì, thông báo lỗi nào. Không cần mở các file `.drawio`, PDF hay Word.
- **Sơ đồ được sinh ra từ file này** bằng công cụ trong `docs/md/cong-cu/`, không vẽ tay. Muốn sửa sơ đồ thì sửa file này rồi chạy lại công cụ; cách làm và quy tắc vẽ ở `docs/md/QUY-TAC.md`.

**Nguồn sự thật:** file này cho luồng và sơ đồ. Các quyết định gốc nằm ở `docs/BA/decision/quyet-dinh.md` (đã chép lại ở Phụ lục A, B). Bảng tóm tắt use case cho người đọc nằm ở `docs/BA/output/1-tai-lieu.md`. Nếu ba nơi lệch nhau, báo người dùng, không tự chọn.

### 0.2. Bố cục

Mỗi quy trình là một mục `## QT-n`, gồm theo thứ tự:

1. Đoạn tổng quan quy trình (chép từ `1-tai-lieu.md`).
2. `### HĐQT-n`: sơ đồ hoạt động cấp quy trình (khối `hoat-dong`).
3. `### SĐUC-QTn`: sơ đồ use case tổng của quy trình (khối `use-case`).
4. Mỗi use case một mục `### UC-n.m Tên`, gồm: sơ đồ use case riêng (khối `use-case`), đặc tả (khối `dac-ta`), nếu có thì sơ đồ hoạt động (`hoat-dong`) và sơ đồ tuần tự (`tuan-tu`).

Cuối file: mục `## Dùng chung` (mẫu thêm / sửa / xoá HĐ-MAU, TT-MAU; vòng đời đơn hàng và thanh toán TTH), rồi các phụ lục.

### 0.3. Quy ước mã

| Mã | Nghĩa |
|---|---|
| QT-n | Quy trình thứ n (1 → 7) |
| UC-n.m | Use case thứ m của quy trình n. Gộp hay bỏ use case thì đánh số lại cho liền; mã cũ tra ở bảng đổi mã, quyet-dinh.md mục 3 (D-61) |
| HĐQT-n | Sơ đồ hoạt động cấp quy trình |
| SĐUC-QTn | Sơ đồ use case tổng của quy trình |
| HĐ-n.m | Sơ đồ hoạt động của UC-n.m |
| TT-n.m, TT-n.mb | Sơ đồ tuần tự của UC-n.m (b: trang hoặc kịch bản thứ hai) |
| HĐ-MAU, TT-MAU | Mẫu chung cho các use case thêm / sửa / xoá dữ liệu |
| TTH | Sơ đồ trạng thái (vẽ tay, không sinh tự động) |
| D-xx | Quyết định đã chốt (Phụ lục A) |
| Q-xx | Câu hỏi còn mở (Phụ lục B) |

### 0.4. Cú pháp các khối

Mỗi khối là một khối mã có nhãn loại. Phần đầu khối gồm các dòng `khoá: giá trị`, kết thúc bằng dòng `---`; sau đó là nội dung.

| Dòng đầu | Ý nghĩa |
|---|---|
| `ma:` | Mã sơ đồ (HĐ-1.2, UC-2.3, TT-2.14…) |
| `tieu-de:` | Tiêu đề in trên sơ đồ |
| `tep:` | Đường dẫn file `.drawio` sinh ra, tính từ `docs/business/process/` |
| `trang:` | (tuỳ chọn) `số | tên trang` khi một file có nhiều trang |
| `he-thong:` | (tuỳ chọn, use case) tên khung hệ thống, mặc định "Hệ thống Tiệm Ăn Vặt" |

**Khối `hoat-dong`** (sơ đồ hoạt động):

```text
BẮT ĐẦU => A1                       nút bắt đầu, nối tới A1
A1: Việc cần làm => A2              hành động A1, nối tới A2
R1? Câu hỏi? => [Có] A3 ; [Không] A4    cổng quyết định: câu hỏi và các nhánh có nhãn
A4: Việc cuối => KẾT THÚC           mỗi lần viết KẾT THÚC là một nút kết thúc riêng
```

- Mỗi cổng quyết định luôn có câu hỏi (chỉ ghi trong MD để AI và người đọc hiểu, sơ đồ không vẽ câu hỏi); mỗi nhánh có nhãn; tối đa 3 nhánh.
- Nhánh quay vòng thì trỏ ngược lên nút phía trên (ví dụ `[Sai] A1`).
- Ai làm: ghi ngay đầu câu ("Khách…", "Nhân viên…", "Hệ thống…").

**Khối `use-case`** (sơ đồ use case):

```text
tác nhân trái: kh = Khách hàng      tác nhân bên trái khung hệ thống (người dùng chính)
tác nhân phải: g = Gmail            tác nhân bên phải (hệ thống ngoài, tác nhân phụ)
uc chính: m = Đặt hàng              use case chính (in đậm)
uc: u1 = Áp mã giảm giá             use case phụ
kh -- m                             tác nhân dùng use case
m include u1                        m luôn gọi u1 («include», mũi tên m → u1)
u2 extend m                         u2 mở rộng m khi có điều kiện («extend», mũi tên u2 → m)
kh kế thừa kvl                      kh là trường hợp riêng của kvl (tổng quát hoá)
```

- Tác nhân chỉ là **người hoặc hệ thống bên ngoài**. Việc chạy theo giờ (tự huỷ đơn, sao lưu theo lịch) vẽ thành use case «extend», không có tác nhân "Bộ lập lịch" (D-36).

**Khối `dac-ta`** (đặc tả use case, bảng 6 dòng trên trang 2 của file use case):

```text
Tên: …
Tác nhân: …
Điều kiện đầu vào: …
Luồng chính:
1. …
   a. ý con
Luồng phụ:
- Tại bước n, điều kiện: hệ thống làm gì, quay lại bước nào
Quy tắc:
- …
Kết quả: …
```

**Khối `tuan-tu`** (sơ đồ tuần tự):

```text
nctk = actor: Người có tài khoản    đối tượng: actor / boundary / control / entity
frmDangNhap = boundary: frmDangNhap
1. nctk -> frmDangNhap: Nhập email   thông điệp gọi (đánh số từ 1, theo thứ tự thời gian)
6. b --> a: Kết quả                  thông điệp trả về (nét đứt)
khung alt 9-18: Điều kiện | else 14: Điều kiện còn lại    khung alt/opt/loop/break bao thông điệp 9 → 18
ghi chú: …                           ghi chú dưới sơ đồ
```

- Thông điệp tự gọi: `a -> a: …`. Khung có thể lồng nhau.

**Khối `trang-thai`**: sơ đồ trạng thái vẽ tay. Chỉ chép lại trạng thái và chuyển trạng thái để đọc, công cụ **không** sinh lại.

### 0.5. Việc AI cần làm khi đọc

- Coi khối `dac-ta` là yêu cầu chức năng; thông báo trong ngoặc kép là câu chữ hiển thị cho người dùng.
- Các con số (giới hạn, thời hạn, phí) là **tham số cấu hình** có giá trị mặc định (D-27), không viết cứng.
- Gặp mã Q-xx (Phụ lục B) là chỗ **chưa chốt**: hỏi người dùng trước khi làm.
- Không tự thêm luồng, tác nhân hay quy tắc không có trong file này.

### 0.6. Tác nhân

Hệ thống có **4 vai trò nội bộ** (D-12): Chủ tiệm (Admin), Nhân viên, Nhân viên kho, Người giao hàng. Khách vãng lai và khách hàng là người dùng bên ngoài.

| Tác nhân | Vai trò |
|---|---|
| Khách vãng lai | Chưa đăng nhập: xem món, thêm giỏ, gửi liên hệ. Muốn đặt hàng phải đăng nhập. |
| Khách hàng | Có tài khoản: đặt hàng, thanh toán, xem đơn, đánh giá, đổi điểm. Mua tại quầy thì tài khoản chỉ dùng để tích điểm (D-28). |
| Nhân viên | Xử lý đơn, bán tại quầy, xác nhận giao dịch, phân công giao, chăm sóc khách. |
| Nhân viên kho | Việc kho: nhà cung cấp, nguyên liệu, định mức món (UC-5.4), phiếu nhập (UC-5.5), kiểm kho (UC-5.6). |
| Chủ tiệm (Admin) | Mọi quyền của nhân viên và nhân viên kho, thêm quản lý sản phẩm, danh mục, nhãn, khuyến mãi, nhân viên, cấu hình, thống kê. |
| Người giao hàng | Nhân viên giao của quán: nhận đơn web giao tận nơi, báo giao xong / thất bại, thu và nộp tiền COD (UC-2.17–2.20). Đơn sàn do tài xế sàn tự lấy. |
| Hệ thống ngoài | Google (đăng nhập), ngân hàng / VietQR / SePay (báo tiền về), VNPAY (cổng thanh toán), Gmail (gửi thư), GrabFood / ShopeeFood (đơn sàn, UC-3.3), ứng dụng ngoài dùng Web API (UC-7.9). |

### 0.7. Bản đồ quy trình

| Quy trình | Tác nhân | Use case | Sơ đồ cấp quy trình |
|---|---|---|---|
| **QT-1** Tài khoản và truy cập | Khách vãng lai, Khách hàng, Nhân viên, Nhân viên kho, Người giao hàng, Chủ tiệm (Admin) · Google, Gmail | UC-1.1, UC-1.2, UC-1.3, UC-1.4, UC-1.6, UC-1.5, UC-1.7 (7) | HĐQT-1 · SĐUC-QT1 |
| **QT-2** Bán hàng online | Khách hàng, Nhân viên, Người giao hàng · SePay / VietQR, VNPAY, Gmail | UC-2.1, UC-2.10, UC-2.9, UC-2.2, UC-2.4, UC-2.3, UC-2.6, UC-2.5, UC-2.7, UC-2.8, UC-2.15, UC-2.14, UC-2.17, UC-2.18, UC-2.19, UC-2.20, UC-2.12 (gộp nhận thông báo trạng thái đơn), UC-2.11, UC-2.13, UC-2.16 (20) | HĐQT-2 · SĐUC-QT2 |
| **QT-3** Bán tại quầy và kênh sàn | Nhân viên, Chủ tiệm (Admin) · Hệ thống sàn (GrabFood, ShopeeFood) | UC-3.1, UC-3.2, UC-3.3 (3) | HĐQT-3 · SĐUC-QT3 |
| **QT-4** Sau bán và chăm sóc khách hàng | Khách vãng lai, Khách hàng, Nhân viên, Chủ tiệm (Admin) · Gmail, SePay | UC-4.1, UC-4.2, UC-4.3, UC-4.4, UC-4.5, UC-4.6, UC-4.7, UC-4.8, UC-4.9, UC-4.10, UC-4.11 (11) | HĐQT-4 · SĐUC-QT4 |
| **QT-5** Vận hành kho và sản phẩm | Chủ tiệm (Admin), Nhân viên kho | UC-5.3, UC-5.1, UC-5.7, UC-5.2, UC-5.4, UC-5.8, UC-5.5, UC-5.6, UC-5.9 (9) | HĐQT-5 · SĐUC-QT5 |
| **QT-6** Khuyến mãi và nội dung | Chủ tiệm (Admin) · Khách vãng lai, Khách hàng hưởng ưu đãi | UC-6.1, UC-6.2, UC-6.3, UC-6.4, UC-6.5, UC-6.6 (6) | HĐQT-6 · SĐUC-QT6 |
| **QT-7** Quản trị hệ thống | Chủ tiệm (Admin), Nhân viên, Nhân viên kho · Người vận hành máy chủ, Ứng dụng ngoài (Web API) | UC-7.1, UC-7.2, UC-7.3, UC-7.4, UC-7.5, UC-7.6, UC-7.7, UC-7.8, UC-7.9, UC-7.10, UC-7.11 (11) | HĐQT-7 · SĐUC-QT7 |

## QT-1 Tài khoản và truy cập

> **QT-1 Tài khoản và truy cập đã CHỐT (D-50, 07/12/2026; sửa có mở khoá ở D-66, D-92).** Không sửa nội dung QT-1: luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case. Chỉ được **nối dây cho gọn**: đổi thứ tự khai báo dòng / thứ tự nhánh trong khối sơ đồ (không đổi đích, nhãn hay câu chữ) để bớt đường cắt, nhãn đè, rồi vẽ lại. Muốn đổi nội dung phải được người chốt đồng ý và ghi quyết định D-xx mới mở khoá trước. Xem `QUY-TAC.md` mục 0.

**Mục đích:** Mọi người dùng vào hệ thống qua cùng một cửa: tạo tài khoản, đăng nhập, lấy lại mật khẩu, giữ thông tin cá nhân.  
**Tác nhân:** Khách vãng lai, Khách hàng, Nhân viên, Nhân viên kho, Người giao hàng, Chủ tiệm (Admin) · Google, Gmail

**Các bước của quy trình** (sơ đồ HĐQT-1 bên dưới):

1. Khách vãng lai mở trang đăng ký (UC-1.1), bấm liên kết kích hoạt trong thư để tạo tài khoản (D-48); hoặc đăng nhập bằng mật khẩu (UC-1.2); khách còn đăng ký, đăng nhập được bằng Google (UC-1.3), tài khoản nội bộ thì không (D-66).
2. Quên mật khẩu thì nhận mã qua email và đặt mật khẩu mới (UC-1.4).
3. Đăng nhập thành công: giỏ hàng lúc chưa đăng nhập được gộp vào tài khoản; khách về trang đang xem, nhân viên / chủ tiệm vào được trang quản trị.
4. Người dùng cập nhật hồ sơ, đổi mật khẩu (UC-1.6); khách quản lý sổ địa chỉ giao hàng (UC-1.5), dùng lại ở bước đặt hàng.
5. Đăng xuất (UC-1.7).

**Điểm rẽ nhánh cần thể hiện:** Chưa có tài khoản → đăng ký; chưa bấm liên kết kích hoạt trong thư thì chưa có tài khoản (D-48). · Sai mật khẩu → báo lỗi, quay lại đăng nhập; sai 5 lần liên tiếp → khoá đăng nhập bằng mật khẩu, gửi email cảnh báo, chủ tài khoản xác nhận để mở khoá (D-33). · Tài khoản bị chủ tiệm khoá → không đăng nhập được, liên hệ cửa hàng. · Email Google đã có tài khoản → đăng nhập (liên kết); chưa có → tạo tài khoản (D-34).

### HĐQT-1 Sơ đồ hoạt động cấp quy trình

```hoat-dong
ma: HĐQT-1
tieu-de: HĐQT-1 Tài khoản và truy cập
tep: QT-1-tai-khoan-va-truy-cap/HDQT-1-tai-khoan-va-truy-cap.drawio
---
BẮT ĐẦU => A1
A1: Người dùng mở trang tiệm => R1
R1? Đã có tài khoản chưa? => [Đã có tài khoản] R2 ; [Chưa có tài khoản] R8
R8? Khách vãng lai đăng ký bằng cách nào? => [Đăng ký bằng Google] A4 ; [Đăng ký bằng email] A2
A2: Khách vãng lai đăng ký, bấm liên kết kích hoạt trong thư (UC-1.1) => A3
R2? Đăng nhập bằng cách nào? => [Khách hàng đăng nhập bằng Google] A4 ; [Đăng nhập bằng mật khẩu] R3
R3? Còn nhớ mật khẩu không? => [Quên mật khẩu] A5 ; [Nhớ mật khẩu] A3
A3: Người dùng đăng nhập bằng mật khẩu (UC-1.2) => R4
A4: Khách đăng nhập / đăng ký bằng Google (UC-1.3) => R9
R9? Tài khoản có dùng được với Google không? => [Bị chủ tiệm khoá / tài khoản nội bộ] A13 ; [Tài khoản khách hàng] A8
A13: Hệ thống báo tài khoản bị khoá, hoặc mời tài khoản nội bộ đăng nhập bằng mật khẩu (D-66) => KẾT THÚC
A5: Người dùng nhận mã qua email, đặt mật khẩu mới (UC-1.4) => A3
R4? Đăng nhập có thành công không? => [Tài khoản bị chủ tiệm khoá] A7 ; [Sai mật khẩu] R5 ; [Đăng nhập thành công] A8
R5? Đã sai đủ 5 lần liên tiếp chưa? => [Chưa đủ 5 lần] A3 ; [Đủ 5 lần] A6
A6: Hệ thống khoá đăng nhập bằng mật khẩu, gửi email cảnh báo (D-33) => R6
R6? Chủ tài khoản mở khoá bằng cách nào? => [Đặt lại mật khẩu] A5 ; [Chưa mở khoá] KẾT THÚC ; [Bấm liên kết mở khoá] A3
A7: Hệ thống báo tài khoản bị khoá, mời liên hệ cửa hàng => KẾT THÚC
A8: Hệ thống tạo phiên, gộp giỏ hàng => R7
R7? Người dùng có vai trò gì? => [Người giao hàng] A11 ; [Nhân viên, nhân viên kho, chủ tiệm] A10 ; [Khách hàng] A9
A9: Khách về trang đang xem, sửa sổ địa chỉ (UC-1.5) => A12
A10: Người dùng vào trang quản trị => A12
A11: Người giao hàng vào trang Giao hàng => A12
A12: Người dùng sửa hồ sơ, đổi mật khẩu nếu cần (UC-1.6) rồi đăng xuất (UC-1.7) => KẾT THÚC
```

### SĐUC-QT1 Sơ đồ use case tổng

```use-case
ma: SĐUC-QT1
tieu-de: SĐUC-QT1 Tài khoản và truy cập
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/SDUC-QT1-tong-tai-khoan-va-truy-cap.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
tác nhân trái: nctk = Người có tài khoản
tác nhân trái: nv = Nhân viên
tác nhân trái: ngh = Người giao hàng
tác nhân trái: nvk = Nhân viên kho
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: g = Google
tác nhân phải: g2 = Gmail
uc: u3 = UC-1.4 Quên mật khẩu
uc: u6 = UC-1.7 Đăng xuất
uc: u4 = UC-1.6 Quản lý hồ sơ, đổi mật khẩu
uc: u7 = UC-1.3 Đăng nhập và đăng ký bằng Google
uc: u1 = UC-1.1 Đăng ký tài khoản
uc: u2 = UC-1.5 Quản lý sổ địa chỉ
uc: u5 = UC-1.2 Đăng nhập bằng mật khẩu
g2 -- u5
nctk -- u6
kh -- u2
nctk -- u4
g2 -- u3
kvl -- u1
g2 -- u1
nctk -- u3
nctk -- u5
g -- u7
g2 -- u7
kvl -- u7
kh kế thừa kvl
kh kế thừa nctk
nv kế thừa nctk
ngh kế thừa nctk
nvk kế thừa nctk
cta kế thừa nv
```

### UC-1.1 Đăng ký tài khoản

```use-case
ma: UC-1.1
tieu-de: UC-1.1 Đăng ký tài khoản
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/UC-1.1-dang-ky-tai-khoan.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân phải: g = Gmail
uc chính: m = Đăng ký tài khoản
uc: u1 = Kiểm tra captcha và dữ liệu
uc: u2 = Kiểm tra email chưa được dùng
uc: u5 = Gửi thư có liên kết kích hoạt
uc: u6 = Kích hoạt, tạo tài khoản qua liên kết
uc: u3 = Gộp giỏ hàng vào tài khoản
uc: u7 = Gửi lại thư kích hoạt
uc: u4 = Đăng ký với Google (UC-1.3)
kvl -- m
g -- u5
m include u1
m include u2
m include u5
m include u6
u6 include u3
u7 extend m
u4 extend m
```

```dac-ta
ma: UC-1.1
---
Tên: Đăng ký tài khoản
Tác nhân: Khách vãng lai (chính); Gmail (phụ)
Điều kiện đầu vào: Khách chưa đăng nhập
Luồng chính:
1. Tác nhân mở trang Đăng ký (/dang-ky)
2. Hệ thống hiển thị form đăng ký gồm:
   a. Họ tên, email, số điện thoại
   b. Mật khẩu, nhập lại mật khẩu
   c. Captcha ảnh
3. Tác nhân nhập thông tin, captcha và bấm "Đăng ký"
4. Hệ thống kiểm tra captcha và từng trường dữ liệu
5. Hệ thống kiểm tra email chưa có tài khoản
6. Hệ thống kiểm tra giới hạn gửi thư kích hoạt cho email này
7. Hệ thống băm mật khẩu, lưu yêu cầu đăng ký chờ kích hoạt (chưa tạo tài khoản), tạo liên kết kích hoạt (chỉ lưu bản băm của mã)
8. Hệ thống gửi thư có liên kết kích hoạt qua Gmail, báo "Chúng tôi đã gửi thư kích hoạt tới email của bạn. Hãy mở thư và bấm liên kết để hoàn tất đăng ký."
9. Tác nhân mở thư, bấm liên kết kích hoạt
10. Hệ thống kiểm tra liên kết còn hạn, chưa dùng và email vẫn chưa có tài khoản
11. Hệ thống tạo tài khoản vai trò khách hàng ở hạng thành viên thấp nhất (email đã xác minh), huỷ liên kết đã dùng và các yêu cầu đăng ký khác của email này, xoá các lần đăng nhập sai và khoá đăng nhập cũ của email này nếu có (D-49)
12. Hệ thống chuyển tới trang Đăng nhập (điền sẵn email), báo "Đã kích hoạt tài khoản. Bạn hãy đăng nhập."; khách đăng nhập ở UC-1.2 (D-49)
Luồng phụ:
- Tại bước 1, tác nhân đang đăng nhập: hệ thống không hiện form, báo "Bạn đang đăng nhập. Hãy đăng xuất nếu muốn đăng ký tài khoản khác." (kèm email đang dùng), có nút "Đăng xuất" và "Về trang chủ"; bấm "Đăng xuất" thì đăng xuất (UC-1.7) và mở lại trang Đăng ký, quay lại bước 2; bấm "Về trang chủ" thì kết thúc (D-49)
- Tại bước 4, dữ liệu sai hoặc captcha sai: hệ thống báo lỗi đầu tiên gặp, giữ các ô đã nhập (trừ mật khẩu), quay lại bước 3
- Tại bước 5, email đã có: hệ thống báo "Email này đã được đăng ký. Bạn hãy đăng nhập hoặc dùng Quên mật khẩu.", giữ các ô đã nhập (trừ mật khẩu), quay lại bước 3 để nhập email khác
- Tại bước 6, đã gửi 5 thư trong một giờ hoặc chưa đủ 60 giây từ lần gửi trước: hệ thống báo "Bạn đã yêu cầu quá nhiều lần. Vui lòng thử lại sau.", kết thúc
- Tại bước 9, tác nhân bấm "Gửi lại thư" trên trang báo đã gửi thư: hệ thống dùng lại thông tin đã nhập, tạo liên kết mới (liên kết cũ hết hiệu lực), quay lại bước 6
- Tại bước 9, tác nhân không bấm liên kết: chưa có tài khoản; yêu cầu đăng ký hết hạn sau 24 giờ, kết thúc
- Tại bước 10, liên kết hết hạn hoặc đã được thay bằng liên kết mới: hệ thống báo "Liên kết kích hoạt đã hết hạn. Bạn hãy bấm Gửi lại thư.", hiện nút "Gửi lại thư", quay lại bước 9
- Tại bước 10, email đã có tài khoản trong lúc chờ kích hoạt (đã kích hoạt bằng liên kết trước đó hoặc đã đăng ký bằng Google): kiểm tra lại để không tạo hai tài khoản trùng email; hệ thống báo "Email này đã có tài khoản. Bạn hãy đăng nhập.", kết thúc
- Tại bước 3, khách chọn "Đăng ký với Google": chuyển sang UC-1.3 (không cần thư kích hoạt)
Quy tắc:
- Captcha chữ ngẫu nhiên, dùng một lần, hết hạn 5 phút
- Họ tên 2–100 ký tự; email đúng dạng, tối đa 150 ký tự, mỗi email một tài khoản
- Số điện thoại bắt buộc, 10 số, bắt đầu bằng 0 (D-47); mật khẩu 8–72 ký tự, có cả chữ và số
- Bắt buộc xác minh email: tài khoản chỉ được tạo khi bấm liên kết kích hoạt (D-48)
- Liên kết kích hoạt hạn 24 giờ, dùng một lần; có liên kết mới thì liên kết cũ hết hiệu lực
- Gửi thư kích hoạt (kể cả gửi lại) cách nhau ít nhất 60 giây, tối đa 5 thư mỗi giờ cho mỗi email; các con số là tham số cấu hình (D-27)
- Chưa kích hoạt thì email chưa có tài khoản: đăng ký lại được; đăng nhập (UC-1.2) và quên mật khẩu (UC-1.4) xử lý như email chưa đăng ký
- Báo "Email này đã được đăng ký" là ngoại lệ có chủ ý của quy tắc không lộ email (trang đăng ký buộc phải báo); đăng nhập và quên mật khẩu vẫn không lộ (D-47)
- Trang Đăng ký, Đăng nhập, Quên mật khẩu chỉ hiện form cho người chưa đăng nhập; khi đã đăng nhập, menu không có nút Đăng ký / Đăng nhập. Muốn tạo tài khoản khác thì đăng xuất trước (D-49)
- Kích hoạt xong không tự đăng nhập; giỏ hàng lúc chưa đăng nhập được gộp khi khách đăng nhập (UC-1.2) (D-49)
Kết quả: Khách bấm liên kết kích hoạt thì tài khoản khách hàng được tạo với email đã xác minh, khách được chuyển tới trang Đăng nhập để đăng nhập bằng tài khoản mới
```

```hoat-dong
ma: HĐ-1.1
tieu-de: HĐ-1.1 Đăng ký tài khoản
tep: QT-1-tai-khoan-va-truy-cap/so-do-hoat-dong/HD-1.1-dang-ky-tai-khoan.drawio
---
BẮT ĐẦU => A1
A1: Người dùng mở trang Đăng ký => R6
R6? Người dùng có đang đăng nhập không? => [Chưa đăng nhập] A2 ; [Đang đăng nhập] A15
A15: Hệ thống không hiện form, báo đang đăng nhập, mời đăng xuất => R7
R7? Người dùng chọn gì? => [Bấm "Đăng xuất"] A16 ; [Bấm "Về trang chủ"] KẾT THÚC
A16: Hệ thống đăng xuất (UC-1.7), mở lại trang Đăng ký => A2
A2: Khách nhập họ tên, email, điện thoại, mật khẩu, captcha => A3
A3: Khách bấm "Đăng ký" => R1
R1? Dữ liệu và captcha có hợp lệ không? => [Dữ liệu / captcha sai] A4 ; [Dữ liệu hợp lệ] R2
A4: Hệ thống báo lỗi đầu tiên, giữ các ô đã nhập => A2
R2? Email đã có tài khoản chưa? => [Email chưa có tài khoản] R3 ; [Email đã có tài khoản] A5
A5: Hệ thống báo email đã đăng ký, mời đăng nhập hoặc nhập email khác => A2
R3? Còn được gửi thư kích hoạt cho email này không? => [Quá 5 thư / giờ hoặc chưa đủ 60 giây] A13 ; [Được gửi thư] A6
A13: Hệ thống báo "Bạn đã yêu cầu quá nhiều lần. Vui lòng thử lại sau." => KẾT THÚC
A6: Hệ thống băm mật khẩu, lưu yêu cầu đăng ký chờ kích hoạt => A7
A7: Hệ thống gửi thư có liên kết kích hoạt qua Gmail, báo "Hãy kiểm tra hộp thư" => R4
R4? Khách làm gì với thư kích hoạt? => [Bấm liên kết trong thư] R5 ; [Chưa nhận được thư] A14 ; [Không kích hoạt] KẾT THÚC
R5? Liên kết kích hoạt có dùng được không? => [Liên kết hết hạn] A8 ; [Email đã có tài khoản trong lúc chờ] A9 ; [Liên kết hợp lệ] A10
A8: Hệ thống báo liên kết kích hoạt đã hết hạn => A14
A14: Khách bấm "Gửi lại thư" => R3
A9: Hệ thống báo "Email này đã có tài khoản. Bạn hãy đăng nhập." => KẾT THÚC
A10: Hệ thống tạo tài khoản khách hàng (email đã xác minh), huỷ liên kết, xoá khoá đăng nhập cũ của email => A11
A11: Hệ thống chuyển tới trang Đăng nhập, báo "Đã kích hoạt tài khoản. Bạn hãy đăng nhập." => KẾT THÚC
```

```tuan-tu
ma: TT-1.1
tieu-de: TT-1.1 Đăng ký tài khoản
tep: QT-1-tai-khoan-va-truy-cap/so-do-tuan-tu/TT-1.1-dang-ky-tai-khoan.drawio
---
kvl = actor: Khách vãng lai
frmDangKy = boundary: frmDangKy
frmKichHoat = boundary: frmKichHoat
AuthController = control: AuthController
AuthService = control: AuthService
MailService = control: MailService
tblPendingRegistrations = entity: tblPendingRegistrations
tblUsers = entity: tblUsers
1. kvl -> frmDangKy: Nhập họ tên, email, điện thoại, mật khẩu, captcha, bấm Đăng ký
2. frmDangKy -> AuthController: Gửi form đăng ký
3. AuthController -> AuthController: Kiểm tra captcha và từng trường dữ liệu
4. AuthController --> frmDangKy: Báo lỗi đầu tiên, giữ các ô đã nhập (trừ mật khẩu)
5. AuthController -> AuthService: register(duLieu)
6. AuthService -> tblUsers: Tìm tài khoản theo email
7. AuthService --> AuthController: Email đã có tài khoản
8. AuthController --> frmDangKy: "Email này đã được đăng ký. Bạn hãy đăng nhập hoặc dùng Quên mật khẩu."
9. AuthService -> tblPendingRegistrations: Đếm thư đã gửi cho email trong 1 giờ, lần gửi gần nhất
10. AuthService --> AuthController: Quá giới hạn gửi thư
11. AuthController --> frmDangKy: "Bạn đã yêu cầu quá nhiều lần. Vui lòng thử lại sau."
12. AuthService -> tblPendingRegistrations: Lưu yêu cầu chờ kích hoạt (mật khẩu đã băm, bản băm của mã, hạn 24 giờ)
13. AuthService -> MailService: Gửi thư có liên kết kích hoạt
14. AuthController --> frmDangKy: "Chúng tôi đã gửi thư kích hoạt tới email của bạn…"
15. kvl -> frmKichHoat: Bấm liên kết kích hoạt trong thư
16. frmKichHoat -> AuthController: Gửi mã kích hoạt
17. AuthController -> AuthService: activate(ma)
18. AuthService -> tblPendingRegistrations: Tìm yêu cầu theo bản băm của mã, kiểm tra còn hạn, chưa dùng
19. AuthService -> tblUsers: Kiểm tra lại email chưa có tài khoản (có thể vừa đăng ký bằng Google)
20. AuthService --> AuthController: Liên kết hết hạn / email đã có tài khoản
21. AuthController --> frmKichHoat: "Liên kết kích hoạt đã hết hạn…" (nút Gửi lại thư) / "Email này đã có tài khoản…"
22. AuthService -> tblUsers: Tạo tài khoản khách hàng hạng thấp nhất (email đã xác minh); xoá lần đăng nhập sai cũ của email
23. AuthService -> tblPendingRegistrations: Đánh dấu đã dùng, huỷ các yêu cầu khác của email
24. AuthService --> AuthController: Tài khoản mới
25. AuthController --> frmKichHoat: Chuyển tới trang Đăng nhập, "Đã kích hoạt tài khoản. Bạn hãy đăng nhập."
khung break 4-4: Dữ liệu sai hoặc captcha sai
khung alt 7-14: Email đã có tài khoản | else 9: Email chưa có tài khoản
khung break 10-11: Quá 5 thư / giờ hoặc chưa đủ 60 giây
khung alt 20-25: Liên kết hết hạn hoặc email đã có tài khoản trong lúc chờ | else 22: Liên kết hợp lệ
ghi chú: Bắt buộc xác minh email, tài khoản chỉ tạo khi bấm liên kết (D-48). Đang đăng nhập mà mở trang Đăng ký: không hiện form, mời đăng xuất. Kích hoạt xong không tự đăng nhập, giỏ hàng gộp khi đăng nhập ở UC-1.2 (D-49). "Gửi lại thư" dùng lại thông tin đã lưu, chạy lại từ bước 9; liên kết cũ hết hiệu lực. Báo "email đã đăng ký" là ngoại lệ có chủ ý (D-47). Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

### UC-1.2 Đăng nhập bằng mật khẩu

```use-case
ma: UC-1.2
tieu-de: UC-1.2 Đăng nhập bằng mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/UC-1.2-dang-nhap-bang-mat-khau.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân trái: nv = Nhân viên
tác nhân trái: nvk = Nhân viên kho
tác nhân trái: ngh = Người giao hàng
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: g = Gmail
uc chính: m = Đăng nhập bằng mật khẩu
uc: u1 = Kiểm tra khoá đăng nhập, khoá tạm theo IP
uc: u2 = Kiểm tra mật khẩu, tài khoản không bị khoá
uc: u3 = Gộp giỏ hàng
uc: u4 = Nhập captcha từ lần sai thứ 3
uc: u5 = Khoá đăng nhập, gửi email cảnh báo (sai 5 lần)
uc: u6 = Mở khoá qua liên kết trong email
kh -- m
nv -- m
nvk -- m
ngh -- m
cta -- m
g -- u5
m include u1
m include u2
m include u3
u4 extend m
u5 extend m
u6 extend u5
```

```dac-ta
ma: UC-1.2
---
Tên: Đăng nhập bằng mật khẩu
Tác nhân: Khách hàng, Nhân viên, Nhân viên kho, Người giao hàng, Chủ tiệm (Admin) (chính); Gmail (phụ)
Điều kiện đầu vào: Tác nhân đã có tài khoản có mật khẩu và chưa đăng nhập
Luồng chính:
1. Tác nhân mở trang /dang-nhap, nhập email và mật khẩu, bấm "Đăng nhập"
2. Hệ thống kiểm tra email có đang bị khoá đăng nhập bằng mật khẩu (do sai nhiều lần) và máy này có đang bị khoá tạm theo IP không
3. Hệ thống kiểm tra captcha (chỉ khi form đang hiện captcha), so mật khẩu với bản băm và kiểm tra tài khoản không bị chủ tiệm khoá
4. Hệ thống xoá các lần nhập sai cũ của email, tạo phiên đăng nhập mới
5. Hệ thống gộp giỏ hàng lúc chưa đăng nhập vào giỏ tài khoản
6. Hệ thống đưa tác nhân tới trang phù hợp:
   a. Khách hàng: trang đang định vào (mặc định trang chủ)
   b. Nhân viên, nhân viên kho, chủ tiệm: trang quản trị, chỉ hiện các mục theo quyền được cấp
   c. Người giao hàng: trang Giao hàng (/giao-hang)
Luồng phụ:
- Tại bước 1, tác nhân đang đăng nhập: hệ thống không hiện form, báo "Bạn đang đăng nhập. Hãy đăng xuất nếu muốn đăng nhập bằng tài khoản khác." (kèm email đang dùng), có nút "Đăng xuất" và "Về trang chủ"; bấm "Đăng xuất" thì đăng xuất (UC-1.7) và mở lại trang Đăng nhập, quay lại bước 1; bấm "Về trang chủ" thì kết thúc (D-49)
- Tại bước 2, email đang bị khoá do sai nhiều lần (kể cả email chưa có tài khoản): hệ thống không kiểm tra mật khẩu, báo "Bạn đã nhập sai quá nhiều lần. Chúng tôi đã gửi email để bạn xác nhận mở khoá, hoặc bạn có thể dùng Quên mật khẩu.", quay lại bước 1
- Tại bước 2, máy đang bị khoá tạm theo IP: hệ thống báo "Vui lòng thử lại sau 15 phút.", kết thúc
- Tại bước 3, captcha sai: hệ thống báo "Mã captcha không đúng.", không tính là một lần sai mật khẩu, đổi captcha mới, quay lại bước 1 (D-47)
- Tại bước 3, sai email hoặc mật khẩu: hệ thống ghi một lần sai, báo chung "Email hoặc mật khẩu không đúng.", quay lại bước 1; từ lần sai thứ 3 form hiện thêm captcha
- Tại bước 3, sai lần thứ 5 liên tiếp: hệ thống khoá đăng nhập bằng mật khẩu của tài khoản, gửi email cảnh báo qua Gmail tới chủ tài khoản kèm liên kết "Đây là tôi, mở khoá", báo như luồng tài khoản đang bị khoá
- Tại bước 3, sai lần thứ 5 liên tiếp với email chưa có tài khoản: hệ thống khoá email đó và báo y như trên, chỉ không gửi thư (D-49)
- Chủ tài khoản bấm liên kết mở khoá trong email: hệ thống kiểm tra liên kết còn hạn và chưa dùng, mở khoá, xoá bộ đếm sai, báo "Đã mở khoá. Bạn hãy đăng nhập lại."; liên kết hết hạn thì báo "Liên kết đã hết hạn" và cho gửi lại email
- Tại bước 3, tài khoản bị chủ tiệm khoá: hệ thống báo "Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng."
- Tài khoản tạo bằng Google chưa có mật khẩu: không đăng nhập kiểu này được, dùng UC-1.3
Quy tắc:
- Sai 5 lần liên tiếp theo email: khoá đăng nhập bằng mật khẩu đến khi chủ tài khoản bấm liên kết mở khoá hoặc đặt lại mật khẩu (UC-1.4) (D-33)
- Liên kết mở khoá hạn 30 phút, dùng một lần
- Sai 20 lần theo IP trong 15 phút: khoá tạm máy đó 15 phút (chống dò mật khẩu)
- Đăng nhập Google không tính vào bộ đếm sai và vẫn dùng được khi đang bị khoá
- Thông báo lỗi không lộ email nào đã có tài khoản; các con số là tham số cấu hình (D-27)
- Email chưa có tài khoản cũng được đếm lần sai và bị khoá như email có tài khoản (không gửi thư); khoá này chỉ chặn đăng nhập bằng mật khẩu, không chặn đăng ký; không tự hết, và được xoá khi email đó được tạo tài khoản (UC-1.1, UC-1.3), nên đăng ký xong đăng nhập được ngay, không cần thư mở khoá (D-49)
- Người giao hàng chỉ vào được trang Giao hàng, không vào trang quản trị (D-05)
Kết quả: Đăng nhập thành công thì vào đúng khu vực theo vai trò. Ngay lần nhập sai thứ 5 liên tiếp theo email, hệ thống khoá đăng nhập bằng mật khẩu; chỉ gửi email cảnh báo nếu email đã có tài khoản.
```

```hoat-dong
ma: HĐ-1.2
tieu-de: HĐ-1.2 Đăng nhập bằng mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-hoat-dong/HD-1.2-dang-nhap-bang-mat-khau.drawio
---
BẮT ĐẦU => A1
A1: Người dùng mở trang Đăng nhập => R7
R7? Người dùng có đang đăng nhập không? => [Đang đăng nhập] A13 ; [Chưa đăng nhập] A2
A13: Hệ thống không hiện form, báo đang đăng nhập, mời đăng xuất => R8
R8? Người dùng chọn gì? => [Bấm "Đăng xuất"] A14 ; [Bấm "Về trang chủ"] KẾT THÚC
A14: Hệ thống đăng xuất (UC-1.7), mở lại trang Đăng nhập => A2
A2: Người dùng nhập email, mật khẩu (từ lần sai thứ 3 nhập thêm captcha), bấm Đăng nhập => R1
R1? Máy hoặc tài khoản có đang bị khoá không? => [Máy bị khoá tạm theo IP] A3 ; [Email đang khoá do sai 5 lần] A4 ; [Không bị khoá] R6
A3: Hệ thống báo "Vui lòng thử lại sau 15 phút" => KẾT THÚC
A4: Hệ thống báo đã gửi email xác nhận mở khoá, gợi ý Quên mật khẩu (mở khoá: HĐ-1.2b) => KẾT THÚC
R6? Captcha có đúng không (khi form đang hiện captcha)? => [Captcha đúng / chưa cần] R2 ; [Captcha sai] A12
A12: Hệ thống báo "Mã captcha không đúng", đổi captcha mới => A2
R2? Email và mật khẩu có đúng không? => [Sai email / mật khẩu] R3 ; [Đúng email, mật khẩu] R5
R3? Đã sai đủ 5 lần liên tiếp chưa? => [Đủ 5 lần] R9 ; [Chưa đủ 5 lần] A5
R9? Email có tài khoản không? => [Email có tài khoản] A6 ; [Email chưa có tài khoản] A15
A15: Hệ thống khoá email này, không gửi thư, báo y như email đang khoá => KẾT THÚC
A5: Hệ thống ghi một lần sai, báo "Email hoặc mật khẩu không đúng" => A2
A6: Hệ thống khoá đăng nhập bằng mật khẩu, gửi email cảnh báo có liên kết mở khoá (HĐ-1.2b) => A4
R5? Tài khoản có bị chủ tiệm khoá không? => [Tài khoản hoạt động] A10 ; [Tài khoản bị khoá] A9
A9: Hệ thống báo "Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng." => KẾT THÚC
A10: Hệ thống xoá đếm lần sai, tạo phiên, gộp giỏ hàng => A11
A11: Hệ thống đưa người dùng về trang phù hợp vai trò => KẾT THÚC
```

```hoat-dong
ma: HĐ-1.2b
tieu-de: HĐ-1.2b Khoá và mở khoá đăng nhập bằng mật khẩu (D-33)
tep: QT-1-tai-khoan-va-truy-cap/so-do-hoat-dong/HD-1.2b-khoa-va-mo-khoa-dang-nhap.drawio
---
BẮT ĐẦU => A1
A1: Hệ thống khoá đăng nhập bằng mật khẩu sau lần sai thứ 5 liên tiếp => A2
A2: Hệ thống gửi email cảnh báo qua Gmail, kèm liên kết "Đây là tôi, mở khoá" => R1
R1? Chủ tài khoản mở khoá bằng cách nào? => [Chưa mở khoá] KẾT THÚC ; [Đặt lại mật khẩu (UC-1.4)] A5 ; [Bấm liên kết trong email] R2
R2? Liên kết còn hạn và chưa dùng không? => [Liên kết còn hạn] A3 ; [Hết hạn / đã dùng] A4
A3: Hệ thống mở khoá, xoá đếm lần sai, báo "Đã mở khoá. Bạn hãy đăng nhập lại." => A6
A4: Hệ thống báo "Liên kết đã hết hạn", cho gửi lại email => R3
R3? Chủ tài khoản có gửi lại email không? => [Gửi lại email] A2 ; [Không gửi lại] KẾT THÚC
A5: Hệ thống lưu mật khẩu mới, mở khoá => A6
A6: Người dùng đăng nhập lại (HĐ-1.2) => KẾT THÚC
```

```tuan-tu
ma: TT-1.2
tieu-de: TT-1.2 Đăng nhập bằng mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-tuan-tu/TT-1.2-dang-nhap-bang-mat-khau.drawio
---
nctk = actor: Người có tài khoản
frmDangNhap = boundary: frmDangNhap
AuthController = control: AuthController
AuthService = control: AuthService
MailService = control: MailService
tblLoginAttempts = entity: tblLoginAttempts
tblUsers = entity: tblUsers
tblCartItems = entity: tblCartItems
1. nctk -> frmDangNhap: Nhập email, mật khẩu (captcha nếu có), bấm Đăng nhập
2. frmDangNhap -> AuthController: Gửi form đăng nhập
3. AuthController -> AuthService: loginWithPassword(email, matKhau, captcha)
4. AuthService -> tblUsers: Tìm tài khoản, xem cờ khoá đăng nhập bằng mật khẩu
5. AuthService -> tblLoginAttempts: Đếm lần sai theo IP trong 15 phút; email chưa có tài khoản thì xem đã sai 5 lần liên tiếp chưa
6. AuthService --> AuthController: Đang bị khoá
7. AuthController --> frmDangNhap: "Bạn đã nhập sai quá nhiều lần…" / "Vui lòng thử lại sau 15 phút."
8. AuthService -> AuthService: Kiểm tra captcha (khi form đang hiện captcha)
9. AuthService --> AuthController: Captcha sai
10. AuthController --> frmDangNhap: "Mã captcha không đúng.", đổi captcha mới
11. AuthService -> AuthService: So mật khẩu với bản băm, kiểm tra không bị chủ tiệm khoá
12. AuthService -> tblLoginAttempts: Ghi một lần sai
13. AuthService -> tblUsers: Khoá đăng nhập bằng mật khẩu
14. AuthService -> MailService: Gửi email cảnh báo kèm liên kết mở khoá
15. AuthService --> AuthController: Sai thông tin / tài khoản bị khoá
16. AuthController --> frmDangNhap: "Email hoặc mật khẩu không đúng." / "Tài khoản đã bị khoá…"
17. AuthService -> tblLoginAttempts: Xoá các lần sai cũ của email
18. AuthService --> AuthController: Tài khoản, vai trò
19. AuthController -> AuthController: Tạo phiên mới
20. AuthController -> tblCartItems: Gộp giỏ hàng của khách vào tài khoản
21. AuthController --> frmDangNhap: Chuyển tới trang phù hợp vai trò
khung break 6-7: Tài khoản đang bị khoá đăng nhập hoặc IP đang bị khoá tạm
khung break 9-10: Captcha sai (không tính là một lần sai mật khẩu)
khung alt 12-21: Sai mật khẩu hoặc tài khoản bị khoá | else 17: Đúng mật khẩu, tài khoản mở
khung opt 13-14: Sai lần thứ 5 liên tiếp, email có tài khoản
ghi chú: Từ lần sai thứ 3 form hiện thêm captcha. Liên kết mở khoá hạn 30 phút, dùng một lần; bấm liên kết hoặc đặt lại mật khẩu (UC-1.4) thì mở khoá (D-33). Email chưa có tài khoản: vẫn ghi lần sai ở bước 12, đủ 5 lần thì bước 5 tính là đang khoá và báo như email có tài khoản, không gửi thư (D-49). Đang đăng nhập mà mở trang Đăng nhập: không hiện form, mời đăng xuất (D-49). Khách về trang đang xem; nhân viên, nhân viên kho, chủ tiệm vào trang quản trị (chỉ các mục theo quyền); người giao hàng vào /giao-hang. Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

### UC-1.3 Đăng nhập và đăng ký bằng Google

```use-case
ma: UC-1.3
tieu-de: UC-1.3 Đăng nhập và đăng ký bằng Google
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/UC-1.3-dang-nhap-va-dang-ky-bang-google.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
tác nhân phải: g = Google
tác nhân phải: g2 = Gmail
uc chính: m = Đăng nhập / đăng ký bằng Google
uc: u1 = Gộp giỏ hàng
uc: u2 = Liên kết Google vào tài khoản đã có
uc: u3 = Xác thực với Google
uc: u4 = Tạo tài khoản mới từ Google
uc: u5 = Gửi email báo đã liên kết Google
kvl -- m
kh -- m
g -- u3
g2 -- u5
m include u3
m include u1
u2 extend m
u4 extend m
u2 include u5
```

```dac-ta
ma: UC-1.3
---
Tên: Đăng nhập và đăng ký bằng Google
Tác nhân: Khách vãng lai, Khách hàng (chính); Google, Gmail (phụ)
Điều kiện đầu vào: Tiệm đã cấu hình đăng nhập Google; tác nhân chưa đăng nhập
Luồng chính:
1. Tác nhân bấm "Đăng nhập với Google" hoặc "Đăng ký với Google"
2. Hệ thống chuyển tác nhân sang trang Google
3. Tác nhân chọn tài khoản Google và đồng ý
4. Google trả kết quả về; hệ thống kiểm tra kết quả hợp lệ và email Google đã xác minh
5. Hệ thống tìm tài khoản theo email Google:
   a. Đã có tài khoản: dùng tài khoản đó; chưa liên kết Google thì liên kết, giữ nguyên mật khẩu, gửi email báo "Tài khoản của bạn vừa được liên kết với Google" qua Gmail
   b. Chưa có tài khoản: tạo tài khoản khách hàng mới, lấy tên và ảnh từ Google; xoá các lần đăng nhập sai và khoá đăng nhập cũ của email này nếu có (D-49)
6. Hệ thống kiểm tra tài khoản không bị chủ tiệm khoá, tạo phiên đăng nhập, gộp giỏ hàng
7. Hệ thống đưa tác nhân về trang đang xem dở
Luồng phụ:
- Tại bước 1, tiệm chưa cấu hình Google: hệ thống báo "Chưa cấu hình đăng nhập Google."
- Tại bước 3, tác nhân huỷ trên Google: hệ thống báo "Bạn đã huỷ đăng nhập bằng Google."
- Tại bước 4, email Google chưa xác minh: hệ thống báo "Tài khoản Google chưa xác minh email."
- Tại bước 6, tài khoản bị chủ tiệm khoá: hệ thống báo như UC-1.2
- Tại bước 5a, email thuộc tài khoản nội bộ (nhân viên, nhân viên kho, người giao hàng, chủ tiệm): không đăng nhập, không liên kết; hệ thống báo "Tài khoản nội bộ hãy đăng nhập bằng mật khẩu." (D-66)
Quy tắc:
- Chỉ khách hàng đăng nhập bằng Google; tài khoản nội bộ do chủ tiệm cấp, chỉ đăng nhập bằng mật khẩu (D-66)
- Một use case có 2 nhánh: email đã có tài khoản thì đăng nhập (liên kết nếu chưa), chưa có thì tạo tài khoản mới (D-34)
- Mỗi tài khoản Google chỉ gắn một tài khoản của tiệm
- Tài khoản mới tạo từ Google chưa có mật khẩu và số điện thoại (tạo mật khẩu ở UC-1.6)
- Liên kết Google vào tài khoản đăng ký tay: giữ nguyên mật khẩu, gửi email báo cho chủ tài khoản; nếu không phải họ, chủ tài khoản đổi mật khẩu và liên hệ cửa hàng (D-45)
- Đăng nhập Google vẫn dùng được khi đăng nhập bằng mật khẩu đang bị khoá do sai nhiều lần (D-33)
Kết quả: Tác nhân đăng nhập bằng tài khoản Google; tài khoản được liên kết hoặc tạo mới
```

```hoat-dong
ma: HĐ-1.3
tieu-de: HĐ-1.3 Đăng nhập và đăng ký bằng Google
tep: QT-1-tai-khoan-va-truy-cap/so-do-hoat-dong/HD-1.3-dang-nhap-va-dang-ky-bang-google.drawio
---
BẮT ĐẦU => A1
A1: Người dùng bấm "Đăng nhập với Google" hoặc "Đăng ký với Google" => R1
R1? Tiệm đã cấu hình đăng nhập Google chưa? => [Chưa cấu hình Google] A2 ; [Đã cấu hình Google] A3
A2: Hệ thống báo "Chưa cấu hình đăng nhập Google." => KẾT THÚC
A3: Hệ thống chuyển sang Google, người dùng chọn tài khoản => R2
R2? Người dùng có đồng ý trên Google không? => [Huỷ trên Google] A4 ; [Đồng ý trên Google] R3
A4: Hệ thống báo "Bạn đã huỷ đăng nhập bằng Google." => KẾT THÚC
R3? Email Google đã xác minh chưa? => [Email chưa xác minh] A5 ; [Email đã xác minh] R4
A5: Hệ thống báo "Tài khoản Google chưa xác minh email." => KẾT THÚC
R4? Email Google đã có tài khoản chưa? => [Đã có tài khoản] R5 ; [Chưa có tài khoản] A7
R5? Tài khoản có dùng được với Google không? => [Tài khoản bị khoá] A6 ; [Tài khoản nội bộ] A10 ; [Khách hàng hoạt động] A8
A10: Hệ thống báo "Tài khoản nội bộ hãy đăng nhập bằng mật khẩu." (D-66) => KẾT THÚC
A6: Hệ thống báo tài khoản bị khoá, mời liên hệ cửa hàng => KẾT THÚC
A7: Hệ thống tạo tài khoản mới (lấy tên, ảnh từ Google), xoá khoá đăng nhập cũ của email => A9
A8: Hệ thống liên kết Google vào tài khoản (nếu chưa liên kết), giữ mật khẩu, gửi email báo đã liên kết => A9
A9: Hệ thống đăng nhập, gộp giỏ, về trang đang xem dở => KẾT THÚC
```

```tuan-tu
ma: TT-1.3
tieu-de: TT-1.3 Đăng nhập và đăng ký bằng Google
tep: QT-1-tai-khoan-va-truy-cap/so-do-tuan-tu/TT-1.3-dang-nhap-va-dang-ky-bang-google.drawio
---
kh = actor: Khách hàng
frmDangNhap = boundary: frmDangNhap
AuthController = control: AuthController
GoogleOAuthService = control: GoogleOAuthService
AuthService = control: AuthService
MailService = control: MailService
tblUserIdentities = entity: tblUserIdentities
tblUsers = entity: tblUsers
g = actor: Google
1. kh -> frmDangNhap: Bấm "Đăng nhập với Google"
2. frmDangNhap -> AuthController: Yêu cầu đăng nhập Google
3. AuthController -> GoogleOAuthService: authorizationUrl()
4. AuthController --> frmDangNhap: Chuyển sang Google
5. kh -> g: Chọn tài khoản, đồng ý
6. g -> AuthController: Trả mã xác thực (callback)
7. AuthController -> GoogleOAuthService: fetchProfile(code)
8. GoogleOAuthService -> g: Đổi mã lấy thông tin tài khoản
9. GoogleOAuthService --> AuthController: Hồ sơ Google (email, đã xác minh)
10. AuthController --> frmDangNhap: Báo huỷ / email chưa xác minh
11. AuthController -> AuthService: loginWithGoogle(hoSo)
12. AuthService -> tblUserIdentities: Tìm liên kết Google
13. AuthService -> tblUsers: Tìm tài khoản theo email
14. AuthService -> tblUserIdentities: Tạo liên kết vào tài khoản có sẵn (giữ mật khẩu)
15. AuthService -> MailService: Gửi email báo "Tài khoản vừa được liên kết với Google"
16. AuthService -> tblUsers: Tạo tài khoản khách hàng mới; xoá lần đăng nhập sai cũ của email
17. AuthService -> tblUserIdentities: Tạo liên kết cho tài khoản mới
18. AuthService --> AuthController: Tài khoản
19. AuthController -> AuthController: Tạo phiên, gộp giỏ hàng
20. AuthController --> frmDangNhap: Về trang đang xem dở
khung break 10-10: Khách huỷ / email Google chưa xác minh
khung alt 14-17: Chưa liên kết, email đã có tài khoản | else 16: Email chưa có tài khoản
ghi chú: Đã có liên kết thì bỏ qua khung alt. Tài khoản bị khoá: báo như TT-1.2. Email thuộc tài khoản nội bộ: báo "Tài khoản nội bộ hãy đăng nhập bằng mật khẩu.", không liên kết (D-66). Liên kết giữ nguyên mật khẩu, chỉ gửi email báo (D-45). Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

### UC-1.4 Quên mật khẩu

```use-case
ma: UC-1.4
tieu-de: UC-1.4 Quên mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/UC-1.4-quen-mat-khau.drawio
---
tác nhân trái: nctk = Người có tài khoản
tác nhân phải: g = Gmail
uc chính: m = Quên mật khẩu
uc: u5 = Kiểm tra captcha, giới hạn gửi mã
uc: u3 = Gửi mã 6 số qua email
uc: u1 = Kiểm tra mã và đặt mật khẩu mới
uc: u2 = Gửi lại mã (nhập lại captcha)
uc: u4 = Mở khoá đăng nhập bằng mật khẩu
nctk -- m
g -- u3
m include u5
m include u3
m include u1
u2 extend m
u4 extend u1
```

```dac-ta
ma: UC-1.4
---
Tên: Quên mật khẩu
Tác nhân: Người có tài khoản (Khách hàng, Nhân viên, Nhân viên kho, Người giao hàng, Chủ tiệm) (chính); Gmail (phụ)
Điều kiện đầu vào: Tác nhân chưa đăng nhập và có quyền dùng email của tài khoản
Luồng chính:
1. Tác nhân bấm "Quên mật khẩu", nhập email và captcha, bấm "Gửi mã"
2. Hệ thống kiểm tra captcha và giới hạn gửi mã
3. Hệ thống kiểm tra email có tài khoản đang hoạt động thì tạo mã 6 số, lưu bản mã hoá, gửi thư qua Gmail
4. Hệ thống mở trang nhập mã (/quen-mat-khau/xac-nhan), báo "Nếu email này đã đăng ký, mã đặt lại mật khẩu đã được gửi…"
5. Tác nhân nhập mã 6 số, bấm "Xác nhận mã"
6. Hệ thống kiểm tra mã đúng và còn hạn, mở trang đặt mật khẩu mới (/quen-mat-khau/mat-khau-moi)
7. Tác nhân nhập mật khẩu mới và nhập lại mật khẩu mới, bấm "Đổi mật khẩu"
8. Hệ thống kiểm tra mật khẩu mới hợp lệ và hai lần nhập khớp, băm và lưu mật khẩu mới, huỷ mã, coi email là đã xác minh
9. Hệ thống mở khoá đăng nhập bằng mật khẩu nếu tài khoản đang bị khoá do sai nhiều lần (D-33)
10. Hệ thống chuyển về trang đăng nhập, báo "Đã đổi mật khẩu. Bạn hãy đăng nhập bằng mật khẩu mới."
Luồng phụ:
- Tại bước 1, tác nhân đang đăng nhập: hệ thống không hiện form, báo "Bạn đang đăng nhập. Nếu quên mật khẩu, hãy đăng xuất rồi dùng Quên mật khẩu." (kèm email đang dùng), có nút "Đăng xuất" và "Về trang chủ"; bấm "Đăng xuất" thì đăng xuất (UC-1.7) và mở lại trang Quên mật khẩu, quay lại bước 1; bấm "Về trang chủ" thì kết thúc (D-49)
- Tại bước 2, captcha sai: hệ thống báo "Mã captcha không đúng.", đổi captcha mới, quay lại bước 1
- Tại bước 2, đã gửi 5 mã trong một giờ hoặc chưa đủ 60 giây từ lần gửi trước: hệ thống báo "Bạn đã yêu cầu mã quá nhiều lần. Vui lòng thử lại sau.", kết thúc
- Tại bước 3, email không có tài khoản: không gửi thư, màn hình vẫn báo như bước 4; luồng kết thúc (D-46)
- Tại bước 3, tài khoản bị chủ tiệm khoá: không gửi mã, gửi thư báo "Tài khoản của bạn đang bị khoá, vui lòng liên hệ cửa hàng"; màn hình vẫn báo như bước 4; luồng kết thúc (D-46)
- Tại bước 5, tác nhân bấm "Gửi lại mã": nhập lại captcha (email giữ nguyên), quay lại bước 2
- Tại bước 6, mã sai và còn lượt: hệ thống báo "Mã không đúng. Bạn còn n lần thử.", quay lại bước 5
- Tại bước 6, sai đủ 5 lần: hệ thống huỷ mã, báo "Bạn đã nhập sai 5 lần. Vui lòng bấm Gửi lại mã."; tác nhân bấm "Gửi lại mã", nhập lại captcha, quay lại bước 2
- Tại bước 6, mã hết hạn: hệ thống báo "Mã đã hết hạn. Vui lòng bấm Gửi lại mã."; tác nhân bấm "Gửi lại mã", nhập lại captcha, quay lại bước 2
- Tại bước 8, mật khẩu mới không đủ mạnh hoặc hai lần nhập không khớp: hệ thống báo "Mật khẩu cần 8–72 ký tự, có cả chữ và số." hoặc "Hai mật khẩu nhập không khớp.", ở lại trang đặt mật khẩu mới, mã không bị huỷ, quay lại bước 7
- Tại bước 8, mã đã hết hạn hoặc đã bị mã mới thay trong lúc nhập mật khẩu: hệ thống quay về trang nhập mã, báo "Mã đã hết hạn. Vui lòng bấm Gửi lại mã."; tác nhân bấm "Gửi lại mã", nhập lại captcha, quay lại bước 2
Quy tắc:
- Mã hạn 10 phút, dùng một lần, sai tối đa 5 lần; có mã mới thì mã cũ hết hiệu lực
- Nhập mã và đặt mật khẩu mới là hai trang riêng: chỉ mở được trang đặt mật khẩu mới sau khi nhập đúng mã; mã chỉ bị huỷ khi đã lưu mật khẩu mới, khi sai đủ số lần hoặc khi có mã mới thay
- Gửi lại cách nhau ít nhất 60 giây, tối đa 5 mã mỗi giờ; mỗi lần gửi (kể cả gửi lại) đều nhập captcha
- Mật khẩu mới 8–72 ký tự, có cả chữ và số
- Chỉ lưu bản mã hoá của mã; gửi thư qua Gmail (theo đề xuất Q-10)
- Không lộ email nào có tài khoản: mọi trường hợp ở bước 3 đều hiện cùng một câu báo
- Mọi người có tài khoản đều dùng được, kể cả nhân viên và người giao hàng (D-46)
Kết quả: Mật khẩu được đổi, khoá đăng nhập do sai nhiều lần (nếu có) được mở; tác nhân đăng nhập lại bằng mật khẩu mới
```

```hoat-dong
ma: HĐ-1.4
tieu-de: HĐ-1.4 Quên mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-hoat-dong/HD-1.4-quen-mat-khau.drawio
---
BẮT ĐẦU => A16
A16: Người dùng bấm "Quên mật khẩu" => R7
R7? Người dùng có đang đăng nhập không? => [Đang đăng nhập] A17 ; [Chưa đăng nhập] A1
A17: Hệ thống không hiện form, báo đang đăng nhập, mời đăng xuất => R8
R8? Người dùng chọn gì? => [Bấm "Về trang chủ"] KẾT THÚC ; [Bấm "Đăng xuất"] A18
A18: Hệ thống đăng xuất (UC-1.7), mở lại trang Quên mật khẩu => A1
A1: Người dùng nhập email, captcha, bấm "Gửi mã" => R1
R1? Captcha có đúng không? => [Captcha sai] A2 ; [Captcha đúng] R2
A2: Hệ thống báo "Mã captcha không đúng", đổi captcha mới => A1
R2? Còn được gửi mã không? => [Được gửi] R3 ; [Quá 5 mã / giờ hoặc chưa đủ 60 giây] A3
A3: Hệ thống báo "Bạn đã yêu cầu mã quá nhiều lần. Vui lòng thử lại sau." => KẾT THÚC
R3? Email thuộc tài khoản nào? => [Tài khoản đang hoạt động] A6 ; [Không có tài khoản] A4 ; [Tài khoản bị chủ tiệm khoá] A5
A4: Hệ thống không gửi thư, vẫn báo "Nếu email đã đăng ký, mã đã được gửi" => KẾT THÚC
A5: Hệ thống gửi thư báo tài khoản đang bị khoá (không gửi mã), vẫn báo "Nếu email đã đăng ký, mã đã được gửi" => KẾT THÚC
A6: Hệ thống tạo mã 6 số hạn 10 phút, gửi thư qua Gmail, báo "Nếu email đã đăng ký, mã đã được gửi" => A7
A7: Người dùng nhập mã 6 số ở trang nhập mã, bấm "Xác nhận mã" => R4
R4? Mã nhập vào thế nào? => [Mã đúng, còn hạn] A11 ; [Mã hết hạn] A10 ; [Mã sai] R5
R5? Còn lượt thử không? => [Sai đủ 5 lần] A9 ; [Còn lượt thử] A8
A8: Hệ thống báo "Mã không đúng. Bạn còn n lần thử." => A7
A9: Hệ thống huỷ mã, báo "Bạn đã nhập sai 5 lần. Vui lòng bấm Gửi lại mã." => A12
A10: Hệ thống báo "Mã đã hết hạn. Vui lòng bấm Gửi lại mã." => A12
A12: Người dùng bấm "Gửi lại mã", nhập lại captcha (email giữ nguyên) => R1
A11: Người dùng nhập mật khẩu mới và nhập lại ở trang đặt mật khẩu mới => R6
R6? Mật khẩu mới có hợp lệ và khớp không? => [Mật khẩu hợp lệ] A14 ; [Mật khẩu không khớp / yếu] A13 ; [Mã đã hết hạn lúc lưu] A10
A13: Hệ thống báo lỗi mật khẩu mới, ở lại trang đặt mật khẩu mới => A11
A14: Hệ thống lưu mật khẩu mới, huỷ mã, mở khoá đăng nhập nếu đang khoá (D-33) => A15
A15: Hệ thống chuyển về trang đăng nhập, báo "Đã đổi mật khẩu. Bạn hãy đăng nhập bằng mật khẩu mới." => KẾT THÚC
```

```tuan-tu
ma: TT-1.4
tieu-de: TT-1.4 Quên mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-tuan-tu/TT-1.4-quen-mat-khau.drawio
---
nctk = actor: Người có tài khoản
frmQuenMatKhau = boundary: frmQuenMatKhau
AuthController = control: AuthController
PasswordResetService = control: PasswordResetService
MailService = control: MailService
tblPasswordResets = entity: tblPasswordResets
tblUsers = entity: tblUsers
1. nctk -> frmQuenMatKhau: Nhập email, captcha, bấm Gửi mã
2. frmQuenMatKhau -> AuthController: Gửi yêu cầu mã
3. AuthController -> AuthController: Kiểm tra captcha
4. AuthController -> PasswordResetService: requestCode(email)
5. PasswordResetService -> tblPasswordResets: Đếm mã đã gửi trong 1 giờ, lần gửi gần nhất
6. PasswordResetService -> tblUsers: Tìm tài khoản theo email
7. PasswordResetService -> tblPasswordResets: Huỷ mã cũ, lưu bản mã hoá của mã 6 số mới
8. PasswordResetService -> MailService: Gửi thư chứa mã 6 số
9. PasswordResetService -> MailService: Gửi thư báo tài khoản đang bị khoá
10. AuthController --> frmQuenMatKhau: "Nếu email này đã đăng ký, mã đặt lại mật khẩu đã được gửi…"
11. nctk -> frmQuenMatKhau: Nhập mã 6 số ở trang nhập mã, bấm Xác nhận mã
12. frmQuenMatKhau -> AuthController: Gửi mã
13. AuthController -> PasswordResetService: verifyCode(email, ma)
14. PasswordResetService -> tblPasswordResets: Kiểm tra mã đúng, còn hạn; sai thì tăng số lần sai
15. PasswordResetService --> AuthController: Mã sai (còn n lần) / sai đủ 5 lần / hết hạn
16. AuthController --> frmQuenMatKhau: Báo lỗi mã, mời nhập lại hoặc bấm Gửi lại mã
17. AuthController --> frmQuenMatKhau: Mở trang đặt mật khẩu mới
18. nctk -> frmQuenMatKhau: Nhập mật khẩu mới, nhập lại, bấm Đổi mật khẩu
19. frmQuenMatKhau -> AuthController: Gửi mật khẩu mới
20. AuthController -> PasswordResetService: resetPassword(email, maDaXacNhan, matKhauMoi, nhapLai)
21. PasswordResetService --> AuthController: Mật khẩu yếu / hai lần nhập không khớp
22. AuthController --> frmQuenMatKhau: Báo "Mật khẩu cần 8–72 ký tự, có cả chữ và số." hoặc "Hai mật khẩu nhập không khớp."
23. PasswordResetService -> tblUsers: Băm, lưu mật khẩu mới, mở khoá đăng nhập bằng mật khẩu
24. PasswordResetService -> tblPasswordResets: Huỷ mã đã dùng
25. AuthController --> frmQuenMatKhau: Chuyển về trang đăng nhập, báo "Đã đổi mật khẩu…"
khung alt 7-9: Tài khoản đang hoạt động | else 9: Tài khoản bị chủ tiệm khoá
khung alt 15-25: Mã sai hoặc hết hạn | else 17: Mã đúng, còn hạn
khung alt 21-25: Mật khẩu mới yếu hoặc không khớp | else 23: Mật khẩu mới hợp lệ
ghi chú: Đang đăng nhập mà mở trang Quên mật khẩu: không hiện form, mời đăng xuất (D-49). Captcha sai: báo "Mã captcha không đúng." (dừng ở bước 3). Vượt giới hạn gửi (5 mã / giờ, cách nhau 60 giây): báo "Bạn đã yêu cầu mã quá nhiều lần…" (dừng ở bước 5). Email không có tài khoản: không gửi thư, vẫn báo như bước 10 và kết thúc (D-46). Nhập mã (/quen-mat-khau/xac-nhan) và đặt mật khẩu mới (/quen-mat-khau/mat-khau-moi) là hai trang riêng; mật khẩu mới yếu hoặc không khớp thì ở lại trang đặt mật khẩu mới, mã không bị huỷ. Mã hết hạn hoặc bị mã mới thay trong lúc nhập mật khẩu: quay về trang nhập mã, báo "Mã đã hết hạn. Vui lòng bấm Gửi lại mã.". Gửi lại mã: lặp lại từ bước 1 với email giữ nguyên. Lỗi ghi CSDL: xem TT-MAU.
```

### UC-1.5 Quản lý sổ địa chỉ

```use-case
ma: UC-1.5
tieu-de: UC-1.5 Quản lý sổ địa chỉ
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/UC-1.5-quan-ly-so-dia-chi.drawio
---
tác nhân trái: kh = Khách hàng
uc chính: m = Quản lý sổ địa chỉ
uc: u1 = Thêm địa chỉ
uc: u2 = Sửa địa chỉ
uc: u3 = Kiểm tra dữ liệu, khu vực còn giao
uc: u4 = Xoá địa chỉ
uc: u5 = Đặt làm mặc định
kh -- m
u1 extend m
u2 extend m
u4 extend m
u5 extend m
u1 include u3
u2 include u3
```

```dac-ta
ma: UC-1.5
---
Tên: Quản lý sổ địa chỉ
Tác nhân: Khách hàng
Điều kiện đầu vào: Khách đã đăng nhập
Luồng chính:
1. Tác nhân mở "Sổ địa chỉ" (/tai-khoan/dia-chi)
2. Hệ thống hiển thị danh sách địa chỉ và số đếm "n/10"
3. Tác nhân nhập người nhận, số điện thoại, chọn khu vực giao, nhập địa chỉ, có thể tích "mặc định", bấm Lưu
4. Hệ thống kiểm tra dữ liệu và khu vực đang được giao
5. Hệ thống lưu địa chỉ; địa chỉ đầu tiên tự thành mặc định
6. Tác nhân có thể Sửa, Xoá (có hỏi xác nhận) hoặc Đặt mặc định một địa chỉ
7. Trang thanh toán (UC-2.3) chọn sẵn địa chỉ mặc định
Luồng phụ:
- Tại bước 2, đã đủ 10 địa chỉ: ẩn form, báo xoá bớt
- Tại bước 4, dữ liệu sai hoặc khu vực không giao: hệ thống báo lỗi, giữ nội dung
- Tại bước 6, xoá địa chỉ mặc định: địa chỉ mới nhất còn lại thành mặc định
- Khu vực đã ngừng giao: ghi "Tiệm đã ngừng giao tới khu vực này", không chọn sẵn khi thanh toán
Quy tắc:
- Tối đa 10 địa chỉ; luôn có đúng một địa chỉ mặc định
- Tên người nhận 2–100 ký tự, số điện thoại 10 số bắt đầu bằng 0, địa chỉ 5–255 ký tự
- Khách chỉ thấy và sửa địa chỉ của mình
Kết quả: Sổ địa chỉ được cập nhật, dùng lại khi đặt hàng
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ thêm "Đặt làm mặc định", kiểm tra khu vực còn giao và giới hạn 10 địa chỉ như đặc tả trên.

### UC-1.6 Quản lý hồ sơ, đổi mật khẩu

```use-case
ma: UC-1.6
tieu-de: UC-1.6 Quản lý hồ sơ, đổi mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/UC-1.6-quan-ly-ho-so-doi-mat-khau.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân trái: nv = Nhân viên
tác nhân trái: nvk = Nhân viên kho
tác nhân trái: ngh = Người giao hàng
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Quản lý hồ sơ, đổi mật khẩu
uc: u1 = Sửa họ tên, số điện thoại
uc: u2 = Đổi mật khẩu
uc: u3 = Tạo mật khẩu (tài khoản Google)
uc: u4 = Xem hạng thành viên (chỉ khách hàng)
kh -- m
nv -- m
nvk -- m
ngh -- m
cta -- m
u1 extend m
u2 extend m
u3 extend m
u4 extend m
```

```dac-ta
ma: UC-1.6
---
Tên: Quản lý hồ sơ, đổi mật khẩu
Tác nhân: Khách hàng; Nhân viên, Nhân viên kho, Người giao hàng, Chủ tiệm (Admin) dùng chung trang
Điều kiện đầu vào: Tác nhân đã đăng nhập
Luồng chính:
1. Tác nhân mở "Tài khoản" (/tai-khoan)
2. Hệ thống hiển thị thẻ Hồ sơ và Đổi mật khẩu; riêng khách hàng có thêm thẻ Thành viên (hạng, điểm)
3. Tác nhân sửa họ tên, số điện thoại và bấm Lưu
4. Hệ thống kiểm tra dữ liệu, lưu và báo "Đã cập nhật hồ sơ."
5. Tác nhân mở thẻ Đổi mật khẩu, nhập mật khẩu hiện tại, mật khẩu mới, nhập lại
6. Hệ thống kiểm tra mật khẩu hiện tại đúng, mật khẩu mới hợp lệ và hai lần nhập khớp
7. Hệ thống băm, lưu mật khẩu mới và báo "Đã đổi mật khẩu."
Luồng phụ:
- Tại bước 4, dữ liệu sai: hệ thống báo lỗi, giữ nội dung đã nhập, quay lại bước 3
- Tại bước 5, tài khoản tạo bằng Google chưa có mật khẩu: hiện mục "Tạo mật khẩu", không hỏi mật khẩu hiện tại
- Tại bước 6, sai mật khẩu hiện tại: "Mật khẩu hiện tại không đúng.", quay lại bước 5
- Tại bước 6, mật khẩu mới yếu: "Mật khẩu cần 8–72 ký tự, có cả chữ và số.", quay lại bước 5
- Tại bước 6, hai mật khẩu mới khác nhau: "Hai mật khẩu mới nhập không khớp.", quay lại bước 5
Quy tắc:
- Email chỉ xem, không đổi được
- Họ tên 2–100 ký tự; số điện thoại bắt buộc, 10 số, bắt đầu bằng 0; riêng tài khoản tạo từ Google được để trống cho đến khi tự thêm, đã có thì không xoá trống được (D-47)
- Mật khẩu mới 8–72 ký tự, có chữ và số
- Thẻ Thành viên chỉ hiện cho khách hàng; nhân viên, nhân viên kho, người giao hàng, chủ tiệm không có hạng thành viên (D-47)
Kết quả: Hồ sơ hoặc mật khẩu được cập nhật
```

```hoat-dong
ma: HĐ-1.6
tieu-de: HĐ-1.6 Quản lý hồ sơ, đổi mật khẩu
tep: QT-1-tai-khoan-va-truy-cap/so-do-hoat-dong/HD-1.6-quan-ly-ho-so-doi-mat-khau.drawio
---
BẮT ĐẦU => A1
A1: Người dùng mở trang Tài khoản => R1
R1? Người dùng muốn làm gì? => [Xem hạng (khách hàng)] A9 ; [Đổi / tạo mật khẩu] R3 ; [Sửa hồ sơ] A2
A2: Người dùng sửa họ tên, số điện thoại, bấm Lưu => R2
R2? Dữ liệu hồ sơ có hợp lệ không? => [Hồ sơ hợp lệ] A4 ; [Hồ sơ sai dữ liệu] A3
A3: Hệ thống báo lỗi, giữ nội dung đã nhập => A2
A4: Hệ thống lưu, báo "Đã cập nhật hồ sơ." => KẾT THÚC
R3? Tài khoản đã có mật khẩu chưa? => [Đã có mật khẩu] A5 ; [Tài khoản Google chưa có] A6
A5: Người dùng nhập mật khẩu hiện tại, mật khẩu mới, nhập lại => R4
A6: Người dùng nhập mật khẩu mới, nhập lại (tạo mật khẩu) => R4
R4? Mật khẩu có hợp lệ không? => [Sai mật khẩu hiện tại / yếu / không khớp] A7 ; [Mật khẩu hợp lệ] A8
A7: Hệ thống báo lỗi cụ thể => R3
A8: Hệ thống băm, lưu mật khẩu mới, báo "Đã đổi mật khẩu." => KẾT THÚC
A9: Hệ thống hiện hạng thành viên, điểm => KẾT THÚC
```

### UC-1.7 Đăng xuất

```use-case
ma: UC-1.7
tieu-de: UC-1.7 Đăng xuất
tep: QT-1-tai-khoan-va-truy-cap/so-do-use-case/UC-1.7-dang-xuat.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân trái: nv = Nhân viên
tác nhân trái: nvk = Nhân viên kho
tác nhân trái: ngh = Người giao hàng
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Đăng xuất
uc: u1 = Kiểm tra yêu cầu từ trang của tiệm
uc: u2 = Xoá dữ liệu phiên, cấp phiên mới
kh -- m
nv -- m
nvk -- m
ngh -- m
cta -- m
m include u1
m include u2
```

```dac-ta
ma: UC-1.7
---
Tên: Đăng xuất
Tác nhân: Khách hàng, Nhân viên, Nhân viên kho, Người giao hàng, Chủ tiệm (Admin)
Điều kiện đầu vào: Tác nhân đang đăng nhập
Luồng chính:
1. Tác nhân bấm "Đăng xuất" ở menu trang khách, trang quản trị hoặc trang Giao hàng
2. Hệ thống kiểm tra yêu cầu gửi từ trang của tiệm
3. Hệ thống xoá toàn bộ dữ liệu phiên và cấp phiên mới
4. Hệ thống đưa tác nhân về trang chủ với tư cách khách vãng lai
Luồng phụ:
- Tại bước 2, trang mở quá lâu (phiên hết hạn): hệ thống báo "Phiên làm việc đã hết hạn, vui lòng tải lại trang."
- Tại bước 4, tác nhân bấm "Đăng xuất" ở câu báo của trang Đăng ký, Đăng nhập hoặc Quên mật khẩu: hệ thống mở lại trang đó thay vì trang chủ (D-49)
Quy tắc:
- Chỉ đăng xuất thiết bị hiện tại; trang ngoài không đăng xuất hộ được
- Giỏ hàng của thành viên vẫn giữ trong tài khoản; mã giảm giá đang áp thì mất
- Không hiện thông báo "đã đăng xuất"
Kết quả: Phiên đăng nhập kết thúc, tác nhân trở thành khách vãng lai
```

## QT-2 Bán hàng online

**Mục đích:** Quy trình chính của tiệm: từ lúc khách chọn món trên web đến khi đơn hoàn tất.  
**Tác nhân:** Khách hàng, Nhân viên, Người giao hàng · SePay / VietQR, VNPAY, Gmail

**Các bước của quy trình** (sơ đồ HĐQT-2 bên dưới):

1. Khách xem, tìm món (UC-2.1) hoặc hỏi trợ lý gợi ý (UC-2.10), chọn tuỳ chọn / size (UC-2.9), thêm vào giỏ (UC-2.2).
2. Khách thanh toán cả giỏ mặc định (UC-2.3), hoặc vào chế độ chọn một phần và tích các dòng muốn đặt (UC-2.4, D-77). Khách chưa đăng nhập thì đăng nhập (UC-1.2); chưa có tài khoản thì đăng ký, kích hoạt qua email (UC-1.1), đăng nhập (UC-1.2) rồi bấm Thanh toán lại (D-54).
3. Hệ thống kiểm tra giờ nhận đơn khi mở trang thanh toán. Khách chọn địa chỉ từ sổ (sổ trống thì thêm địa chỉ), đến lấy hoặc tại quán. Với giao tận nơi, hệ thống kiểm tra khu vực sau khi chọn địa chỉ. Khách có thể áp mã, xem phí và chọn cách trả tiền. Khi bấm Đặt hàng, hệ thống kiểm tra lại giờ, khu vực (nếu giao tận nơi) và tình trạng món trước khi tạo đơn (UC-2.3, D-73).
4. Trả tiền: COD (UC-2.6), chuyển khoản VietQR (UC-2.5) hoặc VNPAY (UC-2.7). Tiền về đủ → gửi mail biên nhận (UC-2.8). Quá hạn chưa trả → đơn tự huỷ.
5. Nhân viên xác nhận giao dịch khi cần (UC-2.15). Khi xử lý đơn (UC-2.14), đơn đã xác nhận sau khi khớp tiền đi thẳng sang chuẩn bị; đơn COD còn Chờ xác nhận thì nhân viên xác nhận trước. Chỉ đơn giao tận nơi mới phân công người giao (UC-2.17) và giao hàng (UC-2.18); không có người giao nào làm ca thì tiệm đặt tài xế ngoài (Grab, ShopeeFood, Be…) và nhân viên ghi kết quả giao thay (D-92); đến lấy hoặc tại quán thì hoàn tất tại quầy. Hoàn tất thì trừ kho và gửi thư mời đánh giá (UC-4.1); điểm chỉ cộng khi đánh giá từ 3 sao được duyệt (UC-4.9). Mỗi lần đổi trạng thái khách nhận email (UC-2.12). Đơn chuyển khoản chưa nhận được tiền: nhân viên gọi khách xác nhận rồi xử lý tiếp hoặc huỷ (D-44).
6. Giao thất bại → nhân viên xử lý đơn giao thất bại (UC-2.19): giao lại hoặc kết thúc đơn, đồng thời mở sự cố (UC-4.10) (D-44). Cuối ca người giao nộp tiền COD (UC-2.20); nộp lệch thì hệ thống mở sự cố (UC-4.10).
7. Khách theo dõi trạng thái trên trang đơn và qua email (UC-2.12, gồm cả nhận thông báo trạng thái đơn, D-37), xem lại đơn (UC-2.11), huỷ khi tiệm chưa nhận hoặc đặt lại đơn cũ (UC-2.13).
8. Đơn đã trả tiền mà bị huỷ → nhân viên hoàn tiền; in hoá đơn khi cần (UC-2.16).

**Điểm rẽ nhánh cần thể hiện:** Chưa đăng nhập / chưa có tài khoản. · Sổ địa chỉ trống. · Mã giảm giá không hợp lệ. · Món vừa hết khi bấm đặt. · Hai khách cùng đặt món chỉ còn 1 phần. · Tiền về thiếu / sai nội dung / quá hạn. · Đơn chuyển khoản chưa nhận tiền → gọi khách xác nhận. · Khách huỷ, tiệm từ chối đơn (bắt buộc lý do). · Giao thất bại → giao lại / kết thúc, mở sự cố. · Người giao nộp thiếu tiền COD.

### HĐQT-2 Sơ đồ hoạt động cấp quy trình

```hoat-dong
ma: HĐQT-2
tieu-de: HĐQT-2 Bán hàng online
tep: QT-2-ban-hang-online/HDQT-2-ban-hang-online.drawio
---
BẮT ĐẦU => A1
A1: Khách xem, tìm món hoặc hỏi trợ lý (UC-2.1, 2.10) => A2
A2: Khách chọn tuỳ chọn, thêm vào giỏ (UC-2.9, 2.2) => A3
A3: Khách bấm Thanh toán (UC-2.3); chọn một phần giỏ nếu muốn (UC-2.4) => R1
R1? Khách đã đăng nhập chưa? => [Đã đăng nhập] A6 ; [Chưa, đã có tài khoản] A4 ; [Chưa có tài khoản] A5
A4: Khách đăng nhập bằng mật khẩu (UC-1.2) => A6
A5: Khách đăng ký và kích hoạt qua email (UC-1.1), sau đó đăng nhập (UC-1.2) => A3
A6: Khách chọn cách nhận, áp mã nếu có, chọn cách trả tiền và bấm Đặt hàng (UC-2.3) => R2
R2? Giờ nhận đơn, khu vực giao và món đều hợp lệ? => [Món vừa hết] A7 ; [Ngoài giờ / khu vực ngừng giao] A20 ; [Hợp lệ] A8
A7: Hệ thống báo món vừa hết, quay lại giỏ => A3
A20: Hệ thống báo lý do, không tạo đơn (UC-2.3) => KẾT THÚC
A8: Hệ thống tạo đơn "Chờ xác nhận" => R3
R3? Khách chọn cách trả tiền nào? => [Trả trước VietQR / VNPAY] A9 ; [COD / trả tại quầy] A13
A9: Khách trả tiền qua VietQR / VNPAY (UC-2.5, 2.7) => R4
R4? Tiền đã về chưa? => [Đã thanh toán] A10 ; [Khách báo đã chuyển, chưa khớp] A11 ; [Quá hạn, khách chưa báo] A12
A10: Hệ thống gửi biên nhận thanh toán (UC-2.8) => A13
A11: Nhân viên gọi khách, đối chiếu giao dịch (UC-2.15) => R5
R5? Đã tìm thấy tiền chưa? => [Tìm thấy tiền] A10 ; [Không thấy tiền] A14
A12: Hệ thống tự huỷ đơn quá hạn thanh toán => KẾT THÚC
A14: Nhân viên huỷ đơn kèm lý do => KẾT THÚC
A13: Nhân viên xác nhận nếu đơn còn chờ, rồi chuẩn bị (UC-2.14) => R6
R6? Khách nhận hàng theo cách nào? => [Giao tận nơi] A15 ; [Đến lấy / tại quán] A19
A15: Nhân viên phân công người giao (UC-2.17) => A16
A16: Người giao lấy hàng, giao tới khách (UC-2.18) => R7
R7? Giao có thành công không? => [Giao thành công] A19 ; [Giao thất bại] A17
A17: Nhân viên xử lý đơn giao thất bại, mở sự cố (UC-2.19, 4.10) => R8
R8? Khách còn nhận đơn không? => [Giao lại] A15 ; [Kết thúc đơn] A18
A18: Hệ thống huỷ đơn; sự cố xử lý tiếp ở QT-4 (UC-4.10) => KẾT THÚC
A19: Hệ thống hoàn tất đơn: trừ kho, mời khách đánh giá => KẾT THÚC
```

### SĐUC-QT2 Sơ đồ use case tổng

```use-case
ma: SĐUC-QT2
tieu-de: SĐUC-QT2 Bán hàng online
tep: QT-2-ban-hang-online/so-do-use-case/SDUC-QT2-tong-ban-hang-online.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân trái: nv = Nhân viên
tác nhân trái: ngh = Người giao hàng
tác nhân phải: nhs = Ngân hàng / SePay
tác nhân phải: cv = Cổng VNPAY
tác nhân phải: g = Gmail
uc: u22 = Tự huỷ đơn quá hạn thanh toán
uc: u16 = UC-2.18 Nhận và giao đơn
uc: u15 = UC-2.20 Bàn giao tiền COD
uc: u7 = UC-2.12 Theo dõi trạng thái đơn
uc: u17 = UC-2.6 Thanh toán COD
uc: u4 = UC-2.10 Hỏi trợ lý gợi ý món
uc: u3 = UC-2.1 Xem và tìm món
uc: u12 = UC-2.15 Nhân viên xác nhận giao dịch
uc: u5 = UC-2.2 Quản lý giỏ hàng
uc: u11 = UC-2.17 Phân công người giao
uc: u20 = UC-2.7 Thanh toán qua cổng VNPAY
uc: u6 = UC-2.11 Xem đơn hàng đã mua
uc: u10 = UC-2.14 Xử lý đơn hàng
uc: u21 = UC-2.8 Nhận mail xác nhận đã thanh toán
uc: u8 = UC-2.13 Huỷ đơn, đặt lại đơn cũ
uc: u13 = UC-2.16 Hoàn tiền, in hoá đơn
uc: u2 = UC-2.4 Đặt một phần giỏ hàng
uc: u18 = UC-2.9 Chọn tuỳ chọn / giá trên món
uc: u1 = UC-2.3 Đặt hàng
uc: u14 = UC-2.19 Xử lý đơn giao thất bại
uc: u19 = UC-2.5 Thanh toán chuyển khoản VietQR
kh -- u6
ngh -- u16
nv -- u15
kvl -- u3
kh -- u2
kvl -- u5
nv -- u10
u20 extend u1
nv -- u14
u22 extend u10
ngh -- u15
nv -- u12
kh -- u7
u17 extend u1
u2 extend u1
nv -- u13
u11 extend u10
nhs -- u19
g -- u21
g -- u7
kh -- u1
nv -- u11
kvl -- u4
cv -- u20
kh -- u8
u5 include u18
u19 extend u1
kh -- u21
kh kế thừa kvl
cta kế thừa nv
```

### UC-2.1 Xem và tìm món

```use-case
ma: UC-2.1
tieu-de: UC-2.1 Xem và tìm món
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.1-xem-va-tim-mon.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
uc chính: m = Xem và tìm món
uc: u1 = Lọc theo danh mục
uc: u2 = Tìm theo từ khoá
uc: u3 = Sắp xếp, phân trang
uc: u4 = Xem chi tiết món
uc: u5 = Thêm nhanh vào giỏ
kvl -- m
kh -- m
u1 extend m
u2 extend m
m include u3
u4 extend m
u5 extend u4
kh kế thừa kvl
```

```dac-ta
ma: UC-2.1
---
Tên: Xem và tìm món
Tác nhân: Khách vãng lai, Khách hàng
Điều kiện đầu vào: Không cần đăng nhập
Luồng chính:
1. Tác nhân mở trang thực đơn (/san-pham)
2. Hệ thống hiển thị thực đơn chia theo danh mục, mỗi nhóm xếp món bán chạy trước
3. Tác nhân bấm một danh mục hoặc gõ từ khoá vào ô tìm kiếm
4. Hệ thống hiển thị danh sách món phù hợp, 12 món mỗi trang, cho đổi cách sắp xếp
5. Tác nhân bấm vào một món
6. Hệ thống mở trang chi tiết món gồm:
   a. Ảnh, mô tả, giá, giá cũ
   b. Các nhóm tuỳ chọn (UC-2.9), ô ghi chú, ô số lượng
   c. Đánh giá và 8 món cùng danh mục
Luồng phụ:
- Tại bước 4, không có món khớp: hệ thống hiển thị danh sách rỗng
- Tại bước 4, món tạm hết: vẫn hiện, gắn nhãn "Tạm hết", không có nút thêm giỏ
- Tại bước 6, đường dẫn sai hoặc món đã ẩn: hệ thống báo "Không tìm thấy trang"
- Tác nhân bấm "Thêm nhanh" trên thẻ món: mở bảng chọn nhanh tại chỗ; món vừa bị gỡ thì báo "Món này không còn trên thực đơn."
Quy tắc:
- 5 kiểu sắp xếp: mới nhất, bán chạy, giá tăng, giá giảm, tên
- Từ khoá tối đa 100 ký tự, tối đa 6 từ, tìm trong tên và mô tả; món có tên chứa nguyên cụm từ xếp đầu
- Món ẩn hoặc thuộc danh mục đã tắt không bao giờ hiện
Kết quả: Tác nhân thấy được món cần tìm và trang chi tiết để chọn mua
```

### UC-2.2 Quản lý giỏ hàng

```use-case
ma: UC-2.2
tieu-de: UC-2.2 Quản lý giỏ hàng
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.2-quan-ly-gio-hang.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
uc chính: m = Quản lý giỏ hàng
uc: u1 = Thêm món vào giỏ
uc: u2 = Sửa số lượng, xoá món
uc: u3 = Tính lại tạm tính theo giá hiện tại
uc: u4 = Gộp giỏ khi đăng nhập
uc: u5 = Chọn tuỳ chọn trên món (UC-2.9)
kvl -- m
kh -- m
m include u1
m include u2
m include u3
u4 extend m
u1 include u5
kh kế thừa kvl
```

```dac-ta
ma: UC-2.2
---
Tên: Quản lý giỏ hàng
Tác nhân: Khách vãng lai, Khách hàng
Điều kiện đầu vào: Không cần đăng nhập; món đang bán
Luồng chính:
1. Tác nhân chọn tuỳ chọn, số lượng, ghi chú rồi bấm "Thêm vào giỏ"
2. Hệ thống kiểm tra món còn bán, tuỳ chọn hợp lệ, số lượng hợp lệ
3. Hệ thống cộng dồn nếu đã có dòng cùng món, cùng tuỳ chọn; nếu không thì thêm dòng mới
4. Hệ thống báo "Đã thêm … vào giỏ hàng."
5. Tác nhân mở /gio-hang hoặc giỏ trượt để thêm số lượng, sửa số lượng, xoá một món hoặc xoá hết
6. Hệ thống tính lại đơn giá và tạm tính theo giá hiện tại
7. Khi khách vãng lai đăng nhập, hệ thống gộp giỏ vào giỏ của tài khoản
Luồng phụ:
- Tại bước 2, món có giới hạn số phần và đã hết phần (D-14): hệ thống báo "Món này đã hết phần nên hiện không đặt được.", không thêm vào giỏ
- Tại bước 3, giỏ đã đủ 50 dòng: hệ thống báo xoá bớt
- Tại bước 3, vượt 50 phần: hệ thống báo "Mỗi món chỉ đặt tối đa 50 phần"
- Tại bước 6, món đổi sang tạm hết: dòng vẫn hiện, ghi "Món này đang tạm hết hàng.", chỉ được xoá
- Tại bước 6, món bị ẩn: dòng tự biến mất
- Tại bước 6, món đã hết hoặc tuỳ chọn không còn phục vụ (tiệm vừa tắt): dòng ghi "không đặt được"; khách xoá dòng rồi thêm lại với tuỳ chọn khác
Quy tắc:
- Giỏ lưu trong CSDL; khách vãng lai giữ giỏ bằng cookie mã ngẫu nhiên, CSDL chỉ lưu bản băm của mã (D-02)
- Giỏ khách vãng lai giữ 30 ngày kể từ lần đổi giỏ gần nhất (mỗi lần đổi giỏ thì gia hạn; tham số `cart_guest_days`), quá hạn thì bị xoá; giỏ không lưu giá
- Tối đa 50 dòng (tham số `cart_max_lines`), mỗi dòng tối đa 50 phần (tham số `cart_max_quantity_per_line`), ghi chú tối đa 255 ký tự
- Tuỳ chọn sai nếu không thuộc món, chọn ít hơn mức tối thiểu hoặc nhiều hơn mức tối đa của nhóm, thiếu mục bắt buộc, hoặc tuỳ chọn đã tắt (D-73)
- Tạm tính chỉ cộng dòng còn đặt được; nút "Thanh toán" chỉ bật khi có ít nhất 1 dòng đặt được
- Chọn món trong giỏ để thanh toán: xem UC-2.4 – Đặt một phần giỏ hàng.
Kết quả: Giỏ hàng được lưu trên máy chủ, mở lại trên thiết bị khác vẫn còn (khi đã đăng nhập)
```

```hoat-dong
ma: HĐ-2.2
tieu-de: HĐ-2.2 Quản lý giỏ hàng
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.2-quan-ly-gio-hang.drawio
---
BẮT ĐẦU => A1
A1: Khách chọn tuỳ chọn, số lượng, bấm "Thêm vào giỏ" => R1
R1? Món còn bán và tuỳ chọn hợp lệ không? => [Món hết / tuỳ chọn sai] A2 ; [Hợp lệ] R2
A2: Hệ thống báo lỗi, không thêm vào giỏ => KẾT THÚC
R2? Giỏ còn trong giới hạn không? => [Quá 50 dòng / quá 50 phần] A3 ; [Trong giới hạn] A4
A3: Hệ thống báo giỏ đủ 50 dòng / quá 50 phần => KẾT THÚC
A4: Hệ thống cộng dồn hoặc thêm dòng mới => A5
A5: Khách mở giỏ, thêm, sửa số lượng hoặc xoá món => A6
A6: Hệ thống tính lại tạm tính theo giá hiện tại => R3
R3? Có dòng nào không đặt được? => [Có món tạm hết / tuỳ chọn đã tắt] A7 ; [Mọi dòng đặt được] R4
A7: Hệ thống ghi "không đặt được", chỉ cho xoá dòng => R4
R4? Khách vãng lai vừa đăng nhập không? => [Vừa đăng nhập] A8 ; [Không đăng nhập] A9
A8: Hệ thống gộp giỏ cookie vào giỏ tài khoản => A9
A9: Khách bấm "Thanh toán" (UC-2.3) => KẾT THÚC
```

### UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao)

```use-case
ma: UC-2.3
tieu-de: UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao)
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.3-dat-hang.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân phải: g = Gmail
uc chính: m = Đặt hàng
uc: u1 = Chọn giao tận nơi / đến lấy / tại quán
uc: u2 = Áp mã giảm giá
uc: u3 = Tính tiền và phí giao
uc: u4 = Kiểm tra món còn bán, giữ suất
uc: u5 = Gửi thư xác nhận đơn
uc: u6 = Thêm địa chỉ vào sổ (sổ trống)
uc: u7 = Đăng ký (UC-1.1) / Đăng nhập (UC-1.2)
kh -- m
g -- u5
m include u1
u2 extend m
m include u3
m include u4
m include u5
u6 extend u1
u7 extend m
```

```dac-ta
ma: UC-2.3
---
Tên: Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao)
Tác nhân: Khách hàng (chính); Gmail (phụ)
Điều kiện đầu vào: Giỏ có ít nhất một món đặt được
Luồng chính:
1. Tác nhân bấm "Thanh toán" trong giỏ
2. Hệ thống kiểm tra tác nhân đã đăng nhập (D-19), mở /thanh-toan và kiểm tra giờ nhận đơn (D-73)
3. Hệ thống kiểm tra sổ địa chỉ: có địa chỉ thì chọn sẵn "Giao tận nơi" và địa chỉ mặc định
4. Tác nhân chọn địa chỉ trong sổ, "địa chỉ khác", "Đến lấy tại tiệm" hoặc "Tại quán (lấy tại quầy)"; vào từ mã QR ở quầy / bàn (đường dẫn /san-pham?nhan=tai-quan, mã QR in riêng cho bàn thì kèm &ban=<số bàn>) thì hệ thống chọn sẵn "Tại quán" và điền sẵn số bàn
5. Nếu giao tận nơi, hệ thống kiểm tra khu vực của địa chỉ đã chọn (D-73); hệ thống tính lại bảng tiền: khuyến mãi tự động, ưu đãi hạng, phí giao theo khu vực
6. Tác nhân nhập mã giảm giá (tuỳ chọn) và bấm "Áp dụng"
7. Hệ thống kiểm tra mã; hợp lệ thì trừ tiền vào bảng tiền
8. Tác nhân chọn phương thức thanh toán, bấm "Đặt hàng"
9. Hệ thống kiểm tra lại giờ nhận đơn; nếu giao tận nơi thì kiểm tra lại cả khu vực giao (D-73). Nếu hợp lệ, hệ thống tạo đơn trong một giao dịch:
   a. Từng món còn bán, trừ số phần còn bán (`products.portion_left`) nếu món có giới hạn (D-14)
   b. Tính lại toàn bộ tiền, giữ lượt mã giảm giá
   c. Tạo đơn "Chờ xác nhận", lưu giá từng món tại lúc đặt, chỉ xoá các dòng đã đặt (UC-2.4)
10. Hệ thống báo mã đơn, mở trang đơn và gửi thư xác nhận
11. Hệ thống chuyển sang bước trả tiền theo phương thức đã chọn (UC-2.5, 2.6, 2.7)
Luồng phụ:
- Tại bước 2, chưa đăng nhập, đã có tài khoản: hệ thống đưa sang đăng nhập (UC-1.2) rồi quay lại /thanh-toan
- Tại bước 2, chưa có tài khoản: tác nhân đăng ký, bấm liên kết kích hoạt trong thư, đăng nhập (UC-1.1, UC-1.2; D-48, D-49); giỏ được gộp vào tài khoản; tác nhân mở giỏ, quay lại bước 1 (D-54)
- Tại bước 3, sổ địa chỉ trống: hệ thống mở form thêm địa chỉ ngay tại trang, lưu vào sổ (UC-1.5) rồi chọn địa chỉ đó
- Tại bước 7, mã không hợp lệ / không đủ điều kiện: hệ thống báo lý do, giữ nguyên bảng tiền; khách sửa mã hoặc bỏ mã, quay lại bước 6
- Tại bước 9, trong giỏ có món đã không còn đặt được từ trước khi bấm (tạm hết, bị ẩn, tuỳ chọn đã tắt): hệ thống báo "Món … trong giỏ hiện không đặt được. Vui lòng xoá món này khỏi giỏ hàng rồi đặt lại."; tác nhân sửa giỏ (UC-2.2), quay lại bước 1
- Tại bước 9, hai người cùng đặt món chỉ còn 1 phần: người sau nhận "Món … vừa hết hàng. Bạn sửa giỏ hàng rồi đặt lại nhé." (TT-2.3b); tác nhân sửa giỏ, quay lại bước 1
- Tại bước 9, đặt nhiều hơn số phần còn bán của món: hệ thống báo "Món … chỉ còn N phần. Bạn giảm số lượng trong giỏ rồi đặt lại nhé."; tác nhân sửa giỏ, quay lại bước 1
- Tại bước 9, mã vừa hết lượt: hệ thống báo "Hãy gỡ mã rồi đặt lại"
- Tại bước 2, ngoài giờ nhận đơn: báo ngay khi mở trang thanh toán, khoá nút "Đặt hàng" (D-73)
- Sau khi chọn địa chỉ ở bước 4, nếu giao tận nơi và khu vực ngừng giao: báo lý do, khoá nút "Đặt hàng"; khách có thể chọn lại địa chỉ, đến lấy hoặc tại quán (D-73)
- Tại bước 9, nếu vừa hết giờ hoặc khu vực vừa ngừng giao: báo lý do và không tạo đơn (D-73)
- Chủ tiệm đang tắt kênh bán web (UC-7.4): giỏ hàng khoá nút "Thanh toán", trang thanh toán khoá nút "Đặt hàng" và báo "Tiệm đang tạm ngừng nhận đơn trên website. Bạn vui lòng gọi … để đặt món hoặc quay lại sau nhé."; vừa tắt lúc khách bấm đặt (bước 9) thì báo câu này và không tạo đơn
- Tại bước 8, khách đã bị ghi bom hàng tới ngưỡng: không chọn được COD / "Trả tại quầy", phải trả trước (UC-2.6, D-25)
Quy tắc:
- Thứ tự tính: khuyến mãi tự động → ưu đãi hạng → mã giảm giá → phí giao theo khu vực; tổng không âm
- Một mã mỗi đơn; mã đơn dạng TAV + 8 ký tự; ghi chú đơn tối đa 500 ký tự; sổ địa chỉ tối đa 10
- Giờ nhận đơn mặc định 10:30–04:00; khu vực giao, phí giao là tham số cấu hình, mặc định 15.000đ mỗi khu vực (D-27)
- Đơn "Tại quán" (`orders.fulfillment = dine_in`) không phí giao, số bàn tuỳ chọn (`orders.table_number`, tối đa 20 ký tự), không bắt buộc số điện thoại, COD hiện là "Trả tại quầy"; là đơn website nên được đánh giá và nhận thưởng như đơn khác (D-11)
- Số phần còn bán chỉ trừ khi đặt trên website; bán tại quầy (UC-3.1) và đơn sàn không trừ số phần còn bán
Kết quả: Đơn được tạo ở trạng thái Chờ xác nhận với giá, phí, ưu đãi chốt tại lúc đặt; khách nhận thư xác nhận
```

```hoat-dong
ma: HĐ-2.3
tieu-de: HĐ-2.3 Đặt hàng
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.3-dat-hang.drawio
---
BẮT ĐẦU => A1
A1: Khách bấm "Thanh toán" => R1
R1? Khách đã đăng nhập chưa? => [Đã đăng nhập] R8 ; [Chưa, đã có tài khoản] A2 ; [Chưa có tài khoản] A3
A2: Hệ thống đưa sang đăng nhập rồi quay lại (UC-1.2) => R8
A3: Khách đăng ký, kích hoạt email (UC-1.1), đăng nhập (UC-1.2); gộp giỏ => A1
R8? Còn trong giờ nhận đơn khi mở trang thanh toán không? => [Trong giờ] R2 ; [Ngoài giờ] A16
A16: Hệ thống báo ngoài giờ và khoá nút "Đặt hàng" => KẾT THÚC
R2? Sổ địa chỉ đã có địa chỉ chưa? => [Sổ có địa chỉ] A5 ; [Sổ trống] A4
A4: Hệ thống mở form thêm địa chỉ, lưu vào sổ (UC-1.5) => A5
A5: Hệ thống chọn sẵn địa chỉ mặc định, tính bảng tiền => A6
A6: Khách chọn địa chỉ / đến lấy / tại quán => R9
R9? Địa chỉ có còn được giao không? => [Khu vực ngừng giao] A17 ; [Địa chỉ giao được / không giao tận nơi] R3
A17: Hệ thống báo khu vực ngừng giao, khoá nút đặt; khách đổi địa chỉ hoặc cách nhận => A6
R3? Khách có dùng mã giảm giá không? => [Nhập mã, bấm Áp dụng] R4 ; [Không dùng mã] A9
R4? Mã có hợp lệ không? => [Mã không hợp lệ] A7 ; [Mã hợp lệ] A8
A7: Hệ thống báo lý do mã không dùng được => R3
A8: Hệ thống trừ tiền mã vào bảng tiền => A9
A9: Khách chọn cách trả tiền, bấm "Đặt hàng" => R5
R5? Khi bấm đặt, giờ nhận đơn và khu vực giao còn hợp lệ không? => [Ngoài giờ / khu vực ngừng giao] A10 ; [Trong giờ, giao được hoặc không giao tận nơi] R6
A10: Hệ thống báo lý do, không tạo đơn => KẾT THÚC
R6? Món trong đơn còn đủ không? => [Món không đặt được / vừa hết / không đủ phần] A11 ; [Còn đủ] A12
A11: Hệ thống báo "Món … hiện không đặt được", "Món … vừa hết hàng" hoặc "Món … chỉ còn N phần"; khách sửa giỏ (UC-2.2) => A1
A12: Hệ thống tạo đơn "Chờ xác nhận", xoá các dòng đã đặt => A13
A13: Hệ thống gửi thư xác nhận, mở trang đơn => R7
R7? Khách chọn cách trả tiền nào? => [Trả trước] A14 ; [COD / trả tại quầy] A15
A14: Chuyển sang trả tiền VietQR / VNPAY (UC-2.5, 2.7) => KẾT THÚC
A15: Đơn chờ nhân viên xử lý (UC-2.14) => KẾT THÚC
```

```tuan-tu
ma: TT-2.3
tieu-de: TT-2.3 Đặt hàng
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.3-dat-hang.drawio
---
kh = actor: Khách hàng
frmThanhToan = boundary: frmThanhToan
CheckoutController = control: CheckoutController
CheckoutService = control: CheckoutService
PricingService = control: PricingService
tblProducts = entity: tblProducts
tblCoupons = entity: tblCoupons
tblOrders = entity: tblOrders
tblOrderItems = entity: tblOrderItems
tblCartItems = entity: tblCartItems
1. kh -> frmThanhToan: Chọn địa chỉ, mã, cách trả tiền; bấm Đặt hàng
2. frmThanhToan -> CheckoutController: POST /thanh-toan
3. CheckoutController -> CheckoutService: placeOrder(khách, dữ liệu form)
4. CheckoutService -> CheckoutService: Kiểm tra lại giờ nhận đơn; đơn giao tận nơi kiểm tra thêm khu vực
5. CheckoutService --> CheckoutController: Báo ngoài giờ / khu vực ngừng giao; không tạo đơn
6. CheckoutService -> tblCartItems: Lấy các dòng giỏ đã chọn
7. CheckoutService -> tblProducts: Kiểm tra món còn bán, trừ số phần còn bán có điều kiện
8. tblProducts --> CheckoutService: Món không còn đặt được / vừa hết / không đủ phần
9. CheckoutService --> CheckoutController: Lỗi "Món … trong giỏ hiện không đặt được" / "Món … vừa hết hàng" / "Món … chỉ còn N phần"
10. CheckoutService -> PricingService: Tính khuyến mãi, ưu đãi hạng, mã, phí giao
11. PricingService -> tblCoupons: Kiểm tra và giữ lượt mã
12. tblCoupons --> PricingService: Mã hết lượt
13. PricingService --> CheckoutService: Lỗi "Hãy gỡ mã rồi đặt lại"
14. CheckoutService -> tblOrders: Tạo đơn "Chờ xác nhận"
15. CheckoutService -> tblOrderItems: Lưu từng món kèm giá lúc đặt
16. CheckoutService -> tblCartItems: Xoá các dòng đã đặt
17. CheckoutService -> CheckoutService: Gửi thư xác nhận (sau khi lưu xong)
18. CheckoutService --> CheckoutController: Đơn mới
19. CheckoutController --> frmThanhToan: Chuyển tới trang đơn / bước trả tiền
20. frmThanhToan --> kh: Hiện mã đơn
khung break 5-5: Ngoài giờ / khu vực ngừng giao
khung break 8-9: Món không còn đặt được / vừa hết / không đủ phần
khung break 12-13: Mã hết lượt
ghi chú: Bước 8–9: món đã không đặt được từ trước khi bấm (tạm hết, bị ẩn, tuỳ chọn đã tắt) báo "Món … trong giỏ hiện không đặt được"; tranh phần cuối báo "Món … vừa hết hàng" (TT-2.3b); đặt nhiều hơn số phần còn bán báo "Món … chỉ còn N phần". Chủ tiệm tắt kênh bán web thì bước 4–5 báo "Tiệm đang tạm ngừng nhận đơn trên website…" và không tạo đơn. Lỗi ghi CSDL / rollback chung: xem _chung/TT-MAU.
```

```tuan-tu
ma: TT-2.3b
tieu-de: TT-2.3b Hai khách cùng đặt món chỉ còn 1 phần (D-14)
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.3b-2-nguoi-cung-dat-mon-cuoi.drawio
---
ka = actor: Khách A
kb = actor: Khách B
CheckoutService = control: CheckoutService
tblProducts = entity: tblProducts
tblOrders = entity: tblOrders
1. ka -> CheckoutService: Bấm Đặt hàng (món X, 1 phần)
2. kb -> CheckoutService: Bấm Đặt hàng cùng lúc (món X, 1 phần)
3. CheckoutService -> tblProducts: A: UPDATE portion_left = portion_left − 1 WHERE portion_left ≥ 1
4. tblProducts --> CheckoutService: 1 dòng bị đổi (còn 0)
5. CheckoutService -> tblOrders: A: Tạo đơn, COMMIT
6. CheckoutService --> ka: Đặt thành công, hiện mã đơn
7. CheckoutService -> tblProducts: B: UPDATE portion_left = portion_left − 1 WHERE portion_left ≥ 1
8. tblProducts --> CheckoutService: 0 dòng bị đổi
9. CheckoutService -> CheckoutService: B: Huỷ giao dịch, trả lượt mã
10. CheckoutService --> kb: "Món X vừa hết hàng"
11. CheckoutService -> tblProducts: Đơn A bị huỷ / quá hạn: trả lại suất (+1)
khung alt 3-10: Lệnh của A tới trước | else 7: Lệnh của B tới sau
khung opt 11-11: Đơn A huỷ hoặc quá hạn
ghi chú: portion_left để trống = không giới hạn (bỏ qua kiểm tra). Đặt nhiều hơn số phần còn lại (còn N ≥ 1 phần): báo "Món X chỉ còn N phần". Flash sale dùng chung cơ chế. Lỗi ghi CSDL / rollback chung: xem _chung/TT-MAU.
```

### UC-2.4 Đặt một phần giỏ hàng

```use-case
ma: UC-2.4
tieu-de: UC-2.4 Đặt một phần giỏ hàng
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.4-dat-mot-phan-gio-hang.drawio
---
tác nhân trái: kh = Khách hàng
uc chính: m = Đặt một phần giỏ hàng
uc: u1 = Tích chọn dòng trong giỏ
uc: u2 = Tính tiền các dòng đã chọn
uc: u3 = Đặt hàng (UC-2.3)
uc: u4 = Xoá đúng các dòng đã đặt
kh -- m
m include u1
m include u2
m include u3
u3 include u4
```

```dac-ta
ma: UC-2.4
---
Tên: Đặt một phần giỏ hàng
Tác nhân: Khách hàng (tích chọn được cả khi chưa đăng nhập)
Điều kiện đầu vào: Giỏ có ít nhất 2 dòng; khách vào chế độ chọn một phần; đặt hàng phải đăng nhập
Luồng chính:
1. Tác nhân tích ô chọn ở các dòng muốn đặt trên /gio-hang
2. Tác nhân bấm "Thanh toán"
3. Hệ thống ghi nhớ các dòng đã chọn và mở /thanh-toan
4. Hệ thống chỉ tính tiền các dòng đã chọn, ghi rõ "đang đặt một phần giỏ"
5. Tác nhân đặt hàng như UC-2.3
6. Hệ thống tạo đơn chỉ gồm dòng đã chọn và xoá đúng các dòng đó khỏi giỏ
Luồng phụ:
- Tại bước 2, chế độ chọn mà không có dòng nào: hệ thống báo "Vui lòng chọn ít nhất một món để thanh toán."
- Tại bước 2, khách tích tất cả các dòng: chuyển sang đặt cả giỏ (UC-2.3), không hiện thông báo đặt một phần.
- Tại bước 4, dòng đã chọn bị hết món: hệ thống báo "Món … hiện không đặt được. Vui lòng bỏ chọn món này."
- Tại bước 4, các dòng đã chọn bị xoá ở tab khác: hệ thống báo các món đã chọn không còn trong giỏ và đưa khách về giỏ để chọn lại. Không tự chuyển sang đặt cả giỏ; chỉ chuyển nếu khách chủ động chọn "Thanh toán cả giỏ" (D-81).
- Tại bước 6, đặt lỗi: xử lý như UC-2.3, giỏ giữ nguyên
Quy tắc:
- Thanh toán cả giỏ là chế độ mặc định, không cần tích chọn (UC-2.3). Trong chế độ chọn một phần, chưa tích dòng nào thì báo lỗi; tích hết thì đặt cả giỏ (D-77).
- Tạo đơn và xoá dòng đã đặt diễn ra cùng lúc trong một giao dịch
- Danh sách dòng chọn chỉ nhớ trong phiên làm việc
Kết quả: Đơn gồm các món đã chọn được tạo; món chưa chọn vẫn ở lại giỏ
```

### UC-2.5 Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán)

```use-case
ma: UC-2.5
tieu-de: UC-2.5 Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán)
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.5-thanh-toan-chuyen-khoan-vietqr.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân phải: nhs = Ngân hàng / SePay
uc chính: m = Thanh toán chuyển khoản VietQR
uc: u1 = Báo "Tôi đã chuyển khoản"
uc: u2 = Hiện mã QR có số tiền, nội dung
uc: u3 = Tự huỷ đơn quá hạn
uc: u4 = Gửi biên nhận (UC-2.8)
uc: u5 = Nhận báo tiền về, đối chiếu đơn
kh -- m
kh -- u1
nhs -- u5
m include u2
m include u5
u3 extend m
u1 extend m
u5 include u4
```

```dac-ta
ma: UC-2.5
---
Tên: Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán)
Tác nhân: Khách hàng (chính); Ngân hàng / SePay (phụ)
Điều kiện đầu vào: Khách đã đặt đơn chọn "Chuyển khoản ngân hàng (VietQR)"; tổng tiền lớn hơn 0
Luồng chính:
1. Tác nhân chọn "Chuyển khoản ngân hàng (VietQR)" và đặt hàng (UC-2.3)
2. Hệ thống mở trang đơn: mã QR có sẵn số tiền, nội dung là mã đơn, nút "Chép", đồng hồ đếm ngược
3. Tác nhân quét mã bằng app ngân hàng và chuyển tiền
4. SePay gửi báo giao dịch về website
5. Hệ thống kiểm tra khoá bí mật, tìm đơn theo nội dung, so số tiền, kiểm tra giao dịch chưa xử lý
6. Hệ thống đánh dấu đơn "Đã thanh toán", chuyển đơn sang "Đã xác nhận" và gửi biên nhận (UC-2.8)
7. Trang đơn (hỏi lại mỗi 3 giây) ẩn QR, hiện "Đã nhận thanh toán"
Luồng phụ:
- Tại bước 5, tiền về thiếu, sai nội dung hoặc sau hạn: không tự xác nhận, lưu giao dịch "chưa khớp" chờ nhân viên (UC-2.15)
- Tại bước 5, nếu xác định tiền về cho đơn đã tự huỷ: giữ giao dịch ở trạng thái "chưa khớp", không xác nhận lại đơn và mở sự cố (UC-4.10, D-73)
- Tại bước 5, báo giao dịch gửi trùng: bỏ qua, không ghi nhận hai lần
- Quá hạn đủ điều kiện tự huỷ: trả lượt mã, suất món và suất flash còn giữ, mỗi khoản đúng một lần (D-88); trang đơn báo "Đơn đã tự huỷ. Nếu bạn đã chuyển khoản, hãy gọi tiệm."
- Tiệm dùng ảnh QR tĩnh: khách bấm "Tôi đã chuyển khoản", đơn không tự huỷ, chờ nhân viên xác nhận
Quy tắc:
- Hạn thanh toán mặc định 15 phút
- Mỗi giao dịch ngân hàng xử lý đúng 1 lần
- Đơn chưa có tiền chỉ được huỷ, không xử lý tiếp; đơn 0₫ không dùng chuyển khoản
- Tiền về khớp (đủ tiền, đúng nội dung, trong hạn) thì đơn tự chuyển sang "Đã xác nhận" như VNPAY (D-15)
Kết quả: Đơn được ghi Đã thanh toán và Đã xác nhận tự động khi tiền về khớp; không khớp thì chờ nhân viên
```

```hoat-dong
ma: HĐ-2.5
tieu-de: HĐ-2.5 Thanh toán chuyển khoản VietQR
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.5-thanh-toan-chuyen-khoan-vietqr.drawio
---
BẮT ĐẦU => A1
A1: Hệ thống hiện mã QR, nội dung là mã đơn, đếm ngược 15 phút => R1
R1? Trong 15 phút khách làm gì? => [Chuyển khoản] A2 ; [Bấm "Tôi đã chuyển khoản"] A10 ; [Không chuyển, không báo] A9
A2: Khách quét mã, chuyển tiền => A3
A3: SePay báo giao dịch về website => R2
R2? Khoá bí mật có đúng không? => [Khoá bí mật sai] A4 ; [Khoá bí mật đúng] R3
A4: Hệ thống từ chối báo giao dịch => KẾT THÚC
R3? Giao dịch đã xử lý trước đó chưa? => [Đã xử lý (trùng)] A5 ; [Giao dịch mới] R4
A5: Hệ thống bỏ qua => KẾT THÚC
R4? Giao dịch thuộc trường hợp nào? => [Tiền về cho đơn đã tự huỷ] A11 ; [Không khớp / thiếu tiền / sau hạn] A6 ; [Khớp, đủ tiền, trong hạn] A7
A6: Hệ thống lưu giao dịch "chưa khớp" chờ nhân viên (UC-2.15) => KẾT THÚC
A11: Hệ thống lưu giao dịch "chưa khớp" và mở sự cố (UC-4.10) => KẾT THÚC
A7: Hệ thống ghi "Đã thanh toán", chuyển đơn "Đã xác nhận", gửi biên nhận (UC-2.8) => A8
A8: Trang đơn tự cập nhật "Đã nhận thanh toán", ẩn mã QR => KẾT THÚC
A9: Hệ thống tự huỷ, trả lượt mã, suất món và suất flash còn giữ (D-88) => R5
R5? Sau khi tự huỷ có báo tiền về không? => [Có báo tiền về] A3 ; [Không có] KẾT THÚC
A10: Hệ thống ghi nhận lời báo, dừng tự huỷ, báo nhân viên đối chiếu (UC-2.15) => KẾT THÚC
```

```tuan-tu
ma: TT-2.5
tieu-de: TT-2.5 Thanh toán chuyển khoản VietQR
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.5-thanh-toan-chuyen-khoan-vietqr.drawio
---
kh = actor: Khách hàng
frmDonHang = boundary: frmDonHang
apiWebhookSePay = boundary: apiWebhookSePay
WebhookController = control: WebhookController
PaymentService = control: PaymentService
tblBankTransactions = entity: tblBankTransactions
tblOrders = entity: tblOrders
tblPayments = entity: tblPayments
nhs = actor: Ngân hàng / SePay
1. frmDonHang --> kh: Hiện QR (số tiền, nội dung = mã đơn), đếm ngược
2. kh -> nhs: Quét QR, chuyển tiền qua app ngân hàng
3. nhs -> apiWebhookSePay: POST /webhook/ngan-hang/sepay
4. apiWebhookSePay -> WebhookController: Chuyển yêu cầu
5. WebhookController -> WebhookController: Kiểm tra khoá bí mật
6. WebhookController --> nhs: 401 từ chối
7. WebhookController -> PaymentService: Ghi nhận giao dịch
8. PaymentService -> tblBankTransactions: Lưu giao dịch nếu mã giao dịch chưa có
9. PaymentService -> tblOrders: Tìm đơn theo nội dung, kiểm tra số tiền, hạn và trạng thái đơn
10. PaymentService -> tblPayments: Ghi "Đã thanh toán"
11. PaymentService -> tblOrders: Chuyển đơn sang "Đã xác nhận"
12. PaymentService -> PaymentService: Đưa đơn vào hàng chờ gửi biên nhận (UC-2.8)
13. PaymentService -> tblBankTransactions: Đánh dấu "chưa khớp" chờ nhân viên
14. PaymentService -> PaymentService: Nếu xác định đơn đã tự huỷ, mở sự cố (UC-4.10)
15. WebhookController --> nhs: 200 OK
16. frmDonHang -> PaymentService: Hỏi trạng thái (mỗi 3 giây)
17. PaymentService --> frmDonHang: Trả trạng thái thanh toán hiện tại
18. frmDonHang --> kh: Nếu đã thanh toán, ẩn QR và hiện "Đã nhận thanh toán"
khung break 6-6: Sai khoá bí mật
khung alt 10-14: Khớp đơn, đủ tiền, trong hạn, đơn chưa huỷ | else 13: Thiếu tiền / sai nội dung / sau hạn / đơn đã tự huỷ
ghi chú: Khi đủ điều kiện tự huỷ, trả riêng lượt mã, suất món và suất flash còn giữ, đúng một lần (D-88). Giao dịch trùng không ghi lần hai. Lỗi ghi CSDL / rollback chung: xem _chung/TT-MAU.
```

### UC-2.6 Thanh toán COD

```use-case
ma: UC-2.6
tieu-de: UC-2.6 Thanh toán COD
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.6-thanh-toan-cod.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân phải: ngh = Người giao hàng
uc chính: m = Thanh toán COD
uc: u1 = Đặt hàng (UC-2.3)
uc: u2 = Ghi đơn đã thanh toán khi hoàn tất
uc: u3 = Thu tiền khi giao tận nơi (UC-2.18)
uc: u4 = Thu tại quầy khi đến lấy / tại quán
kh -- m
ngh -- u3
m include u1
u3 extend m
u4 extend m
m include u2
```

```dac-ta
ma: UC-2.6
---
Tên: Thanh toán COD
Tác nhân: Khách hàng (chính); Người giao hàng (phụ)
Điều kiện đầu vào: Khách đã đăng nhập và đang đặt hàng
Luồng chính:
1. Tác nhân chọn "Thanh toán khi nhận hàng (COD)" ở trang thanh toán (mặc định đang chọn)
2. Tác nhân đặt hàng như UC-2.3
3. Hệ thống tạo đơn "Chờ xác nhận", trạng thái tiền "Chưa thanh toán", không tạo mã QR
4. Hệ thống mở trang đơn, không có khối thanh toán
5. Nhân viên xử lý đơn (UC-2.14). Nếu giao tận nơi thì người giao giao món và thu tiền (UC-2.18); nếu đến lấy hoặc tại quán thì thu tiền tại quầy khi khách nhận món.
6. Khi đơn hoàn tất, hệ thống ghi đơn đã thanh toán, cộng lượt bán, trừ kho; đơn giao tận nơi thì ghi tiền COD cho người giao đang giữ, đơn đến lấy hoặc tại quán thì thu tại quầy (D-73); không cộng điểm (điểm trao khi đánh giá được duyệt, D-09)
Luồng phụ:
- Đơn đến lấy tại tiệm hoặc tại quán: khách trả tại quầy ("Trả tại quầy"), đơn hoàn tất ngay sau bước chuẩn bị
- Khách huỷ khi đơn còn "Chờ xác nhận" (UC-2.13)
- Lỗi lúc đặt (món vừa hết, ngoài giờ, khu vực ngừng giao): như UC-2.3
- Tại bước 1, khách đã bị ghi bom hàng từ 2 lần: trang thanh toán không có lựa chọn COD / "Trả tại quầy", báo "Tài khoản của bạn đã có n lần không nhận hàng nên đơn mới cần thanh toán trước, không chọn được trả tiền khi nhận hàng."; khách chọn VietQR hoặc VNPAY (UC-2.5, UC-2.7)
Quy tắc:
- Luôn có sẵn, không cần cấu hình; đơn COD được xử lý ngay, không chờ tiền
- Tiền coi như đã thu khi đơn hoàn tất; người giao nộp tiền về quầy ở UC-2.20; đơn đi tài xế ngoài thì quầy nhận tiền từ tài xế khi hoàn tất đơn (UC-2.17)
- Khách bom hàng từ 2 lần (tham số `cod_block_no_show_count`) thì bắt trả trước, áp cho cả COD của đơn giao tận nơi và "Trả tại quầy" của đơn đến lấy / tại quán (D-25)
Kết quả: Đơn COD đi tiếp quy trình xử lý; tiền được ghi nhận khi đơn hoàn tất
```

### UC-2.7 Thanh toán qua cổng VNPAY

```use-case
ma: UC-2.7
tieu-de: UC-2.7 Thanh toán qua cổng VNPAY
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.7-thanh-toan-qua-cong-vnpay.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân phải: cv = Cổng VNPAY
uc chính: m = Thanh toán qua cổng VNPAY
uc: u1 = Tạo yêu cầu thanh toán có ký số
uc: u2 = Thử lại khi thất bại
uc: u3 = Gửi biên nhận (UC-2.8)
uc: u4 = Kiểm tra chữ ký, số tiền kết quả
kh -- m
cv -- u4
m include u1
m include u4
u2 extend m
u4 include u3
```

```dac-ta
ma: UC-2.7
---
Tên: Thanh toán qua cổng VNPAY
Tác nhân: Khách hàng (chính); Cổng VNPAY bản thử nghiệm (phụ)
Điều kiện đầu vào: Khách đã đặt đơn chọn "Thanh toán online qua VNPAY"; tiệm đã cấu hình VNPAY (D-03)
Luồng chính:
1. Tác nhân chọn "Thanh toán online qua VNPAY" và đặt hàng (UC-2.3)
2. Hệ thống tạo yêu cầu thanh toán có hạn, ký số rồi chuyển tác nhân sang trang VNPAY
3. Tác nhân thanh toán bằng thẻ ATM, Visa/Master/JCB hoặc QR ngân hàng
4. VNPAY báo kết quả về máy chủ của tiệm
5. Hệ thống kiểm tra chữ ký, mã đơn, số tiền, mã kết quả thành công
6. Hệ thống ghi "Đã thanh toán", chuyển đơn sang "Đã xác nhận", gửi biên nhận (UC-2.8)
7. Tác nhân quay về trang đơn, thấy "Thanh toán VNPAY thành công. Cảm ơn bạn!"
Luồng phụ:
- Tại bước 3, khách huỷ hoặc thẻ lỗi: hệ thống báo "Thanh toán chưa thành công: …", cho bấm thử lại
- Tại bước 5, sai chữ ký: từ chối kết quả
- Tại bước 5, sai số tiền: báo "Số tiền thanh toán không khớp với đơn hàng. Vui lòng liên hệ tiệm."
- Quá hạn chưa trả: đơn tự huỷ như UC-2.5
Quy tắc:
- Chỉ tin kết quả có chữ ký đúng; số tiền gửi VNPAY = tổng đơn × 100
- Hạn thanh toán như UC-2.5 (mặc định 15 phút)
- Kết quả nhận 2 lần (từ VNPAY và từ trình duyệt) chỉ ghi nhận 1 lần
Kết quả: Đơn được ghi Đã thanh toán và Đã xác nhận khi VNPAY báo thành công
```

```hoat-dong
ma: HĐ-2.7
tieu-de: HĐ-2.7 Thanh toán qua cổng VNPAY
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.7-thanh-toan-qua-cong-vnpay.drawio
---
BẮT ĐẦU => A1
A1: Khách chọn "Thanh toán online qua VNPAY" và đặt hàng (UC-2.3) => A2
A2: Hệ thống tạo yêu cầu thanh toán có hạn, ký số, chuyển khách sang trang VNPAY => R1
R1? Khách làm gì trên trang VNPAY trong hạn? => [Trả bằng thẻ / QR ngân hàng] A3 ; [Huỷ hoặc thẻ lỗi] A8 ; [Quá hạn chưa trả] A9
A9: Hệ thống tự huỷ đơn khi quá hạn như UC-2.5 => KẾT THÚC
A3: VNPAY báo kết quả về máy chủ của tiệm => R2
R2? Chữ ký kết quả có đúng không? => [Chữ ký sai] A4 ; [Chữ ký đúng] R3
A4: Hệ thống từ chối kết quả, ghi nhật ký => KẾT THÚC
R3? Kết quả này đã ghi nhận lần nào chưa? => [Đã ghi nhận (báo lần 2)] A5 ; [Kết quả mới] R4
A5: Hệ thống bỏ qua, không ghi lần hai => KẾT THÚC
R4? Số tiền có khớp tổng đơn không? => [Số tiền không khớp] A6 ; [Số tiền khớp] A7
A6: Hệ thống báo "Số tiền thanh toán không khớp với đơn hàng. Vui lòng liên hệ tiệm." => KẾT THÚC
A7: Hệ thống ghi "Đã thanh toán", chuyển đơn "Đã xác nhận", gửi biên nhận (UC-2.8) => A10
A10: Khách về trang đơn, thấy "Thanh toán VNPAY thành công. Cảm ơn bạn!" => KẾT THÚC
A8: Hệ thống báo "Thanh toán chưa thành công: …", hiện nút Thử lại => R5
R5? Khách có thử lại không? => [Bấm Thử lại] A2 ; [Không thử lại] A11
A11: Đơn tiếp tục chờ thanh toán tới hết hạn => A9
```

```tuan-tu
ma: TT-2.7
tieu-de: TT-2.7 Thanh toán qua cổng VNPAY
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.7-thanh-toan-qua-cong-vnpay.drawio
---
kh = actor: Khách hàng
frmDonHang = boundary: frmDonHang
PaymentController = control: PaymentController
VnpayService = control: VnpayService
tblOrders = entity: tblOrders
tblPayments = entity: tblPayments
cv = actor: Cổng VNPAY
1. kh -> frmDonHang: Bấm "Thanh toán qua VNPAY"
2. frmDonHang -> PaymentController: Yêu cầu tạo thanh toán
3. PaymentController -> VnpayService: Tạo URL có hạn, ký số (tổng × 100)
4. VnpayService -> tblPayments: Lưu yêu cầu thanh toán "chờ"
5. PaymentController --> kh: Chuyển sang trang VNPAY
6. kh -> cv: Nhập thẻ / quét QR, xác nhận
7. cv -> PaymentController: Báo kết quả (IPN) về máy chủ
8. PaymentController -> VnpayService: Kiểm tra chữ ký, mã đơn, số tiền
9. VnpayService -> tblPayments: Ghi "Đã thanh toán" (chỉ 1 lần)
10. VnpayService -> tblOrders: Chuyển đơn sang "Đã xác nhận"
11. PaymentController --> cv: Phản hồi đã nhận
12. cv --> kh: Đưa khách về trang đơn
13. frmDonHang --> kh: "Thanh toán VNPAY thành công. Cảm ơn bạn!"
14. frmDonHang --> kh: "Thanh toán chưa thành công: …", nút Thử lại
khung alt 9-14: Chữ ký đúng, số tiền khớp, mã thành công | else 14: Huỷ / thẻ lỗi / sai chữ ký / sai số tiền
ghi chú: VnpayService, PaymentController là lớp mới (chưa có trong app/). Kết quả nhận 2 lần chỉ ghi 1 lần. Lỗi ghi CSDL / rollback chung: xem _chung/TT-MAU.
```

### UC-2.8 Nhận mail xác nhận đã thanh toán

```use-case
ma: UC-2.8
tieu-de: UC-2.8 Nhận mail xác nhận đã thanh toán
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.8-nhan-mail-xac-nhan-da-thanh-toan.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân phải: g = Gmail
tác nhân phải: cta = Chủ tiệm (Admin)
uc chính: m = Nhận mail xác nhận đã thanh toán
uc: u1 = Đưa đơn vào hàng chờ gửi thư
uc: u2 = Gửi bản sao cho chủ tiệm
uc: u3 = Ghi nhật ký khi gửi lỗi
uc: u4 = Dựng thư kèm hoá đơn
kh -- m
g -- u4
cta -- u2
m include u1
m include u4
u4 include u2
u3 extend u4
```

```dac-ta
ma: UC-2.8
---
Tên: Nhận mail xác nhận đã thanh toán
Tác nhân: Khách hàng (nhận thư); Chủ tiệm (Admin) (nhận bản sao); Gmail (phụ)
Điều kiện đầu vào: Đơn vừa được ghi nhận đã trả tiền (SePay, VNPAY hoặc nhân viên xác nhận tay)
Luồng chính:
1. Hệ thống ghi nhận đơn đã thanh toán
2. Hệ thống đưa đơn vào danh sách chờ gửi thư
3. Sau khi việc ghi nhận tiền đã lưu xong, hệ thống dựng thư: mã đơn, số tiền, phương thức, thời điểm trả, link xem đơn
4. Hệ thống đính kèm hoá đơn (file HTML), gửi qua Gmail tới email tài khoản khách, đồng thời gửi một bản sao cho chủ tiệm (khách không thấy địa chỉ này)
5. Tác nhân nhận thư "Thanh toán thành công - đơn …"
Luồng phụ:
- Tại bước 3, ghi nhận tiền bị huỷ: không gửi
- Tại bước 4, gửi lỗi: chỉ ghi nhật ký "Không gửi được thư biên nhận…"; khách vẫn thấy đơn đã thanh toán trên web
- Đơn không gắn tài khoản hoặc tài khoản không có email: không gửi
Quy tắc:
- Chỉ gửi khi tiền đã ghi xong; lỗi gửi thư không bao giờ làm hỏng thanh toán
- Địa chỉ nhận bản sao lấy theo cấu hình, trống thì dùng email cửa hàng; bản sao ẩn với khách (D-35)
- Đơn COD hoàn tất: chưa có thư biên nhận; dịch vụ gửi thư theo đề xuất Q-10
- Hoá đơn đính kèm là file HTML (hoa-don-<mã đơn>.html), cùng nội dung với hoá đơn in khổ 80 mm (UC-2.16), không phải PDF; không có nút gửi lại thư biên nhận, khách xem lại đơn trên web
Kết quả: Khách có thư biên nhận kèm hoá đơn; chủ tiệm có bản sao
```

```hoat-dong
ma: HĐ-2.8
tieu-de: HĐ-2.8 Nhận mail xác nhận đã thanh toán
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.8-nhan-mail-xac-nhan-da-thanh-toan.drawio
---
BẮT ĐẦU => A1
A1: Hệ thống ghi nhận đơn đã thanh toán (SePay, VNPAY hoặc nhân viên xác nhận) => A2
A2: Hệ thống đưa đơn vào danh sách chờ gửi thư => R1
R1? Việc ghi nhận tiền đã lưu xong chưa? => [Ghi nhận tiền bị huỷ] A3 ; [Đã lưu xong] R2
A3: Hệ thống không gửi thư => KẾT THÚC
R2? Đơn có tài khoản kèm email không? => [Không có tài khoản / email] A3 ; [Có email] A4
A4: Hệ thống dựng thư: mã đơn, số tiền, phương thức, thời điểm trả, link xem đơn => A5
A5: Hệ thống đính kèm hoá đơn (file HTML), gửi qua Gmail cho khách và bản sao ẩn cho chủ tiệm => R3
R3? Gmail có gửi được thư không? => [Gửi lỗi] A6 ; [Gửi được] A7
A6: Hệ thống ghi nhật ký "Không gửi được thư biên nhận…"; đơn vẫn là đã thanh toán => KẾT THÚC
A7: Khách nhận thư "Thanh toán thành công - đơn …" => KẾT THÚC
```

```tuan-tu
ma: TT-2.8
tieu-de: TT-2.8 Nhận mail xác nhận đã thanh toán
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.8-nhan-mail-xac-nhan-da-thanh-toan.drawio
---
kh = actor: Khách hàng
PaymentService = control: PaymentService
MailService = control: MailService
InvoiceService = control: InvoiceService
tblPayments = entity: tblPayments
tblMailQueue = entity: tblMailQueue
tblOrders = entity: tblOrders
tblUsers = entity: tblUsers
tblSettings = entity: tblSettings
tblActivityLogs = entity: tblActivityLogs
gm = actor: Gmail
1. PaymentService -> tblPayments: Ghi đã thanh toán (SePay, VNPAY hoặc nhân viên xác nhận)
2. PaymentService -> tblMailQueue: Xếp thư biên nhận của đơn vào hàng chờ
3. PaymentService -> PaymentService: Lưu xong giao dịch ghi nhận tiền
4. MailService -> tblMailQueue: Lấy thư đang chờ gửi
5. MailService -> tblPayments: Kiểm tra ghi nhận tiền còn hiệu lực
6. MailService -> tblOrders: Lấy mã đơn, số tiền, phương thức, thời điểm trả
7. MailService -> tblUsers: Lấy email tài khoản khách
8. MailService -> tblSettings: Lấy địa chỉ nhận bản sao (trống thì email cửa hàng)
9. MailService -> InvoiceService: Tạo hoá đơn của đơn
10. InvoiceService --> MailService: File hoá đơn HTML
11. MailService -> gm: Gửi thư kèm hoá đơn cho khách, bản sao ẩn cho chủ tiệm
12. gm -> kh: Thư "Thanh toán thành công - đơn …"
13. MailService -> tblMailQueue: Đánh dấu đã gửi
14. gm --> MailService: Báo lỗi gửi
15. MailService -> tblActivityLogs: Ghi nhật ký "Không gửi được thư biên nhận…"
16. MailService -> tblMailQueue: Bỏ thư, không gửi
khung alt 8-16: Tiền đã ghi, khách có email | else 16: Ghi nhận tiền bị huỷ / không có tài khoản, email
khung alt 12-15: Gmail nhận thư | else 14: Gửi lỗi
ghi chú: Bước 1–3 là phần cuối của TT-2.5, TT-2.7, TT-2.15: chỉ xếp thư sau khi ghi nhận tiền đã lưu xong, nên lỗi gửi thư không bao giờ làm hỏng thanh toán; khách vẫn thấy đơn đã thanh toán trên web. Đơn COD hoàn tất chưa có thư biên nhận. Dịch vụ gửi thư theo đề xuất Q-10. Lỗi ghi CSDL: xem TT-MAU.
```

### UC-2.9 Chọn tuỳ chọn / giá trên món

```use-case
ma: UC-2.9
tieu-de: UC-2.9 Chọn tuỳ chọn / giá trên món
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.9-chon-tuy-chon-gia-tren-mon.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
uc chính: m = Chọn tuỳ chọn / giá trên món
uc: u1 = Hiện giá tạm theo phụ thu
uc: u2 = Kiểm tra số mục chọn mỗi nhóm
uc: u3 = Máy chủ tính lại đơn giá
uc: u4 = Thêm vào giỏ (UC-2.2)
kvl -- m
kh -- m
m include u1
m include u2
m include u3
u4 extend m
kh kế thừa kvl
```

```dac-ta
ma: UC-2.9
---
Tên: Chọn tuỳ chọn / giá trên món
Tác nhân: Khách vãng lai, Khách hàng
Điều kiện đầu vào: Món đang bán và có nhóm tuỳ chọn
Luồng chính:
1. Tác nhân mở trang món hoặc bảng "Thêm nhanh"
2. Hệ thống hiển thị từng nhóm tuỳ chọn:
   a. Nhóm chọn một: nút tròn; nhóm chọn nhiều: ô tích, kèm "chọn tối đa n"
   b. Nhóm bắt buộc chọn sẵn mục đầu
   c. Tuỳ chọn tạm hết bị làm mờ
3. Tác nhân đổi tuỳ chọn (size, độ cay, topping)
4. Hệ thống cộng phụ thu, hiện giá tạm ngay trên trang
5. Tác nhân bấm "Thêm vào giỏ"
6. Hệ thống kiểm tra lại tuỳ chọn và tự tính đơn giá, bỏ qua giá gửi từ trình duyệt
Luồng phụ:
- Tại bước 6, thiếu mục bắt buộc: hệ thống báo "Vui lòng chọn …"
- Tại bước 6, chọn quá số cho phép: hệ thống báo "Chỉ được chọn tối đa n mục…"
- Tại bước 6, tuỳ chọn vừa bị tắt: hệ thống báo "… hiện không còn phục vụ. Vui lòng chọn lại."
- Tuỳ chọn bị tắt sau khi đã vào giỏ: dòng giỏ thành "không đặt được"
Quy tắc:
- Đơn giá = giá món + tổng phụ thu các tuỳ chọn, tối thiểu 0; phụ thu có thể âm
- Mặc định mỗi nhóm chọn đúng 1; nhóm có số chọn tối thiểu / tối đa (D-22)
- Cách hiểu "nút chọn giá": chọn size / topping làm đổi giá (D-13)
Kết quả: Món được thêm vào giỏ với đơn giá do máy chủ tính theo tuỳ chọn đã chọn
```

### UC-2.10 Hỏi trợ lý gợi ý món

```use-case
ma: UC-2.10
tieu-de: UC-2.10 Hỏi trợ lý gợi ý món
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.10-hoi-tro-ly-goi-y-mon.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
uc chính: m = Hỏi trợ lý gợi ý món
uc: u1 = Tìm trong thực đơn và thông tin tiệm
uc: u2 = Bấm câu hỏi gợi ý
uc: u3 = Thêm món gợi ý vào giỏ (UC-2.2)
kvl -- m
kh -- m
m include u1
u2 extend m
u3 extend m
kh kế thừa kvl
```

```dac-ta
ma: UC-2.10
---
Tên: Hỏi trợ lý gợi ý món
Tác nhân: Khách vãng lai, Khách hàng
Điều kiện đầu vào: Không cần đăng nhập
Luồng chính:
1. Tác nhân mở khung trợ lý ở góc màn hình
2. Tác nhân gõ câu hỏi (ví dụ "món cay dưới 40k", "giờ mở cửa") hoặc bấm câu hỏi gợi ý
3. Hệ thống tìm trong thực đơn và thông tin tiệm
4. Hệ thống trả lời kèm thẻ món phù hợp
5. Tác nhân bấm thẻ món để xem hoặc thêm thẳng vào giỏ
Luồng phụ:
- Tại bước 3, không hiểu câu hỏi: hệ thống trả lời mặc định kèm số điện thoại tiệm và link Liên hệ
- Tại bước 4, không có món phù hợp: hệ thống gợi ý món bán chạy
- Hỏi quá nhiều trong một phút: hệ thống tạm từ chối, báo thử lại sau
Quy tắc:
- Chỉ gợi ý món đang bán
- Câu hỏi tối đa 200 ký tự
- Giới hạn số câu hỏi mỗi phút để chống spam
Kết quả: Tác nhân nhận gợi ý món và có thể thêm ngay vào giỏ
```

### UC-2.11 Xem đơn hàng đã mua

```use-case
ma: UC-2.11
tieu-de: UC-2.11 Xem đơn hàng đã mua
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.11-xem-don-hang-da-mua.drawio
---
tác nhân trái: kh = Khách hàng
uc chính: m = Xem đơn hàng đã mua
uc: u1 = Xem danh sách đơn của tôi
uc: u2 = Xem chi tiết một đơn
uc: u4 = Xem mã QR, đồng hồ đếm ngược
kh -- m
m include u1
u2 extend m
u4 extend u2
```

```dac-ta
ma: UC-2.11
---
Tên: Xem đơn hàng đã mua
Tác nhân: Khách hàng
Điều kiện đầu vào: Khách đã đăng nhập
Luồng chính:
1. Tác nhân bấm "Đơn hàng của tôi" trong trang hồ sơ (/tai-khoan/don-hang)
2. Hệ thống hiển thị danh sách đơn của khách, mới nhất trước, mỗi đơn gồm:
   a. Mã đơn, trạng thái đơn, trạng thái thanh toán
   b. Tên các món, tổng số lượng
   c. Thời điểm đặt, tổng tiền
3. Tác nhân bấm một đơn
4. Hệ thống hiển thị chi tiết đơn:
   a. Từng món: ảnh, lựa chọn, ghi chú, đơn giá × số lượng
   b. Bảng tiền, địa chỉ nhận, cách thanh toán
   c. Điểm được cộng, tiến trình đơn (UC-2.12)
   d. Các nút Huỷ / Đặt lại / Đánh giá theo trạng thái
Luồng phụ:
- Tại bước 1, chưa đăng nhập: hệ thống chuyển sang đăng nhập rồi quay lại
- Tại bước 2, chưa có đơn: hiển thị danh sách trống
- Tại bước 2, đơn chuyển khoản quá hạn trả tiền đã tự huỷ (UC-2.14): hiện "Đã huỷ"
- Tại bước 4, mã đơn sai hoặc đơn của người khác: hiển thị trang "Không tìm thấy" giống nhau
- Tại bước 4, đơn đang chờ chuyển khoản: hiển thị thêm mã QR và đồng hồ đếm ngược
Quy tắc:
- 10 đơn mỗi trang
- Khách chỉ thấy đơn của chính mình
- Đơn bán tại quầy không gắn tài khoản thì không hiện
Kết quả: Khách xem được danh sách và chi tiết các đơn của mình
```

### UC-2.12 Theo dõi trạng thái đơn

```use-case
ma: UC-2.12
tieu-de: UC-2.12 Theo dõi trạng thái đơn
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.12-theo-doi-trang-thai-don.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân phải: g = Gmail
uc chính: m = Theo dõi trạng thái đơn
uc: u1 = Xem tiến trình đơn trên trang đơn
uc: u3 = Xem người giao đang giao
uc: u4 = Nhận email khi đơn đổi trạng thái
uc: u5 = Tắt nhận email trạng thái
kh -- m
g -- u4
m include u1
m include u4
u3 extend u1
u5 extend u4
```

```dac-ta
ma: UC-2.12
---
Tên: Theo dõi trạng thái đơn (gồm cả nhận thông báo trạng thái đơn, D-37)
Tác nhân: Khách hàng (chính); Gmail (phụ)
Điều kiện đầu vào: Khách đã đăng nhập; đơn thuộc khách
Luồng chính:
1. Tác nhân mở chi tiết một đơn
2. Hệ thống hiển thị khối "Tiến trình đơn": từng trạng thái, ghi chú (vd "Khách huỷ: …", "Đã nhận thanh toán"), thời điểm
3. Nếu đơn đang chờ chuyển khoản, trang tự hỏi lại hệ thống mỗi 3 giây và đếm ngược từng giây
4. Khi tiền về, hệ thống tự làm mới trang đơn: trạng thái thanh toán sang "Đã nhận thanh toán"; khách không phải thao tác gì (D-54)
5. Khi đơn "Đang giao", trang hiện tên và số điện thoại người giao (UC-2.18)
6. Mỗi lần đơn đổi trạng thái (đã xác nhận, đang giao, hoàn tất, bị huỷ, giao thất bại), sau khi trạng thái đã lưu xong, hệ thống gửi email ngắn qua Gmail: trạng thái mới, mã đơn, link xem đơn; khi đang giao kèm tên và số điện thoại người giao
Luồng phụ:
- Tại bước 3, đơn COD hoặc đã trả tiền: trang không tự cập nhật, khách tải lại để xem
- Tại bước 3, hết 15 phút mà khách chưa báo đã chuyển: đơn tự huỷ (UC-2.14), trang báo "Hết thời gian thanh toán. Đơn đã tự huỷ. Nếu bạn đã chuyển khoản, hãy gọi tiệm để được hỗ trợ."
- Tại bước 2, đơn bị huỷ: hiển thị lý do huỷ
- Tại bước 6, khách đã tắt email trạng thái trong hồ sơ: không gửi (trừ thư huỷ đơn và biên nhận thanh toán)
- Tại bước 6, gửi email lỗi: ghi nhật ký, không chặn việc đổi trạng thái
- Tại bước 6, đơn tại quầy / đơn sàn không có email: không gửi
Quy tắc:
- Thứ tự: Chờ xác nhận → Đã xác nhận → Đang chuẩn bị → Đang giao → Hoàn tất; trước Hoàn tất có thể sang Đã huỷ
- Đang giao có thể sang Giao thất bại (UC-2.19); đơn đến lấy hoàn tất ngay sau Đang chuẩn bị
- Hạn chờ chuyển khoản 15 phút; mỗi lần đổi trạng thái lưu một dòng lịch sử
- Mỗi trạng thái gửi email một lần; khách theo dõi qua 2 kênh: trang đơn và email (D-37)
Kết quả: Khách thấy trạng thái hiện tại, lịch sử trạng thái của đơn và nhận email khi trạng thái đổi
```

### UC-2.13 Huỷ đơn, đặt lại đơn cũ

```use-case
ma: UC-2.13
tieu-de: UC-2.13 Huỷ đơn, đặt lại đơn cũ
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.13-huy-don-dat-lai-don-cu.drawio
---
tác nhân trái: kh = Khách hàng
uc chính: m = Huỷ đơn
uc chính: m2 = Đặt lại đơn cũ
uc: u1 = Nhập lý do huỷ
uc: u2 = Trả lượt mã giảm giá về ví
uc: u3 = Thêm lại món còn bán vào giỏ
kh -- m
kh -- m2
m include u1
m include u2
m2 include u3
```

```dac-ta
ma: UC-2.13
---
Tên: Huỷ đơn, đặt lại đơn cũ
Tác nhân: Khách hàng
Điều kiện đầu vào: Khách đã đăng nhập; đơn thuộc khách
Luồng chính:
1. Ở đơn "Chờ xác nhận", tác nhân bấm "Huỷ đơn", nhập lý do, bấm "Xác nhận huỷ đơn"
2. Hệ thống kiểm tra lại trạng thái đơn vẫn "Chờ xác nhận"
3. Hệ thống huỷ đơn, trả suất món, suất flash còn giữ, lượt mã và mã về ví; ghi lịch sử (D-14, D-88)
4. Hệ thống báo "Đã huỷ đơn <mã>."
5. Ở đơn bất kỳ, tác nhân bấm "Đặt lại đơn này"
6. Hệ thống thêm lại từng món còn bán vào giỏ với đúng lựa chọn, ghi chú, theo giá hiện tại
7. Hệ thống mở trang giỏ hàng
Luồng phụ:
- Tại bước 2, tiệm đã nhận đơn: ẩn nút, báo "Tiệm đã nhận đơn nên bạn không tự huỷ được nữa…"
- Tại bước 1, thiếu lý do: "Vui lòng cho tiệm biết lý do huỷ đơn."
- Tại bước 3, đơn đã trả tiền: tiệm liên hệ hoàn tiền sau (UC-2.16), không tự hoàn
- Tại bước 6, món ngừng bán hoặc cần chọn lại tuỳ chọn: bỏ qua, báo "Chưa thêm lại được: <tên> (<lý do>)"
Quy tắc:
- Khách chỉ tự huỷ khi đơn còn "Chờ xác nhận" (gồm đơn đang chờ chuyển khoản); từ "Đã xác nhận" trở đi không tự huỷ
- Lý do bắt buộc, tối đa 200 ký tự
- Đặt lại tối đa 50 phần mỗi món; giá lấy theo hiện tại
Kết quả: Đơn được huỷ và trả lượt mã; hoặc giỏ hàng có lại các món của đơn cũ
```

```hoat-dong
ma: HĐ-2.13
tieu-de: HĐ-2.13 Huỷ đơn, đặt lại đơn cũ
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.13-huy-don-dat-lai-don-cu.drawio
---
BẮT ĐẦU => R1
R1? Khách muốn làm gì với đơn? => [Huỷ đơn] A1 ; [Đặt lại đơn cũ] A8
A1: Khách bấm "Huỷ đơn" ở đơn "Chờ xác nhận" => A2
A2: Khách nhập lý do, bấm "Xác nhận huỷ đơn" => R2
R2? Khách đã nhập lý do chưa? => [Thiếu lý do] A3 ; [Có lý do] R3
A3: Hệ thống báo "Vui lòng cho tiệm biết lý do huỷ đơn." => A2
R3? Đơn còn "Chờ xác nhận" không? => [Tiệm đã nhận đơn] A4 ; [Còn chờ xác nhận] A5
A4: Hệ thống ẩn nút, báo "Tiệm đã nhận đơn nên bạn không tự huỷ được nữa…" => KẾT THÚC
A5: Hệ thống huỷ đơn, trả suất món, suất flash còn giữ, lượt mã và mã về ví => R4
R4? Đơn đã trả tiền chưa? => [Đã trả tiền] A6 ; [Chưa trả tiền] A7
A6: Tiệm liên hệ hoàn tiền sau (UC-2.16), hệ thống không tự hoàn => A7
A7: Hệ thống báo "Đã huỷ đơn <mã>." => KẾT THÚC
A8: Khách bấm "Đặt lại đơn này" => A9
A9: Hệ thống thêm lại món còn bán vào giỏ, đúng lựa chọn, ghi chú, theo giá hiện tại => R5
R5? Có món nào không thêm lại được không? => [Có món ngừng bán / cần chọn lại] A10 ; [Thêm đủ] A11
A10: Hệ thống báo "Chưa thêm lại được: <tên> (<lý do>)" => A11
A11: Hệ thống mở trang giỏ hàng => KẾT THÚC
```

```tuan-tu
ma: TT-2.13
tieu-de: TT-2.13 Huỷ đơn, đặt lại đơn cũ
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.13-huy-don-dat-lai-don-cu.drawio
---
kh = actor: Khách hàng
frmDonHang = boundary: frmDonHang
OrderController = control: OrderController
OrderService = control: OrderService
CartService = control: CartService
tblOrders = entity: tblOrders
tblOrderItems = entity: tblOrderItems
tblProducts = entity: tblProducts
tblCoupons = entity: tblCoupons
tblUserCoupons = entity: tblUserCoupons
tblOrderStatusHistory = entity: tblOrderStatusHistory
tblCartItems = entity: tblCartItems
1. kh -> frmDonHang: Bấm "Huỷ đơn", nhập lý do, bấm "Xác nhận huỷ đơn"
2. frmDonHang -> OrderController: Gửi yêu cầu huỷ, lý do + mã CSRF
3. OrderController -> OrderService: cancelByCustomer(orderId, userId, lyDo)
4. OrderService -> tblOrders: Khoá dòng đơn, kiểm tra đơn của khách và trạng thái
5. OrderService --> OrderController: Lỗi: tiệm đã nhận đơn
6. OrderController --> frmDonHang: Ẩn nút, "Tiệm đã nhận đơn nên bạn không tự huỷ được nữa…"
7. OrderService -> tblOrders: Ghi "Đã huỷ" kèm lý do
8. OrderService -> tblOrderItems: Lấy các món của đơn
9. OrderService -> tblProducts: Trả suất món; trả riêng suất flash còn giữ theo TT-6.4 (D-88)
10. OrderService -> tblCoupons: Trả lượt mã giảm giá
11. OrderService -> tblUserCoupons: Trả mã về ví khách
12. OrderService -> tblOrderStatusHistory: Ghi lịch sử "Khách huỷ đơn"
13. OrderService --> OrderController: Đã huỷ (kèm cờ đã trả tiền)
14. OrderController --> frmDonHang: "Đã huỷ đơn <mã>."; đơn đã trả tiền thì báo tiệm sẽ liên hệ hoàn tiền (UC-2.16)
15. kh -> frmDonHang: Bấm "Đặt lại đơn này"
16. frmDonHang -> OrderController: Gửi yêu cầu đặt lại
17. OrderController -> CartService: reorder(orderId, userId)
18. CartService -> tblOrderItems: Lấy món, lựa chọn, ghi chú của đơn cũ
19. CartService -> tblProducts: Kiểm tra món còn bán, lấy giá hiện tại
20. CartService -> tblCartItems: Thêm vào giỏ (tối đa 50 phần mỗi món)
21. CartService -> CartService: Ghi món bị bỏ qua và lý do
22. CartService --> OrderController: Món đã thêm, món bị bỏ qua
23. OrderController --> frmDonHang: Mở trang giỏ hàng; có món bỏ qua thì báo "Chưa thêm lại được: <tên> (<lý do>)"
khung alt 5-14: Tiệm đã nhận đơn | else 7: Còn "Chờ xác nhận"
khung loop 19-21: Với mỗi món của đơn cũ
khung alt 20-21: Còn bán, không cần chọn lại | else 21: Ngừng bán / cần chọn lại tuỳ chọn
ghi chú: Huỷ đơn (bước 1–14) và đặt lại (bước 15–23) là hai thao tác riêng; đặt lại làm được ở đơn bất kỳ. Thiếu lý do hoặc quá 200 ký tự: báo ngay ở form "Vui lòng cho tiệm biết lý do huỷ đơn.", không gửi đi. Đổi trạng thái, trả suất, trả lượt mã, trả mã về ví và ghi lịch sử nằm trong cùng một giao dịch. Lỗi ghi CSDL: xem TT-MAU.
```

### UC-2.14 Xử lý đơn hàng

```use-case
ma: UC-2.14
tieu-de: UC-2.14 Xử lý đơn hàng
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.14-xu-ly-don-hang.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
uc chính: m = Xử lý đơn hàng
uc: u1 = Chuyển trạng thái đơn
uc: u2 = Huỷ đơn kèm lý do
uc: u3 = Hoàn tất: trừ kho, mời đánh giá
uc: u4 = Phân công người giao (UC-2.17)
uc: u5 = Tự huỷ đơn quá hạn thanh toán
uc: u6 = Gọi khách xác nhận chuyển khoản
nv -- m
kh -- u6
m include u1
u2 extend m
m include u3
u4 extend m
u5 extend m
u6 extend m
cta kế thừa nv
```

```dac-ta
ma: UC-2.14
---
Tên: Xử lý đơn hàng
Tác nhân: Nhân viên, Chủ tiệm (Admin) (chính); Khách hàng (phụ, khi được gọi xác nhận)
Điều kiện đầu vào: Nhân viên đã đăng nhập trang quản trị; có đơn đặt trên website
Luồng chính:
1. Có đơn mới, màn hình quản trị hiện thanh "Đơn mới" và phát tiếng báo
2. Tác nhân mở trang Đơn hàng (/admin/don-hang), lọc và bấm vào một đơn
3. Hệ thống hiển thị chi tiết đơn và chỉ các nút hợp lệ với trạng thái hiện tại
4. Tác nhân bấm lần lượt:
   a. Nếu đơn còn Chờ xác nhận và đủ điều kiện xử lý: chuyển sang Đã xác nhận
   b. Đã xác nhận → Đang chuẩn bị; đơn đã tự xác nhận sau khi khớp tiền bỏ qua bước a (D-15)
   c. Đang chuẩn bị → Đang giao (đơn giao tận nơi, đã phân công UC-2.17)
   d. → Hoàn tất (đơn đến lấy và đơn tại quán bỏ bước Đang giao)
5. Hệ thống kiểm tra trạng thái mới hợp lệ, lưu và ghi lịch sử, gửi email trạng thái (UC-2.12)
6. Khi Hoàn tất, hệ thống cộng lượt bán, trừ nguyên liệu theo định mức, cộng tổng chi tiêu và gửi thư mời khách đánh giá (UC-4.1); chưa cộng điểm
Luồng phụ:
- Luồng huỷ: trước khi hoàn tất, tác nhân nhập lý do (3–200 ký tự) rồi bấm "Huỷ đơn"; đơn đã thanh toán thì nhắc hoàn tiền (UC-2.16)
- Tại bước 4, đơn chuyển khoản chưa có tiền: hệ thống báo "chưa nhận được tiền nên chưa thể xử lý tiếp"; tác nhân gọi khách xác nhận: khách đã chuyển thì đối chiếu và xác nhận giao dịch (UC-2.15) rồi xử lý tiếp; khách chưa chuyển hoặc không liên lạc được thì huỷ đơn kèm lý do (D-44)
- Tại bước 4, đơn giao tận nơi chưa có người giao: không cho sang "Đang giao"
- Đơn đi tài xế ngoài (UC-2.17): tài xế ngoài không có tài khoản nên tác nhân bấm thay "Đang giao", "Hoàn tất" hoặc ghi "Giao thất bại" kèm lý do ở trang quản trị; đơn COD chưa thanh toán thì phải tích "Đã nhận đủ … từ tài xế" mới hoàn tất được, chưa tích thì báo "Đơn COD đi tài xế ngoài: hãy xác nhận đã nhận đủ … từ tài xế trước khi bấm "Hoàn tất"."; hệ thống ghi số tiền, người nhận và thời điểm nhận lên đơn (`orders.cod_received_amount`, `cod_received_by`, `cod_received_at`) (D-92)
- Tại bước 5, hai người cùng bấm: người sau nhận lỗi "Không thể chuyển đơn từ … sang …"
- Đơn đang giao bị người giao báo "Giao thất bại" (UC-2.18): đơn luôn sang xử lý đơn giao thất bại (UC-2.19) và mở sự cố (UC-4.10) (D-44)
- Tự huỷ đơn quá hạn thanh toán (không có tác nhân riêng): áp điều kiện UC-2.5; trả lượt mã, suất món và suất flash còn giữ (D-36, D-88). Đơn Hoàn tất mới chuyển suất flash từ còn giữ sang đã dùng, kể cả COD.
Quy tắc:
- Chỉ đi tới, không quay lui; Hoàn tất và Đã huỷ là trạng thái cuối (riêng Giao thất bại xử lý ở UC-2.19)
- Người giao của quán báo kết quả giao ở UC-2.18, nhân viên không bấm thay; chỉ đơn đi tài xế ngoài mới do nhân viên ghi kết quả
- Đơn hoàn tất không cộng điểm; điểm chỉ trao khi đánh giá từ 3 sao được duyệt (UC-4.9, D-09); trừ kho đúng 1 lần mỗi đơn
- 20 đơn mỗi trang; kiểm tra đơn mới mỗi 20 giây
Kết quả: Đơn đi tới Hoàn tất (đã trừ kho, đã mời đánh giá) hoặc Đã huỷ kèm lý do; mọi bước có lịch sử
```

```hoat-dong
ma: HĐ-2.14
tieu-de: HĐ-2.14 Xử lý đơn hàng
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.14-xu-ly-don-hang.drawio
---
BẮT ĐẦU => A1
A1: Hệ thống báo "Đơn mới" trên trang quản trị => A2
A2: Nhân viên mở đơn, xem chi tiết => R1
R1? Đơn đã đủ điều kiện xử lý chưa? => [Chuyển khoản chưa có tiền] A3 ; [Đủ điều kiện] A5
A3: Nhân viên gọi khách xác nhận việc chuyển khoản (D-44) => R2
R2? Khách xác nhận thế nào? => [Đã chuyển] A4 ; [Chưa chuyển / không liên lạc được] A11
A4: Nhân viên đối chiếu, xác nhận giao dịch (UC-2.15) => R3
R3? Có tìm thấy tiền không? => [Tìm thấy tiền] A5 ; [Không thấy tiền] A11
A5: Nhân viên xác nhận nếu đơn còn chờ, rồi chuyển "Đang chuẩn bị" => R4
R4? Khách nhận hàng theo cách nào? => [Giao tận nơi] A6 ; [Đến lấy / tại quán] A9
A6: Nhân viên phân công người giao hoặc chuyển tài xế ngoài (UC-2.17) => A7
A7: Người giao giao đơn, báo kết quả (UC-2.18); tài xế ngoài thì nhân viên ghi kết quả thay => R5
R5? Giao có thành công không? => [Giao thành công] A10 ; [Giao thất bại] A8
A8: Xử lý đơn giao thất bại, mở sự cố (UC-2.19, 4.10) => KẾT THÚC
A9: Nhân viên bấm "Hoàn tất" khi khách nhận tại quầy => A10
A10: Hệ thống ghi Hoàn tất, dùng suất flash đã giữ, trừ kho và gửi email mời đánh giá => KẾT THÚC
A11: Nhân viên nhập lý do, bấm "Huỷ đơn" => R6
R6? Đơn đã thanh toán chưa? => [Đã thanh toán] A12 ; [Chưa thanh toán] A13
A12: Hệ thống ghi Đã huỷ, nhắc hoàn tiền (UC-2.16) => KẾT THÚC
A13: Hệ thống ghi Đã huỷ, trả lượt mã, suất món và suất flash còn giữ => KẾT THÚC
```

```tuan-tu
ma: TT-2.14
tieu-de: TT-2.14 Xử lý đơn hàng: hoàn tất đơn (trừ kho, mời đánh giá)
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.14-xu-ly-don-hang.drawio
---
nv = actor: Nhân viên
frmQuanLyDonHang = boundary: frmQuanLyDonHang
ao = control: Admin\OrderController
OrderService = control: OrderService
InventoryService = control: InventoryService
tblOrders = entity: tblOrders
tblOrderStatusHistory = entity: tblOrderStatusHistory
tblStockMovements = entity: tblStockMovements
tblUsers = entity: tblUsers
1. nv -> frmQuanLyDonHang: Bấm "Hoàn tất" ở đơn
2. frmQuanLyDonHang -> ao: Gửi yêu cầu đổi trạng thái
3. ao -> OrderService: changeStatus(orderId, completed)
4. OrderService -> tblOrders: Khoá dòng đơn, đọc trạng thái, thanh toán
5. OrderService -> OrderService: Kiểm tra được phép sang Hoàn tất
6. OrderService -> tblOrders: Ghi Hoàn tất, cộng lượt bán; dùng suất flash còn giữ theo TT-6.4
7. OrderService -> tblOrderStatusHistory: Ghi lịch sử trạng thái
8. OrderService -> InventoryService: deductForOrder(orderId)
9. InventoryService -> tblStockMovements: Kiểm tra đơn đã trừ kho chưa
10. InventoryService -> tblStockMovements: Ghi phiếu xuất theo định mức, trừ tồn
11. InventoryService --> OrderService: Đã trừ kho
12. OrderService -> OrderService: Đơn gắn tài khoản: chưa cộng điểm, chờ đánh giá (UC-4.9, D-09)
13. OrderService -> tblUsers: Cộng tổng chi tiêu, xếp lại hạng
14. OrderService --> ao: Đơn đã hoàn tất
15. ao --> frmQuanLyDonHang: "Đã cập nhật trạng thái", gửi email (UC-2.12)
16. OrderService --> ao: Lỗi "Không thể chuyển đơn từ … sang …"
17. ao --> frmQuanLyDonHang: Hiển thị lỗi, tải lại đơn
khung alt 6-17: Trạng thái hợp lệ | else 16: Sai trạng thái / người khác đã bấm
ghi chú: Trạng thái, trừ kho và tổng chi tiêu nằm trong cùng một giao dịch; sau khi lưu xong mới gửi thư mời đánh giá (UC-2.12, UC-4.1); mỗi đơn chỉ trừ kho một lần. Đơn COD đi tài xế ngoài: bước 5 kiểm tra thêm nhân viên đã xác nhận nhận đủ tiền từ tài xế, bước 6 ghi thêm số tiền, người nhận và thời điểm nhận lên đơn (D-92). Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

### UC-2.15 Nhân viên xác nhận giao dịch

```use-case
ma: UC-2.15
tieu-de: UC-2.15 Nhân viên xác nhận giao dịch
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.15-nhan-vien-xac-nhan-giao-dich.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: nhs = Ngân hàng / SePay
uc chính: m = Xác nhận giao dịch
uc: u1 = Lọc đơn "chờ kiểm tra tiền"
uc: u2 = Xác nhận đã nhận tiền
uc: u3 = Gắn giao dịch chưa khớp vào đơn
nv -- m
nhs -- u3
m include u1
u2 extend m
u3 extend m
cta kế thừa nv
```

```dac-ta
ma: UC-2.15
---
Tên: Nhân viên xác nhận giao dịch
Tác nhân: Nhân viên, Chủ tiệm (Admin) (chính); Ngân hàng / SePay (phụ, giao dịch không tự khớp được)
Điều kiện đầu vào: Nhân viên đã đăng nhập; đơn chuyển khoản chưa được hệ thống tự khớp tiền (QR MoMo, khách ghi sai nội dung): khách đã báo "Tôi đã chuyển khoản" ở UC-2.5 nên đơn đang "chờ kiểm tra tiền", hoặc có giao dịch chưa khớp
Luồng chính:
1. Hệ thống báo trên thanh báo có đơn "chờ kiểm tra tiền" (khách đã báo ở UC-2.5, D-54)
2. Tác nhân lọc đơn "chờ kiểm tra tiền" hoặc mở từ thanh báo
3. Hệ thống hiển thị số tiền cần nhận, nội dung chuyển khoản (mã đơn), giờ khách báo
4. Tác nhân đối chiếu trong app ngân hàng / MoMo rồi bấm "Xác nhận đã nhận tiền"
5. Hệ thống đánh dấu đã thanh toán, ghi tên người xác nhận, chuyển đơn sang "Đã xác nhận"
6. Hệ thống gửi thư biên nhận (UC-2.8)
Luồng phụ:
- Luồng gắn giao dịch: ở trang Giao dịch chưa khớp (/admin/giao-dich), tác nhân chọn mã đơn cho giao dịch rồi bấm "Gắn"
- Giao dịch thiếu tiền: "Giao dịch chỉ có x, ít hơn số tiền của đơn"
- Giao dịch đã gắn: "đã được gắn với một đơn khác"
- Đơn đã huỷ: "không xác nhận thanh toán được"; tiền về cho đơn đã huỷ mở sự cố (UC-4.10)
Quy tắc:
- Một giao dịch chỉ gắn vào một đơn; số tiền giao dịch ≥ tiền đơn
- Khách đã báo chuyển thì đơn không tự huỷ sau 15 phút
Kết quả: Đơn được ghi đã thanh toán và sang "Đã xác nhận"; giao dịch gắn đúng một đơn
```

```hoat-dong
ma: HĐ-2.15
tieu-de: HĐ-2.15 Nhân viên xác nhận giao dịch
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.15-nhan-vien-xac-nhan-giao-dich.drawio
---
BẮT ĐẦU => R1
R1? Việc xác nhận bắt đầu từ đâu? => [Đơn chờ kiểm tra tiền (khách đã báo ở UC-2.5)] A3 ; [Giao dịch ngân hàng chưa khớp] A6
A3: Nhân viên lọc đơn "chờ kiểm tra tiền" hoặc mở từ thanh báo => A4
A4: Hệ thống hiện số tiền cần nhận, nội dung chuyển khoản, giờ khách báo => A5
A5: Nhân viên đối chiếu app ngân hàng / MoMo, bấm "Xác nhận đã nhận tiền" => R3
A6: Nhân viên mở trang Giao dịch chưa khớp, chọn mã đơn, bấm "Gắn" => R2
R2? Giao dịch có gắn được vào đơn không? => [Giao dịch đã gắn đơn khác] A7 ; [Giao dịch ít hơn tiền đơn] A8 ; [Chưa gắn, đủ tiền] R3
A7: Hệ thống báo "đã được gắn với một đơn khác" => A6
A8: Hệ thống báo "Giao dịch chỉ có x, ít hơn số tiền của đơn" => A6
R3? Đơn còn chờ thanh toán không? => [Đơn đã huỷ / đã thanh toán] A9 ; [Đơn đang chờ thanh toán] A10
A9: Hệ thống báo "không xác nhận thanh toán được"; tiền về cho đơn đã huỷ thì mở sự cố (UC-4.10) => KẾT THÚC
A10: Hệ thống ghi đã thanh toán, tên người xác nhận, chuyển đơn "Đã xác nhận" => A11
A11: Hệ thống gửi thư biên nhận (UC-2.8) => KẾT THÚC
```

```tuan-tu
ma: TT-2.15
tieu-de: TT-2.15 Nhân viên xác nhận giao dịch
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.15-nhan-vien-xac-nhan-giao-dich.drawio
---
nv = actor: Nhân viên
frmQuanLyDonHang = boundary: frmQuanLyDonHang
ao = control: Admin\OrderController
PaymentService = control: PaymentService
tblPayments = entity: tblPayments
tblOrders = entity: tblOrders
tblOrderStatusHistory = entity: tblOrderStatusHistory
MailService = control: MailService
1. nv -> frmQuanLyDonHang: Lọc đơn "chờ kiểm tra tiền", mở đơn
2. frmQuanLyDonHang -> ao: Yêu cầu chi tiết đơn
3. ao --> frmQuanLyDonHang: Số tiền, nội dung chuyển khoản, giờ khách báo
4. nv -> nv: Đối chiếu trong app ngân hàng / MoMo
5. nv -> frmQuanLyDonHang: Bấm "Xác nhận đã nhận tiền"
6. frmQuanLyDonHang -> ao: Gửi xác nhận
7. ao -> PaymentService: confirmManually(paymentId, staffId)
8. PaymentService -> tblPayments: Khoá dòng thanh toán, đọc trạng thái
9. PaymentService -> tblOrders: Đọc trạng thái đơn
10. PaymentService -> tblPayments: Ghi đã thanh toán, người xác nhận
11. PaymentService -> tblOrders: Chuyển đơn sang Đã xác nhận
12. PaymentService -> tblOrderStatusHistory: Ghi lịch sử "Đã nhận thanh toán"
13. PaymentService -> MailService: Xếp thư biên nhận (UC-2.8) sau khi lưu
14. PaymentService --> ao: Đã xác nhận
15. ao --> frmQuanLyDonHang: "Đã xác nhận thanh toán"
16. PaymentService --> ao: Lỗi: đơn đã huỷ / đã thanh toán
17. ao --> frmQuanLyDonHang: "không xác nhận thanh toán được"
khung alt 10-17: Đơn chưa huỷ, chưa thanh toán | else 16: Đơn đã huỷ / đã thanh toán
ghi chú: Gắn giao dịch chưa khớp (BankTransactionController::attach → PaymentService::attachBankTransaction) đi cùng đường: kiểm tra giao dịch chưa gắn và số tiền ≥ tiền đơn rồi ghi như trên. Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

### UC-2.16 Hoàn tiền, in hoá đơn

```use-case
ma: UC-2.16
tieu-de: UC-2.16 Hoàn tiền, in hoá đơn
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.16-hoan-tien-in-hoa-don.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Ghi nhận hoàn tiền
uc chính: m2 = In hoá đơn
uc: u1 = Kiểm tra và giữ hạn mức hoàn trước khi chi
uc: u2 = Xác nhận kết quả hoàn hoặc đối soát
uc: u3 = Mở hoá đơn khổ 80 mm
nv -- m
nv -- m2
m include u1
m include u2
m2 include u3
cta kế thừa nv
```

```dac-ta
ma: UC-2.16
---
Tên: Hoàn tiền, in hoá đơn
Tác nhân: Nhân viên, Chủ tiệm (Admin)
Điều kiện đầu vào: Nhân viên đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân mở đơn đã huỷ có khoản thu đã xác minh; hệ thống hiện số còn được hoàn theo sổ chung với UC-4.10 (D-86)
2. Tác nhân nhập khoản cần hoàn, hình thức và ghi chú. Hệ thống kiểm tra và giữ khoản dưới khoá theo đơn, cấp mã khoản hoàn trước khi chi
3. Người được phép chi xử lý khoản đã giữ đúng một lần bên ngoài hệ thống (ngân hàng, MoMo, tiền mặt)
4. Tác nhân xác nhận kết quả theo đúng mã khoản hoàn, kèm chứng từ hoặc tham chiếu nếu có
5. Hệ thống ghi "Đã hoàn" khi xác nhận thành công; ghi lịch sử và cập nhật tổng đã hoàn. Chỉ đánh dấu đơn hoàn toàn bộ khi tổng hoàn đủ số thực trả
6. In hoá đơn: tác nhân bấm "In hoá đơn", hệ thống mở trang hoá đơn khổ 80 mm và bật hộp thoại in
Luồng phụ:
- Tại bước 2, đơn chưa huỷ, chưa có khoản thu xác minh, hoặc số tiền không dương/vượt số còn được hoàn: báo lỗi, không giữ khoản và không chi
- Tại bước 4, chưa rõ kết quả: ghi "Chờ đối soát", vẫn giữ hạn mức, không chi lại. Nếu đối soát xác nhận chưa chi thì huỷ khoản giữ; nếu xác nhận thành công thì ghi "Đã hoàn". Xác nhận lặp không ghi sổ lần hai
Quy tắc:
- Hệ thống chỉ ghi sổ, không tự chuyển tiền
- Số còn được hoàn = số thực trả đã xác minh − đã hoàn − đang giữ (gồm chờ đối soát); tính chung UC-2.16 và UC-4.10 (D-86). Đơn đã huỷ: số thực trả tính cả tiền đã về tài khoản tiệm cho đơn mà chưa ghi nhận là thanh toán (D-93). Đơn sàn hoàn qua sàn, không chi thêm tại tiệm. Ghi chú tối đa 200 ký tự
- In được cho mọi trạng thái đơn; tên tiệm, số điện thoại, chân trang lấy từ cấu hình
Kết quả: Khoản hoàn được ghi theo kết quả thực tế trong sổ chung, hoặc hoá đơn được in
```

```hoat-dong
ma: HĐ-2.16
tieu-de: HĐ-2.16 Ghi nhận hoàn tiền
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.16-ghi-nhan-hoan-tien.drawio
---
BẮT ĐẦU => A1
A1: Tác nhân mở đơn đã huỷ, nhập khoản cần hoàn => R1
R1? Hệ thống giữ được khoản hợp lệ không? => [Giữ thành công] A2 ; [Không giữ được] A3
A3: Hệ thống báo không được chi; tác nhân kiểm tra lại => A1
A2: Một người nhận xử lý và chi theo mã khoản hoàn => R2
R2? Kết quả chi đã rõ chưa? => [Đã chi] A4 ; [Chưa chi] A5 ; [Chưa rõ] A6
A4: Hệ thống ghi Đã hoàn đúng một lần => KẾT THÚC
A5: Hệ thống huỷ khoản giữ sau xác nhận chưa chi => KẾT THÚC
A6: Hệ thống giữ khoản Chờ đối soát; không chi lại => R2
```

### UC-2.17 Phân công người giao

```use-case
ma: UC-2.17
tieu-de: UC-2.17 Phân công người giao
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.17-phan-cong-nguoi-giao.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Phân công người giao
uc: u1 = Xem người giao đang làm ca và số đơn đang cầm
uc: u2 = Kiểm tra giới hạn 3 đơn / người
uc: u3 = Đổi người giao
uc: u4 = Ghi nhật ký phân công
uc: u5 = Chuyển sang tài xế ngoài
nv -- m
m include u1
m include u2
m include u4
u3 extend m
u5 extend m
cta kế thừa nv
```

```dac-ta
ma: UC-2.17
---
Tên: Phân công người giao
Tác nhân: Nhân viên, Chủ tiệm (Admin). Người giao hàng không thao tác ở use case này, chỉ nhận đơn ở UC-2.18 (D-54)
Điều kiện đầu vào: Đơn giao tận nơi của web đang "Đang chuẩn bị"
Luồng chính:
1. Tác nhân mở đơn giao tận nơi đang chuẩn bị
2. Hệ thống liệt kê người giao đang làm ca kèm số đơn mỗi người đang cầm
3. Tác nhân chọn một người, bấm "Phân công"
4. Hệ thống kiểm tra người đó chưa đủ số đơn cho phép
5. Hệ thống ghi người giao vào đơn, ghi nhật ký
6. Đơn hiện trên trang Giao hàng của người giao (UC-2.18)
Luồng phụ:
- Tại bước 4, người giao đã đủ 3 đơn: "Người này đang giao đủ số đơn cho phép."
- Trước khi người giao lấy hàng, tác nhân đổi được sang người khác; đã lấy hàng thì không đổi được nữa
- Không có ai làm ca: tiệm đặt một tài xế ngoài (Grab, ShopeeFood, Be…); tác nhân chọn hãng (bắt buộc), ghi tên tài xế, số điện thoại và phí thuê (bổ sung, sửa được cho tới trước khi đơn hoàn tất), bấm "Chuyển sang tài xế ngoài"; hệ thống ghi đơn đi tài xế ngoài và ghi nhật ký. Đang có người giao làm ca thì báo "Đang có người giao làm ca. Hãy phân công cho người giao của quán." (D-92)
- Đơn đi tài xế ngoài: tài xế không có tài khoản nên nhân viên bấm các bước giao thay ở trang quản trị (UC-2.14); đơn COD thì tài xế thu hộ rồi đưa tiền cho quầy, nhân viên phải xác nhận số tiền đã nhận khi hoàn tất đơn
Quy tắc:
- Chỉ đơn giao tận nơi của web cần phân công; đơn đến lấy và đơn sàn không cần (D-05)
- Đơn chưa có người giao thì không sang "Đang giao" được
- Mỗi người giao cầm tối đa 3 đơn chưa giao xong (D-25)
- Mọi lần phân công / đổi người được ghi nhật ký
- Tài xế ngoài lưu trên đơn (`orders.external_carrier`, `external_driver_name`, `external_driver_phone`) và trên từng lượt giao (`delivery_assignments.carrier`, `driver_name`, `driver_phone`, `driver_fee`); phí thuê tài xế (`orders.external_driver_fee`) là chi phí của tiệm, không cộng vào tổng tiền của khách (D-92)
- Tiền COD tài xế ngoài thu hộ về thẳng quầy (`orders.cod_received_amount`, `cod_received_by`, `cod_received_at`), không qua bàn giao tiền COD (UC-2.20)
Kết quả: Đơn có đúng một người giao của quán hoặc một tài xế ngoài; người giao của quán thấy đơn trên trang Giao hàng
```

### UC-2.18 Nhận và giao đơn

```use-case
ma: UC-2.18
tieu-de: UC-2.18 Nhận và giao đơn
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.18-nhan-va-giao-don.drawio
---
tác nhân trái: ngh = Người giao hàng
tác nhân phải: kh = Khách hàng
uc chính: m = Nhận và giao đơn
uc: u1 = Xem đơn được phân công
uc: u2 = Báo đã lấy hàng
uc: u3 = Báo giao thất bại kèm lý do
uc: u4 = Nhắc nộp tiền khi giữ quá 2.000.000đ
uc: u5 = Báo giao thành công, xác nhận thu COD
ngh -- m
kh -- u5
m include u1
m include u2
u5 extend m
u3 extend m
u4 extend m
```

```dac-ta
ma: UC-2.18
---
Tên: Nhận và giao đơn
Tác nhân: Người giao hàng; phụ: Khách hàng
Điều kiện đầu vào: Người giao đã đăng nhập; đơn đã được phân công cho người này (UC-2.17)
Luồng chính:
1. Tác nhân vào trang Giao hàng (/giao-hang), chỉ thấy đơn được phân công cho mình
2. Hệ thống hiển thị tên khách, địa chỉ, nút gọi điện, nút mở bản đồ, số tiền phải thu (hoặc "Đã thanh toán")
3. Tác nhân bấm "Đã lấy hàng"; đơn sang "Đang giao", trang đơn của khách hiện tên và số điện thoại người giao
4. Tác nhân giao tới khách
5. Tác nhân bấm "Giao thành công"; đơn COD phải xác nhận đã thu đủ số tiền
6. Hệ thống chuyển đơn sang "Hoàn tất", ghi tiền COD vào phần người giao đang giữ
Luồng phụ:
- Tại bước 5, không giao được: tác nhân bấm "Giao thất bại", chọn lý do; đơn sang "Giao thất bại" (UC-2.19)
- Mở đơn của người khác: "Không tìm thấy đơn."
- Bấm hai lần "Giao thành công": lần sau bị bỏ qua
- Tiền COD đang giữ vượt 2.000.000đ: hệ thống nhắc nộp tiền ở quầy (UC-2.20)
Quy tắc:
- Người giao chỉ xem và thao tác đơn của mình, không vào trang quản trị, không xem doanh thu
- Lý do thất bại: không liên lạc được, khách từ chối nhận, sai địa chỉ, khác (phải ghi rõ)
- Mỗi nút chỉ có tác dụng một lần; mọi thao tác ghi nhật ký kèm thời điểm
- Ngưỡng 2.000.000đ D-25
Kết quả: Đơn Hoàn tất (tiền COD ghi cho người giao) hoặc Giao thất bại kèm lý do
```

```hoat-dong
ma: HĐ-2.18
tieu-de: HĐ-2.18 Nhận và giao đơn
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.18-nhan-va-giao-don.drawio
---
BẮT ĐẦU => A1
A1: Nhân viên phân công đơn cho người giao (UC-2.17) => A2
A2: Người giao mở trang Giao hàng, xem đơn của mình => A3
A3: Người giao bấm "Đã lấy hàng" => A4
A4: Hệ thống chuyển "Đang giao", báo khách tên, số điện thoại người giao => A5
A5: Người giao đến địa chỉ, gọi khách => R1
R1? Khách có nhận hàng không? => [Nhận hàng] R2 ; [Không liên lạc được / từ chối / sai địa chỉ] A10
R2? Đơn đã thanh toán chưa? => [Đơn COD] A6 ; [Đã thanh toán] A7
A6: Người giao thu đủ tiền, xác nhận đã thu => A7
A7: Người giao bấm "Giao thành công" => A8
A8: Hệ thống ghi Hoàn tất, cộng tiền COD người giao đang giữ => R3
R3? Tiền COD đang giữ có vượt 2.000.000đ không? => [Vượt 2.000.000đ] A9 ; [Chưa vượt 2.000.000đ] KẾT THÚC
A9: Hệ thống nhắc nộp tiền ở quầy (UC-2.20) => KẾT THÚC
A10: Người giao bấm "Giao thất bại", chọn lý do => A11
A11: Hệ thống ghi Giao thất bại; nhân viên xử lý ở UC-2.19, mở sự cố (UC-4.10) => KẾT THÚC
```

```tuan-tu
ma: TT-2.18
tieu-de: TT-2.18 Nhận và giao đơn
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.18-nhan-va-giao-don.drawio
---
ngh = actor: Người giao hàng
frmGiaoHang = boundary: frmGiaoHang
DeliveryController = control: DeliveryController
DeliveryService = control: DeliveryService
OrderService = control: OrderService
IncidentService = control: IncidentService
tblOrders = entity: tblOrders
tblOrderStatusHistory = entity: tblOrderStatusHistory
1. ngh -> frmGiaoHang: Mở trang Giao hàng
2. frmGiaoHang -> DeliveryController: Yêu cầu đơn được phân công
3. DeliveryController -> DeliveryService: myOrders(shipperId)
4. DeliveryService -> tblOrders: Lấy đơn phân công cho người giao này
5. DeliveryController --> frmGiaoHang: Tên khách, địa chỉ, nút gọi, nút bản đồ, số tiền phải thu
6. ngh -> frmGiaoHang: Bấm "Đã lấy hàng"
7. frmGiaoHang -> DeliveryController: Gửi "Đã lấy hàng"
8. DeliveryController -> DeliveryService: pickUp(orderId, shipperId)
9. DeliveryService -> tblOrders: Kiểm tra đơn của mình, chuyển "Đang giao"
10. DeliveryService -> tblOrderStatusHistory: Ghi lịch sử "Đang giao"; khách thấy tên, số điện thoại người giao
11. ngh -> frmGiaoHang: Giao tới khách, bấm "Giao thành công" (COD: đã thu đủ)
12. frmGiaoHang -> DeliveryController: Gửi "Giao thành công"
13. DeliveryController -> DeliveryService: complete(orderId, shipperId, daThuDu)
14. DeliveryService -> tblOrders: Khoá dòng đơn, kiểm tra còn "Đang giao"
15. DeliveryService -> OrderService: changeStatus(orderId, completed) như TT-2.14
16. DeliveryService -> tblOrders: Đơn COD: ghi tiền vào phần người giao đang giữ
17. DeliveryService -> tblOrders: Tính tổng tiền COD người giao đang giữ
18. DeliveryController --> frmGiaoHang: Nhắc nộp tiền ở quầy (UC-2.20)
19. DeliveryController --> frmGiaoHang: "Giao thành công"
20. ngh -> frmGiaoHang: Bấm "Giao thất bại", chọn lý do
21. frmGiaoHang -> DeliveryController: Gửi "Giao thất bại" kèm lý do
22. DeliveryController -> DeliveryService: fail(orderId, shipperId, lyDo)
23. DeliveryService -> tblOrders: Ghi "Giao thất bại" kèm lý do
24. DeliveryService -> tblOrderStatusHistory: Ghi lịch sử "Giao thất bại"
25. DeliveryService -> IncidentService: Mở sự cố "Giao thất bại" (UC-4.10)
26. DeliveryController --> frmGiaoHang: "Đã ghi giao thất bại"; nhân viên xử lý ở UC-2.19
khung alt 11-26: Khách nhận hàng | else 20: Không liên lạc được / từ chối / sai địa chỉ
khung opt 16-16: Đơn COD
khung opt 18-18: Tiền COD đang giữ vượt 2.000.000đ (D-25)
ghi chú: Người giao chỉ thấy và thao tác đơn của mình; mở đơn của người khác: "Không tìm thấy đơn.". Mỗi nút chỉ có tác dụng một lần: bấm "Giao thành công" lần hai thì bước 14 thấy đơn không còn "Đang giao" và bỏ qua. Hoàn tất đơn (trừ kho, ghi lịch sử, cộng tổng chi tiêu) đi đúng đường TT-2.14. Lý do thất bại "Khác" phải ghi rõ. Lỗi ghi CSDL: xem TT-MAU.
```

### UC-2.19 Xử lý đơn giao thất bại

```use-case
ma: UC-2.19
tieu-de: UC-2.19 Xử lý đơn giao thất bại
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.19-xu-ly-don-giao-that-bai.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
tác nhân phải: ngh = Người giao hàng
uc chính: m = Xử lý đơn giao thất bại
uc: u1 = Giao lại (về Đang chuẩn bị)
uc: u2 = Kết thúc đơn kèm lý do
uc: u3 = Ghi 1 lần bom hàng (lỗi do khách)
uc: u4 = Tạo sự cố "Giao thất bại" (UC-4.10)
uc: u5 = Gọi khách xác nhận
uc: u6 = Hoàn tiền (UC-2.16)
nv -- m
kh -- u5
ngh -- m
m include u5
m include u4
u1 extend m
u2 extend m
u3 extend u2
u6 extend u2
cta kế thừa nv
```

```dac-ta
ma: UC-2.19
---
Tên: Xử lý đơn giao thất bại
Tác nhân: Nhân viên, Chủ tiệm (Admin) (chính); phụ: Người giao hàng, Khách hàng
Điều kiện đầu vào: Đơn đang ở "Giao thất bại" kèm lý do người giao ghi (UC-2.18)
Luồng chính:
1. Hệ thống hiện đơn "Giao thất bại" ở đầu danh sách đơn kèm lý do
2. Tác nhân gọi khách xác nhận còn nhận đơn hay không
3. Khách vẫn nhận: tác nhân bấm "Giao lại"
4. Hệ thống kiểm tra số lần giao lại, đưa đơn về "Đang chuẩn bị" để phân công lại (UC-2.17)
5. Hệ thống tạo sự cố "Giao thất bại" (UC-4.10) để theo dõi
Luồng phụ:
- Tại bước 3, khách từ chối nhận, không liên lạc được hoặc đã hết lượt giao lại: tác nhân bấm "Kết thúc đơn", nhập lý do; đơn "Đã huỷ", trả riêng lượt mã, suất món và suất flash còn giữ (D-88); khách đã trả tiền thì sang hoàn tiền (UC-2.16)
- Tại bước 3, khi kết thúc đơn, tác nhân chọn lỗi do khách hay không: lỗi do khách (từ chối nhận đơn COD, không liên lạc được dù số điện thoại đúng) thì hệ thống ghi 1 lần bom hàng vào tài khoản khách kèm lý do; lỗi do tiệm hoặc người giao thì không ghi (D-42, D-74)
- Tại bước 4, đã giao lại đủ 2 lần: chỉ còn "Kết thúc đơn"
- Khách đổi địa chỉ: tác nhân sửa địa chỉ trước khi giao lại; khác khu vực: đơn chưa thanh toán thì tính lại phí giao và tổng tiền; đơn đã thanh toán thì giữ nguyên tổng tiền của khách, phần phí giao tăng thêm tiệm chịu và được ghi riêng trên đơn (`orders.extra_shipping_cost`) (D-92)
- Món đã làm mà đơn kết thúc (bom hàng, hàng hỏng khi quay về): tiệm chịu, hệ thống không tự điều chỉnh kho; chênh lệch được xử lý khi kiểm kho (UC-5.6) (D-92)
Quy tắc:
- Lý do kết thúc bắt buộc 3–200 ký tự
- Mỗi đơn giao lại tối đa 2 lần (D-25)
- Chỉ ghi bom hàng khi xác định lỗi do khách, mỗi đơn tối đa một lần (D-74); khách bom hàng từ 2 lần trở lên thì lần sau bắt buộc trả trước (D-25)
- Mọi đơn giao thất bại đều mở sự cố ở UC-4.10 (D-44)
Kết quả: Đơn được giao lại hoặc kết thúc; sự cố được ghi để theo dõi; lần bom hàng (nếu có) được ghi vào tài khoản khách
```

```hoat-dong
ma: HĐ-2.19
tieu-de: HĐ-2.19 Xử lý đơn giao thất bại
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.19-xu-ly-don-giao-that-bai.drawio
---
BẮT ĐẦU => A1
A1: Hệ thống đưa đơn "Giao thất bại" lên đầu danh sách, kèm lý do => A2
A2: Hệ thống mở sự cố "Giao thất bại" (UC-4.10) => A3
A3: Nhân viên gọi khách xác nhận => R1
R1? Khách còn nhận đơn không? => [Khách còn nhận] R2 ; [Từ chối / không liên lạc được] A7
R2? Đơn còn lượt giao lại không (tối đa 2)? => [Còn lượt] R3 ; [Hết lượt] A7
R3? Khách có đổi địa chỉ không? => [Đổi địa chỉ] A4 ; [Giữ địa chỉ] A5
A4: Nhân viên sửa địa chỉ; khác khu vực: đơn chưa trả tiền thì tính lại phí giao, đơn đã trả tiền thì tiệm chịu phần chênh => A5
A5: Nhân viên bấm "Giao lại": đơn về "Đang chuẩn bị" => A6
A6: Nhân viên phân công lại người giao (UC-2.17) => KẾT THÚC
A7: Nhân viên bấm "Kết thúc đơn", nhập lý do => A8
A8: Hệ thống huỷ, trả lượt mã, suất món và suất flash còn giữ; ghi bom hàng nếu lỗi do khách (D-74, D-88) => R4
R4? Khách đã trả tiền chưa? => [Khách đã trả tiền] A9 ; [Khách chưa trả tiền] KẾT THÚC
A9: Chuyển sang hoàn tiền (UC-2.16) => KẾT THÚC
```

```tuan-tu
ma: TT-2.19
tieu-de: TT-2.19 Xử lý đơn giao thất bại
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.19-xu-ly-don-giao-that-bai.drawio
---
nv = actor: Nhân viên
frmQuanLyDonHang = boundary: frmQuanLyDonHang
ao = control: Admin\OrderController
OrderService = control: OrderService
PricingService = control: PricingService
tblOrders = entity: tblOrders
tblProducts = entity: tblProducts
tblCoupons = entity: tblCoupons
tblOrderStatusHistory = entity: tblOrderStatusHistory
tblUsers = entity: tblUsers
1. nv -> frmQuanLyDonHang: Mở danh sách đơn
2. frmQuanLyDonHang -> ao: Yêu cầu danh sách đơn
3. ao -> OrderService: list(boLoc)
4. OrderService -> tblOrders: Lấy đơn, đưa "Giao thất bại" lên đầu kèm lý do
5. ao --> frmQuanLyDonHang: Danh sách, đơn giao thất bại ở đầu
6. nv -> nv: Gọi khách xác nhận còn nhận đơn không
7. nv -> frmQuanLyDonHang: Sửa địa chỉ nếu khách đổi, bấm "Giao lại"
8. frmQuanLyDonHang -> ao: Gửi "Giao lại" + mã CSRF
9. ao -> OrderService: redeliver(orderId, diaChiMoi)
10. OrderService -> tblOrders: Khoá dòng đơn, kiểm tra còn lượt giao lại (tối đa 2)
11. OrderService -> PricingService: Tính lại phí giao theo khu vực mới
12. OrderService -> tblOrders: Ghi địa chỉ, phí giao (đơn đã trả tiền: ghi phí phát sinh tiệm chịu); tăng số lần giao lại; về "Đang chuẩn bị"
13. OrderService -> tblOrderStatusHistory: Ghi lịch sử "Giao lại"
14. ao --> frmQuanLyDonHang: Đơn về "Đang chuẩn bị", chờ phân công lại (UC-2.17)
15. nv -> frmQuanLyDonHang: Bấm "Kết thúc đơn", nhập lý do
16. frmQuanLyDonHang -> ao: Gửi "Kết thúc đơn", lý do, kết quả liên hệ, lỗi do khách hay không + mã CSRF
17. ao -> OrderService: endFailedDelivery(orderId, lyDo, ketQuaLienHe)
18. OrderService -> tblOrders: Ghi "Đã huỷ" kèm lý do
19. OrderService -> tblProducts: Trả suất món; trả riêng suất flash còn giữ theo TT-6.4 (D-88)
20. OrderService -> tblCoupons: Trả lượt mã giảm giá
21. OrderService -> tblOrderStatusHistory: Ghi lịch sử "Kết thúc đơn"
22. OrderService -> tblUsers: Ghi 1 lần bom hàng kèm lý do vào tài khoản khách (D-74)
23. ao --> frmQuanLyDonHang: "Đã kết thúc đơn"; khách đã trả tiền thì chuyển sang hoàn tiền (UC-2.16)
khung alt 7-23: Khách còn nhận, còn lượt giao lại | else 15: Khách từ chối / không liên lạc được / hết lượt
khung opt 11-11: Đổi địa chỉ sang khu vực khác
khung opt 22-22: Nhân viên xác định lỗi do khách (D-74)
ghi chú: Sự cố "Giao thất bại" (UC-4.10) đã được mở lúc người giao báo thất bại (TT-2.18), mọi đơn giao thất bại đều có sự cố (D-44). Đã giao lại đủ 2 lần thì trang chỉ còn nút "Kết thúc đơn" (D-25). Lý do kết thúc 3–200 ký tự, sai thì báo ngay ở form. Khách bom hàng từ 2 lần trở lên thì lần sau bắt buộc trả trước (D-25). Đổi sang khu vực khác: đơn chưa thanh toán thì tính lại phí giao và tổng tiền; đơn đã thanh toán thì giữ nguyên tổng tiền của khách, phần phí giao tăng thêm ghi vào extra_shipping_cost do tiệm chịu (D-92). Món đã làm mà đơn kết thúc: tiệm chịu, không tự điều chỉnh kho, chênh lệch xử lý khi kiểm kho (UC-5.6) (D-92). Lỗi ghi CSDL: xem TT-MAU.
```

### UC-2.20 Bàn giao tiền COD

```use-case
ma: UC-2.20
tieu-de: UC-2.20 Bàn giao tiền COD
tep: QT-2-ban-hang-online/so-do-use-case/UC-2.20-ban-giao-tien-cod.drawio
---
tác nhân trái: ngh = Người giao hàng
tác nhân trái: nv = Nhân viên
tác nhân phải: cta = Chủ tiệm (Admin)
uc chính: m = Bàn giao tiền COD
uc: u1 = Liệt kê đơn COD chưa bàn giao
uc: u2 = Nhập số tiền thực nhận
uc: u3 = Ghi chênh lệch và lý do
uc: u4 = Xem lịch sử bàn giao, tiền còn treo
ngh -- m
nv -- m
cta -- u4
m include u1
m include u2
u3 extend u2
```

```dac-ta
ma: UC-2.20
---
Tên: Bàn giao tiền COD
Tác nhân: Người giao hàng, Nhân viên; phụ: Chủ tiệm (Admin)
Điều kiện đầu vào: Người giao đang giữ tiền của các đơn COD đã giao thành công
Luồng chính:
1. Cuối ca người giao mang tiền về quầy
2. Nhân viên mở trang Tiền COD, chọn người giao
3. Hệ thống liệt kê các đơn COD đã giao xong mà chưa bàn giao và tổng tiền
4. Nhân viên đếm tiền, nhập số tiền thực nhận, bấm "Đã nhận"
5. Hệ thống kiểm tra các đơn chưa được bàn giao
6. Hệ thống ghi phiếu bàn giao (người nhận, thời điểm); các đơn sang "Đã bàn giao"
7. Chủ tiệm xem lịch sử bàn giao và số tiền còn treo ở trang Thống kê (UC-7.5)
Luồng phụ:
- Tại bước 5, hai nhân viên cùng bấm cho một người: lần sau báo "Các đơn này đã được bàn giao."
- Tại bước 4, tiền thiếu / thừa: bắt buộc ghi lý do chênh lệch (hệ thống tự tính số chênh lệch); phiếu lệch tiền thì hệ thống tự mở sự cố "Lệch tiền COD người giao nộp" ở UC-4.10 để tiệm đối chiếu; thiếu thì chủ tiệm xử lý sau (D-92)
- Người giao nghỉ việc còn giữ tiền: không khoá được tài khoản cho tới khi bàn giao hết
Quy tắc:
- Mỗi đơn chỉ bàn giao một lần (cod_handover_orders)
- Đơn COD tính là đã thanh toán khi người giao báo giao thành công; tiền chỉ về quỹ khi quầy bấm "Đã nhận"
- Đơn COD đi tài xế ngoài không vào trang Tiền COD: quầy nhận tiền trực tiếp từ tài xế khi hoàn tất đơn (UC-2.14, UC-2.17)
Kết quả: Tiền COD được nhận về quầy, mỗi đơn bàn giao đúng một lần, chênh lệch có lý do
```

```hoat-dong
ma: HĐ-2.20
tieu-de: HĐ-2.20 Bàn giao tiền COD
tep: QT-2-ban-hang-online/so-do-hoat-dong/HD-2.20-ban-giao-tien-cod.drawio
---
BẮT ĐẦU => A1
A1: Người giao mang tiền COD về quầy cuối ca => A2
A2: Nhân viên mở trang Tiền COD, chọn người giao => A3
A3: Hệ thống liệt kê đơn COD đã giao xong chưa bàn giao và tổng tiền => A4
A4: Nhân viên đếm tiền, nhập số tiền thực nhận => R1
R1? Tiền thực nhận có bằng tổng phải nộp không? => [Thiếu hoặc thừa tiền] A5 ; [Đủ tiền] A6
A5: Nhân viên ghi số chênh lệch và lý do => A6
A6: Nhân viên bấm "Đã nhận" => R2
R2? Các đơn còn chưa bàn giao không? => [Có đơn vừa được bàn giao] A7 ; [Mọi đơn chưa bàn giao] A8
A7: Hệ thống báo "Các đơn này đã được bàn giao." => KẾT THÚC
A8: Hệ thống ghi phiếu bàn giao (người nhận, thời điểm, chênh lệch); các đơn sang "Đã bàn giao" => A9
A9: Hệ thống báo "Đã nhận tiền COD", in phiếu => R3
R3? Phiếu có lệch tiền không? => [Phiếu lệch tiền] A10 ; [Không lệch] KẾT THÚC
A10: Hệ thống mở sự cố lệch tiền COD (UC-4.10); thiếu thì chủ tiệm xem tiền còn treo ở trang Thống kê (UC-7.5), xử lý sau => KẾT THÚC
```

```tuan-tu
ma: TT-2.20
tieu-de: TT-2.20 Bàn giao tiền COD
tep: QT-2-ban-hang-online/so-do-tuan-tu/TT-2.20-ban-giao-tien-cod.drawio
---
nv = actor: Nhân viên
frmTienCOD = boundary: frmTienCOD
ac = control: Admin\CodHandoverController
CodHandoverService = control: CodHandoverService
tblOrders = entity: tblOrders
tblCodHandovers = entity: tblCodHandovers
tblCodHandoverOrders = entity: tblCodHandoverOrders
1. nv -> frmTienCOD: Mở trang Tiền COD, chọn người giao
2. frmTienCOD -> ac: Yêu cầu đơn chưa bàn giao
3. ac -> CodHandoverService: pending(shipperId)
4. CodHandoverService -> tblOrders: Lấy đơn COD đã giao xong của người giao
5. CodHandoverService -> tblCodHandoverOrders: Loại các đơn đã có phiếu bàn giao
6. CodHandoverService --> ac: Danh sách đơn, tổng tiền
7. ac --> frmTienCOD: Hiển thị danh sách, tổng tiền
8. nv -> frmTienCOD: Nhập số tiền thực nhận (và lý do nếu lệch), bấm "Đã nhận"
9. frmTienCOD -> ac: Gửi bàn giao (danh sách mã đơn)
10. ac -> CodHandoverService: handover(shipperId, orderIds, amount, note)
11. CodHandoverService -> tblCodHandoverOrders: Khoá, kiểm tra từng đơn chưa có trong phiếu nào
12. CodHandoverService -> CodHandoverService: Tính chênh lệch = thực nhận − tổng phải nộp
13. CodHandoverService -> tblCodHandovers: Ghi phiếu: người giao, người nhận, thời điểm, chênh lệch
14. CodHandoverService -> tblCodHandoverOrders: Ghi từng đơn vào phiếu (mã đơn duy nhất)
15. CodHandoverService --> ac: Phiếu bàn giao
16. ac --> frmTienCOD: "Đã nhận tiền COD", in phiếu
17. CodHandoverService --> ac: Lỗi: đơn đã bàn giao
18. ac --> frmTienCOD: "Các đơn này đã được bàn giao."
khung alt 12-18: Mọi đơn chưa bàn giao | else 17: Có đơn đã bàn giao (người khác vừa bấm)
khung opt 12-12: Lệch tiền
ghi chú: Phiếu lệch tiền (thiếu hoặc thừa): sau bước 14 hệ thống tự mở sự cố "Lệch tiền COD người giao nộp" (UC-4.10). Khoá duy nhất trên mã đơn ở tblCodHandoverOrders bảo đảm mỗi đơn bàn giao đúng một lần. Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

## QT-3 Bán tại quầy và kênh sàn

> **QT-3 Bán tại quầy và kênh sàn đã CHỐT (D-53, 07/12/2026; sửa có mở khoá ở D-67, D-92).** Không sửa nội dung QT-3: luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case. Chỉ được **nối dây cho gọn**: đổi thứ tự khai báo dòng / thứ tự nhánh trong khối sơ đồ (không đổi đích, nhãn hay câu chữ) để bớt đường cắt, nhãn đè, rồi vẽ lại. Muốn đổi nội dung phải được người chốt đồng ý và ghi quyết định D-xx mới mở khoá trước. Xem `QUY-TAC.md` mục 0.

**Mục đích:** Ghi nhận doanh thu ngoài website: khách mua trực tiếp và đơn từ các sàn giao đồ ăn.  
**Tác nhân:** Nhân viên, Chủ tiệm (Admin) · Hệ thống sàn (GrabFood, ShopeeFood) (gửi đơn qua API)

**Các bước của quy trình** (sơ đồ HĐQT-3 bên dưới):

1. Khách đến quầy: khách có tài khoản và muốn tích điểm thì nhân viên tìm theo số điện thoại và gắn vào đơn; không tìm thấy (kể cả tài khoản chưa nhập số điện thoại) thì bán như khách lẻ, không cộng điểm (UC-3.1, D-52). Tài khoản ở quầy chỉ dùng để tích điểm: ở quầy không áp khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm. Khách muốn dùng ưu đãi hoặc đổi điểm lấy quà thì quét mã QR ở quầy, tự đặt trên web, chọn "Tại quán" (UC-2.3) (D-28).
2. Nhân viên chọn món, có thể mở nhiều đơn cùng lúc cho nhiều khách, thu tiền, in hoá đơn; đơn ghi nhận là hoàn tất ngay, trừ kho; đơn có gắn tài khoản thì cộng điểm theo cách tính chủ tiệm chọn (UC-7.4).
3. Đơn từ sàn GrabFood / ShopeeFood: tự về hệ thống qua API của sàn, hệ thống xác thực đơn rồi tạo đơn (UC-3.3; bản đồ án dùng sàn giả lập); nhân viên làm món. Sàn huỷ đơn trước khi tài xế lấy món thì hệ thống huỷ đơn; tài xế sàn đến lấy thì nhân viên bấm "Đã giao tài xế", đơn hoàn tất, trừ kho. Khi chưa kết nối API, nhân viên ghi tay đơn sàn kèm mã đơn sàn (UC-3.1), đơn lưu là hoàn tất ngay.
4. Cuối ngày chủ tiệm nhập tổng kết doanh thu từng sàn và phí sàn; hệ thống so với các đơn sàn đã ghi và tiền sàn trả; lệch thì chủ tiệm kiểm tra, sửa số hoặc ghi tay đơn còn thiếu (UC-3.2).

**Điểm rẽ nhánh cần thể hiện:** Khách muốn dùng ưu đãi / đổi quà → tự đặt trên web "Tại quán". · Khách chưa có tài khoản, tài khoản chưa có số điện thoại, hoặc không tích điểm. · Mã đơn sàn bị nhập trùng. · Sàn huỷ đơn trước khi tài xế lấy món. · Số tổng kết lệch với đơn đã ghi.

### HĐQT-3 Sơ đồ hoạt động cấp quy trình

```hoat-dong
ma: HĐQT-3
tieu-de: HĐQT-3 Bán tại quầy và kênh sàn
tep: QT-3-ban-tai-quay-va-kenh-san/HDQT-3-ban-tai-quay-va-kenh-san.drawio
---
BẮT ĐẦU => A1
A1: Có đơn ngoài website => R1
R1? Đơn đến từ đâu? => [Khách đến quầy] R2 ; [Đơn từ sàn] R4
R2? Khách có muốn dùng ưu đãi / đổi quà không? => [Muốn dùng ưu đãi / đổi quà] A2 ; [Mua thường] A3
A2: Khách quét mã QR, tự đặt trên website hình thức "Tại quán" (UC-2.3) => KẾT THÚC
A3: Nhân viên mở tab đơn, nhập số điện thoại nếu khách muốn tích điểm => R3
R3? Có tìm thấy tài khoản khách theo số điện thoại không? => [Tìm thấy tài khoản] A4 ; [Không tìm thấy / bị khoá / không tích điểm] A5
A4: Nhân viên gắn tài khoản để tích điểm (không áp ưu đãi) => A6
A5: Nhân viên bán như khách lẻ, không cộng điểm => A6
A6: Nhân viên chọn món, thu tiền, bấm Lưu đơn (UC-3.1) => A11
R4? Sàn đã kết nối API chưa? => [Chưa kết nối] A9 ; [Đã kết nối API / sàn giả lập] A7
A7: Hệ thống nhận đơn qua API, xác thực đơn, tạo đơn (UC-3.3) => A8
A8: Nhân viên làm món => R7
R7? Sàn có huỷ đơn trước khi tài xế lấy món không? => [Sàn huỷ đơn] A14 ; [Tài xế đến lấy món] A15
A14: Hệ thống huỷ đơn, nhân viên dừng làm món (UC-3.3) => KẾT THÚC
A15: Nhân viên bấm "Đã giao tài xế" (UC-3.3) => A11
A9: Nhân viên ghi tay đơn sàn kèm mã đơn sàn (UC-3.1) => R5
R5? Mã đơn sàn đã được ghi chưa? => [Mã đơn sàn đã ghi] A10 ; [Mã đơn sàn chưa ghi] A11
A10: Hệ thống báo mã đơn sàn đã được ghi, giữ đơn đang soạn để nhân viên sửa (D-67) => A9
A11: Hệ thống ghi đơn Hoàn tất, trừ kho; đơn quầy gắn tài khoản thì cộng điểm => A12
A12: Cuối ngày chủ tiệm nhập tổng kết từng sàn (UC-3.2) => R6
R6? Số tổng kết có khớp đơn đã ghi và tiền sàn trả không? => [Số tổng kết lệch] A13 ; [Số tổng kết khớp] KẾT THÚC
A13: Hệ thống báo chênh lệch; chủ tiệm kiểm tra, sửa số hoặc ghi tay đơn còn thiếu (UC-3.2) => KẾT THÚC
```

### SĐUC-QT3 Sơ đồ use case tổng

```use-case
ma: SĐUC-QT3
tieu-de: SĐUC-QT3 Bán tại quầy và kênh sàn
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-use-case/SDUC-QT3-tong-ban-tai-quay-va-kenh-san.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: htsg = Hệ thống sàn (GrabFood, ShopeeFood)
uc: u1 = UC-3.1 Bán tại quầy
uc: u2 = UC-3.2 Nhập tổng kết doanh thu sàn
uc: u4 = UC-3.3 Nhận đơn từ sàn tự động
uc: u3 = Gắn tài khoản khách để tích điểm
uc: u5 = Ghép tay món sàn chưa gắn
uc: u6 = Tính tiền nhận, đối chiếu đơn đã ghi
nv -- u1
cta -- u2
nv -- u4
htsg -- u4
u3 extend u1
u2 include u6
u5 extend u4
cta kế thừa nv
```

### UC-3.1 Bán tại quầy

```use-case
ma: UC-3.1
tieu-de: UC-3.1 Bán tại quầy
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-use-case/UC-3.1-ban-tai-quay.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Bán tại quầy
uc: u1 = Gắn tài khoản khách để tích điểm
uc: u2 = Tính tiền ở máy chủ
uc: u3 = Mở nhiều đơn cùng lúc
uc: u4 = Ghi tay đơn sàn kèm mã đơn sàn
uc: u5 = In hoá đơn
nv -- m
u1 extend m
m include u2
u3 extend m
u4 extend m
u5 extend m
cta kế thừa nv
```

```dac-ta
ma: UC-3.1
---
Tên: Bán tại quầy
Tác nhân: Nhân viên, Chủ tiệm (Admin) (chính); khách mua trực tiếp, tài xế sàn (phụ, không thao tác trên hệ thống)
Điều kiện đầu vào: Nhân viên đã đăng nhập trang quản trị; thực đơn có món đang bán
Luồng chính:
1. Tác nhân mở màn hình Bán hàng (/admin/ban-hang), chọn hoặc mở một tab đơn (Đơn 1, Bàn 3…)
2. Khách có tài khoản và muốn tích điểm: tác nhân nhập số điện thoại khách
3. Hệ thống tìm tài khoản khách hàng theo số điện thoại và hiển thị:
   a. Tên khách
   b. Email (che bớt)
   c. Số điểm hiện có
4. Tác nhân bấm "Gắn khách"; tài khoản chỉ dùng để tích điểm, không áp ưu đãi hạng, mã giảm giá hay mã đổi điểm
5. Tác nhân chọn kênh bán (Tại quầy hoặc một sàn), bấm món, chọn tuỳ chọn và số lượng
6. Hệ thống tính lại tiền ở máy chủ theo giá niêm yết sau mỗi thay đổi
7. Tác nhân thu tiền và bấm "Lưu đơn"
8. Hệ thống kiểm tra lại món và giới hạn
9. Hệ thống tạo đơn ở trạng thái Hoàn tất, trừ kho theo định mức; đơn có gắn tài khoản thì cộng điểm theo cách tính đang cấu hình (UC-7.4), ghi sổ điểm
10. Hệ thống mời in hoá đơn; các tab đơn khác giữ nguyên
Luồng phụ:
- Tại bước 2, khách không có tài khoản hoặc không muốn tích điểm: bán như khách lẻ, bỏ qua bước 2–4, gợi ý khách đăng ký sau
- Tại bước 3, không tìm thấy tài khoản (kể cả tài khoản chưa nhập số điện thoại, vd tạo từ Google) hoặc tài khoản bị khoá: không gắn được, bán như khách lẻ, không cộng điểm; sang bước 5
- Tại bước 3, nhiều tài khoản cùng số điện thoại: hệ thống hiện danh sách tên và email che bớt; khách chỉ đúng tài khoản của mình, tác nhân chọn rồi sang bước 4
- Tại bước 1, khách muốn dùng ưu đãi hạng, mã giảm giá hoặc đổi điểm lấy quà: tác nhân mời khách quét mã QR ở quầy, tự đặt trên website với hình thức "Tại quán (lấy tại quầy)" (UC-2.3)
- Tại bước 5, món tạm hết: hệ thống báo "Món … đang tạm hết hàng."
- Tại bước 5, khách đổi món trước khi lưu: tác nhân sửa hoặc xoá dòng, hệ thống tính lại tiền
- Tại bước 5, kênh là sàn và chưa kết nối API: tác nhân nhập mã đơn sàn; đơn tính theo giá sàn, không giảm giá, phí sàn = tổng × % phí của sàn
- Tại bước 8, mã đơn sàn đã ghi: hệ thống báo "đã được ghi cho kênh này rồi"
- Tại bước 8, vượt giới hạn hoặc lỗi lưu: hệ thống báo lỗi và giữ nguyên giỏ đang soạn
Quy tắc:
- Giá luôn tính ở máy chủ. Tối đa 50 dòng/đơn, 1–50 phần/dòng, tổng ≤ 50.000.000đ
- Tại quầy bán theo giá niêm yết: không áp khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm, tránh gian lận (D-28); đơn sàn không giảm giá
- Tài khoản ở quầy chỉ dùng để tích điểm: đơn quầy gắn tài khoản được cộng điểm theo cách tính chủ tiệm chọn ở UC-7.4 (theo giá trị đơn hoặc số điểm cố định mỗi đơn) (D-28)
- Khách tại quầy không bắt buộc có tài khoản
- Số điện thoại chỉ để tìm tài khoản ở quầy; ưu đãi, điểm, hạng, lịch sử đi theo tài khoản email. Chỉ tìm tài khoản khách hàng (D-52)
- Số điện thoại không được xác minh, không bắt buộc duy nhất (D-47); điểm có thể gắn nhầm tài khoản, chấp nhận vì ở quầy chỉ cộng điểm, không dùng điểm hay ưu đãi (D-52). Xác minh qua SMS và cấm trùng số làm sau (Q-30)
- Đơn tại quầy không đánh giá; đơn sàn không tích điểm, không đánh giá (D-11, D-28)
- Nhật ký ghi nhân viên nào gắn tài khoản nào vào đơn để tra soát (đề xuất)
- Ở trang chi tiết đơn, nhân viên chỉ thấy email che bớt của tài khoản gắn vào đơn; chủ tiệm thấy đủ (D-69)
- Bán tại quầy và đơn sàn ghi tay không trừ số phần còn bán của món (`products.portion_left`, D-14): số phần chỉ trừ khi khách đặt trên website (UC-2.3)
- Đơn đã lưu là Hoàn tất, không xoá; sai sót xử lý qua hoàn tiền / in hoá đơn (UC-2.16) (đề xuất)
- Lưu đơn ghi nhiều bảng trong một giao dịch (đơn, dòng món, kho, sổ điểm): xem TT-3.1
Kết quả: Đơn tại quầy hoặc đơn sàn ghi tay được lưu ở trạng thái Hoàn tất, kho được trừ; đơn quầy có gắn tài khoản được cộng điểm
```

```hoat-dong
ma: HĐ-3.1
tieu-de: HĐ-3.1 Bán tại quầy
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-hoat-dong/HD-3.1-ban-tai-quay.drawio
---
BẮT ĐẦU => A1
A1: Nhân viên mở Bán hàng, chọn hoặc mở tab đơn => R1
R1? Khách có muốn dùng ưu đãi / đổi quà không? => [Muốn dùng ưu đãi / đổi quà] A2 ; [Mua thường] R5
A2: Mời khách quét mã QR, tự đặt trên website hình thức "Tại quán" (UC-2.3) => KẾT THÚC
A3: Nhân viên nhập số điện thoại khách => R2
R2? Tìm thấy bao nhiêu tài khoản theo số điện thoại? => [Đúng một tài khoản] A4 ; [Nhiều tài khoản trùng số] A13 ; [Không tìm thấy / bị khoá] A5
A4: Nhân viên bấm Gắn khách (chỉ để tích điểm) => A6
A5: Nhân viên bán như khách lẻ, không cộng điểm => A6
A13: Khách chỉ đúng tài khoản trong danh sách (tên, email che bớt) => A4
A6: Nhân viên chọn kênh, món, tuỳ chọn, số lượng => A7
A7: Hệ thống tính lại tiền ở máy chủ => R3
R3? Món còn bán không? => [Món tạm hết] A8 ; [Món còn bán] A9
A8: Hệ thống báo "Món … đang tạm hết hàng" => A6
A9: Nhân viên thu tiền, bấm Lưu đơn => R4
R4? Đơn có lưu được không? => [Mã đơn sàn trùng / vượt giới hạn / lỗi lưu] A10 ; [Đơn hợp lệ] A11
A10: Hệ thống báo lỗi, giữ nguyên giỏ đang soạn => A6
R5? Khách có tài khoản và muốn tích điểm không? => [Tích điểm cho khách] A3 ; [Không tích điểm] A5
A11: Hệ thống tạo đơn Hoàn tất, trừ kho; có gắn tài khoản thì cộng điểm => R6
R6? Có in hoá đơn không? => [In hoá đơn] A12 ; [Không in] KẾT THÚC
A12: Hệ thống in hoá đơn => KẾT THÚC
```

```tuan-tu
ma: TT-3.1
tieu-de: TT-3.1 Bán tại quầy: gắn khách và lưu đơn
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-tuan-tu/TT-3.1-ban-tai-quay.drawio
---
nv = actor: Nhân viên
frmBanHang = boundary: frmBanHang
PosController = control: PosController
PosOrderService = control: PosOrderService
InventoryService = control: InventoryService
tblUsers = entity: tblUsers
tblOrders = entity: tblOrders
tblOrderItems = entity: tblOrderItems
tblStockMovements = entity: tblStockMovements
tblPointTransactions = entity: tblPointTransactions
1. nv -> frmBanHang: Nhập số điện thoại khách
2. frmBanHang -> PosController: Tìm tài khoản theo số điện thoại
3. PosController -> tblUsers: Tìm tài khoản khách hàng đang hoạt động
4. tblUsers --> PosController: Các tài khoản khớp
5. PosController --> frmBanHang: Tên, email che bớt, số điểm (nhiều tài khoản thì hiện danh sách)
6. nv -> frmBanHang: Gắn khách (nếu có), chọn kênh, món, số lượng; bấm Lưu đơn
7. frmBanHang -> PosController: Gửi giỏ đang soạn
8. PosController -> PosOrderService: Tạo đơn quầy
9. PosOrderService -> PosOrderService: Tính lại tiền theo giá niêm yết, kiểm tra món và giới hạn
10. PosOrderService -> tblOrders: Kiểm tra mã đơn sàn chưa ghi (đơn sàn ghi tay)
11. PosOrderService --> PosController: Lỗi: món tạm hết, mã đơn sàn trùng, vượt giới hạn
12. PosController --> frmBanHang: Báo lỗi, giữ nguyên giỏ đang soạn
13. PosOrderService -> tblOrders: Lưu đơn Hoàn tất: kênh, mã đơn sàn, tài khoản gắn
14. PosOrderService -> tblOrderItems: Lưu các dòng món
15. PosOrderService -> InventoryService: Trừ kho theo định mức
16. InventoryService -> tblStockMovements: Ghi phiếu xuất, trừ tồn
17. PosOrderService -> tblUsers: Cộng điểm theo cách tính đang cấu hình
18. PosOrderService -> tblPointTransactions: Ghi sổ điểm
19. PosOrderService --> PosController: Đơn đã lưu
20. PosController --> frmBanHang: Mời in hoá đơn; các tab khác giữ nguyên
khung opt 1-5: Khách muốn tích điểm
khung alt 11-20: Đơn không hợp lệ | else 13: Đơn hợp lệ
khung opt 17-18: Đơn có gắn tài khoản
ghi chú: Lưu đơn, trừ kho và cộng điểm nằm trong cùng một giao dịch. Lỗi ghi CSDL chung xem TT-MAU.
```

### UC-3.2 Nhập tổng kết doanh thu sàn

```use-case
ma: UC-3.2
tieu-de: UC-3.2 Nhập tổng kết doanh thu sàn
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-use-case/UC-3.2-nhap-tong-ket-doanh-thu-san.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Nhập tổng kết doanh thu sàn
uc: u1 = Sửa, xoá tổng kết đã nhập
uc: u2 = Xem bảng ngày × sàn, ô còn thiếu
uc: u3 = Tính tiền nhận, đối chiếu đơn đã ghi
uc: u4 = Nhắc "chưa nhập tổng kết" ở Tổng quan
cta -- m
m include u2
m include u3
u4 extend m
u1 extend m
```

```dac-ta
ma: UC-3.2
---
Tên: Nhập tổng kết doanh thu sàn
Tác nhân: Chủ tiệm (Admin)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập; đã có báo cáo ngày trên ứng dụng của sàn
Luồng chính:
1. Tác nhân mở trang Tổng kết sàn (/admin/tong-ket-san), hoặc bấm lời nhắc "chưa nhập tổng kết" ở trang Tổng quan
2. Hệ thống hiển thị bảng các ngày gần nhất (7, 14, 30 hoặc 60 ngày) × các sàn, đánh dấu ô đã nhập và ô còn thiếu
3. Tác nhân bấm một ô (một sàn, một ngày)
4. Hệ thống mở form, điền sẵn số đã lưu nếu có
5. Tác nhân nhập số liệu lấy từ báo cáo sàn:
   a. Số đơn, doanh thu bán hàng
   b. Phí sàn (bỏ trống thì hệ thống tự tính theo % phí của sàn)
   c. Khoản khấu trừ khác của sàn (bỏ trống là 0)
   d. Số tiền sàn thực trả (bỏ trống: chưa đối soát), ghi chú
6. Hệ thống kiểm tra dữ liệu
7. Hệ thống lưu (mỗi sàn mỗi ngày một dòng, nhập lại là ghi đè), ghi người nhập và thời điểm
8. Hệ thống so số đơn và doanh thu vừa nhập với các đơn của sàn đó đã ghi trong ngày (đơn nhận qua API ở UC-3.3 và đơn ghi tay ở UC-3.1), nếu ngày đó có ít nhất một đơn của sàn đã ghi
9. Hệ thống báo tiền tiệm thực nhận, chênh lệch đối soát và chênh lệch với đơn đã ghi nếu có
Luồng phụ:
- Tại bước 6, ngày ở tương lai: "Ngày tổng kết không được ở tương lai."
- Tại bước 6, có doanh thu mà 0 đơn: "Đã có doanh thu thì số đơn phải từ 1 trở lên."
- Tại bước 6, phí lớn hơn doanh thu: báo "Phí sàn không được lớn hơn doanh thu.", giữ số đã nhập
- Tại bước 6, khấu trừ khác lớn hơn doanh thu trừ phí sàn (tiền tiệm thực nhận bị âm): báo "Khoản khấu trừ khác (…) lớn hơn doanh thu trừ phí sàn (…) nên tiền tiệm thực nhận bị âm. Hãy kiểm tra lại doanh thu, phí sàn và khoản khấu trừ khác.", giữ số đã nhập
- Sàn không có đơn trong ngày: tác nhân nhập 0 đơn, 0 doanh thu để phân biệt với ô chưa nhập
- Tại bước 8, ngày đó tiệm chưa ghi đơn chi tiết nào của sàn (chỉ nhập tổng kết): hệ thống không so, ô ghi "Chưa ghi đơn chi tiết", không đánh dấu "lệch"
- Nhập nhầm: tác nhân xoá dòng tổng kết, ô trở lại "còn thiếu"
- Tại bước 8, số đơn hoặc doanh thu lệch với đơn đã ghi: hệ thống đánh dấu ô "lệch" và hiện danh sách đơn đã ghi để chủ tiệm kiểm tra (có thể sót đơn ghi tay, nhập nhầm số); chủ tiệm sửa số thì quay lại bước 3, thiếu đơn thì ghi tay ở UC-3.1
Quy tắc:
- Tiền nhận = doanh thu − phí sàn − khấu trừ khác (`channel_daily_summaries.other_deduction`), không được âm; chênh lệch = thực trả − tiền nhận (âm là sàn trả thiếu)
- Doanh thu bán hàng và tiền sàn thực trả là hai số khác nhau, không gộp
- Chênh lệch với đơn đã ghi = số đơn / doanh thu nhập − số đơn / doanh thu của các đơn sàn đã ghi trong ngày (không tính đơn đã huỷ); chỉ so khi ngày đó có đơn của sàn đã ghi; chỉ để cảnh báo, không chặn lưu
- Số đơn 0–10.000. Tổng kết không tạo đơn, không trừ kho
- Lời nhắc "chưa nhập tổng kết" ở Tổng quan chỉ nhắc ngày đã qua (không tính hôm nay) của sàn đang bật, trong 7 ngày gần nhất (tham số `summary_remind_days`); quá số ngày này thì thôi nhắc
- Số liệu dùng cho thống kê doanh thu đa kênh ở UC-7.5
Kết quả: Tổng kết của sàn trong ngày được lưu; tiền thực nhận, chênh lệch đối soát và chênh lệch với đơn đã ghi hiển thị cho chủ tiệm
```

```hoat-dong
ma: HĐ-3.2
tieu-de: HĐ-3.2 Nhập tổng kết doanh thu sàn
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-hoat-dong/HD-3.2-nhap-tong-ket-doanh-thu-san.drawio
---
BẮT ĐẦU => A1
A1: Chủ tiệm mở Tổng kết sàn (hoặc bấm lời nhắc ở Tổng quan) => A2
A2: Hệ thống hiện bảng ngày × sàn, đánh dấu ô còn thiếu => A3
A3: Chủ tiệm chọn một ô, nhập số liệu từ báo cáo sàn => R1
R1? Số liệu nhập có hợp lệ không? => [Số liệu sai] A4 ; [Số liệu hợp lệ] A5
A4: Hệ thống báo lỗi, giữ số đã nhập => A3
A5: Hệ thống lưu tổng kết, tính tiền thực nhận => A6
A6: Hệ thống so với các đơn sàn đã ghi trong ngày => R2
R2? Số tổng kết có khớp đơn đã ghi và tiền sàn trả không? => [Có chênh lệch] A7 ; [Số tổng kết khớp] KẾT THÚC ; [Chưa ghi đơn chi tiết] A9
A9: Hệ thống không so, ghi ô "Chưa ghi đơn chi tiết", không đánh dấu lệch => KẾT THÚC
A7: Hệ thống đánh dấu ô lệch, hiện chênh lệch và các đơn đã ghi => R3
R3? Chủ tiệm có sửa lại số tổng kết không? => [Sửa lại số tổng kết] A3 ; [Giữ nguyên, kiểm tra đơn] A8
A8: Chủ tiệm kiểm tra, ghi tay đơn còn thiếu (UC-3.1) (D-67) => KẾT THÚC
```

### UC-3.3 Nhận đơn từ sàn tự động

```use-case
ma: UC-3.3
tieu-de: UC-3.3 Nhận đơn từ sàn tự động
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-use-case/UC-3.3-nhan-don-tu-san-tu-dong.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân phải: htsg = Hệ thống sàn (GrabFood, ShopeeFood)
uc chính: m = Nhận đơn từ sàn tự động
uc: u1 = Ghép tay món sàn chưa gắn
uc: u2 = Xác thực đơn từ sàn
uc: u3 = Đối chiếu món theo mã món trên sàn
uc: u4 = Báo lại trạng thái cho sàn
uc: u5 = Huỷ đơn khi sàn huỷ
htsg -- m
nv -- m
nv -- u1
u5 extend m
m include u2
m include u3
m include u4
u1 extend m
```

```dac-ta
ma: UC-3.3
---
Tên: Nhận đơn từ sàn tự động
Tác nhân: Hệ thống sàn GrabFood, ShopeeFood qua API (chính); Nhân viên (phụ)
Điều kiện đầu vào: Tiệm đã cấu hình kết nối với sàn (bản đồ án: "sàn giả lập", D-06); món của tiệm đã gắn mã món trên sàn
Luồng chính:
1. Khách đặt món trên ứng dụng của sàn
2. Tác nhân (sàn) gửi đơn tới địa chỉ nhận đơn của tiệm (webhook, /webhook/san/<mã kênh sàn>) kèm bằng chứng xác thực (chữ ký hoặc mã truy cập, tuỳ sàn)
3. Hệ thống xác thực đơn theo cách của sàn đó (D-51)
4. Hệ thống kiểm tra mã đơn sàn chưa có trong hệ thống
5. Hệ thống đối chiếu món theo mã món trên sàn
6. Hệ thống tạo đơn: kênh = sàn, mã đơn sàn, giá và phí sàn theo dữ liệu sàn gửi
7. Trang quản trị báo đơn mới
8. Nhân viên bấm "Nhận đơn", làm món; làm xong bấm "Sẵn sàng"
9. Hệ thống báo lại trạng thái cho sàn (đã nhận, đã sẵn sàng)
10. Tài xế sàn đến lấy món (D-05); nhân viên bấm "Đã giao tài xế"
11. Hệ thống chuyển đơn sang Hoàn tất, trừ kho theo định mức (dùng chung bước hoàn tất của UC-2.14; đơn sàn không cộng điểm, không mời đánh giá)
Luồng phụ:
- Tại bước 3, xác thực thất bại (đơn giả mạo hoặc bị sửa): hệ thống từ chối, ghi nhật ký và báo lỗi cho sàn
- Tại bước 4, sàn gửi lặp mã đơn đã có: hệ thống bỏ qua, không tạo đơn thứ hai
- Tại bước 5, món trên sàn chưa gắn với món của tiệm: tạo đơn kèm cảnh báo để nhân viên ghép tay
- Tại bước 8–9 (trước khi tài xế lấy món), sàn báo huỷ đơn: hệ thống huỷ đơn, báo nhân viên dừng làm món; đơn chưa trừ kho nên không phải trả kho; luồng kết thúc
- Sàn báo huỷ khi đơn đã Hoàn tất: hệ thống không huỷ, ghi nhật ký để chủ tiệm đối soát ở UC-3.2
- Nhân viên bấm nút chung của trang Đơn hàng (chuyển trạng thái, huỷ đơn ở UC-2.14) cho đơn sàn nhận tự động: hệ thống từ chối, báo "Đơn … nhận tự động từ sàn: chỉ xử lý bằng các nút "Nhận đơn", "Sẵn sàng", "Đã giao tài xế" của đơn sàn; tiệm không tự đổi trạng thái hay huỷ đơn này (đơn chỉ huỷ khi sàn báo huỷ)."
- Chưa kết nối API: nhân viên ghi tay đơn sàn ở UC-3.1
Quy tắc:
- Xác thực đơn từ sàn: địa chỉ nhận đơn của tiệm để công khai trên mạng, nên mỗi đơn phải kèm bằng chứng do chính sàn gửi, để chặn đơn giả. Mỗi sàn một cách, nằm trong bộ kết nối của sàn đó (D-51)
- Sàn giả lập (bản đồ án) xác thực bằng chữ ký HMAC-SHA256: sàn lấy nội dung đơn trộn với khoá bí mật dùng chung để ra chữ ký, gửi kèm đơn; tiệm tính lại theo cùng cách và so khớp. Đơn bị sửa giữa đường thì chữ ký không còn khớp
- GrabFood xác thực bằng mã truy cập: tiệm cấp mã định danh và mật khẩu cho Grab; Grab xin mã truy cập (token) từ tiệm rồi gửi kèm mỗi đơn; tiệm kiểm tra mã
- ShopeeFood: qua phần mềm trung gian (như Sapo), xác thực theo quy định của phần mềm đó
- Cách xác thực thật của GrabFood / ShopeeFood lấy theo tài liệu đối tác khi được cấp quyền
- Mỗi mã đơn sàn chỉ tạo một đơn
- Tiệm không tự đổi trạng thái hay huỷ đơn sàn nhận tự động: đơn chỉ đi theo ba nút "Nhận đơn" → "Sẵn sàng" → "Đã giao tài xế" (chưa bấm "Sẵn sàng" thì chưa bấm được "Đã giao tài xế") và chỉ huỷ khi sàn báo huỷ; các nút chung của UC-2.14 bị từ chối ở máy chủ, không chỉ ẩn trên giao diện (D-92)
- Mỗi sàn là một bộ kết nối riêng dùng chung một giao diện; thêm sàn không sửa phần xử lý đơn
- Bản đồ án dùng sàn giả lập gửi đơn mẫu đúng định dạng (hiện mới có bộ kết nối sàn giả lập, chữ ký HMAC-SHA256); API thật khi tiệm được sàn cấp quyền (GrabFood: đăng ký đối tác; ShopeeFood: qua phần mềm trung gian như Sapo) (D-06)
Kết quả: Đơn sàn được tạo một lần trong hệ thống với đúng kênh và mã đơn sàn; sàn nhận được trạng thái từ tiệm; đơn giao cho tài xế được ghi Hoàn tất và trừ kho, đơn bị sàn huỷ được huỷ
```

```hoat-dong
ma: HĐ-3.3
tieu-de: HĐ-3.3 Nhận đơn từ sàn tự động
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-hoat-dong/HD-3.3-nhan-don-tu-san-tu-dong.drawio
---
BẮT ĐẦU => A1
A1: Sàn gửi đơn mới tới địa chỉ nhận đơn của tiệm kèm bằng chứng xác thực => A2
A2: Hệ thống xác thực đơn theo cách của sàn (chữ ký hoặc mã truy cập) => R1
R1? Đơn có xác thực được là do sàn gửi không? => [Xác thực thất bại] A3 ; [Xác thực thành công] R2
A3: Hệ thống từ chối đơn, ghi nhật ký, báo lỗi xác thực cho sàn => KẾT THÚC
R2? Mã đơn sàn đã có trong hệ thống chưa? => [Mã đơn sàn đã có] A4 ; [Đơn mới] A5
A4: Hệ thống bỏ qua đơn lặp, trả "đã nhận" cho sàn => KẾT THÚC
A5: Hệ thống đối chiếu món theo mã món trên sàn => A6
A6: Hệ thống tạo đơn: kênh = sàn, mã đơn sàn, giá và phí sàn => R3
R3? Mọi món đã gắn với món của tiệm chưa? => [Có món chưa gắn] A7 ; [Mọi món đã gắn] A8
A7: Hệ thống gắn cảnh báo để nhân viên ghép tay món chưa gắn => A8
A8: Hệ thống trả "đã nhận" cho sàn; trang quản trị báo đơn mới => A9
A9: Nhân viên bấm "Nhận đơn", làm món; làm xong bấm "Sẵn sàng" => A10
A10: Hệ thống báo lại trạng thái cho sàn (đã nhận, đã sẵn sàng) => R4
R4? Sàn có huỷ đơn trước khi tài xế lấy món không? => [Sàn huỷ đơn] A11 ; [Tài xế đến lấy món] A12
A11: Hệ thống huỷ đơn, báo nhân viên dừng làm món => KẾT THÚC
A12: Nhân viên bấm "Đã giao tài xế" (D-05) => A13
A13: Hệ thống chuyển đơn Hoàn tất, trừ kho theo định mức => KẾT THÚC
```

```tuan-tu
ma: TT-3.3
tieu-de: TT-3.3 Nhận đơn từ sàn tự động
tep: QT-3-ban-tai-quay-va-kenh-san/so-do-tuan-tu/TT-3.3-nhan-don-tu-san-tu-dong.drawio
---
sgl = actor: Sàn (giả lập)
nv = actor: Nhân viên
apiWebhookSan = boundary: apiWebhookSan
frmQuanLyDonHang = boundary: frmQuanLyDonHang
WebhookController = control: WebhookController
PlatformOrderService = control: PlatformOrderService
OrderService = control: OrderService
InventoryService = control: InventoryService
tblChannelProductMaps = entity: tblChannelProductMaps
tblOrders = entity: tblOrders
tblOrderItems = entity: tblOrderItems
tblStockMovements = entity: tblStockMovements
1. sgl -> apiWebhookSan: Gửi đơn mới kèm chữ ký (sàn giả lập)
2. apiWebhookSan -> WebhookController: Chuyển dữ liệu đơn
3. WebhookController -> WebhookController: Xác thực đơn (tính lại chữ ký, so khớp)
4. WebhookController --> apiWebhookSan: Từ chối, ghi nhật ký
5. apiWebhookSan --> sgl: Báo lỗi xác thực
6. WebhookController -> tblOrders: Tìm đơn theo kênh + mã đơn sàn
7. tblOrders --> WebhookController: Kết quả tìm
8. WebhookController --> apiWebhookSan: Bỏ qua đơn lặp, trả "đã nhận"
9. WebhookController -> PlatformOrderService: Tạo đơn sàn
10. PlatformOrderService -> tblChannelProductMaps: Đối chiếu mã món sàn với món của tiệm
11. tblChannelProductMaps --> PlatformOrderService: Danh sách món đã gắn
12. PlatformOrderService -> tblOrders: Lưu đơn: kênh = sàn, mã đơn sàn, giá và phí sàn
13. PlatformOrderService -> tblOrderItems: Lưu các dòng món
14. PlatformOrderService -> tblOrders: Gắn cờ cảnh báo món chưa ghép
15. PlatformOrderService --> WebhookController: Đơn đã tạo
16. WebhookController --> apiWebhookSan: Trả "đã nhận"
17. apiWebhookSan --> sgl: Xác nhận đã nhận đơn
18. frmQuanLyDonHang -> WebhookController: Hỏi đơn mới (định kỳ)
19. WebhookController --> frmQuanLyDonHang: Báo có đơn sàn mới
20. nv -> frmQuanLyDonHang: Bấm Nhận đơn / Sẵn sàng
21. frmQuanLyDonHang -> WebhookController: Cập nhật trạng thái đơn
22. WebhookController -> tblOrders: Lưu trạng thái
23. WebhookController -> sgl: Báo trạng thái (đã nhận, đã sẵn sàng)
24. sgl -> apiWebhookSan: Báo huỷ đơn
25. apiWebhookSan -> WebhookController: Chuyển yêu cầu huỷ
26. WebhookController -> tblOrders: Huỷ đơn chưa hoàn tất
27. WebhookController --> frmQuanLyDonHang: Báo đơn bị sàn huỷ, dừng làm món
28. nv -> frmQuanLyDonHang: Bấm "Đã giao tài xế"
29. frmQuanLyDonHang -> OrderService: Hoàn tất đơn
30. OrderService -> InventoryService: Trừ kho theo định mức
31. InventoryService -> tblStockMovements: Ghi phiếu xuất, trừ tồn
32. OrderService -> tblOrders: Ghi trạng thái Hoàn tất
khung break 4-5: Xác thực thất bại
khung alt 8-17: Mã đơn sàn đã có | else 9: Đơn mới
khung opt 14-14: Có món chưa gắn
khung alt 24-32: Sàn huỷ đơn | else 28: Tài xế đến lấy món
ghi chú: Bản đồ án: "Sàn" là sàn giả lập (D-06), xác thực bằng chữ ký HMAC; sàn thật xác thực theo cách riêng (D-51). Địa chỉ nhận đơn là /webhook/san/<mã kênh sàn>; sàn chưa bật kết nối, nội dung quá lớn (tham số platform_webhook_max_kb) hoặc sai định dạng thì từ chối, không tạo đơn. Đơn sàn nhận tự động chỉ đi theo "Nhận đơn" → "Sẵn sàng" → "Đã giao tài xế"; các nút chuyển trạng thái, huỷ đơn chung của UC-2.14 bị từ chối (D-92). Hoàn tất đơn dùng chung bước hoàn tất của TT-2.14 (đơn sàn không cộng điểm, không mời đánh giá); mỗi đơn chỉ trừ kho một lần. Lỗi ghi CSDL chung xem TT-MAU.
```

## QT-4 Sau bán và chăm sóc khách hàng

**Mục đích:** Giữ chân khách sau khi mua: đánh giá, tích điểm, tin tức và bình luận, hỗ trợ và xử lý khi khách chưa hài lòng.  
**Tác nhân:** Khách vãng lai, Khách hàng, Nhân viên, Chủ tiệm (Admin) · Gmail, SePay (báo tiền về cho đơn đã huỷ)

**Các bước của quy trình** (sơ đồ HĐQT-4 bên dưới):

1. Đơn hoàn tất: khách đánh giá một lần cho cả đơn, xác nhận chính sách thưởng trước khi gửi; chọn 1–2 sao thì được báo không nhận thưởng (D-40); nhận xét có từ cấm thì được báo ngay từ bị vướng để sửa lại hoặc vẫn gửi cho tiệm xem lại (UC-4.1, D-30).
2. Hệ thống tự duyệt, không có người duyệt (D-23): từ 3 sao và nhận xét không chứa từ cấm thì hiện ngay ở trang từng món, khách nhận thưởng (điểm theo cách tính chủ tiệm chọn, quà / mã kèm theo); 1–2 sao vẫn hiện ngay để minh bạch (không thưởng) và đồng thời vào danh sách cần xử lý để nhân viên liên hệ (D-32); chứa từ cấm thì chưa hiện, vào danh sách cần xử lý, nhân viên cho hiện hoặc giữ ẩn kèm lý do (UC-4.9).
3. Đánh giá 1–2 sao → nhân viên liên hệ khách, giải quyết vấn đề, mời đánh giá lại và đề xuất quà (UC-4.9). Khách đồng ý thì đánh giá lại trong 7 ngày kể từ lần gửi đánh giá đầu tiên, sửa hay xoá không đặt lại mốc (UC-4.2, D-31, D-74), hệ thống tự duyệt lại: đạt 3–5 sao, không từ cấm thì hiện và khách nhận quà đánh giá lại; quà theo cách chủ tiệm chọn: mã nhân viên tặng / nâng cấp (UC-4.8) hoặc mức thưởng riêng (UC-7.4). Khách không đồng ý thì đánh giá vẫn hiện như cũ, không quà, để minh bạch (D-29, D-32). Khách cũng có thể tự xoá đánh giá 1–2 sao của mình; nhân viên không xoá đánh giá, chỉ ẩn đánh giá vi phạm (D-39). Chỉ đánh giá 1–2 sao được sửa, xoá, đánh giá lại; đánh giá từ 3 sao thì không (D-31).
4. Khách tích điểm từ thưởng đánh giá được duyệt (tự động hoặc nhân viên cho hiện) và quà đánh giá lại (đơn web hoàn tất không tự cộng điểm), đổi điểm lấy mã giảm giá (UC-4.3).
5. Khách có thể gửi liên hệ (UC-4.4; hệ thống gửi email xác nhận đã nhận, D-41) và bình luận dưới tin tức chủ tiệm đăng (UC-4.5); nhân viên duyệt bình luận chờ xem lại, trả lời, ẩn bình luận vi phạm, chủ tiệm khoá quyền bình luận khi khách spam (UC-4.11, D-68). Có liên hệ thì nhân viên tiếp nhận (UC-4.6) và trả lời bằng email CSKH (UC-4.7); không có thì bỏ qua bước này.
6. Sự cố của đơn web, đơn quầy hoặc đơn sàn → nhân viên tạo ticket (khách không cần tài khoản), kiểm tra sự cố đúng hay sai, xử lý theo loại sự cố (giao thất bại / bom hàng, sai thiếu món, món lỗi / hoàn trả, tiền về cho đơn đã huỷ; D-42), chỉ đóng ticket khi đã khắc phục xong; khách theo dõi trạng thái (UC-4.10, D-74). Sự cố không cần đơn hoàn tất: đơn giao thất bại (UC-2.19), đơn quầy, đơn sàn vào thẳng bước này (D-75). Phiếu nộp tiền COD lệch (UC-2.20) thì hệ thống tự mở sự cố nội bộ "Lệch tiền COD người giao nộp" để tiệm đối chiếu, không gắn khách (D-93).

**Điểm rẽ nhánh cần thể hiện:** Nhận xét có từ cấm khi gửi: sửa lại hoặc vẫn gửi. · Hệ thống tự duyệt theo số sao và từ cấm. · Đánh giá chứa từ cấm: nhân viên cho hiện hoặc giữ ẩn. · Đánh giá 1–2 sao: liên hệ khách; khách đồng ý đánh giá lại / không đồng ý (đánh giá vẫn hiện) / khách tự xoá. · Việc sau bán bắt đầu từ đơn web hoàn tất hay từ sự cố của đơn bất kỳ. · Khách có gửi liên hệ hay không. · Bình luận vướng từ cấm: nhân viên cho hiện hoặc giữ ẩn. · Đánh giá lại đạt hay không đạt 3–5 sao, không từ cấm. · Không đủ điểm / mã đổi đã hết. · Sự cố không đúng bị từ chối. · Loại sự cố quyết định cách xử lý (D-42). · Giao thất bại: lỗi do khách mới ghi bom hàng. · Sự cố cần hoàn tiền: đơn sàn hoàn qua sàn; đơn web, quầy chọn hình thức hoàn. · Giao lại / giao bù thất bại: xử lý tiếp, chưa đóng ticket.

### HĐQT-4 Sơ đồ hoạt động cấp quy trình

```hoat-dong
ma: HĐQT-4
tieu-de: HĐQT-4 Sau bán và chăm sóc khách hàng
tep: QT-4-sau-ban-va-cham-soc-khach-hang/HDQT-4-sau-ban-va-cham-soc-khach-hang.drawio
---
BẮT ĐẦU => R9
R9? Việc sau bán bắt đầu từ đâu? => [Đơn web hoàn tất] A1 ; [Sự cố của đơn quầy, sàn, giao thất bại] A15
A1: Đơn web hoàn tất (giao, đến lấy, tại quán) => A2
A2: Khách đánh giá đơn (lần đầu UC-4.1, đánh giá lại UC-4.2), bấm gửi => R1
R1? Nhận xét có từ cấm không? => [Có từ cấm] A3 ; [Không có từ cấm] A4
A3: Hệ thống tô sáng từ bị vướng, cho khách chọn (D-30) => R2
R2? Khách chọn gì? => [Khách sửa lại] A2 ; [Khách vẫn gửi] A5
A4: Khách xác nhận chính sách thưởng; hệ thống tự duyệt theo số sao => R3
R3? Đánh giá mấy sao? => [3–5 sao] A6 ; [1–2 sao] A7
A5: Nhân viên xem lại: cho hiện hoặc giữ ẩn kèm lý do (UC-4.9) => A9
A6: Đánh giá hiện, khách nhận thưởng (đánh giá lại thì nhận quà đánh giá lại, D-29) => A9
A7: Đánh giá hiện, vào danh sách cần xử lý; nhân viên liên hệ, đề xuất quà đánh giá lại (UC-4.8, 4.9) => R4
R4? Khách có đồng ý đánh giá lại không? => [Khách đồng ý đánh giá lại] A2 ; [Không đồng ý / đánh giá lại vẫn 1–2 sao] A8 ; [Khách tự xoá đánh giá] A20
A8: Đánh giá vẫn hiện, không quà (minh bạch) => A9
A20: Khách tự xoá đánh giá (UC-4.2); việc xử lý tự đóng, huỷ quà đang giữ chờ => A9
A9: Khách đổi điểm lấy mã giảm giá (UC-4.3) => R5
R5? Đủ điểm và mã còn mở không? => [Thiếu điểm / mã đã đóng] A10 ; [Đủ điểm, mã còn mở] A11
A10: Hệ thống báo không đủ điểm / mã đã hết => R6
A11: Mã vào ví, dùng cho đơn sau => R6
R6? Khách có liên hệ tiệm không? => [Gửi liên hệ] A12 ; [Bình luận tin tức] A14 ; [Không liên hệ] R7
A12: Khách gửi liên hệ; hệ thống gửi email xác nhận đã nhận (UC-4.4, D-41) => A13
A13: Nhân viên xử lý, trả lời email (UC-4.6, 4.7) => R7
A14: Khách đọc tin tức, bình luận dưới bài (UC-4.5) => A19
A19: Nhân viên duyệt bình luận chờ xem lại, trả lời (UC-4.11) => R7
R7? Đơn có sự cố không? => [Đơn không có sự cố] KẾT THÚC ; [Đơn có sự cố] A15
A15: Nhân viên mở ticket (tạo nếu chưa có), rồi kiểm tra (UC-4.10) => R8
R8? Sự cố có đúng không? => [Sự cố không đúng] A16 ; [Sự cố đúng] A17
A16: Từ chối, khách thấy lý do trên ticket => KẾT THÚC
A17: Xử lý theo loại sự cố (D-42); khắc phục xong mới đóng ticket (D-74) => KẾT THÚC
```

### SĐUC-QT4 Sơ đồ use case tổng

```use-case
ma: SĐUC-QT4
tieu-de: SĐUC-QT4 Sau bán và chăm sóc khách hàng
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/SDUC-QT4-tong-sau-ban-va-cham-soc-khach-hang.drawio
---
tác nhân trái: kh = Khách hàng
tác nhân trái: kvl = Khách vãng lai
tác nhân phải: g = Gmail
tác nhân phải: s = SePay
tác nhân phải: cta = Chủ tiệm (Admin)
tác nhân phải: nv = Nhân viên
uc: u7 = UC-4.6 Xử lý liên hệ
uc: u4 = UC-4.4 Gửi liên hệ
uc: u6 = UC-4.7 Gửi email CSKH
uc: u1 = UC-4.1 Đánh giá món đã mua
uc: u3 = UC-4.3 Đổi điểm lấy mã giảm giá
uc: u2 = UC-4.2 Sửa, xoá đánh giá (khách tự làm)
uc: u12 = UC-4.11 Quản lý tin tức và bình luận
uc: u11 = Gửi email xác nhận đã nhận liên hệ
uc: u9 = UC-4.8 Xử lý khách không hài lòng (tặng, nâng cấp mã giảm giá)
uc: u8 = UC-4.9 Xử lý đánh giá
uc: u5 = UC-4.5 Xem tin tức, bình luận
uc: u10 = UC-4.10 Xử lý sự cố
kh -- u10
nv -- u8
g -- u6
u9 extend u8
kh -- u1
nv -- u12
kh -- u3
nv -- u9
u6 extend u7
nv -- u7
s -- u10
nv -- u10
u4 include u11
kh -- u2
kvl -- u4
kvl -- u5
g -- u11
kh kế thừa kvl
cta kế thừa nv
```

### UC-4.1 Đánh giá món đã mua

```use-case
ma: UC-4.1
tieu-de: UC-4.1 Đánh giá món đã mua
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.1-danh-gia-mon-da-mua.drawio
---
tác nhân trái: kh = Khách hàng
uc chính: m = Đánh giá đơn đã mua
uc: u1 = Xem đánh giá đã hiện trên trang món
uc: u2 = Kiểm tra đơn hoàn tất, chưa đánh giá
uc: u3 = Xác nhận chính sách thưởng đánh giá
uc: u4 = Đưa vào danh sách cần xử lý (1–2 sao, từ cấm)
uc: u5 = Tự duyệt theo số sao và từ cấm
kh -- m
kh -- u1
m include u2
m include u3
u4 extend u5
m include u5
```

```dac-ta
ma: UC-4.1
---
Tên: Đánh giá món đã mua
Tác nhân: Khách hàng
Điều kiện đầu vào: Khách đã đăng nhập; đơn đặt trên website (giao tận nơi, đến lấy hoặc tại quán) đã Hoàn tất, chưa có đánh giá và còn hạn (D-74)
Luồng chính:
1. Tác nhân mở chi tiết đơn trong "Đơn hàng của tôi"
2. Hệ thống hiển thị khối "Đánh giá đơn hàng", các món sẽ nhận đánh giá và chính sách thưởng (số điểm dự kiến, quà / mã kèm theo) và lưu ý "Nhận xét chứa từ ngữ không phù hợp sẽ được tiệm xem lại trước khi hiện"
3. Tác nhân chọn 1–5 sao, nhập nhận xét và bấm "Gửi đánh giá"
4. Hệ thống kiểm tra đơn của khách, đã hoàn tất, chưa đánh giá, còn hạn, dữ liệu hợp lệ; kiểm tra trước nhận xét theo danh sách từ cấm (D-30)
5. Hệ thống hỏi xác nhận: "Đánh giá từ 3 sao sẽ hiện ngay, nhận thưởng và không sửa, xoá được nữa. Đánh giá 1–2 sao không nhận thưởng, được sửa hoặc đánh giá lại trong 7 ngày kể từ lần gửi đầu. Gửi đánh giá?"
6. Tác nhân bấm "Xác nhận gửi"
7. Hệ thống tự duyệt: xét số sao (nhận xét đã qua kiểm tra từ cấm ở bước 4)
8. Từ 3 sao: hệ thống hiện đánh giá ở các món còn bán trong đơn, trao thưởng theo cách tính đang cấu hình, ghi sổ điểm
9. Hệ thống báo "Cảm ơn bạn! Bạn nhận được X điểm."
Luồng phụ:
- Tại bước 3, chọn 1–2 sao: hệ thống ghi ngay dưới ô sao "Đánh giá 1–2 sao không nhận thưởng.", khách gửi như bình thường (D-40)
- Tại bước 4, đơn chưa hoàn tất: "Đánh giá sau khi nhận món…"
- Tại bước 4, đơn đã đánh giá: "Bạn đã đánh giá đơn <mã> rồi." (đánh giá 1–2 sao còn hạn thì sửa, đánh giá lại ở UC-4.2)
- Gửi lại sau khi đã xoá đánh giá 1–2 sao (còn hạn): là đánh giá lại, đi như các bước trên và tự duyệt như lần đầu nhưng không có thưởng đánh giá; từ 3 sao báo "Cảm ơn bạn đã đánh giá lại đơn <mã>."; 1–2 sao thì vào lại danh sách cần liên hệ (D-09, D-93)
- Tại bước 4, hết hạn: lần đầu quá 7 ngày kể từ khi đơn hoàn tất, hoặc đã xoá đánh giá mà quá 7 ngày kể từ lần gửi đầu: "Đã hết hạn đánh giá đơn này." (D-74)
- Tại bước 4, nhận xét chứa từ cấm: chưa gửi; hệ thống tô sáng từ bị vướng, báo "Nhận xét có từ ngữ không phù hợp: <từ>. Sửa lại để đánh giá hiện ngay và nhận thưởng, hoặc vẫn gửi để tiệm xem lại (chưa có thưởng đến khi tiệm cho hiện)."; khách chọn "Sửa lại" (quay lại bước 3) hoặc "Vẫn gửi": hệ thống lưu, chưa hiện, chưa thưởng, đưa vào danh sách cần xử lý (UC-4.9), báo "Đánh giá của bạn sẽ được tiệm xem lại trước khi hiện." (D-30)
- Tại bước 6, tác nhân bấm "Quay lại": giữ nội dung, chưa gửi
- Tại bước 7, đánh giá 1–2 sao: hiện ngay ở các món để minh bạch, không thưởng, đồng thời đưa vào danh sách cần xử lý để nhân viên liên hệ sau (UC-4.9, D-32); báo "Cảm ơn bạn đã góp ý. Tiệm sẽ liên hệ để hỗ trợ."
Quy tắc:
- Chỉ đơn đặt trên website đã hoàn tất mới đánh giá; đơn bán tại quầy và đơn sàn không đánh giá; đơn quầy gắn tài khoản vẫn tích điểm (D-28), đơn sàn không tích điểm; mỗi đơn một đánh giá
- Hạn đánh giá (D-74): lần đầu trong 7 ngày kể từ khi đơn hoàn tất; đánh giá 1–2 sao đã xoá thì gửi lại được trong 7 ngày kể từ lần gửi đầu, không đặt lại mốc
- Sao nguyên 1–5; nhận xét tối đa 1000 ký tự
- Hệ thống tự duyệt, không chờ người duyệt: không chứa từ cấm thì hiện ngay; từ 3 sao kèm thưởng; 1–2 sao không thưởng và đồng thời vào danh sách cần xử lý (D-32); chứa từ cấm (khách chọn "Vẫn gửi") thì chưa hiện, vào danh sách cần xử lý (D-23)
- Không gợi ý khách liên hệ nhân viên trước khi đánh giá; việc liên hệ làm sau ở UC-4.9 (D-40)
- Chỉ đánh giá từ 3 sao được duyệt (tự động hoặc nhân viên cho hiện) mới nhận thưởng (điểm, quà / mã); mỗi đơn nhận thưởng một lần (D-09); thưởng đánh giá chỉ trao cho lần gửi đầu tiên của đơn, bản sửa hoặc bản gửi lại sau khi xoá không có thưởng này (D-93)
- Cách tính điểm thưởng do chủ tiệm chọn ở UC-7.4: theo giá trị đơn (mặc định 10.000đ = 1 điểm, tính trên số khách thực trả) hoặc số điểm cố định mỗi đánh giá (D-10)
- Kiểm tra từ cấm trước khi gửi: chỉ báo đúng từ bị vướng, không công khai cả danh sách từ cấm; so khớp theo nguyên từ, không phân biệt chữ hoa, chữ thường (D-30)
- Chỉ đánh giá 1–2 sao được sửa, xoá, đánh giá lại, trong 7 ngày kể từ lần gửi đánh giá đầu tiên của đơn (tham số cấu hình); sửa, xoá không đặt lại mốc; đánh giá từ 3 sao không sửa, xoá, đánh giá lại được (D-31, D-74)
Kết quả: Đánh giá từ 3 sao hợp lệ hiện ngay kèm thưởng; đánh giá 1–2 sao hiện ngay (không thưởng) và vào danh sách cần liên hệ; đánh giá chứa từ cấm chưa hiện, vào danh sách cần xử lý
```

```hoat-dong
ma: HĐ-4.1
tieu-de: HĐ-4.1 Đánh giá món đã mua
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.1-danh-gia-mon-da-mua.drawio
---
BẮT ĐẦU => A1
A1: Khách mở chi tiết đơn trong "Đơn hàng của tôi" => R1
R1? Đơn đã hoàn tất chưa? => [Chưa hoàn tất] A2 ; [Hoàn tất] R2
A2: Hệ thống báo "Đánh giá sau khi nhận món…" => KẾT THÚC
R2? Đơn còn được đánh giá không? => [Đã đánh giá] A3 ; [Hết hạn (D-74)] A14 ; [Chưa đánh giá, còn hạn] A4
A3: Hệ thống báo đã đánh giá; 1–2 sao còn hạn 7 ngày thì chỉ dẫn sửa (UC-4.2) => KẾT THÚC
A14: Hệ thống báo "Đã hết hạn đánh giá đơn này." => KẾT THÚC
A4: Hệ thống hiện khối đánh giá và chính sách thưởng => A5
A5: Khách chọn sao, nhập nhận xét; chọn 1–2 sao thì thấy ghi chú "không nhận thưởng" (D-40) => A6
A6: Khách bấm "Gửi đánh giá" => R3
R3? Nội dung gửi lên thế nào? => [Sai dữ liệu] A7 ; [Có từ cấm] A8 ; [Hợp lệ, không có từ cấm] A10
A7: Hệ thống báo lỗi, giữ nội dung => A5
A8: Hệ thống tô sáng từ bị vướng, hỏi "Sửa lại" / "Vẫn gửi" (D-30) => R4
R4? Khách chọn gì? => [Khách sửa lại] A5 ; [Khách vẫn gửi] A9
A9: Hệ thống lưu, đưa vào danh sách cần xử lý (UC-4.9), báo tiệm sẽ xem lại => KẾT THÚC
A10: Khách xác nhận chính sách thưởng => A11
A11: Hệ thống tự duyệt theo số sao => R5
R5? Đánh giá mấy sao? => [3–5 sao] A12 ; [1–2 sao] A13
A12: Hệ thống hiện đánh giá; lần gửi đầu của đơn thì trao thưởng, báo số điểm nhận => KẾT THÚC
A13: Hệ thống hiện đánh giá (không thưởng), đưa vào danh sách cần liên hệ (UC-4.9), báo tiệm sẽ liên hệ => KẾT THÚC
```

```tuan-tu
ma: TT-4.1
tieu-de: TT-4.1 Đánh giá món đã mua
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-tuan-tu/TT-4.1-danh-gia-mon-da-mua.drawio
---
kh = actor: Khách hàng
frmDonHang = boundary: frmDonHang
ReviewController = control: ReviewController
ReviewService = control: ReviewService
LoyaltyService = control: LoyaltyService
tblOrders = entity: tblOrders
tblReviews = entity: tblReviews
tblSettings = entity: tblSettings
tblProducts = entity: tblProducts
tblUsers = entity: tblUsers
tblPointTransactions = entity: tblPointTransactions
1. kh -> frmDonHang: Mở chi tiết đơn trong "Đơn hàng của tôi"
2. frmDonHang -> ReviewController: Yêu cầu khối đánh giá
3. ReviewController -> ReviewService: reviewBox(orderId, userId)
4. ReviewService -> tblOrders: Kiểm tra đơn của khách, đặt trên web, đã hoàn tất, còn hạn (D-74)
5. ReviewService -> tblReviews: Kiểm tra đơn chưa được đánh giá
6. ReviewService -> LoyaltyService: Tính điểm dự kiến theo cách tính đang cấu hình
7. ReviewController --> frmDonHang: Khối "Đánh giá đơn hàng", món nhận đánh giá, chính sách thưởng
8. kh -> frmDonHang: Chọn sao, nhập nhận xét, bấm "Gửi đánh giá"
9. frmDonHang -> ReviewController: Gửi kiểm tra trước
10. ReviewController -> ReviewService: precheck(sao, nhanXet)
11. ReviewService -> tblSettings: Lấy danh sách từ cấm
12. ReviewService --> ReviewController: Các từ bị vướng (rỗng nếu không có)
13. ReviewController --> frmDonHang: Tô sáng từ bị vướng, hỏi "Sửa lại" / "Vẫn gửi"
14. ReviewController --> frmDonHang: Hỏi xác nhận chính sách thưởng
15. kh -> frmDonHang: Bấm "Vẫn gửi" (có từ cấm) hoặc "Xác nhận gửi" (không có từ cấm)
16. frmDonHang -> ReviewController: Gửi đánh giá + mã CSRF
17. ReviewController -> ReviewService: submit(orderId, userId, sao, nhanXet)
18. ReviewService -> tblOrders: Khoá dòng đơn, kiểm tra lại chưa đánh giá
19. ReviewService -> tblReviews: Lưu, chưa hiện, đưa vào danh sách cần xử lý (UC-4.9)
20. ReviewController --> frmDonHang: "Đánh giá của bạn sẽ được tiệm xem lại trước khi hiện."
21. ReviewService -> tblReviews: Lưu, hiện ở các món còn bán trong đơn
22. ReviewService -> tblProducts: Tính lại điểm món
23. ReviewService -> LoyaltyService: Trao thưởng theo cách tính đang cấu hình
24. LoyaltyService -> tblUsers: Cộng điểm
25. LoyaltyService -> tblPointTransactions: Ghi sổ điểm "Thưởng đánh giá đơn <mã>"
26. ReviewController --> frmDonHang: "Cảm ơn bạn! Bạn nhận được X điểm."
27. ReviewService -> tblReviews: Vào danh sách cần liên hệ (UC-4.9, D-32), không thưởng
28. ReviewController --> frmDonHang: "Cảm ơn bạn đã góp ý. Tiệm sẽ liên hệ để hỗ trợ."
khung alt 13-14: Nhận xét có từ cấm | else 14: Không có từ cấm
khung alt 19-28: Có từ cấm, khách chọn "Vẫn gửi" | else 21: Không có từ cấm
khung alt 23-28: 3–5 sao | else 27: 1–2 sao
ghi chú: Đơn chưa hoàn tất: "Đánh giá sau khi nhận món…"; đơn đã đánh giá: "Bạn đã đánh giá đơn <mã> rồi."; hết hạn (lần đầu quá 7 ngày từ khi hoàn tất, gửi lại sau khi xoá quá 7 ngày từ lần gửi đầu): "Đã hết hạn đánh giá đơn này." (dừng ở bước 4–5, D-74). Sai dữ liệu: báo lỗi, giữ nội dung. Chọn 1–2 sao thì form ghi ngay "Đánh giá 1–2 sao không nhận thưởng." (D-40). Khách bấm "Sửa lại" thì quay về bước 8; bấm "Quay lại" ở hộp xác nhận thì chưa gửi. Khách bấm "Vẫn gửi" thì gửi thẳng, không qua hộp xác nhận chính sách thưởng (đánh giá chưa hiện, chưa có thưởng). Gửi lại sau khi xoá: tự duyệt như trên nhưng không trao thưởng (bỏ bước 23–25), báo "Cảm ơn bạn đã đánh giá lại đơn <mã>." (D-93). Lưu đánh giá, cộng điểm, ghi sổ điểm nằm trong cùng một giao dịch; mỗi đơn nhận thưởng một lần, chỉ cho lần gửi đầu (D-09). Lỗi ghi CSDL: xem TT-MAU.
```

### UC-4.2 Sửa, xoá đánh giá (khách tự làm)

```use-case
ma: UC-4.2
tieu-de: UC-4.2 Sửa, xoá đánh giá (khách tự làm)
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.2-xoa-danh-gia.drawio
---
tác nhân trái: kh = Khách hàng
uc chính: m = Sửa hoặc xoá đánh giá của đơn
uc: u1 = Kiểm tra đánh giá 1–2 sao, còn hạn 7 ngày từ lần gửi đầu
uc: u2 = Đánh giá lại (tự duyệt lại)
uc: u3 = Xác nhận xoá
uc: u4 = Đóng việc xử lý đánh giá (UC-4.9)
uc: u5 = Nhận quà đánh giá lại (D-29)
kh -- m
m include u1
u2 extend m
u3 extend m
u4 extend m
u5 extend m
```

```dac-ta
ma: UC-4.2
---
Tên: Sửa, xoá đánh giá (khách tự làm)
Tác nhân: Khách hàng (chủ của đánh giá)
Điều kiện đầu vào: Khách đã đăng nhập; đơn của khách có đánh giá 1–2 sao chưa bị xoá, chưa quá 7 ngày kể từ lần gửi đánh giá đầu tiên của đơn (D-74)
Luồng chính:
1. Tác nhân mở chi tiết đơn đã đánh giá
2. Hệ thống kiểm tra đánh giá còn được sửa / xoá (1–2 sao, còn trong hạn 7 ngày kể từ lần gửi đầu), hiển thị số sao, nhận xét, trạng thái, hạn còn lại và nút "Sửa", "Xoá"
3. Tác nhân bấm "Sửa", đổi số sao hoặc nhận xét, bấm "Lưu"
4. Hệ thống lưu bản mới, gỡ bản cũ khỏi trang món, tự duyệt lại như UC-4.1 (số sao, từ cấm), tính lại điểm món
5. Hệ thống báo "Đã cập nhật đánh giá." (bản mới vào danh sách cần xử lý thì báo tiệm sẽ xem lại)
Luồng phụ:
- Tại bước 3, bấm "Xoá": hệ thống hỏi "Xoá đánh giá này? Bạn có thể đánh giá lại đơn này đến <hạn> (7 ngày kể từ lần gửi đầu)."; đồng ý thì gỡ khỏi mọi món, tính lại điểm, ghi ai xoá và lúc nào; việc tiệm đang liên hệ tự đóng, quà đang giữ chờ bị huỷ; khách đánh giá lại được trong hạn cũ (UC-4.1), không đặt lại mốc (D-74); bản gửi lại không có thưởng đánh giá và không có quà đánh giá lại (D-93)
- Tại bước 2, đánh giá từ 3 sao: ẩn nút, báo "Đánh giá từ 3 sao không sửa, xoá được."
- Tại bước 2, đánh giá 1–2 sao đã quá 7 ngày: ẩn nút, báo "Đã hết hạn sửa đánh giá (7 ngày)."
- Tại bước 4, quán đang liên hệ về đánh giá này (UC-4.9): việc xử lý tự chuyển "xong"
- Tại bước 3, nhận xét mới chứa từ cấm: chưa lưu; hệ thống tô sáng từ bị vướng, cho chọn "Sửa lại" hoặc "Vẫn lưu" như UC-4.1 (D-30)
- Tại bước 4, nhân viên đã ghi "Khách đồng ý đánh giá lại", bản mới từ 3 sao và không chứa từ cấm: hệ thống hiện đánh giá, trao quà đánh giá lại, đóng việc xử lý, báo "Cảm ơn bạn! Bạn nhận được <quà>."
- Tại bước 4, nhân viên đã ghi "Khách đồng ý đánh giá lại" mà bản mới vẫn 1–2 sao, không chứa từ cấm: bản mới hiện thay bản cũ, không quà, đóng việc xử lý; chứa từ cấm thì vào lại danh sách cần xử lý
- Tại bước 4, khách tự sửa khi tiệm chưa xử lý xong (chưa ghi "Khách đồng ý đánh giá lại"): tự duyệt như UC-4.1; bản mới đạt thì hiện nhưng không có thưởng đánh giá và không có quà đánh giá lại; việc tiệm đang liên hệ tự chuyển "xong", quà đang giữ chờ bị huỷ (D-93)
Quy tắc:
- Chỉ chủ đánh giá tự sửa / xoá được
- Đánh giá 1–2 sao không nhận thưởng nhưng được sửa, xoá, đánh giá lại trong hạn 7 ngày. Quà đánh giá lại chỉ trao khi nhân viên đã xử lý, ghi "Khách đồng ý đánh giá lại" (UC-4.9) và bản mới từ 3 sao, không chứa từ cấm; quà theo cách chủ tiệm chọn ở UC-7.4: mã nhân viên tặng / nâng cấp lúc xử lý (mặc định) hoặc mức thưởng riêng (D-29)
- Chỉ đánh giá 1–2 sao được sửa, xoá, đánh giá lại, trong 7 ngày kể từ lần gửi đánh giá đầu tiên của đơn (tham số cấu hình); sửa, xoá rồi gửi lại không đặt lại mốc; đánh giá từ 3 sao không sửa, xoá, đánh giá lại được (D-31, D-74); mỗi đơn chỉ nhận thưởng một lần
- Mọi bản gửi sau lần gửi đầu của đơn (bản sửa, hoặc bản gửi lại sau khi xoá) là đánh giá lại: không có thưởng đánh giá thường của UC-4.1; chỉ có quà đánh giá lại khi đủ điều kiện ở trên (D-09, D-29, D-93)
- Giữ dấu vết sửa, xoá để quán tra cứu
Kết quả: Đánh giá được sửa (tự duyệt lại) hoặc gỡ khỏi các món; dấu vết được lưu
```

```hoat-dong
ma: HĐ-4.2
tieu-de: HĐ-4.2 Sửa, xoá đánh giá (khách tự làm)
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.2-sua-xoa-danh-gia.drawio
---
BẮT ĐẦU => A1
A1: Khách mở chi tiết đơn đã đánh giá => R1
R1? Đánh giá còn sửa / xoá được không? => [Đánh giá từ 3 sao] A2 ; [1–2 sao, quá 7 ngày] A3 ; [1–2 sao, còn hạn] A4
A2: Hệ thống ẩn nút, báo "Đánh giá từ 3 sao không sửa, xoá được." => KẾT THÚC
A3: Hệ thống ẩn nút, báo "Đã hết hạn sửa đánh giá (7 ngày)." => KẾT THÚC
A4: Hệ thống hiện số sao, nhận xét, hạn còn lại, nút "Sửa", "Xoá" => R2
R2? Khách muốn sửa hay xoá? => [Bấm "Xoá"] A5 ; [Bấm "Sửa"] A7
A5: Hệ thống hỏi "Xoá đánh giá này? Bạn có thể đánh giá lại đơn này đến <hạn> (7 ngày kể từ lần gửi đầu)." => R3
R3? Khách có đồng ý xoá không? => [Không xoá] A14 ; [Đồng ý xoá] A6
A14: Hệ thống đóng hộp hỏi, giữ nguyên đánh giá => KẾT THÚC
A6: Hệ thống gỡ đánh giá khỏi mọi món, tính lại điểm, ghi ai xoá và lúc nào; việc tiệm đang liên hệ tự đóng, quà giữ chờ bị huỷ => KẾT THÚC
A7: Khách đổi số sao hoặc nhận xét, bấm "Lưu" => R4
R4? Nhận xét mới có từ cấm không? => [Có từ cấm] A8 ; [Không có từ cấm] A9
A8: Hệ thống tô sáng từ bị vướng, cho chọn "Sửa lại" hoặc "Vẫn lưu" (D-30) => R5
R5? Khách chọn gì? => [Sửa lại] A7 ; [Vẫn lưu] A13
A9: Hệ thống lưu bản mới, gỡ bản cũ, tự duyệt lại như UC-4.1, tính lại điểm món => R6
R6? Nhân viên đã ghi "Khách đồng ý đánh giá lại" chưa (UC-4.9)? => [Chưa ghi] A10 ; [Đã ghi đồng ý] R7
R7? Bản mới được mấy sao? => [Từ 3 sao] A11 ; [Vẫn 1–2 sao] A12
A10: Hệ thống báo "Đã cập nhật đánh giá."; việc tiệm đang liên hệ (nếu có) tự chuyển "xong"; không có thưởng đánh giá, không có quà đánh giá lại => KẾT THÚC
A11: Hệ thống hiện đánh giá, trao quà đánh giá lại, đóng việc xử lý, báo "Cảm ơn bạn! Bạn nhận được <quà>." => KẾT THÚC
A12: Hệ thống hiện bản mới thay bản cũ, không quà, đóng việc xử lý => KẾT THÚC
A13: Hệ thống lưu bản mới nhưng chưa hiện, đưa vào danh sách cần xử lý, báo tiệm sẽ xem lại (D-30) => KẾT THÚC
```

### UC-4.3 Đổi điểm lấy mã giảm giá

```use-case
ma: UC-4.3
tieu-de: UC-4.3 Đổi điểm lấy mã giảm giá
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.3-doi-diem-lay-ma-giam-gia.drawio
---
tác nhân trái: kh = Khách hàng
uc chính: m = Đổi điểm lấy mã giảm giá
uc: u1 = Xem điểm, hạng, sổ điểm, ví mã
uc: u2 = Xác nhận đổi điểm
uc: u3 = Kiểm tra mã còn mở, đủ điểm, số lần
uc: u4 = Ghi sổ điểm, thêm mã vào ví
kh -- m
kh -- u1
m include u2
m include u3
m include u4
```

```dac-ta
ma: UC-4.3
---
Tên: Đổi điểm lấy mã giảm giá
Tác nhân: Khách hàng
Điều kiện đầu vào: Khách đã đăng nhập; có mã giảm giá đặt số điểm để đổi
Luồng chính:
1. Tác nhân mở trang "Điểm & ưu đãi" (/tai-khoan/diem)
2. Hệ thống hiển thị:
   a. Số điểm, hạng, tiến độ lên hạng
   b. Sổ điểm (ghi rõ điểm thưởng của đánh giá nào, điểm hoàn sự cố, điểm đã đổi)
   c. Các mã đổi được (ít điểm trước)
   d. Ví mã
3. Tác nhân bấm "Đổi" cạnh một mã
4. Hệ thống hỏi xác nhận: "Đổi X điểm lấy mã <CODE>? Điểm đã đổi không hoàn lại."
5. Tác nhân bấm "Xác nhận"
6. Hệ thống kiểm tra mã còn chạy, khách đủ điểm, chưa đổi quá số lần
7. Hệ thống trừ điểm, ghi sổ điểm "Đổi điểm lấy mã <CODE>", thêm mã vào ví
8. Hệ thống báo "Đã đổi điểm lấy mã <CODE>. Mã đã nằm trong ví…"
Luồng phụ:
- Tại bước 5, tác nhân bấm "Huỷ": không đổi gì
- Tại bước 6, thiếu điểm: "Bạn chưa đủ điểm: mã <CODE> cần X điểm."
- Tại bước 6, mã hết lượt hoặc hết hạn: "Mã <CODE> hiện không còn mở đổi điểm."
- Tại bước 6, đã đổi đủ số lần: "Bạn đã đổi mã <CODE> đủ N lần…"
Quy tắc:
- Điểm chỉ có từ thưởng đánh giá được duyệt (UC-4.1, 4.9), quà đánh giá lại theo mức thưởng riêng (UC-4.2, D-29), đơn tại quầy gắn tài khoản (UC-3.1, D-28) và hoàn tiền sự cố bằng điểm (UC-4.10); đơn hoàn tất không tự cộng điểm; điểm không hết hạn
- Cách tính điểm thưởng do chủ tiệm chọn ở UC-7.4: theo giá trị đơn (mặc định 10.000đ = 1 điểm, tính trên số khách thực trả) hoặc số điểm cố định mỗi đánh giá (D-10)
- Không trừ quá số dư; bấm hai lần cùng lúc vẫn trừ đúng
- Mã đổi điểm chỉ dùng khi có trong ví, không dùng ở quầy; đơn dùng mã bị huỷ thì mã quay về ví, điểm không hoàn
Kết quả: Điểm bị trừ, sổ điểm có dòng mới, mã nằm trong ví của khách
```

```hoat-dong
ma: HĐ-4.3
tieu-de: HĐ-4.3 Đổi điểm lấy mã giảm giá
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.3-doi-diem-lay-ma-giam-gia.drawio
---
BẮT ĐẦU => A1
A1: Khách mở trang Điểm & ưu đãi => A2
A2: Hệ thống hiện điểm, hạng, sổ điểm, mã đổi được, ví mã => A3
A3: Khách bấm "Đổi" cạnh một mã => A4
A4: Hệ thống hỏi xác nhận: "Đổi X điểm lấy mã? Điểm đã đổi không hoàn lại" => R1
R1? Khách xác nhận đổi không? => [Khách huỷ đổi] A5 ; [Khách xác nhận đổi] R2
A5: Đóng hộp xác nhận, không đổi điểm => KẾT THÚC
R2? Mã còn mở đổi điểm không? => [Hết hạn / hết lượt] A6 ; [Mã còn mở] R3
A6: Báo "Mã hiện không còn mở đổi điểm" => KẾT THÚC
R3? Khách có đủ điểm không? => [Thiếu điểm] A7 ; [Đủ điểm] R4
A7: Báo "Bạn chưa đủ điểm: mã cần X điểm" => KẾT THÚC
R4? Khách còn lượt đổi mã này không? => [Đã đổi đủ số lần] A8 ; [Còn lượt] A9
A8: Báo "Bạn đã đổi mã đủ N lần" => KẾT THÚC
A9: Hệ thống trừ điểm, ghi sổ điểm => A10
A10: Hệ thống thêm mã vào ví, báo đã đổi => KẾT THÚC
```

```tuan-tu
ma: TT-4.3
tieu-de: TT-4.3 Đổi điểm lấy mã giảm giá
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-tuan-tu/TT-4.3-doi-diem-lay-ma-giam-gia.drawio
---
kh = actor: Khách hàng
frmDiemUuDai = boundary: frmDiemUuDai
LoyaltyController = control: LoyaltyController
LoyaltyService = control: LoyaltyService
tblUsers = entity: tblUsers
tblCoupons = entity: tblCoupons
tblUserCoupons = entity: tblUserCoupons
tblPointTransactions = entity: tblPointTransactions
1. kh -> frmDiemUuDai: Mở trang Điểm & ưu đãi
2. frmDiemUuDai -> LoyaltyController: Yêu cầu trang điểm
3. LoyaltyController -> LoyaltyService: page(userId)
4. LoyaltyService -> tblUsers: Lấy số điểm, hạng
5. LoyaltyService -> tblCoupons: Lấy các mã đổi được
6. LoyaltyService -> tblUserCoupons: Lấy ví mã
7. LoyaltyService --> LoyaltyController: Dữ liệu trang
8. LoyaltyController --> frmDiemUuDai: Hiển thị điểm, mã đổi được, ví mã
9. kh -> frmDiemUuDai: Bấm "Đổi" cạnh một mã
10. frmDiemUuDai --> kh: Hỏi xác nhận "Đổi X điểm lấy mã? Điểm đã đổi không hoàn lại"
11. kh -> frmDiemUuDai: Bấm "Xác nhận"
12. frmDiemUuDai -> LoyaltyController: Gửi yêu cầu đổi mã
13. LoyaltyController -> LoyaltyService: redeem(userId, couponId)
14. LoyaltyService -> tblUsers: Khoá dòng khách, đọc số điểm
15. LoyaltyService -> tblCoupons: Đọc mã: còn mở, số điểm cần
16. LoyaltyService -> tblUserCoupons: Đếm số lần đã đổi mã này
17. LoyaltyService -> LoyaltyService: Kiểm tra mã còn mở, đủ điểm, chưa quá số lần
18. LoyaltyService -> tblUsers: Trừ điểm
19. LoyaltyService -> tblPointTransactions: Ghi sổ điểm "Đổi điểm lấy mã <CODE>"
20. LoyaltyService -> tblUserCoupons: Thêm mã vào ví
21. LoyaltyService --> LoyaltyController: Mã đã đổi
22. LoyaltyController --> frmDiemUuDai: "Đã đổi điểm lấy mã <CODE>"
23. LoyaltyService --> LoyaltyController: Lỗi: thiếu điểm / mã hết / đủ số lần
24. LoyaltyController --> frmDiemUuDai: Hiển thị thông báo lỗi
khung alt 18-24: Đủ điều kiện | else 23: Không đủ điều kiện
ghi chú: Khách bấm Huỷ ở hộp xác nhận thì đóng hộp, không gửi yêu cầu. Trừ điểm, ghi sổ điểm, thêm mã vào ví nằm trong cùng một giao dịch. Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

### UC-4.4 Gửi liên hệ

```use-case
ma: UC-4.4
tieu-de: UC-4.4 Gửi liên hệ
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.4-gui-lien-he.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
tác nhân phải: g = Gmail
uc chính: m = Gửi liên hệ
uc: u1 = Nhập captcha
uc: u2 = Chặn gửi quá nhiều, lọc spam
uc: u3 = Gắn tin với tài khoản
uc: u4 = Gửi email xác nhận đã nhận liên hệ
kvl -- m
g -- u4
m include u1
m include u2
m include u4
u3 extend m
kh kế thừa kvl
```

```dac-ta
ma: UC-4.4
---
Tên: Gửi liên hệ
Tác nhân: Khách vãng lai, Khách hàng (chính); Gmail (phụ)
Điều kiện đầu vào: Không
Luồng chính:
1. Tác nhân mở trang Liên hệ (/lien-he)
2. Hệ thống hiển thị số điện thoại, địa chỉ, mạng xã hội, bản đồ và form
3. Tác nhân nhập và bấm Gửi:
   a. Họ tên, email
   b. Số điện thoại, mã đơn liên quan (không bắt buộc)
   c. Nội dung, captcha
4. Hệ thống chặn gửi quá nhiều và lọc máy spam bằng ô bẫy ẩn
5. Hệ thống kiểm tra dữ liệu, lưu tin ở trạng thái "Mới"; số tin mới ở menu quản trị tăng 1
6. Hệ thống gửi email xác nhận "Tiệm đã nhận liên hệ của bạn" (mã tin, tóm tắt nội dung) tới email người gửi qua Gmail (D-41)
7. Hệ thống báo "Đã gửi tin nhắn thành công. Tiệm sẽ phản hồi bạn sớm nhất có thể."
Luồng phụ:
- Tại bước 4, gửi quá nhanh: "Bạn đã gửi nhiều tin nhắn trong thời gian ngắn…"
- Tại bước 4, máy spam: không lưu, không gửi email nhưng vẫn báo thành công
- Tại bước 5, sai dữ liệu: báo lỗi từng ô, giữ nội dung đã nhập, quay lại bước 3
- Tại bước 6, gửi email lỗi: chỉ ghi nhật ký, tin vẫn được lưu
Quy tắc:
- Có captcha ảnh; tối đa 3 tin mỗi máy trong 10 phút
- Họ tên 2–100 ký tự; email hợp lệ; điện thoại 10 số bắt đầu bằng 0; nội dung 10–2000 ký tự
- Đã đăng nhập thì tin gắn với tài khoản để quán nối với đơn
- Ở quy trình QT-4, gửi liên hệ là nhánh tuỳ chọn (D-41)
Kết quả: Tin liên hệ được lưu ở trạng thái Mới để nhân viên xử lý (UC-4.6); người gửi nhận email xác nhận
```

```hoat-dong
ma: HĐ-4.4
tieu-de: HĐ-4.4 Gửi liên hệ
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.4-gui-lien-he.drawio
---
BẮT ĐẦU => A1
A1: Khách mở trang Liên hệ => A2
A2: Hệ thống hiện thông tin tiệm, bản đồ và form => A3
A3: Khách nhập họ tên, email, nội dung, captcha; bấm Gửi => R1
R1? Có gửi quá nhanh hoặc là máy spam không? => [Quá 3 tin trong 10 phút] A4 ; [Máy spam (ô bẫy có dữ liệu)] A5 ; [Bình thường] R2
A4: Hệ thống báo "Bạn đã gửi nhiều tin nhắn trong thời gian ngắn…" => KẾT THÚC
A5: Hệ thống không lưu, không gửi email nhưng vẫn báo thành công => KẾT THÚC
R2? Dữ liệu có hợp lệ không? => [Sai dữ liệu] A6 ; [Hợp lệ] A7
A6: Hệ thống báo lỗi từng ô, giữ nội dung đã nhập => A3
A7: Hệ thống lưu tin "Mới", tăng số tin mới ở menu quản trị => A8
A8: Hệ thống gửi email xác nhận qua Gmail (gửi lỗi thì chỉ ghi nhật ký) => A9
A9: Hệ thống báo "Đã gửi tin nhắn thành công. Tiệm sẽ phản hồi bạn sớm nhất có thể." => KẾT THÚC
```

```tuan-tu
ma: TT-4.4
tieu-de: TT-4.4 Gửi liên hệ
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-tuan-tu/TT-4.4-gui-lien-he.drawio
---
kvl = actor: Khách vãng lai / Khách hàng
frmLienHe = boundary: frmLienHe
ContactController = control: ContactController
RateLimiter = control: RateLimiter
ContactService = control: ContactService
MailService = control: MailService
tblContacts = entity: tblContacts
tblActivityLogs = entity: tblActivityLogs
gm = actor: Gmail
1. kvl -> frmLienHe: Nhập họ tên, email, nội dung, captcha; bấm Gửi
2. frmLienHe -> ContactController: Gửi form + mã CSRF
3. ContactController -> RateLimiter: Đếm tin của máy trong 10 phút
4. ContactController --> frmLienHe: "Bạn đã gửi nhiều tin nhắn trong thời gian ngắn…"
5. ContactController -> ContactController: Kiểm tra ô bẫy ẩn
6. ContactController --> frmLienHe: Báo thành công, không lưu, không gửi thư
7. ContactController -> ContactService: submit(duLieu, userId)
8. ContactService -> ContactService: Kiểm tra captcha và từng ô
9. ContactService --> ContactController: Lỗi từng ô
10. ContactController --> frmLienHe: Báo lỗi từng ô, giữ nội dung đã nhập
11. ContactService -> tblContacts: Lưu tin "Mới" (đã đăng nhập thì gắn tài khoản)
12. ContactService -> MailService: Gửi thư xác nhận (mã tin, tóm tắt nội dung) sau khi lưu
13. MailService -> gm: Gửi thư "Tiệm đã nhận liên hệ của bạn" tới email người gửi
14. gm --> MailService: Báo lỗi gửi
15. MailService -> tblActivityLogs: Ghi nhật ký không gửi được thư
16. ContactController --> frmLienHe: "Đã gửi tin nhắn thành công. Tiệm sẽ phản hồi bạn sớm nhất có thể."
khung break 4-4: Quá 3 tin trong 10 phút
khung break 6-6: Ô bẫy có dữ liệu (máy spam)
khung alt 9-16: Sai dữ liệu | else 11: Hợp lệ
khung opt 14-15: Gmail báo lỗi
ghi chú: Số tin mới ở menu quản trị đếm từ các tin "Mới" trong tblContacts. Lỗi gửi thư không làm mất tin đã lưu (D-41). Tin được xử lý ở UC-4.6, trả lời qua email ở UC-4.7. Lỗi ghi CSDL: xem TT-MAU.
```

### UC-4.5 Xem tin tức, bình luận

```use-case
ma: UC-4.5
tieu-de: UC-4.5 Xem tin tức, bình luận
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.5-xem-tin-tuc-binh-luan.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
uc chính: m = Xem tin tức
uc: u1 = Bình luận dưới bài
uc: u2 = Lọc theo chuyên mục
uc: u3 = Đăng nhập
uc: u4 = Sửa / xoá bình luận của mình
uc: u5 = Kiểm tra chống spam, từ cấm
kvl -- m
kh -- u1
kh -- u4
u2 extend m
u1 extend m
u1 include u3
u1 include u5
u4 include u5
kh kế thừa kvl
```

```dac-ta
ma: UC-4.5
---
Tên: Xem tin tức, bình luận
Tác nhân: Khách vãng lai (xem), Khách hàng (bình luận)
Điều kiện đầu vào: Không (bình luận cần đăng nhập, tài khoản không bị khoá quyền bình luận)
Luồng chính:
1. Tác nhân mở trang Tin tức (/tin-tuc), lọc theo chuyên mục nếu muốn
2. Hệ thống liệt kê bài đã đăng, mới nhất trước, kèm 3 bài mới nhất
3. Tác nhân bấm một bài
4. Hệ thống hiển thị nội dung, 3 bài cùng chuyên mục và các bình luận
5. Tác nhân nhập bình luận và bấm Gửi
6. Hệ thống kiểm tra chống spam và từ cấm; hợp lệ thì lưu, hiển thị ngay và báo "Đã gửi bình luận. Cảm ơn bạn!"
7. Tác nhân có thể bấm "Sửa" hoặc "Xoá" ở bình luận của mình; bản sửa được kiểm tra như bước 6, hiện kèm nhãn "(đã sửa)"; xoá thì hỏi xác nhận rồi gỡ bình luận (D-56)
Luồng phụ:
- Tại bước 5, chưa đăng nhập: bấm "Đăng nhập để bình luận", đăng nhập bằng mật khẩu hoặc Google (UC-1.2, UC-1.3), xong quay lại đúng ô bình luận
- Tại bước 5, tài khoản bị khoá quyền bình luận: không hiện ô nhập, báo "Bạn tạm thời không thể bình luận."; khách vẫn mua hàng bình thường
- Tại bước 4, bài không tồn tại, chưa tới giờ đăng hoặc đã gỡ: trang 404 có tiêu đề "Không tìm thấy bài viết" kèm câu "Bài viết không tồn tại hoặc đã bị gỡ."
- Tại bước 6, sai độ dài, gửi quá nhanh ("Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp."), trùng bình luận vừa gửi trong 10 phút, có đường link, hoặc đã đủ số bình luận cho phép: báo lý do, giữ nội dung, quay lại bước 5
- Tại bước 6, có từ cấm: chưa lưu; hệ thống tô sáng từ bị vướng, cho chọn "Sửa lại" (quay lại bước 5) hoặc "Vẫn gửi": lưu nhưng chưa hiện, vào danh sách chờ xem lại, báo "Bình luận sẽ hiện sau khi tiệm xem lại." (như đánh giá, D-30, D-62)
- Tại bước 7, bình luận đã sửa đủ 3 lần, quá 24 giờ kể từ khi gửi hoặc tiệm đã trả lời: ẩn nút "Sửa", báo "Bình luận này không sửa được nữa. Bạn vẫn có thể xoá."
- Tại bước 7, khách không đồng ý xoá: giữ nguyên bình luận
Quy tắc:
- 6 bài mỗi trang; chỉ hiện bài đã đăng và tới giờ đăng
- Bình luận 2–1.000 ký tự, không chứa đường link; mỗi tài khoản cách nhau ít nhất 30 giây; tối đa 5 bình luận mỗi bài và 20 bình luận mỗi ngày (bình luận đã xoá vẫn tính); không nhận bình luận trùng nội dung trong 10 phút (D-62)
- Từ cấm dùng chung danh sách với đánh giá (UC-7.4), so khớp theo nguyên từ, không phân biệt chữ hoa, chữ thường (D-30)
- Khách chỉ sửa, xoá bình luận của chính mình; sửa tối đa 3 lần trong 24 giờ kể từ khi gửi; tiệm đã trả lời thì chỉ xoá được; giữ dấu vết sửa, xoá (D-62)
- Bình luận hợp lệ hiện ngay; bình luận "Vẫn gửi" chờ nhân viên xem lại; nhân viên, chủ tiệm chỉ ẩn bình luận vi phạm kèm lý do, không xoá bình luận của khách (UC-4.11, D-56); bình luận bị ẩn thì khách thấy lý do; xoá bình luận thì xoá luôn câu trả lời của tiệm
- Các con số trên là tham số cấu hình ở UC-7.4, có giá trị mặc định (D-27)
Kết quả: Khách đọc được bài; bình luận hợp lệ hiện dưới bài, bình luận vướng từ cấm chờ tiệm xem lại
```

```hoat-dong
ma: HĐ-4.5
tieu-de: HĐ-4.5 Gửi, sửa, xoá bình luận
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.5-gui-sua-xoa-binh-luan.drawio
---
BẮT ĐẦU => A1
A1: Khách mở bài viết, xem bình luận; chưa đăng nhập thì bấm "Đăng nhập để bình luận", đăng nhập bằng mật khẩu hoặc Google (UC-1.2 hoặc UC-1.3) rồi quay lại => R1
R1? Khách muốn làm gì? => [Gửi bình luận mới] R2 ; [Sửa bình luận của mình] R3 ; [Xoá bình luận của mình] A5
R2? Tài khoản có bị khoá quyền bình luận không? => [Bị khoá] A2 ; [Không bị khoá] A3
A2: Hệ thống không hiện ô nhập, báo "Bạn tạm thời không thể bình luận." => KẾT THÚC
R3? Bình luận còn sửa được không? => [Không sửa được] A12 ; [Còn sửa được] A4
A12: Hệ thống ẩn nút "Sửa", báo lý do (bị khoá, đã sửa 3 lần, quá 24 giờ hoặc tiệm đã trả lời); vẫn cho xoá => KẾT THÚC
A4: Hệ thống mở ô sửa với nội dung cũ => A3
A3: Khách nhập hoặc sửa nội dung, bấm "Gửi" => R4
R4? Bình luận có hợp lệ không? => [Vi phạm giới hạn] A8 ; [Có từ cấm] A9 ; [Hợp lệ] A10
A8: Hệ thống báo lý do (độ dài, gửi quá nhanh, trùng bình luận vừa gửi, có link, quá số bình luận), giữ nội dung => A3
A9: Hệ thống tô sáng từ bị vướng, cho chọn "Sửa lại" hoặc "Vẫn gửi" (D-30) => R5
R5? Khách chọn gì? => [Sửa lại] A3 ; [Vẫn gửi] A11
A11: Hệ thống lưu nhưng chưa hiện, đưa vào danh sách chờ xem lại, báo "Bình luận sẽ hiện sau khi tiệm xem lại." => KẾT THÚC
A10: Hệ thống lưu, bình luận hiện ngay (bản sửa thay bản cũ, gắn nhãn "(đã sửa)"), ghi dấu vết => KẾT THÚC
A5: Hệ thống hỏi "Xoá bình luận này?" => R6
R6? Khách có đồng ý xoá không? => [Không xoá] A6 ; [Đồng ý xoá] A7
A6: Hệ thống đóng hộp hỏi, giữ nguyên bình luận => KẾT THÚC
A7: Hệ thống gỡ bình luận và câu trả lời của tiệm (nếu có), ghi dấu vết => KẾT THÚC
```

### UC-4.6 Xử lý liên hệ

```use-case
ma: UC-4.6
tieu-de: UC-4.6 Xử lý liên hệ
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.6-xu-ly-lien-he.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Xử lý liên hệ
uc: u1 = Xoá tin rác
uc: u2 = Lọc, tìm tin liên hệ
uc: u3 = Đánh dấu đã xử lý / mở lại
uc: u4 = Trả lời qua email (UC-4.7)
nv -- m
cta -- u1
m include u2
m include u3
u4 extend m
u1 extend m
cta kế thừa nv
```

```dac-ta
ma: UC-4.6
---
Tên: Xử lý liên hệ
Tác nhân: Nhân viên, Chủ tiệm (Admin)
Điều kiện đầu vào: Người xử lý đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân bấm "Liên hệ" ở menu quản trị (có huy hiệu số tin mới)
2. Hệ thống liệt kê tin mới nhất trước; lọc Mới / Đã xử lý; tìm theo tên, email, điện thoại, nội dung
3. Tác nhân mở một tin
4. Hệ thống hiển thị họ tên, email, điện thoại, nội dung, thời điểm và các nút "Trả lời qua email", "Tặng mã", "Tạo ticket" (UC-4.10)
5. Tác nhân liên hệ khách (gọi điện hoặc UC-4.7)
6. Tác nhân bấm "Đánh dấu đã xử lý"
7. Hệ thống đổi trạng thái, lưu ai xử lý, lúc nào, ghi nhật ký, báo "Đã đánh dấu tin nhắn là đã xử lý."
Luồng phụ:
- Tại bước 6, bấm "Mở lại": tin về "Mới", báo "Đã mở lại tin nhắn."
- Tại bước 3, tin đã bị xoá: "Tin nhắn không tồn tại hoặc đã bị xoá."
- Nhân viên bấm Xoá: bị chặn vì không đủ quyền
Quy tắc:
- 20 tin mỗi trang; hai trạng thái Mới / Đã xử lý
- Nhân viên và chủ tiệm đều đánh dấu được; chỉ chủ tiệm xoá
- Mọi thao tác ghi nhật ký
Kết quả: Tin liên hệ được xử lý và có dấu vết người xử lý
```

### UC-4.7 Gửi email CSKH

```use-case
ma: UC-4.7
tieu-de: UC-4.7 Gửi email CSKH
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.7-gui-email-cskh.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: g = Gmail
uc chính: m = Gửi email CSKH
uc: u1 = Chọn mẫu thư
uc: u2 = Lưu lịch sử thư
uc: u3 = Gửi thư qua Gmail
nv -- m
g -- u3
m include u3
u1 extend m
m include u2
cta kế thừa nv
```

```dac-ta
ma: UC-4.7
---
Tên: Gửi email CSKH
Tác nhân: Nhân viên, Chủ tiệm (Admin) (chính); Gmail (phụ)
Điều kiện đầu vào: Người xử lý đã đăng nhập; khách có email trong hệ thống
Luồng chính:
1. Tác nhân bấm "Trả lời qua email" ở chi tiết liên hệ, đơn hàng, khách hàng, đánh giá hoặc sự cố
2. Hệ thống hiển thị form:
   a. Người nhận điền sẵn (không sửa)
   b. Tiêu đề điền sẵn ("Re: Liên hệ từ <tên>" / "Về đơn hàng <mã>")
   c. Nội dung, mẫu thư (xin lỗi, cảm ơn, hướng dẫn)
3. Tác nhân soạn và bấm "Gửi"
4. Hệ thống kiểm tra, dựng thư kèm chân thư tên và điện thoại tiệm, gửi qua Gmail
5. Hệ thống lưu thư vào lịch sử, chuyển tin liên hệ sang "Đã xử lý"
6. Hệ thống báo "Đã gửi email cho <email>."
Luồng phụ:
- Tại bước 4, gửi lỗi (chưa cấu hình, mất kết nối): lưu nháp, báo "Chưa gửi được email: <lỗi>. Nội dung đã được lưu nháp."
- Tại bước 1, khách không có email: ẩn form, gợi ý gọi điện
Quy tắc:
- Chỉ gửi tới email có sẵn trong hệ thống (tin liên hệ, tài khoản khách, ticket sự cố của khách không có tài khoản; D-75), không gõ địa chỉ tự do
- Tiêu đề 3–150 ký tự, nội dung 10–5000 ký tự; tối đa 20 thư mỗi người mỗi giờ
- Không gửi mật khẩu hay thông tin thanh toán đầy đủ
- Lịch sử thư hiện ở trang liên hệ, đơn, khách
Kết quả: Khách nhận email; thư được lưu trong lịch sử
```

```hoat-dong
ma: HĐ-4.7
tieu-de: HĐ-4.7 Gửi email CSKH
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.7-gui-email-cskh.drawio
---
BẮT ĐẦU => A1
A1: Nhân viên bấm "Trả lời qua email" ở liên hệ, đơn, khách, đánh giá hoặc sự cố => R1
R1? Khách có email trong hệ thống không? => [Không có email] A2 ; [Có email] A3
A2: Hệ thống ẩn form, gợi ý gọi điện => KẾT THÚC
A3: Hệ thống hiện form: người nhận, tiêu đề điền sẵn, nội dung, mẫu thư => A4
A4: Nhân viên soạn thư, bấm "Gửi" => R2
R2? Thư hợp lệ và chưa vượt 20 thư mỗi giờ? => [Sai dữ liệu / vượt giới hạn] A5 ; [Hợp lệ] A6
A5: Hệ thống báo lỗi, giữ nội dung đã soạn => A4
A6: Hệ thống dựng thư kèm chân thư tên, điện thoại tiệm, gửi qua Gmail => R3
R3? Gmail có gửi được thư không? => [Gửi lỗi] A7 ; [Gửi được] A8
A7: Hệ thống lưu nháp, báo "Chưa gửi được email: <lỗi>. Nội dung đã được lưu nháp." => KẾT THÚC
A8: Hệ thống lưu thư vào lịch sử, chuyển tin liên hệ sang "Đã xử lý" => A9
A9: Hệ thống báo "Đã gửi email cho <email>." => KẾT THÚC
```

```tuan-tu
ma: TT-4.7
tieu-de: TT-4.7 Gửi email CSKH
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-tuan-tu/TT-4.7-gui-email-cskh.drawio
---
nv = actor: Nhân viên
frmEmailCSKH = boundary: frmEmailCSKH
CustomerMailController = control: CustomerMailController
CustomerMailService = control: CustomerMailService
MailService = control: MailService
tblContacts = entity: tblContacts
tblCustomerEmails = entity: tblCustomerEmails
gm = actor: Gmail
1. nv -> frmEmailCSKH: Bấm "Trả lời qua email" (từ liên hệ, đơn, khách, đánh giá, sự cố)
2. frmEmailCSKH -> CustomerMailController: Yêu cầu form (nguồn, mã)
3. CustomerMailController -> CustomerMailService: prepare(nguon, ma)
4. CustomerMailService -> tblContacts: Lấy email người nhận (nguồn khác: email tài khoản khách; sự cố của khách không có tài khoản: email ghi trên ticket)
5. CustomerMailController --> frmEmailCSKH: Người nhận (không sửa), tiêu đề điền sẵn, mẫu thư
6. nv -> frmEmailCSKH: Soạn nội dung, bấm "Gửi"
7. frmEmailCSKH -> CustomerMailController: Gửi thư + mã CSRF
8. CustomerMailController -> CustomerMailService: send(nguon, ma, tieuDe, noiDung, staffId)
9. CustomerMailService -> tblCustomerEmails: Đếm thư người này đã gửi trong 1 giờ
10. CustomerMailService -> CustomerMailService: Kiểm tra tiêu đề, nội dung, giới hạn 20 thư mỗi giờ
11. CustomerMailService -> MailService: Dựng thư kèm chân thư tên, điện thoại tiệm
12. MailService -> gm: Gửi thư
13. gm --> MailService: Đã nhận thư
14. CustomerMailService -> tblCustomerEmails: Lưu thư vào lịch sử
15. CustomerMailService -> tblContacts: Chuyển tin liên hệ sang "Đã xử lý"
16. CustomerMailController --> frmEmailCSKH: "Đã gửi email cho <email>."
17. gm --> MailService: Lỗi (chưa cấu hình, mất kết nối)
18. CustomerMailService -> tblCustomerEmails: Lưu nháp
19. CustomerMailController --> frmEmailCSKH: "Chưa gửi được email: <lỗi>. Nội dung đã được lưu nháp."
khung alt 13-19: Gửi được | else 17: Gửi lỗi
khung opt 15-15: Mở từ tin liên hệ
ghi chú: Khách không có email: ẩn form, gợi ý gọi điện (dừng ở bước 5). Chỉ gửi tới email có sẵn trong hệ thống. Sai dữ liệu hoặc vượt 20 thư mỗi giờ: báo lỗi, giữ nội dung (dừng ở bước 10). Không gửi mật khẩu hay thông tin thanh toán đầy đủ. Lịch sử thư hiện ở trang liên hệ, đơn, khách. Lỗi ghi CSDL: xem TT-MAU.
```

### UC-4.8 Xử lý khách không hài lòng (tặng, nâng cấp mã giảm giá)

```use-case
ma: UC-4.8
tieu-de: UC-4.8 Xử lý khách không hài lòng (tặng, nâng cấp mã giảm giá)
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.8-xu-ly-khach-khong-hai-long.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
uc chính: m = Tặng mã giảm giá cho khách
uc: u1 = Nâng cấp mã trong ví khách
uc: u2 = Chọn mẫu mã hoặc tạo nhanh mã
uc: u3 = Gửi email báo khách (UC-4.7)
uc: u4 = Giữ mã chờ đánh giá lại (D-29)
uc: u5 = Thêm mã vào ví khách
nv -- m
nv -- u1
kh -- u5
m include u2
m include u5
u3 extend m
u4 extend m
cta kế thừa nv
```

```dac-ta
ma: UC-4.8
---
Tên: Xử lý khách không hài lòng (tặng, nâng cấp mã giảm giá)
Tác nhân: Nhân viên, Chủ tiệm (Admin) (khách hàng nhận mã)
Điều kiện đầu vào: Người xử lý đã đăng nhập; khách có tài khoản
Luồng chính:
1. Tác nhân bấm "Tặng mã" từ đánh giá xấu, tin liên hệ, sự cố hoặc chi tiết khách
2. Hệ thống điền sẵn khách, hiển thị form: mẫu mã tặng hoặc tạo nhanh mã mới, lý do, tuỳ chọn gửi email
3. Tác nhân chọn mã, nhập lý do và bấm "Tặng"
4. Hệ thống kiểm tra mã còn hiệu lực, giá trị trong mức cho phép của người tặng, khách chưa nhận mã tặng trong 30 ngày
5. Hệ thống thêm mã vào ví khách kèm lý do và người tặng
6. Nếu chọn gửi email, hệ thống gửi thư "Tiệm gửi bạn mã <CODE>…" (UC-4.7)
7. Hệ thống báo "Đã tặng mã <CODE> cho <tên khách>."
Luồng phụ:
- Tại bước 1, khách đã có mã trong ví (thường gặp với tài khoản đánh giá xấu): tác nhân bấm "Nâng cấp mã", chọn mã, tăng giá trị hoặc gia hạn, nhập lý do; hệ thống lưu mức mới, ghi người nâng cấp, báo khách
- Tại bước 1, mở từ đánh giá xấu (UC-4.9) và chủ tiệm chọn quà đánh giá lại là "mã nhân viên tặng / nâng cấp" (UC-7.4): hệ thống giữ mã tặng hoặc mức nâng cấp ở trạng thái "Chờ đánh giá lại", chưa vào ví, báo khách quà sẽ nhận khi đánh giá lại đạt từ 3 sao
- Tại bước 1, khách không có tài khoản: không tặng vào ví được, gợi ý đọc mã công khai qua điện thoại
- Tại bước 4, mã hết hạn: "Mã <CODE> hiện không còn hiệu lực."
- Tại bước 4, vượt mức cho phép của nhân viên: "Giá trị vượt mức cho phép, cần chủ tiệm thực hiện."
- Tại bước 4, thiếu lý do: "Vui lòng nhập lý do."
- Tại bước 4, khách đã nhận mã tặng trong 30 ngày: "Khách đã nhận mã tặng trong 30 ngày qua. Bạn có thể nâng cấp mã khách đang có." (D-75)
- Tại bước 6, gửi thư lỗi: mã vẫn được tặng
Quy tắc:
- Mã tặng chỉ dùng khi có trong ví, dùng một lần; đơn dùng mã bị huỷ thì mã quay về ví; khách thấy nhãn "Quà từ tiệm"
- Nhân viên tặng / nâng cấp trong mức trần chủ tiệm đặt; vượt mức thì chủ tiệm làm
- Mỗi khách tối đa 1 mã tặng trong 30 ngày; nâng cấp mã không tính thêm lượt
- Mức trần của nhân viên là tham số cấu hình, mặc định 50.000đ mỗi lần, 5 lần mỗi tháng (D-27)
- Mã "Chờ đánh giá lại" (D-29): đánh giá lại được hệ thống duyệt thì mã vào ví / mức nâng cấp có hiệu lực; khách không đồng ý đánh giá lại, bản mới không đạt, hoặc hết hạn đánh giá lại (7 ngày kể từ lần gửi đầu, D-74) mà khách chưa đánh giá lại thì huỷ (D-75)
Kết quả: Khách có mã tặng hoặc mã được nâng cấp trong ví (hoặc mã chờ đánh giá lại), có ghi lý do và người làm
```

```hoat-dong
ma: HĐ-4.8
tieu-de: HĐ-4.8 Xử lý khách không hài lòng
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.8-xu-ly-khach-khong-hai-long.drawio
---
BẮT ĐẦU => A1
A1: Nhân viên bấm "Tặng mã" từ đánh giá xấu, tin liên hệ, sự cố hoặc chi tiết khách => R1
R1? Khách có tài khoản không? => [Khách không có tài khoản] A2 ; [Có tài khoản] R2
A2: Hệ thống không tặng vào ví được, gợi ý đọc mã công khai qua điện thoại => KẾT THÚC
R2? Tặng mã mới hay nâng cấp mã khách đang có? => [Tặng mã mới] A3 ; [Nâng cấp mã trong ví] A4
A3: Nhân viên chọn mẫu mã hoặc tạo nhanh mã mới, nhập lý do, bấm "Tặng" => R3
A4: Nhân viên chọn mã trong ví, tăng giá trị hoặc gia hạn, nhập lý do => R3
R3? Mã, lý do và mức có hợp lệ không? => [Mã hết hạn / thiếu lý do / đã tặng trong 30 ngày] A5 ; [Vượt mức của nhân viên] A6 ; [Hợp lệ] R4
A5: Hệ thống báo "Mã <CODE> hiện không còn hiệu lực." / "Vui lòng nhập lý do." / "Khách đã nhận mã tặng trong 30 ngày qua…" (D-75) => R2
A6: Hệ thống báo "Giá trị vượt mức cho phép, cần chủ tiệm thực hiện." => KẾT THÚC
R4? Đây có phải quà đánh giá lại không (mở từ đánh giá xấu, UC-7.4 chọn mã nhân viên tặng)? => [Quà đánh giá lại (D-29)] A7 ; [Tặng thường] A8
A7: Hệ thống giữ mã / mức nâng cấp ở "Chờ đánh giá lại", báo khách quà nhận khi đánh giá lại từ 3 sao => KẾT THÚC
A8: Hệ thống thêm mã vào ví (hoặc lưu mức nâng cấp) kèm lý do và người làm => A9
A9: Hệ thống gửi thư "Tiệm gửi bạn mã <CODE>…" nếu được chọn (gửi lỗi thì mã vẫn được tặng) => A10
A10: Hệ thống báo "Đã tặng mã <CODE> cho <tên khách>." => KẾT THÚC
```

```tuan-tu
ma: TT-4.8
tieu-de: TT-4.8 Xử lý khách không hài lòng (tặng, nâng cấp mã giảm giá)
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-tuan-tu/TT-4.8-xu-ly-khach-khong-hai-long.drawio
---
nv = actor: Nhân viên
frmTangMa = boundary: frmTangMa
CouponGiftController = control: CouponGiftController
CouponGiftService = control: CouponGiftService
MailService = control: MailService
tblCoupons = entity: tblCoupons
tblSettings = entity: tblSettings
tblUserCoupons = entity: tblUserCoupons
tblActivityLogs = entity: tblActivityLogs
1. nv -> frmTangMa: Bấm "Tặng mã" từ đánh giá xấu, liên hệ, sự cố hoặc chi tiết khách
2. frmTangMa -> CouponGiftController: Yêu cầu form (khách, nguồn)
3. CouponGiftController -> CouponGiftService: prepare(userId, nguon)
4. CouponGiftService -> tblUserCoupons: Lấy mã khách đang có trong ví
5. CouponGiftController --> frmTangMa: Form: mẫu mã / tạo nhanh mã, lý do, tuỳ chọn gửi email; nút "Nâng cấp mã"
6. nv -> frmTangMa: Chọn mã mới (hoặc mã trong ví để nâng cấp), nhập lý do, bấm "Tặng"
7. frmTangMa -> CouponGiftController: Gửi + mã CSRF
8. CouponGiftController -> CouponGiftService: gift(userId, ma, mucMoi, lyDo, staffId)
9. CouponGiftService -> tblCoupons: Kiểm tra mã còn hiệu lực
10. CouponGiftService -> tblSettings: Lấy mức trần của nhân viên
11. CouponGiftService -> tblUserCoupons: Đếm mã tặng của khách trong 30 ngày, lượt tặng của nhân viên trong tháng
12. CouponGiftService --> CouponGiftController: Lỗi: mã hết hạn / thiếu lý do / vượt mức / đã tặng trong 30 ngày
13. CouponGiftController --> frmTangMa: Báo lỗi tương ứng
14. CouponGiftService -> CouponGiftService: Xét quà đánh giá lại (mở từ đánh giá xấu, cách chọn ở UC-7.4)
15. CouponGiftService -> tblUserCoupons: Giữ mã / mức nâng cấp ở "Chờ đánh giá lại" (D-29)
16. CouponGiftController --> frmTangMa: Báo khách quà sẽ nhận khi đánh giá lại đạt từ 3 sao
17. CouponGiftService -> tblUserCoupons: Thêm mã vào ví / lưu mức nâng cấp, kèm lý do, người làm
18. CouponGiftService -> tblActivityLogs: Ghi nhật ký tặng / nâng cấp mã
19. CouponGiftService -> MailService: Gửi thư "Tiệm gửi bạn mã <CODE>…" (UC-4.7)
20. CouponGiftController --> frmTangMa: "Đã tặng mã <CODE> cho <tên khách>."
khung alt 12-20: Không hợp lệ | else 14: Hợp lệ
khung alt 15-20: Quà đánh giá lại (mở từ đánh giá xấu, UC-7.4 chọn mã nhân viên tặng) | else 17: Tặng thường
khung opt 19-19: Có chọn gửi email
ghi chú: Khách không có tài khoản: không tặng vào ví được, gợi ý đọc mã công khai qua điện thoại (dừng ở bước 5). Tạo nhanh mã mới thì thêm mã vào tblCoupons trước bước 9 (theo TT-MAU). Thông báo lỗi: "Mã <CODE> hiện không còn hiệu lực.", "Vui lòng nhập lý do.", "Giá trị vượt mức cho phép, cần chủ tiệm thực hiện.", "Khách đã nhận mã tặng trong 30 ngày qua. Bạn có thể nâng cấp mã khách đang có." (D-75). Mức trần mặc định 50.000đ mỗi lần, 5 lần mỗi tháng (D-27); mỗi khách tối đa 1 mã tặng trong 30 ngày, nâng cấp không tính thêm lượt. Gửi thư lỗi thì mã vẫn được tặng. Lỗi ghi CSDL: xem TT-MAU.
```

### UC-4.9 Xử lý đánh giá

```use-case
ma: UC-4.9
tieu-de: UC-4.9 Xử lý đánh giá
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.9-xu-ly-danh-gia.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
uc chính: m = Xử lý đánh giá
uc: u1 = Liên hệ khách, ghi kết quả
uc: u2 = Cho hiện / giữ ẩn / ẩn đánh giá vi phạm
uc: u3 = Xem danh sách đánh giá cần xử lý
uc: u5 = Đề xuất quà đánh giá lại (UC-4.8 / thưởng riêng)
uc: u6 = Giữ hiện khi khách không đồng ý
nv -- m
kh -- u1
m include u3
u1 extend m
u2 extend m
u5 extend u1
u6 extend u1
cta kế thừa nv
```

```dac-ta
ma: UC-4.9
---
Tên: Xử lý đánh giá
Tác nhân: Nhân viên, Chủ tiệm (Admin) (chính); Khách hàng (được liên hệ)
Điều kiện đầu vào: Người xử lý đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân mở "Đánh giá" (/admin/danh-gia), mặc định mở "Danh sách cần xử lý" (đánh giá 1–2 sao đang hiện, cần liên hệ khách; đánh giá chứa từ cấm bị chặn)
2. Hệ thống liệt kê đánh giá; lọc theo lý do chặn, số sao, từ khoá
3. Với đánh giá bị chặn do từ cấm mà nội dung thực ra đúng mực, tác nhân bấm "Cho hiện"
4. Hệ thống hiện đánh giá ở trang các món, tính lại điểm món; bản gửi lần đầu của đơn từ 3 sao chưa nhận thưởng thì trao thưởng theo cách tính đang cấu hình, ghi sổ điểm và nhật ký
5. Với đánh giá 1–2 sao, tác nhân bấm "Xử lý"; hệ thống hiện đơn, email, điện thoại khách
6. Tác nhân liên hệ khách (gọi điện / UC-4.7), xin lỗi, giải quyết vấn đề của khách
7. Tác nhân mời khách đánh giá lại và đề xuất quà theo cách chủ tiệm chọn ở UC-7.4: mã tặng / nâng cấp giữ chờ đánh giá lại (UC-4.8) hoặc mức thưởng riêng
8. Tác nhân ghi kết quả: khách đồng ý đánh giá lại / không đồng ý / khách tự xoá / không liên lạc được
9. Khách đồng ý đánh giá lại: hệ thống báo khách đánh giá lại (UC-4.2), tự duyệt lại bản mới; từ 3 sao, không chứa từ cấm thì hiện, trao quà đánh giá lại, đóng việc xử lý
Luồng phụ:
- Tại bước 3, nội dung vi phạm thật: bấm "Giữ ẩn" kèm lý do; đánh giá không hiện, không nhận thưởng, khách thấy lý do; đánh giá 1–2 sao thì sửa lại được trong hạn 7 ngày (UC-4.2), từ 3 sao thì không (D-31)
- Đánh giá đang hiện sau đó phát hiện vi phạm: bấm "Ẩn" kèm lý do, hệ thống ẩn, đưa vào danh sách và tính lại điểm món
- Tại bước 8, khách không đồng ý đánh giá lại: đánh giá vẫn hiện như cũ (không quà) để minh bạch, đóng việc; mã chờ (nếu có) bị huỷ
- Tại bước 8, khách tự xoá (UC-4.2): đóng việc xử lý, mã chờ (nếu có) bị huỷ
- Tại bước 8, không liên lạc được: thử lại; sau 3 lần trong 7 ngày chủ tiệm quyết
- Tại bước 9, bản đánh giá lại vẫn 1–2 sao, không chứa từ cấm: bản mới hiện thay bản cũ, không quà, đóng việc; chứa từ cấm: ẩn, vào lại danh sách cần xử lý; mã chờ bị huỷ
- Tại bước 9, hết hạn đánh giá lại (7 ngày kể từ lần gửi đánh giá đầu, D-74) mà khách chưa đánh giá lại: hệ thống tự đóng việc xử lý, huỷ mã chờ; đánh giá cũ vẫn hiện, không quà (D-75)
Quy tắc:
- Hệ thống tự duyệt (D-23, D-32): không chứa từ cấm thì hiện ngay; đánh giá 1–2 sao vẫn hiện để minh bạch và đồng thời vào danh sách cần xử lý để nhân viên liên hệ; chứa từ cấm thì chưa hiện, vào danh sách cần xử lý; không có bước chờ người duyệt
- Danh sách từ cấm do chủ tiệm cấu hình ở UC-7.4
- Chỉ đánh giá từ 3 sao được duyệt (tự động hoặc nhân viên cho hiện) mới nhận thưởng; mỗi đơn nhận thưởng một lần, chỉ cho lần gửi đầu của đơn; bản sửa, bản gửi lại được cho hiện thì không có thưởng này (D-09, D-93)
- Quà đánh giá lại (D-29): chỉ trao khi nhân viên đã xử lý, khách đồng ý đánh giá lại và bản mới từ 3 sao, không chứa từ cấm; quà theo cách chủ tiệm chọn ở UC-7.4: mã nhân viên tặng / nâng cấp lúc xử lý (mặc định) hoặc mức thưởng riêng
- Khách không đồng ý đánh giá lại: đánh giá 1–2 sao vẫn hiện như cũ, không quà, để bảo đảm minh bạch (D-29, D-32)
- Nhân viên và chủ tiệm không xoá đánh giá, chỉ ẩn đánh giá vi phạm kèm lý do; đánh giá xấu mà không vi phạm thì luôn hiện (D-39)
- Ẩn có thể hiện lại, không tính điểm món; thưởng đã trao không thu hồi; mọi thao tác ghi nhật ký
Kết quả: Đánh giá trong danh sách cần xử lý được cho hiện (từ 3 sao kèm thưởng), đánh giá lại nhận quà, giữ hiện hoặc giữ ẩn đúng quy tắc, có ghi kết quả liên hệ
```

```hoat-dong
ma: HĐ-4.9
tieu-de: HĐ-4.9 Xử lý đánh giá
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.9-xu-ly-danh-gia.drawio
---
BẮT ĐẦU => A1
A1: Nhân viên mở danh sách đánh giá cần xử lý => R1
R1? Đánh giá vào danh sách vì lý do gì? => [Bị chặn do từ cấm] R2 ; [1–2 sao (đang hiện)] A4
R2? Nội dung có vi phạm thật không? => [Vi phạm thật] A2 ; [Lọc nhầm] A3
A2: Bấm "Giữ ẩn" kèm lý do; khách thấy lý do; nhân viên không xoá đánh giá (D-39) => KẾT THÚC
A3: Bấm "Cho hiện": hiện đánh giá; lần gửi đầu từ 3 sao thì trao thưởng => KẾT THÚC
A4: Nhân viên liên hệ khách, xin lỗi (UC-4.7) => R3
R3? Có liên lạc được khách không? => [Liên lạc được] A5 ; [Không liên lạc được] A11
A5: Giải quyết vấn đề, mời đánh giá lại trong hạn 7 ngày, đề xuất quà (mã chờ UC-4.8 / thưởng riêng) => A6
A6: Nhân viên ghi kết quả liên hệ => R4
R4? Khách quyết định thế nào? => [Đồng ý đánh giá lại] R6 ; [Không đồng ý] A9 ; [Khách tự xoá đánh giá] A10
R6? Khách có đánh giá lại trước khi hết hạn không? => [Hết hạn, chưa đánh giá lại] A13 ; [Đánh giá lại trong hạn] A7
A13: Hệ thống tự đóng việc, huỷ mã chờ; đánh giá cũ vẫn hiện, không quà (D-75) => KẾT THÚC
A7: Khách đánh giá lại (UC-4.2), hệ thống tự duyệt lại => R5
R5? Bản mới có đạt 3–5 sao, không từ cấm không? => [Bản mới đạt] A8 ; [Bản mới không đạt] A12
A8: Hiện đánh giá, trao quà đánh giá lại, đóng việc => KẾT THÚC
A9: Giữ đánh giá đang hiện, không quà, huỷ mã chờ, đóng việc => KẾT THÚC
A10: Đóng việc, huỷ mã chờ (khách tự xoá ở UC-4.2) => KẾT THÚC
A11: Hẹn liên hệ lại; sau 3 lần trong 7 ngày thì chủ tiệm quyết định => KẾT THÚC
A12: Không quà, huỷ mã chờ; không có từ cấm thì hiện bản mới, có thì ẩn và vào lại danh sách => KẾT THÚC
```

```tuan-tu
ma: TT-4.9
tieu-de: TT-4.9 Xử lý đánh giá
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-tuan-tu/TT-4.9-xu-ly-danh-gia.drawio
---
nv = actor: Nhân viên
frmDanhGia = boundary: frmDanhGia
ar = control: Admin\ReviewController
ReviewService = control: ReviewService
LoyaltyService = control: LoyaltyService
tblReviews = entity: tblReviews
tblProducts = entity: tblProducts
tblUsers = entity: tblUsers
tblPointTransactions = entity: tblPointTransactions
tblUserCoupons = entity: tblUserCoupons
tblActivityLogs = entity: tblActivityLogs
1. nv -> frmDanhGia: Mở "Danh sách cần xử lý"
2. frmDanhGia -> ar: Yêu cầu danh sách (lọc lý do chặn, số sao, từ khoá)
3. ar -> ReviewService: pending(boLoc)
4. ReviewService -> tblReviews: Lấy đánh giá 1–2 sao cần liên hệ, đánh giá bị chặn do từ cấm
5. ar --> frmDanhGia: Danh sách cần xử lý
6. nv -> frmDanhGia: Ở đánh giá bị chặn: bấm "Cho hiện" hoặc "Giữ ẩn" kèm lý do
7. frmDanhGia -> ar: Gửi quyết định + mã CSRF
8. ar -> ReviewService: moderate(reviewId, quyetDinh, lyDo, staffId)
9. ReviewService -> tblReviews: Hiện đánh giá ở trang các món
10. ReviewService -> tblProducts: Tính lại điểm món
11. ReviewService -> LoyaltyService: Trao thưởng theo cách tính đang cấu hình
12. LoyaltyService -> tblUsers: Cộng điểm
13. LoyaltyService -> tblPointTransactions: Ghi sổ điểm "Thưởng đánh giá đơn <mã>"
14. ReviewService -> tblReviews: Giữ ẩn kèm lý do (khách thấy lý do)
15. ReviewService -> tblActivityLogs: Ghi nhật ký
16. ar --> frmDanhGia: Cập nhật danh sách
17. nv -> frmDanhGia: Ở đánh giá 1–2 sao: bấm "Xử lý"
18. frmDanhGia -> ar: Yêu cầu thông tin liên hệ
19. ar --> frmDanhGia: Đơn, email, điện thoại khách
20. nv -> nv: Liên hệ khách (gọi điện / UC-4.7), xin lỗi, mời đánh giá lại, đề xuất quà (UC-4.8)
21. nv -> frmDanhGia: Ghi kết quả liên hệ
22. frmDanhGia -> ar: Gửi kết quả + mã CSRF
23. ar -> ReviewService: recordContact(reviewId, ketQua)
24. ReviewService -> tblReviews: Ghi "Đồng ý đánh giá lại", mở đánh giá lại (UC-4.2)
25. ReviewService -> tblReviews: Đóng việc xử lý, đánh giá giữ như cũ, không quà
26. ReviewService -> tblUserCoupons: Huỷ mã chờ đánh giá lại (nếu có)
27. ReviewService -> tblReviews: Tăng số lần liên hệ, hẹn liên hệ lại
28. ReviewService -> tblActivityLogs: Ghi nhật ký
29. ar --> frmDanhGia: Cập nhật danh sách
khung alt 9-14: Lọc nhầm: "Cho hiện" | else 14: Vi phạm thật: "Giữ ẩn"
khung opt 11-13: Lần gửi đầu từ 3 sao, đơn chưa nhận thưởng
khung alt 24-27: Liên lạc được | else 27: Không liên lạc được
khung alt 24-26: Khách đồng ý đánh giá lại | else 25: Khách không đồng ý / tự xoá đánh giá
ghi chú: Khách đánh giá lại (UC-4.2): hệ thống tự duyệt lại bản mới; từ 3 sao, không chứa từ cấm thì hiện, trao quà đánh giá lại (mã chờ vào ví hoặc mức thưởng riêng theo UC-7.4), đóng việc; vẫn 1–2 sao thì hiện bản mới, không quà, huỷ mã chờ; chứa từ cấm thì ẩn, vào lại danh sách (D-29). Không liên lạc được 3 lần trong 7 ngày thì chủ tiệm quyết. Đánh giá đang hiện phát hiện vi phạm: bấm "Ẩn" kèm lý do, đi như nhánh "Giữ ẩn" và tính lại điểm món. Nhân viên không xoá đánh giá (D-39); thưởng đã trao không thu hồi. Hết hạn đánh giá lại (7 ngày kể từ lần gửi đầu) mà khách chưa đánh giá lại: hệ thống tự đóng việc, huỷ mã chờ (D-75). Lỗi ghi CSDL: xem TT-MAU.
```

### UC-4.10 Xử lý sự cố

```use-case
ma: UC-4.10
tieu-de: UC-4.10 Xử lý sự cố
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.10-xu-ly-su-co.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: s = SePay
tác nhân phải: kh = Khách hàng
uc chính: m = Xử lý sự cố
uc: u1 = Kiểm tra sự cố đúng / sai
uc: u2 = Xử lý theo loại: giao lại, hoàn tiền, giao bù, tặng mã
uc: u3 = Đóng ticket
uc: u4 = Tạo ticket nếu chưa có (đơn web, quầy, sàn)
uc: u5 = Theo dõi ticket sự cố
uc: u6 = Ghi 1 lần bom hàng (lỗi do khách)
nv -- m
s -- u4
kh -- u5
u4 extend m
m include u1
u2 extend m
m include u3
u6 extend u2
cta kế thừa nv
```

```dac-ta
ma: UC-4.10
---
Tên: Xử lý sự cố
Tác nhân: Nhân viên, Chủ tiệm (Admin) (chính); Khách hàng (báo và theo dõi ticket); SePay (báo tiền về cho đơn đã huỷ)
Điều kiện đầu vào: Người xử lý đã đăng nhập; khách báo sự cố hoặc phát hiện sự cố của một đơn web, đơn quầy hoặc đơn sàn; không cần đơn hoàn tất, không cần khách có tài khoản (D-74)
Luồng chính:
1. Khách báo sự cố (liên hệ, điện thoại, tại quầy) hoặc nhân viên phát hiện sự cố
2. Nếu đã có ticket đang mở cho cùng sự cố, tác nhân mở ticket đó, bổ sung thông tin nếu cần rồi sang bước 4. Chỉ khi chưa có ticket thì bấm "Tạo ticket" ở đơn hoặc tin liên hệ: chọn loại sự cố, nhập mô tả, nguồn; đơn không gắn tài khoản thì nhập tên và số điện thoại hoặc email để báo kết quả (D-83)
3. Hệ thống tạo ticket ở trạng thái "Mới", ghi vào lịch sử đơn; đơn gắn tài khoản thì khách thấy ticket ở "Sự cố của tôi"
4. Tác nhân kiểm tra sự cố (đối chiếu đơn, lịch sử giao, ảnh khách gửi), xác định nguyên nhân và bên chịu lỗi, chuyển "Đang xử lý"
5. Sự cố đúng: tác nhân xử lý theo loại sự cố (D-42):
   a. Giao thất bại / khách bom hàng: liên hệ khách; khách vẫn nhận thì giao lại (UC-2.19); khách từ chối, không liên lạc được hoặc hết lượt giao lại thì huỷ đơn; lỗi do khách thì ghi 1 lần bom hàng kèm lý do (D-74); đơn đã trả tiền thì hoàn tiền
   b. Sai / thiếu món: giao bù món thiếu hoặc hoàn phần tiền thiếu
   c. Món lỗi / khách trả hàng: hoàn tiền hoặc giao bù theo lựa chọn của khách; có thể tặng thêm mã bù (UC-4.8)
   d. Tiền về cho đơn đã huỷ: hoàn tiền
6. Hoàn tiền: hệ thống hiện số còn được hoàn theo sổ chung với UC-2.16; tác nhân nhập số tiền và chọn hình thức. Hệ thống kiểm tra và giữ khoản theo đơn trước khi chi; hoàn điểm/mã ghi thành công cùng lúc cấp điểm/mã, chuyển khoản ghi sau khi xác nhận chi thành công (D-86)
7. Giao lại / giao bù: ticket giữ "Đang xử lý" đến khi khách nhận được món (D-74)
8. Đã khắc phục xong: tác nhân nhập kết luận, đóng ticket "Đã giải quyết"; tuỳ chọn gửi email kết quả (UC-4.7)
9. Hệ thống lưu kết luận, người đóng, thời điểm, ghi nhật ký; khách thấy trạng thái mới (khách không có tài khoản được báo qua liên hệ đã ghi)
Luồng phụ:
- Tại bước 1, tiền về cho đơn đã huỷ: hệ thống tự tạo ticket; tác nhân mở ticket tự tạo và sang bước 4. SePay báo lặp cùng giao dịch thì không tạo ticket mới, không hoàn trùng (D-74, D-83)
- Tại bước 1, đơn giao thất bại: dùng ticket do luồng giao thất bại ở QT-2 mở (D-44). Nếu ticket "Giao thất bại" đang mở thì ghi tiếp vào ticket đó và sang bước 4, không tạo lại (D-83)
- Tại bước 1, phiếu nộp tiền COD lệch (UC-2.20): hệ thống tự mở ticket loại "Lệch tiền COD người giao nộp", ghi số tiền thiếu / thừa; ticket không gắn đơn, không gắn khách (việc nội bộ, khách không thấy). Tác nhân đối chiếu với người giao ở bước 4, ghi kết luận rồi đóng ticket ở bước 8; không lập khoản hoàn trên ticket này (D-93)
- Tại bước 4, sự cố không đúng: đóng ticket "Từ chối" kèm lý do, khách thấy lý do
- Tại bước 5a, lỗi không do khách (tiệm ghi sai địa chỉ, số điện thoại; người giao trễ, giao nhầm…): huỷ đơn, không ghi bom hàng (D-74)
- Tại bước 6, đơn sàn: tiệm không hoàn tiền; tác nhân ghi kết quả sàn đã xử lý cho khách vào kết luận (D-74)
- Tại bước 6, khách không có tài khoản: không có lựa chọn hoàn điểm, hoàn mã; chỉ chuyển khoản hoặc giao bù
- Tại bước 6, số tiền vượt số còn được hoàn: "Số tiền hoàn vượt số còn được hoàn của đơn (<x>đ)." (D-74)
- Tại bước 6, chọn chuyển khoản: ticket ở "Chờ chuyển tiền"; chủ tiệm chi theo mã khoản đã giữ và xác nhận kết quả. Chưa rõ kết quả thì khoản hoàn "Chờ đối soát", ticket vẫn mở, không chi lại. Xác nhận chưa chi thì giải phóng khoản; xác nhận thành công thì ghi "Đã hoàn" đúng một lần (D-86)
- Tại bước 7, giao lại / giao bù thất bại: ticket vẫn "Đang xử lý"; tác nhân giao bù lại hoặc chuyển sang hoàn tiền (D-74)
- Tại bước 8, còn giao lại, giao bù hoặc chuyển tiền chưa xong: "Sự cố chưa khắc phục xong, chưa đóng được."
- Tại bước 8, thiếu kết luận: "Vui lòng ghi kết quả xử lý."
Quy tắc:
- Mỗi ticket gắn tối đa một đơn; một đơn có thể có nhiều ticket; đóng rồi không mở lại
- Nhận sự cố cho đơn web, đơn quầy, đơn sàn; khách không cần tài khoản. Khách có tài khoản xem ticket ở "Sự cố của tôi"; khách không có tài khoản nhận kết quả qua số điện thoại / email ghi trên ticket, không tra ticket bằng mã đơn (D-74)
- Trạng thái: Mới → Đang xử lý → (Chờ chuyển tiền) → Đã giải quyết / Từ chối; khách xem được mọi trạng thái; chỉ đóng "Đã giải quyết" khi đã khắc phục xong (khách đã nhận món giao lại / giao bù, tiền đã hoàn) (D-74)
- Số tiền còn được hoàn = số khách thực trả đã xác minh − đã hoàn − đang giữ (gồm chờ đối soát), tính chung mọi ticket và UC-2.16. Kiểm tra và giữ khoản trong cùng giao dịch dưới khoá theo đơn (D-86). Với đơn đã huỷ, số thực trả tính cả tiền đã về tài khoản tiệm cho đơn mà chưa ghi nhận là thanh toán (giao dịch chưa khớp gắn với đơn), để hoàn được khoản "tiền về cho đơn đã huỷ" (D-93)
- Chỉ chủ tiệm chuyển khoản hoàn tiền; hệ thống chỉ ghi sổ
- Hình thức hoàn do nhân viên chọn theo yêu cầu của khách; hoàn điểm, hoàn mã chỉ cho khách có tài khoản; tỷ lệ quy đổi ra điểm là tham số cấu hình, mặc định 1 điểm = 1.000đ (D-27)
- Đơn sàn hoàn tiền qua sàn, tiệm không hoàn thêm (D-74)
- Loại sự cố theo D-24, cách xử lý từng loại theo D-42; mọi loại đều qua bước kiểm tra đúng / sai trước. Thêm loại "Lệch tiền COD người giao nộp": chỉ hệ thống tự mở, nhân viên không chọn được khi tạo ticket (D-93)
- Chỉ ghi bom hàng khi nhân viên xác định lỗi do khách, kèm lý do; mỗi đơn ghi tối đa một lần; khách bom hàng từ 2 lần trở lên thì lần sau phải trả trước (D-25, D-74)
Kết quả: Ticket được xử lý đến khi khắc phục xong rồi đóng; khách theo dõi được; không ghi bom hàng, không hoàn tiền trùng; có dấu vết ai làm gì
```

```hoat-dong
ma: HĐ-4.10
tieu-de: HĐ-4.10 Xử lý sự cố
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-hoat-dong/HD-4.10-xu-ly-su-co.drawio
---
BẮT ĐẦU => A1
A1: Khách báo sự cố (đơn web, quầy, sàn), nhân viên phát hiện, hoặc hệ thống tự mở (giao thất bại, tiền về cho đơn đã huỷ, lệch tiền COD) => R14
R14? Đã có ticket đang mở cho cùng sự cố chưa? => [Đã có ticket] A21 ; [Chưa có ticket] A2
A21: Nhân viên mở ticket đã có, bổ sung thông tin nếu cần (D-83) => A4
A2: Nhân viên tạo ticket: loại, mô tả, nguồn; khách không có tài khoản thì ghi số điện thoại / email (D-74) => A3
A3: Hệ thống lưu ticket "Mới"; khách có tài khoản thấy ở "Sự cố của tôi" => A4
A4: Nhân viên kiểm tra sự cố (đơn, lịch sử giao, ảnh khách gửi), xác định bên chịu lỗi => R1
R1? Sự cố có đúng không? => [Sự cố đúng] R16 ; [Sự cố không đúng] A5
A5: Đóng ticket "Từ chối" kèm lý do => KẾT THÚC
R16? Sự cố có gắn với một đơn hàng không? => [Sự cố của một đơn] R2 ; [Lệch tiền COD, không gắn đơn] A25
A25: Tiệm đối chiếu với người giao, ghi nguyên nhân; không lập khoản hoàn (D-93) => A15
R2? Sự cố thuộc loại nào (D-42)? => [Sai, thiếu, lỗi món / hoàn trả] R4 ; [Tiền về cho đơn đã huỷ] A10 ; [Giao thất bại / bom hàng] A6
A6: Nhân viên liên hệ khách => R3
R3? Khách còn nhận đơn không? => [Từ chối / không liên lạc được / hết lượt] R10 ; [Khách còn nhận] A7
A7: Giao lại đơn (UC-2.19) => R11
R11? Giao lại có thành công không? => [Giao thất bại] A6 ; [Khách đã nhận] A15
R10? Lỗi có do khách không? => [Lỗi do khách] A8 ; [Không do khách] A19
A8: Huỷ đơn, ghi 1 lần bom hàng kèm lý do; từ 2 lần thì lần sau phải trả trước (D-25, D-74) => R5
A19: Huỷ đơn, không ghi bom hàng (D-74) => R5
R5? Khách đã trả tiền chưa? => [Khách đã trả tiền] R12 ; [Khách chưa trả tiền] A15
R4? Món có vấn đề gì? => [Món lỗi / khách trả hàng] A9 ; [Sai / thiếu món] R6
A9: Nhân viên xem ảnh, hỏi khách muốn hoàn tiền hay giao bù => R6
R6? Khách chọn cách bù nào? => [Giao bù món] A14 ; [Hoàn tiền] R12
A14: Giao bù món; có thể tặng thêm mã bù (UC-4.8) => R13
R13? Giao bù có thành công không? => [Khách đã nhận] A15 ; [Giao bù thất bại] R6
A10: Nhân viên xác nhận số tiền về cho đơn đã huỷ => R12
R12? Đơn thuộc kênh nào? => [Đơn web, quầy] A11 ; [Đơn sàn] A20
A20: Ghi kết quả sàn đã hoàn cho khách, tiệm không hoàn thêm (D-74) => A15
A11: Nhân viên nhập số tiền hoàn => R7
R7? Có giữ được khoản trong hạn mức chung không? => [Không giữ được] A12 ; [Đã giữ khoản] R8
A12: Báo số tiền không hợp lệ hoặc vượt số còn được hoàn (D-86) => A11
R8? Hoàn bằng hình thức nào? => [Hoàn điểm / mã (có tài khoản)] A13 ; [Chuyển khoản] A16
A13: Hệ thống cấp điểm/mã và ghi đã hoàn trong cùng giao dịch => A15
A16: Một chủ tiệm nhận xử lý, chi theo mã khoản giữ rồi xác nhận => R15
R15? Kết quả hoàn đã rõ chưa? => [Đã chi] A22 ; [Chưa chi] A23 ; [Chưa rõ] A24
A22: Hệ thống ghi đã hoàn đúng một lần => A15
A23: Hệ thống giải phóng khoản đã xác nhận chưa chi => A11
A24: Giữ khoản chờ đối soát, ticket vẫn mở; không chi lại => R15
A15: Nhân viên nhập kết luận, đóng "Đã giải quyết" => R9
R9? Đã ghi kết luận chưa? => [Thiếu kết luận] A17 ; [Có kết luận] A18
A17: Báo "Vui lòng ghi kết quả xử lý" => A15
A18: Hệ thống lưu, báo khách (trên ticket hoặc qua liên hệ đã ghi), gửi email tuỳ chọn => KẾT THÚC
```

### UC-4.11 Quản lý tin tức và bình luận

> Chuyển từ QT-6 (UC-6.5 cũ) sang QT-4, nội dung giữ nguyên (D-68).

```use-case
ma: UC-4.11
tieu-de: UC-4.11 Quản lý tin tức và bình luận
tep: QT-4-sau-ban-va-cham-soc-khach-hang/so-do-use-case/UC-4.11-quan-ly-tin-tuc-va-binh-luan.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân trái: nv = Nhân viên
tác nhân phải: kh = Khách hàng
uc chính: m = Quản lý tin tức
uc: u2 = Thêm / sửa bài (nháp, hẹn giờ)
uc: u4 = Trả lời bình luận
uc: u7 = Khoá / mở quyền bình luận của tài khoản
uc: u1 = Duyệt, ẩn / hiện lại bình luận (kèm lý do)
uc: u5 = Kiểm tra chống spam, từ cấm
uc: u3 = Bình luận dưới bài (UC-4.5)
uc: u6 = Sửa / xoá bình luận của mình
cta -- m
cta -- u7
nv -- u1
nv -- u4
kh -- u3
kh -- u6
u2 extend m
u3 include u5
u6 include u5
cta kế thừa nv
```

```dac-ta
ma: UC-4.11
---
Tên: Quản lý tin tức và bình luận
Tác nhân: Chủ tiệm (Admin) (chính); Nhân viên (duyệt, trả lời bình luận); Khách hàng (bình luận, sửa / xoá bình luận của mình)
Điều kiện đầu vào: Chủ tiệm, nhân viên đã đăng nhập trang quản trị; khách hàng đã đăng nhập khi bình luận
Luồng chính:
1. Tác nhân vào "Tin tức", bấm "Thêm"
2. Tác nhân nhập:
   a. Tiêu đề, chuyên mục, tóm tắt
   b. Nội dung, ảnh đại diện
   c. Thời điểm đăng; đăng ngay hoặc nháp
3. Hệ thống kiểm tra, lưu, ghi nhật ký và báo "Đã thêm bài viết."
4. Bài tới giờ thì hiện ở trang /tin-tuc
5. Khách bình luận hoặc sửa, xoá bình luận của mình (UC-4.5); hệ thống kiểm tra chống spam và từ cấm rồi lưu: hợp lệ thì hiện ngay, khách chọn "Vẫn gửi" khi vướng từ cấm thì chờ xem lại (HĐ-4.5, D-58, D-62)
6. Nhân viên (hoặc chủ tiệm) mở "Bình luận", mặc định lọc "Chờ xem lại"; nội dung đúng mực thì bấm "Cho hiện", vi phạm thì "Giữ ẩn" kèm lý do (D-62)
7. Nhân viên (hoặc chủ tiệm) trả lời bình luận của khách; câu trả lời hiện ngay dưới bình luận, ghi tên tiệm (D-64)
8. Tác nhân ẩn bình luận đang hiện mà vi phạm kèm lý do, hoặc hiện lại bình luận đã ẩn
Luồng phụ:
- Tại bước 3, trùng đường dẫn: "Đường dẫn "x" đã được bài viết khác dùng."; quay lại bước 2
- Tại bước 5, bình luận vi phạm giới hạn hoặc có từ cấm: xử lý như HĐ-4.5
- Tại bước 8, tài khoản spam nhiều lần: chủ tiệm bấm "Khoá bình luận" kèm lý do; khách không gửi, sửa được bình luận nhưng vẫn xoá được bình luận của mình và vẫn mua hàng bình thường; chủ tiệm "Mở khoá" khi muốn (D-62)
- Tại bước 4, bài chưa tới giờ đăng, còn là nháp hoặc đã gỡ: khách mở thấy trang 404 có tiêu đề "Không tìm thấy bài viết" kèm câu "Bài viết không tồn tại hoặc đã bị gỡ." (như UC-4.5)
Quy tắc:
- Tiêu đề 3–200 ký tự; nội dung 10–60.000 ký tự, chữ thuần
- Khách chỉ thấy bài đã đăng và tới giờ
- Luật bình luận (độ dài, link, 30 giây, 5 mỗi bài, 20 mỗi ngày, trùng trong 10 phút, từ cấm, sửa 3 lần trong 24 giờ) ghi ở UC-4.5 (D-62); xoá bài thì xoá luôn bình luận
- Bình luận xử lý như đánh giá (D-30, D-39, D-56): nhân viên duyệt bình luận chờ xem lại như đánh giá vướng từ cấm (UC-4.9); nhân viên, chủ tiệm không xoá bình luận của khách, chỉ ẩn bình luận vi phạm kèm lý do; bình luận chê mà không vi phạm thì luôn hiện; khách tự sửa, xoá bình luận của mình (UC-4.5)
- Câu trả lời của tiệm (nhân viên hoặc chủ tiệm) 2–1.000 ký tự, sửa, xoá được; chỉ chủ tiệm khoá, mở quyền bình luận; mọi thao tác ghi nhật ký
- Các con số trên là tham số cấu hình ở UC-7.4, có giá trị mặc định (D-27)
Kết quả: Bài viết hiện đúng giờ; bình luận được duyệt, trả lời và kiểm soát
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ kiểm tra trùng đường dẫn; bài có thời điểm đăng, tới giờ mới hiện; thêm phần duyệt bình luận chờ xem lại, trả lời, ẩn / hiện bình luận và khoá quyền bình luận. Phía khách xem HĐ-4.5.

## QT-5 Vận hành kho và sản phẩm

**Mục đích:** Giữ thực đơn đúng và biết chính xác nguyên liệu còn bao nhiêu.  
**Tác nhân:** Chủ tiệm (Admin), Nhân viên kho

**Các bước của quy trình** (sơ đồ HĐQT-5 bên dưới):

1. Khai báo dữ liệu: chủ tiệm khai báo danh mục (UC-5.3), món kèm tuỳ chọn và giá (UC-5.1), nhãn trên món (UC-5.2); nhân viên kho khai báo nhà cung cấp, nguyên liệu và định mức nguyên liệu cho từng món (UC-5.4). Mọi thêm / sửa / xoá do nhân viên kho làm ở bước này đều chờ chủ tiệm duyệt (UC-5.9, D-43, D-57).
2. Cần hàng: nhân viên kho tạo yêu cầu nhập hàng (UC-5.8); chủ tiệm duyệt hoặc từ chối (UC-5.9).
3. Hàng về: nhân viên kho chỉ được lập phiếu nhập theo yêu cầu đã duyệt (UC-5.5); chủ tiệm duyệt phiếu thì tồn kho tăng, giá vốn được tính lại. Chỉ chủ tiệm được lập phiếu nhập trực tiếp không qua yêu cầu; chủ tiệm tự lập thì áp dụng ngay khi lưu (D-43, D-79).
4. Có đơn hoàn tất (quy trình 2, 3): hệ thống tự trừ nguyên liệu theo định mức. Tồn âm hoặc chạm ngưỡng cảnh báo thì báo để nhân viên kho tạo yêu cầu nhập hàng. Độc lập với cảnh báo, thiếu nguyên liệu cho một phần thì hệ thống chuyển món Đang bán sang "Tạm hết"; tồn đủ lại thì chỉ đưa món Tạm hết về "Đang bán", không mở món Đang ẩn (D-57, D-79).
5. Định kỳ nhân viên kho kiểm kho (UC-5.6): nhập số đếm thực tế; có lệch thì phiếu chờ chủ tiệm duyệt, duyệt xong hệ thống điều chỉnh tồn và ghi chênh lệch.
6. Chủ tiệm đổi giá nhiều món bằng file CSV (UC-5.7) hoặc bỏ món: món đã có trong đơn cũ thì chỉ ẩn, chưa có đơn nào thì xoá.

**Điểm rẽ nhánh cần thể hiện:** Chủ tiệm duyệt / từ chối yêu cầu (D-43). · Có đơn hoàn tất hay không. · Tồn âm / dưới ngưỡng → cảnh báo, quay về yêu cầu nhập hàng. · Lệch số khi kiểm kho. · Xoá món đã có trong đơn cũ → chỉ ẩn.

### HĐQT-5 Sơ đồ hoạt động cấp quy trình

```hoat-dong
ma: HĐQT-5
tieu-de: HĐQT-5 Vận hành kho và sản phẩm
tep: QT-5-van-hanh-kho-va-san-pham/HDQT-5-van-hanh-kho-va-san-pham.drawio
---
BẮT ĐẦU => A1
A1: Khai báo dữ liệu: chủ tiệm khai báo danh mục, món, nhãn; nhân viên kho khai báo NCC, nguyên liệu, định mức, chờ chủ tiệm duyệt (UC-5.3, 5.1, 5.2, 5.4, 5.9) => R0
R0? Chủ tiệm có nhập trực tiếp không? => [Chủ tiệm nhập trực tiếp] A16 ; [Nhập theo yêu cầu] A2
A16: Chủ tiệm lập và lưu phiếu nhập trực tiếp (UC-5.5) => A6
A2: Nhân viên kho tạo yêu cầu nhập hàng (UC-5.8) => R1
R1? Chủ tiệm có duyệt yêu cầu nhập hàng không (UC-5.9)? => [Chủ tiệm từ chối] A3 ; [Chủ tiệm duyệt] A4
A3: Nhân viên kho xem lý do, sửa yêu cầu => A2
A4: Hàng về: nhân viên kho lập phiếu theo yêu cầu đã duyệt và gửi duyệt (UC-5.5) => R2
R2? Chủ tiệm có duyệt phiếu nhập không (UC-5.9)? => [Chủ tiệm từ chối] A5 ; [Chủ tiệm duyệt] A6
A5: Nhân viên kho xem lý do, sửa phiếu => A4
A6: Hệ thống cộng tồn, tính lại giá vốn; chỉ mở lại món Tạm hết khi đủ nguyên liệu => R3
R3? Có đơn mới hoàn tất không? => [Có đơn mới hoàn tất] A7 ; [Chưa có đơn hoàn tất] A9
A7: Hệ thống trừ nguyên liệu theo định mức => A17
A17: Hệ thống chuyển món Đang bán sang Tạm hết nếu thiếu nguyên liệu cho một phần => R4
R4? Có nguyên liệu âm kho hoặc chạm ngưỡng không? => [Âm kho / chạm ngưỡng] A8 ; [Trên ngưỡng, không âm] A9
A8: Hệ thống cảnh báo để nhân viên kho tạo yêu cầu nhập => A2
A9: Định kỳ nhân viên kho kiểm kho (UC-5.6) => R5
R5? Số đếm có lệch tồn không? => [Số đếm lệch tồn] A10 ; [Số đếm khớp tồn] R7
A10: Phiếu kiểm kho chờ chủ tiệm duyệt (UC-5.9) => R6
R6? Chủ tiệm có duyệt điều chỉnh không? => [Chủ tiệm duyệt] A11 ; [Chủ tiệm từ chối] A12
A11: Hệ thống cộng / trừ phần chênh lệch, ghi sổ kho => A18
A18: Hệ thống cập nhật Tạm hết / Đang bán theo tồn, không mở món Đang ẩn => R7
A12: Nhân viên kho kiểm đếm lại => A9
R7? Chủ tiệm có đổi thực đơn không? => [Đổi giá nhiều món] A13 ; [Bỏ một món] R8 ; [Không đổi] KẾT THÚC
A13: Chủ tiệm nhập bảng giá từ CSV (UC-5.7) => KẾT THÚC
R8? Món đã có trong đơn cũ chưa? => [Món đã có trong đơn cũ] A14 ; [Chưa có đơn nào] A15
A14: Hệ thống chỉ ẩn món => KẾT THÚC
A15: Hệ thống xoá món => KẾT THÚC
```

### SĐUC-QT5 Sơ đồ use case tổng

```use-case
ma: SĐUC-QT5
tieu-de: SĐUC-QT5 Vận hành kho và sản phẩm
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/SDUC-QT5-tong-van-hanh-kho-va-san-pham.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân trái: nvk = Nhân viên kho
uc: u3 = UC-5.1 Quản lý sản phẩm
uc: u4 = UC-5.2 Sửa tag trên sản phẩm
uc: u1 = UC-5.3 Quản lý danh mục
uc: u5 = UC-5.4 Quản lý NCC, nguyên liệu, định mức
uc: u6 = UC-5.5 Lập phiếu nhập hàng
uc: u7 = UC-5.6 Lập phiếu kiểm kho
uc: u2 = UC-5.7 Nhập bảng giá từ CSV
uc: u8 = UC-5.8 Tạo yêu cầu nhập hàng
uc: u9 = UC-5.9 Duyệt yêu cầu thay đổi kho
cta -- u1
cta -- u2
cta -- u9
cta -- u3
nvk -- u5
nvk -- u8
nvk -- u6
nvk -- u7
u4 extend u3
cta kế thừa nvk
```

### UC-5.1 Quản lý sản phẩm

```use-case
ma: UC-5.1
tieu-de: UC-5.1 Quản lý sản phẩm
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.1-quan-ly-san-pham.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Quản lý sản phẩm
uc: u1 = Tự chuyển "Tạm hết" / "Đang bán" theo tồn
uc: u2 = Thêm / sửa món, nhóm lựa chọn
uc: u3 = Xoá hoặc ẩn món
uc: u4 = Cập nhật giá hàng loạt
uc: u5 = Xem trước giá mới
cta -- m
u2 extend m
u1 extend m
u3 extend m
u4 extend m
u4 include u5
```

```dac-ta
ma: UC-5.1
---
Tên: Quản lý sản phẩm
Tác nhân: Chủ tiệm (Admin)
Điều kiện đầu vào: Chủ tiệm (Admin) đã đăng nhập trang quản trị; đã có danh mục (UC-5.3)
Luồng chính:
1. Tác nhân vào "Sản phẩm", bấm "Thêm"
2. Hệ thống hiển thị form:
   a. Mã món, danh mục, tên, mô tả
   b. Giá bán, giá cũ, số phần còn bán, ảnh
   c. Nhóm lựa chọn, giá riêng từng sàn, ô "Đây là combo"
3. Tác nhân nhập và bấm Lưu
4. Hệ thống kiểm tra, lưu ảnh, ghi món (mã món để trống thì tự sinh theo danh mục), ghi nhật ký và báo "Đã thêm sản phẩm."
5. Khi đổi giá hàng loạt: tác nhân chọn danh mục, tăng/giảm theo % hoặc số tiền, bấm "Xem trước"
6. Hệ thống hiển thị giá cũ / giá mới; tác nhân bấm "Áp dụng", hệ thống đổi tất cả một lần
Luồng phụ:
- Xoá món đã có trong đơn: không xoá hẳn mà chuyển "Đang ẩn"
- Tại bước 4, mã món đã có món khác dùng: "Mã món "x" đã được dùng cho món khác. Vui lòng nhập mã khác hoặc để trống để hệ thống tự sinh."
- Tại bước 6, giá đổi sau khi xem trước: "Giá sản phẩm đã thay đổi sau khi xem trước…"
- Tại bước 6, có món ra giá ≤ 0: báo không áp dụng được
- Tồn một nguyên liệu trong định mức của món không đủ cho một phần (sau khi trừ kho, UC-5.4): hệ thống tự chuyển món sang "Tạm hết"; nhập hàng hoặc kiểm kho được duyệt làm tồn đủ lại thì hệ thống tự chuyển về "Đang bán" (D-57)
Quy tắc:
- Trạng thái: Đang bán, Tạm hết (khách thấy nhưng không đặt), Đang ẩn
- Chỉ chuyển giữa "Đang bán" và "Tạm hết" theo mức đủ nguyên liệu cho một phần; không ai bật tay, không tự mở món "Đang ẩn". Món chưa khai báo định mức thì không tự chuyển "Tạm hết" (D-57, D-79).
- Giá cũ phải lớn hơn giá bán; tối đa 10 nhóm lựa chọn, mỗi nhóm 20 lựa chọn
- Mã món (SKU, `products.sku`): duy nhất, 2–20 ký tự gồm chữ không dấu, số, dấu gạch ngang; để trống thì hệ thống tự sinh = tiền tố theo tên danh mục (Mì Cay → MC, Mì Trộn → MT, Ăn Vặt → AV, Ăn Kèm → AK, Nước Uống → NU; không lấy được thì SP) + số thứ tự 3 chữ số (MC001…). Mã món dùng để tìm món ở quản trị, ở file CSV bảng giá (UC-5.7), file xuất CSV (UC-7.10) và Web API (UC-7.9); mã đã đặt không tự đổi khi món chuyển danh mục (D-92)
- Số phần còn bán để trống là không giới hạn; có số thì đơn đặt trên website trừ dần, đơn huỷ được trả lại (D-14, UC-2.3)
- Ảnh JPG/PNG/WebP, tối đa 3 MB
- Giá hàng loạt làm tròn theo 0/500/1.000đ, đổi hết hoặc không đổi món nào
Kết quả: Thực đơn được cập nhật đúng; đơn cũ giữ tên và giá lúc đặt
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ thêm đổi giá hàng loạt có xem trước giá cũ / giá mới; xoá món đã có trong đơn thì chuyển "Đang ẩn"; "Tạm hết" do hệ thống tự chuyển theo tồn (D-57).

### UC-5.2 Sửa tag gắn trên mỗi sản phẩm

```use-case
ma: UC-5.2
tieu-de: UC-5.2 Sửa tag gắn trên mỗi sản phẩm
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.2-sua-tag-gan-tren-moi-san-pham.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
uc chính: m = Gắn / bỏ nhãn cho món
uc: u1 = Kiểm tra nhãn hợp lệ
uc: u2 = Xem nhãn trên thẻ món
cta -- m
kh -- u2
m include u1
```

```dac-ta
ma: UC-5.2
---
Tên: Sửa tag gắn trên mỗi sản phẩm
Tác nhân: Chủ tiệm (Admin) (khách hàng thấy nhãn)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập; món đã tồn tại
Luồng chính:
1. Tác nhân mở trang sửa sản phẩm
2. Hệ thống hiển thị ô "Nhãn" với danh sách nhãn có sẵn
3. Tác nhân chọn hoặc bỏ nhãn, bấm Lưu
4. Hệ thống kiểm tra nhãn hợp lệ và lưu cùng thông tin món
5. Trang khách hiển thị nhãn trên thẻ món
Luồng phụ:
- Tại bước 4, nhãn không tồn tại: "Nhãn không hợp lệ. Vui lòng tải lại trang."
- Thêm tag trùng tên: "Tag "x" đã tồn tại."
- Tại bước 4, chọn quá số nhãn cho phép: "Mỗi món gắn tối đa 3 nhãn."
Quy tắc:
- Tên nhãn 2–30 ký tự
- Thứ tự hiển thị: "Tạm hết" > "-X%" > nhãn đặt tay; các nhãn đặt tay xếp theo thứ tự chủ tiệm đặt (`tags.sort_order`), dùng cho cả thanh lọc thực đơn của khách
- Danh sách nhãn cố định do chủ tiệm quản lý ở trang Nhãn món (/admin/nhan), tối đa 3 nhãn gắn tay / món (tham số `product_max_tags`), khách lọc được (D-16); nhãn ban đầu: Bán chạy, Món mới, Combo (D-92)
- Nhãn "Combo" đi theo ô "Đây là combo" của món (`products.is_combo`, `tags.source = combo`): không gắn tay, không tính vào số nhãn tối đa, không xoá được (vẫn đổi được tên và thứ tự) (D-92)
Kết quả: Món hiện đúng nhãn trên trang khách
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ chỉ chọn / bỏ nhãn có sẵn, kiểm tra nhãn hợp lệ và trùng tên.

### UC-5.3 Quản lý danh mục

```use-case
ma: UC-5.3
tieu-de: UC-5.3 Quản lý danh mục
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.3-quan-ly-danh-muc.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Quản lý danh mục
uc: u1 = Thêm / sửa danh mục
uc: u2 = Kiểm tra danh mục cha hợp lệ
uc: u3 = Bật / tắt danh mục
uc: u4 = Xoá danh mục
cta -- m
u1 extend m
u3 extend m
u4 extend m
u1 include u2
```

```dac-ta
ma: UC-5.3
---
Tên: Quản lý danh mục
Tác nhân: Chủ tiệm (Admin)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân vào "Danh mục", bấm "Thêm"
2. Hệ thống hiển thị form:
   a. Tên, đường dẫn
   b. Danh mục cha, thứ tự
   c. Bật/tắt, ảnh
3. Tác nhân nhập và bấm Lưu
4. Hệ thống kiểm tra, lưu ảnh, ghi nhật ký và báo "Đã thêm danh mục."
5. Hệ thống hiển thị danh sách quản trị dạng cây
Luồng phụ:
- Tại bước 4, chọn danh mục cha là chính nó hoặc danh mục con, cháu của nó: "Không thể chọn danh mục cha này.", quay lại bước 3
- Xoá danh mục còn món: "Không thể xoá danh mục "x" vì còn n sản phẩm…"
- Xoá danh mục còn danh mục con hoặc đang dùng trong khuyến mãi: không xoá được
Quy tắc:
- Tên 2–100 ký tự, đường dẫn không trùng; thứ tự 0–9999
- Danh mục cha hợp lệ: không được là chính danh mục đó hoặc một danh mục con, cháu của nó (tránh danh mục lồng vào chính mình) (D-57)
- Tắt danh mục thì mọi món trong đó ẩn với khách
- Khuyến mãi đặt ở danh mục cha áp cho danh mục con trực tiếp
- Danh mục ban đầu của thực đơn, theo thứ tự: Mì Trộn, Mì Cay, Ăn Vặt, Ăn Kèm, Nước Uống ("Đồ Uống" đổi tên hiển thị thành "Nước Uống", giữ đường dẫn `douong` để liên kết cũ không gãy) (D-92)
Kết quả: Danh mục được lưu và hiện đúng vị trí trong cây
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ kiểm tra danh mục cha không phải chính nó hoặc con cháu; không xoá danh mục còn món, còn danh mục con hoặc đang dùng trong khuyến mãi.

### UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món

```use-case
ma: UC-5.4
tieu-de: UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.4-quan-ly-nha-cung-cap-nguyen-lieu-dinh-muc-mon.drawio
---
tác nhân trái: nvk = Nhân viên kho
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Quản lý kho nền
uc: u1 = Quản lý nhà cung cấp
uc: u2 = Quản lý nguyên liệu
uc: u3 = Khai báo định mức món
uc: u4 = Xem tồn kho, sổ kho
uc: u5 = Gửi chủ tiệm duyệt thay đổi (UC-5.9)
nvk -- m
cta -- m
u1 extend m
u2 extend m
u3 extend m
u4 extend m
u5 extend m
```

```dac-ta
ma: UC-5.4
---
Tên: Quản lý nhà cung cấp, nguyên liệu, định mức món
Tác nhân: Nhân viên kho (lập, gửi duyệt); Chủ tiệm (Admin) (duyệt ở UC-5.9, hoặc tự làm)
Điều kiện đầu vào: Nhân viên kho hoặc chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân thêm, sửa hoặc xoá nhà cung cấp (tên, điện thoại, địa chỉ), bấm "Gửi duyệt"
2. Tác nhân thêm, sửa hoặc xoá nguyên liệu (tên, đơn vị, ngưỡng cảnh báo; tồn bắt đầu từ 0), bấm "Gửi duyệt"
3. Tác nhân mở "Định mức", chọn món
4. Hệ thống hiển thị định mức và giá vốn ước tính một phần
5. Tác nhân nhập lượng từng nguyên liệu cho MỘT phần, bấm "Gửi duyệt"
6. Hệ thống kiểm tra, lưu yêu cầu ở trạng thái "Chờ duyệt" và báo chủ tiệm; nhà cung cấp, nguyên liệu, định mức chỉ đổi khi chủ tiệm duyệt (UC-5.9)
7. Khi đơn Hoàn tất, hệ thống tự trừ kho theo định mức đang áp dụng; món không còn đủ nguyên liệu cho một phần thì tự chuyển "Tạm hết" (UC-5.1, D-57)
Luồng phụ:
- Tại bước 1, 2, 5, chủ tiệm tự làm: nút là "Lưu", hệ thống lưu ngay, không cần duyệt (D-43)
- Tại bước 6, bị từ chối: tác nhân thấy lý do, sửa rồi gửi lại
- Trùng tên nguyên liệu: "Đã có nguyên liệu tên "x"."
- Tại bước 5, một nguyên liệu nhập hai dòng: yêu cầu gộp
- Xoá nguyên liệu / nhà cung cấp đã có lịch sử: không xoá được
Quy tắc:
- Số lượng tối đa 3 số lẻ (1,5 kg)
- Giá vốn một phần = Σ(định mức × giá vốn bình quân)
- Lượng trừ = định mức × số lượng món; mỗi đơn chỉ trừ một lần
- Tồn được phép âm (nhãn "Âm kho"); tồn ≤ ngưỡng là "Sắp hết"; tồn và giá vốn không sửa tay
- Mọi thêm / sửa / xoá nhà cung cấp, nguyên liệu, định mức do nhân viên kho làm đều chờ chủ tiệm duyệt (D-43, D-57)
Kết quả: Có nhà cung cấp, nguyên liệu và định mức đã duyệt để tự trừ kho, tính giá vốn
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ mọi thêm / sửa / xoá do nhân viên kho làm phải "Gửi duyệt" (UC-5.9), chủ tiệm làm thì lưu ngay (D-43, D-57); không xoá nguyên liệu / nhà cung cấp đã có lịch sử.

### UC-5.5 Lập phiếu nhập hàng

```use-case
ma: UC-5.5
tieu-de: UC-5.5 Lập phiếu nhập hàng
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.5-lap-phieu-nhap-hang.drawio
---
tác nhân trái: nvk = Nhân viên kho
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Lập phiếu nhập hàng
uc: u1 = Cộng tồn khi được duyệt hoặc chủ tiệm tự lập
uc: u2 = Ghi sổ kho
uc: u3 = Xem danh sách phiếu nhập
uc: u4 = Gửi chủ tiệm duyệt (UC-5.9)
uc: u5 = Chọn yêu cầu nhập hàng đã duyệt (UC-5.8)
nvk -- m
cta -- m
u4 extend m
u1 extend m
u1 include u2
u3 extend m
u5 extend m
```

```dac-ta
ma: UC-5.5
---
Tên: Lập phiếu nhập hàng
Tác nhân: Nhân viên kho (lập); Chủ tiệm (Admin) (duyệt ở UC-5.9, hoặc tự lập)
Điều kiện đầu vào: Nhân viên kho hoặc chủ tiệm đã đăng nhập; đã có nhà cung cấp và nguyên liệu (UC-5.4); nhân viên kho phải có yêu cầu nhập hàng đã duyệt (D-79)
Luồng chính:
1. Tác nhân bấm "Tạo phiếu nhập"
2. Hệ thống hiển thị form gồm:
   a. Nhà cung cấp, yêu cầu nhập hàng đã duyệt (UC-5.8; bắt buộc với nhân viên kho)
   b. Ghi chú
   c. Các dòng nguyên liệu – số lượng thực nhận – đơn giá
3. Tác nhân nhập và bấm "Gửi duyệt"
4. Hệ thống kiểm tra dữ liệu, tính tổng tiền, sinh mã phiếu PNyymmdd-XXXX, lưu phiếu "Chờ duyệt", chưa cộng tồn
5. Chủ tiệm duyệt (UC-5.9): hệ thống cộng tồn, tính lại giá vốn, ghi sổ và đóng yêu cầu mua liên kết trong cùng giao dịch (D-87)
6. Hệ thống báo người lập kết quả duyệt
Luồng phụ:
- Tại bước 3, chủ tiệm tự lập phiếu: có thể không gắn yêu cầu nhập hàng; bấm "Lưu", hệ thống kiểm tra rồi áp phiếu ngay, không cần duyệt (D-43, D-79)
- Tại bước 4, nhân viên kho chưa chọn yêu cầu đã duyệt: báo "Chọn yêu cầu nhập hàng đã duyệt.", giữ nội dung và quay lại bước 3
- Tại bước 4, chưa chọn nhà cung cấp hoặc không có dòng: báo lỗi, giữ nội dung, quay lại bước 3
- Tại bước 4, số lượng ≤ 0: "Số lượng nhập của "x" phải lớn hơn 0.", quay lại bước 3
- Tại bước 5, phiếu bị từ chối: người lập thấy lý do, sửa rồi gửi lại
- Tại bước 5, lỗi giữa chừng: huỷ toàn phiếu, tồn kho không đổi
Quy tắc:
- Giá vốn mới = (tồn cũ × giá vốn cũ + SL nhập × đơn giá nhập) / (tồn cũ + SL nhập); tồn âm coi là 0
- Ví dụ: tồn 2 kg giá 50.000, nhập 3 kg giá 60.000 → 56.000
- Đơn giá 0–100.000.000đ (0 = hàng tặng); tối đa 100 dòng, tổng ≤ 1 tỷ
- Phiếu đã duyệt không sửa, không xoá; phiếu do nhân viên kho lập phải chờ chủ tiệm duyệt (D-43, thay D-26)
- Mỗi yêu cầu mua có tối đa một phiếu được áp dụng. Khi áp, khoá và kiểm tra yêu cầu còn Đã duyệt; chuyển thành Đã nhập hàng cùng giao dịch cộng tồn, kể cả thực nhận ít hơn dự kiến. Từ chối phiếu không đóng yêu cầu (D-87).
Kết quả: Phiếu nhập được duyệt; tồn kho, giá vốn và sổ kho được cập nhật
```

```hoat-dong
ma: HĐ-5.5
tieu-de: HĐ-5.5 Lập phiếu nhập hàng
tep: QT-5-van-hanh-kho-va-san-pham/so-do-hoat-dong/HD-5.5-lap-phieu-nhap-hang.drawio
---
BẮT ĐẦU => A1
A1: Người lập bấm "Tạo phiếu nhập" => A2
A2: Hệ thống hiện form: NCC, yêu cầu đã duyệt, ghi chú, dòng nguyên liệu => A3
A3: Người lập chọn yêu cầu (bắt buộc với nhân viên kho), nhập thực nhận và đơn giá; bấm Gửi duyệt hoặc Lưu theo vai trò => R1
R1? Dữ liệu và yêu cầu hợp lệ không? => [Phiếu không hợp lệ] A4 ; [Phiếu hợp lệ] A5
A4: Hệ thống báo lỗi, giữ nội dung đã nhập => A3
A5: Hệ thống sinh mã PNyymmdd-XXXX, lưu phiếu => R2
R2? Ai lập phiếu? => [Chủ tiệm tự lập] A7 ; [Nhân viên kho] A10
A10: Hệ thống đặt phiếu Chờ duyệt, chưa cộng tồn => R3
R3? Chủ tiệm có duyệt phiếu không (UC-5.9)? => [Chủ tiệm từ chối] A6 ; [Chủ tiệm duyệt] A7
A6: Nhân viên kho xem lý do, sửa phiếu => A3
A7: Hệ thống áp phiếu và đóng yêu cầu liên kết cùng giao dịch (D-87) => R4
R4? Phiếu áp thành công không? => [Yêu cầu đã đóng / lỗi ghi] A8 ; [Áp thành công] A9
A8: Hệ thống huỷ toàn bộ thay đổi, báo lỗi => KẾT THÚC
A9: Báo người lập "Phiếu đã duyệt và cộng tồn kho" => KẾT THÚC
```

```tuan-tu
ma: TT-5.5
tieu-de: TT-5.5 Lập phiếu nhập hàng
tep: QT-5-van-hanh-kho-va-san-pham/so-do-tuan-tu/TT-5.5-lap-phieu-nhap-hang.drawio
---
nvk = actor: Nhân viên kho / Chủ tiệm
frmPhieuNhap = boundary: frmPhieuNhap
StockReceiptController = control: StockReceiptController
StockReceiptService = control: StockReceiptService
InventoryService = control: InventoryService
tblSuppliers = entity: tblSuppliers
tblPurchaseRequests = entity: tblPurchaseRequests
tblStockReceipts = entity: tblStockReceipts
tblStockReceiptItems = entity: tblStockReceiptItems
tblChangeRequests = entity: tblChangeRequests
1. nvk -> frmPhieuNhap: Bấm "Tạo phiếu nhập"
2. frmPhieuNhap -> StockReceiptController: Yêu cầu form
3. StockReceiptController -> StockReceiptService: formData()
4. StockReceiptService -> tblSuppliers: Lấy nhà cung cấp, nguyên liệu
5. StockReceiptService -> tblPurchaseRequests: Lấy yêu cầu nhập hàng đã duyệt (UC-5.8)
6. StockReceiptController --> frmPhieuNhap: Form: nhà cung cấp, yêu cầu nhập, ghi chú, dòng nguyên liệu
7. nvk -> frmPhieuNhap: Chọn yêu cầu đã duyệt (bắt buộc với nhân viên kho), nhập thực nhận và đơn giá; bấm "Gửi duyệt" (chủ tiệm: "Lưu")
8. frmPhieuNhap -> StockReceiptController: Gửi phiếu + mã CSRF
9. StockReceiptController -> StockReceiptService: create(phieu, nguoiLap)
10. StockReceiptService -> StockReceiptService: Kiểm tra dữ liệu, vai trò và yêu cầu nhập đã duyệt
11. StockReceiptService --> StockReceiptController: Lỗi dữ liệu
12. StockReceiptController --> frmPhieuNhap: Báo lỗi, giữ nội dung đã nhập
13. StockReceiptService -> StockReceiptService: Tính tổng tiền, sinh mã PNyymmdd-XXXX
14. StockReceiptService -> tblStockReceipts: Lưu phiếu
15. StockReceiptService -> tblStockReceiptItems: Lưu từng dòng nguyên liệu
16. StockReceiptService -> tblChangeRequests: Tạo yêu cầu "Chờ duyệt", báo chủ tiệm (UC-5.9)
17. StockReceiptController --> frmPhieuNhap: "Đã gửi duyệt phiếu <mã>"
18. StockReceiptService -> InventoryService: Áp phiếu ngay, khoá và đóng yêu cầu nếu có (như TT-5.9)
19. StockReceiptController --> frmPhieuNhap: "Đã lưu phiếu và cộng tồn kho"
khung alt 11-19: Phiếu không hợp lệ (kể cả thiếu yêu cầu đã duyệt khi nhân viên kho lập) | else 13: Phiếu hợp lệ
khung alt 16-19: Nhân viên kho lập | else 18: Chủ tiệm tự lập (D-43)
ghi chú: Lỗi số lượng: "Số lượng nhập của "x" phải lớn hơn 0.". Đơn giá 0–100.000.000đ (0 = hàng tặng), tối đa 100 dòng, tổng ≤ 1 tỷ. Cộng tồn, tính lại giá vốn bình quân và ghi sổ kho khi chủ tiệm duyệt: xem TT-5.9. Phiếu bị từ chối: người lập xem lý do, sửa rồi gửi lại từ bước 7. Phiếu đã duyệt không sửa, không xoá. Lỗi giữa chừng: huỷ toàn phiếu, tồn kho không đổi (xem TT-MAU).
```

### UC-5.6 Lập phiếu kiểm kho (cân kho)

```use-case
ma: UC-5.6
tieu-de: UC-5.6 Lập phiếu kiểm kho (cân kho)
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.6-lap-phieu-kiem-kho.drawio
---
tác nhân trái: nvk = Nhân viên kho
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Lập phiếu kiểm kho
uc: u1 = Điều chỉnh chênh lệch khi được duyệt hoặc chủ tiệm tự lập
uc: u2 = Ghi sổ kho "Điều chỉnh"
uc: u3 = Xem danh sách phiếu kiểm kho
uc: u4 = Gửi chủ tiệm duyệt khi có lệch (UC-5.9)
nvk -- m
cta -- m
u4 extend m
u1 extend m
u1 include u2
u3 extend m
```

```dac-ta
ma: UC-5.6
---
Tên: Lập phiếu kiểm kho (cân kho)
Tác nhân: Nhân viên kho (lập); Chủ tiệm (Admin) (duyệt ở UC-5.9, hoặc tự lập)
Điều kiện đầu vào: Nhân viên kho hoặc chủ tiệm đã đăng nhập; đã có nguyên liệu
Luồng chính:
1. Tác nhân bấm "Tạo phiếu kiểm kho"
2. Hệ thống hiển thị mọi nguyên liệu kèm tồn hệ thống, ô số đếm và ô lý do
3. Tác nhân nhập số đếm cho nguyên liệu đã kiểm (ô trống = không kiểm), bấm Lưu
4. Hệ thống lấy tồn hệ thống ngay lúc lưu, tính chênh lệch từng dòng, sinh mã KKyymmdd-XXXX
5. Có dòng lệch và nhân viên kho lập: phiếu ở trạng thái "Chờ duyệt", tồn chưa đổi
6. Chủ tiệm duyệt (UC-5.9): hệ thống cộng / trừ đúng phần chênh lệch vào tồn hiện tại, ghi sổ kho "Điều chỉnh"
7. Hệ thống báo người lập đã điều chỉnh
Luồng phụ:
- Tại bước 3, không nhập ô nào: "Nhập số đếm thực tế cho ít nhất một nguyên liệu."
- Tại bước 5, không có dòng lệch: phiếu lưu xong ngay, không cần duyệt
- Tại bước 5, chủ tiệm tự lập: điều chỉnh ngay, không cần duyệt (D-43)
- Tại bước 6, bị từ chối: tồn không đổi, người lập thấy lý do
- Số đếm bằng tồn: vẫn ghi dòng phiếu nhưng không ghi sổ kho
Quy tắc:
- Chênh lệch = số đếm − tồn hệ thống lúc kiểm; khi duyệt hệ thống cộng / trừ phần chênh lệch (không ghi đè tồn), để không mất các đơn bán ra trong lúc chờ duyệt
- Kiểm kho không đổi giá vốn; lý do không bắt buộc, tối đa 255 ký tự
- Đơn sàn bị huỷ trước khi chế biến: không điều chỉnh kho vì chưa dùng nguyên liệu. Nếu đã chế biến, kiểm đếm nguyên liệu bị ảnh hưởng trong UC-5.6, nhập số thực tế và ghi lý do hao hụt kèm mã đơn sàn. Hàng đóng sẵn còn nguyên, bán được thì tính vào tồn thực tế. Điều chỉnh tồn theo quy trình duyệt hiện có, không tự trừ theo định mức khi huỷ đơn (D-82).
- Phiếu không sửa, không xoá
- "Cân kho" chính là kiểm kho (D-17)
Kết quả: Tồn kho được điều chỉnh đúng phần chênh lệch đã duyệt, chênh lệch được ghi lại kèm lý do
```

```hoat-dong
ma: HĐ-5.6
tieu-de: HĐ-5.6 Lập phiếu kiểm kho
tep: QT-5-van-hanh-kho-va-san-pham/so-do-hoat-dong/HD-5.6-lap-phieu-kiem-kho.drawio
---
BẮT ĐẦU => A1
A1: Nhân viên kho bấm "Tạo phiếu kiểm kho" => A2
A2: Hệ thống hiện nguyên liệu, tồn hệ thống, ô số đếm, lý do => A3
A3: Nhân viên kho nhập số đếm cho nguyên liệu đã kiểm, bấm Lưu => R1
R1? Có nhập số đếm nào không? => [Không nhập ô nào] A4 ; [Có số đếm] A5
A4: Báo "Nhập số đếm cho ít nhất một nguyên liệu" => A3
A5: Hệ thống lấy tồn lúc lưu, tính chênh lệch từng dòng, sinh mã KKyymmdd-XXXX => R2
R2? Có dòng lệch không? => [Không lệch] A6 ; [Có lệch] R3
A6: Hệ thống lưu phiếu, không ghi sổ kho => KẾT THÚC
R3? Ai lập phiếu? => [Chủ tiệm tự lập] A8 ; [Nhân viên kho] A7
A7: Phiếu "Chờ duyệt", báo chủ tiệm (UC-5.9) => R4
R4? Chủ tiệm có duyệt điều chỉnh không? => [Chủ tiệm duyệt] A8 ; [Chủ tiệm từ chối] A9
A8: Hệ thống áp chênh lệch, ghi sổ kho "Điều chỉnh" và cập nhật trạng thái món => KẾT THÚC
A9: Nhân viên kho xem lý do, kiểm đếm lại => A3
```

### UC-5.7 Nhập bảng giá từ file CSV

```use-case
ma: UC-5.7
tieu-de: UC-5.7 Nhập bảng giá từ file CSV
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.7-nhap-bang-gia-tu-file-csv.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Nhập bảng giá từ CSV
uc: u1 = Tải file mẫu
uc: u2 = Xem trước giá cũ / mới
uc: u3 = Áp dụng và ghi nhật ký
cta -- m
cta -- u1
m include u2
m include u3
```

```dac-ta
ma: UC-5.7
---
Tên: Nhập bảng giá từ file CSV
Tác nhân: Chủ tiệm (Admin)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân tải file mẫu (mã món, tên món, giá hiện tại)
2. Tác nhân sửa cột giá mới trong Excel, lưu dạng CSV, tải lên
3. Hệ thống đọc từng dòng, kiểm tra
4. Hệ thống hiển thị bảng xem trước giá cũ / giá mới và các dòng lỗi
5. Tác nhân bấm "Áp dụng"
6. Hệ thống cập nhật tất cả trong một lần, ghi nhật ký, báo đã cập nhật
Luồng phụ:
- Tại bước 3, sai cột hoặc không phải file CSV: "File không đúng mẫu."
- Tại bước 4, mã món không tồn tại: báo số dòng lỗi, không cho áp dụng
- Tại bước 6, giá đổi sau lúc xem trước: yêu cầu xem lại
Quy tắc:
- File tối đa 1 MB, mã hoá UTF-8; giá là số nguyên dương
- File mẫu có 4 cột "Mã món", "Tên món", "Giá hiện tại", "Giá mới"; "Mã món" là mã riêng của món (SKU, `products.sku`, ví dụ MC001; UC-5.1), không phân biệt hoa thường; thiếu mã, mã không tồn tại hoặc mã bị lặp là dòng lỗi (D-92)
- Có một dòng lỗi thì không áp dụng dòng nào
Kết quả: Giá các món được cập nhật cùng lúc, có nhật ký
```

```hoat-dong
ma: HĐ-5.7
tieu-de: HĐ-5.7 Nhập bảng giá từ file CSV
tep: QT-5-van-hanh-kho-va-san-pham/so-do-hoat-dong/HD-5.7-nhap-bang-gia-tu-file-csv.drawio
---
BẮT ĐẦU => A1
A1: Chủ tiệm tải file mẫu (mã món, tên, giá hiện tại) => A2
A2: Chủ tiệm sửa cột giá mới, lưu CSV, tải lên => R1
R1? File có đúng mẫu không? => [Sai cột / không phải CSV / quá 1 MB] A3 ; [Đúng mẫu] A4
A3: Báo "File không đúng mẫu" => KẾT THÚC
A4: Hệ thống đọc, kiểm tra từng dòng => A5
A5: Hệ thống hiện bảng giá cũ / giá mới và dòng lỗi => R2
R2? Có dòng lỗi không? => [Có dòng lỗi] A6 ; [Không có lỗi] A7
A6: Không cho áp dụng; chủ tiệm sửa file => KẾT THÚC
A7: Chủ tiệm bấm "Áp dụng" => R3
R3? Giá có bị đổi sau khi xem trước không? => [Giá đã bị đổi] A8 ; [Giá không đổi] A9
A8: Báo cần xem trước lại => KẾT THÚC
A9: Hệ thống cập nhật tất cả một lần, ghi nhật ký => KẾT THÚC
```

```tuan-tu
ma: TT-5.7
tieu-de: TT-5.7 Nhập bảng giá từ file CSV
tep: QT-5-van-hanh-kho-va-san-pham/so-do-tuan-tu/TT-5.7-nhap-bang-gia-tu-file-csv.drawio
---
ct = actor: Chủ tiệm
frmNhapGiaCSV = boundary: frmNhapGiaCSV
PriceImportController = control: PriceImportController
PriceImportService = control: PriceImportService
tblProducts = entity: tblProducts
tblActivityLogs = entity: tblActivityLogs
1. ct -> frmNhapGiaCSV: Bấm "Tải file mẫu"
2. frmNhapGiaCSV -> PriceImportController: Yêu cầu file mẫu
3. PriceImportController -> PriceImportService: template()
4. PriceImportService -> tblProducts: Lấy mã món, tên món, giá hiện tại
5. PriceImportController --> frmNhapGiaCSV: File CSV mẫu
6. ct -> frmNhapGiaCSV: Sửa cột giá mới, lưu CSV, tải lên
7. frmNhapGiaCSV -> PriceImportController: Gửi file + mã CSRF
8. PriceImportController -> PriceImportService: preview(file)
9. PriceImportService -> PriceImportService: Kiểm tra CSV, UTF-8, tối đa 1 MB, đúng cột
10. PriceImportController --> frmNhapGiaCSV: "File không đúng mẫu."
11. PriceImportService -> tblProducts: Đọc từng dòng: mã món có tồn tại, giá cũ
12. PriceImportService -> PriceImportService: Lưu bản xem trước kèm giá cũ lúc xem
13. PriceImportController --> frmNhapGiaCSV: Bảng giá cũ / giá mới và dòng lỗi
14. ct -> frmNhapGiaCSV: Bấm "Áp dụng"
15. frmNhapGiaCSV -> PriceImportController: Gửi áp dụng + mã CSRF
16. PriceImportController -> PriceImportService: apply(previewId)
17. PriceImportService -> tblProducts: Khoá các món, so giá hiện tại với giá lúc xem
18. PriceImportController --> frmNhapGiaCSV: Báo giá đã đổi, cần xem trước lại
19. PriceImportService -> tblProducts: Cập nhật giá tất cả món trong một giao dịch
20. PriceImportService -> tblActivityLogs: Ghi nhật ký đổi giá từng món
21. PriceImportController --> frmNhapGiaCSV: Báo đã cập nhật bảng giá
khung break 10-10: Sai cột / không phải CSV / quá 1 MB
khung alt 18-21: Giá bị đổi sau lúc xem trước | else 19: Giá không đổi
ghi chú: Có một dòng lỗi (mã món không tồn tại, giá không phải số nguyên dương) thì bảng xem trước báo số dòng lỗi và khoá nút "Áp dụng"; không áp dụng dòng nào. Đổi giá do chủ tiệm tự làm nên không qua duyệt (UC-5.9). Lỗi ghi CSDL: huỷ toàn bộ, giá không đổi (xem TT-MAU).
```

### UC-5.8 Tạo yêu cầu nhập hàng

```use-case
ma: UC-5.8
tieu-de: UC-5.8 Tạo yêu cầu nhập hàng
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.8-tao-yeu-cau-nhap-hang.drawio
---
tác nhân trái: nvk = Nhân viên kho
tác nhân phải: cta = Chủ tiệm (Admin)
uc chính: m = Tạo yêu cầu nhập hàng
uc: u1 = Gợi ý nguyên liệu âm kho hoặc bằng/dưới ngưỡng
uc: u2 = Gửi chủ tiệm duyệt (UC-5.9)
uc: u3 = Sửa và gửi lại khi bị từ chối
uc: u4 = Xem cảnh báo tồn thấp
nvk -- m
nvk -- u4
cta -- u2
m include u1
m include u2
u3 extend m
```

```dac-ta
ma: UC-5.8
---
Tên: Tạo yêu cầu nhập hàng
Tác nhân: Nhân viên kho (lập); Chủ tiệm (Admin) (duyệt ở UC-5.9)
Điều kiện đầu vào: Nhân viên kho đã đăng nhập; đã có nhà cung cấp và nguyên liệu (UC-5.4)
Luồng chính:
1. Hệ thống cảnh báo nguyên liệu âm kho hoặc bằng/dưới ngưỡng ở trang Tổng quan và trang Kho
2. Tác nhân bấm "Tạo yêu cầu nhập hàng"
3. Hệ thống điền sẵn các nguyên liệu âm kho hoặc bằng/dưới ngưỡng
4. Tác nhân chọn nhà cung cấp, nhập số lượng dự kiến, đơn giá dự kiến, ghi chú, bấm "Gửi duyệt"
5. Hệ thống kiểm tra dữ liệu, lưu yêu cầu ở trạng thái "Chờ duyệt" và báo chủ tiệm
6. Chủ tiệm duyệt (UC-5.9): tác nhân đặt hàng với nhà cung cấp; hàng về thì lập phiếu nhập theo yêu cầu này (UC-5.5)
Luồng phụ:
- Tại bước 5, thiếu nhà cung cấp hoặc không có dòng: báo lỗi, quay lại bước 4
- Tại bước 6, bị từ chối: tác nhân thấy lý do, sửa và gửi lại (quay lại bước 4)
- Hàng về khác số lượng dự kiến: chủ tiệm thấy chênh lệch trước khi duyệt. Duyệt theo số thực nhận và đóng yêu cầu; còn cần thì lập yêu cầu mới (D-87)
- Chủ tiệm tự lập yêu cầu: coi như đã duyệt
Quy tắc:
- Yêu cầu không làm đổi tồn kho
- Chờ duyệt → Đã duyệt hoặc Từ chối; Từ chối có thể sửa và gửi lại. Chỉ yêu cầu Đã duyệt mới chuyển Đã nhập hàng khi áp phiếu liên kết (D-87)
- Tối đa 100 dòng
- Mọi thay đổi kho do nhân viên kho lập đều qua chủ tiệm duyệt (D-43)
Kết quả: Yêu cầu nhập hàng chờ chủ tiệm duyệt; được duyệt thì làm căn cứ lập phiếu nhập
```

```hoat-dong
ma: HĐ-5.8
tieu-de: HĐ-5.8 Tạo yêu cầu nhập hàng
tep: QT-5-van-hanh-kho-va-san-pham/so-do-hoat-dong/HD-5.8-tao-yeu-cau-nhap-hang.drawio
---
BẮT ĐẦU => A1
A1: Hệ thống cảnh báo nguyên liệu âm kho hoặc bằng/dưới ngưỡng => A2
A2: Nhân viên kho bấm "Tạo yêu cầu nhập hàng" => A3
A3: Hệ thống điền sẵn nguyên liệu âm kho hoặc bằng/dưới ngưỡng => A4
A4: Nhân viên kho chọn nhà cung cấp, nhập số lượng, đơn giá dự kiến, bấm "Gửi duyệt" => R1
R1? Yêu cầu có hợp lệ không? => [Thiếu nhà cung cấp / không có dòng] A5 ; [Hợp lệ] R2
A5: Hệ thống báo lỗi => A4
R2? Ai lập yêu cầu? => [Chủ tiệm tự lập] A9 ; [Nhân viên kho lập] A6
A6: Hệ thống lưu yêu cầu "Chờ duyệt", báo chủ tiệm => A7
A7: Chủ tiệm duyệt hoặc từ chối (UC-5.9) => R3
R3? Kết quả duyệt? => [Bị từ chối] A8 ; [Được duyệt] A9
A8: Nhân viên kho xem lý do, sửa yêu cầu => A4
A9: Yêu cầu "Đã duyệt"; nhân viên kho đặt hàng với nhà cung cấp => A10
A10: Nhân viên kho lập phiếu theo số thực nhận; áp phiếu mới đóng yêu cầu (UC-5.5, D-87) => KẾT THÚC
```

### UC-5.9 Duyệt yêu cầu thay đổi kho

```use-case
ma: UC-5.9
tieu-de: UC-5.9 Duyệt yêu cầu thay đổi kho
tep: QT-5-van-hanh-kho-va-san-pham/so-do-use-case/UC-5.9-duyet-yeu-cau-thay-doi-kho.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: nvk = Nhân viên kho
uc chính: m = Duyệt yêu cầu thay đổi kho
uc: u1 = Xem danh sách yêu cầu chờ duyệt
uc: u2 = Duyệt và áp thay đổi
uc: u3 = Từ chối kèm lý do
uc: u4 = Ghi sổ kho khi phiếu làm đổi tồn
uc: u5 = Báo người lập kết quả
cta -- m
nvk -- u5
m include u1
u2 extend m
u3 extend m
u4 extend u2
m include u5
```

```dac-ta
ma: UC-5.9
---
Tên: Duyệt yêu cầu thay đổi kho
Tác nhân: Chủ tiệm (Admin) (chính); Nhân viên kho (nhận kết quả)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập; có yêu cầu đang "Chờ duyệt"
Luồng chính:
1. Tác nhân mở "Yêu cầu chờ duyệt" (menu có huy hiệu số yêu cầu mới)
2. Hệ thống liệt kê theo loại, mỗi yêu cầu hiện người lập, thời điểm, chi tiết và so sánh trước / sau:
   a. Yêu cầu nhập hàng (UC-5.8)
   b. Phiếu nhập (UC-5.5)
   c. Thêm / sửa / xoá nhà cung cấp, nguyên liệu, định mức (UC-5.4)
   d. Phiếu kiểm kho có lệch (UC-5.6)
3. Tác nhân bấm "Duyệt"
4. Hệ thống áp dụng theo loại và ghi nhật ký: yêu cầu nhập hàng chỉ chuyển "Đã duyệt", không đổi tồn, không ghi sổ kho; phiếu nhập cộng tồn, tính giá vốn, ghi sổ kho; kiểm kho lệch áp phần chênh lệch và ghi sổ kho; thay đổi kho nền cập nhật nhà cung cấp, nguyên liệu hoặc định mức. Cập nhật trạng thái bán cho món bị ảnh hưởng, không tự mở món Đang ẩn (D-57, D-79)
5. Hệ thống báo người lập kết quả
Luồng phụ:
- Tại bước 3, tác nhân bấm "Từ chối", nhập lý do: hệ thống không đổi số liệu, báo người lập kèm lý do
- Tại bước 3, hai lần bấm cùng lúc: lần sau báo "Yêu cầu này đã được xử lý."
- Tại bước 4, món hoặc nguyên liệu trong yêu cầu đã bị xoá: báo không áp dụng được, tác nhân từ chối
Quy tắc:
- Chỉ chủ tiệm duyệt; mỗi yêu cầu chỉ duyệt hoặc từ chối một lần
- Lý do từ chối 3–200 ký tự
- Chỉ khi duyệt hệ thống mới đổi số liệu kho (D-43)
- Khi áp phiếu nhập, kiểm tra dưới khoá rằng yêu cầu liên kết vẫn Đã duyệt; nếu đã đóng, không áp và báo lỗi. Ghi trạng thái Đã nhập hàng cùng giao dịch áp phiếu (D-87).
- Đổi giá món do chủ tiệm tự làm (UC-5.1, UC-5.7) nên không qua duyệt
- Kết quả duyệt / từ chối báo cho người lập bằng thông báo nội bộ, ghi ở bảng thông báo dùng chung `notifications` và hiện ở chuông trên thanh đầu trang quản trị; bấm thông báo thì mở đúng chứng từ. Chủ tiệm tự lập thì không tự báo cho mình (D-92)
Kết quả: Yêu cầu được duyệt và áp dụng theo loại hoặc bị từ chối kèm lý do; người lập được báo. Yêu cầu mua được duyệt chỉ đổi trạng thái, không phát sinh tồn hoặc sổ kho.
```

```hoat-dong
ma: HĐ-5.9
tieu-de: HĐ-5.9 Duyệt yêu cầu thay đổi kho
tep: QT-5-van-hanh-kho-va-san-pham/so-do-hoat-dong/HD-5.9-duyet-yeu-cau-thay-doi-kho.drawio
---
BẮT ĐẦU => A1
A1: Chủ tiệm mở "Yêu cầu chờ duyệt" => A2
A2: Hệ thống liệt kê theo loại (nhập hàng, phiếu nhập, NCC / nguyên liệu / định mức, kiểm kho lệch), so sánh trước / sau => A3
A3: Chủ tiệm bấm "Duyệt" hoặc "Từ chối" (kèm lý do 3–200 ký tự) => R1
R1? Yêu cầu còn "Chờ duyệt" không? => [Đã có người xử lý] A4 ; [Còn chờ duyệt] R2
A4: Hệ thống báo "Yêu cầu này đã được xử lý." => KẾT THÚC
R2? Chủ tiệm chọn gì? => [Từ chối] A5 ; [Duyệt] R3
A5: Hệ thống ghi từ chối kèm lý do, không đổi số liệu kho => A8
R3? Món / nguyên liệu trong yêu cầu còn không? => [Có món / nguyên liệu đã bị xoá] A6 ; [Còn đủ] R4
A6: Hệ thống báo không áp dụng được, để chủ tiệm từ chối => A3
R4? Duyệt loại yêu cầu nào? => [Yêu cầu mua] A9 ; [Phiếu nhập / kiểm kho lệch] A7 ; [Thay đổi kho nền] A10
A9: Hệ thống chỉ đánh dấu Đã duyệt, không đổi tồn, không ghi sổ kho => A11
A7: Hệ thống áp phiếu, ghi sổ kho, cập nhật món; phiếu nhập đóng yêu cầu liên kết (D-87) => A11
A10: Hệ thống áp thay đổi kho nền và cập nhật món bị ảnh hưởng => A11
A11: Hệ thống ghi nhật ký duyệt => A8
A8: Hệ thống báo người lập kết quả (kèm lý do nếu từ chối) => KẾT THÚC
```

```tuan-tu
ma: TT-5.9
tieu-de: TT-5.9 Duyệt yêu cầu thay đổi kho
tep: QT-5-van-hanh-kho-va-san-pham/so-do-tuan-tu/TT-5.9-duyet-yeu-cau-thay-doi-kho.drawio
---
ct = actor: Chủ tiệm
frmYeuCauChoDuyet = boundary: frmYeuCauChoDuyet
ApprovalController = control: ApprovalController
ApprovalService = control: ApprovalService
InventoryService = control: InventoryService
tblChangeRequests = entity: tblChangeRequests
tblIngredients = entity: tblIngredients
tblStockMovements = entity: tblStockMovements
tblProducts = entity: tblProducts
tblActivityLogs = entity: tblActivityLogs
tblNotifications = entity: tblNotifications
1. ct -> frmYeuCauChoDuyet: Mở "Yêu cầu chờ duyệt"
2. frmYeuCauChoDuyet -> ApprovalController: Yêu cầu danh sách
3. ApprovalController -> ApprovalService: pending()
4. ApprovalService -> tblChangeRequests: Lấy yêu cầu "Chờ duyệt" theo loại, dữ liệu trước / sau
5. ApprovalController --> frmYeuCauChoDuyet: Danh sách theo loại, người lập, thời điểm, so sánh trước / sau
6. ct -> frmYeuCauChoDuyet: Bấm "Duyệt" hoặc "Từ chối" (kèm lý do)
7. frmYeuCauChoDuyet -> ApprovalController: Gửi quyết định + mã CSRF
8. ApprovalController -> ApprovalService: decide(requestId, quyetDinh, lyDo)
9. ApprovalService -> tblChangeRequests: Khoá dòng, kiểm tra còn "Chờ duyệt"
10. ApprovalController --> frmYeuCauChoDuyet: "Yêu cầu này đã được xử lý."
11. ApprovalService -> ApprovalService: Xét quyết định của chủ tiệm
12. ApprovalService -> tblChangeRequests: Ghi "Từ chối" kèm lý do, không đổi số liệu kho
13. ApprovalService -> tblIngredients: Kiểm tra món / nguyên liệu trong yêu cầu còn
14. ApprovalController --> frmYeuCauChoDuyet: Báo không áp dụng được, chủ tiệm từ chối
15. ApprovalService -> InventoryService: apply(yeuCau)
16. InventoryService -> tblIngredients: Cộng / trừ tồn, tính lại giá vốn (phiếu nhập)
17. InventoryService -> tblStockMovements: Ghi sổ kho từng dòng (nhập / điều chỉnh)
18. ApprovalService -> ApprovalService: Áp thêm / sửa / xoá nhà cung cấp, nguyên liệu, định mức (như TT-MAU)
19. InventoryService -> tblProducts: Cập nhật Tạm hết / Đang bán, không tự mở món Đang ẩn (D-57, D-79)
20. ApprovalService -> tblChangeRequests: Ghi "Đã duyệt", người duyệt, thời điểm
21. ApprovalService -> tblActivityLogs: Ghi nhật ký
22. ApprovalService -> tblNotifications: Báo người lập kết quả qua chuông quản trị (kèm lý do nếu từ chối)
23. ApprovalController --> frmYeuCauChoDuyet: Báo đã duyệt / đã từ chối
khung alt 10-23: Đã có người xử lý | else 11: Còn "Chờ duyệt"
khung alt 12-21: Từ chối | else 13: Duyệt
khung alt 14-21: Có món / nguyên liệu đã bị xoá | else 15: Còn đủ
khung opt 16-17: Phiếu nhập (UC-5.5) / phiếu kiểm kho lệch (UC-5.6)
khung opt 18-18: Thay đổi nhà cung cấp, nguyên liệu, định mức (UC-5.4)
khung opt 19-19: Thay đổi tồn hoặc định mức ảnh hưởng món (không áp dụng cho yêu cầu mua)
ghi chú: Duyệt yêu cầu mua chỉ đổi trạng thái, không đổi tồn. Khi áp phiếu nhập liên kết, khoá tblPurchaseRequests, kiểm tra còn Đã duyệt rồi ghi Đã nhập hàng cùng giao dịch cộng tồn (D-87). Áp thay đổi, sổ kho, trạng thái món và nhật ký cùng giao dịch; lỗi thì huỷ toàn bộ (TT-MAU). Giá vốn dùng công thức UC-5.5. Chỉ chủ tiệm duyệt; lý do từ chối 3–200 ký tự.
```

## QT-6 Khuyến mãi và nội dung

> **QT-6 Khuyến mãi và nội dung đã CHỐT (D-63, 08/12/2026; sửa có mở khoá ở D-64, D-65, D-68, D-92).** Không sửa nội dung QT-6: luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case. Chỉ được **nối dây cho gọn**: đổi thứ tự khai báo dòng / thứ tự nhánh trong khối sơ đồ (không đổi đích, nhãn hay câu chữ) để bớt đường cắt, nhãn đè, rồi vẽ lại. Muốn đổi nội dung phải được người chốt đồng ý và ghi quyết định D-xx mới mở khoá trước. Xem `QUY-TAC.md` mục 0.

**Mục đích:** Kéo khách mua nhiều hơn bằng ưu đãi và nội dung quảng bá.  
**Tác nhân:** Chủ tiệm (Admin) · Khách vãng lai, Khách hàng hưởng ưu đãi

**Các bước của quy trình** (sơ đồ HĐQT-6 bên dưới):

1. Chủ tiệm lên kịch bản khuyến mãi tự động (UC-6.1), tạo mã giảm giá (UC-6.2), đặt hạng thành viên (UC-6.3), mở đợt flash sale có giới hạn suất và khung giờ (UC-6.4) (D-56).
2. Chủ tiệm cập nhật banner / giao diện (UC-6.5) và trang thông tin, khuyến mãi (UC-6.6) để quảng bá; khách xem, nếu muốn thì chia sẻ món lên Facebook (không bắt buộc, D-56). Tin tức và bình luận nằm ở QT-4 (UC-4.5, UC-4.11; D-68).
3. Khách mua hàng (quy trình 2) được áp ưu đãi tự động hoặc nhập mã; mã vừa hết lượt lúc đặt thì khách gỡ mã rồi đặt lại (UC-2.3, UC-6.2).
4. Hết hạn / hết lượt / hết suất → ưu đãi tự dừng. Chủ tiệm xem hiệu quả ở thống kê (UC-7.5).

**Điểm rẽ nhánh cần thể hiện:** Nhiều ưu đãi cùng áp cho một đơn. · Hết suất flash sale khi nhiều người cùng đặt. · Mã hết lượt giữa lúc thanh toán.

### HĐQT-6 Sơ đồ hoạt động cấp quy trình

```hoat-dong
ma: HĐQT-6
tieu-de: HĐQT-6 Khuyến mãi và nội dung
tep: QT-6-khuyen-mai-va-noi-dung/HDQT-6-khuyen-mai-va-noi-dung.drawio
---
BẮT ĐẦU => A1
A1: Chủ tiệm tạo khuyến mãi, mã giảm giá, hạng, flash sale (UC-6.1–6.4) => A3
A3: Chủ tiệm cập nhật banner, giao diện, trang thông tin (UC-6.5, 6.6) => A4
A4: Khách xem trang khuyến mãi, banner, trang thông tin (UC-6.5, 6.6); có thể chia sẻ món lên Facebook => A5
A5: Khách đặt hàng (UC-2.3) => R1
R1? Món đặt có đang flash sale không? => [Món flash trong khung giờ] R2 ; [Món thường] A8
R2? Còn suất flash không? => [Hết suất] A6 ; [Còn suất] A7
A6: Hệ thống báo hết suất, không tự đổi giá => KẾT THÚC
A7: Hệ thống tính giá flash cho dòng => R3
A8: Hệ thống tự áp khuyến mãi, ưu đãi hạng => R3
R3? Mã giảm giá còn dùng được không? => [Không nhập mã / mã còn lượt] A9 ; [Mã hết lượt] A10
A9: Hệ thống áp mã (nếu có), tính tổng tiền => A11
A10: Hệ thống báo "Mã vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại.", chưa tạo đơn => A5
A11: Hệ thống tạo đơn với ưu đãi đã áp => A12
A12: Hết hạn / hết lượt / hết suất: ưu đãi tự dừng => A13
A13: Chủ tiệm xem hiệu quả ở thống kê (UC-7.5) => KẾT THÚC
```

### SĐUC-QT6 Sơ đồ use case tổng

```use-case
ma: SĐUC-QT6
tieu-de: SĐUC-QT6 Khuyến mãi và nội dung
tep: QT-6-khuyen-mai-va-noi-dung/so-do-use-case/SDUC-QT6-tong-khuyen-mai-va-noi-dung.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kvl = Khách vãng lai
tác nhân phải: kh = Khách hàng
uc: u8 = UC-6.6 Xem trang thông tin
uc: u4 = UC-6.4 Module flash sale
uc: u1 = UC-6.1 Kịch bản khuyến mãi
uc: u2 = UC-6.2 Quản lý mã giảm giá
uc: u6 = UC-6.5 Quản lý banner và giao diện
uc: u3 = UC-6.3 Quản lý hạng thành viên
cta -- u3
kh -- u2
cta -- u2
kh -- u4
cta -- u6
kvl -- u8
cta -- u4
cta -- u8
kvl -- u4
kh -- u1
kh -- u6
cta -- u1
kh kế thừa kvl
```

### UC-6.1 Kịch bản khuyến mãi

```use-case
ma: UC-6.1
tieu-de: UC-6.1 Kịch bản khuyến mãi
tep: QT-6-khuyen-mai-va-noi-dung/so-do-use-case/UC-6.1-kich-ban-khuyen-mai.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
uc chính: m = Quản lý kịch bản khuyến mãi
uc: u1 = Thêm / sửa / tắt chương trình
uc: u2 = Khớp danh mục, khung giờ
uc: u3 = Tự áp khuyến mãi khi tính tiền
cta -- m
kh -- u3
u1 extend m
u3 include u2
```

```dac-ta
ma: UC-6.1
---
Tên: Kịch bản khuyến mãi
Tác nhân: Chủ tiệm (Admin) (tạo chương trình); Khách hàng (được hệ thống tự áp khi đặt trên website; không áp tại quầy, D-28)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập; đã có danh mục
Luồng chính:
1. Tác nhân vào "Khuyến mãi", bấm "Thêm"
2. Tác nhân nhập:
   a. Tên, loại, % giảm
   b. Danh mục được giảm (Y), danh mục phải mua kèm (X)
   c. Khung giờ, ngày bắt đầu / kết thúc
3. Hệ thống kiểm tra, lưu và báo "Đã thêm chương trình khuyến mãi."
4. Khi khách tính tiền, hệ thống lấy chương trình đang chạy, khớp danh mục từng món
5. Trang thanh toán hiển thị dòng giảm "<tên> (-p% <danh mục>)"
Luồng phụ:
- Tại bước 3, thiếu danh mục X: báo cần chọn
- Tại bước 3, chỉ nhập một đầu khung giờ: báo nhập đủ hoặc để trống cả hai
- Tại bước 3, ngày kết thúc không sau ngày bắt đầu: báo lỗi
Quy tắc:
- Thứ tự: khuyến mãi tự động → ưu đãi hạng → mã giảm giá → phí giao
- Mỗi dòng món chỉ hưởng một chương trình, lấy % cao nhất; giảm làm tròn xuống tới đồng; % từ 1–100
- Khung giờ 22:30–02:30 hiểu là qua nửa đêm
- Mua X giảm Y: chỉ cần có 1 món X là mọi món Y được giảm
Kết quả: Chương trình được lưu và tự áp đúng khi khách tính tiền
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ kiểm tra danh mục phải mua kèm, khung giờ nhập đủ hai đầu, ngày kết thúc sau ngày bắt đầu.

### UC-6.2 Quản lý mã giảm giá

```use-case
ma: UC-6.2
tieu-de: UC-6.2 Quản lý mã giảm giá
tep: QT-6-khuyen-mai-va-noi-dung/so-do-use-case/UC-6.2-quan-ly-ma-giam-gia.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
uc chính: m = Quản lý mã giảm giá
uc: u1 = Thêm / sửa / tắt mã
uc: u2 = Kiểm tra điều kiện, giữ lượt
uc: u3 = Nhập mã khi thanh toán
cta -- m
kh -- u3
u1 extend m
u3 include u2
```

```dac-ta
ma: UC-6.2
---
Tên: Quản lý mã giảm giá
Tác nhân: Chủ tiệm (Admin) (tạo mã); Khách hàng (nhập mã khi đặt trên website; không dùng ở quầy, D-28)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân vào "Mã giảm giá", bấm "Thêm"
2. Tác nhân nhập:
   a. Mã, loại, giá trị, đơn tối thiểu, giảm tối đa
   b. Tổng lượt, lượt mỗi khách, chỉ khách mới
   c. Số điểm để đổi, thời gian
3. Hệ thống đổi mã sang chữ hoa, kiểm tra, báo "Đã thêm mã giảm giá."
4. Khách nhập mã khi thanh toán; hệ thống kiểm tra và báo lý do nếu không dùng được
5. Khi đặt hàng, hệ thống giữ một lượt; đơn huỷ thì trả lượt
Luồng phụ:
- Tại bước 3, trùng mã: "Mã "X" đã tồn tại."
- Tại bước 5, hết lượt lúc đặt: "Mã X vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại."
- Mã đã có người dùng thì chỉ tắt, không xoá
Quy tắc:
- Mã 3–30 ký tự A-Z, 0-9; một mã mỗi đơn
- Giảm % có thể chặn bởi giảm tối đa; không vượt tiền hàng
- Đơn tối thiểu so với tiền hàng sau khuyến mãi và ưu đãi hạng
- Tổng lượt 1–1.000.000 hoặc không giới hạn; mỗi khách 1–1.000; hai người không thể cùng lấy lượt cuối
Kết quả: Mã được phát hành; khách dùng đúng điều kiện và số lượt
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ mã đổi sang chữ hoa, kiểm tra trùng mã; mã đã có người dùng thì chỉ tắt, không xoá.

### UC-6.3 Quản lý hạng thành viên

```use-case
ma: UC-6.3
tieu-de: UC-6.3 Quản lý hạng thành viên
tep: QT-6-khuyen-mai-va-noi-dung/so-do-use-case/UC-6.3-quan-ly-hang-thanh-vien.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Quản lý hạng thành viên
uc: u1 = Thêm / sửa / xoá hạng
uc: u2 = Xếp lại hạng cho mọi khách
cta -- m
u1 extend m
u1 include u2
```

```dac-ta
ma: UC-6.3
---
Tên: Quản lý hạng thành viên
Tác nhân: Chủ tiệm (Admin) (hệ thống xếp lại hạng)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập; luôn có hạng nền mức 0đ
Luồng chính:
1. Tác nhân vào "Hạng thành viên", bấm "Thêm"
2. Tác nhân nhập tên hạng, mức chi tiêu tối thiểu, % chiết khấu, chiết khấu tối đa
3. Hệ thống kiểm tra và lưu
4. Hệ thống xếp lại hạng cho mọi khách cùng lúc
5. Hệ thống báo "Đã thêm hạng thành viên."
Luồng phụ:
- Tại bước 3, đổi mức hạng nền khác 0: "Hạng nền phải giữ mức chi tiêu tối thiểu là 0đ."
- Tại bước 3, trùng mức chi tiêu: "Đã có hạng khác dùng mức chi tiêu tối thiểu X."
- Xoá hạng nền: không cho; xoá hạng khác: khách về hạng thấp hơn gần nhất
Quy tắc:
- Hạng của khách = hạng có mức chi tiêu lớn nhất không vượt tổng chi tiêu
- Ưu đãi hạng = (tiền hàng − khuyến mãi tự động) × %, làm tròn xuống, chặn bởi chiết khấu tối đa
- Mức chi tiêu 0–2 tỷ, không trùng (khoá duy nhất trên `membership_tiers.min_spent`); % từ 0–100
- Hạng chỉ xếp cho tài khoản khách hàng; tài khoản nhân viên, chủ tiệm không xếp hạng
- Đơn tại quầy không áp ưu đãi hạng, kể cả khi gắn tài khoản (D-28)
Kết quả: Bảng hạng được cập nhật, mọi khách được xếp đúng hạng
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ sau khi lưu, hệ thống xếp lại hạng cho mọi khách; hạng nền giữ mức 0đ, không xoá được.

### UC-6.4 Module flash sale

```use-case
ma: UC-6.4
tieu-de: UC-6.4 Module flash sale
tep: QT-6-khuyen-mai-va-noi-dung/so-do-use-case/UC-6.4-module-flash-sale.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kvl = Khách vãng lai
tác nhân phải: kh = Khách hàng
uc chính: m = Quản lý đợt flash sale
uc: u1 = Giữ suất
uc: u2 = Trả suất khi đơn huỷ
uc: u3 = Xem giá flash, "còn N suất"
uc: u4 = Đặt mua giá flash
cta -- m
kh -- u4
kvl -- u3
u4 include u1
u2 extend u1
kh kế thừa kvl
```

```dac-ta
ma: UC-6.4
---
Tên: Module flash sale
Tác nhân: Chủ tiệm (Admin) (tạo đợt); Khách vãng lai (xem giá flash); Khách hàng (xem và mua giá flash)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập; món tham gia đang bán
Luồng chính:
1. Chủ tiệm tạo đợt gồm:
   a. Tên, giờ bắt đầu / kết thúc
   b. Món kèm giá flash
   c. Số suất và giới hạn mỗi khách của từng món (giới hạn để trống là không giới hạn)
2. Hệ thống kiểm tra và lưu đợt
3. Trang khách hiển thị giá flash, đồng hồ đếm ngược, "còn N suất"
4. Khách thêm vào giỏ và bấm Đặt hàng
5. Hệ thống kiểm tra giới hạn mỗi khách rồi giữ suất
6. Giữ được suất: hệ thống tính giá flash và tạo đơn
7. Đơn Hoàn tất thì suất flash còn giữ chuyển thành đã dùng, kể cả COD. Đơn huỷ hợp lệ trước khi hoàn tất thì chỉ trả suất còn giữ đúng một lần (D-88)
Luồng phụ:
- Tại bước 2, giá flash không nhỏ hơn giá thường hoặc món nằm trong hai đợt chồng giờ: báo lỗi
- Tại bước 2, giới hạn mỗi khách lớn hơn số suất: "Giới hạn mỗi khách … không được lớn hơn số suất."
- Tại bước 5, hết hẳn suất: "Món "x" vừa hết suất giá flash. Giá hiện tại là Y…", không tự đổi giá thường
- Tại bước 5, còn suất nhưng đặt nhiều hơn số suất còn lại: "Chỉ còn N suất giá flash của món "x". Bạn giảm số lượng rồi đặt lại nhé.", không tạo đơn (D-18)
- Tại bước 5, đặt vượt giới hạn: "Mỗi khách chỉ mua tối đa n suất giá flash của món "x"… Bạn giảm số lượng rồi đặt lại nhé."
- Khách đã mua đủ giới hạn của món từ các đơn trước: dòng đó tính giá thường, không giữ suất, giỏ ghi "Bạn đã mua đủ n suất giá flash của món này nên dòng này tính giá thường."; khách vẫn đặt được
- Đặt ngoài khung giờ: món tính giá thường. Khách đã thấy giá flash ở trang thanh toán mà lúc bấm Đặt hàng đợt vừa kết thúc: "Giá flash của món "x" vừa kết thúc. Giá hiện tại là Y…", không tự đổi giá thường
- Chủ tiệm xoá đợt đã có đơn đặt theo giá flash: "Đợt này đã có đơn đặt theo giá flash nên không xoá được. Muốn dừng đợt, hãy sửa giờ kết thúc."
Quy tắc:
- Giá flash > 0 và nhỏ hơn giá thường; số suất ≥ 1
- Số suất và giới hạn mỗi khách đặt theo từng món của đợt (`flash_sale_items.quantity`, `flash_sale_items.per_customer_limit`); một món chỉ chọn một lần trong đợt, mỗi đợt tối đa 50 món
- Còn N suất = tổng suất − suất đang giữ − suất đã dùng (`flash_sale_items.quantity` − `held_qty` − `used_qty`); giữ, dùng và trả suất cùng giao dịch với chuyển trạng thái tương ứng (D-88)
- Đợt không có nút bật / tắt: trạng thái theo giờ (Chưa bắt đầu, Đang chạy, Đã kết thúc); muốn dừng đợt thì sửa giờ kết thúc. Món đã có khách đặt theo giá flash thì không bỏ khỏi đợt được; số suất không sửa xuống dưới số đã giữ và đã dùng
- Giá flash chỉ áp cho đơn đặt trên website; bán tại quầy và đơn sàn theo giá niêm yết (D-28)
- Không cộng khuyến mãi tự động trên dòng flash
- Đặt vượt số suất còn lại: từ chối cả dòng, báo "Chỉ còn N suất giá flash" (D-18)
- Mã giảm giá và ưu đãi hạng không áp lên dòng flash; món thường trong cùng đơn vẫn được áp (D-18)
- Số suất flash tính riêng, giữ / trả suất như D-14; món có giới hạn số phần thì đặt flash cũng trừ số phần còn lại (D-18)
Kết quả: Khách mua đúng số suất giới hạn với giá flash, không bán vượt
```

```hoat-dong
ma: HĐ-6.4
tieu-de: HĐ-6.4 Module flash sale
tep: QT-6-khuyen-mai-va-noi-dung/so-do-hoat-dong/HD-6.4-module-flash-sale.drawio
---
BẮT ĐẦU => A1
A1: Chủ tiệm tạo đợt: giờ, món, giá flash, số suất và giới hạn từng món => R1
R1? Dữ liệu đợt có hợp lệ không? => [Dữ liệu đợt sai] A2 ; [Dữ liệu đợt hợp lệ] A3
A2: Hệ thống báo lỗi (giá, số suất, chồng giờ) => A1
A3: Hệ thống lưu đợt => A4
A4: Trang khách hiện giá flash, đếm ngược, "còn N suất" => A5
A5: Khách thêm vào giỏ, bấm Đặt hàng => R2
R2? Đang trong khung giờ flash không? => [Ngoài khung giờ] A6 ; [Trong khung giờ] R3
A6: Hệ thống tính giá thường => KẾT THÚC
R3? Khách còn trong giới hạn mỗi người không? => [Đã mua đủ giới hạn từ trước] A12 ; [Đặt vượt giới hạn] A7 ; [Trong giới hạn] R4
A12: Dòng tính giá thường, giỏ ghi "Bạn đã mua đủ n suất giá flash", vẫn đặt được => KẾT THÚC
A7: Báo "Mỗi khách chỉ mua tối đa n suất", không tạo đơn => KẾT THÚC
R4? Còn đủ suất flash không? => [Hết hẳn suất] A8 ; [Còn suất nhưng đặt nhiều hơn] A13 ; [Còn đủ suất] A9
A8: Báo "Món vừa hết suất giá flash", không tự đổi giá => KẾT THÚC
A13: Báo "Chỉ còn N suất giá flash", từ chối cả dòng => KẾT THÚC
A9: Hệ thống giữ suất, tính giá flash, tạo đơn => R5
R5? Đơn kết thúc thế nào? => [Huỷ hợp lệ trước hoàn tất] A10 ; [Đơn Hoàn tất] A11
A10: Hệ thống trả suất flash còn giữ đúng một lần => KẾT THÚC
A11: Hệ thống ghi suất flash đã dùng, kể cả COD => KẾT THÚC
```

```tuan-tu
ma: TT-6.4
tieu-de: TT-6.4 Module flash sale: giữ suất khi đặt hàng
tep: QT-6-khuyen-mai-va-noi-dung/so-do-tuan-tu/TT-6.4-module-flash-sale.drawio
---
kh = actor: Khách hàng
frmThanhToan = boundary: frmThanhToan
CheckoutController = control: CheckoutController
CheckoutService = control: CheckoutService
FlashSaleService = control: FlashSaleService
tblFlashSaleItems = entity: tblFlashSaleItems
tblOrders = entity: tblOrders
tblOrderItems = entity: tblOrderItems
1. kh -> frmThanhToan: Bấm Đặt hàng (giỏ có món flash)
2. frmThanhToan -> CheckoutController: Gửi đơn đặt hàng
3. CheckoutController -> CheckoutService: Tạo đơn từ giỏ
4. CheckoutService -> FlashSaleService: Giữ suất món flash (cùng giao dịch tạo đơn)
5. FlashSaleService -> tblFlashSaleItems: Khoá dòng món flash, đọc số suất, đã giữ
6. FlashSaleService -> tblOrderItems: Đếm suất khách đã mua trong đợt
7. FlashSaleService -> FlashSaleService: Kiểm tra trong khung giờ, giới hạn mỗi khách, số suất còn lại
8. FlashSaleService -> tblFlashSaleItems: Tăng số suất đã giữ
9. FlashSaleService --> CheckoutService: Giá flash của các dòng
10. CheckoutService -> tblOrders: Tạo đơn hàng
11. CheckoutService -> tblOrderItems: Ghi các dòng với giá flash
12. CheckoutService --> CheckoutController: Mã đơn
13. CheckoutController --> frmThanhToan: Chuyển tới trang đơn vừa đặt
14. FlashSaleService --> CheckoutService: Từ chối dòng flash, không tạo đơn
15. CheckoutService --> CheckoutController: Lỗi: vừa hết suất / chỉ còn N suất / quá giới hạn mỗi khách
16. CheckoutController --> frmThanhToan: Hiển thị lỗi, giữ nguyên giỏ
17. CheckoutService -> FlashSaleService: Trả suất flash còn giữ đúng một lần khi huỷ hợp lệ
18. FlashSaleService -> tblFlashSaleItems: Bỏ giữ, tăng suất khả dụng
19. CheckoutService -> FlashSaleService: Chuyển suất còn giữ thành đã dùng khi đơn Hoàn tất
20. FlashSaleService -> tblFlashSaleItems: Giảm đang giữ, tăng đã dùng; không tăng suất khả dụng
khung alt 8-16: Giữ được suất | else 14: Hết suất / không đủ suất / vượt giới hạn mỗi khách
khung alt 17-20: Huỷ hợp lệ trước khi hoàn tất | else 19: Đơn Hoàn tất, kể cả COD
ghi chú: Ngoài khung giờ: món tính giá thường, không giữ suất. Khách đã mua đủ giới hạn của món từ trước: dòng đó tính giá thường kèm lời giải thích trong giỏ, không giữ suất, đơn vẫn tạo được. Hết hẳn suất báo "Món … vừa hết suất giá flash…"; còn suất nhưng đặt nhiều hơn báo "Chỉ còn N suất giá flash…". Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung (xem TT-MAU), không vẽ lại ở đây.
```

### UC-6.5 Quản lý banner và giao diện

```use-case
ma: UC-6.5
tieu-de: UC-6.5 Quản lý banner và giao diện
tep: QT-6-khuyen-mai-va-noi-dung/so-do-use-case/UC-6.5-quan-ly-banner-va-giao-dien.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: kh = Khách hàng
uc chính: m = Quản lý banner và giao diện
uc: u1 = Thêm / sửa banner, popup
uc: u2 = Sửa chữ, ảnh giao diện
uc: u3 = Khôi phục mặc định
uc: u4 = Xem banner, popup
cta -- m
kh -- u4
u1 extend m
u2 extend m
u3 extend u2
```

```dac-ta
ma: UC-6.5
---
Tên: Quản lý banner và giao diện
Tác nhân: Chủ tiệm (Admin) (chính); Khách hàng (xem banner, popup)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân vào "Banner", bấm "Thêm"
2. Tác nhân chọn loại (ảnh trình chiếu trang chủ hoặc popup), tiêu đề, liên kết, thứ tự, ảnh, bấm Lưu
3. Hệ thống kiểm tra và báo "Đã thêm banner."
4. Ở "Giao diện", tác nhân chọn nhóm (Thương hiệu, Trang chủ, Chân trang…), sửa chữ và bấm Lưu
5. Hệ thống chỉ lưu ô đã đổi, website cập nhật ngay
6. Tác nhân có thể thay ảnh hoặc "Khôi phục mặc định" từng mục
Luồng phụ:
- Tại bước 3, chưa chọn ảnh: "Vui lòng chọn ảnh cho banner."
- Tại bước 3, liên kết sai: báo dạng đúng
- Tại bước 6, favicon không vuông: "Ảnh phải là ảnh vuông…"
Quy tắc:
- Ảnh banner bắt buộc khi thêm; liên kết bắt đầu bằng "/" hoặc https://, tối đa 255 ký tự
- Popup hiện tối đa 1 lần/ngày trên một trình duyệt (tham số `popup_max_per_day`, mặc định 1), không hiện ở trang mua hàng, tài khoản
- Logo PNG/WebP rộng 100–3000 px; favicon vuông 32–512 px; không nhận SVG
Kết quả: Trang khách hiện banner, popup, chữ và ảnh mới
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ mục Giao diện chỉ lưu ô đã đổi, có "Khôi phục mặc định" từng mục; favicon phải là ảnh vuông.

### UC-6.6 Xem trang thông tin

```use-case
ma: UC-6.6
tieu-de: UC-6.6 Xem trang thông tin
tep: QT-6-khuyen-mai-va-noi-dung/so-do-use-case/UC-6.6-xem-trang-thong-tin.drawio
---
tác nhân trái: kvl = Khách vãng lai
tác nhân trái: kh = Khách hàng
tác nhân phải: cta = Chủ tiệm (Admin)
uc chính: m = Xem trang thông tin
uc: u1 = Xem chương trình, mã đang chạy
uc: u2 = Sửa nội dung trang
kvl -- m
cta -- u2
u1 extend m
kh kế thừa kvl
```

```dac-ta
ma: UC-6.6
---
Tên: Xem trang thông tin
Tác nhân: Khách vãng lai, Khách hàng (quản lý nội dung: Chủ tiệm (Admin))
Điều kiện đầu vào: Không
Luồng chính:
1. Tác nhân bấm link ở menu hoặc chân trang (Giới thiệu, Chính sách, Hướng dẫn mua hàng, Khuyến mãi)
2. Hệ thống hiển thị trang tương ứng
3. Với trang Khuyến mãi, hệ thống tự liệt kê các chương trình và mã đang chạy
4. Chủ tiệm sửa tiêu đề, mô tả và nội dung các trang Chính sách, Hướng dẫn ở mục "Trang thông tin" (/admin/trang-thong-tin), bấm Lưu; hệ thống báo "Đã lưu trang thông tin. Website đã cập nhật."
Luồng phụ:
- Tại bước 2, trang không tồn tại: trang 404 có link về trang chủ
- Tại bước 4, bấm "Khôi phục mặc định": trang dùng lại tiêu đề, mô tả và nội dung gốc, báo "Đã khôi phục nội dung mặc định."
- Tại bước 4, để trống nội dung: "Vui lòng nhập nội dung trang."
Quy tắc:
- Chỉ hiện chương trình còn hiệu lực
- Mỗi trang có tiêu đề và mô tả riêng để tìm kiếm Google
- Phần chủ tiệm đã sửa lưu ở bảng `content_pages` (mỗi trang một dòng theo `page_key`); phần chưa sửa dùng nội dung mặc định, tự lấy số liệu hiện tại của tiệm (khu vực và phí giao, giờ mở cửa, phương thức thanh toán đang bật)
- Nội dung đã sửa được lọc HTML cả lúc lưu lẫn lúc hiển thị; tiêu đề 3–100 ký tự, mô tả tối đa 300 ký tự
- Trang Giới thiệu và Khuyến mãi sửa ở mục "Giao diện" (UC-6.5), không nằm ở mục "Trang thông tin"
Kết quả: Khách đọc được thông tin tiệm trước khi mua
```

## QT-7 Quản trị hệ thống

**Mục đích:** Chủ tiệm điều hành: con người, cấu hình, số liệu và an toàn dữ liệu.  
**Tác nhân:** Chủ tiệm (Admin), Nhân viên, Nhân viên kho (trang tổng quan) · Người vận hành máy chủ (sao lưu, khôi phục) · Ứng dụng ngoài (Web API)

**Các bước của quy trình** (sơ đồ HĐQT-7 bên dưới):

1. Người vận hành máy chủ tạo tài khoản chủ tiệm đầu tiên bằng lệnh (UC-7.1). Chủ tiệm cấu hình tiệm: phí giao theo khu vực, mã QR, thông tin liên hệ, hoá đơn (UC-7.4).
2. Chủ tiệm tạo tài khoản nhân viên (UC-7.1), gán vai trò Nhân viên kho / Người giao hàng khi cần (UC-7.2).
3. Mỗi ngày nhân viên, nhân viên kho và chủ tiệm bắt đầu từ trang tổng quan quản trị, mỗi vai trò thấy ô việc của mình (UC-7.11, D-69).
4. Chủ tiệm quản lý khách hàng, khoá tài khoản vi phạm (UC-7.3).
5. Chủ tiệm xem thống kê doanh thu (UC-7.5) và nhật ký thao tác của nhân viên (UC-7.6); xuất dữ liệu ra CSV khi cần (UC-7.10).
6. Chủ tiệm cấp khoá API (UC-7.8) cho ứng dụng ngoài; ứng dụng ngoài gửi yêu cầu kèm khoá, hệ thống phản hồi dữ liệu (UC-7.9).
7. Người vận hành máy chủ (chủ tiệm hoặc người quản lý hosting) sao lưu dữ liệu bằng lệnh, hoặc hệ thống tự chạy theo lịch đã đặt (D-36); khi có sự cố thì người vận hành khôi phục (UC-7.7).

**Điểm rẽ nhánh cần thể hiện:** Thao tác (khoá, hạ quyền, xoá) nhắm vào chính tài khoản của mình → chặn, báo lỗi. · Khôi phục ghi đè dữ liệu hiện tại.

### HĐQT-7 Sơ đồ hoạt động cấp quy trình

```hoat-dong
ma: HĐQT-7
tieu-de: HĐQT-7 Quản trị hệ thống
tep: QT-7-quan-tri-he-thong/HDQT-7-quan-tri-he-thong.drawio
---
BẮT ĐẦU => A1
A1: Người vận hành máy chủ tạo tài khoản chủ tiệm đầu tiên bằng lệnh (UC-7.1) => A2
A2: Chủ tiệm cấu hình tiệm: khu vực, phí, QR, hoá đơn (UC-7.4) => A3
A3: Chủ tiệm tạo nhân viên, gán vai trò, khoá / hạ quyền / xoá tài khoản (UC-7.1, 7.2) => R1
R1? Thao tác có nhắm vào chính tài khoản của mình không? => [Là chính mình] A4 ; [Tài khoản khác] A5
A4: Hệ thống chặn, báo "Không thể khoá, hạ quyền hoặc xoá chính mình" => A3
A5: Mỗi ngày nhân viên, nhân viên kho, chủ tiệm mở trang tổng quan, thấy ô theo vai trò (UC-7.11) => A6
A6: Chủ tiệm quản lý khách, khoá tài khoản vi phạm (UC-7.3) => A7
A7: Chủ tiệm xem thống kê, nhật ký (UC-7.5, 7.6) => A8
A8: Chủ tiệm xuất CSV khi cần (UC-7.10) => A9
A9: Chủ tiệm cấp khoá API cho ứng dụng ngoài (UC-7.8) => A10
A10: Ứng dụng ngoài gửi yêu cầu, hệ thống phản hồi dữ liệu (UC-7.9) => A11
A11: Người vận hành sao lưu CSDL bằng lệnh, hoặc tự chạy theo lịch (UC-7.7) => R2
R2? Có sự cố dữ liệu không? => [Không có sự cố] KẾT THÚC ; [Có sự cố] A12
A12: Người vận hành chạy thử khôi phục, xem bảng bị thay => R3
R3? Người vận hành có xác nhận ghi đè không? => [Xác nhận ghi đè] A13 ; [Không xác nhận] A14
A13: Hệ thống bật bảo trì, tự sao lưu hiện trạng rồi nạp bản cũ => KẾT THÚC
A14: Hệ thống huỷ, giữ dữ liệu hiện tại => KẾT THÚC
```

### SĐUC-QT7 Sơ đồ use case tổng

```use-case
ma: SĐUC-QT7
tieu-de: SĐUC-QT7 Quản trị hệ thống
tep: QT-7-quan-tri-he-thong/so-do-use-case/SDUC-QT7-tong-quan-tri-he-thong.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: nvk = Nhân viên kho
tác nhân phải: udn = Ứng dụng ngoài
tác nhân phải: nvhm = Người vận hành máy chủ
uc: u3 = UC-7.3 Quản lý khách hàng
uc: u1 = UC-7.11 Xem trang tổng quan quản trị
uc: u4 = UC-7.4 Cấu hình tiệm
uc: u5 = UC-7.5 Thống kê doanh thu
uc: u6 = UC-7.10 Xuất dữ liệu ra file CSV
uc: u7 = UC-7.6 Xem nhật ký thao tác
uc: u8 = UC-7.8 Cấp và thu hồi khoá API
uc: u9 = UC-7.2 Gán vai trò
uc: u2 = UC-7.1 Quản lý nhân viên
uc: u10 = UC-7.9 Phản hồi dữ liệu qua API
uc: u11 = UC-7.7 Sao lưu, khôi phục CSDL
uc: u12 = Sao lưu theo lịch
nv -- u1
nvk -- u1
nv -- u3
cta -- u2
nvhm -- u2
cta -- u9
cta -- u4
cta -- u5
cta -- u7
cta -- u6
cta -- u8
udn -- u8
udn -- u10
nvhm -- u11
u9 include u2
u6 extend u5
u12 extend u11
cta kế thừa nv
```

### UC-7.1 Quản lý nhân viên

```use-case
ma: UC-7.1
tieu-de: UC-7.1 Quản lý nhân viên
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.1-quan-ly-nhan-vien.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân phải: nvhm = Người vận hành máy chủ
uc chính: m = Quản lý nhân viên
uc: u1 = Thêm / sửa nhân viên
uc: u2 = Khoá / mở khoá
uc: u3 = Đặt lại mật khẩu
uc: u4 = Xoá nhân viên
uc: u5 = Tạo chủ tiệm đầu tiên bằng lệnh
cta -- m
nvhm -- u5
u1 extend m
u2 extend m
u3 extend m
u4 extend m
```

```dac-ta
ma: UC-7.1
---
Tên: Quản lý nhân viên
Tác nhân: Chủ tiệm (Admin); Người vận hành máy chủ (tạo chủ tiệm đầu tiên)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân mở menu "Nhân viên" (/admin/nhan-vien)
2. Hệ thống hiển thị danh sách, dòng của mình có nhãn "Bạn"
3. Tác nhân bấm Thêm và nhập:
   a. Họ tên, email, số điện thoại
   b. Vai trò (Nhân viên / Nhân viên kho / Người giao hàng / Chủ tiệm, D-12)
   c. Chức vụ, lương giờ, ngày vào làm, mật khẩu ban đầu
4. Hệ thống kiểm tra, tạo tài khoản, ghi nhật ký
5. Tác nhân có thể Sửa, Khoá/Mở khoá, Đặt lại mật khẩu, Xoá
6. Tác nhân tự báo email và mật khẩu cho nhân viên
Luồng phụ:
- Tại bước 4, email trùng: "Email này đã có tài khoản. Hãy dùng email khác."
- Tại bước 5, xoá người đã có đơn hoặc thao tác: báo không xoá được, hãy khoá thay vì xoá
- Tại bước 5, tự khoá, tự hạ quyền, tự xoá mình: bị chặn
- Chủ tiệm quên mật khẩu: người vận hành chạy lại lệnh tạo chủ tiệm để lấy mật khẩu mới
Quy tắc:
- Lương giờ 0–10.000.000đ, chức vụ tối đa 100 ký tự
- Luôn còn ít nhất 1 chủ tiệm hoạt động
- Khoá hoặc đổi vai trò có hiệu lực ngay lần bấm kế tiếp của người đó
- 4 vai trò nội bộ theo D-12
Kết quả: Tài khoản nhân viên được tạo / cập nhật đúng vai trò, có nhật ký
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ kiểm tra email trùng; không tự khoá, tự hạ quyền, tự xoá mình; người đã có đơn hoặc thao tác thì khoá thay vì xoá.

### UC-7.2 Gán vai trò

```use-case
ma: UC-7.2
tieu-de: UC-7.2 Gán vai trò
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.2-gan-vai-tro.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Gán vai trò
uc: u1 = Sửa nhân viên (UC-7.1)
uc: u2 = Ghi nhật ký
cta -- m
m include u1
m include u2
```

```dac-ta
ma: UC-7.2
---
Tên: Gán vai trò (trước đây "Thêm role", đổi tên theo D-55)
Tác nhân: Chủ tiệm (Admin) (tác nhân duy nhất; Người giao hàng, Nhân viên kho là vai trò được gán, không phải tác nhân của use case này)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập; đã chốt 4 vai trò nội bộ (D-12)
Luồng chính:
1. Tác nhân mở form thêm hoặc sửa nhân viên (UC-7.1)
2. Hệ thống hiển thị ô "Vai trò" gồm 4 lựa chọn: Nhân viên, Nhân viên kho, Người giao hàng, Chủ tiệm
3. Tác nhân chọn vai trò rồi lưu
4. Hệ thống lưu vai trò, ghi nhật ký
5. Từ lần bấm kế tiếp, tài khoản đó chỉ thấy màn hình của vai trò mới: người giao hàng vào thẳng màn hình giao hàng (/giao-hang), chỉ thấy đơn được phân công; nhân viên kho chỉ thấy các trang kho (QT-5)
Luồng phụ:
- Tài khoản người giao mở trang /admin: "Bạn không có quyền xem trang này"
- Tại bước 3, chủ tiệm tự hạ quyền mình: bị chặn (luật của UC-7.1)
Quy tắc:
- Hệ thống có 4 vai trò nội bộ: chủ tiệm (admin), nhân viên, nhân viên kho, người giao hàng (D-12); không tạo vai trò mới trên giao diện
- Người giao hàng không vào được trang quản trị
- Chỉ chủ tiệm gán vai trò (D-38)
Kết quả: Tài khoản có đúng vai trò đã gán và chỉ thấy màn hình của vai trò đó
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ chỉ là ô chọn vai trò trong form của UC-7.1; chủ tiệm không tự hạ quyền mình.

### UC-7.3 Quản lý khách hàng

```use-case
ma: UC-7.3
tieu-de: UC-7.3 Quản lý khách hàng
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.3-quan-ly-khach-hang.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân trái: nv = Nhân viên
uc chính: m = Quản lý khách hàng
uc: u1 = Tìm, lọc khách
uc: u2 = Xem chi tiết khách
uc: u3 = Khoá / mở khoá tài khoản
cta -- m
nv -- u1
nv -- u2
m include u1
u2 extend m
u3 extend u2
```

```dac-ta
ma: UC-7.3
---
Tên: Quản lý khách hàng
Tác nhân: Chủ tiệm (Admin) (đủ quyền); Nhân viên (chỉ xem, tìm khách, ví dụ để gắn khách khi bán tại quầy)
Điều kiện đầu vào: Tác nhân đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân mở menu "Khách hàng" (/admin/khach-hang)
2. Hệ thống hiển thị danh sách khách, mới đăng ký trước
3. Tác nhân tìm theo tên, email, số điện thoại, hoặc lọc Hoạt động / Bị khoá
4. Tác nhân mở chi tiết: hạng, điểm, tổng chi tiêu, số đơn, liên kết Google, các địa chỉ
5. Chủ tiệm bấm Khoá, xác nhận "Khách sẽ không đăng nhập được cho tới khi bạn mở khoá."
6. Hệ thống khoá, ghi nhật ký, báo "Đã khoá tài khoản X."
Luồng phụ:
- Tại bước 5, nhân viên không thấy nút Khoá / Mở khoá; luồng của nhân viên dừng ở bước 4 (D-38)
- Tại bước 5, bấm Mở khoá: báo "Đã mở khoá tài khoản X."
- Tại bước 4, khách không tồn tại: trang "Không tìm thấy"
- Tại bước 4, nhân viên mở chi tiết: email hiện che bớt, không có tổng chi tiêu và liên kết Google (D-69)
Quy tắc:
- 20 khách mỗi trang, từ khoá tối đa 100 ký tự
- Khoá không xoá đơn, điểm, địa chỉ; không sửa, không xoá tài khoản khách
- Khách bị khoá không đăng nhập được, không nhận mã quên mật khẩu, phiên đang mở bị đăng xuất
- Chỉ chủ tiệm khoá / mở khoá (D-38)
- Nhân viên chỉ thấy thông tin cần để phục vụ khách: tên, số điện thoại, địa chỉ, hạng, điểm, số đơn; email che bớt như UC-3.1; không thấy tổng chi tiêu, liên kết Google (D-69)
Kết quả: Tác nhân tìm, xem được khách; chủ tiệm khoá / mở khoá tài khoản, có nhật ký
```

### UC-7.4 Cấu hình tiệm

```use-case
ma: UC-7.4
tieu-de: UC-7.4 Cấu hình tiệm
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.4-cau-hinh-tiem.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Cấu hình tiệm
uc: u1 = Thông tin tiệm, liên hệ, hoá đơn
uc: u2 = VietQR, mã QR gọi món, thưởng đánh giá
uc: u3 = Khu vực giao, phí ship
uc: u4 = Kênh bán, phí sàn
cta -- m
u1 extend m
u2 extend m
u3 extend m
u4 extend m
```

```dac-ta
ma: UC-7.4
---
Tên: Cấu hình tiệm
Tác nhân: Chủ tiệm (Admin)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân mở menu "Cấu hình" (/admin/cau-hinh)
2. Hệ thống hiển thị các mục:
   a. Thông tin tiệm, giờ nhận đơn, liên hệ, hoá đơn in
   b. Chuyển khoản VietQR, mã QR gọi món tại quán
   c. Thưởng đánh giá, quà đánh giá lại, danh sách từ cấm lọc đánh giá và bình luận, giới hạn bình luận
   d. Khu vực giao, phí giao, kênh bán
   e. Chính sách: điểm hoàn sự cố, mức trần tặng mã của nhân viên, các con số của người giao hàng
3. Tác nhân sửa một mục rồi lưu
4. Hệ thống kiểm tra, chỉ lưu những ô thật sự đổi
5. Hệ thống ghi nhật ký các mục đã đổi và báo "Đã lưu cấu hình."
Luồng phụ:
- Tại bước 3, xoá khu vực đang có đơn hoặc địa chỉ dùng: tự chuyển sang ngừng giao và báo lý do
- Tại bước 4, trùng tên khu vực: "Đã có khu vực tên X."
- Tại bước 4, nhập ngân hàng thiếu ô: báo nhập đủ 4 ô hoặc bỏ trống cả 4
- Tại bước 3, đổi cách tính điểm thưởng hoặc danh sách từ cấm: chỉ áp dụng cho đánh giá, bình luận gửi sau thời điểm đổi
Quy tắc:
- Tên tiệm 2–100 ký tự; giờ đóng nhỏ hơn giờ mở là mở qua đêm
- Ngân hàng đủ 4 ô hoặc trống cả 4 (tắt VietQR); mã BIN 6 số; số tài khoản 6–19 số
- Chờ chuyển khoản 5–60 phút. Cách tính điểm (dùng cho thưởng đánh giá và đơn tại quầy gắn tài khoản, D-28): chọn "theo giá trị đơn" (tiền mỗi điểm bằng 0 = tắt hoặc từ 1.000đ) hoặc "cố định" (0–1.000 điểm mỗi đánh giá); chọn mã tặng kèm (tuỳ chọn)
- Phí ship khu vực 0–1.000.000đ; phí sàn 0–100%
- Mã QR gọi món in ở quầy / bàn, mở thực đơn với hình thức nhận "Tại quán" (UC-2.3)
- Danh sách từ cấm: chủ tiệm thêm / xoá từ; so khớp theo nguyên từ, không phân biệt chữ hoa, chữ thường; danh sách không công khai cho khách (D-23, D-30)
- Quà đánh giá lại (D-29): chọn "mã nhân viên tặng / nâng cấp khi xử lý" (mặc định) hoặc "thưởng riêng" (0–1.000 điểm, mã kèm tuỳ chọn; mặc định 10 điểm, không kèm mã)
- Mọi con số chính sách là tham số cấu hình; giá trị mặc định đề xuất, nhóm chỉnh sau (D-27): giờ nhận đơn 10:30–04:00; phí giao 15.000đ mỗi khu vực; thưởng đánh giá theo giá trị đơn 10.000đ = 1 điểm, cố định 10 điểm, không tặng mã kèm; hạn sửa, xoá, đánh giá lại đánh giá 1–2 sao 7 ngày (D-31); điểm hoàn sự cố 1 điểm = 1.000đ; nhân viên tặng mã tối đa 50.000đ mỗi lần, 5 lần mỗi tháng; người giao tối đa 3 đơn cùng lúc, nhắc nộp COD từ 2.000.000đ, giao lại tối đa 2 lần, bom hàng 2 lần thì bắt trả trước; bình luận 2–1.000 ký tự, cách nhau 30 giây, tối đa 5 mỗi bài và 20 mỗi ngày, không trùng trong 10 phút, sửa tối đa 3 lần trong 24 giờ (D-62)
Kết quả: Cấu hình mới áp dụng cho giao dịch mới; đơn cũ giữ nguyên
```

Sơ đồ hoạt động và tuần tự: theo mẫu dùng chung HĐ-MAU, TT-MAU (thêm / sửa / xoá) ở phần Dùng chung; khác mẫu ở chỗ chỉ lưu ô thật sự đổi; xoá khu vực đang dùng thì chuyển sang ngừng giao; đổi cách tính điểm hoặc từ cấm chỉ áp dụng cho đánh giá gửi sau.

### UC-7.5 Thống kê doanh thu

```use-case
ma: UC-7.5
tieu-de: UC-7.5 Thống kê doanh thu
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.5-thong-ke-doanh-thu.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Thống kê doanh thu
uc: u1 = Chọn khoảng ngày
uc: u2 = Xuất dữ liệu ra file CSV (UC-7.10)
cta -- m
u1 extend m
u2 extend m
```

```dac-ta
ma: UC-7.5
---
Tên: Thống kê doanh thu
Tác nhân: Chủ tiệm (Admin)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân mở menu "Thống kê" (/admin/thong-ke)
2. Hệ thống mặc định lấy 30 ngày gần nhất
3. Hệ thống tính và hiển thị:
   a. Doanh thu theo ngày, theo kênh (web, tại quầy, sàn)
   b. Theo phương thức thanh toán; top món bán chạy
   c. Tỉ lệ huỷ, giá vốn, lãi gộp ước tính; doanh thu trước hoàn, đã hoàn và sau hoàn (D-89)
4. Tác nhân chọn "từ ngày", "đến ngày" để xem lại
5. Tác nhân bấm "Xuất CSV" nếu cần (UC-7.10)
Luồng phụ:
- Tại bước 4, "từ" lớn hơn "đến": tự đổi chỗ; ngày sai dạng: dùng mặc định
- Tại bước 3, không có dữ liệu: hiển thị trạng thái trống
- Tại bước 3, lỗi tải số liệu: báo "Không tải được số liệu. Hãy thử lại.", không hiện 0 để tránh hiểu nhầm (D-69)
- Tại bước 3, có món chưa khai báo định mức nên chưa tính được giá vốn: ô giá vốn, lãi gộp ghi "chưa đủ dữ liệu" kèm số món thiếu (D-69)
- Nhân viên mở trang: "Bạn không có quyền xem trang này"
Quy tắc:
- Chỉ tính đơn đã hoàn tất, theo ngày đặt; khoảng ngày tối đa 366 ngày (dùng chung với UC-7.10)
- Top 10 món theo số lượng và theo doanh thu
- Công thức (D-69, D-89): doanh thu trước hoàn = tổng tiền khách đã trả của nhóm đơn hoàn tất (sau giảm giá); hiện riêng khoản đã hoàn của chính nhóm đó và doanh thu sau hoàn = trước hoàn − đã hoàn. Không trừ khoản đang chờ hoặc khoản hoàn của đơn huỷ. Lãi gộp ước tính = doanh thu sau hoàn − giá vốn (số lượng bán × giá vốn món lúc bán). "Phí sàn và khấu trừ" và tiền thực nhận hiện riêng; tỉ lệ huỷ = số đơn huỷ / tổng số đơn đặt trong khoảng × 100%.
- Mỗi sàn mỗi ngày chỉ lấy một nguồn số liệu, ưu tiên tổng kết ngày
- Kênh sàn: tiền thực nhận = doanh thu − phí sàn − khấu trừ khác (`channel_daily_summaries.channel_fee`, `other_deduction`), khớp tiền nhận ở UC-3.2 (D-92)
- Giá vốn món lúc bán ghi ở `order_items.unit_cost` khi tạo đơn (định mức × giá vốn bình quân nguyên liệu lúc đó), không sửa lại về sau; dòng đơn cũ chưa có thì tạm tính theo định mức và giá vốn bình quân hiện tại (D-92)
Kết quả: Chủ tiệm thấy số liệu kinh doanh theo khoảng ngày đã chọn
```

### UC-7.6 Xem nhật ký thao tác

```use-case
ma: UC-7.6
tieu-de: UC-7.6 Xem nhật ký thao tác
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.6-xem-nhat-ky-thao-tac.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân trái: nv = Nhân viên
uc chính: m = Xem nhật ký thao tác
uc: u1 = Lọc theo người làm, ngày
uc: u2 = Ghi nhật ký
uc: u3 = Thao tác quản trị (thêm, sửa, khoá, xoá…)
cta -- m
nv -- u3
u1 extend m
u3 include u2
cta kế thừa nv
```

```dac-ta
ma: UC-7.6
---
Tên: Xem nhật ký thao tác
Tác nhân: Chủ tiệm (Admin) (xem nhật ký); Nhân viên (làm thao tác quản trị, được hệ thống tự ghi nhật ký, không xem được nhật ký)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Mọi use case thao tác trong quản trị (thêm, sửa, khoá, xoá…) đều «include» bước "Ghi nhật ký": hệ thống tự ghi một dòng nhật ký sau khi thao tác thành công
2. Tác nhân mở menu "Nhật ký" (/admin/nhat-ky)
3. Hệ thống hiển thị dòng mới nhất trước: thời điểm, người làm, tên thao tác tiếng Việt, đối tượng, chi tiết, IP
4. Tác nhân lọc theo người làm, từ ngày, đến ngày và chuyển trang
Luồng phụ:
- Thao tác chạy bằng lệnh trên máy chủ: IP ghi "cli", tên người làm để trống
- Tại bước 4, bộ lọc sai: bỏ qua bộ lọc đó
- Nhân viên mở trang: "Bạn không có quyền xem trang này"
Quy tắc:
- 30 dòng mỗi trang; chi tiết tối đa 500 ký tự
- Không ai sửa hay xoá được nhật ký
- Thao tác phía khách (đăng nhập, sổ địa chỉ) không ghi
- Ghi nhật ký lỗi thì không làm hỏng thao tác chính
- Không ghi mật khẩu, mã xác thực, khoá API gốc vào nhật ký, kể cả ô chi tiết (D-69)
Kết quả: Chủ tiệm biết ai đã làm gì, với đối tượng nào, lúc nào
```

### UC-7.7 Sao lưu, khôi phục CSDL

```use-case
ma: UC-7.7
tieu-de: UC-7.7 Sao lưu, khôi phục CSDL
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.7-sao-luu-khoi-phuc-csdl.drawio
---
tác nhân trái: nvhm = Người vận hành máy chủ
uc chính: m = Sao lưu, khôi phục CSDL
uc: u1 = Khôi phục từ bản sao
uc: u2 = Chạy thử khôi phục
uc: u3 = Tự sao lưu hiện trạng trước khi nạp
uc: u4 = Sao lưu theo lịch
nvhm -- m
u1 extend m
u1 include u2
u1 include u3
u4 extend m
```

```dac-ta
ma: UC-7.7
---
Tên: Sao lưu, khôi phục CSDL
Tác nhân: Người vận hành máy chủ (chủ tiệm hoặc người quản lý hosting)
Điều kiện đầu vào: Có quyền chạy lệnh trên máy chủ
Luồng chính:
1. Tác nhân chạy lệnh sao lưu bằng tay
2. Hệ thống ghi toàn bộ CSDL ra file nén có ngày giờ trong tên, ghi nhật ký
3. Khi cần khôi phục, tác nhân chạy lệnh khôi phục để xem danh sách bản sao
4. Tác nhân chạy thử với tên file; hệ thống liệt kê bảng nào sẽ bị thay
5. Tác nhân chạy lại kèm xác nhận áp dụng
6. Hệ thống bật chế độ bảo trì (trang khách và quản trị tạm ngưng nhận thao tác ghi), tự sao lưu hiện trạng trước rồi mới nạp bản cũ, tắt bảo trì, báo kết quả (D-69)
Luồng phụ:
- Sao lưu theo lịch (use case mở rộng, không có tác nhân riêng): đến giờ đã cấu hình, hệ thống tự chạy bước 2 (D-36)
- Tại bước 1, 3 hoặc đến giờ theo lịch, đang có lệnh sao lưu / khôi phục khác chạy: báo "Đang có tác vụ khác chạy. Hãy đợi xong.", không chạy chồng (D-69)
- Tại bước 3, chưa có bản nào: hướng dẫn chạy lệnh sao lưu
- Tại bước 4, file không đúng hoặc bị cắt cụt: báo lỗi, không khôi phục
- Tại bước 6, lỗi giữa chừng: giữ chế độ bảo trì, báo thất bại kèm cách quay lại bản an toàn (D-69)
Quy tắc:
- Giữ 10 bản mới nhất
- Lịch sao lưu do người vận hành đặt trên máy chủ (tác vụ hẹn giờ, Q-07); mặc định đề xuất mỗi ngày một lần lúc 03:00, ngoài giờ nhận đơn (D-27). Không đặt lịch trên trang Cấu hình (UC-7.4) vì sao lưu thuộc máy chủ
- File nằm ngoài thư mục web, không đưa lên Git, nhập được bằng phpMyAdmin
- Khôi phục mặc định chỉ chạy thử
- Mỗi lúc chỉ một tác vụ sao lưu / khôi phục; khôi phục chạy trong chế độ bảo trì để đơn mới không ghi vào giữa chừng (D-69)
- Trang "Sao lưu" trên web cho chủ tiệm tự tạo và tải bản sao, sao lưu cả ảnh tải lên: **làm sau**, ngoài phạm vi đồ án; ghi vào hướng mở rộng ở chương 3 của báo cáo (D-71)
Kết quả: Có bản sao CSDL; khôi phục được khi có sự cố mà không mất hiện trạng
```

```hoat-dong
ma: HĐ-7.7
tieu-de: HĐ-7.7 Sao lưu, khôi phục CSDL
tep: QT-7-quan-tri-he-thong/so-do-hoat-dong/HD-7.7-sao-luu-khoi-phuc-csdl.drawio
---
BẮT ĐẦU => R6
R6? Có tác vụ sao lưu / khôi phục khác đang chạy không? => [Đang có tác vụ khác chạy] A13 ; [Không có] R1
A13: Hệ thống báo "Đang có tác vụ khác chạy. Hãy đợi xong.", không chạy chồng (D-69) => KẾT THÚC
R1? Việc gì cần làm? => [Sao lưu bằng tay] A1 ; [Đến giờ sao lưu theo lịch] A2 ; [Khôi phục] A3
A1: Người vận hành chạy lệnh sao lưu => A2
A2: Hệ thống ghi toàn bộ CSDL ra file nén có ngày giờ, giữ 10 bản mới nhất, ghi nhật ký => KẾT THÚC
A3: Người vận hành chạy lệnh khôi phục => R2
R2? Đã có bản sao nào chưa? => [Chưa có bản sao] A4 ; [Có bản sao] A5
A4: Hệ thống hướng dẫn chạy lệnh sao lưu => KẾT THÚC
A5: Hệ thống liệt kê các bản sao => A6
A6: Người vận hành chạy thử với tên file => R3
R3? File có đọc được không? => [File sai / bị cắt cụt] A7 ; [File hợp lệ] A8
A7: Hệ thống báo lỗi, không khôi phục => KẾT THÚC
A8: Hệ thống liệt kê bảng nào sẽ bị thay (chưa đổi gì) => R4
R4? Người vận hành có áp dụng không? => [Chạy lại kèm xác nhận] A9 ; [Không áp dụng] KẾT THÚC
A9: Hệ thống bật bảo trì (tạm ngưng ghi), tự sao lưu hiện trạng => A10
A10: Hệ thống nạp bản sao cũ => R5
R5? Nạp có thành công không? => [Lỗi giữa chừng] A11 ; [Thành công] A12
A11: Hệ thống giữ bảo trì, báo thất bại kèm cách quay lại bản an toàn => KẾT THÚC
A12: Hệ thống tắt bảo trì, báo khôi phục thành công => KẾT THÚC
```

```tuan-tu
ma: TT-7.7
tieu-de: TT-7.7 Sao lưu, khôi phục CSDL
tep: QT-7-quan-tri-he-thong/so-do-tuan-tu/TT-7.7-sao-luu-khoi-phuc-csdl.drawio
---
nvh = actor: Người vận hành máy chủ
cmdSaoLuu = boundary: cmdSaoLuu
BackupService = control: BackupService
MaintenanceMode = control: MaintenanceMode
csdl = entity: CSDL
khoSaoLuu = entity: Thư mục sao lưu
tblActivityLogs = entity: tblActivityLogs
1. nvh -> cmdSaoLuu: Chạy lệnh sao lưu (hoặc đến giờ theo lịch)
2. cmdSaoLuu -> BackupService: backup()
3. BackupService -> khoSaoLuu: Lấy khoá tác vụ (không chạy chồng)
4. BackupService --> cmdSaoLuu: "Đang có tác vụ khác chạy. Hãy đợi xong."
5. BackupService -> csdl: Xuất toàn bộ CSDL
6. BackupService -> khoSaoLuu: Ghi file nén có ngày giờ, giữ 10 bản mới nhất
7. BackupService -> tblActivityLogs: Ghi nhật ký sao lưu
8. BackupService --> cmdSaoLuu: Tên file sao lưu
9. nvh -> cmdSaoLuu: Chạy lệnh khôi phục
10. cmdSaoLuu -> BackupService: listBackups()
11. BackupService -> khoSaoLuu: Lấy danh sách bản sao
12. BackupService --> cmdSaoLuu: Danh sách bản sao (chưa có thì hướng dẫn chạy sao lưu)
13. nvh -> cmdSaoLuu: Chạy thử với tên file
14. cmdSaoLuu -> BackupService: restore(file, chayThu)
15. BackupService -> khoSaoLuu: Đọc, kiểm tra file
16. BackupService --> cmdSaoLuu: Lỗi: file sai / bị cắt cụt, không khôi phục
17. BackupService --> cmdSaoLuu: Các bảng sẽ bị thay (chưa đổi gì)
18. nvh -> cmdSaoLuu: Chạy lại kèm xác nhận áp dụng
19. cmdSaoLuu -> BackupService: restore(file, apDung)
20. BackupService -> MaintenanceMode: Bật bảo trì (trang khách, quản trị tạm ngưng ghi)
21. BackupService -> csdl: Xuất hiện trạng
22. BackupService -> khoSaoLuu: Ghi bản sao hiện trạng
23. BackupService -> csdl: Nạp bản sao cũ
24. BackupService -> MaintenanceMode: Tắt bảo trì
25. BackupService -> tblActivityLogs: Ghi nhật ký khôi phục
26. BackupService --> cmdSaoLuu: Báo khôi phục thành công
27. BackupService --> cmdSaoLuu: Báo thất bại, giữ bảo trì, kèm cách quay lại bản an toàn
khung break 4-4: Đang có tác vụ sao lưu / khôi phục khác chạy
khung break 16-16: File sai / bị cắt cụt
khung alt 24-27: Nạp thành công | else 27: Lỗi giữa chừng
ghi chú: cmdSaoLuu là lệnh chạy trên máy chủ, không phải trang web. Sao lưu theo lịch (mặc định 03:00, D-27) chạy đúng bước 2–8, không có tác nhân riêng (D-36). Lệnh khôi phục cũng lấy khoá tác vụ như bước 3–4 (D-69). Khôi phục mặc định chỉ chạy thử (bước 13–17). File sao lưu nằm ngoài thư mục web, không đưa lên Git, nhập được bằng phpMyAdmin.
```

### UC-7.8 Cấp và thu hồi khoá API

```use-case
ma: UC-7.8
tieu-de: UC-7.8 Cấp và thu hồi khoá API
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.8-cap-va-thu-hoi-khoa-api.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân trái: udn = Ứng dụng ngoài
uc chính: m = Cấp và thu hồi khoá API
uc: u1 = Tạo khoá (hiện một lần)
uc: u2 = Thu hồi khoá
uc: u3 = Ghi nhật ký
uc: u4 = Dùng khoá gọi API (UC-7.9)
cta -- m
udn -- m
udn -- u4
u1 extend m
u2 extend m
m include u3
```

```dac-ta
ma: UC-7.8
---
Tên: Cấp và thu hồi khoá API
Tác nhân: Chủ tiệm (Admin) (tạo, thu hồi khoá); Ứng dụng ngoài (nhận và dùng khoá) (D-38)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Tác nhân mở trang Khoá API, bấm "Tạo khoá"
2. Tác nhân nhập tên ứng dụng và quyền (chỉ đọc thực đơn / đọc đơn hàng)
3. Hệ thống sinh khoá ngẫu nhiên, lưu bản băm, hiện khoá một lần duy nhất để chép
4. Chủ tiệm đưa khoá cho ứng dụng ngoài; ứng dụng dùng khoá để gọi API (UC-7.9)
5. Hệ thống hiển thị danh sách khoá: tên, quyền, ngày tạo, lần dùng gần nhất, ngày hết hạn
6. Tác nhân bấm "Thu hồi"; khoá hết tác dụng ngay, hệ thống ghi nhật ký
Luồng phụ:
- Mất khoá: không xem lại được, phải tạo khoá mới
- Khoá đã thu hồi: ứng dụng gọi API nhận lỗi 401
- Tại bước 5, khoá còn dưới 7 ngày: danh sách đánh dấu "Sắp hết hạn"; khoá đã hết hạn: đánh dấu "Hết hạn", ứng dụng gọi API nhận lỗi 401. Muốn dùng tiếp, chủ tiệm tạo khoá mới (quay lại bước 1), đưa cho ứng dụng rồi thu hồi khoá cũ. Không gia hạn khoá cũ
Quy tắc:
- Hệ thống chỉ lưu bản băm của khoá, không lưu khoá gốc
- Khoá hết hạn sau 30 ngày (tham số cấu hình, D-27)
- Mọi lần tạo / thu hồi ghi nhật ký
Kết quả: Ứng dụng ngoài có khoá dùng được; khoá thu hồi mất tác dụng ngay
```

### UC-7.9 Phản hồi dữ liệu qua API

```use-case
ma: UC-7.9
tieu-de: UC-7.9 Phản hồi dữ liệu qua API
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.9-phan-hoi-du-lieu-qua-api.drawio
---
tác nhân trái: udn = Ứng dụng ngoài
uc chính: m = Phản hồi dữ liệu qua API
uc: u1 = Kiểm tra Bearer token
uc: u2 = Giới hạn 60 yêu cầu / phút
uc: u3 = Phản hồi thực đơn
uc: u4 = Phản hồi đơn hàng
udn -- m
m include u1
m include u2
u3 extend m
u4 extend m
```

```dac-ta
ma: UC-7.9
---
Tên: Phản hồi dữ liệu qua API
Tác nhân: Ứng dụng ngoài (gửi yêu cầu, dùng khoá ở UC-7.8); hệ thống phản hồi
Điều kiện đầu vào: Ứng dụng có khoá API còn hạn, chưa thu hồi
Luồng chính:
1. Tác nhân gửi yêu cầu tới /api/v1/... kèm header "Authorization: Bearer <khoá>"
2. Hệ thống kiểm tra khoá: tồn tại, chưa hết hạn, chưa thu hồi, đủ quyền
3. Hệ thống đếm số yêu cầu của khoá trong phút
4. Hệ thống phản hồi JSON (thực đơn, chi tiết món, đơn theo ngày, trạng thái đơn), có phân trang; đơn không kèm thông tin cá nhân khách (D-69)
5. Hệ thống ghi lần dùng gần nhất của khoá
Luồng phụ:
- Tại bước 1, dùng phương thức khác GET: 405 (D-69)
- Tại bước 2, thiếu / sai khoá: 401
- Tại bước 2, không đủ quyền: 403
- Tại bước 3, vượt giới hạn: 429
- Tại bước 4, tham số sai (ngày sai dạng, số trang âm…): 400 (D-69)
- Tại bước 4, tra một món / đơn không tồn tại: 404 (D-69)
Quy tắc:
- Chỉ đọc (chỉ nhận GET), không cho sửa dữ liệu; giới hạn 60 yêu cầu / phút mỗi khoá
- Dữ liệu đơn trả qua API không có thông tin cá nhân khách: không tên, số điện thoại, email, địa chỉ chi tiết, ghi chú; chỉ mã đơn, thời điểm, kênh, khu vực giao, món, tiền, trạng thái (D-69)
- Lỗi trả JSON có mã lỗi rõ ràng; có tài liệu API mô tả từng địa chỉ
- Đổi tên từ "Tra cứu dữ liệu qua Web API" (D-38)
Kết quả: Ứng dụng ngoài nhận dữ liệu JSON của tiệm
```

```hoat-dong
ma: HĐ-7.9
tieu-de: HĐ-7.9 Phản hồi dữ liệu qua API
tep: QT-7-quan-tri-he-thong/so-do-hoat-dong/HD-7.9-phan-hoi-du-lieu-qua-api.drawio
---
BẮT ĐẦU => A1
A1: Ứng dụng ngoài gửi yêu cầu /api/v1/... kèm Bearer <khoá> => R5
R5? Yêu cầu có dùng phương thức GET không? => [Không phải GET] A10 ; [GET] A2
A10: Hệ thống trả 405 kèm mã lỗi JSON (D-69) => KẾT THÚC
A2: Hệ thống tìm khoá theo mã băm => R1
R1? Khoá có hợp lệ không (có, chưa hết hạn, chưa thu hồi)? => [Thiếu / sai / hết hạn / đã thu hồi] A3 ; [Khoá hợp lệ] R2
A3: Hệ thống trả 401 kèm mã lỗi JSON => KẾT THÚC
R2? Khoá có đủ quyền với địa chỉ này không? => [Khoá không đủ quyền] A4 ; [Đủ quyền] R3
A4: Hệ thống trả 403 kèm mã lỗi JSON => KẾT THÚC
R3? Khoá đã gửi quá 60 yêu cầu trong phút chưa? => [Quá 60 yêu cầu / phút] A5 ; [Trong giới hạn] R4
A5: Hệ thống trả 429 kèm mã lỗi JSON => KẾT THÚC
R4? Ứng dụng tra dữ liệu gì? => [Tra thực đơn] A6 ; [Tra đơn hàng] A7
A6: Hệ thống lấy món đang bán, chi tiết món (phân trang) => R6
A7: Hệ thống lấy đơn theo ngày / trạng thái, bỏ thông tin cá nhân khách (phân trang) => R6
R6? Tham số và đối tượng tra có hợp lệ không? => [Tham số sai] A11 ; [Không có món / đơn] A12 ; [Hợp lệ] A8
A11: Hệ thống trả 400 kèm mã lỗi JSON (D-69) => KẾT THÚC
A12: Hệ thống trả 404 kèm mã lỗi JSON (D-69) => KẾT THÚC
A8: Hệ thống ghi lần dùng gần nhất của khoá => A9
A9: Hệ thống trả 200 kèm dữ liệu JSON => KẾT THÚC
```

```tuan-tu
ma: TT-7.9
tieu-de: TT-7.9 Phản hồi dữ liệu qua API
tep: QT-7-quan-tri-he-thong/so-do-tuan-tu/TT-7.9-phan-hoi-du-lieu-qua-api.drawio
---
udn = actor: Ứng dụng ngoài
apiWebV1 = boundary: apiWebV1
ApiAuthMiddleware = control: ApiAuthMiddleware
RateLimiter = control: RateLimiter
ApiV1Controller = control: ApiV1Controller
tblApiTokens = entity: tblApiTokens
tblProducts = entity: tblProducts
tblOrders = entity: tblOrders
1. udn -> apiWebV1: GET /api/v1/... kèm Bearer <khoá>
2. apiWebV1 -> ApiAuthMiddleware: Kiểm tra khoá
3. ApiAuthMiddleware -> tblApiTokens: Tìm khoá theo mã băm
4. ApiAuthMiddleware -> ApiAuthMiddleware: Kiểm tra còn hạn, chưa thu hồi, đủ quyền
5. ApiAuthMiddleware --> udn: 401 (khoá sai / hết hạn / thu hồi) hoặc 403 (thiếu quyền)
6. ApiAuthMiddleware -> RateLimiter: Đếm yêu cầu của khoá trong 1 phút
7. RateLimiter --> udn: 429 Quá 60 yêu cầu / phút
8. ApiAuthMiddleware -> ApiV1Controller: Chuyển yêu cầu
9. ApiV1Controller -> tblProducts: Lấy món đang bán (phân trang)
10. ApiV1Controller -> tblOrders: Lấy đơn theo ngày / trạng thái (phân trang), bỏ thông tin cá nhân khách
11. ApiV1Controller -> tblApiTokens: Ghi lần dùng gần nhất
12. ApiV1Controller --> udn: 200 JSON dữ liệu
khung break 5-5: Khoá không hợp lệ
khung break 7-7: Vượt giới hạn
khung alt 9-10: Tra thực đơn | else 10: Tra đơn hàng
ghi chú: API chỉ đọc, chỉ nhận GET (khác thì 405). Tham số sai trả 400, không có món / đơn trả 404. Dữ liệu đơn không kèm tên, số điện thoại, email, địa chỉ chi tiết, ghi chú của khách (D-69). Lỗi trả JSON có mã lỗi rõ ràng.
```

### UC-7.10 Xuất dữ liệu ra file CSV

```use-case
ma: UC-7.10
tieu-de: UC-7.10 Xuất dữ liệu ra file CSV
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.10-xuat-du-lieu-ra-file-csv.drawio
---
tác nhân trái: cta = Chủ tiệm (Admin)
uc chính: m = Xuất dữ liệu ra file CSV
uc: u1 = Chọn bộ lọc
uc: u2 = Ghi nhật ký
cta -- m
m include u1
m include u2
```

```dac-ta
ma: UC-7.10
---
Tên: Xuất dữ liệu ra file CSV
Tác nhân: Chủ tiệm (Admin)
Điều kiện đầu vào: Chủ tiệm đã đăng nhập trang quản trị
Luồng chính:
1. Ở trang Đơn hàng, Sản phẩm hoặc Thống kê (UC-7.5), tác nhân chọn bộ lọc (khoảng ngày, trạng thái, kênh bán)
2. Tác nhân bấm "Xuất CSV"
3. Hệ thống tạo file CSV theo bộ lọc (đã chống CSV Injection), ghi nhật ký
4. Trình duyệt tải file về máy
Luồng phụ:
- Tại bước 3, không có dữ liệu: vẫn tải file chỉ có dòng tiêu đề và báo "Không có dữ liệu trong khoảng đã chọn."
- Tại bước 1, khoảng ngày quá 366 ngày: "Chỉ xuất được tối đa 366 ngày. Hãy chọn lại khoảng ngày."
Quy tắc:
- File UTF-8 có BOM để Excel đọc đúng tiếng Việt
- Chống CSV Injection (D-69): ô văn bản bắt đầu bằng =, +, -, @ (hoặc ký tự tab, xuống dòng) được thêm dấu ' phía trước để Excel không chạy như công thức; ô có dấu phẩy, dấu nháy, xuống dòng được bọc trong nháy kép
- Không xuất mật khẩu, mã xác thực, khoá API (D-69)
- Khoảng ngày tối đa 366 ngày, như UC-7.5
- Xuất CSV là use case riêng, gọi được từ ba trang trên; ở UC-7.5 vẽ thành «extend» vì chỉ xảy ra khi chủ tiệm bấm "Xuất CSV"
- Chỉ chủ tiệm được xuất; ghi nhật ký mỗi lần xuất
Kết quả: Chủ tiệm có file CSV đúng bộ lọc
```

### UC-7.11 Xem trang tổng quan quản trị

```use-case
ma: UC-7.11
tieu-de: UC-7.11 Xem trang tổng quan quản trị
tep: QT-7-quan-tri-he-thong/so-do-use-case/UC-7.11-xem-trang-tong-quan-quan-tri.drawio
---
tác nhân trái: nv = Nhân viên
tác nhân trái: cta = Chủ tiệm (Admin)
tác nhân trái: nvk = Nhân viên kho
uc chính: m = Xem trang tổng quan quản trị
uc: u1 = Xem doanh thu, đơn theo kênh
uc: u2 = Xem việc cần làm hôm nay
uc: u3 = Đi tới trang xử lý
nv -- m
nvk -- m
cta -- u1
m include u2
u1 extend m
u3 extend m
cta kế thừa nv
```

```dac-ta
ma: UC-7.11
---
Tên: Xem trang tổng quan quản trị
Tác nhân: Nhân viên, Nhân viên kho (chỉ ô kho), Chủ tiệm (Admin)
Điều kiện đầu vào: Nhân viên, nhân viên kho hoặc chủ tiệm (Admin) đã đăng nhập trang quản trị
Luồng chính:
1. Đăng nhập xong, tác nhân vào /admin
2. Hệ thống hiển thị các ô theo vai trò (D-69):
   a. Nhân viên: số đơn chờ xác nhận, đơn chờ xác nhận chuyển khoản, đơn giao thất bại, liên hệ mới, tiền COD chưa bàn giao
   b. Nhân viên kho: nguyên liệu dưới mức tối thiểu
   c. Chủ tiệm: mọi ô ở a và b
3. Với chủ tiệm, hệ thống hiển thị thêm doanh thu hôm nay, số đơn theo kênh, nhắc "chưa nhập tổng kết sàn"
4. Tác nhân bấm vào từng ô
5. Hệ thống chuyển tới trang xử lý tương ứng
Luồng phụ:
- Tại bước 2, chưa có dữ liệu trong ngày: các ô hiện 0, không báo lỗi
Quy tắc:
- Nhân viên, nhân viên kho không thấy số liệu doanh thu
- Mỗi vai trò chỉ thấy ô thuộc việc của mình; bấm ô dẫn tới trang không có quyền thì báo "Bạn không có quyền xem trang này" (D-69)
- Số liệu tính theo ngày hiện tại; khi trang đang mở, trình duyệt tự hỏi lại máy chủ mỗi 60 giây (tham số cấu hình, D-27) và cập nhật các ô, không tải lại cả trang
Kết quả: Nhân viên, nhân viên kho và chủ tiệm thấy ngay việc cần làm của vai trò mình; chủ tiệm thấy thêm tình hình hôm nay
```

## Dùng chung

### HĐ-MAU Thêm / sửa / xoá dữ liệu

```hoat-dong
ma: HĐ-MAU
tieu-de: HĐ-MAU Thêm / sửa / xoá dữ liệu (mẫu dùng chung)
tep: _chung/HD-MAU-them-sua-xoa.drawio
---
BẮT ĐẦU => A1
A1: Người có quyền mở trang quản lý => R1
R1? Người dùng chọn thao tác nào? => [Thêm] A2 ; [Sửa] A3 ; [Xoá] A7
A2: Hệ thống hiện form trống => A4
A3: Hệ thống hiện form có dữ liệu cũ => A4
A4: Người dùng nhập, bấm Lưu => R2
R2? Dữ liệu có hợp lệ, không trùng không? => [Không hợp lệ / trùng] A5 ; [Dữ liệu hợp lệ] A6
A5: Hệ thống báo lỗi, giữ dữ liệu đã nhập => A4
A6: Hệ thống lưu, ghi nhật ký, báo thành công => KẾT THÚC
A7: Hệ thống hỏi xác nhận xoá => R3
R3? Người dùng có xác nhận xoá không? => [Huỷ xoá] A10 ; [Đồng ý xoá] R4
R4? Dữ liệu có đang được dùng ở nơi khác không? => [Không còn được dùng] A8 ; [Đang được dùng] A9
A8: Hệ thống xoá, ghi nhật ký => KẾT THÚC
A9: Hệ thống chỉ ẩn, báo lý do => KẾT THÚC
A10: Giữ nguyên dữ liệu => KẾT THÚC
```

### TT-MAU Thêm / sửa / xoá dữ liệu

```tuan-tu
ma: TT-MAU
tieu-de: TT-MAU Thêm dữ liệu (mẫu dùng chung)
tep: _chung/TT-MAU-them-sua-xoa.drawio
trang: 1 | TT-MAU Thêm dữ liệu (mẫu dùng chung)
---
ncq = actor: Người có quyền
frmQuanLyXxx = boundary: frmQuanLyXxx
XxxController = control: XxxController
AdminXxxService = control: AdminXxxService
tblXxx = entity: tblXxx
tblActivityLogs = entity: tblActivityLogs
1. ncq -> frmQuanLyXxx: Bấm "Thêm"
2. frmQuanLyXxx -> XxxController: Yêu cầu form thêm
3. XxxController --> frmQuanLyXxx: Hiển thị form trống
4. ncq -> frmQuanLyXxx: Nhập dữ liệu, bấm Lưu
5. frmQuanLyXxx -> XxxController: Gửi dữ liệu + mã CSRF
6. XxxController -> AdminXxxService: Thêm đối tượng
7. AdminXxxService -> AdminXxxService: Kiểm tra quyền, dữ liệu, trùng lặp
8. AdminXxxService -> tblXxx: Thêm dòng mới
9. AdminXxxService -> tblActivityLogs: Ghi nhật ký "Thêm ..."
10. AdminXxxService --> XxxController: Kết quả
11. XxxController --> frmQuanLyXxx: "Đã thêm ...", về danh sách
12. AdminXxxService --> XxxController: Lỗi kiểm tra
13. XxxController --> frmQuanLyXxx: Hiển thị lỗi, giữ dữ liệu đã nhập
khung alt 8-13: Hợp lệ | else 12: Không hợp lệ / trùng
ghi chú: Thay Xxx bằng tên thật. Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung, mọi sơ đồ khác tham chiếu tới đây.
```

```tuan-tu
ma: TT-MAU
tieu-de: TT-MAU Sửa dữ liệu (mẫu dùng chung)
tep: _chung/TT-MAU-them-sua-xoa.drawio
trang: 2 | TT-MAU Sửa dữ liệu (mẫu dùng chung)
---
ncq = actor: Người có quyền
frmQuanLyXxx = boundary: frmQuanLyXxx
XxxController = control: XxxController
AdminXxxService = control: AdminXxxService
tblXxx = entity: tblXxx
tblActivityLogs = entity: tblActivityLogs
1. ncq -> frmQuanLyXxx: Bấm "Sửa" ở một dòng
2. frmQuanLyXxx -> XxxController: Yêu cầu form sửa (id)
3. XxxController -> AdminXxxService: Lấy đối tượng
4. AdminXxxService -> tblXxx: Đọc dòng theo id
5. XxxController --> frmQuanLyXxx: Hiển thị form có dữ liệu cũ
6. ncq -> frmQuanLyXxx: Sửa, bấm Lưu
7. frmQuanLyXxx -> XxxController: Gửi dữ liệu + mã CSRF
8. XxxController -> AdminXxxService: Cập nhật đối tượng
9. AdminXxxService -> AdminXxxService: Kiểm tra quyền, dữ liệu, trùng lặp
10. AdminXxxService -> tblXxx: Cập nhật dòng
11. AdminXxxService -> tblActivityLogs: Ghi nhật ký "Sửa ..."
12. XxxController --> frmQuanLyXxx: "Đã cập nhật ..."
13. AdminXxxService --> XxxController: Lỗi kiểm tra
14. XxxController --> frmQuanLyXxx: Hiển thị lỗi, giữ dữ liệu đã nhập
khung alt 10-14: Hợp lệ | else 13: Không hợp lệ / trùng
ghi chú: Thay Xxx bằng tên thật. Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung, mọi sơ đồ khác tham chiếu tới đây.
```

```tuan-tu
ma: TT-MAU
tieu-de: TT-MAU Xoá dữ liệu (mẫu dùng chung)
tep: _chung/TT-MAU-them-sua-xoa.drawio
trang: 3 | TT-MAU Xoá dữ liệu (mẫu dùng chung)
---
ncq = actor: Người có quyền
frmQuanLyXxx = boundary: frmQuanLyXxx
XxxController = control: XxxController
AdminXxxService = control: AdminXxxService
tblXxx = entity: tblXxx
tblActivityLogs = entity: tblActivityLogs
1. ncq -> frmQuanLyXxx: Bấm "Xoá" ở một dòng
2. frmQuanLyXxx --> ncq: Hỏi xác nhận xoá
3. ncq -> frmQuanLyXxx: Đồng ý
4. frmQuanLyXxx -> XxxController: Gửi yêu cầu xoá + mã CSRF
5. XxxController -> AdminXxxService: Xoá đối tượng
6. AdminXxxService -> tblXxx: Kiểm tra còn được dữ liệu khác dùng
7. AdminXxxService -> tblXxx: Xoá dòng
8. AdminXxxService -> tblActivityLogs: Ghi nhật ký "Xoá ..."
9. XxxController --> frmQuanLyXxx: "Đã xoá ..."
10. AdminXxxService -> tblXxx: Chỉ ẩn (ngừng dùng), không xoá
11. AdminXxxService -> tblActivityLogs: Ghi nhật ký "Ẩn ..."
12. XxxController --> frmQuanLyXxx: "Đang được dùng nên đã ẩn"
khung alt 7-12: Không còn được dùng | else 10: Đang được dùng (ví dụ món có trong đơn cũ)
ghi chú: Thay Xxx bằng tên thật. Lỗi ghi CSDL giữa chừng: huỷ toàn bộ giao dịch và báo lỗi chung, mọi sơ đồ khác tham chiếu tới đây.
```

### TTH Vòng đời đơn hàng

```trang-thai
tep: _chung/TTH-don-hang.drawio
trang: 1 | Vòng đời đơn hàng
---
active = Đơn chưa kết thúc Đề xuất các bước xử lý đơn web; huỷ chỉ khi quyền và chính sách cho phép
pending = Chờ xác nhận Đơn đã tạo; chờ điều kiện tiếp nhận
confirmed = Đã xác nhận Tiệm đã tiếp nhận đơn hợp lệ
preparing = Đang chuẩn bị Chuẩn bị món; đối chiếu cách nhận
shipping = Đang giao Người được phân công đã nhận hàng
failed = Giao thất bại Giữ lý do; chờ quyết định xử lý tiếp
completed = Hoàn tất Đã giao/nhận món và đủ điều kiện hoàn tất
cancelled = Đã huỷ Dừng thực hiện đơn; nghĩa vụ tiền còn được theo dõi riêng
initial -> active: / tiếp nhận đơn đã được tạo hợp lệ
active_initial -> pending
pending -> confirmed: Tiếp nhận [đúng quyền, đủ điều kiện theo phương thức]
confirmed -> preparing: Bắt đầu chuẩn bị [đúng quyền]
preparing -> shipping: Nhận hàng để giao [đúng người được phân công, đủ điều kiện]
preparing -> completed: Khách đến lấy [đã giao món, đủ điều kiện hoàn tất]
shipping -> completed: Giao thành công [đúng quyền, có kết quả giao/thu tiền hợp lệ]
shipping -> failed: Báo giao thất bại [đúng người giao, có lý do]
failed -> preparing: Quầy xác nhận giao lại [đúng quyền, đủ điều kiện]
active -> cancelled: Huỷ [đúng quyền, trạng thái cho phép, đã đối chiếu nghĩa vụ] / ghi lý do; xét hoàn tiền và lượt giữ
completed -> end_completed
cancelled -> end_cancelled
ghi chú title: TRẠNG THÁI ĐƠN HÀNG — mô hình đề xuất
ghi chú proposal: BẢN ĐỀ XUẤT — CẦN NHÓM CHỐT. Tên trạng thái là khái niệm nghiệp vụ, không khẳng định enum/class/bảng hiện có.
ghi chú rules_1: Phạm vi và điều kiện cần chốt Đây là đề xuất vòng đời đơn web; chưa mặc định áp toàn bộ bước cho đơn quầy hoặc đơn sàn. Ánh xạ kênh, mốc khách được tự huỷ và điều kiện giao lại cần nhóm chốt. Tiền về khớp (VietQR, VNPAY) thì đơn tự chuyển Đã xác nhận (D-15). D-05: Người giao của quán xử lý đơn web được phân công; đơn sàn do tài xế sàn lấy. Không gán mọi thao tác huỷ cho người giao. Hoàn tất và Đã huỷ kết thúc vòng đời thực hiện đơn này. Đặt lại/giao bù là yêu cầu mới hoặc quy trình khắc phục, không tự mở lại đơn cũ.
ghi chú rules_2: Liên thông tiền, kho, điểm và flash sale Đã thu tiền không đồng nghĩa đã giao món; huỷ đơn không tự ghi đã hoàn tiền. COD: thu từ khách và bàn giao về quỹ là các sự kiện khác nhau. Tiền về muộn không tự hồi sinh đơn đã huỷ. Hết thời gian chờ không đủ để huỷ/trả suất nếu chưa đối chiếu thanh toán. Chỉ trả lượt flash còn reserved khi huỷ hợp lệ; không tự giải phóng consumed. Kho/điểm xử lý theo chính sách đã chốt, đúng một lần; không tự hoàn kho nguyên liệu đã tiêu hao. Mọi chuyển trạng thái kiểm tra quyền, trạng thái hiện tại dưới khoá, ghi lịch sử và commit nguyên vẹn. Yêu cầu lặp trả kết quả hiện tại; commit chưa rõ phải đối chiếu.
```

### TTH Vòng đời thanh toán

```trang-thai
tep: _chung/TTH-thanh-toan.drawio
trang: 1 | Tiền của đơn
---
money = Trạng thái tiền của đơn T = số phải thu đã chốt; C = tiền thực thu đã xác minh gắn đơn; R = tiền hoàn đã xác nhận ghi sổ
no_due = Không phải thu tiền Đơn có số phải thu bằng 0; không tạo giao dịch thu giả
unpaid = Chưa thanh toán Chưa ghi nhận khoản thu hợp lệ cho đơn
partial = Đã thu một phần Khoản thu được đối soát nhưng chưa đủ số phải thu
paid = Đã thanh toán / đã thu đủ Có thu hợp lệ; thu dư phải ghi nhận chênh lệch để xử lý
partial_refund = Đã hoàn một phần Một phần khoản đã thu được xác nhận hoàn
refunded = Đã hoàn toàn bộ Toàn bộ khoản đã thu hiện tại được xác nhận hoàn
initial -> money: / tiếp nhận sổ tiền hợp lệ của đơn
money_initial -> classify
classify -> no_due: [T = 0, C = R = 0]
classify -> unpaid: [T > 0, C = R = 0]
classify -> partial: [0 < C < T, R = 0]
classify -> paid: [C > 0, C ≥ T, R = 0]
classify -> partial_refund: [0 < R < C]
classify -> refunded: [R = C > 0]
money -> classify: Sổ tiền thay đổi [giao dịch hợp lệ, commit đã xác nhận] / tính lại C và R; phân loại lại
ghi chú title: TRẠNG THÁI TIỀN CỦA ĐƠN — chiếu từ sổ tiền đã đối soát
ghi chú proposal: BẢN ĐỀ XUẤT — CẦN NHÓM CHỐT. Tên trạng thái là khái niệm nghiệp vụ, không khẳng định enum/class/bảng hiện có.
ghi chú rules: Đề xuất cách diễn giải — không phải enum đã chốt 0 ≤ R ≤ C; P là tổng khoản hoàn đang thực hiện, theo dõi riêng. Còn được hoàn = C − R − P; phải kiểm tra dưới khoá. Đang hoàn/chưa rõ kết quả chưa tự làm tăng R hay đổi trạng thái tiền của đơn. Tiền chưa khớp/sai nội dung/thiếu chứng cứ giữ trong sổ đối soát, không tự cộng C. Nếu nhóm cho gắn khoản thu một phần hoặc tiền về muộn thì phải xác minh và gắn đúng quyền; sơ đồ không tự quyết định chính sách này. Có tiền về sau huỷ: vẫn ghi nhận thực tế và xử lý nghĩa vụ theo UC-4.10, không tự xác nhận hay mở lại đơn. Thu dư/thu sau khi đã hoàn tạo chênh lệch thực tế cần đối soát. D-03: COD, VietQR/SePay và VNPAY sandbox. COD chỉ tăng C khi có bằng chứng thu hợp lệ; nộp tiền về quỹ không cộng C lần hai. Đơn 0đ không tạo giao dịch thu giả. Không vẽ trạng thái cuối cho sổ tiền: có thể còn đối soát hoặc hoàn tiền sau khi đơn kết thúc. Sai quyền, sự kiện trùng hoặc commit chưa rõ không được tự ghi đổi trạng thái; phải trả kết quả thực tế/đối chiếu.
```

```trang-thai
tep: _chung/TTH-thanh-toan.drawio
trang: 2 | Lần thanh toán
---
waiting = Chờ kết quả Lần yêu cầu đã được tạo hợp lệ
verified = Đã xác minh thành công Đã kiểm tra và ghi khoản thu hợp lệ đúng một lần
reconcile = Cần đối soát Giữ tham chiếu và số tiền thực tế; chưa tự kết luận đã thu
failed = Thất bại đã xác định Có bằng chứng kết quả không thành công của lần này
expired = Hết hiệu lực Không dùng yêu cầu cũ để tự chấp nhận thanh toán mới
initial -> waiting: / tạo lần yêu cầu hợp lệ
waiting -> verified: Kết quả [nguồn hợp lệ, đúng tham chiếu/số tiền, đủ điều kiện] / ghi khoản thu một lần; cập nhật sổ tiền
waiting -> reconcile: Mất phản hồi / khách báo đã trả / giao dịch lệch [chưa đủ căn cứ kết luận]
waiting -> failed: Kết quả thất bại [đã xác minh, không phát sinh khoản thu hợp lệ]
waiting -> expired: Hết hạn/ngừng yêu cầu [chính sách cho phép, đã đối chiếu tiền] / làm hết hiệu lực lần yêu cầu; không giả đã hoàn tiền
reconcile -> verified: Đối soát [thu thực tế đã xác minh, được gắn đúng quyền] / ghi khoản thu đúng một lần; không hồi sinh đơn huỷ
reconcile -> failed: Đối soát [chắc chắn không có khoản thu của lần này]
reconcile -> expired: Đối soát [không có tiền, yêu cầu đã hết hiệu lực]
expired -> reconcile: Có tiền/kết quả về muộn / mâu thuẫn / lưu để đối soát; không tự phục hồi đơn
failed -> reconcile: Có bằng chứng mới mâu thuẫn / kiểm tra trước khi ghi nhận thu
ghi chú title: TRẠNG THÁI MỘT LẦN YÊU CẦU THANH TOÁN — đề xuất
ghi chú proposal: BẢN ĐỀ XUẤT — CẦN NHÓM CHỐT. Tên trạng thái là khái niệm nghiệp vụ, không khẳng định enum/class/bảng hiện có.
ghi chú rules: Phân biệt với tiền của đơn Chỉ khi kết quả được xác minh và ghi sổ thành công mới cập nhật C ở trang Tiền của đơn. Trang quay về, đồng hồ hoặc nút “Tôi đã chuyển” không tự chứng minh đã thu. Hết hiệu lực/Thất bại của một lần yêu cầu không chứng minh không có tiền thật về muộn. Giao dịch lệch giữ nguyên bằng chứng để đối soát; không tạo đường Hết hiệu lực → Đã hoàn tiền. Yêu cầu/callback lặp cùng tham chiếu: trả kết quả hiện tại, không ghi khoản thu lần hai. Thử lại là lần yêu cầu mới, không đưa lần cũ về Chờ kết quả. Không bỏ qua khoản thu thực tế nếu đơn đã huỷ. Không áp máy móc sơ đồ yêu cầu online cho COD hoặc đơn 0đ. Thời hạn, cách xác minh từng nguồn, gắn khoản thu một phần/thu muộn còn cần nhóm chốt; tiền về khớp thì đơn tự chuyển Đã xác nhận (D-15). Các trạng thái có thể được đối soát lại nên chưa biểu diễn là trạng thái cuối của toàn bộ tiền.
```

```trang-thai
tep: _chung/TTH-thanh-toan.drawio
trang: 3 | Khoản hoàn tiền
---
processing = Đang thực hiện Khoản hoàn đã lưu và chiếm P; chưa được tính vào R
unknown_transfer = Chưa rõ kết quả chuyển Giữ khoản đang thực hiện; không tự chuyển lại hay giải phóng P
record_pending = Chờ ghi nhận hoàn tất Có chứng từ đã chuyển; chưa xác nhận ghi sổ hoàn thành
unknown_ledger = Chờ đối chiếu ghi sổ Tiền đã chuyển; kết quả commit ghi nhận chưa rõ
done = Đã hoàn tất Ghi sổ hoàn đã xác nhận; R tăng và P giảm đúng một lần
stopped = Đã dừng / không chuyển tiền Chắc chắn không chuyển; P chỉ được giải phóng khi ghi nhận hợp lệ
initial -> processing: / tạo khoản hoàn hợp lệ, commit đã xác nhận
processing -> record_pending: Chuyển tiền ngoài hệ thống [chứng từ/số tiền/tham chiếu đã được xác minh]
processing -> unknown_transfer: Lỗi/mất phản hồi [chưa đủ bằng chứng kết quả]
processing -> stopped: Dừng [chắc chắn chưa chuyển và không còn yêu cầu chuyển có thể chạy] / ghi dừng, giải phóng P đúng một lần
unknown_transfer -> record_pending: Đối soát [xác minh đã chuyển đúng khoản]
unknown_transfer -> stopped: Đối soát [chắc chắn không chuyển, yêu cầu cũ đã dừng] / ghi kết quả và giải phóng P
record_pending -> done: Ghi nhận [khoá khoản hoàn, chứng từ hợp lệ, commit xác nhận] / R += q; P -= q; lưu nhật ký một lần
record_pending -> unknown_ledger: Mất phản hồi commit / giữ chứng từ; đối chiếu kết quả thực tế
unknown_ledger -> done: Đối chiếu [đã ghi hoàn thành] / trả kết quả cũ; không tăng R lần nữa
unknown_ledger -> record_pending: Đối chiếu [chắc chắn chưa ghi hoàn thành] / thử ghi nhận lại; không chuyển tiền lại
done -> end_done
stopped -> end_stopped
ghi chú title: TRẠNG THÁI MỘT KHOẢN HOÀN TIỀN — đề xuất
ghi chú proposal: BẢN ĐỀ XUẤT — CẦN NHÓM CHỐT. Tên trạng thái là khái niệm nghiệp vụ, không khẳng định enum/class/bảng hiện có.
ghi chú rules_1: Điều kiện và ý nghĩa số tiền Chỉ tạo khoản hoàn khi đúng quyền, có căn cứ, q > 0 và q ≤ C − R − P. Khoá/kiểm tra lại và ghi khoản đang thực hiện phải commit trước khi cho chuyển tiền. Chuyển tiền bên ngoài không nằm trong transaction CSDL. Lỗi ghi sổ không thu hồi tiền đã chuyển; không giữ khoá CSDL trong lúc chờ thao tác ngân hàng. Nếu lỗi trước commit ghi nhận: rollback riêng dữ liệu ghi nhận và giữ chứng từ để thử lại; không chuyển thêm tiền. Đã hoàn tất/Đã dừng kết thúc khoản này, khoản hoàn khác phải được kiểm tra lại từ đầu.
ghi chú rules_2: Liên thông và những điểm còn cần chốt “Chờ đối chiếu ghi sổ” là trạng thái công việc đối soát, không ghi đè trạng thái khoản hoàn đã commit. Chỉ tăng R/giảm P theo kết quả ghi sổ thực tế, không dựa vào màn hình báo lỗi. Huỷ đơn hoặc yêu cầu hoàn không tự thành Đã hoàn tiền. Hoàn một phần/toàn bộ của đơn được tính từ tổng C và R; hoàn tiền có thể là xử lý sự cố mà không đảo trạng thái Hoàn tất của đơn. Quyền chi tiền, bằng chứng đối soát, phạm vi hoàn một phần, khoản chưa khớp và cách sửa sai còn cần nhóm chốt. Tham chiếu UC-4.10/TT-4.10; không tự đóng sự cố chỉ vì ghi xong một khoản hoàn.
```

## Phụ lục A. Quyết định đã chốt

Chép nguyên từ `docs/BA/decision/quyet-dinh.md` mục 1.

| ID | Quyết định | Ngày | Nguồn | Thay cho |
|---|---|---|---|---|
| D-01 | Không dùng framework: PHP 8.2 thuần, mô hình MVC tự xây (Front Controller, Router, Controller, Service, Repository, View, Middleware). Bản thử Laravel lưu ở nhánh `laravel`, không dùng để nộp. | 30/11/2026 | Backlog tiêu chí đồ án bản 2 (Q5) | Q-01 |
| D-02 | Giỏ hàng lưu trong CSDL; khách vãng lai giữ giỏ bằng cookie chứa mã ngẫu nhiên, CSDL chỉ lưu bản băm của mã. Đăng nhập thì gộp vào giỏ tài khoản. | 27/11/2026 | Backlog bản 2 (Q1) | Q-03 |
| D-03 | Thanh toán: COD, chuyển khoản VietQR (SePay báo tiền về), cổng VNPAY (sandbox). | 27/11/2026 | Backlog bản 2 (Q4) | Q-04 |
| D-04 | Có 4 vai trò: khách hàng, nhân viên quầy, người giao hàng, chủ tiệm. (Đã thay bằng D-12.) | 27/11/2026, xác nhận 01/12/2026 | Backlog bản 2 (Q3); người dùng xác nhận | Q-02 |
| D-05 | Người giao hàng là nhân viên của quán, chỉ giao đơn web giao tận nơi; có phân công, báo giao thất bại, bàn giao tiền COD (UC-2.17–2.20). Đơn sàn do tài xế sàn tự lấy. | 01/12/2026 | Người dùng chốt | Q-02 |
| D-06 | Đơn từ GrabFood / ShopeeFood: bản đồ án nhập tay và dùng "sàn giả lập"; kết nối API thật khi quán được sàn cấp quyền (UC-3.3). | 01/12/2026 | Người dùng đồng ý | — |
| D-07 | Quy trình làm: Yêu cầu thô → Sơ đồ hoạt động quy trình → Use case → Đặc tả → Sơ đồ hoạt động → Sơ đồ tuần tự → User story → Code → Kiểm thử. Sơ đồ vẽ ở `docs/business/process/`. | 01/12/2026 | Người dùng chọn | — |
| D-08 | Mã use case khớp quy trình: UC-x.y thì x là số QT. Mã đã đúng QT giữ nguyên; mã lệch được đánh nối tiếp trong QT mới theo thứ tự số cũ (bảng ở mục 3). HĐ, TT, US, KT đổi theo. Tài liệu lưu trữ `../old/` giữ mã cũ. | 03/12/2026 | Người dùng chốt | — |
| D-09 | Thưởng đánh giá (điểm, quà / mã) chỉ trao khi đánh giá **từ 3 sao trở lên được duyệt** (hệ thống tự duyệt, D-23); mỗi đơn một lần. Đánh giá 1–2 sao không nhận thưởng (vẫn được sửa, xoá, đánh giá lại trong 7 ngày, D-31; đánh giá từ 3 sao thì không; sửa lên từ 3 sao và được duyệt thì nhận quà đánh giá lại khi nhân viên đã xử lý và khách đồng ý đánh giá lại, D-29). Đơn hoàn tất **không** tự cộng điểm (ngoại lệ: đơn tại quầy gắn tài khoản, D-28). | 04/12/2026 | Người dùng chốt | Một phần Q-25 |
| D-10 | Có **cả hai** cách tính điểm thưởng, chủ tiệm chọn trong Cấu hình (UC-7.4): theo giá trị đơn (mặc định 10.000đ = 1 điểm) hoặc số điểm cố định mỗi đánh giá. | 04/12/2026 | Người dùng chốt | — |
| D-11 | Đơn bán tại quầy và đơn sàn **không** tích điểm, không đánh giá. Thêm hình thức nhận **"Tại quán (lấy tại quầy)"** khi đặt trên web: khách đang ở quán quét mã QR ở quầy / bàn, tự đặt và trả tiền, nên vẫn đánh giá và nhận thưởng được (ý tưởng gọi món bằng QR).  (Phần đơn tại quầy sửa bởi D-28: đơn quầy gắn tài khoản được tích điểm.) | 04/12/2026 | Người dùng chốt | — |
| D-12 | Có **4 vai trò nội bộ**: **Chủ tiệm (Admin)**, **Nhân viên**, **Nhân viên kho**, **Người giao hàng**. Nhân viên kho chỉ làm việc kho: nhà cung cấp, nguyên liệu, định mức (UC-5.4), phiếu nhập (UC-5.5), kiểm kho (UC-5.6); nhân viên không làm các việc này nữa. Sản phẩm, danh mục, nhãn vẫn do chủ tiệm. Tên gọi thống nhất "Nhân viên" (bỏ "Nhân viên quầy"). Khách hàng và khách vãng lai là người dùng bên ngoài, không phải vai trò nội bộ. | 04/12/2026 | Người dùng chốt | D-04 |
| D-13 | "Nút chọn giá" là chọn size / topping làm đổi giá, giá hiện ngay; máy chủ tính lại giá khi thêm giỏ. Lọc theo khoảng giá để làm sau nếu còn thời gian. | 04/12/2026 | Người dùng chốt | Q-17 |
| D-14 | "Còn 1 món" tính theo cột **số phần còn bán** của món (để trống = không giới hạn); trừ phần bằng lệnh có điều kiện, ai đặt trước người đó được; đơn huỷ / quá hạn thanh toán thì trả phần. Flash sale dùng chung cơ chế giữ / trả. | 04/12/2026 | Người dùng chốt | Q-18 |
| D-15 | VietQR: tiền về khớp (đủ tiền, đúng nội dung, trong hạn) thì đơn **tự chuyển sang "Đã xác nhận"**, như VNPAY. Không khớp thì lưu "chưa khớp" chờ nhân viên (UC-2.15). | 04/12/2026 | Người dùng chốt | — |
| D-16 | Tag sản phẩm: danh sách nhãn cố định do chủ tiệm quản lý (Bán chạy, Mới, Cay, Chay, Combo…), tối đa 3 nhãn / món, khách lọc được; nhãn tự động "Tạm hết", "-X%" giữ nguyên. Không làm nhãn tự động "Bán chạy". | 04/12/2026 | Người dùng chốt | Q-20 |
| D-17 | "Cân kho" chính là kiểm kho (UC-5.6): đếm thực tế, điều chỉnh tồn, ghi chênh lệch kèm lý do. Báo cáo xuất–nhập–tồn theo kỳ là phần thêm, không bắt buộc. | 04/12/2026 | Người dùng chốt | Q-21 |
| D-18 | Flash sale: đặt vượt số suất còn lại thì **từ chối cả dòng**, báo "Chỉ còn N suất giá flash"; mã giảm giá và ưu đãi hạng **không** áp lên dòng flash (món thường trong cùng đơn vẫn áp); số suất flash tính riêng, giữ / trả như D-14, món có giới hạn số phần thì đặt flash cũng trừ số phần còn lại. | 04/12/2026 | Người dùng chốt | — |
| D-19 | Khách vãng lai **không** được đặt hàng, phải đăng nhập; giỏ vẫn dùng được khi chưa đăng nhập. | 04/12/2026 | Người dùng chốt | Q-05 |
| D-20 | Kho làm đủ: nhà cung cấp, nguyên liệu, định mức, phiếu nhập, kiểm kho (UC-5.4–5.6). | 04/12/2026 | Người dùng chốt | Q-06 |
| D-21 | Không bắt xác minh email khi đăng ký; đăng nhập Google có sẵn. (Đã thay bằng D-48.) | 04/12/2026 | Người dùng chốt | Q-11 |
| D-22 | Món có các nhóm lựa chọn, mỗi nhóm có số chọn tối thiểu / tối đa và phụ thu. | 04/12/2026 | Người dùng chốt | Q-15 |
| D-23 | Đánh giá: một đánh giá cho cả đơn, trong 7 ngày sau khi hoàn tất. **Hệ thống tự duyệt, không có người duyệt**: từ 3 sao và nhận xét không chứa từ cấm thì hiện ngay và trao thưởng; 1–2 sao hoặc chứa từ cấm thì chưa hiện, vào **danh sách đánh giá cần xử lý** của nhân viên (sửa bởi D-32: 1–2 sao vẫn hiện ngay, chỉ đánh giá chứa từ cấm mới chưa hiện). Nhân viên xử lý sau: cho hiện, giữ ẩn kèm lý do, liên hệ khách, ~~xoá khi khách đồng ý~~ (UC-4.9; sửa bởi D-39: nhân viên không xoá đánh giá, chỉ ẩn đánh giá vi phạm). Danh sách từ cấm do chủ tiệm cấu hình (UC-7.4). Đánh giá 1–2 sao vẫn được sửa, xoá, đánh giá lại (D-09). (Đánh giá lại sau khi nhân viên xử lý và quà đánh giá lại: xem D-29. Kiểm tra từ cấm trước khi gửi: xem D-30. Hạn 7 ngày và chỉ đánh giá 1–2 sao được sửa: xem D-31.) | 04/12/2026 | Người dùng chốt | Q-19 |
| D-24 | Xử lý sự cố là sổ sự cố gắn với đơn: giao thất bại, sai / thiếu món, món lỗi, khách bom hàng, tiền về cho đơn đã huỷ; nhân viên tạo ticket trên tài khoản khách, khách theo dõi được; có bước kiểm tra sự cố đúng / sai; trạng thái Mới → Đang xử lý → (Chờ chuyển tiền) → Đã giải quyết / Từ chối; xử lý bằng hoàn tiền, giao bù, tặng mã. (Cách xử lý theo từng loại: D-42.) | 04/12/2026 | Người dùng chốt | Q-22 |
| D-25 | Người giao hàng: tối đa 3 đơn cùng lúc; nhắc nộp tiền khi giữ quá 2.000.000đ; giao lại tối đa 2 lần; khách bom hàng từ 2 lần thì bắt trả trước. Các con số là tham số cấu hình (D-27). | 04/12/2026 | Người dùng chốt | Q-23 |
| D-26 | Phiếu nhập, phiếu kiểm kho **không** có bước "Nháp → chủ tiệm xác nhận": lưu là cộng / điều chỉnh tồn ngay. (Đã thay bằng D-43: các thay đổi kho do nhân viên kho lập phải chờ chủ tiệm duyệt.) | 04/12/2026 | Người dùng chốt | Q-24 |
| D-27 | Mọi con số chính sách là **tham số cấu hình** trong UC-7.4, chủ tiệm sửa được trên hệ thống; nhóm chỉnh số thật sau. Giá trị mặc định: giờ nhận đơn 10:30–04:00; phí giao 15.000đ mỗi khu vực; thưởng đánh giá theo giá trị đơn 10.000đ = 1 điểm, cách cố định 10 điểm mỗi đánh giá, không tặng mã kèm; hoàn tiền sự cố bằng điểm 1 điểm = 1.000đ, nhân viên chọn hình thức hoàn theo yêu cầu của khách; nhân viên tặng / nâng cấp mã tối đa 50.000đ mỗi lần, 5 lần mỗi tháng, vượt mức thì chủ tiệm làm. | 04/12/2026 | Người dùng chốt (con số do BA đề xuất) | Q-12, Q-25, Q-26, Q-27 |
| D-28 | Bán tại quầy: tài khoản khách **chỉ dùng để tích điểm**. Đơn quầy gắn tài khoản được cộng điểm theo cách tính chủ tiệm chọn ở UC-7.4 (theo giá trị đơn, hoặc số điểm cố định mỗi đơn), không cần đánh giá. Ở quầy **không áp** khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm (bán theo giá niêm yết) để tránh gian lận. Khách muốn dùng ưu đãi hoặc đổi điểm lấy quà thì tự đặt trên website với hình thức "Tại quán (lấy tại quầy)" (D-11). Đơn quầy vẫn không đánh giá; đơn sàn không tích điểm. | 05/12/2026 | Người dùng chốt | Một phần D-09, D-11 |
| D-29 | Đánh giá lại để nhận quà: đánh giá 1–2 sao vào danh sách để nhân viên xử lý (vẫn hiện trên web, D-32). Nhân viên liên hệ, giải quyết vấn đề, mời khách đánh giá lại và đề xuất quà. Khách **đồng ý** đánh giá lại thì bản mới đi qua hệ thống tự duyệt (D-23); đạt **3–5 sao và không chứa từ cấm** thì hiện và khách nhận quà đánh giá lại. Quà có **2 cách, chủ tiệm chọn ở UC-7.4**: (1) mã / điểm nhân viên tặng hoặc nâng cấp lúc xử lý (UC-4.8), giữ ở trạng thái "Chờ đánh giá lại" đến khi đánh giá lại được duyệt; (2) mức thưởng riêng cho đánh giá lại (điểm, mã kèm tuỳ chọn). Khách **không đồng ý** thì đánh giá vẫn hiện như cũ, không quà, để bảo đảm minh bạch. Mỗi đơn vẫn chỉ nhận thưởng một lần (D-09). Giá trị mặc định đề xuất: cách (1); mức riêng 10 điểm, không kèm mã (D-27). | 05/12/2026 | Người dùng chốt (mặc định do BA đề xuất) | Một phần D-09, D-23 |
| D-30 | Kiểm tra từ cấm **trước khi gửi** đánh giá (UC-4.1) và khi sửa (UC-4.2): có từ cấm thì chưa gửi, hệ thống tô sáng đúng từ bị vướng và cho khách chọn "Sửa lại" (để hiện ngay, nhận thưởng) hoặc "Vẫn gửi" (vào danh sách cần xử lý, chưa thưởng đến khi tiệm cho hiện). Khối chính sách thưởng có lưu ý "Nhận xét chứa từ ngữ không phù hợp sẽ được tiệm xem lại trước khi hiện". **Không công khai** cả danh sách từ cấm. So khớp theo **nguyên từ**, không phân biệt chữ hoa, chữ thường, tránh chặn nhầm. | 05/12/2026 | Người dùng chốt (BA đề xuất) | Một phần D-23 |
| D-31 | Chỉ **đánh giá xấu (1–2 sao)** được sửa, xoá hoặc đánh giá lại, và chỉ trong **7 ngày kể từ khi gửi đánh giá** (tham số cấu hình, mặc định 7 ngày). **Đánh giá tốt (từ 3 sao)** không được sửa, xoá hay đánh giá lại, kể cả khi bị giữ ẩn do từ cấm (khách đã được báo trước khi gửi, D-30). Quá hạn thì đánh giá 1–2 sao giữ nguyên. | 05/12/2026 | Người dùng chốt (mốc tính hạn do BA đề xuất) | Một phần D-09, D-23 |
| D-32 | Đánh giá **1–2 sao** không chứa từ cấm được **hiện ngay** trên web để minh bạch (không thưởng), đồng thời vào danh sách cần xử lý để nhân viên liên hệ. Khách không đồng ý đánh giá lại thì đánh giá vẫn hiện như cũ; khách đánh giá lại thì bản mới hiện thay bản cũ. Chỉ đánh giá chứa từ cấm (khách chọn "Vẫn gửi", D-30) mới chưa hiện cho đến khi nhân viên xem lại. | 05/12/2026 | Người dùng chốt | Một phần D-23, D-29 |
| D-33 | Đăng nhập bằng mật khẩu (UC-1.2): sai mật khẩu thì báo lỗi và **quay lại màn đăng nhập**, luồng không kết thúc. Sai **5 lần liên tiếp** thì **khoá đăng nhập bằng mật khẩu** của tài khoản đó và **gửi email cảnh báo cho chủ tài khoản**, kèm liên kết "Đây là tôi, mở khoá". Chủ tài khoản bấm liên kết để xác nhận thì mở khoá. Đặt lại mật khẩu qua email (UC-1.4) cũng mở khoá. Đăng nhập Google vẫn dùng được trong lúc bị khoá. Vẫn giữ captcha sau 3 lần sai, và khoá tạm theo địa chỉ IP (20 lần sai trong 15 phút) để chống dò mật khẩu. Liên kết mở khoá có hạn **30 phút**, dùng một lần. Các con số là tham số cấu hình (D-27). | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt (hạn liên kết do BA đề xuất) | Luật khoá tạm 15 phút theo email ở UC-1.2 |
| D-34 | Đăng nhập và đăng ký bằng Google giữ **một use case** (UC-1.3). Sơ đồ hoạt động HĐ-1.3 có 2 nhánh: email Google đã có tài khoản thì đăng nhập (liên kết nếu chưa); chưa có thì tạo tài khoản mới. Vẽ thêm HĐ-1.2 (đăng nhập bằng mật khẩu). | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-35 | Thư biên nhận thanh toán (UC-2.8) gửi cho khách, **đồng thời gửi một bản sao cho chủ tiệm**; khách không thấy địa chỉ của chủ tiệm (bản sao ẩn). Tài liệu không dùng chữ viết tắt "BCC". | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-36 | **Không dùng tác nhân "Bộ lập lịch"** (hay "Hệ thống tự chạy"): tác nhân chỉ là người hoặc hệ thống bên ngoài. Việc chạy theo thời gian ghi ở phần điều kiện kích hoạt trong đặc tả, vẽ thành use case «extend» của use case chính: "Tự huỷ đơn quá hạn thanh toán" mở rộng UC-2.14; "Sao lưu theo lịch" mở rộng UC-7.7. | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-37 | **Gộp "Nhận thông báo trạng thái đơn"** (mã cũ UC-2.11) **vào UC-2.12** (Theo dõi trạng thái đơn): khách theo dõi đơn qua 2 kênh, xem trên trang đơn và nhận email khi trạng thái đổi. Mã UC-2.11 cũ giữ trong danh sách, ghi "đã gộp"; từ D-61 thì bỏ hẳn và đánh số lại. | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-38 | Tác nhân ở QT-7: UC-7.2 (Thêm role) **chỉ có Chủ tiệm**; Người giao hàng là vai trò được gán, không phải tác nhân. UC-7.3 (Quản lý khách hàng) thêm **Nhân viên**: chỉ xem, tìm khách; chỉ chủ tiệm khoá / mở khoá. UC-7.9 đổi tên thành **"Phản hồi dữ liệu qua API"**: ứng dụng ngoài gửi yêu cầu, hệ thống phản hồi. UC-7.8 nối thêm tác nhân **Ứng dụng ngoài** (dùng khoá được cấp). | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-39 | **Nhân viên không được xoá đánh giá**, kể cả đánh giá xấu; chỉ được **ẩn đánh giá vi phạm** (chứa từ cấm hoặc nội dung vi phạm), kèm lý do. Bỏ thao tác "xoá khi khách đồng ý" ở UC-4.9. Khách vẫn tự xoá được đánh giá 1–2 sao của mình trong hạn (UC-4.2, D-31). | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | Một phần D-23 |
| D-40 | Đánh giá (UC-4.1): chọn 1–2 sao **không còn bước gợi ý "liên hệ nhân viên trước khi đánh giá"**; hệ thống chỉ báo đánh giá 1–2 sao không nhận thưởng rồi gửi như bình thường. Việc liên hệ khách làm sau ở UC-4.9. | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-41 | Gửi liên hệ (UC-4.4): lưu tin xong thì **gửi email xác nhận** "Tiệm đã nhận liên hệ của bạn" tới email người gửi, qua Gmail. Ở quy trình QT-4, gửi liên hệ là một nhánh tuỳ chọn (khách có thể không liên hệ). | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-42 | Xử lý sự cố (UC-4.10) **chia theo loại**, mỗi loại một cách xử lý: (1) **Giao thất bại / khách bom hàng**: nhân viên liên hệ khách; khách vẫn nhận thì giao lại (UC-2.19, tối đa 2 lần); không liên lạc được hoặc khách từ chối thì huỷ đơn và **ghi 1 lần bom hàng** vào tài khoản; từ 2 lần trở lên thì lần sau khách phải trả trước (D-25); đơn đã trả tiền thì hoàn. (2) **Sai / thiếu món**: giao bù hoặc hoàn phần thiếu. (3) **Món lỗi / khách trả hàng (hoàn trả)**: kiểm tra (ảnh khách gửi), hoàn tiền hoặc giao bù. (4) **Tiền về cho đơn đã huỷ**: hoàn tiền. Mọi loại đều qua bước kiểm tra đúng / sai trước. | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt (cách xử lý bom hàng do BA đề xuất) | Bổ sung D-24 |
| D-43 | Kho theo kiểu **yêu cầu – chủ tiệm duyệt**: nhân viên kho tạo yêu cầu cho mỗi thay đổi gồm **yêu cầu nhập hàng**, **phiếu nhập**, **sửa định mức nguyên liệu của món**, **điều chỉnh tồn khi kiểm kho có lệch**; chủ tiệm duyệt hoặc từ chối (kèm lý do); **chỉ khi duyệt** hệ thống mới đổi số liệu (cộng tồn, giá vốn, định mức, tồn). Chủ tiệm tự lập thì không cần duyệt. Đổi giá món do chủ tiệm tự làm (UC-5.1, UC-5.7) nên không qua duyệt. Thêm UC-5.8 Tạo yêu cầu nhập hàng, UC-5.9 Duyệt yêu cầu thay đổi kho. HĐQT-5: gộp bước khai báo dữ liệu, thêm bước yêu cầu nhập hàng, thêm cổng "có đơn hoàn tất" trước bước trừ nguyên liệu, cảnh báo tồn thấp quay về yêu cầu nhập hàng. | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | D-26 |
| D-44 | Xử lý đơn (UC-2.14): đơn chuyển khoản **chưa nhận được tiền** thì nhân viên **gọi khách xác nhận**; khách nói đã chuyển thì đối chiếu và xác nhận giao dịch (UC-2.15) rồi xử lý tiếp; khách không chuyển hoặc không liên lạc được thì huỷ đơn. **Giao thất bại** luôn sang xử lý đơn giao thất bại (UC-2.19) và mở sự cố (UC-4.10). | 06/12/2026 | Nhận xét nhóm (Dat.pdf, Bao-cao-phan-tich-QT1-QT7-1.pdf); người dùng chốt | — |
| D-45 | Liên kết Google vào tài khoản đã đăng ký tay (UC-1.3): **giữ nguyên mật khẩu**, gửi email báo "Tài khoản của bạn vừa được liên kết với Google" cho chủ tài khoản (bỏ quy tắc xoá mật khẩu cũ vì D-21 không xác minh email). | 06/12/2026 | Đề xuất rà QT-1; người dùng chốt | — |
| D-46 | Quên mật khẩu (UC-1.4) dùng cho **mọi người có tài khoản**. HĐ-1.4 tách **mã sai còn lượt / sai đủ 5 lần / mã hết hạn**; sai đủ 5 lần hoặc hết hạn thì bấm **"Gửi lại mã" và nhập lại captcha**. Email không có tài khoản hoặc tài khoản bị chủ tiệm khoá thì **luồng kết thúc** sau câu báo chung (không lộ email). | 06/12/2026 | Nhận xét nhóm (Dat.pdf trang 17); người dùng chốt | — |
| D-47 | QT-1: có nhánh **captcha sai** (UC-1.2, UC-1.4) quay lại bước nhập, không tính là lần sai mật khẩu. **Số điện thoại bắt buộc** (UC-1.1, UC-1.6), trừ tài khoản tạo từ Google chưa thêm số. Thẻ **Thành viên** chỉ cho khách hàng. Báo "email đã đăng ký" ở trang đăng ký là **ngoại lệ có chủ ý** của quy tắc không lộ email. Bổ sung TT-1.1, TT-1.4, HĐ-1.6; UC-1.5 theo mẫu HĐ-MAU / TT-MAU. | 06/12/2026 | Đề xuất rà QT-1; người dùng chốt | — |
| D-48 | Đăng ký bằng email và mật khẩu (UC-1.1) **bắt buộc xác minh email**, thay D-21. Khách gửi form đăng ký thì hệ thống chỉ lưu **yêu cầu đăng ký chờ kích hoạt** và gửi thư có liên kết kích hoạt qua Gmail; **tài khoản chỉ được tạo khi khách bấm liên kết**, rồi đăng nhập luôn, gộp giỏ hàng, về trang đang xem dở. Liên kết hạn **24 giờ**, dùng một lần; gửi lại thư cách nhau ít nhất **60 giây**, tối đa **5 thư mỗi giờ** cho mỗi email. Chưa kích hoạt thì email chưa có tài khoản: đăng ký lại được, đăng nhập bằng mật khẩu và quên mật khẩu xử lý như email chưa đăng ký. Email đã có tài khoản (kể cả tạo bằng Google) thì liên kết hết hiệu lực. Đăng ký bằng Google (UC-1.3) không cần thư kích hoạt vì Google đã xác minh email. Các con số là tham số cấu hình (D-27). (Phần "đăng nhập luôn, gộp giỏ hàng, về trang đang xem dở" sau khi bấm liên kết đã thay bằng D-49.) | 06/12/2026 | Người dùng chốt (chọn cách bắt buộc xác minh); cách tạo tài khoản khi bấm liên kết và các con số do BA đề xuất | D-21 |
| D-49 | QT-1: trang **Đăng ký, Đăng nhập, Quên mật khẩu** chỉ hiện form cho người **chưa đăng nhập**. Đang đăng nhập mà mở các trang này thì không hiện form, báo đang đăng nhập (kèm email), có nút "Đăng xuất" (đăng xuất rồi mở lại đúng trang đó) và "Về trang chủ"; menu khi đã đăng nhập không có nút Đăng ký / Đăng nhập. Muốn tạo hoặc dùng tài khoản khác thì đăng xuất trước. **Bấm liên kết kích hoạt (UC-1.1) không tự đăng nhập** (sửa D-48): hệ thống tạo tài khoản rồi chuyển tới trang Đăng nhập (điền sẵn email), báo "Đã kích hoạt tài khoản. Bạn hãy đăng nhập."; giỏ hàng gộp khi đăng nhập (UC-1.2). Nhờ vậy không cần xử lý riêng trường hợp trình duyệt đang đăng nhập tài khoản khác lúc bấm liên kết (trang Đăng nhập tự mời đăng xuất). **Email chưa có tài khoản (UC-1.2)** cũng được đếm lần sai; sai 5 lần liên tiếp thì báo khoá y như email có tài khoản, chỉ không gửi thư; khoá này chỉ chặn đăng nhập bằng mật khẩu, **không chặn đăng ký**; không tự hết (giống D-33), và khi email đó được tạo tài khoản (UC-1.1, UC-1.3) thì bộ đếm và khoá được xoá, đăng nhập được ngay, không cần thư mở khoá. Đăng nhập vào trang quản trị chỉ hiện các mục theo quyền được cấp. | 07/12/2026 | Rà bản sửa QT-1 của thành viên nhóm; người dùng chốt | — |
| D-50 | **QT-1 Tài khoản và truy cập đã chốt.** Không sửa nội dung QT-1 (luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case; gồm UC-1.1 → UC-1.7, HĐQT-1, SĐUC-QT1, các HĐ / TT của QT-1). Chỉ được nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh để bớt đường cắt, nhãn đè, không đổi nội dung. Muốn đổi nội dung phải được người chốt đồng ý và ghi D-xx mới mở khoá. | 07/12/2026 | Người dùng chốt | — |
| D-51 | UC-3.3: bước "Kiểm tra chữ ký" đổi thành **"Xác thực đơn từ sàn"**: mỗi đơn sàn gửi tới phải kèm bằng chứng do chính sàn gửi, để chặn đơn giả gửi vào địa chỉ nhận đơn (webhook) của tiệm. Mỗi sàn xác thực theo cách riêng, nằm trong bộ kết nối của sàn đó: **sàn giả lập** (bản đồ án, D-06) ký nội dung đơn bằng HMAC-SHA256 với khoá bí mật dùng chung, gửi chữ ký trong header, tiệm tính lại và so khớp (đơn bị sửa giữa đường cũng không khớp); **GrabFood** dùng mã truy cập: tiệm cấp mã định danh và mật khẩu cho Grab, Grab xin mã truy cập (token) từ tiệm rồi gửi kèm mỗi đơn, tiệm kiểm tra mã; **ShopeeFood** qua phần mềm trung gian (như Sapo), xác thực theo quy định của phần mềm đó. Xác thực thất bại thì từ chối đơn, ghi nhật ký, báo lỗi cho sàn. Cách làm thật của Grab / ShopeeFood lấy theo tài liệu đối tác khi được cấp quyền. | 07/12/2026 | Nhận xét nhóm (Bao-cao-phan-tich-QT1-QT7-1.pdf trang 64: "tìm hiểu về chữ ký ở sàn"); người dùng chốt (BA đề xuất theo SDK GrabFood) | Q-28 |
| D-52 | Bán tại quầy (UC-3.1): số điện thoại chỉ để **tiện tìm tài khoản ở quầy**; mọi ưu đãi, điểm, hạng, lịch sử vẫn theo tài khoản email. Nhân viên tìm tài khoản **khách hàng** theo số điện thoại: không tìm thấy, tài khoản chưa nhập số điện thoại (vd tạo từ Google) hoặc bị khoá thì **bán như khách lẻ, không cộng điểm**; nhiều tài khoản trùng số thì hệ thống hiện danh sách tên và email che bớt để khách chỉ đúng tài khoản của mình. Số điện thoại không được xác minh, không bắt buộc duy nhất (giữ QT-1 như đã chốt, D-47, D-50); điểm có thể gắn nhầm tài khoản, chấp nhận vì ở quầy chỉ cộng điểm, không dùng điểm hay ưu đãi (D-28). Xác minh số điện thoại qua SMS và cấm trùng số để làm sau (Q-30). | 07/12/2026 | Người dùng chốt | — |
| D-53 | **QT-3 Bán tại quầy và kênh sàn đã chốt.** Không sửa nội dung QT-3 (luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case; gồm UC-3.1 → UC-3.3, HĐQT-3, SĐUC-QT3, HĐ-3.1, HĐ-3.2, HĐ-3.3, TT-3.1, TT-3.3). Chỉ được nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh để bớt đường cắt, nhãn đè, không đổi nội dung. Muốn đổi nội dung phải được người chốt đồng ý và ghi D-xx mới mở khoá. Bản chốt gồm D-51 (xác thực đơn từ sàn), D-52 (số điện thoại ở quầy) và các chỗ sửa cho khớp: UC-3.2 đối chiếu với đơn đã ghi; UC-3.3 thêm "Đã giao tài xế" → Hoàn tất, trừ kho và nhánh sàn huỷ đơn. | 07/12/2026 | Người dùng chốt | — |
| D-54 | Rà nhận xét QT-2 (Dat.pdf): (1) Đặt hàng (UC-2.3): khách **chưa có tài khoản** thì đăng ký, bấm liên kết kích hoạt trong thư, đăng nhập (theo D-48, D-49), rồi bấm Thanh toán lại; **món vừa hết** khi đặt thì quay lại giỏ để sửa, không kết thúc luồng. (2) Việc khách bấm **"Tôi đã chuyển khoản"** chỉ thuộc UC-2.5; UC-2.15 bắt đầu từ đơn "chờ kiểm tra tiền" hoặc giao dịch chưa khớp, không có tác nhân Khách hàng. (3) UC-2.12: trang đơn **tự làm mới** khi tiền về là việc của hệ thống, không phải khách cập nhật; bỏ khỏi sơ đồ use case, ghi trong đặc tả. (4) UC-2.17: **Người giao hàng không là tác nhân** của Phân công người giao (chỉ nhận đơn ở UC-2.18), cùng nguyên tắc D-38. (5) Q-29 (cách tích hợp SePay) giữ mở, làm sau, không chặn việc chốt QT-2. | 07/12/2026 | Nhận xét nhóm (Dat.pdf trang 32, 37, 42, 53); người dùng chốt | — |
| D-55 | Rà nhận xét QT-7 (Dat.pdf): (1) Sơ đồ hoạt động **ghi câu hỏi trong mỗi hình thoi** (lấy từ dòng `R…?` trong MD), nhánh vẫn ghi câu trả lời; áp dụng cho mọi sơ đồ hoạt động, riêng QT-1, QT-3 đã chốt chỉ vẽ lại khi người chốt đồng ý. (2) UC-7.2 đổi tên **"Gán vai trò"** (thay "Thêm role"): chủ tiệm chọn 1 trong 4 vai trò D-12 ở form nhân viên, không tạo vai trò mới. (3) **Sao lưu, khôi phục do Người vận hành máy chủ** (chủ tiệm hoặc người quản lý hosting) làm bằng lệnh; lịch sao lưu đặt trên máy chủ, mặc định đề xuất 03:00 mỗi ngày. (4) Xuất CSV (UC-7.10) là use case riêng, gọi từ trang Đơn hàng, Sản phẩm, Thống kê; khoảng ngày tối đa **366 ngày** như UC-7.5. (5) UC-7.8: Ứng dụng ngoài nối với "Quản lý khoá API" (nhận khoá được cấp) và "Dùng khoá gọi API" (UC-7.9); khoá sắp / đã hết hạn được đánh dấu, hết hạn thì tạo khoá mới, không gia hạn. (6) UC-7.6: Nhân viên là tác nhân làm thao tác được ghi nhật ký, không xem nhật ký. (7) UC-7.11 tự cập nhật số liệu mỗi 60 giây. (8) UC-7.1 thêm Nhân viên kho vào ô vai trò. | 07/12/2026 | Nhận xét nhóm (Dat.pdf trang 109–123); người dùng chốt | — |
| D-56 | Rà nhận xét QT-6 (Bao-cao-phan-tich-QT1-QT7-1.pdf): (1) HĐQT-6 **gộp** bước tạo khuyến mãi, mã, hạng và mở flash sale thành một bước (UC-6.1–6.4). (2) Chia sẻ món lên Facebook là việc khách **làm nếu muốn**, không ghi như bước bắt buộc; **bỏ use case "Chia sẻ món lên Facebook"** (mã cũ UC-6.7), bỏ tác nhân Facebook (lúc đó giữ mã, ghi "đã bỏ"; từ D-61 thì đánh số lại). (3) SĐUC-QT6: Khách hàng kế thừa Khách vãng lai (nên cũng xem được trang thông tin). (4) UC-6.5: chủ tiệm **trả lời bình luận**; bình luận xử lý **như đánh giá** (D-39): chủ tiệm không xoá bình luận của khách, chỉ ẩn bình luận vi phạm kèm lý do; khách **tự sửa, xoá bình luận của mình** (UC-4.5). | 07/12/2026 | Nhận xét nhóm (Bao-cao-phan-tich-QT1-QT7-1.pdf trang 99, 100, 107, 109); người dùng chốt (gộp A1, A2) | — |
| D-57 | Rà nhận xét QT-5 (Bao-cao-phan-tich-QT1-QT7-1.pdf): (1) UC-5.4: **mọi** thêm / sửa / xoá nhà cung cấp, nguyên liệu, định mức do nhân viên kho làm đều gửi chủ tiệm duyệt (UC-5.9), không riêng định mức (mở rộng D-43); chủ tiệm tự làm thì lưu ngay. (2) **"Tạm hết" do hệ thống tự bật / tắt** theo tồn: một nguyên liệu trong định mức không đủ cho một phần thì món tự chuyển "Tạm hết"; nhập hàng, kiểm kho được duyệt làm tồn đủ lại thì tự về "Đang bán"; món chưa khai báo định mức thì không tự chuyển. Không ai bật tay; **bỏ tác nhân Nhân viên khỏi QT-5** (UC-5.1, SĐUC-QT5). (3) UC-5.3: đổi tên bước "Kiểm tra cây không vòng tròn" thành **"Kiểm tra danh mục cha hợp lệ"** (không chọn chính nó hoặc danh mục con, cháu của nó). | 07/12/2026 | Nhận xét nhóm (Bao-cao-phan-tich-QT1-QT7-1.pdf trang 88, 89, 90, 94); người dùng chốt (1b, 2a) | — |
| D-58 | Sơ đồ use case UC-6.5 lấy theo bản sửa QT-6 của thành viên nhóm: khách có hai use case riêng **"Bình luận dưới bài (UC-4.5)"** và **"Sửa / xoá bình luận của mình"**, cả hai «include» **"Kiểm tra chống spam"**; chủ tiệm có "Quản lý tin tức" (thêm / sửa bài «extend»), "Trả lời bình luận" và **"Ẩn / hiện lại bình luận vi phạm (kèm lý do)"**. Bỏ thao tác chủ tiệm **xoá** bình luận trong bản của thành viên (trái D-39, D-56). Chưa đưa "Khoá quyền bình luận của tài khoản" và luật giới hạn số lần sửa bình luận: chờ nhóm đồng ý (đã chốt ở D-62). | 08/12/2026 | Bản sửa QT-6 của thành viên nhóm (QT-6-Khuyen-mai-va-noi-dung.docx); người dùng chốt | — |
| D-59 | Thêm **HĐ-4.5 Gửi, sửa, xoá bình luận** (dưới UC-4.5), lấy khung từ HĐ-6.5 trong bản sửa QT-6 của thành viên nhóm; đổi mã sang HĐ-4.5 vì sơ đồ tả việc của **khách**, thuộc UC-4.5. Chỉ giữ các nhánh đã có luật: gửi mới / sửa / xoá bình luận của mình, hỏi xác nhận trước khi xoá, sai độ dài (2–1.000 ký tự), gửi chưa đủ 30 giây. **Chưa lấy** các luật mới trong bản của thành viên (giới hạn số lần, thời hạn sửa; tiệm đã trả lời thì chỉ được xoá; chặn link, lặp, giới hạn số bình luận; kiểm tra từ cấm) — chờ nhóm bàn (Q-31; đã chốt ở D-62). | 08/12/2026 | Bản sửa QT-6 của thành viên nhóm (QT-6-Khuyen-mai-va-noi-dung.docx); người dùng chọn cách (b) | — |
| D-60 | Duyệt hết bản sửa QT-6 của thành viên nhóm, lấy thêm các điểm không đổi luật: (1) UC-6.4: Khách hàng **kế thừa** Khách vãng lai, bỏ đường Khách hàng – "Xem giá flash" thừa. (2) HĐQT-6: bước khách ghi rõ "xem tin tức, banner, trang thông tin (UC-4.5, 6.7)". (3) Đặc tả UC-6.5: tác nhân có Khách hàng (khớp sơ đồ D-58); điều kiện "khách đã đăng nhập khi bình luận"; luồng phụ trùng đường dẫn quay lại bước 2; luồng phụ bình luận sai độ dài / gửi quá nhanh (HĐ-4.5); các con số là tham số cấu hình (D-27). Không lấy: cổng "Muốn bình luận?" ở HĐQT-6, thao tác chủ tiệm xoá bình luận (D-39, D-56), các luật bình luận mới (Q-31). Cách đánh số "UC-6.7 Xem trang thông tin" của bản sửa được lấy sau đó, xem D-61. Chi tiết: docs/BA/report/nhan-xet-ban-sua-QT6.md. | 08/12/2026 | Bản sửa QT-6 của thành viên nhóm; người dùng yêu cầu duyệt hết | — |
| D-61 | **Bỏ quy tắc "giữ mã cũ, không đánh số lại"**: gộp hay bỏ use case thì đánh số lại cho liền trong quy trình; HĐ, TT, US, KT và tên file sơ đồ đổi theo; mã cũ → mã mới ghi ở mục 3. Áp dụng ngay: QT-2 bỏ mã UC-2.11 cũ (đã gộp vào Theo dõi trạng thái đơn, D-37), UC-2.12…2.21 cũ thành UC-2.11…2.20; QT-6 bỏ mã UC-6.7 cũ (Chia sẻ Facebook, đã bỏ ở D-56), UC-6.8 cũ (Xem trang thông tin) thành UC-6.7 như bản sửa của thành viên nhóm. Các quyết định cũ đã ghi theo mã mới. QT-1, QT-3 đã chốt: chỉ đổi mã tham chiếu tới QT-2 (UC-2.14, UC-2.16, TT-2.14), không đổi nội dung. | 08/12/2026 | Người dùng chốt (chọn đổi luôn quy tắc cho mọi quy trình) | Quy tắc QUY-TAC.md cũ, cách giữ mã ở D-37, D-56 |
| D-62 | Chốt Q-31, luật bình luận tin tức lấy theo bản sửa QT-6 của thành viên nhóm, làm **giống đánh giá**: (1) Bình luận 2–1.000 ký tự, **không chứa đường link**, cách nhau ít nhất 30 giây, **tối đa 5 bình luận mỗi bài, 20 mỗi ngày** (đã xoá vẫn tính), **không nhận bình luận trùng trong 10 phút**. (2) **Từ cấm** dùng chung danh sách với đánh giá: kiểm tra trước khi lưu, tô sáng từ bị vướng, khách chọn **"Sửa lại"** hoặc **"Vẫn gửi"** như D-30; "Vẫn gửi" thì lưu nhưng chưa hiện, vào danh sách chờ xem lại, **nhân viên** (hoặc chủ tiệm) cho hiện hoặc giữ ẩn kèm lý do, để tránh hệ thống chặn nhầm. Nhân viên thành tác nhân của UC-6.5 và QT-6. (3) Khách **sửa tối đa 3 lần trong 24 giờ** kể từ khi gửi; **tiệm đã trả lời thì chỉ xoá được**; bản sửa hiện nhãn **"(đã sửa)"**; giữ dấu vết sửa, xoá. (4) Chủ tiệm **khoá / mở quyền bình luận** của tài khoản spam, kèm lý do; khách bị khoá không gửi, sửa được nhưng vẫn xoá được bình luận của mình và vẫn mua hàng; không có thời hạn khoá, chủ tiệm mở khi muốn. (5) Các con số là tham số cấu hình ở UC-7.4 (D-27). Không thêm sơ đồ tuần tự: như đánh giá (UC-4.1, 4.2), chỉ ghi một bảng bình luận. | 08/12/2026 | Người dùng chốt Q-31 (BA đề xuất phần khoá không thời hạn, khách bị khoá vẫn xoá được) | Q-31 |
| D-63 | **QT-6 Khuyến mãi và nội dung đã chốt.** Không sửa nội dung QT-6 (luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case; gồm UC-6.1 → UC-6.7, HĐQT-6, SĐUC-QT6, HĐ-6.4, TT-6.4). Chỉ được nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh để bớt đường cắt, nhãn đè, không đổi nội dung. Muốn đổi nội dung phải được người chốt đồng ý và ghi D-xx mới mở khoá. Bản chốt gồm D-56 (rà nhận xét QT-6), D-58, D-60 (lấy bản sửa của thành viên nhóm), D-61 (UC-6.7 Xem trang thông tin), D-62 (luật bình luận, Nhân viên duyệt bình luận, khoá quyền bình luận). Luật bình luận phía khách nằm ở UC-4.5, HĐ-4.5 (QT-4, chưa chốt); sửa các luật đó mà làm lệch UC-6.5 thì cũng phải mở khoá QT-6. | 08/12/2026 | Người dùng chốt | — |
| D-64 | **Mở khoá QT-6 (D-63) cho một chỗ rồi chốt lại:** UC-6.5 cho **Nhân viên trả lời bình luận** (trước chỉ chủ tiệm); chủ tiệm vẫn trả lời được vì kế thừa Nhân viên. Câu trả lời ghi tên tiệm, 2–1.000 ký tự. Khoá / mở quyền bình luận vẫn chỉ chủ tiệm. Sửa xong QT-6 chốt lại như D-63. | 08/12/2026 | Người dùng (người chốt QT-6) yêu cầu | Một phần D-62, D-63 |
| D-65 | **Mở khoá QT-6 (D-63) để sửa chỗ lệch giữa phần tổng và các use case con, rồi chốt lại:** (1) SĐUC-QT6 nối đủ tác nhân như sơ đồ con: Khách hàng – UC-6.1, 6.2, 6.4, 6.5, 6.6; Khách vãng lai – UC-6.4 (xem giá flash), 6.7; Chủ tiệm – UC-6.7 (sửa nội dung trang). (2) HĐQT-6: mã hết lượt lúc đặt thì báo "Hãy gỡ mã rồi đặt lại", chưa tạo đơn, quay lại bước đặt hàng (khớp UC-2.3, UC-6.2; trước ghi sai là tự bỏ mã rồi tạo đơn); thêm bước nhân viên duyệt, trả lời bình luận (UC-6.5) vì Nhân viên là tác nhân của QT-6; bước khách xem ghi thêm UC-6.6. (3) Đặc tả UC-6.1, 6.4, 6.6 ghi tác nhân khớp sơ đồ use case con. | 08/12/2026 | Người dùng (người chốt QT-6) yêu cầu rà lệch | Một phần D-63 |
| D-66 | **Mở khoá QT-1 (D-50) để sửa chỗ lệch quanh đăng nhập Google, rồi chốt lại.** **Chỉ khách hàng đăng nhập / đăng ký bằng Google** (UC-1.3); tài khoản nội bộ (nhân viên, nhân viên kho, người giao hàng, chủ tiệm) do chủ tiệm cấp, chỉ đăng nhập bằng mật khẩu; email Google trùng tài khoản nội bộ thì báo "Tài khoản nội bộ hãy đăng nhập bằng mật khẩu.", không liên kết. Sửa cho khớp: SĐUC-QT1 nối Khách vãng lai (Khách hàng kế thừa) và Gmail vào UC-1.3, bỏ «extend» từ UC-1.1, UC-1.2; HĐQT-1 thêm đăng ký bằng Google, nhánh Google kiểm tra tài khoản bị khoá / nội bộ rồi về trang khách; sửa hồ sơ, đổi mật khẩu (UC-1.6) là việc của mọi người dùng; HĐ-1.3, đặc tả UC-1.3, TT-1.3 thêm nhánh tài khoản nội bộ. | 08/12/2026 | Người dùng (người chốt QT-1) đồng ý mở khoá, chọn chỉ khách đăng nhập Google | Một phần D-34, D-50 |
| D-67 | **Mở khoá QT-3 (D-53) để sửa 5 chỗ lệch giữa sơ đồ tổng và use case con, rồi chốt lại.** HĐQT-3: ghi tay đơn sàn trùng mã thì báo, giữ đơn đang soạn và quay lại cho nhân viên sửa (như HĐ-3.1), không kết thúc; nhánh không gắn được tài khoản ghi rõ "Không tìm thấy / bị khoá / không tích điểm". UC-3.3: sàn huỷ đơn "tại bước 8–9 (trước khi tài xế lấy món)", không phải 8–10. HĐ-3.2: số lệch mà chủ tiệm giữ nguyên thì kiểm tra, ghi tay đơn còn thiếu (UC-3.1). Tác nhân sàn thống nhất tên "Hệ thống sàn (GrabFood, ShopeeFood)". | 08/12/2026 | Người dùng (người chốt QT-3) đồng ý mở khoá, sửa cả 5 chỗ | Một phần D-53 |
| D-68 | **Mở khoá QT-6 (D-63), chuyển cả phần tin tức và bình luận sang QT-4, rồi chốt lại**, theo bản sửa QT-6 lần 2 của thành viên nhóm. UC-6.5 Tạo tin tức và duyệt bình luận thành **UC-4.11 Quản lý tin tức và bình luận**, nội dung giữ nguyên (chủ tiệm đăng tin; nhân viên duyệt, trả lời, ẩn / hiện bình luận; chủ tiệm khoá quyền bình luận), đặt cạnh UC-4.5 (khách bình luận) và UC-4.9 (xử lý đánh giá) vì bình luận xử lý như đánh giá. QT-6 đánh số lại: UC-6.6 Quản lý banner và giao diện thành UC-6.5, UC-6.7 Xem trang thông tin thành UC-6.6; QT-6 không còn tác nhân Nhân viên; HĐQT-6 bỏ bước duyệt bình luận. HĐQT-4, SĐUC-QT4 thêm UC-4.11. Lấy ý của bản sửa, không lấy hai hình HĐQT-6, SĐUC-QT6 của bản sửa vì vẽ từ bản trước D-65. Mã trong D-58 → D-65 là mã lúc đó, đọc theo bảng đổi mã lần 3. | 08/12/2026 | Người dùng (người chốt QT-6) đồng ý theo đề xuất của thành viên nhóm | Một phần D-63, D-64, D-65 |
| D-69 | Lấy 7 điểm từ bản sửa QT-7 của thành viên nhóm (QT7_FINAL.docx), giữ cấu trúc QT-7 hiện tại: (1) UC-7.10: **chống CSV Injection**, ô văn bản bắt đầu bằng =, +, -, @ được thêm dấu ' phía trước; không xuất mật khẩu, mã xác thực, khoá API. (2) UC-7.9: dữ liệu đơn trả qua API **không có thông tin cá nhân khách** (tên, số điện thoại, email, địa chỉ chi tiết, ghi chú); chỉ nhận GET (khác thì 405); tham số sai 400; không có món / đơn 404. (3) UC-7.7: mỗi lúc chỉ một tác vụ sao lưu / khôi phục, **không chạy chồng**; khôi phục chạy trong **chế độ bảo trì** (tạm ngưng ghi), lỗi thì giữ bảo trì. (4) UC-7.5: ghi **công thức** doanh thu, tỉ lệ huỷ, giá vốn, lãi gộp; lỗi tải số liệu thì báo lỗi, không hiện 0. (5) UC-7.6: không ghi mật khẩu, mã xác thực, khoá API gốc vào nhật ký. (6) UC-7.3: nhân viên thấy email che bớt (như UC-3.1), không thấy tổng chi tiêu, liên kết Google. (7) UC-7.11: mỗi vai trò thấy ô riêng; thêm tác nhân **Nhân viên kho** (chỉ ô nguyên liệu dưới mức). Không lấy: gộp UC-7.1–7.2, HĐQT-7 dạng chung, vẽ HĐ + TT cho mọi use case, đặc tả chung chung, chủ tiệm sao lưu trên web, bỏ đường Ứng dụng ngoài – UC-7.8. | 08/12/2026 | Bản sửa của thành viên nhóm; người dùng chọn lấy 7 điểm | Một phần D-55 |
| D-70 | **Sơ đồ tuần tự và sơ đồ lớp.** (1) Không vẽ tuần tự cho mọi use case; giữ quy tắc QUY-TAC mục 2 (gọi hệ thống ngoài hoặc ghi nhiều bảng trong một lần thì có TT; thêm / sửa / xoá đơn giản dùng TT-MAU). Rà 7 QT theo quy tắc đó, **thêm 13 sơ đồ tuần tự**: TT-2.8, TT-2.13, TT-2.18, TT-2.19, TT-4.1, TT-4.4, TT-4.7, TT-4.8, TT-4.9, TT-5.5, TT-5.7, TT-5.9, TT-7.7; kèm **4 sơ đồ hoạt động** còn thiếu: HĐ-2.8, HĐ-2.13, HĐ-4.4, HĐ-4.7. Tổng 30 sơ đồ tuần tự. Không đổi luồng hay quy tắc; riêng đặc tả UC-2.13 bước 3 ghi thêm "trả suất món" cho khớp D-14. UC-2.16, UC-4.2, UC-4.10, UC-5.6, UC-5.8 để tuỳ chọn, vẽ nếu còn thời gian. Không đụng QT-1, QT-3, QT-6 (đã chốt). (2) **Thêm bước sơ đồ lớp** vào quy trình D-07, sau sơ đồ tuần tự: **một sơ đồ lớp cho toàn hệ thống**; lớp thực thể lấy theo các bảng `tblXxx` trong sơ đồ tuần tự, phương thức lấy từ thông điệp của sơ đồ tuần tự để hai loại sơ đồ khớp nhau; quá đông thì thêm hình phóng to theo QT. (3) Lớp gửi thư thống nhất một tên **`MailService`** (như QT-1); TT-2.15 và các sơ đồ mới đổi từ `Mailer` sang. | 08/12/2026 | Người dùng chốt (tham khảo hai báo cáo mẫu năm trước trong `../input/`) | — |
| D-71 | **QT-7 Quản trị hệ thống đã chốt.** Trước khi chốt, sửa các chỗ lệch giữa phần tổng, use case con và `1-tai-lieu.md`: (1) SĐUC-QT7 nối thêm **Người vận hành máy chủ – UC-7.1** (tạo chủ tiệm đầu tiên) và **Chủ tiệm – UC-7.2**; không nối Nhân viên – UC-7.6 vì nhân viên chỉ được ghi nhật ký, không xem nhật ký. (2) Tên use case chính trong sơ đồ con lấy đúng tên chuẩn: UC-7.7 "Sao lưu, khôi phục CSDL", UC-7.8 "Cấp và thu hồi khoá API", UC-7.10 "Xuất dữ liệu ra file CSV", UC-7.11 "Xem trang tổng quan quản trị". (3) `1-tai-lieu.md`: UC-7.2 đổi "Thêm role" thành **"Gán vai trò"** (D-55), UC-7.7 ghi người dùng là người vận hành máy chủ, các bước tổng quan QT-7 sắp theo đúng thứ tự HĐQT-7. (4) Trang "Sao lưu" trên web (UC-7.7) **làm sau**, ngoài phạm vi đồ án; ghi vào hướng mở rộng ở chương 3 của báo cáo (`1-tai-lieu.md` mục 8). Từ nay **không sửa nội dung QT-7** (luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case; gồm UC-7.1 → UC-7.11, HĐQT-7, SĐUC-QT7, HĐ-7.7, HĐ-7.9, TT-7.7, TT-7.9). Chỉ được nối dây cho gọn như QT-1 (QUY-TAC mục 0). Nếu Q-32 chọn thêm thống kê thiệt hại vào UC-7.5 thì ghi quyết định mở khoá trước. | 08/12/2026 | Người dùng chốt | — |
| D-72 | **Mở khoá QT-7 (D-71) để sửa chỗ lệch còn lại, rồi chốt lại.** (1) Sơ đồ con UC-7.7: use case con đổi tên thành **"Khôi phục từ bản sao"**, «extend» use case chính "Sao lưu, khôi phục CSDL", bỏ đường nối riêng từ người vận hành (tránh trùng ý sau khi đổi tên ở D-71). (2) SĐUC-QT7: **UC-7.2 «include» UC-7.1** (gán vai trò luôn đi qua form sửa nhân viên, như sơ đồ con), thay cho «extend». (3) SĐUC-QT7: thêm **UC-7.10 «extend» UC-7.5**, như đặc tả UC-7.10. (4) Sơ đồ con UC-7.5: "Xuất báo cáo CSV" đổi thành "Xuất dữ liệu ra file CSV (UC-7.10)". (5) Kết quả UC-7.11 ghi đủ nhân viên kho. (6) `1-tai-lieu.md` chép cho kịp đặc tả UC-7.5, 7.8, 7.9, 7.10, 7.11 (các điểm D-69: "chưa đủ dữ liệu", khoá sắp hết hạn / hết hạn, mã lỗi 405 / 400 / 404, xuất từ trang Thống kê, 366 ngày, làm mới mỗi 60 giây, báo không có quyền); không đổi luật. QT-7 chốt lại như D-71. | 08/12/2026 | Người dùng chốt | — |
| D-73 | **Lấy 4 điểm từ bản sửa QT-2 của thành viên nhóm (QT2.docx, sửa trên bản 04/12)**, không đổi luật: (1) UC-2.2: quy tắc ghi rõ **thế nào là tuỳ chọn sai** (không thuộc món, ngoài mức tối thiểu / tối đa của nhóm, thiếu mục bắt buộc, tuỳ chọn đã tắt). (2) UC-2.3, HĐ-2.3: **ngoài giờ nhận đơn báo ngay khi mở trang thanh toán**; **khu vực ngừng giao báo sau khi chọn địa chỉ**; lúc bấm Đặt hàng hệ thống kiểm tra lại lần cuối (trước đây đặc tả ghi "khoá nút" nhưng sơ đồ chỉ kiểm tra sau khi bấm nút). (3) UC-2.5, HĐ-2.5: tiền chuyển khoản về cho **đơn đã tự huỷ** thì lưu "chưa khớp" và **mở sự cố (UC-4.10)**, như UC-2.15. (4) UC-2.6: đơn giao tận nơi thì tiền COD ghi cho người giao đang giữ; đơn đến lấy / tại quán thu tại quầy. Không lấy: UC-2.3a "Chưa đăng nhập…" (đã có ở UC-2.3, D-54), chữ "BCC" (D-35), tác nhân "Bộ lập lịch" (D-36); các phần còn lại MD đã có (D-44, D-54). | 08/12/2026 | Bản sửa QT-2 của thành viên nhóm; người dùng chốt | — |
| D-74 | Lấy 6 điểm từ bản sửa QT-4 của thành viên nhóm (QT4_FINAL.docx), giữ cấu trúc QT-4 hiện tại: (1) **Hạn đánh giá:** lần đầu trong 7 ngày kể từ khi đơn hoàn tất; sửa, xoá, đánh giá lại (1–2 sao) trong 7 ngày **kể từ lần gửi đánh giá đầu tiên** của đơn; sửa hay xoá rồi gửi lại **không đặt lại mốc** (UC-4.1, UC-4.2; làm rõ D-31). (2) **Số tiền còn được hoàn** của một đơn = số khách thực trả − đã hoàn − đang chờ hoàn, tính chung mọi ticket của đơn và khoản hoàn ở UC-2.16; nhập vượt thì báo (UC-4.10). (3) **Chỉ ghi bom hàng khi nhân viên xác định lỗi do khách**, kèm lý do; lỗi do tiệm hoặc người giao (ghi sai địa chỉ, giao trễ…) thì huỷ đơn, không ghi; mỗi đơn ghi tối đa một lần (UC-4.10, UC-2.19; sửa một phần D-42). (4) **Chỉ đóng ticket "Đã giải quyết" khi đã khắc phục xong**: đang giao lại, giao bù, chờ chuyển tiền thì giữ ticket mở; giao lại, giao bù thất bại thì xử lý tiếp (giao bù lại hoặc hoàn tiền); SePay báo lặp cùng giao dịch thì không tạo ticket mới, không hoàn trùng. (5) **SĐUC-QT4** nối Khách hàng và SePay vào UC-4.10 cho khớp sơ đồ con. (6) **Sự cố nhận cho cả đơn web, đơn quầy, đơn sàn; khách không cần tài khoản:** khách không có tài khoản nhận kết quả qua số điện thoại / email ghi trên ticket, không tra ticket theo mã đơn; hoàn điểm, hoàn mã chỉ cho khách có tài khoản; **đơn sàn hoàn tiền qua sàn**, tiệm không hoàn thêm (sửa một phần D-24). (Ban đầu ghi D-71, trùng mã với quyết định QT-7 nên đổi thành D-74.) | 08/12/2026 | Bản sửa của thành viên nhóm; người dùng chọn lấy cả 6 điểm | Một phần D-24, D-31, D-42 |
| D-75 | Rà QT-4 cho đồng nhất giữa phần tổng, sơ đồ tổng và use case con, sửa 8 chỗ: (1) HĐ-4.5: khách chưa đăng nhập thì đăng nhập bằng mật khẩu hoặc Google (UC-1.2 hoặc UC-1.3). (2) Tác nhân QT-4 ghi thêm Khách vãng lai (đã có trong SĐUC-QT4, UC-4.4, UC-4.5). (3) UC-4.6: nút mở sự cố thống nhất tên "Tạo ticket" như UC-4.10. (4) **Hết hạn đánh giá lại** (7 ngày kể từ lần gửi đầu, D-74) mà khách đã đồng ý nhưng chưa đánh giá lại: hệ thống tự đóng việc xử lý, **huỷ quà đang giữ chờ**, đánh giá cũ vẫn hiện (UC-4.8, UC-4.9). (5) UC-4.8: khách đã nhận mã tặng trong 30 ngày thì báo "Khách đã nhận mã tặng trong 30 ngày qua. Bạn có thể nâng cấp mã khách đang có."; HĐ-4.8, TT-4.8 thêm nhánh. (6) HĐQT-4 thêm nhánh khách tự xoá đánh giá. (7) SĐUC-QT4 ghi đúng tên use case UC-4.2, UC-4.8, UC-4.10. (8) Theo D-74: UC-4.7, TT-4.7 gửi được tới email ghi trên ticket sự cố của khách không có tài khoản; **HĐQT-4 có lối vào thẳng xử lý sự cố** cho đơn quầy, đơn sàn, đơn giao thất bại (không cần đơn hoàn tất). | 08/12/2026 | BA rà, người dùng đồng ý sửa cả 8 chỗ | Bổ sung D-29, D-74 |
| D-76 | **Tạm chốt QT-4 Sau bán và chăm sóc khách hàng** ở trạng thái sau D-74, D-75 theo yêu cầu người dùng. Từ nay không sửa nội dung QT-4 (luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case; gồm UC-4.1 → UC-4.11, HĐQT-4, SĐUC-QT4 và các sơ đồ con) trong MD, sơ đồ hoặc báo cáo; chỉ được nối dây cho gọn bằng cách đổi thứ tự khai báo / thứ tự nhánh mà không đổi nội dung. Muốn thay đổi nội dung phải được người dùng đồng ý và ghi quyết định D-xx mới mở khoá trước. Đây là chốt tạm để bảo vệ bản hiện tại, không mặc nhiên coi các hạng mục triển khai đã hoàn thành. | 08/12/2026 | Người dùng yêu cầu tạm chốt QT-4 | D-74, D-75 |

| D-77 | QT-2 phân biệt hai chế độ thanh toán giỏ: mặc định đặt cả giỏ, không cần tích (UC-2.3). Khi khách vào chế độ chọn một phần (UC-2.4), chưa tích dòng nào thì báo lỗi; tích hết thì đặt cả giỏ. | 08/12/2026 | Người dùng chốt khi rà đồng nhất QT-2 | — |
| D-78 | **Tạm chốt QT-2 Bán hàng online** sau D-77 và lần rà đồng nhất. Giữ nguyên đặc tả, UC-2.1 đến UC-2.20, HĐQT-2, SĐUC-QT2, sơ đồ con, ma trận CRUD và phần QT-2 trong báo cáo. Không sửa nội dung, bố cục hoặc vẽ lại QT-2 khi làm quy trình khác. Chỉ được sửa sau khi người dùng đồng ý và có quyết định mở khóa mới. Tạm chốt tài liệu, không xác nhận đã triển khai. | 08/12/2026 | Người dùng yêu cầu tạm chốt QT-2 | D-77 |
| D-79 | **QT-5:** Nhân viên kho chỉ lập phiếu nhập khi có yêu cầu nhập hàng đã duyệt; chỉ chủ tiệm được lập phiếu nhập trực tiếp, tự lập thì áp ngay khi lưu. Gửi duyệt chưa đổi tồn; duyệt yêu cầu mua chỉ đổi trạng thái, không ghi sổ kho. Cảnh báo tồn âm/chạm ngưỡng độc lập với trạng thái món: thiếu nguyên liệu cho một phần mới chuyển Đang bán → Tạm hết; đủ lại chỉ chuyển Tạm hết → Đang bán, không mở món Đang ẩn. Đồng bộ sơ đồ tổng và các UC liên quan. | 08/12/2026 | Người dùng chốt | Bổ sung D-43, D-57 |
| D-80 | **Mở khoá QT-1 có giới hạn để sửa câu kết quả UC-1.2.** Ghi rõ khoá đăng nhập bằng mật khẩu ngay ở lần nhập sai thứ 5 liên tiếp theo email; chỉ gửi email cảnh báo nếu email đã có tài khoản. Không đổi quy tắc, luồng hay sơ đồ nghiệp vụ. Sau khi đồng bộ đặc tả và báo cáo, QT-1 giữ trạng thái đã chốt. | 08/12/2026 | Người dùng yêu cầu xử lý lần lượt, bắt đầu từ QT-1 | D-33, D-49, D-50 |
| D-81 | **Mở khóa QT-2 có giới hạn để sửa UC-2.4.** Nếu các dòng đã chọn bị xóa ở tab khác, báo khách và quay về giỏ để chọn lại; không tự chuyển sang đặt cả giỏ. Chỉ đặt cả giỏ khi khách chủ động chọn “Thanh toán cả giỏ”. Giữ nguyên D-77 và tạm chốt lại QT-2 sau khi đồng bộ đặc tả với báo cáo. | 08/12/2026 | Người dùng đồng ý khi rà QT-2 | D-77, D-78 |
| D-82 | **Q-32, riêng đơn sàn:** nếu huỷ trước khi chế biến, không điều chỉnh kho vì chưa dùng nguyên liệu. Nếu đã chế biến, kiểm đếm thực tế ở UC-5.6, ghi lý do hao hụt kèm mã đơn sàn, điều chỉnh tồn theo quy trình duyệt hiện có. Hàng đóng sẵn còn nguyên, bán được, tính vào tồn thực tế. Không tự trừ theo định mức khi huỷ, không thêm trạng thái đơn, không đổi QT-3. Các trường hợp huỷ đơn khác trong Q-32 chưa chốt ở quyết định này. | 08/12/2026 | Người dùng đồng ý dùng phương án thủ công cho đơn sàn | Q-32 |
| D-83 | **Mở khóa QT-4 có giới hạn để đồng bộ điểm vào UC-4.10.** Nếu đã có ticket đang mở cho cùng sự cố, mở ticket đó và đi thẳng tới bước kiểm tra; chỉ tạo mới khi chưa có. Áp dụng cả ticket giao thất bại từ QT-2 và ticket hệ thống mở khi tiền về cho đơn đã huỷ. Đồng bộ đặc tả, sơ đồ và báo cáo; không đổi quy tắc bom hàng hoặc hoàn tiền. Sau khi đồng bộ, QT-4 giữ trạng thái tạm chốt. | 08/12/2026 | Người dùng yêu cầu sửa | D-44, D-74, D-76 |
| D-84 | **Mở khóa QT-6 có giới hạn:** ô A5 của HĐQT-6 dẫn chiếu UC-2.3 – Đặt hàng thay vì QT-2. Chỉ sửa mã tham chiếu, không đổi luồng hoặc quy tắc ưu đãi. Sau khi đồng bộ sơ đồ và báo cáo, QT-6 giữ trạng thái đã chốt. | 08/12/2026 | Người dùng đồng ý khi rà QT-6 | D-63 |
| D-85 | **Mở khóa QT-7 có giới hạn:** bổ sung tham chiếu UC-7.1 ở ô A1 của HĐQT-7, bước người vận hành máy chủ tạo tài khoản chủ tiệm đầu tiên bằng lệnh. Không đổi luồng hoặc quyền thao tác. Sau khi đồng bộ sơ đồ và báo cáo, QT-7 giữ trạng thái đã chốt. | 08/12/2026 | Người dùng đồng ý khi rà QT-7 | D-71, D-72 |
| D-86 | **Mở khoá giới hạn QT-2/QT-4 cho UC-2.16 và UC-4.10:** dùng chung sổ và hạn mức hoàn = thực trả đã xác minh − đã hoàn − khoản đang giữ (kể cả chờ đối soát). Giữ khoản trước khi chi, chỉ ghi đã hoàn khi xác nhận thành công; kết quả chưa rõ thì đối soát, không chi lại. Chỉ giải phóng khi xác nhận chưa chi. Đơn sàn hoàn qua sàn. Đồng bộ xong giữ trạng thái chốt. | 08/12/2026 | Người dùng chốt | D-74, D-76, D-78 |
| D-87 | **QT-5:** mỗi yêu cầu mua có tối đa một phiếu nhập được áp dụng. Áp phiếu ghi số thực nhận và đóng yêu cầu thành Đã nhập hàng trong cùng giao dịch, kể cả thực nhận ít hơn dự kiến; cần phần còn lại thì lập yêu cầu mới. Từ chối phiếu không đổi tồn và không đóng yêu cầu. Cảnh báo và gợi ý nhập khi tồn âm hoặc bằng/dưới ngưỡng, độc lập với Tạm hết. | 08/12/2026 | Người dùng chốt | D-43, D-79 |
| D-88 | **Mở khoá giới hạn QT-2/QT-6 cho các bước giữ, dùng, trả suất:** tạo đơn giữ suất flash; đơn Hoàn tất mới dùng suất (kể cả COD); huỷ hợp lệ trước đó chỉ trả phần còn giữ, đúng một lần. Xử lý riêng lượt mã, suất món và suất flash, không coi là hoàn nguyên liệu. Đồng bộ xong giữ trạng thái chốt. | 08/12/2026 | Người dùng chốt | D-14, D-18, D-63, D-78 |
| D-89 | **Mở khoá giới hạn QT-7 cho UC-7.5:** tách doanh thu trước hoàn của đơn hoàn tất, khoản đã hoàn thuộc cùng nhóm đơn và doanh thu sau hoàn. Không trừ khoản chờ hoàn; lãi gộp ước tính = doanh thu sau hoàn − giá vốn. Khoản hoàn của đơn huỷ không trừ vào doanh thu đơn hoàn tất. Đồng bộ xong giữ trạng thái chốt. | 08/12/2026 | Người dùng chốt | D-69, D-71 |
| D-90 | **Chốt tài liệu cả 7 quy trình QT-1 đến QT-7** theo bản hiện tại sau D-89, bao gồm QT-5 và thay trạng thái tạm chốt của QT-2, QT-4. Giữ nguyên đặc tả, sơ đồ tổng và sơ đồ con, ma trận CRUD và phần tương ứng trong báo cáo PDF. Giữ các giới hạn bố cục theo `docs/md/QUY-TAC.md` mục 0. Muốn sửa ngoài phần được phép, người dùng phải đồng ý và có quyết định mở khoá mới ghi rõ phạm vi trước khi sửa. Không xác nhận đã triển khai hoặc đã giải quyết các câu hỏi còn mở. | 08/12/2026 | Người dùng yêu cầu chốt cả 7 QT | D-50, D-53, D-63, D-71, D-76, D-78, D-79, D-86–D-89 |
| D-91 | **Mở khoá giới hạn để đối chiếu tài liệu:** chỉ đồng bộ CRUD của UC-1.1, 1.2; UC-2.8, 2.16, 2.19 (dẫn chiếu hoàn tiền); UC-3.1, 3.3; UC-4.9, 4.10; UC-5.7; UC-6.4; UC-7.5, 7.9; bổ sung thuộc tính `tblSettings` và chú giải ánh xạ tên lớp–CRUD trong sơ đồ lớp chung; cập nhật các trang CRUD, sơ đồ lớp và chỉ mục PDF nếu cần. Giữ nguyên cây chức năng, đặc tả, sơ đồ luồng, mã use case và schema; cập nhật xong giữ trạng thái chốt. | 08/12/2026 | Người dùng yêu cầu sửa các điểm đã rà | D-70, D-86, D-89, D-90 |
| D-92 | **Mở khoá giới hạn QT-1, QT-2, QT-3, QT-5, QT-6, QT-7 để đồng bộ tài liệu với mã đã triển khai** (không mở QT-4). Chỉ sửa đặc tả và sơ đồ con nêu dưới đây cho khớp mã; không đổi mã use case, không đánh số lại, không đổi sơ đồ tổng (HĐQT, SĐUC). (1) **QT-1:** UC-1.4, HĐ-1.4, TT-1.4: đặt lại mật khẩu đi qua hai trang riêng (nhập mã trước, mã đúng mới sang trang nhập mật khẩu mới); mã hết hạn hoặc bị thay trong lúc nhập mật khẩu thì quay về trang nhập mã. (2) **QT-2:** phần tổng quan (bước 5, 6); UC-2.2 (giỏ khách vãng lai giữ 30 ngày, giới hạn số dòng và số lượng mỗi dòng, món hết phần); UC-2.3, HĐ-2.3, TT-2.3, TT-2.3b (đơn "Tại quán" theo mã QR và số bàn, số phần còn bán, tạm ngừng nhận đơn trên website, không chọn được COD khi bom hàng tới ngưỡng); UC-2.6 (chặn COD theo số lần bom hàng, tiền COD của đơn đi tài xế ngoài); UC-2.8, HĐ-2.8, TT-2.8 (hoá đơn đính kèm là file HTML, không có nút gửi lại); UC-2.14, HĐ-2.14, TT-2.14 (đơn đi tài xế ngoài do nhân viên bấm thay kết quả giao; đơn COD phải xác nhận đã nhận đủ tiền từ tài xế, ghi ở `orders.cod_received_amount`, `cod_received_by`, `cod_received_at`); UC-2.17 (thêm use case con "Chuyển sang tài xế ngoài" khi không có người giao của quán đang làm ca: ghi hãng, tên, số điện thoại tài xế, phí thuê; bỏ lựa chọn "báo khách đến lấy"); UC-2.19, HĐ-2.19, TT-2.19 (giao lại đổi khu vực: đơn chưa thanh toán tính lại phí giao; đơn đã thanh toán giữ nguyên tổng tiền, tiệm chịu phần phí thêm, ghi ở `orders.extra_shipping_cost`); UC-2.20, HĐ-2.20, TT-2.20 (phiếu nộp COD lệch tiền, thiếu hoặc thừa, thì hệ thống tự mở sự cố "Lệch tiền COD người giao nộp" ở UC-4.10; đơn đi tài xế ngoài không vào trang Tiền COD); ma trận CRUD QT-2 (ghi chú `guest_carts*`, `guest_cart_items*` của UC-2.2). (3) **QT-3:** UC-3.1 (email khách che bớt ở chi tiết đơn; đơn quầy không trừ số phần còn bán); UC-3.2, HĐ-3.2 (khoản khấu trừ khác `channel_daily_summaries.other_deduction`, nhánh "Chưa ghi đơn chi tiết", các câu báo lỗi, tham số nhắc nhập tổng kết); UC-3.3, HĐ-3.3, TT-3.3 (địa chỉ webhook theo mã kênh sàn; tiệm không tự đổi trạng thái hay huỷ đơn sàn; chỉ có bộ kết nối sàn giả lập); ma trận CRUD QT-3 (UC-3.1, UC-3.3 không tạo dòng `payments`). (4) **QT-5:** UC-5.1 (mã món `products.sku`, số phần còn bán, ô "Đây là combo"); UC-5.2 (mỗi món tối đa 3 nhãn, trang quản lý nhãn; nhãn tạo sẵn ban đầu là Bán chạy, Món mới, Combo thay cho danh sách ví dụ ở D-16; nhãn Combo tự gắn theo ô combo của món); UC-5.3 (danh mục ban đầu, "Nước Uống"); UC-5.7 (cột "Mã món" là mã SKU); UC-5.9, TT-5.9 (thông báo nội bộ `notifications` cho người lập yêu cầu); ma trận CRUD QT-5 (thêm `tags*`, `product_tags*`, `notifications*`). (5) **QT-6:** UC-6.3 (câu báo trùng mức chi tiêu; hạng chỉ xếp cho tài khoản khách hàng); UC-6.4, HĐ-6.4, TT-6.4 (số suất và giới hạn mỗi khách đặt theo từng món của đợt; suất tính bằng `flash_sale_items.held_qty`, `used_qty`; tách hai câu báo "vừa hết suất giá flash" và "Chỉ còn N suất giá flash"; khách đã mua đủ giới hạn thì dòng đó tính giá thường kèm lời giải thích và vẫn đặt được; đợt đã có đơn thì không xoá được); UC-6.5 (tham số số lần hiện popup mỗi ngày); UC-6.6 (chủ tiệm sửa trang Chính sách, Hướng dẫn ở mục "Trang thông tin", lưu ở `content_pages`, có "Khôi phục mặc định"); ma trận CRUD QT-6 (thêm `flash_sales*`, `content_pages*`; UC-6.4 không dùng `promotions`); ca kiểm thử KT-6.4.2-2, KT-6.4.3-2, KT-6.4.3-3 trong `2-trien-khai.md`. (6) **QT-7:** UC-7.5 (kênh sàn hiện "Phí sàn và khấu trừ", tiền thực nhận = doanh thu − phí sàn − khấu trừ khác; giá vốn lấy theo `order_items.unit_cost` ghi lúc bán). (7) **Chốt phần còn lại của Q-32:** đơn huỷ hoặc giao thất bại khi món đã làm (bom hàng, khách huỷ, tiệm huỷ lúc đang chuẩn bị) thì tiệm chịu; hệ thống không tự điều chỉnh kho, không áp đề xuất tự ghi xuất kho hao hụt theo định mức của Q-32; chênh lệch tồn xử lý khi kiểm kho UC-5.6, cùng hướng D-82. Phần tóm tắt tương ứng trong `1-tai-lieu.md` sửa theo. Vẽ lại các sơ đồ con bị đổi và xuất lại báo cáo PDF. Đồng bộ xong giữ trạng thái chốt. | 09/12/2026 | Người dùng đồng ý khi triển khai mã | Q-32; D-16 (nhãn ban đầu), D-82, D-90, D-91 |
| D-93 | **Mở khoá giới hạn QT-4 (kèm quy tắc hạn mức hoàn của UC-2.16) để đồng bộ tài liệu với mã đã triển khai.** Chỉ sửa các phần nêu dưới đây; không đổi mã use case, không đánh số lại, không đổi sơ đồ tổng (HĐQT-4, SĐUC-QT4). (1) UC-4.1, HĐ-4.1, TT-4.1: khách chọn "Vẫn gửi" khi nhận xét vướng từ cấm thì gửi thẳng, không qua bước xác nhận chính sách thưởng (TT-4.1 làm khớp HĐ-4.1); thưởng đánh giá chỉ trao cho lần gửi đầu tiên của đơn; gửi lại sau khi xoá là đánh giá lại, không có thưởng. (2) UC-4.2, HĐ-4.2: mọi bản gửi sau lần đầu (bản sửa, bản gửi lại sau khi xoá) không có thưởng đánh giá thường; quà đánh giá lại chỉ trao khi tiệm đã ghi "Khách đồng ý đánh giá lại" (UC-4.9) và bản mới từ 3 sao, không chứa từ cấm; khách tự sửa hoặc xoá khi tiệm chưa xử lý xong thì việc liên hệ tự đóng, quà đang giữ chờ bị huỷ (làm rõ D-09, D-29). (3) UC-4.3: nguồn điểm có thêm quà đánh giá lại theo mức thưởng riêng. (4) UC-4.5, UC-4.11: bài chưa tới giờ đăng, còn là nháp hoặc đã gỡ thì trang 404 có tiêu đề "Không tìm thấy bài viết" kèm câu "Bài viết không tồn tại hoặc đã bị gỡ." (5) UC-4.9, HĐ-4.9, TT-4.9: nhân viên "Cho hiện" chỉ trao thưởng cho bản gửi lần đầu từ 3 sao. (6) UC-4.10, HĐ-4.10: thêm loại sự cố "Lệch tiền COD người giao nộp" (bổ sung D-24), chỉ hệ thống tự mở khi phiếu nộp tiền COD lệch (UC-2.20), là việc nội bộ không gắn đơn, không gắn khách, không lập khoản hoàn; hạn mức hoàn của đơn đã huỷ tính cả tiền đã về tài khoản tiệm cho đơn mà chưa ghi nhận là thanh toán (bổ sung D-86, ghi cả ở quy tắc UC-2.16). (7) Ma trận CRUD QT-4: dùng tên bảng đã tạo (`order_reviews`, `order_review_history`, `post_comment_replies`, `post_comment_history`, `customer_emails`, `coupon_gifts`, `incidents`, `incident_events`) thay cho tên đề xuất. Phần tóm tắt tương ứng trong `1-tai-lieu.md` sửa theo. Vẽ lại các sơ đồ con bị đổi và xuất lại báo cáo PDF. Đồng bộ xong giữ trạng thái chốt. | 09/12/2026 | Người dùng đồng ý khi triển khai mã | Bổ sung D-09, D-24, D-29, D-86; D-90, D-92 |
| D-94 | **Mở khoá trình bày báo cáo PDF và sơ đồ lớp:** báo cáo PDF theo `docs/BA/input/Huong dan trinh bay bao cao.docx` (A4 dọc toàn bộ, lề 2/2/2,5/2 cm, Times New Roman, chữ thường 13, số trang giữa chân trang, mục lục bấm được); sơ đồ ngang xoay 90° trong trang dọc; bỏ dấu vết kỹ thuật (đường dẫn file, mã D-xx ở tiêu đề trang, hướng dẫn sửa sơ đồ) khỏi bản in; sửa tiêu đề lặp của TT-MAU. Sơ đồ lớp: thay 7 trang bằng **một** sơ đồ toàn hệ thống kiểu UML rút gọn (tên lớp, thuộc tính chính, phương thức nghiệp vụ, bội số), ghi tiếng Việt, giữ tên bảng `tblXxx` dưới tên lớp để đối chiếu; sinh bằng `docs/md/cong-cu/so_do_lop.py`. Không đổi đặc tả, luồng, nhãn, mã use case, ma trận CRUD, bố cục sơ đồ quy trình hay schema; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng yêu cầu để in báo cáo | D-90, D-91 |
| D-95 | **Mở khoá nối dây cho gọn sơ đồ hoạt động QT-1, QT-2 và QT-3:** chỉ đổi thứ tự khai báo dòng / thứ tự nhánh trong khối `hoat-dong` để bớt đường cắt nhau, đường chạy chồng, mũi tên vào trùng cổng ra; nội dung khối (các dòng, khi sắp lại) giữ giống hệt. Phạm vi QT-1: HĐQT-1, HĐ-1.1, HĐ-1.2, HĐ-1.4; QT-2: HĐ-2.3, HĐ-2.7, HĐ-2.15, HĐ-2.16 và sơ đồ hoạt động QT-2 khác nếu soát thấy lỗi tương tự; QT-3: các sơ đồ hoạt động soát thấy lỗi tương tự. Được sửa bước đặt mũi tên của sơ đồ hoạt động trong `docs/md/cong-cu/drawkit.py` (`fix_page`: thứ tự và đường vòng của mũi tên quay lui, không cho mũi tên vào trùng cổng đang có nhánh đi ra, chọn đường ít cắt nhất); không đổi vị trí hình, nội dung, nhãn. Chỉ vẽ lại sơ đồ hoạt động QT-1, QT-2, QT-3 và chỉ nhận bản vẽ mới khi ít lỗi hơn bản cũ; sơ đồ QT-4 đến QT-7 không vẽ lại. Không đổi luồng, nhãn, câu chữ, đặc tả, use case, CRUD; xuất lại PDF; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng yêu cầu xử lý sơ đồ cắt nhau, bắt đầu từ QT-1 rồi QT-2, QT-3 | D-90, D-94 |
| D-96 | **Mở rộng D-95 sang sơ đồ hoạt động QT-4:** áp dụng bước đặt mũi tên đã sửa theo D-95 (kể cả ngắt nhãn nhánh dài thành hai dòng và nới khung sơ đồ khi nhãn tràn mép; chữ của nhãn giữ nguyên) cho các sơ đồ hoạt động QT-4. Chỉ vẽ lại sơ đồ QT-4 nào ít lỗi hơn bản cũ và nhìn gọn hơn; QT-5 đến QT-7 không vẽ lại. Không đổi luồng, nhãn, câu chữ, đặc tả, use case, CRUD; xuất lại PDF; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng yêu cầu làm tiếp QT-4 sau QT-1 đến QT-3 | D-90, D-95 |
| D-97 | **Mở rộng D-95, D-96 sang sơ đồ hoạt động QT-5:** áp dụng bước đặt mũi tên đã sửa (D-95, D-96; thêm: đường chạy chồng dù ngắn bị phạt như một chỗ cắt) cho các sơ đồ hoạt động QT-5. Chỉ vẽ lại sơ đồ QT-5 nào ít lỗi hơn bản cũ và nhìn gọn hơn; QT-6, QT-7 không vẽ lại. Không đổi luồng, nhãn, câu chữ, đặc tả, use case, CRUD; xuất lại PDF; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng yêu cầu làm tiếp QT-5 sau QT-4 | D-90, D-95, D-96 |
| D-98 | **Mở rộng D-95 đến D-97 sang sơ đồ hoạt động QT-6:** áp dụng bước đặt mũi tên đã sửa (D-95, D-96, D-97) cho các sơ đồ hoạt động QT-6. Chỉ vẽ lại sơ đồ QT-6 nào ít lỗi hơn bản cũ và nhìn gọn hơn; QT-7 không vẽ lại. Không đổi luồng, nhãn, câu chữ, đặc tả, use case, CRUD; xuất lại PDF; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng yêu cầu làm tiếp QT-6 sau QT-5 | D-90, D-95, D-97 |
| D-99 | **Mở rộng D-95 đến D-98 sang sơ đồ hoạt động QT-7:** áp dụng bước đặt mũi tên đã sửa (D-95 đến D-98) cho các sơ đồ hoạt động QT-7. Chỉ vẽ lại sơ đồ QT-7 nào ít lỗi hơn bản cũ và nhìn gọn hơn. Không đổi luồng, nhãn, câu chữ, đặc tả, use case, CRUD; xuất lại PDF; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng yêu cầu làm tiếp QT-7 sau QT-6 | D-90, D-95, D-98 |
| D-100 | **Trình bày lại UC-2.20, UC-3.1 cho khổ dọc:** sơ đồ use case UC-2.20 vẽ lại với bước xếp cột trong `drawkit.render_usecase` sửa: sơ đồ cần từ 3 cột trở lên thì gộp về 2 cột, use case con đứng ngay dưới use case cha. Chỉ vẽ lại sơ đồ use case UC-2.20; UC-3.1 giữ sơ đồ, chỉ đổi cách đặt trang. Báo cáo PDF (`bao_cao_pdf.py`): sơ đồ use case và bảng đặc tả của mỗi UC luôn chung một trang, không xoay 90°, thiếu chỗ thì thu cả hai cùng tỉ lệ; các sơ đồ khác chỉ xoay khi đặt đứng phải thu nhỏ dưới 50% và xoay giúp chữ to hơn ít nhất 1,4 lần (hạn chế xoay ngang hết mức có thể). Không đổi tác nhân, use case, quan hệ, câu chữ đặc tả, luồng, CRUD; xuất lại PDF; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng yêu cầu vẽ lại sơ đồ và bảng đặc tả UC-2.20, UC-3.1 cho vừa khổ dọc; nguyên tắc hạn chế xoay ngang hết mức; sơ đồ UC và đặc tả luôn cùng một trang | D-90, D-94 |
| D-101 | **Sơ đồ tuần tự và sơ đồ trạng thái to, rõ hơn khi in:** báo cáo PDF đặt sơ đồ tuần tự (TT) và sơ đồ trạng thái (TTH) nằm ngang khi xoay giúp hình to hơn (người dùng chấp nhận TT nằm ngang); sơ đồ trạng thái `TTH-don-hang.drawio`, `TTH-thanh-toan.drawio` (vẽ tay) tăng cỡ chữ 1,7 lần và sắp lại bố cục cho gần khổ trang (rút khoảng trống giữa các hình; vòng đời đơn hàng đưa Hoàn tất, Đã huỷ xuống dưới khung; khoản hoàn tiền xếp lại thành 2 cột × 3 hàng, in đứng) để đọc được khi in; ghi chú vẫn nằm trong file sơ đồ, nhưng báo cáo PDF bỏ ghi chú khỏi hình và in thành chữ thường ở trang ngay sau sơ đồ cho hình to hơn; không đổi trạng thái, chuyển tiếp, nhãn, câu chữ. Xuất lại PDF; xong giữ trạng thái chốt D-90. | 09/12/2026 | Người dùng thấy vài sơ đồ TT bị ép đứng rất nhỏ, sơ đồ trạng thái chữ và hình bé | D-90, D-100 |

## Phụ lục B. Câu hỏi còn mở

Chép nguyên từ `docs/BA/decision/quyet-dinh.md` mục 2. Chỗ nào trong file dẫn tới Q-xx là chưa chốt.

Cột **Đề xuất** là gợi ý để nhóm có chỗ bắt đầu, không phải quyết định.

| ID | Câu hỏi | Đề xuất | Liên quan | Nhóm chốt |
|---|---|---|---|---|
| Q-07 | Hosting và môi trường chạy? | Hosting có PHP 8.2, MySQL/MariaDB, HTTPS, chạy được cron. Chưa chọn nhà cung cấp. | Tiêu chí G7.1 | ☐ Chọn: |
| Q-08 | Phải nộp những gì? | Báo cáo BTL theo hướng dẫn trong `../input/`, sơ đồ, bộ ca kiểm thử, mã nguồn, bản chạy demo. | Kế hoạch | ☐ Theo đề xuất · ☐ Khác: |
| Q-09 | Ngôn ngữ giao diện? | Chỉ tiếng Việt. | — | ☐ Theo đề xuất · ☐ Khác: |
| Q-10 | Gửi email bằng dịch vụ nào? | Gmail SMTP với mật khẩu ứng dụng (đang dùng). | UC-1.2, 1.4, 2.8, 2.12, 4.4, 4.7 | ☐ Theo đề xuất · ☐ Khác: |
| Q-13 | Cơ sở dữ liệu? | MariaDB / MySQL (XAMPP). | — | ☐ Theo đề xuất · ☐ Khác: |
| Q-14 | Lưu ảnh ở đâu? | Thư mục máy chủ, ngoài Git; Cloudinary là tuỳ chọn. | UC-5.1, 6.6 | ☐ Theo đề xuất · ☐ Khác: |
| Q-29 | UC-2.5: cách tích hợp SePay có giữ như hiện tại không? | Giữ như D-03, D-15; nhóm thống nhất lại kỹ thuật SePay trước khi code. Làm sau, không chặn việc chốt QT-2 (D-54). | UC-2.5, HĐ-2.5, TT-2.5 | ☐ Theo đề xuất · ☐ Khác: |
| Q-30 | Có xác minh số điện thoại qua SMS (OTP) và cấm hai tài khoản trùng số không? | Làm sau, khi nhóm phát triển tính năng SMS. Khi làm phải mở khoá QT-1 (UC-1.1, UC-1.6) và cân nhắc: kênh gửi SMS (có phí), đổi số, số bị nhà mạng cấp lại cho người khác. Hiện tại số điện thoại chỉ là ô nhập trong hồ sơ, dùng để tìm tài khoản ở quầy (D-52). | UC-1.1, UC-1.6, UC-3.1 | ☐ Theo đề xuất · ☐ Khác: |
| Q-16 | Cách nhóm làm việc? | Mỗi lát cắt một nhánh, review trước khi gộp; xem `../planner/ke-hoach.md`. | Kế hoạch | ☐ Theo đề xuất · ☐ Khác: |

Chi tiết các phương án của Q-05 → Q-16 (ưu / nhược): `../old/de-xuat-ban-dau/05-cau-hoi-can-chot.md`.
