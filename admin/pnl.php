<?php
declare(strict_types=1);

/**
 * Enterprise Profit & Loss (P&L) Command Center
 * Realized Cohort Financial Lifecycle Architecture with Multi-Asset Scoping.
 * Strictly < 240 lines (FAANG Modular Rule 3).
 *
 * @version 3.549.0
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
    baby_katha_require_csrf();
    $spendDate = trim((string)($_POST['spend_date'] ?? date('Y-m-d')));
    $amountBdt = (float)($_POST['amount_bdt'] ?? 0);
    $amountUsd = (float)($_POST['amount_usd'] ?? 0);
    $platform = trim((string)($_POST['platform'] ?? 'facebook'));
    $notes = trim((string)($_POST['notes'] ?? ''));
    $empId = !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null;
    $lpId = !empty($_POST['landing_page_id']) ? (int)$_POST['landing_page_id'] : null;

    if ($amountBdt <= 0 && $amountUsd > 0) $amountBdt = $amountUsd * 123.0;

    if ($amountBdt > 0) {
        FinanceService::recordAdSpend($pdo, $spendDate, $amountBdt, $amountUsd, $platform, $notes, $activeTenantId, $empId, $lpId);
        $flashMessage = 'বিজ্ঞাপন খরচ সফলভাবে যুক্ত হয়েছে!';
    }
}

// Scoping & Filters
$employeeId = (int)($_GET['employee_id'] ?? 0);
$channelKey = trim((string)($_GET['channel'] ?? 'all'));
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

$currentAdmin = baby_katha_current_admin() ?? [];
$filterOptions = FinanceService::getFilterOptions($pdo, $activeTenantId, $employeeId);
require_once __DIR__ . '/includes/services/partner_pnl_helper.php';
$isPartnerPnl = PartnerPnlHelper::applyScope($pdo, $currentAdmin, $employeeId, $filterOptions);
$summary = FinanceService::calculateSummary($pdo, $startDate, $endDate, $activeTenantId, $employeeId, $channelKey);
$dailyRecords = FinanceService::getDailyBreakdown($pdo, 14, $activeTenantId, $employeeId, $channelKey, $startDate, $endDate);

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 space-y-6">
  <!-- Title & Action Bar Banner: Orange-White Luxury Theme Header -->
  <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 bg-white p-5 md:p-6 rounded-2xl border border-orange-200/80 shadow-xs">
    <div>
      <div class="flex items-center gap-2 mb-1">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200">
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($projectName) ?>
        </span>
        <span class="text-xs text-slate-500 font-medium">| Financial Intelligence (Cohort Realized)</span>
      </div>
      <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
        <i class="fa-solid fa-chart-line text-orange-500"></i>
        <span>প্রফিট অ্যান্ড লস (P&L) ও রিয়েলাইজড খতিয়ান</span>
      </h1>
      <p class="text-xs md:text-sm text-slate-500 mt-0.5">ডেলিভারি লাইফসাইকেল অনুযায়ী আসল ক্যাশ কালেকশন, রিটার্ন ক্ষতি ও নিট লাভের হিসাব।</p>
    </div>

    <!-- Scoped Filters & Action Buttons -->
    <form method="GET" class="flex items-center gap-2 flex-wrap">
      <input type="hidden" name="range" value="<?= htmlspecialchars($range) ?>">

      <!-- Employee Selector -->
      <div class="flex items-center gap-1 bg-orange-50/60 border border-orange-200 px-2 py-1 rounded-xl text-xs font-bold text-slate-700">
        <label for="pnlEmpFilter" class="sr-only">কর্মী বাছাই করুন</label>
        <i class="fa-solid fa-user-tie text-orange-500 text-[11px]"></i>
        <select id="pnlEmpFilter" name="employee_id" aria-label="কর্মী বাছাই করুন" onchange="this.form.submit()" class="bg-transparent border-none text-xs font-bold text-slate-800 focus:ring-0 cursor-pointer outline-hidden">
          <?php if (empty($isPartnerPnl)): ?>
          <option value="0">সকল কর্মী (All Staff)</option>
          <?php endif; ?>
          <?php foreach ($filterOptions['employees'] as $emp): ?>
            <option value="<?= (int)$emp['id'] ?>" <?= $employeeId === (int)$emp['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($emp['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Channel / Asset Drilldown Selector -->
      <div class="flex items-center gap-1 bg-orange-50/60 border border-orange-200 px-2 py-1 rounded-xl text-xs font-bold text-slate-700">
        <label for="pnlChannelFilter" class="sr-only">চ্যানেল ফিল্টার</label>
        <i class="fa-solid fa-layer-group text-amber-500 text-[11px]"></i>
        <select id="pnlChannelFilter" name="channel" aria-label="চ্যানেল ফিল্টার" onchange="this.form.submit()" class="bg-transparent border-none text-xs font-bold text-slate-800 focus:ring-0 cursor-pointer outline-hidden">
          <option value="all">সব পেজ ও চ্যানেল (All)</option>
          <optgroup label="📄 ল্যান্ডিং পেজসমূহ">
            <?php foreach ($filterOptions['landing_pages'] as $lp): ?>
              <option value="lp_<?= (int)$lp['id'] ?>" <?= $channelKey === ('lp_' . $lp['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($lp['title']) ?>
              </option>
            <?php endforeach; ?>
          </optgroup>
          <optgroup label="📱 ফেসবুক পেজসমূহ">
            <?php foreach ($filterOptions['fb_pages'] as $fb): ?>
              <option value="fb_<?= (int)$fb['id'] ?>" <?= $channelKey === ('fb_' . $fb['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($fb['name']) ?>
              </option>
            <?php endforeach; ?>
          </optgroup>
          <optgroup label="📞 অন্যান্য চ্যানেল">
            <option value="free_call" <?= $channelKey === 'free_call' ? 'selected' : '' ?>>📞 ফ্রি কল / ফোন অর্ডার (Ad Spend ৳0)</option>
            <option value="website" <?= $channelKey === 'website' ? 'selected' : '' ?>>🌐 মূল ওয়েবসাইট (Direct)</option>
          </optgroup>
        </select>
      </div>

      <!-- Quick Date Pills -->
      <div class="flex items-center gap-1">
        <a href="?range=today&employee_id=<?= $employeeId ?>&channel=<?= urlencode($channelKey) ?>" class="px-2.5 py-1.5 rounded-xl text-xs font-bold transition <?= $range === 'today' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-xs' : 'bg-orange-50/60 text-slate-700 hover:bg-orange-100 border border-orange-200' ?>">আজকে</a>
        <a href="?range=last_7_days&employee_id=<?= $employeeId ?>&channel=<?= urlencode($channelKey) ?>" class="px-2.5 py-1.5 rounded-xl text-xs font-bold transition <?= $range === 'last_7_days' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-xs' : 'bg-orange-50/60 text-slate-700 hover:bg-orange-100 border border-orange-200' ?>">৭ দিন</a>
        <a href="?range=this_month&employee_id=<?= $employeeId ?>&channel=<?= urlencode($channelKey) ?>" class="px-2.5 py-1.5 rounded-xl text-xs font-bold transition <?= $range === 'this_month' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-xs' : 'bg-orange-50/60 text-slate-700 hover:bg-orange-100 border border-orange-200' ?>">এই মাস</a>
      </div>

      <button type="button" onclick="document.getElementById('spendModal').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white text-xs font-bold hover:from-emerald-700 hover:to-teal-800 shadow-md transition active:scale-95 flex items-center gap-1.5 cursor-pointer">
        <i class="fa-solid fa-plus text-[10px]"></i> Ad Spend যোগ করুন
      </button>
    </form>
  </div>

  <?php if ($flashMessage): ?>
    <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold shadow-xs"><?= htmlspecialchars($flashMessage) ?></div>
  <?php endif; ?>

  <!-- Key P&L Summary Cards Component -->
  <?php require __DIR__ . '/includes/components/pnl/pnl_summary_cards.php'; ?>

  <!-- Daily Cohort Breakdown Table & Mobile Cards -->
  <div class="bg-white rounded-2xl shadow-sm border border-stone-200 overflow-hidden">
    <div class="p-4 border-b border-stone-100 flex justify-between items-center bg-stone-50/50">
      <div class="flex items-center gap-2">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 text-xs">
          <i class="fa-solid fa-calendar-days"></i>
        </span>
        <div>
          <h2 class="text-sm font-bold text-slate-800">দৈনিক পারফরম্যান্স ও আসল লাভ-ক্ষতি (কোহর্ট ভিত্তিক)</h2>
          <p class="text-[10px] text-slate-400">অর্ডারের তারিখ অনুযায়ী কুরিয়ার ডেলিভারি ও রিটার্ন লসের চূড়ান্ত নিষ্পত্তি খতিয়ান।</p>
        </div>
      </div>
      <button onclick="window.print()" class="text-xs font-bold text-slate-600 hover:text-slate-900 border border-stone-200 bg-white px-2.5 py-1 rounded-lg shadow-2xs transition flex items-center gap-1 cursor-pointer">
        <i class="fa-solid fa-print text-amber-600"></i> প্রিন্ট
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
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $day['is_settled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                <?= $day['is_settled'] ? '✅ ১০০% নিষ্পত্তি' : '⏳ ' . $day['pending'] . 'টি ইন-ট্রানজিট' ?>
              </span>
            </div>

            <div class="grid grid-cols-4 gap-1.5 py-2 px-2 bg-stone-50/70 rounded-lg border border-stone-100 text-center text-xs">
              <div><span class="text-[9px] text-slate-400 font-bold block uppercase">অর্ডার</span><span class="font-bold text-slate-700"><?= $day['orders_count'] ?></span></div>
              <div><span class="text-[9px] text-emerald-600 font-bold block uppercase">ডেলিভার্ড</span><span class="font-bold text-emerald-600"><?= $day['delivered'] ?></span></div>
              <div><span class="text-[9px] text-rose-500 font-bold block uppercase">রিটার্ন</span><span class="font-bold text-rose-500"><?= $day['returned'] ?></span></div>
              <div><span class="text-[9px] text-amber-600 font-bold block uppercase">অপেক্ষমান</span><span class="font-bold text-amber-600"><?= $day['pending'] ?></span></div>
            </div>

            <div class="space-y-1 text-xs pt-1 border-t border-stone-100">
              <div class="flex justify-between text-slate-600">
                <span>আদায়কৃত বিক্রয়:</span>
                <span class="font-bold text-slate-900 font-mono">৳ <?= number_format($day['delivered_revenue']) ?></span>
              </div>
              <div class="flex justify-between text-slate-500">
                <span>অ্যাড খরচ:</span>
                <span class="font-bold text-rose-600 font-mono">৳ <?= number_format($day['ad_spend']) ?></span>
              </div>
              <div class="flex justify-between text-slate-800 font-bold pt-1 border-t border-stone-100">
                <span>আসল নিট লাভ:</span>
                <span class="font-mono text-sm <?= $day['realized_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                  ৳ <?= number_format($day['realized_profit']) ?>
                </span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="py-8 text-center text-xs text-slate-400 bg-stone-50 rounded-xl border border-dashed border-stone-200">কোনো সেলস রেকর্ড পাওয়া যায়নি।</div>
      <?php endif; ?>
    </div>

    <!-- Desktop View (hidden md:block) -->
    <div class="hidden md:block overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-stone-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-stone-200">
          <tr>
            <th class="py-3 px-3">তারিখ</th>
            <th class="py-3 px-3 text-center">মোট অর্ডার</th>
            <th class="py-3 px-3 text-center">ডেলিভার্ড ও আদায়</th>
            <th class="py-3 px-3 text-center">রিটার্ন ও ক্ষতি</th>
            <th class="py-3 px-3 text-center">ইন-ট্রানজিট</th>
            <th class="py-3 px-3 text-right">পণ্য কেনা (COGS)</th>
            <th class="py-3 px-3 text-right">অ্যাড খরচ</th>
            <th class="py-3 px-3 text-right">আসল নিট লাভ</th>
            <th class="py-3 px-3 text-center">অবস্থা</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
          <?php if (!empty($dailyRecords)): ?>
            <?php foreach ($dailyRecords as $day): ?>
              <tr class="hover:bg-amber-50/30 transition">
                <td class="py-3 px-3 font-bold text-slate-800 whitespace-nowrap"><?= htmlspecialchars($day['day']) ?></td>
                <td class="py-3 px-3 text-center font-bold text-slate-700"><?= $day['orders_count'] ?> টি</td>
                <td class="py-3 px-3 text-center font-semibold text-emerald-700">
                  <span class="inline-block px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-bold"><?= $day['delivered'] ?> টি</span>
                  <div class="text-[10px] text-slate-500 font-mono mt-0.5">৳ <?= number_format($day['delivered_revenue']) ?></div>
                </td>
                <td class="py-3 px-3 text-center font-semibold text-rose-600">
                  <span class="inline-block px-1.5 py-0.5 rounded-md bg-rose-50 border border-rose-200 font-bold"><?= $day['returned'] ?> টি</span>
                  <div class="text-[10px] text-rose-500 font-mono mt-0.5">-৳ <?= number_format($day['return_penalty']) ?></div>
                </td>
                <td class="py-3 px-3 text-center text-amber-600 font-bold">
                  <?php if ($day['pending'] > 0): ?>
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px]">⏳ <?= $day['pending'] ?> টি</span>
                  <?php else: ?>
                    <span class="text-slate-300">-</span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3 text-right font-mono text-slate-700">৳ <?= number_format($day['cogs']) ?></td>
                <td class="py-3 px-3 text-right font-mono font-bold <?= $day['ad_spend'] > 0 ? 'text-rose-600' : 'text-slate-400' ?>">
                  ৳ <?= number_format($day['ad_spend']) ?>
                  <?php if ($day['ad_spend_usd'] > 0): ?>
                    <div class="text-[10px] text-slate-400 font-normal">$<?= number_format($day['ad_spend_usd'], 1) ?></div>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3 text-right font-mono font-extrabold <?= $day['realized_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                  ৳ <?= number_format($day['realized_profit']) ?>
                </td>
                <td class="py-3 px-3 text-center whitespace-nowrap">
                  <span class="px-2 py-0.5 text-[9px] font-extrabold rounded-full <?= $day['is_settled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                    <?= $day['is_settled'] ? '✅ ১০০% নিষ্পত্তি' : '⏳ চলমান' ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="9" class="py-8 text-center text-slate-400">এই সময়সীমার মধ্যে কোনো সেলস রেকর্ড পাওয়া যায়নি।</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Spend Modal Component -->
<?php require __DIR__ . '/includes/components/pnl/pnl_spend_modal.php'; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
