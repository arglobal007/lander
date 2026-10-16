<?php
declare(strict_types=1);

/**
 * Enterprise Courier New Dispute Modal Partial
 */
?>
<!-- Modal: New Dispute -->
<div id="newDisputeModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3 shadow-xl">
        <div class="flex items-center justify-between border-b pb-2">
            <h3 class="font-bold text-gray-900 text-sm">নতুন কুরিয়ার ডিসপিউট দায়ের</h3>
            <button onclick="closeNewDisputeModal()" class="text-gray-400 hover:text-gray-600 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="disputeForm" onsubmit="submitNewDispute(event)" class="space-y-2.5 text-xs">
            <div><label class="font-bold text-gray-700 block mb-0.5">অর্ডার নাম্বার (#AR-XXXXX)</label><input type="text" name="order_number" required placeholder="AR-10943" class="w-full p-2 border border-gray-200 rounded-lg font-mono"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="font-bold text-gray-700 block mb-0.5">কুরিয়ার</label><select name="courier_name" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50"><option value="steadfast">Steadfast</option><option value="pathao">Pathao</option><option value="redx">RedX</option></select></div>
                <div><label class="font-bold text-gray-700 block mb-0.5">ট্র্যাকিং কোড</label><input type="text" name="tracking_code" placeholder="TRK12345" class="w-full p-2 border border-gray-200 rounded-lg font-mono"></div>
            </div>
            <div><label class="font-bold text-gray-700 block mb-0.5">ডিসপিউট টাইপ</label><select name="dispute_type" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50"><option value="fake_attempt">ভুয়া অ্যাটেম্পট (রাইডার কল দেয়নি)</option><option value="damaged">ক্ষতিগ্রস্ত পার্সেল (Damaged Goods)</option><option value="lost">হারিয়ে যাওয়া পার্সেল (Lost Parcel)</option><option value="cod_shortage">COD টাকার ঘাটতি (Shortage)</option></select></div>
            <div><label class="font-bold text-gray-700 block mb-0.5">ক্লেইমকৃত টাকার পরিমাণ (৳)</label><input type="number" step="0.01" name="claim_amount" required placeholder="1250" class="w-full p-2 border border-gray-200 rounded-lg"></div>
            <div><label class="font-bold text-gray-700 block mb-0.5">বিবরণ ও প্রমাণ নোট</label><textarea name="dispute_notes" rows="2" placeholder="কাস্টমারের সাথে কথা হয়েছে, রাইডার কল না দিয়ে ক্যান্সেল করেছে..." class="w-full p-2 border border-gray-200 rounded-lg"></textarea></div>
            <button type="submit" id="disputeSubBtn" class="w-full py-2.5 font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-sm cursor-pointer">সাবমিট করুন</button>
        </form>
    </div>
</div>
