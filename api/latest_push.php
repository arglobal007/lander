<?php
declare(strict_types=1);

/**
 * Service Worker Latest Push Fallback Endpoint
 * Delivers recent unread notification payload when OS push event wakes up SW
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 50 lines (Rule 3)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/push_notification_service.php';

$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$userId = 0;

if (function_exists('baby_katha_current_admin') && ($admin = baby_katha_current_admin())) {
    $userId = (int)($admin['id'] ?? 0);
} elseif (function_exists('baby_katha_current_employee') && ($emp = baby_katha_current_employee())) {
    $userId = (int)($emp['id'] ?? 0);
    $tenantId = (int)($emp['tenant_id'] ?? $tenantId);
} elseif (!empty($_SESSION['partner_user']['id'])) {
    $userId = (int)$_SESSION['partner_user']['id'];
    $tenantId = (int)($_SESSION['partner_user']['tenant_id'] ?? $tenantId);
}

$payload = PushNotificationService::getLatestNotification($tenantId, $userId);
$finalPayload = $payload ?? [
    'title' => '🔔 নতুন অর্ডার নোটিফিকেশন',
    'body'  => 'ড্যাশবোর্ডে নতুন অর্ডার এসেছে, চেক করুন!',
    'icon'  => '/favicon.svg',
    'badge' => '/favicon.svg',
    'data'  => ['url' => '/employee/orders.php']
];

echo json_encode([
    'ok'      => ($payload !== null),
    'success' => ($payload !== null),
    'payload' => $finalPayload,
    'data'    => $finalPayload,
], JSON_UNESCAPED_UNICODE);
