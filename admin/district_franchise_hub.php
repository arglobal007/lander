<?php
declare(strict_types=1);

/**
 * Controller: Owner's 64-District Panopticon & Central Command Cockpit
 * Super Admin 360-degree oversight of all district partners, sub-staff, and courier operations.
 * Strictly < 270 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/district_franchise_service.php';
require_once __DIR__ . '/../includes/services/branch_surveillance_service.php';
require_once __DIR__ . '/../includes/services/branch_service.php';

baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

$pdo = baby_katha_db();
DistrictFranchiseService::ensureSchema($pdo);
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

require_once __DIR__ . '/includes/services/franchise_action_handler.php';
$flash = FranchiseActionHandler::handle($pdo, $tenantId);

// Date Range Handling
$range = (string)($_GET['range'] ?? 'this_month');
$startDate = date('Y-m-01');
$endDate   = date('Y-m-d');
if ($range === 'today') { $startDate = date('Y-m-d'); $endDate = $startDate; }
elseif ($range === 'yesterday') { $startDate = date('Y-m-d', strtotime('-1 day')); $endDate = $startDate; }
elseif ($range === 'last_7_days') { $startDate = date('Y-m-d', strtotime('-7 days')); }

$activeTab = (string)($_GET['tab'] ?? 'grid');
$selectedDivision = trim((string)($_GET['division'] ?? 'all'));
$searchQ = trim((string)($_GET['q'] ?? ''));

$panopticon = DistrictFranchiseService::get64DistrictsPanopticon($pdo, $startDate, $endDate, $tenantId);
$subStaffList = BranchSurveillanceService::getAllSubStaffMasterList($pdo, $tenantId);
$expenseAudit = BranchSurveillanceService::getExpenseAuditRadar($pdo, substr($startDate, 0, 7), $tenantId);
$tClause = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
$allStaff = $pdo->query("SELECT id, name, email, phone FROM `employees` WHERE is_active = 1 AND {$tClause} GROUP BY id ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
require_once __DIR__ . '/../includes/services/branch_inventory_service.php';
require_once __DIR__ . '/../includes/services/branch_inventory_radar_service.php';
$pendingRestocks = BranchInventoryService::getPendingTransferRequests($pdo, $tenantId);
$inventoryHealth = BranchInventoryRadarService::getNationalInventoryHealth($pdo, $tenantId);
$activeProducts = $pdo->query("SELECT id, name, stock_quantity FROM products WHERE deleted_at IS NULL AND (status = 'Published' OR status IS NULL) AND {$tClause} ORDER BY name ASC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Summary Counters
$totalDistricts = count($panopticon);
$assignedCount = 0; $totalRevenue = 0.0; $highRiskCount = 0;
foreach ($panopticon as $d) {
    if (!empty($d['partner_id'])) $assignedCount++;
    $totalRevenue += (float)$d['delivered_revenue'];
    if (($d['risk_level'] ?? '') === 'high_return_risk' || !empty($d['is_frozen'])) $highRiskCount++;
}

// Filtered List
$filteredDistricts = array_filter($panopticon, function($d) use ($selectedDivision, $searchQ) {
    if ($selectedDivision !== 'all' && (string)$d['division'] !== $selectedDivision) return false;
    if ($searchQ !== '' && stripos((string)$d['district_name'], $searchQ) === false && stripos((string)$d['branch_code'], $searchQ) === false) return false;
    return true;
});

$pageTitle = 'মালিকের ৬৪ জেলা সেন্ট্রাল কমান্ড ডেক (Panopticon)';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/80 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-amber-50 border border-amber-200 rounded-full text-amber-800 text-xs font-bold mb-2">
                <i class="fa-solid fa-crown text-amber-600"></i> মালিকের সার্বভৌম নজরদারি ও কন্ট্রোল ডেক (Panopticon)
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-map-location-dot text-orange-500"></i> সারা বাংলাদেশ: ৬৪ জেলা ব্রাঞ্চ অপারেশনস
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">কোন জেলায় কোন পার্টনার কী করছে, কুরিয়ার পারফরম্যান্স ও ব্যয়ের রিয়েল-টাইম তদারকি</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="openCreateBranchModal()" class="px-3.5 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white rounded-xl text-xs font-black transition shadow-sm flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-plus-circle"></i> নতুন ব্রাঞ্চ খুলুন
            </button>
            <form method="POST" class="inline">
                <?= baby_katha_csrf_field() ?>
                <input type="hidden" name="action" value="sync_pathao_stores">
                <button type="submit" class="px-3.5 py-2 bg-orange-50/70 hover:bg-orange-100 text-orange-800 border border-orange-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap" title="পাঠাও থেকে স্টোর রিফ্রেশ করুন">
                    <i class="fa-solid fa-arrows-rotate text-orange-600"></i> পাঠাও স্টোর সিঙ্ক
                </button>
            </form>
            <a href="partner_monitor.php" class="px-3.5 py-2 bg-white hover:bg-orange-50 text-slate-700 border border-orange-200 rounded-xl text-xs font-bold transition whitespace-nowrap">৫০/৫০ পার্টনার</a>
            <a href="orders.php" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition whitespace-nowrap">অল অর্ডার</a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="bg-emerald-600 text-white p-3.5 px-5 rounded-2xl text-xs font-bold shadow-md flex items-center justify-between">
            <span><i class="fa-solid fa-circle-check mr-2"></i><?= htmlspecialchars($flash) ?></span>
            <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['partner_onboard_result'])): $ob = $_SESSION['partner_onboard_result']; unset($_SESSION['partner_onboard_result']); ?>
        <div class="bg-gradient-to-r from-emerald-600 via-teal-600 to-indigo-700 text-white rounded-3xl p-4 sm:p-5 shadow-lg flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-white/20 uppercase tracking-wider">🎉 নতুন পার্টনার যুক্ত হয়েছেন!</span>
                <h3 class="text-base font-black mt-1"><?= htmlspecialchars($ob['partner_name']) ?> (<?= htmlspecialchars($ob['district_name']) ?> ব্রাঞ্চ)</h3>
                <p class="text-xs text-emerald-100 font-mono mt-0.5">লগইন ফোন: <?= htmlspecialchars($ob['partner_phone']) ?> | পাসওয়ার্ড: <?= htmlspecialchars($ob['password']) ?></p>
            </div>
            <a href="<?= htmlspecialchars($ob['whatsapp_link']) ?>" target="_blank" class="px-4 py-2 rounded-xl bg-white text-emerald-800 font-black text-xs shadow hover:bg-emerald-50 transition flex items-center gap-1.5 shrink-0">
                <i class="fa-brands fa-whatsapp text-base text-emerald-600"></i> হোয়াটসঅ্যাপে লগইন পাঠান
            </a>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['quick_quota_wa'])): $qwa = $_SESSION['quick_quota_wa']; unset($_SESSION['quick_quota_wa']); ?>
        <div class="bg-gradient-to-r from-indigo-700 via-indigo-600 to-purple-700 text-white rounded-3xl p-4 sm:p-5 shadow-lg flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-white/20 uppercase tracking-wider">📦 নতুন স্টক কোটা বরাদ্দ হয়েছে!</span>
                <h3 class="text-base font-black mt-1"><?= htmlspecialchars($qwa['partner_name']) ?> (<?= htmlspecialchars($qwa['district_name']) ?> ব্রাঞ্চ)</h3>
                <p class="text-xs text-indigo-100 font-mono mt-0.5"><?= htmlspecialchars($qwa['product_name']) ?>: +<?= (int)$qwa['allocated_qty'] ?> পিস যুক্ত হয়েছে</p>
            </div>
            <a href="<?= htmlspecialchars($qwa['whatsapp_link']) ?>" target="_blank" class="px-4 py-2 rounded-xl bg-white text-indigo-900 font-black text-xs shadow hover:bg-indigo-50 transition flex items-center gap-1.5 shrink-0">
                <i class="fa-brands fa-whatsapp text-base text-emerald-600"></i> পার্টনারকে হোয়াটসঅ্যাপে জানান
            </a>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['staff_password_wa'])): $swa = $_SESSION['staff_password_wa']; unset($_SESSION['staff_password_wa']); ?>
        <div class="bg-gradient-to-r from-emerald-600 to-teal-700 text-white rounded-3xl p-4 sm:p-5 shadow-lg flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-white/20 uppercase tracking-wider">🔑 নতুন পাসওয়ার্ড জেনারেট হয়েছে!</span>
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

    <!-- Pending Restock Requests Panel -->
    <?php require __DIR__ . '/includes/components/franchise/pending_restocks_banner.php'; ?>

    <!-- High Level National KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs min-w-0">
            <span class="text-xs font-bold text-slate-400 block mb-1">মোট সচল জেলা ব্রাঞ্চ</span>
            <span class="text-lg sm:text-xl font-black text-slate-900 font-mono whitespace-nowrap"><?= count($panopticon) ?>টি ব্রাঞ্চ</span>
            <p class="text-[11px] text-indigo-600 font-bold mt-1"><?= $assignedCount ?>টিতে পার্টনার সক্রিয়</p>
        </div>
        <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs min-w-0">
            <span class="text-xs font-bold text-slate-400 block mb-1">৬৪ জেলা মোট ক্যাশ কালেকশন</span>
            <span class="text-lg sm:text-xl font-black text-emerald-600 font-mono whitespace-nowrap">৳<?= number_format($totalRevenue) ?></span>
            <p class="text-[11px] text-emerald-600 font-bold mt-1">রিয়েলাইজড ডেলিভার্ড রেভিনিউ</p>
        </div>
        <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs min-w-0">
            <span class="text-xs font-bold text-slate-400 block mb-1">মোট জাতীয় সাব-এমপ্লয়ি</span>
            <span class="text-lg sm:text-xl font-black text-indigo-600 font-mono whitespace-nowrap"><?= count($subStaffList) ?> জন</span>
            <p class="text-[11px] text-slate-500 font-medium mt-1">সকল পার্টনারের অধীনস্থ স্টাফ</p>
        </div>
        <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs min-w-0">
            <span class="text-xs font-bold text-slate-400 block mb-1">হাই-রিস্ক / ফ্রিজ এলার্ট ব্রাঞ্চ</span>
            <span class="text-lg sm:text-xl font-black text-rose-600 font-mono whitespace-nowrap"><?= $highRiskCount ?>টি</span>
            <p class="text-[11px] text-rose-500 font-bold mt-1">রিটার্ন ২০%+ বা ফ্রোজেন ব্রাঞ্চ</p>
        </div>
    </div>

    <!-- Navigation Tabs & Date Range Switcher -->
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-orange-100 pb-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="?tab=grid&range=<?= $range ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= $activeTab === 'grid' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-orange-200/70 hover:bg-orange-50' ?>">
                <i class="fa-solid fa-map"></i> ৬৪ জেলা কমান্ড গ্রিড
            </a>
            <a href="?tab=inventory&range=<?= $range ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= $activeTab === 'inventory' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-orange-200/70 hover:bg-orange-50' ?>">
                <i class="fa-solid fa-boxes-stacked"></i> ইনভেন্টরি (<?= (int)($inventoryHealth['critical_branches'] ?? 0) ?>)
            </a>
            <a href="?tab=staff&range=<?= $range ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= $activeTab === 'staff' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-orange-200/70 hover:bg-orange-50' ?>">
                <i class="fa-solid fa-users"></i> সাব-স্টাফ (<?= count($subStaffList) ?>)
            </a>
            <a href="?tab=audit&range=<?= $range ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= $activeTab === 'audit' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-orange-200/70 hover:bg-orange-50' ?>">
                <i class="fa-solid fa-shield-halved"></i> ব্যয় অডিট (<?= count($expenseAudit) ?>)
            </a>
        </div>
        <div class="flex items-center gap-1 bg-white border border-orange-200/70 rounded-xl p-1 text-[11px] font-bold">
            <?php foreach (['today' => 'আজ', 'yesterday' => 'গতকাল', 'last_7_days' => '৭ দিন', 'this_month' => 'এই মাস'] as $rKey => $rLabel): ?>
                <a href="?tab=<?= urlencode($activeTab) ?>&range=<?= $rKey ?>&division=<?= urlencode($selectedDivision) ?>" class="px-2.5 py-1 rounded-lg transition <?= $range === $rKey ? 'bg-orange-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-orange-50' ?>"><?= $rLabel ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($activeTab === 'grid'): ?>
        <!-- Division Filter & District Search -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-xs">
            <div class="flex flex-wrap items-center gap-1.5 pb-1 sm:pb-0">
                <?php foreach (['all' => 'সকল বিভাগ', 'ঢাকা' => 'ঢাকা', 'চট্টগ্রাম' => 'চট্টগ্রাম', 'রাজশাহী' => 'রাজশাহী', 'খুলনা' => 'খুলনা', 'বরিশাল' => 'বরিশাল', 'সিলেট' => 'সিলেট', 'রংপুর' => 'রংপুর', 'ময়মনসিংহ' => 'ময়মনসিংহ'] as $code => $lbl): ?>
                    <a href="?tab=grid&division=<?= urlencode($code) ?>&range=<?= $range ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition <?= $selectedDivision === $code ? 'bg-orange-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' ?>">
                        <?= $lbl ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <form method="GET" class="flex items-center gap-2 shrink-0">
                <input type="hidden" name="tab" value="grid">
                <input type="hidden" name="division" value="<?= htmlspecialchars($selectedDivision) ?>">
                <input type="text" name="q" value="<?= htmlspecialchars($searchQ) ?>" placeholder="জেলা খুঁজুন..." class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-orange-500">
                <button type="submit" class="px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold">সার্চ</button>
            </form>
        </div>

        <!-- 64 District Panopticon Table / Mobile Cards -->
        <div class="md:hidden space-y-2.5">
            <?php foreach ($filteredDistricts as $d): ?>
                <div class="bg-white p-3.5 rounded-2xl border border-orange-200/80 shadow-sm space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-black text-slate-900 text-sm"><?= htmlspecialchars((string)$d['branch_name']) ?></div>
                            <div class="text-[11px] text-slate-500"><?= htmlspecialchars((string)($d['district_name'] ?? '')) ?> • পার্টনার: <span class="font-bold text-orange-700"><?= htmlspecialchars((string)($d['partner_name'] ?: 'আনঅ্যাসাইন্ড')) ?></span></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200 shrink-0"><?= (int)($d['staff_count'] ?? 0) ?> স্টাফ</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 pt-1.5 border-t border-orange-100 font-mono text-[11px]">
                        <div><span class="text-[10px] font-sans text-slate-400 block">ডেলি/রিটার্ন</span><span class="font-bold text-emerald-700">✓<?= (int)($d['delivered_count'] ?? 0) ?></span> / <span class="text-rose-600">↩<?= (int)($d['returned_count'] ?? 0) ?></span></div>
                        <div class="text-center"><span class="text-[10px] font-sans text-slate-400 block">কালেকশন</span><span class="font-bold text-slate-900">৳<?= number_format((float)($d['delivered_revenue'] ?? 0)) ?></span></div>
                        <div class="text-right"><span class="text-[10px] font-sans text-slate-400 block">ব্যয়</span><span class="font-bold text-orange-600">৳<?= number_format((float)($d['ad_spend_bdt'] ?? 0)) ?></span></div>
                    </div>
                    <?php if (!empty($d['id'])): ?>
                    <div class="flex items-center gap-1.5 pt-1">
                        <a href="branch_audit.php?branch_id=<?= (int)$d['id'] ?>" class="flex-1 text-center px-2 py-1.5 rounded-lg bg-orange-50 text-orange-700 border border-orange-200 font-bold text-[11px]">অডিট</a>
                        <button type="button" onclick="openAdSpendModal(<?= (int)$d['id'] ?>, '<?= htmlspecialchars((string)$d['branch_name'], ENT_QUOTES) ?>')" class="flex-1 px-2 py-1.5 rounded-lg bg-orange-600 text-white font-bold text-[11px] cursor-pointer">+ অ্যাড</button>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="hidden md:block bg-white rounded-2xl border border-orange-200/70 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] tracking-wider bg-slate-50/70">
                            <th class="py-2.5 px-1.5">জেলা ও হাব</th>
                            <th class="py-2.5 px-1.5">পার্টনার</th>
                            <th class="py-2.5 px-1 text-center">স্টাফ</th>
                            <th class="py-2.5 px-1.5">ডেলিভারি / রিটার্ন</th>
                            <th class="py-2.5 px-1.5">সাকসেস</th>
                            <th class="py-2.5 px-1.5">কালেকশন</th>
                            <th class="py-2.5 px-1.5">ব্যয়</th>
                            <th class="py-2.5 px-1.5 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($filteredDistricts as $d): ?>
                            <?php require __DIR__ . '/includes/components/franchise/district_table_row.php'; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($activeTab === 'inventory'): ?>
        <!-- National Branch Inventory Radar -->
        <?php require __DIR__ . '/includes/components/franchise/national_inventory_radar.php'; ?>

    <?php elseif ($activeTab === 'staff'): ?>
        <!-- National Sub-Staff Surveillance Table -->
        <?php require __DIR__ . '/includes/components/franchise/national_sub_staff_table.php'; ?>

    <?php elseif ($activeTab === 'audit'): ?>
        <!-- Suspicious Expense Audit Desk -->
        <?php require __DIR__ . '/includes/components/franchise/expense_audit_table.php'; ?>
    <?php endif; ?>
</div>

<!-- District Assignment Modal -->
<?php require __DIR__ . '/includes/components/franchise/district_assign_modal.php'; ?>

<!-- District Quick Quota Allocation Modal -->
<?php require __DIR__ . '/includes/components/franchise/district_quick_quota_modal.php'; ?>

<!-- Manual Branch Creation Modal -->
<?php require __DIR__ . '/includes/components/franchise/create_branch_modal.php'; ?>

<!-- District Branch Ad Spend / Dollar Modal -->
<?php require __DIR__ . '/includes/components/franchise/district_ad_spend_modal.php'; ?>

<script>
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        ['assignDistrictModal', 'quickQuotaModal', 'createBranchModal', 'districtAdSpendModal'].forEach(id => {
            document.getElementById(id)?.classList.add('hidden');
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
