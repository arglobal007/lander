<?php
declare(strict_types=1);

/**
 * Enterprise Profit & Loss (P&L) Command Center
 * Matches Misty Rani Shop financial analytics standard.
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

<div class="space-y-6">
  <!-- Title & Action Bar -->
  <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
    <div>
      <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
        <i class="fa-solid fa-chart-line text-indigo-600"></i>
        <span>প্রফিট অ্যান্ড লস (P&L) ও আর্থিক খতিয়ান</span>
      </h1>
      <p class="text-xs text-slate-500 mt-1">আসল বিক্রয়, কেনা খরচ, কুরিয়ার চার্জ ও নেট লাভের হিসাব</p>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
      <!-- Quick Filter Pills -->
      <a href="?range=today" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $range === 'today' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">আজকে</a>
      <a href="?range=last_7_days" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $range === 'last_7_days' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">গত ৭ দিন</a>
      <a href="?range=this_month" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $range === 'this_month' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">এই মাস</a>
      <button onclick="document.getElementById('spendModal').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-sm flex items-center gap-1.5">
        <i class="fa-solid fa-plus"></i> খরচ / Ad Spend যোগ করুন
      </button>
    </div>
  </div>

  <?php if ($flashMessage): ?>
    <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold"><?= htmlspecialchars($flashMessage) ?></div>
  <?php endif; ?>

  <!-- Key P&L Summary Cards Component -->
  <?php require __DIR__ . '/includes/components/pnl/pnl_summary_cards.php'; ?>


  <!-- Daily Breakdown Table -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex justify-between items-center">
      <h2 class="text-sm font-bold text-slate-800">দৈনিক পারফরম্যান্স ও লাভ-ক্ষতি (গত ১৪ দিন)</h2>
      <button onclick="window.print()" class="text-xs font-semibold text-slate-500 hover:text-slate-800 flex items-center gap-1">
        <i class="fa-solid fa-print"></i> প্রিন্ট রিপোর্ট
      </button>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
          <tr>
            <th class="py-3 px-4">তারিখ</th>
            <th class="py-3 px-4 text-center">মোট অর্ডার</th>
            <th class="py-3 px-4 text-center">ডেলিভার্ড</th>
            <th class="py-3 px-4 text-center">রিটার্ন</th>
            <th class="py-3 px-4 text-right">বিক্রয় (৳)</th>
            <th class="py-3 px-4 text-right">আনুমানিক লাভ (৳)</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!empty($dailyRecords)): ?>
            <?php foreach ($dailyRecords as $day): ?>
              <tr class="hover:bg-slate-50/80 transition">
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
