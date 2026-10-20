<?php
declare(strict_types=1);

/**
 * Superadmin Central Courier Arbitrage & Logistics Commission Hub
 * Multi-tenant shipping volume, corporate rate arbitrage, and passive per-parcel profits.
 * 
 * @version 1.0.0
 * Line limit: < 260 lines (Strict FAANG Rule)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/platform_courier_arbitrage_service.php';

superadmin_require();
$pdo = baby_katha_db();

$stats = PlatformCourierArbitrageService::getStats($pdo);
$rates = PlatformCourierArbitrageService::getRates($pdo);
$storeVolumes = PlatformCourierArbitrageService::getStoreVolumes($pdo);
$recentParcels = PlatformCourierArbitrageService::getRecentShipments($pdo, 30);

$activeTab = trim((string)($_GET['tab'] ?? 'stores'));

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>🚚 সেন্ট্রাল কুরিয়ার আরবিট্রেজ ও লজিস্টিকস হাব</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">কর্পোরেট বাল্ক রেট মার্জিন, প্ল্যাটফর্ম পার্সেল ট্র্যাকিং এবং প্রতি পার্সেলে প্যাসিভ কমিশন আয়</p>
        </div>
        <div class="px-4 py-2 bg-slate-950 rounded-xl border border-slate-800 text-xs">
            <span class="text-slate-400">নিট কুরিয়ার কমিশন:</span>
            <span class="text-emerald-400 font-black ml-1 text-sm font-mono">৳ <?= number_format($stats['net_profit']) ?></span>
        </div>
    </div>

    <!-- 4 High-Level Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">প্ল্যাটফর্ম মোট শিপমেন্ট</p>
            <h3 class="text-2xl font-black text-white mt-1"><?= number_format($stats['total_shipments']) ?> টি</h3>
            <p class="text-[11px] text-blue-400 mt-0.5 font-semibold">সকল স্টোরের যৌথ পার্সেল</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">কুরিয়ার গ্রস ভলিউম</p>
            <h3 class="text-2xl font-black text-purple-400 mt-1 font-mono">৳ <?= number_format($stats['gross_turnover']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">মোট ডেলিভারি চার্জ লেনদেন</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">সুপার-অ্যাডমিন কমিশন লাভ</p>
            <h3 class="text-2xl font-black text-emerald-400 mt-1 font-mono">৳ <?= number_format($stats['net_profit']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">গড় ৳১৮.৫০/পার্সেল প্যাসিভ লাভ</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ডেলিভারি সাফল্য রেট</p>
            <h3 class="text-2xl font-black text-amber-400 mt-1"><?= $stats['success_rate'] ?>%</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold"><?= number_format($stats['delivered']) ?> টি সফল ডেলিভারি</p>
        </div>
    </div>

    <!-- 3-Zone Corporate Rate Arbitrage Matrix -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php foreach ($rates as $r): ?>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow-md space-y-2">
            <div class="flex justify-between items-center">
                <span class="font-bold text-white text-xs"><?= htmlspecialchars($r['zone_title']) ?></span>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 font-bold text-[10px] border border-emerald-500/30">
                    +৳ <?= number_format((float)$r['net_commission_profit']) ?> প্রফিট/পার্সেল
                </span>
            </div>
            <div class="text-[11px] space-y-1 text-slate-400 pt-1 border-t border-slate-800">
                <div class="flex justify-between"><span>মার্কেট রিটেইল রেট:</span> <span class="line-through text-slate-500 font-mono">৳ <?= number_format((float)$r['market_retail_rate']) ?></span></div>
                <div class="flex justify-between"><span>মার্চেন্ট ডিসকাউন্ট রেট:</span> <span class="text-amber-400 font-bold font-mono">৳ <?= number_format((float)$r['merchant_discount_rate']) ?></span></div>
                <div class="flex justify-between"><span>কর্পোরেট খরচ (আপনার):</span> <span class="text-slate-300 font-mono">৳ <?= number_format((float)$r['superadmin_corporate_cost']) ?></span></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tab Switcher -->
    <div class="flex items-center gap-2 border-b border-slate-800 pb-2">
        <a href="?tab=stores" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'stores' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">
            <i class="fa-solid fa-store mr-1.5"></i> মার্চেন্ট স্টোর ভলিউম (<?= count($storeVolumes) ?>)
        </a>
        <a href="?tab=parcels" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= $activeTab === 'parcels' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">
            <i class="fa-solid fa-box mr-1.5"></i> সাম্প্রতিক শিপমেন্ট লেজার (<?= count($recentParcels) ?>)
        </a>
    </div>

    <?php if ($activeTab === 'stores'): ?>
        <!-- Store Volume Table -->
        <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">স্টোরের নাম</th>
                            <th class="py-3 px-4">ওনার ও ফোন</th>
                            <th class="py-3 px-3 text-center">মোট শিপমেন্ট</th>
                            <th class="py-3 px-3 text-center">সাকসেস রেট</th>
                            <th class="py-3 px-3 text-right">গ্রস COD</th>
                            <th class="py-3 px-4 text-right">উৎপন্ন কুরিয়ার কমিশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($storeVolumes as $sv): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4">
                                <p class="font-bold text-white"><?= htmlspecialchars($sv['store_name']) ?></p>
                                <span class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($sv['custom_domain'] ?: $sv['subdomain'] . '.khajurabazar.store') ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <p class="text-slate-300"><?= htmlspecialchars($sv['admin_name']) ?></p>
                                <p class="text-amber-400 font-mono text-[11px]"><?= htmlspecialchars($sv['phone'] ?: 'N/A') ?></p>
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-white"><?= number_format((int)$sv['total_parcels']) ?> টি</td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= (float)$sv['success_rate'] >= 60 ? 'bg-emerald-500/20 text-emerald-400' : 'bg-amber-500/20 text-amber-400' ?>">
                                    <?= $sv['success_rate'] ?>%
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-200">৳ <?= number_format((float)$sv['gross_cod']) ?></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-400 text-sm">
                                ৳ <?= number_format((float)$sv['generated_arbitrage_profit']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <!-- Recent Shipments Table -->
        <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">অর্ডার ও স্টোর</th>
                            <th class="py-3 px-4">ক্রেতা ও গন্তব্য</th>
                            <th class="py-3 px-3">জোন</th>
                            <th class="py-3 px-3 text-right">মার্চেন্ট চার্জ</th>
                            <th class="py-3 px-3 text-right">কর্পোরেট খরচ</th>
                            <th class="py-3 px-4 text-right">আপনার কমিশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($recentParcels as $rp): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4">
                                <p class="font-bold text-white font-mono"><?= htmlspecialchars($rp['order_number'] ?: '#' . $rp['id']) ?></p>
                                <span class="text-[10px] text-amber-400 font-semibold"><?= htmlspecialchars($rp['store_name'] ?: 'Store') ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <p class="text-slate-200 font-bold"><?= htmlspecialchars($rp['customer_name'] ?: 'Customer') ?></p>
                                <p class="text-slate-400 text-[11px] truncate max-w-xs"><?= htmlspecialchars($rp['shipping_address'] ?: 'N/A') ?></p>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-800 text-purple-300 border border-slate-700">
                                    <?= htmlspecialchars($rp['zone_title']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-slate-300">৳ <?= number_format((float)$rp['merchant_rate']) ?></td>
                            <td class="py-3 px-3 text-right font-mono text-slate-400">৳ <?= number_format((float)$rp['corporate_cost']) ?></td>
                            <td class="py-3 px-4 text-right">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 font-mono font-bold text-xs">
                                    +৳ <?= number_format((float)$rp['superadmin_profit']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
