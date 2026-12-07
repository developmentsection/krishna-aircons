-- Run once on the new, empty leads database. Times are stored in UTC.
CREATE TABLE IF NOT EXISTS leads (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type ENUM('whatsapp','phone','email','form') NOT NULL,
  name VARCHAR(80) NOT NULL DEFAULT '',
  area VARCHAR(80) NOT NULL DEFAULT '',
  service VARCHAR(60) NOT NULL DEFAULT '',
  phone VARCHAR(20) NOT NULL DEFAULT '',
  message VARCHAR(600) NOT NULL DEFAULT '',
  page VARCHAR(200) NOT NULL DEFAULT '',
  source VARCHAR(150) NOT NULL DEFAULT '',
  device VARCHAR(10) NOT NULL DEFAULT '',
  visitor CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY by_time (created_at),
  KEY by_visitor (visitor, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  visitor CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY by_time (created_at),
  KEY by_visitor (visitor, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
