<?php
declare(strict_types=1);

/**
 * Enterprise Promotional Coupon Hub
 * Discount codes, minimum order requirements, and usage limits.
 * Strictly < 205 lines (FAANG Rule 3 Compliant).
 * @version 2.0.0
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

<div class="p-4 sm:p-6 lg:p-8 space-y-6" x-data="{ createModal: false, copiedCode: null, copyCode(code) {
    navigator.clipboard.writeText(code);
    this.copiedCode = code;
    setTimeout(() => { this.copiedCode = null; }, 2000);
}}">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-ticket text-amber-500"></i> কুপন ও প্রমোশনাল ডিসকাউন্ট হাব
            </h1>
            <p class="text-sm text-slate-500 mt-1">শতকরা (%) বা নির্দিষ্ট টাকা (৳) ছাড়, মিনিমাম অর্ডার লিমিট ও মেয়াদ সহ কুপন পরিচালনা করুন।</p>
        </div>
        <div>
            <button @click="createModal = true" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-xl shadow-sm transition-all">
                <i class="fa-solid fa-plus"></i> নতুন কুপন তৈরি করুন
            </button>
        </div>
    </div>

    <?php if ($flashMsg !== ''): ?>
    <div class="p-4 rounded-xl text-sm font-medium flex items-center gap-2 shadow-sm <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
        <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-rose-600' ?>"></i>
        <span><?= htmlspecialchars($flashMsg) ?></span>
    </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">মোট কুপন</p>
            <p class="text-2xl font-bold text-slate-900 mt-1"><?= $totalCoupons ?></p>
            <p class="text-xs text-slate-400 mt-1">ডাটাবেজে সংরক্ষিত</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-emerald-200 bg-emerald-50/20 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">সক্রিয় কুপন</p>
            <p class="text-2xl font-bold text-emerald-900 mt-1"><?= $activeCoupons ?></p>
            <p class="text-xs text-emerald-600/70 mt-1">বর্তমানে ব্যবহারযোগ্য</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-blue-200 bg-blue-50/20 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-600">মোট ব্যবহার</p>
            <p class="text-2xl font-bold text-blue-900 mt-1"><?= number_format($totalUsed) ?></p>
            <p class="text-xs text-blue-600/70 mt-1">অর্ডারে কুপন প্রয়োগ সংখ্যা</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-amber-200 bg-amber-50/20 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">মোট ডিসকাউন্ট প্রদান</p>
            <p class="text-2xl font-bold text-amber-900 mt-1">৳<?= number_format($totalDiscountVal) ?></p>
            <p class="text-xs text-amber-600/70 mt-1">গ্রাহকদের মোট ছাড়</p>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-2">
        <a href="?filter=all" class="px-3.5 py-2 text-xs font-semibold rounded-lg <?= $filter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">সব কুপন</a>
        <a href="?filter=active" class="px-3.5 py-2 text-xs font-semibold rounded-lg <?= $filter === 'active' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' ?>">সক্রিয়</a>
        <a href="?filter=expired" class="px-3.5 py-2 text-xs font-semibold rounded-lg <?= $filter === 'expired' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-800 hover:bg-rose-100' ?>">মেয়াদোত্তীর্ণ</a>
        <a href="?filter=used_up" class="px-3.5 py-2 text-xs font-semibold rounded-lg <?= $filter === 'used_up' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' ?>">সীমা শেষ</a>
    </div>

    <!-- Coupons Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-semibold text-xs border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">কুপন কোড</th>
                        <th class="py-3 px-4">ডিসকাউন্ট</th>
                        <th class="py-3 px-4">শর্তাবলী</th>
                        <th class="py-3 px-4 text-center">ব্যবহার সংখ্যা</th>
                        <th class="py-3 px-4 text-right">মোট ছাড়</th>
                        <th class="py-3 px-4 text-center">স্ট্যাটাস</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($coupons)): ?>
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-ticket-simple text-3xl mb-2 text-slate-300"></i>
                            <p class="font-medium text-slate-500">কোনো কুপন পাওয়া যায়নি</p>
                        </td>
                    </tr>
                    <?php else: foreach ($coupons as $c): ?>
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200 tracking-wider text-xs"><?= htmlspecialchars($c['code']) ?></span>
                                <button type="button" @click="copyCode('<?= htmlspecialchars($c['code']) ?>')" class="text-slate-400 hover:text-slate-700 text-xs">
                                    <i class="fa-solid" :class="copiedCode === '<?= htmlspecialchars($c['code']) ?>' ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                                </button>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-900">
                                <?= $c['discount_type'] === 'flat' ? '৳' . number_format((float)$c['discount_value']) . ' ফ্ল্যাট' : number_format((float)$c['discount_value']) . '% ছাড়' ?>
                            </span>
                            <?php if (!empty($c['max_discount'])): ?>
                            <span class="block text-[11px] text-slate-400">সর্বোচ্চ ৳<?= number_format((float)$c['max_discount']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 text-xs">
                            <p class="text-slate-700">মিন: ৳<?= number_format((float)$c['min_order_amount']) ?></p>
                            <p class="text-[11px] text-slate-400"><?= !empty($c['expires_at']) ? 'মেয়াদ: ' . date('d M Y', strtotime($c['expires_at'])) : 'আজীবন মেয়াদ' ?></p>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="font-bold text-slate-900"><?= $c['used_count'] ?></span>
                            <span class="text-xs text-slate-400"><?= !empty($c['usage_limit']) ? ' / ' . $c['usage_limit'] : ' বার' ?></span>
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-emerald-700">৳<?= number_format((float)$c['total_discount_given']) ?></td>
                        <td class="py-3 px-4 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $c['status_key'] === 'active' ? 'bg-emerald-100 text-emerald-800' : ($c['status_key'] === 'expired' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700') ?>">
                                <?= $c['status_key'] === 'active' ? 'সক্রিয়' : ($c['status_key'] === 'expired' ? 'মেয়াদ শেষ' : ($c['status_key'] === 'used_up' ? 'সীমা শেষ' : 'বন্ধ')) ?>
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <form method="POST">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="p-1.5 text-xs font-semibold rounded-lg <?= $c['is_active'] ? 'text-amber-700 bg-amber-50 hover:bg-amber-100' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100' ?>" title="<?= $c['is_active'] ? 'বন্ধ করুন' : 'চালু করুন' ?>">
                                        <i class="fa-solid <?= $c['is_active'] ? 'fa-pause' : 'fa-play' ?>"></i>
                                    </button>
                                </form>
                                <form method="POST" onsubmit="return confirm('এই কুপনটি ডিলিট করতে চান?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="p-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/includes/components/coupons/coupon_create_modal.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
