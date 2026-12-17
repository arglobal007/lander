<?php
declare(strict_types=1);

/**
 * Unified JSON API Endpoint for Smart Mega-Paste & Bulk Order Entry
 * Serves both Admin and Employee Bulk Entry Wizards with strict role scoping.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/bulk_order_service.php';

if (function_exists('set_time_limit')) {
    @set_time_limit(300);
}
if (function_exists('ini_set')) {
    @ini_set('memory_limit', '512M');
}

header('Content-Type: application/json; charset=utf-8');

$adminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$adminId = $adminUser['id'] ?? null;
$employee = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;

if (!$adminId && (empty($employee) || empty($employee['id']))) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $cliAdmin = baby_katha_try_cli_api_auth();
    if ($cliAdmin !== null) {
        $adminUser = $cliAdmin;
        $adminId = $cliAdmin['id'];
    }
}

if (!$adminId && (empty($employee) || empty($employee['id']))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'অনুমতি নেই। অনুগ্রহ করে লগইন করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput ?: '{}', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$isImpersonating = !empty($_SESSION['admin_impersonating']) && !empty($employee['id']);
$isEmployeePortalRequest = (
    ($payload['portal_mode'] ?? $_GET['portal_mode'] ?? '') === 'employee'
    || (($payload['batch']['portal_mode'] ?? '') === 'employee')
    || (isset($_SERVER['HTTP_REFERER']) && str_contains($_SERVER['HTTP_REFERER'], '/employee/'))
);

$isEmployeeActor = !empty($employee['id']) && (!$adminId || ($isImpersonating && $isEmployeePortalRequest) || $isImpersonating);
$scopedEmployeeId = $isEmployeeActor ? (int)$employee['id'] : null;

$actor = $isEmployeeActor ? [
    'type'      => 'employee',
    'id'        => (int)$employee['id'],
    'name'      => (string)($employee['name'] ?? 'Employee'),
    'tenant_id' => (int)($employee['tenant_id'] ?? ($_SESSION['employee_data']['tenant_id'] ?? 1)),
] : [
    'type'      => 'admin',
    'id'        => (int)$adminId,
    'name'      => (string)($adminUser['name'] ?? $_SESSION['admin_username'] ?? 'Admin'),
    'tenant_id' => function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($adminUser['tenant_id'] ?? 1),
];

$action = trim((string)($payload['action'] ?? $_GET['action'] ?? ''));
$pdo = baby_katha_db();

try {
    if ($action === 'parse') {
        $text = (string)($payload['text'] ?? '');
        $defaultProductId = !empty($payload['default_product_id']) ? (int)$payload['default_product_id'] : null;

        if (trim($text) === '') {
            echo json_encode(['success' => false, 'message' => 'পেস্ট বক্সে কোনো লেখা পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $result = BulkOrderService::parseAndEnrich($pdo, $text, $defaultProductId, $scopedEmployeeId, (int)($actor['tenant_id'] ?? 1));
        $encoded = json_encode([
            'success' => true,
            'rows'    => $result['rows'] ?? [],
            'summary' => $result['summary'] ?? null,
            'options' => $result['options'] ?? [],
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($encoded === false) {
            echo json_encode(['success' => false, 'message' => 'JSON encode error: ' . json_last_error_msg()]);
        } else {
            echo $encoded;
        }
        exit;
    }

    if ($action === 'ai_parse') {
        $text = (string)($payload['text'] ?? '');
        if (trim($text) === '') {
            echo json_encode(['success' => false, 'message' => 'পেস্ট বক্সে কোনো লেখা পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        require_once __DIR__ . '/../includes/services/ai_order_intelligence_service.php';
        $res = AiOrderIntelligenceService::parseRawOrdersWithAi($text);
        if (!$res['ok']) {
            echo json_encode(['success' => false, 'message' => $res['error'] ?? 'এআই পার্সিং ব্যর্থ হয়েছে।'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $opts = BulkOrderService::getOptions($pdo, $scopedEmployeeId, (int)($actor['tenant_id'] ?? 1));
        echo json_encode([
            'success'  => true,
            'provider' => $res['provider'],
            'model'    => $res['model'],
            'rows'     => $res['orders'],
            'options'  => $opts,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if ($action === 'import') {
        $rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : [];
        $batchConfig = is_array($payload['batch'] ?? null) ? $payload['batch'] : [];

        if (empty($rows)) {
            echo json_encode(['success' => false, 'message' => 'বুক করার মতো কোনো অর্ডার নেই।'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $batchConfig['tenant_id'] = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : ($actor['tenant_id'] ?? 1);

        // Role & Landing Page Scoping
        if ($scopedEmployeeId !== null) {
            $batchConfig['assigned_employee_id'] = $scopedEmployeeId;
            $opts = BulkOrderService::getOptions($pdo, $scopedEmployeeId, (int)($actor['tenant_id'] ?? 1));
            $allowedLpIds = array_map(static fn($lp) => (int)$lp['id'], $opts['landing_pages']);
            $reqLpId = !empty($batchConfig['landing_page_id']) ? (int)$batchConfig['landing_page_id'] : 0;

            if (!empty($allowedLpIds)) {
                if ($reqLpId === 0 || !in_array($reqLpId, $allowedLpIds, true)) {
                    $batchConfig['landing_page_id'] = $allowedLpIds[0];
                }
            } else {
                $batchConfig['landing_page_id'] = null;
            }

            // Branch scoping enforcement
            $allowedBranchIds = array_map(static fn($b) => (int)$b['id'], $opts['branches']);
            $reqBranchId = !empty($batchConfig['branch_id']) ? (int)$batchConfig['branch_id'] : 0;
            if (!empty($allowedBranchIds)) {
                if ($reqBranchId === 0 || !in_array($reqBranchId, $allowedBranchIds, true)) {
                    $batchConfig['branch_id'] = $allowedBranchIds[0];
                }
            }

            // FB Page scoping enforcement
            $allowedFbIds = array_map(static fn($f) => (int)$f['id'], $opts['fb_pages']);
            $reqFbId = !empty($batchConfig['fb_page_id']) ? (int)$batchConfig['fb_page_id'] : 0;
            if (!empty($allowedFbIds) && $reqFbId > 0 && !in_array($reqFbId, $allowedFbIds, true)) {
                $batchConfig['fb_page_id'] = $allowedFbIds[0];
            }
        }

        $importResult = BulkOrderService::importBatch($pdo, $rows, $batchConfig, $actor);
        if (!empty($importResult['success'])) {
            try {
                require_once __DIR__ . '/../includes/services/courier_hub_snapshot_service.php';
                CourierHubSnapshotService::prewarm($pdo, (int)($actor['tenant_id'] ?? 1));
            } catch (Throwable) {}
        }
        echo json_encode($importResult, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if ($action === 'check_duplicates') {
        $phones = (array)($payload['phones'] ?? (isset($_GET['phones']) ? json_decode((string)$_GET['phones'], true) : []));
        $uniquePhones = [];
        foreach ($phones as $p) {
            $extracted = class_exists('OrderNLPTokenizerService') ? OrderNLPTokenizerService::extractPhones((string)$p) : [];
            $norm = !empty($extracted[0]) ? $extracted[0] : (preg_match('/01[3-9]\d{8}/', (string)$p, $m) ? $m[0] : '');
            if ($norm !== '' && !in_array($norm, $uniquePhones, true)) {
                $uniquePhones[] = $norm;
            }
        }
        $dupMap = [];
        if (!empty($uniquePhones)) {
            $activeTenantId = (int)($actor['tenant_id'] ?? 1);
            $tCond = BulkOrderService::getTenantClause('', $activeTenantId);
            $delClause = TrashService::hasDeletedAtColumn($pdo) ? ' AND deleted_at IS NULL ' : '';
            $placeholders = implode(',', array_fill(0, count($uniquePhones), '?'));
            $sql = "SELECT customer_phone, COUNT(*) AS cnt, 
                           SUM(CASE WHEN LOWER(status) IN ('delivered', 'complete', 'completed') THEN 1 ELSE 0 END) AS delivered_cnt,
                           SUM(CASE WHEN LOWER(status) IN ('cancelled', 'canceled', 'returned', 'return') THEN 1 ELSE 0 END) AS returned_cnt,
                           MAX(order_number) AS last_order_number, MAX(status) AS last_status, MAX(order_date) AS last_date 
                    FROM orders 
                    WHERE customer_phone IN ($placeholders) AND {$tCond} {$delClause} 
                    GROUP BY customer_phone";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($uniquePhones);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
                $cnt = (int)$r['cnt'];
                $deliv = (int)($r['delivered_cnt'] ?? 0);
                $ret = (int)($r['returned_cnt'] ?? 0);
                $badgeTier = ($ret > 0) ? 'risk' : (($deliv >= 2) ? 'vip' : (($deliv === 1) ? 'good' : 'repeat'));
                $badgeLabel = ($ret > 0) ? "⚠️ সতর্কতা: পূর্বে {$ret}টি রিটার্ন/বাতিল ছিল"
                    : (($deliv >= 2) ? "⭐ ভিআইপি ({$deliv}টি সফল ডেলিভারি)"
                    : (($deliv === 1) ? "✓ বিশ্বস্ত ({$deliv}টি সফল)" : "পূর্বে {$cnt}টি অর্ডার রয়েছে"));

                $dupMap[$r['customer_phone']] = [
                    'count'        => $cnt,
                    'delivered'    => $deliv,
                    'returned'     => $ret,
                    'order_number' => (string)$r['last_order_number'],
                    'status'       => (string)$r['last_status'],
                    'order_date'   => (string)$r['last_date'],
                    'badge_tier'   => $badgeTier,
                    'badge_label'  => $badgeLabel,
                ];
            }
        }
        echo json_encode(['success' => true, 'duplicates' => (object)$dupMap], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'history') {
        $logs = BulkOrderService::getHistory($pdo, $scopedEmployeeId, 20, (int)($actor['tenant_id'] ?? 1));
        echo json_encode(['success' => true, 'history' => $logs], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'create_demo_page') {
        require_once __DIR__ . '/../includes/services/manual_order_service.php';
        $pageName = trim((string)($payload['name'] ?? ''));
        $res = ManualOrderService::createDemoPage($pdo, $pageName, (int)($actor['tenant_id'] ?? 1));
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'sync_stores') {
        require_once __DIR__ . '/../includes/services/branch_service.php';
        $tId = (int)($actor['tenant_id'] ?? 1);
        $syncRes = BranchService::syncPathaoStores($pdo, $tId);
        $branches = BranchService::getAllBranches($pdo, $tId);
        echo json_encode([
            'success' => true,
            'message' => $syncRes['message'] ?? 'স্টোর সফলভাবে সিঙ্ক হয়েছে।',
            'branches' => $branches
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reassign_employee') {
        $fromEmpId = (int)($payload['from_employee_id'] ?? 0);
        $toEmpId = (int)($payload['to_employee_id'] ?? 0);
        $tId = (int)($payload['tenant_id'] ?? ($actor['tenant_id'] ?? 1));
        require_once __DIR__ . '/../includes/helpers/employee_reroute_helper.php';
        $mig = EmployeeRerouteHelper::migrateEmployeeAssignments($pdo, $tId, $fromEmpId, $toEmpId);
        echo json_encode($mig, JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'অবৈধ অ্যাকশন।'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}