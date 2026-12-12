CREATE TABLE IF NOT EXISTS offer_images (
  offer_type VARCHAR(20) NOT NULL,
  offer_id INT UNSIGNED NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  PRIMARY KEY (offer_type, offer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
