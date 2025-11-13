-- Baby Katha admin/authentication schema

CREATE DATABASE IF NOT EXISTS `{{DB_NAME}}`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `{{DB_NAME}}`;

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(50) NOT NULL DEFAULT 'super_admin',
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin_users` (`name`, `email`, `password_hash`, `role`)
VALUES
  ('Super Admin', 'admin@example.com', '$2y$10$vzkD2pRYBo9GxnM4JF/2NO.rEe8FTP.xsZlw8VurtX9j2UuuWe7gm', 'super_admin')
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `role` = VALUES(`role`),
  `updated_at` = CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS `landing_pages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `filename` VARCHAR(255) NOT NULL UNIQUE,
  `title` VARCHAR(255) NOT NULL,
  `tracking_plan` VARCHAR(50) DEFAULT 'essential',
  `fb_pixel_id` VARCHAR(100) NULL,
  `capi_access_token` TEXT NULL,
  `gtm_id` VARCHAR(100) NULL,
  `ga4_id` VARCHAR(100) NULL,
  `ads_conv_id` VARCHAR(100) NULL,
  `ads_conv_label` VARCHAR(100) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
