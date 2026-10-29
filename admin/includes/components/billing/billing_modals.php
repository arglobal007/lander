<?php
declare(strict_types=1);

/**
 * Component: SaaS Billing Modals (Payment Record & Onboarding Kit)
 * Modular component extracted from admin/includes/components/billing/billing_master_view.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- Modal: Record Payment -->
<div x-show="payModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="payModal = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full p-6 space-y-4">
        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-base text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-receipt text-emerald-600"></i> সাবস্ক্রিপশন পেমেন্ট রেকর্ড
            </h3>
            <button type="button" @click="payModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="billing.php" class="space-y-3.5">
            <input type="hidden" name="action" value="record_payment">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="tenant_id" :value="selectedTenant ? selectedTenant.id : 0">

            <div>
                <span class="block text-xs font-bold text-slate-700 mb-1">মার্চেন্ট স্টোর</span>
                <div class="p-2.5 bg-slate-50 rounded-xl font-bold text-slate-800 text-xs" x-text="selectedTenant ? selectedTenant.name : ''"></div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="billing_pay_amount" class="block text-xs font-bold text-slate-700 mb-1">পেমেন্ট অ্যামাউন্ট (৳)</label>
                    <input type="number" id="billing_pay_amount" aria-label="পেমেন্ট অ্যামাউন্ট (৳)" step="0.01" name="amount" :value="selectedTenant ? selectedTenant.monthly_fee : 2000" required class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-mono font-bold focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label for="billing_pay_method" class="block text-xs font-bold text-slate-700 mb-1">পেমেন্ট মেথড</label>
                    <select id="billing_pay_method" aria-label="পেমেন্ট মেথড" name="method" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500">
                        <option value="bKash">bKash (বিকাশ)</option>
                        <option value="Nagad">Nagad (নগদ)</option>
                        <option value="Bank">Bank Transfer (ব্যাংক)</option>
                        <option value="Cash">Cash (নগদ টাকা)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="billing_pay_trx_id" class="block text-xs font-bold text-slate-700 mb-1">ট্রানজাকশন আইডি (TrxID)</label>
                    <input type="text" id="billing_pay_trx_id" aria-label="ট্রানজাকশন আইডি (TrxID)" name="trx_id" placeholder="যেমন: 8N2K90P1" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-mono focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label for="billing_pay_next_due_date" class="block text-xs font-bold text-slate-700 mb-1">পরবর্তী বিলিং তারিখ</label>
                    <input type="date" id="billing_pay_next_due_date" aria-label="পরবর্তী বিলিং তারিখ" name="next_due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-mono focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div>
                <label for="billing_pay_notes" class="block text-xs font-bold text-slate-700 mb-1">নোট / বিবরণ (ঐচ্ছিক)</label>
                <input type="text" id="billing_pay_notes" aria-label="নোট / বিবরণ (ঐচ্ছিক)" name="notes" placeholder="অক্টোবর মাসের সাবস্ক্রিপশন ফি" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" @click="payModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">বাতিল</button>
                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-md transition">পেমেন্ট নিশ্চিত করুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Merchant Onboarding Kit -->
<div x-show="kitModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="kitModal = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full p-6 space-y-4">
        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-base text-slate-900 flex items-center gap-2">
                <i class="fa-brands fa-whatsapp text-emerald-600 text-lg"></i> মার্চেন্ট অনবোর্ডিং কিট
            </h3>
            <button type="button" @click="kitModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        
        <div class="space-y-3 text-xs">
            <div>
                <span class="block font-bold text-slate-700 mb-1">প্রাপক মার্চেন্ট ও ফোন নম্বর</span>
                <div class="p-2.5 bg-slate-50 rounded-xl font-bold text-slate-800 flex justify-between items-center">
                    <span x-text="selectedTenant ? selectedTenant.name + ' (' + (selectedTenant.admin_name || 'ওনার') + ')' : ''"></span>
                    <span class="font-mono text-emerald-700" x-text="selectedTenant ? selectedTenant.phone : ''"></span>
                </div>
            </div>

            <div>
                <label for="billing_kit_text" class="block font-bold text-slate-700 mb-1">প্রি-ফরম্যাটেড অনবোর্ডিং মেসেজ</label>
                <textarea id="billing_kit_text" aria-label="প্রি-ফরম্যাটেড অনবোর্ডিং মেসেজ" readonly rows="8" class="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800 outline-hidden select-all" :value="getKitText(selectedTenant)"></textarea>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" @click="window.copyToClipboard(getKitText(selectedTenant), $el, $event);" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fa-regular fa-copy"></i> মেসেজ কপি করুন
            </button>
            <a :href="'https://wa.me/88' + (selectedTenant ? selectedTenant.phone.replace(/[^0-9]/g, '') : '') + '?text=' + encodeURIComponent(getKitText(selectedTenant))" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fa-brands fa-whatsapp"></i> হোয়াটসঅ্যাপে সরাসরি পাঠান
            </a>
        </div>
    </div>
</div>
