<?php
declare(strict_types=1);

/**
 * Superadmin Fraud Shield - Add Global Ban Modal
 * Renders the Alpine.js modal for banning phones, IPs, or device fingerprints.
 * FAANG Modular Rule 3 Compliant (< 40 lines).
 *
 * @version 2.0.0
 */
?>
<!-- Modal: Add New Global Ban -->
<div x-show="addModalOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
    <div @click.away="addModalOpen = false" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <div class="flex justify-between items-center border-b border-slate-800 pb-3">
            <h3 class="text-sm font-black text-white flex items-center gap-2"><i class="fa-solid fa-ban text-rose-500"></i> নতুন গ্লোবাল ব্যান যুক্ত করুন</h3>
            <button @click="addModalOpen = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
            <input type="hidden" name="action" value="add_ban">
            <div>
                <label for="ban_type" class="block font-bold text-slate-300 mb-1">ব্যানের ধরন (Type)</label>
                <select id="ban_type" name="type" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <option value="phone">📱 মোবাইল নম্বর (Phone Number)</option>
                    <option value="ip">🌐 আইপি অ্যাড্রেস (IP Address)</option>
                    <option value="device">💻 ডিভাইস ফিঙ্গারপ্রিন্ট (Device)</option>
                </select>
            </div>
            <div>
                <label for="ban_value" class="block font-bold text-slate-300 mb-1">টার্গেট ভ্যালু (Value)</label>
                <input type="text" id="ban_value" name="value" required placeholder="017... অথবা IP address" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-rose-500 font-mono">
            </div>
            <div>
                <label for="ban_reason" class="block font-bold text-slate-300 mb-1">ব্যানের কারণ (Reason)</label>
                <input type="text" id="ban_reason" name="reason" placeholder="উদাঃ ভুয়া অর্ডার স্প্যামার / পার্সেল রিজেক্ট" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold hover:bg-slate-700">বাতিল</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold">ব্যান নিশ্চিত করুন</button>
            </div>
        </form>
    </div>
</div>
