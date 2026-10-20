<?php
declare(strict_types=1);

/**
 * Sector 3: Customer Recall & Follow-up Center Unified API
 * Supports both Admin and Employee sessions.
 * Strictly < 150 lines.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/recall_service.php';

header('Content-Type: application/json; charset=UTF-8');

$adminUser = baby_katha_current_admin();
$empId = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 0;
$empName = trim((string)($_SESSION['employee_name'] ?? ''));

$isAdmin = !empty($adminUser);
if (!$isAdmin && $empId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'লগইন সেশন পাওয়া যায়নি।']);
    exit;
}

$actorName = $isAdmin ? trim((string)($adminUser['name'] ?? 'Admin')) : ($empName ?: "Employee #{$empId}");

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'list'));
$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? max(1, (int)baby_katha_current_tenant_id()) : 1;

try {
    switch ($action) {
        case 'list':
            $filters = $payload;
            if (!$isAdmin) {
                $filters['employee_id'] = $empId;
            }
            $kpis = RecallService::getKpis($pdo, $isAdmin ? null : $empId, $activeTenantId);
            $tasks = RecallService::listTasks($pdo, $filters, $activeTenantId);
            $logs = RecallService::getLogs($pdo, $activeTenantId, 50);

            echo json_encode([
                'success' => true,
                'kpis'    => $kpis,
                'tasks'   => $tasks,
                'logs'    => $logs,
            ]);
            break;

        case 'auto_generate':
            if (!$isAdmin) {
                throw new RuntimeException('কেবল অ্যাডমিন রিকল লিড জেনারেট করতে পারবেন।');
            }
            $minDays = (int)($payload['min_days'] ?? 14);
            $quota = (int)($payload['quota'] ?? 25);
            $bucket = trim((string)($payload['bucket'] ?? 'delivered'));
            $res = RecallService::autoGenerateAndDistribute($pdo, $minDays, $quota, $bucket, $activeTenantId);
            echo json_encode(['success' => true] + $res);
            break;

        case 'log_outcome':
            $taskId = (int)($payload['task_id'] ?? 0);
            $outcome = trim((string)($payload['outcome'] ?? ''));
            $note = trim((string)($payload['note'] ?? ''));
            if ($taskId <= 0 || $outcome === '') {
                throw new RuntimeException('সঠিক টাস্ক এবং কলের ফলাফল নির্বাচন করুন।');
            }
            $res = RecallService::logOutcome($pdo, $taskId, $outcome, $note, $actorName, $activeTenantId);
            echo json_encode($res);
            break;

        case 'reassign':
            if (!$isAdmin) {
                throw new RuntimeException('কেবল অ্যাডমিন টাস্ক রি-অ্যাসাইন করতে পারবেন।');
            }
            $taskId = (int)($payload['task_id'] ?? 0);
            $targetEmpId = (int)($payload['employee_id'] ?? 0);
            $targetEmpName = trim((string)($payload['employee_name'] ?? 'Staff'));
            $ok = RecallService::reassignTask($pdo, $taskId, $targetEmpId ?: null, $targetEmpName, $activeTenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'টাস্ক রি-অ্যাসাইন সম্পন্ন হয়েছে!' : 'অননুমোদিত অ্যাক্সেস বা টাস্ক পাওয়া যায়নি।']);
            break;

        default:
            throw new RuntimeException('অকার্যকর অ্যাকশন।');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
