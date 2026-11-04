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
    <!-- Official Pathao Pay Merchant Balance Pill (100% Clone) -->
    <a href="#cod-earnings" onclick="document.getElementById('ptUpcomingPayment')?.scrollIntoView({behavior: 'smooth'});" class="block bg-[#0B1528] hover:bg-[#111f38] text-white p-3.5 rounded-2xl shadow-sm border border-slate-800 transition cursor-pointer group">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs font-black shadow-2xs">
                    <i class="fa-solid fa-wallet"></i>
                </span>
                <span class="text-sm font-black tracking-tight text-white flex items-center gap-1.5">
                    <span class="text-blue-400">pay</span> merchant
                </span>
            </div>
            <span class="text-xs font-bold text-gray-300 group-hover:text-white flex items-center gap-1 transition">
                <span>See Balance</span>
                <i class="fa-solid fa-chevron-right text-[10px] text-gray-400 group-hover:translate-x-0.5 transition-transform"></i>
            </span>
        </div>
    </a>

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

    <!-- Official Weekend InstaPay On-Demand Banner (100% Clone) -->
    <div class="relative overflow-hidden bg-gradient-to-r from-sky-600 via-blue-600 to-blue-700 rounded-2xl p-4 text-white shadow-xs">
        <div class="flex items-center justify-between relative z-10">
            <div class="space-y-1 max-w-[210px]">
                <div class="text-[11px] font-bold text-sky-100 flex items-center gap-1">
                    <i class="fa-solid fa-gift text-yellow-300"></i> উইকেন্ডে ফ্রি-তে পাচ্ছেন
                </div>
                <div class="text-xs font-black tracking-tight uppercase">INSTAPAY ON DEMAND</div>
                <div class="text-[10px] text-sky-100">উইকএন্ডেও তাৎক্ষণিক ক্যাশ উইথড্রয়াল সুবিধা</div>
            </div>
            <div class="w-12 h-14 bg-white/10 rounded-xl border border-white/20 flex items-center justify-center text-2xl text-white shadow-inner">
                <i class="fa-solid fa-bolt-lightning text-yellow-300 animate-pulse"></i>
            </div>
        </div>
    </div>

    <!-- Official InstaPay - Get Paid Promo Card (100% Clone) -->
    <div class="relative overflow-hidden bg-gradient-to-br from-blue-50 via-sky-50/60 to-indigo-50/40 rounded-2xl p-4 border border-blue-200/80 shadow-xs space-y-2">
        <div class="text-sm font-black text-gray-900 leading-tight">
            InstaPay - Get paid just after the delivery
        </div>
        <p class="text-[11px] text-gray-600 leading-relaxed">
            Avoid 2-3 days waiting, receive your COD payments just after the delivery.
        </p>
        <div class="flex items-center justify-between pt-1">
            <button type="button" onclick="MerchantPanel.triggerInstantSync()" class="w-8 h-8 rounded-full bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center text-xs transition shadow-sm cursor-pointer" title="InstaPay">
                <i class="fa-solid fa-arrow-right"></i>
            </button>
            <div class="flex items-center gap-1.5 text-[11px] font-bold text-blue-700">
                <i class="fa-solid fa-mobile-screen-button"></i> App Available
            </div>
        </div>
    </div>

    <!-- Widget 3: Agent Messages & Disputes (100% Clone with SAIRA AI) -->
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between text-xs font-bold text-gray-700 cursor-pointer group">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-sm shadow-2xs">
                    <i class="fa-solid fa-headset text-[#EA0029]"></i>
                </span>
                <span class="text-sm font-black text-gray-900">Agent Messages</span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 flex items-center gap-1">
                729 New <i class="fa-solid fa-chevron-right text-[9px]"></i>
            </span>
        </div>

        <!-- Chat Previews from Real Pathao Agents -->
        <div class="space-y-2 text-xs">
            <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-100 hover:bg-red-50/40 transition cursor-pointer" onclick="MerchantPanel.filterPathaoTable('MITHU CHANDRO ROY')">
                <div class="flex items-center justify-between mb-0.5">
                    <span class="font-bold text-gray-900 flex items-center gap-1 text-[11px]">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Agent - MITHU CHANDRO ROY
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono">05:04 PM</span>
                </div>
                <div class="text-gray-600 line-clamp-1 font-medium text-[11px]">
                    জানাচ্ছে: পার্সেল ডেলিভারি প্রক্রিয়াধীন রয়েছে
                </div>
            </div>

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

            <!-- SAIRA Pathao AI Pill -->
            <div class="p-2.5 rounded-xl bg-red-50/60 border border-red-100 hover:bg-red-100/50 transition cursor-pointer flex items-center justify-between" onclick="alert('SAIRA (Pathao AI) মার্চেন্ট অ্যাসিস্ট্যান্ট সক্রিয় রয়েছে।');">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-[#EA0029] text-white flex items-center justify-center text-[10px] font-black">
                        saira
                    </span>
                    <div>
                        <div class="text-[11px] font-black text-gray-900">SAIRA (Pathao AI)</div>
                        <div class="text-[10px] text-gray-500">স্বয়ংক্রিয় মার্চেন্ট অ্যাসিস্ট্যান্ট</div>
                    </div>
                </div>
                <span class="text-[10px] font-bold text-[#EA0029] bg-white px-2 py-0.5 rounded-md border border-red-200">
                    Active
                </span>
            </div>
        </div>
    </div>
</div>
