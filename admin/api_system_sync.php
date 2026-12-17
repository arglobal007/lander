<?php
declare(strict_types=1);

/**
 * HTTPS GitOps Sync & Network Health API
 * Allows authorized Cloudflare HTTPS deployment sync from _git_sync without SSH/SFTP (port 65002).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/helpers/gitops_manifest_sync_helper.php';
require_once __DIR__ . '/../includes/helpers/order_timestamp_helper.php';

header('Content-Type: application/json; charset=UTF-8');

$adminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$isCliApi = false;
if (!$adminUser) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $adminUser = baby_katha_try_cli_api_auth();
    if ($adminUser === null) {
        baby_katha_require_admin();
    } else {
        $isCliApi = true;
    }
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '{}', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}
$action = trim((string)($payload['action'] ?? $_GET['action'] ?? 'sync'));

if ($action === 'branch_period_report') {
    require_once __DIR__ . '/../includes/helpers/branch_period_report_helper.php';
    $pdo = baby_katha_db();
    $tenantId = max(1, (int)($payload['tenant_id'] ?? $_GET['tenant_id'] ?? 2));
    $fromDate = trim((string)($payload['from'] ?? $_GET['from'] ?? '2026-12-01'));
    $toDate = trim((string)($payload['to'] ?? $_GET['to'] ?? '2026-12-18'));
    echo json_encode([
        'success' => true,
        'report' => BranchPeriodReportHelper::buildReport($pdo, $tenantId, $fromDate, $toDate),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'normalize_timestamps') {
    $pdo = baby_katha_db();
    $tenantId = (int)($payload['tenant_id'] ?? $_GET['tenant_id'] ?? 0);
    $dryRun = !empty($payload['dry_run']) || (isset($_GET['dry_run']) && $_GET['dry_run'] !== '0');
    $before = OrderTimestampHelper::inspectSkewedOrderDates($pdo, $tenantId, 15);
    $healed = $dryRun ? 0 : OrderTimestampHelper::healSkewedOrderDates($pdo, $tenantId);
    $after = $dryRun ? $before : OrderTimestampHelper::inspectSkewedOrderDates($pdo, $tenantId, 10);
    echo json_encode([
        'success' => true,
        'dry_run' => $dryRun,
        'tenant_id' => $tenantId,
        'healed_count' => $healed,
        'before' => $before,
        'after' => $after,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$liveRoot = dirname(__DIR__);
$stageRoot = GitopsManifestSyncHelper::detectStageRoot($liveRoot);
$buildVer = is_file($liveRoot . '/system/build_version.txt')
    ? trim((string) file_get_contents($liveRoot . '/system/build_version.txt'))
    : '';

if ($action === 'status') {
    echo json_encode([
        'success' => true,
        'stage_detected' => $stageRoot !== null,
        'build_version' => $buildVer,
        'cli_api' => $isCliApi,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($stageRoot === null) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Staging repository (_git_sync) পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$syncStats = GitopsManifestSyncHelper::syncFromStage($stageRoot, $liveRoot);
$newBuildVer = is_file($liveRoot . '/system/build_version.txt')
    ? trim((string) file_get_contents($liveRoot . '/system/build_version.txt'))
    : $buildVer;

echo json_encode([
    'success' => empty($syncStats['failed']),
    'build_version' => $newBuildVer,
    'synced_count' => count($syncStats['synced']),
    'unchanged_count' => count($syncStats['unchanged']),
    'synced' => $syncStats['synced'],
    'missing' => $syncStats['missing'],
    'failed' => $syncStats['failed'],
], JSON_UNESCAPED_UNICODE);
