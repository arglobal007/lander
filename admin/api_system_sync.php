<?php
declare(strict_types=1);

/**
 * HTTPS GitOps Sync & Network Health API
 * Allows authorized Cloudflare HTTPS deployment sync from _git_sync without SSH/SFTP (port 65002).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/helpers/gitops_manifest_sync_helper.php';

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
