CREATE TABLE IF NOT EXISTS content_page_navigation (
  page_key varchar(60) NOT NULL PRIMARY KEY,
  sort_order int unsigned NOT NULL DEFAULT 100
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
