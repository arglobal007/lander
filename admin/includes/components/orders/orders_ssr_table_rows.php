<?php
declare(strict_types=1);

/**
 * Orders Hub - Server-Side Rendered (SSR) Table Rows
 * Renders the initial 20 orders in zero milliseconds so the table is never blank.
 *
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 160 lines).
 * @package Khajurabazar Admin
 * @version 3.791.0
 */

if (!isset($ordersResult) || empty($ordersResult['orders'])) {
    return;
}

$statusMap = $options['statuses'] ?? [];

foreach ($ordersResult['orders'] as $order):
    $orderId = (int)($order['id'] ?? 0);
    $orderNumber = htmlspecialchars((string)($order['order_number'] ?? ('Order #' . $orderId)));
    $orderDate = htmlspecialchars((string)($order['order_date'] ?? '—'));
    $customerName = htmlspecialchars((string)($order['customer_name'] ?? 'Unknown'));
    $customerPhone = htmlspecialchars((string)($order['customer_phone'] ?? '—'));
    $rawPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
    $productSummary = htmlspecialchars((string)($order['product_summary'] ?? 'No items recorded'));
    $totalAmount = htmlspecialchars((string)($order['total_amount'] ?? '৳ 0.00'));
    $landingTitle = htmlspecialchars((!empty($order['landing_title']) && $order['landing_title'] !== 'Landing Page') ? $order['landing_title'] : 'Storefront Order');
    $assignedEmp = trim((string)($order['assigned_employees'] ?? ''));
    $statusKey = strtolower((string)($order['status'] ?? 'new'));
    $statusMeta = $statusMap[$statusKey] ?? $statusMap['new'] ?? ['label' => ucfirst($statusKey), 'badge' => 'bg-amber-100 text-amber-800 border-amber-300'];
    $isCourierLocked = !empty($order['consignment_id']) && in_array($statusKey, ['courier', 'shipped', 'assigned_for_delivery', 'delivered', 'returned', 'return_received'], true);
    $copyText = trim((string)($order['copy_text'] ?? "{$order['customer_name']}\n{$order['customer_phone']}\n" . ($order['clean_address'] ?? $order['shipping_address'] ?? $order['address'] ?? '') . "\n{$order['product_summary']}\nCOD: {$order['total_amount']}"));
?>
    <tr data-order-id="<?= $orderId ?>" data-order-label="<?= $orderNumber ?>" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" class="hover:bg-slate-50/80 transition-colors">
        <td class="px-1 py-2 align-top">
            <label class="inline-flex items-center cursor-pointer m-0 p-0">
                <input type="checkbox" class="order-select rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" value="<?= $orderId ?>" aria-label="অর্ডার #<?= $orderId ?> নির্বাচন করুন">
                <span class="sr-only">অর্ডার নির্বাচন</span>
            </label>
        </td>
        <td class="px-1 py-2 align-top whitespace-nowrap">
            <div class="flex items-center gap-1">
                <p class="font-semibold text-slate-900 text-[10.5px]" data-field="order_number"><?= $orderNumber ?></p>
                <button type="button" class="inline-flex items-center justify-center w-4 h-4 rounded hover:bg-slate-100 text-slate-400 hover:text-indigo-600 transition cursor-pointer" data-action="copy_order" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" onclick="event.stopPropagation(); window.copyToClipboard ? window.copyToClipboard(this.dataset.copy || this.closest('[data-copy]').dataset.copy, this, event) : navigator.clipboard.writeText(this.dataset.copy || this.closest('[data-copy]').dataset.copy);" title="১-ক্লিক সম্পূর্ণ অর্ডার কপি">
                    <i class="fa-regular fa-copy text-[10px]"></i>
                </button>
            </div>
            <p class="text-[9.5px] text-slate-500" data-field="order_date"><?= $orderDate ?></p>
        </td>
        <td class="px-1 py-2 align-top">
            <div class="flex items-center flex-wrap gap-1" style="max-width: 92px;">
                <span class="font-medium text-slate-900 truncate text-[10.5px]" style="max-width: 88px;" data-field="customer_name"><?= $customerName ?></span>
                <?php if (!empty($order['is_exchange']) || stripos((string)($order['shipping_address'] ?? ''), 'এক্সচেঞ্জ') !== false): ?>
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-purple-100 text-purple-900 border border-purple-300 shadow-2xs" title="<?= htmlspecialchars((string)($order['exchange_note'] ?? 'এক্সচেঞ্জ পার্সেল: আগের পণ্য ফেরত নিন')) ?>"><i class="fa-solid fa-arrows-rotate mr-1 text-purple-600"></i>এক্সচেঞ্জ</span>
                <?php endif; ?>
                <?php if (!empty($order['is_duplicate'])): ?>
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 shadow-sm cursor-pointer transition active:scale-95" data-duplicate-badge title="এই নম্বরে মোট <?= (int)$order['duplicate_count'] ?>টি অর্ডার রেকর্ড রয়েছে!"><i class="fa-solid fa-clone mr-1 text-amber-600"></i>ডুপ্লিকেট (<?= (int)$order['duplicate_count'] ?>)</span>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-1 mt-0.5">
                <p class="text-[11px] text-slate-500 font-mono" data-field="customer_phone"><?= $customerPhone ?></p>
                <?php if (!empty($rawPhone)): ?>
                    <button type="button" class="text-slate-400 hover:text-orange-600 transition cursor-pointer" data-action="copy_phone" title="ফোন নম্বর কপি করুন" onclick="event.stopPropagation(); window.copyToClipboard && window.copyToClipboard('<?= $rawPhone ?>', this, event);">
                        <i class="fa-regular fa-copy text-[11px]"></i>
                    </button>
                <?php endif; ?>
                <?php if (!empty($order['wa_link'])): ?>
                    <a href="<?= htmlspecialchars((string)$order['wa_link']) ?>" class="inline-flex items-center text-emerald-600 hover:text-emerald-700 transition" data-wa-link target="_blank" title="হোয়াটসঅ্যাপ কনফার্মেশন লিংক পাঠান">
                        <i class="fa-brands fa-whatsapp text-xs"></i>
                    </a>
                <?php endif; ?>
            </div>
        </td>
        <td class="px-1 py-2 align-top">
            <div class="flex items-start justify-between gap-1" style="max-width: 90px;">
                <p class="text-[10.5px] text-slate-700 leading-snug flex-1 line-clamp-2" data-field="product_summary"><?= $productSummary ?></p>
                <?php if (!empty($productSummary) && $productSummary !== 'No items recorded'): ?>
                    <button type="button" class="text-slate-400 hover:text-orange-600 transition cursor-pointer shrink-0 mt-0.5" data-action="copy_product" title="অর্ডারকৃত প্রোডাক্ট কপি করুন" onclick="event.stopPropagation(); window.copyToClipboard && window.copyToClipboard(<?= json_encode($productSummary) ?>, this, event);">
                        <i class="fa-regular fa-copy text-[10px]"></i>
                    </button>
                <?php endif; ?>
            </div>
        </td>
        <td class="px-1 py-2 align-top font-semibold text-slate-900 whitespace-nowrap text-[10.5px]" data-field="total_amount"><?= $totalAmount ?></td>
        <td class="px-1 py-2 align-top" data-assign-cell>
            <div class="flex items-center gap-0.5 flex-wrap" style="max-width: 82px;">
                <span class="text-[10px] font-bold text-slate-800 truncate" style="max-width: 62px;" data-field="assigned_employees">
                    <?php if (empty($assignedEmp) || $assignedEmp === 'Direct Store'): ?>
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9.5px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80 hover:bg-indigo-100 transition cursor-pointer" title="ক্লিক করে সরাসরি কর্মী অ্যাসাইন করুন"><i class="fa-solid fa-user-plus text-[8.5px]"></i> অ্যাসাইন</span>
                    <?php else: ?>
                        <span class="font-extrabold text-slate-800 hover:text-indigo-600 transition cursor-pointer" title="কর্মী পরিবর্তন করতে ক্লিক করুন"><?= htmlspecialchars($assignedEmp) ?></span>
                    <?php endif; ?>
                </span>
                <button type="button" class="btn-assign-order inline-flex items-center justify-center w-4 h-4 rounded hover:bg-indigo-50 text-slate-400 hover:text-indigo-600 transition cursor-pointer shrink-0" data-action="assign" data-order-id="<?= $orderId ?>" title="কর্মী অ্যাসাইন বা পরিবর্তন করুন">
                    <i class="fa-solid fa-pen-to-square text-[9px]"></i>
                </button>
            </div>
            <?php if (!empty($order['branch_label'])): ?>
                <span class="inline-flex items-center gap-0.5 px-1 py-0.2 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[8.5px] font-bold mt-0.5 max-w-[82px] truncate"><i class="fa-solid fa-building text-[8px] text-slate-500"></i> <?= htmlspecialchars((string)$order['branch_label']) ?></span>
            <?php endif; ?>
            <p class="text-[9px] text-slate-400 mt-0.5 truncate" style="max-width: 82px;" data-field="landing_title"><?= $landingTitle ?></p>
        </td>
        <td class="px-1 py-2 align-top whitespace-nowrap">
            <span class="trust-badge inline-flex items-center rounded-full px-1.5 py-0.5 text-[9.5px] font-medium bg-slate-100 text-slate-800 select-none cursor-pointer" data-trust-badge>
                <i class="fa-solid fa-circle-question mr-1 text-slate-400"></i> Check
            </span>
        </td>
        <td class="px-1 py-2 align-top whitespace-nowrap">
            <button type="button" class="status-pill inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[10px] font-semibold shadow-2xs border <?= $statusMeta['badge'] ?? 'bg-amber-100 text-amber-800 border-amber-300' ?> hover:opacity-85 transition cursor-pointer" data-status data-order-id="<?= $orderId ?>" data-courier-locked="<?= $isCourierLocked ? 'true' : 'false' ?>">
                <span><?= htmlspecialchars($statusMeta['label'] ?? ucfirst($statusKey)) ?></span>
                <i class="fa-solid fa-chevron-down text-[8.5px] opacity-60"></i>
            </button>
        </td>
        <td class="px-1 py-2 align-middle text-right">
            <div class="flex items-center justify-end gap-0.5 flex-wrap ml-auto" style="max-width: 78px;">
                <button type="button" class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-indigo-300 bg-indigo-50/90 hover:bg-indigo-100 text-indigo-700 transition shadow-2xs cursor-pointer active:scale-95" data-action="copy_order" data-order-id="<?= $orderId ?>" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" onclick="event.stopPropagation(); window.copyToClipboard ? window.copyToClipboard(this.dataset.copy || this.closest('[data-copy]').dataset.copy, this, event) : navigator.clipboard.writeText(this.dataset.copy || this.closest('[data-copy]').dataset.copy);" title="১-ক্লিক সম্পূর্ণ অর্ডার কপি">
                    <i class="fa-solid fa-copy text-[11px]"></i>
                </button>
                <button type="button" class="inline-flex items-center justify-center gap-1 rounded-lg border border-amber-300 bg-amber-50/80 hover:bg-amber-100 text-amber-800 w-6 h-6 2xl:w-auto 2xl:px-2 2xl:py-1 text-xs font-bold transition shadow-2xs cursor-pointer" data-action="edit" data-order-id="<?= $orderId ?>" title="অর্ডার এডিট করুন">
                    <i class="fa-solid fa-pen-to-square text-amber-600 text-[11px]"></i> <span class="hidden 2xl:inline">এডিট</span>
                </button>
                <button type="button" class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-indigo-600 transition shadow-2xs cursor-pointer" data-action="view" data-order-id="<?= $orderId ?>" title="বিস্তারিত দেখুন">
                    <i class="fa-solid fa-eye text-[11px]"></i>
                </button>
                <a class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-indigo-200 bg-indigo-50/60 hover:bg-indigo-100 text-indigo-700 transition shadow-2xs cursor-pointer" data-action="invoice" href="invoice.php?id=<?= $orderId ?>" target="_blank" title="প্রিন্ট ইনভয়েস">
                    <i class="fa-solid fa-receipt text-[11px]"></i>
                </a>
                <button type="button" class="inline-flex items-center justify-center w-6 h-6 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition cursor-pointer" data-action="delete" data-order-id="<?= $orderId ?>" title="Delete Order">
                    <i class="fa-solid fa-trash text-[11px]"></i>
                </button>
            </div>
        </td>
    </tr>
<?php endforeach; ?>
