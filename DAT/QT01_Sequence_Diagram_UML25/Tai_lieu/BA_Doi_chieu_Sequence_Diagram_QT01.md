# HỒ SƠ ĐỐI CHIẾU – QT-01 SEQUENCE DIAGRAM UML 2.5

**Dự án:** Tiệm Ăn Vặt Ngon Nhất Thế Giới  
**Ngày lập:** 04/12/2026  
**Mức độ:** Design Sequence Diagram – thiết kế logic dự kiến; không khẳng định source code đã hiện thực.

## 1. Tài liệu và thứ tự ưu tiên

- `noi dung bai toan.txt`: kiến trúc và bảo mật (PHP 8, MVC + Service + Repository, MariaDB).
- `QT01_Tai_khoan_va_truy_cap.docx`: luồng chính, ngoại lệ và trạng thái nghiệp vụ.
- Nội dung XML đã truy xuất từ **QT01_Use_Case_UML25.drawio** và **QT01_Use_Case_Tong_the.drawio** trong kho tài liệu dự án: đối chiếu tác nhân, 11 chức năng và 3 quan hệ UML (xem phần 4). Việc truy xuất được văn bản XML không đồng nghĩa đã mở tệp gốc trong Draw.io Desktop.
- Không có tệp Activity Diagram QT-01 được cung cấp để đối chiếu trực quan.

## 2. Bảng đối chiếu 11 chức năng và 9 Sequence Diagram

| Mã chức năng | Tên chức năng | Mã Sequence Diagram | Tên Sequence Diagram | Cách thể hiện | Ghi chú |
| --- | --- | --- | --- | --- | --- |
| QT01.01 | Đăng ký tài khoản | QT01-SD01 | Đăng ký tài khoản | Toàn bộ luồng chính và lỗi đăng ký | Nghiệp vụ đã mô tả |
| QT01.02 | Đăng nhập bằng tài khoản và mật khẩu | QT01-SD02 | Đăng nhập bằng tài khoản và mật khẩu | Xác thực, kiểm tra quyền, khởi tạo phiên | Điều hướng vai trò đề xuất |
| QT01.03 | Đăng nhập bằng Google | QT01-SD03 | Đăng nhập bằng Google | Google xác thực; tra cứu liên kết tài khoản | Chính sách liên kết chưa xác nhận |
| QT01.04 | Quên và đặt lại mật khẩu | QT01-SD04 | Quên và đặt lại mật khẩu | Hai giai đoạn tương tác độc lập | Mã và liên kết một lần BA đề xuất |
| QT01.05 | Đăng xuất | QT01-SD09 | Đăng xuất | Hủy phiên đăng nhập hiện tại | Không giả định ghi nhật ký |
| QT01.06 | Xem thông tin tài khoản | QT01-SD05 | Quản lý thông tin tài khoản cá nhân | Luồng chính truy xuất và hiển thị thông tin | Luồng chính |
| QT01.07 | Cập nhật thông tin cá nhân | QT01-SD05 | Quản lý thông tin tài khoản cá nhân | opt: mở rộng khi người dùng chọn sửa | BA phân rã bổ sung |
| QT01.08 | Đổi mật khẩu | QT01-SD06 | Đổi mật khẩu | Xác thực mật khẩu hiện tại rồi cập nhật | BA phân rã bổ sung |
| QT01.09 | Quản lý tài khoản nhân viên | QT01-SD07 | Quản lý tài khoản và phân quyền nhân viên | Tạo/cập nhật tài khoản và vai trò | BA phân rã; chỉ quyền chủ cửa hàng |
| QT01.10 | Phân quyền truy cập | QT01-SD07; QT01-SD08 | Quản lý tài khoản và phân quyền nhân viên; Kiểm soát quyền truy cập | Gán vai trò trong quản lý; kiểm tra quyền khi truy cập | Hành vi include và kiểm tra phía máy chủ |
| QT01.11 | Ghi nhận nhật ký thao tác quan trọng | QT01-SD07 | Quản lý tài khoản và phân quyền nhân viên | Hệ thống tự ghi nhật ký sau lưu thay đổi | Chỉ xác nhận cho thao tác quản lý tài khoản |


## 3. Actor và Participant

| Mã biểu đồ | Tác nhân chính | Đối tượng nội bộ | Hệ thống bên ngoài | Giải thích lựa chọn |
| --- | --- | --- | --- | --- |
| QT01-SD01 | Khách hàng | Giao diện; Controller; Service; Repository; CSDL | Không | Khách hàng đăng ký; kiểm tra dữ liệu, trùng định danh, băm mật khẩu và lưu. |
| QT01-SD02 | Người dùng | Giao diện; Controller; Service; Repository; CSDL; Quản lý phiên | Không | Xác thực tài khoản và mật khẩu, điều kiện truy cập, vai trò, khởi tạo phiên. |
| QT01-SD03 | Khách hàng | Giao diện; Controller; Service; Repository; CSDL; Quản lý phiên | Google | Dịch vụ Google xác thực; hệ thống đối chiếu liên kết rồi mới khởi tạo phiên. |
| QT01-SD04 | Người dùng | Giao diện; Controller; Service; Repository; CSDL | Dịch vụ email | Yêu cầu gửi email; sau đó người dùng truy cập liên kết ở lần tương tác khác. |
| QT01-SD05 | Người dùng | Giao diện; Controller; Service; Repository; CSDL | Không | Xem thông tin bắt buộc; cập nhật chỉ trong nhánh opt. |
| QT01-SD06 | Người dùng | Giao diện; Controller; Service; Repository; CSDL | Không | Người dùng đã đăng nhập và có mật khẩu hiện tại để xác thực. |
| QT01-SD07 | Chủ cửa hàng | Giao diện; Controller; Service; Repository; CSDL | Không | Chủ cửa hàng quản lý tài khoản; hệ thống kiểm tra quyền và tự động ghi nhật ký. |
| QT01-SD08 | Người dùng | Giao diện; Controller; Middleware quyền; Quản lý phiên; Xử lý chức năng | Không | Middleware kiểm tra phiên và quyền khi có yêu cầu truy cập chức năng. |
| QT01-SD09 | Người dùng | Giao diện; Controller; Quản lý phiên | Không | Một tương tác ngắn: nhận yêu cầu, hủy phiên hiện tại và điều hướng. |


**Nguyên tắc tối giản:** Đăng xuất không có Repository/CSDL; quản lý tài khoản nhân viên không đưa Nhân viên thành Actor; các thành phần nội bộ không vẽ người que. Các tên lớp là vai trò logic, không phải tên lớp PHP thực tế.

## 4. Quan hệ Use Case – Sequence Diagram

| UC nguồn | Quan hệ | UC đích | Diagram | Diễn giải trình tự | Ghi chú |
| --- | --- | --- | --- | --- | --- |
| QT01.07 | «extend» | QT01.06 | QT01-SD05 | opt [Người dùng chọn chỉnh sửa thông tin] | Xem thông tin không bắt buộc cập nhật |
| QT01.09 | «include» | QT01.10 | QT01-SD07 | Chủ cửa hàng xác định vai trò; hệ thống kiểm tra quyền và lưu vai trò | SD08 mô tả riêng việc kiểm tra quyền khi truy cập chức năng |
| QT01.09 | «include» | QT01.11 | QT01-SD07 | Tự động ghi nhật ký khi tài khoản/ vai trò đã được thay đổi | Không mở rộng ghi nhật ký cho các chức năng chưa được đặc tả |


Quan hệ `include` và `extend` không được vẽ thành mũi tên trực tiếp trong Sequence Diagram. Chúng được chuyển thành hành vi tương tác nghiệp vụ tại đúng vị trí.

## 5. Combined Fragment và điều kiện quan trọng

| Diagram | Loại | Điều kiện | Hành vi | Căn cứ |
| --- | --- | --- | --- | --- |
| QT01-SD01 | alt | [Thông tin không hợp lệ] / [Thông tin hợp lệ] | Từ chối hoặc tiếp tục kiểm tra trùng | QT01 2.1 |
| QT01-SD01 | alt | [Tài khoản đã tồn tại] / [Chưa tồn tại] | Từ chối hoặc tạo tài khoản | QT01 2.1 |
| QT01-SD01 | alt | [Lưu thất bại] / [Thành công] | Thông báo lỗi hoặc hoàn tất đăng ký | QT01 2.1 |
| QT01-SD02 | alt | [Đầu vào không hợp lệ] / [Hợp lệ] | Dữ liệu đăng nhập hợp lệ | QT01 2.2 |
| QT01-SD02 | alt | [Sai xác thực] / [Đúng] | Từ chối hoặc kiểm tra truy cập | QT01 2.2 |
| QT01-SD02 | alt | [Không được truy cập] / [Được truy cập] | Không tạo phiên hoặc tạo phiên | QT01 2.2 |
| QT01-SD03 | alt | [Không xác thực] / [Có phản hồi] | Google từ chối hoặc trả kết quả | QT01 2.3 |
| QT01-SD03 | alt | [Kết quả không hợp lệ] / [Hợp lệ] | Kiểm tra kết quả Google | QT01 2.3 |
| QT01-SD03 | alt | [Đã liên kết] / [Chưa liên kết] | Tra cứu theo chính sách chưa chốt | QT01 2.3 |
| QT01-SD03 | opt | [Đã xác định tài khoản hợp lệ] | Khởi tạo phiên chỉ khi có tài khoản hợp lệ | QT01 2.3 |
| QT01-SD04 | alt | [Có tài khoản] / [Không có tài khoản] | Gửi email nếu tìm được tài khoản | QT01 2.4 |
| QT01-SD04 | alt | [Liên kết không hợp lệ] / [Hợp lệ] | Từ chối hoặc hiển thị biểu mẫu | QT01 2.4 |
| QT01-SD04 | alt | [Mật khẩu mới không hợp lệ] / [Hợp lệ] | Từ chối hoặc cập nhật | QT01 2.4 |
| QT01-SD04 | alt | [Cập nhật thành công] / [Lỗi cập nhật] | Kết quả đổi mật khẩu | QT01 2.4 |
| QT01-SD05 | opt | [Người dùng chọn chỉnh sửa thông tin] | Luồng cập nhật tùy chọn | QT01 2.5 + quan hệ extend |
| QT01-SD05 | alt | [Dữ liệu cập nhật không hợp lệ] / [Hợp lệ] | Trả lỗi hoặc lưu | QT01 2.5 |
| QT01-SD05 | alt | [Lưu thành công] / [Lỗi] | Thông báo sau lưu | QT01 2.5 |
| QT01-SD06 | alt | [Mật khẩu hiện tại sai] / [Đúng] | Xác thực mật khẩu hiện tại | QT01 2.6 |
| QT01-SD06 | alt | [Mật khẩu mới không hợp lệ] / [Hợp lệ] | Xác nhận mật khẩu mới | QT01 2.6 |
| QT01-SD06 | alt | [Lưu thành công] / [Lỗi] | Kết quả đổi mật khẩu | QT01 2.6 |
| QT01-SD07 | alt | [Tạo mới] / [Cập nhật] | Phân biệt mục tiêu thao tác | QT01 2.7 |
| QT01-SD07 | alt | [Không có quyền] / [Có quyền] | Kiểm tra quyền thực hiện | QT01 2.7 |
| QT01-SD07 | alt | [Dữ liệu không hợp lệ] / [Hợp lệ] | Kiểm tra thông tin và vai trò | QT01 2.7 |
| QT01-SD07 | alt | [Lưu thất bại] / [Thành công] | Ghi nhật ký chỉ ở nhánh lưu thành công | QT01 2.7 |
| QT01-SD08 | alt | [Chức năng công khai] / [Yêu cầu đăng nhập] | Kiểm tra yêu cầu chức năng | QT01 2.8 |
| QT01-SD08 | alt | [Phiên không hợp lệ] / [Hợp lệ] | Từ chối hoặc tiếp tục kiểm tra quyền | QT01 2.8 |
| QT01-SD08 | alt | [Không có quyền] / [Có quyền] | Từ chối hoặc thực hiện chức năng | QT01 2.8 |


Các `alt` có Guard rõ; `opt` chỉ được dùng khi cập nhật tùy chọn hoặc đã xác định tài khoản hợp lệ. Không tự dựng `loop` vì tài liệu không nêu số lần lặp bắt buộc.

## 6. Danh sách cần xác nhận nghiệp vụ

| Nội dung | Trạng thái |
| --- | --- |
| Cập nhật thông tin cá nhân | BA phân rã bổ sung, các trường được phép sửa chưa được quy định |
| Đổi mật khẩu chủ động | BA phân rã bổ sung, chưa có đặc tả độc lập |
| Đổi mật khẩu với tài khoản chỉ đăng nhập Google | Chưa có chính sách xác thực bằng mật khẩu |
| Quản lý tài khoản nhân viên | Chi tiết trường dữ liệu và quy tắc nghiệp vụ cần đặc tả thêm |
| Điều hướng sau đăng nhập theo vai trò | Phương án được tài liệu QT-01 đề xuất |
| Chính sách liên kết tài khoản Google | Cần xác nhận nếu email Google trùng email tài khoản thường |
| Mã xác thực đặt lại mật khẩu | Cơ chế triển khai BA đề xuất |
| Liên kết đặt lại mật khẩu dùng một lần | Cơ chế triển khai BA đề xuất |
| Thời hạn hiệu lực liên kết | Chưa được xác nhận; không tự đặt số phút |
| Cách phản hồi khi email đặt lại không tồn tại | Tài liệu chưa mô tả |
| Ma trận quyền cho từng vai trò | Chưa có mức quyền chi tiết |
| Phạm vi thao tác phải ghi nhật ký | Ngoài quản lý tài khoản nhân viên chưa được đặc tả đầy đủ |
| Yêu cầu Activity Diagram | Chưa có tệp Activity Diagram QT-01 để đối chiếu |


## 7. Quyết định thiết kế

1. Sử dụng 9 tab tương ứng 9 luồng mục 2 của QT-01. SD04 thể hiện hai tương tác độc lập với phần chia giai đoạn rõ ràng, không giả định diễn ra tức thì.
2. Mỗi Message có hướng và trả về (nếu cần) theo trách nhiệm MVC, Service và Repository; dùng Self Message cho logic nội bộ của Service.
3. Luồng tạo hoặc thay đổi tài khoản nhân viên chỉ lưu nhật ký trong nhánh thay đổi thành công; phạm vi nhật ký khác cần đặc tả thêm.
4. Kiểm soát quyền SD08 diễn ra ở phía máy chủ; không tự áp đặt mã HTTP hay chính sách điều hướng lỗi.
5. Phần xác định chính sách liên kết Google và thời hạn đặt lại mật khẩu để ở mức ghi chú, không mặc định triển khai.

## 8. Kết quả kiểm tra chất lượng và giới hạn

- [x] Có 9 trang trong file Draw.io tổng hợp; có 9 file Draw.io độc lập và 9 ảnh PNG.
- [x] Các file là XML dạng không nén và đã được phân tích cú pháp tự động.
- [x] Các Message đều có `source`/`target` tham chiếu phần tử hợp lệ; thành phần UML tách riêng thành các `mxCell` có thể chỉnh sửa.
- [x] Có ký pháp Actor, Participant, Lifeline nét đứt, Activation, Message, Return, Self Message, `alt`, `opt`, Guard và UML Comment.
- [x] Kết xuất và quan sát sơ bộ bộ ảnh PNG; không phát hiện đứt nét, mất vùng ảnh hoặc tràn lề ngoài trang.
- [x] Chỉ có nét/chữ đen và nền trắng; font khai báo Arial.
- [x] Đủ 11 chức năng và 3 quan hệ từ Use Case XML.
- [ ] Chưa kiểm tra bằng việc trực tiếp mở/chỉnh sửa trong **Draw.io Desktop offline** vì môi trường hiện tại không có ứng dụng này.
- [ ] Chưa đối chiếu Activity Diagram QT-01 vì không có tệp.
- [ ] Chưa xác nhận các quyết định nghiệp vụ tại mục 6 với chủ cửa hàng.


**Lưu ý ảnh:** PNG được kết xuất từ cùng đặc tả vị trí, thông điệp và nhánh tương tác dùng để tạo XML Draw.io; không phải ảnh chụp từ Draw.io Desktop. Các tệp XML được thiết kế theo định dạng mxGraph không nén.
