<?php
declare(strict_types=1);

/**
 * 24-Up Enterprise Cost-Saver Parcel Sticker Card Partial
 * Ultra-Clean Paper-Friendly Design: Pure White Background, Zero Toner Waste,
 * Store Brand on Left, Clean Parcel Code on Right, Recipient, Address, Product & COD.
 * Strictly < 170 lines (Global Rule 3 compliant).
 * 
 * @var array $ord
 * @var callable $getBrand
 * @var string|null $cardSerial
 * @var string $shopName
 */

$ordId = (int)$ord['id'];
$ordNum = htmlspecialchars((string)($ord['order_number'] ?: $ordId));
$serialTag = htmlspecialchars((string)($cardSerial ?? ('#' . $ordId)));
$custName = htmlspecialchars((string)$ord['customer_name']);

// Phone Numbers
$rawPhoneStr = (string)$ord['customer_phone'];
preg_match_all('/(?:\+?88)?(01[3-9]\d{8})/u', $rawPhoneStr, $phoneMatches);
$cleanPhones = !empty($phoneMatches[1]) ? array_unique($phoneMatches[1]) : [];
if (!empty($cleanPhones)) {
    $custPhone = implode(' / ', array_slice($cleanPhones, 0, 2));
} else {
    $custPhone = preg_replace('/\D+/', '', $rawPhoneStr);
    if (strlen($custPhone) === 13 && str_starts_with($custPhone, '880')) {
        $custPhone = substr($custPhone, 2);
    }
}
$custPhone = htmlspecialchars($custPhone);

// Clean Address
$rawAddress = (string)$ord['shipping_address'];
$cleanAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge)[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s]+$/u', '', preg_replace('/\s+/', ' ', $cleanAddress)));
if (mb_strlen($cleanAddress) > 85) {
    $cleanAddress = mb_substr($cleanAddress, 0, 82) . '...';
}
$address = htmlspecialchars($cleanAddress);

// Extract info
$fullDesc = trim(((string)($ord['items_summary'] ?? '')) . ' ' . ((string)($ord['last_note'] ?? '')) . ' ' . ((string)($ord['shipping_address'] ?? '')));

// Size
$sizeTag = '';
if (preg_match('/\b(Big\s*size|বড়\s*সাইজ)\b/iu', $fullDesc, $sm)) {
    $sizeTag = 'BIG SIZE';
} elseif (preg_match('/\((?:Size|সাইজ)\s*[:\-]?\s*([^\)]+)\)/iu', $fullDesc, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/\b(2XL|XXL|XL|L|M|S)\b/i', $fullDesc, $sm)) {
    $sizeTag = strtoupper($sm[1]);
}
$sizeTag = trim($sizeTag, " ,;:-");

// Dynamic Product Title
$rawItems = trim((string)($ord['items_summary'] ?? ''));
if ($rawItems !== '') {
    $productTitle = $rawItems;
} else {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $fullDesc, $pm)) {
        $pcsNum = $pm[1];
    }
    $productTitle = $pcsNum . ' Pcs প্যাকেজ';
}

$amount = number_format((float)$ord['total_amount'], 0);
$rawCid = trim((string)($ord['consignment_id'] ?? ''));
$displayCode = $rawCid !== '' ? $rawCid : ('#' . $ordNum);

// Shop Brand Name
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$brandName = strtoupper((string)($cardBrand['name'] ?: $shopName ?: 'JS KIDS MART'));
if ($brandName === 'MAYA MONI SHOP' || (int)($ord['tenant_id'] ?? 1) === 5) {
    $brandName = 'SHOPNO MART';
}
$isExchange = !empty($ord['is_exchange']) || stripos($fullDesc, 'exchange') !== false || stripos($fullDesc, 'এক্সচেঞ্জ') !== false;
?>
<div class="sticker-card-24">
    <!-- Row 1: Header (Brand + Serial on Left, Clean Parcel Code on Right) -->
    <div class="s24-top-row">
        <div class="s24-brand-wrap">
            <span class="s24-serial font-mono"><?= $serialTag ?></span>
            <span class="s24-brand font-bold"><?= htmlspecialchars($brandName) ?></span>
        </div>
        <span class="s24-code font-mono font-black"><?= htmlspecialchars($displayCode) ?></span>
    </div>

    <!-- Row 2: Customer Name & Phone -->
    <div class="s24-cust-row">
        <span class="s24-name font-bold truncate"><?= $custName ?></span>
        <span class="s24-phone font-mono font-black shrink-0"><?= $custPhone ?></span>
    </div>

    <!-- Row 3: Address (Clean) -->
    <div class="s24-addr-row truncate">
        <?= $address ?>
    </div>

    <!-- Row 4: Product & COD Price -->
    <div class="s24-bottom-row">
        <span class="s24-product truncate font-semibold"><?= htmlspecialchars($productTitle) ?> <?= $sizeTag ? "[$sizeTag]" : "" ?></span>
        <span class="s24-price font-mono font-black shrink-0">৳ <?= $amount ?>/-</span>
    </div>
</div>
