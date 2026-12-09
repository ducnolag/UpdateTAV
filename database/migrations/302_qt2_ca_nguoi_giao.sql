-- UC-2.17: "người giao đang làm ca". Mỗi ca của người giao là một dòng; ended_at NULL nghĩa là đang làm ca.
CREATE TABLE IF NOT EXISTS shipper_shifts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipper_id INT UNSIGNED NOT NULL,
  started_at DATETIME NOT NULL,
  ended_at   DATETIME NULL,
  FOREIGN KEY (shipper_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (shipper_id, ended_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
