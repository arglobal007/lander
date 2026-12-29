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

if ($action === 'branch_pnl_audit') {
    require_once __DIR__ . '/../includes/helpers/branch_pnl_audit_helper.php';
    $pdo = baby_katha_db();
    $tenantId = max(1, (int)($payload['tenant_id'] ?? $_GET['tenant_id'] ?? 2));
    $fromDate = trim((string)($payload['from'] ?? $_GET['from'] ?? '2026-12-01'));
    $toDate = trim((string)($payload['to'] ?? $_GET['to'] ?? '2026-12-20'));
    echo json_encode([
        'success' => true,
        'audit' => BranchPnlAuditHelper::buildAudit($pdo, $tenantId, $fromDate, $toDate),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'branch_goods_audit') {
    require_once __DIR__ . '/../includes/helpers/branch_goods_audit_helper.php';
    $pdo = baby_katha_db();
    $tenantId = max(1, (int)($payload['tenant_id'] ?? $_GET['tenant_id'] ?? 2));
    $fromDate = trim((string)($payload['from'] ?? $_GET['from'] ?? '2026-12-01'));
    $toDate = trim((string)($payload['to'] ?? $_GET['to'] ?? '2026-12-19'));
    echo json_encode([
        'success' => true,
        'goods_audit' => BranchGoodsAuditHelper::runAudit($pdo, $tenantId, $fromDate, $toDate),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'heal_goods_anomalies') {
    require_once __DIR__ . '/../includes/helpers/branch_goods_audit_helper.php';
    $pdo = baby_katha_db();
    $tenantId = max(1, (int)($payload['tenant_id'] ?? $_GET['tenant_id'] ?? 2));
    $fromDate = trim((string)($payload['from'] ?? $_GET['from'] ?? '2026-12-01'));
    $toDate = trim((string)($payload['to'] ?? $_GET['to'] ?? '2026-12-19'));
    echo json_encode([
        'success' => true,
        'healed' => BranchGoodsAuditHelper::healAnomalies($pdo, $tenantId, $fromDate, $toDate),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'update_product_buying_price') {
    $pdo = baby_katha_db();
    $tenantId = max(1, (int)($payload['tenant_id'] ?? 2));
    $pid = (int)($payload['product_id'] ?? 0);
    $bp = (float)($payload['buying_price'] ?? 0);
    if ($pid <= 0 || $bp <= 0) {
        echo json_encode(['success' => false, 'message' => 'Valid product_id and buying_price required']); exit;
    }
    $st = $pdo->prepare("UPDATE products SET buying_price = ? WHERE id = ? AND tenant_id = ?");
    $st->execute([number_format($bp, 2, '.', ''), $pid, $tenantId]);
    if (class_exists('FastTransientCache')) { FastTransientCache::forgetTenant($tenantId); }
    echo json_encode(['success' => true, 'product_id' => $pid, 'buying_price' => $bp, 'updated' => $st->rowCount()], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'sync_ad_spend_range') {
    require_once __DIR__ . '/../includes/services/daily_ad_spend_sync_service.php';
    $pdo = baby_katha_db();
    $fromDate = trim((string)($payload['from'] ?? $_GET['from'] ?? date('Y-m-d', strtotime('-1 day'))));
    $toDate = trim((string)($payload['to'] ?? $_GET['to'] ?? $fromDate));
    $rate = !empty($payload['rate']) ? (float)$payload['rate'] : DailyAdSpendSyncService::DEFAULT_EXCHANGE_RATE;
    $cur = new DateTime($fromDate, new DateTimeZone('Asia/Dhaka'));
    $end = new DateTime($toDate, new DateTimeZone('Asia/Dhaka'));
    $results = [];
    while ($cur <= $end) {
        $ds = $cur->format('Y-m-d');
        $res = DailyAdSpendSyncService::executeSync($pdo, $ds, $rate, 'CliApiRangeSync');
        $results[] = ['date' => $ds, 'ok' => $res['success'], 'synced_accounts' => $res['synced_accounts'], 'total_usd' => $res['total_usd'], 'warnings' => $res['warnings']];
        $cur->modify('+1 day');
    }
    echo json_encode(['success' => true, 'days' => $results], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ad_spend_entries_list') {
    $pdo = baby_katha_db();
    $bid = (int)($payload['branch_id'] ?? $_GET['branch_id'] ?? 71);
    $fromDate = trim((string)($payload['from'] ?? $_GET['from'] ?? '2026-12-03'));
    $toDate = trim((string)($payload['to'] ?? $_GET['to'] ?? '2026-12-05'));
    $st = $pdo->prepare("SELECT id, spend_date, employee_id, branch_id, campaign_name, amount_usd, amount, batch_id, created_by FROM ad_spend_entries WHERE branch_id = ? AND spend_date BETWEEN ? AND ? ORDER BY spend_date ASC, id ASC");
    $st->execute([$bid, $fromDate, $toDate]);
    echo json_encode(['success' => true, 'rows' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'delete_ad_spend_ids') {
    $pdo = baby_katha_db();
    $ids = array_values(array_filter(array_map('intval', (array)($payload['ids'] ?? []))));
    if (empty($ids)) { echo json_encode(['success' => false, 'message' => 'No IDs']); exit; }
    $in = implode(',', $ids);
    $deleted = $pdo->exec("DELETE FROM ad_spend_entries WHERE id IN ({$in})");
    if (class_exists('FastTransientCache')) { FastTransientCache::forgetTenant(2); }
    echo json_encode(['success' => true, 'deleted' => $deleted], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'pathao_phone_audit') {
    require_once __DIR__ . '/../includes/helpers/pathao_phone_audit_helper.php';
    $tenantId = max(1, (int)($payload['tenant_id'] ?? $_GET['tenant_id'] ?? 2));
    $fromDate = trim((string)($payload['from_date'] ?? $_GET['from_date'] ?? date('Y-m-d', strtotime('-7 days'))));
    $toDate = trim((string)($payload['to_date'] ?? $_GET['to_date'] ?? date('Y-m-d')));
    echo json_encode(PathaoPhoneAuditHelper::run(baby_katha_db(), $tenantId, $fromDate, $toDate), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'pathao_pending_list') {
    require_once __DIR__ . '/includes/courier/PathaoOmsService.php';
    require_once __DIR__ . '/includes/courier/CourierHelper.php';
    $tenantId = max(1, (int)($payload['tenant_id'] ?? $_GET['tenant_id'] ?? 2));
    $token = PathaoOmsService::get_web_token($tenantId);
    if (!$token) { echo json_encode(['success' => false, 'message' => 'No Pathao token']); exit; }
    $fromDate = trim((string)($payload['from_date'] ?? $_GET['from_date'] ?? date('Y-m-d', strtotime('-90 days'))));
    $toDate = trim((string)($payload['to_date'] ?? $_GET['to_date'] ?? date('Y-m-d')));
    $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0'];
    $pending = [];
    foreach ([0, 1] as $arch) {
        for ($page = 1; $page <= 20; $page++) {
            $url = "https://merchant.pathao.com/api/v1/orders/all?archive={$arch}&page={$page}&limit=100&from_date={$fromDate}&to_date={$toDate}";
            $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => 12]);
            $body = json_decode((string)($res['body'] ?? ''), true);
            $rows = $body['data']['data'] ?? ($body['data'] ?? []);
            if (empty($rows) || !is_array($rows)) break;
            foreach ($rows as $r) {
                $st = strtolower((string)($r['order_status'] ?? ''));
                if ((str_contains($st, 'pickup') || str_contains($st, 'pending')) && !str_contains($st, 'cancel') && !str_contains($st, 'return')) {
                    $pending[] = [
                        'archive' => $arch,
                        'consignment_id' => $r['order_consignment_id'] ?? '',
                        'merchant_order_id' => $r['merchant_order_id'] ?? '',
                        'store_name' => $r['store_name'] ?? '',
                        'recipient_name' => $r['recipient_name'] ?? '',
                        'recipient_phone' => $r['recipient_phone'] ?? '',
                        'order_status' => $r['order_status'] ?? '',
                        'cod' => $r['amount_to_collect'] ?? $r['recipient_collect'] ?? 0,
                        'created_at' => $r['order_created_at'] ?? '',
                    ];
                }
            }
            if (count($rows) < 100) break;
        }
    }
    echo json_encode(['success' => true, 'count' => count($pending), 'items' => $pending], JSON_UNESCAPED_UNICODE);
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
