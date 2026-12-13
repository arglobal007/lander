<?php
declare(strict_types=1);

/**
 * Controller: Employee Executive Dashboard & Courier Live Overview
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 140 lines (FAANG Modular Rule 3).
 */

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

if (!empty($employee['is_partner']) && (int)$employee['is_partner'] === 1 && empty($_SESSION['admin_impersonating'])) {
    header('Location: partner_pnl.php');
    exit;
}

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];

$pdo = baby_katha_db();
require_once __DIR__ . '/includes/services/employee_dashboard_service.php';
$dashService = new EmployeeDashboardService($pdo, $employeeId);

$metrics = $dashService->getExecutiveMetrics();
$defaultDashStatus = ((int)($metrics['new_orders'] ?? 0) > 0) ? 'new' : 'all';
$filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? strtolower(trim((string)$_GET['status'])) : $defaultDashStatus;
$searchQuery = trim((string)($_GET['search'] ?? ''));

$liveOrders = $dashService->getLiveOrdersTable([
    'status' => $filterStatus,
    'search' => $searchQuery
], 60);

require_once __DIR__ . '/includes/services/employee_order_service.php';
$orderService = new EmployeeOrderService($pdo, $employeeId);
$landingPages = $orderService->getAssignedPages();

require_once __DIR__ . '/../includes/services/platform_billing_service.php';
$employeeTenantId = (int)($employee['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));
$tenantGuard = PlatformBillingService::checkTenantGuard($pdo, $employeeTenantId);

$pageTitle = 'Executive Dashboard | ' . $employeeName . ' | khajurabazar.store';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle) ?></title>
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
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= BABY_KATHA_APP_VER ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=3.708.0" />
    <link rel="alternate icon" href="../favicon.ico?v=3.708.0" />
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
    <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <link rel="stylesheet" href="assets/css/employee_dashboard.css?v=<?= BABY_KATHA_APP_VER ?>">
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-gray-100 antialiased pb-20 lg:pb-0 overflow-x-hidden">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0 max-w-full overflow-x-hidden">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>

        <?php require __DIR__ . '/includes/components/dashboard_header_nav.php'; ?>

        <!-- Main Executive Workspace (Full Desktop Widescreen Layout) -->
        <main class="w-full min-w-0 px-3 sm:px-6 md:px-8 py-4 sm:py-6">
            <?php if (!empty($tenantGuard['locked'])): ?>
                <div class="mb-4 bg-rose-600 rounded-2xl p-4 text-white shadow-lg flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-2xl text-rose-200"></i>
                    <div>
                        <h3 class="font-extrabold text-sm sm:text-base">স্টোর সাবস্ক্রিপশন সাময়িক স্থগিত!</h3>
                        <p class="text-xs text-rose-100 mt-0.5"><?= htmlspecialchars((string)($tenantGuard['message'] ?? 'মাসিক ফি পরিশোধ করুন।')) ?></p>
                    </div>
                </div>
            <?php elseif (!empty($tenantGuard['status']) && in_array($tenantGuard['status'], ['due_soon', 'overdue'], true)): ?>
                <div class="mb-4 bg-amber-500 rounded-2xl p-3.5 text-slate-950 shadow-md flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-bell text-lg"></i>
                        <span class="text-xs font-bold"><?= htmlspecialchars((string)($tenantGuard['message'] ?? 'বিলিং নোটিশ')) ?></span>
                    </div>
                    <span class="text-xs font-black font-mono bg-white px-2.5 py-1 rounded-xl">৳<?= number_format((float)($tenantGuard['fee'] ?? 2000)) ?></span>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/includes/components/dashboard_quick_search.php'; ?>
            <?php require __DIR__ . '/includes/components/dashboard_quick_banner.php'; ?>

            <?php require __DIR__ . '/includes/components/dashboard_executive_cards.php'; ?>
            <?php require __DIR__ . '/includes/components/dashboard_hub_breakdown.php'; ?>
            <?php require __DIR__ . '/includes/components/dashboard_live_courier_table.php'; ?>
            <?php require __DIR__ . '/includes/components/order_entry_choice_modal.php'; ?>
            <?php require __DIR__ . '/includes/components/manual_order_modal.php'; ?>
            <?php require __DIR__ . '/includes/components/status_modal.php'; ?>
            <?php require __DIR__ . '/includes/components/order_modal.php'; ?>
            <?php require __DIR__ . '/includes/components/whatsapp_modal.php'; ?>
            <?php require __DIR__ . '/includes/components/order_edit_modal.php'; ?>
        </main>
    </div>

    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>

    <script src="../assets/js/i18n.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="../assets/js/order_sync_bus.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/whatsapp_templates.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/whatsapp_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/status_reason_modal.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/status_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/manual_location_cascader.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/manual_order_phone_radar.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/manual_order_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/order_edit_copier.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/order_edit_items.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/order_edit_manager.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/modal_renderer.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/employee_clipboard_engine.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/employee_issue_notifier.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/employee_dashboard.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.OrderSyncBus) {
                window.OrderSyncBus.subscribe((evt) => {
                    // Operational safety: Never force destructive page reload on employee workspace
                    console.log('[OrderSyncBus] Sync pulse received:', evt?.type || 'ping');
                });
            }
        });
    </script>
</body>
</html>
