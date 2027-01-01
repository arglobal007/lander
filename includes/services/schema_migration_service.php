<?php
declare(strict_types=1);

/**
 * Database Schema Migration & Table Initialization Service
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

require_once __DIR__ . '/db_schema_inspector.php';

// Speed round 3 (tenant 2 / Misty only): the checkout render used to run
// the full schema bootstrap on EVERY request (3x CREATE TABLE IF NOT
// EXISTS, ~7 SHOW COLUMNS/INDEX/FK checks, and an ALTER ... MODIFY of
// orders.customer_email even when nothing changed). On Misty hosts /
// misty-* landing files, run that bootstrap at most once per TTL window
// behind the existing FastTransientCache flag (APCu, else file). Safety:
//  - the cache key embeds the mtimes of every file that defines the DDL,
//    so editing/adding a migration changes the key and the bootstrap runs
//    again on the next request (no missed migration);
//  - the TTL is bounded (600s), so even a manually dropped table/column
//    is self-healed within 10 minutes;
//  - if the bootstrap throws, nothing is cached and the next request
//    retries, exactly as before;
//  - non-Misty hosts/files keep the previous run-every-request behaviour.
if (!function_exists('baby_katha_schema_ddl_misty_context')) {
    function baby_katha_schema_ddl_misty_context(): bool
    {
        $host = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
        if (in_array($host, ['mistyrani.store', 'www.mistyrani.store', 'mistyranishop.com', 'www.mistyranishop.com'], true)) {
            return true;
        }
        $script = strtolower(basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')));
        return str_starts_with($script, 'misty-');
    }
}

if (!function_exists('baby_katha_schema_ddl_run_cached')) {
    function baby_katha_schema_ddl_run_cached(string $name, callable $run): void
    {
        if (!baby_katha_schema_ddl_misty_context()) {
            $run();
            return;
        }
        if (!class_exists('FastTransientCache')) {
            $cachePath = __DIR__ . '/fast_transient_cache.php';
            if (is_file($cachePath)) {
                require_once $cachePath;
            }
        }
        if (!class_exists('FastTransientCache')) {
            $run();
            return;
        }
        $versionParts = [(string)(@filemtime(__FILE__) ?: 0)];
        foreach (['landing_repository_service.php', 'db_schema_inspector.php'] as $ddlFile) {
            $ddlPath = __DIR__ . '/' . $ddlFile;
            $versionParts[] = is_file($ddlPath) ? (string)(@filemtime($ddlPath) ?: 0) : '0';
        }
        $cacheKey = 'schema_ddl_' . $name . '_v' . implode('_', $versionParts);
        FastTransientCache::remember($cacheKey, 600, static function () use ($run) {
            $run();
            return 1;
        });
    }
}

if (!function_exists('baby_katha_products_ensure_size_options_column')) {
    function baby_katha_products_ensure_size_options_column(PDO $pdo): void
    {
        static $checked = false;
        if ($checked) { return; }
        $checked = true;

        baby_katha_schema_ddl_run_cached('products_size_options', static function () use ($pdo): void {
            try {
                if (!baby_katha_table_has_column($pdo, 'products', 'size_options')) {
                    $pdo->exec("ALTER TABLE products ADD COLUMN size_options TEXT NULL DEFAULT NULL AFTER image_url");
                }
            } catch (\Throwable $e) {
                error_log('Unable to ensure products.size_options column: ' . $e->getMessage());
            }
        });
    }
}

if (!function_exists('baby_katha_initialize_orders_table')) {
    function baby_katha_initialize_orders_table(PDO $pdo): void
    {
        static $initialized = false;
        if ($initialized) { return; }
        $initialized = true;

        baby_katha_schema_ddl_run_cached('orders_bootstrap', static function () use ($pdo): void {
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
        });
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

if (!function_exists('baby_katha_ensure_tenant_default_employees')) {
    function baby_katha_ensure_tenant_default_employees(PDO $pdo): void
    {
        static $checked = false;
        if ($checked) { return; }
        $checked = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS employee_roles (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                role_name VARCHAR(100) NOT NULL,
                role_key VARCHAR(50) NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("INSERT INTO employee_roles (id, role_name, role_key) 
                        VALUES (99, 'Business Owner (মালিক)', 'owner') 
                        ON DUPLICATE KEY UPDATE role_name = 'Business Owner (মালিক)', role_key = 'owner'");

            $defaultHash = '$2y$10$6iwLb.iGKmlY8V8sd.bSSex61DJQHFk1LkxS6XZ2nCwIXVqgPkxaW';

            // 1. Seed Dedicated Business Owners for each tenant
            $owners = [
                [1, 'Aminur Rahman (বিজনেস ওনার)', 'aminurverifyfbid@gmail.com'],
                [2, 'Misty Rani (বিজনেস ওনার)', 'jashore.mistyrani@gmail.com'],
                [3, 'JS Kids Mart Owner (বিজনেস ওনার)', 'admin@jskidsmart.com'],
                [5, 'Sohag Munshi (বিজনেস ওনার)', 'sohagmunshi@gmail.com'],
                [6, 'আশরাফুল ইসলাম (বিজনেস ওনার)', 'mdashraful220@gmail.com'],
            ];

            $chkOwner = $pdo->prepare('SELECT id, role_id FROM employees WHERE tenant_id = ? AND email = ? LIMIT 1');
            $updOwner = $pdo->prepare('UPDATE employees SET role_id = 99, is_active = 1 WHERE id = ?');
            $insOwner = $pdo->prepare('INSERT INTO employees (tenant_id, name, email, password_hash, role_id, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, 99, 1, NOW(), NOW())');

            foreach ($owners as [$tid, $name, $email]) {
                $chkOwner->execute([$tid, $email]);
                $existing = $chkOwner->fetch(PDO::FETCH_ASSOC);
                if ($existing) {
                    if ((int)($existing['role_id'] ?? 0) !== 99) {
                        $updOwner->execute([(int)$existing['id']]);
                    }
                } else {
                    $insOwner->execute([$tid, $name, $email, $defaultHash]);
                }
            }

            // 2. Seed default fulfillment staff (System defaults only; tenant operational staff managed via Admin Panel)
            $staff = [
                [3, 'Sukdeb Paul', 'sukdebkumarpaul482@gmail.com'],
                [3, 'JS Kidsmart Staff', 'staff@jskidsmart.com'],
            ];
            $chkStaff = $pdo->prepare('SELECT id FROM employees WHERE tenant_id = ? AND email = ? LIMIT 1');
            $insStaff = $pdo->prepare('INSERT INTO employees (tenant_id, name, email, password_hash, role_id, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, 1, 1, NOW(), NOW())');
            foreach ($staff as [$tid, $name, $email]) {
                $chkStaff->execute([$tid, $email]);
                if (!$chkStaff->fetchColumn()) {
                    $insStaff->execute([$tid, $name, $email, $defaultHash]);
                }
            }

            // 3. Multi-Tenant Landing Page Data Cleanliness Guarantee
            baby_katha_ensure_landing_multi_tenant_boundaries($pdo);
            baby_katha_ensure_product_multi_tenant_boundaries($pdo);
        } catch (\Throwable $e) {}
    }
}

if (!function_exists('baby_katha_ensure_landing_multi_tenant_boundaries')) {
    function baby_katha_ensure_landing_multi_tenant_boundaries(PDO $pdo): void
    {
        static $executed = false;
        if ($executed) { return; }
        $executed = true;

        try {
            $pdo->exec("UPDATE landing_pages SET tenant_id = 2 WHERE id = 73 AND tenant_id != 2");
            $pdo->exec("DELETE FROM landing_page_assignments WHERE employee_id = 22 AND landing_page_id = 73");
            $pdo->exec("UPDATE landing_pages SET tenant_id = 1 WHERE id = 36 AND tenant_id != 1");
            $pdo->exec("UPDATE landing_page_configs SET checkout_profile_id = 52 WHERE page_filename = 'misty-new-pellow-890.php' AND checkout_profile_id = 55");
            $pdo->exec("UPDATE landing_pages SET tracking_profile_id = NULL WHERE id IN (36, 73) AND tracking_profile_id IN (32, 34)");
            $pdo->exec("DELETE FROM landing_page_configs WHERE page_filename = 'Head-Guard-Newborn-Pillow.php' AND checkout_profile_id = 53");
            $pdo->exec("DELETE lpa FROM landing_page_assignments lpa JOIN landing_pages lp ON lp.id = lpa.landing_page_id JOIN employees e ON e.id = lpa.employee_id WHERE e.tenant_id != lp.tenant_id");
            $pdo->exec("DELETE FROM landing_pages WHERE tenant_id IN (1, 2) AND (filename LIKE '%sukdeb%' OR filename LIKE '%SUKDEB%')");
            $pdo->exec("DELETE FROM landing_pages WHERE tenant_id IN (1, 2, 3) AND (filename LIKE '%ayan%' OR filename LIKE '%AYAN%')");
            $pdo->exec("DELETE FROM landing_pages WHERE tenant_id IN (1, 3) AND (filename LIKE '%misty%' OR filename LIKE '%MISTY%')");
        } catch (\Throwable $e) {}
    }
}

if (!function_exists('baby_katha_ensure_product_multi_tenant_boundaries')) {
    function baby_katha_ensure_product_multi_tenant_boundaries(PDO $pdo): void
    {
        static $pExecuted = false;
        if ($pExecuted) { return; }
        $pExecuted = true;

        try {
            if (!baby_katha_table_has_column($pdo, 'products', 'is_landing_only')) {
                $pdo->exec("ALTER TABLE products ADD COLUMN is_landing_only TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
            }
            // Purge cross-tenant product assignments from checkout profiles
            $pdo->exec("DELETE FROM checkout_profile_products WHERE checkout_profile_id = 26 AND product_id IN (13, 14, 15)");
            $pdo->exec("DELETE FROM checkout_profile_products WHERE checkout_profile_id = 27 AND product_id IN (13, 14, 15)");
            $pdo->exec("DELETE FROM checkout_profile_products WHERE checkout_profile_id = 52 AND product_id = 20");
            $pdo->exec("DELETE cpp FROM checkout_profile_products cpp JOIN checkout_profiles cp ON cp.id = cpp.checkout_profile_id JOIN products p ON p.id = cpp.product_id WHERE cp.tenant_id != p.tenant_id");
        } catch (\Throwable $e) {}
    }
}




