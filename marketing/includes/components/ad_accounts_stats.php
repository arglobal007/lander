<?php
declare(strict_types=1);

/**
 * Ad Accounts 4 Core Metrics Grid Component
 * Extracted from ad_accounts_view.php (Rule 3 Modularization: < 35 lines).
 */
?>
<!-- 4 Core Ad Account Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">কানেক্টেড অ্যাড অ্যাকাউন্ট</div>
        <div class="text-2xl font-black text-white mt-1"><?php echo count($adAccounts); ?> টি</div>
        <div class="text-[10px] text-slate-500 mt-0.5">মেটা বিজনেস ম্যানেজার লাইভ</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">সক্রিয় অ্যাকাউন্ট (Active)</div>
        <div class="text-2xl font-black text-emerald-400 mt-1"><?php echo $activeCount; ?> টি</div>
        <div class="text-[10px] text-slate-500 mt-0.5">ক্যাম্পেইন রানিং করার জন্য প্রস্তুত</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">মোট খরচ (Amount Spent)</div>
        <div class="text-2xl font-black text-orange-400 mt-1">$<?php echo number_format($totalSpentUsd, 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">সকল অ্যাকাউন্টের সমন্বিত খরচ</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">বর্তমান বকেয়া ব্যালেন্স</div>
        <div class="text-2xl font-black text-blue-400 mt-1">$<?php echo number_format($totalBalanceUsd, 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">Current Outstanding Balance</div>
    </div>
</div>
