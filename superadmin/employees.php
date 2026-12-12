<?php
declare(strict_types=1);

/**
 * Superadmin Staff & Employee Command Hub (God Mode)
 * Monitor all employees across stores & perform 1-click stealth impersonation.
 * 
 * @version 1.1.0
 * Line limit: < 200 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/tenant_service.php';

superadmin_require();
$pdo = baby_katha_db();
TenantService::ensureSchema($pdo);

$flashMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('superadmin_require_csrf')) {
        superadmin_require_csrf();
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'delete_employee') {
        $empId = (int)($_POST['employee_id'] ?? 0);
        if ($empId > 0) {
            $pdo->prepare("DELETE FROM `landing_page_assignments` WHERE `employee_id` = ?")->execute([$empId]);
            $pdo->prepare("DELETE FROM `employees` WHERE `id` = ?")->execute([$empId]);
            $flashMsg = "স্টাফ অ্যাকাউন্ট ও তার অ্যাসাইনমেন্ট সফলভাবে ডিলিট করা হয়েছে! (ID: #{$empId})";
        }
    } elseif ($action === 'toggle_employee_status') {
        $empId = (int)($_POST['employee_id'] ?? 0);
        $curActive = (int)($_POST['is_active'] ?? 0);
        $newActive = $curActive === 1 ? 0 : 1;
        if ($empId > 0) {
            $pdo->prepare("UPDATE `employees` SET `is_active` = ? WHERE `id` = ?")->execute([$newActive, $empId]);
            $flashMsg = "স্টাফ স্ট্যাটাস সফলভাবে আপডেট করা হয়েছে!";
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? 'all'));

// Build SQL
$sql = "SELECT e.id, e.name, e.email, e.is_active, e.role_id,
        COALESCE(er.role_name, er.role_key, 'Order Manager') as role_name,
        COALESCE(t.name, 'KhajuraBazar Master') as store_name,
        COUNT(DISTINCT lpa.landing_page_id) as assigned_pages_count,
        (
            SELECT COUNT(*) FROM `orders` o 
            WHERE (
                o.source_landing_page_id IN (
                    SELECT landing_page_id FROM `landing_page_assignments` WHERE employee_id = e.id
                )
                OR o.id IN (
                    SELECT order_id FROM `order_assignments` WHERE employee_id = e.id
                )
            ) AND o.deleted_at IS NULL
        ) as employee_orders_count
        FROM `employees` e
        LEFT JOIN `employee_roles` er ON er.id = e.role_id
        LEFT JOIN `tenants` t ON t.id = (CASE WHEN e.tenant_id > 0 THEN e.tenant_id ELSE 1 END)
        LEFT JOIN `landing_page_assignments` lpa ON lpa.employee_id = e.id
        WHERE 1=1";

$params = [];
if ($search !== '') {
    $sql .= " AND (e.name LIKE ? OR e.email LIKE ? OR t.name LIKE ?)";
    $params = array_merge($params, ["%{$search}%", "%{$search}%", "%{$search}%"]);
}

if ($statusFilter === 'active') {
    $sql .= " AND e.is_active = 1";
} elseif ($statusFilter === 'inactive') {
    $sql .= " AND e.is_active = 0";
}

$sql .= " GROUP BY e.id, e.name, e.email, e.is_active, e.role_id, er.role_name, er.role_key, t.name ORDER BY e.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// KPIs
$totalEmployees = (int)$pdo->query("SELECT COUNT(*) FROM `employees`")->fetchColumn();
$activeEmployees = (int)$pdo->query("SELECT COUNT(*) FROM `employees` WHERE `is_active` = 1")->fetchColumn();
$totalAssignedPages = (int)$pdo->query("SELECT COUNT(DISTINCT `landing_page_id`) FROM `landing_page_assignments`")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-amber-400"></i>
                <span>প্ল্যাটফর্ম স্টাফ ও এমপ্লয়ি হাব (God Mode)</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সকল মার্চেন্ট স্টোরের এমপ্লয়িদের পর্যবেক্ষণ ও ১-ক্লিকে শ্যাডো লগইন (Stealth Mode)</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3.5 py-1.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs font-bold text-amber-400">
                <i class="fa-solid fa-user-secret mr-1"></i> শ্যাডো এক্সেস সক্রিয়
            </span>
        </div>
    </div>

    <?php if ($flashMsg): ?>
        <div class="p-3 bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs font-bold rounded-xl"><?= htmlspecialchars($flashMsg) ?></div>
    <?php endif; ?>

    <!-- Quick KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-slate-900 border border-slate-800 p-4 rounded-xl flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-xl font-black">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400">মোট এমপ্লয়ি</p>
                <h3 class="text-lg font-black text-white"><?= number_format($totalEmployees) ?> জন</h3>
            </div>
        </div>
        <div class="bg-slate-900 border border-slate-800 p-4 rounded-xl flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xl font-black">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400">সক্রিয় স্টাফ</p>
                <h3 class="text-lg font-black text-white"><?= number_format($activeEmployees) ?> জন</h3>
            </div>
        </div>
        <div class="bg-slate-900 border border-slate-800 p-4 rounded-xl flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-xl font-black">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400">মোট অ্যাসাইন পেজ</p>
                <h3 class="text-lg font-black text-white"><?= number_format($totalAssignedPages) ?> টি</h3>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 bg-slate-900/60 p-4 rounded-xl border border-slate-800">
        <div class="flex flex-wrap items-center gap-2">
            <a href="employees.php?status=all" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition <?= $statusFilter === 'all' ? 'bg-amber-500 text-slate-950 font-bold' : 'bg-slate-800 text-slate-200 hover:bg-slate-700 hover:text-white' ?>">সকল স্টাফ (<?= $totalEmployees ?>)</a>
            <a href="employees.php?status=active" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition <?= $statusFilter === 'active' ? 'bg-amber-500 text-slate-950 font-bold' : 'bg-slate-800 text-slate-200 hover:bg-slate-700 hover:text-white' ?>">সক্রিয় স্টাফ</a>
            <a href="employees.php?status=inactive" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition <?= $statusFilter === 'inactive' ? 'bg-amber-500 text-slate-950 font-bold' : 'bg-slate-800 text-slate-200 hover:bg-slate-700 hover:text-white' ?>">নিষ্ক্রিয় স্টাফ</a>
        </div>
        <form method="GET" class="relative w-full sm:w-72" role="search">
            <label for="empSearchInput" class="sr-only">নাম বা ইমেইল খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
            <input type="text" id="empSearchInput" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="নাম বা ইমেইল খুঁজুন..." autocomplete="off" aria-label="নাম বা ইমেইল খুঁজুন" class="w-full pl-9 pr-4 py-1.5 rounded-lg bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-1 focus:ring-amber-500">
        </form>
    </div>

    <!-- Modular Employees Explorer Table & Modal -->
    <?php require_once __DIR__ . '/includes/employees_table_view.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
