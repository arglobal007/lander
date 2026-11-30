<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee();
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

// Release session write-lock early so navigation and parallel tabs never block
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$pdo = baby_katha_db();
require_once __DIR__ . '/includes/services/employee_order_service.php';
$orderService = new EmployeeOrderService($pdo, $employeeId);

$currentStatus = isset($_GET['status']) && $_GET['status'] !== '' ? strtolower(trim((string)$_GET['status'])) : 'all';
$isToday = !empty($_GET['today']) || $currentStatus === 'today_new';
$searchQuery = trim((string)($_GET['search'] ?? ''));
$startDate = trim((string)($_GET['start_date'] ?? ''));
$endDate = trim((string)($_GET['end_date'] ?? ''));
$landingPageFilter = (int)($_GET['landing_page'] ?? 0);
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$filters = [
    'status'       => $currentStatus,
    'today'        => $isToday,
    'search'       => $searchQuery,
    'start_date'   => $startDate,
    'end_date'     => $endDate,
    'landing_page' => $landingPageFilter,
];

$landingPages = $orderService->getAssignedPages();
$activeLandingPage = null;
if ($landingPageFilter > 0) {
    foreach ($landingPages as $lp) {
        if ((int)$lp['id'] === $landingPageFilter) {
            $activeLandingPage = $lp;
            break;
        }
    }
}
$stats = $orderService->getStats($landingPageFilter);
$orderResult = $orderService->getOrders($filters, $currentPage, $perPage);

require_once __DIR__ . '/../includes/services/employee_performance_service.php';
require_once __DIR__ . '/../includes/services/fast_transient_cache.php';
$assignedPageIds = array_column($landingPages, 'id');
$empTenantId = $orderService->getTenantId();
$perfMetrics = FastTransientCache::remember("emp_perf_{$employeeId}_{$empTenantId}", 45, fn() => EmployeePerformanceService::getMyDailyMetrics($pdo, $employeeId, $assignedPageIds, $empTenantId));
$leaderboard = FastTransientCache::remember("emp_lb_{$empTenantId}", 45, fn() => EmployeePerformanceService::getLeaderboard($pdo, 5, $empTenantId));

$orders = $orderResult['orders'];
$orderProducts = $orderResult['order_products'];
$totalOrders = $orderResult['total'];
$totalPages = $orderResult['pages'];
$currentPage = $orderResult['current_page'];

$crossTenantOrder = null;
if ($totalOrders === 0 && $searchQuery !== '') {
    $crossTenantOrder = $orderService->findCrossTenantOrder($searchQuery);
}

// Instant Turbo SPA Endpoint: Returns lightweight JSON payload for 0ms in-memory DOM swapping
// Strict Anti-Leak: Never return JSON if browser is directly requesting full HTML document
$acceptHeader = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
$isDirectBrowserDoc = str_contains($acceptHeader, 'text/html');

$isAjax = false;
if (!$isDirectBrowserDoc) {
    $hasAjaxHeader = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || str_contains($acceptHeader, 'application/json');
    $isAjax = !empty($_GET['ajax']) && $hasAjaxHeader;
}

// Clean internal transport parameters from global GET so downstream components never leak them into URLs
unset($_GET['ajax'], $_GET['_v']);

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');

    ob_start();
    require __DIR__ . '/includes/components/orders_overview_cards.php';
    $overviewCardsHtml = ob_get_clean();

    ob_start();
    ?>
    <div class="md:hidden mb-3">
        <button type="button" 
                onclick="const s = document.getElementById('empMobileTarget'); s.classList.toggle('hidden'); this.querySelector('.kpi-chev').classList.toggle('rotate-180');" 
                class="w-full py-2.5 px-3.5 bg-white dark:bg-slate-900 border border-gray-200/90 dark:border-slate-800 rounded-2xl shadow-xs flex items-center justify-between text-xs font-black text-gray-800 dark:text-gray-100 active:scale-[0.99] transition cursor-pointer">
            <span class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-orange-100 dark:bg-orange-950 text-orange-600 dark:text-orange-400 flex items-center justify-center text-xs">
                    <i class="fas fa-chart-line"></i>
                </span>
                <span>আজকের টার্গেট ও গতি মিটার</span>
                <span class="text-[10px] bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300 px-2 py-0.5 rounded-full font-bold">
                    <?= (int)($stats['pending'] ?? 0) ?> নিউ অর্ডার
                </span>
            </span>
            <i class="fas fa-chevron-down kpi-chev transition-transform duration-200 text-gray-400"></i>
        </button>
    </div>
    <div id="empMobileTarget" class="hidden md:block transition-all space-y-4 mb-4">
        <?php require __DIR__ . '/includes/components/daily_target_widget.php'; ?>
    </div>
    <?php
    $targetWidgetHtml = ob_get_clean();

    ob_start();
    require __DIR__ . '/includes/components/filter_bar.php';
    $filterBarHtml = ob_get_clean();

    ob_start();
    require __DIR__ . '/includes/components/orders_table.php';
    $tableHtml = ob_get_clean();

    echo json_encode([
        'success' => true,
        'html' => [
            'overview_cards' => $overviewCardsHtml,
            'target_widget' => $targetWidgetHtml,
            'filter_bar' => $filterBarHtml,
            'table' => $tableHtml
        ],
        'stats' => $stats,
        'current_status' => $currentStatus,
        'is_today' => $isToday,
        'page' => $currentPage,
        'total_pages' => $totalPages,
        'total_orders' => $totalOrders,
        'landing_page' => $landingPageFilter
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>All Orders Fulfillment | khajurabazar.store</title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <?php require __DIR__ . '/includes/components/auto_update_head.php'; ?>
    <script>
        window.csrfToken = <?= json_encode($csrfToken) ?>;
    </script>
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
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=3.708.0" />
    <link rel="alternate icon" href="../favicon.ico?v=3.708.0" />
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
    <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <link rel="stylesheet" href="assets/css/employee_dashboard.css?v=<?= BABY_KATHA_APP_VER ?>">
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/60 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0 overflow-x-hidden">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0 max-w-full overflow-x-hidden">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        <?php require __DIR__ . '/includes/components/orders_header_nav.php'; ?>


        <!-- Main Workspace (Instant Mobile Access to Orders & Desktop Widescreen Layout) -->
        <main class="w-full min-w-0 px-3 sm:px-6 md:px-8 py-3 sm:py-6 pb-28 lg:pb-8">
            <div id="turboWorkspaceRoot" class="space-y-4">
                <!-- VIP 6-Pillar Overview Cards (Always Beautifully Visible on Top in Desktop & Mobile) -->
                <div id="turboOverviewCards">
                    <?php require __DIR__ . '/includes/components/orders_overview_cards.php'; ?>
                </div>

                <!-- Mobile Target & Velocity Meter Toggle -->
                <div id="turboTargetWidget">
                    <div class="md:hidden mb-3">
                        <button type="button" 
                                onclick="const s = document.getElementById('empMobileTarget'); s.classList.toggle('hidden'); this.querySelector('.kpi-chev').classList.toggle('rotate-180');" 
                                class="w-full py-2.5 px-3.5 bg-white dark:bg-slate-900 border border-gray-200/90 dark:border-slate-800 rounded-2xl shadow-xs flex items-center justify-between text-xs font-black text-gray-800 dark:text-gray-100 active:scale-[0.99] transition cursor-pointer">
                            <span class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-orange-100 dark:bg-orange-950 text-orange-600 dark:text-orange-400 flex items-center justify-center text-xs">
                                    <i class="fas fa-chart-line"></i>
                                </span>
                                <span>আজকের টার্গেট ও গতি মিটার</span>
                                <span class="text-[10px] bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300 px-2 py-0.5 rounded-full font-bold">
                                    <?= (int)($stats['pending'] ?? 0) ?> নিউ অর্ডার
                                </span>
                            </span>
                            <i class="fas fa-chevron-down kpi-chev transition-transform duration-200 text-gray-400"></i>
                        </button>
                    </div>
                    <div id="empMobileTarget" class="hidden md:block transition-all space-y-4 mb-4">
                        <?php require __DIR__ . '/includes/components/daily_target_widget.php'; ?>
                    </div>
                </div>

                <div id="turboFilterBar">
                    <?php require __DIR__ . '/includes/components/filter_bar.php'; ?>
                </div>

                <div id="turboTable">
                    <?php require __DIR__ . '/includes/components/orders_table.php'; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Teleport-Safe Root Modals (Mounted at body root to prevent mobile overflow/scroll clipping) -->
    <?php require __DIR__ . '/includes/components/order_modal.php'; ?>
    <?php require __DIR__ . '/includes/components/status_modal.php'; ?>
    <?php require __DIR__ . '/includes/components/courier_dispatch_modal.php'; ?>
    <?php require __DIR__ . '/includes/components/whatsapp_modal.php'; ?>
    <?php require __DIR__ . '/includes/components/order_entry_choice_modal.php'; ?>
    <?php require __DIR__ . '/includes/components/manual_order_modal.php'; ?>
    <?php require __DIR__ . '/includes/components/order_edit_modal.php'; ?>
    <?php require __DIR__ . '/includes/components/assigned_pages_modal.php'; ?>

    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>

    <?php require __DIR__ . '/includes/components/orders_footer_scripts.php'; ?>
</body>
</html>
