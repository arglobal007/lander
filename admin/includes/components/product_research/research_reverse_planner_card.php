<?php
declare(strict_types=1);

/**
 * Reverse Profit Goal Planner View Component
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 100 lines)
 */
?>
<div class="space-y-3.5 text-xs">
    <!-- Preset Goal Buttons -->
    <div>
        <label for="plan_monthly_profit" class="font-bold text-slate-700 block mb-1.5"><?= lander_t('plan_lbl_goal', 'Monthly Net Profit Goal', 'মাসিক নিট লাভের লক্ষ্য') ?></label>
        <div class="grid grid-cols-4 gap-1.5 mb-2">
            <button type="button" onclick="window.LanderReversePlanner.setGoal(25000)" class="py-1 px-1.5 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-orange-700 font-bold text-[11px] text-slate-600 border border-slate-200 transition cursor-pointer text-center">৳২৫ হাজার</button>
            <button type="button" onclick="window.LanderReversePlanner.setGoal(50000)" class="py-1 px-1.5 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-orange-700 font-bold text-[11px] text-slate-600 border border-slate-200 transition cursor-pointer text-center">৳৫০ হাজার</button>
            <button type="button" onclick="window.LanderReversePlanner.setGoal(100000)" class="py-1 px-1.5 rounded-lg bg-orange-50 text-orange-700 font-black text-[11px] border border-orange-200 transition cursor-pointer text-center">৳১ লাখ</button>
            <button type="button" onclick="window.LanderReversePlanner.setGoal(200000)" class="py-1 px-1.5 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-orange-700 font-bold text-[11px] text-slate-600 border border-slate-200 transition cursor-pointer text-center">৳২ লাখ</button>
        </div>
        <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-bold">৳</span>
            <input type="number" id="plan_monthly_profit" name="plan_monthly_profit" autocomplete="off" aria-label="<?= lander_t('plan_lbl_goal', 'Monthly Net Profit Goal', 'মাসিক নিট লাভের লক্ষ্য') ?>" value="100000" step="5000" oninput="window.LanderReversePlanner.calculate()" class="w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-black font-mono text-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
        </div>
    </div>

    <!-- Core Target Roadmap Cards -->
    <div class="p-3 bg-linear-to-br from-orange-500/10 via-amber-500/5 to-transparent rounded-xl border border-orange-200 space-y-2.5">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
                <i class="fa-solid fa-bullseye text-orange-600"></i>
                <?= lander_t('plan_daily_target', 'Daily Delivery Target:', 'দৈনিক ডেলিভারি টার্গেট:') ?>
            </span>
            <span id="plan_out_daily_orders" class="text-base font-black text-orange-600 font-mono">15 টি</span>
        </div>
        <div class="flex justify-between items-center text-[11px] text-slate-600 border-t border-orange-100 pt-2">
            <span><?= lander_t('plan_monthly_total', 'Total Delivered Orders / mo:', 'মাসে মোট সফল ডেলিভারি:') ?></span>
            <span id="plan_out_total_orders" class="font-bold text-slate-900 font-mono">426 টি পার্সেল</span>
        </div>
        <div class="flex justify-between items-center text-[11px] text-slate-600 border-t border-orange-100 pt-2">
            <span><?= lander_t('plan_unit_net', 'Est. Net Profit / Delivered Unit:', 'প্রতি ডেলিভারিতে আসল লাভ:') ?></span>
            <span id="plan_out_net_unit" class="font-bold text-emerald-600 font-mono">৳235</span>
        </div>
    </div>

    <!-- Capital & Ad Budget Breakdown -->
    <div class="grid grid-cols-2 gap-2 text-center text-xs">
        <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200">
            <span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('plan_daily_ad', 'Daily FB Ad Budget', 'দৈনিক ফেসবুক অ্যাড') ?></span>
            <span id="plan_out_daily_ad_usd" class="text-base font-black text-indigo-600 font-mono">$14.4/দিন</span>
            <span id="plan_out_daily_ad_bdt" class="text-[10px] text-slate-500 block font-mono">৳1,800</span>
        </div>
        <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200">
            <span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('plan_stock_cap', '15-Day Stock Capital', '১৫ দিনের স্টক মূলধন') ?></span>
            <span id="plan_out_stock_capital" class="text-base font-black text-slate-800 font-mono">৳53,250</span>
            <span class="text-[9px] text-slate-400 block font-medium">রোটেশন ক্যাশ</span>
        </div>
    </div>

    <div class="p-2 bg-slate-50 rounded-xl border border-slate-200 text-center">
        <span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('plan_gross_rev', 'Est. Gross Monthly Revenue', 'মাসিক মোট বিক্রয় টার্নওভার') ?></span>
        <span id="plan_out_total_revenue" class="text-base font-black text-emerald-600 font-mono">৳2,76,900</span>
    </div>

    <!-- Action Buttons -->
    <div class="grid grid-cols-2 gap-2 pt-1">
        <button type="button" onclick="window.LanderReversePlanner.copyPlanReport()" class="py-2.5 px-3 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
            <i class="fa-solid fa-copy"></i>
            <span><?= lander_t('btn_copy_plan', 'Copy Roadmap', 'রোডম্যাপ কপি') ?></span>
        </button>
        <button type="button" onclick="window.LanderReversePlanner.switchTab('unit')" class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= lander_t('btn_back_sim', 'Back to Margin', 'মার্জিন ক্যালকুলেটর') ?></span>
        </button>
    </div>
</div>
