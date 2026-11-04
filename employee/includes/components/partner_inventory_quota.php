<?php
declare(strict_types=1);

/**
 * Partner Branch Inventory Quota & Restock Desk Component
 * Displays allocated regional stock and allows 1-click central restock requests.
 * Strictly < 150 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../../../includes/services/branch_inventory_service.php';

$branchId = (int)($storeInfo['branch_id'] ?? 0);
$branchInventory = ($branchId > 0) ? BranchInventoryService::getBranchInventory($pdo, $branchId, (int)($employee['tenant_id'] ?? 1)) : [];
$lowStockCount = ($branchId > 0) ? BranchInventoryService::getLowStockAlertCount($pdo, $branchId) : 0;
?>

<div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 mb-6 shadow-xs">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-gray-100 dark:border-slate-800">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-indigo-600"></i> ব্রাঞ্চ ইনভেন্টরি কোটা ও স্টক ট্র্যাকার
                <?php if ($lowStockCount > 0): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-rose-500 text-white animate-pulse">
                        <?= $lowStockCount ?> টি পণ্যে স্টক কম
                    </span>
                <?php endif; ?>
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                আপনার ব্রাঞ্চের জন্য নির্ধারিত স্টক কোটা। সেন্ট্রাল ওয়্যারহাউস থেকে রিস্টক করতে সরাসরি আবেদন পাঠান।
            </p>
        </div>
        <button type="button" onclick="document.getElementById('restockRequestModal').classList.remove('hidden')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 self-start sm:self-auto">
            <i class="fa-solid fa-plus-circle"></i> রিস্টক আবেদন পাঠান
        </button>
    </div>

    <?php if (empty($branchInventory)): ?>
        <p class="text-xs text-gray-400 text-center py-6">বর্তমানে আপনার ব্রাঞ্চের জন্য কোনো পণ্য তালিকাভুক্ত নেই।</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-slate-800 text-gray-400 uppercase text-[10px] tracking-wider">
                        <th class="py-2.5 px-3">পণ্যের নাম ও SKU</th>
                        <th class="py-2.5 px-3 font-mono">বরাদ্দকৃত কোটা</th>
                        <th class="py-2.5 px-3 font-mono">বিক্রি / ডিসপ্যাচ</th>
                        <th class="py-2.5 px-3 font-mono">অবশিষ্ট স্টক</th>
                        <th class="py-2.5 px-3 text-right">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    <?php foreach (array_slice($branchInventory, 0, 8) as $item): ?>
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3">
                                <span class="font-bold text-gray-900 dark:text-white block"><?= htmlspecialchars((string)$item['product_name']) ?></span>
                                <span class="text-[10px] font-mono text-gray-400">SKU: <?= htmlspecialchars((string)($item['sku'] ?: ('PRD-' . $item['product_id']))) ?></span>
                            </td>
                            <td class="py-3 px-3 font-mono font-bold text-gray-700 dark:text-gray-300">
                                <?= (int)$item['allocated_qty'] > 0 ? ((int)$item['allocated_qty'] . ' পিস') : '<span class="text-gray-400">সেন্ট্রাল পুল</span>' ?>
                            </td>
                            <td class="py-3 px-3 font-mono text-gray-500">
                                <?= (int)$item['sold_qty'] ?> পিস
                            </td>
                            <td class="py-3 px-3 font-mono font-black text-sm <?= (int)$item['available_quota'] <= 5 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' ?>">
                                <?= (int)$item['allocated_qty'] > 0 ? ((int)$item['available_quota'] . ' পিস') : ((int)$item['central_stock'] . ' পিস (মেইন)') ?>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <?php if (!empty($item['is_low_stock'])): ?>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-black bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300">
                                        ⚠️ স্টক শেষপ্রান্তে
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300">
                                        পর্যাপ্ত
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Restock Request Modal -->
<div id="restockRequestModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-gray-200 dark:border-slate-800 text-gray-900 dark:text-white">
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100 dark:border-slate-800">
            <h4 class="text-sm font-black flex items-center gap-2">
                <i class="fa-solid fa-boxes-packing text-indigo-600"></i> সেন্ট্রাল রিস্টক আবেদন
            </h4>
            <button type="button" onclick="document.getElementById('restockRequestModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="partner_pnl.php" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
            <input type="hidden" name="action" value="request_restock">
            <div>
                <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">পণ্য নির্বাচন করুন</label>
                <select name="product_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-900 dark:text-white font-bold outline-none">
                    <?php foreach ($branchInventory as $p): ?>
                        <option value="<?= (int)$p['product_id'] ?>"><?= htmlspecialchars((string)$p['product_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">প্রয়োজনীয় সংখ্যা (পিস)</label>
                <input type="number" name="quantity" min="5" max="500" value="20" required class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-900 dark:text-white font-mono font-bold outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">নোট / চাহিদা বিবরণ (ঐচ্ছিক)</label>
                <input type="text" name="notes" placeholder="যেমন: আগামী সপ্তাহের পিক সিজন চাহিদা" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-900 dark:text-white outline-none">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button type="button" onclick="document.getElementById('restockRequestModal').classList.add('hidden')" class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-gray-500 hover:bg-gray-100 dark:hover:bg-slate-800">বাতিল</button>
                <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs">আবেদন পাঠান</button>
            </div>
        </form>
    </div>
</div>
