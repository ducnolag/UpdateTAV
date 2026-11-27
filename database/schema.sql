-- Tiệm Ăn Vặt Ngon Nhất Thế Giới - lược đồ CSDL bản 2 (MariaDB/MySQL, InnoDB, utf8mb4)
-- Tiền tệ lưu bằng số nguyên VND.
-- Nhóm bảng: A tài khoản - thành viên, B sản phẩm, C bán hàng, D nội dung,
--            E kho - nhập hàng, F nhân viên - hệ thống.

CREATE DATABASE IF NOT EXISTS tiem_an_vat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tiem_an_vat;
SET NAMES utf8mb4;

-- =====================================================================
-- A. TÀI KHOẢN - THÀNH VIÊN
-- =====================================================================
CREATE TABLE membership_tiers (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(50) NOT NULL,
  min_spent        INT UNSIGNED NOT NULL DEFAULT 0,      -- tổng chi tiêu tối thiểu để đạt hạng
  discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- chiết khấu của hạng
  max_discount     INT UNSIGNED NULL
) ENGINE=InnoDB;

CREATE TABLE users (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name         VARCHAR(100) NOT NULL,
  email             VARCHAR(150) NOT NULL UNIQUE,
  phone             VARCHAR(15),
  password_hash     VARCHAR(255) NULL,                   -- NULL: tài khoản chỉ đăng nhập bằng Google
  avatar_url        VARCHAR(500) NULL,
  role              ENUM('customer','staff','shipper','owner') NOT NULL DEFAULT 'customer',  -- shipper: nhân viên giao hàng
  status            ENUM('active','locked') NOT NULL DEFAULT 'active',
  tier_id           INT UNSIGNED NULL,
  points            INT UNSIGNED NOT NULL DEFAULT 0,     -- điểm đang có
  total_spent       INT UNSIGNED NOT NULL DEFAULT 0,     -- tổng chi tiêu các đơn đã hoàn tất
  email_verified_at DATETIME NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tier_id) REFERENCES membership_tiers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tài khoản bên ngoài liên kết với người dùng (Google)
CREATE TABLE user_identities (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  provider     ENUM('google') NOT NULL,
  provider_uid VARCHAR(64) NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_identity (provider, provider_uid)
) ENGINE=InnoDB;

-- Mã 6 số đặt lại mật khẩu gửi qua email; chỉ lưu bản băm, có hạn dùng và giới hạn số lần nhập sai
CREATE TABLE password_reset_codes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  code_hash  CHAR(64) NOT NULL,
  attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (user_id, created_at)
) ENGINE=InnoDB;

-- Ghi lại các lần đăng nhập sai để khoá tạm khi thử quá nhiều lần
CREATE TABLE login_attempts (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (email, created_at),
  INDEX (ip, created_at)
) ENGINE=InnoDB;

-- Khu vực nhận giao hàng và phí ship (tiệm chỉ giao một số quận)
CREATE TABLE delivery_zones (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  shipping_fee INT UNSIGNED NOT NULL DEFAULT 0,
  is_active    TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  receiver_name VARCHAR(100) NOT NULL,
  phone         VARCHAR(15) NOT NULL,
  address_line  VARCHAR(255) NOT NULL,
  zone_id       INT UNSIGNED NOT NULL,
  is_default    TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (zone_id) REFERENCES delivery_zones(id)
) ENGINE=InnoDB;

-- =====================================================================
-- B. SẢN PHẨM
-- =====================================================================
CREATE TABLE categories (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id  INT UNSIGNED NULL,                          -- danh mục cha (NULL: nhóm chính)
  name       VARCHAR(100) NOT NULL,
  slug       VARCHAR(120) NOT NULL UNIQUE,
  image_url  VARCHAR(500),
  sort_order INT NOT NULL DEFAULT 0,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE products (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id     INT UNSIGNED NOT NULL,
  name            VARCHAR(150) NOT NULL,
  slug            VARCHAR(170) NOT NULL UNIQUE,          -- dùng cho URL thân thiện
  description     TEXT,
  price           INT UNSIGNED NOT NULL,                 -- giá bán trên website
  price_old       INT UNSIGNED NULL,
  image_url       VARCHAR(500),                          -- đường dẫn ảnh (Cloudinary)
  image_public_id VARCHAR(200) NULL,                     -- mã ảnh trên Cloudinary để xoá/thay
  is_combo        TINYINT(1) NOT NULL DEFAULT 0,
  status          ENUM('available','sold_out','hidden') NOT NULL DEFAULT 'available',
  sold_count      INT UNSIGNED NOT NULL DEFAULT 0,
  rating_avg      DECIMAL(2,1) NOT NULL DEFAULT 0,
  rating_count    INT UNSIGNED NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  INDEX (status, sold_count),
  FULLTEXT INDEX ft_product (name, description)
) ENGINE=InnoDB;

-- Nhóm lựa chọn của món (Độ cay, Size, "Chọn 2 mì" của combo...)
CREATE TABLE product_options (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  name       VARCHAR(100) NOT NULL,
  min_select TINYINT UNSIGNED NOT NULL DEFAULT 1,        -- 0: không bắt buộc
  max_select TINYINT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_option_choices (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  option_id    INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,
  price_delta  INT NOT NULL DEFAULT 0,                   -- cộng thêm vào giá món
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (option_id) REFERENCES product_options(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- C. BÁN HÀNG
-- =====================================================================
-- Kênh bán: website, tại quầy (own) và các sàn (platform)
CREATE TABLE sales_channels (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(30) NOT NULL UNIQUE,
  name            VARCHAR(100) NOT NULL,
  type            ENUM('own','platform') NOT NULL DEFAULT 'own',
  commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0,       -- % phí sàn
  is_active       TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Giá bán riêng theo kênh (giá trên sàn thường cao hơn website)
CREATE TABLE product_channel_prices (
  product_id INT UNSIGNED NOT NULL,
  channel_id INT UNSIGNED NOT NULL,
  price      INT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, channel_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (channel_id) REFERENCES sales_channels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Mã giảm giá do khách nhập
CREATE TABLE coupons (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code              VARCHAR(30) NOT NULL UNIQUE,
  description       VARCHAR(255),
  type              ENUM('percent','fixed','free_shipping') NOT NULL,
  value             INT UNSIGNED NOT NULL DEFAULT 0,     -- % hoặc số tiền; free_shipping: mức miễn tối đa
  min_order         INT UNSIGNED NOT NULL DEFAULT 0,
  max_discount      INT UNSIGNED NULL,
  usage_limit       INT UNSIGNED NULL,                   -- tổng lượt dùng (NULL: không giới hạn)
  per_user_limit    INT UNSIGNED NOT NULL DEFAULT 1,
  used_count        INT UNSIGNED NOT NULL DEFAULT 0,
  new_customer_only TINYINT(1) NOT NULL DEFAULT 0,
  points_cost       INT UNSIGNED NULL,                   -- số điểm để đổi lấy mã (NULL: mã công khai)
  starts_at         DATETIME NOT NULL,
  ends_at           DATETIME NOT NULL,
  is_active         TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Chương trình khuyến mãi tự áp dụng: giảm theo danh mục/khung giờ, mua X giảm Y
CREATE TABLE promotions (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name                VARCHAR(150) NOT NULL,
  type                ENUM('category_discount','buy_x_discount_y') NOT NULL,
  discount_percent    TINYINT UNSIGNED NOT NULL,
  target_category_id  INT UNSIGNED NOT NULL,             -- danh mục được giảm (Y)
  trigger_category_id INT UNSIGNED NULL,                 -- danh mục phải mua kèm (X), chỉ với buy_x_discount_y
  daily_start         TIME NULL,                         -- khung giờ áp dụng trong ngày (có thể qua nửa đêm)
  daily_end           TIME NULL,
  starts_at           DATETIME NOT NULL,
  ends_at             DATETIME NOT NULL,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (target_category_id)  REFERENCES categories(id),
  FOREIGN KEY (trigger_category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- Giỏ hàng (Giỏ - Chi tiết giỏ). Thành viên: một giỏ theo user_id. Khách vãng lai: một giỏ nhận diện bằng
-- mã ngẫu nhiên trong cookie tav_cart; CSDL chỉ lưu bản băm SHA-256 của mã. Khi khách đăng nhập, giỏ vãng lai
-- được gộp vào giỏ thành viên rồi xoá (kèm xoá cookie).
CREATE TABLE carts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,                          -- NULL: giỏ của khách vãng lai
  token_hash CHAR(64) NULL,                              -- SHA-256 của mã trong cookie (chỉ giỏ vãng lai)
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_user (user_id),
  UNIQUE KEY uq_cart_token (token_hash),
  KEY idx_cart_updated (updated_at),
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Chi tiết giỏ. KHÔNG lưu giá: giá luôn tính lại từ bảng products khi hiển thị/đặt hàng.
CREATE TABLE cart_items (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  choice_ids VARCHAR(255) NOT NULL DEFAULT '',           -- id các lựa chọn, sắp tăng dần: "3,17"
  quantity   SMALLINT UNSIGNED NOT NULL,
  note       VARCHAR(255),
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_cart_line (cart_id, product_id, choice_ids)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code               VARCHAR(20) NOT NULL UNIQUE,
  channel_id         INT UNSIGNED NOT NULL,
  external_code      VARCHAR(50) NULL,                   -- mã đơn trên sàn
  user_id            INT UNSIGNED NULL,                  -- NULL: đơn tại quầy/đơn sàn
  staff_id           INT UNSIGNED NULL,                  -- nhân viên tạo hoặc xử lý
  shipper_id         INT UNSIGNED NULL,                  -- nhân viên giao hàng được phân công
  fulfillment        ENUM('delivery','pickup') NOT NULL DEFAULT 'delivery',
  receiver_name      VARCHAR(100),
  phone              VARCHAR(15),
  address            VARCHAR(255),
  zone_id            INT UNSIGNED NULL,
  note               VARCHAR(500),
  subtotal           INT UNSIGNED NOT NULL,              -- tổng tiền hàng
  promotion_discount INT UNSIGNED NOT NULL DEFAULT 0,    -- giảm từ chương trình tự động
  coupon_discount    INT UNSIGNED NOT NULL DEFAULT 0,    -- giảm từ mã
  shipping_fee       INT UNSIGNED NOT NULL DEFAULT 0,
  shipping_discount  INT UNSIGNED NOT NULL DEFAULT 0,
  channel_fee        INT UNSIGNED NOT NULL DEFAULT 0,    -- phí sàn thu của tiệm
  total              INT UNSIGNED NOT NULL,              -- khách phải trả
  coupon_id          INT UNSIGNED NULL,
  points_earned      INT UNSIGNED NOT NULL DEFAULT 0,
  payment_method     ENUM('cod','bank_qr','vnpay','cash','channel') NOT NULL DEFAULT 'cod',
  payment_status     ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  status             ENUM('pending','confirmed','preparing','shipping','failed','completed','cancelled') NOT NULL DEFAULT 'pending',
  cancel_reason      VARCHAR(255) NULL,
  failed_reason      VARCHAR(255) NULL,                  -- lý do giao thất bại (người giao nhập)
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (channel_id) REFERENCES sales_channels(id),
  FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (staff_id)   REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (zone_id)    REFERENCES delivery_zones(id) ON DELETE SET NULL,
  FOREIGN KEY (coupon_id)  REFERENCES coupons(id) ON DELETE SET NULL,
  UNIQUE KEY uq_channel_external (channel_id, external_code),
  INDEX (status, created_at),
  INDEX (user_id, created_at),
  INDEX (channel_id, created_at),
  CONSTRAINT fk_orders_shipper FOREIGN KEY (shipper_id) REFERENCES users(id) ON DELETE SET NULL,
  KEY idx_orders_shipper_status (shipper_id, status)
) ENGINE=InnoDB;

-- Lưu tên và giá tại thời điểm mua để đơn cũ không đổi khi sửa sản phẩm
CREATE TABLE order_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id     INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NULL,
  product_name VARCHAR(150) NOT NULL,
  options_text VARCHAR(255),                           -- tên các lựa chọn lúc đặt, ví dụ "Độ cay: Cấp 3; Size: Lớn"
  choice_ids   VARCHAR(255) NOT NULL DEFAULT '',       -- id các lựa chọn, sắp tăng dần như cart_items (để đặt lại đúng lựa chọn)
  note         VARCHAR(255) NULL,                      -- ghi chú của khách cho món
  unit_price   INT UNSIGNED NOT NULL,
  quantity     SMALLINT UNSIGNED NOT NULL,
  line_total   INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tiền COD: người giao ghi nhận đã thu khi giao xong; quầy xác nhận đã nhận tiền bàn giao.
-- Mỗi đơn tối đa MỘT dòng (UNIQUE order_id) nên bấm lặp không ghi hai lần.
CREATE TABLE cod_handovers (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id       INT UNSIGNED NOT NULL,
  shipper_id     INT UNSIGNED NULL,
  amount         INT UNSIGNED NOT NULL,
  collected_at   DATETIME NOT NULL,
  handed_over_at DATETIME NULL,                          -- NULL: người giao còn giữ tiền, chưa nộp về quầy
  received_by    INT UNSIGNED NULL,                      -- nhân viên quầy xác nhận đã nhận tiền
  UNIQUE KEY uq_cod_order (order_id),
  KEY idx_cod_pending (handed_over_at, shipper_id),
  CONSTRAINT fk_cod_order    FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_cod_shipper  FOREIGN KEY (shipper_id)  REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_cod_receiver FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  status     VARCHAR(20) NOT NULL,
  changed_by INT UNSIGNED NULL,
  note       VARCHAR(255),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Yêu cầu thanh toán online của đơn. transfer_content là nội dung chuyển khoản riêng của từng đơn,
-- in trong mã VietQR; hết expires_at mà chưa có tiền thì yêu cầu hết hạn.
CREATE TABLE payments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id         INT UNSIGNED NOT NULL,
  method           ENUM('bank_qr','vnpay') NOT NULL,
  transfer_content VARCHAR(30) NOT NULL UNIQUE,
  amount           INT UNSIGNED NOT NULL,
  status           ENUM('pending','paid','expired','refunded') NOT NULL DEFAULT 'pending',
  expires_at       DATETIME NOT NULL,
  customer_notified_at DATETIME NULL,                -- khách bấm "Tôi đã chuyển khoản": đơn không tự huỷ nữa, chờ nhân viên kiểm tra
  paid_at          DATETIME NULL,
  confirmed_by     INT UNSIGNED NULL,                    -- NULL: hệ thống tự xác nhận; có giá trị: nhân viên xác nhận tay
  refunded_at      DATETIME NULL,
  refund_note      VARCHAR(255) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id)     REFERENCES orders(id),
  FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Mọi giao dịch tiền vào do dịch vụ ngân hàng báo về. Khoá duy nhất (provider, provider_txn_id)
-- bảo đảm một giao dịch chỉ được ghi và xử lý một lần dù bị báo lặp.
CREATE TABLE bank_transactions (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider        VARCHAR(30) NOT NULL,
  provider_txn_id VARCHAR(100) NOT NULL,
  amount          INT UNSIGNED NOT NULL,
  content         VARCHAR(255),
  received_at     DATETIME NOT NULL,
  raw_payload     TEXT,
  payment_id      INT UNSIGNED NULL,                     -- yêu cầu thanh toán đã khớp (NULL: chưa khớp)
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
  UNIQUE KEY uq_bank_txn (provider, provider_txn_id)
) ENGINE=InnoDB;

CREATE TABLE coupon_usages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  coupon_id  INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  order_id   INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (order_id)  REFERENCES orders(id) ON DELETE CASCADE,
  INDEX (coupon_id, user_id)
) ENGINE=InnoDB;

-- Ví mã của khách: mã đổi bằng điểm
CREATE TABLE user_coupons (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  coupon_id     INT UNSIGNED NOT NULL,
  used_order_id INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)       REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (coupon_id)     REFERENCES coupons(id) ON DELETE CASCADE,
  FOREIGN KEY (used_order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Sổ điểm: mỗi lần cộng/trừ điểm là một dòng, users.points là số dư
CREATE TABLE point_transactions (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  order_id   INT UNSIGNED NULL,
  points     INT NOT NULL,                               -- dương: cộng, âm: trừ
  reason     VARCHAR(150) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  INDEX (user_id, created_at)
) ENGINE=InnoDB;

-- Mỗi món trong một đơn chỉ được đánh giá một lần, và chỉ bởi người đã mua
CREATE TABLE reviews (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  order_id   INT UNSIGNED NOT NULL,
  rating     TINYINT UNSIGNED NOT NULL,
  comment    VARCHAR(1000),
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  UNIQUE KEY uq_review (product_id, user_id, order_id)
) ENGINE=InnoDB;

-- Tổng kết doanh thu từng sàn theo ngày (chủ tiệm nhập) và số tiền sàn thực trả để đối soát
CREATE TABLE channel_daily_summaries (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel_id      INT UNSIGNED NOT NULL,
  summary_date    DATE NOT NULL,
  order_count     INT UNSIGNED NOT NULL DEFAULT 0,
  gross_revenue   INT UNSIGNED NOT NULL DEFAULT 0,       -- doanh thu trước phí
  channel_fee     INT UNSIGNED NOT NULL DEFAULT 0,       -- phí sàn (tự tính theo %, sửa được)
  received_amount INT UNSIGNED NULL,                     -- tiền sàn thực chuyển về (NULL: chưa đối soát)
  note            VARCHAR(255),
  created_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (channel_id) REFERENCES sales_channels(id),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  UNIQUE KEY uq_channel_day (channel_id, summary_date)
) ENGINE=InnoDB;

-- =====================================================================
-- D. NỘI DUNG
-- =====================================================================
CREATE TABLE posts (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category      VARCHAR(50) NOT NULL,
  title         VARCHAR(200) NOT NULL,
  slug          VARCHAR(220) NOT NULL UNIQUE,
  thumbnail_url VARCHAR(500),
  excerpt       VARCHAR(500),
  content       MEDIUMTEXT,
  author_id     INT UNSIGNED NULL,
  is_published  TINYINT(1) NOT NULL DEFAULT 1,
  published_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE post_comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  content    VARCHAR(1000) NOT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE banners (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type       ENUM('slide','popup') NOT NULL,
  title      VARCHAR(150),
  image_url  VARCHAR(500) NOT NULL,
  link       VARCHAR(255),
  sort_order INT NOT NULL DEFAULT 0,
  is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE contacts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  phone      VARCHAR(15),
  message    TEXT NOT NULL,
  status     ENUM('new','handled') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- E. KHO - NHẬP HÀNG
-- =====================================================================
CREATE TABLE suppliers (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name    VARCHAR(150) NOT NULL,
  phone   VARCHAR(15),
  address VARCHAR(255),
  note    VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE ingredients (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(150) NOT NULL,
  unit      VARCHAR(20) NOT NULL,                        -- gói, kg, lít, chai...
  stock_qty DECIMAL(12,3) NOT NULL DEFAULT 0,
  min_qty   DECIMAL(12,3) NOT NULL DEFAULT 0,            -- ngưỡng cảnh báo sắp hết
  avg_cost  INT UNSIGNED NOT NULL DEFAULT 0              -- giá vốn bình quân mỗi đơn vị
) ENGINE=InnoDB;

-- Định mức: một món dùng bao nhiêu nguyên liệu (để trừ kho và tính giá vốn)
CREATE TABLE product_ingredients (
  product_id    INT UNSIGNED NOT NULL,
  ingredient_id INT UNSIGNED NOT NULL,
  quantity      DECIMAL(12,3) NOT NULL,
  PRIMARY KEY (product_id, ingredient_id),
  FOREIGN KEY (product_id)    REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(id)
) ENGINE=InnoDB;

CREATE TABLE purchase_orders (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(20) NOT NULL UNIQUE,
  supplier_id INT UNSIGNED NOT NULL,
  staff_id    INT UNSIGNED NULL,
  total       INT UNSIGNED NOT NULL DEFAULT 0,
  note        VARCHAR(255),
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  FOREIGN KEY (staff_id)    REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE purchase_order_items (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_order_id INT UNSIGNED NOT NULL,
  ingredient_id     INT UNSIGNED NOT NULL,
  quantity          DECIMAL(12,3) NOT NULL,
  unit_cost         INT UNSIGNED NOT NULL,
  FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id)     REFERENCES ingredients(id)
) ENGINE=InnoDB;

-- Phiếu kiểm kho: so tồn trên hệ thống với tồn đếm thực tế
CREATE TABLE stock_counts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code       VARCHAR(20) NOT NULL UNIQUE,
  staff_id   INT UNSIGNED NULL,
  note       VARCHAR(255),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE stock_count_items (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  stock_count_id INT UNSIGNED NOT NULL,
  ingredient_id  INT UNSIGNED NOT NULL,
  system_qty     DECIMAL(12,3) NOT NULL,
  actual_qty     DECIMAL(12,3) NOT NULL,
  reason         VARCHAR(255),
  FOREIGN KEY (stock_count_id) REFERENCES stock_counts(id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id)  REFERENCES ingredients(id)
) ENGINE=InnoDB;

-- Sổ kho: mọi thay đổi tồn đều ghi một dòng (nhập hàng, xuất theo đơn, kiểm kho, điều chỉnh tay)
CREATE TABLE stock_movements (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ingredient_id INT UNSIGNED NOT NULL,
  type          ENUM('in','out','adjust') NOT NULL,
  quantity      DECIMAL(12,3) NOT NULL,                  -- âm khi giảm tồn
  ref_type      ENUM('purchase','order','count','manual') NOT NULL,
  ref_id        INT UNSIGNED NULL,
  note          VARCHAR(255),
  staff_id      INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(id),
  FOREIGN KEY (staff_id)      REFERENCES users(id) ON DELETE SET NULL,
  INDEX (ingredient_id, created_at)
) ENGINE=InnoDB;

-- =====================================================================
-- F. NHÂN VIÊN - HỆ THỐNG
-- =====================================================================
CREATE TABLE staff_profiles (
  user_id     INT UNSIGNED PRIMARY KEY,
  position    VARCHAR(100),
  hourly_wage INT UNSIGNED NOT NULL DEFAULT 0,
  hired_at    DATE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Nhật ký thao tác trong trang quản trị: ai làm gì, với đối tượng nào, lúc nào
CREATE TABLE activity_logs (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(50) NOT NULL,
  entity     VARCHAR(50),
  entity_id  INT UNSIGNED NULL,
  detail     VARCHAR(500),
  ip         VARCHAR(45),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (created_at)
) ENGINE=InnoDB;

-- Cấu hình chung: giờ mở cửa, tỉ lệ tích điểm, thông tin tài khoản nhận chuyển khoản...
CREATE TABLE settings (
  `key`   VARCHAR(50) PRIMARY KEY,
  `value` TEXT
) ENGINE=InnoDB;

-- =====================================================================
-- DỮ LIỆU NỀN (chủ tiệm sửa được trong trang quản trị)
-- =====================================================================
INSERT INTO sales_channels (code, name, type) VALUES
  ('web',        'Website',    'own'),
  ('store',      'Tại quầy',   'own'),
  ('shopeefood', 'ShopeeFood', 'platform'),
  ('grabfood',   'GrabFood',   'platform'),
  ('xanhsm',     'Xanh SM',    'platform');

INSERT INTO delivery_zones (name) VALUES ('Đống Đa'), ('Hoàn Kiếm'), ('Hai Bà Trưng');

INSERT INTO membership_tiers (name, min_spent) VALUES ('Thành viên', 0);

-- Token truy cập Web API (Bearer token). Chỉ lưu SHA-256 của token, có hạn dùng và thu hồi được.
CREATE TABLE api_tokens (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,
  token_hash   CHAR(64) NOT NULL,
  last_used_at DATETIME NULL,
  expires_at   DATETIME NOT NULL,
  revoked_at   DATETIME NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_api_token (token_hash),
  KEY idx_api_token_user (user_id),
  CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- PHIÊN BẢN CẤU TRÚC: CSDL tạo từ file này đã có sẵn mọi thay đổi trong database/migrations,
-- nên đánh dấu là đã chạy để "php database/migrate.php" không chạy lại.
-- =====================================================================
CREATE TABLE schema_migrations (
  name       VARCHAR(100) PRIMARY KEY,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO schema_migrations (name) VALUES
  ('001_carts_cookie_token.sql'),
  ('002_shipper_cod_handover.sql'),
  ('003_api_tokens.sql');
