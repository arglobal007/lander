<?php
declare(strict_types=1);

/**
 * courier_remittance_modal.php - Modal Component for Remittance Ingestion & Audit
 * Strict Line Limit: < 120 lines (Global Rule 3).
 *
 * @version 2.0.0
 */
?>
<div id="newRemitModal" onclick="if(event.target===this) closeNewRemitModal();" onkeydown="if(event.key==='Escape') closeNewRemitModal();" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 space-y-3 shadow-2xl my-8">
        <div class="flex items-center justify-between border-b border-orange-100 pb-3">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-file-invoice-dollar text-orange-600"></i> নতুন রেমিট্যান্স পেআউট এন্ট্রি ও অডিট
            </h3>
            <button type="button" onclick="closeNewRemitModal()" class="text-slate-400 hover:text-orange-600 text-sm cursor-pointer" aria-label="মোডাল বন্ধ করুন"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="remitForm" onsubmit="submitNewRemit(event)" class="space-y-3 text-xs">
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="modalCourierName" class="font-bold text-gray-700 block mb-1">কুরিয়ার</label>
                    <select id="modalCourierName" name="courier_name" aria-label="কুরিয়ার" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50 focus:ring-1 focus:ring-emerald-500">
                        <?php if (empty($isRemitPathaoOnly)): ?>
                        <option value="steadfast">Steadfast</option>
                        <?php endif; ?>
                        <option value="pathao" selected>Pathao</option>
                        <?php if (empty($isRemitPathaoOnly)): ?>
                        <option value="redx">RedX</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div>
                    <label for="modalRemittanceNumber" class="font-bold text-gray-700 block mb-1">ইনভয়েস / পেআউট নং</label>
                    <input type="text" id="modalRemittanceNumber" name="remittance_number" autocomplete="off" aria-label="ইনভয়েস বা পেআউট নং" required placeholder="<?= !empty($isRemitPathaoOnly) ? 'PT-INV-8891' : 'SF-INV-8891' ?>" class="w-full p-2 border border-gray-200 rounded-lg font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="modalDisbursementDate" class="font-bold text-gray-700 block mb-1">পেআউট তারিখ</label>
                    <input type="date" id="modalDisbursementDate" name="disbursement_date" aria-label="পেআউট তারিখ" value="<?= date('Y-m-d') ?>" class="w-full p-2 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label for="modalBankAccount" class="font-bold text-gray-700 block mb-1">ব্যাংক অ্যাকাউন্ট</label>
                    <input type="text" id="modalBankAccount" name="bank_account" autocomplete="off" aria-label="ব্যাংক অ্যাকাউন্ট" value="City Bank (A/C: 1102)" class="w-full p-2 border border-gray-200 rounded-lg">
                </div>
            </div>

            <!-- Consignment IDs & Live Audit Preview -->
            <div class="bg-orange-50/50 p-2.5 rounded-xl border border-orange-200 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="modalConsignmentIds" class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-barcode text-orange-500"></i> কনসাইনমেন্ট আইডি (ঐচ্ছিক)
                    </label>
                    <button type="button" onclick="previewBatchAudit()" id="auditPreviewBtn" class="px-2.5 py-1 text-[11px] font-bold text-white bg-orange-600 hover:bg-orange-700 rounded-lg shadow-sm transition whitespace-nowrap cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass-dollar"></i> অডিট প্রিভিউ
                    </button>
                </div>
                <textarea id="modalConsignmentIds" name="consignment_ids" aria-label="কনসাইনমেন্ট ট্র্যাকিং আইডি সমূহ" rows="2" placeholder="কমা বা নতুন লাইনে কনসাইনমেন্ট আইডি দিন (যেমন: CID-101, CID-102)" class="w-full p-2 border border-gray-200 rounded-lg font-mono text-[11px]"></textarea>
                <div id="auditPreviewResult" class="hidden p-2 rounded-lg text-[11px] space-y-1"></div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="inGross" class="font-bold text-gray-700 block mb-1">মোট সংগৃহীত COD (৳)</label>
                    <input type="number" step="0.01" id="inGross" name="gross_cod_collected" autocomplete="off" aria-label="মোট সংগৃহীত COD" oninput="calcNet()" required placeholder="15000" class="w-full p-2 border border-gray-200 rounded-lg font-bold">
                </div>
                <div>
                    <label for="inParcelCount" class="font-bold text-gray-700 block mb-1">মোট পার্সেল সংখ্যা</label>
                    <input type="number" id="inParcelCount" name="total_orders_count" autocomplete="off" aria-label="মোট পার্সেল সংখ্যা" value="10" class="w-full p-2 border border-gray-200 rounded-lg">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="inDelFee" class="font-bold text-gray-700 block mb-1">ডেলিভারি ফি কর্তন (৳)</label>
                    <input type="number" step="0.01" id="inDelFee" name="delivery_fee_deducted" autocomplete="off" aria-label="ডেলিভারি ফি কর্তন" oninput="calcNet()" required placeholder="1200" class="w-full p-2 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label for="inCodFee" class="font-bold text-gray-700 block mb-1">COD ফি কর্তন (৳)</label>
                    <input type="number" step="0.01" id="inCodFee" name="cod_fee_deducted" autocomplete="off" aria-label="COD ফি কর্তন" oninput="calcNet()" value="150" class="w-full p-2 border border-gray-200 rounded-lg">
                </div>
            </div>
            <div>
                <label for="inNet" class="font-bold text-gray-700 block mb-1">নেট ব্যাংক জমা (৳)</label>
                <input type="number" step="0.01" id="inNet" name="net_bank_disbursed" autocomplete="off" aria-label="নেট ব্যাংক জমা" required placeholder="13650" class="w-full p-2 border border-gray-200 rounded-lg font-bold text-emerald-600 bg-emerald-50/50">
            </div>
            <div>
                <label for="modalRemitNotes" class="font-bold text-gray-700 block mb-1">মন্তব্য / নোট (ঐচ্ছিক)</label>
                <input type="text" id="modalRemitNotes" name="notes" autocomplete="off" aria-label="মন্তব্য বা নোট" placeholder="রেমিট্যান্স সংক্রান্ত বিশেষ বিবরণ" class="w-full p-2 border border-gray-200 rounded-lg">
            </div>
            <button type="submit" id="remitSubBtn" class="w-full py-2.5 font-bold text-white bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 rounded-xl shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-check-circle"></i> সংরক্ষণ ও রিকনসাইল করুন
            </button>
        </form>
    </div>
</div>
