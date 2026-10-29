<?php
declare(strict_types=1);

/**
 * Component: Inventory Stock & Cost Edit Modal
 * Modular component extracted from admin/inventory.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- Edit Stock Modal -->
<div id="editModal" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 w-full max-w-sm shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-3">
            <h3 class="text-sm font-bold text-slate-800">স্টক ও ক্রয়মূল্য সম্পাদনা</h3>
            <button onclick="document.getElementById('editModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p id="modalProdName" class="text-xs font-semibold text-slate-500 mb-4 truncate"></p>
        <form method="POST" class="space-y-3 text-xs">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="update_stock">
            <input type="hidden" name="product_id" id="modalProdId">
            <div>
                <label for="modalStock" class="block font-semibold text-slate-600 mb-1">বর্তমান স্টক (পিস)</label>
                <input type="number" name="stock" id="modalStock" autocomplete="off" aria-label="বর্তমান স্টক (পিস)" class="w-full p-2.5 rounded-xl border border-slate-200" required>
            </div>
            <div>
                <label for="modalBuyingPrice" class="block font-semibold text-slate-600 mb-1">পণ্য ক্রয়মূল্য (৳)</label>
                <input type="number" step="0.01" name="buying_price" id="modalBuyingPrice" autocomplete="off" aria-label="পণ্য ক্রয়মূল্য (৳)" class="w-full p-2.5 rounded-xl border border-slate-200" required>
            </div>
            <div>
                <label for="modalThreshold" class="block font-semibold text-slate-600 mb-1">লো-স্টক সতর্কতার সীমা (পিস)</label>
                <input type="number" name="threshold" id="modalThreshold" autocomplete="off" aria-label="লো-স্টক সতর্কতার সীমা (পিস)" class="w-full p-2.5 rounded-xl border border-slate-200" required>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-600 text-white font-bold hover:bg-amber-700 transition">সংরক্ষণ করুন</button>
        </form>
    </div>
</div>

<script>
function openEditModal(id, name, stock, bp, th) {
    document.getElementById('modalProdId').value = id;
    document.getElementById('modalProdName').textContent = name;
    document.getElementById('modalStock').value = stock;
    document.getElementById('modalBuyingPrice').value = bp;
    document.getElementById('modalThreshold').value = th;
    document.getElementById('editModal').classList.remove('hidden');
}
</script>
