<?php
declare(strict_types=1);

/**
 * Unit Economics & Courier RTO Precision Simulator with Interactive Sliders & Donut Chart
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 150 lines)
 */
?>
<div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs space-y-4">
    <!-- Header with Tab Switcher -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold shadow-2xs">
                <i class="fa-solid fa-calculator"></i>
            </div>
            <div>
                <h2 class="text-sm font-bold text-slate-800"><?= lander_t('sim_title', 'BD Unit Economics & RTO Simulator', 'মার্জিন ও কুরিয়ার RTO সিমুলেটর') ?></h2>
                <p class="text-[11px] text-slate-400"><?= lander_t('sim_sub', 'Calculate true net profits including returns', 'কুরিয়ার রিটার্ন লস বাদ দিয়ে আসল লাভ') ?></p>
            </div>
        </div>
        <div class="flex items-center gap-1.5">
            <button type="button" id="tab_btn_unit" onclick="window.LanderReversePlanner.switchTab('unit')" class="px-2.5 py-1 rounded-lg bg-orange-600 text-white font-bold text-xs shadow-xs cursor-pointer transition">
                <i class="fa-solid fa-coins mr-1"></i><?= lander_t('tab_unit_margin', 'Unit Margin', 'ইউনিট মার্জিন') ?>
            </button>
            <button type="button" id="tab_btn_planner" onclick="window.LanderReversePlanner.switchTab('planner')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer transition">
                <i class="fa-solid fa-bullseye text-orange-600 mr-1"></i><?= lander_t('tab_profit_goal', 'Profit Goal', 'প্রফিট গোল') ?>
            </button>
        </div>
    </div>

    <!-- Unit Margin Panel -->
    <div id="sim_unit_panel" class="space-y-4">
        <!-- Category Intelligent Preset Picker -->
    <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-1.5 text-slate-600 font-semibold text-[11px] shrink-0">
            <i class="fa-solid fa-database text-indigo-500"></i>
            <span><?= lander_t('shop_rto_benchmark', 'Category Delivery Rate:', 'ক্যাটাগরি ডেলিভারি %:') ?></span>
        </div>
        <label for="sim_category_selector" class="sr-only"><?= lander_t('shop_rto_benchmark', 'Category Delivery Rate:', 'ক্যাটাগরি ডেলিভারি %:') ?></label>
        <select id="sim_category_selector" name="category_preset" aria-label="<?= lander_t('shop_rto_benchmark', 'Category Delivery Rate:', 'ক্যাটাগরি ডেলিভারি %:') ?>" onchange="window.LanderResearch.applyCategoryPreset(this.value)" class="w-full sm:w-auto max-w-full px-2 py-1.5 bg-white border border-slate-200 rounded-lg font-bold text-slate-800 text-[11px] focus:outline-none focus:ring-1 focus:ring-indigo-500">
            <?php foreach ($categoryBenchmarks as $catKey => $catData): ?>
                <option value="<?= htmlspecialchars($catKey) ?>" data-rate="<?= (int)$catData['rate'] ?>" data-pkg="<?= (int)$catData['pkg'] ?>" data-cpa="<?= (int)$catData['avg_cpa'] ?>">
                    <?= htmlspecialchars($catData['label']) ?> (<?= (int)$catData['rate'] ?>%)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Interactive Simulator Inputs & Range Sliders -->
    <div class="space-y-3.5 text-xs">
        <!-- Buying Price -->
        <div>
            <div class="flex justify-between items-center mb-1">
                <label for="sim_buy_price" class="font-bold text-slate-700"><?= lander_t('lbl_buy', 'Wholesale/Buying Cost', 'পাইকারি ক্রয়মূল্য') ?></label>
                <div class="flex items-center gap-1">
                    <span class="text-slate-400 font-mono">৳</span>
                    <input type="number" id="sim_buy_price" name="sim_buy_price" autocomplete="off" aria-label="<?= lander_t('lbl_buy', 'Wholesale/Buying Cost', 'পাইকারি ক্রয়মূল্য') ?>" value="250" oninput="window.LanderResearch.syncSlider('sim_buy_price', 'sim_buy_slider')" class="w-20 px-2 py-0.5 text-right font-black font-mono text-slate-800 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
            </div>
            <input type="range" id="sim_buy_slider" name="sim_buy_slider" aria-label="পাইকারি ক্রয়মূল্য রেঞ্জ স্লাইডার" min="50" max="3000" step="10" value="250" oninput="window.LanderResearch.syncInput('sim_buy_slider', 'sim_buy_price')" class="w-full accent-indigo-600 cursor-pointer">
        </div>

        <!-- Selling Price -->
        <div>
            <div class="flex justify-between items-center mb-1">
                <label for="sim_sell_price" class="font-bold text-slate-700"><?= lander_t('lbl_sell', 'Target Selling Price', 'টার্গেট বিক্রয়মূল্য') ?></label>
                <div class="flex items-center gap-1">
                    <span class="text-slate-400 font-mono">৳</span>
                    <input type="number" id="sim_sell_price" name="sim_sell_price" autocomplete="off" aria-label="<?= lander_t('lbl_sell', 'Target Selling Price', 'টার্গেট বিক্রয়মূল্য') ?>" value="650" oninput="window.LanderResearch.syncSlider('sim_sell_price', 'sim_sell_slider')" class="w-20 px-2 py-0.5 text-right font-black font-mono text-slate-800 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
            </div>
            <input type="range" id="sim_sell_slider" name="sim_sell_slider" aria-label="টার্গেট বিক্রয়মূল্য রেঞ্জ স্লাইডার" min="150" max="5000" step="20" value="650" oninput="window.LanderResearch.syncInput('sim_sell_slider', 'sim_sell_price')" class="w-full accent-emerald-600 cursor-pointer">
        </div>

        <!-- Ad Cost (CPA) & Delivery Rate Grid -->
        <div class="grid grid-cols-2 gap-3">
            <div>
                <div class="flex justify-between items-center mb-1">
                    <label for="sim_cpa" class="font-bold text-slate-700 text-[11px]"><?= lander_t('lbl_cpa', 'Target CPA', 'অ্যাড খরচ') ?></label>
                    <input type="number" id="sim_cpa" name="sim_cpa" autocomplete="off" aria-label="<?= lander_t('lbl_cpa', 'Target CPA', 'অ্যাড খরচ') ?>" value="120" oninput="window.LanderResearch.syncSlider('sim_cpa', 'sim_cpa_slider')" class="w-16 px-1.5 py-0.5 text-right font-black font-mono text-slate-800 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
                <input type="range" id="sim_cpa_slider" name="sim_cpa_slider" aria-label="টার্গেট CPA রেঞ্জ স্লাইডার" min="30" max="600" step="10" value="120" oninput="window.LanderResearch.syncInput('sim_cpa_slider', 'sim_cpa')" class="w-full accent-orange-500 cursor-pointer">
            </div>
            <div>
                <div class="flex justify-between items-center mb-1">
                    <label for="sim_del_rate" class="font-bold text-slate-700 text-[11px]"><?= lander_t('lbl_del_rate', 'Delivery Rate', 'ডেলিভারি %') ?></label>
                    <input type="number" id="sim_del_rate" name="sim_del_rate" autocomplete="off" aria-label="<?= lander_t('lbl_del_rate', 'Delivery Rate', 'ডেলিভারি %') ?>" value="85" oninput="window.LanderResearch.syncSlider('sim_del_rate', 'sim_del_slider')" class="w-14 px-1.5 py-0.5 text-right font-black font-mono text-slate-800 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
                <input type="range" id="sim_del_slider" name="sim_del_slider" aria-label="ডেলিভারি হার রেঞ্জ স্লাইডার" min="40" max="98" step="1" value="85" oninput="window.LanderResearch.syncInput('sim_del_slider', 'sim_del_rate')" class="w-full accent-blue-600 cursor-pointer">
            </div>
        </div>

        <!-- Packaging -->
        <div>
            <div class="flex justify-between items-center mb-1">
                <label for="sim_pkg_cost" class="font-bold text-slate-700"><?= lander_t('lbl_pkg', 'Packaging & Handling', 'প্যাকেজিং খরচ') ?></label>
                <div class="flex items-center gap-1">
                    <span class="text-slate-400 font-mono">৳</span>
                    <input type="number" id="sim_pkg_cost" name="sim_pkg_cost" autocomplete="off" aria-label="<?= lander_t('lbl_pkg', 'Packaging & Handling', 'প্যাকেজিং খরচ') ?>" value="30" oninput="window.LanderResearch.calculateMargin()" class="w-16 px-2 py-0.5 text-right font-black font-mono text-slate-800 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
            </div>
        </div>
    </div>

    <!-- Visual Donut Cost Distribution & Live Metrics -->
    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 flex items-center justify-between gap-3">
        <!-- SVG Donut Chart -->
        <div class="relative w-20 h-20 shrink-0">
            <svg class="w-20 h-20 transform -rotate-90" viewBox="0 0 36 36">
                <circle cx="18" cy="18" r="15.915" fill="transparent" stroke="#e2e8f0" stroke-width="3"></circle>
                <circle id="donut_buy" cx="18" cy="18" r="15.915" fill="transparent" stroke="#6366f1" stroke-width="3.2" stroke-dasharray="35 65" stroke-dashoffset="0"></circle>
                <circle id="donut_cpa" cx="18" cy="18" r="15.915" fill="transparent" stroke="#f97316" stroke-width="3.2" stroke-dasharray="20 80" stroke-dashoffset="-35"></circle>
                <circle id="donut_rto" cx="18" cy="18" r="15.915" fill="transparent" stroke="#ef4444" stroke-width="3.2" stroke-dasharray="8 92" stroke-dashoffset="-55"></circle>
                <circle id="donut_profit" cx="18" cy="18" r="15.915" fill="transparent" stroke="#10b981" stroke-width="3.2" stroke-dasharray="37 63" stroke-dashoffset="-63"></circle>
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                <span id="donut_center_pct" class="text-xs font-black text-slate-800 font-mono">35%</span>
                <span class="text-[8px] text-slate-400 font-bold uppercase">Margin</span>
            </div>
        </div>
        <!-- Legend & Quick Labels -->
        <div class="flex-1 text-[10px] space-y-1 font-semibold text-slate-600">
            <div class="flex justify-between items-center"><span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-500"></span>ক্রয় খরচ:</span><span id="leg_buy_val" class="font-bold text-slate-900 font-mono">৳250</span></div>
            <div class="flex justify-between items-center"><span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-orange-500"></span>অ্যাড CPA:</span><span id="leg_cpa_val" class="font-bold text-slate-900 font-mono">৳120</span></div>
            <div class="flex justify-between items-center"><span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>রিটার্ন ক্ষতি:</span><span id="leg_rto_val" class="font-bold text-rose-600 font-mono">৳15</span></div>
            <div class="flex justify-between items-center"><span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>নিট পকেট লাভ:</span><span id="leg_profit_val" class="font-black text-emerald-600 font-mono">৳235</span></div>
        </div>
    </div>

    <!-- Output Display Cards -->
    <div class="grid grid-cols-2 gap-2 text-center text-xs">
        <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_net_profit', 'Est. Net Profit', 'নিট লাভ (প্রতি অর্ডার)') ?></span><span id="out_net_profit" class="text-lg font-black text-emerald-600 font-mono">৳235</span></div>
        <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_margin', 'Profit Margin', 'প্রফিট মার্জিন') ?></span><span id="out_margin_pct" class="text-lg font-black text-slate-800 font-mono">36.2%</span></div>
        <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_max_cpa', 'Max Safe CPA', 'সর্বোচ্চ সেফ অ্যাড') ?></span><span id="out_breakeven_cpa" class="text-sm font-bold text-indigo-600 font-mono">৳355</span></div>
        <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_score', 'Lander Score', 'উইনার স্কোর') ?></span><span id="out_winning_score" class="text-sm font-black text-orange-500 font-mono">88/100</span></div>
    </div>

    <!-- Action Buttons: WhatsApp Share & Save -->
    <div class="grid grid-cols-2 gap-2 pt-1">
        <button type="button" onclick="window.LanderResearch.copyWhatsAppFeasibilityReport()" class="py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer border border-emerald-200">
            <i class="fa-brands fa-whatsapp text-emerald-600"></i>
            <span><?= lander_t('btn_wa_report', 'Copy WA Report', 'হোয়াটসঅ্যাপ রিপোর্ট') ?></span>
        </button>
        <button type="button" onclick="window.LanderResearch.openSaveModal()" class="py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
            <i class="fa-solid fa-floppy-disk text-amber-400"></i>
            <span><?= lander_t('save_curr_sim', 'Save to Vault', 'ভল্টে সংরক্ষণ') ?></span>
        </button>
    </div>
    </div>

    <!-- Reverse Profit Goal Planner Panel -->
    <div id="sim_planner_panel" class="hidden">
        <?php require __DIR__ . '/research_reverse_planner_card.php'; ?>
    </div>
</div>
