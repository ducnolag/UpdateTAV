# Phân tích nghiệp vụ (BA) - bản đề xuất

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất | Ngày: 2026-12-01

## 1. Mục đích

Gom các ý tưởng về nghiệp vụ của "Tiệm Ăn Vặt Ngon Nhất Thế Giới" vào một chỗ để nhóm đọc, sửa và chốt trước khi làm lại dự án. Đây là bản nháp để thảo luận, không phải đặc tả.

## 2. Cách dùng và sửa

- Sửa trực tiếp file, commit như mã nguồn. Người sửa ghi lại ngày và trạng thái ở đầu file.
- Một mục đã được nhóm chốt thì đổi trạng thái thành "Đã chốt" và ghi người quyết định, ngày. Chưa có mục nào được chốt tại thời điểm viết.
- Muốn bỏ một ý: gạch bỏ hoặc xoá, không cần giải thích dài. Muốn thêm: thêm dòng mới với ID mới.
- Không sao chép nguyên văn nội dung từ nơi khác vào đây mà không rà lại.

## 3. Chú giải trạng thái

| Trạng thái | Nghĩa |
|---|---|
| Đề xuất | Người viết nghĩ nên làm vậy, chưa ai phản biện. |
| Cần chốt | Có từ hai lựa chọn trở lên, nhóm phải quyết. Liệt kê ở `05-cau-hoi-can-chot.md`. |
| Chưa kiểm chứng | Nội dung dựa trên phỏng đoán hoặc trí nhớ, chưa đối chiếu với nguồn. |
| Đã chốt | Nhóm đã đồng ý (ghi ai, khi nào). |

## 4. Danh mục file

| File | Nội dung |
|---|---|
| `01-pham-vi-tac-nhan.md` | Cửa hàng, kênh bán, tác nhân, phạm vi đề xuất, thuật ngữ |
| `02-luong-nghiep-vu.md` | File chính: các luồng F-xx kèm ưu tiên |
| `03-quy-tac-nghiep-vu.md` | Các quy tắc R-xx |
| `04-yeu-cau-phi-chuc-nang.md` | Các yêu cầu NFR-xx |
| `05-cau-hoi-can-chot.md` | Các câu hỏi Q-xx cần nhóm quyết |
| `06-tham-khao-ban-thu.md` | Duy nhất nơi nhắc tới bản thử hiện có (không ràng buộc) |
| `07-ke-hoach-de-xuat.md` | Thứ tự làm việc gợi ý và checklist |

Thứ tự đọc gợi ý: 01, 02, 03, 05, rồi 04, 07. File 06 đọc khi cần tham khảo.

## 5. Quy ước đặt ID

| Tiền tố | Ý nghĩa | Ví dụ |
|---|---|---|
| F-xx | Luồng nghiệp vụ | F-12 Đặt hàng |
| R-xx | Quy tắc nghiệp vụ | R-03 Thứ tự tính giá |
| Q-xx | Câu hỏi mở cần chốt | Q-02 Có shipper không |
| NFR-xx | Yêu cầu phi chức năng | NFR-05 Sao lưu |

ID không đổi số khi xoá mục khác; mục bị bỏ ghi "(đã bỏ)" để các chỗ tham chiếu không bị lệch. Khi nhắc trong commit hay issue, dùng ID (ví dụ "theo F-12, R-03").

## 6. Quy tắc dành cho AI agent

1. Banner ở đầu mỗi file là bắt buộc. Nếu tạo hoặc sửa file trong thư mục này, giữ nguyên banner và thêm trạng thái, ngày.
2. Không triển khai code, không tạo bảng, route hay giao diện chỉ vì có mô tả ở đây. Chỉ làm khi người dùng yêu cầu trực tiếp, và khi đó người dùng quyết định chứ không phải tài liệu.
3. Không coi nội dung ở đây là mô tả đúng của mã nguồn hiện có. Muốn biết code làm gì thì đọc code.
4. Khi tài liệu mâu thuẫn với lời người dùng, theo người dùng và có thể nhắc người dùng cập nhật tài liệu.
5. Không tự chuyển trạng thái một mục sang "Đã chốt".
6. Không bịa số liệu, ngày tháng hoặc yêu cầu từ bên ngoài. Điều gì chưa rõ thì ghi vào `05-cau-hoi-can-chot.md`.
