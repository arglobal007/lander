<?php
declare(strict_types=1);

/**
 * Employee Action Handler (Admin)
 * Handles AJAX employee fetch and POST mutations (create, update, delete).
 * Extracted from admin/employees.php respecting FAANG Modular Rule 3.
 *
 * @version 1.0.0
 */

class EmployeeActionHandler
{
    public static function handle(PDO $pdo, int $currTid, string $employeesCsrfToken, array $employeeRoleOptions): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $action = baby_katha_array_string($_POST, 'action');
        $currentAdmin = baby_katha_current_admin() ?? [];
        $isPartnerAdmin = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
        $partnerScopeId = $isPartnerAdmin ? (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']) : null;
        $partnerBranchId = $isPartnerAdmin ? (int)($currentAdmin['branch_id'] ?? 0) : null;
        $partnerPathaoStoreId = $isPartnerAdmin ? (int)($currentAdmin['pathao_store_id'] ?? 0) : null;

        if ($action === 'fetch_employee') {
            header('Content-Type: application/json');
            $empId = is_numeric($_POST['employee_id'] ?? 0) ? (int)$_POST['employee_id'] : 0;
            if ($empId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid employee reference.']);
                exit;
            }

            $stmt = $pdo->prepare('SELECT e.id, e.name, e.email, e.phone, e.avatar, e.is_partner, e.profit_share_pct, e.pathao_store_id, e.branch_id, e.parent_employee_id, COALESCE(er.role_key, \'\') AS role FROM employees AS e LEFT JOIN employee_roles AS er ON er.id = e.role_id WHERE e.id = :id AND e.tenant_id = :tid LIMIT 1');
            $stmt->execute(['id' => $empId, 'tid' => $currTid]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$employee) {
                echo json_encode(['success' => false, 'message' => 'Employee not found.']);
                exit;
            }

            if (!empty($employee['is_partner']) || ($employee['role'] ?? '') === 'partner_admin') {
                $employee['role'] = 'partner_admin';
                $employee['is_partner'] = 1;
            }

            if ($isPartnerAdmin && $partnerScopeId > 0) {
                if ((int)($employee['parent_employee_id'] ?? 0) !== $partnerScopeId && (int)$employee['id'] !== $partnerScopeId) {
                    echo json_encode(['success' => false, 'message' => 'Unauthorized access to employee details.']);
                    exit;
                }
            }

            $assignStmt = $pdo->prepare('SELECT lpa.landing_page_id FROM landing_page_assignments lpa JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = :emp_id AND lp.tenant_id = :tid');
            $assignStmt->execute(['emp_id' => $empId, 'tid' => $currTid]);
            $landingIds = array_map('intval', $assignStmt->fetchAll(PDO::FETCH_COLUMN));

            $whitelistedProdIds = [];
            try {
                $prodStmt = $pdo->prepare('SELECT product_id FROM partner_product_assignments WHERE partner_employee_id = :emp_id');
                $prodStmt->execute(['emp_id' => $empId]);
                $whitelistedProdIds = array_map('intval', $prodStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            } catch (Throwable $e) {}

            require_once dirname(__DIR__, 3) . '/includes/services/employee_page_assignment_service.php';
            $fbPageIds = EmployeePageAssignmentService::getAssignedFbPageIds($pdo, $empId);
            echo json_encode(['success' => true, 'employee' => $employee, 'landing_page_ids' => $landingIds, 'fb_page_ids' => $fbPageIds, 'whitelisted_product_ids' => $whitelistedProdIds]);
            exit;
        }

        $csrfActions = ['create_employee', 'update_employee', 'delete_employee'];
        if (in_array($action, $csrfActions, true)) {
            $reqToken = baby_katha_array_string($_POST, 'csrf_token');
            if ($reqToken === '' || !hash_equals($employeesCsrfToken, $reqToken)) {
                baby_katha_set_flash('error', 'Your session has expired. Please refresh the page and try again.');
                baby_katha_redirect('admin/employees.php');
                exit;
            }
        }

        $validatePayload = static function(bool $requirePassword) use ($pdo, $employeeRoleOptions, $currTid): array {
            $name = baby_katha_array_string($_POST, 'name');
            $email = strtolower(baby_katha_array_string($_POST, 'email'));
            $role = baby_katha_array_string($_POST, 'role');
            $pwd = baby_katha_array_string($_POST, 'password', '');
            $errors = [];

            if ($name === '') $errors[] = 'Name is required.';
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
            if (!array_key_exists($role, $employeeRoleOptions)) $errors[] = 'Please choose a valid role.';

            $roleId = EmployeeAdminService::resolveRoleId($pdo, $role, $employeeRoleOptions[$role] ?? '');
            if ($roleId === null) $errors[] = 'Unable to assign the selected role.';

            $pwdHash = null;
            if ($requirePassword) {
                if ($pwd === '' || strlen($pwd) < 6) {
                    $errors[] = 'Password must be at least 6 characters.';
                } else {
                    $pwdHash = password_hash($pwd, PASSWORD_DEFAULT);
                }
            } else {
                if ($pwd !== '') {
                    if (strlen($pwd) < 6) {
                        $errors[] = 'New password must be at least 6 characters.';
                    } else {
                        $pwdHash = password_hash($pwd, PASSWORD_DEFAULT);
                    }
                }
            }

            $lpIds = EmployeeAdminService::collectValidLandingPageIds($pdo, $_POST['landing_pages'] ?? [], $currTid);
            $rawFb = $_POST['fb_pages'] ?? [];
            $fbPageIds = is_array($rawFb) ? array_values(array_filter(array_map('intval', $rawFb), static fn($v) => $v > 0)) : [];
            $rawProds = $_POST['partner_products'] ?? [];
            $whitelistedProdIds = is_array($rawProds) ? array_values(array_filter(array_map('intval', $rawProds), static fn($v) => $v > 0)) : [];
            $phone = baby_katha_array_string($_POST, 'phone', '');
            $isPartner = (!empty($_POST['is_partner']) && !$isPartnerAdmin) ? 1 : 0;
            if ($isPartner) {
                $role = 'partner_admin';
                $roleId = EmployeeAdminService::resolveRoleId($pdo, 'partner_admin', '🤝 Franchise Partner (ফ্র্যাঞ্চাইজি পার্টনার)');
                $errors = array_values(array_filter($errors, static fn($e) => $e !== 'Please choose a valid role.'));
            }
            $sharePct = $isPartner && !empty($_POST['profit_share_pct']) && is_numeric($_POST['profit_share_pct']) ? (float)$_POST['profit_share_pct'] : 0.00;
            $dealNotes = $isPartner ? baby_katha_array_string($_POST, 'deal_notes', '') : '';
            $pathaoStoreId = $isPartnerAdmin ? $partnerPathaoStoreId : ($isPartner && !empty($_POST['pathao_store_id']) && is_numeric($_POST['pathao_store_id']) ? (int)$_POST['pathao_store_id'] : null);
            $whitelistedProdIds = $isPartner ? (is_array($rawProds) ? array_values(array_filter(array_map('intval', $rawProds), static fn($v) => $v > 0)) : []) : [];
            $parentEmpId = ($isPartnerAdmin && $partnerScopeId > 0) ? $partnerScopeId : (!empty($_POST['parent_employee_id']) && is_numeric($_POST['parent_employee_id']) ? (int)$_POST['parent_employee_id'] : null);

            $resolvedBranchId = $partnerBranchId;
            if (!$resolvedBranchId && $pathaoStoreId > 0) {
                try {
                    $bVal = (int)($pdo->query("SELECT id FROM business_branches WHERE pathao_store_id = " . (int)$pathaoStoreId . " LIMIT 1")->fetchColumn() ?: 0);
                    if ($bVal > 0) $resolvedBranchId = $bVal;
                } catch (Throwable) {}
            }

            return [
                'errors' => $errors,
                'payload' => [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'role_id' => $roleId,
                    'role_key' => $role,
                    'password_hash' => $pwdHash,
                    'landing_page_ids' => $lpIds,
                    'fb_page_ids' => $fbPageIds,
                    'is_partner' => $isPartner,
                    'profit_share_pct' => $sharePct,
                    'deal_notes' => $dealNotes,
                    'pathao_store_id' => $pathaoStoreId,
                    'branch_id' => $resolvedBranchId,
                    'parent_employee_id' => $parentEmpId,
                    'whitelisted_product_ids' => $whitelistedProdIds
                ]
            ];
        };

        if ($action === 'create_employee') {
            $res = $validatePayload(true);
            if (!empty($res['errors'])) {
                baby_katha_set_flash('error', implode(' ', $res['errors']));
            } else {
                try {
                    $newEmpId = EmployeeAdminService::createEmployee($pdo, $currTid, $res['payload']);
                    require_once dirname(__DIR__, 3) . '/includes/services/employee_page_assignment_service.php';
                    EmployeePageAssignmentService::syncFbPages($pdo, $newEmpId, $res['payload']['fb_page_ids'] ?? [], $currTid);
                    baby_katha_set_flash('success', 'Employee added successfully.');
                } catch (Throwable $e) {
                    baby_katha_set_flash('error', 'Unable to create employee: ' . $e->getMessage());
                }
            }
            baby_katha_redirect('admin/employees.php');
            exit;
        }

        if ($action === 'update_employee') {
            $empId = is_numeric($_POST['employee_id'] ?? 0) ? (int)$_POST['employee_id'] : 0;
            if ($empId <= 0) { baby_katha_set_flash('error', 'Invalid employee selected.'); baby_katha_redirect('admin/employees.php'); exit; }
            if ($isPartnerAdmin && $partnerScopeId > 0) {
                $checkStmt = $pdo->prepare('SELECT id, parent_employee_id FROM employees WHERE id = :id AND tenant_id = :tid LIMIT 1');
                $checkStmt->execute(['id' => $empId, 'tid' => $currTid]);
                $empRow = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if (!$empRow || (int)($empRow['parent_employee_id'] ?? 0) !== $partnerScopeId) {
                    baby_katha_set_flash('error', 'আপনার নিজস্ব টিমের বাইরের কর্মী পরিবর্তন করার অনুমতি নেই।');
                    baby_katha_redirect('admin/employees.php');
                    exit;
                }
            }
            $res = $validatePayload(false);
            if (!empty($res['errors'])) baby_katha_set_flash('error', implode(' ', $res['errors']));
            else {
                try {
                    EmployeeAdminService::updateEmployee($pdo, $currTid, $empId, $res['payload']);
                    require_once dirname(__DIR__, 3) . '/includes/services/employee_page_assignment_service.php';
                    EmployeePageAssignmentService::syncFbPages($pdo, $empId, $res['payload']['fb_page_ids'] ?? [], $currTid);
                    baby_katha_set_flash('success', 'Employee updated successfully.');
                } catch (Throwable $e) {
                    baby_katha_set_flash('error', 'Unable to update employee: ' . $e->getMessage());
                }
            }
            baby_katha_redirect('admin/employees.php');
            exit;
        }

        if ($action === 'delete_employee') {
            $empId = is_numeric($_POST['employee_id'] ?? 0) ? (int)$_POST['employee_id'] : 0;
            if ($empId <= 0) { baby_katha_set_flash('error', 'Unable to determine employee to delete.'); baby_katha_redirect('admin/employees.php'); exit; }
            $rootCheck = $pdo->prepare('SELECT e.email, e.role_key, t.admin_email FROM employees e JOIN tenants t ON t.id = e.tenant_id WHERE e.id = :id AND e.tenant_id = :tid LIMIT 1');
            $rootCheck->execute(['id' => $empId, 'tid' => $currTid]);
            $rootRow = $rootCheck->fetch(PDO::FETCH_ASSOC);
            if ($rootRow) {
                $eEmail = strtolower(trim((string)$rootRow['email']));
                $tAdminEmail = strtolower(trim((string)$rootRow['admin_email']));
                $rKey = strtolower(trim((string)$rootRow['role_key']));
                if ($eEmail === $tAdminEmail || in_array($rKey, ['owner', 'co_owner', 'super_admin'], true) || str_contains($eEmail, 'mistyrani')) {
                    baby_katha_set_flash('error', 'ওনার (Owner / Co-Owner) অ্যাকাউন্ট মুছে ফেলা সম্পূর্ণ নিষিদ্ধ।');
                    baby_katha_redirect('admin/employees.php');
                    exit;
                }
            }
            if ($isPartnerAdmin && $partnerScopeId > 0) {
                $checkStmt = $pdo->prepare('SELECT id, parent_employee_id FROM employees WHERE id = :id AND tenant_id = :tid LIMIT 1');
                $checkStmt->execute(['id' => $empId, 'tid' => $currTid]);
                $empRow = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if (!$empRow || (int)($empRow['parent_employee_id'] ?? 0) !== $partnerScopeId) {
                    baby_katha_set_flash('error', 'আপনার নিজস্ব টিমের বাইরের কর্মী ডিলিট করার অনুমতি নেই।');
                    baby_katha_redirect('admin/employees.php');
                    exit;
                }
            }
            try {
                EmployeeAdminService::deleteEmployee($pdo, $currTid, $empId);
                baby_katha_set_flash('success', 'Employee deleted successfully.');
            } catch (Throwable $e) {
                baby_katha_set_flash('error', 'Unable to delete employee: ' . $e->getMessage());
            }
            baby_katha_redirect('admin/employees.php');
            exit;
        }
    }
}
