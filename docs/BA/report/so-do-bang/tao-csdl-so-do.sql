-- Sơ đồ bảng CSDL tiệm ăn vặt: 52 bảng, dùng cho phpMyAdmin Designer
DROP DATABASE IF EXISTS `tiem_an_vat_so_do`;
CREATE DATABASE `tiem_an_vat_so_do` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `tiem_an_vat_so_do`;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `tblMembershipTiers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã hạng',
  `name` VARCHAR(50) NOT NULL COMMENT 'Tên hạng',
  `min_spent` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Chi tiêu tối thiểu để đạt hạng',
  `discount_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Chiết khấu của hạng',
  `max_discount` INT UNSIGNED COMMENT 'Mức giảm tối đa',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hạng thành viên';

CREATE TABLE `tblUsers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã tài khoản',
  `full_name` VARCHAR(100) NOT NULL COMMENT 'Họ tên',
  `email` VARCHAR(150) NOT NULL UNIQUE COMMENT 'Email đăng nhập',
  `phone` VARCHAR(15) COMMENT 'Số điện thoại',
  `password_hash` VARCHAR(255) COMMENT 'Mật khẩu đã băm',
  `avatar_url` VARCHAR(500) COMMENT 'Ảnh đại diện',
  `role` ENUM('customer', 'staff', 'warehouse', 'shipper', 'owner') NOT NULL DEFAULT 'customer' COMMENT 'Vai trò',
  `status` ENUM('active', 'locked') NOT NULL DEFAULT 'active' COMMENT 'Trạng thái',
  `tier_id` INT UNSIGNED COMMENT 'Mã hạng thành viên',
  `points` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Điểm đang có',
  `total_spent` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tổng chi tiêu',
  `email_verified_at` DATETIME COMMENT 'Thời điểm xác thực email',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblUsers_tier_id` FOREIGN KEY (`tier_id`) REFERENCES `tblMembershipTiers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tài khoản';

CREATE TABLE `tblPendingRegistrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu',
  `full_name` VARCHAR(100) NOT NULL COMMENT 'Họ tên',
  `email` VARCHAR(150) NOT NULL COMMENT 'Email đăng ký',
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'Mật khẩu đã băm',
  `token_hash` CHAR(64) NOT NULL UNIQUE COMMENT 'Mã kích hoạt đã băm',
  `expires_at` DATETIME NOT NULL COMMENT 'Hạn kích hoạt',
  `is_used` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Đã dùng',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đăng ký chờ kích hoạt';

CREATE TABLE `tblUserIdentities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã liên kết',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `provider` ENUM('google') NOT NULL COMMENT 'Nhà cung cấp',
  `provider_uid` VARCHAR(64) NOT NULL COMMENT 'Mã người dùng Google',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblUserIdentities_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Liên kết Google';

CREATE TABLE `tblPasswordResets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `code_hash` CHAR(64) NOT NULL COMMENT 'Mã đã băm',
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần nhập sai',
  `expires_at` DATETIME NOT NULL COMMENT 'Hạn dùng',
  `used_at` DATETIME COMMENT 'Thời điểm đã dùng',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblPasswordResets_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Mã đặt lại mật khẩu';

CREATE TABLE `tblLoginAttempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghi',
  `email` VARCHAR(150) NOT NULL COMMENT 'Email đã nhập',
  `ip` VARCHAR(45) NOT NULL COMMENT 'Địa chỉ IP',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lần đăng nhập sai';

CREATE TABLE `tblDeliveryZones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã khu vực',
  `name` VARCHAR(100) NOT NULL COMMENT 'Tên khu vực',
  `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí giao',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang nhận giao',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Khu vực giao hàng';

CREATE TABLE `tblAddresses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã địa chỉ',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `receiver_name` VARCHAR(100) NOT NULL COMMENT 'Tên người nhận',
  `phone` VARCHAR(15) NOT NULL COMMENT 'Số điện thoại',
  `address_line` VARCHAR(255) NOT NULL COMMENT 'Địa chỉ',
  `zone_id` INT UNSIGNED NOT NULL COMMENT 'Mã khu vực',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Địa chỉ mặc định',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblAddresses_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblAddresses_zone_id` FOREIGN KEY (`zone_id`) REFERENCES `tblDeliveryZones` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sổ địa chỉ';

CREATE TABLE `tblPointTransactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã giao dịch điểm',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `order_id` INT UNSIGNED COMMENT 'Mã đơn liên quan',
  `points` INT NOT NULL COMMENT 'Số điểm',
  `reason` VARCHAR(150) NOT NULL COMMENT 'Lý do',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblPointTransactions_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblPointTransactions_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sổ điểm';

CREATE TABLE `tblCategories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã danh mục',
  `parent_id` INT UNSIGNED COMMENT 'Mã danh mục cha',
  `name` VARCHAR(100) NOT NULL COMMENT 'Tên danh mục',
  `slug` VARCHAR(120) NOT NULL UNIQUE COMMENT 'Đường dẫn thân thiện',
  `image_url` VARCHAR(500) COMMENT 'Ảnh danh mục',
  `sort_order` INT NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Trạng thái',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblCategories_parent_id` FOREIGN KEY (`parent_id`) REFERENCES `tblCategories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục';

CREATE TABLE `tblProducts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã món',
  `category_id` INT UNSIGNED NOT NULL COMMENT 'Mã danh mục',
  `name` VARCHAR(150) NOT NULL COMMENT 'Tên món',
  `slug` VARCHAR(170) NOT NULL UNIQUE COMMENT 'Đường dẫn thân thiện',
  `description` TEXT COMMENT 'Mô tả',
  `price` INT UNSIGNED NOT NULL COMMENT 'Giá bán trên website',
  `price_old` INT UNSIGNED COMMENT 'Giá cũ',
  `image_url` VARCHAR(500) COMMENT 'Ảnh món',
  `image_public_id` VARCHAR(200) COMMENT 'Mã ảnh trên Cloudinary',
  `is_combo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Là combo',
  `status` ENUM('available', 'sold_out', 'hidden') NOT NULL DEFAULT 'available' COMMENT 'Trạng thái',
  `remaining_qty` INT UNSIGNED COMMENT 'Số suất còn',
  `sold_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số suất đã bán',
  `rating_avg` DECIMAL(2,1) NOT NULL DEFAULT 0 COMMENT 'Điểm đánh giá trung bình',
  `rating_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lượt đánh giá',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblProducts_category_id` FOREIGN KEY (`category_id`) REFERENCES `tblCategories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Món';

CREATE TABLE `tblProductOptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nhóm tuỳ chọn',
  `product_id` INT UNSIGNED NOT NULL COMMENT 'Mã món',
  `name` VARCHAR(100) NOT NULL COMMENT 'Tên nhóm',
  `min_select` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Số lựa chọn tối thiểu',
  `max_select` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Số lựa chọn tối đa',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblProductOptions_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhóm tuỳ chọn';

CREATE TABLE `tblProductOptionChoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lựa chọn',
  `option_id` INT UNSIGNED NOT NULL COMMENT 'Mã nhóm tuỳ chọn',
  `name` VARCHAR(100) NOT NULL COMMENT 'Tên lựa chọn',
  `price_delta` INT NOT NULL DEFAULT 0 COMMENT 'Tiền cộng thêm',
  `is_available` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Còn phục vụ',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblProductOptionChoices_option_id` FOREIGN KEY (`option_id`) REFERENCES `tblProductOptions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lựa chọn';

CREATE TABLE `tblSalesChannels` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã kênh',
  `code` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Mã kênh',
  `name` VARCHAR(100) NOT NULL COMMENT 'Tên kênh',
  `type` ENUM('own', 'platform') NOT NULL DEFAULT 'own' COMMENT 'Loại kênh',
  `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'Phí sàn',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang dùng',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kênh bán';

CREATE TABLE `tblProductChannelPrices` (
  `product_id` INT UNSIGNED NOT NULL COMMENT 'Mã món',
  `channel_id` INT UNSIGNED NOT NULL COMMENT 'Mã kênh',
  `price` INT UNSIGNED NOT NULL COMMENT 'Giá trên kênh',
  PRIMARY KEY (`product_id`, `channel_id`),
  CONSTRAINT `fk_tblProductChannelPrices_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`),
  CONSTRAINT `fk_tblProductChannelPrices_channel_id` FOREIGN KEY (`channel_id`) REFERENCES `tblSalesChannels` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Giá theo kênh';

CREATE TABLE `tblChannelProductMaps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghép',
  `channel_id` INT UNSIGNED NOT NULL COMMENT 'Mã kênh sàn',
  `external_item_code` VARCHAR(50) NOT NULL COMMENT 'Mã món trên sàn',
  `product_id` INT UNSIGNED NOT NULL COMMENT 'Mã món của tiệm',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblChannelProductMaps_channel_id` FOREIGN KEY (`channel_id`) REFERENCES `tblSalesChannels` (`id`),
  CONSTRAINT `fk_tblChannelProductMaps_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ghép món sàn';

CREATE TABLE `tblFlashSaleItems` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã món flash sale',
  `product_id` INT UNSIGNED NOT NULL COMMENT 'Mã món',
  `flash_price` INT UNSIGNED NOT NULL COMMENT 'Giá flash sale',
  `total_qty` INT UNSIGNED NOT NULL COMMENT 'Tổng số suất',
  `reserved_qty` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số suất đã giữ',
  `starts_at` DATETIME NOT NULL COMMENT 'Bắt đầu',
  `ends_at` DATETIME NOT NULL COMMENT 'Kết thúc',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblFlashSaleItems_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Món flash sale';

CREATE TABLE `tblCartItems` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng giỏ',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `product_id` INT UNSIGNED NOT NULL COMMENT 'Mã món',
  `choice_ids` VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Các lựa chọn',
  `quantity` SMALLINT UNSIGNED NOT NULL COMMENT 'Số lượng',
  `note` VARCHAR(255) COMMENT 'Ghi chú cho món',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblCartItems_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblCartItems_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Dòng giỏ hàng';

CREATE TABLE `tblOrders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã đơn',
  `code` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Mã đơn hiển thị',
  `channel_id` INT UNSIGNED NOT NULL COMMENT 'Mã kênh bán',
  `external_code` VARCHAR(50) COMMENT 'Mã đơn trên sàn',
  `user_id` INT UNSIGNED COMMENT 'Mã khách',
  `staff_id` INT UNSIGNED COMMENT 'Nhân viên tạo, xử lý',
  `shipper_id` INT UNSIGNED COMMENT 'Người giao được phân công',
  `fulfillment` ENUM('delivery', 'pickup') NOT NULL DEFAULT 'delivery' COMMENT 'Cách nhận',
  `receiver_name` VARCHAR(100) COMMENT 'Tên người nhận',
  `phone` VARCHAR(15) COMMENT 'Số điện thoại',
  `address` VARCHAR(255) COMMENT 'Địa chỉ giao',
  `zone_id` INT UNSIGNED COMMENT 'Mã khu vực giao',
  `note` VARCHAR(500) COMMENT 'Ghi chú đơn',
  `subtotal` INT UNSIGNED NOT NULL COMMENT 'Tổng tiền hàng',
  `promotion_discount` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giảm từ khuyến mãi',
  `coupon_discount` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giảm từ mã',
  `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí giao',
  `shipping_discount` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giảm phí giao',
  `channel_fee` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí sàn',
  `total` INT UNSIGNED NOT NULL COMMENT 'Khách phải trả',
  `coupon_id` INT UNSIGNED COMMENT 'Mã giảm giá đã dùng',
  `points_earned` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Điểm được cộng',
  `payment_method` ENUM('cod', 'bank_qr', 'momo_qr', 'vnpay', 'cash', 'channel') NOT NULL DEFAULT 'cod' COMMENT 'Phương thức thanh toán',
  `payment_status` ENUM('unpaid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid' COMMENT 'Trạng thái tiền',
  `status` ENUM('pending', 'confirmed', 'preparing', 'shipping', 'failed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending' COMMENT 'Trạng thái đơn',
  `cancel_reason` VARCHAR(255) COMMENT 'Lý do huỷ, giao thất bại',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Thời điểm cập nhật',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblOrders_channel_id` FOREIGN KEY (`channel_id`) REFERENCES `tblSalesChannels` (`id`),
  CONSTRAINT `fk_tblOrders_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblOrders_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblOrders_shipper_id` FOREIGN KEY (`shipper_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblOrders_zone_id` FOREIGN KEY (`zone_id`) REFERENCES `tblDeliveryZones` (`id`),
  CONSTRAINT `fk_tblOrders_coupon_id` FOREIGN KEY (`coupon_id`) REFERENCES `tblCoupons` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đơn hàng';

CREATE TABLE `tblOrderItems` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng đơn',
  `order_id` INT UNSIGNED NOT NULL COMMENT 'Mã đơn',
  `product_id` INT UNSIGNED COMMENT 'Mã món',
  `product_name` VARCHAR(150) NOT NULL COMMENT 'Tên món lúc mua',
  `options_text` VARCHAR(255) COMMENT 'Tên các lựa chọn lúc mua',
  `choice_ids` VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Mã các lựa chọn',
  `note` VARCHAR(255) COMMENT 'Ghi chú cho món',
  `unit_price` INT UNSIGNED NOT NULL COMMENT 'Đơn giá',
  `quantity` SMALLINT UNSIGNED NOT NULL COMMENT 'Số lượng',
  `line_total` INT UNSIGNED NOT NULL COMMENT 'Thành tiền',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblOrderItems_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`),
  CONSTRAINT `fk_tblOrderItems_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Dòng đơn hàng';

CREATE TABLE `tblOrderStatusHistory` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghi',
  `order_id` INT UNSIGNED NOT NULL COMMENT 'Mã đơn',
  `status` VARCHAR(20) NOT NULL COMMENT 'Trạng thái mới',
  `changed_by` INT UNSIGNED COMMENT 'Người đổi',
  `note` VARCHAR(255) COMMENT 'Ghi chú',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblOrderStatusHistory_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`),
  CONSTRAINT `fk_tblOrderStatusHistory_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lịch sử trạng thái đơn';

CREATE TABLE `tblPayments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thanh toán',
  `order_id` INT UNSIGNED NOT NULL COMMENT 'Mã đơn',
  `method` ENUM('bank_qr', 'momo_qr', 'vnpay') NOT NULL COMMENT 'Phương thức',
  `transfer_content` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Nội dung chuyển khoản',
  `amount` INT UNSIGNED NOT NULL COMMENT 'Số tiền',
  `status` ENUM('pending', 'paid', 'expired', 'refunded') NOT NULL DEFAULT 'pending' COMMENT 'Trạng thái',
  `expires_at` DATETIME NOT NULL COMMENT 'Hạn thanh toán',
  `customer_notified_at` DATETIME COMMENT 'Lúc khách báo đã chuyển',
  `paid_at` DATETIME COMMENT 'Lúc ghi nhận đã thanh toán',
  `confirmed_by` INT UNSIGNED COMMENT 'Người xác nhận',
  `refunded_at` DATETIME COMMENT 'Lúc hoàn tiền',
  `refund_note` VARCHAR(255) COMMENT 'Ghi chú hoàn tiền',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblPayments_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`),
  CONSTRAINT `fk_tblPayments_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thanh toán';

CREATE TABLE `tblBankTransactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã giao dịch',
  `provider` VARCHAR(30) NOT NULL COMMENT 'Nguồn báo',
  `provider_txn_id` VARCHAR(100) NOT NULL COMMENT 'Mã giao dịch của nguồn',
  `amount` INT UNSIGNED NOT NULL COMMENT 'Số tiền',
  `content` VARCHAR(255) COMMENT 'Nội dung chuyển khoản',
  `received_at` DATETIME NOT NULL COMMENT 'Thời điểm tiền về',
  `raw_payload` TEXT COMMENT 'Dữ liệu gốc',
  `payment_id` INT UNSIGNED COMMENT 'Mã thanh toán đã khớp',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblBankTransactions_payment_id` FOREIGN KEY (`payment_id`) REFERENCES `tblPayments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Giao dịch ngân hàng';

CREATE TABLE `tblMailQueue` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thư',
  `order_id` INT UNSIGNED COMMENT 'Mã đơn',
  `recipient` VARCHAR(150) NOT NULL COMMENT 'Email người nhận',
  `subject` VARCHAR(200) NOT NULL COMMENT 'Tiêu đề',
  `body` TEXT NOT NULL COMMENT 'Nội dung biên nhận',
  `status` ENUM('pending', 'sent', 'dropped') NOT NULL DEFAULT 'pending' COMMENT 'Trạng thái gửi',
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần đã thử',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `sent_at` DATETIME COMMENT 'Thời điểm gửi',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblMailQueue_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thư chờ gửi';

CREATE TABLE `tblCodHandovers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã phiếu',
  `shipper_id` INT UNSIGNED NOT NULL COMMENT 'Người giao nộp tiền',
  `receiver_id` INT UNSIGNED NOT NULL COMMENT 'Người nhận tiền',
  `handed_at` DATETIME NOT NULL COMMENT 'Thời điểm bàn giao',
  `expected_amount` INT UNSIGNED NOT NULL COMMENT 'Số tiền phải nộp',
  `actual_amount` INT UNSIGNED NOT NULL COMMENT 'Số tiền thực nộp',
  `difference` INT NOT NULL DEFAULT 0 COMMENT 'Chênh lệch',
  `note` VARCHAR(255) COMMENT 'Ghi chú',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblCodHandovers_shipper_id` FOREIGN KEY (`shipper_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblCodHandovers_receiver_id` FOREIGN KEY (`receiver_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phiếu bàn giao COD';

CREATE TABLE `tblCodHandoverOrders` (
  `handover_id` INT UNSIGNED NOT NULL COMMENT 'Mã phiếu',
  `order_id` INT UNSIGNED NOT NULL COMMENT 'Mã đơn COD',
  `amount` INT UNSIGNED NOT NULL COMMENT 'Số tiền thu của đơn',
  PRIMARY KEY (`handover_id`, `order_id`),
  CONSTRAINT `fk_tblCodHandoverOrders_handover_id` FOREIGN KEY (`handover_id`) REFERENCES `tblCodHandovers` (`id`),
  CONSTRAINT `fk_tblCodHandoverOrders_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đơn trong phiếu bàn giao';

CREATE TABLE `tblChannelDailySummaries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản tổng kết',
  `channel_id` INT UNSIGNED NOT NULL COMMENT 'Mã kênh sàn',
  `summary_date` DATE NOT NULL COMMENT 'Ngày',
  `order_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số đơn',
  `gross_revenue` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Doanh thu trước phí',
  `channel_fee` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phí sàn',
  `received_amount` INT UNSIGNED COMMENT 'Tiền sàn thực trả',
  `note` VARCHAR(255) COMMENT 'Ghi chú',
  `created_by` INT UNSIGNED COMMENT 'Người nhập',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblChannelDailySummaries_channel_id` FOREIGN KEY (`channel_id`) REFERENCES `tblSalesChannels` (`id`),
  CONSTRAINT `fk_tblChannelDailySummaries_created_by` FOREIGN KEY (`created_by`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tổng kết doanh thu sàn';

CREATE TABLE `tblCoupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã mã giảm giá',
  `code` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Mã code',
  `description` VARCHAR(255) COMMENT 'Mô tả',
  `type` ENUM('percent', 'fixed', 'free_shipping') NOT NULL COMMENT 'Loại',
  `value` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá trị giảm',
  `min_order` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Đơn tối thiểu',
  `max_discount` INT UNSIGNED COMMENT 'Giảm tối đa',
  `usage_limit` INT UNSIGNED COMMENT 'Tổng lượt dùng',
  `per_user_limit` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Lượt mỗi khách',
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lượt đã dùng',
  `new_customer_only` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Chỉ khách mới',
  `points_cost` INT UNSIGNED COMMENT 'Điểm để đổi',
  `starts_at` DATETIME NOT NULL COMMENT 'Bắt đầu hiệu lực',
  `ends_at` DATETIME NOT NULL COMMENT 'Hết hiệu lực',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang dùng',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Mã giảm giá';

CREATE TABLE `tblPromotions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã chương trình',
  `name` VARCHAR(150) NOT NULL COMMENT 'Tên chương trình',
  `type` ENUM('category_discount', 'buy_x_discount_y') NOT NULL COMMENT 'Loại',
  `discount_percent` TINYINT UNSIGNED NOT NULL COMMENT 'Mức giảm',
  `target_category_id` INT UNSIGNED NOT NULL COMMENT 'Danh mục được giảm',
  `trigger_category_id` INT UNSIGNED COMMENT 'Danh mục phải mua kèm',
  `daily_start` TIME COMMENT 'Giờ bắt đầu trong ngày',
  `daily_end` TIME COMMENT 'Giờ kết thúc trong ngày',
  `starts_at` DATETIME NOT NULL COMMENT 'Bắt đầu',
  `ends_at` DATETIME NOT NULL COMMENT 'Kết thúc',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang dùng',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblPromotions_target_category_id` FOREIGN KEY (`target_category_id`) REFERENCES `tblCategories` (`id`),
  CONSTRAINT `fk_tblPromotions_trigger_category_id` FOREIGN KEY (`trigger_category_id`) REFERENCES `tblCategories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chương trình khuyến mãi';

CREATE TABLE `tblUserCoupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghi',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `coupon_id` INT UNSIGNED NOT NULL COMMENT 'Mã giảm giá',
  `used_order_id` INT UNSIGNED COMMENT 'Đơn đã dùng mã',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblUserCoupons_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblUserCoupons_coupon_id` FOREIGN KEY (`coupon_id`) REFERENCES `tblCoupons` (`id`),
  CONSTRAINT `fk_tblUserCoupons_used_order_id` FOREIGN KEY (`used_order_id`) REFERENCES `tblOrders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ví mã của khách';

CREATE TABLE `tblCouponUsages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã lượt dùng',
  `coupon_id` INT UNSIGNED NOT NULL COMMENT 'Mã giảm giá',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `order_id` INT UNSIGNED NOT NULL COMMENT 'Mã đơn',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblCouponUsages_coupon_id` FOREIGN KEY (`coupon_id`) REFERENCES `tblCoupons` (`id`),
  CONSTRAINT `fk_tblCouponUsages_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblCouponUsages_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lượt dùng mã';

CREATE TABLE `tblReviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã đánh giá',
  `product_id` INT UNSIGNED NOT NULL COMMENT 'Mã món',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã khách',
  `order_id` INT UNSIGNED NOT NULL COMMENT 'Mã đơn đã mua',
  `rating` TINYINT UNSIGNED NOT NULL COMMENT 'Số sao',
  `comment` VARCHAR(1000) COMMENT 'Nội dung',
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hiện',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblReviews_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`),
  CONSTRAINT `fk_tblReviews_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblReviews_order_id` FOREIGN KEY (`order_id`) REFERENCES `tblOrders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đánh giá';

CREATE TABLE `tblContacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã liên hệ',
  `name` VARCHAR(100) NOT NULL COMMENT 'Họ tên',
  `email` VARCHAR(150) NOT NULL COMMENT 'Email',
  `phone` VARCHAR(15) COMMENT 'Số điện thoại',
  `message` TEXT NOT NULL COMMENT 'Nội dung',
  `status` ENUM('new', 'handled') NOT NULL DEFAULT 'new' COMMENT 'Trạng thái',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Liên hệ';

CREATE TABLE `tblCustomerEmails` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thư',
  `sender_id` INT UNSIGNED NOT NULL COMMENT 'Người gửi',
  `recipient` VARCHAR(150) NOT NULL COMMENT 'Email người nhận',
  `subject` VARCHAR(200) NOT NULL COMMENT 'Tiêu đề',
  `body` TEXT NOT NULL COMMENT 'Nội dung',
  `status` ENUM('draft', 'sent') NOT NULL DEFAULT 'draft' COMMENT 'Trạng thái',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  `sent_at` DATETIME COMMENT 'Thời điểm gửi',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblCustomerEmails_sender_id` FOREIGN KEY (`sender_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Email chăm sóc khách';

CREATE TABLE `tblPosts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bài viết',
  `category` VARCHAR(50) NOT NULL COMMENT 'Chuyên mục',
  `title` VARCHAR(200) NOT NULL COMMENT 'Tiêu đề',
  `slug` VARCHAR(220) NOT NULL UNIQUE COMMENT 'Đường dẫn thân thiện',
  `thumbnail_url` VARCHAR(500) COMMENT 'Ảnh đại diện',
  `excerpt` VARCHAR(500) COMMENT 'Tóm tắt',
  `content` MEDIUMTEXT COMMENT 'Nội dung',
  `author_id` INT UNSIGNED COMMENT 'Người viết',
  `is_published` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đã đăng',
  `published_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm đăng',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblPosts_author_id` FOREIGN KEY (`author_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tin tức';

CREATE TABLE `tblPostComments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bình luận',
  `post_id` INT UNSIGNED NOT NULL COMMENT 'Mã bài viết',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `content` VARCHAR(1000) NOT NULL COMMENT 'Nội dung',
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Đang hiện',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblPostComments_post_id` FOREIGN KEY (`post_id`) REFERENCES `tblPosts` (`id`),
  CONSTRAINT `fk_tblPostComments_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bình luận';

CREATE TABLE `tblBanners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã banner',
  `type` ENUM('slide', 'popup') NOT NULL COMMENT 'Loại',
  `title` VARCHAR(150) COMMENT 'Tiêu đề',
  `image_url` VARCHAR(500) NOT NULL COMMENT 'Ảnh',
  `link` VARCHAR(255) COMMENT 'Liên kết',
  `sort_order` INT NOT NULL DEFAULT 0 COMMENT 'Thứ tự',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Trạng thái',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Banner';

CREATE TABLE `tblSuppliers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nhà cung cấp',
  `name` VARCHAR(150) NOT NULL COMMENT 'Tên nhà cung cấp',
  `phone` VARCHAR(15) COMMENT 'Số điện thoại',
  `address` VARCHAR(255) COMMENT 'Địa chỉ',
  `note` VARCHAR(255) COMMENT 'Ghi chú',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhà cung cấp';

CREATE TABLE `tblIngredients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã nguyên liệu',
  `name` VARCHAR(150) NOT NULL COMMENT 'Tên nguyên liệu',
  `unit` VARCHAR(20) NOT NULL COMMENT 'Đơn vị tính',
  `stock_qty` DECIMAL(12,3) NOT NULL DEFAULT 0 COMMENT 'Tồn kho',
  `min_qty` DECIMAL(12,3) NOT NULL DEFAULT 0 COMMENT 'Tồn tối thiểu',
  `avg_cost` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá vốn bình quân',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nguyên liệu';

CREATE TABLE `tblProductIngredients` (
  `product_id` INT UNSIGNED NOT NULL COMMENT 'Mã món',
  `ingredient_id` INT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `quantity` DECIMAL(12,3) NOT NULL COMMENT 'Lượng dùng',
  PRIMARY KEY (`product_id`, `ingredient_id`),
  CONSTRAINT `fk_tblProductIngredients_product_id` FOREIGN KEY (`product_id`) REFERENCES `tblProducts` (`id`),
  CONSTRAINT `fk_tblProductIngredients_ingredient_id` FOREIGN KEY (`ingredient_id`) REFERENCES `tblIngredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Định mức món';

CREATE TABLE `tblPurchaseRequests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu',
  `requested_by` INT UNSIGNED NOT NULL COMMENT 'Người lập',
  `ingredient_id` INT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `quantity` DECIMAL(12,3) NOT NULL COMMENT 'Số lượng cần nhập',
  `reason` VARCHAR(255) COMMENT 'Lý do',
  `status` ENUM('pending', 'approved', 'rejected', 'closed') NOT NULL DEFAULT 'pending' COMMENT 'Trạng thái duyệt',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblPurchaseRequests_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblPurchaseRequests_ingredient_id` FOREIGN KEY (`ingredient_id`) REFERENCES `tblIngredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yêu cầu nhập hàng';

CREATE TABLE `tblStockReceipts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã phiếu nhập',
  `code` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Mã phiếu',
  `request_id` INT UNSIGNED COMMENT 'Yêu cầu nhập liên kết',
  `supplier_id` INT UNSIGNED NOT NULL COMMENT 'Mã nhà cung cấp',
  `staff_id` INT UNSIGNED COMMENT 'Người lập',
  `total` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tổng tiền',
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending' COMMENT 'Trạng thái duyệt',
  `note` VARCHAR(255) COMMENT 'Ghi chú',
  `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm nhập',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblStockReceipts_request_id` FOREIGN KEY (`request_id`) REFERENCES `tblPurchaseRequests` (`id`),
  CONSTRAINT `fk_tblStockReceipts_supplier_id` FOREIGN KEY (`supplier_id`) REFERENCES `tblSuppliers` (`id`),
  CONSTRAINT `fk_tblStockReceipts_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phiếu nhập hàng';

CREATE TABLE `tblStockReceiptItems` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng phiếu',
  `receipt_id` INT UNSIGNED NOT NULL COMMENT 'Mã phiếu nhập',
  `ingredient_id` INT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `quantity` DECIMAL(12,3) NOT NULL COMMENT 'Số lượng',
  `unit_cost` INT UNSIGNED NOT NULL COMMENT 'Đơn giá nhập',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblStockReceiptItems_receipt_id` FOREIGN KEY (`receipt_id`) REFERENCES `tblStockReceipts` (`id`),
  CONSTRAINT `fk_tblStockReceiptItems_ingredient_id` FOREIGN KEY (`ingredient_id`) REFERENCES `tblIngredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Dòng phiếu nhập';

CREATE TABLE `tblStockCounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã phiếu kiểm',
  `code` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Mã phiếu',
  `staff_id` INT UNSIGNED COMMENT 'Người lập',
  `note` VARCHAR(255) COMMENT 'Ghi chú',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblStockCounts_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phiếu kiểm kho';

CREATE TABLE `tblStockCountItems` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã dòng phiếu',
  `stock_count_id` INT UNSIGNED NOT NULL COMMENT 'Mã phiếu kiểm',
  `ingredient_id` INT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `system_qty` DECIMAL(12,3) NOT NULL COMMENT 'Tồn trên hệ thống',
  `actual_qty` DECIMAL(12,3) NOT NULL COMMENT 'Tồn đếm thực tế',
  `reason` VARCHAR(255) COMMENT 'Lý do lệch',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblStockCountItems_stock_count_id` FOREIGN KEY (`stock_count_id`) REFERENCES `tblStockCounts` (`id`),
  CONSTRAINT `fk_tblStockCountItems_ingredient_id` FOREIGN KEY (`ingredient_id`) REFERENCES `tblIngredients` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Dòng phiếu kiểm';

CREATE TABLE `tblStockMovements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghi',
  `ingredient_id` INT UNSIGNED NOT NULL COMMENT 'Mã nguyên liệu',
  `type` ENUM('in', 'out', 'adjust') NOT NULL COMMENT 'Loại',
  `quantity` DECIMAL(12,3) NOT NULL COMMENT 'Số lượng',
  `ref_type` ENUM('purchase', 'order', 'count', 'manual') NOT NULL COMMENT 'Loại chứng từ',
  `ref_id` INT UNSIGNED COMMENT 'Mã chứng từ',
  `note` VARCHAR(255) COMMENT 'Ghi chú',
  `staff_id` INT UNSIGNED COMMENT 'Người làm',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblStockMovements_ingredient_id` FOREIGN KEY (`ingredient_id`) REFERENCES `tblIngredients` (`id`),
  CONSTRAINT `fk_tblStockMovements_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sổ kho';

CREATE TABLE `tblChangeRequests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã yêu cầu',
  `type` ENUM('purchase_request', 'receipt', 'stock_count', 'master_data') NOT NULL COMMENT 'Loại yêu cầu',
  `ref_id` INT UNSIGNED COMMENT 'Mã chứng từ liên quan',
  `requested_by` INT UNSIGNED NOT NULL COMMENT 'Người lập',
  `before_data` TEXT COMMENT 'Dữ liệu trước',
  `after_data` TEXT COMMENT 'Dữ liệu sau',
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending' COMMENT 'Trạng thái',
  `reviewed_by` INT UNSIGNED COMMENT 'Người duyệt',
  `reviewed_at` DATETIME COMMENT 'Thời điểm duyệt',
  `reject_reason` VARCHAR(200) COMMENT 'Lý do từ chối',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblChangeRequests_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblChangeRequests_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yêu cầu thay đổi kho';

CREATE TABLE `tblStaffProfiles` (
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Mã tài khoản',
  `position` VARCHAR(100) COMMENT 'Chức vụ',
  `hourly_wage` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Lương theo giờ',
  `hired_at` DATE COMMENT 'Ngày vào làm',
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_tblStaffProfiles_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hồ sơ nhân viên';

CREATE TABLE `tblNotifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã thông báo',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Người nhận',
  `change_request_id` INT UNSIGNED COMMENT 'Yêu cầu liên quan',
  `result` ENUM('approved', 'rejected') NOT NULL COMMENT 'Kết quả duyệt',
  `reason` VARCHAR(200) COMMENT 'Lý do từ chối',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Đã đọc',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblNotifications_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`),
  CONSTRAINT `fk_tblNotifications_change_request_id` FOREIGN KEY (`change_request_id`) REFERENCES `tblChangeRequests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Thông báo';

CREATE TABLE `tblActivityLogs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã bản ghi',
  `user_id` INT UNSIGNED COMMENT 'Người làm',
  `action` VARCHAR(50) NOT NULL COMMENT 'Hành động',
  `entity` VARCHAR(50) COMMENT 'Đối tượng',
  `entity_id` INT UNSIGNED COMMENT 'Mã đối tượng',
  `detail` VARCHAR(500) COMMENT 'Chi tiết',
  `ip` VARCHAR(45) COMMENT 'Địa chỉ IP',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblActivityLogs_user_id` FOREIGN KEY (`user_id`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhật ký thao tác';

CREATE TABLE `tblApiTokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Mã khoá',
  `name` VARCHAR(100) NOT NULL COMMENT 'Tên ứng dụng dùng khoá',
  `token_hash` CHAR(64) NOT NULL UNIQUE COMMENT 'Khoá đã băm',
  `scopes` VARCHAR(255) NOT NULL COMMENT 'Quyền',
  `expires_at` DATETIME COMMENT 'Hạn dùng',
  `is_revoked` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Đã thu hồi',
  `last_used_at` DATETIME COMMENT 'Lần dùng gần nhất',
  `created_by` INT UNSIGNED NOT NULL COMMENT 'Người cấp',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm tạo',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tblApiTokens_created_by` FOREIGN KEY (`created_by`) REFERENCES `tblUsers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Khoá API';

CREATE TABLE `tblSettings` (
  `key` VARCHAR(50) NOT NULL COMMENT 'Khoá cấu hình',
  `value` TEXT COMMENT 'Giá trị',
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cấu hình';

SET FOREIGN_KEY_CHECKS = 1;
