<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Command Dashboard
 * Central Branch Operations, Team Hierarchy & Real-Time Financials
 * FAANG Modular Architecture - Strictly < 280 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/partner_profit_service.php';
require_once __DIR__ . '/../includes/services/branch_staff_service.php';
require_once __DIR__ . '/../includes/services/branch_courier_service.php';
require_once __DIR__ . '/../includes/services/employee_page_assignment_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$tenantId = (int)$partner['tenant_id'];

$pdo = baby_katha_db();
PartnerProfitService::ensureSchema($pdo);

// 1. Fetch Real-time Metrics & PnL for current month
$startDate = date('Y-m-01');
$endDate   = date('Y-m-d');
$pnl = PartnerProfitService::calculatePartnerPnL($pdo, $partnerId, $startDate, $endDate, $tenantId);

// 2. Fetch Partner's Sub-Staff (Team Members under this Partner)
$subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
$staffIds = array_column($subStaff, 'id');

// 3. Fetch Recent Branch Orders
$teamInSql = "({$partnerId}" . (!empty($staffIds) ? (',' . implode(',', array_map('intval', $staffIds))) : '') . ")";
$storeId = (int)($partner['pathao_store_id'] ?? 0);
$partnerFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerId, $tenantId);
$fbIds = array_column($partnerFbs, 'id');

$scopeParts = ["o.assigned_employee_id IN {$teamInSql}"];
if ($branchId > 0) {
    $scopeParts[] = "(o.branch_id = {$branchId} AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id IN {$teamInSql}))";
}
if ($storeId > 0) {
    $scopeParts[] = "(o.courier_store_id = '{$storeId}' AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id IN {$teamInSql}))";
}
if (!empty($fbIds)) {
    $fbInSql = implode(',', array_map('intval', $fbIds));
    $scopeParts[] = "(o.fb_page_id IN ({$fbInSql}) AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id IN {$teamInSql}))";
}
$scopeSql = "(" . implode(' OR ', $scopeParts) . ")";

$recentSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount, o.status, o.order_date, e.name AS staff_name
              FROM orders o
              LEFT JOIN employees e ON e.id = o.assigned_employee_id
              WHERE {$scopeSql} AND o.deleted_at IS NULL
              ORDER BY o.id DESC LIMIT 8";
$recentStmt = $pdo->query($recentSql);
$recentOrders = $recentStmt ? ($recentStmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

// 4. Today's Specific Count
$todaySql = "SELECT COUNT(*) FROM orders o WHERE {$scopeSql} AND DATE(o.order_date) = CURDATE() AND o.deleted_at IS NULL";
$todayStmt = $pdo->query($todaySql);
$todayOrderCount = $todayStmt ? (int)$todayStmt->fetchColumn() : 0;

$pageTitle = 'ড্যাশবোর্ড | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Executive Welcome & Branch Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 border border-emerald-500/30 p-6 sm:p-8 shadow-2xl">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                        🏢 ব্রাঞ্চ এক্সিকিউটিভ ডেক
                    </span>
                    <span class="text-xs text-slate-400">লাইভ সিঙ্ক সক্রিয়</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                    স্বাগতম, <span class="text-emerald-400"><?= htmlspecialchars($partner['name']) ?></span>!
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    আপনি <span class="text-white font-semibold underline decoration-emerald-400"><?= htmlspecialchars($partner['branch_name']) ?></span>-এর পূর্ণাঙ্গ পার্টনার হিসেবে ব্রাঞ্চ ও সাব-টিম পরিচালনা করছেন।
                </p>
            </div>

            <!-- Quick Action Toolbar -->
            <div class="flex flex-wrap items-center gap-3">
                <a href="courier.php" class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/30 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span>পার্সেল এন্ট্রি</span>
                </a>
                <a href="employees.php" class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>নতুন কর্মী</span>
                </a>
                <a href="pnl.php" class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-cyan-950/60 hover:bg-cyan-900/60 text-cyan-300 border border-cyan-500/30 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>P&L রিপোর্ট</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 6 Real-time Financial & Operational Metric Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="executive-card p-4 rounded-xl flex flex-col justify-between">
            <span class="text-xs font-semibold text-slate-400">আজকের অর্ডার</span>
            <div class="text-2xl font-black text-white mt-2"><?= number_format($todayOrderCount) ?></div>
            <span class="text-[11px] text-emerald-400 mt-1 flex items-center gap-1">
                <i class="fa-solid fa-clock"></i> আজকের মোট
            </span>
        </div>

        <div class="executive-card p-4 rounded-xl flex flex-col justify-between">
            <span class="text-xs font-semibold text-slate-400">মোট ডেলিভারি</span>
            <div class="text-2xl font-black text-emerald-400 mt-2"><?= number_format((int)($pnl['delivered_count'] ?? 0)) ?></div>
            <span class="text-[11px] text-slate-400 mt-1">সফল পার্সেল</span>
        </div>

        <div class="executive-card p-4 rounded-xl flex flex-col justify-between">
            <span class="text-xs font-semibold text-slate-400">ডেলিভার্ড সেলস</span>
            <div class="text-2xl font-black text-white mt-2">৳<?= number_format((float)($pnl['delivered_revenue'] ?? 0), 0) ?></div>
            <span class="text-[11px] text-cyan-400 mt-1">চলতি মাস</span>
        </div>

        <div class="executive-card p-4 rounded-xl flex flex-col justify-between border-emerald-500/30 bg-emerald-950/20">
            <span class="text-xs font-semibold text-emerald-300">আপনার ৫০% শেয়ার</span>
            <div class="text-2xl font-black text-emerald-400 mt-2">৳<?= number_format((float)($pnl['partner_gross_share'] ?? 0), 0) ?></div>
            <span class="text-[11px] text-emerald-300/80 mt-1">গ্রস লভ্যাংশ</span>
        </div>

        <div class="executive-card p-4 rounded-xl flex flex-col justify-between">
            <span class="text-xs font-semibold text-slate-400">আমার সাব-টিম</span>
            <div class="text-2xl font-black text-indigo-400 mt-2"><?= count($subStaff) ?> জন</div>
            <span class="text-[11px] text-indigo-300 mt-1">অধীনস্থ কর্মী</span>
        </div>

        <div class="executive-card p-4 rounded-xl flex flex-col justify-between">
            <span class="text-xs font-semibold text-slate-400">পিকআপ স্টোর</span>
            <div class="text-lg font-black text-amber-400 mt-2 truncate">#<?= (int)($partner['pathao_store_id'] ?? 0) ?></div>
            <span class="text-[11px] text-slate-400 mt-1 truncate">পাঠাও লকড</span>
        </div>
    </div>

    <!-- Sub-Staff Management Section -->
    <div class="executive-card rounded-2xl p-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-users text-emerald-400"></i>
                    আমার ব্রাঞ্চের টিম ও কর্মীগণ (Sub-Staff)
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">আপনার অধীনে পরিচালিত কর্মী যাদের খরচ ও পারফরম্যান্স আপনার ব্রাঞ্চের সাথে যুক্ত।</p>
            </div>
            <a href="employees.php" class="text-xs font-bold text-emerald-400 hover:text-emerald-300 flex items-center gap-1">
                <span>টিম পরিচালনা</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <?php if (empty($subStaff)): ?>
            <div class="py-8 text-center text-slate-500 text-sm">
                <i class="fa-solid fa-user-group text-2xl mb-2 text-slate-600 block"></i>
                বর্তমানে আপনার অধীনে কোনো কর্মী নেই। <a href="employees.php" class="text-emerald-400 underline font-semibold">নতুন কর্মী যুক্ত করুন</a>।
            </div>
            <?php else: ?>
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="text-[11px] text-slate-400 uppercase bg-slate-800/40">
                    <tr>
                        <th class="py-3 px-4 rounded-l-lg">কর্মী নাম ও আইডি</th>
                        <th class="py-3 px-4">পদবী</th>
                        <th class="py-3 px-4">ফোন নাম্বার</th>
                        <th class="py-3 px-4">মাসিক বেতন</th>
                        <th class="py-3 px-4">স্ট্যাটাস</th>
                        <th class="py-3 px-4 rounded-r-lg text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50">
                    <?php foreach ($subStaff as $staff): ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="py-3 px-4 font-semibold text-white flex items-center gap-2">
                            <span class="w-7 h-7 rounded-full bg-indigo-500/20 text-indigo-400 flex items-center justify-center font-bold text-[11px]">
                                <?= mb_substr($staff['name'], 0, 1) ?>
                            </span>
                            <span><?= htmlspecialchars($staff['name']) ?> (ID #<?= (int)$staff['id'] ?>)</span>
                        </td>
                        <td class="py-3 px-4 text-slate-300"><?= htmlspecialchars($staff['role_key'] ?? 'Order Manager') ?></td>
                        <td class="py-3 px-4 text-slate-400"><?= htmlspecialchars($staff['phone'] ?? 'N/A') ?></td>
                        <td class="py-3 px-4 font-bold text-emerald-400">৳<?= number_format((float)($staff['monthly_salary'] ?? 0), 0) ?></td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">সক্রিয়</span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="employees.php?edit_id=<?= (int)$staff['id'] ?>" class="text-xs font-semibold text-slate-400 hover:text-emerald-400">এডিট</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Orders Section -->
    <div class="executive-card rounded-2xl p-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-cyan-400"></i>
                    সাম্প্রতিক ব্রাঞ্চ অর্ডারসমূহ
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">আপনার ব্রাঞ্চ ও সাব-টিমের সর্বশেষ বুক করা অর্ডারসমূহ।</p>
            </div>
            <a href="orders.php" class="text-xs font-bold text-emerald-400 hover:text-emerald-300 flex items-center gap-1">
                <span>সব অর্ডার দেখুন</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <?php if (empty($recentOrders)): ?>
            <div class="py-8 text-center text-slate-500 text-sm">
                <i class="fa-solid fa-box-open text-2xl mb-2 text-slate-600 block"></i>
                এখনও কোনো সাম্প্রতিক অর্ডার নেই।
            </div>
            <?php else: ?>
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="text-[11px] text-slate-400 uppercase bg-slate-800/40">
                    <tr>
                        <th class="py-3 px-4 rounded-l-lg">অর্ডার #</th>
                        <th class="py-3 px-4">গ্রাহক</th>
                        <th class="py-3 px-4">ফোন</th>
                        <th class="py-3 px-4">মূল্য</th>
                        <th class="py-3 px-4">কর্মী</th>
                        <th class="py-3 px-4">স্ট্যাটাস</th>
                        <th class="py-3 px-4 rounded-r-lg text-right">তারিখ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50">
                    <?php foreach ($recentOrders as $ro): 
                        $st = strtolower((string)$ro['status']);
                        $badgeClass = 'bg-slate-700 text-slate-300';
                        if (in_array($st, ['delivered', 'completed'])) $badgeClass = 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30';
                        elseif (in_array($st, ['returned'])) $badgeClass = 'bg-rose-500/20 text-rose-400 border border-rose-500/30';
                        elseif (in_array($st, ['processing', 'pending'])) $badgeClass = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
                    ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="py-3 px-4 font-mono font-bold text-white"><?= htmlspecialchars($ro['order_number'] ?? ('#' . $ro['id'])) ?></td>
                        <td class="py-3 px-4 text-slate-200"><?= htmlspecialchars($ro['customer_name'] ?? 'N/A') ?></td>
                        <td class="py-3 px-4 font-mono text-slate-400"><?= htmlspecialchars($ro['customer_phone'] ?? 'N/A') ?></td>
                        <td class="py-3 px-4 font-bold text-emerald-400">৳<?= number_format((float)($ro['total_amount'] ?? 0), 0) ?></td>
                        <td class="py-3 px-4 text-slate-400"><?= htmlspecialchars($ro['staff_name'] ?? 'Self') ?></td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $badgeClass ?>">
                                <?= htmlspecialchars(ucfirst($ro['status'] ?? 'Pending')) ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right text-slate-400 text-[11px]">
                            <?= date('d M, h:i A', strtotime((string)$ro['order_date'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

</main>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
