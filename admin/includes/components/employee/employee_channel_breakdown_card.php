<?php
declare(strict_types=1);

/**
 * Enterprise Employee Channel Breakdown & Profitability Card Component
 * Compares Website / Landing Page performance vs Facebook Page channel.
 * Strictly FAANG Rule 3 Compliant (< 100 lines).
 * 
 * @var array $channelAnalytics
 * @var callable $formatCurrency
 */
$web = $channelAnalytics['web'] ?? ['orders' => 0, 'revenue' => 0.0, 'delivered' => 0, 'cancelled' => 0, 'delivery_rate' => 0.0, 'cancel_rate' => 0.0];
$fb  = $channelAnalytics['fb'] ?? ['orders' => 0, 'revenue' => 0.0, 'delivered' => 0, 'cancelled' => 0, 'delivery_rate' => 0.0, 'cancel_rate' => 0.0];
$verdict = $channelAnalytics['verdict'] ?? ['status' => 'neutral', 'badge' => '', 'message' => ''];
?>
<div class="space-y-3">
    <!-- Channel Profitability Verdict Banner -->
    <div class="rounded-2xl border border-slate-200 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 p-3.5 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-indigo-500/20 border border-indigo-400/30 flex items-center justify-center text-indigo-300 shrink-0">
                <i class="fa-solid fa-chart-pie text-base"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-black tracking-wide text-white">চ্যানেল পারফরম্যান্স বিশ্লেষণ</span>
                    <?php if (!empty($verdict['badge'])): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-500/30 text-indigo-200 border border-indigo-400/40">
                            <?= htmlspecialchars($verdict['badge']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-[11px] text-indigo-200/80 mt-0.5"><?= htmlspecialchars($verdict['message']) ?></p>
            </div>
        </div>
    </div>

    <!-- Comparative Grid: Website vs Facebook Page -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
        <!-- 1. Website / Landing Page Channel -->
        <div class="rounded-2xl border border-emerald-200/70 bg-gradient-to-b from-emerald-50/40 to-white p-4 shadow-xs hover:border-emerald-300 transition">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-100">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs">
                        <i class="fa-solid fa-globe"></i>
                    </span>
                    <div>
                        <h4 class="text-xs font-black text-slate-900">ওয়েবসাইট চ্যানেল</h4>
                        <p class="text-[10px] text-slate-500">ল্যান্ডিং পেজ ও ওয়েব স্টোর</p>
                    </div>
                </div>
                <span class="text-xs font-black px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <?= number_format((int)$web['orders']) ?>টি অর্ডার
                </span>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-3 text-center">
                <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">মোট ইনকাম</p>
                    <p class="text-xs font-black text-emerald-600 mt-0.5">৳<?= number_format((float)$web['revenue'], 0) ?></p>
                </div>
                <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">ডেলিভারি রেট</p>
                    <p class="text-xs font-black text-indigo-600 mt-0.5"><?= $web['delivery_rate'] ?>%</p>
                </div>
                <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">ক্যানসেল রেট</p>
                    <p class="text-xs font-black text-rose-600 mt-0.5"><?= $web['cancel_rate'] ?>%</p>
                </div>
            </div>
        </div>

        <!-- 2. Facebook Page Channel -->
        <div class="rounded-2xl border border-blue-200/70 bg-gradient-to-b from-blue-50/40 to-white p-4 shadow-xs hover:border-blue-300 transition">
            <div class="flex items-center justify-between pb-3 border-b border-blue-100">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs">
                        <i class="fa-brands fa-facebook"></i>
                    </span>
                    <div>
                        <h4 class="text-xs font-black text-slate-900">ফেসবুক পেজ চ্যানেল</h4>
                        <p class="text-[10px] text-slate-500">ইনবক্স ও ফেসবুক ডেমো পেজ</p>
                    </div>
                </div>
                <span class="text-xs font-black px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-200">
                    <?= number_format((int)$fb['orders']) ?>টি অর্ডার
                </span>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-3 text-center">
                <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">মোট ইনকাম</p>
                    <p class="text-xs font-black text-blue-600 mt-0.5">৳<?= number_format((float)$fb['revenue'], 0) ?></p>
                </div>
                <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">ডেলিভারি রেট</p>
                    <p class="text-xs font-black text-indigo-600 mt-0.5"><?= $fb['delivery_rate'] ?>%</p>
                </div>
                <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-2xs">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">ক্যানসেল রেট</p>
                    <p class="text-xs font-black text-rose-600 mt-0.5"><?= $fb['cancel_rate'] ?>%</p>
                </div>
            </div>
        </div>
    </div>
</div>
