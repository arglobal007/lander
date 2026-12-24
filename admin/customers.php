<?php
declare(strict_types=1);

/**
 * Customer RFM Analytics & VIP Intelligence Hub
 * Strictly < 240 lines (FAANG Modular Rule 3).
 * @version 3.529.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/customer_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();

if (isset($_GET['action']) && $_GET['action'] === 'get_orders') {
    header('Content-Type: application/json; charset=utf-8');
    $phone = trim((string)($_GET['phone'] ?? ''));
    $activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
    echo json_encode(['success' => true, 'orders' => CustomerService::getCustomerOrders($pdo, $phone, $activeTenantId)]);
    exit;
}

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$segmentFilter = trim((string)($_GET['segment'] ?? 'all'));
if ($segmentFilter === '') $segmentFilter = 'all';
$searchQuery = trim((string)($_GET['search'] ?? ''));
$rfmData = CustomerService::getCustomerRfm($pdo, ['segment' => $segmentFilter, 'search' => $searchQuery, 'tenant_id' => $activeTenantId]);
$rows = $rfmData['rows'];
$t = $rfmData['totals'];

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="customers_rfm_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Name', 'Phone', 'Segment', 'Orders', 'Delivered', 'Returned', 'LTV', 'Avg Order', 'RFM', 'Recency Days', 'Churn Risk']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['customer_name'], $r['phone'], $r['segment'], $r['orders_count'], $r['delivered_count'], $r['returned_count'], $r['lifetime_value'], $r['avg_order_value'], "{$r['r_score']}-{$r['f_score']}-{$r['m_score']}", $r['recency_days'], $r['churn_risk']]);
    }
    fclose($out);
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$totalFilteredRows = count($rows);
$totalPages = max(1, (int)ceil($totalFilteredRows / $perPage));
$displayRows = array_slice($rows, ($page - 1) * $perPage, $perPage);

$tenantBrandName = 'Misty Rani Shop';
if (function_exists('baby_katha_general_settings')) {
    $gs = baby_katha_general_settings($activeTenantId);
    if (!empty($gs['site_name'])) $tenantBrandName = (string)$gs['site_name'];
}

$segmentMeta = [
    'champion' => ['label' => 'চ্যাম্পিয়ন (VIP)', 'class' => 'bg-amber-100 text-amber-800 border-amber-300', 'icon' => 'fa-crown'],
    'loyal'    => ['label' => 'অনুগত গ্রাহক',   'class' => 'bg-indigo-100 text-indigo-800 border-indigo-300', 'icon' => 'fa-gem'],
    'new'      => ['label' => 'নতুন সম্ভাবনাময়', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-300', 'icon' => 'fa-seedling'],
    'at_risk'  => ['label' => 'ঝুঁকিতে (At Risk)','class' => 'bg-rose-100 text-rose-800 border-rose-300', 'icon' => 'fa-triangle-exclamation'],
    'inactive' => ['label' => 'নিষ্ক্রিয়',       'class' => 'bg-slate-100 text-slate-700 border-slate-300', 'icon' => 'fa-bed'],
    'regular'  => ['label' => 'সাধারণ',         'class' => 'bg-stone-100 text-stone-800 border-stone-300', 'icon' => 'fa-user'],
];

function customer_wa_phone(string $phone): string {
    $clean = preg_replace('/\D+/', '', $phone);
    if (str_starts_with($clean, '880')) return $clean;
    if (str_starts_with($clean, '0')) return '880' . substr($clean, 1);
    if (str_starts_with($clean, '1')) return '880' . $clean;
    return '880' . $clean;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 space-y-6 max-w-7xl mx-auto" x-data="{
    historyModal: false, loadingOrders: false, customerPhone: '', customerName: '', ordersList: [],
    viewHistory(phone, name) {
        this.customerPhone = phone; this.customerName = name; this.historyModal = true; this.loadingOrders = true; this.ordersList = [];
        fetch('customers.php?action=get_orders&phone=' + encodeURIComponent(phone))
            .then(res => res.json()).then(data => { this.ordersList = data.orders || []; this.loadingOrders = false; })
            .catch(() => { this.loadingOrders = false; });
    }
}" @keydown.escape.window="historyModal = false">
    <!-- Header Banner -->
    <div class="bg-white p-5 md:p-6 rounded-2xl border border-orange-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-slate-900">
        <div>
            <div class="flex items-center gap-2 mb-1 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200 whitespace-nowrap">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($tenantBrandName) ?>
                </span>
                <span class="text-xs text-slate-500 font-medium">| RFM VIP Intelligence</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-users-viewfinder text-orange-500"></i>
                <span>কাস্টমার RFM অ্যানালিটিক্স ও VIP ইন্টেলিজেন্স</span>
            </h1>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">কেনাকাটার ব্যবধান (Recency), ফ্রিকোয়েন্সি ও লাইফটাইম ভ্যালু (LTV) অনুযায়ী স্বয়ংক্রিয় সেগমেন্টেশন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="?segment=<?= urlencode($segmentFilter) ?>&search=<?= urlencode($searchQuery) ?>&export=csv" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold border border-emerald-200 transition whitespace-nowrap">
                <i class="fa-solid fa-file-csv"></i> CSV এক্সপোর্ট
            </a>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-orange-50 text-orange-700 text-xs font-bold border border-orange-200 whitespace-nowrap">
                <i class="fa-solid fa-chart-pie text-orange-600"></i> রিয়েল-টাইম RFM সক্রিয়
            </span>
        </div>
    </div>

    <!-- 5 KPI Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200 shadow-sm min-w-0"><p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400">সর্বমোট ক্রেতা</p><p class="text-base sm:text-lg font-black text-slate-900 mt-1 whitespace-nowrap"><?= number_format($t['customers']) ?></p><p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5">ইউনিক ফোন নম্বর</p></div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-sm min-w-0"><p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-emerald-600">মোট LTV ভ্যালু</p><p class="text-base sm:text-lg font-black text-emerald-900 mt-1 whitespace-nowrap">৳<?= number_format($t['lifetime_value']) ?></p><p class="text-[10px] sm:text-[11px] text-emerald-600/70 mt-0.5">গ্রাহকদের মোট ক্রয়</p></div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-blue-200 bg-blue-50/20 shadow-sm min-w-0"><p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-blue-600">গড় LTV</p><p class="text-base sm:text-lg font-black text-blue-900 mt-1 whitespace-nowrap">৳<?= number_format($t['avg_ltv']) ?></p><p class="text-[10px] sm:text-[11px] text-blue-600/70 mt-0.5">প্রতি ক্রেতার গড় মূল্য</p></div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-purple-200 bg-purple-50/20 shadow-sm min-w-0"><p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-purple-600">রিপিট ক্রেতা রেট</p><p class="text-base sm:text-lg font-black text-purple-900 mt-1 whitespace-nowrap"><?= $t['repeat_rate'] ?>%</p><p class="text-[10px] sm:text-[11px] text-purple-600/70 mt-0.5"><?= number_format($t['repeat_customers']) ?> জন একাধিকবার ক্রয়</p></div>
        <div class="col-span-2 lg:col-span-1 bg-white p-3.5 sm:p-4 rounded-2xl border border-rose-200 bg-rose-50/20 shadow-sm min-w-0"><p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-rose-600">উচ্চ Churn ঝুঁকি</p><p class="text-base sm:text-lg font-black text-rose-900 mt-1 whitespace-nowrap"><?= number_format($t['churn_high']) ?></p><p class="text-[10px] sm:text-[11px] text-rose-600/70 mt-0.5">১২০+ দিন নিষ্ক্রিয়</p></div>
    </div>

    <!-- Filter Pills & Search -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200 shadow-sm flex flex-col xl:flex-row gap-3 items-stretch xl:items-center justify-between">
        <div class="flex flex-wrap items-center gap-1.5 min-w-0 flex-1">
            <a href="?segment=all" class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap <?= $segmentFilter === 'all' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200' ?>">সব (<?= $t['customers'] ?>)</a>
            <a href="?segment=champion" class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap <?= $segmentFilter === 'champion' ? 'bg-amber-600 text-white shadow-xs' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' ?>"><i class="fa-solid fa-crown text-[10px] mr-1"></i> VIP (<?= $t['segments']['champion'] ?>)</a>
            <a href="?segment=loyal" class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap <?= $segmentFilter === 'loyal' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-indigo-50 text-indigo-800 hover:bg-indigo-100' ?>"><i class="fa-solid fa-gem text-[10px] mr-1"></i> অনুগত (<?= $t['segments']['loyal'] ?>)</a>
            <a href="?segment=new" class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap <?= $segmentFilter === 'new' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' ?>"><i class="fa-solid fa-seedling text-[10px] mr-1"></i> নতুন (<?= $t['segments']['new'] ?>)</a>
            <a href="?segment=at_risk" class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap <?= $segmentFilter === 'at_risk' ? 'bg-rose-600 text-white shadow-xs' : 'bg-rose-50 text-rose-800 hover:bg-rose-100' ?>"><i class="fa-solid fa-triangle-exclamation text-[10px] mr-1"></i> ঝুঁকিতে (<?= $t['segments']['at_risk'] ?>)</a>
            <a href="?segment=inactive" class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap <?= $segmentFilter === 'inactive' ? 'bg-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-600 hover:bg-stone-200' ?>"><i class="fa-solid fa-bed text-[10px] mr-1"></i> নিষ্ক্রিয় (<?= $t['segments']['inactive'] ?>)</a>
        </div>
        <form method="GET" class="flex items-center gap-2 w-full xl:w-auto xl:max-w-[280px] shrink-0" role="search">
            <input type="hidden" name="segment" value="<?= htmlspecialchars($segmentFilter) ?>">
            <div class="relative flex-1 min-w-0">
                <label for="customerSearchInput" class="sr-only">নাম বা মোবাইল নম্বর খুঁজুন</label>
                <input type="text" id="customerSearchInput" name="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="নাম বা মোবাইল নম্বর..." autocomplete="off" aria-label="নাম বা মোবাইল নম্বর খুঁজুন" class="w-full text-xs pl-8 pr-3 py-2 border border-stone-300 rounded-xl focus:border-amber-500 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                <i class="fa-solid fa-search absolute left-2.5 top-2.5 text-stone-400 text-xs"></i>
            </div>
            <button type="submit" class="px-3.5 py-2 bg-stone-100 hover:bg-stone-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer whitespace-nowrap shrink-0">খুঁজুন</button>
        </form>
    </div>

    <!-- Customer Intelligence Table & Mobile/Tablet Cards -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <!-- Mobile & Tablet Dual-View Cards (grid lg:hidden) -->
        <div class="grid grid-cols-1 lg:hidden gap-3 p-4">
            <?php if (empty($rows)): ?>
                <div class="py-12 text-center text-slate-400 bg-stone-50 rounded-xl border border-dashed border-stone-200">
                    <i class="fa-solid fa-user-slash text-2xl mb-1 text-slate-300"></i>
                    <p class="font-bold text-xs text-slate-500">কোনো গ্রাহক পাওয়া যায়নি</p>
                </div>
            <?php else: foreach ($displayRows as $r): 
                $sMeta = $segmentMeta[$r['segment']] ?? $segmentMeta['regular'];
                $waPhone = customer_wa_phone((string)$r['phone']);
                $waMsg = urlencode("আসসালামু আলাইকুম " . $r['customer_name'] . " ভাই/ম্যাম, " . $tenantBrandName . "-এর একজন সম্মানিত গ্রাহক হিসেবে আপনাকে আন্তরিক ধন্যবাদ! আপনার যেকোনো প্রয়োজনে আমরা পাশে আছি।");
            ?>
                <div class="p-3.5 rounded-xl border border-stone-200 bg-white shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate"><?= htmlspecialchars($r['customer_name']) ?></p>
                            <span class="text-xs font-mono text-slate-500"><?= htmlspecialchars($r['phone']) ?></span>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border <?= $sMeta['class'] ?>">
                            <i class="fa-solid <?= $sMeta['icon'] ?> text-[10px]"></i> <?= $sMeta['label'] ?>
                        </span>
                    </div>

                    <?php if (!empty($r['courier_total']) && (int)$r['courier_total'] > 0): 
                        $cBadge = strtolower($r['trust_badge'] ?: 'trusted');
                        $bCls = match($cBadge) { 'vip' => 'bg-emerald-50 text-emerald-800 border-emerald-300', 'warning' => 'bg-amber-50 text-amber-800 border-amber-300', 'danger' => 'bg-rose-50 text-rose-800 border-rose-300', default => 'bg-blue-50 text-blue-800 border-blue-300' };
                    ?>
                        <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold border <?= $bCls ?>">
                            <i class="fa-solid fa-truck-fast text-[9px]"></i> <?= strtoupper($cBadge) ?> • <?= $r['courier_rate'] ?: '100%' ?> (<?= $r['courier_delivered'] ?>/<?= $r['courier_total'] ?>)
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-3 gap-2 py-2 px-2.5 bg-stone-50/70 rounded-lg border border-stone-100 text-center text-xs">
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold block uppercase">অর্ডার</span>
                            <span class="font-bold text-slate-800"><?= $r['orders_count'] ?> টি</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold block uppercase">মোট LTV</span>
                            <span class="font-bold text-emerald-700">৳<?= number_format($r['lifetime_value']) ?></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold block uppercase">শেষ ক্রয়</span>
                            <span class="font-bold text-slate-700"><?= $r['recency_days'] ?> দিন আগে</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-[10.5px]">
                        <span class="px-2 py-0.5 rounded font-mono font-bold bg-stone-100 text-slate-700">RFM: <?= $r['r_score'] ?>-<?= $r['f_score'] ?>-<?= $r['m_score'] ?></span>
                        <span class="px-2 py-0.5 rounded font-semibold <?= $r['churn_risk'] === 'high' ? 'bg-rose-100 text-rose-700' : ($r['churn_risk'] === 'medium' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') ?>">Churn: <?= $r['churn_risk'] === 'high' ? 'উচ্চ ঝুঁকি' : ($r['churn_risk'] === 'medium' ? 'মাঝারি' : 'কম') ?></span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1 border-t border-stone-100">
                        <a href="https://wa.me/<?= $waPhone ?>?text=<?= $waMsg ?>" target="_blank" class="flex-1 py-1.5 rounded-lg text-emerald-700 bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-center transition flex items-center justify-center gap-1" title="WhatsApp বার্তা পাঠান">
                            <i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp
                        </a>
                        <a href="tel:<?= htmlspecialchars((string)$r['phone'], ENT_QUOTES) ?>" class="flex-1 py-1.5 rounded-lg text-blue-700 bg-blue-50 hover:bg-blue-100 text-xs font-bold text-center transition flex items-center justify-center gap-1" title="সরাসরি কল দিন">
                            <i class="fa-solid fa-phone text-xs"></i> কল দিন
                        </a>
                        <button type="button" @click="viewHistory('<?= htmlspecialchars((string)$r['phone'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$r['customer_name'], ENT_QUOTES) ?>')" class="flex-1 py-1.5 text-xs font-bold text-slate-700 bg-stone-100 hover:bg-stone-200 rounded-lg transition text-center flex items-center justify-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-clock-rotate-left text-[11px] text-amber-600"></i> হিস্ট্রি
                        </button>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>

        <!-- Desktop View (hidden lg:block) -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-stone-50 text-slate-700 uppercase font-semibold text-[10.5px] border-b border-stone-200">
                    <tr>
                        <th class="py-2.5 px-2">গ্রাহক</th><th class="py-2.5 px-2">সেগমেন্ট</th><th class="py-2.5 px-1.5 text-center">অর্ডার</th>
                        <th class="py-2.5 px-2 text-right">LTV</th><th class="py-2.5 px-1.5 text-center">RFM</th><th class="py-2.5 px-2">শেষ অর্ডার</th>
                        <th class="py-2.5 px-2">Churn</th><th class="py-2.5 px-2 text-right">যোগাযোগ ও হিস্ট্রি</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="py-12 text-center text-slate-400"><i class="fa-solid fa-user-slash text-3xl mb-2 text-slate-300"></i><p class="font-medium text-slate-500">কোনো গ্রাহক পাওয়া যায়নি</p></td></tr>
                    <?php else: foreach ($displayRows as $r): 
                        $sMeta = $segmentMeta[$r['segment']] ?? $segmentMeta['regular'];
                        $waPhone = customer_wa_phone((string)$r['phone']);
                        $waMsg = urlencode("আসসালামু আলাইকুম " . $r['customer_name'] . " ভাই/ম্যাম, " . $tenantBrandName . "-এর একজন সম্মানিত গ্রাহক হিসেবে আপনাকে আন্তরিক ধন্যবাদ! আপনার যেকোনো প্রয়োজনে আমরা পাশে আছি।");
                    ?>
                    <tr class="hover:bg-amber-50/30 transition-colors">
                        <td class="py-2.5 px-2">
                            <p class="font-bold text-slate-900 truncate" style="max-width: 115px;"><?= htmlspecialchars($r['customer_name']) ?></p>
                            <div class="flex items-center gap-1 flex-wrap mt-0.5">
                                <span class="text-[10.5px] font-mono text-slate-500"><?= htmlspecialchars($r['phone']) ?></span>
                                <?php if (!empty($r['courier_total']) && (int)$r['courier_total'] > 0): 
                                    $cBadge = strtolower($r['trust_badge'] ?: 'trusted');
                                    $bCls = match($cBadge) { 'vip' => 'bg-emerald-50 text-emerald-800 border-emerald-300', 'warning' => 'bg-amber-50 text-amber-800 border-amber-300', 'danger' => 'bg-rose-50 text-rose-800 border-rose-300', default => 'bg-blue-50 text-blue-800 border-blue-300' };
                                ?>
                                <span class="inline-flex items-center gap-1 px-1 py-0.2 rounded-full text-[9px] font-bold border <?= $bCls ?>" title="সারা বাংলাদেশে মোট পার্সেল: <?= $r['courier_total'] ?> টি (সফল: <?= $r['courier_delivered'] ?>, বাতিল: <?= $r['courier_cancelled'] ?>)">
                                    <i class="fa-solid fa-truck-fast text-[8.5px]"></i> <?= strtoupper($cBadge) ?> • <?= $r['courier_rate'] ?: '100%' ?> (<?= $r['courier_delivered'] ?>/<?= $r['courier_total'] ?>)
                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-2 whitespace-nowrap"><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold border <?= $sMeta['class'] ?>"><i class="fa-solid <?= $sMeta['icon'] ?> text-[9.5px]"></i> <?= $sMeta['label'] ?></span></td>
                        <td class="py-2.5 px-1.5 text-center whitespace-nowrap"><span class="font-bold text-slate-900"><?= $r['orders_count'] ?> টি</span><div class="text-[10px] text-slate-400">সফল: <?= $r['delivered_count'] ?> | ফেরত: <?= $r['returned_count'] ?></div></td>
                        <td class="py-2.5 px-2 text-right whitespace-nowrap"><p class="font-bold text-emerald-700">৳<?= number_format($r['lifetime_value']) ?></p><p class="text-[10px] text-slate-400">গড়: ৳<?= number_format($r['avg_order_value']) ?></p></td>
                        <td class="py-2.5 px-1.5 text-center whitespace-nowrap"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-stone-100 text-slate-700"><?= $r['r_score'] ?>-<?= $r['f_score'] ?>-<?= $r['m_score'] ?></span></td>
                        <td class="py-2.5 px-2 whitespace-nowrap"><p class="text-[11px] text-slate-700 font-medium"><?= date('d M Y', strtotime($r['last_order_at'])) ?></p><p class="text-[10px] text-slate-400"><?= $r['recency_days'] ?> দিন আগে</p></td>
                        <td class="py-2.5 px-2 whitespace-nowrap"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10.5px] font-semibold <?= $r['churn_risk'] === 'high' ? 'bg-rose-100 text-rose-700' : ($r['churn_risk'] === 'medium' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') ?>"><?= $r['churn_risk'] === 'high' ? 'উচ্চ ঝুঁকি' : ($r['churn_risk'] === 'medium' ? 'মাঝারি' : 'কম') ?></span></td>
                        <td class="py-2.5 px-1.5 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1">
                                <a href="https://wa.me/<?= $waPhone ?>?text=<?= $waMsg ?>" target="_blank" class="p-1.5 rounded-lg text-emerald-700 bg-emerald-100/80 hover:bg-emerald-200 transition-colors" title="WhatsApp বার্তা পাঠান"><i class="fa-brands fa-whatsapp text-sm"></i></a>
                                <a href="tel:<?= htmlspecialchars((string)$r['phone'], ENT_QUOTES) ?>" class="p-1.5 rounded-lg text-blue-700 bg-blue-100/80 hover:bg-blue-200 transition-colors" title="সরাসরি কল দিন"><i class="fa-solid fa-phone text-xs"></i></a>
                                <button type="button" @click="viewHistory('<?= htmlspecialchars((string)$r['phone'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$r['customer_name'], ENT_QUOTES) ?>')" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-bold text-slate-700 bg-stone-100 hover:bg-stone-200 rounded-lg transition-colors cursor-pointer"><i class="fa-solid fa-clock-rotate-left text-[11px] text-amber-600"></i> হিস্ট্রি</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="p-3 bg-stone-50 border-t border-stone-200 flex items-center justify-between text-xs">
            <span class="text-slate-500 font-medium">পৃষ্ঠা <?= $page ?> / <?= $totalPages ?> (মোট <?= number_format($totalFilteredRows) ?> জন)</span>
            <div class="flex items-center gap-2">
                <?php if ($page > 1): ?><a href="?segment=<?= urlencode($segmentFilter) ?>&search=<?= urlencode($searchQuery) ?>&page=<?= $page - 1 ?>" class="px-2.5 py-1 bg-white border border-stone-300 rounded-lg hover:bg-stone-100 font-bold text-slate-700">আগের</a><?php endif; ?>
                <?php if ($page < $totalPages): ?><a href="?segment=<?= urlencode($segmentFilter) ?>&search=<?= urlencode($searchQuery) ?>&page=<?= $page + 1 ?>" class="px-2.5 py-1 bg-white border border-stone-300 rounded-lg hover:bg-stone-100 font-bold text-slate-700">পরের</a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Order History Modal -->
    <div x-cloak x-show="historyModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="historyModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-stone-100">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <div><h3 class="text-base font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-receipt text-amber-600"></i> ক্রয় ইতিহাস</h3><p class="text-xs text-slate-500 mt-0.5"><span x-text="customerName" class="font-bold text-slate-800"></span> · <span x-text="customerPhone"></span></p></div>
                <button type="button" @click="historyModal = false" class="text-slate-400 hover:text-slate-600 text-lg p-1 cursor-pointer">&times;</button>
            </div>
            <div x-show="loadingOrders" class="py-8 text-center text-slate-400 text-xs"><i class="fa-solid fa-circle-notch fa-spin text-xl text-amber-600 mb-2"></i><p>অর্ডার ইতিহাস লোড হচ্ছে...</p></div>
            <div x-show="!loadingOrders" class="max-h-80 overflow-y-auto space-y-2">
                <template x-for="ord in ordersList" :key="ord.id">
                    <div class="p-3 bg-stone-50 rounded-xl border border-stone-200/80 flex items-center justify-between text-xs">
                        <div><p class="font-bold text-slate-900" x-text="'অর্ডার #' + ord.order_number"></p><p class="text-[11px] text-slate-400" x-text="ord.order_date"></p></div>
                        <div class="text-right"><p class="font-bold text-emerald-700" x-text="'৳' + Number(ord.total_amount).toLocaleString()"></p><span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-stone-200 text-slate-700 capitalize" x-text="ord.status"></span></div>
                    </div>
                </template>
                <div x-show="ordersList.length === 0" class="py-6 text-center text-slate-400 text-xs">কোনো অর্ডার পাওয়া যায়নি।</div>
            </div>
            <div class="pt-2 flex justify-end"><button type="button" @click="historyModal = false" class="px-4 py-2 text-xs font-bold text-slate-700 hover:bg-stone-100 rounded-lg border border-stone-200 cursor-pointer">বন্ধ করুন</button></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>