<?php
declare(strict_types=1);

/**
 * Sector 2: Adaptive Official Merchant Dashboard Component
 * 100% Authentic Clone for Pathao Aladdin & Steadfast Courier.
 * Strictly < 280 lines (FAANG modular architecture).
 * @version 2.3.0
 */
$isOnlyPathao = $isOnlyPathao ?? false;
$isOnlySteadfast = $isOnlySteadfast ?? false;
$sfEnabled = $sfEnabled ?? true;
$ptEnabled = $ptEnabled ?? true;
?>

<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full <?= $isOnlyPathao ? 'bg-red-50 text-[#EA0029]' : 'bg-orange-50 text-orange-700' ?> text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid <?= $isOnlyPathao ? 'fa-motorcycle' : 'fa-scale-balanced' ?>"></i> 
                <?= $isOnlyPathao ? 'Pathao Merchant Center' : 'Autonomous Merchant Center' ?>
            </div>
            <h1 class="text-2xl font-black text-gray-900 flex items-center gap-2">
                <?php if ($isOnlyPathao): ?>
                    <span class="text-[#EA0029]">পাঠাও</span> অফিশিয়াল মার্চেন্ট প্যানেল <span class="text-xs bg-red-100 text-[#EA0029] font-bold px-2.5 py-0.5 rounded-full">১০০% লাইভ মিরর</span>
                <?php else: ?>
                    দ্বৈত মার্চেন্ট পোর্টাল ড্যাশবোর্ড <span class="text-xs bg-emerald-100 text-emerald-800 font-bold px-2.5 py-0.5 rounded-full">১০০% মিরর ও লাইভ</span>
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-500 mt-0.5">
                <?= $isOnlyPathao ? 'পাঠাও অফিশিয়াল অ্যাপ বা পোর্টালে না ঢুকেও সরাসরি লাইভ স্টোর ব্যালেন্স, ট্রানজিট COD ও পার্সেল হিস্ট্রি দেখার পূর্ণাঙ্গ সিস্টেম।' : 'Steadfast ও Pathao অফিশিয়াল পোর্টালে না ঢুকেও লাইভ ব্যালেন্স, ব্যাংক পেআউট ও পার্সেল হিস্ট্রি দেখার পূর্ণাঙ্গ সিস্টেম।' ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <?php if (!$isOnlyPathao && !$isOnlySteadfast): ?>
            <div class="bg-gray-100 p-1 rounded-xl border border-gray-200 flex items-center text-xs font-bold">
                <button type="button" onclick="MerchantPanel.setViewMode('both')" id="btnViewBoth" class="px-3 py-1.5 rounded-lg bg-white shadow-sm text-gray-900 transition">উভয় প্যানেল</button>
                <button type="button" onclick="MerchantPanel.setViewMode('sf')" id="btnViewSf" class="px-3 py-1.5 rounded-lg text-gray-600 hover:text-gray-900 transition">Steadfast</button>
                <button type="button" onclick="MerchantPanel.setViewMode('pt')" id="btnViewPt" class="px-3 py-1.5 rounded-lg text-gray-600 hover:text-gray-900 transition">Pathao</button>
            </div>
            <?php endif; ?>

            <?php if ($ptEnabled): ?>
            <button type="button" onclick="MerchantPanel.openImportModal()" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-[#EA0029] border border-red-200 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-file-import"></i> 📥 পুরাতন পার্সেল সিঙ্ক
            </button>
            <?php endif; ?>

            <button type="button" onclick="MerchantPanel.testApiConnection()" id="btnTestApi" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-plug-circle-check"></i> এপিআই টেস্ট
            </button>

            <button type="button" onclick="MerchantPanel.syncAll()" id="btnSyncAll" class="px-4 py-2 <?= $isOnlyPathao ? 'bg-[#EA0029] hover:bg-[#c90023]' : 'bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700' ?> text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrows-rotate"></i> ১-ক্লিকে রিফ্রেশ ও সিঙ্ক
            </button>
        </div>
    </div>

    <!-- Live API Handshake Result Alert -->
    <div id="courierHandshakeAlert" class="hidden transition-all duration-300"></div>

    <!-- Merchant Grid -->
    <div class="grid grid-cols-1 <?= (!$isOnlyPathao && !$isOnlySteadfast) ? 'lg:grid-cols-2' : '' ?> gap-6" id="dualMerchantGrid">
        
        <?php if ($sfEnabled): ?>
        <?php include __DIR__ . '/courier/courier_merchant_steadfast_col.php'; ?>
        <?php endif; ?>

        <?php if ($ptEnabled): ?>
        <!-- SIDE 2: PATHAO ALADDIN OFFICIAL RED PORTAL -->
        <div class="space-y-4 <?= $isOnlyPathao ? 'col-span-full' : '' ?>" id="colPathao">
            <div class="bg-white rounded-2xl border-2 border-red-300 shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-[#EA0029] via-[#D80027] to-[#B0001E] text-white p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-white text-[#EA0029] flex items-center justify-center text-2xl font-black shadow-md">
                            <i class="fa-solid fa-motorcycle"></i>
                        </div>
                        <div>
                            <div class="text-base font-black flex items-center gap-2">
                                Pathao Merchant Portal
                                <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-white/20 text-white font-bold backdrop-blur-xs flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> OAUTH2 ACTIVE
                                </span>
                            </div>
                            <div class="text-xs text-red-100 mt-0.5 flex flex-wrap items-center gap-2">
                                <span>স্টোর: <b class="text-white" id="ptStoreNameDisplay">Shopno Mart</b></span>
                                <span>•</span>
                                <span id="ptStoreAddressDisplay" class="text-red-200">Dhaka, Uttarkhan Khan (Hub #2)</span>
                            </div>
                        </div>
                    </div>
                    <div class="sm:text-right bg-black/15 p-2.5 sm:p-0 rounded-xl sm:bg-transparent">
                        <div class="text-[10px] uppercase tracking-wider text-red-200 font-bold">স্টোর আইডি</div>
                        <div class="text-xl font-black text-white font-mono" id="ptStoreIdDisplay">#207457</div>
                        <div class="text-[11px] text-red-200" id="ptStorePhoneDisplay">01850289602</div>
                    </div>
                </div>

                <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-3 bg-red-50/30 border-b border-gray-100">
                    <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs"><div class="text-[11px] font-bold text-gray-500">মোট অর্জিত COD</div><div class="text-lg font-black text-[#EA0029] mt-0.5" id="ptLifetimeIncome">৳0.00</div><div class="text-[10px] text-gray-400">ডেলিভার্ড পার্সেল থেকে</div></div>
                    <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs"><div class="text-[11px] font-bold text-gray-500">চলতি ট্রানজিট COD</div><div class="text-lg font-black text-amber-600 mt-0.5" id="ptHoldingCod">৳0.00</div><div class="text-[10px] text-gray-400">ডেলিভারির অপেক্ষায়</div></div>
                    <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs"><div class="text-[11px] font-bold text-gray-500">হোল্ডিং রেশিও</div><div class="text-lg font-black text-purple-700 mt-0.5" id="ptHoldingPercent">0%</div><div class="text-[10px] text-gray-400">ট্রানজিট অনুপাত</div></div>
                    <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs"><div class="text-[11px] font-bold text-gray-500">সাকসেস রেট</div><div class="text-lg font-black text-emerald-600 mt-0.5" id="ptSuccessRate">0%</div><div class="text-[10px] text-gray-400">ডেলিভারি সফলতা</div></div>
                </div>

                <div class="p-3 bg-white border-b border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-700 px-4">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> ডেলিভার্ড: <b class="text-emerald-700 font-bold" id="ptDelCount">0</b></span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-500"></span> ইন-ট্রানজিট: <b class="text-blue-700 font-bold" id="ptTransitCount">0</b></span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span> বুকড/পেন্ডিং: <b class="text-amber-700 font-bold" id="ptPendingCount">0</b></span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span> রিটার্ন: <b class="text-rose-700 font-bold" id="ptReturnCount">0</b></span>
                    </div>
                    <div class="text-[11px] font-mono text-gray-500" id="ptTotalRows">০ টি পার্সেল</div>
                </div>

                <div class="p-3.5 bg-gray-50/70 border-b border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="relative w-full sm:w-72">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs"></i>
                        <input type="text" id="ptSearchInput" oninput="MerchantPanel.filterPathaoTable()" placeholder="কনসাইনমেন্ট / ফোন / গ্রাহক..." class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-gray-200 rounded-lg focus:outline-hidden focus:border-[#EA0029]">
                    </div>
                    <div class="flex items-center gap-1.5 text-xs w-full sm:w-auto overflow-x-auto">
                        <button type="button" onclick="MerchantPanel.setStatusFilter('all')" id="ptFilterAll" class="px-2.5 py-1 rounded-lg font-bold bg-[#EA0029] text-white">সবগুলো</button>
                        <button type="button" onclick="MerchantPanel.setStatusFilter('delivered')" id="ptFilterDelivered" class="px-2.5 py-1 rounded-lg font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50">ডেলিভার্ড</button>
                        <button type="button" onclick="MerchantPanel.setStatusFilter('in_transit')" id="ptFilterTransit" class="px-2.5 py-1 rounded-lg font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50">ট্রানজিটে</button>
                        <button type="button" onclick="MerchantPanel.setStatusFilter('returned')" id="ptFilterReturned" class="px-2.5 py-1 rounded-lg font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50">রিটার্ন</button>
                    </div>
                </div>

                <div class="p-3">
                    <div class="overflow-x-auto max-h-96 border border-gray-100 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 text-gray-600 font-bold sticky top-0 border-b border-gray-200">
                                <tr>
                                    <th class="p-2.5">অর্ডার / গ্রাহকের তথ্য</th>
                                    <th class="p-2.5">পাঠাও CID / ট্র্যাকিং</th>
                                    <th class="p-2.5 text-right">COD মূল্য</th>
                                    <th class="p-2.5 text-center">লাইভ স্ট্যাটাস</th>
                                    <th class="p-2.5 text-center">অ্যাকশন</th>
                                </tr>
                            </thead>
                            <tbody id="ptConsignmentsBody" class="divide-y divide-gray-100 bg-white">
                                <tr><td colspan="5" class="p-6 text-center text-gray-400">লোড হচ্ছে...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/courier/courier_merchant_modals.php'; ?>
