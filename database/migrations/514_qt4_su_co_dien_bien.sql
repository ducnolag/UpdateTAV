-- UC-4.10: diễn biến của một ticket sự cố (ai làm gì, lúc nào). is_public = 1: khách thấy ở "Sự cố của tôi".
--   type  created | note | verified | rejected | action | refund | delivery | closed | system
CREATE TABLE IF NOT EXISTS incident_events (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  incident_id INT UNSIGNED NOT NULL,
  type        VARCHAR(20) NOT NULL,
  note        VARCHAR(1000) NOT NULL,
  is_public   TINYINT(1) NOT NULL DEFAULT 0,
  actor_id    INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL,
  FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id)    REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_incident_events (incident_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
