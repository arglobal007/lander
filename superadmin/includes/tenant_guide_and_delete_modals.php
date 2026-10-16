<?php
declare(strict_types=1);

/**
 * Superadmin DNS Guide & Delete Confirmation Modals
 * Modular component extracted from tenant_modals.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>

<!-- Modal: DNS Guide -->
<div id="modalDnsGuide" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-network-wired text-blue-400"></i> কাস্টম ডোমেইন DNS কানেকশন গাইড
            </h3>
            <button type="button" onclick="document.getElementById('modalDnsGuide').classList.add('hidden')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="space-y-3 text-slate-300">
            <p>যেকোনো মার্চেন্ট তার নিজস্ব ডোমেইন কানেক্ট করতে চাইলে তার ডোমেইন প্যানেলে (Cloudflare, Namecheap ইত্যাদি) গিয়ে নিচের রেকর্ডগুলো বসাতে হবে:</p>
            <div class="bg-slate-950 p-3 rounded-xl border border-slate-800 space-y-2 font-mono text-[11px]">
                <div class="flex items-center justify-between">
                    <div>
                        <p><span class="text-slate-500">Record Type:</span> <strong class="text-emerald-400">A Record</strong></p>
                        <p><span class="text-slate-500">Name / Host:</span> <strong class="text-white">@</strong></p>
                        <p><span class="text-slate-500">Points to (Server IP):</span> <strong class="text-blue-400">93.127.173.193</strong></p>
                    </div>
                    <button type="button" onclick="navigator.clipboard.writeText('93.127.173.193'); showToast('সার্ভার আইপি কপি হয়েছে!');" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-400 text-[10px] font-bold">কপি আইপি</button>
                </div>
                <div class="border-t border-slate-800 my-1"></div>
                <p><span class="text-slate-500">Record Type:</span> <strong class="text-emerald-400">CNAME</strong></p>
                <p><span class="text-slate-500">Name / Host:</span> <strong class="text-white">www</strong></p>
                <p><span class="text-slate-500">Target:</span> <strong class="text-amber-400">khajurabazar.store</strong></p>
            </div>
            <p class="text-[11px] text-slate-400">DNS রেকর্ড বসানোর পর Hostinger hPanel-এ Parked Domain হিসেবে অ্যাড করলে ফ্রি SSL অটোমেটিক একটিভ হয়ে যাবে।</p>
        </div>
        <button type="button" onclick="document.getElementById('modalDnsGuide').classList.add('hidden')" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl font-bold">বুঝেছি</button>
    </div>
</div>

<!-- Modal: Delete Store Confirmation -->
<div id="modalDeleteTenant" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 hidden">
    <div class="bg-slate-900 border border-rose-500/40 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-bold text-rose-400 flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-500"></i> স্টোর স্থায়ীভাবে ডিলিট নিশ্চিতকরণ
            </h3>
            <button type="button" onclick="document.getElementById('modalDeleteTenant').classList.add('hidden')" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="space-y-3 text-xs text-slate-300">
            <p>আপনি কি নিশ্চিতভাবে এই স্টোরটি চিরতরে মুছে ফেলতে চান?</p>
            <div class="p-3 bg-rose-500/10 border border-rose-500/30 rounded-xl">
                <p class="font-bold text-white text-sm" id="delete_tenant_name">—</p>
                <p class="text-[11px] text-rose-300 mt-1">⚠️ সতর্কতা: এই স্টোরের সকল অর্ডার, প্রোডাক্ট, ল্যান্ডিং পেজ ও সেটিংস ডেটাবেজ থেকে স্থায়ীভাবে মুছে যাবে।</p>
            </div>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="delete_tenant">
            <input type="hidden" name="tenant_id" id="delete_tenant_id" value="">
            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalDeleteTenant').classList.add('hidden')" class="flex-1 py-2.5 rounded-xl border border-slate-800 text-xs font-bold text-slate-400 hover:text-white">না, বাতিল</button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-black shadow-lg transition">🗑️ হ্যাঁ, নিশ্চিত ডিলিট করুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Toast Notification -->
<div id="toastMessage" class="fixed bottom-6 right-6 z-50 hidden px-4 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs shadow-2xl flex items-center gap-2 transition-all">
    <i class="fa-solid fa-circle-check"></i>
    <span id="toastText">ক্লিপবোর্ডে কপি করা হয়েছে!</span>
</div>
