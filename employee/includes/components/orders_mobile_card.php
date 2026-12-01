<?php
declare(strict_types=1);
/**
 * Ultra-Responsive Mobile Card Component for Employee Dashboard (< 768px Viewport)
 * Designed for FAANG-grade native app feel, instant 1-tap thumb actions & high variant clarity.
 * 
 * @var array  $order
 * @var int    $oid
 * @var array  $itemBadges
 * @var array  $meta
 * @var string $copyText
 * @var string $phone
 * @var string $waPhone
 * @var string $accentBorder
 */
require_once __DIR__ . '/../helpers/employee_courier_guard.php';
$isCourierPushed = employee_is_courier_pushed($order);
$statusBadge = employee_status_badge((string)$order['status']);
$normStatus = employee_normalize_status((string)$order['status']);
$orderNumber = htmlspecialchars((string)$order['order_number']);
$orderDate = employee_format_order_date($order['order_date'] ?? null);
$isRecall = !empty($order['is_recall']) || (($order['order_source_type'] ?? '') === 'recall');
$rawLpTitle = $isRecall ? '📞 ফ্রি রিকল অর্ডার' : trim((string)($order['landing_page_title'] ?? ''));
$landingTitle = htmlspecialchars($rawLpTitle !== '' ? $rawLpTitle : 'Assigned Page');
?>
<?php
$empAssignName = trim((string)($order['assigned_employee_name'] ?? ''));
$empAssignPhone = trim((string)($order['assigned_employee_phone'] ?? ''));
$empAssignId = (int)($order['assigned_employee_id'] ?? 0);
$branchLabel = trim((string)($order['branch_label'] ?? ($order['branch_name'] ?? 'মেইন ব্রাঞ্চ')));
$prodSummaryStr = !empty($items) ? implode(', ', $items) : '১টি পণ্য';
$issuePayload = json_encode([
    'order_id' => $oid,
    'order_number' => (string)$order['order_number'],
    'employee_id' => $empAssignId,
    'employee_name' => $empAssignName !== '' ? $empAssignName : 'আনঅ্যাসাইন্ড কর্মী',
    'employee_phone' => $empAssignPhone,
    'branch_label' => $branchLabel,
    'customer_name' => (string)$order['customer_name'],
    'customer_phone' => $phone !== '' ? $phone : $rawPhone,
    'address' => $meta['clean_address'] ?: (string)$order['shipping_address'],
    'product_summary' => $prodSummaryStr,
    'consignment_id' => (string)($order['consignment_id'] ?? ''),
    'courier_provider' => (string)($order['courier_provider'] ?? ''),
    'total_amount' => (float)$order['total_amount'],
], JSON_UNESCAPED_UNICODE);
?>
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/90 dark:border-slate-800 <?= $accentBorder ?> border-l-[5px] shadow-sm hover:shadow-md transition-all duration-200 overflow-hidden" data-order-id="<?= $oid ?>">
    <!-- 1. Header Bar: Row 1 (Checkbox + Order # + Copy + Date) & Row 2 (LP Tag + Branch Badge) -->
    <div class="px-3.5 pt-3 pb-2.5 bg-gray-50/70 dark:bg-slate-800/60 border-b border-gray-100 dark:border-slate-800 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <input type="checkbox" id="empMobOrderSelect_<?= $oid ?>" name="selected_orders[]" class="order-select w-4 h-4 rounded border-slate-300 dark:border-slate-600 dark:bg-slate-800 text-orange-600 accent-orange-500 focus:ring-orange-500 cursor-pointer shrink-0" value="<?= $oid ?>" aria-label="অর্ডার #<?= $oid ?> নির্বাচন করুন">
                <span class="font-extrabold text-xs text-gray-900 dark:text-white font-mono tracking-tight bg-white dark:bg-slate-800 px-2.5 py-1 rounded-lg border border-gray-200/80 dark:border-slate-700 shadow-xs whitespace-nowrap shrink-0">
                    #<?= $orderNumber ?>
                </span>
                <button type="button" onclick="copyToClipboard('<?= $orderNumber ?>', this, event)" class="w-7 h-7 rounded-lg bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 hover:bg-orange-50 dark:hover:bg-slate-700 text-gray-500 dark:text-slate-300 hover:text-orange-600 dark:hover:text-orange-400 flex items-center justify-center transition active:scale-95 shadow-2xs shrink-0" title="অর্ডার নং কপি করুন">
                    <i class="far fa-copy text-xs"></i>
                </button>
            </div>
            <span class="text-[11px] font-semibold text-gray-500 dark:text-slate-400 whitespace-nowrap shrink-0">
                <i class="far fa-clock text-[10px] mr-0.5"></i><?= $orderDate ?>
            </span>
        </div>
        <div class="flex items-center gap-1.5 flex-wrap">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 border border-orange-200/60 dark:border-orange-800 max-w-full truncate" title="<?= $landingTitle ?>">
                <i class="fas fa-layer-group text-[9px] opacity-75 shrink-0"></i><span class="truncate"><?= $landingTitle ?></span>
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800 shrink-0">
                <i class="fas fa-building text-[9px]"></i><span><?= htmlspecialchars($branchLabel) ?></span>
            </span>
        </div>
        <!-- Owner/Manager Parcel Attribution & 1-Click Issue Forward Strip -->
        <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-gray-200/60 dark:border-slate-700/60">
            <div class="flex items-center gap-1.5 min-w-0">
                <?php if ($empAssignName !== ''): ?>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-extrabold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-300/80 dark:border-emerald-800 truncate">
                    <i class="fas fa-user-check text-[10px] text-emerald-600 dark:text-emerald-400 shrink-0"></i>
                    <span class="truncate">কর্মী: <?= htmlspecialchars($empAssignName) ?></span>
                </span>
                <?php else: ?>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800">
                    <i class="fas fa-globe text-[10px]"></i><span>উন্মুক্ত (আনঅ্যাসাইন্ড)</span>
                </span>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" onclick='event.stopPropagation(); copyParcelIssueAlert(<?= htmlspecialchars($issuePayload, ENT_QUOTES, "UTF-8") ?>, this)' class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-[10px] font-black flex items-center gap-1 cursor-pointer active:scale-95 transition" title="এমপ্লয়ি ও ব্রাঞ্চসহ ইস্যু মেসেজ কপি">
                    <i class="far fa-copy text-[9px]"></i><span>অ্যালার্ট</span>
                </button>
                <button type="button" onclick='event.stopPropagation(); openParcelIssueModal(<?= htmlspecialchars($issuePayload, ENT_QUOTES, "UTF-8") ?>)' class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-900/40 hover:bg-rose-100 dark:hover:bg-rose-950/50 border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-400 text-[10px] font-black flex items-center gap-1 cursor-pointer active:scale-95 transition" title="এমপ্লয়িকে টাস্ক / WhatsApp পাঠান">
                    <i class="fas fa-paper-plane text-[9px]"></i><span>টাস্ক/WA</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Customer Body: Name, Monospace Phone & Tactile 1-Tap Action Buttons -->
    <div class="p-4 space-y-3">
        <div class="flex items-start justify-between gap-2 bg-slate-100/90 dark:bg-slate-900/90 rounded-xl p-3 border border-slate-200/90 dark:border-slate-800 shadow-2xs">
            <div class="min-w-0 flex-1">
                <?php if (!empty($order['is_duplicate'])): 
                    $mDupCount = (int)($order['duplicate_count'] ?? 2);
                    $mOtherNos = (array)($order['duplicate_other_numbers'] ?? []);
                    $mOtherStr = !empty($mOtherNos) ? '#' . implode(', #', array_map('htmlspecialchars', $mOtherNos)) : '';
                ?>
                <div class="mb-1.5">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-200 border border-amber-300 dark:border-amber-700 shadow-2xs">
                        <i class="fas fa-exclamation-triangle text-amber-600 text-[9px]"></i>
                        একই কাস্টমারের <?= $mDupCount ?>টি অর্ডার <?= $mOtherStr !== '' ? "({$mOtherStr})" : '' ?>
                    </span>
                </div>
                <?php endif; ?>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <div class="w-6 h-6 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center text-[10px] font-bold shrink-0">
                        <i class="fas fa-user text-[10px]"></i>
                    </div>
                    <p class="font-extrabold text-gray-900 dark:text-white text-sm truncate"><?= htmlspecialchars((string)$order['customer_name']) ?></p>
                    <?php 
                        $mWaStatus = (string)($order['wa_verification_status'] ?? '');
                        if ($mWaStatus === 'agent_handover'): 
                    ?>
                    <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-black bg-purple-100 dark:bg-indigo-950 text-purple-900 dark:text-indigo-300 border border-purple-300 dark:border-indigo-800 shadow-2xs animate-pulse">
                        <i class="fas fa-headset text-purple-600 text-[9px]"></i> হ্যান্ডওভার
                    </span>
                    <?php elseif ($mWaStatus === 'confirmed'): ?>
                    <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-900 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800 shadow-2xs">
                        <i class="fab fa-whatsapp text-emerald-600 text-[9px]"></i> WA OK
                    </span>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-2 mt-1.5 ml-0.5">
                    <span class="text-sm font-mono font-black text-slate-950 dark:text-amber-400 select-all tracking-wide"><?= htmlspecialchars($phone !== '' ? $phone : (string)$order['customer_phone']) ?></span>
                    <?php if ($phone !== ''): ?>
                    <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($phone) ?>', this, event)" class="text-slate-400 hover:text-orange-600 transition" title="ফোন নং কপি করুন">
                        <i class="far fa-copy text-xs"></i>
                    </button>
                    <?php endif; ?>
                </div>
                <?php if (!empty($meta['district'])): ?>
                <div class="mt-1.5 flex items-center gap-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-rose-50 dark:bg-rose-900/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 shadow-2xs">
                        <i class="fas fa-location-dot text-[9px] text-rose-500"></i>
                        <?= htmlspecialchars($meta['district']) ?><?= (!empty($meta['thana']) && $meta['thana'] !== 'সদর') ? ' › ' . htmlspecialchars($meta['thana']) : '' ?>
                    </span>
                </div>
                <?php endif; ?>
                <?php if (!empty($meta['clean_address'])): ?>
                <p class="text-xs text-slate-800 dark:text-slate-200 font-medium mt-1 leading-relaxed flex items-start gap-1">
                    <i class="fas fa-map-marker-alt text-rose-500 mt-1 shrink-0 text-[10px]"></i>
                    <span class="break-words"><?= htmlspecialchars($meta['clean_address']) ?></span>
                </p>
                <?php endif; ?>
            </div>

            <!-- Big Tactile Thumb Action Buttons -->
            <?php if ($phone !== ''): 
                $waOrderData = [
                    'customer_name'    => (string)$order['customer_name'],
                    'customer_phone'   => $phone,
                    'order_number'     => (string)$order['order_number'],
                    'total_amount'     => (float)$order['total_amount'],
                    'product_summary'  => !empty($items) ? implode(', ', $items) : '১টি পণ্য',
                    'courier_provider' => (string)($order['courier_provider'] ?? ''),
                    'consignment_id'   => (string)($order['consignment_id'] ?? ''),
                    'tracking_code'    => (string)($order['courier_tracking_code'] ?? ''),
                    'status'           => (string)($order['status'] ?? ''),
                ];
            ?>
            <div class="flex flex-col gap-1.5 shrink-0 justify-center">
                <a href="tel:<?= htmlspecialchars($phone) ?>" class="h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-extrabold text-xs flex items-center justify-center gap-1.5 shadow-sm transition" title="সরাসরি কল">
                    <i class="fas fa-phone-alt text-[11px]"></i>
                    <span data-i18n="call">কল</span>
                </a>
                <button type="button" onclick='openWhatsAppModal(<?= htmlspecialchars(json_encode($waOrderData, JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8") ?>)' class="h-9 px-3.5 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] active:scale-95 text-white font-extrabold text-xs flex items-center justify-center gap-1.5 shadow-sm transition" title="WhatsApp বার্তা ও টেম্পলেট">
                    <i class="fab fa-whatsapp text-sm"></i>
                    <span data-i18n="whatsapp">চ্যাট</span>
                </button>
            </div>
            <?php endif; ?>
        </div>

        <!-- 3. Product & Color/Size Variant Showcase -->
        <div class="p-3 rounded-xl border border-amber-200/60 dark:border-slate-800 bg-amber-50/30 dark:bg-slate-900/60 space-y-2">
            <?php foreach ($itemBadges as $ib): ?>
            <div class="text-xs">
                <p class="font-bold text-gray-900 dark:text-slate-100 leading-snug flex items-start gap-1.5">
                    <i class="fas fa-box text-orange-500 text-[11px] mt-0.5 shrink-0"></i>
                    <span class="break-words flex-1 min-w-0"><?= htmlspecialchars($ib['display_name']) ?></span>
                </p>
                <div class="flex flex-wrap items-center gap-1.5 mt-1 pl-4">
                    <?php if (!empty($ib['color'])): ?>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300 border border-amber-300/80 dark:border-amber-800 shadow-2xs">
                        <i class="fas fa-palette mr-1 text-[9px] text-amber-700 dark:text-amber-400"></i>কালার: <?= htmlspecialchars($ib['color']) ?>
                    </span>
                    <?php endif; ?>
                    <?php if (!empty($ib['size'])): ?>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-100 dark:bg-blue-950 text-blue-900 dark:text-blue-300 border border-blue-300/80 dark:border-blue-800 shadow-2xs">
                        <i class="fas fa-ruler mr-1 text-[9px] text-blue-700 dark:text-blue-400"></i>সাইজ: <?= htmlspecialchars($ib['size']) ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Customer Note Alert Box -->
            <?php if (!empty($meta['note'])): ?>
            <div class="text-[11px] text-amber-950 dark:text-amber-200 bg-amber-100/80 dark:bg-amber-950/70 p-2 rounded-lg border border-amber-300 dark:border-amber-800 font-medium flex items-start gap-1.5">
                <i class="fas fa-quote-left text-amber-600 mt-0.5 shrink-0 text-[10px]"></i>
                <div class="break-words min-w-0 flex-1">
                    <span class="font-bold text-amber-900 dark:text-amber-300">কাস্টমার নোট:</span>
                    <span><?= htmlspecialchars($meta['note']) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Trust Badge, Product Copy & Total Amount Row -->
            <?php $orderedProdNames = !empty($items) ? implode(', ', $items) : ($order['product_summary'] ?? 'Product'); ?>
            <div class="pt-2 flex items-center justify-between border-t border-amber-200/50 dark:border-slate-800 flex-wrap gap-2">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <?= employee_trust_badge_html($order) ?>
                    <button type="button" 
                            data-copy="<?= htmlspecialchars($orderedProdNames, ENT_QUOTES, 'UTF-8') ?>" 
                            onclick="window.copyToClipboard(this.dataset.copy, this, event)" 
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white dark:bg-slate-800 border border-amber-300/80 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:text-orange-600 shadow-2xs transition active:scale-95 cursor-pointer" 
                            title="অর্ডারকৃত প্রোডাক্টের নাম কপি করুন">
                        <i class="fa-regular fa-copy text-[10px] text-orange-500"></i> <span>পণ্য কপি</span>
                    </button>
                </div>
                <div class="text-right">
                    <span class="text-[11px] text-gray-500 dark:text-gray-400" data-i18n="total">মোট বিল:</span>
                    <span class="font-black text-base text-gray-900 dark:text-white">৳<?= number_format((float)$order['total_amount'], 0) ?></span>
                </div>
            </div>
        </div>

        <!-- 4. Interactive Bottom Action Bar (2-Tier High-Velocity UX) -->
        <?php require __DIR__ . '/orders_mobile_card_actions.php'; ?>
    </div>
</div>
