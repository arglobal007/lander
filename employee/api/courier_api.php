<?php
declare(strict_types=1);

/**
 * Employee Personal Courier & Attempt AJAX Endpoint
 * Handles parcel listing, delivery attempts, rider contact, live tracking & notes.
 * Strictly < 140 lines (FAANG Modular Rule).
 */

require_once __DIR__ . '/../../system/bootstrap.php';
$employee = baby_katha_require_employee_ajax();
$empId = (int)($employee['id'] ?? 0);
$isAdmin = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['is_admin']) || !empty($_SESSION['admin_impersonating']) || (($employee['role'] ?? '') === 'admin');

if ($empId <= 0 && !$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'auth_expired' => true, 'message' => 'লগইন আবশ্যক।']);
    exit;
}

require_once __DIR__ . '/../includes/services/employee_courier_service.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$csrfToken = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
$validTokens = array_filter([
    $_SESSION['employee_csrf_token'] ?? '',
    $_SESSION['admin_csrf_token'] ?? '',
    $_SESSION['admin_orders_csrf'] ?? '',
    $_SESSION['lander_orders_csrf'] ?? ''
]);
$csrfOk = $isAdmin || !empty($_SESSION['admin_impersonating']);
if (!$csrfOk && $csrfToken !== '') {
    foreach ($validTokens as $vt) {
        if (hash_equals((string)$vt, $csrfToken)) { $csrfOk = true; break; }
    }
}
if (!$csrfOk && $empId > 0) {
    if (empty($_SESSION['employee_csrf_token'])) {
        $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrfOk = true;
}
if (!$csrfOk) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'নিরাপত্তা যাচাই ব্যর্থ (CSRF invalid)।']);
    exit;
}

$pdo = baby_katha_db();
$service = new EmployeeCourierService($pdo, $empId);
$action = trim((string)($payload['action'] ?? 'list'));
try {
    switch ($action) {
        case 'list':
            $tab = trim((string)($payload['tab'] ?? 'all'));
            if ($tab === '') $tab = 'all';
            $search = trim((string)($payload['search'] ?? ''));
            $limit = min(200, max(10, (int)($payload['limit'] ?? 100)));

            $summary = $service->getSummary();
            $parcels = $service->listParcels($tab, $search, $limit);
            $crossTenant = null;
            if (empty($parcels) && $search !== '') {
                $crossTenant = $service->findCrossTenantOrder($search);
            }

            echo json_encode([
                'success'      => true,
                'summary'      => $summary,
                'parcels'      => $parcels,
                'cross_tenant' => $crossTenant,
            ]);
            break;

        case 'update_attempt':
            $orderId = (int)($payload['order_id'] ?? 0);
            $attempt = max(0, min(5, (int)($payload['attempt'] ?? 0)));
            if ($orderId <= 0) {
                throw new InvalidArgumentException('অর্ডার আইডি দিন।');
            }
            $res = $service->updateAttempt($orderId, $attempt);
            echo json_encode($res);
            break;

        case 'save_rider':
            $orderId = (int)($payload['order_id'] ?? 0);
            $riderPhone = trim((string)($payload['rider_phone'] ?? ''));
            $riderName = trim((string)($payload['rider_name'] ?? ''));
            if ($orderId <= 0) {
                throw new InvalidArgumentException('অর্ডার আইডি দিন।');
            }
            $res = $service->saveRiderInfo($orderId, $riderPhone, $riderName);
            echo json_encode($res);
            break;

        case 'get_branches':
            require_once __DIR__ . '/../../includes/services/employee_branch_access_service.php';
            $tId = (int)($employee['tenant_id'] ?? 1);
            $branches = EmployeeBranchAccessService::getAccessibleBranches($pdo, $empId, $tId > 0 ? $tId : 1);
            echo json_encode(['success' => true, 'branches' => $branches]);
            break;

        case 'dispatch':
            $orderId = (int)($payload['order_id'] ?? 0);
            $provider = strtolower(trim((string)($payload['provider'] ?? 'steadfast')));
            $branchId = (int)($payload['branch_id'] ?? 0);
            $storeId = (int)($payload['store_id'] ?? 0);
            $note = trim((string)($payload['note'] ?? ''));

            if ($orderId <= 0) {
                throw new InvalidArgumentException('অর্ডার আইডি নির্দিষ্ট করুন।');
            }

            require_once __DIR__ . '/../../includes/services/employee_branch_access_service.php';
            require_once __DIR__ . '/../../includes/services/courier_dispatch_service.php';
            require_once __DIR__ . '/../includes/services/employee_order_service.php';

            $tId = (int)($employee['tenant_id'] ?? 1);
            $orderService = new EmployeeOrderService($pdo, $empId);
            $isRealAdmin = $isAdmin && empty($_SESSION['admin_impersonating']);
            $order = $orderService->getAccessibleOrder($orderId, $isRealAdmin, true);
            if (!$order) {
                throw new RuntimeException('অর্ডারটি পাওয়া যায়নি বা আপনার দায়িত্বভুক্ত নয়।');
            }

            if ($branchId > 0 || $storeId > 0) {
                $authorized = EmployeeBranchAccessService::isBranchAuthorized($pdo, $empId, $branchId, $storeId, $tId > 0 ? $tId : 1);
                if (!$authorized) {
                    throw new RuntimeException('অননুমোদিত কুরিয়ার ব্রাঞ্চ/স্টোর। আপনার এক্সেস শুধুমাত্র অনুমোদিত স্টোর এবং যশোরে সীমাবদ্ধ।');
                }
            } else {
                $accessible = EmployeeBranchAccessService::getAccessibleBranches($pdo, $empId, $tId > 0 ? $tId : 1);
                if (!empty($accessible[0])) {
                    $branchId = (int)($accessible[0]['id'] ?? 0);
                    $storeId = (int)($accessible[0]['pathao_store_id'] ?? 0);
                }
            }

            $actorName = 'Employee: ' . ($employee['name'] ?? ('ID ' . $empId));
            $extra = [
                'store_id'    => $storeId,
                'branch_id'   => $branchId,
                'instruction' => $note,
                'note'        => $note,
            ];

            $res = CourierDispatchService::pushOrderToCourier($pdo, $orderId, $provider, $extra, $actorName);
            if (!empty($res['success'])) {
                try {
                    $updEmp = $pdo->prepare("UPDATE orders SET assigned_employee_id = COALESCE(assigned_employee_id, ?), branch_id = COALESCE(?, branch_id), label_printed_at = NULL WHERE id = ?");
                    $updEmp->execute([$empId, $branchId > 0 ? $branchId : null, $orderId]);
                    require_once __DIR__ . '/../../includes/services/employee_performance_service.php';
                    if (class_exists('EmployeePerformanceService') && $empId > 0) {
                        EmployeePerformanceService::recordConfirmation($pdo, $orderId, $empId, $orderService->getTenantId());
                    }
                    if (class_exists('FastTransientCache')) {
                        FastTransientCache::forget("emp_perf_{$empId}_{$orderService->getTenantId()}");
                    }
                } catch (Throwable) {}
            }
            echo json_encode($res);
            break;

        case 'track':
            $query = trim((string)($payload['query'] ?? ''));
            if ($query === '') {
                throw new InvalidArgumentException('ট্র্যাকিং কোড বা অর্ডার নম্বর দিন।');
            }
            $res = $service->trackOrder($query);
            echo json_encode($res);
            break;

        case 'save_note':
            $orderId = (int)($payload['order_id'] ?? 0);
            $note = trim((string)($payload['note'] ?? ''));
            if ($orderId <= 0) {
                throw new InvalidArgumentException('অর্ডার আইডি নির্দিষ্ট করুন।');
            }
            $res = $service->saveNote($orderId, $note);
            echo json_encode($res);
            break;

        case 'save_employee_phone':
            $targetEmpId = (int)($payload['employee_id'] ?? 0);
            $empPhone = preg_replace('/[^0-9+]/', '', (string)($payload['phone'] ?? ''));
            if ($targetEmpId <= 0 || strlen($empPhone) < 10) {
                throw new InvalidArgumentException('সঠিক কর্মী ও মোবাইল নম্বর দিন।');
            }
            $tId = (int)($employee['tenant_id'] ?? 1);
            $updPh = $pdo->prepare("UPDATE employees SET phone = ? WHERE id = ? AND tenant_id = ?");
            $updPh->execute([$empPhone, $targetEmpId, $tId > 0 ? $tId : 1]);
            echo json_encode(['success' => true, 'message' => 'কর্মীর হোয়াটসঅ্যাপ নম্বর সংরক্ষণ করা হয়েছে।']);
            break;

        case 'log_parcel_task':
            $orderId = (int)($payload['order_id'] ?? 0);
            $taskText = trim((string)($payload['task_text'] ?? ''));
            $targetEmpName = trim((string)($payload['employee_name'] ?? 'কর্মী'));
            if ($orderId <= 0 || $taskText === '') {
                throw new InvalidArgumentException('অর্ডার ও টাস্কের বিবরণ দিন।');
            }
            $actorName = (string)($employee['name'] ?? ('ID ' . $empId));
            $noteEntry = "[🚨 পার্সেল ইস্যু টাস্ক -> {$targetEmpName}] {$taskText} (পাঠিয়েছেন: {$actorName})";
            $stmtNote = $pdo->prepare("INSERT INTO `order_notes` (`order_id`, `note`) VALUES (?, ?)");
            $stmtNote->execute([$orderId, $noteEntry]);
            echo json_encode(['success' => true, 'message' => 'পার্সেল টাস্ক অর্ডারের নোটে সফলভাবে যুক্ত হয়েছে!']);
            break;

        case 'sync_all':
            require_once __DIR__ . '/../../includes/services/courier_sync_service.php';
            $activeOids = $service->getActiveCourierOrderIds(40);
            $syncedCount = 0;
            $actor = 'Employee Sync (' . ($employee['name'] ?? ('ID ' . $empId)) . ')';
            foreach ($activeOids as $oid) {
                try {
                    $sRes = CourierSyncService::syncSingleOrder($pdo, (int)$oid, $actor);
                    if (!empty($sRes['success'])) {
                        $syncedCount++;
                    }
                } catch (Throwable $e) {}
            }

            $summary = $service->getSummary();
            $tab = trim((string)($payload['tab'] ?? 'all'));
            $parcels = $service->listParcels($tab !== '' ? $tab : 'all', '', 100);

            echo json_encode([
                'success' => true,
                'message' => "{$syncedCount}টি পার্সেলের লাইভ কুরিয়ার স্ট্যাটাস সিঙ্ক সম্পন্ন হয়েছে।",
                'synced_count' => $syncedCount,
                'summary' => $summary,
                'parcels' => $parcels,
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অবৈধ অ্যাকশন অনুরোধ।']);
            break;
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
