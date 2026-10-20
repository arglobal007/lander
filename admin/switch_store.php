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
$isSuperAdmin = ($currentAdmin['role'] ?? '') === 'super_admin';
$isMasterAdmin = (int)($currentAdmin['tenant_id'] ?? 1) === 1 && ($currentAdmin['role'] ?? '') !== 'admin';

// Strict Multi-Tenant RBAC: Only SuperAdmin or Master Store Admin can switch stores!
if (!$isSuperAdmin && (int)($currentAdmin['tenant_id'] ?? 1) > 1) {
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
