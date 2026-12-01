# BA — Tiệm Ăn Vặt

Cập nhật: 01/12/2026 · Bản kế hoạch

```
1. TÀI LIỆU     Yêu cầu thô → Sơ đồ hoạt động quy trình → Use case → Đặc tả
                → Sơ đồ hoạt động → Sơ đồ tuần tự
2. TRIỂN KHAI   User story → Code → Kiểm thử
```

| File | Nội dung |
|---|---|
| `1-tai-lieu.md` | Yêu cầu thô của nhóm, tác nhân, 7 quy trình, 67 use case (tên, mô tả chi tiết, yêu cầu tài liệu), 46 sơ đồ phải vẽ, câu hỏi cần chốt |
| `2-trien-khai.md` | Cách làm, tổng hợp theo quy trình, 42 story cần code, 144 user story kèm 395 ca kiểm thử (mỗi tiêu chí chấp nhận là một ca) |
| `dau-viec.md` | Danh sách việc để phân công: đặc tả, sơ đồ, story cần code, có cột Người làm |

Mã liên kết giữ xuyên suốt: `QT-2` (quy trình) → `UC-2.3` (use case) → `HĐ-2.3`, `TT-2.3` (sơ đồ) → `US-2.3.1` (story) → `KT-2.3.1-1` (ca kiểm thử).

**Quyết định, câu hỏi cần chốt:** `docs/BA/decision/quyet-dinh.md` · **Kế hoạch, lát cắt, phân công:** `docs/BA/planner/ke-hoach.md`.

**Nơi vẽ sơ đồ:** `docs/business/process/` (mỗi quy trình một thư mục, file `.drawio` đặt sẵn tên).

**Bản nộp:** `docs/BA/nop/Tai-lieu-phan-tich.docx` (xuất từ `1-tai-lieu.md`).

**Bản chi tiết cũ** (đặc tả đầy đủ từng use case, tổng quan kiến trúc, backlog tiêu chí đồ án, file `jira-import.csv` để nhập Jira, `ca-kiem-thu.csv` để điền kết quả): `docs/BA/old/1-tai-lieu-chi-tiet/`, `docs/BA/old/2-trien-khai-chi-tiet/`.

## Thứ tự làm cho mỗi thành viên

1. Đọc `1-tai-lieu.md` phần quy trình mình phụ trách.
2. Vẽ sơ đồ quy trình, sơ đồ use case, sơ đồ hoạt động, tuần tự vào `docs/business/process/`; đánh ☑ ở cột "Yêu cầu tài liệu".
3. Nhận story ở `2-trien-khai.md` mục 3 → code → chạy các ca kiểm thử của story ở mục 4 → đánh ☑ / ☒.

## Khi sửa

- Yêu cầu đổi → sửa `1-tai-lieu.md` trước, rồi sơ đồ, rồi story trong `2-trien-khai.md`.
- 13 use case mới (người giao hàng, API, CSV, trợ lý…) chưa có user story; danh sách ở `2-trien-khai.md` mục 2.
