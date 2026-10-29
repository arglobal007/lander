<?php
declare(strict_types=1);

/**
 * Superadmin Central Customer Data Lake & Meta Audience Exporter
 * Consolidated Cross-Store Customer Directory, RFM & High-Value Vault
 * 
 * @version 1.0.0
 * Line limit: < 240 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/platform_intelligence_service.php';

superadmin_require();
$pdo = baby_katha_db();

// Handle Meta Ads CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'meta_csv') {
    $tier = trim((string)($_GET['tier'] ?? 'all'));
    PlatformIntelligenceService::streamMetaAudienceCsv($pdo, $tier);
    exit;
}

$tier = trim((string)($_GET['tier'] ?? 'all'));
if (!in_array($tier, ['all', 'vip', 'frequent', 'cross_store'], true)) {
    $tier = 'all';
}
$search = trim((string)($_GET['q'] ?? ''));

$stats = PlatformIntelligenceService::getCustomerLakeStats($pdo);
$customers = PlatformIntelligenceService::getCustomerDataLake($pdo, $search, $tier, 50, 0);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header with Action Export Buttons -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>💎 সেন্ট্রাল কাস্টমার ডেটা লেক</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সকল মার্চেন্ট স্টোরের ভেরিফায়েড ক্রেতাদের মোবাইল ডেটাবেজ ও ফেসবুক অডিয়েন্স ভল্ট</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="?export=meta_csv&tier=vip" class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 text-slate-950 font-black text-xs transition shadow-md flex items-center gap-1.5">
                <i class="fa-brands fa-facebook"></i> VIP অডিয়েন্স CSV
            </a>
            <a href="?export=meta_csv&tier=frequent" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 font-bold text-xs transition border border-slate-700 flex items-center gap-1.5">
                <i class="fa-solid fa-repeat text-amber-400"></i> রিপিট বায়ার CSV
            </a>
            <a href="?export=meta_csv&tier=all" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs transition border border-slate-700 flex items-center gap-1.5">
                <i class="fa-solid fa-file-csv text-emerald-400"></i> সকল কাস্টমার CSV
            </a>
        </div>
    </div>

    <!-- 4 High-Level Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট ইউনিক ক্রেতা</p>
            <h3 class="text-2xl font-black text-white mt-1"><?= number_format($stats['total_buyers']) ?> জন</h3>
            <p class="text-[11px] text-blue-400 mt-0.5 font-semibold">ভেরিফায়েড মোবাইল নম্বর</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ভিআইপি বায়ার্স (VIP)</p>
            <h3 class="text-2xl font-black text-amber-400 mt-1"><?= number_format($stats['vip_buyers']) ?> জন</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">৳ ৩,০০০+ বা ৩+ অর্ডার</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ক্রস-স্টোর ক্রেতা</p>
            <h3 class="text-2xl font-black text-purple-400 mt-1"><?= number_format($stats['cross_store_buyers']) ?> জন</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">একাধিক স্টোর থেকে কিনেছেন</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">সম্মিলিত প্ল্যাটফর্ম LTV</p>
            <h3 class="text-2xl font-black text-emerald-400 mt-1">৳ <?= number_format($stats['total_ltv']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">লাইফটাইম কাস্টমার ভ্যালু</p>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-slate-900 p-3.5 rounded-2xl border border-slate-800">
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <a href="?tier=all" class="px-3 py-1.5 rounded-xl font-bold <?= $tier === 'all' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">সব বায়ার (<?= number_format($stats['total_buyers']) ?>)</a>
            <a href="?tier=vip" class="px-3 py-1.5 rounded-xl font-bold <?= $tier === 'vip' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">👑 ভিআইপি (<?= number_format($stats['vip_buyers']) ?>)</a>
            <a href="?tier=frequent" class="px-3 py-1.5 rounded-xl font-bold <?= $tier === 'frequent' ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">🔁 রিপিট বায়ার</a>
            <a href="?tier=cross_store" class="px-3 py-1.5 rounded-xl font-bold <?= $tier === 'cross_store' ? 'bg-purple-500 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' ?>">🔄 ক্রস-স্টোর বায়ার</a>
        </div>
        <form method="GET" class="w-full sm:w-64" role="search">
            <input type="hidden" name="tier" value="<?= htmlspecialchars($tier) ?>">
            <div class="relative">
                <label for="lakeSearchInput" class="sr-only">নাম, ফোন বা জেলা খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-500 text-xs"></i>
                <input type="text" id="lakeSearchInput" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="নাম, ফোন বা জেলা খুঁজুন..." autocomplete="off" aria-label="নাম, ফোন বা জেলা খুঁজুন" class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
        </form>
    </div>

    <!-- Data Lake Table -->
    <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4">ক্রেতার নাম ও মোবাইল</th>
                        <th class="py-3 px-4">সর্বশেষ জেলা / ঠিকানা</th>
                        <th class="py-3 px-3 text-center">মোট অর্ডার</th>
                        <th class="py-3 px-3 text-right">লাইফটাইম স্পেন্ড (LTV)</th>
                        <th class="py-3 px-4">যেসব স্টোর থেকে কেনা</th>
                        <th class="py-3 px-3 text-center">ট্রাস্ট স্কোর</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php if (!empty($customers)): ?>
                        <?php foreach ($customers as $c): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4">
                                <p class="font-bold text-white"><?= htmlspecialchars($c['customer_name'] ?: 'Customer') ?></p>
                                <p class="font-mono text-amber-400 font-bold text-[11px]"><?= htmlspecialchars($c['customer_phone']) ?></p>
                            </td>
                            <td class="py-3 px-4 text-slate-300 max-w-xs truncate">
                                <?= htmlspecialchars(mb_substr($c['last_address'] ?? 'N/A', 0, 45, 'UTF-8')) ?>
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-white"><?= (int)$c['lifetime_orders'] ?> টি</td>
                            <td class="py-3 px-3 text-right font-bold text-emerald-400 font-mono">৳ <?= number_format((float)$c['lifetime_spent']) ?></td>
                            <td class="py-3 px-4 text-slate-300">
                                <span class="px-2 py-0.5 rounded-md bg-slate-800 text-purple-300 border border-slate-700 text-[10px] font-bold">
                                    <?= (int)$c['stores_shopped'] ?> টি স্টোর
                                </span>
                                <span class="text-[10px] text-slate-400 block truncate max-w-xs mt-0.5"><?= htmlspecialchars($c['stores_list'] ?? '') ?></span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                    <?= htmlspecialchars(strtoupper($c['trust_badge'] ?: 'VERIFIED')) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <a href="https://wa.me/88<?= preg_replace('/\D+/', '', $c['customer_phone']) ?>" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500 text-emerald-400 hover:text-slate-950 transition border border-emerald-500/30 text-xs font-semibold inline-flex items-center gap-1">
                                    <i class="fa-brands fa-whatsapp"></i> চ্যাট
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="py-8 text-center text-slate-500">কোনো ক্রেতার ডেটা পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
