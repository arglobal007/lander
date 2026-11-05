<?php
declare(strict_types=1);

/**
 * Employee Smart Order Entry & Mega-Paste Wizard Controller
 * Ported from Misty Rani Shop (/employee/orders/new)
 * Enforces strict per-employee landing page isolation.
 * Complies with strict 200-300 lines limit.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/bulk_order_service.php';

baby_katha_require_employee();
$employee = baby_katha_current_employee();
$employeeId = (int)$employee['id'];
$employeeName = (string)($employee['name'] ?? 'Employee');

$pdo = baby_katha_db();
BulkOrderService::ensureSchema($pdo);

$empTenantId = (int)($employee['tenant_id'] ?? ($_SESSION['employee_data']['tenant_id'] ?? 1));
$wizardOptions = BulkOrderService::getOptions($pdo, $employeeId, $empTenantId);
$importHistory = BulkOrderService::getHistory($pdo, $employeeId, 15, $empTenantId);
$portalMode    = 'employee';
$apiEndpoint   = '../admin/api_bulk_orders.php';
$ordersBackUrl = 'dashboard.php';
$currentEmployeeId = $employeeId;
if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <script>
        (function() {
            try {
                var savedTheme = localStorage.getItem('kb_employee_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>
    <?php require __DIR__ . '/includes/components/auto_update_head.php'; ?>
    <title>স্মার্ট অর্ডার ও মেগা পেস্ট উইজার্ড | KhajuraBazar</title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=3.708.0" />
    <link rel="alternate icon" href="../favicon.ico?v=3.708.0" />
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
    <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/employee_dashboard.css">
</head>
<body class="bg-gray-50/60 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 overflow-x-hidden">
    <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
    <!-- Top Header Navigation -->
    <header class="bg-white dark:bg-slate-900 shadow-sm border-b border-gray-200 dark:border-slate-800 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 py-3 sm:py-4 flex justify-between items-center">
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="dashboard.php" class="w-9 h-9 sm:w-10 sm:h-10 bg-orange-100 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 rounded-full flex items-center justify-center hover:bg-orange-200 dark:hover:bg-orange-900/60 transition">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-slate-400">কর্মী অর্ডার এন্ট্রি ডেস্ক</p>
                    <h1 class="font-bold text-orange-500 text-sm sm:text-base"><?= htmlspecialchars($employeeName) ?></h1>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-3">
                <!-- 1-Tap Dual-Language Switcher (EN / BN) -->
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>

                <a href="dashboard.php" class="flex items-center gap-1.5 px-2.5 sm:px-3.5 py-1.5 sm:py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs sm:text-sm font-bold shadow-sm transition">
                    <i class="fa-solid fa-list-ul"></i> <span class="hidden sm:inline">অর্ডার ড্যাশবোর্ড</span>
                </a>
                <a href="logout.php" class="flex items-center gap-2 px-2.5 sm:px-4 py-1.5 sm:py-2 border border-gray-200 dark:border-slate-700 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-800 text-xs sm:text-sm text-gray-700 dark:text-slate-200 transition">
                    <i class="fa-solid fa-right-from-bracket"></i> <span class="hidden sm:inline">Logout</span>
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-6">
        <?php require __DIR__ . '/../includes/components/bulk_wizard_view.php'; ?>
    </main>

    <script src="../assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../assets/js/i18n.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/bd_geo_intelligence.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bd_geo_intelligence.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/courier_parser_regex_helper.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/courier_parser_regex_helper.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/bulk_order_splitter.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_order_splitter.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/courier_bulk_deterministic_parser.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/courier_bulk_deterministic_parser.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/bulk_grid_badge_renderer.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_grid_badge_renderer.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/bulk_batch_actions.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_batch_actions.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/bulk_grid_render.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_grid_render.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/bulk_batch_products.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_batch_products.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/bulk_orders_submitter.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_orders_submitter.js') ?: time() ?>"></script>
    <script src="../assets/js/bulk_orders.js?v=<?= filemtime(__DIR__ . '/../assets/js/bulk_orders.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/single_quick_entry_result.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/single_quick_entry_result.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/single_quick_entry.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/single_quick_entry.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/fb_page_live_filter.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/fb_page_live_filter.js') ?: time() ?>"></script>
    <script src="../assets/js/modules/fb_demo_page_modal.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/fb_demo_page_modal.js') ?: time() ?>"></script>
    <?php if (isset($_GET['tab']) && $_GET['tab'] === 'bulk'): ?>
    <script>document.addEventListener('DOMContentLoaded', () => switchEntryTab('bulk'));</script>
    <?php endif; ?>
    <script src="assets/js/employee_theme.js?v=<?= filemtime(__DIR__ . '/assets/js/employee_theme.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_instant_nav.js') ?: time() ?>"></script>
</body>
</html>
