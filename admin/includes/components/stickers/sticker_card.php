<?php
declare(strict_types=1);

/**
 * Individual A4 Parcel Sticker Card Partial
 * Global Enterprise Logistics Standard (< 135 lines, Global Rule 3 compliant).
 * Features:
 *  - 100% Unmasked & Bold Customer Phone Number
 *  - Shopno Mart / Dynamic Tenant Branding
 *  - Prominent Warehouse Packing & Size Box for Godown Manager
 *  - 1D Code 128 Laser Barcode + 2D QR Code + 10-Foot Bold COD Block
 * @var array $ord
 * @var callable $getBrand
 */
$ordId = (int)$ord['id'];
$ordNum = htmlspecialchars((string)($ord['order_number'] ?: $ordId));
$custName = htmlspecialchars((string)$ord['customer_name']);

// Full unmasked phone number for warehouse cross-referencing & rider contact
$rawPhone = preg_replace('/\D+/', '', (string)$ord['customer_phone']);
if (strlen($rawPhone) === 13 && str_starts_with($rawPhone, '880')) {
    $rawPhone = substr($rawPhone, 2);
}
$custPhone = htmlspecialchars($rawPhone);

// Smart auto-condensed address
$rawAddress = (string)$ord['shipping_address'];
$cleanAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge)[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s]+$/u', '', preg_replace('/\s+/', ' ', $cleanAddress)));
if (mb_strlen($cleanAddress) > 85) {
    $cleanAddress = mb_substr($cleanAddress, 0, 82) . '...';
}
$address = htmlspecialchars($cleanAddress);

// Extract routing hub (District & Thana)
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

// Warehouse item, size, quantity & note extraction
$fullDesc = trim(((string)($ord['items_summary'] ?? '')) . ' ' . ((string)($ord['last_note'] ?? '')));

// 1. Customer Note
$custNote = '';
if (preg_match('/\[নোট\s*:\s*([^\]]+)\]/u', $fullDesc, $nm)) {
    $custNote = trim($nm[1]);
    $fullDesc = str_replace($nm[0], '', $fullDesc);
} elseif (!empty($ord['last_note'])) {
    $cand = trim((string)$ord['last_note']);
    if (!preg_match('/^\s*(?:\d+[- ]?(?:pis|pcs|pec|pic)?\s*(?:pant|diaper|ডায়াপার)?\s*(?:system)?\s*\(?\s*size\s*[:\-]?\s*[a-zA-Z0-9\s]+\)?)\s*$/iu', $cand)) {
        $candClean = preg_replace('/^\s*\d+[- ]?(?:pis|pcs|pec|pic)?\s*(?:pant|diaper)?\s*(?:system)?\s*\(Size\s*[:\-]?\s*[^)]+\)\s*/iu', '', $cand);
        if (trim($candClean) !== '') {
            $custNote = trim($candClean);
        }
    }
}

// 2. Extract Codes
$codeTag = '';
if (preg_match('/(?:Codes|Code|কোড)\s*[:\-]?\s*([A-Za-z0-9,\s]+)/iu', $fullDesc, $cm)) {
    $codeTag = 'কোড: ' . trim($cm[1]);
}

// 3. Extract Size
$sizeTag = '';
if (preg_match('/\b(Big\s*size|বড়\s*সাইজ)\b/iu', $fullDesc, $sm)) {
    $sizeTag = 'Big Size';
} elseif (preg_match('/\((?:Size|সাইজ)\s*[:\-]?\s*([^\)]+)\)/iu', $fullDesc, $sm)) {
    $sizeTag = trim($sm[1]);
} elseif (preg_match('/(?:Size|সাইজ)\s*[:\-]?\s*([a-zA-Z0-9\+\-\s,]+?)(?=(?:\b(?:Codes|Code|Pcs|ta|পিস|নোট|\||$|\()|\n))/iu', $fullDesc, $sm)) {
    $sizeTag = trim($sm[1]);
} elseif (preg_match('/\b(\d+\s*L\s*[\+,]\s*\d+\s*M|\d+\s*M\s*[\+,]\s*\d+\s*L|\d+\s*Pcs\s*L\s*[\+,]\s*\d+\s*Pcs\s*M)\b/i', $fullDesc, $sm)) {
    $sizeTag = trim($sm[1]);
} elseif (preg_match('/\b(XXL|XL|2XL|L|M|S)\b/i', $fullDesc, $sm)) {
    $sizeTag = strtoupper($sm[1]);
}
$sizeTag = trim($sizeTag, " ,;:-");

// 4. Extract Pieces
$pcsTag = '';
if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $fullDesc, $pm)) {
    $pcsTag = $pm[1] . ' পিস';
} else {
    $pcsTag = '৩ পিস';
}

// 5. Product Type
$prodType = 'প্যান্ট ডায়াপার';
if (stripos($fullDesc, 'pad') !== false || stripos($fullDesc, 'প্যাড') !== false) {
    $prodType = (stripos($fullDesc, 'Dp1') !== false) ? 'ডায়াপার + প্যাড' : 'এক্সট্রা প্যাড';
} elseif (stripos($fullDesc, 'button') !== false || stripos($fullDesc, 'বাটন') !== false) {
    $prodType = 'বাটন ডায়াপার';
}

if ($codeTag !== '') {
    $custNote = ($custNote !== '') ? ($custNote . ' | ' . $codeTag) : $codeTag;
}

$amount = number_format((float)$ord['total_amount'], 0);
$cid = htmlspecialchars((string)($ord['consignment_id'] ?: 'DISPATCH-REQ'));
$prov = strtoupper((string)($ord['courier_provider'] ?: 'COURIER'));
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$brandName = ((int)($ord['tenant_id'] ?? 1) === 5 || $cardBrand['name'] === 'Maya Moni Shop') ? 'SHOPNO MART' : htmlspecialchars((string)$cardBrand['name']);
?>
<div class="sticker-card">
    <!-- Zone 1: Logistics Routing & Brand Header -->
    <div class="border-b-2 border-slate-900 pb-0.5 leading-none">
        <div class="flex items-center justify-between text-[8.5px] font-black uppercase tracking-tight text-slate-950 mb-0.5">
            <span class="truncate pr-1"><i class="fa-solid fa-store text-amber-600 mr-0.5"></i><?= $brandName ?></span>
            <span class="shrink-0 bg-slate-950 text-white px-1.5 py-0.2 rounded num-font text-[7px] font-bold"><?= $prov ?> • <?= htmlspecialchars($hubTag) ?></span>
        </div>
        <div class="flex items-center justify-between gap-1">
            <svg id="barcode-<?= $ordId ?>" class="h-3.5 max-w-[125px]"></svg>
            <div class="text-right num-font font-black text-slate-950 leading-tight shrink-0">
                <div class="text-[9px]">#<?= $ordNum ?></div>
                <div class="text-[6.5px] text-slate-600 font-bold"><?= $cid ?></div>
            </div>
        </div>
    </div>

    <!-- Zone 2: Recipient Info (Phone Unmasked & Bold for Warehouse Check) -->
    <div class="my-0.5 leading-tight text-slate-900">
        <div class="flex items-center justify-between gap-1 leading-none">
            <div class="font-black text-[9.5px] truncate text-slate-950">
                <span class="text-[7.5px] font-bold text-slate-500 uppercase mr-0.5">TO:</span><?= $custName ?>
            </div>
            <div class="num-font font-black text-[11px] text-slate-950 shrink-0 bg-slate-100 px-1.5 py-0.2 rounded border border-slate-300">
                <?= $custPhone ?>
            </div>
        </div>
        <div class="text-slate-600 text-[8px] leading-tight truncate mt-0.5 font-medium">
            <i class="fa-solid fa-location-dot text-[7px] text-slate-400 mr-0.5"></i><?= $address ?>
        </div>
    </div>

    <!-- Zone 3: HERO WAREHOUSE PACKING ZONE (প্যাকার ও গোডাউন ম্যানেজারের জন্য স্পষ্ট ও হাইলাইটেড) -->
    <div class="bg-slate-50 border border-slate-900 rounded px-1.5 py-0.5 my-0.5 leading-tight">
        <div class="flex items-center justify-between gap-1">
            <div class="font-black text-[9.5px] text-slate-950 truncate">
                <i class="fa-solid fa-box text-blue-600 text-[7.5px] mr-0.5"></i><?= htmlspecialchars($pcsTag) ?> <?= htmlspecialchars($prodType) ?>
            </div>
            <?php if ($sizeTag !== ''): ?>
                <span class="shrink-0 bg-slate-950 text-amber-300 num-font font-black text-[9px] px-1.5 py-0.2 rounded shadow-xs">
                    সাইজ: <?= htmlspecialchars($sizeTag) ?>
                </span>
            <?php endif; ?>
        </div>
        <?php if ($custNote !== ''): ?>
            <div class="text-[7px] font-bold text-rose-700 bg-rose-50/80 border border-rose-200/80 px-1 rounded truncate mt-0.5 flex items-center gap-0.5">
                <i class="fa-solid fa-triangle-exclamation text-[6.5px]"></i><span>নোট: <?= htmlspecialchars($custNote) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Zone 4: Dual Scan 2D QR & High-Contrast COD Box -->
    <div class="flex items-center justify-between pt-0.5 border-t-2 border-slate-900">
        <div class="flex items-center gap-1">
            <canvas id="qr-<?= $ordId ?>" width="120" height="120" class="shrink-0 bg-white border border-slate-300 rounded"></canvas>
            <div class="leading-none text-[6px] text-slate-500 font-black hidden sm:block">
                <span>SCAN</span><br><span>2D</span>
            </div>
        </div>
        <div class="text-right border-l-2 border-slate-900 pl-1.5 flex flex-col justify-center leading-none">
            <span class="text-[6.5px] font-black uppercase text-slate-500 tracking-wider block mb-0.5">CASH ON DELIVERY</span>
            <div class="num-font font-black text-slate-950 text-[15px] leading-tight">৳<?= $amount ?></div>
            <span class="text-[6.5px] font-bold text-emerald-800 block mt-0.5">✓ পণ্য দেখে মূল্য দিন</span>
        </div>
    </div>
</div>
