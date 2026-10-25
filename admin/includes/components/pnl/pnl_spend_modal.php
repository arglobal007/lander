<?php
declare(strict_types=1);

/**
 * Enterprise P&L Add Ad Spend Modal Partial
 * Multi-Asset & Employee Scoped.
 * Strictly < 80 lines (FAANG Modular Rule 3).
 *
 * @version 3.549.0
 */
?>
<!-- Add Spend Modal -->
<div id="spendModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
  <div class="bg-white rounded-2xl p-5 md:p-6 w-full max-w-md shadow-2xl border border-stone-100">
    <div class="flex justify-between items-center mb-4 border-b border-stone-100 pb-3">
      <div class="flex items-center gap-2">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 text-xs">
          <i class="fa-solid fa-receipt"></i>
        </span>
        <h3 class="text-sm font-bold text-slate-800">বিজ্ঞাপন খরচ যুক্ত করুন</h3>
      </div>
      <button onclick="document.getElementById('spendModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
        <i class="fa-solid fa-xmark text-base"></i>
      </button>
    </div>
    <form method="POST" class="space-y-3 text-xs">
      <input type="hidden" name="action" value="add_spend">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">তারিখ</label>
          <input type="date" name="spend_date" value="<?= date('Y-m-d') ?>" class="w-full p-2 rounded-xl border border-stone-300" required>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">প্ল্যাটফর্ম</label>
          <select name="platform" class="w-full p-2 rounded-xl border border-stone-300 bg-white">
            <option value="facebook">Facebook Ads</option>
            <option value="tiktok">TikTok Ads</option>
            <option value="google">Google Ads</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">টাকায় খরচ (BDT)</label>
          <input type="number" step="0.01" name="amount_bdt" placeholder="1200" class="w-full p-2 rounded-xl border border-stone-300">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">ডলারে খরচ (USD)</label>
          <input type="number" step="0.01" name="amount_usd" placeholder="10" class="w-full p-2 rounded-xl border border-stone-300">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">কর্মী (ঐচ্ছিক)</label>
          <select name="employee_id" class="w-full p-2 rounded-xl border border-stone-300 bg-white">
            <option value="">সার্বিক / কোনো কর্মী নয়</option>
            <?php foreach (($filterOptions['employees'] ?? []) as $emp): ?>
              <option value="<?= (int)$emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">ল্যান্ডিং পেজ (ঐচ্ছিক)</label>
          <select name="landing_page_id" class="w-full p-2 rounded-xl border border-stone-300 bg-white">
            <option value="">সকল পেজ</option>
            <?php foreach (($filterOptions['landing_pages'] ?? []) as $lp): ?>
              <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars($lp['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">নোট / ক্যাম্পেইনের নাম</label>
        <input type="text" name="notes" placeholder="যেমন: Baby Katha Video Campaign" class="w-full p-2 rounded-xl border border-stone-300">
      </div>

      <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white font-bold hover:from-emerald-700 hover:to-teal-800 shadow-md transition active:scale-95 cursor-pointer">
        খরচ সংরক্ষণ করুন
      </button>
    </form>
  </div>
</div>
