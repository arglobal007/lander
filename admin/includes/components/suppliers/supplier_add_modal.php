<?php
declare(strict_types=1);

/**
 * Component: Add New Supplier Modal
 * Modular component extracted from admin/suppliers.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- Modal Add Supplier -->
<div id="modalAddSupplier" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex justify-between items-center">
            <h3 class="text-sm font-bold text-slate-800">নতুন সাপ্লায়ার যোগ করুন</h3>
            <button onclick="document.getElementById('modalAddSupplier').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="add_supplier">
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">সাপ্লায়ারের নাম *</label><input type="text" name="name" required placeholder="যেমন: মো: রফিকুল ইসলাম" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">মোবাইল নম্বর *</label><input type="text" name="phone" required placeholder="যেমন: 017XXXXXXXX" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">দোকান / কোম্পানি</label><input type="text" name="company_name" placeholder="যেমন: নিউ চকবাজার ট্রেডার্স" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">ঠিকানা</label><input type="text" name="address" placeholder="যেমন: ইসলামপুর, ঢাকা" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200"></div>
            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalAddSupplier').classList.add('hidden')" class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600">বাতিল</button>
                <button type="submit" class="flex-1 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-sm">সংরক্ষণ করুন</button>
            </div>
        </form>
    </div>
</div>
