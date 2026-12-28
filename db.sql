CREATE DATABASE IF NOT EXISTS wave_alert
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE wave_alert;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  region VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wave_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  station_id INT UNSIGNED NOT NULL,
  observed_at DATETIME NOT NULL,
  wave_height_m DECIMAL(4,2) NOT NULL COMMENT '有效波高 (m)',
  max_wave_m DECIMAL(4,2) NOT NULL COMMENT '最大波高 (m，瘋狗浪判讀參考)',
  period_sec DECIMAL(4,1) NOT NULL COMMENT '波浪週期 (s)',
  wind_speed_kt DECIMAL(4,1) NOT NULL COMMENT '風速 (kt)',
  alert_level ENUM('normal','watch','warning','danger') NOT NULL DEFAULT 'normal',
  notes VARCHAR(255) DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_station_time (station_id, observed_at),
  INDEX idx_alert_level (alert_level),
  CONSTRAINT fk_wave_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE,
  CONSTRAINT fk_wave_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO stations (code, name, region) VALUES
  ('ST01', '龍洞岬浮標', '東北角'),
  ('ST02', '南灣觀測站', '恆春半島'),
  ('ST03', '七星潭測站', '花東海岸')
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region);

INSERT INTO users (username, password, display_name) VALUES
  ('1234', '1234', '系統管理員')
ON DUPLICATE KEY UPDATE password = VALUES(password), display_name = VALUES(display_name);