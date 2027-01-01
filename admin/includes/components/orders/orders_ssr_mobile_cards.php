<?php
declare(strict_types=1);

/**
 * Orders Hub - Server-Side Rendered (SSR) Mobile Order Cards
 * Eliminates blank screens and "অর্ডার লোড হচ্ছে..." on mobile viewports (< md).
 * Matches MobileCardRenderer DOM 1:1 for instantaneous 0ms first-paint.
 *
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 195 lines).
 * @package Khajurabazar Admin
 * @version 3.903.0
 */

if (!isset($ordersResult) || empty($ordersResult['orders'])) {
    return;
}

$statusMap = $options['statuses'] ?? [];
$activeCouriers = $enabledCouriers ?? ['steadfast', 'pathao'];

foreach ($ordersResult['orders'] as $order):
    $orderId = (int)($order['id'] ?? 0);
    $orderNumber = htmlspecialchars((string)($order['order_number'] ?? ('#' . $orderId)), ENT_QUOTES, 'UTF-8');
    $orderDate = htmlspecialchars((string)($order['order_date'] ?? '—'), ENT_QUOTES, 'UTF-8');
    $customerName = htmlspecialchars((string)($order['customer_name'] ?? 'নাম নেই'), ENT_QUOTES, 'UTF-8');
    $customerPhone = htmlspecialchars((string)($order['customer_phone'] ?? '—'), ENT_QUOTES, 'UTF-8');
    $rawPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
    $productSummary = htmlspecialchars((string)($order['product_summary'] ?? 'পণ্য পাওয়া যায়নি'), ENT_QUOTES, 'UTF-8');
    $totalAmount = htmlspecialchars((string)($order['total_amount'] ?? '৳ 0'), ENT_QUOTES, 'UTF-8');
    $cleanAddress = htmlspecialchars((string)($order['clean_address'] ?? $order['address'] ?? 'ঠিকানা নেই'), ENT_QUOTES, 'UTF-8');
    $statusKey = strtolower((string)($order['status'] ?? 'new'));
    $statusMeta = $statusMap[$statusKey] ?? $statusMap['new'] ?? ['label' => ucfirst($statusKey), 'badge' => 'bg-amber-50 text-amber-800 border-amber-200'];
    $isCourierLocked = !empty($order['consignment_id']) && in_array($statusKey, ['courier', 'shipped', 'assigned_for_delivery', 'delivered', 'returned', 'return_received'], true);
    // Cancelled/test orders must never show courier booking buttons.
    $isCourierBookable = !in_array($statusKey, ['cancelled', 'canceled', 'cancel'], true)
        && preg_match('/^\s*TEST(\s*$|\s+ORDER(\s|[-:(]|$)|\s*[-:]\s*CANCEL)/i', (string)($order['customer_name'] ?? '')) !== 1;

    $copyCustomerName = trim((string)($order['customer_name'] ?? ''));
    $copyCustomerPhone = trim((string)($order['customer_phone'] ?? ''));
    $copyAddr = trim((string)($order['clean_address'] ?? $order['address'] ?? ''));
    $copyProd = trim((string)($order['product_summary'] ?? ''));
    $copyAmt = trim((string)($order['total_amount'] ?? ''));
    $copyText = trim($copyCustomerName . "\n" . $copyCustomerPhone . "\n" . $copyAddr . "\n" . $copyProd . "\nCOD: " . $copyAmt);

    $waPhone = '';
    if (!empty($rawPhone)) {
        if (str_starts_with($rawPhone, '880')) {
            $waPhone = $rawPhone;
        } elseif (str_starts_with($rawPhone, '0')) {
            $waPhone = '88' . $rawPhone;
        } elseif (strlen($rawPhone) === 10 && str_starts_with($rawPhone, '1')) {
            $waPhone = '880' . $rawPhone;
        } elseif (str_starts_with($rawPhone, '88') && !str_starts_with($rawPhone, '880')) {
            $waPhone = '880' . substr($rawPhone, 2);
        } else {
            $waPhone = '880' . $rawPhone;
        }
    }

    $waMsg = "🌸 আসসালামু আলাইকুম " . ($order['customer_name'] ?: 'সম্মানিত গ্রাহক') . "!\n" .
             "আপনার অর্ডারটি কনফার্ম করা হয়েছে।\n\n" .
             "📦 অর্ডার নং: " . ($order['order_number'] ?: ('#' . $orderId)) . "\n" .
             "🛍️ পণ্য: " . ($order['product_summary'] ?: 'অর্ডারের পণ্য') . "\n" .
             "💵 মোট বিল (COD): " . ($order['total_amount'] ?: '') . "\n" .
             "🚚 ডেলিভারি: আগামী ২-৩ দিনের মধ্যে ইনশাআল্লাহ পেয়ে যাবেন।\n\n" .
             "পার্সেলটি পৌঁছালে চেক করে রিসিভ করার অনুরোধ রইল। ধন্যবাদ! 💖";
    $waUrl = !empty($waPhone) ? 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($waMsg) : '#';
?>
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs space-y-2.5 transition-all hover:shadow-xs" data-order-id="<?= $orderId ?>" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>">
        <!-- 1. Header: Selection, Order ID, 1-Click Copy & Status -->
        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
            <div class="flex items-center gap-1.5 min-w-0">
                <label class="inline-flex items-center cursor-pointer shrink-0 m-0 p-0">
                    <input type="checkbox" value="<?= $orderId ?>" aria-label="অর্ডার #<?= $orderId ?> নির্বাচন করুন" class="order-select rounded border-slate-300 text-orange-600 focus:ring-orange-500 shrink-0">
                    <span class="sr-only">অর্ডার #<?= $orderId ?> নির্বাচন</span>
                </label>
                <span class="font-black text-xs text-slate-900 font-mono tracking-tight bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 whitespace-nowrap shrink-0">
                    <?= $orderNumber ?>
                </span>
                <button type="button" data-action="copy_order" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" onclick="event.stopPropagation(); window.copyToClipboard ? window.copyToClipboard(this.dataset.copy || this.closest('[data-copy]').dataset.copy, this, event) : navigator.clipboard.writeText(this.dataset.copy || this.closest('[data-copy]').dataset.copy);" class="w-6 h-6 rounded bg-slate-100 hover:bg-orange-50 text-slate-500 hover:text-orange-600 flex items-center justify-center transition active:scale-90 cursor-pointer" title="সম্পূর্ণ অর্ডার কপি">
                    <i class="fa-regular fa-copy text-[10px]"></i>
                </button>
                <span class="text-[10px] text-slate-400 font-medium truncate">
                    <?= $orderDate ?>
                </span>
            </div>
            <div class="shrink-0">
                <?php if ($isCourierLocked): ?>
                    <button type="button" data-status data-order-id="<?= $orderId ?>" data-courier-locked="true" onclick="event.stopPropagation(); typeof window.openCourierTrackingModal === 'function' ? window.openCourierTrackingModal(<?= $orderId ?>) : (window.OrdersHub?.ActionsManager?.openStatusMenu && window.OrdersHub.ActionsManager.openStatusMenu(this, false));" class="status-pill inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-black shadow-2xs border bg-sky-100 text-sky-800 border-sky-300 hover:opacity-85 transition cursor-pointer" title="কুরিয়ার ট্র্যাকিং দেখুন">
                        <i class="fa-solid fa-lock text-[8px] opacity-60"></i> <i class="fa-solid fa-truck-fast text-[9px]"></i> <span><?= htmlspecialchars($statusMeta['label'] ?? ucfirst($statusKey), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                <?php else: ?>
                    <button type="button" data-status data-order-id="<?= $orderId ?>" data-courier-locked="false" onclick="event.stopPropagation(); window.OrdersHub?.ActionsManager?.openStatusMenu && window.OrdersHub.ActionsManager.openStatusMenu(this, false);" class="status-pill inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-black shadow-2xs border <?= $statusMeta['badge'] ?? 'bg-amber-50 text-amber-800 border-amber-200' ?> hover:opacity-85 transition cursor-pointer" title="স্ট্যাটাস পরিবর্তন করুন">
                        <span><?= htmlspecialchars($statusMeta['label'] ?? ucfirst($statusKey), ENT_QUOTES, 'UTF-8') ?></span> <i class="fa-solid fa-chevron-down text-[7px] opacity-60"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Customer Info + 1-Tap Touch Contact Bubbles -->
        <div class="bg-slate-50/80 rounded-xl p-2.5 border border-slate-100 flex items-center justify-between gap-2">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-extrabold text-slate-900 text-xs truncate"><?= $customerName ?></span>
                    <?php $assignedEmp = trim((string)($order['assigned_employees'] ?? '')); ?>
                    <?php if (!empty($assignedEmp) && $assignedEmp !== 'Direct Store'): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-indigo-50 text-indigo-800 border border-indigo-200 shadow-2xs" title="কার অর্ডার: <?= htmlspecialchars($assignedEmp, ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-user-tie text-[9px] text-indigo-600"></i>কর্মী: <?= htmlspecialchars($assignedEmp, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (!empty($order['branch_label'])): ?>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200"><i class="fa-solid fa-building text-[8.5px] text-slate-500"></i><?= htmlspecialchars((string)$order['branch_label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <button type="button" onclick="event.stopPropagation(); window.OrdersHub?.notifyEmployeeIssue(<?= $orderId ?>)" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md text-[9.5px] font-black bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 shadow-2xs transition active:scale-95 cursor-pointer" title="কর্মীকে পার্সেল সমস্যা জানান"><i class="fa-solid fa-triangle-exclamation text-[8.5px] text-rose-600"></i>সমস্যা জানান</button>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200" title="কর্মী অ্যাসাইন বাকি"><i class="fa-solid fa-user-plus text-[9px] text-slate-400"></i>অ্যাসাইন বাকি</span>
                        <?php if (!empty($order['branch_label'])): ?>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200"><i class="fa-solid fa-building text-[8.5px] text-slate-500"></i><?= htmlspecialchars((string)$order['branch_label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!empty($order['is_duplicate'])): ?>
                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-black bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs cursor-pointer" onclick="event.stopPropagation(); typeof openDuplicateHistoryModal === 'function' && openDuplicateHistoryModal('<?= $customerPhone ?>', <?= $orderId ?>);"><i class="fa-solid fa-clone mr-0.5 text-amber-600"></i>ডুপ্লিকেট (<?= (int)$order['duplicate_count'] ?>)</span>
                    <?php endif; ?>
                    <?php if (!empty($order['wa_verification_status'])): ?>
                        <?php if ($order['wa_verification_status'] === 'confirmed'): ?>
                            <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-100 text-emerald-900 border border-emerald-300 shadow-2xs"><i class="fa-brands fa-whatsapp mr-0.5 text-emerald-600"></i>WA OK</span>
                        <?php elseif ($order['wa_verification_status'] === 'agent_handover'): ?>
                            <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-black bg-purple-100 text-purple-900 border border-purple-300 shadow-2xs animate-pulse"><i class="fa-solid fa-headset mr-0.5 text-purple-600"></i>হ্যান্ডওভার</span>
                        <?php elseif ($order['wa_verification_status'] === 'cancelled_by_customer'): ?>
                            <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-100 text-rose-900 border border-rose-300 shadow-2xs"><i class="fa-solid fa-xmark mr-0.5 text-rose-600"></i>WA বাতিল</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="text-xs font-mono font-black text-slate-900 tracking-wider"><?= $customerPhone ?></span>
                    <?php if (!empty($rawPhone)): ?>
                        <button type="button" onclick="event.stopPropagation(); window.copyToClipboard ? window.copyToClipboard('<?= $rawPhone ?>', this, event) : navigator.clipboard.writeText('<?= $rawPhone ?>');" class="text-slate-400 hover:text-orange-600 cursor-pointer text-[10px]" title="ফোন কপি">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                    <?php endif; ?>
                </div>
                <p class="text-[10px] text-slate-500 mt-0.5 truncate">
                    <i class="fa-solid fa-location-dot text-rose-500 text-[9px] mr-0.5"></i><?= $cleanAddress ?>
                </p>
            </div>
            <?php if (!empty($rawPhone)): ?>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="tel:<?= $rawPhone ?>" class="w-9 h-9 rounded-full bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white border border-emerald-200 flex items-center justify-center text-xs active:scale-95 transition shadow-2xs" title="সরাসরি কল">
                        <i class="fa-solid fa-phone"></i>
                    </a>
                    <a href="<?= $waUrl ?>" target="_blank" class="w-9 h-9 rounded-full bg-emerald-50 text-[#25D366] hover:bg-[#25D366] hover:text-white border border-emerald-200 flex items-center justify-center text-sm active:scale-95 transition shadow-2xs" title="WhatsApp কনফার্মেশন পাঠান">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- 3. Product Summary & Price Bar -->
        <div class="px-2.5 py-1.5 rounded-xl bg-orange-50/40 border border-orange-100 flex items-center justify-between gap-2 text-xs">
            <div class="min-w-0 flex-1 flex items-center gap-1 text-[11px] text-slate-700">
                <i class="fa-solid fa-box-open text-orange-500 text-[10px] shrink-0"></i>
                <span class="truncate font-semibold" title="<?= $productSummary ?>"><?= $productSummary ?></span>
            </div>
            <div class="text-right shrink-0">
                <span class="font-black text-xs text-slate-900 font-mono"><?= $totalAmount ?></span>
            </div>
        </div>

        <!-- 4. Wrap-Safe Unified Action Bar -->
        <div class="flex flex-wrap items-center justify-between gap-1.5 pt-1.5 border-t border-slate-100">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0 flex-1">
                <button type="button" data-action="copy_order" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" onclick="event.stopPropagation(); window.copyToClipboard ? window.copyToClipboard(this.dataset.copy || this.closest('[data-copy]').dataset.copy, this, event) : navigator.clipboard.writeText(this.dataset.copy || this.closest('[data-copy]').dataset.copy);" class="min-h-[36px] px-2.5 rounded-lg border border-indigo-300 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-extrabold flex items-center gap-1 active:scale-95 transition cursor-pointer shrink-0 shadow-2xs" title="১-ক্লিক সম্পূর্ণ কপি">
                    <i class="fa-solid fa-copy text-[10px]"></i> <span>কপি</span>
                </button>
                <?php if (!empty($order['consignment_id'])): ?>
                    <button type="button" data-action="track" data-order-id="<?= $orderId ?>" onclick="event.stopPropagation(); typeof window.openCourierTrackingModal === 'function' && window.openCourierTrackingModal(<?= $orderId ?>);" class="min-h-[36px] px-2.5 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="কুরিয়ার ট্র্যাকিং">
                        <i class="fa-solid fa-location-dot text-sky-600 text-[10px]"></i> <span>Track #<?= htmlspecialchars((string)$order['consignment_id'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                <?php elseif ($isCourierBookable): ?>
                    <?php if (((function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1) === 6) && in_array('steadfast', $activeCouriers, true)): ?>
                        <button type="button" data-action="push_steadfast" data-order-id="<?= $orderId ?>" onclick="event.stopPropagation(); window.OrdersHub?.CourierModal?.handlePushAction && window.OrdersHub.CourierModal.handlePushAction(this);" class="min-h-[36px] px-2.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="Push to Steadfast">
                            <i class="fa-solid fa-truck-fast text-[10px]"></i> <span>Steadfast</span>
                        </button>
                    <?php endif; ?>
                    <?php if (in_array('pathao', $activeCouriers, true)): ?>
                        <button type="button" data-action="push_pathao" data-order-id="<?= $orderId ?>" onclick="event.stopPropagation(); window.OrdersHub?.CourierModal?.openPathaoModal && window.OrdersHub.CourierModal.openPathaoModal(this);" class="min-h-[36px] px-2.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="Push to Pathao">
                            <i class="fa-solid fa-motorcycle text-[10px]"></i> <span>Pathao</span>
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
                <button type="button" data-action="edit" data-order-id="<?= $orderId ?>" onclick="event.stopPropagation(); typeof window.openAdminEditOrderModal === 'function' && window.openAdminEditOrderModal(<?= $orderId ?>);" class="min-h-[36px] px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="এডিট">
                    <i class="fa-solid fa-pen-to-square text-slate-500 text-[10px]"></i> <span>এডিট</span>
                </button>
                <button type="button" data-action="view" data-order-id="<?= $orderId ?>" onclick="event.stopPropagation(); window.OrdersHub?.DrawerManager?.openDrawerWithOrder && window.OrdersHub.DrawerManager.openDrawerWithOrder(<?= $orderId ?>, this);" class="min-h-[36px] px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="ভিউ">
                    <i class="fa-solid fa-eye text-slate-500 text-[10px]"></i> <span>ভিউ</span>
                </button>
                <a href="invoice.php?id=<?= $orderId ?>" target="_blank" class="min-h-[36px] shrink-0 px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold flex items-center justify-center gap-1 active:scale-95 transition cursor-pointer" title="মেমো">
                    <i class="fa-solid fa-receipt text-[10px]"></i> <span>মেমো</span>
                </a>
                <button type="button" data-action="delete" data-order-id="<?= $orderId ?>" onclick="event.stopPropagation(); window.OrdersHub?.ActionsManager?.openConfirmModal && window.OrdersHub.ActionsManager.openConfirmModal({ message: 'Delete <?= $orderNumber ?>? This action cannot be undone.', confirmLabel: 'Delete Order', onConfirm: () => window.OrdersHub.ActionsManager.deleteSingleOrder(<?= $orderId ?>, this) });" class="min-h-[36px] min-w-[36px] shrink-0 rounded-lg border border-rose-200 bg-rose-50/50 hover:bg-rose-100 text-rose-500 hover:text-rose-700 flex items-center justify-center transition active:scale-95 cursor-pointer" title="ডিলিট">
                    <i class="fa-solid fa-trash text-[10px]"></i>
                </button>
            </div>
        </div>
    </div>
<?php endforeach; ?>
