<?php
declare(strict_types=1);

/**
 * Enterprise Profit & Loss (P&L) Command Center
 * Matches Misty Rani Shop financial analytics standard.
 * Strictly < 190 lines (FAANG Modular Rule 3).
 *
 * @version 3.527.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/finance_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$flashMessage = '';

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if ($activeTenantId <= 0) $activeTenantId = 1;

// Handle Ad Spend Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_spend') {
    $spendDate = trim((string)($_POST['spend_date'] ?? date('Y-m-d')));
    $amountBdt = (float)($_POST['amount_bdt'] ?? 0);
    $amountUsd = (float)($_POST['amount_usd'] ?? 0);
    $platform = trim((string)($_POST['platform'] ?? 'facebook'));
    $notes = trim((string)($_POST['notes'] ?? ''));

    if ($amountBdt <= 0 && $amountUsd > 0) {
        $amountBdt = $amountUsd * 122.0; // standard USD/BDT conversion
    }

    if ($amountBdt > 0) {
        FinanceService::recordAdSpend($pdo, $spendDate, $amountBdt, $amountUsd, $platform, $notes, $activeTenantId);
        $flashMessage = 'খরচ সফলভাবে যুক্ত হয়েছে!';
    }
}

// Date Filters
$range = $_GET['range'] ?? 'this_month';
$startDate = null;
$endDate = date('Y-m-d');

if ($range === 'today') {
    $startDate = date('Y-m-d');
} elseif ($range === 'yesterday') {
    $startDate = date('Y-m-d', strtotime('-1 day'));
    $endDate = $startDate;
} elseif ($range === 'last_7_days') {
    $startDate = date('Y-m-d', strtotime('-7 days'));
} elseif ($range === 'this_month') {
    $startDate = date('Y-m-01');
} elseif ($range === 'custom') {
    $startDate = !empty($_GET['start_date']) ? $_GET['start_date'] : null;
    $endDate = !empty($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
}

$summary = FinanceService::calculateSummary($pdo, $startDate, $endDate, $activeTenantId);
$dailyRecords = FinanceService::getDailyBreakdown($pdo, 14, $activeTenantId);

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 space-y-6">
  <!-- Title & Action Bar Banner -->
  <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-gradient-to-r from-slate-900 via-stone-900 to-amber-950 p-5 md:p-6 rounded-2xl border border-amber-900/40 shadow-lg text-white">
    <div>
      <div class="flex items-center gap-2 mb-1">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-500/20 text-amber-300 border border-amber-500/30">
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Misty Rani Shop
        </span>
        <span class="text-xs text-amber-200/60 font-medium">| Financial Intelligence</span>
      </div>
      <h1 class="text-xl md:text-2xl font-black text-white tracking-tight flex items-center gap-2">
        <i class="fa-solid fa-chart-line text-amber-400"></i>
        <span>প্রফিট অ্যান্ড লস (P&L) ও আর্থিক খতিয়ান</span>
      </h1>
      <p class="text-xs md:text-sm text-stone-300 mt-0.5">আসল বিক্রয়, পণ্যের কেনা খরচ, কুরিয়ার চার্জ, বিজ্ঞাপন ও নেট লাভের হিসাব।</p>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
      <!-- Quick Filter Pills -->
      <a href="?range=today" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $range === 'today' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-800 text-stone-300 hover:bg-stone-700 border border-stone-700' ?>">আজকে</a>
      <a href="?range=last_7_days" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $range === 'last_7_days' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-800 text-stone-300 hover:bg-stone-700 border border-stone-700' ?>">গত ৭ দিন</a>
      <a href="?range=this_month" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $range === 'this_month' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-800 text-stone-300 hover:bg-stone-700 border border-stone-700' ?>">এই মাস</a>
      <button onclick="document.getElementById('spendModal').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white text-xs font-bold hover:from-emerald-700 hover:to-teal-800 shadow-md transition active:scale-95 flex items-center gap-1.5 cursor-pointer">
        <i class="fa-solid fa-plus text-[10px]"></i> খরচ / Ad Spend যোগ করুন
      </button>
    </div>
  </div>

  <?php if ($flashMessage): ?>
    <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold shadow-xs"><?= htmlspecialchars($flashMessage) ?></div>
  <?php endif; ?>

  <!-- Key P&L Summary Cards Component -->
  <?php require __DIR__ . '/includes/components/pnl/pnl_summary_cards.php'; ?>

  <!-- Daily Breakdown Table & Mobile Cards -->
  <div class="bg-white rounded-2xl shadow-sm border border-stone-200 overflow-hidden">
    <div class="p-4 border-b border-stone-100 flex justify-between items-center bg-stone-50/50">
      <div class="flex items-center gap-2">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 text-xs">
          <i class="fa-solid fa-calendar-days"></i>
        </span>
        <h2 class="text-sm font-bold text-slate-800">দৈনিক পারফরম্যান্স ও লাভ-ক্ষতি (গত ১৪ দিন)</h2>
      </div>
      <button onclick="window.print()" class="text-xs font-bold text-slate-600 hover:text-slate-900 border border-stone-200 bg-white px-2.5 py-1 rounded-lg shadow-2xs transition flex items-center gap-1 cursor-pointer">
        <i class="fa-solid fa-print text-amber-600"></i> প্রিন্ট রিপোর্ট
      </button>
    </div>

    <!-- Mobile Dual-View Daily Cards (block md:hidden) -->
    <div class="block md:hidden p-4 space-y-3">
      <?php if (!empty($dailyRecords)): ?>
        <?php foreach ($dailyRecords as $day): ?>
          <div class="rounded-xl border border-stone-200 bg-white p-3.5 shadow-xs space-y-2.5">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-1.5 font-bold text-slate-800 text-xs">
                <i class="fa-regular fa-calendar text-amber-600 text-[11px]"></i>
                <span><?= htmlspecialchars($day['day']) ?></span>
              </div>
              <span class="font-mono font-bold text-xs <?= $day['est_net_profit'] > 0 ? 'text-emerald-700 bg-emerald-50 border border-emerald-200' : 'text-slate-600 bg-stone-100' ?> px-2 py-0.5 rounded-md">
                লাভ: ৳ <?= number_format($day['est_net_profit']) ?>
              </span>
            </div>

            <div class="grid grid-cols-3 gap-2 py-2 px-2.5 bg-stone-50/70 rounded-lg border border-stone-100 text-center text-xs">
              <div>
                <span class="text-[10px] text-slate-400 font-bold block uppercase">অর্ডার</span>
                <span class="font-bold text-slate-700"><?= $day['orders_count'] ?> টি</span>
              </div>
              <div>
                <span class="text-[10px] text-slate-400 font-bold block uppercase">ডেলিভার্ড</span>
                <span class="font-bold text-emerald-600"><?= $day['delivered'] ?> টি</span>
              </div>
              <div>
                <span class="text-[10px] text-slate-400 font-bold block uppercase">রিটার্ন</span>
                <span class="font-bold text-rose-500"><?= $day['returned'] ?> টি</span>
              </div>
            </div>

            <div class="flex items-center justify-between pt-1 border-t border-stone-100 text-xs">
              <span class="text-slate-500 font-medium">বিক্রয় রেভিনিউ:</span>
              <span class="font-mono font-bold text-slate-900">৳ <?= number_format($day['revenue'], 2) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="py-8 text-center text-xs text-slate-400 bg-stone-50 rounded-xl border border-dashed border-stone-200">এই সময়সীমার মধ্যে কোনো সেলস রেকর্ড পাওয়া যায়নি।</div>
      <?php endif; ?>
    </div>

    <!-- Desktop View (hidden md:block) -->
    <div class="hidden md:block overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-stone-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-stone-200">
          <tr>
            <th class="py-3 px-4">তারিখ</th>
            <th class="py-3 px-4 text-center">মোট অর্ডার</th>
            <th class="py-3 px-4 text-center">ডেলিভার্ড</th>
            <th class="py-3 px-4 text-center">রিটার্ন</th>
            <th class="py-3 px-4 text-right">বিক্রয় (৳)</th>
            <th class="py-3 px-4 text-right">আনুমানিক লাভ (৳)</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
          <?php if (!empty($dailyRecords)): ?>
            <?php foreach ($dailyRecords as $day): ?>
              <tr class="hover:bg-amber-50/30 transition">
                <td class="py-3 px-4 font-bold text-slate-800"><?= htmlspecialchars($day['day']) ?></td>
                <td class="py-3 px-4 text-center font-semibold text-slate-700"><?= $day['orders_count'] ?></td>
                <td class="py-3 px-4 text-center text-emerald-600 font-bold"><?= $day['delivered'] ?></td>
                <td class="py-3 px-4 text-center text-rose-500 font-bold"><?= $day['returned'] ?></td>
                <td class="py-3 px-4 text-right font-mono font-bold text-slate-800">৳ <?= number_format($day['revenue'], 2) ?></td>
                <td class="py-3 px-4 text-right font-mono font-bold <?= $day['est_net_profit'] > 0 ? 'text-emerald-600' : 'text-slate-500' ?>">
                  ৳ <?= number_format($day['est_net_profit'], 2) ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="py-8 text-center text-slate-400">এই সময়সীমার মধ্যে কোনো সেলস রেকর্ড পাওয়া যায়নি।</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Spend Modal Component -->
<?php require __DIR__ . '/includes/components/pnl/pnl_spend_modal.php'; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>