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

    if ($submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        return ['error_message' => 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।', 'submitted_email' => $submittedEmail];
    }

    if (!filter_var($submittedEmail, FILTER_VALIDATE_EMAIL) || $submittedPassword === '') {
        return ['error_message' => $genericError, 'submitted_email' => $submittedEmail];
    }

    try {
        $pdo = baby_katha_db();
        $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        if ($activeHostTenantId > 1) {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role_id, tenant_id, is_active FROM employees WHERE email = :email AND tenant_id = :host_tid LIMIT 1');
            $stmt->execute(['email' => $submittedEmail, 'host_tid' => $activeHostTenantId]);
        } else {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role_id, tenant_id, is_active FROM employees WHERE email = :email ORDER BY (tenant_id = 1) DESC, id ASC LIMIT 1');
            $stmt->execute(['email' => $submittedEmail]);
        }
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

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

        session_regenerate_id(true);
        $_SESSION[$sessionKey] = [
            'id'        => (int)$employee['id'],
            'name'      => (string)$employee['name'],
            'email'     => (string)$employee['email'],
            'role_id'   => (int)$employee['role_id'],
            'tenant_id' => (int)($employee['tenant_id'] ?? 1),
        ];
        $_SESSION['active_tenant_id'] = (int)($employee['tenant_id'] ?? 1);

        unset($_SESSION['employee_login_csrf']);
        lander_redirect('employee/dashboard.php');
    } catch (Throwable $exception) {
        if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
            error_log('[employee/login.php] ' . $exception->getMessage());
        }
        $errorMessage = 'সিস্টেমে ত্রুটি হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।';
    }

    return ['error_message' => $errorMessage, 'submitted_email' => $submittedEmail];
}
