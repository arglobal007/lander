<?php
declare(strict_types=1);

/**
 * Universal Responsive Order Table Component (1:1 Admin Table Style)
 * Supports natural 2D touch-gestures (vertical scroll + horizontal swipe) on mobile.
 * Strictly < 200 lines (FAANG Modular Rule 3).
 *
 * @var array   $orders
 * @var array   $orderProducts
 * @var Closure $buildCopyItems
 * @var string  $employeeName
 */
?>
<div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200/90 dark:border-slate-800 overflow-hidden mb-6">
    <!-- Natural Touch-Scrolling Container (pan-x pan-y for full vertical page scrolling & horizontal swipe) -->
    <div class="overflow-x-auto scrollbar-thin" style="touch-action: pan-x pan-y; -webkit-overflow-scrolling: touch;">
        <table class="min-w-[960px] md:min-w-[1020px] w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                <tr>
                    <th scope="col" class="px-3.5 py-3 w-10 min-w-[40px] text-center">
                        <label for="empSelectAllOrders" class="sr-only">সব অর্ডার নির্বাচন করুন</label>
                        <input type="checkbox" id="empSelectAllOrders" name="select_all_orders" aria-label="সব অর্ডার নির্বাচন করুন" onchange="document.querySelectorAll('.order-select').forEach(c => c.checked = this.checked); if(typeof updateBulkBar==='function')updateBulkBar();" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                    </th>
                    <th scope="col" class="px-3.5 py-3 text-left min-w-[115px] whitespace-nowrap">Order</th>
                    <th scope="col" class="px-3.5 py-3 text-left min-w-[140px] whitespace-nowrap">Customer</th>
                    <th scope="col" class="px-3.5 py-3 text-left min-w-[190px]">Products</th>
                    <th scope="col" class="px-3.5 py-3 text-left min-w-[75px] whitespace-nowrap">Total</th>
                    <th scope="col" class="px-3.5 py-3 text-left min-w-[125px] whitespace-nowrap">Assigned To</th>
                    <th scope="col" class="px-3.5 py-3 text-left min-w-[105px] whitespace-nowrap">Trust</th>
                    <th scope="col" class="px-3.5 py-3 text-left min-w-[110px] whitespace-nowrap">Status</th>
                    <th scope="col" class="px-4 py-3 text-right min-w-[140px] whitespace-nowrap bg-slate-50 dark:bg-slate-800 md:sticky md:right-0 md:z-10 md:shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.06)]">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="9" class="px-4 py-12 text-center text-slate-400 dark:text-slate-500" data-i18n="no_orders_found">
                        <i class="fas fa-inbox text-3xl mb-2 block opacity-40"></i>
                        কোনো অর্ডার পাওয়া যায়নি
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <?php require __DIR__ . '/orders_desktop_table_row.php'; ?>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/orders_bulk_action_bar.php'; ?>
