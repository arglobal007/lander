<?php
declare(strict_types=1);

/**
 * Superadmin Record Payment Modal Component
 * Strictly under 80 lines (FAANG Modular Rule 3).
 */
?>
<div x-show="payModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
    <div @click.away="payModal = false" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <div class="flex justify-between items-center border-b border-slate-800 pb-3">
            <h3 class="text-sm font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-emerald-400"></i> সাবস্ক্রিপশন পেমেন্ট রেকর্ড
            </h3>
            <button @click="payModal = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="space-y-3.5 text-xs">
            <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
            <input type="hidden" name="action" value="record_payment">
            <input type="hidden" name="tenant_id" :value="selectedTenant ? selectedTenant.id : ''">
            <div>
                <span class="block font-bold text-slate-300 mb-1">মার্চেন্ট শপ</span>
                <p class="font-bold text-amber-400 text-sm" x-text="selectedTenant ? selectedTenant.name : ''"></p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="pay_amount" class="block font-bold text-slate-300 mb-1">পরিশোধিত টাকা (৳)</label>
                    <input type="number" step="0.01" id="pay_amount" name="amount" :value="selectedTenant ? selectedTenant.monthly_fee : 2000" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono font-bold">
                </div>
                <div>
                    <label for="pay_method" class="block font-bold text-slate-300 mb-1">পেমেন্ট মেথড</label>
                    <select id="pay_method" name="method" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <option value="bKash">bKash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Bank">Bank Transfer</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="pay_trx_id" class="block font-bold text-slate-300 mb-1">ট্রানজেকশন আইডি (TrxID)</label>
                    <input type="text" id="pay_trx_id" name="trx_id" placeholder="BKASH-XXXX" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono">
                </div>
                <div>
                    <label for="pay_next_due_date" class="block font-bold text-slate-300 mb-1">পরবর্তী বিলিং ডেট</label>
                    <input type="date" id="pay_next_due_date" name="next_due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono">
                </div>
            </div>
            <div>
                <label for="pay_notes" class="block font-bold text-slate-300 mb-1">নোট / মন্তব্য</label>
                <input type="text" id="pay_notes" name="notes" placeholder="উদাঃ অক্টোবর মাসের সাবস্ক্রিপশন ফি" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="payModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold hover:bg-slate-700">বাতিল</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">পেমেন্ট নিশ্চিত করুন</button>
            </div>
        </form>
    </div>
</div>
