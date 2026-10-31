<?php
declare(strict_types=1);
/**
 * Export Orders Modal Component
 * FAANG-grade streaming CSV exporter for high-volume datasets (10,000 to 50,000+ orders).
 */
$exportProductOptions = [];
$exportLandingOptions = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $curTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        $tClause = ($curTenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . $curTenantId;

        $prodStmt = $pdo->query("SELECT id, name FROM products WHERE deleted_at IS NULL AND {$tClause} ORDER BY name ASC");
        if ($prodStmt) {
            $exportProductOptions = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $lpStmt = $pdo->query("SELECT id, COALESCE(NULLIF(title, ''), filename) AS title FROM landing_pages WHERE {$tClause} ORDER BY title ASC");
        if ($lpStmt) {
            $exportLandingOptions = $lpStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {}
?>
<!-- Export Orders Modal -->
<div id="exportOrdersModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="export-modal-title" role="dialog" aria-modal="true">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" data-modal-close="exportOrdersModal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="inline-block transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:align-middle">
            <form action="export_orders.php" method="GET" id="exportOrdersForm">
                <div class="bg-white px-6 pt-6 pb-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                                <i class="fa-solid fa-file-excel"></i>
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900" id="export-modal-title">Export Orders</h3>
                                <p class="text-xs text-slate-500">Fast streaming download for Excel & Sheets</p>
                            </div>
                        </div>
                        <button type="button" class="text-slate-400 hover:text-slate-600 p-1" data-modal-close="exportOrdersModal">
                            <i class="fa-solid fa-times text-lg"></i>
                        </button>
                    </div>

                    <div class="mt-4 space-y-4">
                        <!-- Mode Selector -->
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Export Scope</span>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="border border-slate-200 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer hover:border-emerald-500 transition has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/30">
                                    <input type="radio" name="mode" value="filtered" checked class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                                    <div>
                                        <span class="block text-sm font-semibold text-slate-800">Filtered Range</span>
                                        <span class="block text-[11px] text-slate-500">By date, product, or status</span>
                                    </div>
                                </label>
                                <label class="border border-slate-200 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer hover:border-emerald-500 transition has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/30">
                                    <input type="radio" name="mode" value="all" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                                    <div>
                                        <span class="block text-sm font-semibold text-slate-800">All Orders</span>
                                        <span class="block text-[11px] text-slate-500">All records (10,000+ orders)</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Product Filter -->
                        <div>
                            <label for="exportProductSelect" class="block text-xs font-semibold text-slate-600 mb-1">Product (যেকোনো নির্দিষ্ট প্রোডাক্ট)</label>
                            <select name="product_id" id="exportProductSelect" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                                <option value="0">All Products (সকল পণ্য)</option>
                                <?php foreach ($exportProductOptions as $prod): ?>
                                    <option value="<?= (int)$prod['id'] ?>"><?= htmlspecialchars($prod['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Date Range Filters -->
                        <div class="grid grid-cols-2 gap-3" id="exportDateRangeGroup">
                            <div>
                                <label for="exportStartDate" class="block text-xs font-semibold text-slate-600 mb-1">Start Date</label>
                                <input type="date" name="start_date" id="exportStartDate" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label for="exportEndDate" class="block text-xs font-semibold text-slate-600 mb-1">End Date</label>
                                <input type="date" name="end_date" id="exportEndDate" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                            </div>
                        </div>

                        <!-- Status & Landing Page Filters -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="exportStatusSelect" class="block text-xs font-semibold text-slate-600 mb-1">Order Status</label>
                                <select name="status" id="exportStatusSelect" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                                    <option value="all">All statuses</option>
                                    <option value="new">নিউ অর্ডার (New Order)</option>
                                    <option value="processing">Processing</option>
                                    <option value="courier">Courier</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="canceled">Canceled</option>
                                    <option value="returned">Returned</option>
                                </select>
                            </div>
                            <div>
                                <label for="exportLandingSelect" class="block text-xs font-semibold text-slate-600 mb-1">Landing Page</label>
                                <select name="landing_page" id="exportLandingSelect" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                                    <option value="0">All landing pages</option>
                                    <?php foreach ($exportLandingOptions as $lp): ?>
                                        <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars($lp['title']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Info Banner -->
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs text-slate-600 flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-info text-emerald-600 mt-0.5"></i>
                            <div>
                                <p class="font-semibold text-slate-800">Memory-Optimized Direct Stream</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Formatted with UTF-8 BOM so Bengali names and addresses display with 100% clarity in Microsoft Excel.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-3 rounded-b-2xl border-t border-slate-100">
                    <button type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-white transition" data-modal-close="exportOrdersModal">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 transition">
                        <i class="fa-solid fa-download"></i> Download CSV
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
