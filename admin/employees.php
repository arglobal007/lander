<?php
declare(strict_types=1);

/**
 * Staff & Roles Hub Controller (Admin)
 * FAANG-Grade Modular Controller: Orchestrates staff management, permissions, and KPI analytics.
 * Strictly < 140 lines (FAANG Modular Rule 3).
 *
 * @version 3.384.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/employee_admin_service.php';
require_once __DIR__ . '/includes/services/employee_action_handler.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$currTid = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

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

// Handle AJAX & POST Mutations
EmployeeActionHandler::handle($pdo, $currTid, $employeesCsrfToken, $employeeRoleOptions);

// Data Hydration
$landingPages = EmployeeAdminService::getLandingPages($pdo, $currTid);
$employees = EmployeeAdminService::getEmployeesList($pdo, $currTid);
$employees_performance = EmployeeAdminService::getEmployeesPerformance($pdo, $currTid);

$rawSuccess = baby_katha_get_flash('success');
$successMessage = is_array($rawSuccess) ? implode(' ', array_filter($rawSuccess, 'is_string')) : (string)($rawSuccess ?? '');
$rawError = baby_katha_get_flash('error');
$errorMessage = is_array($rawError) ? implode(' ', array_filter($rawError, 'is_string')) : (string)($rawError ?? '');

function lander_format_role_label(string $role, array $options): string {
    return $options[$role] ?? ucwords(str_replace('_', ' ', $role));
}

function lander_format_datetime(?string $val): string {
    if (!$val) return '';
    $t = strtotime($val);
    return $t ? date('M j, Y g:i A', $t) : $val;
}

$empLoginUrl = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'khajurabazar.store') . '/employee/login.php';

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-6 space-y-6">
    <!-- Component 1: Performance Table -->
    <?php require_once __DIR__ . '/includes/components/employees/employee_performance_table.php'; ?>

    <!-- Action Header -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Employee Access Control</h1>
            <p class="text-sm text-gray-600">Manage Order Managers and control which landing pages they can monitor.</p>
        </div>
        <div class="flex gap-3">
            <a href="switch_employee.php" target="_blank" class="inline-flex items-center justify-center rounded-lg bg-gradient-to-r from-amber-500 to-orange-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:from-amber-600 hover:to-orange-700 active:scale-95" title="পাসওয়ার্ড ছাড়াই এমপ্লয়ি ড্যাশবোর্ডে সুইচ করুন">
                <i class="fa-solid fa-crown mr-2 text-xs text-yellow-200"></i> এমপ্লয়ি পোর্টাল সুইচার
            </a>
            <button id="addEmployeeBtn" type="button" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 cursor-pointer">
                <i class="fa-solid fa-user-plus mr-2 text-xs"></i> Add New Employee
            </button>
        </div>
    </div>

    <!-- Employee Portal Quick Access Bar -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 rounded-xl border border-indigo-100 bg-gradient-to-r from-indigo-50/80 via-white to-blue-50/80 p-3.5 text-xs shadow-sm">
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-sm">
                <i class="fa-solid fa-key text-xs"></i>
            </span>
            <div>
                <span class="font-bold text-slate-800">এমপ্লয়ি লগইন লিঙ্ক:</span>
                <a href="<?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="ml-1 font-mono font-semibold text-indigo-600 hover:underline"><?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="navigator.clipboard.writeText('<?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?>').then(() => { const oldHtml = this.innerHTML; this.innerHTML = '<i class=\'fa-solid fa-check mr-1\'></i> কপি হয়েছে!'; setTimeout(() => this.innerHTML = oldHtml, 2000); })" class="inline-flex items-center rounded-lg border border-indigo-200 bg-white px-3 py-1.5 font-bold text-indigo-700 shadow-sm transition hover:bg-indigo-50 active:scale-95 cursor-pointer">
                <i class="fa-regular fa-copy mr-1"></i> কপি লিঙ্ক
            </button>
            <a href="<?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 font-bold text-white shadow-sm transition hover:bg-indigo-700 active:scale-95">
                <i class="fa-solid fa-arrow-up-right-from-square mr-1 text-[10px]"></i> ওপেন
            </a>
        </div>
    </div>

    <?php if ($successMessage !== ''): ?>
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <!-- Component 2: Access Table -->
    <?php require_once __DIR__ . '/includes/components/employees/employee_access_table.php'; ?>
</div>

<!-- Component 3: Modals -->
<?php require_once __DIR__ . '/includes/components/employees/employee_modals.php'; ?>

<script src="assets/js/modules/admin_employees_dashboard_drawer.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/admin_employees_dashboard_drawer.js') ?: time() ?>"></script>
<script src="assets/js/admin_employees.js?v=<?= filemtime(__DIR__ . '/assets/js/admin_employees.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
