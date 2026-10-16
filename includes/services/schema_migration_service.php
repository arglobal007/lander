<?php
declare(strict_types=1);

/**
 * Database Schema Migration & Table Initialization Service
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

require_once __DIR__ . '/db_schema_inspector.php';

if (!function_exists('baby_katha_products_ensure_size_options_column')) {
    function baby_katha_products_ensure_size_options_column(PDO $pdo): void
    {
        static $checked = false;
        if ($checked) { return; }
        $checked = true;

        try {
            if (!baby_katha_table_has_column($pdo, 'products', 'size_options')) {
                $pdo->exec("ALTER TABLE products ADD COLUMN size_options TEXT NULL DEFAULT NULL AFTER image_url");
            }
        } catch (\Throwable $e) {
            error_log('Unable to ensure products.size_options column: ' . $e->getMessage());
        }
    }
}

if (!function_exists('baby_katha_initialize_orders_table')) {
    function baby_katha_initialize_orders_table(PDO $pdo): void
    {
        static $initialized = false;
        if ($initialized) { return; }
        $initialized = true;

        if (function_exists('baby_katha_ensure_landing_pages_table')) {
            baby_katha_ensure_landing_pages_table($pdo);
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_number VARCHAR(50) NOT NULL,
            source_filename VARCHAR(255) DEFAULT NULL,
            source_landing_page_id INT UNSIGNED NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_phone VARCHAR(20) NULL,
            shipping_address TEXT NOT NULL,
            billing_address TEXT NOT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY order_number_unique (order_number),
            KEY idx_orders_source_landing_page (source_landing_page_id),
            CONSTRAINT fk_orders_source_landing_page FOREIGN KEY (source_landing_page_id) REFERENCES landing_pages (id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            price_per_unit DECIMAL(10,2) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_order_items_order (order_id),
            CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        baby_katha_ensure_orders_enhancements($pdo);
    }
}

if (!function_exists('baby_katha_ensure_orders_enhancements')) {
    function baby_katha_ensure_orders_enhancements(PDO $pdo): void
    {
        static $bootstrapped = false;
        if ($bootstrapped) { return; }
        $bootstrapped = true;

        try {
            if (!baby_katha_table_has_column($pdo, 'orders', 'source_filename')) {
                $pdo->exec('ALTER TABLE `orders` ADD COLUMN `source_filename` VARCHAR(255) DEFAULT NULL AFTER `order_number`');
            }

            if (!baby_katha_table_has_column($pdo, 'orders', 'source_landing_page_id')) {
                $pdo->exec('ALTER TABLE `orders` ADD COLUMN `source_landing_page_id` INT UNSIGNED NULL AFTER `source_filename`');
            }

            if (baby_katha_table_has_column($pdo, 'orders', 'source_landing_page_id')
                && !baby_katha_table_has_index($pdo, 'orders', 'idx_orders_source_landing_page')) {
                $pdo->exec('ALTER TABLE `orders` ADD KEY `idx_orders_source_landing_page` (`source_landing_page_id`)');
            }

            if (baby_katha_table_has_column($pdo, 'orders', 'source_landing_page_id')
                && !baby_katha_table_has_foreign_key($pdo, 'orders', 'fk_orders_source_landing_page')) {
                $pdo->exec('ALTER TABLE `orders`
                    ADD CONSTRAINT `fk_orders_source_landing_page`
                    FOREIGN KEY (`source_landing_page_id`) REFERENCES `landing_pages`(`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE');
            }

            if (!baby_katha_table_has_column($pdo, 'orders', 'customer_email')) {
                $pdo->exec('ALTER TABLE `orders` ADD COLUMN `customer_email` VARCHAR(255) NULL DEFAULT NULL AFTER `customer_phone`');
            } else {
                $pdo->exec('ALTER TABLE `orders` MODIFY COLUMN `customer_email` VARCHAR(255) NULL DEFAULT NULL');
            }
        } catch (\Throwable $exception) {
            if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
                error_log('[orders_bootstrap] enhancement failed: ' . $exception->getMessage());
            }
        }
    }
}

if (!function_exists('baby_katha_seed_default_admin')) {
    function baby_katha_seed_default_admin(PDO $pdo): void
    {
        static $seeded = false;
        if ($seeded) { return; }
        $seeded = true;

        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          name VARCHAR(100) NOT NULL,
          email VARCHAR(150) NOT NULL UNIQUE,
          password_hash VARCHAR(255) NOT NULL,
          role VARCHAR(50) NOT NULL DEFAULT 'super_admin',
          last_login_at DATETIME NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if ((int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0) {
            return;
        }

        $insert = $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
        $insert->execute([
            'name' => $_ENV['DEFAULT_ADMIN_NAME'] ?? 'Super Admin',
            'email' => $_ENV['DEFAULT_ADMIN_EMAIL'] ?? 'admin@example.com',
            'password_hash' => password_hash($_ENV['DEFAULT_ADMIN_PASSWORD'] ?? 'Admin@12345', PASSWORD_BCRYPT),
            'role' => $_ENV['DEFAULT_ADMIN_ROLE'] ?? 'super_admin',
        ]);
    }
}
