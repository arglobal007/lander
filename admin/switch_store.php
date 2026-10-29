<?php
declare(strict_types=1);

/**
 * Enterprise Store Switcher for Admin
 * Strictly < 60 lines (FAANG Rule).
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin() ?? [];
$adminEmail = strtolower(trim((string)($currentAdmin['email'] ?? '')));
$adminRole = strtolower(trim((string)($currentAdmin['role'] ?? '')));
$currentTenantId = (int)($currentAdmin['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));

$isSuperAdmin = ($adminRole === 'super_admin') 
    || in_array($adminEmail, ['aminurverifyfbid@gmail.com', 'rahadverifyfbid@gmail.com', 'admin@buybestbd.com'], true);
$isAllowedOwnerStore = in_array($currentTenantId, [1, 2], true); // KhajuraBazar & Misty Rani Shop

// Strict White-Label RBAC: Only SuperAdmin or Misty Rani / Master Store Owner can switch stores!
if (!$isSuperAdmin && !$isAllowedOwnerStore) {
    http_response_code(403);
    header('Location: index.php');
    exit;
}

$targetTenantId = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : (int)($_GET['id'] ?? 1);

if ($targetTenantId > 0) {
    $_SESSION['active_tenant_id'] = $targetTenantId;
    $t = TenantService::getTenantById($pdo, $targetTenantId);
    if ($t) {
        setcookie('_kb_store', (string)($t['subdomain'] ?: 'main'), time() + (30 * 86400), '/');
    }
}

$redirect = !empty($_GET['redirect']) ? trim((string)$_GET['redirect']) : (!empty($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : 'index.php');
if (preg_match('#[<>"\'\r\n]#', $redirect)) {
    $redirect = 'index.php';
}
header('Location: ' . $redirect);
exit;
