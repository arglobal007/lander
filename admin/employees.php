<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';


baby_katha_require_admin();

$pdo = baby_katha_db();
$employeeRoleOptions = [
    'order_manager' => 'Order Manager',
    'fulfillment_lead' => 'Fulfillment Lead',
    'customer_support' => 'Customer Support',
    'viewer' => 'Read-Only Viewer',
];

if (empty($_SESSION['admin_employees_csrf'])) {
    $_SESSION['admin_employees_csrf'] = bin2hex(random_bytes(32));
}
$employeesCsrfToken = $_SESSION['admin_employees_csrf'];

if (!function_exists('lander_collect_valid_landing_page_ids')) {
    /**
     * Normalize landing page IDs from request data to valid IDs present in the DB.
     *
     * @param PDO   $pdo
     * @param mixed $rawIds
     * @return int[]
     */
    function lander_collect_valid_landing_page_ids(PDO $pdo, $rawIds): array
    {
        if (!is_array($rawIds)) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(array_map(
            static function ($value): int {
                return is_numeric($value) ? (int)$value : 0;
            },
            $rawIds
        ), static function ($value): bool {
            return $value > 0;
        })));

        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id FROM landing_pages WHERE id IN ($placeholders)");
        $stmt->execute($ids);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}

if (!function_exists('lander_sync_employee_landing_pages')) {
    /**
     * Replace all landing-page assignments for an employee in one go.
     *
     * @param PDO   $pdo
     * @param int   $employeeId
     * @param int[] $landingPageIds
     * @return void
     */
    function lander_sync_employee_landing_pages(PDO $pdo, int $employeeId, array $landingPageIds): void
    {
        $deleteStmt = $pdo->prepare('DELETE FROM landing_page_assignments WHERE employee_id = :employee_id');
        $deleteStmt->execute(['employee_id' => $employeeId]);

        if (empty($landingPageIds)) {
            return;
        }

        $insertStmt = $pdo->prepare(
            'INSERT INTO landing_page_assignments (employee_id, landing_page_id) VALUES (:employee_id, :landing_page_id)'
        );
        foreach ($landingPageIds as $landingId) {
            $insertStmt->execute([
                'employee_id' => $employeeId,
                'landing_page_id' => $landingId,
            ]);
        }
    }
}

if (!function_exists('lander_resolve_employee_role_id')) {
    /**
     * Ensure a matching role row exists and return its ID.
     *
     * @param PDO    $pdo
     * @param string $roleKey
     * @param string $roleLabel
     * @return int|null
     */
    function lander_resolve_employee_role_id(PDO $pdo, string $roleKey, string $roleLabel): ?int
    {
        $normalizedKey = trim($roleKey);
        if ($normalizedKey === '') {
            return null;
        }

        $label = $roleLabel !== '' ? $roleLabel : ucwords(str_replace('_', ' ', $normalizedKey));

        $upsertStmt = $pdo->prepare(
            'INSERT INTO employee_roles (role_key, role_name)
             VALUES (:role_key, :role_name)
             ON DUPLICATE KEY UPDATE role_name = VALUES(role_name)'
        );
        $upsertStmt->execute([
            'role_key' => $normalizedKey,
            'role_name' => $label,
        ]);

        $selectStmt = $pdo->prepare('SELECT id FROM employee_roles WHERE role_key = :role_key LIMIT 1');
        $selectStmt->execute(['role_key' => $normalizedKey]);
        $roleId = $selectStmt->fetchColumn();

        return $roleId !== false ? (int)$roleId : null;
    }
}

/**
 * Handle AJAX employee fetch so the modal can pull the latest assignments.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = baby_katha_array_string($_POST, 'action');

    if ($action === 'fetch_employee') {
        header('Content-Type: application/json');
        $employeeIdRaw = $_POST['employee_id'] ?? 0;
        $employeeId = is_numeric($employeeIdRaw) ? (int)$employeeIdRaw : 0;

        if ($employeeId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid employee reference.']);
            exit;
        }

        $employeeStmt = $pdo->prepare(
            'SELECT e.id, e.name, e.email, COALESCE(er.role_key, \'\') AS role
             FROM employees AS e
             LEFT JOIN employee_roles AS er ON er.id = e.role_id
             WHERE e.id = :id
             LIMIT 1'
        );
        $employeeStmt->execute(['id' => $employeeId]);
        $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC);

        if (!$employee) {
            echo json_encode(['success' => false, 'message' => 'Employee not found.']);
            exit;
        }

        $assignStmt = $pdo->prepare('SELECT landing_page_id FROM landing_page_assignments WHERE employee_id = :employee_id');
        $assignStmt->execute(['employee_id' => $employeeId]);
        $landingIds = array_map('intval', $assignStmt->fetchAll(PDO::FETCH_COLUMN));

        echo json_encode([
            'success' => true,
            'employee' => $employee,
            'landing_page_ids' => $landingIds,
        ]);
        exit;
    }

    $csrfProtectedActions = ['create_employee', 'update_employee', 'delete_employee'];
    if (in_array($action, $csrfProtectedActions, true)) {
        $requestToken = baby_katha_array_string($_POST, 'csrf_token');
        if ($requestToken === '' || !hash_equals($employeesCsrfToken, $requestToken)) {
            baby_katha_set_flash('error', 'Your session has expired. Please refresh the page and try again.');
            baby_katha_redirect('admin/employees.php');
            exit;
        }
    }

    /**
     * Shared validation for create/update actions.
     */
    $handleValidation = static function (array $roleOptions, bool $requirePassword) use ($pdo): array {
        $errors = [];
        $name = baby_katha_array_string($_POST, 'name');
        $emailInput = baby_katha_array_string($_POST, 'email');
        $role = baby_katha_array_string($_POST, 'role');
        $password = baby_katha_array_string($_POST, 'password', '');
        $landingPageIds = lander_collect_valid_landing_page_ids($pdo, $_POST['landing_pages'] ?? []);

        if ($name === '') {
            $errors[] = 'Name is required.';
        }

        $email = strtolower($emailInput);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }

        $roleId = null;
        if (!array_key_exists($role, $roleOptions)) {
            $errors[] = 'Please choose a valid role.';
        } else {
            try {
                $roleId = lander_resolve_employee_role_id($pdo, $role, $roleOptions[$role]);
                if ($roleId === null) {
                    $errors[] = 'Unable to assign the selected role. Please try again.';
                }
            } catch (Throwable $exception) {
                if (APP_LOG_DEBUG) {
                    error_log('[admin/employees.php] Role sync failed: ' . $exception->getMessage());
                }
                $errors[] = 'Unable to assign the selected role. Please try again.';
            }
        }

        $passwordHash = null;
        if ($requirePassword) {
            if ($password === '' || strlen($password) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            }
        }

        return [
            'errors' => $errors,
            'payload' => [
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'role_id' => $roleId,
                'password_hash' => $passwordHash,
                'landing_page_ids' => $landingPageIds,
            ],
        ];
    };

    if ($action === 'create_employee') {
        $result = $handleValidation($employeeRoleOptions, true);
        if (!empty($result['errors'])) {
            baby_katha_set_flash('error', implode(' ', $result['errors']));
            baby_katha_redirect('admin/employees.php');
            exit;
        }

        $payload = $result['payload'];

        try {
            $pdo->beginTransaction();

            $uniqueStmt = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE email = :email');
            $uniqueStmt->execute(['email' => $payload['email']]);
            if ((int)$uniqueStmt->fetchColumn() > 0) {
                throw new RuntimeException('Another employee already uses that email address.');
            }

            $insertStmt = $pdo->prepare(
                'INSERT INTO employees (name, email, password_hash, role_id)
                 VALUES (:name, :email, :password_hash, :role_id)'
            );
            $insertStmt->execute([
                'name' => $payload['name'],
                'email' => $payload['email'],
                'password_hash' => $payload['password_hash'],
                'role_id' => $payload['role_id'],
            ]);

            $employeeId = (int)$pdo->lastInsertId();
            lander_sync_employee_landing_pages($pdo, $employeeId, $payload['landing_page_ids']);

            $pdo->commit();
            baby_katha_set_flash('success', 'Employee added successfully.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            baby_katha_set_flash('error', 'Unable to create employee: ' . $e->getMessage());
        }

        baby_katha_redirect('admin/employees.php');
        exit;
    }

    if ($action === 'update_employee') {
        $employeeIdRaw = $_POST['employee_id'] ?? 0;
        $employeeId = is_numeric($employeeIdRaw) ? (int)$employeeIdRaw : 0;

        if ($employeeId <= 0) {
            baby_katha_set_flash('error', 'Invalid employee selected for update.');
            baby_katha_redirect('admin/employees.php');
            exit;
        }

        $result = $handleValidation($employeeRoleOptions, false);
        if (!empty($result['errors'])) {
            baby_katha_set_flash('error', implode(' ', $result['errors']));
            baby_katha_redirect('admin/employees.php');
            exit;
        }

        $payload = $result['payload'];

        try {
            $pdo->beginTransaction();

            $uniqueStmt = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE email = :email AND id <> :id');
            $uniqueStmt->execute([
                'email' => $payload['email'],
                'id' => $employeeId,
            ]);
            if ((int)$uniqueStmt->fetchColumn() > 0) {
                throw new RuntimeException('Another employee already uses that email address.');
            }

            $updateStmt = $pdo->prepare(
                'UPDATE employees
                 SET name = :name,
                     email = :email,
                     role_id = :role_id
                 WHERE id = :id'
            );
            $updateStmt->execute([
                'name' => $payload['name'],
                'email' => $payload['email'],
                'role_id' => $payload['role_id'],
                'id' => $employeeId,
            ]);

            lander_sync_employee_landing_pages($pdo, $employeeId, $payload['landing_page_ids']);

            $pdo->commit();
            baby_katha_set_flash('success', 'Employee updated successfully.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            baby_katha_set_flash('error', 'Unable to update employee: ' . $e->getMessage());
        }

        baby_katha_redirect('admin/employees.php');
        exit;
    }

    if ($action === 'delete_employee') {
        $employeeIdRaw = $_POST['employee_id'] ?? 0;
        $employeeId = is_numeric($employeeIdRaw) ? (int)$employeeIdRaw : 0;

        if ($employeeId <= 0) {
            baby_katha_set_flash('error', 'Unable to determine which employee to delete.');
            baby_katha_redirect('admin/employees.php');
            exit;
        }

        try {
            $pdo->beginTransaction();
            $removeAssignments = $pdo->prepare('DELETE FROM landing_page_assignments WHERE employee_id = :employee_id');
            $removeAssignments->execute(['employee_id' => $employeeId]);

            $deleteStmt = $pdo->prepare('DELETE FROM employees WHERE id = :id');
            $deleteStmt->execute(['id' => $employeeId]);

            $pdo->commit();
            baby_katha_set_flash('success', 'Employee deleted successfully.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            baby_katha_set_flash('error', 'Unable to delete employee: ' . $e->getMessage());
        }

        baby_katha_redirect('admin/employees.php');
        exit;
    }
}

$landingPages = [];
try {
    $landingStmt = $pdo->query(
        "SELECT id, COALESCE(NULLIF(title, ''), filename) AS title, filename
         FROM landing_pages
         ORDER BY title ASC"
    );
    $landingPages = $landingStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $landingPages = [];
}

$employees = [];
try {
    $accessSql = <<<SQL
SELECT
    e.id,
    e.name,
    e.email,
    e.created_at,
    COALESCE(er.role_key, '') AS role,
    COALESCE(lp_summary.landing_page_titles, '') AS landing_page_titles
FROM employees AS e
LEFT JOIN employee_roles AS er ON er.id = e.role_id
LEFT JOIN (
    SELECT
        lpa.employee_id,
        GROUP_CONCAT(
            DISTINCT COALESCE(NULLIF(lp.title, ''), lp.filename)
            ORDER BY COALESCE(NULLIF(lp.title, ''), lp.filename)
            SEPARATOR '||'
        ) AS landing_page_titles
    FROM landing_page_assignments AS lpa
    INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
    GROUP BY lpa.employee_id
) AS lp_summary ON lp_summary.employee_id = e.id
ORDER BY e.created_at DESC
SQL;
    $employeeStmt = $pdo->query($accessSql);
    $rawEmployees = $employeeStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rawEmployees as $employeeRow) {
        $titles = [];
        $rawTitles = (string)($employeeRow['landing_page_titles'] ?? '');
        if ($rawTitles !== '') {
            $titles = array_values(array_filter(array_map(
                static function (string $title): string {
                    return trim($title);
                },
                explode('||', $rawTitles)
            ), static function (string $title): bool {
                return $title !== '';
            }));
        }

        $employees[] = [
            'id' => (int)$employeeRow['id'],
            'name' => $employeeRow['name'],
            'email' => $employeeRow['email'],
            'role' => $employeeRow['role'],
            'created_at' => $employeeRow['created_at'],
            'landing_pages' => array_map(
                static function (string $title): array {
                    return ['title' => $title];
                },
                $titles
            ),
        ];
    }
} catch (Throwable $e) {
    $employees = [];
}

$employees_performance = [];
try {
    // Aggregate KPI metrics for the Employee Performance Hub table.
    $performanceSql = <<<SQL
SELECT
    e.id AS employee_id,
    e.name AS employee_name,
    e.email AS employee_email,
    COUNT(DISTINCT lp.id) AS assigned_pages_count,
    COALESCE(SUM(CASE WHEN o.created_at >= CURDATE() AND o.created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY) THEN 1 ELSE 0 END), 0) AS total_orders_today,
    COALESCE(SUM(CASE WHEN o.created_at >= CURDATE() AND o.created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND o.status = 'Confirmed' THEN 1 ELSE 0 END), 0) AS confirmed_orders_today,
    COALESCE(SUM(CASE WHEN o.status = 'Pending' THEN 1 ELSE 0 END), 0) AS total_pending
FROM employees AS e
LEFT JOIN landing_page_assignments AS lpa ON lpa.employee_id = e.id
LEFT JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
LEFT JOIN orders AS o
    ON (
        o.source_landing_page_id = lp.id
        OR (o.source_landing_page_id IS NULL AND o.source_filename = lp.filename)
    )
GROUP BY e.id, e.name, e.email
ORDER BY e.name ASC
SQL;
    $performanceStmt = $pdo->query($performanceSql);
    $employees_performance = array_map(
        static function (array $row): array {
            return [
                'employee_id' => (int)$row['employee_id'],
                'employee_name' => $row['employee_name'],
                'employee_email' => $row['employee_email'],
                'assigned_pages_count' => (int)$row['assigned_pages_count'],
                'total_orders_today' => (int)$row['total_orders_today'],
                'confirmed_orders_today' => (int)$row['confirmed_orders_today'],
                'total_pending' => (int)$row['total_pending'],
            ];
        },
        $performanceStmt->fetchAll(PDO::FETCH_ASSOC) ?: []
    );
} catch (Throwable $e) {
    $employees_performance = [];
}

$normalizeFlashMessage = static function ($value): string {
    if ($value === null) {
        return '';
    }
    if (is_array($value)) {
        $merged = array_filter(array_map(
            static function ($entry): string {
                return is_scalar($entry) ? (string)$entry : '';
            },
            $value
        ), static function (string $entry): bool {
            return $entry !== '';
        });

        return $merged ? implode(' ', $merged) : '';
    }

    return is_scalar($value) ? (string)$value : '';
};

$successMessage = $normalizeFlashMessage(baby_katha_get_flash('success'));
$errorMessage = $normalizeFlashMessage(baby_katha_get_flash('error'));

include __DIR__ . '/includes/header.php';

function lander_format_role_label(string $role, array $options): string
{
    return $options[$role] ?? ucwords(str_replace('_', ' ', $role));
}

function lander_format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : $value;
}
?>

<div class="p-6 space-y-6">
    <section class="rounded-2xl bg-white shadow">
        <div class="flex flex-col gap-2 border-b border-gray-100 p-6 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Employee Performance Hub</h2>
                <p class="text-sm text-gray-600">Track daily KPIs across every assigned landing page.</p>
            </div>
            <div class="text-xs font-medium uppercase tracking-wide text-gray-400">
                Metrics refresh on page load
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Employee Name</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Assigned Pages</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Today's Orders</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Confirmed Today</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Pending</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($employees_performance)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                            No performance data available yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($employees_performance as $performanceRow): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <div class="font-semibold"><?php echo htmlspecialchars($performanceRow['employee_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($performanceRow['employee_email'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <?php echo number_format((int)$performanceRow['assigned_pages_count']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <?php echo number_format((int)$performanceRow['total_orders_today']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <?php echo number_format((int)$performanceRow['confirmed_orders_today']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <?php echo number_format((int)$performanceRow['total_pending']); ?>
                            </td>
                            <td class="px-6 py-4 text-right text-sm">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <button
                                        type="button"
                                        class="view-dashboard-btn inline-flex items-center rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50"
                                        data-employee-id="<?php echo (int)$performanceRow['employee_id']; ?>"
                                        data-employee-name="<?php echo htmlspecialchars($performanceRow['employee_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-employee-email="<?php echo htmlspecialchars($performanceRow['employee_email'], ENT_QUOTES, 'UTF-8'); ?>">
                                        View Dashboard
                                    </button>
                                    <a
                                        href="edit_employee.php?id=<?php echo (int)$performanceRow['employee_id']; ?>"
                                        class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-500">
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Employee Access Control</h1>
            <p class="text-sm text-gray-600">Manage Order Managers and control which landing pages they can monitor.</p>
        </div>
        <div class="flex gap-3">
            <button id="addEmployeeBtn"
                    type="button"
                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <i class="fa-solid fa-user-plus mr-2 text-xs"></i>
                Add New Employee
            </button>
        </div>
    </div>

    <?php if ($successMessage): ?>
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="rounded-2xl bg-white shadow">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Employee</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Contact</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Role</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Landing Pages</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($employees)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">
                            No employees found yet. Use the "Add New Employee" button to get started.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($employees as $employee): ?>
                        <?php
                        $landingBadges = $employee['landing_pages'] ?? [];
                        $displayBadges = array_slice($landingBadges, 0, 3);
                        $remainingCount = max(count($landingBadges) - count($displayBadges), 0);
                        ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <div class="font-semibold"><?php echo htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-xs text-gray-500">Created <?php echo htmlspecialchars(lander_format_datetime($employee['created_at']), ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="text-gray-700"><?php echo htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                                    <?php echo htmlspecialchars(lander_format_role_label($employee['role'], $employeeRoleOptions), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <?php if (empty($landingBadges)): ?>
                                    <span class="text-xs text-gray-400">No landing pages</span>
                                <?php else: ?>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($displayBadges as $badge): ?>
                                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                <?php echo htmlspecialchars($badge['title'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        <?php endforeach; ?>
                                        <?php if ($remainingCount > 0): ?>
                                            <span class="inline-flex items-center rounded-full bg-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-600">
                                                +<?php echo (int)$remainingCount; ?> more
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right text-sm">
                                <div class="inline-flex gap-3">
                                    <button
                                        type="button"
                                        class="edit-employee-btn text-indigo-600 hover:text-indigo-800 font-semibold"
                                        data-id="<?php echo (int)$employee['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-email="<?php echo htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-role="<?php echo htmlspecialchars($employee['role'], ENT_QUOTES, 'UTF-8'); ?>">
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="delete-employee-btn text-red-600 hover:text-red-800 font-semibold"
                                        data-id="<?php echo (int)$employee['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="employeeDashboardModal" class="fixed inset-0 z-50 hidden items-stretch justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/70" data-dashboard-overlay="true"></div>
    <div class="relative mx-auto flex h-full w-full max-w-6xl flex-col overflow-hidden rounded-none bg-white shadow-2xl md:rounded-2xl">
        <div class="flex items-start justify-between border-b border-gray-100 px-6 py-4">
            <div>
                <h2 id="employeeDashboardTitle" class="text-xl font-semibold text-gray-900">Employee Dashboard</h2>
                <p id="employeeDashboardSubtitle" class="text-sm text-gray-500">Select an employee to load their dashboard.</p>
            </div>
            <button type="button" class="dashboard-modal-close rounded-full p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700">
                <span class="sr-only">Close dashboard modal</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div id="employeeDashboardContent" class="flex-1 overflow-y-auto bg-gray-50 p-6 text-sm text-gray-500">
            Select an employee to load their dashboard.
        </div>
    </div>
</div>

<div id="employeeModal" class="fixed inset-0 z-40 hidden items-center justify-center">
    <div class="absolute inset-0 bg-gray-900/60"></div>
    <div class="relative w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-start justify-between">
            <div>
                <h2 id="employeeModalTitle" class="text-xl font-semibold text-gray-900">Add New Employee</h2>
                <p class="text-sm text-gray-500">Employees can only view orders from the landing pages you assign.</p>
            </div>
            <button type="button" class="modal-close text-gray-400 hover:text-gray-600">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="employeeForm" method="POST" class="mt-6 space-y-4">
            <input type="hidden" name="action" id="employeeActionField" value="create_employee">
            <input type="hidden" name="employee_id" id="employeeIdField" value="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($employeesCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="employeeName" class="text-sm font-medium text-gray-700">Full Name</label>
                    <input id="employeeName"
                           name="name"
                           type="text"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="employeeEmail" class="text-sm font-medium text-gray-700">Email</label>
                    <input id="employeeEmail"
                           name="email"
                           type="email"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="employeeRole" class="text-sm font-medium text-gray-700">Role</label>
                    <select id="employeeRole"
                            name="role"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Select a role</option>
                        <?php foreach ($employeeRoleOptions as $roleKey => $roleLabel): ?>
                            <option value="<?php echo htmlspecialchars($roleKey, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="passwordFieldGroup">
                    <label for="employeePassword" class="text-sm font-medium text-gray-700">Password</label>
                    <input id="employeePassword"
                           name="password"
                           type="password"
                           minlength="8"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                           placeholder="Min 8 characters">
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <label for="landingPagesSelect" class="text-sm font-medium text-gray-700">Landing Page Access</label>
                    <span class="text-xs text-gray-400"><?php echo count($landingPages); ?> available</span>
                </div>
                <select id="landingPagesSelect"
                        name="landing_pages[]"
                        multiple
                        class="mt-1 w-full rounded-lg border border-gray-300"
                        <?php echo empty($landingPages) ? 'disabled' : ''; ?>>
                    <?php foreach ($landingPages as $page): ?>
                        <option value="<?php echo (int)$page['id']; ?>">
                            <?php echo htmlspecialchars($page['title'] . ' (' . $page['filename'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($landingPages)): ?>
                    <p class="mt-2 text-xs text-red-600">No landing pages found. Create landing pages before assigning them.</p>
                <?php else: ?>
                    <p class="mt-2 text-xs text-gray-500">Hold Ctrl/Cmd to select multiple entries. Assigned pages determine which orders appear in the employee dashboard.</p>
                <?php endif; ?>
            </div>
            <div class="flex items-center justify-end gap-3 pt-4">
                <button type="button" class="modal-close rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Save
                </button>
            </div>
        </form>
    </div>
</div>

<div id="deleteModal" class="fixed inset-0 z-40 hidden items-center justify-center">
    <div class="absolute inset-0 bg-gray-900/60"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Remove Employee</h2>
                <p class="text-sm text-gray-500">This action immediately revokes access to the employee portal.</p>
            </div>
            <button type="button" class="delete-modal-close text-gray-400 hover:text-gray-600">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            Are you sure you want to delete <span id="deleteEmployeeName" class="font-semibold"></span>?
        </div>
        <form id="deleteEmployeeForm" method="POST" class="mt-6 space-y-4">
            <input type="hidden" name="action" value="delete_employee">
            <input type="hidden" name="employee_id" id="deleteEmployeeIdField" value="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($employeesCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="flex items-center justify-end gap-3">
                <button type="button" class="delete-modal-close rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                    Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const employeeModal = document.getElementById('employeeModal');
    const employeeForm = document.getElementById('employeeForm');
    const employeeModalTitle = document.getElementById('employeeModalTitle');
    const employeeActionField = document.getElementById('employeeActionField');
    const employeeIdField = document.getElementById('employeeIdField');
    const passwordFieldGroup = document.getElementById('passwordFieldGroup');
    const passwordInput = document.getElementById('employeePassword');
    const landingPagesSelect = document.getElementById('landingPagesSelect');
    const addEmployeeBtn = document.getElementById('addEmployeeBtn');
    const deleteModal = document.getElementById('deleteModal');
    const deleteEmployeeName = document.getElementById('deleteEmployeeName');
    const deleteEmployeeIdField = document.getElementById('deleteEmployeeIdField');
    const deleteEmployeeForm = document.getElementById('deleteEmployeeForm');
    const employeeDashboardModal = document.getElementById('employeeDashboardModal');
    const employeeDashboardContent = document.getElementById('employeeDashboardContent');
    const employeeDashboardTitle = document.getElementById('employeeDashboardTitle');
    const employeeDashboardSubtitle = document.getElementById('employeeDashboardSubtitle');
    const employeeDashboardOverlay = employeeDashboardModal?.querySelector('[data-dashboard-overlay]') ?? null;
    const viewDashboardButtons = document.querySelectorAll('.view-dashboard-btn');

    let landingSelectInstance = null;
    let activeDashboardRequestId = 0;
    const defaultDashboardSubtitle = 'Select an employee to load their dashboard.';

    if (landingPagesSelect && typeof TomSelect !== 'undefined') {
        landingSelectInstance = new TomSelect(landingPagesSelect, {
            plugins: ['remove_button'],
            persist: false,
            placeholder: 'Select landing pages',
            valueField: 'value',
            labelField: 'text',
            searchField: ['text'],
        });
    }

    const closeModal = (modal) => {
        if (!modal) {
            return;
        }
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    };

    const openModal = (modal) => {
        if (!modal) {
            return;
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    };

    const resetEmployeeForm = () => {
        employeeForm.reset();
        if (landingSelectInstance) {
            landingSelectInstance.clear();
        }
    };

    const resetDashboardModal = () => {
        activeDashboardRequestId = 0;
        if (employeeDashboardTitle) {
            employeeDashboardTitle.textContent = 'Employee Dashboard';
        }
        if (employeeDashboardSubtitle) {
            employeeDashboardSubtitle.textContent = defaultDashboardSubtitle;
        }
        if (employeeDashboardContent) {
            employeeDashboardContent.innerHTML = `<div class="p-6 text-sm text-gray-500">${defaultDashboardSubtitle}</div>`;
        }
    };

    const openDashboardModal = () => {
        openModal(employeeDashboardModal);
    };

    const closeDashboardModal = () => {
        closeModal(employeeDashboardModal);
        resetDashboardModal();
    };

    resetDashboardModal();

    const openCreateModal = () => {
        resetEmployeeForm();
        employeeModalTitle.textContent = 'Add New Employee';
        employeeActionField.value = 'create_employee';
        employeeIdField.value = '';
        passwordFieldGroup.classList.remove('hidden');
        passwordInput.required = true;
        passwordInput.disabled = false;
        openModal(employeeModal);
        document.getElementById('employeeName')?.focus();
    };

    const openEditModal = (button) => {
        resetEmployeeForm();
        employeeModalTitle.textContent = 'Edit Employee';
        employeeActionField.value = 'update_employee';
        passwordFieldGroup.classList.add('hidden');
        passwordInput.required = false;
        passwordInput.disabled = true;

        employeeIdField.value = button.dataset.id || '';
        document.getElementById('employeeName').value = button.dataset.name || '';
        document.getElementById('employeeEmail').value = button.dataset.email || '';
        document.getElementById('employeeRole').value = button.dataset.role || '';

        openModal(employeeModal);

        const formData = new FormData();
        formData.append('action', 'fetch_employee');
        formData.append('employee_id', button.dataset.id || '');

        fetch('employees.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
        })
            .then((response) => response.json())
            .then((payload) => {
                if (!payload.success || !landingSelectInstance) {
                    return;
                }
                const values = (payload.landing_page_ids || []).map((id) => id.toString());
                landingSelectInstance.setValue(values, true);
            })
            .catch((error) => {
                console.error('Unable to fetch employee assignments', error);
            });
    };

    const openDeleteModal = (button) => {
        deleteEmployeeIdField.value = button.dataset.id || '';
        deleteEmployeeName.textContent = button.dataset.name || 'this employee';
        openModal(deleteModal);
    };

    viewDashboardButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const employeeId = button.dataset.employeeId;
            if (!employeeId) {
                return;
            }

            const employeeName = button.dataset.employeeName || '';
            const employeeEmail = button.dataset.employeeEmail || '';

            if (employeeDashboardTitle) {
                employeeDashboardTitle.textContent = employeeName
                    ? `Employee Dashboard  ${employeeName}`
                    : 'Employee Dashboard';
            }
            if (employeeDashboardSubtitle) {
                employeeDashboardSubtitle.textContent = employeeEmail || 'Loading dashboard...';
            }
            if (employeeDashboardContent) {
                employeeDashboardContent.innerHTML = '<div class="p-6 text-sm text-gray-500">Loading dashboard...</div>';
            }

            openDashboardModal();

            const params = new URLSearchParams();
            params.append('employee_id', employeeId);
            const requestId = ++activeDashboardRequestId;

            fetch('ajax_get_employee_view.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: params.toString(),
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error('Request failed');
                    }
                    return response.text();
                })
                .then((html) => {
                    if (requestId !== activeDashboardRequestId) {
                        return;
                    }
                    if (employeeDashboardContent) {
                        employeeDashboardContent.innerHTML = html;
                    }
                    if (employeeDashboardSubtitle) {
                        employeeDashboardSubtitle.textContent = employeeEmail || 'Latest orders loaded.';
                    }
                })
                .catch(() => {
                    if (requestId !== activeDashboardRequestId) {
                        return;
                    }
                    if (employeeDashboardContent) {
                        employeeDashboardContent.innerHTML = '<div class="p-6 text-sm text-red-600">Unable to load the dashboard right now. Please try again.</div>';
                    }
                    if (employeeDashboardSubtitle) {
                        employeeDashboardSubtitle.textContent = 'Dashboard unavailable.';
                    }
                });
        });
    });

    document.querySelectorAll('.modal-close').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(employeeModal));
    });
    document.querySelectorAll('.delete-modal-close').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(deleteModal));
    });
    document.querySelectorAll('.dashboard-modal-close').forEach((btn) => {
        btn.addEventListener('click', closeDashboardModal);
    });

    employeeDashboardOverlay?.addEventListener('click', closeDashboardModal);

    if (addEmployeeBtn) {
        addEmployeeBtn.addEventListener('click', openCreateModal);
    }

    document.querySelectorAll('.edit-employee-btn').forEach((button) => {
        button.addEventListener('click', () => openEditModal(button));
    });

    document.querySelectorAll('.delete-employee-btn').forEach((button) => {
        button.addEventListener('click', () => openDeleteModal(button));
    });

    employeeModal?.addEventListener('click', (event) => {
        if (event.target === employeeModal) {
            closeModal(employeeModal);
        }
    });

    deleteModal?.addEventListener('click', (event) => {
        if (event.target === deleteModal) {
            closeModal(deleteModal);
        }
    });

    employeeDashboardModal?.addEventListener('click', (event) => {
        if (event.target === employeeDashboardModal) {
            closeDashboardModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeModal(employeeModal);
            closeModal(deleteModal);
            closeDashboardModal();
        }
    });

    deleteEmployeeForm?.addEventListener('submit', () => {
        const submitButton = deleteEmployeeForm.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
        }
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>






