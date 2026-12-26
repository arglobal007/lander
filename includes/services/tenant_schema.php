<?php
declare(strict_types=1);

/**
 * Tenant Database Schema & Seeding Helper
 * Modular component extracted from includes/services/tenant_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class TenantSchema
{
    private static bool $bootstrapped = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$bootstrapped) return;
        self::$bootstrapped = true;

        try {
            // 1. Tenants & Superadmins Tables
            $pdo->exec("CREATE TABLE IF NOT EXISTS `tenants` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(150) NOT NULL, `company_name` VARCHAR(150) NULL,
                `subdomain` VARCHAR(60) NOT NULL UNIQUE, `custom_domain` VARCHAR(150) NULL UNIQUE,
                `status` ENUM('active', 'suspended', 'trial', 'expired') NOT NULL DEFAULT 'active',
                `plan` ENUM('starter', 'pro', 'enterprise') NOT NULL DEFAULT 'pro',
                `admin_name` VARCHAR(100) NOT NULL, `admin_email` VARCHAR(100) NOT NULL, `admin_password` VARCHAR(255) NOT NULL,
                `phone` VARCHAR(30) NULL, `order_quota` INT NOT NULL DEFAULT 10000, `logo_url` VARCHAR(255) NULL,
                `brand_color` VARCHAR(20) NOT NULL DEFAULT '#E11D48', `notes` TEXT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_subdomain` (`subdomain`), INDEX `idx_custom_domain` (`custom_domain`), INDEX `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS `super_admins` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(100) NOT NULL, `email` VARCHAR(100) NOT NULL UNIQUE,
                `password` VARCHAR(255) NOT NULL, `role` ENUM('superadmin', 'manager') NOT NULL DEFAULT 'superadmin',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 2. Seed Default Master Tenant #1 & Superadmin
            if ((int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `id` = 1")->fetchColumn() === 0) {
                $hash = password_hash('admin1234', PASSWORD_DEFAULT);
                $pdo->exec("INSERT INTO `tenants` (`id`, `name`, `company_name`, `subdomain`, `custom_domain`, `status`, `plan`, `admin_name`, `admin_email`, `admin_password`, `phone`)
                    VALUES (1, 'BebshaBD', 'BebshaBD Platform', 'main', 'bebshabd.com', 'active', 'enterprise', 'Super Admin', 'admin@bebshabd.com', '{$hash}', '01700000000')
                    ON DUPLICATE KEY UPDATE `id` = 1");
            }

            if ((int)$pdo->query("SELECT COUNT(*) FROM `super_admins`")->fetchColumn() === 0) {
                $seedPass = getenv('ADMIN_SEED_PASSWORD') ?: bin2hex(random_bytes(8));
                $pdo->prepare("INSERT INTO `super_admins` (`name`, `email`, `password`, `role`) VALUES ('Platform Superadmin', 'superadmin@bebshabd.com', ?, 'superadmin')")
                    ->execute([password_hash($seedPass, PASSWORD_DEFAULT)]);
            }

            // 3. Ensure Primary Superadmin & Sync to admin_users
            $targetEmail = 'aminurverifyfbid@gmail.com';
            $sId = $pdo->prepare("SELECT id FROM `super_admins` WHERE `email` = ?");
            $sId->execute([$targetEmail]);
            $existingSuperId = $sId->fetchColumn();
            if ($existingSuperId) {
                $pdo->prepare("UPDATE `super_admins` SET `role` = 'superadmin' WHERE `id` = ?")->execute([$existingSuperId]);
            } else {
                $initSeed = getenv('SUPERADMIN_DEFAULT_PASSWORD') ?: bin2hex(random_bytes(8));
                $pdo->prepare("INSERT INTO `super_admins` (`name`, `email`, `password`, `role`) VALUES (?, ?, ?, 'superadmin')")
                    ->execute(['Aminur Rahman', $targetEmail, password_hash($initSeed, PASSWORD_DEFAULT)]);
            }

            if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'admin_users', 'role')) {
                @$pdo->exec("ALTER TABLE `admin_users` ADD COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'super_admin' AFTER `password_hash`");
            }
            $hasRoleCol = function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'admin_users', 'role');
            $uStmt = $pdo->prepare("SELECT id FROM `admin_users` WHERE `email` = ?");
            $uStmt->execute([$targetEmail]);
            if ($eUid = $uStmt->fetchColumn()) {
                if ($hasRoleCol) $pdo->prepare("UPDATE `admin_users` SET `role` = 'super_admin' WHERE `id` = ?")->execute([$eUid]);
            } else {
                $initSeed = getenv('SUPERADMIN_DEFAULT_PASSWORD') ?: bin2hex(random_bytes(8));
                $roleF = $hasRoleCol ? ", `role`" : "";
                $roleV = $hasRoleCol ? ", 'super_admin'" : "";
                $pdo->prepare("INSERT INTO `admin_users` (`name`, `email`, `password_hash`{$roleF}) VALUES (?, ?, ?{$roleV})")
                    ->execute(['Aminur Rahman', $targetEmail, password_hash($initSeed, PASSWORD_DEFAULT)]);
            }

            // Sync Tenant #1 Master & Tenant #6 (Ayan Shop)
            $pdo->prepare("UPDATE `tenants` SET `admin_name` = 'Aminur Rahman', `admin_email` = ? WHERE `id` = 1")->execute([$targetEmail]);
            $pdo->prepare("UPDATE `tenants` SET `admin_name` = 'আশরাফুল ইসলাম', `admin_email` = 'mdashraful220@gmail.com', `phone` = '01763181123' WHERE `id` = 6")->execute([]);

            // 4. Ensure tenant_id column across all core tables
            $tablesToScope = ['orders', 'products', 'landing_pages', 'employees', 'suppliers', 'fraud_blacklist', 'checkout_profiles', 'tracking_profiles'];
            foreach ($tablesToScope as $tbl) {
                try {
                    $chkStmt = $pdo->prepare("SHOW TABLES LIKE ?");
                    $chkStmt->execute([$tbl]);
                    if ($chkStmt->fetchColumn() === false) {
                        continue;
                    }
                    if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, $tbl, 'tenant_id')) {
                        $pdo->exec("ALTER TABLE `{$tbl}` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`");
                    }
                } catch (Throwable) {}
            }

            // 5. Seed Ayan Shop Tenant if missing
            if ((int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `custom_domain` = 'ayanbrand.com' OR `subdomain` = 'ayan'")->fetchColumn() === 0) {
                $ayanSeed = getenv('DEFAULT_STORE_PASSWORD') ?: bin2hex(random_bytes(8));
                $pdo->prepare("INSERT INTO `tenants` (`name`, `company_name`, `subdomain`, `custom_domain`, `status`, `plan`, `admin_name`, `admin_email`, `admin_password`, `phone`, `brand_color`)
                    VALUES ('Ayan Shop', 'Ayan Shop BD', 'ayan', 'ayanbrand.com', 'active', 'enterprise', 'Ayan Shop Admin', 'admin@ayanbrand.com', ?, '01763181123', '#29B6F6')")
                    ->execute([password_hash($ayanSeed, PASSWORD_DEFAULT)]);
            }
            // 6. Ensure High-Scale Composite Indexes (once per 24h)
            $idxSvc = __DIR__ . '/scale_index_service.php';
            $cacheSvc = __DIR__ . '/fast_transient_cache.php';
            if (is_file($idxSvc) && is_file($cacheSvc)) {
                require_once $idxSvc;
                require_once $cacheSvc;
                FastTransientCache::remember('scale_indexes_ensured_v1', 86400, static fn() => ScaleIndexService::ensureScaleIndexes($pdo));
            }
        } catch (Throwable $e) {
            error_log('[TenantSchema::ensureSchema] ' . $e->getMessage());
        }
    }
}
