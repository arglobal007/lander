<?php
declare(strict_types=1);

/**
 * Enterprise Courier New Dispute Modal Partial
 */
?>
<?php $isDisputePathaoOnly = ((function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1) !== 6); ?>
<!-- Modal: New Dispute -->
<div id="newDisputeModal" onclick="if(event.target===this) closeNewDisputeModal();" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4" onkeydown="if(event.key==='Escape') closeNewDisputeModal();">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3 shadow-xl">
        <div class="flex items-center justify-between border-b pb-2">
            <h3 class="font-bold text-gray-900 text-sm">নতুন কুরিয়ার ডিসপিউট দায়ের</h3>
            <button type="button" onclick="closeNewDisputeModal()" class="text-gray-400 hover:text-gray-600 cursor-pointer" aria-label="মোডাল বন্ধ করুন"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="disputeForm" onsubmit="submitNewDispute(event)" class="space-y-2.5 text-xs">
            <div>
                <label for="disputeOrderNumber" class="font-bold text-gray-700 block mb-0.5">অর্ডার নাম্বার (#AR-XXXXX)</label>
                <input type="text" id="disputeOrderNumber" name="order_number" autocomplete="off" aria-label="অর্ডার নাম্বার" required placeholder="AR-10943" class="w-full p-2 border border-gray-200 rounded-lg font-mono">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="disputeCourierName" class="font-bold text-gray-700 block mb-0.5">কুরিয়ার</label>
                    <select id="disputeCourierName" name="courier_name" aria-label="কুরিয়ার" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50">
                        <?php if (!$isDisputePathaoOnly): ?>
                        <option value="steadfast">Steadfast</option>
                        <?php endif; ?>
                        <option value="pathao" selected>Pathao</option>
                        <?php if (!$isDisputePathaoOnly): ?>
                        <option value="redx">RedX</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div>
                    <label for="disputeTrackingCode" class="font-bold text-gray-700 block mb-0.5">ট্র্যাকিং কোড</label>
                    <input type="text" id="disputeTrackingCode" name="tracking_code" autocomplete="off" aria-label="ট্র্যাকিং কোড" placeholder="TRK12345" class="w-full p-2 border border-gray-200 rounded-lg font-mono">
                </div>
            </div>
            <div>
                <label for="disputeType" class="font-bold text-gray-700 block mb-0.5">ডিসপিউট টাইপ</label>
                <select id="disputeType" name="dispute_type" aria-label="ডিসপিউট টাইপ" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50">
                    <option value="fake_attempt">ভুয়া অ্যাটেম্পট (রাইডার কল দেয়নি)</option>
                    <option value="damaged">ক্ষতিগ্রস্ত পার্সেল (Damaged Goods)</option>
                    <option value="lost">হারিয়ে যাওয়া পার্সেল (Lost Parcel)</option>
                    <option value="cod_shortage">COD টাকার ঘাটতি (Shortage)</option>
                </select>
            </div>
            <div>
                <label for="disputeClaimAmount" class="font-bold text-gray-700 block mb-0.5">ক্লেইমকৃত টাকার পরিমাণ (৳)</label>
                <input type="number" step="0.01" id="disputeClaimAmount" name="claim_amount" autocomplete="off" aria-label="ক্লেইমকৃত টাকার পরিমাণ" required placeholder="1250" class="w-full p-2 border border-gray-200 rounded-lg">
            </div>
            <div>
                <label for="disputeNotes" class="font-bold text-gray-700 block mb-0.5">বিবরণ ও প্রমাণ নোট</label>
                <textarea id="disputeNotes" name="dispute_notes" aria-label="বিবরণ ও প্রমাণ নোট" rows="2" placeholder="কাস্টমারের সাথে কথা হয়েছে, রাইডার কল না দিয়ে ক্যান্সেল করেছে..." class="w-full p-2 border border-gray-200 rounded-lg"></textarea>
            </div>
            <button type="submit" id="disputeSubBtn" class="w-full py-2.5 font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-sm cursor-pointer">সাবমিট করুন</button>
        </form>
    </div>
</div>
<script>
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const m = document.getElementById('newDisputeModal');
        if (m && !m.classList.contains('hidden') && typeof closeNewDisputeModal === 'function') {
            closeNewDisputeModal();
        }
    }
});
</script>
