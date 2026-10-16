<?php
declare(strict_types=1);

/**
 * Component: Courier Merchant Modals (Import Consignments & Live Tracking)
 * Extracted from courier_merchant_view.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- Modal 1: Import Consignment -->
<div id="modalImportPathao" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-200">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-file-import text-[#EA0029]"></i> পুরাতন পাঠাও পার্সেল সিঙ্ক
            </h3>
            <button type="button" onclick="MerchantPanel.closeImportModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <p class="text-xs text-gray-500 mt-2">আপনার পাঠাও মার্চেন্ট অ্যাপ থেকে এক বা একাধিক কনসাইনমেন্ট আইডি (যেমন: PT-6028194) এখানে পেস্ট করুন। সিস্টেম সাথে সাথে লাইভ এপিআই দিয়ে সব ডাটা সিঙ্ক করে নেবে।</p>
        <div class="mt-4 space-y-3">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">কনসাইনমেন্ট আইডি (এক বা একাধিক, কমা বা নতুন লাইনে)</label>
                <textarea id="importCidInput" rows="3" placeholder="উদাহরণ:&#10;PT-6028194&#10;DM141026MD2N6L" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl focus:border-[#EA0029] focus:outline-hidden font-mono"></textarea>
            </div>
        </div>
        <div class="mt-5 flex items-center justify-end gap-2">
            <button type="button" onclick="MerchantPanel.closeImportModal()" class="px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 rounded-xl">বাতিল</button>
            <button type="button" onclick="MerchantPanel.submitImport()" id="btnSubmitImport" class="px-4 py-2 bg-[#EA0029] hover:bg-[#c90023] text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-cloud-arrow-down mr-1"></i> সিঙ্ক ও যোগ করুন
            </button>
        </div>
    </div>
</div>

<!-- Modal 2: Live Tracking Drawer -->
<div id="modalTrackPathao" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-200">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-location-dot text-[#EA0029]"></i> পাঠাও লাইভ ট্র্যাকিং টাইমলাইন
            </h3>
            <button type="button" onclick="MerchantPanel.closeTrackModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="mt-4" id="trackModalContent">
            <div class="p-6 text-center text-gray-400">ট্র্যাকিং লোড হচ্ছে...</div>
        </div>
    </div>
</div>
