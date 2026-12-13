<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../system/bootstrap.php';

$currEmp = baby_katha_require_employee_ajax();
$empTid = (int)($currEmp['tenant_id'] ?? 1);
$isAdmin = !empty($_SESSION['admin_logged_in']) 
    || !empty($_SESSION['is_admin']) 
    || !empty($_SESSION['admin_impersonating']) 
    || (($currEmp['role'] ?? '') === 'admin');

$csrf = (string)($_POST['csrf_token'] ?? '');
$validTokens = array_filter([
    $_SESSION['employee_csrf_token'] ?? '',
    $_SESSION['admin_csrf_token'] ?? '',
    $_SESSION['admin_orders_csrf'] ?? '',
    $_SESSION['lander_orders_csrf'] ?? ''
]);
$csrfOk = $isAdmin || !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_logged_in']);
if (!$csrfOk && $csrf !== '') {
    foreach ($validTokens as $vt) {
        if (hash_equals((string)$vt, $csrf)) { $csrfOk = true; break; }
    }
}
if (!$csrfOk && !empty($currEmp['id'])) {
    if (empty($_SESSION['employee_csrf_token'])) {
        $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrfOk = true;
}
if (!$csrfOk) {
    http_response_code(403);
    echo json_encode(['success' => false, 'csrf_expired' => true, 'message' => 'Invalid CSRF token']);
    exit;
}

$phone = trim((string)($_POST['phone'] ?? ''));
$orderId = (int)($_POST['order_id'] ?? 0);
$forceRefresh = !empty($_POST['refresh']);

$tCond = ($isAdmin || $empTid === 1) ? '1=1' : 'tenant_id = :tid';

// Release session lock before initiating external network/DB lookups
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

try {
    $pdo = baby_katha_db();

    if ($phone === '' && $orderId > 0) {
        $stmt = $pdo->prepare("SELECT customer_phone FROM orders WHERE id = :id AND {$tCond} LIMIT 1");
        $params = ['id' => $orderId];
        if (!$isAdmin && $empTid !== 1) $params['tid'] = $empTid;
        $stmt->execute($params);
        $phone = (string)$stmt->fetchColumn();
    }

    if ($phone === '') {
        echo json_encode(['success' => false, 'message' => 'Phone number is required']);
        exit;
    }

    require_once __DIR__ . '/../includes/services/trust_score_service.php';
    require_once __DIR__ . '/../includes/services/customer_shop_history_service.php';
    $trust = TrustScoreService::get_or_fetch($phone, $forceRefresh, $empTid);
    $shopHistory = CustomerShopHistoryService::inspectPhone($pdo, $phone, $empTid);

    if ($orderId > 0) {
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
        if (!$isAdmin && $empTid !== 1) $uParams['tid'] = $empTid;
        $stmt->execute($uParams);
    }

    echo json_encode(['success' => true, 'trust' => $trust, 'shop_history' => $shopHistory]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()]);
}
