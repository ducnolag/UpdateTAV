# Triển khai 3 — Ca kiểm thử (từ tiêu chí chấp nhận)

Mỗi tiêu chí chấp nhận ở `../1-user-story/` thành một ca kiểm thử. Mã ca `KT-<gói>.<UC>.<story>-<n>`. Bản để điền kết quả: `ca-kiem-thu.csv` (mở bằng Excel / Google Sheets, điền cột Kết quả thực tế, Đạt / Không đạt, Người chạy, Ngày).

- **Hồi quy:** story đã có code trên `main`, chạy để xác nhận và lấy số liệu cho báo cáo.
- **Nghiệm thu:** story cần làm; ca chỉ chạy được sau khi code xong, dùng để chấm "xong".

## Tổng hợp

| Gói | Ca hồi quy | Ca nghiệm thu | Tổng |
|---|--:|--:|--:|
| Gói 1 — Tài khoản | 44 | 0 | 44 |
| Gói 2 — Mua hàng | 55 | 26 | 81 |
| Gói 3 — Sau mua hàng | 35 | 12 | 47 |
| Gói 4 — Xử lý đơn và bán hàng | 40 | 17 | 57 |
| Gói 5 — Kho và sản phẩm | 36 | 7 | 43 |
| Gói 6 — Khuyến mãi và nội dung | 28 | 14 | 42 |
| Gói 7 — Chăm sóc khách hàng | 6 | 20 | 26 |
| Gói 8 — Hệ thống và phân quyền | 46 | 9 | 55 |
| **Tổng** | **290** | **105** | **395** |

## Gói 1 — Tài khoản


### US-1.1.1 · UC-1.1 Đăng ký tài khoản · Đã có

_Là khách vãng lai, tôi muốn tạo tài khoản bằng email để đặt hàng và tích điểm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.1.1-1 | khách chưa đăng nhập | gửi họ tên "Lan Anh", email mới, số "0912345678", mật khẩu "matkhau123" | hệ thống tạo `users` vai trò `customer`, đăng nhập luôn và chuyển về `/` | ☐ |
| KT-1.1.1-2 | email đã có tài khoản | đăng ký | hệ thống báo "Email này đã được đăng ký. …" và giữ lại họ tên, email, số điện thoại đã nhập | ☐ |
| KT-1.1.1-3 | mật khẩu "12345678" (không có chữ) | đăng ký | hệ thống báo "Mật khẩu phải có cả chữ và số." | ☐ |
| KT-1.1.1-4 | số điện thoại "912345678" (9 số) | đăng ký | hệ thống báo "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0." | ☐ |

### US-1.1.2 · UC-1.1 Đăng ký tài khoản · Đã có

_Là khách vãng lai đã bỏ món vào giỏ, tôi muốn giỏ vẫn còn sau khi đăng ký để không phải chọn lại._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.1.2-1 | giỏ session có 2 món | đăng ký thành công | giỏ thành viên (`cart_items`) có đủ 2 món | ☐ |
| KT-1.1.2-2 | khách bị chuyển tới đăng nhập từ `/thanh-toan` | đăng ký xong | hệ thống đưa khách về `/thanh-toan` | ☐ |

### US-1.2.1 · UC-1.2 Đăng nhập bằng mật khẩu · Đã có

_Là thành viên, tôi muốn đăng nhập bằng email và mật khẩu để dùng tài khoản._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.2.1-1 | email "LAN@Mail.com " (chữ hoa, có khoảng trắng) và mật khẩu đúng | đăng nhập | đăng nhập thành công | ☐ |
| KT-1.2.1-2 | mật khẩu sai, hoặc email không tồn tại | đăng nhập | cả hai trường hợp đều báo "Email hoặc mật khẩu không đúng." | ☐ |
| KT-1.2.1-3 | tài khoản bị khoá và mật khẩu đúng | đăng nhập | báo "Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng." | ☐ |

### US-1.2.2 · UC-1.2 Đăng nhập bằng mật khẩu · Đã có

_Là chủ tiệm, tôi muốn hệ thống khoá tạm khi có người thử mật khẩu liên tục để tài khoản không bị dò._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.2.2-1 | 5 lần sai với cùng một email trong 15 phút | thử lần thứ 6 (kể cả đúng mật khẩu) | báo "Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau 15 phút." | ☐ |
| KT-1.2.2-2 | 20 lần sai từ cùng một IP (với nhiều email) trong 15 phút | thử tiếp | bị chặn với cùng thông báo | ☐ |
| KT-1.2.2-3 | lần sai cũ nhất đã quá 15 phút | thử lại | được kiểm tra mật khẩu bình thường | ☐ |
| KT-1.2.2-4 | đăng nhập đúng | thành công | các dòng `login_attempts` của email đó bị xoá | ☐ |

### US-1.3.1 · UC-1.3 Đăng nhập và đăng ký bằng Google · Đã có

_Là khách vãng lai, tôi muốn đăng ký bằng Google để không phải đặt mật khẩu._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.3.1-1 | email Google chưa có trong hệ thống | quay về từ Google | hệ thống tạo tài khoản có `password_hash` NULL, `email_verified_at` có giá trị, ảnh đại diện từ Google, và đăng nhập | ☐ |
| KT-1.3.1-2 | tài khoản đã liên kết Google | đăng nhập Google lần sau | vào đúng tài khoản cũ, không tạo tài khoản mới | ☐ |
| KT-1.3.1-3 | người dùng bấm "Huỷ" trên Google | quay về | báo "Bạn đã huỷ đăng nhập bằng Google." | ☐ |

### US-1.3.2 · UC-1.3 Đăng nhập và đăng ký bằng Google · Đã có

_Là chủ email thật, tôi muốn người khác không chiếm được tài khoản đã đăng ký trước bằng email của tôi._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.3.2-1 | tài khoản đăng ký thủ công (email chưa xác minh) cùng email Google | tôi đăng nhập Google | mật khẩu cũ bị xoá và tài khoản được liên kết với Google | ☐ |
| KT-1.3.2-2 | tham số `state` bị sửa | gọi callback | báo "Phiên đăng nhập Google không hợp lệ, vui lòng thử lại." | ☐ |

### US-1.4.1 · UC-1.4 Quên mật khẩu · Đã có

_Là thành viên quên mật khẩu, tôi muốn nhận mã qua email để đặt mật khẩu mới._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.4.1-1 | email có tài khoản | gửi yêu cầu | hộp thư nhận mã 6 số có hạn 10 phút | ☐ |
| KT-1.4.1-2 | mã đúng và mật khẩu mới hợp lệ | xác nhận | mật khẩu đổi, mã bị đánh dấu đã dùng, và về `/dang-nhap` với "Đã đổi mật khẩu. …" | ☐ |
| KT-1.4.1-3 | mã đã quá 10 phút | xác nhận | báo "Mã không đúng hoặc đã hết hạn. …" | ☐ |
| KT-1.4.1-4 | 5 lần nhập sai mã | nhập lần 6 dù đúng mã | vẫn bị từ chối và phải yêu cầu mã mới | ☐ |

### US-1.4.2 · UC-1.4 Quên mật khẩu · Đã có

_Là chủ tiệm, tôi muốn chức năng quên mật khẩu không để lộ email nào có tài khoản và không bị dùng để spam thư._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.4.2-1 | email không tồn tại | gửi yêu cầu | thông báo giống hệt trường hợp email có tồn tại và không có thư nào được gửi | ☐ |
| KT-1.4.2-2 | vừa gửi mã chưa đủ 60 giây | bấm "Gửi lại" | không có mã mới | ☐ |
| KT-1.4.2-3 | đã gửi 5 mã trong 1 giờ | yêu cầu lần 6 | không có mã mới | ☐ |
| KT-1.4.2-4 | tài khoản bị khoá | yêu cầu mã | không gửi thư | ☐ |

### US-1.5.1 · UC-1.5 Quản lý sổ địa chỉ · Đã có

_Là thành viên, tôi muốn lưu nhiều địa chỉ nhận hàng để đặt nhanh cho nhà và cơ quan._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.5.1-1 | sổ trống | thêm địa chỉ đầu tiên | địa chỉ đó tự thành mặc định | ☐ |
| KT-1.5.1-2 | sổ đã có 10 địa chỉ | mở trang | form thêm bị ẩn. Nếu vẫn gửi POST thì báo "Sổ địa chỉ chỉ lưu tối đa 10 địa chỉ. …" | ☐ |
| KT-1.5.1-3 | khu vực đã ngừng giao | chọn khu vực đó lúc lưu | báo "Vui lòng chọn khu vực giao hàng. …" | ☐ |
| KT-1.5.1-4 | id địa chỉ của khách khác | sửa hoặc xoá | báo "Không tìm thấy địa chỉ trong sổ địa chỉ của bạn." | ☐ |

### US-1.5.2 · UC-1.5 Quản lý sổ địa chỉ · Đã có

_Là thành viên, tôi muốn đặt một địa chỉ mặc định để trang thanh toán chọn sẵn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.5.2-1 | 3 địa chỉ | đặt địa chỉ B làm mặc định | chỉ B có `is_default=1` | ☐ |
| KT-1.5.2-2 | xoá địa chỉ đang mặc định | xoá xong | địa chỉ mới nhất còn lại thành mặc định | ☐ |
| KT-1.5.2-3 | địa chỉ mặc định thuộc khu vực đã ngừng giao | mở `/thanh-toan` | hệ thống chọn sẵn địa chỉ còn giao đầu tiên | ☐ |

### US-1.6.1 · UC-1.6 Quản lý hồ sơ, đổi mật khẩu (bổ sung) · Đã có

_Là thành viên, tôi muốn sửa họ tên và số điện thoại để tiệm liên hệ đúng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.6.1-1 | họ tên "A" (1 ký tự) | lưu | báo "Họ tên phải từ 2 đến 100 ký tự." | ☐ |
| KT-1.6.1-2 | ô số điện thoại để trống | lưu | `users.phone` = NULL và báo "Đã cập nhật hồ sơ." | ☐ |
| KT-1.6.1-3 | trang hồ sơ | xem | ô email bị khoá, không sửa được | ☐ |

### US-1.6.2 · UC-1.6 Quản lý hồ sơ, đổi mật khẩu (bổ sung) · Đã có

_Là thành viên, tôi muốn đổi mật khẩu khi biết mật khẩu cũ._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.6.2-1 | mật khẩu hiện tại sai | đổi | báo "Mật khẩu hiện tại không đúng." | ☐ |
| KT-1.6.2-2 | hai ô mật khẩu mới khác nhau | đổi | báo "Hai mật khẩu mới nhập không khớp." | ☐ |
| KT-1.6.2-3 | dữ liệu hợp lệ | đổi | đăng nhập lại bằng mật khẩu mới thành công | ☐ |

### US-1.6.3 · UC-1.6 Quản lý hồ sơ, đổi mật khẩu (bổ sung) · Đã có

_Là thành viên đăng ký bằng Google, tôi muốn tạo mật khẩu để đăng nhập được cả khi không dùng Google._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.6.3-1 | tài khoản `password_hash` NULL | mở `/tai-khoan` | thấy thẻ "Tạo mật khẩu", không có ô mật khẩu hiện tại | ☐ |
| KT-1.6.3-2 | đã tạo mật khẩu | đăng nhập bằng email + mật khẩu (UC-1.2) | thành công | ☐ |

### US-1.7.1 · UC-1.7 Đăng xuất (bổ sung) · Đã có

_Là người dùng máy chung, tôi muốn đăng xuất để người sau không dùng được tài khoản của tôi._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-1.7.1-1 | đang đăng nhập | bấm "Đăng xuất" | về `/` và mở `/tai-khoan` sẽ bị chuyển tới `/dang-nhap` | ☐ |
| KT-1.7.1-2 | gửi `POST /dang-xuat` không có CSRF | xử lý | trả 419 và phiên vẫn còn | ☐ |
| KT-1.7.1-3 | thành viên có giỏ trong CSDL | đăng xuất rồi đăng nhập lại | giỏ vẫn còn | ☐ |

## Gói 2 — Mua hàng


### US-2.1.1 · UC-2.1 Xem và tìm món · Đã có

_Là khách, tôi muốn xem thực đơn theo danh mục để chọn món nhanh._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.1.1-1 | món `hidden` hoặc danh mục tắt | mở `/san-pham` | món đó không hiện | ☐ |
| KT-2.1.1-2 | món `sold_out` | mở trang món | thấy nhãn "Tạm hết" và không có nút thêm giỏ | ☐ |
| KT-2.1.1-3 | danh mục có 13 món | mở danh mục | trang 1 có 12 món và có trang 2 | ☐ |

### US-2.1.2 · UC-2.1 Xem và tìm món · Đã có

_Là khách, tôi muốn tìm món theo từ khoá để không phải lướt cả thực đơn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.1.2-1 | từ khoá "mì cay" | tìm | chỉ hiện món có cả "mì" và "cay" trong tên hoặc mô tả, món có tên chứa "mì cay" đứng trước | ☐ |
| KT-2.1.2-2 | từ khoá chứa `%` | tìm | `%` được coi là ký tự thường | ☐ |
| KT-2.1.2-3 | từ khoá không khớp | tìm | thấy danh sách rỗng, không lỗi | ☐ |

### US-2.1.3 · UC-2.1 Xem và tìm món · Đã có

_Là khách, tôi muốn thêm nhanh món từ thẻ danh sách để đỡ mở trang chi tiết._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.1.3-1 | món còn bán | bấm "Thêm nhanh" | `GET /api/mon/{id}` trả món và nhóm lựa chọn | ☐ |
| KT-2.1.3-2 | món đã ẩn | gọi API | nhận 404 "Món này không còn trên thực đơn." | ☐ |

### US-2.2.1 · UC-2.2 Quản lý giỏ hàng · Đã có

_Là khách, tôi muốn thêm, sửa, xoá món trong giỏ để chuẩn bị đơn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.2.1-1 | món đã có trong giỏ cùng lựa chọn | thêm lại 2 phần | số lượng dòng cộng thêm 2, không tạo dòng mới | ☐ |
| KT-2.2.1-2 | dòng đang có 49 phần | thêm 2 | báo "Mỗi món chỉ đặt tối đa 50 phần (trong giỏ đang có 49)." | ☐ |
| KT-2.2.1-3 | giỏ đủ 50 dòng | thêm món mới | báo "Giỏ hàng chỉ chứa tối đa 50 dòng món…" | ☐ |
| KT-2.2.1-4 | request sửa giá trong form | thêm giỏ | giá trong giỏ vẫn theo CSDL | ☐ |

### US-2.2.2 · UC-2.2 Quản lý giỏ hàng · Đã có

_Là khách, tôi muốn giỏ lúc chưa đăng nhập được gộp vào tài khoản để không mất món đã chọn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.2.2-1 | giỏ khách có món A (2 phần) và giỏ thành viên có A (3 phần) | đăng nhập | giỏ thành viên có A 5 phần và giỏ session bị xoá | ☐ |
| KT-2.2.2-2 | tổng sau gộp vượt 50 | đăng nhập | số lượng dừng ở 50 | ☐ |
| KT-2.2.2-3 | món trong giỏ khách đã bị xoá khỏi CSDL | đăng nhập | dòng đó bị bỏ, việc gộp vẫn thành công | ☐ |

### US-2.2.3 · UC-2.2 Quản lý giỏ hàng · Cần làm

_Là khách vãng lai, tôi muốn giỏ còn nguyên khi đóng trình duyệt mở lại để quay lại mua tiếp._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.2.3-1 | khách vãng lai thêm món | đóng và mở lại trình duyệt trong 30 ngày | giỏ vẫn còn (cookie `tav_cart`) | ☐ |
| KT-2.2.3-2 | CSDL bị lộ | đọc bảng `carts` | chỉ thấy `token_hash` SHA-256, không dùng được để mở giỏ | ☐ |
| KT-2.2.3-3 | giỏ vãng lai không dùng quá 30 ngày | chạy `bin/cleanup-carts.php` | giỏ bị xoá | ☐ |
| KT-2.2.3-4 | đặt hết giỏ | đặt thành công | giỏ, chi tiết giỏ và cookie đều bị xoá (D3) | ☐ |

### US-2.2.4 · UC-2.2 Quản lý giỏ hàng · Đã có

_Là khách, tôi muốn biết món trong giỏ vừa hết hoặc lựa chọn vừa đổi để xử lý trước khi đặt._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.2.4-1 | món chuyển `sold_out` | mở giỏ | dòng hiện "Món này đang tạm hết hàng." và không sửa được số lượng | ☐ |
| KT-2.2.4-2 | món chuyển `hidden` | mở giỏ | dòng biến mất | ☐ |
| KT-2.2.4-3 | giỏ chỉ còn dòng không đặt được | xem giỏ | nút "Thanh toán" bị khoá | ☐ |

### US-2.3.1 · UC-2.3 Đặt hàng · Đã có

_Là khách hàng, tôi muốn chọn địa chỉ từ sổ địa chỉ khi đặt để không phải gõ lại._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.3.1-1 | sổ có địa chỉ mặc định thuộc khu vực còn giao | mở `/thanh-toan` | địa chỉ đó được chọn sẵn | ☐ |
| KT-2.3.1-2 | địa chỉ thuộc khu vực đã tắt | mở trang | radio bị vô hiệu kèm "Tiệm đã ngừng giao tới khu vực này" | ☐ |
| KT-2.3.1-3 | sổ trống | mở trang | hiện form nhập địa chỉ mới với ô "Lưu địa chỉ" | ☐ |
| KT-2.3.1-4 | sổ đã đủ 10 địa chỉ và khách tích "Lưu địa chỉ" | đặt | đơn vẫn thành công, sổ không thêm | ☐ |

### US-2.3.2 · UC-2.3 Đặt hàng · Đã có

_Là khách hàng, tôi muốn hệ thống kiểm tra lại món còn bán lúc bấm đặt để không đặt phải món đã hết._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.3.2-1 | món chuyển `sold_out` sau khi mở trang thanh toán | bấm đặt | báo `Món "<tên>" trong giỏ hiện không đặt được…` và không tạo đơn | ☐ |
| KT-2.3.2-2 | khách bấm "Đặt hàng" hai lần liên tiếp | hai request đến gần như cùng lúc | chỉ có 1 đơn, lần sau báo "Giỏ hàng đang trống nên chưa thể đặt hàng." | ☐ |
| KT-2.3.2-3 | deadlock | đặt | báo "Hệ thống đang bận xử lý một yêu cầu khác. Vui lòng bấm đặt hàng lại." và không có dữ liệu ghi dở | ☐ |

### US-2.3.3 · UC-2.3 Đặt hàng · Cần làm

_Là chủ tiệm, tôi muốn khi hai khách cùng đặt món chỉ còn 1 phần thì chỉ một người đặt được để không bán quá số có._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.3.3-1 | món còn 1 phần và hai khách cùng bấm đặt 1 phần | hai giao dịch chạy đồng thời | đúng 1 đơn được tạo | ☐ |
| KT-2.3.3-2 | người đặt sau | giao dịch của họ chạy | nhận thông báo món vừa hết và giỏ của họ giữ nguyên | ☐ |
| KT-2.3.3-3 | tồn về 0 | đơn đầu commit | món chuyển `sold_out` | ☐ |
| KT-2.3.3-4 | đơn bị huỷ hoặc hết hạn thanh toán | huỷ | số phần được cộng trả | ☐ |

### US-2.3.4 · UC-2.3 Đặt hàng · Đã có

_Là khách hàng, tôi muốn nhận thư xác nhận khi đặt hàng để lưu lại mã đơn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.3.4-1 | đặt thành công | trang đơn đã hiện | thư được gửi sau (không làm chậm trang) | ☐ |
| KT-2.3.4-2 | máy chủ thư lỗi | gửi | đơn vẫn tồn tại, lỗi chỉ ghi log | ☐ |

### US-2.3.1.1 · UC-2.3.1 Áp / gỡ mã giảm giá · Đã có

_Là khách hàng, tôi muốn xem trước số tiền giảm khi nhập mã để quyết định có dùng hay không._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.3.1.1-1 | mã hợp lệ | áp | thấy "Đã áp dụng mã <CODE>." và dòng giảm trong bảng tóm tắt | ☐ |
| KT-2.3.1.1-2 | mã chưa đạt đơn tối thiểu | áp | thấy lý do kèm số tiền hàng sau khuyến mãi | ☐ |
| KT-2.3.1.1-3 | mã đã áp nhưng hết hạn trước lúc đặt | bấm đặt | báo lý do kèm "Hãy gỡ mã rồi đặt lại." và không tạo đơn | ☐ |

### US-2.3.1.2 · UC-2.3.1 Áp / gỡ mã giảm giá · Đã có

_Là chủ tiệm, tôi muốn lượt cuối của mã chỉ một khách dùng được để không vượt giới hạn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.3.1.2-1 | mã còn 1 lượt và hai khách cùng đặt | hai giao dịch chạy | một đơn có mã, người còn lại nhận "Mã <CODE> vừa hết lượt sử dụng…" | ☐ |
| KT-2.3.1.2-2 | đơn có mã bị huỷ | huỷ | `used_count` giảm 1 đúng một lần | ☐ |

### US-2.3.2.1 · UC-2.3.2 Tính tiền đơn (khuyến mãi, hạng thành viên, phí giao theo khu vực) · Đã có

_Là khách hàng, tôi muốn thấy rõ từng khoản (khuyến mãi, hạng, mã, phí giao) để hiểu tổng tiền._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.3.2.1-1 | món trúng hai chương trình 10% và 20% | tính | chỉ áp 20% | ☐ |
| KT-2.3.2.1-2 | đổi khu vực giao | trang tính lại | phí giao đổi theo `delivery_zones.shipping_fee` mà không tải lại trang | ☐ |
| KT-2.3.2.1-3 | chọn "Đến lấy tại tiệm" | tính | phí giao bằng 0 | ☐ |
| KT-2.3.2.1-4 | mọi khoản giảm | tính | tổng không âm và phần trăm làm tròn xuống | ☐ |

### US-2.4.1 · UC-2.4 Đặt một phần giỏ hàng — **Đề xuất** · Cần làm

_Là khách hàng, tôi muốn chỉ đặt một số món trong giỏ để để dành món còn lại cho lần sau._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.4.1-1 | giỏ có A, B, C và khách chọn A, B | đặt | đơn chỉ có A, B và giỏ còn C | ☐ |
| KT-2.4.1-2 | khách không chọn món nào và bấm "Thanh toán" | gửi | báo "Vui lòng chọn ít nhất một món để thanh toán." | ☐ |
| KT-2.4.1-3 | khách chọn món đã hết | gửi | báo `Món "<tên>" hiện không đặt được. Vui lòng bỏ chọn món này.` | ☐ |
| KT-2.4.1-4 | khách chọn tất cả | đặt | giỏ bị xoá hết như đặt cả giỏ | ☐ |

### US-2.5.1 · UC-2.5 Thanh toán chuyển khoản VietQR · Đã có

_Là khách hàng, tôi muốn quét mã VietQR đã điền sẵn số tiền và nội dung để chuyển khoản không sai._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.5.1-1 | đơn `bank_qr` vừa đặt | mở trang đơn | thấy QR, số tài khoản, số tiền, nội dung = mã đơn và đồng hồ 15 phút | ☐ |
| KT-2.5.1-2 | tiệm chưa cấu hình tài khoản | mở trang thanh toán | không có lựa chọn VietQR | ☐ |
| KT-2.5.1-3 | đơn 0₫ | chọn VietQR và đặt | báo "Đơn 0₫ không cần chuyển khoản…" | ☐ |

### US-2.5.2 · UC-2.5 Thanh toán chuyển khoản VietQR · Đã có

_Là khách hàng, tôi muốn trang đơn tự báo "đã nhận thanh toán" khi tiền về để không phải gọi tiệm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.5.2-1 | SePay báo giao dịch đúng nội dung, đủ tiền, còn hạn | webhook chạy | `payment_status = paid` và trang đổi sang "Đã nhận thanh toán" trong ≤ 3 giây | ☐ |
| KT-2.5.2-2 | SePay gửi lặp cùng giao dịch | webhook chạy lần 2 | không ghi thêm gì | ☐ |
| KT-2.5.2-3 | khoá Apikey sai | gọi webhook | nhận 401 | ☐ |
| KT-2.5.2-4 | chuyển thiếu tiền hoặc sai nội dung | webhook chạy | giao dịch nằm ở danh sách chưa khớp cho nhân viên | ☐ |

### US-2.5.3 · UC-2.5 Thanh toán chuyển khoản VietQR · Cần làm

_Là nhân viên, tôi muốn đơn VietQR đã có tiền tự chuyển sang "Đã xác nhận" để bớt một thao tác._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.5.3-1 | đơn `pending` được webhook ghi nhận đủ tiền | ghi nhận xong | đơn chuyển `confirmed` kèm lịch sử "Xác nhận đơn sau khi nhận thanh toán" | ☐ |
| KT-2.5.3-2 | đơn đã ở trạng thái khác `pending` | tiền về | chỉ đổi `payment_status` | ☐ |

### US-2.5.4 · UC-2.5 Thanh toán chuyển khoản VietQR · Đã có

_Là khách hàng dùng QR ảnh của tiệm, tôi muốn báo "Tôi đã chuyển khoản" để đơn không bị huỷ khi tiệm chưa kịp kiểm tra._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.5.4-1 | đơn `momo_qr` còn hạn | bấm | ghi `customer_notified_at` và hiện "Cảm ơn bạn! Tiệm sẽ kiểm tra…" | ☐ |
| KT-2.5.4-2 | đơn đã quá hạn | bấm | báo "Đã hết thời gian thanh toán của đơn này…" | ☐ |

### US-2.5.1.1 · UC-2.5.1 Hết hạn thanh toán · Đã có

_Là chủ tiệm, tôi muốn đơn chuyển khoản quá hạn tự huỷ để trả lại lượt mã giảm giá._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.5.1.1-1 | đơn `bank_qr` quá 15 phút chưa có tiền | khách mở lại trang đơn | đơn `cancelled` với lý do "Hết hạn thanh toán" | ☐ |
| KT-2.5.1.1-2 | đơn không ai mở lại | chạy `php bin/expire-payments.php` | đơn cũng bị huỷ và script in số yêu cầu đã hết hạn | ☐ |
| KT-2.5.1.1-3 | khách đã báo đã chuyển khoản | quá hạn | đơn không bị huỷ | ☐ |
| KT-2.5.1.1-4 | tiền về sau hạn | webhook chạy | không tự ghi nhận đã trả, giao dịch để chưa khớp | ☐ |

### US-2.6.1 · UC-2.6 Thanh toán COD · Đã có

_Là khách hàng, tôi muốn trả tiền khi nhận món để không phải chuyển khoản trước._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.6.1-1 | đặt với COD | đặt xong | đơn `unpaid`, không có dòng `payments`, trang đơn không có QR | ☐ |
| KT-2.6.1-2 | nhân viên hoàn tất đơn COD | chuyển `completed` | `payment_status = paid` | ☐ |

### US-2.7.1 · UC-2.7 Thanh toán qua cổng VNPAY — **Đề xuất** · Cần làm

_Là khách hàng, tôi muốn trả bằng thẻ qua VNPAY để có thêm cách thanh toán online._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.7.1-1 | đặt với VNPAY | đặt xong | được chuyển sang cổng sandbox với đúng số tiền × 100 và chữ ký HMAC-SHA512 | ☐ |
| KT-2.7.1-2 | thanh toán thành công | IPN tới | đơn `paid` và chuyển `confirmed`, IPN nhận `RspCode 00` | ☐ |
| KT-2.7.1-3 | IPN và Return cùng tới | xử lý cả hai | chỉ ghi nhận một lần | ☐ |
| KT-2.7.1-4 | chữ ký sai hoặc sai số tiền | IPN tới | không đổi trạng thái và trả mã lỗi tương ứng | ☐ |

### US-2.7.2 · UC-2.7 Thanh toán qua cổng VNPAY — **Đề xuất** · Cần làm

_Là khách hàng, tôi muốn thử lại khi thanh toán VNPAY thất bại để không phải đặt đơn mới._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.7.2-1 | khách huỷ trên cổng | quay về | thấy "Thanh toán chưa thành công…" và đơn vẫn chờ | ☐ |
| KT-2.7.2-2 | còn hạn | bấm "Thanh toán qua VNPAY" lần nữa | nhận URL mới có chữ ký mới | ☐ |

### US-2.8.1 · UC-2.8 Nhận mail xác nhận đã thanh toán — **Đề xuất** · Cần làm

_Là khách hàng, tôi muốn nhận thư biên nhận kèm hoá đơn khi thanh toán xong để làm chứng từ._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.8.1-1 | đơn vừa được ghi nhận `paid` qua SePay hoặc VNPAY | giao dịch commit | khách nhận thư "Thanh toán thành công - đơn <mã>" có file hoá đơn đính kèm | ☐ |
| KT-2.8.1-2 | chủ tiệm | thư gửi đi | chủ tiệm nhận bản BCC, khách không thấy địa chỉ BCC | ☐ |
| KT-2.8.1-3 | giao dịch bị rollback | xử lý | không có thư nào được gửi | ☐ |
| KT-2.8.1-4 | máy chủ thư lỗi | gửi | thanh toán vẫn giữ `paid`, lỗi ghi log | ☐ |

### US-2.9.1 · UC-2.9 Chọn tuỳ chọn / giá trên món · Đã có

_Là khách, tôi muốn chọn size, độ cay, topping và thấy giá đổi theo để biết mình trả bao nhiêu._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.9.1-1 | nhóm "Size" bắt buộc chọn một | mở trang món | một lựa chọn được tích sẵn | ☐ |
| KT-2.9.1-2 | nhóm "Topping" tối đa 2 | gửi 3 lựa chọn | báo `Chỉ được chọn tối đa 2 mục cho "Topping".` | ☐ |
| KT-2.9.1-3 | lựa chọn đã tắt | gửi id đó | báo `Lựa chọn "<tên>" hiện không còn phục vụ. Vui lòng chọn lại.` | ☐ |
| KT-2.9.1-4 | lựa chọn có phụ thu +5.000₫ | thêm giỏ | đơn giá trong giỏ = giá món + 5.000₫ | ☐ |

### US-2.9.2 · UC-2.9 Chọn tuỳ chọn / giá trên món · Cần làm

_Là khách, tôi muốn <chức năng "chọn giá" theo cách hiểu nhóm chốt> để <…>._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-2.9.2-1 | nhóm chốt H2 (lọc theo khoảng giá) | chọn khoảng 30–50k | chỉ hiện món có giá trong khoảng | ☐ |
| KT-2.9.2-2 | nhóm chốt H1 | rà soát | đánh dấu US này trùng US-2.9.1 và đóng | ☐ |

## Gói 3 — Sau mua hàng


### US-3.1.1 · UC-3.1 Xem đơn hàng đã mua · Đã có

_Là khách hàng, tôi muốn xem danh sách đơn đã đặt để biết mình đã mua gì và tốn bao nhiêu._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.1.1-1 | khách có 12 đơn | mở `/tai-khoan/don-hang` | trang 1 hiện 10 đơn mới nhất và có phân trang sang trang 2 | ☐ |
| KT-3.1.1-2 | mỗi đơn | hiển thị | có mã đơn, trạng thái đơn, trạng thái thanh toán, tên món, tổng số lượng, thời điểm và tổng tiền | ☐ |
| KT-3.1.1-3 | khách chưa đăng nhập | mở trang | bị chuyển tới `/dang-nhap` và quay lại sau khi đăng nhập | ☐ |

### US-3.1.2 · UC-3.1 Xem đơn hàng đã mua · Đã có

_Là khách hàng, tôi muốn chỉ mình xem được đơn của mình để thông tin không bị lộ._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.1.2-1 | đơn của khách A | khách B mở `/don-hang/<mã>` | nhận 404 | ☐ |
| KT-3.1.2-2 | mã đơn sai dạng (có chữ thường hoặc ký tự lạ) | mở | nhận 404 giống đơn không tồn tại | ☐ |

### US-3.2.1 · UC-3.2 Theo dõi trạng thái đơn · Đã có

_Là khách hàng, tôi muốn xem tiến trình đơn kèm thời điểm và ghi chú để biết đơn đang ở đâu._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.2.1-1 | đơn đã qua "Chờ xác nhận" → "Đã xác nhận" | mở chi tiết | dòng thời gian có hai mốc kèm giờ | ☐ |
| KT-3.2.1-2 | đơn bị tiệm huỷ | mở chi tiết | thấy ghi chú "Tiệm huỷ: <lý do>" | ☐ |

### US-3.2.2 · UC-3.2 Theo dõi trạng thái đơn · Đã có

_Là khách hàng chuyển khoản, tôi muốn trang tự báo khi tiệm nhận được tiền để không phải tải lại._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.2.2-1 | đơn VietQR đang chờ | SePay báo tiền đủ và đúng nội dung | trong ≤ 3 giây trang hiện "Đã nhận thanh toán" | ☐ |
| KT-3.2.2-2 | đơn quá 15 phút chưa có tiền và khách chưa bấm "Tôi đã chuyển khoản" | trang hỏi trạng thái | đơn bị huỷ với lý do "Hết hạn thanh toán" và trang hiện "Hết thời gian thanh toán" | ☐ |
| KT-3.2.2-3 | đơn COD | mở chi tiết | trang không gọi `/trang-thai` định kỳ | ☐ |

### US-3.3.1 · UC-3.3 Huỷ đơn, đặt lại đơn cũ · Đã có

_Là khách hàng, tôi muốn tự huỷ đơn khi tiệm chưa nhận để đổi ý mà không phải gọi điện._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.3.1-1 | đơn "Chờ xác nhận" | khách nhập lý do và xác nhận | đơn thành "Đã huỷ", lịch sử có "Khách huỷ: <lý do>", lượt mã giảm giá được trả | ☐ |
| KT-3.3.1-2 | lý do rỗng | gửi | báo "Vui lòng cho tiệm biết lý do huỷ đơn." và đơn không đổi | ☐ |
| KT-3.3.1-3 | đơn "Đã xác nhận" | mở chi tiết | không có nút huỷ và hiện hướng dẫn gọi tiệm | ☐ |
| KT-3.3.1-4 | tiệm vừa xác nhận đơn trước khi khách bấm | khách gửi huỷ | báo "Đơn đã được tiệm tiếp nhận nên không thể tự huỷ…" | ☐ |

### US-3.3.2 · UC-3.3 Huỷ đơn, đặt lại đơn cũ · Đã có

_Là khách hàng đã thanh toán, tôi muốn được báo rằng tiệm sẽ hoàn tiền khi tôi huỷ để yên tâm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.3.2-1 | đơn "Chờ xác nhận" đã thanh toán | khách huỷ | thông báo có câu "Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán." và đơn vẫn "Đã thanh toán" tới khi nhân viên ghi hoàn tiền | ☐ |

### US-3.3.3 · UC-3.3 Huỷ đơn, đặt lại đơn cũ · Đã có

_Là khách hàng, tôi muốn đặt lại một đơn cũ bằng một nút để không phải chọn lại từng món._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.3.3-1 | đơn có 3 món đều còn bán | bấm "Đặt lại đơn này" | 3 món vào giỏ với đúng lựa chọn, ghi chú, giá hiện tại và chuyển sang `/gio-hang` | ☐ |
| KT-3.3.3-2 | đơn có món đã ngừng bán | đặt lại | món đó bị bỏ qua và có thông báo "Chưa thêm lại được: <tên> (<lý do>)" | ☐ |
| KT-3.3.3-3 | mọi món đều không thêm được | đặt lại | ở lại trang đơn và báo "Chưa thêm lại được món nào vào giỏ: …" | ☐ |

### US-3.4.1 · UC-3.4 Đánh giá món đã mua · Đã có

_Là khách hàng, tôi muốn chỉ người đã nhận món mới đánh giá được để đánh giá đáng tin._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.4.1-1 | khách chưa mua món | mở trang món | thấy "Chỉ khách đã mua và nhận món này mới đánh giá được." và không có form | ☐ |
| KT-3.4.1-2 | đơn chưa hoàn tất | gửi đánh giá | báo "Đánh giá sau khi nhận món: đơn <mã> chưa hoàn tất." | ☐ |

### US-3.4.2 · UC-3.4 Đánh giá món đã mua · Cần làm

_Là khách hàng, tôi muốn đánh giá một lần cho cả đơn ngay trong trang đơn để không phải đánh giá từng món._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.4.2-1 | đơn hoàn tất chưa đánh giá | mở chi tiết | có một khối "Đánh giá đơn hàng" liệt kê các món | ☐ |
| KT-3.4.2-2 | đơn gồm Mì trộn và Mì cay | khách gửi 4 sao kèm nhận xét | trang Mì trộn và trang Mì cay đều hiện đánh giá đó và điểm trung bình hai món được tính lại | ☐ |
| KT-3.4.2-3 | đơn đã đánh giá | gửi lại | báo "Bạn đã đánh giá đơn <mã> rồi." và không tạo bản ghi mới | ☐ |
| KT-3.4.2-4 | đơn có hai dòng cùng một món (khác lựa chọn) | đánh giá | món đó chỉ nhận một dòng `reviews` | ☐ |

### US-3.4.3 · UC-3.4 Đánh giá món đã mua · Cần làm

_Là chủ tiệm, tôi muốn dữ liệu đánh giá cũ (từng món) được chuyển sang cấu trúc mới để không mất đánh giá._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.4.3-1 | các dòng `reviews` cũ cùng `order_id` | chạy chuyển đổi | mỗi đơn có đúng một `order_reviews` và mọi dòng cũ có `order_review_id` | ☐ |
| KT-3.4.3-2 | sau chuyển đổi | so `products.rating_avg` | giá trị không đổi so với trước | ☐ |

### US-3.4.4 · UC-3.4 Đánh giá món đã mua · Cần làm

_Là khách hàng, tôi muốn trang món chỉ dẫn tôi sang trang đơn để biết chỗ đánh giá._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.4.4-1 | khách có đơn hoàn tất chứa món chưa đánh giá | mở trang món | thấy liên kết "Đánh giá trong đơn <mã>" thay cho form | ☐ |

### US-3.5.1 · UC-3.5 Xoá đánh giá (khách tự xoá) · Cần làm

_Là khách hàng, tôi muốn tự xoá đánh giá của mình để rút lại ý kiến._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.5.1-1 | đơn có đánh giá đang hiện | khách bấm "Xoá đánh giá" và xác nhận | đánh giá biến mất khỏi trang mọi món trong đơn và điểm các món được tính lại | ☐ |
| KT-3.5.1-2 | khách B | gửi xoá đánh giá đơn của khách A | nhận 404 | ☐ |
| KT-3.5.1-3 | đánh giá đã xoá | gửi xoá lần nữa | báo "Đánh giá này đã được xoá." | ☐ |

### US-3.5.2 · UC-3.5 Xoá đánh giá (khách tự xoá) · Cần làm

_Là chủ tiệm, tôi muốn biết đánh giá nào do khách tự xoá để theo dõi kết quả chăm sóc._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.5.2-1 | khách tự xoá | chủ tiệm lọc đánh giá đã xoá | dòng đó ghi "Khách tự xoá" và thời điểm | ☐ |

### US-3.6.1 · UC-3.6 Đổi điểm lấy mã giảm giá · Đã có

_Là khách hàng, tôi muốn được cộng điểm khi đơn hoàn tất để tích luỹ ưu đãi._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.6.1-1 | tỉ lệ 10.000 đ/điểm và đơn tổng 85.000 đ | đơn hoàn tất | khách được cộng 8 điểm và sổ điểm có dòng "Tích điểm đơn hàng <mã>" | ☐ |
| KT-3.6.1-2 | tỉ lệ đặt 0 | đơn hoàn tất | không cộng điểm | ☐ |

### US-3.6.2 · UC-3.6 Đổi điểm lấy mã giảm giá · Đã có

_Là khách hàng, tôi muốn đổi điểm lấy mã vào ví để dùng khi thanh toán._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.6.2-1 | khách có 120 điểm và mã cần 100 điểm | bấm "Đổi" | còn 20 điểm, sổ điểm có dòng −100, ví có mã chưa dùng | ☐ |
| KT-3.6.2-2 | khách có 50 điểm | đổi mã 100 điểm | báo "Bạn chưa đủ điểm: mã <CODE> cần 100 điểm." và điểm không đổi | ☐ |
| KT-3.6.2-3 | khách đã đổi mã đủ `per_user_limit` lần | đổi tiếp | bị từ chối | ☐ |

### US-3.6.3 · UC-3.6 Đổi điểm lấy mã giảm giá · Đã có

_Là khách hàng, tôi muốn bấm đổi hai lần liên tiếp mà không bị trừ quá số dư._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.6.3-1 | khách có 100 điểm | gửi đồng thời hai yêu cầu đổi mã 100 điểm | chỉ một yêu cầu thành công và điểm không âm | ☐ |

### US-3.7.1 · UC-3.7 Gửi liên hệ · Đã có

_Là khách (kể cả chưa đăng nhập), tôi muốn gửi tin nhắn cho tiệm để hỏi hoặc góp ý._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.7.1-1 | form hợp lệ | gửi | có dòng `contacts` trạng thái `new` và hiện "Đã gửi tin nhắn thành công…" | ☐ |
| KT-3.7.1-2 | nội dung 5 ký tự | gửi | báo "Nội dung liên hệ phải có ít nhất 10 ký tự." và form giữ dữ liệu | ☐ |

### US-3.7.2 · UC-3.7 Gửi liên hệ · Đã có

_Là chủ tiệm, tôi muốn form liên hệ chống spam để hộp thư không bị rác._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.7.2-1 | cùng một IP đã gửi 3 tin trong 10 phút | gửi tin thứ 4 | bị từ chối kèm số điện thoại tiệm | ☐ |
| KT-3.7.2-2 | ô bẫy `website` có dữ liệu | gửi | không lưu nhưng vẫn hiện thông báo thành công | ☐ |

### US-3.8.1 · UC-3.8 Xem tin tức, bình luận · Đã có

_Là khách, tôi muốn đọc tin tức theo chuyên mục để biết khuyến mãi và sự kiện._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.8.1-1 | 8 bài đã đăng | mở `/tin-tuc` | trang 1 có 6 bài mới nhất | ☐ |
| KT-3.8.1-2 | bài có `published_at` ở tương lai | mở theo slug | nhận 404 | ☐ |

### US-3.8.2 · UC-3.8 Xem tin tức, bình luận · Đã có

_Là khách hàng đã đăng nhập, tôi muốn bình luận dưới bài để trao đổi với tiệm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.8.2-1 | nội dung hợp lệ | gửi | bình luận hiện ngay dưới bài | ☐ |
| KT-3.8.2-2 | khách vừa bình luận 10 giây trước | gửi tiếp | báo "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp." | ☐ |
| KT-3.8.2-3 | khách chưa đăng nhập | bấm "Đăng nhập để bình luận" | sau khi đăng nhập được đưa về đúng ô bình luận của bài | ☐ |

### US-3.8.3 · UC-3.8 Xem tin tức, bình luận · Cần làm

_Là khách hàng, tôi muốn xoá bình luận của mình để sửa sai sót._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-3.8.3-1 | bình luận của chính khách | bấm "Xoá" | bình luận không còn hiện; bình luận của người khác không có nút xoá | ☐ |

## Gói 4 — Xử lý đơn và bán hàng


### US-4.1.1 · UC-4.1  · Đã có

_Là nhân viên quầy, tôi muốn chuyển đơn qua từng bước xác nhận → chuẩn bị → giao → hoàn tất để khách biết đơn đang ở đâu._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.1.1-1 | đơn COD `pending` | tôi bấm "Xác nhận đơn" | đơn thành "Đã xác nhận" và có thêm một dòng lịch sử ghi tên tôi | ☐ |
| KT-4.1.1-2 | đơn ở "Đang chuẩn bị" loại giao tận nơi | tôi mở chi tiết | chỉ thấy nút "Giao hàng" và "Huỷ đơn" | ☐ |
| KT-4.1.1-3 | đơn đến lấy ở "Đang chuẩn bị" | tôi mở chi tiết | thấy thêm nút "Hoàn tất đơn" | ☐ |
| KT-4.1.1-4 | hai nhân viên cùng bấm "Xác nhận đơn" trên một đơn | người thứ hai gửi | nhận lỗi `Không thể chuyển đơn từ "Đã xác nhận" sang "Đã xác nhận".` | ☐ |

### US-4.1.2 · UC-4.1  · Đã có

_Là nhân viên quầy, tôi muốn huỷ đơn kèm lý do bắt buộc để khách hiểu vì sao đơn bị huỷ._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.1.2-1 | đơn chưa hoàn tất | tôi để trống lý do | hệ thống báo `Vui lòng nhập lý do huỷ đơn.` và đơn không đổi | ☐ |
| KT-4.1.2-2 | lý do 3–200 ký tự | tôi bấm huỷ | đơn "Đã huỷ", `cancel_reason` bắt đầu bằng "Tiệm huỷ:" và lượt mã giảm giá được trả lại | ☐ |
| KT-4.1.2-3 | đơn đã thanh toán | tôi huỷ | thông báo nhắc hoàn tiền và trạng thái thanh toán vẫn "Đã thanh toán" | ☐ |

### US-4.1.3 · UC-4.1  · Đã có

_Là chủ tiệm, tôi muốn đơn hoàn tất tự trừ kho, cộng lượt bán và tích điểm để không phải nhập tay._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.1.3-1 | đơn có món có định mức | đơn chuyển "Hoàn tất" | mỗi nguyên liệu có một dòng `stock_movements` loại `out` tham chiếu đơn | ☐ |
| KT-4.1.3-2 | đơn đã trừ kho | việc hoàn tất bị gọi lại | kho không bị trừ lần hai | ☐ |
| KT-4.1.3-3 | đơn của khách có tài khoản tổng 95.000₫ và cấu hình 10.000₫/điểm | hoàn tất | khách được 9 điểm | ☐ |
| KT-4.1.3-4 | đơn COD chưa thanh toán | hoàn tất | trạng thái thanh toán thành "Đã thanh toán" | ☐ |

### US-4.1.4 · UC-4.1  · Đã có

_Là nhân viên quầy, tôi muốn được báo khi có đơn mới hoặc khách báo đã chuyển khoản để xử lý kịp._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.1.4-1 | tôi đang mở trang quản trị | khách đặt đơn website mới | trong tối đa khoảng 20 giây hiện thanh "Đơn mới" và tiêu đề tab có "(Đơn mới)" | ☐ |
| KT-4.1.4-2 | tôi đã chạm vào trang ít nhất một lần | có đơn mới | máy phát tiếng báo | ☐ |
| KT-4.1.4-3 | có khách bấm "Tôi đã chuyển khoản" | lượt thăm dò tiếp theo chạy | huy hiệu số đơn chờ chuyển sang kiểu khẩn | ☐ |

### US-4.2.1 · UC-4.2  · Đã có

_Là nhân viên quầy, tôi muốn xác nhận tay đã nhận tiền chuyển khoản để đơn MoMo/QR tĩnh được xử lý tiếp._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.2.1-1 | đơn `momo_qr` `pending` có yêu cầu thanh toán đang chờ | tôi bấm "Xác nhận đã nhận tiền" | đơn thành "Đã thanh toán" và "Đã xác nhận", `payments.confirmed_by` là tôi | ☐ |
| KT-4.2.1-2 | đơn chuyển khoản chưa có tiền | tôi mở chi tiết | không thấy nút chuyển trạng thái nào ngoài xác nhận tiền và huỷ | ☐ |
| KT-4.2.1-3 | yêu cầu thanh toán đã hết hạn | tôi bấm xác nhận | hệ thống báo lỗi và đơn không đổi | ☐ |

### US-4.2.2 · UC-4.2  · Đã có

_Là nhân viên quầy, tôi muốn gắn giao dịch ngân hàng chưa khớp vào đúng đơn để khách ghi sai nội dung vẫn được xác nhận._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.2.2-1 | giao dịch 120.000₫ chưa khớp và đơn đang chờ 120.000₫ | tôi gắn bằng mã đơn | đơn được xác nhận thanh toán và giao dịch biến khỏi danh sách chưa khớp | ☐ |
| KT-4.2.2-2 | giao dịch 100.000₫ và đơn chờ 120.000₫ | tôi gắn | hệ thống báo giao dịch ít tiền hơn và không gắn | ☐ |
| KT-4.2.2-3 | giao dịch đã gắn với đơn khác | tôi gắn lại | báo `Giao dịch này đã được gắn với một đơn khác.` | ☐ |

### US-4.3.1 · UC-4.3  · Đã có

_Là nhân viên quầy, tôi muốn ghi nhận đã hoàn tiền cho đơn huỷ sau khi thu tiền để sổ sách khớp._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.3.1-1 | đơn đã huỷ và đã thanh toán | tôi bấm "Đã hoàn tiền" kèm ghi chú | trạng thái thanh toán thành "Đã hoàn tiền" và lịch sử ghi số tiền đã hoàn | ☐ |
| KT-4.3.1-2 | đơn đã hoàn | tôi bấm lại | báo `Đơn này đã được ghi nhận hoàn tiền trước đó.` | ☐ |
| KT-4.3.1-3 | đơn chưa huỷ | tôi gửi yêu cầu hoàn | báo `Chỉ ghi nhận hoàn tiền cho đơn đã huỷ.` | ☐ |

### US-4.3.2 · UC-4.3  · Đã có

_Là nhân viên quầy, tôi muốn in hoá đơn khổ 80 mm để đưa khách và dán lên túi hàng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.3.2-1 | một đơn bất kỳ | tôi bấm "In hoá đơn" | tab mới mở trang hoá đơn và hộp thoại in tự hiện | ☐ |
| KT-4.3.2-2 | chủ tiệm đã đổi tiêu đề hoá đơn trong cấu hình | in | hoá đơn dùng tiêu đề mới | ☐ |
| KT-4.3.2-3 | đơn tổng 125.000₫ | in | hoá đơn có dòng số tiền bằng chữ tương ứng | ☐ |

### US-4.4.1 · UC-4.4  · Đã có

_Là nhân viên quầy, tôi muốn chọn món, xem tổng tiền và lưu đơn đã thu tiền để bán nhanh cho khách tại tiệm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.4.1-1 | tôi chọn 2 món kênh "Tại quầy" có khuyến mãi đang chạy | giỏ thay đổi | phần tính tiền hiện dòng giảm giá và tổng mới | ☐ |
| KT-4.4.1-2 | giỏ hợp lệ | tôi bấm lưu | đơn được tạo ở "Hoàn tất" + "Đã thanh toán", phương thức "Tiền mặt", và có nút "In hoá đơn" | ☐ |
| KT-4.4.1-3 | món đang tạm hết | tôi cố lưu đơn có món đó | báo `Món "<tên>" đang tạm hết hàng.` và giỏ vẫn được giữ | ☐ |
| KT-4.4.1-4 | tổng tiền hàng trên 50.000.000₫ | lưu | bị từ chối | ☐ |

### US-4.4.2 · UC-4.4  · Đã có

_Là nhân viên quầy, tôi muốn ghi chi tiết một đơn sàn kèm mã đơn sàn để số liệu món bán và kho đúng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.4.2-1 | kênh GrabFood có giá riêng và phí 25% | tôi lưu đơn 100.000₫ | đơn dùng giá riêng, không giảm, `channel_fee` = 25.000₫ | ☐ |
| KT-4.4.2-2 | mã đơn sàn đã được ghi cho kênh đó | tôi lưu lại cùng mã | báo trùng và không tạo đơn | ☐ |
| KT-4.4.2-3 | mã đơn sàn có dấu cách hoặc chữ có dấu | lưu | báo sai định dạng | ☐ |

### US-4.4.3 · UC-4.4  · Cần làm

_Là nhân viên quầy, tôi muốn tìm khách theo số điện thoại để đơn tại quầy được tích điểm vào tài khoản của khách._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.4.3-1 | khách có tài khoản với số 0901234567 | tôi nhập số đó | hệ thống hiện tên, hạng và điểm của khách | ☐ |
| KT-4.4.3-2 | tôi đã gắn khách | lưu đơn | đơn có `user_id` của khách và khách được cộng điểm theo tỉ lệ cấu hình | ☐ |
| KT-4.4.3-3 | số điện thoại không thuộc tài khoản nào | tìm | hệ thống báo chưa có tài khoản và đơn vẫn lưu như khách lẻ | ☐ |
| KT-4.4.3-4 | tài khoản bị khoá | tìm | không cho gắn | ☐ |

### US-4.4.4 · UC-4.4  · Cần làm

_Là nhân viên quầy, tôi muốn mở nhiều đơn cùng lúc để phục vụ nhiều khách xếp hàng mà không mất giỏ đang soạn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.4.4-1 | tôi đang soạn Đơn 1 | tôi mở thêm Đơn 2 | giỏ Đơn 1 vẫn giữ nguyên | ☐ |
| KT-4.4.4-2 | có 3 đơn đang mở | tôi lưu Đơn 2 | chỉ Đơn 2 được tạo và đóng; Đơn 1 và 3 còn nguyên | ☐ |
| KT-4.4.4-3 | tôi tải lại trang | màn hình mở lại | các đơn đang soạn vẫn còn (trên cùng trình duyệt) | ☐ |

### US-4.5.1 · UC-4.5  · Đã có

_Là chủ tiệm, tôi muốn nhập số đơn và doanh thu mỗi sàn mỗi ngày để biết tiền thực nhận sau phí._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.5.1-1 | ShopeeFood phí 20% | tôi nhập doanh thu 1.000.000₫ và để trống phí | phí lưu là 200.000₫ và tiền tiệm nhận là 800.000₫ | ☐ |
| KT-4.5.1-2 | ngày đó đã có tổng kết | tôi lưu lại | dòng cũ được ghi đè và thông báo "Đã cập nhật tổng kết" | ☐ |
| KT-4.5.1-3 | ngày ở tương lai | lưu | báo `Ngày tổng kết không được ở tương lai.` | ☐ |
| KT-4.5.1-4 | doanh thu > 0 và số đơn 0 | lưu | báo lỗi | ☐ |

### US-4.5.2 · UC-4.5  · Đã có

_Là chủ tiệm, tôi muốn nhập tiền sàn thực trả và được nhắc ngày chưa nhập để đối soát không sót._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.5.2-1 | net 800.000₫ | tôi nhập thực nhận 790.000₫ | hệ thống báo chênh lệch -10.000₫ | ☐ |
| KT-4.5.2-2 | hôm qua sàn đang bật chưa có tổng kết | tôi mở trang Tổng quan | thấy nhắc (ngày, sàn) đó | ☐ |
| KT-4.5.2-3 | nhân viên role `staff` | mở `/admin/tong-ket-san` | bị từ chối truy cập | ☐ |

### US-4.6.1 · UC-4.6  · Cần làm

_Là nhân viên quầy, tôi muốn phân công đơn giao tận nơi cho một người giao để biết ai đang cầm đơn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.6.1-1 | đơn giao tận nơi "Đã xác nhận" | tôi chọn người giao và bấm phân công | đơn có người giao và lịch sử ghi "Phân công giao cho <tên>" | ☐ |
| KT-4.6.1-2 | đơn chưa phân công | tôi bấm "Giao hàng" | hệ thống yêu cầu phân công trước | ☐ |
| KT-4.6.1-3 | đơn đã "Đang giao" | tôi đổi người giao | bị từ chối | ☐ |

### US-4.6.2 · UC-4.6  · Cần làm

_Là người giao hàng, tôi muốn xem đơn của mình và báo đã giao hoặc giao thất bại để quầy cập nhật đơn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.6.2-1 | tôi đăng nhập role `shipper` | mở `/giao-hang` | chỉ thấy đơn được phân công cho tôi | ☐ |
| KT-4.6.2-2 | đơn "Đang giao" của tôi | tôi bấm "Đã giao" | đơn "Hoàn tất" và (nếu COD) tiền được ghi là tôi đang cầm | ☐ |
| KT-4.6.2-3 | tôi bấm "Giao thất bại" không nhập lý do |  | bị từ chối; có lý do thì đơn sang "Giao thất bại" | ☐ |
| KT-4.6.2-4 | đơn của người giao khác | tôi gửi thao tác với id đó | báo không tìm thấy | ☐ |

### US-4.6.3 · UC-4.6  · Cần làm

_Là nhân viên quầy, tôi muốn xác nhận đã nhận tiền COD người giao nộp về để cuối ca tiền mặt khớp._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-4.6.3-1 | có khoản COD chưa bàn giao | tôi bấm "Đã nhận" | khoản đó có thời điểm bàn giao và tên tôi | ☐ |
| KT-4.6.3-2 | khoản đã xác nhận | bấm lại | báo đã xác nhận trước đó | ☐ |
| KT-4.6.3-3 | một người giao | xem màn hình đối soát | thấy tổng tiền người đó còn đang cầm | ☐ |

## Gói 5 — Kho và sản phẩm


### US-5.1.1 · UC-5.1 Quản lý sản phẩm · Đã có

_Là chủ tiệm, tôi muốn thêm món kèm ảnh, giá và nhóm lựa chọn để khách đặt được món mới._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.1.1-1 | form hợp lệ có 2 nhóm lựa chọn | bấm Lưu | món, nhóm và lựa chọn được ghi cùng lúc và chuyển tới trang sửa với "Đã thêm sản phẩm." | ☐ |
| KT-5.1.1-2 | giá cũ ≤ giá bán | Lưu | báo "Giá cũ (giá gạch ngang) phải lớn hơn giá bán…" và giữ dữ liệu đã nhập | ☐ |
| KT-5.1.1-3 | nhóm có min 2 nhưng chỉ 1 lựa chọn đang phục vụ | Lưu | báo lỗi "khách phải chọn ít nhất 2 mục…" | ☐ |
| KT-5.1.1-4 | ảnh 4 MB | Lưu | báo "Ảnh quá lớn. Dung lượng tối đa là 3 MB." và không file nào được lưu | ☐ |

### US-5.1.2 · UC-5.1 Quản lý sản phẩm · Đã có

_Là nhân viên quầy, tôi muốn bật/tắt "Tạm hết" ngay trên danh sách để khách không đặt món bếp đã hết._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.1.2-1 | món đang bán | nhân viên bấm công tắc | món chuyển "Tạm hết" không tải lại trang và nhật ký có `product.status` | ☐ |
| KT-5.1.2-2 | món đang ẩn | bấm công tắc | báo "Sản phẩm đang ẩn. Chủ tiệm cần mở bán lại…" | ☐ |
| KT-5.1.2-3 | nhân viên mở `/admin/san-pham/them` |  | nhận 403 | ☐ |

### US-5.1.3 · UC-5.1 Quản lý sản phẩm · Đã có

_Là chủ tiệm, tôi muốn xoá món mà không làm hỏng đơn cũ để lịch sử bán hàng còn nguyên._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.1.3-1 | món đã có trong đơn | bấm Xoá | món chuyển "Đang ẩn" với thông báo tương ứng | ☐ |
| KT-5.1.3-2 | món chưa có đơn | bấm Xoá | món, nhóm lựa chọn, giá theo kênh và ảnh bị xoá | ☐ |

### US-5.1.4 · UC-5.1 Quản lý sản phẩm · Đã có

_Là chủ tiệm, tôi muốn tăng/giảm giá cả danh mục và xem trước để đổi giá nhanh mà không sai._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.1.4-1 | tăng 10%, làm tròn 1.000đ | xem trước | thấy giá cũ/mới từng món và CSDL chưa đổi | ☐ |
| KT-5.1.4-2 | có người sửa giá một món sau khi xem trước | Áp dụng | báo "Giá sản phẩm đã thay đổi sau khi xem trước…" và không món nào đổi | ☐ |
| KT-5.1.4-3 | một món sẽ có giá ≤ 0 | xem trước | báo "Không thể áp dụng: 1 sản phẩm…" kèm tên món | ☐ |

### US-5.2.1 · UC-5.2 Sửa tag gắn trên mỗi sản phẩm · Cần làm

_Là chủ tiệm, tôi muốn gắn nhãn "Bán chạy"/"Mới" cho món để khách chú ý món tôi muốn đẩy._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.2.1-1 | nhóm đã chốt phương án | chủ tiệm chọn nhãn trong form sửa món và Lưu | thẻ món ngoài trang khách hiện nhãn đó | ☐ |
| KT-5.2.1-2 | món đang "Tạm hết" |  | nhãn "Tạm hết" được ưu tiên hiển thị | ☐ |
| KT-5.2.1-3 | nhãn không hợp lệ gửi lên |  | báo "Nhãn không hợp lệ. Vui lòng tải lại trang." | ☐ |

### US-5.2.2 · UC-5.2 Sửa tag gắn trên mỗi sản phẩm · Cần làm

_Là khách, tôi muốn lọc món theo tag (ví dụ "Cay", "Chay") để tìm món hợp khẩu vị._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.2.2-1 | món gắn tag "Cay" | khách mở `/san-pham?tag=cay` | chỉ thấy món có tag đó và không thấy món ẩn | ☐ |
| KT-5.2.2-2 | tag không tồn tại |  | trang hiện danh sách rỗng kèm gợi ý, không lỗi 500 | ☐ |

### US-5.3.1 · UC-5.3 Quản lý danh mục · Đã có

_Là chủ tiệm, tôi muốn tạo danh mục cha–con để khách duyệt thực đơn theo nhóm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.3.1-1 | danh mục mới có cha hợp lệ | Lưu | danh mục hiện thụt vào dưới cha trong danh sách | ☐ |
| KT-5.3.1-2 | chọn cha là chính con cháu của nó | Lưu | báo "Danh mục cha không được là chính danh mục này hoặc danh mục con của nó." | ☐ |

### US-5.3.2 · UC-5.3 Quản lý danh mục · Đã có

_Là chủ tiệm, tôi muốn hệ thống chặn xoá danh mục còn dùng để không mất món hay khuyến mãi._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.3.2-1 | danh mục còn 3 món | Xoá | báo "…vì còn 3 sản phẩm. Hãy chuyển các sản phẩm sang danh mục khác hoặc tắt danh mục." | ☐ |
| KT-5.3.2-2 | danh mục đang được khuyến mãi dùng | Xoá | báo "…đang được dùng trong chương trình khuyến mãi." | ☐ |
| KT-5.3.2-3 | tắt danh mục |  | mọi món trong đó biến mất khỏi trang khách | ☐ |

### US-5.4.1 · UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món · Đã có

_Là chủ tiệm, tôi muốn khai báo nguyên liệu với đơn vị và ngưỡng cảnh báo để biết khi nào cần nhập thêm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.4.1-1 | nguyên liệu mới | Lưu | tồn = 0 và có thông báo nhắc tạo phiếu nhập | ☐ |
| KT-5.4.1-2 | tồn ≤ ngưỡng |  | màn Kho và trang Tổng quan gắn nhãn "Sắp hết"; tồn < 0 gắn "Âm kho" | ☐ |
| KT-5.4.1-3 | nguyên liệu đã có trong sổ kho | Xoá | báo không xoá được | ☐ |

### US-5.4.2 · UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món · Đã có

_Là chủ tiệm, tôi muốn khai định mức nguyên liệu cho từng món để kho tự trừ khi đơn hoàn tất._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.4.2-1 | món có định mức 0,2 kg thịt/phần | đơn 3 phần chuyển Hoàn tất | tồn thịt giảm 0,6 kg và sổ kho có dòng "Xuất theo đơn <mã>" | ☐ |
| KT-5.4.2-2 | đơn đó được xử lý hoàn tất lần nữa |  | kho không bị trừ lần hai | ☐ |
| KT-5.4.2-3 | một nguyên liệu nhập hai dòng | Lưu | báo "…bị nhập hai dòng. Hãy gộp lại thành một dòng." | ☐ |
| KT-5.4.2-4 | mở trang định mức |  | thấy giá vốn ước tính một phần | ☐ |

### US-5.4.3 · UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món · Đã có

_Là nhân viên quầy, tôi muốn xem tồn và sổ kho từng nguyên liệu để trả lời "còn hàng không" mà không cần hỏi chủ._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.4.3-1 | nhân viên mở `/admin/kho/nguyen-lieu/{id}` |  | thấy các dòng Nhập/Xuất/Điều chỉnh, 30 dòng/trang | ☐ |
| KT-5.4.3-2 | nhân viên mở `/admin/kho/nguyen-lieu` |  | nhận 403 | ☐ |

### US-5.5.1 · UC-5.5 Lập phiếu nhập hàng · Đã có

_Là nhân viên quầy, tôi muốn lập phiếu nhập khi nhận hàng để tồn kho và giá vốn luôn đúng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.5.1-1 | tồn 10 kg giá vốn 100.000đ | nhập 10 kg giá 120.000đ | tồn = 20 kg và giá vốn bình quân = 110.000đ | ☐ |
| KT-5.5.1-2 | tồn đang âm −2 kg | nhập 5 kg giá 90.000đ | giá vốn mới = 90.000đ và tồn = 3 kg | ☐ |
| KT-5.5.1-3 | phiếu chưa có dòng nào | Lưu | báo "Phiếu nhập chưa có dòng nào…" | ☐ |
| KT-5.5.1-4 | lưu thành công |  | có mã phiếu dạng `PNyymmdd-XXXX` và mỗi dòng có một dòng sổ kho loại Nhập | ☐ |

### US-5.5.2 · UC-5.5 Lập phiếu nhập hàng · Đã có

_Là chủ tiệm, tôi muốn xem lại danh sách và chi tiết phiếu nhập để đối chiếu với hoá đơn nhà cung cấp._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.5.2-1 | có 31 phiếu |  | danh sách chia 2 trang (30 phiếu/trang) | ☐ |
| KT-5.5.2-2 | mở chi tiết |  | thấy nhà cung cấp, người lập, từng dòng SL × đơn giá và tổng tiền | ☐ |

### US-5.6.1 · UC-5.6 Lập phiếu kiểm kho (cân kho) · Đã có

_Là nhân viên quầy, tôi muốn nhập số đếm thực tế để hệ thống tự điều chỉnh tồn và ghi lý do lệch._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.6.1-1 | tồn hệ thống 5 kg, đếm được 4,5 kg, lý do "hao hụt" | Lưu | tồn = 4,5 kg và sổ kho có dòng Điều chỉnh −0,5 kèm "Kiểm kho: hao hụt" | ☐ |
| KT-5.6.1-2 | số đếm bằng tồn hệ thống |  | phiếu có dòng nhưng sổ kho không có dòng điều chỉnh | ☐ |
| KT-5.6.1-3 | không nhập ô nào | Lưu | báo "Nhập số đếm thực tế cho ít nhất một nguyên liệu." | ☐ |
| KT-5.6.1-4 | kiểm kho |  | giá vốn bình quân không đổi | ☐ |

### US-5.6.2 · UC-5.6 Lập phiếu kiểm kho (cân kho) · Cần làm

_Là chủ tiệm, tôi muốn báo cáo xuất–nhập–tồn theo kỳ để "cân kho" cuối tháng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-5.6.2-1 | chọn khoảng ngày |  | mỗi nguyên liệu có tồn đầu kỳ, tổng nhập, tổng xuất, điều chỉnh, tồn cuối kỳ | ☐ |
| KT-5.6.2-2 | tồn đầu + nhập − xuất ± điều chỉnh |  | bằng đúng tồn cuối kỳ tính từ `stock_movements` | ☐ |

## Gói 6 — Khuyến mãi và nội dung


### US-6.1.1 · UC-6.1 Kịch bản khuyến mãi · Đã có

_Là chủ tiệm, tôi muốn giảm % theo danh mục trong khung giờ để kéo khách giờ thấp điểm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.1.1-1 | chương trình giảm 20% "Đồ uống" 14:00–16:00 | khách đặt lúc 15:00 | dòng đồ uống được giảm 20% làm tròn xuống tới đồng | ☐ |
| KT-6.1.1-2 | khung 22:30–02:30 | đặt lúc 01:00 | vẫn được giảm | ☐ |
| KT-6.1.1-3 | chỉ nhập giờ bắt đầu | Lưu | báo "Khung giờ trong ngày phải nhập đủ…" | ☐ |

### US-6.1.2 · UC-6.1 Kịch bản khuyến mãi · Đã có

_Là chủ tiệm, tôi muốn "mua món danh mục X giảm danh mục Y" để bán kèm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.1.2-1 | giỏ có món X và món Y |  | món Y được giảm; bỏ món X khỏi giỏ thì món Y hết giảm | ☐ |
| KT-6.1.2-2 | thiếu danh mục X | Lưu | báo "Chương trình "mua X giảm Y" cần chọn danh mục phải mua kèm (X)." | ☐ |

### US-6.1.3 · UC-6.1 Kịch bản khuyến mãi · Đã có

_Là khách, tôi muốn chỉ nhận ưu đãi tốt nhất mỗi món để giá rõ ràng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.1.3-1 | món trúng hai chương trình 10% và 15% |  | chỉ áp 15% và trang thanh toán hiện nhãn chương trình 15% | ☐ |

### US-6.2.1 · UC-6.2 Quản lý mã giảm giá · Đã có

_Là chủ tiệm, tôi muốn tạo mã % có trần, mã tiền cố định và mã miễn phí giao có giới hạn lượt để chạy chiến dịch._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.2.1-1 | mã "giam10" nhập chữ thường | Lưu | mã lưu là "GIAM10" | ☐ |
| KT-6.2.1-2 | mã trùng | Lưu | báo "Mã "GIAM10" đã tồn tại." | ☐ |
| KT-6.2.1-3 | mã đã có lượt dùng | Xoá | báo chỉ có thể tắt mã | ☐ |

### US-6.2.2 · UC-6.2 Quản lý mã giảm giá · Đã có

_Là khách, tôi muốn biết vì sao mã không dùng được để sửa đơn cho đúng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.2.2-1 | tiền hàng sau KM 80.000đ và mã yêu cầu 100.000đ |  | báo "Mã X áp dụng cho đơn có tiền hàng từ 100.000đ (… là 80.000đ)." | ☐ |
| KT-6.2.2-2 | mã miễn phí giao với đơn đến lấy |  | báo "…chỉ giảm phí giao hàng, không áp dụng cho đơn đến lấy tại tiệm." | ☐ |
| KT-6.2.2-3 | mã đã hết hạn |  | báo "Mã X đã hết hạn." | ☐ |

### US-6.2.3 · UC-6.2 Quản lý mã giảm giá · Đã có

_Là chủ tiệm, tôi muốn mã không bị dùng vượt tổng lượt khi nhiều khách đặt cùng lúc._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.2.3-1 | mã còn 1 lượt và hai khách đặt cùng lúc |  | chỉ một đơn được tạo với mã; người kia nhận "Mã X vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại." | ☐ |
| KT-6.2.3-2 | đơn dùng mã bị huỷ |  | `used_count` giảm 1 và khách dùng lại được | ☐ |

### US-6.3.1 · UC-6.3 Quản lý hạng thành viên · Đã có

_Là chủ tiệm, tôi muốn đặt các hạng theo tổng chi tiêu và % chiết khấu để thưởng khách thân thiết._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.3.1-1 | thêm hạng "Vàng" từ 2.000.000đ giảm 5% tối đa 30.000đ |  | mọi khách có tổng chi tiêu ≥ 2.000.000đ được xếp hạng Vàng ngay | ☐ |
| KT-6.3.1-2 | khách hạng Vàng có tiền hàng sau KM 1.000.000đ |  | ưu đãi hạng = 30.000đ (bị trần) | ☐ |
| KT-6.3.1-3 | xoá hạng nền 0đ |  | báo "Không thể xoá hạng nền…" | ☐ |

### US-6.3.2 · UC-6.3 Quản lý hạng thành viên · Cần làm

_Là chủ tiệm, tôi muốn được cảnh báo khi đổi mức hạng làm khách bị xuống hạng để tránh khách phàn nàn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.3.2-1 | nâng mức hạng Vàng lên 3.000.000đ | Lưu | hệ thống hiện số khách sẽ bị xuống hạng và yêu cầu xác nhận trước khi ghi | ☐ |

### US-6.4.1 · UC-6.4 Module flash sale (Đề xuất) · Cần làm

_Là chủ tiệm, tôi muốn tạo đợt flash sale với giá đặc biệt, số suất và khung giờ để tạo sự kiện bán hàng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.4.1-1 | đợt 11:00–12:00, món A giá 15.000đ, 50 suất | Lưu | đợt hiện ở danh sách với trạng thái "Chưa bắt đầu" | ☐ |
| KT-6.4.1-2 | giá flash ≥ giá bán thường | Lưu | báo lỗi | ☐ |
| KT-6.4.1-3 | món đã thuộc đợt khác chồng giờ | Lưu | báo lỗi | ☐ |

### US-6.4.2 · UC-6.4 Module flash sale (Đề xuất) · Cần làm

_Là khách, tôi muốn mua món giá flash trong khung giờ và thấy số suất còn lại để quyết định nhanh._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.4.2-1 | đợt đang chạy |  | thẻ món hiện giá flash, đồng hồ đếm ngược và "còn N suất" | ☐ |
| KT-6.4.2-2 | đặt thành công 2 suất |  | `sold_qty` tăng 2 và dòng đơn có đơn giá flash | ☐ |
| KT-6.4.2-3 | ngoài khung giờ |  | món tính giá thường | ☐ |

### US-6.4.3 · UC-6.4 Module flash sale (Đề xuất) · Cần làm

_Là chủ tiệm, tôi muốn hệ thống không bao giờ bán vượt số suất khi nhiều người đặt cùng lúc để không phải huỷ đơn khách._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.4.3-1 | còn 1 suất và hai khách bấm đặt cùng lúc |  | đúng một đơn được giá flash; khách kia nhận "Món "x" vừa hết suất giá flash…" và không đơn nào được tạo cho khách đó | ☐ |
| KT-6.4.3-2 | đơn giữ suất bị huỷ hoặc hết hạn thanh toán |  | `sold_qty` giảm đúng số suất của đơn, gọi lặp không trả hai lần | ☐ |
| KT-6.4.3-3 | khách đã mua đủ giới hạn |  | báo "Mỗi khách chỉ mua tối đa n suất…" | ☐ |
| KT-6.4.3-4 | chạy thử tải 20 phiên đồng thời với quota 5 |  | tổng suất bán ra = 5 | ☐ |

### US-6.5.1 · UC-6.5 Tạo tin tức và duyệt bình luận · Đã có

_Là chủ tiệm, tôi muốn soạn bài, lưu nháp và hẹn giờ đăng để chủ động lịch truyền thông._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.5.1-1 | bài có `published_at` ngày mai |  | danh sách quản trị gắn "Hẹn giờ đăng" và khách chưa thấy bài | ☐ |
| KT-6.5.1-2 | nội dung dưới 10 ký tự | Lưu | báo "Nội dung bài viết phải có ít nhất 10 ký tự." | ☐ |
| KT-6.5.1-3 | xoá bài |  | bình luận của bài cũng bị xoá | ☐ |

### US-6.5.2 · UC-6.5 Tạo tin tức và duyệt bình luận · Đã có

_Là chủ tiệm, tôi muốn ẩn/xoá bình luận không phù hợp để giữ trang sạch._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.5.2-1 | bình luận đang hiện | bấm Ẩn | khách không còn thấy bình luận đó | ☐ |
| KT-6.5.2-2 | khách gửi hai bình luận cách nhau 10 giây |  | lần hai báo "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp." | ☐ |

### US-6.5.3 · UC-6.5 Tạo tin tức và duyệt bình luận · Cần làm

_Là chủ tiệm, tôi muốn bình luận mới phải chờ duyệt mới hiện để không lộ nội dung xấu._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.5.3-1 | khách gửi bình luận |  | bình luận ở trạng thái "Chờ duyệt" và khách khác chưa thấy | ☐ |
| KT-6.5.3-2 | chủ tiệm bấm Duyệt |  | bình luận hiện ở bài viết | ☐ |

### US-6.6.1 · UC-6.6 Quản lý banner và giao diện · Đã có

_Là chủ tiệm, tôi muốn thêm ảnh trình chiếu và popup có liên kết để quảng bá khuyến mãi._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.6.1-1 | banner liên kết `/khuyen-mai` | Lưu | ảnh hiện trên trang chủ theo thứ tự hiển thị | ☐ |
| KT-6.6.1-2 | liên kết `javascript:alert(1)` | Lưu | báo "Liên kết phải là đường dẫn trong website…" | ☐ |
| KT-6.6.1-3 | popup đang bật |  | một trình duyệt chỉ thấy popup tối đa một lần mỗi ngày | ☐ |

### US-6.6.2 · UC-6.6 Quản lý banner và giao diện · Đã có

_Là chủ tiệm, tôi muốn đổi logo, ảnh và chữ của trang khách mà không cần lập trình viên._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.6.2-1 | sửa tiêu đề khối trang chủ | Lưu | trang chủ hiện chữ mới ngay và báo "Đã lưu 1 mục chữ. Website đã cập nhật." | ☐ |
| KT-6.6.2-2 | tải favicon không vuông |  | báo "Ảnh phải là ảnh vuông…" | ☐ |
| KT-6.6.2-3 | bấm Khôi phục mặc định |  | trường quay về giá trị gốc và ảnh đã tải bị xoá | ☐ |

### US-6.6.3 · UC-6.6 Quản lý banner và giao diện · Cần làm

_Là chủ tiệm, tôi muốn đặt thời gian bắt đầu/kết thúc cho banner để banner tự tắt khi hết đợt._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-6.6.3-1 | banner có `ends_at` hôm qua |  | banner không hiện ở trang khách dù vẫn bật | ☐ |

## Gói 7 — Chăm sóc khách hàng


### US-7.1.1 · UC-7.1 Xử lý liên hệ · Đã có

_Là nhân viên, tôi muốn xem và lọc tin liên hệ mới để không bỏ sót khách._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.1.1-1 | 3 tin `new` | vào quản trị | menu "Liên hệ" có huy hiệu 3 | ☐ |
| KT-7.1.1-2 | lọc `?trang-thai=moi` | xem danh sách | chỉ có tin chưa xử lý, 20 tin/trang | ☐ |

### US-7.1.2 · UC-7.1 Xử lý liên hệ · Đã có

_Là nhân viên, tôi muốn đánh dấu đã xử lý hoặc mở lại tin để cả nhóm biết tin nào xong._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.1.2-1 | tin `new` | bấm "Đánh dấu đã xử lý" | tin thành `handled` và nhật ký có `contact.handled` | ☐ |
| KT-7.1.2-2 | nhân viên (không phải chủ tiệm) | gửi yêu cầu xoá tin | bị chặn | ☐ |

### US-7.2.1 · UC-7.2 Gửi email CSKH · Cần làm

_Là nhân viên, tôi muốn trả lời khách bằng email ngay trong trang liên hệ để không phải chép địa chỉ sang ứng dụng khác._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.2.1-1 | tin liên hệ có email | nhân viên soạn và gửi | khách nhận thư, `customer_emails` có dòng `sent` và tin thành `handled` | ☐ |
| KT-7.2.1-2 | SMTP lỗi | gửi | báo "Chưa gửi được email…", nội dung được lưu với `status = 'failed'` và tin vẫn `new` | ☐ |
| KT-7.2.1-3 | nội dung dưới 10 ký tự | gửi | bị từ chối và giữ nội dung đã soạn | ☐ |

### US-7.2.2 · UC-7.2 Gửi email CSKH · Cần làm

_Là chủ tiệm, tôi muốn xem lịch sử thư đã gửi cho một khách để biết ai đã nói gì._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.2.2-1 | khách đã nhận 2 thư | mở chi tiết khách hoặc chi tiết liên hệ | thấy 2 thư kèm người gửi và thời điểm | ☐ |

### US-7.3.1 · UC-7.3 Xử lý khách không hài lòng (tặng mã giảm giá) · Cần làm

_Là chủ tiệm, tôi muốn tặng riêng một khách mã giảm giá vào ví để bù cho trải nghiệm không tốt._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.3.1-1 | mã chỉ phát vào ví đang chạy | chủ tiệm tặng cho khách A kèm lý do | ví khách A có mã đó với nhãn "Quà từ tiệm" | ☐ |
| KT-7.3.1-2 | khách B không có mã trong ví | nhập mã đó ở thanh toán | bị từ chối | ☐ |
| KT-7.3.1-3 | mã tặng không có trong danh sách đổi điểm | khách mở `/tai-khoan/diem` | mã không hiện ở mục "Đổi điểm" | ☐ |
| KT-7.3.1-4 | lý do rỗng | tặng | báo "Vui lòng nhập lý do tặng mã." | ☐ |

### US-7.3.2 · UC-7.3 Xử lý khách không hài lòng (tặng mã giảm giá) · Cần làm

_Là khách hàng, tôi muốn nhận email báo có mã quà để biết mà dùng._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.3.2-1 | chủ tiệm chọn "Gửi email báo khách" | tặng thành công | khách nhận thư có mã, giá trị và hạn dùng; lỗi gửi thư không làm mất mã đã tặng | ☐ |

### US-7.4.1 · UC-7.4 Xử lý đánh giá · Đã có

_Là nhân viên, tôi muốn lọc và ẩn đánh giá vi phạm để trang món sạch sẽ._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.4.1-1 | đánh giá đang hiện | bấm "Ẩn" | đánh giá không còn ở trang món và điểm trung bình món được tính lại | ☐ |
| KT-7.4.1-2 | lọc `?sao=1` | xem danh sách | chỉ có đánh giá 1 sao | ☐ |

### US-7.4.2 · UC-7.4 Xử lý đánh giá · Cần làm

_Là nhân viên, tôi muốn ghi lại kết quả liên hệ khách về một đánh giá xấu để có bằng chứng khách đồng ý._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.4.2-1 | đánh giá 1 sao | nhân viên chọn "Khách đồng ý xoá" kèm ghi chú | đánh giá lưu kết quả, người ghi và thời điểm | ☐ |
| KT-7.4.2-2 | kết quả "Không liên lạc được" | lưu | đánh giá vẫn ở hàng chờ xử lý và đếm số lần liên hệ | ☐ |

### US-7.4.3 · UC-7.4 Xử lý đánh giá · Cần làm

_Là chủ tiệm, tôi muốn xoá đánh giá khi khách đã đồng ý để tôn trọng ý kiến khách._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.4.3-1 | đánh giá có kết quả "Khách đồng ý xoá" | bấm "Xoá" | đánh giá thành `deleted`, biến mất khỏi mọi món trong đơn, điểm được tính lại, nhật ký có `review.delete` | ☐ |
| KT-7.4.3-2 | đánh giá chưa có kết quả đồng ý | bấm "Xoá" | báo "Cần ghi nhận khách đồng ý xoá trước khi xoá đánh giá." | ☐ |

### US-7.5.1 · UC-7.5 Xử lý sự cố · Cần làm

_Là nhân viên, tôi muốn ghi nhận sự cố gắn với một đơn để theo dõi tới khi xử lý xong._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.5.1-1 | chi tiết đơn | nhân viên tạo sự cố loại "Giao thất bại" kèm mô tả | có sự cố `open` và lịch sử đơn có dòng "Ghi nhận sự cố" | ☐ |
| KT-7.5.1-2 | sự cố đã chọn cách xử lý | đóng với kết quả | sự cố thành `resolved` và lưu người, thời điểm | ☐ |
| KT-7.5.1-3 | sự cố chưa có kết quả | đóng | báo "Vui lòng ghi kết quả xử lý." | ☐ |

### US-7.5.2 · UC-7.5 Xử lý sự cố · Cần làm

_Là nhân viên, tôi muốn thấy ngay tiền khách chuyển cho đơn đã huỷ để hoàn lại kịp thời._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.5.2-1 | giao dịch tiền vào có nội dung khớp một đơn đã huỷ | SePay báo về | hệ thống tạo sự cố "Tiền về cho đơn đã huỷ" gắn đơn và giao dịch | ☐ |
| KT-7.5.2-2 | sự cố đó | nhân viên ghi "Đã hoàn" | giao dịch không còn ở danh sách chưa khớp | ☐ |

### US-7.5.3 · UC-7.5 Xử lý sự cố · Cần làm

_Là chủ tiệm, tôi muốn chặn COD với khách bom hàng nhiều lần để giảm thiệt hại._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-7.5.3-1 | khách có 2 đơn bị huỷ với lý do "Khách không nhận hàng" | khách tới bước thanh toán | không thấy lựa chọn COD | ☐ |
| KT-7.5.3-2 | chủ tiệm gỡ cờ | khách đặt lại | COD hiện lại | ☐ |

## Gói 8 — Hệ thống và phân quyền


### US-8.1.1 · UC-8.1 Quản lý nhân viên · Đã có

_Là chủ tiệm, tôi muốn tạo tài khoản cho nhân viên quầy để họ xử lý đơn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.1.1-1 | email mới và mật khẩu ban đầu hợp lệ | tạo | có `users` (role `staff`, đã xác minh email) và `staff_profiles`, cùng nhật ký `staff.create` | ☐ |
| KT-8.1.1-2 | email đã thuộc một khách hàng | tạo | báo "Email này đã có tài khoản. Hãy dùng email khác." | ☐ |
| KT-8.1.1-3 | nhân viên vừa tạo | đăng nhập và mở `/admin/thong-ke` | nhận 403 | ☐ |

### US-8.1.2 · UC-8.1 Quản lý nhân viên · Đã có

_Là chủ tiệm, tôi muốn khoá nhân viên nghỉ việc ngay lập tức để họ không thao tác tiếp._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.1.2-1 | nhân viên đang mở trang quản trị | chủ tiệm khoá | request kế tiếp của nhân viên bị đăng xuất với thông báo "Tài khoản đã bị khoá hoặc không còn tồn tại." | ☐ |
| KT-8.1.2-2 | chủ tiệm tự khoá mình qua POST | xử lý | báo "Bạn không thể tự khoá tài khoản của chính mình." | ☐ |
| KT-8.1.2-3 | chủ tiệm A là chủ tiệm đang hoạt động duy nhất | A sửa chính mình thành "Nhân viên" | báo "Bạn không thể tự hạ quyền của chính mình." và vai trò không đổi | ☐ |
| KT-8.1.2-4 | trang danh sách nhân viên | xem dòng của chính mình | không có nút Khoá và Xoá | ☐ |

### US-8.1.3 · UC-8.1 Quản lý nhân viên · Đã có

_Là chủ tiệm, tôi muốn đặt lại mật khẩu khi nhân viên quên._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.1.3-1 | mật khẩu mới hợp lệ và hai ô khớp nhau | lưu | nhân viên đăng nhập được bằng mật khẩu mới, và có nhật ký `staff.reset_password` | ☐ |
| KT-8.1.3-2 | hai ô khác nhau | lưu | báo "Hai mật khẩu nhập không khớp." | ☐ |

### US-8.1.4 · UC-8.1 Quản lý nhân viên · Đã có

_Là chủ tiệm, tôi muốn chỉ xoá được tài khoản tạo nhầm, còn tài khoản đã làm việc thì giữ lại để tra lịch sử._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.1.4-1 | tài khoản chưa có dấu vết công việc | xoá | dòng `users` bị xoá và có nhật ký `staff.delete` | ☐ |
| KT-8.1.4-2 | tài khoản đã xác nhận một thanh toán | xoá | báo "… đã có lịch sử thao tác hoặc đơn hàng nên không thể xoá. Hãy khoá tài khoản thay vì xoá." | ☐ |

### US-8.1.5 · UC-8.1 Quản lý nhân viên · Cần làm

_Là chủ tiệm, tôi muốn nâng một khách đã có tài khoản thành nhân viên để không phải tạo email mới._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.1.5-1 | khách `customer` có sẵn | chủ tiệm chọn "Nâng thành nhân viên" ở trang chi tiết khách | `role` đổi thành `staff`, có `staff_profiles` và nhật ký `staff.create` | ☐ |
| KT-8.1.5-2 | tài khoản đã là nhân viên | thao tác | không tạo bản trùng | ☐ |

### US-8.2.1 · UC-8.2 Thêm role ❓ · Đã có

_Là chủ tiệm, tôi muốn chọn vai trò khi tạo nhân viên để phân quyền đúng việc._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.2.1-1 | form thêm nhân viên | mở | ô vai trò có đúng 2 lựa chọn: "Nhân viên", "Chủ tiệm" | ☐ |
| KT-8.2.1-2 | gửi `role=customer` hoặc giá trị lạ | lưu | báo "Vai trò không hợp lệ." | ☐ |

### US-8.2.2 · UC-8.2 Thêm role ❓ · Cần làm

_Là chủ tiệm, tôi muốn có vai trò "Nhân viên giao hàng" chỉ thấy đơn được giao cho mình._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.2.2-1 | nhân viên `shipper` | đăng nhập | được chuyển tới `/giao-hang` | ☐ |
| KT-8.2.2-2 | `shipper` mở `/admin/don-hang` | xử lý | nhận 403 | ☐ |
| KT-8.2.2-3 | chủ tiệm sửa một nhân viên thành `shipper` | lưu | nhật ký ghi "Nhân viên quầy -> Nhân viên giao hàng" | ☐ |

### US-8.3.1 · UC-8.3 Quản lý khách hàng (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn tìm khách theo tên, email hoặc số điện thoại để tra cứu nhanh._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.3.1-1 | từ khoá "0912" | tìm | danh sách chỉ gồm khách có tên, email hoặc số điện thoại chứa "0912" | ☐ |
| KT-8.3.1-2 | lọc "Đã khoá" | xem | chỉ hiện khách `status='locked'` | ☐ |
| KT-8.3.1-3 | hơn 20 khách | xem | có phân trang 20 dòng/trang | ☐ |

### US-8.3.2 · UC-8.3 Quản lý khách hàng (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn khoá khách gian lận để họ không đặt hàng được nữa._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.3.2-1 | khách đang `active` | khoá | `status='locked'`, có nhật ký `customer.lock`, và khách không đăng nhập được | ☐ |
| KT-8.3.2-2 | khách bị khoá đang có phiên | khách mở `/tai-khoan` | bị đăng xuất | ☐ |
| KT-8.3.2-3 | khách bị khoá | mở khoá | khách đăng nhập lại được và đơn, điểm, địa chỉ vẫn nguyên | ☐ |

### US-8.4.1 · UC-8.4 Cấu hình tiệm (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn sửa phí giao theo khu vực để tính đúng tiền ship._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.4.1-1 | khu vực "Đống Đa" | đổi phí từ 15.000đ sang 20.000đ | nhật ký `zone.update` ghi "phí 15.000đ -> 20.000đ" | ☐ |
| KT-8.4.1-2 | khu vực đang có địa chỉ khách dùng | xoá | khu vực chuyển sang ngừng giao, không bị xoá | ☐ |
| KT-8.4.1-3 | thêm khu vực trùng tên | lưu | báo "Đã có khu vực tên "…"." | ☐ |

### US-8.4.2 · UC-8.4 Cấu hình tiệm (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn nhập tài khoản ngân hàng để khách thanh toán bằng VietQR._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.4.2-1 | chỉ nhập 3/4 ô ngân hàng | lưu | báo "Thông tin tài khoản ngân hàng phải nhập đủ cả 4 ô, …" | ☐ |
| KT-8.4.2-2 | tên chủ tài khoản "nguyen van a" | lưu | hệ thống lưu "NGUYEN VAN A" | ☐ |
| KT-8.4.2-3 | tên có dấu "NGUYỄN" | lưu | báo lỗi "phải viết HOA KHÔNG DẤU" | ☐ |

### US-8.4.3 · UC-8.4 Cấu hình tiệm (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn đặt giờ nhận đơn và tỉ lệ tích điểm mà không cần lập trình viên._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.4.3-1 | giờ mở và giờ đóng trùng nhau | lưu | báo "Giờ mở cửa và giờ đóng cửa không được trùng nhau." | ☐ |
| KT-8.4.3-2 | số tiền mỗi điểm là 500 | lưu | báo "… hoặc từ 1.000đ trở lên." | ☐ |
| KT-8.4.3-3 | bấm lưu mà không đổi gì | xử lý | không có dòng nhật ký mới | ☐ |

### US-8.4.4 · UC-8.4 Cấu hình tiệm (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn chỉnh phí sàn của từng kênh để thống kê ra đúng thực thu._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.4.4-1 | phí "12,5" | lưu | `commission_rate` = 12.50 | ☐ |
| KT-8.4.4-2 | phí "101" | lưu | báo "Phí sàn phải là số từ 0 đến 100 (%), …" | ☐ |

### US-8.5.1 · UC-8.5 Thống kê doanh thu (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn xem doanh thu theo ngày và theo kênh để biết kênh nào bán tốt._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.5.1-1 | không chọn ngày | mở trang | báo cáo là 30 ngày gần nhất, tính đến hôm nay | ☐ |
| KT-8.5.1-2 | sàn có cả tổng kết ngày và đơn chi tiết trong cùng ngày | xem | chỉ tính tổng kết ngày (không cộng trùng) | ☐ |
| KT-8.5.1-3 | chọn "từ" sau "đến" | xem | hệ thống tự đổi chỗ hai ngày | ☐ |
| KT-8.5.1-4 | nhân viên mở `/admin/thong-ke` | xử lý | nhận 403 | ☐ |

### US-8.5.2 · UC-8.5 Thống kê doanh thu (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn biết món bán chạy và tỉ lệ huỷ để điều chỉnh thực đơn._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.5.2-1 | có đơn hoàn tất | xem | có 2 bảng top 10 (theo số lượng, theo doanh thu) | ☐ |
| KT-8.5.2-2 | 2 đơn huỷ trên 20 đơn ghi nhận | xem | tỉ lệ huỷ hiện 10,0% | ☐ |

### US-8.5.3 · UC-8.5 Thống kê doanh thu (bổ sung) · Cần làm

_Là chủ tiệm, tôi muốn thấy số khách mới đăng ký trong kỳ để đo hiệu quả khuyến mãi._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.5.3-1 | 5 tài khoản `customer` tạo trong khoảng ngày đã chọn | xem thống kê | ô "Khách mới" hiện 5 | ☐ |

### US-8.6.1 · UC-8.6 Xem nhật ký thao tác (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn xem ai đã đổi gì trong trang quản trị để truy trách nhiệm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.6.1-1 | nhân viên A vừa huỷ một đơn | mở `/admin/nhat-ky` | dòng đầu là "Huỷ đơn hàng" của A, kèm IP | ☐ |
| KT-8.6.1-2 | lọc người = A và ngày = hôm nay | xem | chỉ hiện thao tác của A trong hôm nay | ☐ |
| KT-8.6.1-3 | hơn 30 dòng | xem | có phân trang 30 dòng/trang | ☐ |

### US-8.6.2 · UC-8.6 Xem nhật ký thao tác (bổ sung) · Đã có

_Là chủ tiệm, tôi muốn thao tác chính vẫn thành công khi việc ghi nhật ký bị lỗi._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.6.2-1 | bảng `activity_logs` lỗi ghi | khoá một khách | khách vẫn bị khoá và lỗi chỉ nằm trong log máy chủ | ☐ |

### US-8.7.1 · UC-8.7 Sao lưu, khôi phục CSDL (bổ sung) · Đã có

_Là người vận hành, tôi muốn sao lưu CSDL hằng ngày để không mất dữ liệu khi có sự cố._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.7.1-1 | chạy `php bin/db-backup.php` | xong | có file `<csdl>-YYYYMMDD-HHMMSS.sql.gz` và có nhật ký `backup.create` | ☐ |
| KT-8.7.1-2 | đã có 10 bản | tạo bản thứ 11 | bản cũ nhất bị xoá | ☐ |
| KT-8.7.1-3 | mở `/bin/db-backup.php` qua trình duyệt | gọi | nhận 404 (hoặc không truy cập được vì nằm ngoài `public/`) | ☐ |

### US-8.7.2 · UC-8.7 Sao lưu, khôi phục CSDL (bổ sung) · Đã có

_Là người vận hành, tôi muốn khôi phục có bước chạy thử và có đường quay lại để không làm hỏng thêm._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.7.2-1 | chạy `php bin/db-restore.php <tên>` không có `--apply` | xong | chỉ in danh sách bảng, CSDL không đổi | ☐ |
| KT-8.7.2-2 | chạy với `--apply` | xong | trước đó có thêm một bản sao lưu an toàn, và nhật ký có `backup.restore` | ☐ |
| KT-8.7.2-3 | file không có chữ ký `-- tav-db-backup v1` | chạy | báo "File không phải bản sao lưu do bin/db-backup.php tạo ra." | ☐ |

### US-8.7.3 · UC-8.7 Sao lưu, khôi phục CSDL (bổ sung) · Cần làm

_Là chủ tiệm không rành dòng lệnh, tôi muốn bấm nút sao lưu và tải file về trong trang quản trị._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.7.3-1 | chủ tiệm ở `/admin/sao-luu` | bấm "Tạo bản sao lưu" | danh sách có thêm một bản mới | ☐ |
| KT-8.7.3-2 | nhân viên mở `/admin/sao-luu` | xử lý | nhận 403 | ☐ |

### US-8.7.4 · UC-8.7 Sao lưu, khôi phục CSDL (bổ sung) · Cần làm

_Là chủ tiệm, tôi muốn bản sao lưu có cả ảnh món và banner để khôi phục được đầy đủ._

| Mã ca | Cho | Khi | Thì (mong đợi) | Kết quả |
|---|---|---|---|:-:|
| KT-8.7.4-1 | có ảnh trong thư mục ảnh tải lên | sao lưu | có thêm file nén ảnh cùng mốc thời gian | ☐ |
