# Phân tích nghiệp vụ (BA) - bản đề xuất

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất | Ngày: 2026-12-02

## 1. Mục đích

Gom các ý tưởng về nghiệp vụ của "Tiệm Ăn Vặt Ngon Nhất Thế Giới" vào một chỗ để nhóm đọc, sửa và chốt trước khi làm lại dự án. Đây là bản nháp để thảo luận, không phải đặc tả.

## 2. Cách dùng và sửa

- Sửa trực tiếp file, commit như mã nguồn. Người sửa ghi lại ngày và trạng thái ở đầu file.
- Một mục đã được nhóm chốt thì ghi vào `decision/quyet-dinh.md` (mã D-xx, ngày, ai quyết).
- Muốn bỏ một ý: gạch bỏ hoặc xoá, không cần giải thích dài. Muốn thêm: thêm dòng mới với ID mới.
- Không sao chép nguyên văn nội dung từ nơi khác vào đây mà không rà lại.

## 3. Chú giải trạng thái

| Trạng thái | Nghĩa |
|---|---|
| Đề xuất | Người viết nghĩ nên làm vậy, chưa ai phản biện. |
| Cần chốt | Có từ hai lựa chọn trở lên, nhóm phải quyết. Liệt kê ở `decision/quyet-dinh.md` mục 2. |
| Chưa kiểm chứng | Nội dung dựa trên phỏng đoán hoặc trí nhớ, chưa đối chiếu với nguồn. |
| Đã chốt | Nhóm đã đồng ý (ghi ai, khi nào). |

## 4. Danh mục file

| File | Nội dung |
|---|---|
| `input/` | Tài liệu gốc: hướng dẫn BTL, hướng dẫn trình bày báo cáo, bản báo cáo đang viết |
| `decision/quyet-dinh.md` | Quyết định đã chốt (D-xx) và câu hỏi cần chốt (Q-xx). Nơi duy nhất ghi quyết định |
| `output/` | Nội dung phân tích: `1-tai-lieu.md` (tổng hợp 7 quy trình, 67 use case), `2-trien-khai.md` (user story, ca kiểm thử), `dau-viec.md` (phân công), NFR và ghi chú bản thử. Đọc `output/README.md` trước |
| `planner/ke-hoach.md` | Giai đoạn, thứ tự lát cắt, phân công theo quy trình, định nghĩa hoàn thành |
| `planner/ke-hoach-so-do-thiet-ke.md` | Quy chuẩn vẽ sơ đồ (hoạt động, use case + đặc tả, tuần tự, trạng thái, luồng màn hình), thiết kế CSDL, chia việc và ước lượng |
| `output/04-yeu-cau-phi-chuc-nang.md` | Các đề xuất yêu cầu phi chức năng NFR-xx |
| `output/06-tham-khao-ban-thu.md` | Ghi chú lịch sử và bài học từ bản thử (không ràng buộc) |
| `nop/` | File Word xuất để nộp |
| `old/` | Lưu trữ: bộ đề xuất ban đầu 01, 02, 03, 05, 07 (`old/de-xuat-ban-dau/`), backlog cũ, bản chi tiết (đặc tả đầy đủ, CSV nhập Jira) |

Sơ đồ vẽ ở `docs/business/process/`.

Thứ tự đọc gợi ý: `decision/quyet-dinh.md` → `output/1-tai-lieu.md` → `planner/ke-hoach.md` → `output/2-trien-khai.md`. File 04, 06 đọc khi cần.

## 5. Quy ước đặt ID

| Tiền tố | Ý nghĩa | Ví dụ |
|---|---|---|
| D-xx | Quyết định đã chốt | D-05 Người giao hàng của quán |
| Q-xx | Câu hỏi mở cần chốt | Q-18 Còn 1 món mà 2 người cùng đặt |
| QT-n | Quy trình nghiệp vụ | QT-2 Bán hàng online |
| UC-x.y | Use case; x = số quy trình QT-x (D-08) | UC-2.3 Đặt hàng |
| HĐ-x.y / TT-x.y | Sơ đồ hoạt động / tuần tự của use case | HĐ-2.3, TT-2.3 |
| US-x.y.n | User story | US-2.3.1 |
| KT-x.y.n-k | Ca kiểm thử | KT-2.3.1-1 |
| NFR-xx | Yêu cầu phi chức năng | NFR-05 Sao lưu |
| F-xx / R-xx | Luồng / quy tắc của bộ đề xuất ban đầu (đã lưu trữ ở `old/de-xuat-ban-dau/`) | F-12, R-03 |

ID không đổi số khi xoá mục khác; mục bị bỏ ghi "(đã bỏ)" để các chỗ tham chiếu không bị lệch. Khi nhắc trong commit hay issue, dùng ID (ví dụ "theo UC-2.3, D-05").

## 6. Quy tắc dành cho AI agent

1. Banner ở đầu mỗi file là bắt buộc. Nếu tạo hoặc sửa file trong thư mục này, giữ nguyên banner và thêm trạng thái, ngày.
2. Không triển khai code, không tạo bảng, route hay giao diện chỉ vì có mô tả ở đây. Chỉ làm khi người dùng yêu cầu trực tiếp, và khi đó người dùng quyết định chứ không phải tài liệu.
3. Không coi nội dung ở đây là mô tả đúng của mã nguồn hiện có. Muốn biết code làm gì thì đọc code.
4. Khi tài liệu mâu thuẫn với lời người dùng, theo người dùng và có thể nhắc người dùng cập nhật tài liệu.
5. Không tự chuyển trạng thái một mục sang "Đã chốt".
6. Không bịa số liệu, ngày tháng hoặc yêu cầu từ bên ngoài. Điều gì chưa rõ thì ghi vào `decision/quyet-dinh.md` mục 2.
