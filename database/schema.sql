-- Tiệm ăn vặt ngon nhất thế giới - lược đồ CSDL (MariaDB/MySQL, InnoDB, utf8mb4)
-- Tiền tệ lưu bằng số nguyên VND. Nhóm bảng: A tài khoản, B danh mục hàng, C bán hàng,
-- D nội dung, E kho - nhập hàng, F nhân viên, G hệ thống.

CREATE DATABASE IF NOT EXISTS tiem_an_vat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tiem_an_vat;
SET NAMES utf8mb4;

-- ===== A. TÀI KHOẢN =====
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(15),
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('customer','staff','manager','admin') NOT NULL DEFAULT 'customer',
  status        ENUM('active','locked') NOT NULL DEFAULT 'active',
  points        INT UNSIGNED NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  receiver_name VARCHAR(100) NOT NULL,
  phone         VARCHAR(15) NOT NULL,
  address_line  VARCHAR(255) NOT NULL,
  district      VARCHAR(100),
  city          VARCHAR(100),
  is_default    TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (token_hash)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (email, created_at),
  INDEX (ip, created_at)
) ENGINE=InnoDB;

-- ===== B. DANH MỤC HÀNG =====
CREATE TABLE categories (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  slug       VARCHAR(120) NOT NULL UNIQUE,
  image      VARCHAR(255),
  sort_order INT NOT NULL DEFAULT 0,
  is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE products (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id  INT UNSIGNED NOT NULL,
  name         VARCHAR(150) NOT NULL,
  slug         VARCHAR(170) NOT NULL UNIQUE,
  description  TEXT,
  price        INT UNSIGNED NOT NULL,
  price_old    INT UNSIGNED NULL,
  image        VARCHAR(255),
  status       ENUM('available','sold_out','hidden') NOT NULL DEFAULT 'available',
  sold_count   INT UNSIGNED NOT NULL DEFAULT 0,
  rating_avg   DECIMAL(2,1) NOT NULL DEFAULT 0,
  rating_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  FULLTEXT INDEX ft_product (name, description)
) ENGINE=InnoDB;

-- Thuộc tính lựa chọn của món (Độ cay, Size, Topping...) và các giá trị của nó
CREATE TABLE product_options (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  name        VARCHAR(100) NOT NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_option_choices (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  option_id   INT UNSIGNED NOT NULL,
  name        VARCHAR(100) NOT NULL,
  price_delta INT NOT NULL DEFAULT 0,
  FOREIGN KEY (option_id) REFERENCES product_options(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== C. BÁN HÀNG =====
-- Kênh bán: website, tại quầy và các sàn (đơn sàn do nhân viên nhập hoặc nhập từ file đối soát)
CREATE TABLE sales_channels (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(30) NOT NULL UNIQUE,
  name            VARCHAR(100) NOT NULL,
  commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0,   -- % phí sàn
  is_active       TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(30) NOT NULL UNIQUE,
  type         ENUM('percent','fixed') NOT NULL,
  value        INT UNSIGNED NOT NULL,
  min_order    INT UNSIGNED NOT NULL DEFAULT 0,
  max_discount INT UNSIGNED NULL,
  usage_limit  INT UNSIGNED NULL,
  used_count   INT UNSIGNED NOT NULL DEFAULT 0,
  starts_at    DATETIME NOT NULL,
  ends_at      DATETIME NOT NULL,
  is_active    TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE orders (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code           VARCHAR(20) NOT NULL UNIQUE,
  channel_id     INT UNSIGNED NOT NULL,
  external_code  VARCHAR(50) NULL,                   -- mã đơn trên sàn
  user_id        INT UNSIGNED NULL,                  -- khách thành viên (NULL: khách vãng lai/đơn sàn)
  staff_id       INT UNSIGNED NULL,                  -- nhân viên tạo/xử lý đơn
  receiver_name  VARCHAR(100),
  phone          VARCHAR(15),
  address        VARCHAR(255),
  note           VARCHAR(500),
  subtotal       INT UNSIGNED NOT NULL,
  discount       INT UNSIGNED NOT NULL DEFAULT 0,
  shipping_fee   INT UNSIGNED NOT NULL DEFAULT 0,
  channel_fee    INT UNSIGNED NOT NULL DEFAULT 0,    -- phí sàn thu của cửa hàng
  total          INT UNSIGNED NOT NULL,              -- khách phải trả
  coupon_id      INT UNSIGNED NULL,
  payment_method ENUM('cod','bank_transfer','vnpay','momo','channel') NOT NULL DEFAULT 'cod',
  payment_status ENUM('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  status         ENUM('pending','confirmed','preparing','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  cancel_reason  VARCHAR(255) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (channel_id) REFERENCES sales_channels(id),
  FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (staff_id)   REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (coupon_id)  REFERENCES coupons(id) ON DELETE SET NULL,
  UNIQUE KEY uq_channel_external (channel_id, external_code),
  INDEX (status, created_at),
  INDEX (user_id, created_at)
) ENGINE=InnoDB;

-- Lưu lại tên và giá tại thời điểm mua để đơn cũ không đổi khi sửa sản phẩm
CREATE TABLE order_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id     INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NULL,
  product_name VARCHAR(150) NOT NULL,
  options_text VARCHAR(255),
  unit_price   INT UNSIGNED NOT NULL,
  quantity     INT UNSIGNED NOT NULL,
  line_total   INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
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

-- Giao dịch cổng thanh toán; txn_ref duy nhất để chống xử lý trùng khi cổng gọi lại (IPN)
CREATE TABLE payments (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id        INT UNSIGNED NOT NULL,
  provider        ENUM('vnpay','momo','bank_transfer') NOT NULL,
  txn_ref         VARCHAR(50) NOT NULL UNIQUE,
  provider_txn_no VARCHAR(50) NULL,
  amount          INT UNSIGNED NOT NULL,
  status          ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
  raw_response    TEXT,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at         DATETIME NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id)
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

-- ===== D. NỘI DUNG =====
CREATE TABLE posts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category     VARCHAR(50) NOT NULL,
  title        VARCHAR(200) NOT NULL,
  slug         VARCHAR(220) NOT NULL UNIQUE,
  thumbnail    VARCHAR(255),
  excerpt      VARCHAR(500),
  content      MEDIUMTEXT,
  author_id    INT UNSIGNED NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
  image      VARCHAR(255) NOT NULL,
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

-- ===== E. KHO - NHẬP HÀNG =====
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
  unit      VARCHAR(20) NOT NULL,                    -- gói, kg, lít, chai...
  stock_qty DECIMAL(12,3) NOT NULL DEFAULT 0,
  min_qty   DECIMAL(12,3) NOT NULL DEFAULT 0,        -- ngưỡng cảnh báo sắp hết
  avg_cost  INT UNSIGNED NOT NULL DEFAULT 0          -- giá vốn bình quân / đơn vị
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

-- Sổ kho: mọi thay đổi tồn đều ghi một dòng (nhập, xuất theo đơn, điều chỉnh/hao hụt)
CREATE TABLE stock_movements (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ingredient_id INT UNSIGNED NOT NULL,
  type          ENUM('in','out','adjust') NOT NULL,
  quantity      DECIMAL(12,3) NOT NULL,              -- âm khi xuất
  ref_type      ENUM('purchase','order','manual') NOT NULL,
  ref_id        INT UNSIGNED NULL,
  note          VARCHAR(255),
  staff_id      INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(id),
  FOREIGN KEY (staff_id)      REFERENCES users(id) ON DELETE SET NULL,
  INDEX (ingredient_id, created_at)
) ENGINE=InnoDB;

-- ===== F. NHÂN VIÊN =====
CREATE TABLE staff_profiles (
  user_id     INT UNSIGNED PRIMARY KEY,
  position    VARCHAR(100),
  hourly_wage INT UNSIGNED NOT NULL DEFAULT 0,
  hired_at    DATE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shifts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  work_date  DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time   TIME NOT NULL,
  checked_in  DATETIME NULL,
  checked_out DATETIME NULL,
  note       VARCHAR(255),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (work_date)
) ENGINE=InnoDB;

-- ===== G. HỆ THỐNG =====
CREATE TABLE settings (
  `key`   VARCHAR(50) PRIMARY KEY,
  `value` TEXT
) ENGINE=InnoDB;

INSERT INTO sales_channels (code, name, commission_rate) VALUES
  ('web',        'Website',      0),
  ('store',      'Tại quầy',     0),
  ('shopeefood', 'ShopeeFood',   0),
  ('grabfood',   'GrabFood',     0),
  ('xanhsm',     'Xanh SM',      0);
