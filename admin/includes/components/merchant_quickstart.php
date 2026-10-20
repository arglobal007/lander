<?php
declare(strict_types=1);

/**
 * Merchant Quickstart & Store Launchpad Component
 * Shown on the admin dashboard for sub-tenants to guide store onboarding.
 * 
 * Line limit: < 160 lines (Rule 3)
 */

if (!isset($activeTenantId) || $activeTenantId <= 1) {
    return;
}

$courierFile = LANDER_ROOT_PATH . "/storage/courier_settings_{$activeTenantId}.json";
$courierConfigured = false;
$activeCourierName = 'অনির্ধারিত';
if (file_exists($courierFile)) {
    $cData = json_decode((string)file_get_contents($courierFile), true);
    if (!empty($cData['couriers'])) {
        foreach ($cData['couriers'] as $cKey => $cItem) {
            if (!empty($cItem['enabled'])) {
                $courierConfigured = true;
                $activeCourierName = ucfirst($cKey);
                break;
            }
        }
    }
}

$prodCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE tenant_id = {$activeTenantId}")->fetchColumn();
$lpCount = (int)$pdo->query("SELECT COUNT(*) FROM landing_pages WHERE tenant_id = {$activeTenantId}")->fetchColumn();
$orderCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE tenant_id = {$activeTenantId} AND deleted_at IS NULL")->fetchColumn();

// Setup progress calculation
$stepsCompleted = 1; // Step 1: Store registered (always true)
if ($courierConfigured) $stepsCompleted++;
if ($prodCount > 0 || $lpCount > 0) $stepsCompleted++;
if ($orderCount > 0) $stepsCompleted++;
$progressPct = (int)(($stepsCompleted / 4) * 100);

if ($stepsCompleted >= 4 && !isset($_GET['show_quickstart'])) {
    // Merchant fully operational, don't overwhelm the dashboard
    return;
}
?>

<div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-600 border border-orange-200">
                    <i class="fa-solid fa-rocket text-orange-500"></i> মার্চেন্ট লঞ্চপ্যাড
                </span>
                <span class="text-xs text-slate-500 font-bold">ধাপ: <?= $stepsCompleted ?>/৪ সম্পন্ন (<?= $progressPct ?>%)</span>
            </div>
            <h3 class="text-base font-extrabold text-slate-800 mt-1">আপনার স্টোর দ্রুত সেলসের জন্য প্রস্তুত করুন</h3>
        </div>
        <div class="w-full sm:w-48 bg-slate-100 rounded-full h-2.5 overflow-hidden border border-slate-200">
            <div class="bg-gradient-to-r from-orange-500 to-emerald-500 h-2.5 rounded-full transition-all duration-500" style="width: <?= $progressPct ?>%"></div>
        </div>
    </div>

    <!-- 4 Key Onboarding Milestones -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <!-- Milestone 1: Store & Domain -->
        <div class="bg-slate-50 hover:bg-slate-100/70 p-3.5 rounded-xl border border-slate-200/80 space-y-1.5 transition">
            <div class="flex items-center justify-between">
                <span class="font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i> ১. স্টোর প্রোফাইল
                </span>
                <span class="text-[10px] text-emerald-700 font-bold bg-emerald-100 px-2 py-0.5 rounded">সক্রিয়</span>
            </div>
            <p class="text-[11px] text-slate-500 leading-relaxed">ডোমেইন ও ব্র্যান্ডিং লাইভ কনফিগার করা আছে।</p>
        </div>

        <!-- Milestone 2: Courier -->
        <div class="bg-slate-50 hover:bg-slate-100/70 p-3.5 rounded-xl border border-slate-200/80 space-y-1.5 transition">
            <div class="flex items-center justify-between">
                <span class="font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid <?= $courierConfigured ? 'fa-circle-check text-emerald-600' : 'fa-circle-exclamation text-amber-500' ?>"></i> ২. কুরিয়ার গেটওয়ে
                </span>
                <?php if ($courierConfigured): ?>
                    <span class="text-[10px] text-emerald-700 font-bold bg-emerald-100 px-2 py-0.5 rounded"><?= htmlspecialchars($activeCourierName) ?></span>
                <?php else: ?>
                    <a href="courier_hub.php" class="text-[10px] text-amber-700 hover:text-amber-800 font-bold bg-amber-100 px-2 py-0.5 rounded transition">যুক্ত করুন &rarr;</a>
                <?php endif; ?>
            </div>
            <p class="text-[11px] text-slate-500 leading-relaxed">পাঠাও বা স্টিডফাস্ট API দিয়ে সরাসরি পার্সেল বুকিং।</p>
        </div>

        <!-- Milestone 3: Landing Page & Products -->
        <div class="bg-slate-50 hover:bg-slate-100/70 p-3.5 rounded-xl border border-slate-200/80 space-y-1.5 transition">
            <div class="flex items-center justify-between">
                <span class="font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid <?= ($prodCount > 0 || $lpCount > 0) ? 'fa-circle-check text-emerald-600' : 'fa-circle-exclamation text-amber-500' ?>"></i> ৩. ক্যাটালগ ও ল্যান্ডার
                </span>
                <span class="text-[10px] text-slate-700 font-mono font-bold bg-slate-200 px-2 py-0.5 rounded"><?= $prodCount ?> আইটেম</span>
            </div>
            <p class="text-[11px] text-slate-500 leading-relaxed">উচ্চগতির কনভার্সন ল্যান্ডিং পেজ দিয়ে সরাসরি সেলস।</p>
        </div>

        <!-- Milestone 4: Billing & Support -->
        <div class="bg-slate-50 hover:bg-slate-100/70 p-3.5 rounded-xl border border-slate-200/80 space-y-1.5 transition">
            <div class="flex items-center justify-between">
                <span class="font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-credit-card text-orange-500"></i> ৪. সাবস্ক্রিপশন
                </span>
                <a href="billing.php" class="text-[10px] text-orange-700 hover:text-orange-800 font-bold bg-orange-100 px-2 py-0.5 rounded transition">বিলিং হাব &rarr;</a>
            </div>
            <p class="text-[11px] text-slate-500 leading-relaxed">রেফারেন্স: <span class="font-mono font-bold text-slate-700 bg-slate-200 px-1.5 py-0.5 rounded">STORE-<?= $activeTenantId ?></span></p>
        </div>
    </div>
</div>
