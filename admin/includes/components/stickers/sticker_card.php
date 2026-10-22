<?php
declare(strict_types=1);

/**
 * Individual A4 Parcel Sticker Card Partial
 * Exact Replica of User's Image 2 Template with Corner 2D QR Scanner.
 * Strictly < 160 lines (Global Rule 3 compliant).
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

// Smart clean address
$rawAddress = (string)$ord['shipping_address'];
$cleanAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge)[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s]+$/u', '', preg_replace('/\s+/', ' ', $cleanAddress)));
if (mb_strlen($cleanAddress) > 85) {
    $cleanAddress = mb_substr($cleanAddress, 0, 82) . '...';
}
$address = htmlspecialchars($cleanAddress);

// Extract items summary, size, qty & note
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
    $qtyNum = $pm[1];
} else {
    $pcsTag = '৩ পিস';
    $qtyNum = '3';
}

// 5. Product Type
$prodType = 'প্রিমিয়াম প্যান্ট ডায়াপার';
if (stripos($fullDesc, 'pad') !== false || stripos($fullDesc, 'প্যাড') !== false) {
    $prodType = (stripos($fullDesc, 'Dp1') !== false) ? 'ডায়াপার + প্যাড' : 'এক্সট্রা প্যাড';
} elseif (stripos($fullDesc, 'button') !== false || stripos($fullDesc, 'বাটন') !== false) {
    $prodType = 'প্রিমিয়াম বাটন ডায়াপার';
}

if ($codeTag !== '') {
    $custNote = ($custNote !== '') ? ($custNote . ' | ' . $codeTag) : $codeTag;
}

$amount = number_format((float)$ord['total_amount'], 0);
$cid = htmlspecialchars((string)($ord['consignment_id'] ?: 'DISPATCH-REQ'));
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$brandName = ((int)($ord['tenant_id'] ?? 1) === 5 || $cardBrand['name'] === 'Maya Moni Shop') ? 'SHOPNO MART' : htmlspecialchars((string)$cardBrand['name']);
?>
<div class="sticker-card">
    <!-- Top Row: #001 SHOPNO MART | 📞 01619251049 -->
    <div class="flex items-center justify-between pb-1 border-b border-slate-200 leading-none">
        <div class="flex items-center gap-1.5">
            <span class="bg-slate-950 text-white font-mono font-black text-[9.5px] px-1.5 py-0.5 rounded tracking-wider"><?= $serialTag ?></span>
            <span class="font-black text-[11.5px] text-slate-950 tracking-tight"><?= $brandName ?></span>
        </div>
        <div class="flex items-center gap-1">
            <i class="fa-solid fa-phone text-rose-500 text-[9.5px]"></i>
            <span class="num-font font-black text-[12px] text-emerald-600 tracking-tight"><?= $custPhone ?></span>
        </div>
    </div>

    <!-- Customer Info -->
    <div class="py-0.5 leading-tight">
        <div class="font-bold text-[12px] text-slate-950 flex items-center gap-1.5 truncate">
            <i class="fa-solid fa-user text-purple-600 text-[10px] shrink-0"></i>
            <span class="truncate"><?= $custName ?></span>
        </div>
        <div class="text-[9px] text-slate-600 truncate flex items-center gap-1 mt-0.5 font-medium">
            <i class="fa-solid fa-location-dot text-rose-500 text-[9px] shrink-0"></i>
            <span class="truncate"><?= $address ?></span>
        </div>
    </div>

    <!-- Product Compartment Box (Godown Packer Zone) -->
    <div class="bg-slate-50/80 border border-slate-300 rounded-md p-1 mt-0.5 space-y-1">
        <!-- Line 1: Product Name & COD Amount -->
        <div class="flex items-center justify-between gap-1 leading-tight">
            <div class="font-bold text-[10px] text-slate-900 flex items-center gap-1 truncate">
                <i class="fa-solid fa-box text-amber-700 text-[9px] shrink-0"></i>
                <span class="truncate"><?= htmlspecialchars($pcsTag) ?> <?= htmlspecialchars($prodType) ?> ×<?= htmlspecialchars($qtyNum) ?></span>
            </div>
            <div class="num-font font-black text-[13px] text-rose-600 shrink-0">
                ৳ <?= $amount ?>
            </div>
        </div>

        <!-- Line 2: Size Pill + Note + CID + Pack Check + Corner Scanner QR -->
        <div class="flex items-center justify-between gap-1 pt-0.5 border-t border-slate-200 text-[9px] leading-none">
            <div class="flex items-center gap-1 shrink-0">
                <?php if ($sizeTag !== ''): ?>
                    <span class="bg-slate-950 text-white font-mono font-black text-[8.5px] px-1.5 py-0.5 rounded tracking-wide uppercase">
                        SIZE: <?= htmlspecialchars($sizeTag) ?>
                    </span>
                <?php endif; ?>
                <?php if ($custNote !== ''): ?>
                    <span class="bg-amber-100 text-amber-900 font-bold text-[7.5px] px-1 py-0.2 rounded border border-amber-300 truncate max-w-[110px]" title="<?= htmlspecialchars($custNote) ?>">
                        <?= htmlspecialchars($custNote) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="num-font text-[8.5px] text-slate-500 font-bold tracking-tight truncate">
                <?= $cid ?>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <span class="text-[8px] text-slate-500 font-bold hidden sm:inline">[ প্যাকড চেক ]</span>
                <canvas id="qr-<?= $ordId ?>" width="100" height="100" class="qr-corner border border-slate-300 rounded bg-white shadow-2xs" title="স্ক্যানার কোড"></canvas>
            </div>
        </div>
    </div>
</div>
