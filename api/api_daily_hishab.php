<?php
declare(strict_types=1);

/**
 * Enterprise Daily Hishab & Ad Spend Matrix API
 * Dual-Guard Authenticated: Supports Admin (Universal) & Partner (Branch-Isolated).
 * Strictly < 180 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/daily_hishab_service.php';
require_once __DIR__ . '/../includes/services/marketing_roi_service.php';

// Session identification & dual-guard authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$partnerUser = $_SESSION['partner_user'] ?? $_SESSION['partner_data'] ?? null;
$isPartnerRole = !empty($_SESSION['is_partner']) || (($_SESSION['user_role'] ?? '') === 'partner_admin');
$isImpersonatingPartner = !empty($_SESSION['admin_impersonating']) && ($isPartnerRole || !empty($_SESSION['partner_data']));
$isPartner = !empty($partnerUser['id']) || $isPartnerRole || $isImpersonatingPartner;
$isAdmin = (!$isPartner) && (!empty($_SESSION['admin_logged_in']) || !empty($_SESSION['user_id']) || !empty($_SESSION['superadmin_logged_in']));

if (!$isAdmin && !$isPartner) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'অনুমোদনহীন অ্যাক্সেস (Unauthorized)']);
    exit;
}

$pdo = baby_katha_db();
$adminTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if ($adminTenantId <= 0) $adminTenantId = 1;
$tenantId = $isAdmin ? $adminTenantId : (int)($partnerUser['tenant_id'] ?? $_SESSION['user_tenant_id'] ?? $adminTenantId);

// Resolve partner scope
$partnerId = null;
$partnerBranchId = null;
if (!$isAdmin && $isPartner) {
    $partnerId = (int)($partnerUser['id'] ?? $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? 0);
    $partnerBranchId = (int)($partnerUser['branch_id'] ?? $_SESSION['branch_id'] ?? 0);
}

$rawInput = file_get_contents('php://input');
$body = json_decode($rawInput, true) ?: [];
$action = (string)($body['action'] ?? ($_GET['action'] ?? 'matrix'));

try {
    switch ($action) {
        case 'filter_options':
            $options = DailyHishabService::getFilterOptions($pdo, $partnerId, $partnerBranchId, $tenantId);
            echo json_encode(['success' => true, 'options' => $options]);
            break;

        case 'matrix':
            $today = date('Y-m-d');
            $start = trim((string)($body['start_date'] ?? ($_GET['start_date'] ?? date('Y-m-01'))));
            $end   = trim((string)($body['end_date'] ?? ($_GET['end_date'] ?? $today)));

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = date('Y-m-01');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) $end = $today;

            $filterEmp = !empty($body['employee_id']) ? (int)$body['employee_id'] : (!empty($_GET['employee_id']) ? (int)$_GET['employee_id'] : null);
            $filterBr  = !empty($body['branch_id']) ? (int)$body['branch_id'] : (!empty($_GET['branch_id']) ? (int)$_GET['branch_id'] : null);

            // Partner isolation enforcement: cannot view outside their branch
            if (!$isAdmin && $isPartner) {
                $filterBr = $partnerBranchId;
            }

            $res = DailyHishabService::getDailyMatrix($pdo, $start, $end, $filterEmp, $filterBr, $partnerId, $tenantId);
            echo json_encode(['success' => true, 'summary' => $res['summary'], 'matrix' => $res['matrix']]);
            break;

        case 'log_spend':
            $spendData = $body['spend'] ?? [];
            if (empty($spendData)) {
                echo json_encode(['success' => false, 'message' => 'খরচের বিবরণ দেওয়া হয়নি।']);
                exit;
            }

            $targetEmpId = !empty($spendData['employee_id']) ? (int)$spendData['employee_id'] : null;

            // Partner permission check: can only log for self or own branch staff
            if (!$isAdmin && $isPartner) {
                if ($targetEmpId !== null && $targetEmpId !== $partnerId) {
                    $chk = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND parent_employee_id = ?");
                    $chk->execute([$targetEmpId, $partnerId]);
                    if (!$chk->fetchColumn()) {
                        echo json_encode(['success' => false, 'message' => 'আপনি শুধু আপনার সাব-স্টাফের খরচ যুক্ত করতে পারবেন।']);
                        exit;
                    }
                }
                $spendData['branch_id'] = $partnerBranchId;
            }

            $actorName = $isAdmin ? 'Admin' : (string)($partnerUser['name'] ?? 'Branch Partner');
            $logTenantId = $tenantId;
            if ($logTenantId === 0 && $targetEmpId > 0) {
                $tQ = $pdo->prepare("SELECT tenant_id FROM employees WHERE id = ?");
                $tQ->execute([$targetEmpId]);
                $logTenantId = (int)($tQ->fetchColumn() ?: 1);
            } elseif ($logTenantId === 0) {
                $logTenantId = 1;
            }
            $res = DailyHishabService::logDailySpend($pdo, $spendData, $actorName, $logTenantId);
            echo json_encode($res);
            break;

        case 'delete_spend':
            $spendId = (int)($body['id'] ?? 0);
            $batchId = !empty($body['batch_id']) ? (string)$body['batch_id'] : null;
            if ($spendId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
                exit;
            }

            // Partner validation: ensure spend belongs to their scope
            if (!$isAdmin && $isPartner) {
                $chk = $pdo->prepare("SELECT employee_id, branch_id FROM ad_spend_entries WHERE id = ?");
                $chk->execute([$spendId]);
                $spRow = $chk->fetch(PDO::FETCH_ASSOC);
                $spEmp = (int)($spRow['employee_id'] ?? 0);
                $spBr  = (int)($spRow['branch_id'] ?? 0);
                if ($spEmp !== $partnerId && $spBr !== $partnerBranchId) {
                    echo json_encode(['success' => false, 'message' => 'মুছে ফেলার অনুমতি নেই।']);
                    exit;
                }
            }

            $delRes = MarketingRoiService::deleteSpend($pdo, $spendId, $batchId, $tenantId);
            echo json_encode($delRes);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action: ' . htmlspecialchars($action)]);
            break;
    }
} catch (Throwable $e) {
    error_log('[api_daily_hishab.php] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()]);
}
