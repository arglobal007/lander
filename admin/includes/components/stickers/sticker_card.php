<?php
declare(strict_types=1);

/**
 * Individual A4 Parcel Sticker Card Partial (16-Up / 12-Up / 15-Up Standard)
 * Ultra-Clean Paper-Friendly Design: Pure White Background, Zero Toner Waste,
 * Prominent Outline Parcel Code, Clear Recipient, Phone, Product, COD & Barcode.
 * Strictly < 230 lines (Global Rule 3 compliant).
 * 
 * @var array $ord
 * @var callable $getBrand
 * @var string|null $cardSerial
 */
$ordId = (int)$ord['id'];
$ordNum = htmlspecialchars((string)($ord['order_number'] ?: $ordId));
$custName = htmlspecialchars((string)$ord['customer_name']);
$serialTag = htmlspecialchars((string)($cardSerial ?? sprintf('#%02d', $ordId % 100)));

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

// 2. Extract Size
$sizeTag = '';
if (preg_match('/\b(Big\s*size|বড়\s*সাইজ)\b/iu', $fullDesc, $sm)) {
    $sizeTag = 'Big Size';
} elseif (preg_match('/\((?:Size|সাইজ)\s*[:\-]?\s*([^\)]+)\)/iu', $fullDesc, $sm)) {
    $sizeTag = trim($sm[1]);
} elseif (preg_match('/(?:Size|সাইজ)\s*[:\-]?\s*([a-zA-Z0-9\+\-\/\s,]+?)(?=(?:\b(?:Codes|Code|Pcs|ta|পিস|নোট|\||$|\()|\n))/iu', $fullDesc, $sm)) {
    $sizeTag = trim($sm[1]);
} elseif (preg_match('/\b(XXL|XL|2XL|L|M|S)\b/i', $fullDesc, $sm)) {
    $sizeTag = strtoupper($sm[1]);
}
$sizeTag = trim($sizeTag, " ,;:-");

// 3. Dynamic Product Resolution
$rawItems = trim((string)($ord['items_summary'] ?? ''));
if ($rawItems !== '') {
    $prodDisplayTitle = $rawItems;
} else {
    $pcsTag = '';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $fullDesc, $pm)) {
        $pcsTag = $pm[1] . ' পিস ';
    }
    $prodType = 'পণ্য পার্সেল';
    if (stripos($fullDesc, 'katha') !== false || stripos($fullDesc, 'কাঁথা') !== false) {
        $prodType = 'বেবি কাঁথা';
    } elseif (stripos($fullDesc, 'pellow') !== false || stripos($fullDesc, 'pillow') !== false || stripos($fullDesc, 'বালিশ') !== false) {
        $prodType = 'বেবি পিলো';
    } elseif (stripos($fullDesc, 'diaper') !== false || stripos($fullDesc, 'ডায়াপার') !== false) {
        $prodType = 'ডায়াপার';
    }
    $prodDisplayTitle = $pcsTag . $prodType;
}

// 4. Color Extraction
$colorTag = '';
if (preg_match('/(?:কালার|রং|রঙ|color)\s*[:：ঃ=\-]?\s*([A-Za-z\x{0980}-\x{09FF}\s,]+?)(?=(?:\b(?:size|সাইজ|পিস|pcs|নোট|\||$|\()|\n))/iu', $fullDesc, $clm)) {
    $colorTag = trim($clm[1]);
} elseif (preg_match('/\b(কালো|সাদা|গোলাপি|গোলাপী|পিঙ্ক|পিংক|হলুদ|আকাশি|আকাশী|লাল|নীল|মেরুন|চকলেট|কফি|সবুজ|বেগুনি|অ্যাশ|Black|White|Pink|Red|Blue|Navy\s*Blue|Maroon)\b/iu', $fullDesc, $clm)) {
    $colorTag = trim($clm[1]);
}

$amount = number_format((float)$ord['total_amount'], 0);
$rawCid = trim((string)($ord['consignment_id'] ?? ''));
$cid = htmlspecialchars($rawCid !== '' ? $rawCid : ($ord['order_number'] ?: ('AR-' . $ordId)));
$displayCode = $rawCid !== '' ? $rawCid : ('#' . $ordNum);

$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$rawBrandName = ((int)($ord['tenant_id'] ?? 1) === 5 || $cardBrand['name'] === 'Maya Moni Shop') ? 'SHOPNO MART' : (string)$cardBrand['name'];
$isExchangeOrder = !empty($ord['is_exchange']) || stripos($fullDesc, 'exchange') !== false || stripos($fullDesc, 'এক্সচেঞ্জ') !== false;
?>
<div class="sticker-card">
    <?php if ($isExchangeOrder): ?>
        <div class="exchange-banner">
            ⚠️ এক্সচেঞ্জ পার্সেল: আগের পণ্য ফেরত নিন!
        </div>
    <?php endif; ?>

    <!-- Section 1: Header (Brand + Serial on Left, Clean Parcel Code on Right) -->
    <div class="sticker-header-row">
        <div class="header-left">
            <span class="serial-tag"><?= $serialTag ?></span>
            <span class="shop-brand"><?= htmlspecialchars($rawBrandName) ?></span>
        </div>
        <div class="header-right">
            <span class="parcel-code-badge font-mono"><?= htmlspecialchars($displayCode) ?></span>
        </div>
    </div>

    <!-- Section 2: Recipient Details (Name & Phone) -->
    <div class="cust-info-row">
        <div class="cust-name-col truncate">
            <?= $custName ?>
        </div>
        <div class="cust-phone-col font-mono">
            <?= $custPhone ?>
        </div>
    </div>

    <!-- Section 3: Delivery Address (Clean 2 lines max) -->
    <div class="addr-row">
        <?= $address ?>
    </div>

    <!-- Section 4: Product & COD Price (Zero Nested Gray Box, Crystal Clear) -->
    <div class="product-price-row">
        <div class="product-col truncate">
            <span class="font-bold"><?= htmlspecialchars($prodDisplayTitle) ?></span>
            <?php if ($sizeTag !== ''): ?>
                <span class="size-pill">[<?= htmlspecialchars($sizeTag) ?>]</span>
            <?php endif; ?>
            <?php if ($colorTag !== ''): ?>
                <span class="color-pill">[<?= htmlspecialchars($colorTag) ?>]</span>
            <?php endif; ?>
            <?php if ($custNote !== ''): ?>
                <span class="note-pill">নোট: <?= htmlspecialchars($custNote) ?></span>
            <?php endif; ?>
        </div>
        <div class="price-col font-mono">
            ৳ <?= $amount ?>/-
        </div>
    </div>

    <!-- Section 5: Barcode (Clean Barcode with Code Below) -->
    <div class="barcode-row">
        <svg id="barcode-<?= $ordId ?>" class="barcode-svg" data-barcode="<?= $cid ?>"></svg>
    </div>
</div>
