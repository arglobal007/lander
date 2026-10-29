<?php
declare(strict_types=1);

/**
 * Sector 2: Adaptive Official Merchant Dashboard Component
 * 100% Authentic Multi-Courier Portal Switcher for Pathao Aladdin & Steadfast.
 * Strictly < 140 lines (FAANG modular architecture).
 * @version 2.5.0
 */
?>

<div class="space-y-5">
    <!-- Top Bar: Dual Merchant Selection & Action Toolbar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <!-- Segmented Portal Selection Tabs -->
        <div class="flex items-center gap-1.5 p-1.5 bg-gray-100 rounded-2xl border border-gray-200 w-full lg:w-auto">
            <!-- Tab 1: Pathao Full Portal -->
            <button type="button" onclick="MerchantPanel.selectPortal('pathao')" id="tabPortalPathao" 
                class="flex-1 lg:flex-initial flex items-center justify-center gap-2.5 px-4 sm:px-6 py-2.5 rounded-xl font-black text-xs transition duration-200 shadow-xs cursor-pointer bg-[#EA0029] text-white">
                <span class="w-6 h-6 rounded-lg bg-white/20 flex items-center justify-center text-sm"><i class="fa-solid fa-motorcycle"></i></span>
                <span class="truncate">Pathao মার্চেন্ট প্যানেল</span>
                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-white/20">LIVE</span>
            </button>

            <!-- Tab 2: Steadfast Full Portal -->
            <button type="button" onclick="MerchantPanel.selectPortal('steadfast')" id="tabPortalSteadfast" 
                class="flex-1 lg:flex-initial flex items-center justify-center gap-2.5 px-4 sm:px-6 py-2.5 rounded-xl font-black text-xs transition duration-200 cursor-pointer text-gray-700 hover:text-gray-900">
                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center text-sm"><i class="fa-solid fa-truck-fast"></i></span>
                <span class="truncate">Steadfast মার্চেন্ট প্যানেল</span>
                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800">LIVE</span>
            </button>

            <!-- Tab 3: Dual View (Split) -->
            <button type="button" onclick="MerchantPanel.selectPortal('both')" id="tabPortalBoth" 
                class="hidden xl:flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl font-bold text-xs text-gray-500 hover:text-gray-900 transition cursor-pointer" title="উভয় প্যানেল পাশাপাশি দেখুন">
                <i class="fa-solid fa-table-columns"></i>
                <span>উভয় পোর্টাল</span>
            </button>
        </div>

        <!-- Action Tools -->
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="MerchantPanel.openCreateParcelModal()" class="px-4 py-2 bg-gradient-to-r from-red-600 via-rose-600 to-red-700 hover:from-red-700 hover:to-rose-800 text-white rounded-xl text-xs font-black shadow-md transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-box-open"></i> + নতুন পার্সেল বুকিং
            </button>

            <button type="button" onclick="MerchantPanel.openImportModal()" id="btnImportConsignments" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-[#EA0029] border border-red-200 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-file-import"></i> 📥 পুরাতন পার্সেল সিঙ্ক
            </button>

            <button type="button" onclick="MerchantPanel.openSettingsModal()" id="btnCourierSettings" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-sliders text-slate-600"></i> সেটিংস ও API
            </button>

            <button type="button" onclick="MerchantPanel.testApiConnection()" id="btnTestApi" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-plug-circle-check"></i> এপিআই টেস্ট
            </button>

            <button type="button" onclick="MerchantPanel.syncAll()" id="btnSyncAll" class="px-4 py-2 bg-gradient-to-r from-gray-800 to-gray-900 hover:from-black text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-arrows-rotate"></i> রিফ্রেশ ও সিঙ্ক
            </button>
        </div>
    </div>

    <!-- Live API Handshake Result Alert -->
    <div id="courierHandshakeAlert" class="hidden transition-all duration-300"></div>

    <!-- Merchant Portals Container -->
    <div id="dualMerchantGrid" class="w-full">
        <?php include __DIR__ . '/courier/courier_merchant_pathao_col.php'; ?>
        <?php include __DIR__ . '/courier/courier_merchant_steadfast_col.php'; ?>
    </div>
</div>

<?php include __DIR__ . '/courier/courier_merchant_modals.php'; ?>
