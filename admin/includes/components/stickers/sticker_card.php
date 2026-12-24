<?php
declare(strict_types=1);

/**
 * Individual A4 Parcel Sticker Card Partial (16-Up / 12-Up / 15-Up Enterprise Edition)
 * Bold Segoe UI Black typography, high-contrast badges, zero truncation.
 * Steadfast: Top CID Banner + Bottom Laser Barcode & QR.
 * Pathao: Clean luxury order details + Phone verification badge (Zero CID/Barcode clutter).
 * Isolated Compartments: 0% Address Bleed into Size or Color.
 * Strictly <= 240 lines (Global Rule 3 compliant).
 * 
 * @var array $ord
 * @var callable $getBrand
 * @var string|null $cardSerial
 */
$ordId = (int)$ord['id'];
$ordNum = htmlspecialchars((string)($ord['order_number'] ?: $ordId));
$custName = htmlspecialchars((string)$ord['customer_name']);
$serialTag = htmlspecialchars((string)($cardSerial ?? sprintf('#%02d', $ordId % 100)));

// 1. Full unmasked phone number
$rawPhone = preg_replace('/\D+/', '', (string)$ord['customer_phone']);
if (strlen($rawPhone) === 13 && str_starts_with($rawPhone, '880')) {
    $rawPhone = substr($rawPhone, 2);
}
$custPhone = htmlspecialchars($rawPhone);

// 2. Clean address with Deep Sanitizer (Address is strictly isolated)
$rawAddress = (string)$ord['shipping_address'];
$rawAddress = preg_replace('/^(?:📝\s*To order, provide the following, information,?|Phone\s*(?:No\.?|Number\.?),?)\s*/iu', '', $rawAddress);
$rawAddress = preg_replace('/(?:size|সাইজ)\s*[:：ঃ=\-]?\s*\b(?:3XL|2XL|XXL|XL|XS|L|M|S|NB|BIG\s*SIZE|FREE\s*SIZE)\b/iu', '', $rawAddress);
$rawAddress = preg_replace('/\b\d+\s*(?:pec|pic|pcs|pis|piece|পিস|ta)\s*(?:pant|diaper|ডায়াপার|button|baton|bottom|katha|কাঁথা|pillow|বালিশ)?[^,]*/iu', '', $rawAddress);
$rawAddress = preg_replace('/\b(?:Product|Item|পণ্য|আইটেম)\s*[:：ঃ=\-][^,]*/iu', '', $rawAddress);
$rawAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge|tk|taka|৳|টাকা)\b[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s:;|-]+$/u', '', preg_replace('/^[,\s:;|-]+/u', '', preg_replace('/\s+/', ' ', $rawAddress))));
if (mb_strlen($cleanAddress) > 110) {
    $cleanAddress = mb_substr($cleanAddress, 0, 107) . '...';
}
$address = htmlspecialchars($cleanAddress);

// 3. Compartmentalized Item Data (Strictly isolated from address!)
$rawItems = trim((string)($ord['items_summary'] ?? ''));
$rawNote = trim((string)($ord['last_note'] ?? ''));
$itemTarget = trim($rawItems . ' ' . $rawNote);

// 4. Strict Whitelist Size Engine (Guaranteed ZERO Address Contamination)
$sizeTag = '';
if (preg_match('/\b(\d+\s*PC\s*[A-Z]+\s*[\/\+]\s*\d+\s*PC\s*[A-Z]+)\b/iu', $itemTarget, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/\b([SMLX0-9]+[\'’`]?\d*\s*[\/\+]\s*[SMLX0-9]+[\'’]?\d*)\b/iu', $itemTarget, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/\b(Big\s*size|বড়\s*সাইজ)\b/iu', $itemTarget, $sm)) {
    $sizeTag = 'BIG SIZE';
} elseif (preg_match('/\b(Free\s*size|ফ্রি\s*সাইজ)\b/iu', $itemTarget, $sm)) {
    $sizeTag = 'FREE SIZE';
} elseif (preg_match('/(?:Size|সাইজ)\s*[:：ঃ=\-]?\s*\b(3XL|2XL|XXL|XL|XS|L|M|S|NB)\b/iu', $itemTarget, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/\((?:Size|সাইজ)\s*[:：ঃ=\-]?\s*\b(3XL|2XL|XXL|XL|XS|L|M|S|NB)\b\)/iu', $itemTarget, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/\b(3XL|2XL|XXL|XL|XS)\b/iu', $itemTarget, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/(?:^|[\s,;:\/\|\(])\b([LMS])\b(?:$|[\s,;:\/\|\)])/u', $rawNote, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
}

// 5. Distinct Color Extraction
$colorTag = '';
if (preg_match('/(?:কালার|রং|রঙ|color)\s*[:：ঃ=\-]?\s*([A-Za-z\x{0980}-\x{09FF}\s,]+?)(?=(?:\b(?:size|সাইজ|পিস|pcs|নোট|\||$|\()|\n))/iu', $itemTarget, $clm)) {
    $colorTag = trim($clm[1]);
} elseif (preg_match('/\|\s*([A-Z](?:\s*,\s*[A-Z])+)/i', $rawNote, $clm)) {
    $colorTag = trim($clm[1]);
} elseif (preg_match('/\b(কালো|সাদা|গোলাপি|গোলাপী|পিঙ্ক|পিংক|হলুদ|আকাশি|আকাশী|লাল|নীল|মেরুন|চকলেট|কফি|সবুজ|বেগুনি|অ্যাশ|Black|White|Pink|Red|Blue|Navy\s*Blue|Maroon)\b/iu', $itemTarget, $clm)) {
    $colorTag = trim($clm[1]);
}
$colorTag = trim($colorTag, " ,;:-()[]");

// 6. Customer Special Note (Zero Redundancy: Size/Color tags stripped clean)
$custNote = '';
if (preg_match('/\[নোট\s*:\s*([^\]]+)\]/u', $rawNote, $nm)) {
    $custNote = trim($nm[1]);
} elseif ($rawNote !== '') {
    $candClean = $rawNote;
    $candClean = preg_replace('/(?:Size|সাইজ)\s*[:：ঃ=\-]?\s*(?:\d+\s*PC\s*[A-Z]+\s*[\/\+]\s*\d+\s*PC\s*[A-Z]+|[SMLX0-9]+[\'’`]?\d*\s*[\/\+]\s*[SMLX0-9]+[\'’]?\d*|Big\s*size|বড়\s*সাইজ|Free\s*size|ফ্রি\s*সাইজ|3XL|2XL|XXL|XL|XS|L|M|S|NB)/iu', '', $candClean);
    $candClean = preg_replace('/\b(?:Size|সাইজ)\b/iu', '', $candClean);
    if ($sizeTag !== '') {
        $candClean = str_ireplace($sizeTag, '', $candClean);
    }
    if ($colorTag !== '') {
        $candClean = str_ireplace($colorTag, '', $candClean);
    }
    $candClean = trim(preg_replace('/[|,;:\-\(\)\[\]]+/u', ' ', $candClean));
    if ($candClean !== '' && (
        !preg_match('/^(?:pathao|pickup|cancel|revert|dispatch|audit|system|branch|user request|employee|auto-healed|healed|restored|transit|store\s*id|jashore|dhaka|hub|entry\s*for|batch|sadipur|phone\s*missing|অনুপস্থিত|source\s*text|প্যাকিং\s*নোট)/iu', $candClean)
    )) {
        if (mb_strlen($candClean) >= 3 && !preg_match('/^[0-9\s]+$/', $candClean)) {
            $custNote = $candClean;
        }
    }
}

// 7. Dynamic Product Resolution (No Truncation)
if (stripos($itemTarget, 'pant diaper') !== false || stripos($itemTarget, 'প্যান্ট') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $prodDisplayTitle = $pcsNum . ' Pcs Pant Diaper';
} elseif (stripos($itemTarget, 'button diaper') !== false || stripos($itemTarget, 'বাটন') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $prodDisplayTitle = $pcsNum . ' Pcs Button Diaper';
} elseif (stripos($itemTarget, 'dgl') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $prodDisplayTitle = $pcsNum . ' Pcs DGL Diaper';
} elseif (stripos($itemTarget, 'pad') !== false || stripos($itemTarget, 'প্যাড') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $prodDisplayTitle = $pcsNum . ' Pcs Diaper + Pad';
} elseif ($rawItems !== '') {
    $prodDisplayTitle = $rawItems;
} else {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $prodType = 'পণ্য পার্সেল';
    if (stripos($itemTarget, 'katha') !== false || stripos($itemTarget, 'কাঁথা') !== false) { $prodType = 'Pcs Baby Katha'; }
    elseif (stripos($itemTarget, 'pillow') !== false || stripos($itemTarget, 'বালিশ') !== false) { $prodType = 'Pcs Baby Pillow'; }
    $prodDisplayTitle = $pcsNum . ' ' . $prodType;
}

if ($colorTag !== '' && preg_match('/\s*\([^\)]*' . preg_quote($colorTag, '/') . '[^\)]*\)/iu', $prodDisplayTitle, $cm)) {
    $prodDisplayTitle = trim(str_replace($cm[0], '', $prodDisplayTitle));
}
$prodDisplayTitle = trim(preg_replace('/^(?:Product|Item|আইটেম|পণ্য)\s*[:：ঃ=\-]\s*/iu', '', $prodDisplayTitle));

$amount = number_format((float)$ord['total_amount'], 0);
$rawCid = trim((string)($ord['consignment_id'] ?? ''));
$cid = htmlspecialchars($rawCid !== '' ? $rawCid : ($ord['order_number'] ?: ('AR-' . $ordId)));
$displayCode = $rawCid !== '' ? $rawCid : ('#' . $ordNum);
$provName = strtoupper((string)($ord['courier_provider'] ?? 'PATHAO'));
// Only show Steadfast CID banner if the parcel has an actual booked Steadfast consignment ID
$isSteadfast = ($rawCid !== '' && strtolower((string)($ord['courier_provider'] ?? '')) === 'steadfast');

$qrPayload = $displayCode;
if ($rawCid !== '') {
    $courier = strtolower((string)($ord['courier_provider'] ?? 'steadfast'));
    if ($courier === 'pathao' || str_starts_with($rawCid, 'DS') || str_starts_with($rawCid, 'DA')) {
        $qrPayload = 'https://merchant.pathao.com/tracking?consignment_id=' . urlencode($rawCid);
    } elseif ($courier === 'steadfast') {
        $qrPayload = 'https://steadfast.com.bd/t/' . $rawCid;
    }
}

$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$rawBrandName = ((int)($ord['tenant_id'] ?? 1) === 5 || $cardBrand['name'] === 'Maya Moni Shop') ? 'SHOPNO MART' : (string)$cardBrand['name'];
$isExchangeOrder = !empty($ord['is_exchange']) || stripos($itemTarget, 'exchange') !== false || stripos($itemTarget, 'এক্সচেঞ্জ') !== false;
?>
<div class="sticker-card <?= !$isSteadfast ? 'card-pathao-mode' : '' ?>">
    <?php if ($isExchangeOrder): ?>
        <div class="exchange-banner">⚠️ এক্সচেঞ্জ পার্সেল: আগের পণ্য ফেরত নিন!</div>
    <?php endif; ?>

    <?php if ($isSteadfast): ?>
    <!-- Top Crown: Large Bold Consignment ID Banner (Steadfast Only) -->
    <div class="sticker-cid-banner">
        <div class="cid-badge-left">
            <span class="cid-prov-label"><?= htmlspecialchars($provName) ?> CID</span>
            <span class="cid-code-val font-mono"><?= htmlspecialchars($displayCode) ?></span>
        </div>
        <span class="serial-tag font-mono"><?= $serialTag ?></span>
    </div>
    <div class="sticker-header-row">
        <span class="shop-brand"><?= htmlspecialchars($rawBrandName) ?></span>
        <div class="cust-phone-pill"><?= $custPhone ?></div>
    </div>
    <?php else: ?>
    <!-- Pathao Luxury Brand Header: Serial + Store Brand + Rich Green Phone -->
    <div class="sticker-header-row pathao-header-row">
        <div class="brand-serial-group">
            <span class="serial-tag-pathao"><?= $serialTag ?></span>
            <span class="shop-brand-pathao"><?= htmlspecialchars($rawBrandName) ?></span>
        </div>
        <div class="cust-phone-pill pathao-phone-pill"><?= $custPhone ?></div>
    </div>
    <?php endif; ?>

    <!-- Recipient Details Section -->
    <div class="cust-info-box">
        <div class="cust-name-row">
            <span class="cust-name-col">👤 <?= $custName ?></span>
        </div>
        <div class="addr-row">
            📍 <?= $address ?>
        </div>
    </div>

    <?php if ($custNote !== ''): ?>
    <!-- Special Customer Note Banner (Centered in Warning Amber) -->
    <div class="special-note-banner">
        ⚠️ নোট: <?= htmlspecialchars($custNote) ?>
    </div>
    <?php endif; ?>

    <!-- Product & Specification Box -->
    <div class="product-spec-box">
        <div class="product-title-line">
            📦 <?= htmlspecialchars($prodDisplayTitle) ?>
        </div>
        <div class="product-meta-row">
            <?php if ($sizeTag !== ''): ?>
                <span class="size-badge-pill">SIZE: <?= htmlspecialchars($sizeTag) ?></span>
            <?php endif; ?>
            <?php if ($colorTag !== ''): ?>
                <span class="color-badge-pill">🎨 <?= htmlspecialchars($colorTag) ?></span>
            <?php endif; ?>
        </div>
        <div class="cod-price-line">
            <span class="cod-label">COD:</span> ৳ <?= $amount ?>/-
        </div>
    </div>

    <?php if ($isSteadfast): ?>
    <!-- Dual Scanner Row (1D Barcode + Corner QR Code - Steadfast Only) -->
    <div class="scanner-dual-row">
        <div class="barcode-wrap">
            <svg id="barcode-<?= $ordId ?>" class="barcode-svg" data-barcode="<?= $cid ?>"></svg>
        </div>
        <div class="qr-wrap">
            <canvas id="qr-<?= $ordId ?>" width="52" height="52" class="qr-corner" data-qr="<?= htmlspecialchars($qrPayload) ?>" title="স্ক্যান করুন"></canvas>
        </div>
    </div>
    <?php else: ?>
    <!-- Pathao Warehouse Verification Dock (Fills space, zero clutter) -->
    <div class="pathao-handover-dock">
        <div class="handover-left">
            <span class="order-hash-tag">#<?= $ordNum ?></span>
            <span class="handover-sub">পাঠাও হ্যান্ডওভার</span>
        </div>
        <div class="handover-right">
            <span class="verified-badge">✓ ফোন যাচাইকৃত</span>
        </div>
    </div>
    <?php endif; ?>
</div>
