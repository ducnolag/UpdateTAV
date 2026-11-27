# Web API v1

API trả JSON cho ứng dụng di động hoặc hệ thống khác. Địa chỉ gốc: `<APP_URL>/api/v1`.

## Quy ước

- Mọi phản hồi có cùng dạng:
  - thành công: `{"data": ..., "error": null}`, danh sách có thêm `"meta": {"page", "total_pages", "total"}`
  - thất bại: `{"data": null, "error": {"code": "...", "message": "..."}}`
- Mã HTTP: `200` thành công, `201` đã tạo, `401` thiếu hoặc sai token, `404` không tìm thấy, `422` dữ liệu sai.
- Gửi dữ liệu dạng JSON (`Content-Type: application/json`) hoặc dạng form.

## Xác thực bằng Bearer token

API không dùng session hay cookie như website. Cách dùng:

1. Gọi `POST /dang-nhap` với email và mật khẩu, nhận về `token` (64 ký tự). Token chỉ hiện **một lần** và có hạn 30 ngày.
2. Mỗi request cần đăng nhập gửi kèm header `Authorization: Bearer <token>`.
3. `POST /dang-xuat` thu hồi token. Sau đó token không dùng được nữa.

CSDL chỉ lưu bản băm SHA-256 của token (bảng `api_tokens`), nên lộ CSDL cũng không lấy được token để dùng.
Đăng nhập sai nhiều lần bị khoá tạm, giống form đăng nhập của website.

## Danh sách endpoint

| Phương thức | Đường dẫn | Cần token | Mô tả |
|---|---|---|---|
| POST | `/dang-nhap` | Không | `{"email", "password", "device_name"?}` → `{"token", "token_type", "expires_at", "user"}` |
| POST | `/dang-xuat` | Có | Thu hồi token đang dùng |
| GET | `/toi` | Có | Thông tin tài khoản |
| GET | `/san-pham?q=&danh-muc=&sap-xep=&trang=` | Không | Danh sách món, phân trang |
| GET | `/san-pham/{slug}` | Không | Chi tiết món, kèm các lựa chọn (size, topping...) |
| GET | `/don-hang?trang=` | Có | Đơn hàng của tôi |
| GET | `/don-hang/{code}` | Có | Chi tiết đơn: món, tiến trình. Đơn của người khác trả 404 |

## Ví dụ (curl)

```bash
# 1. Đăng nhập lấy token
curl -X POST http://localhost:8000/api/v1/dang-nhap \
     -H "Content-Type: application/json" \
     -d '{"email":"khach@demo.local","password":"Demo@12345","device_name":"Postman"}'

# 2. Dùng token
TOKEN=<token vừa nhận>
curl http://localhost:8000/api/v1/don-hang -H "Authorization: Bearer $TOKEN"

# 3. Tìm món (không cần token)
curl "http://localhost:8000/api/v1/san-pham?q=khoai&trang=1"

# 4. Đăng xuất
curl -X POST http://localhost:8000/api/v1/dang-xuat -H "Authorization: Bearer $TOKEN"
```

## Vì sao không cần CSRF token cho API

CSRF lợi dụng việc trình duyệt **tự gửi cookie** kèm request từ trang web lạ. API không dùng cookie mà dùng header
`Authorization`, header này trình duyệt không tự gửi, nên trang lạ không giả mạo được request. Vì vậy các route
`POST /api/...` được khai báo không kiểm tra CSRF (tham số cuối `false` trong `config/routes.php`).
