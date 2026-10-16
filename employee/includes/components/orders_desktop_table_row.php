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
$itemBadges = array_map(static fn($p) => employee_detect_variant((string)$p, $meta['size']), $items);
$copyItems = $buildCopyItems($itemBadges, $items);
$copyText = employee_build_copy_text($order, $copyItems, $meta);
$rawPhone = (string)$order['customer_phone'];
$phone = employee_clean_phone($rawPhone);
$normStatus = employee_normalize_status((string)$order['status']);
$orderNumber = htmlspecialchars((string)$order['order_number']);
$lpTitle = trim((string)($order['landing_page_title'] ?? ''));
if ($lpTitle === '') $lpTitle = 'Direct Storefront';
$isPushed = employee_is_courier_pushed($order);
?>
<tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors" data-order-id="<?= $oid ?>">
    <!-- 1. Checkbox Selection -->
    <td class="px-3.5 py-2.5 align-middle text-center w-10 min-w-[40px]">
        <input type="checkbox" class="order-select rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer" value="<?= $oid ?>">
    </td>

    <!-- 2. Order Number & Date -->
    <td class="px-4 py-2.5 align-top whitespace-nowrap min-w-[130px]">
        <p class="font-bold text-slate-900 dark:text-white text-xs font-mono">#<?= $orderNumber ?></p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5"><?= employee_format_order_date($order['order_date'] ?? null) ?></p>
    </td>

    <!-- 3. Customer Info & Quick Contact -->
    <td class="px-4 py-2.5 align-top whitespace-nowrap min-w-[160px]">
        <div class="flex items-center gap-1 flex-wrap">
            <span class="font-semibold text-slate-900 dark:text-white text-xs"><?= htmlspecialchars((string)$order['customer_name']) ?></span>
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
        </div>
    </td>

    <!-- 4. Products & Variants -->
    <td class="px-4 py-2.5 align-top min-w-[240px]">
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
        </div>
    </td>

    <!-- 5. Total (৳ COD) -->
    <td class="px-4 py-2.5 align-top whitespace-nowrap min-w-[90px]">
        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">৳</p>
        <p class="font-bold text-slate-900 dark:text-white text-sm leading-tight"><?= number_format((float)$order['total_amount'], 2) ?></p>
    </td>

    <!-- 6. Assigned To & Landing Page -->
    <td class="px-4 py-2.5 align-top whitespace-nowrap min-w-[150px]">
        <?php if (!empty($order['assigned_employee_id']) && !empty($order['assigned_employee_name'])): ?>
            <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 leading-snug flex items-center gap-1">
                <i class="fas fa-user-check text-emerald-600 text-[10px]"></i>
                <?= htmlspecialchars((string)$order['assigned_employee_name']) ?>
            </p>
        <?php else: ?>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                <i class="fas fa-globe text-[9px]"></i> উন্মুক্ত (New)
            </span>
        <?php endif; ?>
        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 max-w-[150px] truncate" title="<?= htmlspecialchars($lpTitle) ?>">
            <?= htmlspecialchars($lpTitle) ?>
        </p>
    </td>

    <!-- 7. Courier Trust Radar -->
    <td class="px-4 py-2.5 align-top whitespace-nowrap min-w-[130px]">
        <?= employee_trust_badge_html($order) ?>
    </td>

    <!-- 8. Status Dropdown / Courier In-Transit -->
    <td class="px-4 py-2.5 align-top whitespace-nowrap min-w-[125px]">
        <?php if ($isPushed): ?>
            <?= employee_courier_stage_badge($order) ?>
        <?php else: ?>
        <select onchange="handleStatusChange(<?= $oid ?>, this.value, this)" 
                data-prev-status="<?= htmlspecialchars($normStatus) ?>"
                data-order-number="<?= $orderNumber ?>"
                class="px-2.5 py-1 text-xs font-bold rounded-full border cursor-pointer focus:outline-none focus:ring-2 focus:ring-orange-300 <?= employee_status_badge((string)$order['status']) ?>">
            <option value="new" <?= in_array($normStatus, ['new', 'pending'], true) ? 'selected' : '' ?>>Pending ▾</option>
            <option value="processing" <?= $normStatus === 'processing' ? 'selected' : '' ?>>Processing ▾</option>
            <option value="on_hold" <?= $normStatus === 'on_hold' ? 'selected' : '' ?>>On Hold ▾</option>
            <option value="canceled" <?= $normStatus === 'canceled' ? 'selected' : '' ?>>Canceled ▾</option>
        </select>
        <?php endif; ?>
    </td>

    <!-- 9. Actions -->
    <td class="px-4 py-2.5 align-middle text-right whitespace-nowrap min-w-[160px]">
        <div class="flex items-center justify-end gap-1.5 flex-nowrap">
            <button type="button" onclick="openEditOrderModal(<?= $oid ?>)" class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50/80 hover:bg-amber-100 text-amber-800 px-2.5 py-1 text-xs font-bold transition shadow-2xs cursor-pointer" title="অর্ডার এডিট">
                <i class="fa-solid fa-pen-to-square text-amber-600 text-xs"></i> <span>Edit</span>
            </button>
            <button type="button" onclick="viewOrder(<?= $oid ?>)" class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-indigo-600 transition shadow-2xs cursor-pointer" title="বিস্তারিত দেখুন">
                <i class="fa-solid fa-eye text-xs"></i>
            </button>
            <button type="button" onclick="copyRowOrder(this, event)" data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-indigo-200 bg-indigo-50/80 hover:bg-indigo-100 text-indigo-700 transition shadow-2xs cursor-pointer" title="১-ক্লিক সম্পূর্ণ কপি">
                <i class="fa-solid fa-receipt text-xs"></i>
            </button>
            <?php if ($isPushed): ?>
            <a href="courier.php?search=<?= urlencode((string)$order['order_number']) ?>" class="inline-flex items-center gap-1 rounded-lg border border-sky-300 bg-sky-50 hover:bg-sky-100 text-sky-800 px-2.5 py-1 text-xs font-bold transition shadow-2xs" title="কুরিয়ার ট্র্যাক">
                <i class="fa-solid fa-location-dot text-sky-600 text-xs"></i> <span>Track</span>
            </a>
            <?php else: ?>
            <button type="button" onclick="quickDispatchSingle(<?= $oid ?>, 'steadfast')" class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 text-emerald-800 px-2 py-1 text-xs font-bold transition shadow-2xs cursor-pointer" title="Send to Steadfast">
                <i class="fa-solid fa-truck-fast text-emerald-600 text-xs"></i> <span class="text-[11px]">SF</span>
            </button>
            <button type="button" onclick="quickDispatchSingle(<?= $oid ?>, 'pathao')" class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50/70 hover:bg-red-100 text-red-700 px-2 py-1 text-xs font-bold transition shadow-2xs cursor-pointer" title="Send to Pathao">
                <i class="fa-solid fa-motorcycle text-red-600 text-xs"></i> <span class="text-[11px]">Pathao</span>
            </button>
            <?php endif; ?>
        </div>
    </td>
</tr>
