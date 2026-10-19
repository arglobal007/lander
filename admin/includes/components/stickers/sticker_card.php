<?php
declare(strict_types=1);

/**
 * Individual A4 Parcel Sticker Card Partial
 * Global Enterprise Logistics Standard (< 100 lines).
 * Features Dual-Tag (1D Code 128 + 2D QR), Hub Routing Stamp & 10-Foot COD Block.
 * @var array $ord
 * @var callable $getBrand
 */
$ordId = (int)$ord['id'];
$ordNum = htmlspecialchars((string)($ord['order_number'] ?: $ordId));
$custName = htmlspecialchars((string)$ord['customer_name']);

// Rider protection & privacy masking: First 3 and last 3/4 digits visible, middle masked
$rawPhone = preg_replace('/\D+/', '', (string)$ord['customer_phone']);
if (strlen($rawPhone) === 13 && str_starts_with($rawPhone, '880')) {
    $rawPhone = substr($rawPhone, 2);
}
if (strlen($rawPhone) >= 11) {
    $maskedPhone = substr($rawPhone, 0, 3) . '•••••' . substr($rawPhone, -3);
} else {
    $maskedPhone = (string)$ord['customer_phone'];
}
$custPhone = htmlspecialchars($maskedPhone);

// Smart auto-condensed address: strip extraneous delivery charge text and trim neatly
$rawAddress = (string)$ord['shipping_address'];
$cleanAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge)[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s]+$/u', '', preg_replace('/\s+/', ' ', $cleanAddress)));
if (mb_strlen($cleanAddress) > 85) {
    $cleanAddress = mb_substr($cleanAddress, 0, 82) . '...';
}
$address = htmlspecialchars($cleanAddress);

// Extract routing hub (District & Thana) for 1-second warehouse sorting
$hubTag = 'BANGLADESH';
if (preg_match('/(?:জেলা|jela|district)\s*[:\s-]*([^,\/]+)/iu', $rawAddress, $m)) {
    $dist = trim($m[1]); $thana = '';
    if (preg_match('/(?:থানা|thana|upazila|উপজেলা)\s*[:\s-]*([^,\/]+)/iu', $rawAddress, $tm)) {
        $thana = trim($tm[1]);
    }
    $hubTag = mb_strtoupper($thana ? "{$dist} • {$thana}" : $dist);
} elseif (preg_match('/(?:থানা|thana)\s*[:\s-]*([^,\/]+)/iu', $rawAddress, $tm)) {
    $hubTag = mb_strtoupper(trim($tm[1]));
} else {
    $districts = ['ঢাকা', 'চট্টগ্রাম', 'রাজশাহী', 'খুলনা', 'বরিশাল', 'সিলেট', 'রংপুর', 'ময়মনসিংহ', 'পাবনা', 'বগুড়া', 'কুমিল্লা', 'গাজীপুর', 'নারায়ণগঞ্জ', 'যশোর'];
    foreach ($districts as $d) {
        if (mb_stripos($rawAddress, $d) !== false) { $hubTag = mb_strtoupper($d); break; }
    }
}
if (mb_strlen($hubTag) > 20) { $hubTag = mb_substr($hubTag, 0, 18) . '..'; }

$rawItems = (string)($ord['items_summary'] ?: 'Standard Package');
$cleanItems = preg_replace('/\s*\([^)]*ডেলিভারি[^)]*\)/iu', '', $rawItems);
$items = htmlspecialchars(trim(preg_replace('/\s+/', ' ', $cleanItems)));

$amount = number_format((float)$ord['total_amount'], 0);
$cid = htmlspecialchars((string)($ord['consignment_id'] ?: 'DISPATCH-REQ'));
$prov = strtoupper((string)($ord['courier_provider'] ?: 'COURIER'));
$note = trim((string)($ord['last_note'] ?? ''));
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$brandName = htmlspecialchars((string)$cardBrand['name']);
?>
<div class="sticker-card">
    <!-- Zone 1: Logistics Routing & 1D Laser Barcode -->
    <div class="border-b border-slate-900 pb-0.5 leading-none">
        <div class="flex items-center justify-between text-[8px] font-black uppercase tracking-tight text-slate-900 mb-0.5">
            <span class="truncate pr-1"><i class="fa-solid fa-store text-slate-500 mr-0.5"></i><?= $brandName ?></span>
            <span class="shrink-0 bg-slate-900 text-white px-1 py-0.2 rounded font-mono text-[7px]"><?= $prov ?> • <?= htmlspecialchars($hubTag) ?></span>
        </div>
        <div class="flex items-center justify-between gap-1">
            <svg id="barcode-<?= $ordId ?>" class="h-4.5 max-w-[130px]"></svg>
            <div class="text-right font-mono font-black text-slate-950 text-[8.5px] leading-tight shrink-0">
                <div>#<?= $ordNum ?></div>
                <div class="text-[6.5px] text-slate-500 font-bold"><?= $cid ?></div>
            </div>
        </div>
    </div>

    <!-- Zone 2: Recipient / Ship To -->
    <div class="my-0.5 space-y-0.5 leading-tight text-slate-900">
        <div class="flex items-center justify-between gap-1 leading-none">
            <div class="font-black text-[9.5px] truncate text-slate-950">
                <span class="text-[7.5px] font-bold text-slate-400 uppercase mr-0.5">TO:</span><?= $custName ?>
            </div>
            <div class="font-mono font-black text-[10px] text-slate-950 shrink-0">
                <i class="fa-solid fa-phone text-[6.5px] text-slate-400 mr-0.5"></i><?= $custPhone ?>
            </div>
        </div>
        <div class="text-slate-700 text-[8px] leading-tight line-clamp-2">
            <i class="fa-solid fa-location-dot text-[7px] text-slate-400 mr-0.5"></i><?= $address ?>
        </div>
    </div>

    <!-- Zone 3: Package Summary -->
    <div class="border-t border-slate-200 pt-0.5 pb-0.5 flex items-center justify-between text-[8px] leading-none text-slate-900">
        <div class="truncate font-bold pr-1">
            <i class="fa-solid fa-box text-slate-400 text-[7px] mr-0.5"></i><?= $items ?>
        </div>
        <?php if ($note !== ''): ?>
            <div class="shrink-0 text-rose-600 font-bold text-[7px]">নোট: <?= htmlspecialchars($note) ?></div>
        <?php endif; ?>
    </div>

    <!-- Zone 4: Dual Scan 2D QR & High-Contrast 10-Foot COD Box -->
    <div class="flex items-stretch justify-between pt-0.5 border-t border-slate-900">
        <div class="flex items-center gap-1">
            <canvas id="qr-<?= $ordId ?>" width="160" height="160" class="shrink-0 bg-white"></canvas>
            <div class="leading-tight text-[6px] text-slate-400 font-black hidden sm:block">
                <span>SCAN</span><br><span>2D</span>
            </div>
        </div>
        <div class="text-right border-l border-slate-900 pl-1.5 flex flex-col justify-center leading-none">
            <span class="text-[6.5px] font-black uppercase text-slate-500 tracking-wider block mb-0.5">CASH ON DELIVERY</span>
            <div class="font-mono font-black text-slate-950 text-[14px] leading-none">৳<?= $amount ?></div>
            <span class="text-[6.5px] font-bold text-emerald-800 block mt-0.5">✓ পণ্য দেখে মূল্য দিন</span>
        </div>
    </div>
</div>
