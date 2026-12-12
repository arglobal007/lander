<?php
declare(strict_types=1);

/**
 * api/order_pulse.php - Lightweight Realtime Order Pulse Endpoint
 * Delivers sub-15ms heartbeat responses for live sound and notification alerts.
 * Strictly < 75 lines (FAANG Modular Controller - Global Rule 3).
 * 
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/order_pulse_service.php';

// Session resolution: admin, superadmin, partner, or employee must be authenticated
$admin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$isSuperadmin = !empty($_SESSION['superadmin_logged_in']) && !empty($_SESSION['superadmin_user']);
$employeeData = $_SESSION['employee_data'] ?? null;
$partnerUser = $_SESSION['partner_user'] ?? null;
$employeeId = null;

if ($admin !== null || $isSuperadmin) {
    // Admin / Superadmin sees all tenant orders
    $employeeId = null;
} elseif (!empty($employeeData['id'])) {
    // Employee sees pool or assigned orders
    $employeeId = (int)$employeeData['id'];
} elseif (!empty($partnerUser['id'])) {
    // Partner sees their branch/assigned orders
    $employeeId = (int)$partnerUser['id'];
} else {
    // Unauthenticated heartbeat
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Authentication required'], JSON_UNESCAPED_SLASHES);
    exit;
}

$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$lastKnownId = (int)($_GET['last_id'] ?? $_POST['last_id'] ?? 0);

// Release session write-lock immediately to eliminate parallel request deadlocks (FAANG Non-Blocking)
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$pdo = baby_katha_db();
$res = OrderPulseService::getLatestPulse($pdo, $lastKnownId, $employeeId, $tenantId);

echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
