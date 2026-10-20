<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$csrf = (string)($_POST['csrf_token'] ?? '');
$validTokens = array_filter([
    $_SESSION['employee_csrf_token'] ?? '',
    $_SESSION['admin_csrf_token'] ?? '',
    $_SESSION['admin_orders_csrf'] ?? '',
    $_SESSION['lander_orders_csrf'] ?? ''
]);
$csrfOk = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_logged_in']);
if (!$csrfOk && $csrf !== '') {
    foreach ($validTokens as $vt) {
        if (hash_equals((string)$vt, $csrf)) { $csrfOk = true; break; }
    }
}
if (!$csrfOk) {
    echo json_encode(['success' => false, 'csrf_expired' => true, 'message' => 'Invalid CSRF token']);
    exit;
}

$phone = trim((string)($_POST['phone'] ?? ''));
$orderId = (int)($_POST['order_id'] ?? 0);
$forceRefresh = !empty($_POST['refresh']);

$currEmp = baby_katha_current_employee() ?? [];
$empTid = (int)($currEmp['tenant_id'] ?? 1);
$tCond = ($empTid === 1) ? '(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : 'tenant_id = :tid';

// Release session lock before initiating external network/DB lookups
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if ($phone === '' && $orderId > 0) {
    try {
        $pdo = baby_katha_db();
        $stmt = $pdo->prepare("SELECT customer_phone FROM orders WHERE id = :id AND {$tCond} LIMIT 1");
        $params = ['id' => $orderId];
        if ($empTid !== 1) $params['tid'] = $empTid;
        $stmt->execute($params);
        $phone = (string)$stmt->fetchColumn();
    } catch (Throwable $e) {}
}

if ($phone === '') {
    echo json_encode(['success' => false, 'message' => 'Phone number is required']);
    exit;
}

require_once __DIR__ . '/../includes/services/trust_score_service.php';
$trust = TrustScoreService::get_or_fetch($phone, $forceRefresh, $empTid);

if ($orderId > 0) {
    try {
        $pdo = baby_katha_db();
        baby_katha_ensure_trust_schema($pdo);
        $stmt = $pdo->prepare("UPDATE orders SET 
            courier_total = :tot, courier_delivered = :del, courier_cancelled = :can, 
            courier_rate = :rate, trust_badge = :badge, trust_guide = :guide, trust_checked_at = NOW() 
            WHERE id = :id AND {$tCond}");
        $uParams = [
            'tot'   => (int)($trust['total'] ?? 0),
            'del'   => (int)($trust['delivered'] ?? 0),
            'can'   => (int)($trust['cancelled'] ?? 0),
            'rate'  => (string)($trust['rate'] ?: 'New'),
            'badge' => (string)($trust['badge'] ?? 'new'),
            'guide' => (string)($trust['guide'] ?? ''),
            'id'    => $orderId
        ];
        if ($empTid !== 1) $uParams['tid'] = $empTid;
        $stmt->execute($uParams);
    } catch (Throwable $e) {}
}

echo json_encode(['success' => true, 'trust' => $trust]);
