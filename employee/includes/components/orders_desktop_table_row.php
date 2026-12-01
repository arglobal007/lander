<?php
declare(strict_types=1);

/**
 * Universal Responsive Order Table Row Component (1:1 Admin Table Style)
 * Included by orders_desktop_table.php for each order in the loop.
 *
 * @var array   $order
 * @var array   $orderProducts
 * @var Closure $buildCopyItems
 * @var string  $employeeName
 */

$oid = (int)$order['id'];
$items = $orderProducts[$oid] ?? [];
$meta = employee_parse_order_meta((string)$order['shipping_address'], (string)($order['notes'] ?? ''));
$itemBadges = array_map(static fn($p) => employee_detect_variant((string)$p, $meta['size'], $meta['color']), $items);
$copyItems = $buildCopyItems($itemBadges, $items);
$copyText = employee_build_copy_text($order, $copyItems, $meta);
$rawPhone = (string)$order['customer_phone'];
$phone = employee_clean_phone($rawPhone);
$normStatus = employee_normalize_status((string)$order['status']);
$orderNumber = htmlspecialchars((string)$order['order_number']);
$isRecall = !empty($order['is_recall']) || (($order['order_source_type'] ?? '') === 'recall');
$lpTitle = $isRecall ? '📞 ফ্রি রিকল অর্ডার' : trim((string)($order['landing_page_title'] ?? ''));
if ($lpTitle === '') $lpTitle = 'Direct Storefront';
$isPushed = employee_is_courier_pushed($order);
?>
<tr class="group hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors" data-order-id="<?= $oid ?>">
    <!-- 1. Checkbox Selection -->
    <td class="px-3.5 py-2.5 align-middle text-center w-10 min-w-[40px]">
        <label for="empOrderSelect_<?= $oid ?>" class="sr-only">অর্ডার #<?= $oid ?> নির্বাচন</label>
        <input type="checkbox" id="empOrderSelect_<?= $oid ?>" name="selected_orders[]" class="order-select rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer" value="<?= $oid ?>" aria-label="অর্ডার #<?= $oid ?> নির্বাচন করুন">
    </td>

    <!-- 2. Order Number & Date -->
    <td class="px-3.5 py-2.5 align-top whitespace-nowrap min-w-[115px]">
        <p class="font-bold text-slate-900 dark:text-white text-xs font-mono">#<?= $orderNumber ?></p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5"><?= employee_format_order_date($order['order_date'] ?? null) ?></p>
    </td>

    <!-- 3. Customer Info & Quick Contact -->
    <td class="px-3.5 py-2.5 align-top whitespace-nowrap min-w-[140px]">
        <div class="flex items-center gap-1 flex-wrap">
            <span class="font-semibold text-slate-900 dark:text-white text-xs"><?= htmlspecialchars((string)$order['customer_name']) ?></span>
            <?php if (!empty($order['is_exchange']) || stripos((string)($order['shipping_address'] ?? ''), 'এক্সচেঞ্জ') !== false): ?>
            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-black bg-purple-100 dark:bg-indigo-950 text-purple-900 dark:text-indigo-300 border border-purple-300 dark:border-indigo-800 shadow-2xs" title="এক্সচেঞ্জ পার্সেল: আগের পণ্য ফেরত নিন">
                <i class="fas fa-arrows-rotate text-purple-600 text-[10px]"></i> এক্সচেঞ্জ
            </span>
            <?php endif; ?>
            <?php 
                $waStatus = (string)($order['wa_verification_status'] ?? '');
                if ($waStatus === 'confirmed'): 
            ?>
            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-900 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800 shadow-2xs" title="গ্রাহক হোয়াটসঅ্যাপে অর্ডারটি কনফার্ম করেছেন">
                <i class="fab fa-whatsapp text-emerald-600 text-[10px]"></i> WA কনফার্ম্ড
            </span>
            <?php elseif ($waStatus === 'agent_handover'): ?>
            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-black bg-purple-100 dark:bg-indigo-950 text-purple-900 dark:text-indigo-300 border border-purple-300 dark:border-indigo-800 shadow-2xs animate-pulse" title="গ্রাহক হোয়াটসঅ্যাপে মানুষের সাথে কথা বলতে চেয়েছেন (এজেন্ট সহায়তা আবশ্যক)">
                <i class="fas fa-headset text-purple-600 text-[10px]"></i> হ্যান্ডওভার
            </span>
            <?php elseif ($waStatus === 'address_correction_requested'): ?>
            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-100 dark:bg-cyan-950/60 text-sky-900 dark:text-cyan-300 border border-sky-300 dark:border-cyan-800 shadow-2xs" title="গ্রাহক ঠিকানা পরিবর্তনের আবেদন করেছেন">
                <i class="fas fa-map-marker-alt text-sky-600 text-[10px]"></i> ঠিকানা পরিবর্তন
            </span>
            <?php elseif ($waStatus === 'pending_reply'): ?>
            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 dark:bg-amber-950 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-700 shadow-2xs" title="হোয়াটসঅ্যাপে মেসেজ পাঠানো হয়েছে, উত্তরের অপেক্ষায়">
                <i class="fab fa-whatsapp text-amber-500 text-[10px]"></i> WA পেন্ডিং
            </span>
            <?php elseif ($waStatus === 'cancelled_by_customer'): ?>
            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 dark:bg-rose-900/40 text-rose-900 dark:text-rose-400 border border-rose-300 dark:border-rose-800 shadow-2xs" title="গ্রাহক হোয়াটসঅ্যাপে অর্ডার বাতিল করেছেন">
                <i class="fas fa-times-circle text-rose-600 text-[10px]"></i> WA বাতিল
            </span>
            <?php endif; ?>
            <?php if (!empty($order['is_duplicate'])): 
                $dupCount = (int)($order['duplicate_count'] ?? 2);
                $otherNos = (array)($order['duplicate_other_numbers'] ?? []);
                $otherStr = !empty($otherNos) ? '#' . implode(', #', array_map('htmlspecialchars', $otherNos)) : '';
            ?>
            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-black bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-200 border border-amber-300 dark:border-amber-700 shadow-2xs" title="একই কাস্টমারের অন্যান্য সক্রিয় অর্ডার: <?= htmlspecialchars(implode(', ', $otherNos)) ?>">
                <i class="fas fa-exclamation-triangle text-amber-600 text-[9px]"></i> <?= $dupCount ?>টি অর্ডার <?= $otherStr !== '' ? "({$otherStr})" : '' ?>
            </span>
            <?php endif; ?>
        </div>
        <div class="flex items-center gap-1.5 mt-0.5">
            <span class="text-xs text-slate-600 dark:text-slate-300 font-mono font-bold"><?= htmlspecialchars($phone !== '' ? $phone : $rawPhone) ?></span>
            <?php if ($phone !== ''): ?>
            <a href="tel:<?= htmlspecialchars($phone) ?>" class="text-emerald-600 hover:text-emerald-700 p-0.5" title="কল করুন">
                <i class="fas fa-phone-alt text-[10px]"></i>
            </a>
            <button type="button" onclick='openWhatsAppModal(<?= htmlspecialchars(json_encode([
                "customer_name"    => (string)$order["customer_name"],
                "customer_phone"   => $phone,
                "order_number"     => (string)$order["order_number"],
                "total_amount"     => (float)$order["total_amount"],
                "product_summary"  => !empty($items) ? implode(", ", $items) : "১টি পণ্য",
                "courier_provider" => (string)($order["courier_provider"] ?? ""),
                "consignment_id"   => (string)($order["consignment_id"] ?? ""),
                "tracking_code"    => (string)($order["courier_tracking_code"] ?? ""),
                "status"           => (string)($order["status"] ?? ""),
            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8") ?>)' class="text-green-600 hover:text-green-700 p-0.5 cursor-pointer" title="WhatsApp বার্তা">
                <i class="fab fa-whatsapp text-xs"></i>
            </button>
            <?php endif; ?>
            <button type="button" onclick="openEditOrderModal(<?= $oid ?>)" class="text-amber-600 hover:text-amber-700 dark:text-amber-400 p-0.5 cursor-pointer ml-0.5" title="দ্রুত এডিট">
                <i class="fas fa-pen-to-square text-[11px]"></i>
            </button>
        </div>
    </td>

    <!-- 4. Products & Variants -->
    <td class="px-3.5 py-2.5 align-top min-w-[190px]">
        <div class="space-y-0.5">
            <?php foreach ($itemBadges as $ib): ?>
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="text-xs text-slate-800 dark:text-slate-200 font-medium leading-snug" title="<?= htmlspecialchars($ib['display_name']) ?>">
                    <?= htmlspecialchars($ib['display_name']) ?>
                </span>
                <?php if (!empty($ib['color'])): ?>
                <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-50 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 border border-amber-200">
                    <?= htmlspecialchars($ib['color']) ?>
                </span>
                <?php endif; ?>
                <?php if (!empty($ib['size'])): ?>
                <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-blue-50 dark:bg-blue-950/80 text-blue-800 dark:text-blue-300 border border-blue-200">
                    <?= htmlspecialchars($ib['size']) ?>
                </span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php if (!empty($meta['note'])): ?>
            <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-medium bg-amber-50 dark:bg-amber-950/60 text-amber-900 dark:text-amber-200 border border-amber-200/80 max-w-[240px] truncate cursor-pointer" title="<?= htmlspecialchars($meta['note']) ?>" onclick="this.classList.toggle('truncate')">
                <i class="fas fa-sticky-note text-[8px] text-amber-600"></i><?= htmlspecialchars($meta['note']) ?>
            </span>
            <?php endif; ?>
            <?php $orderedProdNames = !empty($items) ? implode(', ', $items) : ($order['product_summary'] ?? 'Product'); ?>
            <div class="pt-0.5">
                <button type="button" 
                        data-copy="<?= htmlspecialchars($orderedProdNames, ENT_QUOTES, 'UTF-8') ?>" 
                        onclick="window.copyToClipboard(this.dataset.copy, this, event)" 
                        class="inline-flex items-center gap-1 text-[10px] text-slate-400 hover:text-emerald-600 transition cursor-pointer" 
                        title="অর্ডারকৃত প্রোডাক্টের নাম কপি করুন">
                    <i class="fa-regular fa-copy text-[10px]"></i> <span>পণ্য কপি</span>
                </button>
            </div>
        </div>
    </td>

    <!-- 5. Total (৳ COD) -->
    <td class="px-3.5 py-2.5 align-top whitespace-nowrap min-w-[75px]">
        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">৳</p>
        <p class="font-bold text-slate-900 dark:text-white text-sm leading-tight"><?= number_format((float)$order['total_amount'], 2) ?></p>
    </td>

    <!-- 6. Assigned To, Branch & Issue Forward -->
    <td class="px-3.5 py-2.5 align-top whitespace-nowrap min-w-[165px]">
        <?php
            $dtEmpName = trim((string)($order['assigned_employee_name'] ?? ''));
            $dtEmpPhone = trim((string)($order['assigned_employee_phone'] ?? ''));
            $dtBranch = trim((string)($order['branch_label'] ?? ($order['branch_name'] ?? 'মেইন ব্রাঞ্চ')));
            $dtIssuePayload = json_encode([
                'order_id' => $oid,
                'order_number' => (string)$order['order_number'],
                'employee_id' => (int)($order['assigned_employee_id'] ?? 0),
                'employee_name' => $dtEmpName !== '' ? $dtEmpName : 'আনঅ্যাসাইন্ড কর্মী',
                'employee_phone' => $dtEmpPhone,
                'branch_label' => $dtBranch,
                'customer_name' => (string)$order['customer_name'],
                'customer_phone' => $phone !== '' ? $phone : $rawPhone,
                'address' => $meta['clean_address'] ?: (string)$order['shipping_address'],
                'product_summary' => !empty($items) ? implode(', ', $items) : '১টি পণ্য',
                'consignment_id' => (string)($order['consignment_id'] ?? ''),
                'courier_provider' => (string)($order['courier_provider'] ?? ''),
                'total_amount' => (float)$order['total_amount'],
            ], JSON_UNESCAPED_UNICODE);
        ?>
        <div class="flex items-center gap-1.5 flex-wrap">
        <?php if (!empty($order['assigned_employee_id']) && $dtEmpName !== ''): ?>
            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 leading-snug flex items-center gap-1">
                <i class="fas fa-user-check text-emerald-600 text-[10px]"></i>
                <?= htmlspecialchars($dtEmpName) ?>
            </p>
        <?php else: ?>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                <i class="fas fa-globe text-[9px]"></i> উন্মুক্ত
            </span>
        <?php endif; ?>
            <button type="button" onclick='openParcelIssueModal(<?= htmlspecialchars($dtIssuePayload, ENT_QUOTES, "UTF-8") ?>)' class="px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-900/40 hover:bg-rose-100 dark:hover:bg-rose-950/50 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 text-[9.5px] font-black cursor-pointer transition active:scale-95" title="এমপ্লয়িকে পার্সেল ইস্যু/টাস্ক পাঠান">
                <i class="fas fa-paper-plane text-[8px]"></i> টাস্ক
            </button>
        </div>
        <div class="flex items-center gap-1.5 mt-1">
            <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[9.5px] font-bold bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800">
                <i class="fas fa-building text-[8px]"></i> <?= htmlspecialchars($dtBranch) ?>
            </span>
        </div>
        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 max-w-[160px] truncate" title="<?= htmlspecialchars($lpTitle) ?>">
            <?= htmlspecialchars($lpTitle) ?>
        </p>
    </td>

    <!-- 7. Courier Trust Radar -->
    <td class="px-3.5 py-2.5 align-top whitespace-nowrap min-w-[105px]">
        <?= employee_trust_badge_html($order) ?>
    </td>

    <!-- 8. Status Dropdown / Courier In-Transit -->
    <td class="px-3.5 py-2.5 align-top whitespace-nowrap min-w-[110px]">
        <?php if ($isPushed): ?>
            <?= employee_courier_stage_badge($order) ?>
        <?php else: ?>
        <label for="empStatusSelect_<?= $oid ?>" class="sr-only">অর্ডার #<?= $orderNumber ?> স্ট্যাটাস</label>
        <select id="empStatusSelect_<?= $oid ?>"
                name="order_status"
                aria-label="অর্ডার #<?= $orderNumber ?> স্ট্যাটাস"
                onchange="handleStatusChange(<?= $oid ?>, this.value, this)" 
                data-prev-status="<?= htmlspecialchars($normStatus) ?>"
                data-order-number="<?= $orderNumber ?>"
                class="px-2.5 py-1 text-xs font-bold rounded-full border cursor-pointer focus:outline-none focus:ring-2 focus:ring-orange-300 <?= employee_status_badge((string)$order['status']) ?>">
            <option value="new" <?= in_array($normStatus, ['new', 'pending'], true) ? 'selected' : '' ?>>New Order ▾</option>
            <option value="processing" <?= $normStatus === 'processing' ? 'selected' : '' ?>>Processing ▾</option>
            <option value="on_hold" <?= $normStatus === 'on_hold' ? 'selected' : '' ?>>On Hold ▾</option>
            <option value="canceled" <?= $normStatus === 'canceled' ? 'selected' : '' ?>>Canceled ▾</option>
        </select>
        <?php endif; ?>
    </td>

    <!-- 9. Actions (Responsive Natural Flow on Mobile, Sticky Right on Desktop) -->
    <td class="px-4 py-2.5 align-middle text-right whitespace-nowrap min-w-[140px] bg-white dark:bg-slate-900 group-hover:bg-slate-50 dark:hover:bg-slate-800 md:sticky md:right-0 md:z-10 md:shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.06)] transition-colors">
        <div class="flex items-center justify-end gap-1.5 flex-nowrap">
            <!-- 1. High-Priority 1-Click Copy Button (First in Line & Unmistakable) -->
            <button type="button" onclick="copyRowOrder(this, event)" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-indigo-300 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 text-indigo-700 dark:text-indigo-300 transition shadow-2xs cursor-pointer active:scale-95" title="১-ক্লিক সম্পূর্ণ কপি">
                <i class="fa-solid fa-copy text-xs"></i>
            </button>
            <button type="button" onclick="openEditOrderModal(<?= $oid ?>)" class="inline-flex items-center gap-1 rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50/80 dark:bg-amber-950/70 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-800 dark:text-amber-300 px-2.5 py-1 text-xs font-bold transition shadow-2xs cursor-pointer" title="অর্ডার এডিট">
                <i class="fa-solid fa-pen-to-square text-amber-600 dark:text-amber-400 text-xs"></i> <span>Edit</span>
            </button>
            <button type="button" onclick="viewOrder(<?= $oid ?>)" class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-white transition shadow-2xs cursor-pointer" title="বিস্তারিত দেখুন">
                <i class="fa-solid fa-eye text-xs"></i>
            </button>
            <?php if (!$isPushed): ?>
            <button type="button" onclick="quickDispatchSingle(<?= $oid ?>, '<?= htmlspecialchars((string)$order['order_number'], ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$order['customer_name'], ENT_QUOTES) ?>')" class="inline-flex items-center gap-1 rounded-lg border border-purple-300 dark:border-indigo-800 bg-purple-50 dark:bg-indigo-950 hover:bg-purple-100 dark:hover:bg-slate-800 text-purple-800 dark:text-indigo-300 px-2 py-1 text-xs font-bold transition shadow-2xs cursor-pointer active:scale-95" title="কুরিয়ারে পার্সেল বুকিং দিন">
                <i class="fa-solid fa-paper-plane text-purple-600 dark:text-indigo-400 text-xs"></i> <span>পুশ</span>
            </button>
            <?php else: ?>
            <a href="courier.php?search=<?= urlencode((string)$order['order_number']) ?>" class="inline-flex items-center gap-1 rounded-lg border border-sky-300 dark:border-cyan-800 bg-sky-50 dark:bg-cyan-950/60 hover:bg-sky-100 dark:hover:bg-slate-800 text-sky-800 dark:text-cyan-300 px-2.5 py-1 text-xs font-bold transition shadow-2xs" title="কুরিয়ার ট্র্যাক">
                <i class="fa-solid fa-location-dot text-sky-600 dark:text-cyan-400 text-xs"></i> <span>Track</span>
            </a>
            <?php endif; ?>
        </div>
    </td>
</tr>
