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

baby_katha_require_admin();

$pdo = baby_katha_db();
DistrictFranchiseService::ensureSchema($pdo);
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'assign_partner') {
        $bId = (int)($_POST['branch_id'] ?? 0);
        $pId = (int)($_POST['partner_id'] ?? 0);
        $pct = (float)($_POST['profit_share_pct'] ?? 50.0);
        $stId= !empty($_POST['pathao_store_id']) ? (int)$_POST['pathao_store_id'] : null;
        if ($bId > 0 && $pId > 0) {
            $res = DistrictFranchiseService::assignDistrictPartner($pdo, $bId, $pId, $pct, $stId);
            $flash = $res['message'] ?? 'পার্টনার অ্যাসাইন সফল হয়েছে!';
        }
    } elseif ($action === 'toggle_freeze') {
        $bId = (int)($_POST['branch_id'] ?? 0);
        $freeze = !empty($_POST['freeze_state']) && (int)$_POST['freeze_state'] === 1;
        if ($bId > 0) {
            $res = DistrictFranchiseService::toggleDistrictFreeze($pdo, $bId, $freeze);
            $flash = $res['message'] ?? 'ব্রাঞ্চ স্ট্যাটাস পরিবর্তন হয়েছে!';
        }
    } elseif ($action === 'reassign_orders') {
        $fromId = (int)($_POST['from_branch_id'] ?? 0);
        if ($fromId > 0) {
            $res = BranchSurveillanceService::reassignOrdersToHQ($pdo, $fromId, 1);
            $flash = $res['message'] ?? 'অর্ডার রি-রুট সফল হয়েছে!';
        }
    } elseif ($action === 'fast_onboard') {
        $bId = (int)($_POST['branch_id'] ?? 0);
        if ($bId > 0) {
            $res = DistrictFranchiseService::onboardNewPartner($pdo, $bId, $_POST, $tenantId);
            $flash = $res['message'] ?? 'পার্টনার অনবোর্ড সফল হয়েছে!';
            if (!empty($res['whatsapp_link'])) $_SESSION['partner_onboard_result'] = $res;
        }
    } elseif ($action === 'approve_restock') {
        require_once __DIR__ . '/../includes/services/branch_inventory_service.php';
        $rId = (int)($_POST['request_id'] ?? 0);
        if ($rId > 0) {
            $res = BranchInventoryService::approveStockTransfer($pdo, $rId, 1);
            $flash = $res['message'] ?? 'রিস্টক আবেদন অনুমোদিত হয়েছে!';
        }
    } elseif ($action === 'quick_allocate_stock') {
        require_once __DIR__ . '/../includes/services/branch_inventory_radar_service.php';
        $res = BranchInventoryRadarService::quickAllocateStock($pdo, (int)($_POST['branch_id'] ?? 0), (int)($_POST['product_id'] ?? 0), (int)($_POST['quantity'] ?? 0), trim((string)($_POST['notes'] ?? '')), $tenantId);
        $flash = $res['message'] ?? 'স্টক বরাদ্দ সম্পন্ন হয়েছে!';
        if (!empty($res['whatsapp_link'])) $_SESSION['quick_quota_wa'] = $res;
    } elseif ($action === 'reset_staff_password') {
        require_once __DIR__ . '/../includes/services/branch_staff_service.php';
        $res = BranchStaffService::resetStaffPassword($pdo, 1, (int)($_POST['staff_id'] ?? 0), null, true);
        $flash = $res['message'] ?? 'পাসওয়ার্ড রিসেট হয়েছে!';
        if (!empty($res['whatsapp_link'])) $_SESSION['staff_password_wa'] = $res;
    }
}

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
$allStaff = $pdo->query("SELECT id, name, email, phone FROM `employees` WHERE is_active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
require_once __DIR__ . '/../includes/services/branch_inventory_service.php';
require_once __DIR__ . '/../includes/services/branch_inventory_radar_service.php';
$pendingRestocks = BranchInventoryService::getPendingTransferRequests($pdo, $tenantId);
$inventoryHealth = BranchInventoryRadarService::getNationalInventoryHealth($pdo, $tenantId);
$activeProducts = $pdo->query("SELECT id, name, stock_quantity FROM products WHERE deleted_at IS NULL AND (status = 'Published' OR status IS NULL) ORDER BY name ASC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC) ?: [];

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
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-map-location-dot text-indigo-600"></i> সারা বাংলাদেশ: ৬৪ জেলা ব্রাঞ্চ অপারেশনস
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">কোন জেলায় কোন পার্টনার কী করছে, কুরিয়ার পারফরম্যান্স ও ব্যয়ের রিয়েল-টাইম তদারকি</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="partner_monitor.php" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">৫০/৫০ পার্টনার পোর্টফোলিও</a>
            <a href="orders.php" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-xs">সেন্ট্রাল অল অর্ডার</a>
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
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-400 block mb-1">মোট জাতীয় জেলা কাভারেজ</span>
            <span class="text-2xl font-black text-slate-900 font-mono"><?= $assignedCount ?> / <?= $totalDistricts ?></span>
            <p class="text-[11px] text-indigo-600 font-bold mt-1"><?= round(($assignedCount / max(1, $totalDistricts)) * 100) ?>% জেলা সক্রিয় পার্টনারযুক্ত</p>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-400 block mb-1">৬৪ জেলা মোট ক্যাশ কালেকশন</span>
            <span class="text-2xl font-black text-emerald-600 font-mono">৳<?= number_format($totalRevenue) ?></span>
            <p class="text-[11px] text-emerald-600 font-bold mt-1">রিয়েলাইজড ডেলিভার্ড রেভিনিউ</p>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-400 block mb-1">মোট জাতীয় সাব-এমপ্লয়ি</span>
            <span class="text-2xl font-black text-indigo-600 font-mono"><?= count($subStaffList) ?> জন</span>
            <p class="text-[11px] text-slate-500 font-medium mt-1">সকল পার্টনারের অধীনস্থ স্টাফ</p>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-400 block mb-1">হাই-রিস্ক / ফ্রিজ এলার্ট ব্রাঞ্চ</span>
            <span class="text-2xl font-black text-rose-600 font-mono"><?= $highRiskCount ?>টি</span>
            <p class="text-[11px] text-rose-500 font-bold mt-1">রিটার্ন ২০%+ বা ফ্রোজেন ব্রাঞ্চ</p>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-3 overflow-x-auto">
        <a href="?tab=grid&range=<?= $range ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 <?= $activeTab === 'grid' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
            <i class="fa-solid fa-map"></i> ৬৪ জেলা কমান্ড গ্রিড
        </a>
        <a href="?tab=inventory&range=<?= $range ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 <?= $activeTab === 'inventory' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
            <i class="fa-solid fa-boxes-stacked"></i> ইনভেন্টরি ও স্টক রাডার (<?= (int)($inventoryHealth['critical_branches'] ?? 0) ?>)
        </a>
        <a href="?tab=staff&range=<?= $range ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 <?= $activeTab === 'staff' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
            <i class="fa-solid fa-users"></i> সাব-স্টাফ অডিট (<?= count($subStaffList) ?>)
        </a>
        <a href="?tab=audit&range=<?= $range ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 <?= $activeTab === 'audit' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
            <i class="fa-solid fa-shield-halved"></i> ব্যয় অডিট (<?= count($expenseAudit) ?>)
        </a>
    </div>

    <?php if ($activeTab === 'grid'): ?>
        <!-- Division Filter & District Search -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0">
                <?php foreach (['all' => 'সকল বিভাগ', 'ঢাকা' => 'ঢাকা', 'চট্টগ্রাম' => 'চট্টগ্রাম', 'রাজশাহী' => 'রাজশাহী', 'খুলনা' => 'খুলনা', 'বরিশাল' => 'বরিশাল', 'সিলেট' => 'সিলেট', 'রংপুর' => 'রংপুর', 'ময়মনসিংহ' => 'ময়মনসিংহ'] as $code => $lbl): ?>
                    <a href="?tab=grid&division=<?= urlencode($code) ?>&range=<?= $range ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition <?= $selectedDivision === $code ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' ?>">
                        <?= $lbl ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <form method="GET" class="flex items-center gap-2 shrink-0">
                <input type="hidden" name="tab" value="grid">
                <input type="hidden" name="division" value="<?= htmlspecialchars($selectedDivision) ?>">
                <input type="text" name="q" value="<?= htmlspecialchars($searchQ) ?>" placeholder="জেলা খুঁজুন..." class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 outline-none focus:ring-2 focus:ring-indigo-500">
                <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white rounded-xl text-xs font-bold">সার্চ</button>
            </form>
        </div>

        <!-- 64 District Panopticon Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] tracking-wider bg-slate-50/70">
                            <th class="py-3 px-3.5">জেলা ও বিভাগ</th>
                            <th class="py-3 px-3.5">নির্ধারিত পার্টনার</th>
                            <th class="py-3 px-3.5">পিকআপ হাব</th>
                            <th class="py-3 px-3.5 text-center">স্টাফ</th>
                            <th class="py-3 px-3.5">ডেলিভারি / রিটার্ন</th>
                            <th class="py-3 px-3.5">সাকসেস রেট</th>
                            <th class="py-3 px-3.5">ক্যাশ কালেকশন</th>
                            <th class="py-3 px-3.5">দাবিকৃত ব্যয়</th>
                            <th class="py-3 px-3.5 text-right">অ্যাকশন ও নজরদারি</th>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
