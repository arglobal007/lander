<?php
declare(strict_types=1);

/**
 * Individual A4 Parcel Sticker Card Partial
 * @var array $ord
 * @var callable $getBrand
 */
$ordId = (int)$ord['id'];
$ordNum = htmlspecialchars((string)($ord['order_number'] ?: $ordId));
$custName = htmlspecialchars((string)$ord['customer_name']);
$custPhone = htmlspecialchars((string)$ord['customer_phone']);
$address = htmlspecialchars((string)$ord['shipping_address']);
$items = htmlspecialchars((string)($ord['items_summary'] ?: 'Standard Package'));
$amount = number_format((float)$ord['total_amount'], 0);
$cid = htmlspecialchars((string)($ord['consignment_id'] ?: 'DISPATCH-REQ'));
$prov = strtoupper((string)($ord['courier_provider'] ?: 'COURIER'));
$note = trim((string)($ord['last_note'] ?? ''));
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
?>
<div class="sticker-card">
    <div class="flex items-center justify-between border-b border-slate-300 pb-1">
        <div class="leading-tight">
            <div class="text-[11px] font-black text-slate-900 tracking-tight uppercase"><?= htmlspecialchars((string)$cardBrand['name']) ?></div>
            <div class="text-[9px] font-mono text-slate-500"><?= htmlspecialchars((string)$cardBrand['phone']) ?></div>
        </div>
        <div class="text-right leading-tight">
            <span class="text-[10px] font-mono font-extrabold bg-slate-900 text-white px-1.5 py-0.5 rounded">#<?= $ordNum ?></span>
            <div class="text-[8px] font-mono font-bold text-slate-600 mt-0.5"><?= $prov ?>: <?= $cid ?></div>
        </div>
    </div>
    <div class="my-0.5 space-y-0.5">
        <div class="text-[12px] font-bold text-slate-900 leading-tight truncate"><?= $custName ?></div>
        <div class="text-[12px] font-mono font-black text-slate-900 tracking-wide leading-none"><?= $custPhone ?></div>
        <div class="text-[9.5px] text-slate-700 leading-tight line-clamp-2"><?= $address ?></div>
    </div>
    <div class="bg-slate-50 border border-slate-200 rounded p-1 text-[9px] leading-tight space-y-0.5">
        <div class="font-bold text-slate-800 line-clamp-1"><i class="fa-solid fa-box text-slate-400 mr-0.5"></i> <?= $items ?></div>
        <?php if ($note !== ''): ?>
            <div class="text-rose-700 font-extrabold text-[9px] leading-snug">নোট: <?= htmlspecialchars($note) ?></div>
        <?php endif; ?>
    </div>
    <div class="flex items-center justify-between pt-1 border-t border-slate-300">
        <canvas id="qr-<?= $ordId ?>" width="52" height="52" class="w-12 h-12 shrink-0 border border-slate-200 rounded p-0.5 bg-white"></canvas>
        <div class="text-right pl-2">
            <span class="text-[8px] font-bold uppercase text-slate-500 block leading-none">CASH ON DELIVERY</span>
            <div class="text-[15px] font-mono font-black text-slate-900 leading-tight">৳<?= $amount ?></div>
            <span class="text-[8px] font-bold text-emerald-800 bg-emerald-100 px-1 py-0.2 rounded">চেক করে নিন</span>
        </div>
    </div>
</div>
