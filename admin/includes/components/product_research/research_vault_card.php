<?php
declare(strict_types=1);

/**
 * Saved Winner Vault: Cards List with 1-Click Funnel, AI Copy & Sourcing Actions
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 110 lines)
 */
?>
<div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center font-bold shadow-2xs">
                <i class="fa-solid fa-vault"></i>
            </div>
            <div>
                <h2 class="text-sm font-bold text-slate-800"><?= lander_t('vault_title', 'Saved Winner Vault', 'উইনার প্রজেক্ট ভল্ট') ?></h2>
                <p class="text-[11px] text-slate-400" id="vaultCountLabel"><?= count($researches) ?> <?= lander_t('vault_count_sub', 'products researched and tracked', 'টি প্রোডাক্ট ট্র্যাকিংয়ে রয়েছে') ?></p>
            </div>
        </div>
        <select id="vaultStatusFilter" aria-label="স্ট্যাটাস ফিল্টার" onchange="window.LanderResearch.filterVault(this.value)" class="text-xs font-bold border border-slate-200 rounded-xl px-2.5 py-1.5 bg-slate-50 text-slate-700 focus:outline-none focus:border-orange-500">
            <option value="">সকল স্ট্যাটাস</option>
            <option value="validated">Validated</option>
            <option value="testing">Testing</option>
            <option value="scaling">Scaling</option>
            <option value="idea">Idea</option>
        </select>
    </div>

    <!-- Vault Products List -->
    <?php if (empty($researches)): ?>
        <div class="text-center py-12 px-4">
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
                <div class="vault-product-card p-4 bg-slate-50/70 hover:bg-slate-50 border border-slate-200 rounded-xl transition shadow-2xs space-y-3" data-status="<?= htmlspecialchars(strtolower((string)$r['status'])) ?>">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-black text-sm text-slate-900"><?= htmlspecialchars($r['product_name']) ?></h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border <?= $statusBadge ?> uppercase"><?= htmlspecialchars($r['status']) ?></span>
                                <span class="text-[10px] px-1.5 py-0.5 bg-slate-200 text-slate-700 rounded font-bold"><?= htmlspecialchars($r['category']) ?></span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                                <span><?= lander_t('buy_price', 'Buy:', 'ক্রয়:') ?> <strong class="text-slate-800 font-mono">৳<?= number_format((float)$r['target_buying_price']) ?></strong></span> · 
                                <span><?= lander_t('sell_price', 'Sell:', 'বিক্রয়:') ?> <strong class="text-emerald-700 font-mono">৳<?= number_format((float)$r['target_selling_price']) ?></strong></span> · 
                                <span><?= lander_t('cpa_price', 'CPA:', 'অ্যাড:') ?> <strong class="text-orange-700 font-mono">৳<?= number_format((float)$r['target_cpa']) ?></strong></span> · 
                                <span class="text-indigo-700 font-bold">Score: <?= (int)$r['winning_score'] ?>/100</span>
                            </p>
                        </div>

                        <!-- Primary Funnel Creation Action -->
                        <div class="shrink-0">
                            <button type="button" onclick="window.LanderResearch.createLandingPageForWinner(<?= htmlspecialchars(json_encode($r['product_name'])) ?>, <?= (float)$r['target_selling_price'] ?>)" class="w-full sm:w-auto px-3 py-1.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                                <i class="fa-solid fa-rocket text-amber-300"></i><span><?= lander_t('btn_create_lp', 'Create Funnel', 'ফানেল তৈরি') ?></span>
                            </button>
                        </div>
                    </div>

                    <!-- Secondary VIP Tool Actions Toolbar -->
                    <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between gap-2 flex-wrap text-xs">
                        <div class="flex items-center gap-1.5">
                            <!-- 1-Click Dossier Intelligence -->
                            <button type="button" onclick="window.LanderResearchDossier.openDossier(<?= htmlspecialchars(json_encode($r['product_name'])) ?>, <?= htmlspecialchars(json_encode($r['category'])) ?>)" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200/80 font-bold text-[11px] transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-file-invoice-dollar text-emerald-600"></i><span>ডসিয়ার</span>
                            </button>
                            <!-- 1-Click AI Bangla Copy Generator -->
                            <button type="button" onclick="window.LanderResearch.openAiCopyModal(<?= htmlspecialchars(json_encode($r['product_name'])) ?>, <?= (float)$r['target_selling_price'] ?>, <?= htmlspecialchars(json_encode($r['category'])) ?>)" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/80 font-bold text-[11px] transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-wand-magic-sparkles text-indigo-600"></i><span>AI হুক ও স্ক্রিপ্ট</span>
                            </button>
                            <!-- 1-Click Sourcing Finder -->
                            <button type="button" onclick="window.LanderResearch.openSourcingModal(<?= htmlspecialchars(json_encode($r['product_name'])) ?>, <?= (float)$r['target_selling_price'] ?>)" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 font-bold text-[11px] transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-boxes-packing text-amber-600"></i><span>সোর্সিং হাব</span>
                            </button>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="window.LanderResearch.openMetaAdLibrary(<?= htmlspecialchars(json_encode($r['keyword'])) ?>)" class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-200 transition cursor-pointer" title="Spy on Meta Ad Library"><i class="fa-brands fa-facebook"></i></button>
                            <button type="button" onclick="window.LanderResearch.openSaveModal(<?= htmlspecialchars(json_encode($r)) ?>)" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button type="button" onclick="window.LanderResearch.deleteResearch(<?= (int)$r['id'] ?>)" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition cursor-pointer" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
