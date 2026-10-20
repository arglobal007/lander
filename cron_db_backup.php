<?php
declare(strict_types=1);

/**
 * Automated Database Backup Cron Runner
 * Executes periodic compressed SQL snapshots with 7-day retention.
 * Can be triggered via CLI (crontab) or secured HTTP request.
 * 
 * Usage:
 * CLI:  php cron_db_backup.php
 * HTTP: https://khajurabazar.store/cron_db_backup.php?key=kb_backup_vault_2026_faang
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 70 lines (FAANG Rule 3: 200-300 lines limit).
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/platform_backup_service.php';

$isCli = (php_sapi_name() === 'cli' || empty($_SERVER['REMOTE_ADDR']));
$secretKey = 'kb_backup_vault_2026_faang';

if (!$isCli) {
    $providedKey = (string)($_GET['key'] ?? ($_SERVER['HTTP_X_CRON_TOKEN'] ?? ''));
    if (!hash_equals($secretKey, $providedKey)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden: Invalid cron key']);
        exit;
    }
}

try {
    $pdo = baby_katha_db();
    $result = PlatformBackupService::createBackup($pdo, 'daily_auto');

    if ($isCli) {
        echo "[CRON DB BACKUP] Backup created successfully: {$result['filename']} ({$result['size']})\n";
        exit(0);
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'   => true,
        'message'   => 'Automated database snapshot completed successfully.',
        'snapshot'  => $result,
        'timestamp' => date('Y-m-d H:i:s'),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('[cron_db_backup] Fatal error: ' . $e->getMessage());
    if ($isCli) {
        fwrite(STDERR, "[CRON DB BACKUP ERROR] " . $e->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
