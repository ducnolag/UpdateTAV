# TÀI LIỆU BA — ĐỐI CHIẾU SEQUENCE DIAGRAM QT-02

## 1. Phạm vi và nguyên tắc

- Nguồn: `noi dung bai toan.txt`, `QT02_Ban_hang_online.docx`, `Bieu_do_ca_su_dung_QT_02.drawio` (đọc trực tiếp XML).
- Không có tệp `QT01_Sequence_Diagram_UML25.drawio` và không có Activity Diagram QT-02 trong bộ tài liệu hiện nhận được, vì vậy chưa xác minh được tính đồng nhất 1:1 với mẫu QT-01 hoặc Activity.
- Các sơ đồ là **thiết kế logic dự kiến** theo PHP 8 thuần, MVC + Service + Repository + MariaDB, không phải sơ đồ các lớp, hàm hay bảng đã kiểm chứng từ source code.
- Có 18 sơ đồ đã tạo: SD01–SD05, SD06A–B, SD07–SD10, SD11A–B, SD12–SD16. SD17 **không tạo** vì VNPAY chưa đủ đặc tả luồng và có điều kiện tiến độ.
- Ký pháp: Actor / Participant / Lifeline / Activation / Message (đồng bộ, bất đồng bộ, trả về) / `alt`, `opt`, `ref`, Self Message / UML note.

## 2. Bảng bao phủ 24 chức năng

| Mã UC | Tên chức năng | Sequence Diagram | Thể hiện | Ghi chú |
| --- | --- | --- | --- | --- |
| QT02.01 | Xem danh mục món ăn | QT02-SD01 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.02 | Tìm kiếm món ăn | QT02-SD01 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.03 | Xem chi tiết món ăn | QT02-SD01 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.04 | Quản lý giỏ hàng | QT02-SD02 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.05 | Kiểm tra khu vực giao hàng | QT02-SD03 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.06 | Tính phí giao hàng | QT02-SD03 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.07 | Áp dụng mã giảm giá | QT02-SD04 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.08 | Áp dụng khuyến mãi theo khung giờ | QT02-SD04 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.09 | Áp dụng ưu đãi chéo giữa các nhóm món | QT02-SD04 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.10 | Đặt hàng | QT02-SD05 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.11 | Thanh toán khi nhận hàng (COD) | QT02-SD06A, QT02-SD06B | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.12 | Thanh toán chuyển khoản VietQR | QT02-SD07 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.13 | Xác nhận thanh toán qua SePay | QT02-SD08 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.14 | Gửi email xác nhận đơn hàng | QT02-SD09 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.15 | Theo dõi đơn và lịch sử mua hàng | QT02-SD13 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.16 | Hủy đơn hàng | QT02-SD14 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.17 | Tiếp nhận và xác nhận đơn | QT02-SD10 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.18 | Cập nhật chuẩn bị và giao món | QT02-SD11A, QT02-SD11B | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.19 | Hoàn tất đơn hàng | QT02-SD12 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.20 | Tích điểm và xếp hạng khách | QT02-SD12 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.21 | Tự động trừ kho nguyên liệu | QT02-SD12 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.22 | Đánh giá sản phẩm | QT02-SD16 | Nhánh/fragment và tương tác | Luồng BA đề xuất, chưa được duyệt nghiệp vụ |
| QT02.23 | Cấu hình chương trình khuyến mãi | QT02-SD15 | Nhánh/fragment và tương tác | Lược đồ logic theo đặc tả |
| QT02.24 | Thanh toán VNPAY | QT02-SD05 (nhánh lựa chọn có điều kiện); SD17 chưa lập | Chỉ nêu phương thức | Chưa đủ đặc tả thanh toán VNPAY; có thể đợt 2 |


## 3. Quan hệ Include/Extend — đọc từ file Use Case QT-02

Có 9 quan hệ liên UC được biểu diễn trực tiếp bằng edge trong XML của biểu đồ Use Case; không suy diễn từ tên chức năng.

| Use Case nguồn | Quan hệ | Use Case đích | Thể hiện trong Sequence |
| --- | --- | --- | --- |
| QT02.10 | include | QT02.05 | SD05 ref SD03 tại bước kiểm tra giao hàng |
| QT02.10 | include | QT02.06 | SD05 ref SD03 tại bước tính phí giao hàng |
| QT02.07 | extend | QT02.10 | SD04 opt mã giảm giá; SD05 ref SD04 |
| QT02.08 | extend | QT02.10 | SD04 kiểm tra thời gian; SD05 ref SD04 |
| QT02.09 | extend | QT02.10 | SD04 kiểm tra nhóm món; SD05 ref SD04 |
| QT02.16 | extend | QT02.15 | SD13 opt ref SD14 khi khách yêu cầu |
| QT02.22 | extend | QT02.15 | SD13 opt ref SD16, BA đề xuất |
| QT02.19 | include | QT02.20 | SD12 trong nhánh hoàn tất thành công, bắt buộc |
| QT02.19 | include | QT02.21 | SD12 trong nhánh hoàn tất thành công, bắt buộc |


**Diễn giải ký pháp:** `include` được chuyển thành bước xử lý bắt buộc hoặc `ref` bắt buộc trong phạm vi Use Case cha; `extend` được mô hình hóa tại điểm mở rộng bằng `opt` hoặc guard điều kiện. Không đưa đường «include» / «extend» từ Use Case sang Sequence Diagram.

## 4. Actor và Participant theo biểu đồ

| Mã | Tác nhân chính | Đối tượng nội bộ | Dịch vụ bên ngoài | Lý do |
| --- | --- | --- | --- | --- |
| QT02-SD01 | Khách hàng | Giao diện thực đơn, Controller sản phẩm, Service sản phẩm, Repository sản phẩm, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD02 | Khách hàng | Giao diện giỏ hàng, Controller giỏ hàng, Service giỏ hàng, Repository giỏ hàng, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD03 | Khách hàng | Giao diện đặt hàng, Controller đặt hàng, Service giao hàng, Repository, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD04 | Khách hàng | Giao diện đặt hàng, Controller đặt hàng, Service khuyến mãi, Repository, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD05 | Khách hàng | Giao diện đặt hàng, Controller đặt hàng, Service đơn hàng, Repository đơn hàng, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD06A | Khách hàng | Giao diện đặt hàng, Controller đơn hàng, Service đơn hàng, Repository đơn hàng, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD06B | Khách hàng, Người giao hàng, Nhân viên | Giao diện quản lý đơn, Controller đơn hàng, Service thanh toán, Repository / dữ liệu | Không | Chỉ giữ đối tượng xuất hiện trong tương tác; bếp/tài xế là công việc vật lý |
| QT02-SD07 | Khách hàng | Giao diện thanh toán, Controller thanh toán, Service thanh toán, Repository đơn hàng, Cơ sở dữ liệu | Ứng dụng ngân hàng | Phân tách đúng theo trách nhiệm logic |
| QT02-SD08 | (Không có actor trực tiếp; luồng hệ thống) | Controller tiếp nhận giao dịch, Service thanh toán, Repository, Cơ sở dữ liệu | SePay | Phân tách đúng theo trách nhiệm logic |
| QT02-SD09 | Khách hàng | Service đơn hàng | Dịch vụ email | Phân tách đúng theo trách nhiệm logic |
| QT02-SD10 | Nhân viên | Giao diện quản lý đơn, Controller đơn hàng, Service đơn hàng, Repository đơn hàng, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD11A | Nhân viên, Nhân viên bếp | Giao diện quản lý đơn, Controller đơn hàng, Service đơn hàng, Repository, Cơ sở dữ liệu | Không | Chỉ giữ đối tượng xuất hiện trong tương tác; bếp/tài xế là công việc vật lý |
| QT02-SD11B | Nhân viên, Người giao hàng, Khách hàng | Giao diện quản lý đơn, Controller đơn hàng, Service đơn hàng, Repository / dữ liệu | Không | Chỉ giữ đối tượng xuất hiện trong tương tác; bếp/tài xế là công việc vật lý |
| QT02-SD12 | Nhân viên | Giao diện quản lý đơn, Controller đơn hàng, Service đơn hàng, Service khách hàng, Service kho, Repository, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD13 | Khách hàng | Giao diện đơn hàng tôi, Controller đơn hàng, Service đơn hàng, Repository đơn hàng, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD14 | Khách hàng | Giao diện đơn hàng tôi, Controller đơn hàng, Service đơn hàng, Repository đơn hàng, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD15 | Chủ cửa hàng | Giao diện khuyến mãi, Controller khuyến mãi, Service khuyến mãi, Repository khuyến mãi, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |
| QT02-SD16 | Khách hàng | Giao diện đánh giá, Controller đánh giá, Service đánh giá, Repository, Cơ sở dữ liệu | Không | Phân tách đúng theo trách nhiệm logic |


## 5. Combined Fragment và Interaction Use

| Sơ đồ | Toán tử | Guard / điều kiện | Nội dung tham chiếu hoặc căn cứ |
| --- | --- | --- | --- |
| QT02-SD01 | alt | [Chọn nhóm món] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD01 | opt | [Khách chọn thêm vào giỏ] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD01 | ref | Không áp dụng | QT02-SD02 — Quản lý giỏ hàng |
| QT02-SD02 | alt | [Thêm món] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD02 | alt | [Dữ liệu hợp lệ] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD02 | opt | [Khách tiếp tục điều chỉnh] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD03 | alt | [Thông tin không hợp lệ] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD03 | alt | [Địa chỉ thuộc phạm vi] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD04 | opt | [Khách nhập mã giảm giá] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD05 | ref | Không áp dụng | QT02-SD03 — Kiểm tra và tính phí giao |
| QT02-SD05 | ref | Không áp dụng | QT02-SD04 — Tính và áp dụng khuyến mãi |
| QT02-SD05 | alt | [Dữ liệu đặt hàng hợp lệ] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD05 | alt | [COD và đơn đã tạo] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD05 | ref | Không áp dụng | QT02-SD06A — Ghi nhận COD khi đặt |
| QT02-SD05 | ref | Không áp dụng | QT02-SD07 — Thanh toán chuyển khoản |
| QT02-SD06B | ref | Không áp dụng | QT02-SD10 — Nhân viên xác nhận đơn |
| QT02-SD06B | ref | Không áp dụng | QT02-SD11B — Bàn giao và giao món |
| QT02-SD06B | alt | [Kết quả hợp lệ] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD06B | ref | Không áp dụng | QT02-SD12 — Hoàn tất khi đủ điều kiện |
| QT02-SD07 | ref | Không áp dụng | QT02-SD08 — SePay đối chiếu tiền về |
| QT02-SD08 | alt | [Giao dịch hợp lệ, đúng tiền, chưa ghi nhận] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD09 | opt | [Đơn đủ điều kiện gửi email — cần xác nhận thời điểm] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD10 | alt | [Đơn đủ điều kiện xác nhận] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD11A | ref | Không áp dụng | QT02-SD11B — Bàn giao và giao món |
| QT02-SD11B | opt | [Đơn thanh toán COD] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD11B | ref | Không áp dụng | QT02-SD12 — Hoàn tất khi đủ điều kiện |
| QT02-SD12 | alt | [Đủ điều kiện hoàn tất] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD13 | alt | [Đơn thuộc khách hiện tại] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD13 | opt | [Khách yêu cầu hủy đơn] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD13 | ref | Không áp dụng | QT02-SD14 — Hủy đơn hàng |
| QT02-SD13 | opt | [Khách muốn đánh giá món] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD13 | ref | Không áp dụng | QT02-SD16 — Đánh giá (BA đề xuất) |
| QT02-SD14 | alt | [Đơn không thuộc khách] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD14 | opt | [Đơn được hủy nhưng đã thanh toán] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD15 | alt | [Tạo chương trình mới] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD15 | alt | [Cấu hình hợp lệ] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |
| QT02-SD16 | alt | [Đủ điều kiện đánh giá] | Rẽ nhánh / tùy chọn theo nghiệp vụ QT-02 |


## 6. Trạng thái xử lý đơn hàng và thanh toán

| Nghiệp vụ | Trạng thái trước | Điều kiện | Trạng thái sau | Biểu đồ |
| --- | --- | --- | --- | --- |
| Đặt VietQR | Chưa có đơn | Đơn được tạo, chưa có xác nhận nhận tiền | Chờ thanh toán; chưa xác nhận thanh toán | SD05, SD07 |
| SePay nhận được giao dịch hợp lệ | Chờ thanh toán | Trùng khớp đơn, đúng số tiền, không bị trùng, trạng thái cho phép | Chờ xác nhận; thanh toán đã được xác nhận | SD08 |
| COD khi đặt | Chưa có đơn | Chọn COD, đơn tạo thành công | Chờ xác nhận; chưa thanh toán | SD05, SD06A |
| Nhân viên xác nhận | Chờ xác nhận | Đơn đáp ứng được, trạng thái hợp lệ | Đã xác nhận; thanh toán độc lập | SD10 |
| Chuẩn bị | Đã xác nhận | Nhân viên chuyển chế biến | Đang chuẩn bị | SD11A |
| Giao hàng | Đang chuẩn bị | Đơn đã bàn giao cho người giao | Đang giao hàng | SD11B |
| COD thu tiền | Đang giao hàng | Đã thu và nhân viên ghi nhận | Đang giao hàng; đã thanh toán | SD06B |
| Hoàn tất | Đang giao hàng | Đã giao thành công, kiểm tra thanh toán, không xử lý trùng | Hoàn tất; tích điểm và trừ kho | SD12 |
| Hủy trước xác nhận | Chờ thanh toán / chờ xác nhận | Khách sở hữu đơn, đơn còn đủ điều kiện | Đã hủy; nếu đã trả tiền thì cần xử lý hoàn tiền | SD14 |


**Chú ý:** Trạng thái đơn hàng và trạng thái thanh toán là hai trục khác nhau. Không đồng nhất “đã chuyển tiền” với “website đã xác nhận tiền về”, “đã xác nhận đơn” với “hoàn tất”, “đã hủy” với “đã hoàn tiền”.

## 7. Các vấn đề mâu thuẫn hoặc cần giải quyết

| Hạng mục | Điểm chưa thống nhất / thiếu nguồn | Ảnh hưởng / phương án BA |
| --- | --- | --- |
| Thời điểm trừ kho | `noi dung bai toan.txt` mục MariaDB nói thao tác đặt hàng, trừ kho, khuyến mãi dùng cùng transaction; `QT02_Ban_hang_online.docx` mục 2.10 quy định trừ kho khi hoàn tất. | Ưu tiên mô tả nghiệp vụ tại QT-02 trong SD12, cần chốt trước lập trình, không ngầm thiết lập transaction. |
| Thời điểm gửi email | QT-02 có chức năng gửi email xác nhận nhưng không quy định rõ trigger đặt hàng/thanh toán/xác nhận. | SD09 thể hiện chỉ khi đủ điều kiện và ghi chú cần xác nhận trigger. |
| Phạm vi giao hàng | Dữ liệu 3 quận ở website cũ; website mới chưa được chủ tiệm xác nhận. | SD03 ghi chú phạm vi khảo sát, không hard-code phí. |
| Khuyến mãi | Chưa có thứ tự ưu tiên, cộng dồn, số mã/đơn, điều kiện khách mới chính thức. | SD04 chỉ đánh giá, áp dụng theo quy tắc có cấu hình; không suy ra ưu tiên. |
| VietQR / SePay | Chưa có đặc tả chi tiết cấu trúc và xác thực thông báo, chính sách thiếu/thừa/trùng/sai nội dung. | SD07, SD08 giữ ở mức thiết kế logic, các ngoại lệ là đề xuất BA. |
| Bên thứ ba / tài xế / bếp | Chưa có nền tảng riêng cho bếp và người giao hàng. | SD06B, SD11A/B dùng actor vật lý, không bịa tài khoản/app. |
| Chính sách hoàn tiền | Không có quy tắc hoàn tiền tự động. | SD14 chỉ ghi nhận cần xử lý. |
| Đánh giá sản phẩm | QT02.22 là BA đề xuất, chưa có chính sách hoàn chỉnh. | SD16 là đề xuất, không được coi là phê duyệt. |
| VNPAY | Đề cập thanh toán VNPAY nhưng chưa có luồng kỹ thuật chính thức; phụ thuộc tiến độ. | Chỉ thể hiện như lựa chọn có điều kiện trong SD05; chưa có SD17. |


## 8. Ranh giới thiết kế

- Quy trình được mô hình hóa ở mức thiết kế logic; không tự đặt tên hàm PHP, bảng dữ liệu, API, webhook hoặc kiến trúc hàng đợi.
- `SePay` gửi thông tin tới Controller máy chủ; không được cập nhật MariaDB trực tiếp.
- VietQR là cách mã hóa thông tin thanh toán; không có lifeline “API VietQR” khi nguồn không chỉ rõ dịch vụ.
- Email chỉ có Service đơn hàng, Dịch vụ email và Khách hàng; kết quả gửi là thông tin bổ sung, không hủy đơn vì lỗi email.
- Các tương tác giao/nhận là hành vi vật lý độc lập; không dựng activation liên tục trong lúc chế biến/giao hàng.
- Không bổ sung cơ chế polling, WebSocket, timeout, retry, tạm giữ kho, giới hạn giỏ, GPS hoặc đối soát tự động với sàn.

## 9. Quyết định về số lượng biểu đồ

Bộ gồm 18 tab và 18 Draw.io độc lập: SD06 chia A/B để tách thời điểm chọn COD khi đặt và thời điểm ghi nhận thu tiền khi giao; SD11 chia A/B để tách chế biến và bàn giao/giao. Những phần còn lại giữ tên SD chính. SD17 không được tạo vì nguồn chưa đủ mô hình hóa trung thực.

## 10. Lưu ý về chất lượng trước nghiệm thu

Đã kiểm tra bằng phần mềm: XML parse hợp lệ; mọi Message đều có source/target tồn tại; mọi `ref` đến sơ đồ hiện có; có 18 file Draw.io, 18 PNG và một file tổng hợp. Ảnh PNG được tạo từ chính bộ sự kiện và tọa độ dùng cho Draw.io.
Chưa kiểm tra bằng ứng dụng **Draw.io Desktop** thực tế trong môi trường này, nên các vấn đề hiển thị/đường tự định tuyến đặc thù của Desktop cần kiểm tra khi mở ngoại tuyến. Không đánh dấu đạt cho hạng mục đó.