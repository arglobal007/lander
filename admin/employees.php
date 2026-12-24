<?php
declare(strict_types=1);

/**
 * Staff & Roles Hub Controller (Admin)
 * FAANG-Grade Modular Controller: Orchestrates staff management, permissions, and KPI analytics.
 * Strictly < 140 lines (FAANG Modular Rule 3).
 *
 * @version 3.525.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/employee_admin_service.php';
require_once __DIR__ . '/includes/services/employee_action_handler.php';
require_once __DIR__ . '/../includes/services/employee_page_assignment_service.php';
require_once __DIR__ . '/../includes/services/branch_service.php';
require_once __DIR__ . '/../includes/services/partner_finance_schema.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
PartnerFinanceSchema::ensure($pdo);
$currTid = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$availableBranches = BranchService::getAllBranches($pdo, $currTid);

$employeeRoleOptions = [
    'partner_admin'     => '🏢 Branch Manager (ব্রাঞ্চ ম্যানেজার • ৫০% শেয়ার)',
    'owner'             => '👑 Co-Owner (ওনার / Full Access)',
    'admin'             => '🏢 General Manager (জেনারেল ম্যানেজার / এডমিন)',
    'warehouse_manager' => '🏬 Warehouse Manager (গোডাউন ইনচার্জ / ইনভেন্টরি)',
    'cashier'           => '💰 Cashier / Accountant (ক্যাশিয়ার / হিসাবরক্ষক)',
    'order_manager'     => '📞 Order Manager (অর্ডার কনফার্মেশন টিম)',
    'fulfillment_lead'  => '🚚 Fulfillment Lead (প্যাকিং ও কুরিয়ার ডিসপ্যাচ)',
    'customer_support'  => '🎧 Customer Support (কাস্টমার কেয়ার ও হেল্পডেস্ক)',
    'viewer'            => '👁️ Read-Only Viewer (ভিউয়ার / নিরীক্ষক)',
];

if (empty($_SESSION['admin_employees_csrf'])) {
    $_SESSION['admin_employees_csrf'] = bin2hex(random_bytes(32));
}
$employeesCsrfToken = $_SESSION['admin_employees_csrf'];

// Handle AJAX & POST Mutations
EmployeeActionHandler::handle($pdo, $currTid, $employeesCsrfToken, $employeeRoleOptions);

$currentAdmin = baby_katha_current_admin() ?? [];
$isPartnerUser = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
$partnerScopeId = $isPartnerUser ? (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']) : null;

// Data Hydration
$landingPages = EmployeeAdminService::getLandingPages($pdo, $currTid);
$availableFbPages = EmployeePageAssignmentService::getAvailableFbPages($pdo, $currTid);
$availableProducts = EmployeeAdminService::getProductsList($pdo, $currTid);
$employees = EmployeeAdminService::getEmployeesList($pdo, $currTid, $partnerScopeId);
$employees_performance = EmployeeAdminService::getEmployeesPerformance($pdo, $currTid);
if ($isPartnerUser && $partnerScopeId > 0) {
    require_once __DIR__ . '/../includes/services/branch_staff_service.php';
    $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerScopeId);
    $allowedIds = array_merge([$partnerScopeId], array_map(static fn($s) => (int)$s['id'], $subStaff));
    $employees_performance = array_values(array_filter($employees_performance, static fn($p) => in_array((int)$p['employee_id'], $allowedIds, true)));
    $partnerFbPageIds = EmployeePageAssignmentService::getAssignedFbPageIds($pdo, $partnerScopeId);
    if (!empty($partnerFbPageIds)) {
        $availableFbPages = array_values(array_filter($availableFbPages, static fn($p) => in_array((int)$p['id'], $partnerFbPageIds, true)));
    }
}

$formatFlash = static function(mixed $raw): string {
    if (!$raw) return '';
    if (is_string($raw)) return $raw;
    if (is_array($raw)) {
        $msgs = [];
        foreach ($raw as $item) {
            if (is_string($item)) $msgs[] = $item;
            elseif (is_array($item) && !empty($item['message'])) $msgs[] = (string)$item['message'];
        }
        return implode(' ', $msgs);
    }
    return '';
};
$successMessage = $formatFlash(baby_katha_get_flash('success'));
$errorMessage = $formatFlash(baby_katha_get_flash('error'));

function lander_format_role_label(string $role, array $options): string {
    return $options[$role] ?? ucwords(str_replace('_', ' ', $role));
}

function lander_format_datetime(?string $val): string {
    if (!$val) return '';
    $t = strtotime($val);
    return $t ? date('M j, Y g:i A', $t) : $val;
}

$empLoginUrl = (function_exists('baby_katha_tenant_base_url') ? baby_katha_tenant_base_url() : (((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'))) . '/employee/login.php';

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
    <!-- Component 1: Performance Table -->
    <?php require_once __DIR__ . '/includes/components/employees/employee_performance_table.php'; ?>

    <!-- Action Header Banner -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between bg-white p-5 md:p-6 rounded-2xl border border-orange-200 shadow-sm text-slate-900">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($projectName) ?>
                </span>
                <span class="text-xs text-slate-500 font-medium">| Staff & Access Control</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">টিম ও পারমিশন কন্ট্রোল</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">অর্ডার ম্যানেজারদের পারফরম্যান্স পর্যবেক্ষণ করুন এবং ল্যান্ডিং পেজ এক্সেস নির্ধারণ করুন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="switch_employee.php" target="_blank" class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 px-4 py-2.5 text-xs font-bold text-white shadow-md transition hover:from-amber-600 hover:to-orange-700 active:scale-95" title="পাসওয়ার্ড ছাড়াই এমপ্লয়ি ড্যাশবোর্ডে সুইচ করুন">
                <i class="fa-solid fa-crown mr-2 text-xs text-yellow-200"></i> এমপ্লয়ি পোর্টাল সুইচার
            </a>
            <button id="addEmployeeBtn" type="button" class="inline-flex items-center justify-center rounded-xl bg-orange-50 border border-orange-200 hover:bg-orange-100 px-4 py-2.5 text-xs font-bold text-orange-800 shadow-sm transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-user-plus mr-2 text-orange-600"></i> নতুন এমপ্লয়ি যুক্ত করুন
            </button>
        </div>
    </div>

    <!-- Employee Portal Quick Access Bar -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 rounded-xl border border-stone-200 bg-white p-3.5 text-xs shadow-sm">
        <div class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-sm">
                <i class="fa-solid fa-key text-xs"></i>
            </span>
            <div class="min-w-0">
                <div class="font-bold text-slate-800">এমপ্লয়ি লগইন লিঙ্ক:</div>
                <a href="<?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="font-mono text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline truncate block"><?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="window.copyToClipboard('<?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?>', this, event);" class="inline-flex items-center rounded-lg border border-stone-200 bg-stone-50 px-3 py-1.5 font-bold text-slate-700 shadow-xs transition hover:bg-stone-100 active:scale-95 cursor-pointer">
                <i class="fa-regular fa-copy mr-1 text-amber-600"></i> কপি লিঙ্ক
            </button>
            <a href="<?= htmlspecialchars($empLoginUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="inline-flex items-center rounded-lg bg-orange-600 px-3 py-1.5 font-bold text-white shadow-xs transition hover:bg-orange-700 active:scale-95">
                <i class="fa-solid fa-arrow-up-right-from-square mr-1 text-[10px] text-orange-100"></i> ওপেন
            </a>
        </div>
    </div>

    <?php if ($successMessage !== ''): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-xs"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <!-- Component 2: Access Table -->
    <?php require_once __DIR__ . '/includes/components/employees/employee_access_table.php'; ?>
</div>

<!-- Component 3: Modals -->
<?php require_once __DIR__ . '/includes/components/employees/employee_modals.php'; ?>

<script src="assets/js/modules/admin_employees_dashboard_drawer.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/admin_employees_dashboard_drawer.js') ?: time() ?>"></script>
<script src="assets/js/admin_employees.js?v=<?= filemtime(__DIR__ . '/assets/js/admin_employees.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>