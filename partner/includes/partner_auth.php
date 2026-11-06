<?php
declare(strict_types=1);

/**
 * Enterprise Partner Authentication Guard & Session Hydrator
 * Strictly < 220 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../system/bootstrap.php';
require_once __DIR__ . '/../../includes/services/portal_auth_service.php';
require_once __DIR__ . '/../../includes/services/branch_courier_service.php';

function partner_require_auth(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    }

    // 1. Check Owner/Super-Admin Impersonation
    $admin = baby_katha_current_admin();
    $isOwner = !empty($_SESSION['admin_logged_in']) 
        || !empty($_SESSION['admin_user']) 
        || !empty($_SESSION['admin_impersonating'])
        || ($admin !== null);

    // 2. Fetch Employee or Partner Session
    $sessionUser = $_SESSION['partner_data'] ?? $_SESSION['employee_data'] ?? null;
    $partnerId = (int)($sessionUser['id'] ?? 0);

    // Allow Admin to view any partner via ?impersonate_partner_id=X
    if ($isOwner && !empty($_GET['impersonate_partner_id'])) {
        $partnerId = (int)$_GET['impersonate_partner_id'];
    }

    if ($partnerId <= 0 && !$isOwner) {
        header('Location: login.php');
        exit;
    }

    $pdo = baby_katha_db();
    $stmt = $pdo->prepare('SELECT e.id, e.name, e.email, e.phone, e.avatar, e.is_partner, 
                                  e.profit_share_pct, e.pathao_store_id, e.branch_id, 
                                  e.parent_employee_id, e.tenant_id, e.role_key,
                                  b.branch_name, b.branch_code, b.address AS branch_address
                           FROM employees e
                           LEFT JOIN business_branches b ON b.id = e.branch_id
                           WHERE e.id = :id LIMIT 1');
    $stmt->execute(['id' => $partnerId > 0 ? $partnerId : ($sessionUser['id'] ?? 19)]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$partner && !$isOwner) {
        unset($_SESSION['partner_data']);
        if (!headers_sent()) {
            header('Location: login.php?error=not_found');
        }
        exit;
    }

    $isPartner = !empty($partner['is_partner']) 
        || (($partner['role_key'] ?? '') === 'partner_admin') 
        || $isOwner;

    // Guard: An ordinary employee cannot access Partner Console!
    if (!$isPartner) {
        $_SESSION['flash_error'] = 'এই পোর্টালে প্রবেশের জন্য পার্টনার অ্যাডমিন এক্সেস প্রয়োজন।';
        if (!headers_sent()) {
            header('Location: ../employee/dashboard.php');
        }
        exit;
    }

    // Refresh Session Data
    $_SESSION['partner_data'] = [
        'id'               => (int)$partner['id'],
        'name'             => (string)$partner['name'],
        'email'            => (string)$partner['email'],
        'phone'            => (string)($partner['phone'] ?? ''),
        'avatar'           => (string)($partner['avatar'] ?? ''),
        'role_key'         => (string)($partner['role_key'] ?? 'partner_admin'),
        'is_partner'       => 1,
        'profit_share_pct' => (float)($partner['profit_share_pct'] ?? 50.00),
        'pathao_store_id'  => (int)($partner['pathao_store_id'] ?? 0),
        'branch_id'        => (int)($partner['branch_id'] ?? 0),
        'branch_name'      => (string)($partner['branch_name'] ?? 'Main Branch'),
        'tenant_id'        => (int)($partner['tenant_id'] ?? 1),
    ];

    return $_SESSION['partner_data'];
}

function partner_csrf_token(): string
{
    if (empty($_SESSION['partner_csrf_token'])) {
        $_SESSION['partner_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['partner_csrf_token'];
}

function partner_verify_csrf(): bool
{
    $token = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return !empty($token) && hash_equals($_SESSION['partner_csrf_token'] ?? '', $token);
}
