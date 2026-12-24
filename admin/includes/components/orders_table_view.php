<?php
declare(strict_types=1);
/**
 * Orders Hub - Table View & Templates Component
 * Renders the responsive orders grid, bulk actions, pagination, and templates.
 */
?>
<div class="p-3 sm:p-6 space-y-4">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-sm font-semibold text-slate-900 flex items-center flex-wrap gap-2">
                <span id="ordersCountLabel"><?php echo number_format($ordersResult['total']); ?></span> orders
                <span class="text-slate-500 font-normal">• BDT amounts displayed</span>
                <span id="ordersLiveSyncIndicator" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/60 shadow-xs transition-opacity duration-300" title="রিয়েল-টাইম লাইভ অটো-আপডেট সক্রিয়">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span class="text-[10px]">লাইভ সিঙ্ক</span>
                </span>
            </p>
            <p class="text-xs text-slate-500" id="ordersRangeLabel">
                Showing <?php echo number_format($ordersResult['from']); ?>–<?php echo number_format($ordersResult['to']); ?>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <button type="button" class="bulk-action inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-500 disabled:opacity-50" data-bulk="status" disabled>
                <i class="fa-solid fa-arrows-rotate text-slate-400 text-xs"></i> <span>Change Status</span>
            </button>
            <button type="button" class="bulk-action inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100 px-3 py-1.5 text-xs font-bold text-indigo-700 disabled:opacity-50 transition shadow-2xs cursor-pointer" data-bulk="assign" disabled>
                <i class="fa-solid fa-user-plus text-indigo-500 text-xs"></i> <span>Assign Staff</span>
            </button>
            <button type="button" class="bulk-action inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-rose-600 disabled:opacity-50" data-bulk="delete" disabled>
                <i class="fa-solid fa-trash text-rose-400 text-xs"></i> <span>Delete</span>
            </button>
            <button type="button" class="bulk-action inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition shadow-sm" data-bulk="export">
                <i class="fa-solid fa-file-export text-slate-500 text-xs"></i> <span>Export CSV</span>
            </button>
        </div>
    </div>

    <!-- Native Mobile & Tablet Order Cards (< lg) -->
    <div id="ordersCardsContainer" class="lg:hidden space-y-3.5" aria-live="polite">
        <?php if (!empty($ordersResult['orders'])): ?>
            <?php require __DIR__ . '/orders/orders_ssr_mobile_cards.php'; ?>
        <?php else: ?>
            <div class="p-8 text-center text-xs font-semibold text-slate-400 bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
                <?= lander_t('no_orders_found', 'No orders match your filters.', 'কোনো অর্ডার পাওয়া যায়নি।') ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Desktop Data Table (>= lg) -->
    <div class="hidden lg:block overflow-x-auto rounded-2xl border border-slate-100">
        <table class="w-full divide-y divide-slate-200 text-[11px]" aria-live="polite">
            <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-1 py-2 w-7">
                        <label for="ordersSelectAll" class="sr-only">সব অর্ডার নির্বাচন করুন</label>
                        <input type="checkbox" id="ordersSelectAll" aria-label="সব অর্ডার নির্বাচন করুন" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                    </th>
                    <th scope="col" class="px-1 py-2 text-left">Order</th>
                    <th scope="col" class="px-1 py-2 text-left">Customer</th>
                    <th scope="col" class="px-1 py-2 text-left">Products</th>
                    <th scope="col" class="px-1 py-2 text-left">Total</th>
                    <th scope="col" class="px-1 py-2 text-left">Assigned</th>
                    <th scope="col" class="px-1 py-2 text-left">Trust</th>
                    <th scope="col" class="px-1 py-2 text-left">Status</th>
                    <th scope="col" class="px-1 py-2 text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="ordersTableBody" class="divide-y divide-slate-100 bg-white">
                <?php if (!empty($ordersResult['orders'])): ?>
                    <?php require __DIR__ . '/orders/orders_ssr_table_rows.php'; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="px-4 py-12 text-center text-slate-400">
                            <?= lander_t('no_orders_found', 'No orders match your filters.', 'কোনো অর্ডার পাওয়া যায়নি।') ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between text-sm text-slate-600" id="ordersPaginationBar">
        <p>
            Showing <span class="font-semibold text-slate-900" data-pagination="from"><?php echo number_format($ordersResult['from']); ?></span>
            –
            <span class="font-semibold text-slate-900" data-pagination="to"><?php echo number_format($ordersResult['to']); ?></span>
            of
            <span class="font-semibold text-slate-900" data-pagination="total"><?php echo number_format($ordersResult['total']); ?></span>
            orders.
        </p>
        <div class="flex items-center gap-2">
            <button type="button" class="pagination-btn rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold hover:border-slate-300 disabled:opacity-40" data-page-action="prev">Prev</button>
            <span class="text-xs text-slate-500">
                Page <span data-pagination="page"><?php echo (int)$ordersResult['page']; ?></span> /
                <span data-pagination="pages"><?php echo (int)$ordersResult['pages']; ?></span>
            </span>
            <button type="button" class="pagination-btn rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold hover:border-slate-300 disabled:opacity-40" data-page-action="next">Next</button>
        </div>
    </div>
</div>

<template id="orderRowTemplate">
    <tr>
        <td class="px-1 py-2 align-top">
            <label class="inline-flex items-center cursor-pointer m-0 p-0">
                <input type="checkbox" class="order-select rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" aria-label="অর্ডার নির্বাচন করুন">
                <span class="sr-only">অর্ডার নির্বাচন</span>
            </label>
        </td>
        <td class="px-1 py-2 align-top" style="max-width: 90px;">
            <div class="flex items-center gap-1 whitespace-nowrap">
                <p class="font-semibold text-slate-900" data-field="order_number"></p>
                <button type="button" class="inline-flex items-center justify-center w-4 h-4 rounded hover:bg-slate-100 text-slate-400 hover:text-indigo-600 transition cursor-pointer" data-action="copy_order" title="১-ক্লিক সম্পূর্ণ অর্ডার কপি">
                    <i class="fa-regular fa-copy text-[10px]"></i>
                </button>
            </div>
            <p class="text-[9.5px] text-slate-500 leading-tight" data-field="order_date"></p>
        </td>
        <td class="px-1 py-2 align-top">
            <div class="flex items-center flex-wrap gap-1" style="max-width: 100px;">
                <span class="font-medium text-slate-900 truncate" style="max-width: 96px;" data-field="customer_name"></span>
                <span class="hidden" data-duplicate-badge></span>
                <span class="hidden" data-wa-badge></span>
                <span class="hidden" data-return-risk-badge></span>
            </div>
            <div class="flex items-center gap-1 mt-0.5 whitespace-nowrap">
                <p class="text-[10.5px] text-slate-500 font-mono" data-field="customer_phone"></p>
                <button type="button" class="hidden text-slate-400 hover:text-orange-600 transition cursor-pointer" data-action="copy_phone" title="ফোন নম্বর কপি করুন">
                    <i class="fa-regular fa-copy text-[10px]"></i>
                </button>
                <a class="hidden inline-flex items-center text-emerald-600 hover:text-emerald-700 transition" data-wa-link target="_blank" title="হোয়াটসঅ্যাপ কনফার্মেশন লিংক পাঠান">
                    <i class="fa-brands fa-whatsapp text-[11px]"></i>
                </a>
                <a class="hidden inline-flex items-center text-rose-600 hover:text-rose-700 transition" data-emergency-wa-link target="_blank" title="🚨 জরুরি রিটার্ন রিক্স নোটিশ পাঠান">
                    <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                </a>
            </div>
        </td>
        <td class="px-1 py-2 align-top">
            <div class="flex items-start justify-between gap-1" style="max-width: 78px;">
                <p class="text-[10.5px] text-slate-700 leading-snug flex-1 line-clamp-2" data-field="product_summary"></p>
                <button type="button" class="hidden text-slate-400 hover:text-orange-600 transition cursor-pointer shrink-0 mt-0.5" data-action="copy_product" title="অর্ডারকৃত প্রোডাক্ট কপি করুন">
                    <i class="fa-regular fa-copy text-[10px]"></i>
                </button>
            </div>
        </td>
        <td class="px-1 py-2 align-top font-semibold text-slate-900 whitespace-nowrap" data-field="total_amount"></td>
        <td class="px-1 py-2 align-top" data-assign-cell>
            <div class="flex items-center gap-1 flex-wrap" style="max-width: 90px;">
                <span class="text-[10.5px] font-bold text-slate-800 truncate" style="max-width: 70px;" data-field="assigned_employees"></span>
                <button type="button" class="btn-assign-order inline-flex items-center justify-center w-4 h-4 rounded hover:bg-indigo-50 text-slate-400 hover:text-indigo-600 transition cursor-pointer shrink-0" data-action="assign" title="কর্মী অ্যাসাইন বা পরিবর্তন করুন">
                    <i class="fa-solid fa-pen-to-square text-[9px]"></i>
                </button>
            </div>
            <p class="text-[9.5px] text-slate-400 mt-0.5 truncate" style="max-width: 90px;" data-field="landing_title"></p>
        </td>
        <td class="px-1 py-2 align-top whitespace-nowrap">
            <span class="trust-badge inline-flex items-center rounded-full px-1.5 py-0.5 text-[10px] font-medium bg-slate-100 text-slate-800" data-trust-badge>
                <i class="fa-solid fa-circle-question mr-1 text-slate-400"></i> Check
            </span>
        </td>
        <td class="px-1 py-2 align-top whitespace-nowrap">
            <button type="button" class="status-pill inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-semibold" data-status></button>
        </td>
        <td class="px-1 py-2 align-middle text-right">
            <div class="flex items-center justify-end gap-1 flex-wrap ml-auto" style="max-width: 84px;">
                <button type="button" class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-indigo-300 bg-indigo-50/90 hover:bg-indigo-100 text-indigo-700 transition shadow-2xs cursor-pointer active:scale-95" data-action="copy_order" title="১-ক্লিক সম্পূর্ণ অর্ডার কপি">
                    <i class="fa-solid fa-copy text-[11px]"></i>
                </button>
                <button type="button" class="inline-flex items-center justify-center gap-1 rounded-lg border border-amber-300 bg-amber-50/80 hover:bg-amber-100 text-amber-800 w-6 h-6 2xl:w-auto 2xl:px-2 2xl:py-1 text-xs font-bold transition shadow-2xs cursor-pointer" data-action="edit" title="<?= lander_t('btn_edit_title', 'Edit Order', 'অর্ডার এডিট করুন') ?>">
                    <i class="fa-solid fa-pen-to-square text-amber-600 text-[11px]"></i> <span data-i18n="btn_edit" class="hidden 2xl:inline"><?= lander_t('btn_edit', 'Edit', 'এডিট') ?></span>
                </button>
                <button type="button" class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-indigo-600 transition shadow-2xs cursor-pointer" data-action="view" title="<?= lander_t('btn_view_title', 'View Details', 'বিস্তারিত দেখুন') ?>">
                    <i class="fa-solid fa-eye text-[11px]"></i>
                </button>
                <a class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-indigo-200 bg-indigo-50/60 hover:bg-indigo-100 text-indigo-700 transition shadow-2xs cursor-pointer" data-action="invoice" target="_blank" title="<?= lander_t('btn_invoice_title', 'Print Invoice', 'প্রিন্ট ইনভয়েস') ?>">
                    <i class="fa-solid fa-receipt text-[11px]"></i>
                </a>
                <?php if ((function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1) === 6): ?>
                <button type="button" class="inline-flex items-center justify-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 text-emerald-800 w-6 h-6 2xl:w-auto 2xl:px-2 2xl:py-1 text-xs font-bold transition shadow-2xs cursor-pointer" data-action="push_steadfast" title="Send to Steadfast">
                    <i class="fa-solid fa-truck-fast text-emerald-600 text-[11px]"></i> <span class="hidden 2xl:inline text-[11px]">SF</span>
                </button>
                <?php endif; ?>
                <button type="button" class="inline-flex items-center justify-center gap-1 rounded-lg border border-red-200 bg-red-50/70 hover:bg-red-100 text-red-700 w-6 h-6 2xl:w-auto 2xl:px-2 2xl:py-1 text-xs font-bold transition shadow-2xs cursor-pointer" data-action="push_pathao" title="Send to Pathao">
                    <i class="fa-solid fa-motorcycle text-red-600 text-[11px]"></i> <span class="hidden 2xl:inline text-[11px]">Pathao</span>
                </button>
                <button type="button" class="inline-flex items-center justify-center w-6 h-6 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition cursor-pointer" data-action="delete" title="Delete Order">
                    <i class="fa-solid fa-trash text-[11px]"></i>
                </button>
            </div>
        </td>
    </tr>
</template>

<template id="toastTemplate">
    <div class="rounded-2xl border px-4 py-3 text-sm shadow">
        <span data-toast-message></span>
    </div>
</template>

<template id="noteTemplate">
    <article class="rounded-2xl border border-slate-100 bg-slate-50 px-3 py-2">
        <p class="text-xs text-slate-500 mb-1" data-note-meta></p>
        <p class="text-sm text-slate-700" data-note-body></p>
    </article>
</template>

<?php require_once __DIR__ . '/order_assign_modal.php'; ?>

<noscript>
    <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        JavaScript is required for the Order Management Hub. Please enable it to interact with orders.
    </div>
</noscript>
