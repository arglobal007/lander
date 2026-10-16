<?php
declare(strict_types=1);

/**
 * Landing Page Filesystem Sync & Schema Column Mapping Service
 * Modular sub-service extracted from landing_repository_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class LandingSyncService
{
    public static function syncFilesystem(PDO $pdo): void
    {
        $landingDir = realpath(dirname(__DIR__, 2) . '/landing');
        if (!$landingDir || !is_dir($landingDir)) {
            return;
        }

        $files = glob($landingDir . '/*.php') ?: [];
        $fsFilenames = array_map('basename', $files);
        
        $dbStmt = $pdo->query('SELECT filename FROM landing_pages');
        $dbFilenames = $dbStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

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

    public static function getTrackingColumnMap(PDO $pdo): array
    {
        static $cache = null;
        if ($cache !== null) return $cache;

        $columns = [];
        try {
            $columns = $pdo->query('SHOW COLUMNS FROM landing_pages')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable $e) {}

        $resolver = static function (array $candidates) use ($columns): ?string {
            foreach ($candidates as $cand) {
                if (in_array($cand, $columns, true)) return $cand;
            }
            return null;
        };

        return $cache = [
            'pixel_id' => $resolver(['pixel_id', 'fb_pixel_id']),
            'pixel_access_token' => $resolver(['pixel_access_token', 'capi_access_token']),
            'gtm_id' => $resolver(['gtm_id', 'gtm_container_id']),
            'analytics_measurement_id' => $resolver(['analytics_measurement_id', 'ga4_id', 'ga_measurement_id']),
            'ads_conv_id' => $resolver(['ads_conv_id']),
            'ads_conv_label' => $resolver(['ads_conv_label']),
        ];
    }
}
