<?php
declare(strict_types=1);

/**
 * Component: Superadmin 5 Pillars of Passive Revenue & Monopoly Hub
 * Extracted from superadmin/index.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- 5 Pillars of Superadmin Monopoly & Passive Revenue -->
<div class="bg-gradient-to-br from-slate-900 to-slate-950 p-5 rounded-2xl border border-slate-800 shadow-xl space-y-4">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
        <div>
            <h3 class="text-sm font-black text-white flex items-center gap-2">
                <span class="text-amber-400">👑</span> সুপার-অ্যাডমিন মনোপলি ক্যাশফ্লো ও রেভিনিউ হাব
            </h3>
            <p class="text-[11px] text-slate-400">মার্চেন্টদের অগোচরে সেন্ট্রাল লজিস্টিকস, বাল্ক এসএমএস, পাইকারি সাপ্লাই ও সাবস্ক্রিপশন কমিশন</p>
        </div>
        <span style="background:#b45309;color:#ffffff;border-color:#92400e;" class="px-2.5 py-1 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0 shadow-2xs">
            ৫টি সেন্ট্রাল মনোপলি ইঞ্জিন সক্রিয়
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <!-- 1. Subscription MRR -->
        <a href="billing.php" class="bg-slate-950/80 hover:bg-slate-900/90 p-3.5 rounded-xl border border-slate-800 hover:border-emerald-500/50 transition group block">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider">মাসিক বিলিং (MRR)</span>
                <i class="fa-solid fa-credit-card text-emerald-400 text-xs"></i>
            </div>
            <div class="text-lg font-black text-white group-hover:text-emerald-400 transition">৳ <?= number_format((float)($billingStats['mrr'] ?? 0)) ?></div>
            <div class="text-[10px] text-slate-400 mt-1 flex justify-between">
                <span><?= (int)($billingStats['total_merchants'] ?? 0) ?>টি ক্লায়েন্ট স্টোর</span>
                <span class="text-emerald-400 font-bold">ম্যানেজ →</span>
            </div>
        </a>

        <!-- 2. Courier Arbitrage -->
        <a href="courier_arbitrage.php" class="bg-slate-950/80 hover:bg-slate-900/90 p-3.5 rounded-xl border border-slate-800 hover:border-blue-500/50 transition group block">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider">কুরিয়ার কমিশন লাভ</span>
                <i class="fa-solid fa-truck-fast text-blue-400 text-xs"></i>
            </div>
            <div class="text-lg font-black text-blue-400 group-hover:text-blue-300 transition">৳ <?= number_format((float)($courierStats['net_profit'] ?? 0)) ?></div>
            <div class="text-[10px] text-slate-400 mt-1 flex justify-between">
                <span><?= number_format((int)($courierStats['total_shipments'] ?? 0)) ?>টি পার্সেল</span>
                <span class="text-blue-400 font-bold">ট্র্যাক →</span>
            </div>
        </a>

        <!-- 3. SMS Telecom Profit -->
        <a href="sms_wallet.php" class="bg-slate-950/80 hover:bg-slate-900/90 p-3.5 rounded-xl border border-slate-800 hover:border-cyan-500/50 transition group block">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider">এসএমএস প্রফিট</span>
                <i class="fa-solid fa-comment-sms text-cyan-400 text-xs"></i>
            </div>
            <div class="text-lg font-black text-cyan-400 group-hover:text-cyan-300 transition">৳ <?= number_format((float)($smsStats['net_profit'] ?? 0)) ?></div>
            <div class="text-[10px] text-slate-400 mt-1 flex justify-between">
                <span>৫৬% নিট মার্জিন</span>
                <span class="text-cyan-400 font-bold">ওয়ালেট →</span>
            </div>
        </a>

        <!-- 4. B2B Wholesale Warehouse -->
        <a href="b2b_catalog.php" class="bg-slate-950/80 hover:bg-slate-900/90 p-3.5 rounded-xl border border-slate-800 hover:border-amber-500/50 transition group block">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider">B2B পাইকারি স্টক</span>
                <i class="fa-solid fa-boxes-stacked text-amber-400 text-xs"></i>
            </div>
            <div class="text-lg font-black text-amber-400 group-hover:text-amber-300 transition">৳ <?= number_format((float)($wholesaleStats['stock_value'] ?? 0)) ?></div>
            <div class="text-[10px] text-slate-400 mt-1 flex items-center justify-between gap-2">
                <span class="truncate">সম্ভাব্য লাভ ৳<?= number_format((float)($wholesaleStats['potential_profit'] ?? 0)) ?></span>
                <span class="text-amber-400 font-bold whitespace-nowrap shrink-0">ক্যাটালগ →</span>
            </div>
        </a>

        <!-- 5. Central Fraud Shield -->
        <a href="fraud_shield.php" class="bg-slate-950/80 hover:bg-slate-900/90 p-3.5 rounded-xl border border-slate-800 hover:border-rose-500/50 transition group block">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider">সেন্ট্রাল ফ্রড প্রতিরোধ</span>
                <i class="fa-solid fa-shield-halved text-rose-400 text-xs"></i>
            </div>
            <div class="text-lg font-black text-rose-400 group-hover:text-rose-300 transition"><?= number_format((int)($fraudStats['total_banned'] ?? 0)) ?> জন ব্যানড</div>
            <div class="text-[10px] text-slate-400 mt-1 flex justify-between">
                <span><?= (int)($fraudStats['high_risk_buyers'] ?? 0) ?> প্রতারক ট্র্যাকড</span>
                <span class="text-rose-400 font-bold">শিল্ড →</span>
            </div>
        </a>
    </div>
</div>
