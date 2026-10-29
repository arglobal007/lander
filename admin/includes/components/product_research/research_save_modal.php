<?php
declare(strict_types=1);

/**
 * Save / Edit Product to Winner Vault Modal
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 50 lines)
 */
?>
<div id="saveWinnerModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-base text-slate-800"><?= lander_t('modal_title', 'Save Product to Winner Vault', 'উইনার ভল্টে সংরক্ষণ করুন') ?></h3>
            <button type="button" onclick="window.LanderResearch.closeSaveModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="saveWinnerForm" method="POST" action="product_research.php" class="space-y-3 text-xs">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="save"><input type="hidden" name="id" id="vault_id" value="0"><input type="hidden" name="winning_score" id="vault_winning_score" value="70">
            <div><label for="vault_product_name" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_name', 'Product Name *', 'প্রোডাক্টের নাম *') ?></label><input type="text" name="product_name" id="vault_product_name" autocomplete="off" aria-label="<?= lander_t('f_name', 'Product Name *', 'প্রোডাক্টের নাম *') ?>" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label for="vault_keyword" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_kw', 'Search Keyword', 'সার্চ কি-ওয়ার্ড') ?></label><input type="text" name="keyword" id="vault_keyword" autocomplete="off" aria-label="<?= lander_t('f_kw', 'Search Keyword', 'সার্চ কি-ওয়ার্ড') ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
                <div><label for="vault_category" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_cat', 'Category', 'ক্যাটাগরি') ?></label><input type="text" name="category" id="vault_category" autocomplete="off" aria-label="<?= lander_t('f_cat', 'Category', 'ক্যাটাগরি') ?>" value="General" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div><label for="vault_buy_price" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_buy', 'Buy Price (৳)', 'ক্রয় (৳)') ?></label><input type="number" name="target_buying_price" id="vault_buy_price" autocomplete="off" aria-label="<?= lander_t('f_buy', 'Buy Price (৳)', 'ক্রয় (৳)') ?>" value="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold"></div>
                <div><label for="vault_sell_price" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_sell', 'Sell Price (৳)', 'বিক্রয় (৳)') ?></label><input type="number" name="target_selling_price" id="vault_sell_price" autocomplete="off" aria-label="<?= lander_t('f_sell', 'Sell Price (৳)', 'বিক্রয় (৳)') ?>" value="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold"></div>
                <div><label for="vault_cpa" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_cpa', 'Target CPA (৳)', 'অ্যাড (৳)') ?></label><input type="number" name="target_cpa" id="vault_cpa" autocomplete="off" aria-label="<?= lander_t('f_cpa', 'Target CPA (৳)', 'অ্যাড (৳)') ?>" value="0" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold"></div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label for="vault_delivery_rate" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_del', 'Delivery Rate (%)', 'ডেলিভারি %') ?></label><input type="number" name="delivery_rate" id="vault_delivery_rate" autocomplete="off" aria-label="<?= lander_t('f_del', 'Delivery Rate (%)', 'ডেলিভারি %') ?>" value="80" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold"></div>
                <div><label for="vault_status" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_status', 'Status', 'স্ট্যাটাস') ?></label><select name="status" id="vault_status" aria-label="<?= lander_t('f_status', 'Status', 'স্ট্যাটাস') ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold"><option value="idea">💡 Idea</option><option value="validated" selected>🟢 Validated</option><option value="testing">🧪 Testing Ads</option><option value="scaling">🏆 Scaling</option></select></div>
            </div>
            <div><label for="vault_notes" class="block font-bold text-slate-700 mb-1"><?= lander_t('f_notes', 'Competitor Ad Notes / Strategy', 'কম্পিটিটর স্ট্র্যাটেজি নোট') ?></label><textarea name="competitor_notes" id="vault_notes" aria-label="<?= lander_t('f_notes', 'Competitor Ad Notes / Strategy', 'কম্পিটিটর স্ট্র্যাটেজি নোট') ?>" rows="2" placeholder="e.g. 10 pages running active ads for 20+ days..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea></div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="window.LanderResearch.closeSaveModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 cursor-pointer"><?= lander_t('cancel', 'Cancel', 'বাতিল') ?></button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold cursor-pointer"><?= lander_t('save', 'Save Product', 'সংরক্ষণ') ?></button>
            </div>
        </form>
    </div>
</div>
