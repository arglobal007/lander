<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner 50/50 Profit & Loss (P&L) Ledger
 * 100% Real-Time Transparent Accounting for Senior Managing Partners
 * Light Theme (Admin Aligned) - Strictly < 230 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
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

// Range Filter
$range = (string)($_GET['range'] ?? 'this_month');
$today = date('Y-m-d');

[$startDate, $endDate] = match ($range) {
    'today' => [$today, $today],
    'yesterday' => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
    'last_7_days' => [date('Y-m-d', strtotime('-6 days')), $today],
    default => [date('Y-m-01'), $today],
};

// Calculate PnL for Partner
$pnl = PartnerProfitService::calculatePartnerPnL($pdo, $partnerId, $startDate, $endDate, $tenantId);

// Fetch Sub-Staff for details
$subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);

// Fetch Recent Settlements
$settlements = PartnerSettlementService::getSettlements($pdo, $partnerId, 10);

$grossShare = (float)($pnl['partner_gross_share'] ?? 0);
$deductedSalary = (float)($pnl['sub_staff_total_salary'] ?? 0);
$diffDays = (int)($pnl['days_count'] ?? 1);
$isMonthlyView = !empty($pnl['is_full_month']);
$monthlySalaryBase = (float)($pnl['monthly_salary_base'] ?? 0);
$netShare = (float)($pnl['partner_net_payable'] ?? 0);

$pageTitle = 'লাভ-ক্ষতি (P&L) ও আর্থিক লেজার | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Top P&L Header Banner (Amber & Orange Gradient) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white p-6 sm:p-8 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20 text-white border border-white/30">
                    💰 স্বচ্ছ ৫০/৫০ লভ্যাংশ হিসাব
                </span>
                <span class="text-xs text-amber-100 font-semibold"><?= date('d M Y', strtotime($startDate)) ?> থেকে <?= date('d M Y', strtotime($endDate)) ?></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">ব্রাঞ্চ লাভ-ক্ষতি (P&L) কমান্ড ডেক</h1>
            <p class="text-sm text-amber-50 mt-1">
                <?= htmlspecialchars($partner['branch_name']) ?> ব্রাঞ্চের সমস্ত ডেলিভারি রেভিনিউ, কুরিয়ার চার্জ এবং সাব-স্টাফ বেতনের স্বচ্ছ রিয়েল-টাইম ব্যালেন্স।
            </p>
        </div>

        <!-- Range Buttons -->
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="daily_hishab.php" class="px-3 py-1.5 rounded-lg text-xs bg-white/20 hover:bg-white/30 text-white font-black border border-white/30 transition flex items-center gap-1.5 whitespace-nowrap shrink-0" title="দৈনিক বিজ্ঞাপন ও অর্ডার খাতা">
                <i class="fa-solid fa-book-open"></i>
                <span>দৈনিক হিসাব খাতা</span>
            </a>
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
            <a href="?range=<?= $rk ?>" class="px-3 py-1.5 rounded-lg text-xs whitespace-nowrap shrink-0 transition-all <?= $active ? 'bg-white text-amber-900 font-black shadow-xs' : 'bg-black/15 text-white hover:bg-black/25 font-bold' ?>">
                <?= $rl ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Core P&L Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 block">সফল ডেলিভারি রেভিনিউ</span>
            <div class="text-xl sm:text-2xl font-black text-slate-900 mt-1">৳<?= number_format((float)($pnl['delivered_revenue'] ?? 0), 0) ?></div>
            <div class="text-[11px] text-amber-600 font-bold mt-1"><?= number_format((int)($pnl['delivered_count'] ?? 0)) ?> টি পার্সেল ডেলিভার্ড</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 block">বিজ্ঞাপন খরচ (Ad Spend)</span>
                <a href="daily_hishab.php" class="text-[10px] font-bold text-indigo-600 hover:underline">দৈনিক খাতা →</a>
            </div>
            <div class="text-xl sm:text-2xl font-black text-indigo-700 font-mono mt-1">$<?= number_format((float)($pnl['ad_spend_usd'] ?? 0), 2) ?></div>
            <div class="text-[11px] text-slate-500 font-medium mt-1">৳<?= number_format((float)($pnl['ad_spend_bdt'] ?? 0), 0) ?> (ROAS: <?= (float)($pnl['roas'] ?? 0) ?>x)</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 block">আপনার ৫০% গ্রস শেয়ার</span>
            <div class="text-xl sm:text-2xl font-black text-amber-600 mt-1">৳<?= number_format($grossShare, 0) ?></div>
            <div class="text-[11px] text-slate-500 mt-1">৫০% চুক্তিভিত্তিক লভ্যাংশ</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 block">সাব-স্টাফ বেতন সমন্বয়</span>
            <div class="text-xl sm:text-2xl font-black text-rose-600 mt-1">৳<?= number_format($deductedSalary, 0) ?></div>
            <div class="text-[11px] text-slate-500 mt-1"><?= $isMonthlyView ? count($subStaff) . ' জন কর্মীর বেতন' : "আনুপাতিক ({$diffDays} দিন / ৩০)" ?></div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50/40 to-amber-100/50 border border-amber-300 shadow-xs">
            <span class="text-[11px] font-extrabold text-amber-900 uppercase tracking-wider block">নিট পেয়েবল লভ্যাংশ</span>
            <div class="text-2xl sm:text-3xl font-black text-amber-950 mt-1">৳<?= number_format($netShare, 0) ?></div>
            <div class="text-[11px] text-amber-900/80 font-bold mt-1">বেতন কর্তন পরবর্তী নিট</div>
        </div>
    </div>

    <!-- Transparent Financial Breakdown Table -->
    <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 pb-4 border-b border-stone-200">
            <i class="fa-solid fa-calculator text-amber-500"></i>
            আর্থিক হিসাব বিবরণী (Financial Breakdown)
        </h2>

        <div class="mt-4 space-y-3 text-xs text-slate-700">
            <div class="flex items-center justify-between py-2 border-b border-stone-100">
                <span class="text-slate-600 font-medium">১. মোট ডেলিভার্ড অর্ডার থেকে সংগৃহীত টাকা (COD Cash-In):</span>
                <span class="font-bold text-slate-900">৳<?= number_format((float)($pnl['delivered_revenue'] ?? 0), 2) ?></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-stone-100">
                <span class="text-slate-600 font-medium">২. পণ্যের পাইকারি ক্রয়মূল্য (COGS):</span>
                <span class="font-bold text-rose-600">- ৳<?= number_format((float)($pnl['cogs'] ?? 0), 2) ?></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-stone-100">
                <span class="text-slate-600 font-medium">৩. কুরিয়ার খরচ (এপিআই রিয়েল ফি + রিটার্ন লস):</span>
                <span class="font-bold text-rose-600 whitespace-nowrap shrink-0">- ৳<?= number_format((float)($pnl['total_courier_cost'] ?? 0), 2) ?></span>
            </div>
            <div class="flex items-center justify-between gap-2 py-2 border-b border-stone-100">
                <span class="text-slate-600 font-medium">৪. মেটা/ফেসবুক বিজ্ঞাপন খরচ (Ad Spend: $<?= number_format((float)($pnl['ad_spend_usd'] ?? 0), 2) ?>):</span>
                <span class="font-bold text-rose-600 whitespace-nowrap shrink-0">- ৳<?= number_format((float)($pnl['ad_spend_bdt'] ?? 0), 2) ?></span>
            </div>
            <div class="flex items-center justify-between gap-2 py-2 border-b border-stone-100">
                <span class="text-slate-600 font-medium">৫. ব্যবসার নেট অপারেটিং লাভ (Net Profit):</span>
                <span class="font-bold text-emerald-700 whitespace-nowrap shrink-0">৳<?= number_format((float)($pnl['business_net_profit'] ?? 0), 2) ?></span>
            </div>
            <div class="flex items-center justify-between gap-2 py-2 border-b border-stone-100">
                <span class="text-slate-600 font-medium">৬. ৫০% পার্টনারশিপ হারে আপনার গ্রস অংশ:</span>
                <span class="font-bold text-amber-700 whitespace-nowrap shrink-0">৳<?= number_format($grossShare, 2) ?></span>
            </div>
            <div class="flex items-center justify-between gap-2 py-2 border-b border-stone-100">
                <span class="text-slate-600 font-medium">৭. আপনার অধীনস্থ সাব-টিম এমপ্লয়িদের বেতন (<?= $isMonthlyView ? 'মাসিক পূর্ণ বেতন' : "আনুপাতিক {$diffDays} দিন (১/৩০ অংশ)" ?>):</span>
                <span class="font-bold text-rose-600 whitespace-nowrap shrink-0">- ৳<?= number_format($deductedSalary, 2) ?></span>
            </div>
            <div class="flex items-center justify-between py-3 border border-amber-300 bg-amber-50 px-4 rounded-xl">
                <span class="font-bold text-slate-900 text-sm">চূড়ান্ত পার্টনার উইথড্রযোগ্য নিট ব্যালেন্স:</span>
                <span class="font-black text-amber-950 text-lg">৳<?= number_format($netShare, 2) ?></span>
            </div>
        </div>
    </div>

    <!-- Settlement History Table -->
    <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 pb-4 border-b border-stone-200">
            <i class="fa-solid fa-receipt text-amber-500"></i>
            উইথড্র ও সেটেলমেন্ট রেকর্ড
        </h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="text-[11px] text-slate-600 uppercase bg-stone-50 border-b border-stone-200 font-bold">
                    <tr>
                        <th class="py-3 px-4 rounded-l-lg">স্লিপ নং</th>
                        <th class="py-3 px-4">তারিখ</th>
                        <th class="py-3 px-4">পরিমাণ</th>
                        <th class="py-3 px-4">পেমেন্ট মেথড</th>
                        <th class="py-3 px-4">স্ট্যাটাস</th>
                        <th class="py-3 px-4 rounded-r-lg text-right">রিসিট</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    <?php if (empty($settlements)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400 font-medium">এখনও কোনো সেটেলমেন্ট রিলিজ হয়নি।</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($settlements as $s): 
                        $sDate = !empty($s['paid_at']) ? (string)$s['paid_at'] : (!empty($s['created_at']) ? (string)$s['created_at'] : ($s['settlement_month'] . '-01'));
                        $sAmount = (float)($s['paid_amount'] ?? ($s['partner_net_payable'] ?? 0));
                        $isPaid = (($s['status'] ?? '') === 'paid');
                    ?>
                    <tr class="hover:bg-amber-50/40 transition-colors">
                        <td class="py-3 px-4 font-mono font-bold text-slate-900">#<?= (int)$s['id'] ?></td>
                        <td class="py-3 px-4 text-slate-500"><?= date('d M Y', strtotime($sDate)) ?></td>
                        <td class="py-3 px-4 font-bold text-amber-700">৳<?= number_format($sAmount, 2) ?></td>
                        <td class="py-3 px-4 text-slate-700 font-medium"><?= htmlspecialchars((string)($s['payout_method'] ?? 'Bank/Cash')) ?></td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $isPaid ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-900 border border-amber-200' ?>">
                                <?= $isPaid ? 'পরিশোধিত' : 'হিসাবকৃত' ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="../admin/partner_settlement_slip.php?id=<?= (int)$s['id'] ?>" target="_blank" class="text-xs font-bold text-amber-700 hover:text-amber-800 underline">ডাউনলোড</a>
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
