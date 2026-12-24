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
<div id="spendModal" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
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
      <?= baby_katha_csrf_field() ?>
      <input type="hidden" name="action" value="add_spend">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="spendDate" class="block font-bold text-slate-700 mb-1">তারিখ</label>
          <input type="date" id="spendDate" name="spend_date" value="<?= date('Y-m-d') ?>" autocomplete="off" aria-label="বিজ্ঞাপন খরচের তারিখ" class="w-full p-2 rounded-xl border border-stone-300" required>
        </div>
        <div>
          <label for="spendPlatform" class="block font-bold text-slate-700 mb-1">প্ল্যাটফর্ম</label>
          <select id="spendPlatform" name="platform" aria-label="বিজ্ঞাপন প্ল্যাটফর্ম" class="w-full p-2 rounded-xl border border-stone-300 bg-white">
            <option value="facebook">Facebook Ads</option>
            <option value="tiktok">TikTok Ads</option>
            <option value="google">Google Ads</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="spendAmountBdt" class="block font-bold text-slate-700 mb-1">টাকায় খরচ (BDT)</label>
          <input type="number" step="0.01" id="spendAmountBdt" name="amount_bdt" placeholder="1200" autocomplete="off" aria-label="টাকায় খরচ (BDT)" class="w-full p-2 rounded-xl border border-stone-300">
        </div>
        <div>
          <label for="spendAmountUsd" class="block font-bold text-slate-700 mb-1">ডলারে খরচ (USD)</label>
          <input type="number" step="0.01" id="spendAmountUsd" name="amount_usd" placeholder="10" autocomplete="off" aria-label="ডলারে খরচ (USD)" class="w-full p-2 rounded-xl border border-stone-300">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="spendEmployeeId" class="block font-bold text-slate-700 mb-1">কর্মী (ঐচ্ছিক)</label>
          <select id="spendEmployeeId" name="employee_id" aria-label="কর্মী নির্বাচন" class="w-full p-2 rounded-xl border border-stone-300 bg-white">
            <option value="">সার্বিক / কোনো কর্মী নয়</option>
            <?php foreach (($filterOptions['employees'] ?? []) as $emp): ?>
              <option value="<?= (int)$emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="spendLandingPageId" class="block font-bold text-slate-700 mb-1">ল্যান্ডিং পেজ (ঐচ্ছিক)</label>
          <select id="spendLandingPageId" name="landing_page_id" aria-label="ল্যান্ডিং পেজ নির্বাচন" class="w-full p-2 rounded-xl border border-stone-300 bg-white">
            <option value="">সকল পেজ</option>
            <?php foreach (($filterOptions['landing_pages'] ?? []) as $lp): ?>
              <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars($lp['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label for="spendNotes" class="block font-bold text-slate-700 mb-1">নোট / ক্যাম্পেইনের নাম</label>
        <input type="text" id="spendNotes" name="notes" placeholder="যেমন: Baby Katha Video Campaign" autocomplete="off" aria-label="নোট বা ক্যাম্পেইনের নাম" class="w-full p-2 rounded-xl border border-stone-300">
      </div>

      <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white font-bold hover:from-emerald-700 hover:to-teal-800 shadow-md transition active:scale-95 cursor-pointer">
        খরচ সংরক্ষণ করুন
      </button>
    </form>
  </div>
</div>
<script>document.addEventListener('keydown',function(e){if(e.key==='Escape')document.getElementById('spendModal')?.classList.add('hidden');});</script>
