# Quy tắc: từ MD tổng ra sơ đồ và báo cáo

File `luong-nghiep-vu.md` là **nguồn duy nhất** của mọi luồng nghiệp vụ và sơ đồ. Sơ đồ `.drawio` và báo cáo PDF đều **sinh ra** từ file này. Cú pháp từng loại khối: xem mục 0.4 trong `luong-nghiep-vu.md`.

## 0. Quy trình đã chốt (không sửa nội dung)

**D-90 (08/12/2026): chốt cả 7 quy trình QT-1 đến QT-7 ở bản hiện tại sau D-89.** D-90 thay trạng thái “tạm chốt” của QT-2, QT-4 nhưng không nới quyền chỉnh bố cục. Phạm vi chốt gồm đặc tả, sơ đồ tổng và sơ đồ con, ma trận CRUD, phần tương ứng trong báo cáo PDF; không đồng nghĩa đã triển khai hay đã giải quyết các câu hỏi còn mở.

| Quy trình | Chốt | Được làm | Không được làm |
|---|---|---|---|
| **QT-1** Tài khoản và truy cập | D-50, 07/12/2026 (mở khoá sửa ở D-66, D-92) | Nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh trong khối `hoat-dong`, `use-case`, `tuan-tu` để bớt đường cắt, nhãn đè; rồi chạy lại `ve_so_do.py`, `kiem_tra.py --de`, `bao_cao_pdf.py` | Đổi luồng, thêm / bớt / đổi đích nhánh, đổi nhãn hay câu chữ, sửa đặc tả, quy tắc, tác nhân, use case; sửa tay `.drawio` |
| **QT-2** Bán hàng online | D-90 (sau D-78, D-81, D-86, D-88; mở khoá sửa ở D-92, D-93) | Chỉ đọc, đối chiếu và kiểm tra; giữ nguyên phần QT-2 khi cập nhật quy trình khác | Sửa nội dung hoặc bố cục QT-2: đặc tả, luồng, quy tắc, tác nhân, mã use case UC-2.1 đến UC-2.20, HĐQT-2, SĐUC-QT2, các sơ đồ con, ma trận CRUD và phần QT-2 trong báo cáo; không vẽ lại hoặc ghi đè hiện vật QT-2 khi chưa có quyết định mở khoá |
| **QT-3** Bán tại quầy và kênh sàn | D-53, 07/12/2026 (mở khoá sửa ở D-67, D-92) | Nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh trong khối `hoat-dong`, `use-case`, `tuan-tu` để bớt đường cắt, nhãn đè; rồi chạy lại `ve_so_do.py`, `kiem_tra.py --de`, `bao_cao_pdf.py` | Đổi luồng, thêm / bớt / đổi đích nhánh, đổi nhãn hay câu chữ, sửa đặc tả, quy tắc, tác nhân, use case; sửa tay `.drawio` |
| **QT-4** Sau bán và chăm sóc khách hàng | D-90 (sau D-76, D-83, D-86; mở khoá sửa ở D-93) | Chỉ nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh mà không đổi nội dung; kiểm tra và chỉ xuất lại phần bị ảnh hưởng | Đổi luồng, nhánh, nhãn, câu chữ, đặc tả, quy tắc, tác nhân, use case của QT-4; sửa tay `.drawio` |
| **QT-5** Vận hành kho và sản phẩm | D-90 (sau D-79, D-82, D-87; mở khoá sửa ở D-92) | Chỉ nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh mà không đổi nội dung; kiểm tra và chỉ xuất lại phần bị ảnh hưởng | Đổi nội dung UC-5.1 đến UC-5.9, HĐQT-5, SĐUC-QT5, các sơ đồ con, ma trận CRUD hoặc phần nghiệp vụ QT-5 trong PDF; sửa tay `.drawio` |
| **QT-6** Khuyến mãi và nội dung | D-63, 08/12/2026 (mở khoá sửa ở D-64, D-65, D-68, D-92) | Nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh trong khối `hoat-dong`, `use-case`, `tuan-tu` để bớt đường cắt, nhãn đè; rồi chạy lại `ve_so_do.py`, `kiem_tra.py --de`, `bao_cao_pdf.py` | Đổi luồng, thêm / bớt / đổi đích nhánh, đổi nhãn hay câu chữ, sửa đặc tả, quy tắc, tác nhân, use case; sửa tay `.drawio` |
| **QT-7** Quản trị hệ thống | D-71, 08/12/2026 (mở khoá sửa ở D-72, D-92) | Nối dây cho gọn: đổi thứ tự khai báo dòng / thứ tự nhánh trong khối `hoat-dong`, `use-case`, `tuan-tu` để bớt đường cắt, nhãn đè; rồi chạy lại `ve_so_do.py`, `kiem_tra.py --de`, `bao_cao_pdf.py` | Đổi luồng, thêm / bớt / đổi đích nhánh, đổi nhãn hay câu chữ, sửa đặc tả, quy tắc, tác nhân, use case; sửa tay `.drawio` |

- Trước khi sửa QT nào, xem bảng này. Muốn đổi nội dung hoặc bố cục ngoài phần được phép, phải được người dùng đồng ý và ghi quyết định D-xx mới, nêu cụ thể QT, use case và phần được mở khoá, vào `docs/BA/decision/quyet-dinh.md` và Phụ lục A của MD. Chỉ sửa, kiểm tra và xuất lại phần đã được mở khoá; giữ nguyên các phần khác.
- Nối dây xong phải kiểm tra lại: nội dung khối (các dòng, khi sắp lại) giống hệt trước, chỉ khác thứ tự.

## 1. Quy trình sửa

```
Sửa luong-nghiep-vu.md
  → python docs/md/cong-cu/kiem_tra.py            (0 lỗi mới đi tiếp)
  → python docs/md/cong-cu/ve_so_do.py            (vẽ lại .drawio)
  → python docs/md/cong-cu/kiem_tra.py --de       (không còn đường cắt qua hình / nhãn bị đè mới đi tiếp)
  → python docs/md/cong-cu/bao_cao_pdf.py         (báo cáo PDF)
```

- Chạy ở thư mục gốc repo. Cần Python 3.10+, `pip install grandalf pymupdf`, draw.io bản cài máy (đường dẫn khác mặc định thì đặt biến môi trường `DRAWIO`).
- Chỉ vẽ lại vài sơ đồ: `ve_so_do.py HĐ-1.2 UC-2.3`; chỉ kiểm tra đè vài sơ đồ: `kiem_tra.py --de HĐ-1.2`.
- Bỏ một sơ đồ khỏi MD thì chạy `ve_so_do.py --xoa-thua` để xoá file `.drawio` thừa.
- **Không sửa tay file `.drawio`**: lần vẽ sau sẽ ghi đè. Riêng sơ đồ trạng thái `TTH-*` là bản vẽ tay, công cụ không đụng tới; khối `trang-thai` trong MD chỉ để đọc.
- Đổi luồng thì sửa **cùng lúc** ba nơi trong MD: sơ đồ hoạt động, đặc tả và sơ đồ tuần tự của use case đó, để ba thứ không lệch nhau. Quyết định mới ghi vào `docs/BA/decision/quyet-dinh.md` và dẫn mã D-xx trong MD.

## 2. Quy tắc nội dung

### Use case nào cần sơ đồ nào

| Use case | Cần có |
|---|---|
| Mọi use case | Sơ đồ use case + đặc tả |
| Có rẽ nhánh hoặc vòng lặp (sai thì nhập lại, nhiều kết quả khác nhau) | Thêm sơ đồ hoạt động `HĐ-x.y` |
| Gọi hệ thống ngoài (Google, Gmail, SePay, VNPAY, sàn, ứng dụng ngoài) hoặc ghi nhiều bảng trong một lần | Thêm sơ đồ tuần tự `TT-x.y` — **đã có tuần tự thì bắt buộc có hoạt động** |
| Chỉ thêm / sửa / xoá đơn giản | Không vẽ riêng; ghi chú dẫn tới mẫu chung `HĐ-MAU`, `TT-MAU` |
| Thao tác một bước, không rẽ nhánh (đăng xuất, xem trang) | Không cần thêm sơ đồ |

`kiem_tra.py` báo lỗi khi có `TT-x.y` mà thiếu `HĐ-x.y`.

Sơ đồ lớp (D-70): **một sơ đồ cho toàn hệ thống**, vẽ sau các sơ đồ tuần tự. Lớp thực thể lấy theo bảng `tblXxx`, phương thức lấy từ thông điệp trong sơ đồ tuần tự. Theo D-94, sơ đồ lớp là một trang UML rút gọn ghi tiếng Việt (tên lớp, tên bảng `tblXxx` in nghiêng, thuộc tính chính, phương thức, bội số), sinh bằng `python docs/md/cong-cu/so_do_lop.py`; sửa nội dung lớp trong file đó rồi chạy lại, không sửa tay `.drawio`.

### Sơ đồ hoạt động

- Mỗi hình thoi là một **câu hỏi** ("Mật khẩu đúng?"), các nhánh là **câu trả lời** ("Đúng" / "Sai"). Câu hỏi bắt buộc ghi trong MD (dòng `R…?`) và được **vẽ trong hình thoi** (D-55); nhãn nhánh vẫn phải đủ nghĩa khi đứng một mình ("Mật khẩu sai", không chỉ "Sai" nếu dễ nhầm). Câu hỏi ngắn gọn, khoảng 60 ký tự trở xuống, để hình thoi không quá to. Không để nhánh trống nhãn.
- QT-1, QT-3 đã chốt nên các file `.drawio` của chúng chưa vẽ lại theo cách này; khi vẽ lại các QT đó phải có người chốt đồng ý (mục 0).
- Tối đa **3 nhánh** mỗi cổng; nhiều hơn thì tách thành hai cổng nối tiếp.
- Ô hành động ghi rõ **ai làm**: "Khách…", "Nhân viên…", "Hệ thống…". Một ô một việc.
- Lỗi người dùng sửa được (sai mật khẩu, thiếu dữ liệu) thì **quay lại** bước nhập, không kết thúc luồng.
- Mỗi nhánh cuối đều đi tới `KẾT THÚC`; mọi ô phải đi tới được từ `BẮT ĐẦU` (công cụ kiểm tra).
- Sơ đồ cấp quy trình (HĐQT) chỉ ghi bước lớn kèm mã use case trong ngoặc; chi tiết để ở HĐ-x.y.

### Sơ đồ use case

- Tác nhân chỉ là **người** hoặc **hệ thống bên ngoài** (Google, Gmail, SePay, VNPAY, sàn, ứng dụng ngoài). Không dùng "Hệ thống", "Bộ lập lịch" làm tác nhân. Việc chạy theo giờ vẽ thành use case «extend» của use case chính (D-36).
- Vai trò được gán (Người giao hàng, Nhân viên kho) chỉ là tác nhân ở use case **họ trực tiếp dùng**.
- Tác nhân chính bên trái, tác nhân phụ / hệ thống ngoài bên phải.
- «include»: bước **luôn** xảy ra, mũi tên từ use case gốc tới use case con (`m include u1`).
  «extend»: bước **chỉ xảy ra khi có điều kiện**, mũi tên từ use case mở rộng về use case gốc (`u2 extend m`).
- Chủ tiệm làm được mọi việc của Nhân viên: `cta kế thừa nv`, không nối Chủ tiệm lặp lại vào từng use case.
- Không viết tắt khó hiểu (không "BCC", "NCC" trong câu chữ dài); tên use case là cụm động từ.
- Gộp hay bỏ use case thì **đánh số lại cho liền** trong quy trình đó (HĐ, TT, US, KT và tên file sơ đồ đổi theo), rồi ghi mã cũ → mã mới vào bảng đổi mã ở `docs/BA/decision/quyet-dinh.md` mục 3 (D-61).

### Đặc tả use case

- Luồng chính đánh số, câu bắt đầu bằng "Tác nhân…" hoặc "Hệ thống…".
- Luồng phụ ghi "Tại bước n, điều kiện: xử lý; quay lại bước m" để khớp với nhánh trong sơ đồ hoạt động.
- Thông báo cho người dùng để trong ngoặc kép, đúng câu chữ sẽ hiện trên màn hình.
- Con số (giới hạn, thời hạn, phí) là tham số cấu hình có giá trị mặc định (D-27).
- Chỗ chưa chốt dẫn mã Q-xx; không tự quyết thay nhóm.

### Sơ đồ tuần tự

- Thứ tự đối tượng: tác nhân → màn hình (`frmXxx`, boundary) → điều khiển (`XxxController`, `XxxService`, control) → bảng (`tblXxx`, entity).
- Thông điệp gọi `->`, trả về `-->`; đánh số liên tục từ 1.
- Nhánh dùng khung `alt` (có `else`), `opt`, `break`, `loop`; khung được lồng nhau.
- Lỗi ghi CSDL chung không vẽ lại ở từng sơ đồ; ghi chú "xem TT-MAU".

## 3. Khi kiểm tra đè báo lỗi

`kiem_tra.py --de` báo đường cắt qua ô, hai đường cắt nhau, ô chồng ô, nhãn bị đè. Cách sửa, theo thứ tự nên thử:

1. Đổi **thứ tự khai báo** trong khối (thứ tự dòng `uc:`, thứ tự nút `A…`): bộ vẽ xếp theo thứ tự này.
2. Rút gọn chữ trong ô / nhãn quá dài.
3. Tách cổng nhiều nhánh, hoặc tách sơ đồ quá lớn thành hai sơ đồ.
4. Đổi bên của tác nhân (trái / phải) trong sơ đồ use case.

"Hai đường cắt nhau" đôi khi không tránh được (vòng lặp quay lui phải vượt qua nhánh khác); chấp nhận được nếu chỉ 1–2 chỗ và hình vẫn dễ đọc. Đường cắt qua hình, ô chồng ô, nhãn bị đè thì phải sửa.

Cảnh báo "không tìm được đường vòng không cắt hình" khi vẽ là mũi tên quay lui bị buộc đi sát mép phải; xem bằng `kiem_tra.py --de` rồi sửa như trên nếu có chỗ đè.

## 4. Báo cáo

- Chạy `python docs/md/cong-cu/bao_cao_pdf.py` để xuất `docs/BA/report/Bao-cao-phan-tich-QT1-QT7.pdf`. Sau mục lục và hướng dẫn đọc là cây chức năng; tiếp theo là QT-1 đến QT-7, mỗi QT kết thúc bằng ma trận CRUD; sau phần sơ đồ dùng chung là một trang sơ đồ lớp toàn hệ thống. Trình bày theo `docs/BA/input/Huong dan trinh bay bao cao.docx` (D-94): A4 dọc toàn bộ, lề 2 / 2 / 2,5 / 2 cm, Times New Roman 13, số trang giữa chân trang; sơ đồ khổ ngang xoay 90° trong trang. Thêm `--tam <thư mục>` để giữ PDF sơ đồ đã xuất giữa các lần chạy.
- Cây chức năng sinh từ danh sách QT và UC trong MD, trình bày bằng ô chữ nhật trắng viền đen và đường nối vuông góc. Dùng `bao_cao_pdf.py --cay` nếu chỉ cần sinh lại file `.drawio` trong `docs/business/process/_chung/`. Sơ đồ lớp sinh bằng `so_do_lop.py`.
- Ma trận CRUD lấy các thao tác từ `ma-tran-CRUD-QTn.md`, bổ sung tên use case từ MD tổng. Trình bày trên A4 dọc, viền đen, nền trắng và chỉ tô xám nhạt hàng tiêu đề. Hàng là bảng dữ liệu hoặc thực thể; cột là mã và tên use case (tối đa 7 cột use case mỗi trang). Dòng ký hiệu nằm dưới bảng ở mọi trang; các ghi chú khác (cách đọc, nguồn, đối chiếu mã) in một lần dưới trang bảng cuối, không vừa thì sang trang "(ghi chú)" ngay sau. Dấu `*` sau tên thực thể vẫn có nghĩa là chưa có bảng tương ứng trong schema prototype.
- `--png <thư mục>` xuất thêm ảnh PNG từng trang (`<tên file>__<trang>.png`) để chèn vào báo cáo Word.

## 5. Các file

| File | Việc |
|---|---|
| `luong-nghiep-vu.md` | Nguồn: toàn bộ luồng, sơ đồ, đặc tả; phụ lục quyết định và câu hỏi mở |
| `cong-cu/docmd.py` | Đọc MD, kiểm tra cú pháp và logic từng khối |
| `cong-cu/drawkit.py` | Vẽ trang draw.io (bố cục tự động), đặt cổng mũi tên cho sơ đồ hoạt động |
| `cong-cu/ve_so_do.py` | MD → các file `.drawio` trong `docs/business/process/` |
| `cong-cu/kiem_tra.py` | Kiểm tra MD; `--de`: kiểm tra chỗ đè trên sơ đồ đã vẽ |
| `cong-cu/bao_cao_pdf.py` | Xuất PDF / PNG và ghép báo cáo PDF |
| `cong-cu/so_do_lop.py` | Sinh sơ đồ lớp toàn hệ thống (D-94) |
