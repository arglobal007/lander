<?php
declare(strict_types=1);

/**
 * Landing Pages Repository & Metadata Service
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

if (!function_exists('baby_katha_ensure_landing_pages_table')) {
    function baby_katha_ensure_landing_pages_table(PDO $pdo): void
    {
        static $bootstrapped = false;
        if ($bootstrapped) { return; }
        $bootstrapped = true;

        $pdo->exec("CREATE TABLE IF NOT EXISTS landing_pages (
          id INT AUTO_INCREMENT PRIMARY KEY,
          filename VARCHAR(255) NOT NULL UNIQUE,
          title VARCHAR(255) NOT NULL,
          tracking_plan VARCHAR(50) DEFAULT 'Essential',
          pixel_id VARCHAR(100) NULL,
          pixel_access_token TEXT NULL,
          gtm_id VARCHAR(100) NULL,
          analytics_measurement_id VARCHAR(100) NULL,
          ads_conv_id VARCHAR(100) NULL,
          ads_conv_label VARCHAR(100) NULL,
          page_structure JSON NULL,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}

if (!function_exists('baby_katha_guess_landing_title')) {
    function baby_katha_guess_landing_title(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $name = str_replace(['-', '_'], ' ', $name);
        return ucwords(trim(preg_replace('/\s+/', ' ', $name))) ?: $filename;
    }
}

if (!function_exists('baby_katha_normalize_landing_plan')) {
    function baby_katha_normalize_landing_plan(?string $plan): string
    {
        $allowed = ['Essential', 'Robust', 'Elite'];
        $candidate = ucfirst(strtolower(trim((string)$plan)));
        return in_array($candidate, $allowed, true) ? $candidate : 'Essential';
    }
}

if (!function_exists('baby_katha_prepare_landing_page_row')) {
    function baby_katha_prepare_landing_page_row(array $row): array
    {
        $row['id'] = (int)($row['id'] ?? 0);
        $row['filename'] = basename($row['filename'] ?? '');
        $row['title'] = $row['title'] ?? baby_katha_guess_landing_title($row['filename']);
        $row['tracking_plan'] = baby_katha_normalize_landing_plan($row['tracking_plan'] ?? null);
        
        if (function_exists('baby_katha_decrypt_secret')) {
            $row['pixel_access_token'] = baby_katha_decrypt_secret($row['pixel_access_token'] ?? null);
        }

        return $row;
    }
}

if (!function_exists('baby_katha_fetch_landing_page')) {
    function baby_katha_fetch_landing_page(PDO $pdo, string $filename, ?int $tenantId = null): array
    {
        baby_katha_ensure_landing_pages_table($pdo);
        $filename = basename($filename);
        $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 2);
        if ($tenantId === null) {
            if (!function_exists('baby_katha_current_tenant_id')) {
                $resolverPath = $root . '/includes/services/tenant_resolver_service.php';
                if (file_exists($resolverPath)) {
                    require_once $resolverPath;
                }
            }
            if (function_exists('baby_katha_current_tenant_id')) {
                $tenantId = baby_katha_current_tenant_id();
            }
        }
        $tId = (int)($tenantId ?? 1);

        $stmt = $pdo->prepare('SELECT * FROM landing_pages WHERE filename = ? AND tenant_id = ? LIMIT 1');
        $stmt->execute([$filename, $tId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return baby_katha_prepare_landing_page_row($row);
        }

        if ($tId === 1) {
            $fallbackStmt = $pdo->prepare('SELECT * FROM landing_pages WHERE filename = ? LIMIT 1');
            $fallbackStmt->execute([$filename]);
            $row = $fallbackStmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                return baby_katha_prepare_landing_page_row($row);
            }
        }
        
        $defaultTrackingProfileId = null;
        try {
            $profStmt = $pdo->prepare("SELECT id FROM tracking_profiles WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
            $profStmt->execute([$tId]);
            $defaultTrackingProfileId = $profStmt->fetchColumn() ?: null;
        } catch (\Throwable $e) {}

        $defaults = [
            'tenant_id' => $tId,
            'filename' => $filename,
            'title' => baby_katha_guess_landing_title($filename),
            'tracking_plan' => baby_katha_normalize_landing_plan(defined('TRACKING_PLAN') ? TRACKING_PLAN : 'Essential'),
            'tracking_profile_id' => $defaultTrackingProfileId,
        ];
        $insert = $pdo->prepare('INSERT INTO landing_pages (tenant_id, filename, title, tracking_plan, tracking_profile_id) VALUES (:tenant_id, :filename, :title, :tracking_plan, :tracking_profile_id)');
        $insert->execute($defaults);

        $stmt->execute([$filename, $tId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return baby_katha_prepare_landing_page_row($row ?: $defaults);
    }
}

if (!function_exists('baby_katha_all_landing_pages')) {
    function baby_katha_all_landing_pages(PDO $pdo, bool $syncFilesystem = true): array
    {
        baby_katha_ensure_landing_pages_table($pdo);

        if ($syncFilesystem) {
            $landingDir = realpath(dirname(__DIR__, 2) . '/landing');
            if ($landingDir && is_dir($landingDir)) {
                $files = glob($landingDir . '/*.php') ?: [];
                $fsFilenames = array_map('basename', $files);
                
                $dbStmt = $pdo->query('SELECT filename FROM landing_pages');
                $dbFilenames = $dbStmt->fetchAll(PDO::FETCH_COLUMN);

                $toInsert = array_diff($fsFilenames, $dbFilenames);
                $toDelete = array_diff($dbFilenames, $fsFilenames);

                if ($toInsert) {
                    $insertStmt = $pdo->prepare('INSERT INTO landing_pages (filename, title, tracking_plan) VALUES (?, ?, ?)');
                    foreach ($toInsert as $filename) {
                        $insertStmt->execute([
                            $filename,
                            baby_katha_guess_landing_title($filename),
                            baby_katha_normalize_landing_plan(defined('TRACKING_PLAN') ? TRACKING_PLAN : 'Essential')
                        ]);
                    }
                }
                if ($toDelete) {
                    $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
                    $deleteStmt = $pdo->prepare("DELETE FROM landing_pages WHERE filename IN ($placeholders)");
                    $deleteStmt->execute(array_values($toDelete));
                }
            }
        }

        $stmt = $pdo->query('SELECT * FROM landing_pages ORDER BY filename ASC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map('baby_katha_prepare_landing_page_row', $rows);
    }
}

if (!function_exists('baby_katha_save_landing_page_tracking')) {
    function baby_katha_save_landing_page_tracking(PDO $pdo, string $filename, array $payload): array
    {
        $filename = basename($filename);
        $current = baby_katha_fetch_landing_page($pdo, $filename);
        $columns = baby_katha_landing_tracking_column_map($pdo);

        $pixelToken = $payload['pixel_access_token'] ?? $current['pixel_access_token'];
        if (function_exists('baby_katha_encrypt_secret')) {
            $pixelToken = baby_katha_encrypt_secret($pixelToken);
        }

        $update = [
            'filename' => $filename,
            'title' => trim((string)($payload['title'] ?? $current['title'])),
            'tracking_plan' => baby_katha_normalize_landing_plan($payload['tracking_plan'] ?? $current['tracking_plan']),
            'pixel_id' => trim((string)($payload['pixel_id'] ?? $current['pixel_id'])) ?: null,
            'pixel_access_token' => $pixelToken,
            'gtm_id' => trim((string)($payload['gtm_id'] ?? $current['gtm_id'])) ?: null,
            'analytics_measurement_id' => trim((string)($payload['analytics_measurement_id'] ?? $current['analytics_measurement_id'])) ?: null,
            'ads_conv_id' => trim((string)($payload['ads_conv_id'] ?? $current['ads_conv_id'])) ?: null,
            'ads_conv_label' => trim((string)($payload['ads_conv_label'] ?? $current['ads_conv_label'])) ?: null,
        ];
        
        $setParts = ['title = :title', 'tracking_plan = :tracking_plan'];
        $paramMap = [
            'pixel_id' => 'pixel_id',
            'pixel_access_token' => 'pixel_access_token',
            'gtm_id' => 'gtm_id',
            'analytics_measurement_id' => 'analytics_measurement_id',
            'ads_conv_id' => 'ads_conv_id',
            'ads_conv_label' => 'ads_conv_label',
        ];

        foreach ($paramMap as $param => $canonicalColumn) {
            $columnName = $columns[$canonicalColumn] ?? null;
            if ($columnName === null) {
                unset($update[$param]);
                continue;
            }
            $setParts[] = sprintf('%s = :%s', $columnName, $param);
        }

        $sql = sprintf('UPDATE landing_pages SET %s WHERE filename = :filename', implode(', ', $setParts));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($update);
        
        return baby_katha_fetch_landing_page($pdo, $filename);
    }
}

if (!function_exists('baby_katha_landing_tracking_column_map')) {
    function baby_katha_landing_tracking_column_map(PDO $pdo): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $columns = [];
        try {
            $columnStmt = $pdo->query('SHOW COLUMNS FROM landing_pages');
            $columns = $columnStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            $columns = [];
        }

        $resolver = static function (array $candidates) use ($columns): ?string {
            foreach ($candidates as $candidate) {
                if (in_array($candidate, $columns, true)) {
                    return $candidate;
                }
            }
            return null;
        };

        $map = [
            'pixel_id' => $resolver(['pixel_id', 'fb_pixel_id']),
            'pixel_access_token' => $resolver(['pixel_access_token', 'capi_access_token']),
            'gtm_id' => $resolver(['gtm_id', 'gtm_container_id']),
            'analytics_measurement_id' => $resolver(['analytics_measurement_id', 'ga4_id', 'ga_measurement_id']),
            'ads_conv_id' => $resolver(['ads_conv_id']),
            'ads_conv_label' => $resolver(['ads_conv_label']),
        ];

        return $cache = $map;
    }
}
