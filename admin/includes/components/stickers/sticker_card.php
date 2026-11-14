<?php
declare(strict_types=1);

/**
 * Individual A4 Parcel Sticker Card Partial (16-Up / 12-Up / 15-Up Standard)
 * Top Dedicated Header: Large Bold Consignment ID (Steadfast/Pathao).
 * Recipient, Address, Dynamic Product, Size, Notes, Barcode & QR.
 * Strictly < 240 lines (Global Rule 3 compliant).
 * 
 * @var array $ord
 * @var callable $getBrand
 * @var string|null $cardSerial
 */
$ordId = (int)$ord['id'];
$ordNum = htmlspecialchars((string)($ord['order_number'] ?: $ordId));
$custName = htmlspecialchars((string)$ord['customer_name']);
$serialTag = htmlspecialchars((string)($cardSerial ?? sprintf('#%03d', $ordId % 1000)));

// Full unmasked phone number
$rawPhone = preg_replace('/\D+/', '', (string)$ord['customer_phone']);
if (strlen($rawPhone) === 13 && str_starts_with($rawPhone, '880')) {
    $rawPhone = substr($rawPhone, 2);
}
$custPhone = htmlspecialchars($rawPhone);

// Clean address
$rawAddress = (string)$ord['shipping_address'];
$cleanAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge)[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s]+$/u', '', preg_replace('/\s+/', ' ', $cleanAddress)));
if (mb_strlen($cleanAddress) > 85) {
    $cleanAddress = mb_substr($cleanAddress, 0, 82) . '...';
}
$address = htmlspecialchars($cleanAddress);

// Extract items summary, size, qty & note
$fullDesc = trim(((string)($ord['items_summary'] ?? '')) . ' ' . ((string)($ord['last_note'] ?? '')) . ' ' . ((string)($ord['shipping_address'] ?? '')));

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
} elseif (preg_match('/(?:Size|সাইজ)\s*[:\-]?\s*([a-zA-Z0-9\+\-\/\s,]+?)(?=(?:\b(?:Codes|Code|Pcs|ta|পিস|নোট|\||$|\()|\n))/iu', $fullDesc, $sm)) {
    $sizeTag = trim($sm[1]);
} elseif (preg_match('/\b(\d+\s*L\s*[\+,]\s*\d+\s*M|\d+\s*M\s*[\+,]\s*\d+\s*L|\d+\s*Pcs\s*L\s*[\+,]\s*\d+\s*Pcs\s*M)\b/i', $fullDesc, $sm)) {
    $sizeTag = trim($sm[1]);
} elseif (preg_match('/\b(XXL|XL|2XL|L|M|S)\b/i', $fullDesc, $sm)) {
    $sizeTag = strtoupper($sm[1]);
}
$sizeTag = trim($sizeTag, " ,;:-");

// 4. Dynamic Product Resolution (Prioritize Actual Items Summary)
$rawItems = trim((string)($ord['items_summary'] ?? ''));
if ($rawItems !== '') {
    $prodDisplayTitle = $rawItems;
} else {
    $pcsTag = '';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $fullDesc, $pm)) {
        $pcsTag = $pm[1] . ' পিস ';
    }
    $prodType = 'পণ্য পার্সেল';
    if (stripos($fullDesc, 'pad') !== false || stripos($fullDesc, 'প্যাড') !== false) {
        $prodType = (stripos($fullDesc, 'Dp1') !== false) ? 'ডায়াপার + প্যাড' : 'এক্সট্রা প্যাড';
    } elseif (stripos($fullDesc, 'button') !== false || stripos($fullDesc, 'বাটন') !== false) {
        $prodType = 'বাটন ডায়াপার';
    } elseif (stripos($fullDesc, 'pant') !== false || stripos($fullDesc, 'প্যান্ট') !== false || stripos($fullDesc, 'diaper') !== false) {
        $prodType = 'প্যান্ট ডায়াপার';
    } elseif (stripos($fullDesc, 'katha') !== false || stripos($fullDesc, 'কাঁথা') !== false) {
        $prodType = 'বেবি কাঁথা';
    } elseif (stripos($fullDesc, 'pellow') !== false || stripos($fullDesc, 'pillow') !== false || stripos($fullDesc, 'বালিশ') !== false) {
        $prodType = 'বেবি পিলো';
    }
    $prodDisplayTitle = $pcsTag . $prodType;
}

// 5. Color Extraction
$colorTag = '';
if (preg_match('/(?:কালার|রং|রঙ|color)\s*[:：ঃ=\-]?\s*([A-Za-z\x{0980}-\x{09FF}\s,]+?)(?=(?:\b(?:size|সাইজ|পিস|pcs|নোট|\||$|\()|\n))/iu', $fullDesc, $clm)) {
    $colorTag = trim($clm[1]);
} elseif (preg_match('/\b(কালো|সাদা|গোলাপি|গোলাপী|পিঙ্ক|পিংক|হলুদ|আকাশি|আকাশী|লাল|নীল|মেরুন|চকলেট|কফি|সবুজ|বেগুনি|অ্যাশ|Black|White|Pink|Coffee|Chocolate|Red|Blue|Navy\s*Blue|Maroon|Green|Yellow|Orange|Purple)\b/iu', $fullDesc, $clm)) {
    $colorTag = trim($clm[1]);
}

if ($codeTag !== '') {
    $custNote = ($custNote !== '') ? ($custNote . ' | ' . $codeTag) : $codeTag;
}

$amount = number_format((float)$ord['total_amount'], 0);
$rawCid = trim((string)($ord['consignment_id'] ?? ''));
$cid = htmlspecialchars($rawCid !== '' ? $rawCid : ($ord['order_number'] ?: ('AR-' . $ordId)));
$qrPayload = $cid;
if ($rawCid !== '') {
    $courier = strtolower((string)($ord['courier_provider'] ?? 'steadfast'));
    if ($courier === 'pathao' || str_starts_with($rawCid, 'DS')) {
        $qrPayload = 'https://hermes.pathao.com/tracking?consignment_id=' . $rawCid;
    } elseif ($courier === 'steadfast') {
        $qrPayload = 'https://steadfast.com.bd/t/' . $rawCid;
    }
}
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$rawBrandName = ((int)($ord['tenant_id'] ?? 1) === 5 || $cardBrand['name'] === 'Maya Moni Shop') ? 'SHOPNO MART' : (string)$cardBrand['name'];
$isExchangeOrder = !empty($ord['is_exchange']) || stripos($fullDesc, 'exchange') !== false || stripos($fullDesc, 'এক্সচেঞ্জ') !== false;
$provName = strtoupper((string)($ord['courier_provider'] ?? 'STEADFAST'));
?>
<div class="sticker-card">
    <?php if ($isExchangeOrder): ?>
        <div class="bg-purple-100 border border-purple-400 text-purple-950 font-black text-[9px] px-1 py-0.5 rounded text-center uppercase tracking-tight mb-0.5 leading-none">
            ⚠️ এক্সচেঞ্জ পার্সেল: আগের পণ্য ফেরত নিন!
        </div>
    <?php endif; ?>

    <!-- TOP CROWN: LARGE PROMINENT CONSIGNMENT ID (GOD MODE) -->
    <div class="sticker-cid-banner">
        <div class="cid-brand-pill"><?= htmlspecialchars($provName) ?> CID</div>
        <div class="cid-code-val font-mono"><?= $rawCid !== '' ? htmlspecialchars($rawCid) : ('#' . $ordNum) ?></div>
        <div class="cid-serial-pill font-mono"><?= $serialTag ?></div>
    </div>

    <!-- Section 1: Brand & Customer Phone -->
    <div class="flex items-center justify-between py-0.5 border-b border-slate-300 leading-none shrink-0 gap-1">
        <div class="flex items-center gap-1 shrink-0 min-w-0">
            <span class="brand-text font-black text-slate-800 text-[8px] uppercase truncate max-w-[90px]"><?= htmlspecialchars($rawBrandName) ?></span>
        </div>
        <div class="phone-pill shrink-0">
            <i class="fa-solid fa-phone text-emerald-700 text-[7.5px] shrink-0"></i>
            <span class="cust-phone num-font font-mono font-black text-emerald-950 tracking-tight whitespace-nowrap"><?= $custPhone ?></span>
        </div>
    </div>

    <!-- Section 2: Recipient Details (Customer Name & Delivery Address) -->
    <div class="py-0.5 border-b border-slate-200 leading-tight shrink-0 space-y-0.5">
        <div class="font-black text-[10.5px] text-slate-950 truncate flex items-center gap-1 min-w-0">
            <i class="fa-solid fa-circle-user text-indigo-700 text-[8.5px] shrink-0"></i>
            <span class="truncate"><?= $custName ?></span>
        </div>
        <div class="text-[8px] text-slate-600 font-semibold leading-[1.15] flex items-start gap-1 pt-0.5">
            <i class="fa-solid fa-location-dot text-rose-500 text-[7px] shrink-0 mt-0.5"></i>
            <span class="line-clamp-2"><?= $address ?></span>
        </div>
    </div>

    <!-- Section 3: Warehouse Packaging Zone (Full Product Details, Compact Size + Price & Adaptive Note) -->
    <div class="bg-slate-50 border border-slate-300 rounded p-1 shrink-0 flex flex-col justify-center space-y-0.5">
        <!-- Line 1: Full Product Title -->
        <div class="font-black text-[10px] text-slate-950 flex items-start gap-1 min-w-0 leading-tight">
            <i class="fa-solid fa-box-open text-amber-700 text-[8px] shrink-0 mt-0.5"></i>
            <span class="font-black text-slate-950 leading-tight truncate"><?= htmlspecialchars($prodDisplayTitle) ?></span>
        </div>

        <!-- Line 2: Size & Color Badge on Left + COD Price on Right -->
        <div class="flex items-center justify-between gap-1 pt-0.5 border-t border-slate-200 min-w-0">
            <div class="flex items-center gap-1 flex-wrap">
                <?php if ($sizeTag !== ''): ?>
                    <span class="size-badge uppercase shrink-0">
                        SIZE: <?= htmlspecialchars($sizeTag) ?>
                    </span>
                <?php endif; ?>
                <?php if ($colorTag !== ''): ?>
                    <span class="size-badge uppercase shrink-0" style="background: #334155;">
                        কালার: <?= htmlspecialchars($colorTag) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="num-font font-black text-[11.5px] text-rose-600 shrink-0">
                ৳ <?= $amount ?>
            </div>
        </div>

        <!-- Line 3: Dedicated Note Row -->
        <?php if ($custNote !== ''): ?>
            <div class="note-box flex items-start gap-1 min-w-0">
                <i class="fa-solid fa-tag text-amber-800 text-[6.5px] shrink-0 mt-0.5"></i>
                <span class="truncate">নোট: <?= htmlspecialchars($custNote) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Section 4: Courier Scanner & Outflow Dispatch -->
    <div class="pt-0.5 border-t border-slate-300 flex items-center justify-between gap-1 shrink-0">
        <div class="flex-1 min-w-0 flex flex-col justify-center">
            <svg id="barcode-<?= $ordId ?>" class="barcode-svg" data-barcode="<?= $cid ?>"></svg>
        </div>
        <div class="flex flex-col items-center justify-center shrink-0">
            <canvas id="qr-<?= $ordId ?>" width="100" height="100" class="qr-corner border border-slate-400 rounded bg-white shadow-2xs" data-qr="<?= htmlspecialchars($qrPayload) ?>" title="স্ক্যান করুন"></canvas>
        </div>
    </div>
</div>