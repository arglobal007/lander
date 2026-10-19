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

-- Phase 401: Performance Composite Indexing & Assigned Employee Field
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `assigned_employee_id` INT UNSIGNED NULL DEFAULT NULL AFTER `tenant_id`;
ALTER TABLE `orders` ADD INDEX IF NOT EXISTS `idx_orders_tenant_status_assigned` (`tenant_id`, `status`, `assigned_employee_id`, `id`);
ALTER TABLE `orders` ADD INDEX IF NOT EXISTS `idx_orders_phone` (`customer_phone`(20));
ALTER TABLE `orders` ADD INDEX IF NOT EXISTS `idx_orders_assigned_employee` (`assigned_employee_id`);

-- Phase 408: Scoped Multi-Tenant Employee Index
ALTER TABLE `employees` DROP INDEX `email`;
ALTER TABLE `employees` ADD UNIQUE KEY `uniq_tenant_email` (`tenant_id`, `email`);

-- Phase 177: Multi-Employee Order Assignments Table (v3.453.0)
CREATE TABLE IF NOT EXISTS `order_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED DEFAULT 1,
  `assigned_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_order_emp` (`order_id`, `employee_id`),
  INDEX `idx_oa_emp` (`employee_id`, `order_id`),
  INDEX `idx_oa_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


