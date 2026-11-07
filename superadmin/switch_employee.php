<?php
declare(strict_types=1);

/**
 * Superadmin 1-Click Stealth Employee Impersonation Handler (God Mode)
 * Allows Platform Superadmin to switch into any employee account seamlessly.
 * 
 * @version 1.0.0
 * Line limit: < 60 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

superadmin_require();

$token = (string)($_GET['csrf_token'] ?? '');
if (!superadmin_verify_csrf($token)) {
    header('Location: employees.php?error=invalid_csrf');
    exit;
}

$pdo = baby_katha_db();

$employeeId = (int)($_GET['id'] ?? 0);
if ($employeeId <= 0) {
    header('Location: employees.php');
    exit;
}

$stmt = $pdo->prepare('SELECT e.id, e.name, e.email, e.phone, e.avatar, e.role_id, e.tenant_id, e.is_active, e.is_partner, e.profit_share_pct, e.pathao_store_id, e.branch_id, er.role_name, er.role_key FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = ? LIMIT 1');
$stmt->execute([$employeeId]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header('Location: employees.php?error=not_found');
    exit;
}

$isPartner = !empty($employee['is_partner']) || (($employee['role_key'] ?? '') === 'partner_admin');

// Set Stealth God-Mode Impersonation Session
$_SESSION['superadmin_impersonating'] = true;
$_SESSION['superadmin_role'] = $isPartner ? 'partner' : 'employee';
$_SESSION['active_tenant_id'] = (int)($employee['tenant_id'] ?? 1);
$_SESSION['employee_data'] = [
    'id'               => (int)$employee['id'],
    'name'             => (string)$employee['name'],
    'email'            => (string)$employee['email'],
    'phone'            => (string)($employee['phone'] ?? ''),
    'avatar'           => (string)($employee['avatar'] ?? ''),
    'role_id'          => (int)($employee['role_id'] ?? 1),
    'role_name'        => (string)($employee['role_name'] ?? ($isPartner ? 'Partner Admin' : 'Order Manager')),
    'role_key'         => (string)($employee['role_key'] ?? ($isPartner ? 'partner_admin' : 'order_manager')),
    'tenant_id'        => (int)($employee['tenant_id'] ?? 1),
    'is_partner'       => $isPartner ? 1 : 0,
    'profit_share_pct' => (float)($employee['profit_share_pct'] ?? 50.0),
    'pathao_store_id'  => (int)($employee['pathao_store_id'] ?? 0),
    'branch_id'        => (int)($employee['branch_id'] ?? 0),
];
if ($isPartner) {
    $_SESSION['partner_data'] = [
        'id'               => (int)$employee['id'],
        'name'             => (string)$employee['name'],
        'email'            => (string)$employee['email'],
        'phone'            => (string)($employee['phone'] ?? ''),
        'avatar'           => (string)($employee['avatar'] ?? ''),
        'role_key'         => (string)($employee['role_key'] ?? 'partner_admin'),
        'is_partner'       => 1,
        'profit_share_pct' => (float)($employee['profit_share_pct'] ?? 50.0),
        'pathao_store_id'  => (int)($employee['pathao_store_id'] ?? 0),
        'branch_id'        => (int)($employee['branch_id'] ?? 0),
        'tenant_id'        => (int)($employee['tenant_id'] ?? 1),
    ];
} else {
    unset($_SESSION['partner_data']);
}

$targetUrl = $isPartner ? '../partner/dashboard.php' : '../employee/dashboard.php';
header("Location: {$targetUrl}");
exit;
