<?php
declare(strict_types=1);

/**
 * Autonomous Session Janitor Deep Sweep Cron Runner
 * 
 * Safely purges expired session files (> 72 hours) in non-blocking batches.
 * 
 * Usage:
 * CLI:  php system/cron/session_cleanup.php
 * CLI:  php system/cron/session_cleanup.php --hours=48
 * HTTP: https://mistyrani.store/system/cron/session_cleanup.php?key=kb_session_cleanup_faang_2026
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Complies strictly with Rule 3 (< 80 lines).
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/services/session_janitor_service.php';

$isCli = (php_sapi_name() === 'cli' || empty($_SERVER['REMOTE_ADDR']));
$secretKey = 'kb_session_cleanup_faang_2026';

if (!$isCli) {
    $providedKey = (string)($_GET['key'] ?? '');
    if (!hash_equals($secretKey, $providedKey)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Forbidden']);
        exit;
    }
}

// Parse hours override if supplied
$hours = 72;
if ($isCli && !empty($argv)) {
    foreach ($argv as $arg) {
        if (str_starts_with($arg, '--hours=')) {
            $hours = max(24, (int)substr($arg, 8));
        }
    }
} elseif (!$isCli && !empty($_GET['hours'])) {
    $hours = max(24, (int)$_GET['hours']);
}

$sessionDir = dirname(__DIR__, 2) . '/storage/sessions';
$lifetimeSeconds = $hours * 3600;

$result = SessionJanitorService::sweepAll($sessionDir, $lifetimeSeconds);

if ($isCli) {
    echo "=== SESSION CLEANUP COMPLETED ===\n";
    echo "Scanned:  {$result['scanned']} files\n";
    echo "Pruned:   {$result['pruned']} stale sessions\n";
    echo "Errors:   {$result['errors']}\n";
    echo "Elapsed:  {$result['elapsed_sec']} seconds\n";
    echo "Peak Mem: {$result['memory_mb']} MB\n";
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'result' => $result]);
}
