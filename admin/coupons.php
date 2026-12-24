<?php
declare(strict_types=1);

/**
 * Enterprise Promotional Coupon Hub
 * Discount codes, minimum order requirements, and usage limits.
 * Strictly < 140 lines (FAANG Rule 3 Compliant).
 * @version 3.529.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/coupon_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

$flashMsg = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));
    try {
        baby_katha_require_csrf(true);
        if ($action === 'create') {
            if (CouponService::createCoupon($pdo, $_POST, $activeTenantId)) {
                $flashMsg = 'নতুন কুপন সফলভাবে তৈরি করা হয়েছে!';
            }
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            if (CouponService::toggleActive($pdo, $id, $activeTenantId)) {
                $flashMsg = 'কুপনের স্ট্যাটাস পরিবর্তন করা হয়েছে।';
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if (CouponService::deleteCoupon($pdo, $id, $activeTenantId)) {
                $flashMsg = 'কুপনটি সফলভাবে মুছে ফেলা হয়েছে।';
            }
        }
    } catch (Throwable $e) {
        $flashMsg = $e->getMessage();
        $flashType = 'error';
    }
}

$filter = trim((string)($_GET['filter'] ?? 'all'));
$coupons = CouponService::getCoupons($pdo, $filter, $activeTenantId);

$totalCoupons = count($coupons);
$activeCoupons = 0;
$totalUsed = 0;
$totalDiscountVal = 0.0;
foreach ($coupons as $c) {
    if ($c['status_key'] === 'active') $activeCoupons++;
    $totalUsed += (int)$c['used_count'];
    $totalDiscountVal += (float)$c['total_discount_given'];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 space-y-6 max-w-7xl mx-auto" x-data="{ createModal: false, copiedCode: null, copyCode(code) {
    navigator.clipboard.writeText(code);
    this.copiedCode = code;
    setTimeout(() => { this.copiedCode = null; }, 2000);
}}" @keydown.escape.window="createModal = false">
    <!-- Header Banner -->
    <div class="bg-white p-5 md:p-6 rounded-2xl border border-orange-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4 text-slate-900">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($projectName) ?>
                </span>
                <span class="text-xs text-slate-500 font-medium">| Promotional Hub</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-ticket text-orange-500"></i>
                <span>কুপন ও প্রমোশনাল ডিসকাউন্ট হাব</span>
            </h1>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">শতকরা (%) বা নির্দিষ্ট টাকা (৳) ছাড়, মিনিমাম অর্ডার লিমিট ও মেয়াদ সহ কুপন পরিচালনা করুন।</p>
        </div>
        <div>
            <button @click="createModal = true" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 rounded-xl shadow-md transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-plus"></i> নতুন কুপন তৈরি করুন
            </button>
        </div>
    </div>

    <?php if ($flashMsg !== ''): ?>
    <div class="p-3.5 rounded-xl text-xs font-bold flex items-center gap-2 shadow-xs <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
        <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-rose-600' ?>"></i>
        <span><?= htmlspecialchars($flashMsg) ?></span>
    </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-stone-200 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400">মোট কুপন</p>
            <p class="text-lg sm:text-2xl font-black text-slate-900 mt-1"><?= $totalCoupons ?></p>
            <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5">ডাটাবেজে সংরক্ষিত</p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-emerald-600">সক্রিয় কুপন</p>
            <p class="text-lg sm:text-2xl font-black text-emerald-900 mt-1"><?= $activeCoupons ?></p>
            <p class="text-[10px] sm:text-[11px] text-emerald-600/70 mt-0.5">বর্তমানে ব্যবহারযোগ্য</p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-blue-200 bg-blue-50/20 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-blue-600">মোট ব্যবহার</p>
            <p class="text-lg sm:text-2xl font-black text-blue-900 mt-1"><?= number_format($totalUsed) ?></p>
            <p class="text-[10px] sm:text-[11px] text-blue-600/70 mt-0.5">অর্ডারে প্রয়োগ সংখ্যা</p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-amber-200 bg-amber-50/20 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-amber-600">মোট ডিসকাউন্ট প্রদান</p>
            <p class="text-lg sm:text-2xl font-black text-amber-900 mt-1">৳<?= number_format($totalDiscountVal) ?></p>
            <p class="text-[10px] sm:text-[11px] text-amber-600/70 mt-0.5">গ্রাহকদের মোট ছাড়</p>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="bg-white p-3.5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-1.5 flex-wrap text-xs">
        <a href="?filter=all" class="px-3.5 py-1.5 font-bold rounded-lg transition <?= $filter === 'all' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200' ?>">সব কুপন</a>
        <a href="?filter=active" class="px-3.5 py-1.5 font-bold rounded-lg transition <?= $filter === 'active' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' ?>">সক্রিয়</a>
        <a href="?filter=expired" class="px-3.5 py-1.5 font-bold rounded-lg transition <?= $filter === 'expired' ? 'bg-rose-600 text-white shadow-xs' : 'bg-rose-50 text-rose-800 hover:bg-rose-100' ?>">মেয়াদোত্তীর্ণ</a>
        <a href="?filter=used_up" class="px-3.5 py-1.5 font-bold rounded-lg transition <?= $filter === 'used_up' ? 'bg-amber-600 text-white shadow-xs' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' ?>">সীমা শেষ</a>
    </div>

    <?php require __DIR__ . '/includes/components/coupons/coupons_table.php'; ?>

    <?php require __DIR__ . '/includes/components/coupons/coupon_create_modal.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>