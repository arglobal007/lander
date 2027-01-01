<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = $employee['name'] ?? 'Employee';

if ($employeeId <= 0) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];

$pdo = baby_katha_db();
require_once __DIR__ . '/includes/helpers/employee_courier_guard.php';
require_once __DIR__ . '/includes/services/employee_courier_service.php';
$courierService = new EmployeeCourierService($pdo, $employeeId);

$currentTab = trim((string)($_GET['tab'] ?? 'all'));
if (!in_array($currentTab, ['ready', 'pending_booking', 'delivery_day', 'attempt_1', 'attempt_2', 'attempt_3', 'transit', 'delivered', 'returned', 'all'], true)) {
    $currentTab = 'all';
}

$summary = $courierService->getSummary();
$parcels = $courierService->listParcels($currentTab, '', 100);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>মাই কুরিয়ার হাব | VIP Delivery Attempts | <?= htmlspecialchars(function_exists('baby_katha_tenant_domain') ? baby_katha_tenant_domain() : 'Portal') ?></title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <?php require __DIR__ . '/includes/components/auto_update_head.php'; ?>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="/employee/assets/css/employee_responsive.css?v=<?= (string)(file_exists(__DIR__ . '/assets/css/employee_responsive.css') ? filemtime(__DIR__ . '/assets/css/employee_responsive.css') : time()) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kb_emp_theme');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
                if (!savedTheme) localStorage.setItem('kb_emp_theme', 'light');
            }
        })();
    </script>
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/60 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0 overflow-x-hidden">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0 max-w-full overflow-x-hidden">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        <!-- Top Header Bar -->
        <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md shadow-xs border-b border-gray-200/80 dark:border-slate-800/80 sticky top-0 z-30 transition-colors">
            <div class="w-full px-3 sm:px-6 md:px-8 py-2.5 sm:py-3.5 flex justify-between items-center gap-2 sm:gap-3">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition active:scale-95 shrink-0" aria-label="Open Menu">
                        <i class="fas fa-bars text-base sm:text-lg"></i>
                    </button>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                            <h1 class="font-extrabold text-gray-900 dark:text-white text-xs sm:text-base flex items-center gap-1.5 leading-tight">
                                <i class="fas fa-truck-fast text-blue-600 dark:text-blue-400"></i>
                                <span>মাই কুরিয়ার হাব</span>
                            </h1>
                            <span class="px-2 py-0.5 rounded-full text-[10px] sm:text-[11px] font-black bg-blue-100 dark:bg-blue-950 text-blue-900 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                <?= htmlspecialchars($employeeName) ?>
                            </span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-gray-400 hidden sm:block">১ম, ২য় ও ৩য়+ ডেলিভারি অ্যাটেমপ্ট ট্র্যাকিং ও রাইডার সাপোর্ট</p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <a href="bulk_orders.php?tab=bulk" class="hidden md:flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3 py-1.5 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 active:scale-95 text-white rounded-xl text-xs font-extrabold shadow-sm transition shrink-0" title="মেগা বাল্ক পেস্ট এন্ট্রি">
                        <i class="fas fa-bolt text-xs"></i> 
                        <span class="hidden sm:inline">বাল্ক এন্ট্রি</span>
                    </a>
                    <a href="orders.php?new_order=1" class="hidden sm:flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3 py-1.5 bg-orange-600 hover:bg-orange-700 active:scale-95 text-white rounded-xl text-xs font-bold shadow-sm transition shrink-0" title="ম্যানুয়াল নতুন অর্ডার">
                        <i class="fas fa-plus text-xs"></i> 
                        <span>নতুন অর্ডার</span>
                    </a>
                    <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>
                    <button type="button" data-kb-bell-trigger="1" class="relative w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-200 hover:text-orange-600 rounded-xl text-xs transition shadow-2xs cursor-pointer shrink-0" title="নোটিফিকেশন ইনবক্স">
                        <i class="fas fa-bell text-xs sm:text-sm"></i>
                        <span data-kb-bell-badge="1" style="display:none" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-black items-center justify-center">0</span>
                    </button>

                    <a href="dashboard.php" class="hidden md:flex px-2.5 sm:px-3 py-1.5 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 rounded-xl text-xs font-bold transition items-center gap-1" title="ড্যাশবোর্ড">
                        <i class="fas fa-clipboard-list text-gray-500"></i>
                        <span>ড্যাশবোর্ড</span>
                    </a>
                    <?php if (!empty($_SESSION['admin_impersonating'])): ?>
                        <a href="switch_back.php" class="hidden sm:flex px-3 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded-xl text-xs font-bold shadow-xs">
                            <i class="fas fa-crown"></i> <span class="hidden sm:inline">অ্যাডমিন</span>
                        </a>
                    <?php else: ?>
                        <a href="logout.php" class="hidden sm:flex px-3 py-1.5 border border-gray-200 dark:border-slate-700 rounded-xl text-xs text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- Main Workspace (Full Desktop Widescreen Layout) -->
        <script>
            window.__pendingCourierTab = null;
            window.switchCourierTab = window.switchCourierTab || function(t) { window.__pendingCourierTab = t; };
        </script>
        <main class="w-full px-3 sm:px-6 md:px-8 py-4 sm:py-6">
            <?php require __DIR__ . '/includes/components/courier_kpi_cards.php'; ?>
            <?php require __DIR__ . '/includes/components/courier_table.php'; ?>
            <?php require __DIR__ . '/includes/components/courier_dispatch_modal.php'; ?>
            <?php require __DIR__ . '/includes/components/courier_track_modal.php'; ?>
            <?php require __DIR__ . '/includes/components/delivery_messaging_modal.php'; ?>
        </main>
    </div>

    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>

    <script>
        window.activeCourierTab = <?= json_encode($currentTab) ?>;
        window.parcelsCacheMap = <?= json_encode(array_column($parcels, null, 'id'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?: '{}' ?>;
    </script>
    <script src="../assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../assets/js/i18n.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_clipboard_engine.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_clipboard_engine.js') ?: time() ?>"></script>
    <script src="assets/js/employee_dashboard.js?v=<?= filemtime(__DIR__ . '/assets/js/employee_dashboard.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_issue_notifier.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/employee_bulk_dispatch.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_bulk_dispatch.js') ?: time() ?>"></script>
    <script src="assets/js/employee_courier_render.js?v=<?= filemtime(__DIR__ . '/assets/js/employee_courier_render.js') ?: time() ?>"></script>
    <script src="assets/js/modules/delivery_message_templates.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/delivery_message_templates.js') ?: time() ?>"></script>
    <script src="assets/js/delivery_messaging.js?v=<?= filemtime(__DIR__ . '/assets/js/delivery_messaging.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_courier_tracking.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_courier_tracking.js') ?: time() ?>"></script>
    <script src="assets/js/employee_courier.js?v=<?= filemtime(__DIR__ . '/assets/js/employee_courier.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_instant_nav.js') ?: time() ?>"></script>
</body>
</html>
