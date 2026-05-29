-- ---------------------------------------------------------------------------
-- Exam Browser CBT — MySQL schema
-- Target server: cbt.masalwashliyahstabat.sch.id
-- Engine:        InnoDB / utf8mb4
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- 1. Global settings (single row, id=1)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exam_browser_settings` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status`           ENUM('aktif','nonaktif') NOT NULL DEFAULT 'nonaktif',
  `cbt_url`          VARCHAR(512) NOT NULL DEFAULT 'https://cbt.masalwashliyahstabat.sch.id/maincbt/index.php',
  `warning_message`  TEXT NULL,
  `alarm_enabled`    TINYINT(1) NOT NULL DEFAULT 1,
  `updated_by`       VARCHAR(64) NULL,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `exam_browser_settings`
  (`id`, `status`, `cbt_url`, `warning_message`, `alarm_enabled`)
VALUES
  (1, 'nonaktif',
   'https://cbt.masalwashliyahstabat.sch.id/maincbt/index.php',
   'Anda terdeteksi mencoba keluar dari Exam Browser. Tindakan ini dicatat.',
   1)
ON DUPLICATE KEY UPDATE id = id;

-- ---------------------------------------------------------------------------
-- 2. Exit PINs (history; only one row is active)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exam_browser_pins` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pin_hash`    CHAR(60) NOT NULL COMMENT 'bcrypt hash of the 6-digit PIN',
  `pin_masked`  VARCHAR(16) NOT NULL COMMENT 'e.g. 12****',
  `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
  `generated_by` VARCHAR(64) NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at`  DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Violation log
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exam_browser_logs` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `occurred_at`    DATETIME NOT NULL,
  `received_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `device_id`      VARCHAR(128) NOT NULL,
  `student_name`   VARCHAR(190) NULL,
  `student_id`     VARCHAR(64) NULL,
  `violation_type` ENUM(
                     'keluar_aplikasi',
                     'pindah_aplikasi',
                     'tombol_back',
                     'domain_diblokir',
                     'pin_gagal',
                     'kiosk_tidak_aktif',
                     'lain'
                   ) NOT NULL,
  `detail`         TEXT NULL,
  `ip_address`     VARCHAR(64) NULL,
  `app_version`    VARCHAR(32) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_device`     (`device_id`),
  KEY `idx_occurred`   (`occurred_at`),
  KEY `idx_violation`  (`violation_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. Allowed domains whitelist
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exam_browser_allowed_domains` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `domain`     VARCHAR(190) NOT NULL,
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_domain` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `exam_browser_allowed_domains` (`domain`, `is_active`) VALUES
  ('cbt.masalwashliyahstabat.sch.id', 1)
ON DUPLICATE KEY UPDATE is_active = VALUES(is_active);

SET FOREIGN_KEY_CHECKS = 1;
