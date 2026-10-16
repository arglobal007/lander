<?php
declare(strict_types=1);

/**
 * Component: Dashboard Recent Order Table Row
 * Modular component extracted from admin/includes/components/dashboard_recent_orders.php respecting Rule 3.
 * 
 * @version 1.0.0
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
$timeStr = !empty($order['order_date']) ? date('h:i A, d M', strtotime((string)$order['order_date'])) : '—';
$district = (string)($order['detected_district'] ?? 'বাংলাদেশ');

$fGroups = ['all'];
if (!$hasCid && !in_array($oStat, ['cancelled', 'canceled', 'delivered'], true)) $fGroups[] = 'unbooked';
if (in_array($cStat, ['in_transit', 'transit', 'in_review', 'pending', 'picked_up'], true) || $oStat === 'shipped') $fGroups[] = 'transit';
if ($cStat === 'delivered' || $oStat === 'delivered') $fGroups[] = 'delivered';
if (in_array($oStat, ['cancelled', 'canceled', 'hold'], true) || in_array($cStat, ['returned', 'return_received', 'lost', 'cancelled'], true)) $fGroups[] = 'issues';

$badgeClass = match($oStat) {
    'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
    'processing' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
    'shipped', 'courier' => 'bg-blue-50 text-blue-700 border-blue-200',
    'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'cancelled', 'canceled' => 'bg-rose-50 text-rose-700 border-rose-200',
    'hold' => 'bg-purple-50 text-purple-700 border-purple-200',
    default => 'bg-slate-100 text-slate-700 border-slate-200'
};
$statusLabel = match($oStat) {
    'pending' => 'পেন্ডিং', 'processing' => 'প্রসেসিং', 'shipped', 'courier' => 'শিপড',
    'delivered' => 'ডেলিভার্ড', 'cancelled', 'canceled' => 'বাতিল', 'hold' => 'হোল্ড', default => strtoupper($oStat)
};
$provBadge = match($provider) {
    'steadfast' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'pathao' => 'bg-rose-50 text-rose-700 border-rose-200', default => 'bg-slate-100 text-slate-700 border-slate-200'
};
$cStatLabel = match($cStat) {
    'in_transit', 'transit' => 'পথে আছে (In Transit)', 'delivered' => 'ডেলিভার্ড (Delivered)',
    'cancelled', 'canceled' => 'বাতিল (Canceled)', 'returned', 'return_received' => 'রিটার্ন (Returned)',
    'in_review', 'pending' => 'পেন্ডিং পিকআপ', default => $cStat ? ucfirst($cStat) : 'প্রসেসিং'
};
?>
<tr class="hover:bg-slate-50/80 transition group" data-order-row data-filter-group="<?= implode(' ', $fGroups) ?>">
    <td class="px-4 py-3">
        <a href="orders.php?search=<?= urlencode((string)$orderCode) ?>" class="font-mono font-black text-slate-800 hover:text-orange-600 transition block">
            #<?= htmlspecialchars((string)$orderCode) ?>
        </a>
        <span class="text-[10px] text-slate-400 font-normal"><?= htmlspecialchars($timeStr) ?></span>
    </td>
    <td class="px-4 py-3">
        <div class="font-bold text-slate-800 truncate max-w-[140px]"><?= htmlspecialchars((string)($order['customer_name'] ?: 'অজ্ঞাত গ্রাহক')) ?></div>
        <div class="flex items-center gap-1.5 mt-0.5">
            <?php if ($cleanPhone !== ''): ?>
                <a href="https://wa.me/88<?= $cleanPhone ?>" target="_blank" class="text-[10px] font-mono text-emerald-600 hover:text-emerald-700 font-bold flex items-center gap-0.5" title="WhatsApp চ্যাট">
                    <i class="fa-brands fa-whatsapp text-xs"></i>
                    <span><?= htmlspecialchars(substr($cleanPhone, -11)) ?></span>
                </a>
            <?php endif; ?>
            <span class="bg-slate-100 text-slate-600 px-1.5 py-0.2 rounded text-[9px] font-bold">📍 <?= htmlspecialchars($district) ?></span>
        </div>
    </td>
    <td class="px-4 py-3 text-slate-600 text-[11px]">
        <div class="truncate max-w-[150px] font-medium" title="<?= htmlspecialchars((string)($order['items_summary'] ?: 'আইটেম')) ?>">
            <?= htmlspecialchars((string)($order['items_summary'] ?: 'আইটেম')) ?>
        </div>
    </td>
    <td class="px-4 py-3">
        <span class="font-black text-slate-900 block"><?= htmlspecialchars($amountFormatted) ?></span>
        <?php if ($isAdvance): ?>
            <span class="text-[9px] font-black px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">অগ্রিম পেইড</span>
        <?php else: ?>
            <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-50 text-amber-700 border border-amber-200">COD</span>
        <?php endif; ?>
    </td>
    <td class="px-4 py-3">
        <span class="<?= $badgeClass ?> px-2 py-0.5 rounded-md text-[10px] font-black border uppercase tracking-wider inline-flex items-center gap-1">
            <?= htmlspecialchars($statusLabel) ?>
        </span>
    </td>
    <td class="px-4 py-3">
        <?php if ($hasCid): ?>
            <div class="flex items-center gap-1">
                <span class="<?= $provBadge ?> px-1.5 py-0.2 rounded text-[9px] font-black uppercase border"><?= strtoupper($provider ?: 'কুরিয়ার') ?></span>
                <button type="button" onclick="navigator.clipboard.writeText('<?= $cid ?>'); this.innerText='কপি!'; setTimeout(() => this.innerText='#<?= $cid ?>', 1200);" class="font-mono text-[10px] font-bold text-slate-700 hover:text-orange-600 cursor-pointer" title="কপি করুন">
                    #<?= htmlspecialchars($cid) ?>
                </button>
            </div>
            <span class="text-[10px] text-slate-500 font-medium block mt-0.5"><?= htmlspecialchars($cStatLabel) ?></span>
        <?php else: ?>
            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">
                <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> বুকিং বাকি
            </span>
            <a href="courier_hub.php?search=<?= urlencode((string)$orderCode) ?>" class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold block mt-0.5">বুক করুন &rarr;</a>
        <?php endif; ?>
    </td>
    <td class="px-4 py-3 text-slate-700 text-[11px]">
        <?php if (!empty($order['employee_name'])): ?>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">
                <i class="fa-solid fa-user-check text-slate-400"></i> <?= htmlspecialchars((string)$order['employee_name']) ?>
            </span>
        <?php else: ?>
            <span class="text-slate-400 text-[10px] italic">অটো-সিস্টেম</span>
        <?php endif; ?>
    </td>
    <td class="px-4 py-3 text-right">
        <div class="inline-flex items-center gap-1">
            <a href="../invoice.php?<?= !empty($order['access_token']) ? ('token=' . urlencode((string)$order['access_token'])) : ('order_id=' . (int)$order['id']) ?>" target="_blank" class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 hover:bg-orange-600 hover:text-white transition flex items-center justify-center text-xs shadow-2xs" title="ক্যাশমেমো প্রিন্ট">
                <i class="fa-solid fa-print"></i>
            </a>
            <a href="orders.php?search=<?= urlencode((string)$orderCode) ?>" class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 hover:bg-orange-600 hover:text-white transition flex items-center justify-center text-xs shadow-2xs" title="অর্ডার দেখুন ও এডিট">
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </td>
</tr>
