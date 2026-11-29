<?php
declare(strict_types=1);

/**
 * Sector 6: Marketing ROI & Ad Spend API Controller
 * Strictly < 95 lines (FAANG Modular Standard).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/marketing_roi_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

$adminUser = baby_katha_current_admin() ?? [];
$actorName = trim((string)($adminUser['name'] ?? 'Admin'));
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if ($tenantId <= 0) $tenantId = 1;

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'summary'));
$pdo = baby_katha_db();

$from = trim((string)($payload['from'] ?? date('Y-m-d', strtotime('-30 days'))));
$to = trim((string)($payload['to'] ?? date('Y-m-d')));
$empId = !empty($payload['employee_id']) ? (int)$payload['employee_id'] : null;
$channelType = !empty($payload['channel_type']) ? trim((string)$payload['channel_type']) : null;

try {
    switch ($action) {
        case 'filter_options':
            $options = MarketingRoiService::getFilterOptions($pdo, $tenantId);
            echo json_encode(['success' => true, 'options' => $options]);
            break;

        case 'summary':
            $summary = MarketingRoiService::getRoiSummary($pdo, $from, $to, $empId, $channelType, $tenantId);
            $daily = MarketingRoiService::getDailyBreakdown($pdo, $from, $to, $empId, $tenantId);
            $spends = MarketingRoiService::listSpend($pdo, $from, $to, $empId, $channelType, $tenantId);
            echo json_encode([
                'success' => true,
                'summary' => $summary,
                'daily'   => $daily,
                'spends'  => $spends,
            ]);
            break;

        case 'log_spend':
            $res = MarketingRoiService::logSpend($pdo, (array)($payload['spend'] ?? []), $actorName, $tenantId);
            echo json_encode($res);
            break;

        case 'delete_spend':
            $spendId = (int)($payload['id'] ?? 0);
            $batchId = !empty($payload['batch_id']) ? trim((string)$payload['batch_id']) : null;
            $res = MarketingRoiService::deleteSpend($pdo, $spendId, $batchId, $tenantId);
            echo json_encode($res);
            break;

        case 'sync_ad_spend':
            require_once __DIR__ . '/../includes/services/daily_ad_spend_sync_service.php';
            $targetDate = !empty($payload['date']) ? trim((string)$payload['date']) : null;
            $rate = !empty($payload['rate']) ? (float)$payload['rate'] : DailyAdSpendSyncService::DEFAULT_EXCHANGE_RATE;
            $res = DailyAdSpendSyncService::executeSync($pdo, $targetDate, $rate, 'AdminTrigger:' . $actorName);
            echo json_encode(['success' => $res['success'], 'report' => $res]);
            break;

        default:
            throw new RuntimeException('অজ্ঞাত অ্যাকশন অনুরোধ।');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
