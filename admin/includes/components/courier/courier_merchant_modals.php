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

<!-- Modal 3: Quick Direct Parcel Booking -->
<div id="modalCreateParcel" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-box-open text-[#EA0029]"></i> নতুন পার্সেল বুকিং (Instant Dispatch)
            </h3>
            <button type="button" onclick="MerchantPanel.closeCreateParcelModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); MerchantPanel.submitCreateParcel();" class="mt-4 space-y-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">কুরিয়ার নির্বাচন</label>
                    <select id="cpProviderSelect" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl font-bold bg-gray-50 focus:bg-white focus:border-[#EA0029]">
                        <option value="pathao">Pathao Courier</option>
                        <option value="steadfast">Steadfast Courier</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">পিকআপ স্টোর</label>
                    <select id="cpStoreSelect" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl font-bold bg-gray-50 focus:bg-white focus:border-[#EA0029]">
                        <option value="">ডিফল্ট স্টোর</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">গ্রাহকের নাম <span class="text-rose-500">*</span></label>
                    <input type="text" id="cpCustomerName" required placeholder="যেমন: মো: আরিফুল ইসলাম" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl focus:border-[#EA0029] focus:outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">মোবাইল নম্বর <span class="text-rose-500">*</span></label>
                    <input type="tel" id="cpCustomerPhone" required placeholder="017XXXXXXXX" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl focus:border-[#EA0029] focus:outline-hidden font-mono">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">সম্পূর্ণ ডেলিভারি ঠিকানা <span class="text-rose-500">*</span></label>
                <textarea id="cpCustomerAddress" required rows="2" placeholder="বাড়ি নং, রোড নং, এলাকা/গ্রাম, থানা ও জেলা..." class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl focus:border-[#EA0029] focus:outline-hidden"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">COD মূল্য (টাকা) <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-xs text-gray-400 font-bold">৳</span>
                        <input type="number" id="cpCodAmount" required min="0" placeholder="650" class="w-full pl-7 pr-3 py-2 text-xs border border-gray-300 rounded-xl focus:border-[#EA0029] focus:outline-hidden font-mono font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">ওজন (কেজি)</label>
                    <select id="cpItemWeight" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl font-bold bg-white focus:border-[#EA0029]">
                        <option value="0.5">0.5 kg (সাধারণ)</option>
                        <option value="1.0">1.0 kg</option>
                        <option value="2.0">2.0 kg</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">পণ্যের বিবরণ / বিশেষ নোট (ঐচ্ছিক)</label>
                <input type="text" id="cpItemNote" placeholder="যেমন: ৩ পিস প্যান্ট সিস্টেম / ডেলিভারির আগে কল করবেন" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-xl focus:border-[#EA0029] focus:outline-hidden">
            </div>
            <div class="pt-3 flex items-center justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="MerchantPanel.closeCreateParcelModal()" class="px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 rounded-xl transition">বাতিল</button>
                <button type="submit" id="btnSubmitCreateParcel" class="px-5 py-2 bg-[#EA0029] hover:bg-[#c90023] text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-1.5">
                    <i class="fa-solid fa-paper-plane"></i> কনফার্ম ও বুক করুন
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 4: Shipping Label / Sticker Print Preview -->
<div id="modalPrintSticker" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-gray-200">
        <div class="flex items-center justify-between pb-2.5 border-b border-gray-100">
            <h3 class="text-sm font-black text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-print text-[#EA0029]"></i> শিপিং স্টিকার (Thermal Label)
            </h3>
            <button type="button" onclick="MerchantPanel.closePrintModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div id="printStickerArea" class="mt-3.5 p-4 border-2 border-dashed border-gray-300 rounded-xl bg-white text-gray-900 text-xs font-sans">
            <!-- Dynamic sticker content injected by JS -->
        </div>
        <div class="mt-4 flex items-center justify-end gap-2">
            <button type="button" onclick="MerchantPanel.closePrintModal()" class="px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 rounded-xl">বন্ধ করুন</button>
            <button type="button" onclick="MerchantPanel.triggerPrint()" class="px-4 py-2 bg-[#EA0029] hover:bg-[#c90023] text-white text-xs font-bold rounded-xl shadow-md flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i> সরাসরি প্রিন্ট
            </button>
        </div>
    </div>
</div>
