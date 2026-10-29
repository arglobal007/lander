<?php
declare(strict_types=1);

/**
 * Superadmin 1-Click Tenant Impersonation Handler
 * 
 * @version 1.0.0
 * Line limit: < 60 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/tenant_service.php';

superadmin_require();

$token = (string)($_GET['csrf_token'] ?? '');
if (!superadmin_verify_csrf($token)) {
    header('Location: tenants.php?error=invalid_csrf');
    exit;
}

$pdo = baby_katha_db();

$tenantId = (int)($_GET['id'] ?? 0);
if ($tenantId <= 0) {
    header('Location: tenants.php');
    exit;
}

$tenant = TenantService::getTenantById($pdo, $tenantId);
if (!$tenant) {
    header('Location: tenants.php');
    exit;
}

// Set Impersonation Session
$_SESSION['superadmin_impersonating'] = true;
$_SESSION['active_tenant_id'] = $tenantId;
$_SESSION['user_tenant_id'] = $tenantId;

// Log into admin panel as this tenant's administrator
baby_katha_login_admin([
    'id'        => (int)$tenant['id'],
    'name'      => $tenant['admin_name'] ?? 'Store Admin',
    'email'     => $tenant['admin_email'] ?? 'admin@store.com',
    'role'      => 'admin',
    'tenant_id' => $tenantId,
]);

header('Location: ../admin/index.php');
exit;
