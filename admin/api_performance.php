<?php
declare(strict_types=1);

/**
 * High-Concurrency Performance Diagnostic Controller
 * FAANG-Grade Sub-50ms Benchmarking & Index Self-Healing Endpoint
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 75 lines (Rule 3)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/platform_performance_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$action = strtolower(trim((string)($_GET['action'] ?? 'status')));

try {
    if ($action === 'optimize') {
        $indexResults = PlatformPerformanceService::ensureHighConcurrencyIndexes($pdo);
        $benchmark = PlatformPerformanceService::benchmarkHealth($pdo);
        echo json_encode([
            'ok'        => true,
            'indexes'   => $indexResults,
            'benchmark' => $benchmark,
            'message'   => 'High-concurrency indexes audited and benchmark executed successfully.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Default: 'status' benchmark
    $benchmark = PlatformPerformanceService::benchmarkHealth($pdo);
    echo json_encode([
        'ok'        => true,
        'benchmark' => $benchmark
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
