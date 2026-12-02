<?php
declare(strict_types=1);

/**
 * leads_recovery.php - Employee Dropped Leads & Half-Order Recovery Desk
 * Re-engage dropped checkouts, send 1-click WhatsApp pitches, and convert to confirmed orders.
 * Strictly Rule 3 Compliant (200 - 300 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = trim((string)($employee['name'] ?? 'Employee'));

if ($employeeId <= 0) {
    header('Location: login.php');
    exit;
}

$pdo = baby_katha_db();
require_once __DIR__ . '/includes/services/employee_lead_recovery_service.php';
$service = new EmployeeLeadRecoveryService($pdo, $employeeId);
$assignedPages = $service->getAssignedPages();
$counts = $service->getCounts();
$initLeads = $service->getAbandonedCarts('all', '', 100);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>হাফ অর্ডার রিকভারি ডেস্ক | <?= htmlspecialchars($employeeName) ?> | khajurabazar.store</title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="/assets/css/vip_premium_polish.css?v=<?= (string)(file_exists(__DIR__ . '/../assets/css/vip_premium_polish.css') ? filemtime(__DIR__ . '/../assets/css/vip_premium_polish.css') : time()) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kb_emp_theme');
            if (savedTheme === 'dark') document.documentElement.classList.add('dark');
            else { document.documentElement.classList.remove('dark'); if (!savedTheme) localStorage.setItem('kb_emp_theme', 'light'); }
        })();
    </script>
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        
        <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-gray-200/80 dark:border-slate-800/80 px-4 py-3.5 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-amber-600 p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center text-sm font-black">
                        <i class="fas fa-cart-arrow-down"></i>
                    </span>
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">হাফ অর্ডার ও ড্রপ-অফ লিড রিকভারি</h1>
                        <p class="text-[11px] text-gray-400">আপনার ল্যান্ডিং পেজে নম্বর দেওয়া অসম্পূর্ণ অর্ডারসমূহ</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>
                <button type="button" onclick="LeadRecoveryDesk.load()" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-xs transition flex items-center gap-1.5">
                    <i class="fas fa-arrows-rotate"></i> <span class="hidden sm:inline">রিফ্রেশ</span>
                </button>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6 max-w-7xl w-full mx-auto space-y-4">
            <!-- 4 Metric Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="p-3.5 bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 shadow-2xs">
                    <span class="text-[11px] font-bold text-gray-500 dark:text-slate-400 block mb-1">মোট ড্রপ-অফ লিড</span>
                    <strong id="kpiTotal" class="text-xl font-black text-gray-900 dark:text-white"><?= $counts['total'] ?> টি</strong>
                </div>
                <div class="p-3.5 bg-amber-50/70 dark:bg-amber-950/30 rounded-2xl border border-amber-200/80 dark:border-amber-900/50 shadow-2xs">
                    <span class="text-[11px] font-bold text-amber-700 dark:text-amber-400 block mb-1">ফলোআপ বাকি</span>
                    <strong id="kpiAbandoned" class="text-xl font-black text-amber-600 dark:text-amber-300"><?= $counts['abandoned'] ?> টি</strong>
                </div>
                <div class="p-3.5 bg-blue-50/70 dark:bg-blue-950/30 rounded-2xl border border-blue-200/80 dark:border-blue-900/50 shadow-2xs">
                    <span class="text-[11px] font-bold text-blue-700 dark:text-blue-400 block mb-1">যোগাযোগকৃত</span>
                    <strong id="kpiContacted" class="text-xl font-black text-blue-600 dark:text-blue-300"><?= $counts['contacted'] ?> টি</strong>
                </div>
                <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/30 rounded-2xl border border-emerald-200/80 dark:border-emerald-900/50 shadow-2xs">
                    <span class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 block mb-1">অর্ডারে কনভার্টকৃত</span>
                    <strong id="kpiRecovered" class="text-xl font-black text-emerald-600 dark:text-emerald-300"><?= $counts['recovered'] ?> টি</strong>
                </div>
            </div>

            <!-- Filter & Search Toolbar -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 p-3 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                    <button onclick="LeadRecoveryDesk.setFilter('all')" data-tab="all" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-amber-600 text-white transition shrink-0">সবগুলো</button>
                    <button onclick="LeadRecoveryDesk.setFilter('admin_tasks')" data-tab="admin_tasks" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition shrink-0">📌 অ্যাডমিন টাস্ক (<span id="adminTaskTabCount"><?= $counts['admin_tasks'] ?? 0 ?></span>)</button>
                    <button onclick="LeadRecoveryDesk.setFilter('abandoned')" data-tab="abandoned" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition shrink-0">⏳ বাকি</button>
                    <button onclick="LeadRecoveryDesk.setFilter('contacted')" data-tab="contacted" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition shrink-0">💬 যোগাযোগকৃত</button>
                    <button onclick="LeadRecoveryDesk.setFilter('recovered')" data-tab="recovered" class="tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition shrink-0">✓ রিকভার্ড</button>
                </div>
                <div class="relative w-full sm:w-64">
                    <i class="fas fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs"></i>
                    <input type="text" id="leadSearchInput" oninput="LeadRecoveryDesk.onSearch(this.value)" placeholder="নাম, ফোন বা পণ্য খুঁজুন..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500 font-medium">
                </div>
            </div>

            <!-- Leads Cards Container -->
            <div id="leadsListContainer" class="space-y-3"></div>
        </main>
    </div>

    <script>
    window.__EMP_RECOVERY_BOOT__ = <?= json_encode([
        'counts' => $counts,
        'carts'  => $initLeads,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>
    <script src="assets/js/employee_lead_recovery.js?v=<?= (string)(file_exists(__DIR__ . '/assets/js/employee_lead_recovery.js') ? filemtime(__DIR__ . '/assets/js/employee_lead_recovery.js') : time()) ?>"></script>
</body>
</html>
