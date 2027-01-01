<?php
declare(strict_types=1);

/**
 * Component: Master Executive Operations & Courier Command Table Row
 * High-density unified row displaying Order, Customer, Courier & Staff Accountability.
 * Strictly Rule 3 Compliant (< 190 lines).
 * 
 * @version 2.0.0
 */

if (!isset($order) || !is_array($order)) {
    return;
}

$orderCode = $order['order_number'] ?: ('#' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT));
$oStat = strtolower((string)($order['status'] ?? ''));
$cStat = strtolower((string)($order['courier_status'] ?? ''));
$cid = trim((string)($order['consignment_id'] ?? ''));
$hasCid = ($cid !== '');
$provider = strtolower((string)($order['courier_provider'] ?? ''));
$amountFormatted = AdminDashboardService::formatBdt((float)$order['total_amount']);
$isAdvance = ((float)($order['rto_advance_paid'] ?? 0)) > 0;
$cleanPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
$waPhone = str_starts_with($cleanPhone, '880') ? $cleanPhone : (str_starts_with($cleanPhone, '0') ? ('88' . $cleanPhone) : ('880' . $cleanPhone));
$waStore = !empty($projectName) ? $projectName : 'মিষ্টি রানী শপ';
$cName = (string)($order['customer_name'] ?: 'সম্মানিত গ্রাহক');
$iSum = (string)($order['items_summary'] ?: 'অর্ডারের পণ্য');
$waMsg = "🌸 আসসালামু আলাইকুম " . $cName . "!\n" . $waStore . " এ আপনার অর্ডারটি কনফার্ম করা হয়েছে।\n\n📦 অর্ডার নং: " . $orderCode . "\n🛍️ পণ্য: " . $iSum . "\n💵 মোট বিল (COD): " . $amountFormatted . "\n🚚 ডেলিভারি: আগামী ২-৩ দিনের মধ্যে ইনশাআল্লাহ পেয়ে যাবেন।\n\nপার্সেলটি পৌঁছালে চেক করে রিসিভ করার অনুরোধ রইল। ধন্যবাদ! 💖";
$waUrl = $cleanPhone !== '' ? ("https://wa.me/{$waPhone}?text=" . rawurlencode($waMsg)) : '#';
$timeStr = !empty($order['order_date']) ? date('h:i A, d M', strtotime((string)$order['order_date'] . ' UTC')) : '—';
$relAge = (string)($order['relative_age'] ?? '');
$isFresh = !empty($order['is_fresh']);
$district = (string)($order['detected_district'] ?? 'বাংলাদেশ');
$notes = trim((string)($order['notes'] ?? ''));

$fGroups = ['all'];
$isIssue = in_array($oStat, ['cancelled', 'canceled', 'hold'], true) || in_array($cStat, ['returned', 'return_received', 'lost', 'cancelled', 'canceled'], true);
$isDeliv = ($cStat === 'delivered' || $oStat === 'delivered');
if (!$hasCid && !in_array($oStat, ['cancelled', 'canceled', 'delivered'], true)) $fGroups[] = 'unbooked';
if (!$isIssue && !$isDeliv && (in_array($oStat, ['shipped', 'courier'], true) || in_array($cStat, ['in_transit', 'transit', 'in_review', 'pending', 'picked_up', 'pickup_requested', 'at_the_sorting_hub', 'pickup_pending', 'assigned_for_pickup', 'picked', 'assigned_for_delivery', 'delivery_ongoing'], true))) $fGroups[] = 'transit';
if ($isDeliv) $fGroups[] = 'delivered';
if ($isIssue) $fGroups[] = 'issues';

$badgeClass = match($oStat) {
    'new', 'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
    'processing' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
    'shipped', 'courier' => 'bg-blue-50 text-blue-700 border-blue-200',
    'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'cancelled', 'canceled' => 'bg-rose-50 text-rose-700 border-rose-200',
    'hold' => 'bg-purple-50 text-purple-700 border-purple-200',
    default => 'bg-slate-100 text-slate-700 border-slate-200'
};
$statusLabel = match($oStat) {
    'new', 'pending' => 'নিউ অর্ডার', 'processing', 'confirmed' => 'প্রসেসিং / কনফার্ম',
    'shipped', 'courier', 'assigned_for_delivery', 'in_transit', 'delivering' => 'পথে আছে',
    'delivered', 'delivery', 'complete', 'completed', 'partial_delivered' => 'ডেলিভার্ড',
    'cancelled', 'canceled', 'cancel' => 'বাতিল', 'hold', 'on_hold' => 'অন হোল্ড (কল হোল্ড)',
    'returned', 'return', 'return_received', 'return_in_transit' => 'রিটার্ন',
    default => 'অন্যান্য স্ট্যাটাস'
};
$provBadge = match($provider) {
    'steadfast' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'pathao' => 'bg-rose-50 text-rose-700 border-rose-200', default => 'bg-slate-100 text-slate-700 border-slate-200'
};
$cStatLabel = match($cStat) {
    'in_transit', 'transit', 'at_the_sorting_hub', 'delivery_ongoing', 'assigned_for_delivery' => 'পথে আছে (In Transit)',
    'delivered' => 'ডেলিভার্ড (Delivered)',
    'cancelled', 'canceled' => 'বাতিল (Canceled)',
    'returned', 'return_received' => 'রিটার্ন (Returned)',
    'in_review', 'pending', 'pickup_requested', 'pickup_pending', 'assigned_for_pickup', 'picked' => 'পিকআপ / রিকোয়েস্ট',
    'on_hold', 'hold', 'delivery_on_hold' => 'অন হোল্ড', 'not_configured' => 'সেটআপ করা নেই', default => $cStat ? 'কুরিয়ার স্ট্যাটাস আপডেট হচ্ছে' : 'প্রসেসিং'
};
$cStatClass = match($cStat) {
    'in_transit', 'transit', 'at_the_sorting_hub', 'delivery_ongoing', 'assigned_for_delivery', 'pickup_requested', 'picked' => 'text-blue-600',
    'delivered' => 'text-emerald-600',
    'cancelled', 'canceled', 'returned', 'return_received' => 'text-rose-600',
    default => 'text-slate-500'
};
$cStatIcon = match($cStat) {
    'in_transit', 'transit', 'at_the_sorting_hub', 'delivery_ongoing', 'assigned_for_delivery', 'pickup_requested', 'picked' => 'fa-solid fa-truck-fast text-blue-500',
    'delivered' => 'fa-solid fa-circle-check text-emerald-500',
    'cancelled', 'canceled' => 'fa-solid fa-ban text-rose-500',
    'returned', 'return_received' => 'fa-solid fa-rotate-left text-rose-500',
    default => 'fa-solid fa-clock text-slate-400'
};
// Cancelled/test orders must never show courier booking links (same guard as Orders page).
$isCourierBookable = !in_array($oStat, ['cancelled', 'canceled', 'cancel'], true)
    && preg_match('/^\s*TEST(\s*$|\s+ORDER(\s|[-:(]|$)|\s*[-:]\s*CANCEL)/i', (string)($order['customer_name'] ?? '')) !== 1;
$searchStr = strtolower($orderCode . ' ' . (string)($order['customer_name'] ?? '') . ' ' . $cleanPhone . ' ' . $district . ' ' . $cid . ' ' . (string)($order['employee_name'] ?? ''));
?>
<tr class="hover:bg-slate-50/80 transition group" data-order-row data-filter-group="<?= implode(' ', $fGroups) ?>" data-order-search="<?= htmlspecialchars($searchStr) ?>">
    <!-- 1. Order Code & Relative Age -->
    <td class="px-1.5 py-2 whitespace-nowrap">
        <div class="flex items-center gap-1">
            <a href="orders.php?search=<?= urlencode((string)$orderCode) ?>" class="font-mono font-black text-slate-900 hover:text-orange-600 transition block text-[11px]">
                #<?= htmlspecialchars(ltrim((string)$orderCode, '#')) ?>
            </a>
            <button type="button" onclick="window.copyToClipboard('<?= $orderCode ?>', this, event);" class="text-slate-400 hover:text-orange-600 transition text-[10px]" title="অর্ডার কোড কপি">
                <i class="fa-regular fa-copy"></i>
            </button>
        </div>
        <div class="flex items-center gap-1 mt-0.5">
            <span class="text-[9.5px] text-slate-400 font-normal"><?= htmlspecialchars($timeStr) ?></span>
            <?php if ($relAge !== ''): ?>
                <span class="text-[8.5px] font-bold px-1 py-0.2 rounded <?= $isFresh ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' ?>">
                    <?= $isFresh ? '<span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse mr-0.5"></span>' : '' ?><?= htmlspecialchars($relAge) ?>
                </span>
            <?php endif; ?>
        </div>
    </td>

    <!-- 2. Customer & Location -->
    <td class="px-1.5 py-2">
        <div class="font-bold text-slate-800 truncate text-[11px]" style="max-width: 88px;" title="<?= htmlspecialchars($cName) ?>">
            <?= htmlspecialchars($cName) ?>
        </div>
        <div class="flex items-center gap-1 mt-0.5">
            <?php if ($cleanPhone !== ''): ?>
                <a href="<?= $waUrl ?>" target="_blank" class="text-[9.5px] font-mono text-[#25D366] hover:text-emerald-700 font-bold flex items-center gap-0.5 bg-emerald-50/70 hover:bg-emerald-100/70 px-1 py-0.5 rounded transition" title="WhatsApp কনফার্মেশন পাঠান">
                    <i class="fa-brands fa-whatsapp text-[9px]"></i>
                    <span><?= htmlspecialchars(substr($cleanPhone, -11)) ?></span>
                </a>
            <?php endif; ?>
            <span class="bg-slate-100 text-slate-600 px-1 py-0.5 rounded text-[8.5px] font-bold truncate max-w-[44px]"><?= htmlspecialchars($district) ?></span>
        </div>
    </td>

    <!-- 3. Products Summary -->
    <td class="px-1.5 py-2 text-slate-600 text-[10.5px]">
        <div class="truncate font-medium" style="max-width: 88px;" title="<?= htmlspecialchars($iSum) ?>">
            <?= htmlspecialchars($iSum) ?>
        </div>
    </td>

    <!-- 4. Billing & COD -->
    <td class="px-1.5 py-2 whitespace-nowrap">
        <span class="font-black text-slate-900 block text-[11px]"><?= htmlspecialchars($amountFormatted) ?></span>
        <?php if ($isAdvance): ?>
            <span class="text-[8.5px] font-black px-1 py-0.2 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">অগ্রিম</span>
        <?php else: ?>
            <span class="text-[8.5px] font-bold px-1 py-0.2 rounded bg-amber-50 text-amber-700 border border-amber-200">COD</span>
        <?php endif; ?>
    </td>

    <!-- 5. Order Status & Cancellation Note -->
    <td class="px-1.5 py-2">
        <span class="<?= $badgeClass ?> px-1.5 py-0.5 rounded-md text-[9.5px] font-black border uppercase tracking-wider inline-flex items-center gap-1">
            <?= htmlspecialchars($statusLabel) ?>
        </span>
        <?php if (($oStat === 'cancelled' || $oStat === 'canceled' || $oStat === 'hold') && $notes !== ''): ?>
            <div class="text-[8.5px] text-rose-600 font-bold mt-0.5 max-w-[80px] truncate" title="<?= htmlspecialchars($notes) ?>">
                <i class="fa-solid fa-circle-info"></i> <?= htmlspecialchars($notes) ?>
            </div>
        <?php endif; ?>
    </td>

    <!-- 6. Courier Logistics & Tracking -->
    <td class="px-1.5 py-2 whitespace-nowrap">
        <?php if ($hasCid): ?>
            <div class="flex items-center gap-1">
                <span class="<?= $provBadge ?> px-1 py-0.2 rounded text-[8.5px] font-black uppercase border">
                    <?= strtoupper($provider ?: 'কুরিয়ার') ?>
                </span>
                <button type="button" onclick="window.copyToClipboard('<?= $cid ?>', this, event);" class="font-mono text-[9.5px] font-bold text-slate-700 hover:text-orange-600 bg-white border border-slate-200 px-1 py-0.5 rounded cursor-pointer flex items-center gap-0.5 shadow-2xs" title="CID কপি">
                    <span>#<?= htmlspecialchars($cid) ?></span>
                    <i class="fa-regular fa-copy text-[8px] text-slate-400"></i>
                </button>
            </div>
            <div class="flex items-center gap-1 mt-0.5 text-[9.5px] font-bold <?= $cStatClass ?> max-w-[110px] truncate" title="<?= htmlspecialchars($cStatLabel) ?>">
                <i class="<?= $cStatIcon ?> text-[8.5px] shrink-0"></i>
                <span class="truncate"><?= htmlspecialchars($cStatLabel) ?></span>
            </div>
        <?php elseif ($isCourierBookable): ?>
            <div class="flex items-center gap-1">
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 text-[9.5px] font-bold">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> বুকিং বাকি
                </span>
                <a href="orders.php?search=<?= urlencode((string)$orderCode) ?>" class="text-[9.5px] text-orange-600 hover:text-orange-700 font-black hover:underline flex items-center gap-0.5" title="অর্ডারটি কুরিয়ারে বুক করুন">
                    <span>বুক</span>
                    <i class="fa-solid fa-arrow-right text-[8px]"></i>
                </a>
            </div>
        <?php endif; ?>
    </td>

    <!-- 7. Assigned Staff -->
    <td class="px-1.5 py-2 text-slate-700 text-[10.5px] whitespace-nowrap">
        <?php if (!empty($order['employee_name'])): ?>
            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200/80 text-[9.5px] font-bold truncate" style="max-width: 72px;" title="<?= htmlspecialchars((string)$order['employee_name']) ?>">
                <i class="fa-solid fa-user-check text-slate-500 shrink-0"></i>
                <span class="truncate"><?= htmlspecialchars((string)$order['employee_name']) ?></span>
            </span>
        <?php else: ?>
            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[9.5px] font-bold">
                <i class="fa-regular fa-clock text-amber-500"></i> বাকি
            </span>
        <?php endif; ?>
    </td>

    <!-- 8. Actions -->
    <td class="px-1.5 py-2 text-right whitespace-nowrap">
        <div class="inline-flex items-center gap-1">
            <a href="../invoice.php?<?= !empty($order['access_token']) ? ('token=' . urlencode((string)$order['access_token'])) : ('order_id=' . (int)$order['id']) ?>" target="_blank" class="w-6 h-6 rounded-lg bg-slate-100 text-slate-600 hover:bg-orange-600 hover:text-white transition flex items-center justify-center text-[11px] shadow-2xs" title="ক্যাশমেমো প্রিন্ট">
                <i class="fa-solid fa-print"></i>
            </a>
            <a href="orders.php?search=<?= urlencode((string)$orderCode) ?>" class="w-6 h-6 rounded-lg bg-slate-100 text-slate-600 hover:bg-orange-600 hover:text-white transition flex items-center justify-center text-[11px] shadow-2xs" title="অর্ডার দেখুন ও এডিট">
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </td>
</tr>
