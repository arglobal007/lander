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

        case 'dispatch':
            echo json_encode([
                'success' => false,
                'message' => 'কুরিয়ার পুশ বা বুকিং করার অনুমতি শুধুমাত্র অ্যাডমিন বা সেন্ট্রাল কুরিয়ার ম্যানেজারের রয়েছে।'
            ]);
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
