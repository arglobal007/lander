<?php
declare(strict_types=1);

/**
 * Product Research & Ad Intelligence Presentation View
 * Modular FAANG Component (< 220 lines, Rule 3)
 */
?>
<div class="space-y-6">
    <!-- Top Hero: Search & Spy Radar Launcher -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-6 text-white shadow-md border border-slate-800">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 text-indigo-300 text-xs font-bold mb-2 border border-indigo-400/30">
                    <i class="fa-solid fa-radar text-indigo-400"></i>
                    <span><?= lander_t('radar_badge', 'Live Ad Intelligence & Winning Hunter', 'রিয়েল-টাইম অ্যাড স্পাই ও উইনিং হান্টার') ?></span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight"><?= lander_t('research_title', 'Winning Product Research Radar', 'উইনিং প্রোডাক্ট রিসার্চ রাডার') ?></h1>
                <p class="text-xs sm:text-sm text-slate-400 mt-1"><?= lander_t('research_sub', 'Analyze competitor ads in Bangladesh, calculate RTO delivery risk, and find high-margin winning products.', 'ফেসবুকে প্রতিযোগী বিজ্ঞাপন ট্র্যাক করুন, কুরিয়ার রিটার্ন ক্ষতি হিসাব করুন এবং হাই-মার্জিন উইনার খুঁজুন।') ?></p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.LanderResearch.openSaveModal()" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold text-xs shadow-sm transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-bookmark"></i>
                    <span><?= lander_t('btn_save_winner', 'Save Researched Product', 'উইনার সেভ করুন') ?></span>
                </button>
            </div>
        </div>

        <!-- Search Input Bar & Spy Launcher -->
        <div class="mt-6 flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" id="researchKeywordInput" placeholder="<?= htmlspecialchars(lander_t('search_ph', 'Enter product name (e.g. Diaper, Baby Sleeping Bag, Kitchen Gadget)...', 'প্রোডাক্টের নাম লিখুন (যেমন: ডায়াপার, বেবি স্লিপিং ব্যাগ, কিচেন গেজেট)...')) ?>" class="w-full pl-11 pr-4 py-3 bg-slate-800/80 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <button type="button" onclick="window.LanderResearch.openMetaAdLibrary()" class="px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-brands fa-facebook"></i><span><?= lander_t('btn_meta_spy', 'Meta Ad Library BD (Live)', 'মেটা অ্যাড স্পাই (BD)') ?></span>
            </button>
            <button type="button" onclick="window.LanderResearch.openGoogleTrends()" class="px-4 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs border border-slate-700 transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-brands fa-google"></i><span>Trends</span>
            </button>
        </div>

        <!-- Curated BD Niche Quick-Pills -->
        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-400 text-[11px] font-semibold"><i class="fa-solid fa-fire text-amber-400 mr-1"></i><?= lander_t('hot_niches', 'Hot BD Niches:', 'জনপ্রিয় ক্যাটাগরি:') ?></span>
            <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_diaper', 'Baby Diaper', 'ডায়াপার') ?>', 'Baby Care')" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition cursor-pointer">👶 <?= lander_t('niche_baby', 'Baby Diaper', 'বেবি ডায়াপার') ?></button>
            <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_kitchen', 'Kitchen Gadget', 'কিচেন গ্যাজেট') ?>', 'Kitchen')" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition cursor-pointer">🍳 <?= lander_t('niche_kitchen', 'Smart Kitchen', 'স্মার্ট কিচেন') ?></button>
            <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_beauty', 'Skincare', 'অর্গানিক স্কিনকেয়ার') ?>', 'Beauty')" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition cursor-pointer">💄 <?= lander_t('niche_beauty', 'Beauty & Care', 'স্কিনকেয়ার ও বিউটি') ?></button>
            <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_fashion', 'Fashion Clothing', 'সিজনাল পোশাক') ?>', 'Fashion')" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition cursor-pointer">👗 <?= lander_t('niche_fashion', 'Trendy Fashion', 'ট্রেন্ডি ফ্যাশন') ?></button>
            <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_gadget', 'Bike Accessories', 'বাইক এক্সেসরিজ') ?>', 'Gadget')" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 transition cursor-pointer">🏍️ <?= lander_t('niche_gadget', 'Bike Gadget', 'বাইক গ্যাজেট') ?></button>
        </div>
    </div>

    <!-- 2-Column Workspace: Unit Economics Simulator & Saved Winner Vault -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Unit Economics & Courier RTO Margin Simulator (5 Cols) -->
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold"><i class="fa-solid fa-calculator"></i></div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-800"><?= lander_t('sim_title', 'BD Unit Economics & RTO Simulator', 'মার্জিন ও কুরিয়ার RTO সিমুলেটর') ?></h2>
                            <p class="text-[11px] text-slate-400"><?= lander_t('sim_sub', 'Calculate true net profits including returns', 'কুরিয়ার রিটার্ন লস বাদ দিয়ে আসল লাভ') ?></p>
                        </div>
                    </div>
                    <span id="out_score_badge" class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">🟢 Golden Winner</span>
                </div>

                <div class="space-y-3 text-xs">
                    <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('lbl_buy', 'Wholesale/Buying Cost (৳)', 'পাইকারি ক্রয়মূল্য (৳)') ?></label><input type="number" id="sim_buy_price" value="250" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500"></div>
                    <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('lbl_sell', 'Target Selling Price (৳)', 'টার্গেট বিক্রয়মূল্য (৳)') ?></label><input type="number" id="sim_sell_price" value="650" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500"></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('lbl_cpa', 'Target Ad Cost / CPA (৳)', 'প্রতি অর্ডারে অ্যাড খরচ (৳)') ?></label><input type="number" id="sim_cpa" value="120" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500"></div>
                        <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('lbl_del_rate', 'Delivery Rate (%)', 'ডেলিভারি রেট (%)') ?></label><input type="number" id="sim_del_rate" value="80" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500"></div>
                    </div>
                    <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('lbl_pkg', 'Packaging & Handling (৳)', 'প্যাকেজিং ও অন্যান্য খরচ (৳)') ?></label><input type="number" id="sim_pkg_cost" value="30" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500"></div>
                </div>

                <!-- Simulation Output Display Cards -->
                <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-2 gap-2 text-center">
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_net_profit', 'Est. Net Profit', 'আনুমানিক নিট লাভ') ?></span><span id="out_net_profit" class="text-lg font-black text-emerald-600">৳230</span></div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_margin', 'Profit Margin', 'প্রফিট মার্জিন') ?></span><span id="out_margin_pct" class="text-lg font-black text-slate-800">35.4%</span></div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_max_cpa', 'Max Safe CPA', 'সর্বোচ্চ অ্যাড লিমিট') ?></span><span id="out_breakeven_cpa" class="text-base font-bold text-indigo-600">৳350</span></div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200"><span class="text-[10px] font-bold text-slate-400 block uppercase"><?= lander_t('out_score', 'Lander Score', 'ল্যান্ডার স্কোর') ?></span><span id="out_winning_score" class="text-base font-black text-orange-500">85/100</span></div>
                </div>

                <div class="mt-4">
                    <button type="button" onclick="window.LanderResearch.openSaveModal()" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition flex items-center justify-center gap-2 cursor-pointer shadow-xs">
                        <i class="fa-solid fa-floppy-disk"></i><span><?= lander_t('save_curr_sim', 'Save This Calculation to Vault', 'এই হিসাব ভল্টে সংরক্ষণ করুন') ?></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Right: Saved Researched Products Vault (7 Cols) -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center font-bold"><i class="fa-solid fa-vault"></i></div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-800"><?= lander_t('vault_title', 'Saved Winner Vault', 'উইনার প্রজেক্ট ভল্ট') ?></h2>
                            <p class="text-[11px] text-slate-400"><?= count($researches) ?> <?= lander_t('vault_count_sub', 'products researched and tracked', 'টি প্রোডাক্ট ট্র্যাকিংয়ে রয়েছে') ?></p>
                        </div>
                    </div>
                </div>

                <!-- Vault Products List -->
                <?php if (empty($researches)): ?>
                    <div class="text-center py-10 px-4">
                        <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-xl mb-3"><i class="fa-solid fa-box-open"></i></div>
                        <h3 class="text-sm font-bold text-slate-700"><?= lander_t('vault_empty', 'No products saved yet', 'এখনো কোনো প্রোডাক্ট সেভ করা হয়নি') ?></h3>
                        <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto"><?= lander_t('vault_empty_sub', 'Search for products using Meta Ad Library above, test margins, and save them here for 1-click landing page creation.', 'উপরে মেটা অ্যাড লাইব্রেরিতে সার্চ করে মার্জিন টেস্ট করুন এবং এখানে সেভ রাখুন।') ?></p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($researches as $r): ?>
                            <?php 
                                $statusBadge = match($r['status']) {
                                    'validated' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                    'testing'   => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                                    'scaling'   => 'bg-amber-100 text-amber-800 border-amber-300',
                                    default     => 'bg-slate-100 text-slate-700 border-slate-300',
                                };
                            ?>
                            <div class="p-4 bg-slate-50/70 hover:bg-slate-50 border border-slate-200 rounded-xl transition">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h3 class="font-bold text-sm text-slate-900"><?= htmlspecialchars($r['product_name']) ?></h3>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border <?= $statusBadge ?> uppercase"><?= htmlspecialchars($r['status']) ?></span>
                                            <span class="text-[10px] px-1.5 py-0.5 bg-slate-200 text-slate-700 rounded font-bold"><?= htmlspecialchars($r['category']) ?></span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-1">
                                            <span><?= lander_t('buy_price', 'Buy:', 'ক্রয়:') ?> ৳<?= number_format((float)$r['target_buying_price']) ?></span> · 
                                            <span><?= lander_t('sell_price', 'Sell:', 'বিক্রয়:') ?> ৳<?= number_format((float)$r['target_selling_price']) ?></span> · 
                                            <span><?= lander_t('cpa_price', 'CPA:', 'অ্যাড:') ?> ৳<?= number_format((float)$r['target_cpa']) ?></span> · 
                                            <strong class="text-orange-600">Score: <?= (int)$r['winning_score'] ?>/100</strong>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button" onclick="window.LanderResearch.createLandingPageForWinner(<?= htmlspecialchars(json_encode($r['product_name'])) ?>, <?= (float)$r['target_selling_price'] ?>)" class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition flex items-center gap-1 cursor-pointer">
                                            <i class="fa-solid fa-rocket"></i><span><?= lander_t('btn_create_lp', 'Create Funnel', 'ফানেল তৈরি') ?></span>
                                        </button>
                                        <button type="button" onclick="window.LanderResearch.openMetaAdLibrary(<?= htmlspecialchars(json_encode($r['keyword'])) ?>)" class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-200 transition cursor-pointer" title="Spy on Meta"><i class="fa-brands fa-facebook"></i></button>
                                        <button type="button" onclick="window.LanderResearch.deleteResearch(<?= (int)$r['id'] ?>)" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition cursor-pointer" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Save/Edit Winner Modal -->
<div id="saveWinnerModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-base text-slate-800"><?= lander_t('modal_title', 'Save Product to Winner Vault', 'উইনার ভল্টে সংরক্ষণ করুন') ?></h3>
            <button type="button" onclick="window.LanderResearch.closeSaveModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="saveWinnerForm" method="POST" action="product_research.php" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="save"><input type="hidden" name="id" id="vault_id" value="0"><input type="hidden" name="winning_score" id="vault_winning_score" value="70">
            <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_name', 'Product Name *', 'প্রোডাক্টের নাম *') ?></label><input type="text" name="product_name" id="vault_product_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_kw', 'Search Keyword', 'সার্চ কি-ওয়ার্ড') ?></label><input type="text" name="keyword" id="vault_keyword" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
                <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_cat', 'Category', 'ক্যাটাগরি') ?></label><input type="text" name="category" id="vault_category" value="General" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_buy', 'Buy Price (৳)', 'ক্রয় (৳)') ?></label><input type="number" name="target_buying_price" id="vault_buy_price" value="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
                <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_sell', 'Sell Price (৳)', 'বিক্রয় (৳)') ?></label><input type="number" name="target_selling_price" id="vault_sell_price" value="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
                <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_cpa', 'Target CPA (৳)', 'অ্যাড (৳)') ?></label><input type="number" name="target_cpa" id="vault_cpa" value="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_del', 'Delivery Rate (%)', 'ডেলিভারি %') ?></label><input type="number" name="delivery_rate" id="vault_delivery_rate" value="80" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
                <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_status', 'Status', 'স্ট্যাটাস') ?></label><select name="status" id="vault_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold"><option value="idea">💡 Idea</option><option value="validated" selected>🟢 Validated</option><option value="testing">🧪 Testing Ads</option><option value="scaling">🏆 Scaling</option></select></div>
            </div>
            <div><label class="block font-bold text-slate-700 mb-1"><?= lander_t('f_notes', 'Competitor Ad Notes / Strategy', 'কম্পিটিটর স্ট্র্যাটেজি নোট') ?></label><textarea name="competitor_notes" id="vault_notes" rows="2" placeholder="e.g. 10 pages running active ads for 20+ days..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea></div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="window.LanderResearch.closeSaveModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 cursor-pointer"><?= lander_t('cancel', 'Cancel', 'বাতিল') ?></button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold cursor-pointer"><?= lander_t('save', 'Save Product', 'সংরক্ষণ') ?></button>
            </div>
        </form>
    </div>
</div>
