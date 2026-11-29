<?php
declare(strict_types=1);

/**
 * Automated Midnight Ad Spend Synchronization Cron Runner
 * Executes daily Meta Graph API insights collection and persistent reconciliation.
 * 
 * Usage:
 * CLI:  php cron_daily_ad_spend_sync.php
 * CLI:  php cron_daily_ad_spend_sync.php --date=2026-11-13 --rate=132.00
 * HTTP: https://khajurabazar.store/cron_daily_ad_spend_sync.php?key=kb_ad_sync_2026_faang&date=2026-11-13
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 80 lines (Global Rule 3).
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/daily_ad_spend_sync_service.php';

$isCli = (php_sapi_name() === 'cli' || empty($_SERVER['REMOTE_ADDR']));
$secretKey = 'kb_ad_sync_2026_faang';

$targetDate = null;
$exchangeRate = DailyAdSpendSyncService::DEFAULT_EXCHANGE_RATE;

if (!$isCli) {
    $providedKey = (string)($_GET['key'] ?? ($_SERVER['HTTP_X_CRON_TOKEN'] ?? ''));
    if (!hash_equals($secretKey, $providedKey)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden: Invalid ad sync cron key']);
        exit;
    }
    if (!empty($_GET['date'])) {
        $cleanDate = preg_replace('/[^0-9\-]/', '', (string)$_GET['date']);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $cleanDate)) {
            $targetDate = $cleanDate;
        }
    }
    if (!empty($_GET['rate']) && is_numeric($_GET['rate'])) {
        $exchangeRate = (float)$_GET['rate'];
    }
} else {
    // Parse CLI arguments
    foreach ($argv as $arg) {
        if (str_starts_with($arg, '--date=')) {
            $val = substr($arg, 7);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) $targetDate = $val;
        } elseif (str_starts_with($arg, '--rate=')) {
            $val = substr($arg, 7);
            if (is_numeric($val)) $exchangeRate = (float)$val;
        }
    }
}

try {
    $pdo = baby_katha_db();
    $triggerSource = $isCli ? 'CLI_MidnightCron' : 'HTTP_WebhookCron';
    $report = DailyAdSpendSyncService::executeSync($pdo, $targetDate, $exchangeRate, $triggerSource);

    if ($isCli) {
        $statusStr = $report['success'] ? 'SUCCESS' : 'WARNING';
        echo "[CRON AD SPEND SYNC - {$statusStr}] Date: {$report['sync_date']} | Synced: {$report['synced_accounts']} accounts | Total: \${$report['total_usd']} (৳{$report['total_bdt']})\n";
        if (!empty($report['warnings'])) {
            echo "Warnings:\n - " . implode("\n - ", $report['warnings']) . "\n";
        }
        exit($report['success'] ? 0 : 1);
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'   => $report['success'],
        'report'    => $report,
        'timestamp' => date('Y-m-d H:i:s'),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[cron_daily_ad_spend_sync] Fatal error: ' . $e->getMessage());
    if ($isCli) {
        echo "[CRON AD SPEND SYNC - FATAL ERROR] " . $e->getMessage() . "\n";
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
