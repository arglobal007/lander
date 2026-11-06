<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner 50/50 Profit & Loss (P&L) Ledger
 * 100% Real-Time Transparent Accounting for Senior Managing Partners
 * FAANG Modular Architecture - Strictly < 280 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/partner_profit_service.php';
require_once __DIR__ . '/../includes/services/partner_settlement_service.php';
require_once __DIR__ . '/../includes/services/branch_expense_service.php';
require_once __DIR__ . '/../includes/services/branch_staff_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$tenantId = (int)$partner['tenant_id'];

$pdo = baby_katha_db();
PartnerProfitService::ensureSchema($pdo);

// Date Range Handling
$range = (string)($_GET['range'] ?? 'this_month');
$startDate = date('Y-m-01');
$endDate   = date('Y-m-d');

if ($range === 'today') {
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

$pnl = PartnerProfitService::calculatePartnerPnL($pdo, $partnerId, $startDate, $endDate, $tenantId);
$subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
$settlements = PartnerSettlementService::getSettlements($pdo, $partnerId, 10);
$totalStaffSalary = array_sum(array_column($subStaff, 'monthly_salary'));

// Calculate Net Share after Sub-staff Salaries
$grossShare = (float)($pnl['partner_gross_share'] ?? 0);
$netShare = max(0, $grossShare - $totalStaffSalary);

$pageTitle = 'লাভ-ক্ষতি (P&L) ও আর্থিক লেজার | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Top P&L Header Banner -->
    <div class="executive-card rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 border-emerald-500/40">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    💰 স্বচ্ছ ৫০/৫০ লভ্যাংশ হিসাব
                </span>
                <span class="text-xs text-slate-400"><?= date('d M Y', strtotime($startDate)) ?> থেকে <?= date('d M Y', strtotime($endDate)) ?></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">ব্রাঞ্চ লাভ-ক্ষতি (P&L) কমান্ড ডেক</h1>
            <p class="text-sm text-slate-300 mt-1">
                <?= htmlspecialchars($partner['branch_name']) ?> ব্রাঞ্চের সমস্ত ডেলিভারি রেভিনিউ, কুরিয়ার চার্জ এবং সাব-স্টাফ বেতনের স্বচ্ছ রিয়েল-টাইম ব্যালেন্স।
            </p>
        </div>

        <!-- Range Buttons -->
        <div class="flex flex-wrap items-center gap-2">
            <?php 
            $ranges = [
                'today' => 'আজ',
                'yesterday' => 'গতকাল',
                'last_7_days' => 'গত ৭ দিন',
                'this_month' => 'চলতি মাস',
            ];
            foreach ($ranges as $rk => $rl):
                $active = ($range === $rk);
            ?>
            <a href="?range=<?= $rk ?>" class="px-3 py-1.5 rounded-lg text-xs font-semibold <?= $active ? 'bg-emerald-600 text-white font-bold' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
                <?= $rl ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Core P&L Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="executive-card p-5 rounded-2xl">
            <span class="text-xs font-semibold text-slate-400">সফল ডেলিভারি রেভিনিউ</span>
            <div class="text-2xl font-black text-white mt-2">৳<?= number_format((float)($pnl['delivered_revenue'] ?? 0), 0) ?></div>
            <div class="text-xs text-emerald-400 mt-1"><?= number_format((int)($pnl['delivered_count'] ?? 0)) ?> টি পার্সেল ডেলিভার্ড</div>
        </div>

        <div class="executive-card p-5 rounded-2xl">
            <span class="text-xs font-semibold text-slate-400">আপনার ৫০% গ্রস শেয়ার</span>
            <div class="text-2xl font-black text-cyan-400 mt-2">৳<?= number_format($grossShare, 0) ?></div>
            <div class="text-xs text-slate-400 mt-1">৫০% চুক্তিভিত্তিক লভ্যাংশ</div>
        </div>

        <div class="executive-card p-5 rounded-2xl">
            <span class="text-xs font-semibold text-slate-400">সাব-স্টাফ বেতন সমন্বয়</span>
            <div class="text-2xl font-black text-rose-400 mt-2">৳<?= number_format($totalStaffSalary, 0) ?></div>
            <div class="text-xs text-slate-400 mt-1"><?= count($subStaff) ?> জন কর্মীর মাসিক বেতন</div>
        </div>

        <div class="executive-card p-5 rounded-2xl bg-gradient-to-br from-emerald-950/40 to-slate-900 border-emerald-500/40">
            <span class="text-xs font-bold text-emerald-300 uppercase tracking-wider">আপনার নিট পেয়েবল লভ্যাংশ</span>
            <div class="text-3xl font-black text-emerald-400 mt-2">৳<?= number_format($netShare, 0) ?></div>
            <div class="text-xs text-emerald-300/80 mt-1">বেতন কর্তন পরবর্তী নিট ব্যালেন্স</div>
        </div>
    </div>

    <!-- Transparent Financial Breakdown Table -->
    <div class="executive-card rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white flex items-center gap-2 pb-4 border-b border-slate-800">
            <i class="fa-solid fa-calculator text-emerald-400"></i>
            আর্থিক হিসাব বিবরণী (Financial Breakdown)
        </h2>

        <div class="mt-4 space-y-3 text-xs text-slate-300">
            <div class="flex items-center justify-between py-2 border-b border-slate-800/60">
                <span class="text-slate-400">১. মোট ডেলিভার্ড অর্ডার থেকে সংগৃহীত টাকা (COD Cash-In):</span>
                <span class="font-bold text-white">৳<?= number_format((float)($pnl['delivered_revenue'] ?? 0), 2) ?></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-800/60">
                <span class="text-slate-400">২. ৫০% পার্টনারশিপ হারে আপনার অংশ:</span>
                <span class="font-bold text-cyan-400">৳<?= number_format($grossShare, 2) ?></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-800/60">
                <span class="text-slate-400">৩. আপনার অধীনস্থ সাব-টিম এমপ্লয়িদের বেতন:</span>
                <span class="font-bold text-rose-400">- ৳<?= number_format($totalStaffSalary, 2) ?></span>
            </div>
            <div class="flex items-center justify-between py-3 border-t-2 border-slate-700 bg-slate-900/60 px-4 rounded-xl">
                <span class="font-bold text-white text-sm">চূড়ান্ত পার্টনার উইথড্রযোগ্য নিট ব্যালেন্স:</span>
                <span class="font-black text-emerald-400 text-lg">৳<?= number_format($netShare, 2) ?></span>
            </div>
        </div>
    </div>

    <!-- Settlement History Table -->
    <div class="executive-card rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white flex items-center gap-2 pb-4 border-b border-slate-800">
            <i class="fa-solid fa-receipt text-cyan-400"></i>
            উইথড্র ও সেটেলমেন্ট রেকর্ড
        </h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="text-[11px] text-slate-400 uppercase bg-slate-800/40">
                    <tr>
                        <th class="py-3 px-4 rounded-l-lg">স্লিপ নং</th>
                        <th class="py-3 px-4">তারিখ</th>
                        <th class="py-3 px-4">পরিমাণ</th>
                        <th class="py-3 px-4">পেমেন্ট মেথড</th>
                        <th class="py-3 px-4">স্ট্যাটাস</th>
                        <th class="py-3 px-4 rounded-r-lg text-right">রিসিট</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50">
                    <?php if (empty($settlements)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">এখনও কোনো সেটেলমেন্ট রিলিজ হয়নি।</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($settlements as $s): ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="py-3 px-4 font-mono font-bold text-white">#<?= (int)$s['id'] ?></td>
                        <td class="py-3 px-4 text-slate-400"><?= date('d M Y', strtotime((string)$s['settled_at'])) ?></td>
                        <td class="py-3 px-4 font-bold text-emerald-400">৳<?= number_format((float)$s['amount'], 2) ?></td>
                        <td class="py-3 px-4 text-slate-300"><?= htmlspecialchars($s['payment_method'] ?? 'Bank') ?></td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">পরিশোধিত</span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="../admin/partner_settlement_slip.php?id=<?= (int)$s['id'] ?>" target="_blank" class="text-xs font-semibold text-cyan-400 hover:underline">ডাউনলোড</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
