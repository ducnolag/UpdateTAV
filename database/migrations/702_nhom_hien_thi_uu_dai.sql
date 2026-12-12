CREATE TABLE IF NOT EXISTS offer_display_groups (
  offer_type VARCHAR(20) NOT NULL,
  offer_id INT UNSIGNED NOT NULL,
  root_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (offer_type, offer_id),
  KEY idx_offer_display_root (offer_type, root_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
