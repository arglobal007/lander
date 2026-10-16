<?php
declare(strict_types=1);

/**
 * Enterprise P&L Add Ad Spend Modal Partial
 */
?>
<!-- Add Spend Modal -->
<div id="spendModal" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl p-6 w-full max-w-md shadow-2xl border border-slate-200">
    <div class="flex justify-between items-center mb-4">
      <h3 class="text-sm font-bold text-slate-800">বিজ্ঞাপন বা দৈনিক খরচ যোগ করুন</h3>
      <button onclick="document.getElementById('spendModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form method="POST" class="space-y-3 text-xs">
      <input type="hidden" name="action" value="add_spend">
      <div>
        <label class="block font-semibold text-slate-600 mb-1">তারিখ</label>
        <input type="date" name="spend_date" value="<?= date('Y-m-d') ?>" class="w-full p-2.5 rounded-xl border border-slate-200" required>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-600 mb-1">টাকায় খরচ (BDT)</label>
          <input type="number" step="0.01" name="amount_bdt" placeholder="যেমন: 1200" class="w-full p-2.5 rounded-xl border border-slate-200">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">ডলারে খরচ (USD)</label>
          <input type="number" step="0.01" name="amount_usd" placeholder="যেমন: 10" class="w-full p-2.5 rounded-xl border border-slate-200">
        </div>
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">প্ল্যাটফর্ম</label>
        <select name="platform" class="w-full p-2.5 rounded-xl border border-slate-200">
          <option value="facebook">Facebook Ads</option>
          <option value="google">Google Ads</option>
          <option value="packaging">প্যাকেজিং ও অন্যান্য</option>
        </select>
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">নোট / বিবরণ</label>
        <input type="text" name="notes" placeholder="যেমন: আজকের ক্যাম্পেইন খরচ" class="w-full p-2.5 rounded-xl border border-slate-200">
      </div>
      <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 text-white font-bold hover:bg-indigo-700 transition">সংরক্ষণ করুন</button>
    </form>
  </div>
</div>
