<?php
declare(strict_types=1);

/**
 * Sector 4: Daily Desk & Staff Payout API Controller
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (< 140 lines)
 * 
 * @version 1.2.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/daily_desk_service.php';

header('Content-Type: application/json; charset=UTF-8');

$adminUser = baby_katha_current_admin();
$currentEmp = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;
$empId = isset($_SESSION['employee_id']) 
    ? (int)$_SESSION['employee_id'] 
    : (int)($currentEmp['id'] ?? ($_SESSION['employee_data']['id'] ?? 0));
$empName = trim((string)($_SESSION['employee_name'] ?? ($currentEmp['name'] ?? ($_SESSION['employee_data']['name'] ?? ''))));

$isAdmin = !empty($adminUser);
if (!$isAdmin && $empId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$activeTenantId = 1;
if ($isAdmin) {
    $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
} elseif (!empty($currentEmp['tenant_id'])) {
    $activeTenantId = (int)$currentEmp['tenant_id'];
} elseif (!empty($_SESSION['tenant_id'])) {
    $activeTenantId = (int)$_SESSION['tenant_id'];
}
if ($activeTenantId <= 0) $activeTenantId = 1;

$actorName = $isAdmin ? trim((string)($adminUser['name'] ?? 'Admin')) : ($empName ?: "Staff #{$empId}");
$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'list'));
$pdo = baby_katha_db();

try {
    switch ($action) {
        case 'list':
            $filters = $payload;
            if (!$isAdmin) {
                $filters['employee_id'] = $empId;
            } else {
                // Ensure both main tenants stay synced when admin inspects desk
                foreach ([1, 2] as $syncTid) {
                    if ($syncTid !== $activeTenantId) {
                        DailyDeskService::syncTodayCases($pdo, $syncTid);
                    }
                }
            }
            $kpis = DailyDeskService::getKpis($pdo, $activeTenantId, $isAdmin ? null : $empId);
            $cases = DailyDeskService::listCases($pdo, $activeTenantId, $filters);
            $ledger = DailyDeskService::getPayoutLedger($pdo, $activeTenantId, $isAdmin ? null : $empId);

            echo json_encode([
                'success' => true,
                'kpis'    => $kpis,
                'cases'   => $cases,
                'ledger'  => $ledger,
            ]);
            break;

        case 'resolve':
            $caseId = (int)($payload['case_id'] ?? 0);
            $resolution = trim((string)($payload['resolution'] ?? ''));
            $note = trim((string)($payload['note'] ?? ''));
            if ($caseId <= 0 || $resolution === '') {
                throw new RuntimeException('সঠিক কেস ও সমাধানের ধরন নির্বাচন করুন।');
            }
            $res = DailyDeskService::resolveCase($pdo, $activeTenantId, $caseId, $resolution, $note, $actorName);
            echo json_encode($res);
            break;

        case 'assign':
            if (!$isAdmin) {
                throw new RuntimeException('কেবল অ্যাডমিন কেস অ্যাসাইন করতে পারবেন।');
            }
            $caseIds = array_values(array_filter(array_map('intval', (array)($payload['case_ids'] ?? []))));
            $targetEmpId = (int)($payload['employee_id'] ?? 0);
            $targetEmpName = trim((string)($payload['employee_name'] ?? 'Staff'));
            $res = DailyDeskService::assignCases($pdo, $activeTenantId, $caseIds, $targetEmpId ?: null, $targetEmpName);
            echo json_encode($res);
            break;

        case 'add_payout':
            if (!$isAdmin) {
                throw new RuntimeException('কেবল অ্যাডমিন পেআউট এন্ট্রি করতে পারবেন।');
            }
            $targetEmpId = (int)($payload['employee_id'] ?? 0);
            $targetEmpName = trim((string)($payload['employee_name'] ?? 'Staff'));
            $amount = (float)($payload['amount'] ?? 0);
            $note = trim((string)($payload['note'] ?? 'Bonus / Payout'));
            if ($targetEmpId <= 0 || $amount <= 0) {
                throw new RuntimeException('সঠিক কর্মী এবং টাকার পরিমাণ দিন।');
            }
            $ok = DailyDeskService::addPayout($pdo, $activeTenantId, $targetEmpId, $targetEmpName, $amount, $note, $actorName);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'পেআউট সফলভাবে রেকর্ড হয়েছে!' : 'ব্যর্থ হয়েছে।']);
            break;

        default:
            throw new RuntimeException('অকার্যকর অ্যাকশন।');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
