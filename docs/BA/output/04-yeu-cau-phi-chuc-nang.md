# 04. Yêu cầu phi chức năng (NFR-xx)

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất. Mọi mục tiêu số là gợi ý để có điểm đo; nhóm chọn lại theo hosting và ngân sách thực tế | Ngày: 2026-12-01

| ID | Nhóm | Đề xuất | Mục tiêu gợi ý | Cách kiểm tra |
|---|---|---|---|---|
| NFR-01 | Tốc độ | Trang khách tải nhanh trên điện thoại và mạng 4G | Trang chủ và trang thực đơn: LCP dưới 2,5 giây trên Lighthouse mobile (ngưỡng "tốt" công khai của Google) | Chạy Lighthouse (Chrome DevTools) ở chế độ mobile, ghi điểm vào checklist mỗi lần phát hành |
| NFR-02 | Tốc độ | Ảnh có nhiều kích thước, định dạng nhẹ, tải lười, có width/height | Không xô lệch bố cục (CLS dưới 0,1) | Lighthouse; xem thẻ ảnh trong HTML |
| NFR-03 | Tốc độ máy chủ | Truy vấn có chỉ mục; không truy vấn trong vòng lặp ở các trang danh sách | Trang danh sách phản hồi dưới 500 ms với dữ liệu thử cỡ vài trăm món, vài nghìn đơn (con số cần xác nhận) | Đo thủ công bằng công cụ trình duyệt; bật slow query log khi nghi ngờ |
| NFR-04 | Bảo mật | Chống CSRF, SQL injection, XSS; escape mọi đầu ra; câu lệnh có tham số | Không có lỗi nghiêm trọng khi rà theo danh mục OWASP Top 10 | Checklist thủ công, thử gửi POST thiếu token, chuỗi chứa `<script>` và dấu nháy |
| NFR-05 | Bảo mật | Mật khẩu băm; cookie phiên HttpOnly, SameSite, Secure khi HTTPS; đổi mã phiên khi đăng nhập | Đạt đủ ba thuộc tính cookie | Xem cookie trong DevTools |
| NFR-06 | Bảo mật | Tải ảnh lên: kiểm tra loại theo nội dung, giới hạn dung lượng, tên ngẫu nhiên, thư mục tải lên không chạy được mã; không nhận SVG chưa lọc | Tải thử file `.php` đổi đuôi `.jpg` và file SVG chứa script đều bị từ chối | Thử tay |
| NFR-07 | Bảo mật | Bí mật (khoá API, mật khẩu CSDL) nằm trong cấu hình môi trường, không đưa vào Git; có file mẫu | Không có khoá thật trong lịch sử Git | Tìm chuỗi bí mật trước khi đẩy; rà `.gitignore` |
| NFR-08 | Bảo mật | Header bảo mật và HTTPS ở môi trường thật | Có CSP, X-Content-Type-Options, X-Frame-Options hoặc tương đương; HTTP chuyển sang HTTPS | Kiểm tra bằng công cụ quét header công khai hoặc `curl -I` |
| NFR-09 | Bảo mật | Giới hạn tần suất cho đăng nhập, quên mật khẩu, liên hệ, API công khai | Có phản hồi 429 hoặc thông báo thân thiện khi vượt | Gửi liên tiếp bằng script đơn giản |
| NFR-10 | Dễ tiếp cận | Nhãn cho ô nhập, tương phản đủ, dùng được bằng bàn phím, có văn bản thay thế cho ảnh nội dung | Không có lỗi nghiêm trọng khi chạy kiểm tra tự động (ví dụ Lighthouse Accessibility); duyệt bàn phím qua luồng đặt hàng | Lighthouse + thử tay chỉ bằng bàn phím |
| NFR-11 | Thiết bị | Dùng tốt trên điện thoại trước, máy tính bảng, máy tính | Luồng đặt hàng hoàn thành được ở màn hình 360 px; trang quản trị dùng được trên máy tính bảng | Thử bằng chế độ thiết bị trong DevTools và một máy thật |
| NFR-12 | Trình duyệt | Hai phiên bản gần nhất của các trình duyệt phổ biến | Danh sách trình duyệt do nhóm chốt | Thử tay |
| NFR-13 | SEO | URL thân thiện, tiêu đề/mô tả từng trang, dữ liệu có cấu trúc cho món, `robots.txt`, `sitemap.xml`; trang quản trị và giỏ không cho lập chỉ mục | Trang món và danh mục có `title` và `description` riêng | Xem nguồn trang; Search Console nếu dùng |
| NFR-14 | Sao lưu | CSDL sao lưu tự động hằng ngày, giữ nhiều bản, có bản chép ngoài máy chủ; ảnh tải lên cũng được sao lưu; đã thử khôi phục | Khôi phục thử thành công ít nhất một lần trước khi mở bán | Chạy khôi phục trên máy khác, ghi lại thời gian |
| NFR-15 | Nhật ký | Lỗi máy chủ ghi vào file log ngoài thư mục web; thao tác quản trị ghi nhật ký (F-28); không ghi mật khẩu/khoá | Có xoay vòng log để không đầy đĩa | Đọc log sau một lỗi cố ý; xem dung lượng sau một thời gian |
| NFR-16 | Khả năng mở rộng | Tách lớp rõ (giao diện / nghiệp vụ / truy cập dữ liệu) để thêm cổng thanh toán hoặc kênh mới không phải sửa nhiều nơi | Thêm một nhà cung cấp báo tiền ngân hàng mới chỉ cần thêm một lớp và một route | Đánh giá khi review thiết kế |
| NFR-17 | Độ tin cậy dữ liệu | Thao tác tiền và tồn kho nằm trong giao dịch CSDL; khoá bản ghi theo thứ tự cố định (R-09) | Chạy thử 2 yêu cầu đồng thời cho lượt mã cuối: chỉ một đơn thành công | Script thử đồng thời hoặc hai cửa sổ trình duyệt bấm cùng lúc |
| NFR-18 | Trải nghiệm không JS | Duyệt thực đơn, giỏ, đặt hàng hoạt động khi tắt JavaScript (form gửi bình thường, JS chỉ cải thiện) | Hoàn thành đơn COD khi tắt JS | Tắt JS trong DevTools và đặt thử |
| NFR-19 | Đa ngôn ngữ | Chỉ tiếng Việt ở bản đầu; chuỗi chữ tập trung để dễ dịch về sau nếu muốn (xem Q-09) | Không có chữ cứng rải rác trong mã nếu nhóm chọn hỗ trợ dịch | Rà mã |
| NFR-20 | Bản địa hoá | Múi giờ Việt Nam, định dạng tiền `37.350₫`, ngày `dd/mm/yyyy`, số lượng dùng dấu phẩy thập phân | Mọi chỗ hiển thị dùng cùng một hàm định dạng | Rà thủ công các trang |
| NFR-21 | Vận hành | Có lệnh kiểm tra môi trường (phiên bản PHP/ngôn ngữ, extension, quyền ghi thư mục, cấu hình thiếu) | Lệnh in rõ mục thiếu | Chạy sau mỗi lần cài |
| NFR-22 | Tài liệu | Mỗi thay đổi hành vi cập nhật tài liệu liên quan trong cùng commit | Review kiểm tra | Review PR |
