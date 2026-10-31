<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Official Courier Merchant Dashboard Component
 * 100% Authentic Dedicated View for Pathao Aladdin or Steadfast Packzy.
 * Strictly < 120 lines (FAANG modular architecture).
 * @version 3.0.0
 */

$isSteadfast = ($defaultPortal === 'steadfast');
$isPathao = ($defaultPortal === 'pathao');
$isBoth = ($defaultPortal === 'both');
?>

<div class="space-y-5">
    <!-- Top Action Toolbar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <!-- Dedicated Portal Heading -->
        <div class="flex items-center gap-3">
            <?php if ($isSteadfast): ?>
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg font-black shadow-sm">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <h1 class="text-base font-black text-gray-900 flex items-center gap-2">
                        Steadfast Courier Portal
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">PACKZY API LIVE</span>
                    </h1>
                    <p class="text-xs text-gray-500 mt-0.5">অফিশিয়াল স্টেডফাস্ট মার্চেন্ট ড্যাশবোর্ড ও লাইভ ওয়ালেট</p>
                </div>
            <?php elseif ($isPathao): ?>
                <div class="w-10 h-10 rounded-xl bg-[#EA0029] text-white flex items-center justify-center text-lg font-black shadow-sm">
                    <i class="fa-solid fa-motorcycle"></i>
                </div>
                <div>
                    <h1 class="text-base font-black text-gray-900 flex items-center gap-2">
                        Pathao Merchant Portal
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-bold">ALADDIN OMS LIVE</span>
                    </h1>
                    <p class="text-xs text-gray-500 mt-0.5">অফিশিয়াল পাঠাও মার্চেন্ট ড্যাশবোর্ড ও ডেলিভারি হিসাব</p>
                </div>
            <?php else: ?>
                <div class="w-10 h-10 rounded-xl bg-gray-900 text-white flex items-center justify-center text-lg font-black shadow-sm">
                    <i class="fa-solid fa-table-columns"></i>
                </div>
                <div>
                    <h1 class="text-base font-black text-gray-900">ডুয়াল মার্চেন্ট পোর্টাল</h1>
                    <p class="text-xs text-gray-500 mt-0.5">পাঠাও ও স্টেডফাস্ট যৌথ ভিউ</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Action Tools -->
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="MerchantPanel.openCreateParcelModal()" class="px-4 py-2 bg-gradient-to-r from-red-600 via-rose-600 to-red-700 hover:from-red-700 hover:to-rose-800 text-white rounded-xl text-xs font-black shadow-md transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-box-open"></i> + নতুন পার্সেল বুকিং
            </button>

            <?php if (!$isSteadfast): ?>
            <button type="button" onclick="MerchantPanel.openImportModal()" id="btnImportConsignments" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-[#EA0029] border border-red-200 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-file-import"></i> পুরাতন পার্সেল সিঙ্ক
            </button>
            <?php endif; ?>

            <button type="button" onclick="MerchantPanel.openSettingsModal()" id="btnCourierSettings" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-sliders text-slate-600"></i> সেটিংস ও API
            </button>

            <button type="button" onclick="MerchantPanel.testApiConnection()" id="btnTestApi" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-plug-circle-check"></i> সংযোগ টেস্ট
            </button>

            <button type="button" onclick="MerchantPanel.syncAll()" id="btnSyncAll" class="px-4 py-2 bg-gradient-to-r from-gray-800 to-gray-900 hover:from-black text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-arrows-rotate"></i> রিফ্রেশ ও সিঙ্ক
            </button>
        </div>
    </div>

    <!-- Live API Handshake Result Alert -->
    <div id="courierHandshakeAlert" class="hidden transition-all duration-300"></div>

    <!-- Merchant Portal Container: Pure Dedicated View -->
    <div id="dualMerchantGrid" class="w-full">
        <?php if ($isSteadfast): ?>
            <?php include __DIR__ . '/courier/courier_merchant_steadfast_col.php'; ?>
        <?php elseif ($isPathao): ?>
            <?php include __DIR__ . '/courier/courier_merchant_pathao_col.php'; ?>
        <?php else: ?>
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 w-full">
                <?php include __DIR__ . '/courier/courier_merchant_pathao_col.php'; ?>
                <?php include __DIR__ . '/courier/courier_merchant_steadfast_col.php'; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/courier/courier_merchant_modals.php'; ?>
