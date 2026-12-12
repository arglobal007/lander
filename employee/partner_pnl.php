<?php
declare(strict_types=1);

/**
 * Controller: Employee Partner 50/50 Profit & Loss (P&L) Command Desk
 * Real-time Transparent Accounting for Senior Managing Partners.
 * FAANG Modular Architecture - Strictly < 270 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/partner_profit_service.php';
require_once __DIR__ . '/../includes/services/partner_settlement_service.php';
require_once __DIR__ . '/../includes/services/branch_staff_service.php';
require_once __DIR__ . '/../includes/services/branch_expense_service.php';
require_once __DIR__ . '/../includes/services/branch_courier_service.php';
require_once __DIR__ . '/../includes/services/courier_remittance_service.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = (string)($employee['name'] ?? 'Employee');

if ($employeeId <= 0) {
    header('Location: login.php');
    exit;
}

$isPartner = !empty($employee['is_partner']) || (($employee['role_key'] ?? '') === 'owner') || ((int)($employee['role_id'] ?? 0) === 99) || !empty($_SESSION['admin_impersonating']);
if (!$isPartner) {
    baby_katha_set_flash('error', 'এই ড্যাশবোর্ডে প্রবেশের জন্য ফ্র্যাঞ্চাইজি পার্টনার এক্সেস প্রয়োজন।');
    header('Location: dashboard.php');
    exit;
}

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];

$pdo = baby_katha_db();
PartnerProfitService::ensureSchema($pdo);

// Handle Member Add / Delete
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subCsrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $subCsrf)) {
        die('CSRF token mismatch.');
    }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'create_staff') {
        $res = BranchStaffService::createStaffMember($pdo, $employeeId, $_POST);
        $flash = $res['message'] ?? 'স্টাফ তৈরি হয়েছে!';
    } elseif ($action === 'log_expense') {
        $res = BranchExpenseService::logExpense($pdo, $employeeId, $_POST);
        $flash = $res['message'] ?? 'খরচ সফলভাবে এন্ট্রি হয়েছে!';
    } elseif ($action === 'delete_expense') {
        $xid = (int)($_POST['expense_id'] ?? 0);
        if ($xid > 0 && BranchExpenseService::deleteExpense($pdo, $employeeId, $xid)) {
            $flash = 'খরচের রেকর্ড মুছে ফেলা হয়েছে।';
        }
    } elseif ($action === 'request_restock') {
        require_once __DIR__ . '/../includes/services/branch_inventory_service.php';
        $pId = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 10);
        $notes = trim((string)($_POST['notes'] ?? ''));
        $bId = (int)($storeInfo['branch_id'] ?? $employee['branch_id'] ?? 0);
        $res = BranchInventoryService::requestStockTransfer($pdo, $employeeId, $bId, $pId, $qty, $notes, (int)($employee['tenant_id'] ?? 1));
        $flash = $res['message'] ?? 'রিস্টক আবেদন জমা হয়েছে!';
    } elseif ($action === 'add_member') {
        $res = PartnerProfitService::saveTeamMember($pdo, $employeeId, [
            'name'           => (string)($_POST['name'] ?? ''),
            'role_title'     => (string)($_POST['role_title'] ?? ''),
            'phone'          => (string)($_POST['phone'] ?? ''),
            'monthly_salary' => (float)($_POST['monthly_salary'] ?? 0),
        ], (int)($employee['tenant_id'] ?? 1));
        $flash = $res['message'] ?? 'টিম মেম্বার আপডেট হয়েছে!';
    } elseif ($action === 'delete_member') {
        $mid = (int)($_POST['member_id'] ?? 0);
        if ($mid > 0 && PartnerProfitService::deleteTeamMember($pdo, $employeeId, $mid)) {
            $flash = 'কর্মচারী টিম থেকে অপসারিত হয়েছে।';
        }
    } elseif ($action === 'reset_staff_password') {
        $stId = (int)($_POST['staff_id'] ?? 0);
        $res = BranchStaffService::resetStaffPassword($pdo, $employeeId, $stId, null, false);
        $flash = $res['message'] ?? 'পাসওয়ার্ড রিসেট হয়েছে!';
        if (!empty($res['whatsapp_link'])) $_SESSION['staff_password_wa'] = $res;
    }
}

// Date Range Handling
$range = (string)($_GET['range'] ?? 'this_month');
$startDate = date('Y-m-01');
$endDate   = date('Y-m-d');

if ($range === 'all_time') {
    $startDate = '2026-11-06';
    $endDate   = date('Y-m-d');
} elseif ($range === 'last_month') {
    $startDate = date('Y-m-01', strtotime('first day of last month'));
    $endDate   = date('Y-m-t', strtotime('first day of last month'));
} elseif ($range === 'today') {
    $startDate = date('Y-m-d');
    $endDate   = $startDate;
} elseif ($range === 'yesterday') {
    $startDate = date('Y-m-d', strtotime('-1 day'));
    $endDate   = $startDate;
} elseif ($range === 'last_7_days') {
    $startDate = date('Y-m-d', strtotime('-7 days'));
    $endDate   = date('Y-m-d');
} elseif ($range === 'custom') {
    $startDate = !empty($_GET['start_date']) ? (string)$_GET['start_date'] : $startDate;
    $endDate   = !empty($_GET['end_date']) ? (string)$_GET['end_date'] : $endDate;
}

require_once __DIR__ . '/../includes/services/partner_daily_ledger_service.php';
require_once __DIR__ . '/../includes/services/partner_daily_dispatch_service.php';
$pnl = PartnerProfitService::calculatePartnerPnL($pdo, $employeeId, $startDate, $endDate, (int)($employee['tenant_id'] ?? 1));
$dailyBreakdown = PartnerDailyLedgerService::getDailyBreakdown($pdo, $employeeId, $startDate, $endDate);
$staffPeriodSummary = PartnerDailyLedgerService::getStaffPeriodSummary($pdo, $employeeId, $startDate, $endDate);
$dailyDispatchDesk = PartnerDailyDispatchService::getDeskSummary($pdo, $employeeId);
$teamMembers = PartnerProfitService::getTeamMembers($pdo, $employeeId);
$personalStaff = BranchStaffService::getStaffMembers($pdo, $employeeId);
$storeInfo = BranchCourierService::getPartnerStoreDetails($pdo, $employeeId);
$expenseSummary = BranchExpenseService::getMonthlyExpenseSummary($pdo, $employeeId, substr($startDate, 0, 7));
$recentExpenses = BranchExpenseService::getRecentExpenses($pdo, $employeeId, $startDate, $endDate, 30);
$adLedger = PartnerProfitService::getAdSpendLedger($pdo, $employeeId, $startDate, $endDate, 20);
$settlements = PartnerSettlementService::getSettlements($pdo, $employeeId, 10);
$partnerStoreId = (int)($storeInfo['pathao_store_id'] ?? 0);
$bankCashSummary = CourierRemittanceService::getPartnerRemittedCashSummary($pdo, $employeeId, (int)($storeInfo['branch_id'] ?? 0), $startDate, $endDate);
require_once __DIR__ . '/../includes/services/platform_billing_service.php';
$tenantGuard = PlatformBillingService::checkTenantGuard($pdo, (int)($employee['tenant_id'] ?? 1));
$partnerPages = $pdo->query("SELECT lp.id, lp.title, lp.filename FROM landing_pages lp JOIN landing_page_assignments lpa ON lpa.landing_page_id = lp.id WHERE lpa.employee_id = {$employeeId}")->fetchAll(PDO::FETCH_ASSOC) ?: [];
if (empty($partnerPages)) $partnerPages = $pdo->query("SELECT id, title, filename FROM landing_pages WHERE tenant_id = " . (int)($employee['tenant_id'] ?? 1) . " LIMIT 20")->fetchAll(PDO::FETCH_ASSOC) ?: [];

$pageTitle = 'পার্টনার লাভ-ক্ষতি ড্যাশবোর্ড (P&L) | ' . $employeeName;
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
        (function() {
            const savedTheme = localStorage.getItem('kb_emp_theme');
            if (savedTheme === 'dark') document.documentElement.classList.add('dark');
            else document.documentElement.classList.remove('dark');
        })();
    </script>
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= BABY_KATHA_APP_VER ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/employee_dashboard.css?v=<?= BABY_KATHA_APP_VER ?>">
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-gray-100 antialiased pb-20 lg:pb-0 overflow-x-hidden">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <div class="flex-1 lg:ml-64 flex flex-col min-w-0 max-w-full overflow-x-hidden">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        <?php require __DIR__ . '/includes/components/dashboard_header_nav.php'; ?>

        <main class="w-full min-w-0 px-3 sm:px-6 md:px-8 py-4 sm:py-6">
            <?php if (!empty($flash)): ?>
                <div class="mb-4 bg-emerald-500 text-white rounded-2xl p-3 px-4 text-xs font-bold shadow-xs flex items-center justify-between">
                    <span><i class="fa-solid fa-circle-check mr-2"></i><?= htmlspecialchars($flash) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (!empty($_SESSION['staff_password_wa'])): $swa = $_SESSION['staff_password_wa']; unset($_SESSION['staff_password_wa']); ?>
                <div class="mb-4 bg-gradient-to-r from-emerald-600 to-teal-700 text-white rounded-2xl p-4 shadow-lg flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-white/20 uppercase tracking-wider">🔑 নতুন পাসওয়ার্ড জেনারেট হয়েছে!</span>
                        <h4 class="text-sm font-black mt-1"><?= htmlspecialchars($swa['staff_name']) ?> (ফোন: <?= htmlspecialchars($swa['staff_phone']) ?>)</h4>
                        <p class="text-xs text-emerald-100 font-mono mt-0.5">নতুন পাসওয়ার্ড: <?= htmlspecialchars($swa['password']) ?></p>
                    </div>
                    <?php if (!empty($swa['whatsapp_link'])): ?>
                        <a href="<?= htmlspecialchars($swa['whatsapp_link']) ?>" target="_blank" class="px-4 py-2 rounded-xl bg-white text-emerald-800 font-black text-xs shadow hover:bg-emerald-50 transition flex items-center gap-1.5 shrink-0">
                            <i class="fa-brands fa-whatsapp text-base text-emerald-600"></i> হোয়াটসঅ্যাপে নতুন পাসওয়ার্ড পাঠান
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Page Title & Date Filter Bar -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-handshake text-indigo-600"></i> পার্টনারশিপ লাভ-ক্ষতি ও পে-রোল ড্যাশবোর্ড
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        রিয়েলাইজড প্রফিট মডেল | আপনার নির্ধারিত সাইট ও প্রোডাক্ট খতিয়ান
                    </p>
                </div>

                <!-- Date Range Selector -->
                <div class="flex flex-wrap items-center gap-1.5 bg-white dark:bg-slate-900 p-1.5 rounded-2xl border border-gray-200/80 dark:border-slate-800 shadow-xs">
                    <a href="?range=all_time" class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 transition <?= $range === 'all_time' ? 'bg-orange-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800' ?>">শুরু থেকে (০৬ নভে)</a>
                    <a href="?range=last_month" class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 transition <?= $range === 'last_month' ? 'bg-orange-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800' ?>">গত মাস</a>
                    <a href="?range=this_month" class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 transition <?= $range === 'this_month' ? 'bg-orange-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800' ?>">চলতি মাস</a>
                    <a href="?range=last_7_days" class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 transition <?= $range === 'last_7_days' ? 'bg-orange-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800' ?>">৭ দিন</a>
                    <a href="?range=yesterday" class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 transition <?= $range === 'yesterday' ? 'bg-orange-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800' ?>">গতকাল</a>
                    <a href="?range=today" class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 transition <?= $range === 'today' ? 'bg-orange-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800' ?>">আজ</a>
                </div>
            </div>

            <!-- Partner Franchise Scope & Courier Store Hero Card -->
            <?php require __DIR__ . '/includes/components/partner_branch_hero.php'; ?>

            <!-- Simple At-a-Glance Branch Summary & Staff Scorecard -->
            <?php require __DIR__ . '/includes/components/partner_simple_summary.php'; ?>

            <!-- Financial Metric Cards & 50/50 Banner -->
            <?php require __DIR__ . '/includes/components/partner_pnl_cards.php'; ?>

            <!-- Partner Branch Today Dispatch & Yesterday Short Piece Desk -->
            <?php require __DIR__ . '/includes/components/partner_daily_dispatch_desk.php'; ?>

            <!-- 30-Day Daily Parcel Lifecycle & Profit Breakdown -->
            <div class="my-6">
                <?php require __DIR__ . '/../includes/components/partner_daily_breakdown_table.php'; ?>
            </div>

            <!-- Partner Branch RTO Prevention & Return Saver Radar -->
            <?php require __DIR__ . '/includes/components/partner_rto_radar.php'; ?>

            <!-- Partner Branch Inventory Quota & Restock Desk -->
            <?php require __DIR__ . '/includes/components/partner_inventory_quota.php'; ?>

            <!-- Partner Product Wholesale & Margin Catalog -->
            <?php require __DIR__ . '/includes/components/partner_product_catalog.php'; ?>

            <!-- Branch Sub-Staff & Employee Accounts Management -->
            <?php require __DIR__ . '/includes/components/partner_staff_management.php'; ?>

            <!-- Branch Operational Expenses & MB Bills Section -->
            <?php require __DIR__ . '/includes/components/partner_branch_expenses.php'; ?>

            <!-- Legacy Team Members (if any) -->
            <?php if (!empty($teamMembers)) require __DIR__ . '/includes/components/partner_team_section.php'; ?>

            <!-- Official Monthly Settlement Slips Section -->
            <?php require __DIR__ . '/includes/components/partner_pnl_settlements.php'; ?>

            <!-- Transparent Facebook Ad Spend Ledger -->
            <div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fa-brands fa-facebook text-blue-600"></i> বিজ্ঞাপন খরচ খতিয়ান (Transparent Ad Ledger)
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">আপনার ক্যাম্পেইনে ঠিক যত ডলার ও টাকা খরচ হয়েছে তার সম্পূর্ণ লগ</p>
                    </div>
                    <span class="px-3 py-1 rounded-xl text-xs font-black bg-blue-50 dark:bg-blue-950/60 text-blue-600 font-mono">
                        মোট: $<?= number_format((float)$pnl['ad_spend_usd'], 2) ?> USD (৳<?= number_format((float)$pnl['ad_spend_bdt']) ?>)
                    </span>
                </div>

                <?php if (empty($adLedger)): ?>
                    <p class="text-xs text-gray-400 text-center py-6">এই সময়ের মধ্যে কোনো বিজ্ঞাপন খরচ রেকর্ড করা হয়নি।</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead><tr class="border-b border-gray-100 dark:border-slate-800 text-gray-400 uppercase text-[10px] tracking-wider">
                                <th class="py-2.5 px-3">তারিখ</th><th class="py-2.5 px-3">ক্যাম্পেইন ও প্ল্যাটফর্ম</th><th class="py-2.5 px-3 font-mono">ডলার ($)</th>
                                <th class="py-2.5 px-3 font-mono">রেট (৳)</th><th class="py-2.5 px-3 font-mono">মোট টাকা (৳)</th><th class="py-2.5 px-3">নোট / বিবরণ</th>
                            </tr></thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-slate-800 font-mono">
                                <?php foreach ($adLedger as $ad): if ((float)($ad['amount_usd'] ?? 0) <= 0.001) continue; ?>
                                    <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/40 transition">
                                        <td class="py-2.5 px-3 font-bold text-gray-900 dark:text-white"><?= htmlspecialchars((string)$ad['spend_date']) ?></td>
                                        <td class="py-2.5 px-3 font-sans"><span class="font-semibold block text-gray-800 dark:text-gray-200"><?= htmlspecialchars((string)$ad['campaign_name']) ?></span><span class="text-[10px] text-blue-600 capitalize"><?= htmlspecialchars((string)$ad['platform']) ?></span></td>
                                        <td class="py-2.5 px-3 font-bold text-blue-600">$<?= number_format((float)$ad['amount_usd'], 2) ?></td>
                                        <td class="py-2.5 px-3 text-gray-500">৳<?= number_format((float)$ad['exchange_rate'], 2) ?></td>
                                        <td class="py-2.5 px-3 font-bold text-gray-900 dark:text-white">৳<?= number_format((float)$ad['amount'], 2) ?></td>
                                        <td class="py-2.5 px-3 font-sans text-gray-500 dark:text-gray-400 text-[11px]"><?= htmlspecialchars((string)($ad['notes'] ?: '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
