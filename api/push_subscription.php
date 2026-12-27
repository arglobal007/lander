<?php
declare(strict_types=1);

/**
 * PWA Push Subscription Controller
 * Handles subscription persistence, deregistration & instant test push triggers
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 95 lines (Rule 3)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/push_notification_service.php';

$pdo = baby_katha_db();

// Resolve active user & tenant
$userType = 'employee';
$userId = 0;
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

if (function_exists('baby_katha_current_admin') && ($admin = baby_katha_current_admin())) {
    $userType = 'admin';
    $userId = (int)($admin['id'] ?? 0);
} elseif (!empty($_SESSION['superadmin_logged_in']) && !empty($_SESSION['superadmin_user']['id'])) {
    $userType = 'admin';
    $userId = (int)$_SESSION['superadmin_user']['id'];
    $tenantId = 1;
} elseif (function_exists('baby_katha_current_employee') && ($emp = baby_katha_current_employee())) {
    $userType = 'employee';
    $userId = (int)($emp['id'] ?? 0);
    $tenantId = (int)($emp['tenant_id'] ?? $tenantId);
} elseif (!empty($_SESSION['partner_user']['id'])) {
    $userType = 'employee';
    $userId = (int)$_SESSION['partner_user']['id'];
    $tenantId = (int)($_SESSION['partner_user']['tenant_id'] ?? $tenantId);
}

if ($userId <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Authentication required']);
    exit;
}

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'subscribe')));

try {
    if ($action === 'subscribe') {
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (empty($input['endpoint'])) {
            throw new InvalidArgumentException('Subscription endpoint is required');
        }

        $saved = PushNotificationService::saveSubscription($pdo, $input, $userType, $userId, $tenantId);
        echo json_encode(['ok' => $saved, 'success' => $saved, 'message' => 'Push subscription saved successfully']);
        exit;
    }

    if ($action === 'unsubscribe') {
        $input = json_decode((string)file_get_contents('php://input'), true);
        $endpoint = (string)($input['endpoint'] ?? '');
        $removed = PushNotificationService::unsubscribe($pdo, $endpoint);
        echo json_encode(['ok' => $removed, 'success' => $removed, 'message' => 'Push subscription deactivated']);
        exit;
    }

    if ($action === 'test') {
        $testPayload = [
            'title'   => '🔔 টেস্ট ভিআইপি পুশ নোটিফিকেশন!',
            'body'    => 'তোর ফোন লক থাকলেও এখন নতুন অর্ডার ও গুরুত্বপূর্ণ অ্যালার্ট আসবে!',
            'icon'    => '/favicon.svg',
            'badge'   => '/favicon.svg',
            'vibrate' => [200, 100, 200, 100, 300],
            'data'    => ['url' => '/employee/orders.php', 'type' => 'test_push'],
        ];

        $res = PushNotificationService::dispatchNotification($pdo, [
            'user_type' => $userType,
            'user_id'   => $userId,
            'tenant_id' => $tenantId,
        ], $testPayload);

        echo json_encode(['ok' => true, 'success' => true, 'result' => $res, 'payload' => $testPayload]);
        exit;
    }

    echo json_encode(['ok' => false, 'error' => 'Unknown action']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
