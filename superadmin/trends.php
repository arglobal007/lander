<?php
declare(strict_types=1);

/**
 * Superadmin Winning Product Radar (Market Intelligence)
 * Cross-Store Winning Trends, Hot Selling Items & Gross Analytics
 * 
 * @version 1.0.0
 * Line limit: < 220 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/platform_intelligence_service.php';

superadmin_require();
$pdo = baby_katha_db();

$days = (int)($_GET['days'] ?? 30);
if (!in_array($days, [7, 30, 90, 365], true)) {
    $days = 30;
}

$kpis = PlatformIntelligenceService::getTrendKpis($pdo, $days);
$winningProducts = PlatformIntelligenceService::getWinningProducts($pdo, $days, 25);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>🔥 ক্রস-স্টোর উইনিং প্রোডাক্ট রাডার</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সকল মার্চেন্ট স্টোরের লাইভ হট-সেলিং পণ্য, সর্বোচ্চ কাটতি ও গ্রস রেভিনিউ অ্যানালিটিক্স</p>
        </div>
        <!-- Time Filter -->
        <div class="flex items-center gap-1.5 bg-slate-950 p-1.5 rounded-xl border border-slate-800 text-xs">
            <a href="?days=7" class="px-3 py-1 rounded-lg font-bold transition <?= $days === 7 ? 'bg-amber-500 text-slate-950' : 'text-slate-400 hover:text-white' ?>">৭ দিন</a>
            <a href="?days=30" class="px-3 py-1 rounded-lg font-bold transition <?= $days === 30 ? 'bg-amber-500 text-slate-950' : 'text-slate-400 hover:text-white' ?>">৩০ দিন</a>
            <a href="?days=90" class="px-3 py-1 rounded-lg font-bold transition <?= $days === 90 ? 'bg-amber-500 text-slate-950' : 'text-slate-400 hover:text-white' ?>">৩ মাস</a>
            <a href="?days=365" class="px-3 py-1 rounded-lg font-bold transition <?= $days === 365 ? 'bg-amber-500 text-slate-950' : 'text-slate-400 hover:text-white' ?>">১ বছর</a>
        </div>
    </div>

    <!-- 4 Platform Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">প্ল্যাটফর্ম মোট অর্ডার (<?= $days ?> দিনে)</p>
            <h3 class="text-2xl font-black text-white mt-1"><?= number_format($kpis['total_orders']) ?> টি</h3>
            <p class="text-[11px] text-amber-400 mt-0.5 font-semibold">সকল স্টোরের সম্মিলিত বিক্রি</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট প্ল্যাটফর্ম রেভিনিউ</p>
            <h3 class="text-2xl font-black text-emerald-400 mt-1">৳ <?= number_format($kpis['total_revenue']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">গ্রস ট্রানজেকশন ভলিউম</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ইউনিক ভেরিফায়েড বায়ার</p>
            <h3 class="text-2xl font-black text-blue-400 mt-1"><?= number_format($kpis['unique_buyers']) ?> জন</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">প্রকৃত ক্রেতার মোবাইল ডেটাবেজ</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">সক্রিয় স্টোর ও ফানেল</p>
            <h3 class="text-2xl font-black text-purple-400 mt-1"><?= number_format($kpis['active_tenants']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">যেগুলো থেকে অর্ডার এসেছে</p>
        </div>
    </div>

    <!-- Winning Products Table -->
    <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex justify-between items-center">
            <div>
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-fire text-amber-500"></i> টপ উইনিং প্রোডাক্ট র্যাঙ্কিং (Top Performing Items)
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">যেসব প্রোডাক্ট বাজারে সবচেয়ে বেশি বিক্রি হচ্ছে এবং যাদের ডিমান্ড তুঙ্গে</p>
            </div>
            <span class="px-3 py-1 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/30 text-xs font-bold">
                টপ <?= count($winningProducts) ?> টি উইনার
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-4 text-center">র‍্যাংক</th>
                        <th class="py-3 px-4">প্রোডাক্টের নাম</th>
                        <th class="py-3 px-4">বিক্রেতা স্টোরসমূহ</th>
                        <th class="py-3 px-3 text-center">মোট অর্ডার</th>
                        <th class="py-3 px-3 text-center">মোট পিস বিক্রি</th>
                        <th class="py-3 px-3 text-right">গড় বিক্রয়মূল্য</th>
                        <th class="py-3 px-3 text-right">গ্রস রেভিনিউ</th>
                        <th class="py-3 px-3 text-center">ডেলিভারি সাকসেস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php if (!empty($winningProducts)): ?>
                        <?php foreach ($winningProducts as $idx => $p): ?>
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4 text-center">
                                <?php if ($idx === 0): ?>
                                    <span class="w-6 h-6 rounded-full bg-amber-500 text-slate-950 font-black inline-flex items-center justify-center text-xs shadow-md">🥇</span>
                                <?php elseif ($idx === 1): ?>
                                    <span class="w-6 h-6 rounded-full bg-slate-300 text-slate-950 font-black inline-flex items-center justify-center text-xs shadow-md">🥈</span>
                                <?php elseif ($idx === 2): ?>
                                    <span class="w-6 h-6 rounded-full bg-amber-700 text-white font-black inline-flex items-center justify-center text-xs shadow-md">🥉</span>
                                <?php else: ?>
                                    <span class="font-mono text-slate-500 font-bold">#<?= $idx + 1 ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 font-bold text-white max-w-xs truncate">
                                <?= htmlspecialchars($p['product_name']) ?>
                                <?php if ($p['product_id'] > 0): ?>
                                    <span class="text-[10px] text-slate-500 font-mono block">ID: #<?= $p['product_id'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                <span class="px-2 py-0.5 rounded-md bg-slate-800 text-amber-400 border border-slate-700 font-semibold text-[11px]">
                                    <?= $p['store_count'] ?> টি স্টোর
                                </span>
                                <span class="text-[10px] text-slate-400 block truncate max-w-xs mt-0.5"><?= htmlspecialchars($p['store_names']) ?></span>
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-white"><?= number_format($p['total_orders']) ?> টি</td>
                            <td class="py-3 px-3 text-center font-bold text-purple-400"><?= number_format($p['total_units_sold']) ?> পিস</td>
                            <td class="py-3 px-3 text-right font-mono text-slate-300">৳ <?= number_format($p['avg_price']) ?></td>
                            <td class="py-3 px-3 text-right font-bold text-emerald-400 font-mono">৳ <?= number_format($p['gross_revenue']) ?></td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $p['delivery_rate'] >= 70 ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30' ?>">
                                    <?= $p['delivery_rate'] ?>%
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="py-8 text-center text-slate-500">কোনো উইনিং প্রোডাক্ট ডেটা পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Strategic Takeaway Box -->
    <div class="bg-gradient-to-r from-amber-500/10 via-slate-900 to-amber-500/10 p-5 rounded-2xl border border-amber-500/30 shadow-lg text-xs space-y-2">
        <h4 class="font-bold text-amber-400 text-sm flex items-center gap-2">
            <i class="fa-solid fa-lightbulb"></i> সুপার-অ্যাডমিন স্ট্র্যাটেজিক অ্যাডভান্টেজ (Monetization Play)
        </h4>
        <p class="text-slate-300 leading-relaxed">
            এখানে যে প্রোডাক্টগুলো টপ র্যাংকে রয়েছে, সেগুলো বাজারে সর্বোচ্চ ডিমান্ডে আছে। আপনি এই প্রোডাক্টগুলো সরাসরি ফ্যাক্টরি বা হোলসেলার থেকে বড় ভলিউমে সোর্স করে আপনার মাস্টার স্টোরে মেগা-ক্যাম্পেইন চালাতে পারেন, অথবা মার্চেন্টদের কাছে পাইকারি রেটে সরবরাহ করে B2B সাপ্লাই চেইন মনোপলি তৈরি করতে পারেন!
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
