# BA — Tiệm Ăn Vặt

Cập nhật: 08/12/2026 · Bản kế hoạch để nhóm rà soát; không thay thế quyết định đã chốt.

```
1. TÀI LIỆU     Yêu cầu thô → Sơ đồ hoạt động quy trình → Use case → Đặc tả
                → Sơ đồ hoạt động → Sơ đồ tuần tự
2. TRIỂN KHAI   User story → Code → Kiểm thử
```

| File | Nội dung |
|---|---|
| `1-tai-lieu.md` | Yêu cầu thô, tác nhân, 7 quy trình và danh sách 67 use case; bảng tóm tắt phục vụ rà phạm vi |
| `2-trien-khai.md` | User story, tiêu chí chấp nhận/ca kiểm thử và bảng story cần code (các số tổng hợp trong file cần nhóm rà lại trước khi dùng để ước lượng) |
| `dau-viec.md` | Danh sách việc để phân công: đặc tả, sơ đồ, story cần code, có cột Người làm |
| `04-yeu-cau-phi-chuc-nang.md` | Đề xuất NFR-xx, mục tiêu đo và cách kiểm tra; chưa mặc nhiên là tiêu chí đã chốt |
| `06-tham-khao-ban-thu.md` | Ghi chú lịch sử từ bản thử, không phải mô tả chắc chắn về code hiện tại |

Mã liên kết giữ xuyên suốt: `QT-2` (quy trình) → `UC-2.3` (use case) → `HĐ-2.3`, `TT-2.3` (sơ đồ) → `US-2.3.1` (story) → `KT-2.3.1-1` (ca kiểm thử).

**Quyết định, câu hỏi cần chốt:** `docs/BA/decision/quyet-dinh.md` · **Kế hoạch, lát cắt, phân công:** `docs/BA/planner/ke-hoach.md`.

**Chi tiết luồng và đặc tả để sinh sơ đồ:** `docs/md/luong-nghiep-vu.md` (quy ước ở `docs/md/QUY-TAC.md`). `1-tai-lieu.md` là bản tổng hợp; nếu hai nơi lệch nhau, đối chiếu quyết định và hỏi nhóm, không tự chọn bản đúng.

**Nơi vẽ sơ đồ:** `docs/business/process/` (mỗi quy trình một thư mục, file `.drawio` đặt sẵn tên).

**Bản nộp:** kiểm tra lại bản Word và tình trạng đồng bộ với tài liệu MD trước khi sử dụng; không mặc định đã được cập nhật.

**Bản chi tiết cũ** (đặc tả đầy đủ từng use case, tổng quan kiến trúc, backlog tiêu chí đồ án, file `jira-import.csv` để nhập Jira, `ca-kiem-thu.csv` để điền kết quả): `docs/BA/old/1-tai-lieu-chi-tiet/`, `docs/BA/old/2-trien-khai-chi-tiet/`.

## Thứ tự làm cho mỗi thành viên

1. Đọc `1-tai-lieu.md` để xem phạm vi; đọc use case tương ứng trong `docs/md/luong-nghiep-vu.md` để xem đặc tả và nội dung sơ đồ.
2. Đối chiếu `docs/BA/decision/quyet-dinh.md`, NFR và các điểm chưa chốt với nhóm trước khi nhận việc; sơ đồ nằm ở `docs/business/process/`.
3. Sau khi nhóm thống nhất phạm vi, phân công trong `dau-viec.md`; dùng `2-trien-khai.md` để tham khảo story và ca kiểm thử, xác minh lại tình trạng code thực tế trước khi đánh dấu hoàn thành.

## Khi sửa

- Yêu cầu đổi → thống nhất với nhóm và đối chiếu quyết định; cập nhật các tài liệu có liên quan cho đồng bộ. Các mục đã chốt trong `docs/md/QUY-TAC.md` chỉ sửa theo quy trình mở khoá của nhóm.
- 13 use case mới (người giao hàng, API, CSV, trợ lý…) chưa có user story; danh sách ở `2-trien-khai.md` mục 2.
