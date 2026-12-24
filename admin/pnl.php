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

$currentAdmin = baby_katha_current_admin() ?? [];
$isPartnerUser = !empty($currentAdmin['is_partner']) 
    || (($currentAdmin['role'] ?? '') === 'partner_admin') 
    || !empty($_SESSION['is_partner'])
    || (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'partner_admin')
    || !empty($_SESSION['partner_data']);

if ($isPartnerUser) {
    $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
    header('Location: ../partner/pnl.php' . $qs);
    exit;
}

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

    if ($amountBdt <= 0 && $amountUsd > 0) $amountBdt = $amountUsd * (defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.0);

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
    $startDate = date('Y-m-d', strtotime('-6 days'));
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
require_once __DIR__ . '/../includes/services/pnl_cohort_audit_service.php';
$dailyRecords = PnlCohortAuditService::getDailyCohortAudit($pdo, $activeTenantId, 14, $employeeId, $channelKey, $startDate, $endDate);

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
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

      <button type="button" onclick="document.getElementById('spendModal').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 text-white text-xs font-bold hover:from-orange-600 hover:to-amber-600 shadow-sm transition active:scale-95 flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-plus text-[10px]"></i> Ad Spend যোগ করুন
      </button>
    </form>
  </div>

  <?php if ($flashMessage): ?>
    <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold shadow-xs"><?= htmlspecialchars($flashMessage) ?></div>
  <?php endif; ?>

  <!-- Key P&L Summary Cards Component -->
  <?php require __DIR__ . '/includes/components/pnl/pnl_summary_cards.php'; ?>

  <!-- Daily Cohort Breakdown Table Component -->
  <?php require __DIR__ . '/includes/components/pnl/pnl_daily_audit_table.php'; ?>
</div>

<!-- Add Spend Modal Component -->
<?php require __DIR__ . '/includes/components/pnl/pnl_spend_modal.php'; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
