<?php
declare(strict_types=1);

/**
 * Component: Steadfast Courier Official Merchant Column Clone
 * Extracted from courier_merchant_view.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- SIDE 1: STEADFAST COURIER OFFICIAL CLONE -->
<div class="space-y-4" id="colSteadfast">
    <div class="bg-white rounded-2xl border-2 border-emerald-200/80 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-800 to-teal-900 text-white p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-xl font-bold">
                    <i class="fa-solid fa-truck-moving text-emerald-400"></i>
                </div>
                <div>
                    <div class="text-sm font-black flex items-center gap-2">
                        Steadfast Merchant Portal <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/30 text-emerald-300 font-bold">LIVE API</span>
                    </div>
                    <div class="text-[11px] text-emerald-200">মোট ব্যাংক পেআউট: <span class="font-bold text-white" id="sfTotalPaidOutDisplay">৳0</span></div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-[10px] uppercase tracking-wider text-emerald-300 font-bold">ওয়ালেট ব্যালেন্স</div>
                <div class="text-xl font-black text-white" id="sfLiveBalanceDisplay">৳0.00</div>
            </div>
        </div>

        <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-2.5 bg-emerald-50/30 border-b border-gray-100">
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">লাইফটাইম ইনকাম</div><div class="text-base font-black text-emerald-700 mt-0.5" id="sfLifetimeIncome">৳0.00</div></div>
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">হোল্ডিং টাকা</div><div class="text-base font-black text-amber-600 mt-0.5" id="sfHoldingCod">৳0.00</div></div>
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">হোল্ডিং হার</div><div class="text-base font-black text-purple-700 mt-0.5" id="sfHoldingPercent">0%</div></div>
            <div class="bg-white p-3 rounded-xl border border-emerald-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">সাকসেস রেট</div><div class="text-base font-black text-blue-700 mt-0.5" id="sfSuccessRate">0%</div></div>
        </div>

        <div class="p-3 border-b border-gray-100 flex items-center gap-2 bg-gray-50/50">
            <button type="button" onclick="MerchantPanel.switchSfSubTab('consignments')" id="sfSubTabBtnParcels" class="px-3 py-1 rounded-lg text-xs font-bold bg-white text-emerald-800 shadow-xs border border-emerald-200">
                📦 পার্সেল হিস্ট্রি (<span id="sfTotalRows">0</span>)
            </button>
            <button type="button" onclick="MerchantPanel.switchSfSubTab('payments')" id="sfSubTabBtnPayments" class="px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900">
                🏦 ব্যাংক পেআউট লেনদেন (<span id="sfPaymentRows">0</span>)
            </button>
        </div>

        <div class="p-3" id="sfPanelConsignments">
            <div class="overflow-x-auto max-h-80 border border-gray-100 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600 font-bold sticky top-0">
                        <tr><th class="p-2.5">অর্ডার / গ্রাহক</th><th class="p-2.5">CID</th><th class="p-2.5 text-right">COD</th><th class="p-2.5 text-center">স্ট্যাটাস</th></tr>
                    </thead>
                    <tbody id="sfConsignmentsBody" class="divide-y divide-gray-100 bg-white">
                        <tr><td colspan="4" class="p-4 text-center text-gray-400">লোড হচ্ছে...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-3 hidden" id="sfPanelPayments">
            <div class="overflow-x-auto max-h-80 border border-gray-100 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600 font-bold sticky top-0">
                        <tr><th class="p-2.5">পেমেন্ট আইডি</th><th class="p-2.5 text-right">নেট পেইড</th><th class="p-2.5 text-center">মাধ্যম</th><th class="p-2.5 text-right">তারিখ</th></tr>
                    </thead>
                    <tbody id="sfPaymentsBody" class="divide-y divide-gray-100 bg-white">
                        <tr><td colspan="4" class="p-4 text-center text-gray-400">লোড হচ্ছে...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
