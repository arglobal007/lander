<?php
declare(strict_types=1);

/**
 * Settings Schema & Database Provisioning Service
 * Ensures necessary tables, indexes, and initial seeds exist for settings, roles, and audit logs.
 */

require_once __DIR__ . '/settings_db_inspector.php';

function ensure_admin_roles_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admin_roles (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(100) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            description VARCHAR(255) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function seed_default_admin_roles(PDO $pdo, array $roles): void
{
    $stmt = $pdo->prepare('INSERT INTO admin_roles (slug, name, description) VALUES (:slug, :name, :description) ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description)');
    foreach ($roles as $role) {
        $stmt->execute([
            'slug' => $role['slug'],
            'name' => $role['name'],
            'description' => $role['description'],
        ]);
    }
}

function ensure_role_permissions_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admin_role_permissions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role_id INT UNSIGNED NOT NULL,
            permission_key VARCHAR(150) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_role_permission (role_id, permission_key),
            CONSTRAINT fk_admin_role_permissions_role FOREIGN KEY (role_id) REFERENCES admin_roles (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);

    $columns = baby_katha_fetch_table_columns($pdo, 'admin_role_permissions');
    $hasRoleId = isset($columns['role_id']);
    $hasRoleSlug = isset($columns['role_slug']);

    if (!$hasRoleId) {
        $pdo->exec('ALTER TABLE admin_role_permissions ADD COLUMN role_id INT UNSIGNED NULL AFTER id');
        $columns = baby_katha_fetch_table_columns($pdo, 'admin_role_permissions');
        $hasRoleId = true;
    }

    if ($hasRoleId && $hasRoleSlug) {
        $pdo->exec(
            'UPDATE admin_role_permissions arp
             INNER JOIN admin_roles ar ON ar.slug = arp.role_slug
             SET arp.role_id = ar.id
             WHERE arp.role_id IS NULL'
        );
    }

    if ($hasRoleId) {
        $nullCount = 0;
        $nullResult = $pdo->query('SELECT COUNT(*) AS missing FROM admin_role_permissions WHERE role_id IS NULL');
        if ($nullResult) {
            $nullCount = (int)$nullResult->fetchColumn();
        }
        $isNullable = strtoupper((string)($columns['role_id']['Null'] ?? 'NO')) === 'YES';
        if ($nullCount === 0 && $isNullable) {
            $pdo->exec('ALTER TABLE admin_role_permissions MODIFY role_id INT UNSIGNED NOT NULL');
            $columns['role_id']['Null'] = 'NO';
        }
    }

    if (isset($columns['permission_key'])) {
        $type = strtolower((string)($columns['permission_key']['Type'] ?? ''));
        if (preg_match('/varchar\((\d+)\)/', $type, $matches) && (int)$matches[1] < 150) {
            if (baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_role_permission_perm')) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP FOREIGN KEY `fk_role_permission_perm`');
            }
            $pdo->exec('ALTER TABLE admin_role_permissions MODIFY permission_key VARCHAR(150) NOT NULL');
        }
    }

    if ($hasRoleId) {
        $indexColumns = baby_katha_index_columns($pdo, 'admin_role_permissions', 'uniq_role_permission');
        if ($indexColumns !== ['role_id', 'permission_key']) {
            if (!baby_katha_table_has_column_index($pdo, 'admin_role_permissions', ['role_id'])) {
                $roleIdIndex = baby_katha_index_columns($pdo, 'admin_role_permissions', 'idx_role_permissions_role_id');
                if ($roleIdIndex !== ['role_id']) {
                    $pdo->exec('ALTER TABLE admin_role_permissions ADD INDEX `idx_role_permissions_role_id` (`role_id`)');
                }
            }
            if (baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_role_permission_role')) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP FOREIGN KEY `fk_role_permission_role`');
            }
            if (baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_role_permission_perm')) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP FOREIGN KEY `fk_role_permission_perm`');
            }
            if ($indexColumns !== []) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP INDEX `uniq_role_permission`');
            }
            $pdo->exec('ALTER TABLE admin_role_permissions ADD UNIQUE KEY `uniq_role_permission` (`role_id`, `permission_key`)');
        }

        if (!baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_admin_role_permissions_role')) {
            $pdo->exec(
                'ALTER TABLE admin_role_permissions
                 ADD CONSTRAINT `fk_admin_role_permissions_role`
                 FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`)
                 ON DELETE CASCADE ON UPDATE CASCADE'
            );
        }
    }
}

function ensure_activity_logs_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admin_activity_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id INT UNSIGNED NULL,
            actor_name VARCHAR(191) NULL,
            action VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            meta JSON NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_admin_id (admin_id),
            KEY idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);

    if (!baby_katha_table_has_column($pdo, 'admin_activity_logs', 'actor_name')) {
        $pdo->exec('ALTER TABLE admin_activity_logs ADD COLUMN actor_name VARCHAR(191) NULL AFTER admin_id');
    }
}
