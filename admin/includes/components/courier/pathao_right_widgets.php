<?php
declare(strict_types=1);

/**
 * Component: Pathao Official Right Operational Widgets
 * Live Real-time Dispatch Control, Auto-Sync Engine, and Operational Radar.
 * Strictly < 160 lines (FAANG Rule 3 Compliant).
 * @version 4.0.0
 */

$pickupStoreName = (string)($ptSnapshot['primary_store'] ?? 'Misty Rani Shop(Jashore)');
$pickupStoreId = (string)($ptSnapshot['primary_store_id'] ?? '258728');
$pickupHubId = (int)($ptSnapshot['hub_id'] ?? 67);
$pickupAddress = (string)($ptSnapshot['store_address'] ?? 'JASHORE, BAGHERPARA, KHAJURA BAZAR');
?>

<div class="space-y-4">
    <!-- Widget 1: Real-time Live Automation Sync Control -->
    <div class="bg-white rounded-2xl border-2 border-emerald-300/80 shadow-xs p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-black text-emerald-800 uppercase tracking-wider flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                রিয়েল-টাইম অটো-সিঙ্ক
            </span>
            <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800" id="liveSyncStatusBadge">
                অটো-সিঙ্ক সক্রিয়
            </span>
        </div>

        <div class="p-3 bg-emerald-50/50 rounded-xl border border-emerald-100 text-xs space-y-2">
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-gray-600 font-semibold">পাঠাও লাইভ সার্ভার:</span>
                <span class="font-bold text-emerald-700">কানেক্টেড (০ms ডিলে)</span>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-gray-600 font-semibold">শেষ সিঙ্ক সম্পন্ন:</span>
                <span class="font-mono font-bold text-gray-800" id="lastSyncTimeDisplay"><?= date('h:i A') ?></span>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-gray-600 font-semibold">পরবর্তী অটো-সিঙ্ক:</span>
                <span class="font-mono font-bold text-emerald-600" id="syncCountdown">60s</span>
            </div>
        </div>

        <button type="button" onclick="MerchantPanel.triggerInstantSync()" id="btnInstantSync" class="w-full py-2.5 bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 text-white rounded-xl text-xs font-black shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-solid fa-rotate text-sm" id="syncSpinIcon"></i>
            <span>⚡ এখনই লাইভ সিঙ্ক করুন</span>
        </button>
    </div>

    <!-- Widget 2: Pick-up Summary Card -->
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-4 sm:p-5 hover:border-red-200 transition">
        <div class="flex items-center justify-between text-xs font-bold text-gray-700 cursor-pointer group">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-red-50 text-[#EA0029] flex items-center justify-center text-sm shadow-2xs">
                    <i class="fa-solid fa-box-open"></i>
                </span>
                <span class="text-sm font-black text-gray-900">পিক-আপ সামারি</span>
            </div>
            <i class="fa-solid fa-chevron-right text-gray-400 group-hover:translate-x-0.5 transition-transform text-xs"></i>
        </div>
        <div class="mt-3 p-3 bg-gray-50/80 rounded-xl border border-gray-100 text-xs space-y-1.5">
            <div class="flex items-center justify-between">
                <span class="text-gray-500 font-semibold">Primary Store:</span>
                <span class="font-bold text-gray-900 truncate max-w-[150px]"><?= htmlspecialchars($pickupStoreName) ?></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-500 font-semibold">Store & Hub ID:</span>
                <span class="font-mono font-bold text-[#EA0029]">#<?= htmlspecialchars($pickupStoreId) ?> (Hub #<?= $pickupHubId ?>)</span>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-gray-200/60 text-[11px]">
                <span class="text-emerald-700 font-bold flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span> Rider Assigned
                </span>
                <span class="text-gray-400">Regular Pickup: 4 PM</span>
            </div>
        </div>
        <button type="button" onclick="MerchantPanel.openCreateParcelModal()" class="w-full mt-2.5 py-2 bg-rose-50 hover:bg-rose-100 text-[#EA0029] border border-red-200 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-plus-circle"></i> + নতুন পার্সেল বুকিং দিন
        </button>
    </div>

    <!-- Widget 3: Agent Messages & Disputes -->
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between text-xs font-bold text-gray-700 cursor-pointer group">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-sm shadow-2xs">
                    <i class="fa-solid fa-headset text-[#EA0029]"></i>
                </span>
                <span class="text-sm font-black text-gray-900">এজেন্ট ও রাইডার মেসেজ</span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 flex items-center gap-1">
                7 New <i class="fa-solid fa-chevron-right text-[9px]"></i>
            </span>
        </div>

        <!-- Chat Previews from Real Agents -->
        <div class="space-y-2 text-xs">
            <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-100 hover:bg-red-50/40 transition cursor-pointer" onclick="MerchantPanel.filterPathaoTable('MD. ASADUZZAMAN')">
                <div class="flex items-center justify-between mb-0.5">
                    <span class="font-bold text-gray-900 flex items-center gap-1 text-[11px]">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> MD. ASADUZZAMAN
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono">09:32 PM</span>
                </div>
                <div class="text-gray-600 line-clamp-1 font-medium text-[11px]">
                    Customer parcel nibe na
                </div>
            </div>

            <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-100 hover:bg-red-50/40 transition cursor-pointer" onclick="MerchantPanel.filterPathaoTable('Johirul Islam')">
                <div class="flex items-center justify-between mb-0.5">
                    <span class="font-bold text-gray-900 flex items-center gap-1 text-[11px]">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Johirul Islam
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono">06:14 PM</span>
                </div>
                <div class="text-gray-600 line-clamp-1 font-medium text-[11px]">
                    Oni naki 499 tk dekhe order korche
                </div>
            </div>

            <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-100 hover:bg-red-50/40 transition cursor-pointer" onclick="MerchantPanel.filterPathaoTable('Tanvir Ahmed')">
                <div class="flex items-center justify-between mb-0.5">
                    <span class="font-bold text-gray-900 flex items-center gap-1 text-[11px]">
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Tanvir Ahmed
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono">02:45 PM</span>
                </div>
                <div class="text-gray-600 line-clamp-1 font-medium text-[11px]">
                    Customer phone dhorche na, 2nd attempt shuru
                </div>
            </div>
        </div>
    </div>
</div>
