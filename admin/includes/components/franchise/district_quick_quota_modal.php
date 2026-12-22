<?php
/**
 * District Branch Quick Quota Allocation Modal
 * Phase 578 - Enterprise National Branch Inventory Radar
 *
 * @var array $panopticon
 * @var array $activeProducts
 */
?>
<div id="quickQuotaModal" onclick="if(event.target===this)closeQuickQuotaModal()" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
                <div>
                    <h3 class="text-sm font-black text-slate-900">দ্রুত স্টক কোটা বরাদ্দ (Quick Quota)</h3>
                    <p class="text-[11px] text-slate-500">সেন্ট্রাল স্টক থেকে সরাসরি জেলা ব্রাঞ্চে কোটা দিন</p>
                </div>
            </div>
            <button type="button" aria-label="বন্ধ করুন" onclick="closeQuickQuotaModal()" class="w-8 h-8 rounded-xl hover:bg-slate-200 text-slate-400 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                &times;
            </button>
        </div>

        <form method="POST" class="p-5 space-y-4">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="quick_allocate_stock">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">জেলা ব্রাঞ্চ নির্বাচন করুন *</label>
                <select name="branch_id" id="quickQuotaBranchSelect" required class="w-full text-xs font-medium rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 p-2.5 bg-slate-50">
                    <option value="">ব্রাঞ্চ নির্বাচন করুন...</option>
                    <?php foreach ($panopticon as $d): ?>
                        <option value="<?= (int)$d['branch_id'] ?>">
                            <?= htmlspecialchars((string)$d['district_name']) ?> (<?= htmlspecialchars((string)($d['partner_name'] ?: 'পার্টনার নেই')) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">পণ্য নির্বাচন করুন *</label>
                <select name="product_id" required class="w-full text-xs font-medium rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 p-2.5 bg-slate-50">
                    <option value="">পণ্য বেছে নিন...</option>
                    <?php foreach ($activeProducts as $pr): ?>
                        <option value="<?= (int)$pr['id'] ?>">
                            <?= htmlspecialchars((string)$pr['name']) ?> (স্টক: <?= (int)$pr['stock_quantity'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">বরাদ্দকৃত কোয়ান্টিটি (পিস) *</label>
                <input type="number" name="quantity" min="1" max="1000" value="20" required class="w-full text-xs font-mono font-bold rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 p-2.5 bg-slate-50">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">নোট (ঐচ্ছিক)</label>
                <input type="text" name="notes" placeholder="উদা: শীতকালীন অতিরিক্ত চাহিদা" class="w-full text-xs rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 p-2.5 bg-slate-50">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeQuickQuotaModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
                    বাতিল
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-check"></i> কোটা বরাদ্দ নিশ্চিত করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openQuickQuotaModal(branchId = null) {
    const modal = document.getElementById('quickQuotaModal');
    if (!modal) return;
    if (branchId) {
        const select = document.getElementById('quickQuotaBranchSelect');
        if (select) select.value = branchId;
    }
    modal.classList.remove('hidden');
}
function closeQuickQuotaModal() {
    const modal = document.getElementById('quickQuotaModal');
    if (modal) modal.classList.add('hidden');
}
</script>
