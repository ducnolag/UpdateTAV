-- Tiệm Ăn Vặt Ngon Nhất Thế Giới - lược đồ CSDL đầy đủ (MariaDB/MySQL, InnoDB, utf8mb4)
--
-- Một file này dựng được toàn bộ CSDL: 74 bảng, dữ liệu danh mục hệ thống và dữ liệu ban đầu của tiệm.
-- Cách dùng: php bin/setup.php (tên CSDL lấy theo DB_NAME trong .env), hoặc import file này bằng phpMyAdmin / mysql.
--
-- File là MỐC LƯỢC ĐỒ ngày 10/12/2026 và được giữ nguyên: mọi thay đổi lược đồ về sau là một file mới trong
-- database/migrations/ (quy ước đặt tên: xem bin/migrate.php). 69 file cập nhật có trước mốc này đã gộp vào đây (phần 4).
-- Tiền tệ lưu bằng số nguyên VND.
--
-- Phần 1. Lược đồ, chín nhóm bảng A - I
-- Phần 2. Dữ liệu danh mục hệ thống cần để chạy: tags (3), sales_channels (5), delivery_zones (3), membership_tiers (1)
-- Phần 3. Dữ liệu ban đầu của tiệm: categories (5), products (99), product_options (20), product_option_choices (105), coupons (5), promotions (4), posts (3), banners (4)
-- Phần 4. Các file cập nhật đã gộp vào lược đồ này

CREATE DATABASE IF NOT EXISTS tiem_an_vat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tiem_an_vat;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;   -- có bảng tham chiếu lẫn nhau nên tạm tắt kiểm tra khoá ngoại trong lúc tạo bảng và nạp dữ liệu

-- =====================================================================================================================
-- PHẦN 1. LƯỢC ĐỒ
-- =====================================================================================================================

-- =====================================================================================================================
-- A. TÀI KHOẢN VÀ NHÂN SỰ
-- =====================================================================================================================

-- Tài khoản. Mọi người dùng của hệ thống: khách hàng, nhân viên bán hàng, nhân viên kho, người giao hàng, chủ tiệm.
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã tài khoản (tự tăng)
  `full_name` varchar(100) NOT NULL,                                                    -- Họ tên
  `email` varchar(150) NOT NULL,                                                        -- Email đăng nhập, không trùng
  `phone` varchar(15) DEFAULT NULL,                                                     -- Số điện thoại
  `password_hash` varchar(255) DEFAULT NULL,                                            -- Mật khẩu đã băm (NULL: tài khoản chỉ đăng nhập bằng Google)
  `avatar_url` varchar(500) DEFAULT NULL,                                               -- Đường dẫn ảnh đại diện
  `role` enum('customer','staff','owner','warehouse','shipper') NOT NULL DEFAULT 'customer', -- Vai trò: khách hàng, nhân viên, chủ tiệm, nhân viên kho, người giao hàng
  `status` enum('active','locked') NOT NULL DEFAULT 'active',                           -- Trạng thái tài khoản: hoạt động hoặc bị chủ tiệm khoá
  `login_locked_at` datetime DEFAULT NULL,                                              -- Thời điểm bị khoá đăng nhập bằng mật khẩu do nhập sai nhiều lần (NULL: không khoá)
  `login_unlock_hash` char(64) DEFAULT NULL,                                            -- Bản băm của mã trong liên kết mở khoá gửi qua email
  `login_unlock_expires_at` datetime DEFAULT NULL,                                      -- Hạn dùng của liên kết mở khoá
  `tier_id` int(10) unsigned DEFAULT NULL,                                              -- Hạng thành viên hiện tại
  `points` int(10) unsigned NOT NULL DEFAULT 0,                                         -- Số điểm tích luỹ đang có
  `total_spent` int(10) unsigned NOT NULL DEFAULT 0,                                    -- Tổng chi tiêu của các đơn đã hoàn tất (đồng)
  `no_show_count` smallint(5) unsigned NOT NULL DEFAULT 0,                              -- Số lần bom hàng đã ghi nhận
  `email_verified_at` datetime DEFAULT NULL,                                            -- Thời điểm xác thực email
  `order_status_email` tinyint(1) NOT NULL DEFAULT 1,                                   -- Có nhận email khi đơn đổi trạng thái hay không
  `comment_locked_at` datetime DEFAULT NULL,                                            -- Thời điểm bị khoá quyền bình luận
  `comment_locked_reason` varchar(255) DEFAULT NULL,                                    -- Lý do khoá quyền bình luận
  `comment_locked_by` int(10) unsigned DEFAULT NULL,                                    -- Người khoá quyền bình luận
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                           -- Thời điểm tạo tài khoản
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `tier_id` (`tier_id`),
  KEY `idx_users_login_unlock` (`login_unlock_hash`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`tier_id`) REFERENCES `membership_tiers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hồ sơ nhân viên. Thông tin công việc của tài khoản nội bộ, mỗi tài khoản tối đa một hồ sơ.
CREATE TABLE `staff_profiles` (
  `user_id` int(10) unsigned NOT NULL,                -- Tài khoản của nhân viên (vừa là khoá chính vừa là khoá ngoại)
  `position` varchar(100) DEFAULT NULL,               -- Chức danh
  `hourly_wage` int(10) unsigned NOT NULL DEFAULT 0,  -- Lương theo giờ (đồng)
  `hired_at` date DEFAULT NULL,                       -- Ngày vào làm
  PRIMARY KEY (`user_id`),
  CONSTRAINT `staff_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Liên kết Google. Liên kết giữa tài khoản và định danh ở nhà cung cấp đăng nhập (Google).
CREATE TABLE `user_identities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã liên kết Google (tự tăng)
  `user_id` int(10) unsigned NOT NULL,                         -- Tài khoản được liên kết
  `provider` enum('google') NOT NULL,                          -- Nhà cung cấp đăng nhập
  `provider_uid` varchar(64) NOT NULL,                         -- Mã định danh người dùng phía nhà cung cấp
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm liên kết
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_identity` (`provider`,`provider_uid`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_identities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đăng ký chờ kích hoạt. Yêu cầu đăng ký đang chờ khách bấm liên kết kích hoạt trong email.
CREATE TABLE `pending_registrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã đăng ký chờ kích hoạt (tự tăng)
  `email` varchar(150) NOT NULL,                               -- Email đăng ký
  `full_name` varchar(100) NOT NULL,                           -- Họ tên đăng ký
  `phone` varchar(15) NOT NULL,                                -- Số điện thoại đăng ký
  `password_hash` varchar(255) NOT NULL,                       -- Mật khẩu đã băm
  `token_hash` char(64) NOT NULL,                              -- Bản băm của mã trong liên kết kích hoạt
  `expires_at` datetime NOT NULL,                              -- Hạn kích hoạt
  `used_at` datetime DEFAULT NULL,                             -- Thời điểm kích hoạt thành công
  `cancelled_at` datetime DEFAULT NULL,                        -- Thời điểm yêu cầu bị huỷ
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm gửi yêu cầu
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pending_token` (`token_hash`),
  KEY `idx_pending_email` (`email`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mã đặt lại mật khẩu. Mỗi lần yêu cầu gửi mã đặt lại mật khẩu, ghi theo email.
CREATE TABLE `password_reset_codes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã mã đặt lại mật khẩu (tự tăng)
  `user_id` int(10) unsigned DEFAULT NULL,                     -- Tài khoản ứng với email (NULL: email chưa có tài khoản)
  `email` varchar(150) DEFAULT NULL,                           -- Email đã nhập khi yêu cầu
  `code_hash` char(64) NOT NULL,                               -- Bản băm của mã xác nhận
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,           -- Số lần nhập sai mã
  `expires_at` datetime NOT NULL,                              -- Hạn dùng của mã
  `used_at` datetime DEFAULT NULL,                             -- Thời điểm mã được dùng
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm yêu cầu
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`created_at`),
  KEY `idx_reset_email` (`email`,`created_at`),
  CONSTRAINT `password_reset_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lần đăng nhập sai. Mỗi lần đăng nhập thất bại, dùng để giới hạn thử mật khẩu.
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,            -- Mã lần đăng nhập sai (tự tăng)
  `email` varchar(150) NOT NULL,                               -- Email đã nhập
  `ip` varchar(45) NOT NULL,                                   -- Địa chỉ IP của người thử
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm thử
  PRIMARY KEY (`id`),
  KEY `email` (`email`,`created_at`),
  KEY `ip` (`ip`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Địa chỉ giao hàng. Sổ địa chỉ nhận hàng của khách.
CREATE TABLE `addresses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã địa chỉ giao hàng (tự tăng)
  `user_id` int(10) unsigned NOT NULL,            -- Khách sở hữu địa chỉ
  `receiver_name` varchar(100) NOT NULL,          -- Tên người nhận
  `phone` varchar(15) NOT NULL,                   -- Số điện thoại người nhận
  `address_line` varchar(255) NOT NULL,           -- Địa chỉ chi tiết
  `zone_id` int(10) unsigned NOT NULL,            -- Khu vực giao hàng của địa chỉ
  `is_default` tinyint(1) NOT NULL DEFAULT 0,     -- Là địa chỉ mặc định
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `zone_id` (`zone_id`),
  CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `addresses_ibfk_2` FOREIGN KEY (`zone_id`) REFERENCES `delivery_zones` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================================================================
-- B. SẢN PHẨM VÀ THỰC ĐƠN
-- =====================================================================================================================

-- Danh mục. Danh mục món của thực đơn, có thể phân cấp cha con.
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã danh mục (tự tăng)
  `parent_id` int(10) unsigned DEFAULT NULL,      -- Danh mục cha (NULL: nhóm chính)
  `name` varchar(100) NOT NULL,                   -- Tên danh mục
  `slug` varchar(120) NOT NULL,                   -- Tên rút gọn dùng trên URL, không trùng
  `image_url` varchar(500) DEFAULT NULL,          -- Đường dẫn ảnh danh mục
  `sort_order` int(11) NOT NULL DEFAULT 0,        -- Thứ tự hiển thị
  `is_active` tinyint(1) NOT NULL DEFAULT 1,      -- Đang hiển thị (1) hay ẩn (0)
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Món. Món ăn, đồ uống hoặc combo đang kinh doanh.
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                -- Mã món (tự tăng)
  `sku` varchar(20) DEFAULT NULL,                                               -- Mã món (SKU), không trùng
  `category_id` int(10) unsigned NOT NULL,                                      -- Danh mục của món
  `name` varchar(150) NOT NULL,                                                 -- Tên món
  `slug` varchar(170) NOT NULL,                                                 -- Tên rút gọn dùng trên URL, không trùng
  `description` text DEFAULT NULL,                                              -- Mô tả món
  `price` int(10) unsigned NOT NULL,                                            -- Giá bán trên website (đồng)
  `price_old` int(10) unsigned DEFAULT NULL,                                    -- Giá cũ để hiển thị gạch ngang
  `image_url` varchar(500) DEFAULT NULL,                                        -- Đường dẫn ảnh (Cloudinary)
  `image_public_id` varchar(200) DEFAULT NULL,                                  -- Mã ảnh trên Cloudinary để xoá hoặc thay
  `is_combo` tinyint(1) NOT NULL DEFAULT 0,                                     -- Là combo
  `status` enum('available','sold_out','hidden') NOT NULL DEFAULT 'available',  -- Trạng thái: đang bán, tạm hết, ẩn
  `portion_left` int(10) unsigned DEFAULT NULL,                                 -- Số phần còn bán (NULL: không giới hạn)
  `sold_count` int(10) unsigned NOT NULL DEFAULT 0,                             -- Số lượng đã bán
  `rating_avg` decimal(2,1) NOT NULL DEFAULT 0.0,                               -- Điểm đánh giá trung bình
  `rating_count` int(10) unsigned NOT NULL DEFAULT 0,                           -- Số lượt đánh giá
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                   -- Thời điểm thêm món
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  KEY `category_id` (`category_id`),
  KEY `status` (`status`,`sold_count`),
  FULLTEXT KEY `ft_product` (`name`,`description`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nhóm lựa chọn. Nhóm lựa chọn của một món (độ cay, kích cỡ…).
CREATE TABLE `product_options` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,        -- Mã nhóm lựa chọn (tự tăng)
  `product_id` int(10) unsigned NOT NULL,               -- Món có nhóm lựa chọn
  `name` varchar(100) NOT NULL,                         -- Tên nhóm lựa chọn
  `min_select` tinyint(3) unsigned NOT NULL DEFAULT 1,  -- Số lựa chọn tối thiểu (0: không bắt buộc)
  `max_select` tinyint(3) unsigned NOT NULL DEFAULT 1,  -- Số lựa chọn tối đa
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `product_options_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lựa chọn. Một lựa chọn trong nhóm lựa chọn.
CREATE TABLE `product_option_choices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã lựa chọn (tự tăng)
  `option_id` int(10) unsigned NOT NULL,          -- Nhóm lựa chọn chứa lựa chọn này
  `name` varchar(100) NOT NULL,                   -- Tên lựa chọn
  `price_delta` int(11) NOT NULL DEFAULT 0,       -- Phụ thu cộng vào giá món (đồng)
  `is_available` tinyint(1) NOT NULL DEFAULT 1,   -- Còn phục vụ hay không
  PRIMARY KEY (`id`),
  KEY `option_id` (`option_id`),
  CONSTRAINT `product_option_choices_ibfk_1` FOREIGN KEY (`option_id`) REFERENCES `product_options` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nhãn món. Nhãn do chủ tiệm quản lý để khách lọc thực đơn.
CREATE TABLE `tags` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã nhãn món (tự tăng)
  `name` varchar(50) NOT NULL,                                 -- Tên nhãn, không trùng
  `slug` varchar(60) NOT NULL,                                 -- Tên rút gọn dùng trên URL bộ lọc
  `sort_order` int(11) NOT NULL DEFAULT 100,                   -- Thứ tự hiển thị
  `source` enum('manual','combo') NOT NULL DEFAULT 'manual',   -- Nguồn gắn nhãn: chủ tiệm gắn tay hoặc tự theo ô "Là combo" của món
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm tạo nhãn
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Gắn nhãn cho món. Bảng nối giữa món và nhãn.
CREATE TABLE `product_tags` (
  `product_id` int(10) unsigned NOT NULL,  -- Món được gắn nhãn
  `tag_id` int(10) unsigned NOT NULL,      -- Nhãn được gắn
  PRIMARY KEY (`product_id`,`tag_id`),
  KEY `tag_id` (`tag_id`),
  CONSTRAINT `product_tags_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Kênh bán. Kênh bán hàng: website, tại quầy và các sàn giao đồ ăn.
CREATE TABLE `sales_channels` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,         -- Mã kênh bán (tự tăng)
  `code` varchar(30) NOT NULL,                           -- Mã kênh, không trùng
  `name` varchar(100) NOT NULL,                          -- Tên kênh
  `type` enum('own','platform') NOT NULL DEFAULT 'own',  -- Loại kênh: kênh của tiệm hoặc sàn
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 0.00,  -- Tỉ lệ phí sàn (%)
  `is_active` tinyint(1) NOT NULL DEFAULT 1,             -- Đang áp dụng (1) hay tạm tắt (0)
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Giá theo kênh. Giá bán riêng của món trên từng kênh.
CREATE TABLE `product_channel_prices` (
  `product_id` int(10) unsigned NOT NULL,  -- Món
  `channel_id` int(10) unsigned NOT NULL,  -- Kênh bán
  `price` int(10) unsigned NOT NULL,       -- Giá bán của món trên kênh (đồng)
  PRIMARY KEY (`product_id`,`channel_id`),
  KEY `channel_id` (`channel_id`),
  CONSTRAINT `product_channel_prices_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_channel_prices_ibfk_2` FOREIGN KEY (`channel_id`) REFERENCES `sales_channels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ghép món sàn. Ghép mã món trên sàn với món của tiệm.
CREATE TABLE `channel_product_maps` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã ghép món sàn (tự tăng)
  `channel_id` int(10) unsigned NOT NULL,                      -- Sàn
  `external_code` varchar(60) NOT NULL,                        -- Mã món trên sàn
  `external_name` varchar(150) DEFAULT NULL,                   -- Tên món trên sàn
  `product_id` int(10) unsigned DEFAULT NULL,                  -- Món của tiệm được ghép (NULL: chưa ghép)
  `updated_by` int(10) unsigned DEFAULT NULL,                  -- Người ghép gần nhất
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_channel_item` (`channel_id`,`external_code`),
  KEY `idx_map_product` (`product_id`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `channel_product_maps_ibfk_1` FOREIGN KEY (`channel_id`) REFERENCES `sales_channels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `channel_product_maps_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `channel_product_maps_ibfk_3` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Lần nhập bảng giá. Mỗi lần nhập bảng giá từ tệp CSV, xem trước rồi áp dụng.
CREATE TABLE `price_imports` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                  -- Mã lần nhập bảng giá (tự tăng)
  `file_name` varchar(190) NOT NULL,                              -- Tên tệp đã tải lên
  `status` enum('preview','applied') NOT NULL DEFAULT 'preview',  -- Trạng thái: xem trước hoặc đã áp dụng
  `row_count` int(10) unsigned NOT NULL DEFAULT 0,                -- Số dòng dữ liệu đọc được
  `changed_count` int(10) unsigned NOT NULL DEFAULT 0,            -- Số món có giá mới khác giá cũ
  `error_count` int(10) unsigned NOT NULL DEFAULT 0,              -- Số dòng lỗi
  `rows_json` mediumtext NOT NULL,                                -- Nội dung các dòng đã đọc (JSON)
  `created_by` int(10) unsigned DEFAULT NULL,                     -- Người tải tệp
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),     -- Thời điểm tạo
  `applied_at` datetime DEFAULT NULL,                             -- Thời điểm áp dụng
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `price_imports_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================================================================
-- C. GIỎ HÀNG VÀ BÁN HÀNG
-- =====================================================================================================================

-- Dòng giỏ hàng. Món trong giỏ của khách có tài khoản.
CREATE TABLE `cart_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã dòng giỏ hàng (tự tăng)
  `user_id` int(10) unsigned NOT NULL,                                                  -- Khách sở hữu giỏ
  `product_id` int(10) unsigned NOT NULL,                                               -- Món trong giỏ
  `choice_ids` varchar(255) NOT NULL DEFAULT '',                                        -- Danh sách mã lựa chọn đã chọn, sắp tăng dần; gọi nhiều phần thì mã lặp theo số phần (ví dụ "3,17,17")
  `quantity` smallint(5) unsigned NOT NULL,                                             -- Số lượng
  `note` varchar(255) DEFAULT NULL,                                                     -- Ghi chú của khách cho món
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(), -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_line` (`user_id`,`product_id`,`choice_ids`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Giỏ khách vãng lai. Giỏ hàng của khách chưa đăng nhập.
CREATE TABLE `guest_carts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã giỏ khách vãng lai (tự tăng)
  `token_hash` char(64) NOT NULL,                              -- Bản băm của mã giỏ lưu trên trình duyệt
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm tạo giỏ
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm thay đổi gần nhất
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_guest_cart_token` (`token_hash`),
  KEY `idx_guest_cart_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dòng giỏ khách vãng lai. Món trong giỏ của khách vãng lai.
CREATE TABLE `guest_cart_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã dòng giỏ khách vãng lai (tự tăng)
  `cart_id` int(10) unsigned NOT NULL,                                                  -- Giỏ chứa dòng này
  `product_id` int(10) unsigned NOT NULL,                                               -- Món trong giỏ
  `choice_ids` varchar(255) NOT NULL DEFAULT '',                                        -- Danh sách mã lựa chọn đã chọn, sắp tăng dần; gọi nhiều phần thì mã lặp theo số phần (ví dụ "3,17,17")
  `quantity` smallint(5) unsigned NOT NULL,                                             -- Số lượng
  `note` varchar(255) DEFAULT NULL,                                                     -- Ghi chú của khách cho món
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(), -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_guest_cart_line` (`cart_id`,`product_id`,`choice_ids`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `guest_cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `guest_carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `guest_cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Đơn hàng. Đơn bán hàng trên mọi kênh: website, tại quầy, sàn.
CREATE TABLE `orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã đơn hàng (tự tăng)
  `code` varchar(20) NOT NULL,                                                          -- Mã đơn, không trùng
  `channel_id` int(10) unsigned NOT NULL,                                               -- Kênh bán của đơn
  `external_code` varchar(50) DEFAULT NULL,                                             -- Mã đơn trên sàn
  `via_api` tinyint(1) NOT NULL DEFAULT 0,                                              -- Đơn do sàn gửi tự động qua API
  `unmapped_count` smallint(5) unsigned NOT NULL DEFAULT 0,                             -- Số dòng món của sàn chưa ghép với món của tiệm
  `user_id` int(10) unsigned DEFAULT NULL,                                              -- Khách đặt (NULL: đơn tại quầy hoặc đơn sàn)
  `staff_id` int(10) unsigned DEFAULT NULL,                                             -- Nhân viên tạo hoặc xử lý đơn
  `shipper_id` int(10) unsigned DEFAULT NULL,                                           -- Người giao hàng của tiệm đang được phân công
  `external_driver` tinyint(1) NOT NULL DEFAULT 0,                                      -- Đơn đang giao bằng tài xế ngoài
  `external_carrier` varchar(20) DEFAULT NULL,                                          -- Hãng của tài xế ngoài (Grab, ShopeeFood, Be, khác)
  `external_driver_name` varchar(100) DEFAULT NULL,                                     -- Tên tài xế ngoài
  `external_driver_phone` varchar(15) DEFAULT NULL,                                     -- Số điện thoại tài xế ngoài
  `external_driver_fee` int(10) unsigned NOT NULL DEFAULT 0,                            -- Tổng phí thuê tài xế ngoài tiệm đã trả cho đơn (đồng)
  `redelivery_count` tinyint(3) unsigned NOT NULL DEFAULT 0,                            -- Số lần giao lại
  `fulfillment` enum('delivery','pickup','dine_in') NOT NULL DEFAULT 'delivery',        -- Hình thức nhận: giao tận nơi, đến lấy, ăn tại quán
  `table_number` varchar(20) DEFAULT NULL,                                              -- Số bàn của đơn ăn tại quán
  `receiver_name` varchar(100) DEFAULT NULL,                                            -- Tên người nhận
  `phone` varchar(15) DEFAULT NULL,                                                     -- Số điện thoại người nhận
  `address` varchar(255) DEFAULT NULL,                                                  -- Địa chỉ giao hàng
  `zone_id` int(10) unsigned DEFAULT NULL,                                              -- Khu vực giao hàng
  `note` varchar(500) DEFAULT NULL,                                                     -- Ghi chú của khách cho đơn
  `subtotal` int(10) unsigned NOT NULL,                                                 -- Tổng tiền hàng (đồng)
  `promotion_discount` int(10) unsigned NOT NULL DEFAULT 0,                             -- Tiền giảm từ chương trình tự động, gồm cả ưu đãi hạng thành viên
  `coupon_discount` int(10) unsigned NOT NULL DEFAULT 0,                                -- Tiền giảm từ mã giảm giá
  `shipping_fee` int(10) unsigned NOT NULL DEFAULT 0,                                   -- Phí giao hàng tính cho khách
  `shipping_discount` int(10) unsigned NOT NULL DEFAULT 0,                              -- Tiền giảm phí giao hàng
  `extra_shipping_cost` int(10) unsigned NOT NULL DEFAULT 0,                            -- Phí giao phát sinh tiệm chịu khi giao lại sang khu vực phí cao hơn
  `channel_fee` int(10) unsigned NOT NULL DEFAULT 0,                                    -- Phí sàn thu của tiệm
  `total` int(10) unsigned NOT NULL,                                                    -- Số tiền khách phải trả
  `coupon_id` int(10) unsigned DEFAULT NULL,                                            -- Mã giảm giá đã dùng
  `points_earned` int(10) unsigned NOT NULL DEFAULT 0,                                  -- Số điểm đơn mang lại cho khách
  `payment_method` enum('cod','bank_qr','momo_qr','vnpay','cash','channel') NOT NULL DEFAULT 'cod', -- Phương thức: COD, QR ngân hàng, QR MoMo, VNPAY, tiền mặt, thanh toán qua sàn
  `payment_status` enum('unpaid','paid','partial_refund','refunded') NOT NULL DEFAULT 'unpaid', -- Trạng thái tiền: chưa trả, đã trả, đã hoàn một phần, đã hoàn toàn bộ
  `status` enum('pending','confirmed','preparing','shipping','completed','cancelled','failed') NOT NULL DEFAULT 'pending', -- Trạng thái đơn: chờ xác nhận, đã xác nhận, đang chuẩn bị, đang giao, hoàn tất, đã huỷ, giao thất bại
  `cancel_reason` varchar(255) DEFAULT NULL,                                            -- Lý do huỷ đơn
  `failure_reason` varchar(30) DEFAULT NULL,                                            -- Mã lý do giao thất bại
  `failure_note` varchar(255) DEFAULT NULL,                                             -- Ghi chú về lần giao thất bại
  `delivered_at` datetime DEFAULT NULL,                                                 -- Thời điểm giao xong
  `platform_ready_at` datetime DEFAULT NULL,                                            -- Thời điểm báo cho sàn "đã sẵn sàng"
  `platform_late_cancel_at` datetime DEFAULT NULL,                                      -- Thời điểm sàn báo huỷ khi đơn đã hoàn tất
  `cod_collected` int(10) unsigned DEFAULT NULL,                                        -- Tiền COD người giao của tiệm đã thu
  `cod_received_amount` int(10) unsigned DEFAULT NULL,                                  -- Tiền COD quầy nhận từ tài xế ngoài
  `cod_received_by` int(10) unsigned DEFAULT NULL,                                      -- Nhân viên nhận tiền COD từ tài xế ngoài
  `cod_received_at` datetime DEFAULT NULL,                                              -- Thời điểm nhận tiền COD từ tài xế ngoài
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                           -- Thời điểm đặt đơn
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(), -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `uq_channel_external` (`channel_id`,`external_code`),
  KEY `staff_id` (`staff_id`),
  KEY `zone_id` (`zone_id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `status` (`status`,`created_at`),
  KEY `user_id` (`user_id`,`created_at`),
  KEY `channel_id` (`channel_id`,`created_at`),
  KEY `idx_orders_shipper` (`shipper_id`,`status`),
  KEY `fk_orders_cod_received_by` (`cod_received_by`),
  CONSTRAINT `fk_orders_cod_received_by` FOREIGN KEY (`cod_received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_shipper` FOREIGN KEY (`shipper_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`channel_id`) REFERENCES `sales_channels` (`id`),
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_ibfk_4` FOREIGN KEY (`zone_id`) REFERENCES `delivery_zones` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_ibfk_5` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dòng đơn hàng. Từng món trong đơn, lưu bản chụp tên, lựa chọn, giá tại thời điểm bán.
CREATE TABLE `order_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,           -- Mã dòng đơn hàng (tự tăng)
  `order_id` int(10) unsigned NOT NULL,                    -- Đơn chứa dòng món
  `product_id` int(10) unsigned DEFAULT NULL,              -- Món của tiệm (NULL: món sàn chưa ghép hoặc món đã bị xoá)
  `external_item_code` varchar(60) DEFAULT NULL,           -- Mã món trên sàn của dòng này
  `product_name` varchar(150) NOT NULL,                    -- Tên món lúc đặt
  `options_text` varchar(255) DEFAULT NULL,                -- Tên các lựa chọn lúc đặt, ví dụ "Độ cay: Cấp 3; Size: Lớn"
  `choice_ids` varchar(255) NOT NULL DEFAULT '',           -- Danh sách mã lựa chọn đã chọn, sắp tăng dần; gọi nhiều phần thì mã lặp theo số phần (ví dụ "3,17,17")
  `note` varchar(255) DEFAULT NULL,                        -- Ghi chú của khách cho món
  `unit_price` int(10) unsigned NOT NULL,                  -- Đơn giá lúc đặt (đồng)
  `unit_cost` int(10) unsigned DEFAULT NULL,               -- Giá vốn một phần lúc bán (NULL: món chưa có định mức)
  `quantity` smallint(5) unsigned NOT NULL,                -- Số lượng
  `portion_held` smallint(5) unsigned NOT NULL DEFAULT 0,  -- Số phần dòng này đã trừ vào số phần còn bán của món
  `flash_sale_item_id` int(10) unsigned DEFAULT NULL,      -- Món flash sale được áp dụng cho dòng này
  `flash_held` smallint(5) unsigned NOT NULL DEFAULT 0,    -- Số suất flash sale đang giữ cho dòng này
  `line_total` int(10) unsigned NOT NULL,                  -- Thành tiền của dòng
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  KEY `fk_order_items_flash_sale_item` (`flash_sale_item_id`),
  CONSTRAINT `fk_order_items_flash_sale_item` FOREIGN KEY (`flash_sale_item_id`) REFERENCES `flash_sale_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lịch sử trạng thái đơn. Mỗi lần đơn đổi trạng thái.
CREATE TABLE `order_status_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã lịch sử trạng thái đơn (tự tăng)
  `order_id` int(10) unsigned NOT NULL,                        -- Đơn đổi trạng thái
  `status` varchar(20) NOT NULL,                               -- Trạng thái mới
  `changed_by` int(10) unsigned DEFAULT NULL,                  -- Người đổi trạng thái (NULL: hệ thống)
  `note` varchar(255) DEFAULT NULL,                            -- Ghi chú
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm đổi
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kết nối sàn. Cấu hình kết nối API của từng sàn, mỗi sàn tối đa một dòng.
CREATE TABLE `channel_connections` (
  `channel_id` int(10) unsigned NOT NULL,                      -- Sàn được kết nối (vừa là khoá chính vừa là khoá ngoại)
  `connector` varchar(30) NOT NULL,                            -- Bộ kết nối của sàn
  `secret` varchar(100) NOT NULL,                              -- Khoá bí mật dùng chung với sàn để tính chữ ký
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,                  -- Đang bật kết nối hay không
  `last_event_at` datetime DEFAULT NULL,                       -- Lần gần nhất sàn gửi dữ liệu hợp lệ
  `updated_by` int(10) unsigned DEFAULT NULL,                  -- Người cập nhật gần nhất
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`channel_id`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `channel_connections_ibfk_1` FOREIGN KEY (`channel_id`) REFERENCES `sales_channels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `channel_connections_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sự kiện đơn sàn. Sổ trao đổi với sàn của từng đơn nhận qua API.
CREATE TABLE `platform_order_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã sự kiện đơn sàn (tự tăng)
  `order_id` int(10) unsigned NOT NULL,                        -- Đơn sàn
  `channel_id` int(10) unsigned NOT NULL,                      -- Sàn
  `direction` enum('in','out') NOT NULL,                       -- Chiều trao đổi: sàn gửi tới hoặc tiệm báo về
  `type` varchar(30) NOT NULL,                                 -- Loại sự kiện: đơn mới, gửi lặp, sàn huỷ, đã nhận, đã sẵn sàng…
  `delivered` tinyint(1) NOT NULL DEFAULT 1,                   -- Đã gửi được tới sàn hay chưa
  `note` varchar(255) DEFAULT NULL,                            -- Ghi chú
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm ghi sự kiện
  PRIMARY KEY (`id`),
  KEY `idx_poe_order` (`order_id`,`id`),
  KEY `idx_poe_type` (`direction`,`type`,`id`),
  KEY `idx_poe_channel` (`channel_id`,`id`),
  CONSTRAINT `platform_order_events_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `platform_order_events_ibfk_2` FOREIGN KEY (`channel_id`) REFERENCES `sales_channels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================================================================
-- D. GIAO HÀNG VÀ COD
-- =====================================================================================================================

-- Khu vực giao hàng. Khu vực giao và phí giao tương ứng.
CREATE TABLE `delivery_zones` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,       -- Mã khu vực giao hàng (tự tăng)
  `name` varchar(100) NOT NULL,                        -- Tên khu vực
  `shipping_fee` int(10) unsigned NOT NULL DEFAULT 0,  -- Phí giao hàng của khu vực (đồng)
  `is_active` tinyint(1) NOT NULL DEFAULT 1,           -- Đang áp dụng (1) hay tạm tắt (0)
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lượt giao hàng. Mỗi lần phân công hoặc đổi người giao của một đơn.
CREATE TABLE `delivery_assignments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                             -- Mã lượt giao hàng (tự tăng)
  `order_id` int(10) unsigned NOT NULL,                                      -- Đơn được giao
  `shipper_id` int(10) unsigned DEFAULT NULL,                                -- Người giao của tiệm (NULL: tài xế ngoài)
  `external_driver` tinyint(1) NOT NULL DEFAULT 0,                           -- Lượt này do tài xế ngoài giao
  `carrier` varchar(20) DEFAULT NULL,                                        -- Hãng của tài xế ngoài
  `driver_name` varchar(100) DEFAULT NULL,                                   -- Tên tài xế ngoài
  `driver_phone` varchar(15) DEFAULT NULL,                                   -- Số điện thoại tài xế ngoài
  `driver_fee` int(10) unsigned DEFAULT NULL,                                -- Phí thuê tài xế ngoài của lượt giao (đồng)
  `assigned_by` int(10) unsigned DEFAULT NULL,                               -- Nhân viên phân công
  `attempt` tinyint(3) unsigned NOT NULL DEFAULT 1,                          -- Thứ tự lượt giao của đơn (1: lần đầu)
  `assigned_at` datetime NOT NULL,                                           -- Thời điểm phân công
  `picked_up_at` datetime DEFAULT NULL,                                      -- Thời điểm lấy hàng
  `outcome` enum('delivered','failed','replaced','cancelled') DEFAULT NULL,  -- Kết quả: đã giao, thất bại, đổi người, huỷ (NULL: lượt đang mở)
  `outcome_at` datetime DEFAULT NULL,                                        -- Thời điểm có kết quả
  `failure_reason` varchar(30) DEFAULT NULL,                                 -- Mã lý do giao thất bại
  `failure_note` varchar(255) DEFAULT NULL,                                  -- Ghi chú về lần giao thất bại
  PRIMARY KEY (`id`),
  KEY `assigned_by` (`assigned_by`),
  KEY `order_id` (`order_id`,`id`),
  KEY `shipper_id` (`shipper_id`,`assigned_at`),
  CONSTRAINT `delivery_assignments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `delivery_assignments_ibfk_2` FOREIGN KEY (`shipper_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `delivery_assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Ca làm của người giao. Mỗi ca làm việc của người giao hàng.
CREATE TABLE `shipper_shifts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã ca làm của người giao (tự tăng)
  `shipper_id` int(10) unsigned NOT NULL,         -- Người giao hàng
  `started_at` datetime NOT NULL,                 -- Thời điểm bắt đầu ca
  `ended_at` datetime DEFAULT NULL,               -- Thời điểm kết thúc ca (NULL: đang trong ca)
  PRIMARY KEY (`id`),
  KEY `shipper_id` (`shipper_id`,`ended_at`),
  CONSTRAINT `shipper_shifts_ibfk_1` FOREIGN KEY (`shipper_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Phiếu bàn giao COD. Phiếu người giao nộp tiền thu hộ về quầy.
CREATE TABLE `cod_handovers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã phiếu bàn giao COD (tự tăng)
  `shipper_id` int(10) unsigned NOT NULL,         -- Người giao nộp tiền
  `received_by` int(10) unsigned DEFAULT NULL,    -- Nhân viên nhận tiền
  `expected_amount` int(10) unsigned NOT NULL,    -- Tổng tiền COD phải nộp (đồng)
  `received_amount` int(10) unsigned NOT NULL,    -- Số tiền quầy thực nhận
  `difference` int(11) NOT NULL DEFAULT 0,        -- Chênh lệch = thực nhận trừ phải nộp (âm: thiếu, dương: thừa)
  `note` varchar(255) DEFAULT NULL,               -- Lý do chênh lệch
  `created_at` datetime NOT NULL,                 -- Thời điểm lập phiếu
  PRIMARY KEY (`id`),
  KEY `received_by` (`received_by`),
  KEY `shipper_id` (`shipper_id`,`created_at`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `cod_handovers_ibfk_1` FOREIGN KEY (`shipper_id`) REFERENCES `users` (`id`),
  CONSTRAINT `cod_handovers_ibfk_2` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Đơn trong phiếu bàn giao. Các đơn thuộc một phiếu bàn giao COD.
CREATE TABLE `cod_handover_orders` (
  `handover_id` int(10) unsigned NOT NULL,  -- Phiếu bàn giao
  `order_id` int(10) unsigned NOT NULL,     -- Đơn có tiền thu hộ
  `amount` int(10) unsigned NOT NULL,       -- Tiền COD của đơn (đồng)
  PRIMARY KEY (`handover_id`,`order_id`),
  UNIQUE KEY `uq_cod_handover_order` (`order_id`),
  CONSTRAINT `cod_handover_orders_ibfk_1` FOREIGN KEY (`handover_id`) REFERENCES `cod_handovers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cod_handover_orders_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Lần bom hàng. Lần khách không nhận hàng, mỗi đơn ghi tối đa một lần.
CREATE TABLE `customer_no_shows` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã lần bom hàng (tự tăng)
  `user_id` int(10) unsigned NOT NULL,            -- Khách bom hàng
  `order_id` int(10) unsigned NOT NULL,           -- Đơn bị bom
  `reason` varchar(255) NOT NULL,                 -- Lý do ghi nhận
  `recorded_by` int(10) unsigned DEFAULT NULL,    -- Nhân viên ghi nhận
  `created_at` datetime NOT NULL,                 -- Thời điểm ghi nhận
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_no_show_order` (`order_id`),
  KEY `recorded_by` (`recorded_by`),
  KEY `user_id` (`user_id`,`created_at`),
  CONSTRAINT `customer_no_shows_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_no_shows_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_no_shows_ibfk_3` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================================================================
-- E. THANH TOÁN VÀ ĐỐI SOÁT
-- =====================================================================================================================

-- Thanh toán. Mỗi lần yêu cầu khách trả trước cho một đơn.
CREATE TABLE `payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã thanh toán (tự tăng)
  `order_id` int(10) unsigned NOT NULL,                                                 -- Đơn cần thanh toán
  `method` enum('bank_qr','momo_qr','vnpay') NOT NULL,                                  -- Phương thức: QR ngân hàng, QR MoMo, VNPAY
  `transfer_content` varchar(30) NOT NULL,                                              -- Nội dung chuyển khoản dùng để khớp, không trùng
  `amount` int(10) unsigned NOT NULL,                                                   -- Số tiền cần trả (đồng)
  `received_amount` int(10) unsigned DEFAULT NULL,                                      -- Số tiền thực nhận đã xác minh
  `status` enum('pending','paid','expired','refunded','failed') NOT NULL DEFAULT 'pending', -- Trạng thái: chờ trả, đã trả, hết hạn, đã hoàn, thất bại
  `expires_at` datetime NOT NULL,                                                       -- Hạn thanh toán
  `customer_notified_at` datetime DEFAULT NULL,                                         -- Thời điểm khách bấm "Tôi đã chuyển khoản"
  `paid_at` datetime DEFAULT NULL,                                                      -- Thời điểm ghi nhận đã trả
  `confirmed_by` int(10) unsigned DEFAULT NULL,                                         -- Nhân viên xác nhận tay (NULL: hệ thống tự xác nhận)
  `refunded_at` datetime DEFAULT NULL,                                                  -- Thời điểm hoàn tiền
  `refund_note` varchar(255) DEFAULT NULL,                                              -- Ghi chú hoàn tiền
  `gateway_attempts` smallint(5) unsigned NOT NULL DEFAULT 0,                           -- Số lần đã tạo yêu cầu gửi sang cổng VNPAY
  `gateway_requested_at` datetime DEFAULT NULL,                                         -- Lần gần nhất chuyển khách sang cổng
  `gateway_txn_no` varchar(50) DEFAULT NULL,                                            -- Mã giao dịch phía cổng
  `gateway_code` varchar(10) DEFAULT NULL,                                              -- Mã kết quả cổng trả về
  `failure_reason` varchar(255) DEFAULT NULL,                                           -- Lý do thanh toán thất bại hiển thị cho khách
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                           -- Thời điểm tạo yêu cầu
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_content` (`transfer_content`),
  KEY `order_id` (`order_id`),
  KEY `confirmed_by` (`confirmed_by`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Giao dịch ngân hàng. Giao dịch tiền về do ngân hàng hoặc cổng thanh toán báo.
CREATE TABLE `bank_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã giao dịch ngân hàng (tự tăng)
  `provider` varchar(30) NOT NULL,                             -- Nguồn báo giao dịch
  `provider_txn_id` varchar(100) NOT NULL,                     -- Mã giao dịch phía nguồn báo
  `amount` int(10) unsigned NOT NULL,                          -- Số tiền (đồng)
  `content` varchar(255) DEFAULT NULL,                         -- Nội dung chuyển khoản
  `received_at` datetime NOT NULL,                             -- Thời điểm tiền về
  `raw_payload` text DEFAULT NULL,                             -- Dữ liệu gốc nhận được
  `payment_id` int(10) unsigned DEFAULT NULL,                  -- Yêu cầu thanh toán đã khớp (NULL: chưa khớp)
  `order_id` int(10) unsigned DEFAULT NULL,                    -- Đơn nhận ra từ nội dung chuyển khoản (NULL: không nhận ra)
  `mismatch` varchar(20) DEFAULT NULL,                         -- Lý do không tự khớp: không tìm ra đơn, thiếu tiền, về muộn, đơn đã huỷ…
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm ghi nhận
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bank_txn` (`provider`,`provider_txn_id`),
  KEY `payment_id` (`payment_id`),
  KEY `idx_bank_txn_order` (`order_id`),
  CONSTRAINT `bank_transactions_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Khoản hoàn tiền. Sổ hoàn tiền dùng chung, mỗi khoản được giữ trước khi chi.
CREATE TABLE `refunds` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                    -- Mã khoản hoàn tiền (tự tăng)
  `code` varchar(20) NOT NULL,                                                      -- Mã khoản hoàn, không trùng
  `order_id` int(10) unsigned NOT NULL,                                             -- Đơn được hoàn tiền
  `source` varchar(20) NOT NULL DEFAULT 'order',                                    -- Nơi lập khoản hoàn: đơn đã huỷ hoặc sự cố
  `source_id` int(10) unsigned DEFAULT NULL,                                        -- Mã sự cố khi khoản hoàn lập từ sự cố
  `amount` int(10) unsigned NOT NULL,                                               -- Số tiền hoàn (đồng)
  `method` varchar(20) NOT NULL,                                                    -- Hình thức hoàn: chuyển khoản, MoMo, tiền mặt, điểm, mã giảm giá
  `status` enum('held','reconcile','refunded','released') NOT NULL DEFAULT 'held',  -- Trạng thái: đang giữ, chờ đối soát, đã hoàn, đã huỷ khoản giữ
  `note` varchar(200) DEFAULT NULL,                                                 -- Ghi chú
  `reference` varchar(255) DEFAULT NULL,                                            -- Chứng từ hoặc tham chiếu khi xác nhận kết quả
  `created_by` int(10) unsigned DEFAULT NULL,                                       -- Người lập khoản hoàn
  `created_at` datetime NOT NULL,                                                   -- Thời điểm tạo
  `resolved_by` int(10) unsigned DEFAULT NULL,                                      -- Người xác nhận kết quả
  `resolved_at` datetime DEFAULT NULL,                                              -- Thời điểm xác nhận kết quả
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_refunds_code` (`code`),
  KEY `created_by` (`created_by`),
  KEY `resolved_by` (`resolved_by`),
  KEY `order_id` (`order_id`,`status`),
  KEY `status` (`status`,`created_at`),
  KEY `source` (`source`,`source_id`),
  CONSTRAINT `refunds_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `refunds_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_ibfk_3` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tổng kết doanh thu sàn. Tổng kết theo ngày của từng sàn để đối soát.
CREATE TABLE `channel_daily_summaries` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã tổng kết doanh thu sàn (tự tăng)
  `channel_id` int(10) unsigned NOT NULL,                      -- Sàn
  `summary_date` date NOT NULL,                                -- Ngày tổng kết
  `order_count` int(10) unsigned NOT NULL DEFAULT 0,           -- Số đơn trong ngày
  `gross_revenue` int(10) unsigned NOT NULL DEFAULT 0,         -- Doanh thu trước phí (đồng)
  `channel_fee` int(10) unsigned NOT NULL DEFAULT 0,           -- Phí sàn
  `other_deduction` int(10) unsigned NOT NULL DEFAULT 0,       -- Khoản khấu trừ khác của sàn
  `received_amount` int(10) unsigned DEFAULT NULL,             -- Tiền sàn thực chuyển về (NULL: chưa đối soát)
  `note` varchar(255) DEFAULT NULL,                            -- Ghi chú
  `created_by` int(10) unsigned DEFAULT NULL,                  -- Người nhập
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm tạo
  `updated_at` datetime DEFAULT NULL,                          -- Thời điểm nhập gần nhất
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_channel_day` (`channel_id`,`summary_date`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `channel_daily_summaries_ibfk_1` FOREIGN KEY (`channel_id`) REFERENCES `sales_channels` (`id`),
  CONSTRAINT `channel_daily_summaries_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================================================================
-- F. KHUYẾN MÃI VÀ THÀNH VIÊN
-- =====================================================================================================================

-- Hạng thành viên. Hạng xếp theo tổng chi tiêu của khách.
CREATE TABLE `membership_tiers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,              -- Mã hạng thành viên (tự tăng)
  `name` varchar(50) NOT NULL,                                -- Tên hạng
  `min_spent` int(10) unsigned NOT NULL DEFAULT 0,            -- Tổng chi tiêu tối thiểu để đạt hạng (đồng), không trùng
  `discount_percent` tinyint(3) unsigned NOT NULL DEFAULT 0,  -- Chiết khấu của hạng (%)
  `max_discount` int(10) unsigned DEFAULT NULL,               -- Mức giảm tối đa mỗi đơn (NULL: không giới hạn)
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_membership_tiers_min_spent` (`min_spent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mã giảm giá. Mã giảm giá do tiệm phát hành.
CREATE TABLE `coupons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,            -- Mã mã giảm giá (tự tăng)
  `code` varchar(30) NOT NULL,                              -- Mã nhập khi đặt hàng, không trùng
  `description` varchar(255) DEFAULT NULL,                  -- Mô tả mã
  `type` enum('percent','fixed','free_shipping') NOT NULL,  -- Loại: giảm theo %, giảm số tiền cố định, miễn phí giao hàng
  `value` int(10) unsigned NOT NULL DEFAULT 0,              -- Giá trị: % hoặc số tiền; với miễn phí giao hàng là mức miễn tối đa
  `min_order` int(10) unsigned NOT NULL DEFAULT 0,          -- Giá trị đơn tối thiểu (đồng)
  `max_discount` int(10) unsigned DEFAULT NULL,             -- Mức giảm tối đa
  `usage_limit` int(10) unsigned DEFAULT NULL,              -- Tổng lượt dùng tối đa (NULL: không giới hạn)
  `per_user_limit` int(10) unsigned NOT NULL DEFAULT 1,     -- Số lượt mỗi khách được dùng
  `used_count` int(10) unsigned NOT NULL DEFAULT 0,         -- Số lượt đã dùng
  `new_customer_only` tinyint(1) NOT NULL DEFAULT 0,        -- Chỉ dành cho khách mới
  `points_cost` int(10) unsigned DEFAULT NULL,              -- Số điểm để đổi lấy mã (NULL: mã công khai)
  `starts_at` datetime NOT NULL,                            -- Thời điểm bắt đầu
  `ends_at` datetime NOT NULL,                              -- Thời điểm kết thúc
  `is_active` tinyint(1) NOT NULL DEFAULT 1,                -- Đang áp dụng (1) hay tạm tắt (0)
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ví mã của khách. Mã giảm giá khách đang giữ trong ví.
CREATE TABLE `user_coupons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                               -- Mã ví mã của khách (tự tăng)
  `user_id` int(10) unsigned NOT NULL,                                         -- Khách sở hữu
  `coupon_id` int(10) unsigned NOT NULL,                                       -- Mã giảm giá trong ví
  `source` enum('redeem','gift','refund','review') NOT NULL DEFAULT 'redeem',  -- Nguồn mã: đổi điểm, quà từ tiệm, hoàn tiền sự cố, thưởng đánh giá
  `gift_id` int(10) unsigned DEFAULT NULL,                                     -- Dòng sổ tặng mã đã đưa mã vào ví
  `is_personal` tinyint(1) NOT NULL DEFAULT 0,                                 -- Mã được tạo riêng cho đúng dòng ví này
  `note` varchar(255) DEFAULT NULL,                                            -- Lý do tặng hoặc hoàn (khách thấy)
  `upgraded_at` datetime DEFAULT NULL,                                         -- Thời điểm mã được nâng cấp
  `used_order_id` int(10) unsigned DEFAULT NULL,                               -- Đơn đã dùng mã (NULL: chưa dùng)
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                  -- Thời điểm mã vào ví
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `used_order_id` (`used_order_id`),
  CONSTRAINT `user_coupons_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_coupons_ibfk_2` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_coupons_ibfk_3` FOREIGN KEY (`used_order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lượt dùng mã. Mỗi lượt một khách dùng mã cho một đơn.
CREATE TABLE `coupon_usages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã lượt dùng mã (tự tăng)
  `coupon_id` int(10) unsigned NOT NULL,                       -- Mã được dùng
  `user_id` int(10) unsigned NOT NULL,                         -- Khách dùng mã
  `order_id` int(10) unsigned NOT NULL,                        -- Đơn áp mã
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm dùng
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `order_id` (`order_id`),
  KEY `coupon_id` (`coupon_id`,`user_id`),
  CONSTRAINT `coupon_usages_ibfk_1` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_usages_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_usages_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sổ tặng mã. Mỗi lần nhân viên hoặc chủ tiệm tặng, nâng cấp mã cho khách.
CREATE TABLE `coupon_gifts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                        -- Mã sổ tặng mã (tự tăng)
  `user_id` int(10) unsigned NOT NULL,                                  -- Khách được tặng
  `kind` enum('gift','upgrade') NOT NULL,                               -- Loại: tặng mã mới hoặc nâng cấp mã đang có
  `status` enum('done','pending','cancelled') NOT NULL DEFAULT 'done',  -- Trạng thái: đã có hiệu lực, chờ đánh giá lại, đã huỷ
  `coupon_id` int(10) unsigned DEFAULT NULL,                            -- Mã được tặng, hoặc mã trước khi nâng cấp
  `wallet_id` int(10) unsigned DEFAULT NULL,                            -- Dòng ví mã liên quan
  `amount` int(10) unsigned NOT NULL DEFAULT 0,                         -- Giá trị quy ra tiền của lần tặng hoặc phần tăng thêm (đồng)
  `new_value` int(10) unsigned DEFAULT NULL,                            -- Giá trị mới của mã khi nâng cấp
  `new_max_discount` int(10) unsigned DEFAULT NULL,                     -- Mức giảm tối đa mới khi nâng cấp
  `new_ends_at` datetime DEFAULT NULL,                                  -- Hạn dùng mới khi nâng cấp
  `reason` varchar(255) NOT NULL,                                       -- Lý do tặng
  `origin` varchar(20) NOT NULL DEFAULT 'customer',                     -- Nơi bấm tặng: đánh giá, tin liên hệ, sự cố, hồ sơ khách
  `origin_id` int(10) unsigned DEFAULT NULL,                            -- Mã đối tượng ở nơi bấm tặng
  `review_id` int(10) unsigned DEFAULT NULL,                            -- Đánh giá theo đơn mà quà đang chờ
  `notify_email` tinyint(1) NOT NULL DEFAULT 0,                         -- Có gửi email báo cho khách hay không
  `staff_id` int(10) unsigned DEFAULT NULL,                             -- Người tặng
  `staff_role` varchar(20) DEFAULT NULL,                                -- Vai trò của người tặng lúc thực hiện
  `created_at` datetime NOT NULL,                                       -- Thời điểm tạo
  `resolved_at` datetime DEFAULT NULL,                                  -- Thời điểm quà chờ được chốt
  `resolve_note` varchar(255) DEFAULT NULL,                             -- Ghi chú khi chốt
  PRIMARY KEY (`id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `idx_coupon_gifts_user` (`user_id`,`kind`,`created_at`),
  KEY `idx_coupon_gifts_staff` (`staff_id`,`created_at`),
  KEY `idx_coupon_gifts_review` (`review_id`,`status`),
  CONSTRAINT `coupon_gifts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_gifts_ibfk_2` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `coupon_gifts_ibfk_3` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sổ điểm. Mỗi lần cộng hoặc trừ điểm của khách.
CREATE TABLE `point_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã sổ điểm (tự tăng)
  `user_id` int(10) unsigned NOT NULL,                         -- Khách có điểm thay đổi
  `order_id` int(10) unsigned DEFAULT NULL,                    -- Đơn làm phát sinh điểm
  `points` int(11) NOT NULL,                                   -- Số điểm (dương: cộng, âm: trừ)
  `reason` varchar(150) NOT NULL,                              -- Lý do thay đổi
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm ghi
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `user_id` (`user_id`,`created_at`),
  CONSTRAINT `point_transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `point_transactions_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chương trình khuyến mãi. Khuyến mãi tự động theo danh mục và khung giờ.
CREATE TABLE `promotions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                 -- Mã chương trình khuyến mãi (tự tăng)
  `name` varchar(150) NOT NULL,                                  -- Tên chương trình
  `type` enum('category_discount','buy_x_discount_y') NOT NULL,  -- Loại: giảm theo danh mục hoặc mua X giảm Y
  `discount_percent` tinyint(3) unsigned NOT NULL,               -- Mức giảm (%)
  `target_category_id` int(10) unsigned NOT NULL,                -- Danh mục được giảm (Y)
  `trigger_category_id` int(10) unsigned DEFAULT NULL,           -- Danh mục phải mua kèm (X)
  `daily_start` time DEFAULT NULL,                               -- Giờ bắt đầu áp dụng trong ngày
  `daily_end` time DEFAULT NULL,                                 -- Giờ kết thúc áp dụng trong ngày
  `starts_at` datetime NOT NULL,                                 -- Thời điểm bắt đầu
  `ends_at` datetime NOT NULL,                                   -- Thời điểm kết thúc
  `is_active` tinyint(1) NOT NULL DEFAULT 1,                     -- Đang áp dụng (1) hay tạm tắt (0)
  PRIMARY KEY (`id`),
  KEY `target_category_id` (`target_category_id`),
  KEY `trigger_category_id` (`trigger_category_id`),
  CONSTRAINT `promotions_ibfk_1` FOREIGN KEY (`target_category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `promotions_ibfk_2` FOREIGN KEY (`trigger_category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đợt flash sale. Một đợt bán giá sốc trong khung thời gian ngắn.
CREATE TABLE `flash_sales` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã đợt flash sale (tự tăng)
  `name` varchar(150) NOT NULL,                                                         -- Tên đợt
  `starts_at` datetime NOT NULL,                                                        -- Thời điểm bắt đầu
  `ends_at` datetime NOT NULL,                                                          -- Thời điểm kết thúc
  `created_by` int(10) unsigned DEFAULT NULL,                                           -- Người tạo đợt
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                           -- Thời điểm tạo
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(), -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `idx_flash_sales_window` (`starts_at`,`ends_at`),
  CONSTRAINT `flash_sales_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Món flash sale. Món tham gia một đợt flash sale.
CREATE TABLE `flash_sale_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,       -- Mã món flash sale (tự tăng)
  `flash_sale_id` int(10) unsigned NOT NULL,           -- Đợt flash sale
  `product_id` int(10) unsigned NOT NULL,              -- Món tham gia
  `flash_price` int(10) unsigned NOT NULL,             -- Giá flash của một phần (đồng)
  `quantity` int(10) unsigned NOT NULL,                -- Tổng số suất của món trong đợt
  `per_customer_limit` int(10) unsigned DEFAULT NULL,  -- Số suất tối đa mỗi khách (NULL: không giới hạn)
  `held_qty` int(10) unsigned NOT NULL DEFAULT 0,      -- Số suất đang giữ cho các đơn chưa hoàn tất
  `used_qty` int(10) unsigned NOT NULL DEFAULT 0,      -- Số suất đã dùng (đơn đã hoàn tất)
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flash_sale_product` (`flash_sale_id`,`product_id`),
  KEY `idx_flash_sale_items_product` (`product_id`),
  CONSTRAINT `flash_sale_items_ibfk_1` FOREIGN KEY (`flash_sale_id`) REFERENCES `flash_sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `flash_sale_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================================================================
-- G. KHO VÀ NGUYÊN LIỆU
-- =====================================================================================================================

-- Nhà cung cấp. Nơi cung cấp nguyên liệu.
CREATE TABLE `suppliers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã nhà cung cấp (tự tăng)
  `name` varchar(150) NOT NULL,                   -- Tên nhà cung cấp
  `phone` varchar(15) DEFAULT NULL,               -- Số điện thoại
  `address` varchar(255) DEFAULT NULL,            -- Địa chỉ
  `note` varchar(255) DEFAULT NULL,               -- Ghi chú
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nguyên liệu. Nguyên liệu, vật tư quản lý tồn kho.
CREATE TABLE `ingredients` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,     -- Mã nguyên liệu (tự tăng)
  `name` varchar(150) NOT NULL,                      -- Tên nguyên liệu
  `unit` varchar(20) NOT NULL,                       -- Đơn vị tính (gói, kg, lít, chai…)
  `stock_qty` decimal(12,3) NOT NULL DEFAULT 0.000,  -- Số lượng tồn hiện tại
  `min_qty` decimal(12,3) NOT NULL DEFAULT 0.000,    -- Ngưỡng cảnh báo sắp hết
  `avg_cost` int(10) unsigned NOT NULL DEFAULT 0,    -- Giá vốn bình quân mỗi đơn vị (đồng)
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Định mức nguyên liệu. Lượng nguyên liệu dùng cho một phần của món.
CREATE TABLE `product_ingredients` (
  `product_id` int(10) unsigned NOT NULL,     -- Món
  `ingredient_id` int(10) unsigned NOT NULL,  -- Nguyên liệu dùng cho món
  `quantity` decimal(12,3) NOT NULL,          -- Lượng nguyên liệu cho một phần
  PRIMARY KEY (`product_id`,`ingredient_id`),
  KEY `ingredient_id` (`ingredient_id`),
  CONSTRAINT `product_ingredients_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_ingredients_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Yêu cầu nhập hàng. Đề nghị nhập hàng do nhân viên kho lập, chờ chủ tiệm duyệt.
CREATE TABLE `stock_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã yêu cầu nhập hàng (tự tăng)
  `code` varchar(20) NOT NULL,                                                          -- Mã yêu cầu, không trùng
  `supplier_id` int(10) unsigned NOT NULL,                                              -- Nhà cung cấp
  `note` varchar(255) DEFAULT NULL,                                                     -- Ghi chú
  `total` int(10) unsigned NOT NULL DEFAULT 0,                                          -- Tổng tiền dự kiến (đồng)
  `status` enum('pending','approved','rejected','received') NOT NULL DEFAULT 'pending', -- Trạng thái: chờ duyệt, đã duyệt, từ chối, đã nhận hàng
  `created_by` int(10) unsigned DEFAULT NULL,                                           -- Nhân viên kho lập yêu cầu
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                           -- Thời điểm tạo
  `decided_by` int(10) unsigned DEFAULT NULL,                                           -- Chủ tiệm duyệt hoặc từ chối
  `decided_at` datetime DEFAULT NULL,                                                   -- Thời điểm duyệt hoặc từ chối
  `reject_reason` varchar(200) DEFAULT NULL,                                            -- Lý do từ chối
  `purchase_order_id` int(10) unsigned DEFAULT NULL,                                    -- Phiếu nhập đã lập theo yêu cầu này
  `received_at` datetime DEFAULT NULL,                                                  -- Thời điểm nhận hàng
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`),
  KEY `decided_by` (`decided_by`),
  KEY `purchase_order_id` (`purchase_order_id`),
  KEY `status` (`status`),
  CONSTRAINT `stock_requests_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `stock_requests_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_requests_ibfk_3` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_requests_ibfk_4` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dòng yêu cầu nhập. Nguyên liệu đề nghị nhập trong một yêu cầu.
CREATE TABLE `stock_request_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,    -- Mã dòng yêu cầu nhập (tự tăng)
  `stock_request_id` int(10) unsigned NOT NULL,     -- Yêu cầu nhập hàng
  `ingredient_id` int(10) unsigned NOT NULL,        -- Nguyên liệu
  `quantity` decimal(12,3) NOT NULL,                -- Số lượng dự kiến
  `unit_cost` int(10) unsigned NOT NULL DEFAULT 0,  -- Đơn giá dự kiến (đồng)
  PRIMARY KEY (`id`),
  KEY `stock_request_id` (`stock_request_id`),
  KEY `ingredient_id` (`ingredient_id`),
  CONSTRAINT `stock_request_items_ibfk_1` FOREIGN KEY (`stock_request_id`) REFERENCES `stock_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_request_items_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Phiếu nhập hàng. Phiếu nhập nguyên liệu vào kho.
CREATE TABLE `purchase_orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                               -- Mã phiếu nhập hàng (tự tăng)
  `code` varchar(20) NOT NULL,                                                 -- Mã phiếu nhập, không trùng
  `supplier_id` int(10) unsigned NOT NULL,                                     -- Nhà cung cấp
  `staff_id` int(10) unsigned DEFAULT NULL,                                    -- Nhân viên lập phiếu
  `total` int(10) unsigned NOT NULL DEFAULT 0,                                 -- Tổng tiền phiếu nhập (đồng)
  `note` varchar(255) DEFAULT NULL,                                            -- Ghi chú
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',  -- Trạng thái: chờ duyệt, đã duyệt, từ chối
  `stock_request_id` int(10) unsigned DEFAULT NULL,                            -- Yêu cầu nhập hàng mà phiếu dựa vào
  `decided_by` int(10) unsigned DEFAULT NULL,                                  -- Chủ tiệm duyệt hoặc từ chối
  `decided_at` datetime DEFAULT NULL,                                          -- Thời điểm duyệt hoặc từ chối
  `reject_reason` varchar(200) DEFAULT NULL,                                   -- Lý do từ chối
  `received_at` datetime NOT NULL DEFAULT current_timestamp(),                 -- Thời điểm lập phiếu, nhận hàng
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `supplier_id` (`supplier_id`),
  KEY `staff_id` (`staff_id`),
  KEY `fk_purchase_orders_stock_request` (`stock_request_id`),
  KEY `fk_purchase_orders_decided_by` (`decided_by`),
  KEY `idx_purchase_orders_status` (`status`),
  CONSTRAINT `fk_purchase_orders_decided_by` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_purchase_orders_stock_request` FOREIGN KEY (`stock_request_id`) REFERENCES `stock_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dòng phiếu nhập. Nguyên liệu trong một phiếu nhập.
CREATE TABLE `purchase_order_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã dòng phiếu nhập (tự tăng)
  `purchase_order_id` int(10) unsigned NOT NULL,  -- Phiếu nhập
  `ingredient_id` int(10) unsigned NOT NULL,      -- Nguyên liệu
  `quantity` decimal(12,3) NOT NULL,              -- Số lượng nhập
  `unit_cost` int(10) unsigned NOT NULL,          -- Đơn giá nhập (đồng)
  PRIMARY KEY (`id`),
  KEY `purchase_order_id` (`purchase_order_id`),
  KEY `ingredient_id` (`ingredient_id`),
  CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_order_items_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Phiếu kiểm kho. Phiếu so sánh tồn trên hệ thống với số đếm thực tế.
CREATE TABLE `stock_counts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                               -- Mã phiếu kiểm kho (tự tăng)
  `code` varchar(20) NOT NULL,                                                 -- Mã phiếu kiểm, không trùng
  `staff_id` int(10) unsigned DEFAULT NULL,                                    -- Nhân viên kiểm kho
  `note` varchar(255) DEFAULT NULL,                                            -- Ghi chú
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',  -- Trạng thái: chờ duyệt, đã duyệt, từ chối
  `decided_by` int(10) unsigned DEFAULT NULL,                                  -- Chủ tiệm duyệt hoặc từ chối
  `decided_at` datetime DEFAULT NULL,                                          -- Thời điểm duyệt hoặc từ chối
  `reject_reason` varchar(200) DEFAULT NULL,                                   -- Lý do từ chối
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                  -- Thời điểm lập phiếu
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `staff_id` (`staff_id`),
  KEY `fk_stock_counts_decided_by` (`decided_by`),
  KEY `idx_stock_counts_status` (`status`),
  CONSTRAINT `fk_stock_counts_decided_by` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_counts_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dòng phiếu kiểm kho. Kết quả đếm của từng nguyên liệu.
CREATE TABLE `stock_count_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã dòng phiếu kiểm kho (tự tăng)
  `stock_count_id` int(10) unsigned NOT NULL,     -- Phiếu kiểm kho
  `ingredient_id` int(10) unsigned NOT NULL,      -- Nguyên liệu
  `system_qty` decimal(12,3) NOT NULL,            -- Số lượng tồn trên hệ thống lúc kiểm
  `actual_qty` decimal(12,3) NOT NULL,            -- Số lượng đếm thực tế
  `reason` varchar(255) DEFAULT NULL,             -- Lý do chênh lệch
  PRIMARY KEY (`id`),
  KEY `stock_count_id` (`stock_count_id`),
  KEY `ingredient_id` (`ingredient_id`),
  CONSTRAINT `stock_count_items_ibfk_1` FOREIGN KEY (`stock_count_id`) REFERENCES `stock_counts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_count_items_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sổ kho. Mỗi lần tồn kho của nguyên liệu thay đổi.
CREATE TABLE `stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,               -- Mã sổ kho (tự tăng)
  `ingredient_id` int(10) unsigned NOT NULL,                      -- Nguyên liệu
  `type` enum('in','out','adjust') NOT NULL,                      -- Loại: nhập, xuất, điều chỉnh
  `quantity` decimal(12,3) NOT NULL,                              -- Số lượng thay đổi (âm khi giảm tồn)
  `ref_type` enum('purchase','order','count','manual') NOT NULL,  -- Loại chứng từ gốc: phiếu nhập, đơn hàng, phiếu kiểm kho, thao tác tay
  `ref_id` int(10) unsigned DEFAULT NULL,                         -- Mã chứng từ gốc
  `note` varchar(255) DEFAULT NULL,                               -- Ghi chú
  `staff_id` int(10) unsigned DEFAULT NULL,                       -- Nhân viên thực hiện
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),     -- Thời điểm ghi
  PRIMARY KEY (`id`),
  KEY `staff_id` (`staff_id`),
  KEY `ingredient_id` (`ingredient_id`,`created_at`),
  CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`),
  CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Yêu cầu thay đổi kho. Hàng chờ duyệt các thay đổi kho do nhân viên kho lập.
CREATE TABLE `change_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã yêu cầu thay đổi kho (tự tăng)
  `type` enum('stock_request','purchase','stock_count','supplier','ingredient','recipe') NOT NULL, -- Loại thay đổi: yêu cầu nhập, phiếu nhập, phiếu kiểm kho, nhà cung cấp, nguyên liệu, định mức
  `action` enum('create','update','delete') NOT NULL DEFAULT 'create',                  -- Thao tác: thêm, sửa, xoá
  `ref_id` int(10) unsigned DEFAULT NULL,                                               -- Mã chứng từ hoặc đối tượng bị thay đổi (NULL khi thêm mới)
  `summary` varchar(255) NOT NULL,                                                      -- Tóm tắt thay đổi
  `payload` mediumtext DEFAULT NULL,                                                    -- Dữ liệu trước và sau thay đổi (JSON)
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',            -- Trạng thái: chờ duyệt, đã duyệt, từ chối
  `requested_by` int(10) unsigned DEFAULT NULL,                                         -- Nhân viên lập yêu cầu
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),                           -- Thời điểm tạo
  `decided_by` int(10) unsigned DEFAULT NULL,                                           -- Chủ tiệm duyệt hoặc từ chối
  `decided_at` datetime DEFAULT NULL,                                                   -- Thời điểm duyệt hoặc từ chối
  `reject_reason` varchar(200) DEFAULT NULL,                                            -- Lý do từ chối
  `seen_at` datetime DEFAULT NULL,                                                      -- Thời điểm người lập xem kết quả
  PRIMARY KEY (`id`),
  KEY `decided_by` (`decided_by`),
  KEY `status` (`status`,`type`),
  KEY `requested_by` (`requested_by`,`status`),
  KEY `type` (`type`,`ref_id`),
  CONSTRAINT `change_requests_ibfk_1` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `change_requests_ibfk_2` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================================================================
-- H. CHĂM SÓC KHÁCH HÀNG VÀ NỘI DUNG
-- =====================================================================================================================

-- Đánh giá theo đơn. Một đánh giá cho cả đơn đã hoàn tất.
CREATE TABLE `order_reviews` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                  -- Mã đánh giá theo đơn (tự tăng)
  `order_id` int(10) unsigned NOT NULL,                                           -- Đơn được đánh giá (mỗi đơn một đánh giá)
  `user_id` int(10) unsigned NOT NULL,                                            -- Khách đánh giá
  `rating` tinyint(3) unsigned NOT NULL,                                          -- Số sao (1 đến 5)
  `comment` varchar(1000) DEFAULT NULL,                                           -- Nội dung nhận xét
  `status` enum('visible','pending','hidden') NOT NULL DEFAULT 'visible',         -- Trạng thái hiển thị: đang hiện, chờ xem lại, ẩn
  `banned_words` varchar(255) DEFAULT NULL,                                       -- Các từ cấm phát hiện trong nội dung
  `hidden_reason` varchar(255) DEFAULT NULL,                                      -- Lý do ẩn (khách thấy)
  `moderated_by` int(10) unsigned DEFAULT NULL,                                   -- Người kiểm duyệt
  `moderated_at` datetime DEFAULT NULL,                                           -- Thời điểm kiểm duyệt
  `is_rereview` tinyint(1) NOT NULL DEFAULT 0,                                    -- Là bản đã sửa hoặc gửi lại
  `edit_count` smallint(5) unsigned NOT NULL DEFAULT 0,                           -- Số lần sửa
  `first_submitted_at` datetime NOT NULL,                                         -- Thời điểm gửi lần đầu, mốc tính hạn sửa và đánh giá lại
  `submitted_at` datetime NOT NULL,                                               -- Thời điểm gửi bản hiện tại
  `deleted_at` datetime DEFAULT NULL,                                             -- Thời điểm khách tự xoá
  `deleted_by` int(10) unsigned DEFAULT NULL,                                     -- Người xoá
  `handle_status` enum('none','open','agreed','closed') NOT NULL DEFAULT 'none',  -- Việc xử lý của nhân viên: không cần, cần liên hệ, khách đồng ý đánh giá lại, đã đóng
  `handle_result` varchar(20) DEFAULT NULL,                                       -- Kết quả liên hệ hoặc lý do đóng
  `handle_note` varchar(500) DEFAULT NULL,                                        -- Ghi chú xử lý
  `contact_attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,                      -- Số lần liên hệ không được
  `last_contact_at` datetime DEFAULT NULL,                                        -- Lần liên hệ gần nhất
  `handled_by` int(10) unsigned DEFAULT NULL,                                     -- Nhân viên xử lý
  `handle_closed_at` datetime DEFAULT NULL,                                       -- Thời điểm đóng việc xử lý
  `rewarded_points` int(10) unsigned DEFAULT NULL,                                -- Điểm thưởng đã trao cho đánh giá
  `rewarded_at` datetime DEFAULT NULL,                                            -- Thời điểm trao thưởng
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_reviews_order` (`order_id`),
  KEY `moderated_by` (`moderated_by`),
  KEY `deleted_by` (`deleted_by`),
  KEY `handled_by` (`handled_by`),
  KEY `idx_order_reviews_queue` (`status`,`handle_status`,`deleted_at`),
  KEY `idx_order_reviews_user` (`user_id`),
  CONSTRAINT `order_reviews_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_reviews_ibfk_3` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_reviews_ibfk_4` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_reviews_ibfk_5` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dấu vết đánh giá. Mỗi thao tác trên một đánh giá theo đơn.
CREATE TABLE `order_review_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã dấu vết đánh giá (tự tăng)
  `review_id` int(10) unsigned NOT NULL,          -- Đánh giá theo đơn
  `action` varchar(20) NOT NULL,                  -- Thao tác: gửi, sửa, xoá, cho hiện, ẩn, liên hệ, thưởng, đóng…
  `rating` tinyint(3) unsigned DEFAULT NULL,      -- Số sao tại thời điểm đó
  `comment` varchar(1000) DEFAULT NULL,           -- Nhận xét tại thời điểm đó
  `note` varchar(500) DEFAULT NULL,               -- Ghi chú
  `actor_id` int(10) unsigned DEFAULT NULL,       -- Người thực hiện
  `created_at` datetime NOT NULL,                 -- Thời điểm thao tác
  PRIMARY KEY (`id`),
  KEY `actor_id` (`actor_id`),
  KEY `idx_order_review_history` (`review_id`,`id`),
  CONSTRAINT `order_review_history_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `order_reviews` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_review_history_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đánh giá theo món. Bản chiếu của đánh giá theo đơn lên từng món trong đơn.
CREATE TABLE `reviews` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã đánh giá theo món (tự tăng)
  `product_id` int(10) unsigned NOT NULL,                      -- Món được đánh giá
  `user_id` int(10) unsigned NOT NULL,                         -- Khách đánh giá
  `order_id` int(10) unsigned NOT NULL,                        -- Đơn đã mua món
  `order_review_id` int(10) unsigned DEFAULT NULL,             -- Đánh giá theo đơn gốc
  `rating` tinyint(3) unsigned NOT NULL,                       -- Số sao
  `comment` varchar(1000) DEFAULT NULL,                        -- Nội dung nhận xét
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,                  -- Đang hiển thị ở trang món hay không
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm tạo
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review` (`product_id`,`user_id`,`order_id`),
  KEY `user_id` (`user_id`),
  KEY `order_id` (`order_id`),
  KEY `idx_reviews_order_review` (`order_review_id`),
  CONSTRAINT `fk_reviews_order_review` FOREIGN KEY (`order_review_id`) REFERENCES `order_reviews` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sự cố. Phiếu sự cố liên quan tới đơn hàng hoặc tiền.
CREATE TABLE `incidents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                                        -- Mã sự cố (tự tăng)
  `code` varchar(20) NOT NULL,                                                          -- Mã sự cố, không trùng
  `order_id` int(10) unsigned DEFAULT NULL,                                             -- Đơn liên quan (tối đa một đơn)
  `user_id` int(10) unsigned DEFAULT NULL,                                              -- Tài khoản của khách
  `contact_name` varchar(100) DEFAULT NULL,                                             -- Tên người liên hệ khi đơn không gắn tài khoản
  `contact_phone` varchar(15) DEFAULT NULL,                                             -- Số điện thoại người liên hệ
  `contact_email` varchar(150) DEFAULT NULL,                                            -- Email người liên hệ
  `type` varchar(20) NOT NULL,                                                          -- Loại: giao thất bại, sai thiếu món, món lỗi, tiền về cho đơn đã huỷ, lệch tiền COD
  `source` varchar(20) NOT NULL DEFAULT 'staff',                                        -- Nơi biết sự cố: tin liên hệ, điện thoại, tại quầy, nhân viên, hệ thống
  `description` text NOT NULL,                                                          -- Mô tả sự cố
  `status` enum('new','processing','awaiting_transfer','resolved','rejected') NOT NULL DEFAULT 'new', -- Trạng thái: mới, đang xử lý, chờ chuyển tiền, đã giải quyết, từ chối
  `cause` varchar(500) DEFAULT NULL,                                                    -- Nguyên nhân xác định khi kiểm tra
  `fault` varchar(20) DEFAULT NULL,                                                     -- Bên chịu lỗi: khách, tiệm, người giao, sàn, chưa rõ
  `pending_action` enum('none','redelivery','replacement') NOT NULL DEFAULT 'none',     -- Việc khắc phục đang dở: không có, đang giao lại, đang giao bù
  `conclusion` varchar(1000) DEFAULT NULL,                                              -- Kết luận xử lý
  `reject_reason` varchar(500) DEFAULT NULL,                                            -- Lý do từ chối
  `contact_id` int(10) unsigned DEFAULT NULL,                                           -- Tin liên hệ dẫn tới sự cố
  `bank_transaction_id` int(10) unsigned DEFAULT NULL,                                  -- Giao dịch tiền vào liên quan
  `cod_handover_id` int(10) unsigned DEFAULT NULL,                                      -- Phiếu bàn giao COD liên quan
  `dedupe_key` varchar(100) DEFAULT NULL,                                               -- Khoá chống mở trùng của sự cố do hệ thống tự mở
  `created_by` int(10) unsigned DEFAULT NULL,                                           -- Người mở sự cố
  `created_at` datetime NOT NULL,                                                       -- Thời điểm tạo
  `verified_by` int(10) unsigned DEFAULT NULL,                                          -- Người kiểm tra
  `verified_at` datetime DEFAULT NULL,                                                  -- Thời điểm kiểm tra
  `closed_by` int(10) unsigned DEFAULT NULL,                                            -- Người đóng sự cố
  `closed_at` datetime DEFAULT NULL,                                                    -- Thời điểm đóng
  `updated_at` datetime NOT NULL,                                                       -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_incidents_code` (`code`),
  UNIQUE KEY `uq_incidents_dedupe` (`dedupe_key`),
  KEY `created_by` (`created_by`),
  KEY `verified_by` (`verified_by`),
  KEY `closed_by` (`closed_by`),
  KEY `idx_incidents_status` (`status`,`created_at`),
  KEY `idx_incidents_order` (`order_id`,`type`,`status`),
  KEY `idx_incidents_user` (`user_id`,`created_at`),
  CONSTRAINT `incidents_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `incidents_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incidents_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incidents_ibfk_4` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incidents_ibfk_5` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Diễn biến sự cố. Từng bước xử lý của một sự cố.
CREATE TABLE `incident_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã diễn biến sự cố (tự tăng)
  `incident_id` int(10) unsigned NOT NULL,        -- Sự cố
  `type` varchar(20) NOT NULL,                    -- Loại diễn biến: mở, ghi chú, kiểm tra, từ chối, khắc phục, hoàn tiền, đóng…
  `note` varchar(1000) NOT NULL,                  -- Nội dung diễn biến
  `is_public` tinyint(1) NOT NULL DEFAULT 0,      -- Khách có thấy diễn biến này hay không
  `actor_id` int(10) unsigned DEFAULT NULL,       -- Người thực hiện
  `created_at` datetime NOT NULL,                 -- Thời điểm ghi
  PRIMARY KEY (`id`),
  KEY `actor_id` (`actor_id`),
  KEY `idx_incident_events` (`incident_id`,`id`),
  CONSTRAINT `incident_events_ibfk_1` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `incident_events_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Liên hệ. Tin khách gửi qua biểu mẫu liên hệ.
CREATE TABLE `contacts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,               -- Mã liên hệ (tự tăng)
  `user_id` int(10) unsigned DEFAULT NULL,                     -- Tài khoản của người gửi (nếu đã đăng nhập)
  `name` varchar(100) NOT NULL,                                -- Tên người gửi
  `email` varchar(150) NOT NULL,                               -- Email người gửi
  `phone` varchar(15) DEFAULT NULL,                            -- Số điện thoại người gửi
  `order_code` varchar(20) DEFAULT NULL,                       -- Mã đơn khách nhắc tới
  `message` text NOT NULL,                                     -- Nội dung tin
  `status` enum('new','handled') NOT NULL DEFAULT 'new',       -- Trạng thái: mới, đã xử lý
  `handled_by` int(10) unsigned DEFAULT NULL,                  -- Nhân viên xử lý
  `handled_at` datetime DEFAULT NULL,                          -- Thời điểm xử lý
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm gửi
  PRIMARY KEY (`id`),
  KEY `idx_contacts_status` (`status`,`created_at`),
  KEY `idx_contacts_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email chăm sóc khách. Lịch sử thư nhân viên gửi cho khách và bản nháp khi gửi lỗi.
CREATE TABLE `customer_emails` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,           -- Mã email chăm sóc khách (tự tăng)
  `source` varchar(20) NOT NULL,                           -- Nơi bấm trả lời: tin liên hệ, đơn, khách, đánh giá, sự cố
  `source_id` int(10) unsigned NOT NULL,                   -- Mã đối tượng ở nơi bấm trả lời
  `contact_id` int(10) unsigned DEFAULT NULL,              -- Tin liên hệ liên quan
  `order_id` int(10) unsigned DEFAULT NULL,                -- Đơn liên quan
  `user_id` int(10) unsigned DEFAULT NULL,                 -- Khách liên quan
  `incident_id` int(10) unsigned DEFAULT NULL,             -- Sự cố liên quan
  `to_email` varchar(150) NOT NULL,                        -- Email người nhận
  `to_name` varchar(100) NOT NULL DEFAULT '',              -- Tên người nhận
  `subject` varchar(150) NOT NULL,                         -- Tiêu đề thư
  `body` text NOT NULL,                                    -- Nội dung thư
  `status` enum('sent','draft') NOT NULL DEFAULT 'draft',  -- Trạng thái: đã gửi hoặc bản nháp
  `error` varchar(500) DEFAULT NULL,                       -- Lỗi khi gửi
  `staff_id` int(10) unsigned DEFAULT NULL,                -- Nhân viên gửi
  `created_at` datetime NOT NULL,                          -- Thời điểm tạo
  `sent_at` datetime DEFAULT NULL,                         -- Thời điểm gửi
  PRIMARY KEY (`id`),
  KEY `idx_customer_emails_source` (`source`,`source_id`),
  KEY `idx_customer_emails_contact` (`contact_id`),
  KEY `idx_customer_emails_order` (`order_id`),
  KEY `idx_customer_emails_user` (`user_id`),
  KEY `idx_customer_emails_incident` (`incident_id`),
  KEY `idx_customer_emails_staff` (`staff_id`,`created_at`),
  CONSTRAINT `customer_emails_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bài viết. Bài viết tin tức, khuyến mãi của tiệm.
CREATE TABLE `posts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                 -- Mã bài viết (tự tăng)
  `category` varchar(50) NOT NULL,                               -- Chuyên mục
  `title` varchar(200) NOT NULL,                                 -- Tiêu đề
  `slug` varchar(220) NOT NULL,                                  -- Tên rút gọn dùng trên URL, không trùng
  `thumbnail_url` varchar(500) DEFAULT NULL,                     -- Đường dẫn ảnh đại diện
  `excerpt` varchar(500) DEFAULT NULL,                           -- Tóm tắt
  `content` mediumtext DEFAULT NULL,                             -- Nội dung bài viết
  `author_id` int(10) unsigned DEFAULT NULL,                     -- Người viết
  `is_published` tinyint(1) NOT NULL DEFAULT 1,                  -- Đã đăng hay còn nháp
  `published_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm đăng
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `author_id` (`author_id`),
  CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bình luận bài viết. Bình luận của khách dưới bài viết.
CREATE TABLE `post_comments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,                           -- Mã bình luận bài viết (tự tăng)
  `post_id` int(10) unsigned NOT NULL,                                     -- Bài viết
  `user_id` int(10) unsigned NOT NULL,                                     -- Khách bình luận
  `content` varchar(1000) NOT NULL,                                        -- Nội dung bình luận
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,                              -- Đang hiển thị hay không
  `status` enum('visible','pending','hidden') NOT NULL DEFAULT 'visible',  -- Trạng thái kiểm duyệt: đang hiện, chờ xem lại, ẩn
  `banned_words` varchar(255) DEFAULT NULL,                                -- Các từ cấm phát hiện trong nội dung
  `hidden_reason` varchar(255) DEFAULT NULL,                               -- Lý do ẩn (khách thấy)
  `moderated_by` int(10) unsigned DEFAULT NULL,                            -- Người kiểm duyệt
  `moderated_at` datetime DEFAULT NULL,                                    -- Thời điểm kiểm duyệt
  `edit_count` tinyint(3) unsigned NOT NULL DEFAULT 0,                     -- Số lần sửa
  `edited_at` datetime DEFAULT NULL,                                       -- Thời điểm sửa gần nhất
  `deleted_at` datetime DEFAULT NULL,                                      -- Thời điểm xoá (NULL: chưa xoá)
  `deleted_by` int(10) unsigned DEFAULT NULL,                              -- Người xoá
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),              -- Thời điểm gửi
  PRIMARY KEY (`id`),
  KEY `post_id` (`post_id`),
  KEY `idx_post_comments_user_time` (`user_id`,`created_at`),
  KEY `idx_post_comments_status` (`status`,`deleted_at`),
  CONSTRAINT `post_comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `post_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trả lời bình luận. Câu trả lời của tiệm cho một bình luận.
CREATE TABLE `post_comment_replies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã trả lời bình luận (tự tăng)
  `comment_id` int(10) unsigned NOT NULL,         -- Bình luận được trả lời
  `staff_id` int(10) unsigned DEFAULT NULL,       -- Nhân viên trả lời
  `content` varchar(1000) NOT NULL,               -- Nội dung trả lời
  `created_at` datetime NOT NULL,                 -- Thời điểm tạo
  `updated_at` datetime DEFAULT NULL,             -- Thời điểm cập nhật gần nhất
  `deleted_at` datetime DEFAULT NULL,             -- Thời điểm xoá (NULL: chưa xoá)
  `deleted_by` int(10) unsigned DEFAULT NULL,     -- Người xoá
  PRIMARY KEY (`id`),
  KEY `staff_id` (`staff_id`),
  KEY `deleted_by` (`deleted_by`),
  KEY `idx_post_comment_replies` (`comment_id`,`deleted_at`),
  CONSTRAINT `post_comment_replies_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `post_comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `post_comment_replies_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `post_comment_replies_ibfk_3` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dấu vết bình luận. Mỗi thao tác sửa, xoá, duyệt trên bình luận.
CREATE TABLE `post_comment_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã dấu vết bình luận (tự tăng)
  `comment_id` int(10) unsigned NOT NULL,         -- Bình luận
  `action` varchar(20) NOT NULL,                  -- Thao tác: tạo, sửa, xoá, cho hiện, ẩn, trả lời…
  `content` varchar(1000) DEFAULT NULL,           -- Nội dung tại thời điểm đó
  `note` varchar(255) DEFAULT NULL,               -- Ghi chú
  `actor_id` int(10) unsigned DEFAULT NULL,       -- Người thực hiện
  `created_at` datetime NOT NULL,                 -- Thời điểm thao tác
  PRIMARY KEY (`id`),
  KEY `actor_id` (`actor_id`),
  KEY `idx_post_comment_history` (`comment_id`,`id`),
  CONSTRAINT `post_comment_history_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `post_comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `post_comment_history_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Banner. Ảnh quảng bá ở trang chủ.
CREATE TABLE `banners` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,  -- Mã banner (tự tăng)
  `type` enum('slide','popup') NOT NULL,          -- Loại: ảnh trượt hoặc cửa sổ nổi
  `title` varchar(150) DEFAULT NULL,              -- Tiêu đề
  `image_url` varchar(500) NOT NULL,              -- Đường dẫn ảnh
  `link` varchar(255) DEFAULT NULL,               -- Đường dẫn mở khi bấm
  `sort_order` int(11) NOT NULL DEFAULT 0,        -- Thứ tự hiển thị
  `is_active` tinyint(1) NOT NULL DEFAULT 1,      -- Đang áp dụng (1) hay tạm tắt (0)
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trang thông tin. Nội dung trang chính sách, hướng dẫn do chủ tiệm sửa.
CREATE TABLE `content_pages` (
  `page_key` varchar(60) NOT NULL,                                                      -- Khoá của trang, là đường dẫn công khai (ví dụ chinh-sach/thanh-toan)
  `title` varchar(150) DEFAULT NULL,                                                    -- Tiêu đề trang (NULL: dùng tiêu đề mặc định)
  `meta_description` varchar(300) DEFAULT NULL,                                         -- Mô tả cho công cụ tìm kiếm
  `body` mediumtext DEFAULT NULL,                                                       -- Nội dung HTML đã lọc an toàn
  `updated_by` int(10) unsigned DEFAULT NULL,                                           -- Người cập nhật gần nhất
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(), -- Thời điểm cập nhật gần nhất
  PRIMARY KEY (`page_key`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `content_pages_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================================================================
-- I. QUẢN TRỊ VÀ BẢO MẬT
-- =====================================================================================================================

-- Nhật ký thao tác. Thao tác của người dùng nội bộ trên hệ thống.
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,            -- Mã nhật ký thao tác (tự tăng)
  `user_id` int(10) unsigned DEFAULT NULL,                     -- Người thực hiện
  `action` varchar(50) NOT NULL,                               -- Hành động
  `entity` varchar(50) DEFAULT NULL,                           -- Loại đối tượng bị tác động
  `entity_id` int(10) unsigned DEFAULT NULL,                   -- Mã đối tượng bị tác động
  `detail` varchar(500) DEFAULT NULL,                          -- Chi tiết
  `ip` varchar(45) DEFAULT NULL,                               -- Địa chỉ IP
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm thực hiện
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cấu hình. Cấu hình dạng khoá và giá trị.
CREATE TABLE `settings` (
  `key` varchar(50) NOT NULL,  -- Tên tham số
  `value` text DEFAULT NULL,   -- Giá trị tham số
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Khoá API. Khoá cấp cho ứng dụng ngoài gọi API.
CREATE TABLE `api_keys` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,          -- Mã khoá API (tự tăng)
  `name` varchar(100) NOT NULL,                           -- Tên ứng dụng được cấp
  `scope` enum('menu','orders') NOT NULL DEFAULT 'menu',  -- Quyền của khoá: chỉ đọc thực đơn, hoặc đọc thực đơn và đơn hàng
  `key_hash` char(64) NOT NULL,                           -- Bản băm SHA-256 của khoá
  `created_by` int(10) unsigned DEFAULT NULL,             -- Người cấp
  `created_at` datetime NOT NULL,                         -- Thời điểm cấp
  `expires_at` datetime NOT NULL,                         -- Thời điểm hết hạn
  `last_used_at` datetime DEFAULT NULL,                   -- Lần gần nhất khoá được dùng
  `revoked_at` datetime DEFAULT NULL,                     -- Thời điểm thu hồi (NULL: chưa thu hồi)
  `revoked_by` int(10) unsigned DEFAULT NULL,             -- Người thu hồi
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_api_keys_hash` (`key_hash`),
  KEY `created_by` (`created_by`),
  KEY `revoked_by` (`revoked_by`),
  CONSTRAINT `api_keys_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `api_keys_ibfk_2` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Thông báo. Thông báo gửi tới người dùng nội bộ.
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,            -- Mã thông báo (tự tăng)
  `user_id` int(10) unsigned NOT NULL,                         -- Người nhận
  `type` varchar(60) NOT NULL,                                 -- Loại thông báo
  `title` varchar(150) NOT NULL,                               -- Tiêu đề
  `body` varchar(500) NOT NULL DEFAULT '',                     -- Nội dung ngắn
  `link` varchar(255) DEFAULT NULL,                            -- Đường dẫn nội bộ mở khi bấm
  `read_at` datetime DEFAULT NULL,                             -- Thời điểm đọc (NULL: chưa đọc)
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm tạo
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`,`read_at`,`id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Thư chờ gửi. Thư chờ gửi, tách khỏi giao dịch chính.
CREATE TABLE `mail_queue` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,                                     -- Mã thư chờ gửi (tự tăng)
  `type` varchar(40) NOT NULL,                                                          -- Loại thư: biên nhận thanh toán, đổi trạng thái đơn, thư dựng sẵn
  `dedupe_key` varchar(100) DEFAULT NULL,                                               -- Khoá chống xếp trùng
  `order_id` int(10) unsigned DEFAULT NULL,                                             -- Đơn liên quan
  `payload` text DEFAULT NULL,                                                          -- Dữ liệu của thư (JSON)
  `status` enum('pending','sending','sent','failed','skipped') NOT NULL DEFAULT 'pending', -- Trạng thái: chờ gửi, đang gửi, đã gửi, lỗi, bỏ qua
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,                                    -- Số lần đã thử gửi
  `last_error` varchar(500) DEFAULT NULL,                                               -- Lỗi gần nhất
  `created_at` datetime NOT NULL,                                                       -- Thời điểm xếp hàng
  `processed_at` datetime DEFAULT NULL,                                                 -- Thời điểm xử lý
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mail_queue_dedupe` (`dedupe_key`),
  KEY `status` (`status`,`id`),
  KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sổ phiên bản lược đồ. Bảng kỹ thuật ghi các tệp migration đã chạy.
CREATE TABLE `schema_migrations` (
  `filename` varchar(190) NOT NULL,                            -- Tên tệp migration
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),  -- Thời điểm chạy
  PRIMARY KEY (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================================================================
-- PHẦN 2. DỮ LIỆU DANH MỤC HỆ THỐNG CẦN ĐỂ CHẠY
-- =====================================================================================================================

INSERT INTO `tags` (`id`, `name`, `slug`, `sort_order`, `source`) VALUES
  (1, 'Bán chạy', 'ban-chay', 3, 'manual'),
  (2, 'Món mới', 'mon-moi', 2, 'manual'),
  (5, 'Combo', 'combo', 1, 'combo');

INSERT INTO `sales_channels` (`id`, `code`, `name`, `type`, `commission_rate`, `is_active`) VALUES
  (1, 'web', 'Website', 'own', 0.00, 1),
  (2, 'store', 'Tại quầy', 'own', 0.00, 1),
  (3, 'shopeefood', 'ShopeeFood', 'platform', 0.00, 1),
  (4, 'grabfood', 'GrabFood', 'platform', 0.00, 1),
  (5, 'xanhsm', 'Xanh SM', 'platform', 0.00, 1);

INSERT INTO `delivery_zones` (`id`, `name`, `shipping_fee`, `is_active`) VALUES
  (1, 'Đống Đa', 0, 1),
  (2, 'Hoàn Kiếm', 0, 1),
  (3, 'Hai Bà Trưng', 0, 1);

INSERT INTO `membership_tiers` (`id`, `name`, `min_spent`, `discount_percent`, `max_discount`) VALUES
  (1, 'Thành viên', 0, 0, NULL);

-- =====================================================================================================================
-- PHẦN 3. DỮ LIỆU BAN ĐẦU CỦA TIỆM: thực đơn, mã giảm giá và khuyến mãi, banner, tin tức.
-- Ảnh của món, banner và bài viết nằm trong public/uploads (không thuộc Git; xem README mục "Ảnh và Cloudinary").
-- Mã giảm giá và khuyến mãi có hiệu lực tới hết 31/12/2026; sau đó chủ tiệm gia hạn hoặc tạo mới trong trang quản trị.
-- =====================================================================================================================

INSERT INTO `categories` (`id`, `parent_id`, `name`, `slug`, `image_url`, `sort_order`, `is_active`) VALUES
  (1, NULL, 'Mì Cay', 'micay', NULL, 2, 1),
  (2, NULL, 'Mì Trộn', 'mitron', NULL, 1, 1),
  (3, NULL, 'Ăn Vặt', 'anvat', NULL, 3, 1),
  (4, NULL, 'Ăn Kèm', 'ankem', NULL, 4, 1),
  (5, NULL, 'Nước Uống', 'douong', NULL, 5, 1);

INSERT INTO `products` (`id`, `sku`, `category_id`, `name`, `slug`, `description`, `price`, `price_old`, `image_url`, `image_public_id`, `is_combo`, `status`, `portion_left`, `sold_count`, `rating_avg`, `rating_count`) VALUES
  (1, 'MC001', 1, 'Mì cay hải sản', 'mi-cay-hai-san-1', 'Mì cay với tôm, mực, chả cá và rau nấm tươi ngon', 52650, 58500, '/uploads/products/micay/1.png', NULL, 0, 'available', NULL, 1200, 0.0, 0),
  (2, 'MC002', 1, 'Mì cay kim chi ba chỉ bò', 'mi-cay-kim-chi-ba-chi-bo-2', 'Mì, ba chỉ bò, viên rau củ, rau, nấm', 52650, 58500, '/uploads/products/micay/2.png', NULL, 0, 'available', NULL, 1500, 0.0, 0),
  (3, 'MC003', 1, 'Mì cay đùi gà', 'mi-cay-dui-ga-3', 'Mì cay với đùi gà mềm ngọt, nấm và rau cải', 56250, 62500, '/uploads/products/micay/3.png', NULL, 0, 'available', NULL, 800, 0.0, 0),
  (4, 'MC004', 1, 'Mì cay kim chi thập cẩm', 'mi-cay-kim-chi-thap-cam-4', 'Mì, ba chỉ bò, sườn sụn, xúc xích, viên rau củ, rau, nấm', 56250, 62500, '/uploads/products/micay/4.png', NULL, 0, 'available', NULL, 2000, 0.0, 0),
  (5, 'MC005', 1, 'Mì cay kim chi sườn sụn', 'mi-cay-kim-chi-suon-sun-5', 'Mì, sườn sụn, viên rau củ, rau, nấm', 52650, 58500, '/uploads/products/micay/5.png', NULL, 0, 'available', NULL, 900, 0.0, 0),
  (6, 'MC006', 1, 'Mì cay kim chi xúc xích', 'mi-cay-kim-chi-xuc-xich-6', 'Mì, xúc xích, viên rau củ, rau, nấm', 49050, 54500, '/uploads/products/micay/6.png', NULL, 0, 'available', NULL, 600, 0.0, 0),
  (7, 'MC007', 1, 'Mì cay Chay Thanh tịnh', 'mi-cay-chay-thanh-tinh-7', 'Mì cay chay gồm các topping toàn rau như: súp lơ, bắp cải tím, nấm kim châm, nấm đùi gà và kim chi', 45450, 50500, '/uploads/products/micay/7.png', NULL, 0, 'available', NULL, 300, 0.0, 0),
  (8, 'MC008', 1, 'Mì cay Chay Nấm', 'mi-cay-chay-nam-8', 'Mì cay chay với các loại nấm tươi ngon bổ dưỡng', 43650, 48500, '/uploads/products/micay/8.png', NULL, 0, 'available', NULL, 250, 0.0, 0),
  (9, 'MC009', 1, 'Mì cay Chay kim chi', 'mi-cay-chay-kim-chi-9', 'Mì cay chay với các loại nấm tươi ngon bổ dưỡng', 32850, 36500, '/uploads/products/micay/9.png', NULL, 0, 'available', NULL, 250, 0.0, 0),
  (20, 'MT001', 2, 'Mì trộn ngon nhất thế giới', 'mi-tron-ngon-nhat-the-gioi-20', 'Món mì trộn đặc biệt với công thức sốt độc quyền siêu ngon', 37350, 41500, '/uploads/products/mitron/20.png', NULL, 0, 'available', NULL, 3000, 0.0, 0),
  (21, 'MT002', 2, 'Mì trộn rau củ', 'mi-tron-rau-cu-21', 'Món mì trộn đặc biệt với công thức sốt độc quyền siêu ngon', 26550, 29500, '/uploads/products/mitron/20.png', NULL, 0, 'available', NULL, 3000, 0.0, 0),
  (22, 'MT003', 2, 'Mì trộn thập cẩm nhiều mì', 'mi-tron-thap-cam-nhieu-mi-22', 'Mì trộn đầy đủ topping xúc xích, bò viên, tôm viên, rau củ', 37800, 42000, '/uploads/products/mitron/23.png', NULL, 0, 'available', NULL, 1800, 0.0, 0),
  (23, 'MT004', 2, 'Mì trộn thập cẩm', 'mi-tron-thap-cam-23', 'Mì trộn đầy đủ topping xúc xích, bò viên, tôm viên, rau củ', 32400, 36000, '/uploads/products/mitron/23.png', NULL, 0, 'available', NULL, 1800, 0.0, 0),
  (24, 'MT005', 2, 'Mì trộn tôm viên', 'mi-tron-tom-vien-24', 'Mì trộn bò viên dai giòn', 28350, 31500, '/uploads/products/mitron/25.png', NULL, 0, 'available', NULL, 600, 0.0, 0),
  (25, 'MT006', 2, 'Mì trộn bò viên', 'mi-tron-bo-vien-25', 'Mì trộn bò viên dai giòn', 28350, 31500, '/uploads/products/mitron/25.png', NULL, 0, 'available', NULL, 600, 0.0, 0),
  (26, 'MT007', 2, 'Mì trộn thập cẩm bò khô', 'mi-tron-thap-cam-bo-kho-26', 'Mì trộn thập cẩm thêm bò khô cay xé sợi', 34650, 38501, '/uploads/products/mitron/26.png', NULL, 0, 'available', NULL, 950, 0.0, 0),
  (27, 'MT008', 2, 'Mì Việt Nam trộn chua cay sườn sụn', 'mi-viet-nam-tron-chua-cay-suon-sun-27', 'Mì tôm Việt Nam trộn sốt chua cay và sườn sụn', 32850, 36500, '/uploads/products/mitron/27.png', NULL, 0, 'available', NULL, 800, 0.0, 0),
  (28, 'MT009', 2, 'Mì Việt Nam trộn tóp mỡ chua cay', 'mi-viet-nam-tron-top-mo-chua-cay-28', 'Mì VN, tóp mỡ, rau củ, sốt chua cay', 31950, 35500, '/uploads/products/mitron/28.png', NULL, 0, 'available', NULL, 850, 0.0, 0),
  (29, 'MT010', 2, 'Mì trộn trứng cút xúc xích', 'mi-tron-trung-cut-xuc-xich-29', 'Mì VN, tóp mỡ, rau củ, sốt chua cay', 31950, 35500, '/uploads/products/mitron/28.png', NULL, 0, 'available', NULL, 850, 0.0, 0),
  (30, 'MT011', 2, 'Mì trộn thịt bằm', 'mi-tron-thit-bam-30', 'Mì VN, tóp mỡ, rau củ, sốt chua cay', 32850, 36500, '/uploads/products/mitron/28.png', NULL, 0, 'available', NULL, 850, 0.0, 0),
  (42, 'AV001', 3, 'Khoai lang kén', 'khoai-lang-ken-42', 'Khoai lang kén thơm ngon béo ngậy', 31500, 35000, '/uploads/products/anvat/42.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (43, 'AV002', 3, 'Cá viên chiên kiểu Sài Gòn', 'ca-vien-chien-kieu-sai-gon-43', 'Viên rau củ, tôm viên, bò viên, mực xoắn, tôm surimi, đậu hũ phô mai, đậu bắp, tỏi ớt, sốt', 46800, 52000, '/uploads/products/anvat/43.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (44, 'AV003', 3, 'Xúc xích chiên', 'xuc-xich-chien-44', 'Thơm lừng, giòn tan! Lớp vỏ ngoài được chiên và nướng vàng ươm', 10800, 12000, '/uploads/products/anvat/44.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (45, 'AV004', 3, 'Đậu hũ phô mai chiên', 'dau-hu-pho-mai-chien-45', 'Vỏ ngoài giòn tan, bên trong tan chảy. Đậu hũ mềm mịn kết hợp với phô mai béo ngậy', 6300, 7000, '/uploads/products/anvat/45.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (46, 'AV005', 3, 'Dồi sụn', 'doi-sun-46', 'Vỏ ngoài giòn tan, bên trong là nhân thịt thơm lừng, xen lẫn sụn non giòn rụm', 18000, 20000, '/uploads/products/anvat/46.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (47, 'AV006', 3, 'Kim bắp', 'kim-bap-47', 'Cuộn trong lá rong biển giòn dai, ôm trọn nhân trứng, rau củ và thịt tươi ngon', 27000, 30000, '/uploads/products/anvat/47.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (48, 'AV007', 3, 'Bánh tráng nướng', 'banh-trang-nuong-48', 'Bùng nổ vị giác với lớp vỏ giòn tan rụm trong miệng, quyện cùng vị thơm lừng của trứng, hành lá, và ruốc', 21600, 27000, '/uploads/products/anvat/48.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (49, 'AV008', 3, 'Khô gà lá chanh', 'kho-ga-la-chanh-49', 'Thịt gà tươi mềm tẩm ướp đậm đà, kết hợp hoàn hảo với hương thơm nồng nàn đặc trưng của lá chanh sấy giòn', 30000, 37500, '/uploads/products/anvat/49.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (50, 'AV009', 3, 'Ba chỉ bò xào', 'ba-chi-bo-xao-50', 'Thịt ba chỉ bò mềm tan thấm đẫm gia vị, xào cùng hành tây, rau củ giòn ngọt', 54000, 67500, '/uploads/products/anvat/50.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (51, 'AV010', 3, 'Sườn sụn heo rang muối', 'suon-sun-heo-rang-muoi-51', 'Sườn sụn giòn rụm bọc ngoài lớp bột vàng óng, thấm đều vị mặn mặn, cay cay đặc trưng của muối rang', 66000, 82500, '/uploads/products/anvat/51.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (52, 'AV011', 3, 'Ngô chiên', 'ngo-chien-52', 'Được chiên vàng ruộm cùng lớp bột giòn tan, phủ bên ngoài là hương thơm lừng của bơ và vị mặn ngọt hài hòa', 36000, 45000, '/uploads/products/anvat/52.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (53, 'AV012', 3, 'Bò khô', 'bo-kho-53', 'Bò khô cay, thơm lừng hấp dẫn', 90000, 112500, '/uploads/products/anvat/53.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (54, 'AV013', 3, 'Khô heo cháy tỏi', 'kho-heo-chay-toi-54', 'Thịt heo khô mềm, dai vừa phải, quyện cùng tỏi phi vàng giòn thơm lừng và vị cay nhẹ', 30000, 37500, '/uploads/products/anvat/54.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (55, 'AV014', 3, 'Tóp mỡ', 'top-mo-55', '200g Tóp mỡ giòn tan vừa phải, rang cùng nước mắm ớt tỏi đậm đà, mang lại hương vị mặn ngọt, cay the khó cưỡng', 114000, 142500, '/uploads/products/anvat/55.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (56, 'AV015', 3, 'Lạp Xưởng nướng đá', 'lap-xuong-nuong-da-56', 'Lạp xưởng nướng đá nóng hổi, vỏ ngoài giòn dai, bên trong thịt mềm ngọt đậm đà', 14400, 18000, '/uploads/products/anvat/56.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (57, 'AV016', 3, 'Bánh mì que', 'banh-mi-que-57', 'Lớp pate thơm béo và chút tương ớt cay nhẹ, món ăn vặt nhỏ gọn nhưng gây nghiện', 6000, 7500, '/uploads/products/anvat/57.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (58, 'AV017', 3, 'Chân gà rút xương sốt thái', 'chan-ga-rut-xuong-sot-thai-58', 'Chân gà dai ngon hòa quyện trong lớp sốt Thái cay nồng, chua ngọt đậm đà', 66000, 82500, '/uploads/products/anvat/58.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (59, 'AV018', 3, 'Bánh tráng nướng', 'banh-trang-nuong-59', 'Bánh tráng mềm dẻo nướng nóng hổi cùng pate, ruốc, rau củ và nước sốt đặc biệt ', 36000, 45000, '/uploads/products/anvat/59.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (60, 'AV019', 3, 'Hồ lô chiên', 'ho-lo-chien-60', '3 viên hồ lô tròn xinh, được chiên vàng rụm với hương thơm lôi cuốn, mang đến vị ngọt béo của nhân thịt đậm đà', 9000, 10000, '/uploads/products/anvat/60.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (61, 'AV020', 3, 'Trứng cút', 'trung-cut-61', '3 viên trứng cút nóng hổi, được chế biến đơn giản nhưng hấp dẫn', 9000, 10000, '/uploads/products/anvat/61.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (62, 'AV021', 3, 'Mực xoắn chiên', 'muc-xoan-chien-62', '3 viên mực được cắt xoắn điệu nghệ, chiên ngập dầu đến độ vàng rụm', 9000, 10000, '/uploads/products/anvat/62.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (63, 'AV022', 3, 'Viên phô mai trứng cá', 'vien-pho-mai-trung-ca-63', 'Vỏ ngoài giòn rụm, bên trong là sự hòa quyện hoàn hảo của cá tươi, trứng cá mặn mà, và lớp phô mai tan chảy', 5400, 6000, '/uploads/products/anvat/63.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (64, 'AV023', 3, 'Viên phô mai trứng muối', 'vien-pho-mai-trung-muoi-64', 'Vỏ ngoài giòn rụm, bên trong là sự hòa quyện hoàn hảo của trứng muối và lớp phô mai tan chảy', 5400, 6000, '/uploads/products/anvat/64.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (65, 'AV024', 3, 'Tôm surimi chiên', 'tom-surimi-chien-65', '3 viên tôm surimi chiên giòn rụm', 10800, 12000, '/uploads/products/anvat/65.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (66, 'AV025', 3, 'Sủi cảo chiên', 'sui-cao-chien-66', 'Vỏ ngoài giòn ngon,  bên trong nhân thịt đầy đặn, đậm đà', 36000, 4000, '/uploads/products/anvat/66.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (67, 'AV026', 3, 'Rau củ', 'rau-cu-67', 'Mang đến vị ngọt tự nhiên, giúp bạn không cảm thấy ngán khi thưởng thức đồ ăn vặt với những loại rau củ cơ bản nhưng dinh dưỡng, hợp vị ', 4500, 5000, '/uploads/products/anvat/67.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (68, 'AV027', 3, 'Xúc xích cocktail chiên', 'xuc-xich-cocktail-chien-68', 'Xích cocktail chiên giòn rụm', 5400, 6000, '/uploads/products/anvat/68.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (69, 'AV028', 3, 'Viên rau củ', 'vien-rau-cu-69', 'Được chiên giòn rụm bên ngoài, mềm ngọt bên trong, mang đến công thức ăn vặt healthy và thú vị', 2700, 3000, '/uploads/products/anvat/69.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (70, 'AV029', 3, 'Thịt băm', 'thit-bam-70', 'Được tẩm ướp theo công thức đặc biệt với sốt đậm đà, mang đến vị ngon béo ngậy', 13500, 15000, '/uploads/products/anvat/70.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (71, 'AV030', 3, 'Bò viên', 'bo-vien-71', 'Được chiên giòn rụm bên ngoài, mềm ngọt bên trong', 2700, 3000, '/uploads/products/anvat/71.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (72, 'AV031', 3, 'Tôm viên', 'tom-vien-72', 'Được chiên giòn rụm bên ngoài, mềm ngọt bên trong', 2700, 3000, '/uploads/products/anvat/72.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (73, 'AV032', 3, 'Gà xiên que', 'ga-xien-que-73', 'Thịt gà tươi ngon, được tẩm ướp đậm đà theo công thức bí truyền, sau đó được nướng vàng ruộm, thơm lừng', 10800, 12000, '/uploads/products/anvat/73.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (74, 'AV033', 3, 'Lạp xưởng', 'lap-xuong-74', 'Từng miếng lạp xưởng được chiên, nướng khéo léo, béo ngậy vừa phải, với công thức hương vị mặn ngọt hài hòa', 18000, 20000, '/uploads/products/anvat/74.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (75, 'AV034', 3, 'Khô gà lá chanh', 'kho-ga-la-chanh-75', 'Thịt gà tươi mềm tẩm ướp đậm đà, kết hợp hoàn hảo với hương thơm nồng nàn đặc trưng của lá chanh sấy giòn, tạo nên vị cay mặn ngọt khó quên, ăn mãi không ngừng!', 31500, 35000, '/uploads/products/anvat/75.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (76, 'AV035', 3, 'Combo ăn vặt thập cẩm', 'combo-an-vat-thap-cam-76', 'Bao gồm: khoai tây chiên, gà popcorn, gà donut, viên phô mai hải sản, khoai tây chiên, nem chua rán, đậu hũ phô mai, tôm su, sủi cảo, mực xoắn, xx cocktail, hồ lô, viên rau củ, tôm viên, bò viên, đậu bắp', 81000, 90000, '/uploads/products/anvat/76.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (77, 'AV036', 3, 'Kim chi', 'kim-chi-77', 'Thơm ngon nhà làm, điểm 10 chất lượng', 13500, 15000, '/uploads/products/anvat/76.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (120, 'NU001', 5, 'Coca', 'coca-120', 'Vị gas mát lạnh, ngọt ngào vừa phải, hoàn hảo để giải nhiệt', 13500, 15000, '/uploads/products/douong/120.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (121, 'NU002', 5, 'Soda dâu', 'soda-dau-121', 'Hương vị dâu tây tươi mát và quyến rũ', 18000, 20000, '/uploads/products/douong/121.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (122, 'NU003', 5, 'Trà đào', 'tra-dao-122', 'Trà đào thơm ngon, đậm vị đào', 18000, 20000, '/uploads/products/douong/122.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (123, 'NU004', 5, 'Trà sữa thái đỏ', 'tra-sua-thai-do-123', 'Trà thái đỏ thơm ngon, ngọt ngào, mát lạnh với đá', 18000, 20000, '/uploads/products/douong/123.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (124, 'NU005', 5, 'Trà quất lắc sữa', 'tra-quat-lac-sua-124', 'Trà quất lắc sữa – Chua thanh quyện béo, lắc một ngụm là mê!', 18000, 20000, '/uploads/products/douong/124.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (125, 'NU006', 5, 'Nước lọc', 'nuoc-loc-125', 'Nước tinh khiết đóng chai', 12000, 15000, '/uploads/products/douong/125.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (126, 'NU007', 5, 'Sting vàng', 'sting-vang-126', 'Nước tăng lực Sting vàng sảng khoái', 12000, 15000, '/uploads/products/douong/126.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (127, 'NU008', 5, 'Warrior tím', 'warrior-tim-127', 'Nước tăng lực Warrior hương nho', 18000, 20000, '/uploads/products/douong/127.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (128, 'NU009', 5, 'Soda chanh', 'soda-chanh-128', 'Vị chua dịu của chanh tươi, hòa quyện cùng soda mát lạnh và chút ngọt thanh ', 18000, 20000, '/uploads/products/douong/128.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (129, 'NU010', 5, 'Soda bạc hà', 'soda-bac-ha-129', 'Hương thơm the mát đặc trưng của lá bạc hà tươi, lan tỏa vị giác', 18000, 20000, '/uploads/products/douong/129.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (130, 'NU011', 5, 'Soda táo xanh', 'soda-tao-xanh-130', 'Nước soda táo xanh mát lạnh, chua ngọt', 18000, 20000, '/uploads/products/douong/130.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (131, 'NU012', 5, 'Trà thái xanh', 'tra-thai-xanh-131', 'Trà thái mát lạnh, thơm ngon từ trà xanh, sữa đặc và đá', 18000, 20000, '/uploads/products/douong/131.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (132, 'NU013', 5, 'Trà chanh', 'tra-chanh-132', 'Trà chanh mát lạnh với vị chua dịu', 18000, 20000, '/uploads/products/douong/132.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (133, 'NU014', 5, 'Trà Thái Chanh Kohyam', 'tra-thai-chanh-kohyam-133', 'Sự hòa quyện độc đáo giữa hương thảo mộc thơm lừng của trà Thái, vị chua thanh và chút ngọt dịu', 18000, 20000, '/uploads/products/douong/133.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (134, 'NU015', 5, 'Bò húc thái', 'bo-huc-thai-134', 'Nạp năng lượng tức thì. Vị ngọt đậm đà, đặc trưng chuẩn Thái Lan', 12000, 15000, '/uploads/products/douong/134.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (135, 'NU016', 5, 'Sting đỏ', 'sting-do-135', 'Vị ngọt gas mạnh mẽ, màu đỏ rực rỡ, là công thức tăng lực tức thì', 12000, 15000, '/uploads/products/douong/135.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (136, 'NU017', 5, 'Fanta', 'fanta-136', 'Vị gas nhẹ nhàng, ngọt ngào với đủ hương vị cam và xá xị', 12000, 15000, '/uploads/products/douong/136.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (137, 'NU018', 5, 'Spite', 'spite-137', 'Nước giải khát chanh tự nhiên, sảng khoái, ngọt nhẹ', 12000, 15000, '/uploads/products/douong/137.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (138, 'NU019', 5, 'Pepsi', 'pepsi-138', 'Nước ngọt có ga, vị ngọt cân bằng, sảng khoái tức thì', 12000, 15000, '/uploads/products/douong/138.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (139, 'NU020', 5, 'Trà quất', 'tra-quat-139', 'Trà quất tươi mát, hương thơm ngọt ngào', 18000, 20000, '/uploads/products/douong/139.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (344, 'AK001', 4, 'Xúc xích chiên', 'xuc-xich-chien-344', 'Thơm lừng, giòn tan! Lớp vỏ ngoài được chiên và nướng vàng ươm', 10800, 12000, '/uploads/products/ankem/344.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (345, 'AK002', 4, 'Đậu hũ phô mai chiên', 'dau-hu-pho-mai-chien-345', 'Vỏ ngoài giòn tan, bên trong tan chảy. Đậu hũ mềm mịn kết hợp với phô mai béo ngậy', 6300, 7000, '/uploads/products/ankem/345.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (346, 'AK003', 4, 'Dồi sụn', 'doi-sun-346', 'Vỏ ngoài giòn tan, bên trong là nhân thịt thơm lừng, xen lẫn sụn non giòn rụm', 18000, 20000, '/uploads/products/ankem/346.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (350, 'AK004', 4, 'Ba chỉ bò xào', 'ba-chi-bo-xao-350', 'Thịt ba chỉ bò mềm tan thấm đẫm gia vị, xào cùng hành tây, rau củ giòn ngọt', 54000, 67500, '/uploads/products/ankem/350.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (352, 'AK005', 4, 'Ngô chiên', 'ngo-chien-352', 'Được chiên vàng ruộm cùng lớp bột giòn tan, phủ bên ngoài là hương thơm lừng của bơ và vị mặn ngọt hài hòa', 36000, 45000, '/uploads/products/ankem/352.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (355, 'AK006', 4, 'Tóp mỡ', 'top-mo-355', '200g Tóp mỡ giòn tan vừa phải, rang cùng nước mắm ớt tỏi đậm đà, mang lại hương vị mặn ngọt, cay the khó cưỡng', 114000, 142500, '/uploads/products/ankem/355.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (356, 'AK007', 4, 'Lạp Xưởng nướng đá', 'lap-xuong-nuong-da-356', 'Lạp xưởng nướng đá nóng hổi, vỏ ngoài giòn dai, bên trong thịt mềm ngọt đậm đà', 14400, 18000, '/uploads/products/ankem/356.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (360, 'AK008', 4, 'Hồ lô chiên', 'ho-lo-chien-360', '3 viên hồ lô tròn xinh, được chiên vàng rụm với hương thơm lôi cuốn, mang đến vị ngọt béo của nhân thịt đậm đà', 9000, 10000, '/uploads/products/ankem/360.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (361, 'AK009', 4, 'Trứng cút', 'trung-cut-361', '3 viên trứng cút nóng hổi, được chế biến đơn giản nhưng hấp dẫn', 9000, 10000, '/uploads/products/ankem/361.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (362, 'AK010', 4, 'Mực xoắn chiên', 'muc-xoan-chien-362', '3 viên mực được cắt xoắn điệu nghệ, chiên ngập dầu đến độ vàng rụm', 9000, 10000, '/uploads/products/ankem/362.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (363, 'AK011', 4, 'Viên phô mai trứng cá', 'vien-pho-mai-trung-ca-363', 'Vỏ ngoài giòn rụm, bên trong là sự hòa quyện hoàn hảo của cá tươi, trứng cá mặn mà, và lớp phô mai tan chảy', 5400, 6000, '/uploads/products/ankem/363.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (364, 'AK012', 4, 'Viên phô mai trứng muối', 'vien-pho-mai-trung-muoi-364', 'Vỏ ngoài giòn rụm, bên trong là sự hòa quyện hoàn hảo của trứng muối và lớp phô mai tan chảy', 5400, 6000, '/uploads/products/ankem/364.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (365, 'AK013', 4, 'Tôm surimi chiên', 'tom-surimi-chien-365', '3 viên tôm surimi chiên giòn rụm', 10800, 12000, '/uploads/products/ankem/365.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (366, 'AK014', 4, 'Sủi cảo chiên', 'sui-cao-chien-366', 'Vỏ ngoài giòn ngon,  bên trong nhân thịt đầy đặn, đậm đà', 36000, 4000, '/uploads/products/ankem/366.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (367, 'AK015', 4, 'Rau củ', 'rau-cu-367', 'Mang đến vị ngọt tự nhiên, giúp bạn không cảm thấy ngán khi thưởng thức đồ ăn vặt với những loại rau củ cơ bản nhưng dinh dưỡng, hợp vị ', 4500, 5000, '/uploads/products/ankem/367.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (368, 'AK016', 4, 'Xúc xích cocktail chiên', 'xuc-xich-cocktail-chien-368', 'Xích cocktail chiên giòn rụm', 5400, 6000, '/uploads/products/ankem/368.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (369, 'AK017', 4, 'Viên rau củ', 'vien-rau-cu-369', 'Được chiên giòn rụm bên ngoài, mềm ngọt bên trong, mang đến công thức ăn vặt healthy và thú vị', 2700, 3000, '/uploads/products/ankem/369.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (370, 'AK018', 4, 'Thịt băm', 'thit-bam-370', 'Được tẩm ướp theo công thức đặc biệt với sốt đậm đà, mang đến vị ngon béo ngậy', 13500, 15000, '/uploads/products/ankem/370.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (371, 'AK019', 4, 'Bò viên', 'bo-vien-371', 'Được chiên giòn rụm bên ngoài, mềm ngọt bên trong', 2700, 3000, '/uploads/products/ankem/371.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (372, 'AK020', 4, 'Tôm viên', 'tom-vien-372', 'Được chiên giòn rụm bên ngoài, mềm ngọt bên trong', 2700, 3000, '/uploads/products/ankem/372.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (373, 'AK021', 4, 'Gà xiên que', 'ga-xien-que-373', 'Thịt gà tươi ngon, được tẩm ướp đậm đà theo công thức bí truyền, sau đó được nướng vàng ruộm, thơm lừng', 10800, 12000, '/uploads/products/ankem/373.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (374, 'AK022', 4, 'Lạp xưởng', 'lap-xuong-374', 'Từng miếng lạp xưởng được chiên, nướng khéo léo, béo ngậy vừa phải, với công thức hương vị mặn ngọt hài hòa', 18000, 20000, '/uploads/products/ankem/374.png', NULL, 0, 'available', NULL, 0, 0.0, 0),
  (377, 'AK023', 4, 'Kim chi', 'kim-chi-377', 'Thơm ngon nhà làm, điểm 10 chất lượng', 13500, 15000, '/uploads/products/ankem/377.png', NULL, 0, 'available', NULL, 0, 0.0, 0);

INSERT INTO `product_options` (`id`, `product_id`, `name`, `min_select`, `max_select`) VALUES
  (1, 1, 'Độ cay', 1, 1),
  (2, 2, 'Độ cay', 1, 1),
  (3, 3, 'Độ cay', 1, 1),
  (4, 4, 'Độ cay', 1, 1),
  (5, 5, 'Độ cay', 1, 1),
  (6, 6, 'Độ cay', 1, 1),
  (7, 7, 'Độ cay', 1, 1),
  (8, 8, 'Độ cay', 1, 1),
  (9, 9, 'Độ cay', 1, 1),
  (10, 20, 'Cấp độ', 1, 1),
  (11, 21, 'Cấp độ', 1, 1),
  (12, 22, 'Cấp độ', 1, 1),
  (13, 23, 'Cấp độ', 1, 1),
  (14, 24, 'Cấp độ', 1, 1),
  (15, 25, 'Cấp độ', 1, 1),
  (16, 26, 'Cấp độ', 1, 1),
  (17, 27, 'Cấp độ', 1, 1),
  (18, 28, 'Cấp độ', 1, 1),
  (19, 29, 'Cấp độ', 1, 1),
  (20, 30, 'Cấp độ', 1, 1);

INSERT INTO `product_option_choices` (`id`, `option_id`, `name`, `price_delta`, `is_available`) VALUES
  (1, 1, 'Cấp 0', 0, 1),
  (2, 1, 'Cấp 1', 0, 1),
  (3, 1, 'Cấp 2', 0, 1),
  (4, 1, 'Cấp 3', 0, 1),
  (5, 1, 'Cấp 4', 0, 1),
  (6, 1, 'Cấp 5', 0, 1),
  (7, 1, 'Cấp 6', 0, 1),
  (8, 1, 'Cấp 7', 0, 1),
  (9, 2, 'Cấp 0', 0, 1),
  (10, 2, 'Cấp 1', 0, 1),
  (11, 2, 'Cấp 2', 0, 1),
  (12, 2, 'Cấp 3', 0, 1),
  (13, 2, 'Cấp 4', 0, 1),
  (14, 2, 'Cấp 5', 0, 1),
  (15, 2, 'Cấp 6', 0, 1),
  (16, 2, 'Cấp 7', 0, 1),
  (17, 3, 'Cấp 0', 0, 1),
  (18, 3, 'Cấp 1', 0, 1),
  (19, 3, 'Cấp 2', 0, 1),
  (20, 3, 'Cấp 3', 0, 1),
  (21, 3, 'Cấp 4', 0, 1),
  (22, 3, 'Cấp 5', 0, 1),
  (23, 3, 'Cấp 6', 0, 1),
  (24, 3, 'Cấp 7', 0, 1),
  (25, 4, 'Cấp 0', 0, 1),
  (26, 4, 'Cấp 1', 0, 1),
  (27, 4, 'Cấp 2', 0, 1),
  (28, 4, 'Cấp 3', 0, 1),
  (29, 4, 'Cấp 4', 0, 1),
  (30, 4, 'Cấp 5', 0, 1),
  (31, 4, 'Cấp 6', 0, 1),
  (32, 4, 'Cấp 7', 0, 1),
  (33, 5, 'Cấp 0', 0, 1),
  (34, 5, 'Cấp 1', 0, 1),
  (35, 5, 'Cấp 2', 0, 1),
  (36, 5, 'Cấp 3', 0, 1),
  (37, 5, 'Cấp 4', 0, 1),
  (38, 5, 'Cấp 5', 0, 1),
  (39, 5, 'Cấp 6', 0, 1),
  (40, 5, 'Cấp 7', 0, 1),
  (41, 6, 'Cấp 0', 0, 1),
  (42, 6, 'Cấp 1', 0, 1),
  (43, 6, 'Cấp 2', 0, 1),
  (44, 6, 'Cấp 3', 0, 1),
  (45, 6, 'Cấp 4', 0, 1),
  (46, 6, 'Cấp 5', 0, 1),
  (47, 6, 'Cấp 6', 0, 1),
  (48, 6, 'Cấp 7', 0, 1),
  (49, 7, 'Cấp 0', 0, 1),
  (50, 7, 'Cấp 1', 0, 1),
  (51, 7, 'Cấp 2', 0, 1),
  (52, 7, 'Cấp 3', 0, 1),
  (53, 7, 'Cấp 4', 0, 1),
  (54, 7, 'Cấp 5', 0, 1),
  (55, 7, 'Cấp 6', 0, 1),
  (56, 7, 'Cấp 7', 0, 1),
  (57, 8, 'Cấp 0', 0, 1),
  (58, 8, 'Cấp 1', 0, 1),
  (59, 8, 'Cấp 2', 0, 1),
  (60, 8, 'Cấp 3', 0, 1),
  (61, 8, 'Cấp 4', 0, 1),
  (62, 8, 'Cấp 5', 0, 1),
  (63, 8, 'Cấp 6', 0, 1),
  (64, 8, 'Cấp 7', 0, 1),
  (65, 9, 'Cấp 0', 0, 1),
  (66, 9, 'Cấp 1', 0, 1),
  (67, 9, 'Cấp 2', 0, 1),
  (68, 9, 'Cấp 3', 0, 1),
  (69, 9, 'Cấp 4', 0, 1),
  (70, 9, 'Cấp 5', 0, 1),
  (71, 9, 'Cấp 6', 0, 1),
  (72, 9, 'Cấp 7', 0, 1),
  (73, 10, 'Cấp 1', 0, 1),
  (74, 10, 'Cấp 2', 0, 1),
  (75, 10, 'Cấp 3', 0, 1),
  (76, 11, 'Cấp 1', 0, 1),
  (77, 11, 'Cấp 2', 0, 1),
  (78, 11, 'Cấp 3', 0, 1),
  (79, 12, 'Cấp 1', 0, 1),
  (80, 12, 'Cấp 2', 0, 1),
  (81, 12, 'Cấp 3', 0, 1),
  (82, 13, 'Cấp 1', 0, 1),
  (83, 13, 'Cấp 2', 0, 1),
  (84, 13, 'Cấp 3', 0, 1),
  (85, 14, 'Cấp 1', 0, 1),
  (86, 14, 'Cấp 2', 0, 1),
  (87, 14, 'Cấp 3', 0, 1),
  (88, 15, 'Cấp 1', 0, 1),
  (89, 15, 'Cấp 2', 0, 1),
  (90, 15, 'Cấp 3', 0, 1),
  (91, 16, 'Cấp 1', 0, 1),
  (92, 16, 'Cấp 2', 0, 1),
  (93, 16, 'Cấp 3', 0, 1),
  (94, 17, 'Cấp 1', 0, 1),
  (95, 17, 'Cấp 2', 0, 1),
  (96, 17, 'Cấp 3', 0, 1),
  (97, 18, 'Cấp 1', 0, 1),
  (98, 18, 'Cấp 2', 0, 1),
  (99, 18, 'Cấp 3', 0, 1),
  (100, 19, 'Cấp 1', 0, 1),
  (101, 19, 'Cấp 2', 0, 1),
  (102, 19, 'Cấp 3', 0, 1),
  (103, 20, 'Cấp 1', 0, 1),
  (104, 20, 'Cấp 2', 0, 1),
  (105, 20, 'Cấp 3', 0, 1);

INSERT INTO `coupons` (`id`, `code`, `description`, `type`, `value`, `min_order`, `max_discount`, `usage_limit`, `per_user_limit`, `used_count`, `new_customer_only`, `points_cost`, `starts_at`, `ends_at`, `is_active`) VALUES
  (1, 'CHAOBANMOI', 'Giảm 10% (tối đa 30.000đ) cho đơn hàng đầu tiên', 'percent', 10, 0, 30000, NULL, 1, 0, 1, NULL, '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1),
  (2, 'MUC10', 'Giảm 10.000đ cho đơn từ 99.000đ', 'fixed', 10000, 99000, NULL, NULL, 5, 0, 0, NULL, '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1),
  (3, 'MUC20', 'Giảm 20.000đ cho đơn từ 169.000đ', 'fixed', 20000, 169000, NULL, NULL, 5, 0, 0, NULL, '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1),
  (4, 'MUC30', 'Giảm 30.000đ cho đơn từ 249.000đ', 'fixed', 30000, 249000, NULL, NULL, 5, 0, 0, NULL, '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1),
  (5, 'THITOTNHA', 'Miễn phí giao hàng đến 15.000đ cho đơn từ 49.000đ', 'free_shipping', 15000, 49000, NULL, NULL, 5, 0, 0, NULL, '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1);

INSERT INTO `promotions` (`id`, `name`, `type`, `discount_percent`, `target_category_id`, `trigger_category_id`, `daily_start`, `daily_end`, `starts_at`, `ends_at`, `is_active`) VALUES
  (1, 'Xế chiều nạp mood', 'category_discount', 8, 5, NULL, '13:30:00', '17:30:00', '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1),
  (2, 'Cú đêm diệt mồi', 'category_discount', 15, 3, NULL, '22:30:00', '02:30:00', '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1),
  (3, 'Mỳ trộn không khô, mỳ cay không cay', 'buy_x_discount_y', 50, 5, 1, NULL, NULL, '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1),
  (4, 'Mỳ trộn không khô, mỳ cay không cay', 'buy_x_discount_y', 50, 5, 2, NULL, NULL, '2026-12-10 00:00:00', '2026-12-31 23:59:59', 1);

INSERT INTO `posts` (`id`, `category`, `title`, `slug`, `thumbnail_url`, `excerpt`, `content`, `author_id`, `is_published`, `published_at`) VALUES
  (1, 'Sự kiện', 'Mừng tiệm lên 3 tuổi', 'mung-tiem-len-3-tuoi', '/uploads/news/news1.png', 'Thời gian thật nhanh! Mới ngày nào TIỆM ĂN VẶT NGON NHẤT THẾ GIỚI còn khởi nghiệp với bao bỡ ngỡ, vậy mà hôm nay chúng mình đã cùng nhau đi qua chặng đường 3 năm đầy nỗ lực.', 'Chào mừng sinh nhật 3 tuổi của cửa hàng chúng tôi! Nhân dịp đặc biệt này, chúng tôi xin gửi lời cảm ơn chân thành đến tất cả khách hàng đã đồng hành cùng chúng tôi trong suốt thời gian qua.\n\n(09/11/2022 – 09/11/2025)\n\n🌟 3 NĂM (1.095 NGÀY) CỦA SỰ NỖ LỰC VÀ TỰ HÀO\n\nTừ một tiệm ăn vặt nhỏ xíu với đội ngũ mỏng và nguồn hàng còn hạn chế, nhìn lại hành trình đã qua, Tiệm tự hào vì đã không ngừng \"lớn lên\" và hoàn thiện từng ngày, với sự đồng hành của các bạn:\n\n- Tệp khách hàng thân thiết ngày càng đông đảo: Đây là tài sản quý giá nhất của Tiệm!\n- Menu liên tục được cập nhật: Món nào cũng được tuyển chọn kỹ càng, đảm bảo tươi – ngon – chuẩn vị.\n- Quy trình chuẩn hóa: Đóng gói cẩn thận, giao hàng ngày càng “thần tốc” và tiện lợi hơn qua các kênh Online.\n\n🚀 BƯỚC SANG TUỔI THỨ 4 – CAM KẾT \"LỘT XÁC\" MẠNH MẼ HƠN\n\nCột mốc 3 năm không phải là đích đến, mà là đà để Tiệm bật xa hơn nữa! Bước sang tuổi mới, chúng mình cam kết mang đến những trải nghiệm tốt hơn gấp bội:\n\n- Nâng cấp Website: Trải nghiệm đặt món siêu mượt mà, giao diện xịn xò, dễ dàng chốt đơn.\n- Đa dạng món ngon hơn: Tiếp tục săn lùng và thêm vào menu nhiều món ăn vặt “bánh cuốn” mới lạ.\n- Ưu đãi độc quyền: Chăm sóc khách hàng thân thiết với vô vàn các Deal độc quyền chỉ có trên Website.\n\n💖 LỜI CẢM ƠN TỪ TRÁI TIM\n\nTài sản lớn nhất sau 3 năm của Tiệm không phải là doanh số, mà là sự tin yêu của các bạn. Cảm ơn bạn đã chọn tụi mình giữa hàng ngàn lựa chọn khác. Mong rằng chặng đường sắp tới, trong mỗi bữa xế chiều hay những lúc buồn miệng, Tiệm vẫn luôn là cái tên đầu tiên bạn nhớ đến!\n\nLove you all, 3000!\n\n> Thành công của chúng tôi là nhờ sự ủng hộ nhiệt tình từ quý khách hàng. Cảm ơn vì đã luôn đồng hành!\n> — TAVNNTG', NULL, 1, '2025-11-09 00:00:00'),
  (2, 'Thông báo', 'Đối tác Uy tín trên ShopeeFood & GrabFood!', 'doi-tac-uy-tin-tren-shopeefood-grabfood', 'https://cdn.brvn.vn/news/1280px/2023/23498_23498-grab-shopeefood-cover_1675411435.jpg', 'Chúng tôi vô cùng tự hào thông báo về cột mốc quan trọng vừa đạt được: chính thức nhận danh hiệu \"Đối tác uy tín\" từ các nền tảng giao hàng hàng đầu!', 'Chúng tôi vô cùng tự hào thông báo về cột mốc quan trọng vừa đạt được: chính thức nhận danh hiệu \"Đối tác uy tín\" từ các nền tảng giao hàng hàng đầu!\n\nSự ghi nhận này đến từ chính những đánh giá chân thực và sự tin yêu của quý khách hàng qua từng đơn hàng. Đây là những con số biết nói về chất lượng dịch vụ mà chúng tôi đã và đang duy trì.\n\n✨ 4 TIÊU CHÍ VÀNG LÀM NÊN NIỀM TIN\n\nĐể đạt được sự tin tưởng vững chắc này, Tiệm luôn nỗ lực duy trì 4 tiêu chí cốt lõi, đảm bảo trải nghiệm của quý khách luôn trọn vẹn, kể cả khi đặt món online:\n\n- Hương vị ổn định: Đảm bảo món ăn luôn ngon chuẩn vị như khi dùng tại quán.\n- Đóng gói chỉn chu: Quy trình đóng gói sạch sẽ, cẩn thận, giúp giữ nhiệt và giữ nguyên chất lượng món ăn.\n- Giao hàng nhanh chóng: Phối hợp chặt chẽ để tối ưu thời gian, hạn chế tối đa thời gian chờ đợi của khách hàng.\n- Phục vụ tận tâm: Luôn lắng nghe mọi phản hồi và sẵn sàng hỗ trợ khách hàng bằng thái độ chuyên nghiệp nhất.\n\n🎁 KẾ HOẠCH SẮP TỚI: MỞ RỘNG MENU HẤP DẪN HƠN NỮA\n\nKhông dừng lại ở đây, Tiệm sẽ tiếp tục mở rộng menu với nhiều món ăn vặt mới lạ và hấp dẫn hơn nữa trong thời gian tới để phục vụ nhu cầu đa dạng của quý vị.\n\nCảm ơn các bạn đã luôn tin tưởng, đồng hành và cho chúng tôi cơ hội được phục vụ!\n\nHãy tiếp tục ủng hộ tụi mình để cùng nhau chinh phục cột mốc 20k, 50k trong thời gian sắp tới nhé!\n\n> Thành công của chúng tôi là nhờ sự ủng hộ nhiệt tình từ quý khách hàng. Cảm ơn vì đã luôn đồng hành!\n> — TAVNNTG', NULL, 0, '2025-08-25 00:00:00'),
  (3, 'Thông báo', 'Tiệm chính thức cán mốc 10.000 gói mì Indomie được bán ra!', 'tiem-chinh-thuc-can-moc-10-000-goi-mi-indomie-duoc-ban-ra', '/uploads/news/news3.png', 'WOA! Tiệm xin phép được \"khoe\" với cả nhà một tin vui cực kỳ \"chấn động\" trong tuần này: Chúng ta đã chính thức vượt mốc 10.000 gói mì Indomie được ship đi thành công!', 'WOA! Tiệm xin phép được \"khoe\" với cả nhà một tin vui cực kỳ \"chấn động\" trong tuần này: Chúng ta đã chính thức vượt mốc 10.000 gói mì Indomie được ship đi thành công!\n\n10.000 gói mì không chỉ là một con số khổng lồ, mà nó mang ý nghĩa vô cùng to lớn đối với Tiệm:\n\n- 🔥 10.000 chiếc bụng đói đã được lấp đầy bằng hương vị Indomie \"thần thánh\".\n- 💛 10.000 sự tin tưởng tuyệt đối mà các bạn đã dành cho Tiệm.\n- 💘 Hàng ngàn lời feedback dễ thương, là động lực để tụi mình hoàn thiện và phục vụ tốt hơn mỗi ngày.\n\n💓 Cảm Ơn Các \"Đồng Nghiện\" Đã Lựa Chọn Tiệm Ăn Vặt Ngon Nhất Thế Giới!\n\nChúng mình xin gửi lời cảm ơn chân thành nhất đến các \"đồng nghiện\" Indomie đã luôn ưu ái lựa chọn Tiệm giữa vô vàn các lựa chọn khác ngoài kia. Nhờ có các bạn, chúng mình luôn giữ vững cam kết: Hàng Chuẩn – Date Mới – Ship Siêu Tốc!\n\n✨ Nâng Cấp Trải Nghiệm Lên Tầm Cao Mới\n\nCột mốc 10.000 gói này chỉ là sự khởi đầu! Tiệm đang tích cực “nâng cấp\" để mang đến trải nghiệm mua sắm mượt mà hơn cho các bạn:\n\n- 🌐 Website Xịn Xò: Hệ thống đặt hàng chính thức đang được hoàn thiện, giúp các bạn đặt đơn mượt hơn (tạm biệt nỗi lo trôi tin nhắn!).\n- 📋 Menu Update: Bộ sưu tập cực nhiều món ăn vặt \"bánh cuốn\" để đa dạng hóa \"kho tàng\" của Tiệm.\n- 🎁 Deal Độc Quyền: Vô vàn deal hot, mã giảm giá độc quyền chỉ dành cho khách hàng đặt qua Website.\n\nHãy tiếp tục ủng hộ tụi mình để cùng nhau chinh phục cột mốc 20k, 50k trong thời gian sắp tới nhé!\n\n> Thành công của chúng tôi là nhờ sự ủng hộ nhiệt tình từ quý khách hàng. Cảm ơn vì đã luôn đồng hành!\n> — TAVNNTG', NULL, 1, '2025-08-25 00:00:00');

INSERT INTO `banners` (`id`, `type`, `title`, `image_url`, `link`, `sort_order`, `is_active`) VALUES
  (1, 'slide', 'Thực đơn của Tiệm', '/uploads/banners/slide/slider_1.webp', '/san-pham', 10, 1),
  (2, 'slide', 'Mì trộn', '/uploads/banners/slide/slider_5.webp', '/san-pham/danh-muc/mitron', 20, 1),
  (3, 'slide', 'Thực đơn của Tiệm', '/uploads/banners/slide/slider_3.webp', '/san-pham', 30, 1),
  (4, 'popup', 'Khuyến mãi', '/uploads/banners/popup.png', '/khuyen-mai', 10, 1);

-- =====================================================================================================================
-- PHẦN 4. CÁC FILE CẬP NHẬT ĐÃ GỘP VÀO LƯỢC ĐỒ NÀY
-- Ghi vào schema_migrations để php bin/migrate.php biết các thay đổi này đã có và không áp lại.
-- =====================================================================================================================

INSERT INTO `schema_migrations` (`filename`) VALUES
  ('100_nen_vai_tro_noi_bo.sql'),
  ('101_nen_don_giao_that_bai.sql'),
  ('200_qt1_dang_ky_cho_kich_hoat.sql'),
  ('201_qt1_khoa_dang_nhap_bang_mat_khau.sql'),
  ('202_qt1_ma_dat_lai_theo_email.sql'),
  ('203_qt1_ma_dat_lai_dien_email_cu.sql'),
  ('300_qt2_don_nguoi_giao.sql'),
  ('301_qt2_luot_giao.sql'),
  ('302_qt2_ca_nguoi_giao.sql'),
  ('303_qt2_phieu_ban_giao_cod.sql'),
  ('304_qt2_don_trong_phieu_cod.sql'),
  ('305_qt2_bom_hang.sql'),
  ('306_qt2_so_lan_bom_hang.sql'),
  ('307_qt2_tai_xe_ngoai.sql'),
  ('308_qt2_luot_giao_tai_xe_ngoai.sql'),
  ('309_qt2_phi_giao_phat_sinh.sql'),
  ('310_qt2_cod_tai_xe_ngoai.sql'),
  ('320_qt2_lan_thanh_toan_cong_vnpay.sql'),
  ('321_qt2_trang_thai_tien_cua_don.sql'),
  ('322_qt2_so_hoan_tien.sql'),
  ('323_qt2_so_hoan_tien_du_lieu_cu.sql'),
  ('324_qt2_hang_cho_thu.sql'),
  ('325_qt2_tat_email_trang_thai_don.sql'),
  ('326_qt2_giao_dich_chua_khop_ly_do.sql'),
  ('340_qt2_gio_khach_vang_lai.sql'),
  ('341_qt2_gio_khach_vang_lai_dong.sql'),
  ('342_qt2_don_tai_quan.sql'),
  ('343_qt2_so_ban.sql'),
  ('344_qt2_so_phan_con_ban.sql'),
  ('345_qt2_so_phan_da_giu.sql'),
  ('400_qt3_don_san_tu_dong.sql'),
  ('401_qt3_dong_mon_ma_san.sql'),
  ('402_qt3_ghep_ma_mon_san.sql'),
  ('403_qt3_ket_noi_san.sql'),
  ('404_qt3_su_kien_don_san.sql'),
  ('405_qt3_tong_ket_khau_tru.sql'),
  ('500_qt4_danh_gia_theo_don.sql'),
  ('501_qt4_danh_gia_dau_vet.sql'),
  ('502_qt4_danh_gia_ban_chieu_mon.sql'),
  ('503_qt4_danh_gia_du_lieu_cu.sql'),
  ('504_qt4_binh_luan_kiem_duyet.sql'),
  ('505_qt4_binh_luan_trang_thai_cu.sql'),
  ('506_qt4_binh_luan_tra_loi.sql'),
  ('507_qt4_binh_luan_dau_vet.sql'),
  ('508_qt4_khoa_quyen_binh_luan.sql'),
  ('509_qt4_lien_he_tai_khoan.sql'),
  ('510_qt4_email_cskh.sql'),
  ('511_qt4_vi_ma_nguon.sql'),
  ('512_qt4_so_tang_ma.sql'),
  ('513_qt4_su_co.sql'),
  ('514_qt4_su_co_dien_bien.sql'),
  ('600_qt5_yeu_cau_nhap_hang.sql'),
  ('601_qt5_phieu_nhap_cho_duyet.sql'),
  ('602_qt5_phieu_kiem_kho_cho_duyet.sql'),
  ('603_qt5_yeu_cau_thay_doi_kho.sql'),
  ('604_qt5_nhan_san_pham.sql'),
  ('605_qt5_nhap_gia_csv.sql'),
  ('606_qt5_thong_bao_noi_bo.sql'),
  ('607_qt5_muc_thuc_don.sql'),
  ('608_qt5_ma_mon.sql'),
  ('609_qt5_ma_mon_du_lieu_cu.sql'),
  ('700_qt6_trang_thong_tin.sql'),
  ('701_qt6_hang_muc_chi_tieu_khong_trung.sql'),
  ('702_qt6_flash_sale_dot.sql'),
  ('703_qt6_flash_sale_mon.sql'),
  ('704_qt6_flash_sale_dong_don.sql'),
  ('800_qt7_khoa_api.sql'),
  ('801_qt7_gia_von_mon_luc_ban.sql'),
  ('802_qt7_gia_von_don_cu.sql');

SET FOREIGN_KEY_CHECKS = 1;
