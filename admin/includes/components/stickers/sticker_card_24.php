<?php
declare(strict_types=1);

/**
 * 24-Up Enterprise Cost-Saver Parcel Sticker Card Partial (VIP God-Mode Architecture)
 * 3 columns x 8 rows = 24 stickers per A4 sheet. Zero CID/Barcode clutter for Pathao.
 * Isolated Compartments: 0% Address Bleed into Size or Color.
 * Strictly Rule 3 Compliant (< 210 lines).
 * 
 * @var array $ord
 * @var callable $getBrand
 * @var string|null $cardSerial
 * @var string $shopName
 */

$ordId = (int)$ord['id'];
$serialTag = htmlspecialchars((string)($cardSerial ?? sprintf('#%03d', $ordId % 1000)));
$custName = htmlspecialchars((string)$ord['customer_name']);

// 1. Phone Numbers (Standard BD format sanitization)
$rawPhoneStr = (string)$ord['customer_phone'];
preg_match_all('/(?:\+?88)?(01[3-9]\d{8})/u', $rawPhoneStr, $phoneMatches);
$cleanPhones = !empty($phoneMatches[1]) ? array_unique($phoneMatches[1]) : [];
if (!empty($cleanPhones)) {
    $custPhone = implode('/', array_slice($cleanPhones, 0, 2));
} else {
    $custPhone = preg_replace('/\D+/', '', $rawPhoneStr);
    if (strlen($custPhone) === 13 && str_starts_with($custPhone, '880')) {
        $custPhone = substr($custPhone, 2);
    }
}
$custPhone = htmlspecialchars($custPhone);

// 2. Deep Address Sanitization (Address is strictly isolated and cleaned)
$rawAddress = (string)$ord['shipping_address'];
$rawAddress = preg_replace('/^(?:📝\s*To order, provide the following, information,?|Phone\s*(?:No\.?|Number\.?),?)\s*/iu', '', $rawAddress);
$rawAddress = preg_replace('/(?:size|সাইজ)\s*[:：ঃ=\-]?\s*\b(?:3XL|2XL|XXL|XL|XS|L|M|S|NB|BIG\s*SIZE|FREE\s*SIZE)\b/iu', '', $rawAddress);
$rawAddress = preg_replace('/\b\d+\s*(?:pec|pic|pcs|pis|piece|পিস|ta)\s*(?:pant|diaper|ডায়াপার|button|baton|bottom|katha|কাঁথা|pillow|বালিশ)?[^,]*/iu', '', $rawAddress);
$rawAddress = preg_replace('/\b(?:Product|Item|পণ্য|আইটেম)\s*[:：ঃ=\-][^,]*/iu', '', $rawAddress);
$rawAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge|tk|taka|৳|টাকা)\b[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s:;|-]+$/u', '', preg_replace('/^[,\s:;|-]+/u', '', preg_replace('/\s+/', ' ', $rawAddress))));
if (mb_strlen($cleanAddress) > 95) {
    $cleanAddress = mb_substr($cleanAddress, 0, 92) . '...';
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

// 5. Distinct Color Extraction (Badge side-by-side with Size in footer)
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

// 7. Dynamic Product Title (Prominent Bold Cyan Blue, Single Line)
if (stripos($itemTarget, 'pant diaper') !== false || stripos($itemTarget, 'প্যান্ট') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $productTitle = $pcsNum . ' Pcs Pant Diaper';
} elseif (stripos($itemTarget, 'button diaper') !== false || stripos($itemTarget, 'বাটন') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $productTitle = $pcsNum . ' Pcs Button Diaper';
} elseif (stripos($itemTarget, 'dgl') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $productTitle = $pcsNum . ' Pcs DGL Diaper';
} elseif (stripos($itemTarget, 'pad') !== false || stripos($itemTarget, 'প্যাড') !== false) {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $productTitle = $pcsNum . ' Pcs Diaper + Pad';
} elseif ($rawItems !== '') {
    $productTitle = $rawItems;
} else {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $itemTarget, $pm)) { $pcsNum = $pm[1]; }
    $prodName = 'Pcs Pant Diaper';
    if (stripos($itemTarget, 'katha') !== false || stripos($itemTarget, 'কাঁথা') !== false) { $prodName = 'Pcs Baby Katha'; }
    elseif (stripos($itemTarget, 'pillow') !== false || stripos($itemTarget, 'বালিশ') !== false) { $prodName = 'Pcs Baby Pillow'; }
    $productTitle = $pcsNum . ' ' . $prodName;
}
if ($colorTag !== '' && preg_match('/\s*\([^\)]*' . preg_quote($colorTag, '/') . '[^\)]*\)/iu', $productTitle, $cm)) {
    $productTitle = trim(str_replace($cm[0], '', $productTitle));
}
$productTitle = trim(preg_replace('/^(?:Product|Item|আইটেম|পণ্য)\s*[:：ঃ=\-]\s*/iu', '', $productTitle));
$amount = number_format((float)$ord['total_amount'], 0);

// 8. Shop Brand Name (Dynamic per tenant)
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$brandName = strtoupper((string)($cardBrand['name'] ?: $shopName ?: 'SHOPNO MART'));
if ($brandName === 'MAYA MONI SHOP' || (int)($ord['tenant_id'] ?? 1) === 5) {
    $brandName = 'SHOPNO MART';
}
?>
<div class="sticker-card-24">
    <!-- Header: Serial + Shop Brand + Green Phone -->
    <div class="s24-header">
        <div class="s24-header-left">
            <span class="s24-serial-badge"><?= $serialTag ?></span>
            <span class="s24-brand-name"><?= htmlspecialchars($brandName) ?></span>
        </div>
        <div class="s24-header-phone">
            <span class="s24-phone-text <?= strlen($custPhone) > 13 ? 's24-phone-sm' : '' ?>"><?= $custPhone ?></span>
        </div>
    </div>

    <!-- Customer Name -->
    <div class="s24-cust-name"><?= $custName ?></div>

    <!-- Customer Address -->
    <div class="s24-addr-text"><?= $address ?></div>

    <!-- Dashed Separator Line -->
    <div class="s24-divider"></div>

    <?php if ($custNote !== ''): ?>
        <!-- Special Customer Note Banner (Centered in Middle in Warning Color) -->
        <div class="s24-special-note">
            ⚠️ নোট: <?= htmlspecialchars($custNote) ?>
        </div>
    <?php endif; ?>

    <!-- Product Details (Mega Bold, Full Width) -->
    <div class="s24-product-row">
        <span class="s24-product-title <?= mb_strlen($productTitle) > 24 ? 'title-sm' : '' ?>"><?= htmlspecialchars($productTitle) ?></span>
    </div>

    <!-- Footer: Size & Color Variant Dock (Left) + Red COD Price (Right) -->
    <div class="s24-footer">
        <div class="s24-variants-dock">
            <?php if ($sizeTag !== ''): ?>
                <span class="s24-size-badge">SIZE: <?= htmlspecialchars($sizeTag) ?></span>
            <?php endif; ?>
            <?php if ($colorTag !== ''): ?>
                <span class="s24-color-badge-footer">🎨 <?= htmlspecialchars($colorTag) ?></span>
            <?php endif; ?>
        </div>
        <div class="s24-price-text">৳ <?= $amount ?>/-</div>
    </div>
</div>
