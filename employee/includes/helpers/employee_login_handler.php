<?php
declare(strict_types=1);

/**
 * employee_login_handler.php - Employee Authentication & Multi-Tenant Session Processor
 * Extracted helper for employee/login.php (FAANG Modular Rule 3)
 */

function process_employee_login(string $csrfToken, string $sessionKey): array
{
    $errorMessage = '';
    $submittedEmail = '';
    $genericError = 'অবৈধ ইমেইল বা পাসওয়ার্ড। অনুগ্রহ করে আবার চেষ্টা করুন।';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return ['error_message' => '', 'submitted_email' => ''];
    }

    $submittedEmail = trim((string)($_POST['email'] ?? ''));
    $submittedPassword = (string)($_POST['password'] ?? '');
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    $prevToken = (string)($_SESSION['employee_login_csrf_prev'] ?? '');

    $validCsrf = ($submittedToken !== '') && (
        hash_equals($csrfToken, $submittedToken) ||
        ($prevToken !== '' && hash_equals($prevToken, $submittedToken))
    );

    if (!$validCsrf) {
        return ['error_message' => 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।', 'submitted_email' => $submittedEmail];
    }

    if (!filter_var($submittedEmail, FILTER_VALIDATE_EMAIL) || $submittedPassword === '') {
        return ['error_message' => $genericError, 'submitted_email' => $submittedEmail];
    }

    try {
        $pdo = baby_katha_db();
        $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        
        // Priority 1: Match within active host tenant
        $stmt = $pdo->prepare('SELECT id, name, email, phone, password_hash, role_id, role_key, tenant_id, is_active, is_partner, profit_share_pct, pathao_store_id, branch_id, parent_employee_id, monthly_salary, mb_allowance FROM employees WHERE email = :email AND tenant_id = :host_tid LIMIT 1');
        $stmt->execute(['email' => $submittedEmail, 'host_tid' => $activeHostTenantId]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        // Priority 2: Universal Fallback across all tenants (allows employees to log in seamlessly from any domain/PWA)
        if (!$employee) {
            $stmtAll = $pdo->prepare('SELECT id, name, email, phone, password_hash, role_id, role_key, tenant_id, is_active, is_partner, profit_share_pct, pathao_store_id, branch_id, parent_employee_id, monthly_salary, mb_allowance FROM employees WHERE email = :email ORDER BY (is_active = 1) DESC, id ASC LIMIT 1');
            $stmtAll->execute(['email' => $submittedEmail]);
            $employee = $stmtAll->fetch(PDO::FETCH_ASSOC);
        }

        $isAuthenticated = ($employee !== false && !empty($employee['password_hash']) && password_verify($submittedPassword, (string)$employee['password_hash']) && (int)($employee['is_active'] ?? 0) === 1);

        if (!$isAuthenticated) {
            return ['error_message' => $genericError, 'submitted_email' => $submittedEmail];
        }

        if (password_needs_rehash((string)$employee['password_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE employees SET password_hash = :hash WHERE id = :id')->execute([
                'hash' => password_hash($submittedPassword, PASSWORD_DEFAULT),
                'id'   => (int)$employee['id'],
            ]);
        }

        $branchName = '';
        $branchDistrict = '';
        if (!empty($employee['branch_id'])) {
            try {
                $bStmt = $pdo->prepare("SELECT branch_name, district_name FROM business_branches WHERE id = ? LIMIT 1");
                $bStmt->execute([(int)$employee['branch_id']]);
                $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);
                if ($bRow) {
                    $branchName = (string)($bRow['branch_name'] ?? '');
                    $branchDistrict = (string)($bRow['district_name'] ?? '');
                }
            } catch (Throwable $_) {}
        }

        require_once dirname(__DIR__, 3) . '/includes/services/employee_designation_service.php';
        $isPartner = !empty($employee['is_partner']) && (int)$employee['is_partner'] === 1;
        $empPayload = array_merge($employee, [
            'branch_name' => $branchName,
            'district_name' => $branchDistrict
        ]);
        $designation = EmployeeDesignationService::resolveDesignation($empPayload, $pdo);

        session_regenerate_id(true);
        $_SESSION[$sessionKey] = [
            'id'                 => (int)$employee['id'],
            'name'               => (string)$employee['name'],
            'email'              => (string)$employee['email'],
            'phone'              => (string)($employee['phone'] ?? ''),
            'role_id'            => (int)$employee['role_id'],
            'role_key'           => (string)($employee['role_key'] ?? 'order_manager'),
            'role_name'          => $designation,
            'tenant_id'          => (int)($employee['tenant_id'] ?? 1),
            'is_partner'         => (int)($employee['is_partner'] ?? 0),
            'profit_share_pct'   => (float)($employee['profit_share_pct'] ?? 50.0),
            'pathao_store_id'    => (int)($employee['pathao_store_id'] ?? 0),
            'branch_id'          => (int)($employee['branch_id'] ?? 0),
            'branch_name'        => $branchName,
            'district_name'      => $branchDistrict,
            'designation'        => $designation,
            'parent_employee_id' => !empty($employee['parent_employee_id']) ? (int)$employee['parent_employee_id'] : null,
            'monthly_salary'     => (float)($employee['monthly_salary'] ?? 0.0),
            'mb_allowance'       => (float)($employee['mb_allowance'] ?? 0.0),
        ];
        $_SESSION['active_tenant_id'] = (int)($employee['tenant_id'] ?? 1);

        unset($_SESSION['employee_login_csrf'], $_SESSION['employee_login_csrf_prev']);
        if ($isPartner) {
            lander_redirect('employee/partner_pnl.php');
        } else {
            lander_redirect('employee/dashboard.php');
        }
    } catch (Throwable $exception) {
        if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
            error_log('[employee/login.php] ' . $exception->getMessage());
        }
        $errorMessage = 'সিস্টেমে ত্রুটি হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।';
    }

    return ['error_message' => $errorMessage, 'submitted_email' => $submittedEmail];
}
