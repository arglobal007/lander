<?php
declare(strict_types=1);

/**
 * api_abandoned_carts.php - Admin RESTful Controller for Cart Recovery Desk
 * Handles metric requests, candidate retrieval, WhatsApp pitch compilation, and status updates.
 * 
 * Strict Line Limit: strictly < 200 lines (FAANG Modular Rule 3)
 * @version 1.3.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/abandoned_cart_service.php';

$currentAdmin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
if ($currentAdmin === null) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $cliAdmin = baby_katha_try_cli_api_auth();
    if ($cliAdmin !== null) {
        $currentAdmin = $cliAdmin + ['is_cli_api' => true];
    } else {
        baby_katha_require_admin();
        $currentAdmin = baby_katha_current_admin() ?? [];
    }
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
AbandonedCartService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? ''));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

try {
    switch ($action) {
        case 'get_metrics':
            $metrics = AbandonedCartService::getMetrics($pdo, (int)$activeTenantId);
            $employeeStats = AbandonedCartTaskHelper::getEmployeeTaskStats($pdo, (int)$activeTenantId);
            echo json_encode([
                'success'        => true,
                'metrics'        => $metrics,
                'employee_stats' => $employeeStats,
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_carts':
            $status = trim((string)($payload['status'] ?? 'all'));
            $search = trim((string)($payload['search'] ?? ''));
            $limit = min(500, max(10, (int)($payload['limit'] ?? 100)));
            $extra = [
                'date_range'    => trim((string)($payload['date_range'] ?? 'all')),
                'assign_filter' => trim((string)($payload['assign_filter'] ?? 'all')),
            ];

            $carts = AbandonedCartTaskHelper::enrichCartsForUi(
                AbandonedCartService::getAbandonedCarts($pdo, $status, $search, $limit, (int)$activeTenantId, $extra)
            );

            echo json_encode(['success' => true, 'carts' => $carts], JSON_UNESCAPED_UNICODE);
            break;

        case 'assign_tasks':
            $cartIds = is_array($payload['cart_ids'] ?? null) ? $payload['cart_ids'] : [];
            $mode = trim((string)($payload['mode'] ?? 'single'));
            $taskNote = trim((string)($payload['task_note'] ?? ''));
            $adminId = isset($_SESSION['admin_user']['id']) ? (int)$_SESSION['admin_user']['id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);

            if ($mode === 'round_robin') {
                $empIds = is_array($payload['employee_ids'] ?? null) ? $payload['employee_ids'] : [];
                $res = AbandonedCartTaskHelper::distributeRoundRobin($pdo, (int)$activeTenantId, $cartIds, $empIds, $adminId, $taskNote);
            } else {
                $empId = (int)($payload['employee_id'] ?? 0);
                $res = AbandonedCartTaskHelper::assignTasksBulk($pdo, (int)$activeTenantId, $cartIds, $empId, $adminId, $taskNote);
            }
            require_once __DIR__ . '/../includes/services/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t" . (int)$activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'sync_ghosts':
            $synced = AbandonedCartTaskHelper::syncGhostOrders($pdo, (int)$activeTenantId, true);
            echo json_encode([
                'success' => true,
                'synced'  => $synced,
                'message' => $synced > 0
                    ? "{$synced}টি আগে থেকেই অর্ডার হওয়া ভূত-কার্ট অটো-ক্লিয়ার হয়েছে!"
                    : "কোনো পেন্ডিং ভূত-কার্ট পাওয়া যায়নি, লিস্ট একদম ফ্রেশ আছে!"
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'update_status':
            $id = (int)($payload['id'] ?? 0);
            $newStatus = trim((string)($payload['status'] ?? ''));
            if ($id <= 0 || !in_array($newStatus, ['abandoned', 'contacted', 'recovered', 'dismissed'], true)) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড প্যারামিটার।']);
                break;
            }

            $ok = AbandonedCartService::updateStatus($pdo, $id, $newStatus, (int)$activeTenantId);
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? "স্ট্যাটাস আপডেট হয়ে '{$newStatus}' হয়েছে।" : "আপডেট ব্যর্থ হয়েছে বা অননুমোদিত অ্যাকশন।"
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_pitch':
            $id = (int)($payload['id'] ?? 0);
            $tCond = AbandonedCartService::getTenantClause('', (int)$activeTenantId);
            $stmt = $pdo->prepare("SELECT * FROM `abandoned_checkouts` WHERE id = ? AND {$tCond} LIMIT 1");
            $stmt->execute([$id]);
            $cart = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cart) {
                echo json_encode(['success' => false, 'message' => 'কার্ট পাওয়া যায়নি বা অননুমোদিত।']);
                break;
            }

            $pitch = AbandonedCartService::buildRecoveryPitch($cart);
            echo json_encode(['success' => true, 'pitch' => $pitch], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_employees':
            $tCond = AbandonedCartService::getTenantClause('', (int)$activeTenantId);
            $eStmt = $pdo->query("SELECT id, name, phone, is_active FROM `employees` WHERE {$tCond} ORDER BY is_active DESC, name ASC");
            echo json_encode(['success' => true, 'employees' => $eStmt->fetchAll(PDO::FETCH_ASSOC) ?: []], JSON_UNESCAPED_UNICODE);
            break;

        case 'assign_all_unassigned':
            $empId = (int)($payload['employee_id'] ?? 0);
            if ($empId <= 0) {
                $empId = (int)(AbandonedCartTaskHelper::resolveDefaultAssigneeId($pdo, (int)$activeTenantId) ?? 0);
            }
            if ($empId <= 0) {
                echo json_encode(['success' => false, 'message' => 'টার্গেট কর্মী পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $tCond = AbandonedCartService::getTenantClause('', (int)$activeTenantId);
            $idStmt = $pdo->query("SELECT id FROM `abandoned_checkouts` WHERE {$tCond} AND `recovery_status` IN ('abandoned', 'contacted') AND (`assigned_employee_id` IS NULL OR `assigned_employee_id` = 0)");
            $unassignedIds = $idStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (empty($unassignedIds)) {
                echo json_encode(['success' => true, 'updated' => 0, 'employee_id' => $empId, 'message' => 'কোনো আন-অ্যাসাইন্ড হাফ অর্ডার বাকি নেই।'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $adminId = isset($_SESSION['admin_user']['id']) ? (int)$_SESSION['admin_user']['id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);
            $taskNote = trim((string)($payload['task_note'] ?? 'দৈনিক হাফ অর্ডার ফলোআপ'));
            $res = AbandonedCartTaskHelper::assignTasksBulk($pdo, (int)$activeTenantId, $unassignedIds, $empId, $adminId, $taskNote);
            require_once __DIR__ . '/../includes/services/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t" . (int)$activeTenantId);
            $res['employee_id'] = $empId;
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'convert_to_order':
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড কার্ট আইডি।']);
                break;
            }
            $adminName = $_SESSION['admin_user']['name'] ?? $_SESSION['admin_name'] ?? 'Admin';
            $adminId = isset($_SESSION['admin_user']['id']) ? (int)$_SESSION['admin_user']['id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null);
            $res = AbandonedCartService::convertToOrder($pdo, $id, (int)$activeTenantId, (string)$adminName, $adminId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজ্ঞাত অ্যাকশন রিকোয়েস্ট।']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()]);
}

function timeAgo(string $datetime): string
{
    $time = strtotime($datetime) ?: time();
    $diff = max(0, time() - $time);
    if ($diff < 60) return "এইমাত্র";
    if ($diff < 3600) return floor($diff / 60) . " মিনিট আগে";
    if ($diff < 86400) return floor($diff / 3600) . " ঘণ্টা আগে";
    return floor($diff / 86400) . " দিন আগে";
}
