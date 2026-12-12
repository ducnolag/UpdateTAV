CREATE TABLE IF NOT EXISTS shop_founders (
  id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name varchar(50) NOT NULL,
  image_url varchar(500) DEFAULT NULL,
  image_public_id varchar(255) DEFAULT NULL,
  image_owned tinyint(1) NOT NULL DEFAULT 0,
  sort_order int unsigned NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO shop_founders (name, image_url, sort_order)
SELECT COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.1.name'), 'Trần Tất Đạt'), COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.1.photo'), '/uploads/home/co-folder/tatdat.jpg'), 1
UNION ALL SELECT COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.2.name'), 'Thu Hoài'), COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.2.photo'), '/uploads/home/co-folder/thuhoai.jpg'), 2
UNION ALL SELECT COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.3.name'), 'Nguyễn Mạnh Đức'), COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.3.photo'), '/uploads/home/co-folder/manhduc.jpg'), 3
UNION ALL SELECT COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.4.name'), 'Việt Hằng'), COALESCE((SELECT value FROM settings WHERE `key` = 'theme.home.founders.4.photo'), '/uploads/home/co-folder/viethang.jpg'), 4;
