<?php
declare(strict_types=1);

/**
 * Component: Supplier Purchase Orders Tab View
 * Modular component extracted from admin/suppliers.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

if (!isset($suppliers) || !isset($productsList) || !isset($recentPurchases)) {
    return;
}
?>
<div class="space-y-4">
    <!-- New Purchase Form -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
        <h2 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-cart-flatbed text-orange-600"></i> নতুন পারচেজ চালান এন্ট্রি (স্টক স্বয়ংক্রিয়ভাবে বৃদ্ধি পাবে)
        </h2>
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="add_purchase">
            <div class="sm:col-span-2">
                <label for="poSupplierId" class="block text-[11px] font-semibold text-slate-600 mb-1">সাপ্লায়ার বাছাই করুন</label>
                <select name="supplier_id" id="poSupplierId" required aria-label="সাপ্লায়ার বাছাই করুন" class="w-full text-xs font-semibold px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none">
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['company_name'] ?: $s['phone']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="poProdId" class="block text-[11px] font-semibold text-slate-600 mb-1">পণ্য (Product)</label>
                <select name="product_id" id="poProdId" onchange="syncProdName(this)" aria-label="পণ্য বাছাই করুন" class="w-full text-xs font-semibold px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none">
                    <option value="0" data-name="">ম্যানুয়াল নাম লিখুন</option>
                    <?php foreach ($productsList as $p): ?>
                        <option value="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>" data-cost="<?= $p['buying_price'] ?>"><?= htmlspecialchars($p['name']) ?> (স্টক: <?= $p['stock'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div id="poManualNameWrap" class="mt-2">
                    <input type="text" name="product_name" id="poProdName" value="" placeholder="ম্যানুয়াল পণ্যের নাম লিখুন..." autocomplete="off" aria-label="ম্যানুয়াল পণ্যের নাম" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200 bg-white">
                </div>
            </div>
            <div><label for="poQuantity" class="block text-[11px] font-semibold text-slate-600 mb-1">পরিমাণ</label><input type="number" id="poQuantity" name="quantity" value="10" min="1" required autocomplete="off" aria-label="পরিমাণ" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label for="poCost" class="block text-[11px] font-semibold text-slate-600 mb-1">দর (৳)</label><input type="number" step="0.01" name="unit_cost" id="poCost" value="100" min="0" required autocomplete="off" aria-label="দর" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label for="poPaymentStatus" class="block text-[11px] font-semibold text-slate-600 mb-1">পেমেন্ট</label><select name="payment_status" id="poPaymentStatus" aria-label="পেমেন্ট স্ট্যাটাস" class="w-full text-xs font-semibold px-3 py-2 rounded-xl border border-slate-200"><option value="paid">পরিশোধিত</option><option value="due">বাকি</option><option value="partial">আংশিক</option></select></div>
            <div><label for="poPurchaseDate" class="block text-[11px] font-semibold text-slate-600 mb-1">তারিখ</label><input type="date" name="purchase_date" id="poPurchaseDate" value="<?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d') ?>" autocomplete="off" aria-label="চালানের তারিখ" class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200"></div>
            <div class="sm:col-span-4 flex items-end">
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs shadow-sm transition">
                    <i class="fa-solid fa-plus-circle mr-1"></i> চালান রেকর্ড ও স্টকে যোগ করুন
                </button>
            </div>
        </form>
    </div>

    <!-- Recent Purchases Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100"><h3 class="text-xs font-bold text-slate-800 uppercase">সাম্প্রতিক মালামাল ক্রয়ের ইতিহাস</h3></div>
        <!-- Mobile & Tablet Cards (< lg) -->
        <div class="block lg:hidden p-4 space-y-2.5">
            <?php if (!empty($recentPurchases)): foreach ($recentPurchases as $rp): ?>
                <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-1.5 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><p class="font-bold text-slate-900 truncate"><?= htmlspecialchars($rp['product_name']) ?></p><p class="text-[11px] text-slate-500"><?= htmlspecialchars($rp['supplier_name'] ?? 'N/A') ?> • <?= htmlspecialchars($rp['purchase_date']) ?></p></div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 <?= $rp['payment_status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= strtoupper($rp['payment_status']) ?></span>
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-slate-100 font-mono text-[11px]">
                        <span>+<?= $rp['quantity'] ?> পিস × ৳<?= number_format((float)$rp['unit_cost'], 2) ?></span>
                        <strong class="text-emerald-600">৳ <?= number_format((float)$rp['total_amount'], 2) ?></strong>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="py-8 text-center text-slate-400">কোনো পারচেজ চালান পাওয়া যায়নি।</div>
            <?php endif; ?>
        </div>
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr><th class="py-3 px-4">তারিখ</th><th class="py-3 px-4">সাপ্লায়ার</th><th class="py-3 px-4">পণ্যের নাম</th><th class="py-3 px-3 text-center">পরিমাণ</th><th class="py-3 px-3 text-right">দর (৳)</th><th class="py-3 px-3 text-right">মোট টাকা</th><th class="py-3 px-4 text-center">পেমেন্ট</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!empty($recentPurchases)): ?>
                        <?php foreach ($recentPurchases as $rp): ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 text-slate-500"><?= htmlspecialchars($rp['purchase_date']) ?></td>
                            <td class="py-3 px-4 font-bold text-slate-800"><?= htmlspecialchars($rp['supplier_name'] ?? 'N/A') ?></td>
                            <td class="py-3 px-4 text-slate-700"><?= htmlspecialchars($rp['product_name']) ?></td>
                            <td class="py-3 px-3 text-center font-bold text-slate-900">+<?= $rp['quantity'] ?> পিস</td>
                            <td class="py-3 px-3 text-right text-slate-600">৳ <?= number_format((float)$rp['unit_cost'], 2) ?></td>
                            <td class="py-3 px-3 text-right font-bold text-emerald-600">৳ <?= number_format((float)$rp['total_amount'], 2) ?></td>
                            <td class="py-3 px-4 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $rp['payment_status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= strtoupper($rp['payment_status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">কোনো পারচেজ চালান পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
