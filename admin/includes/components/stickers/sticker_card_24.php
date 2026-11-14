<?php
declare(strict_types=1);

/**
 * 24-Up Enterprise Cost-Saver Parcel Sticker Card Partial (God Mode Standard)
 * Top Dedicated Header: Large Bold Consignment ID (Steadfast/Pathao).
 * Recipient, Address, Dynamic Product, Size, Notes & COD Price.
 * Formatted for standard A4 paper: exactly 24 stickers (3 columns × 8 rows).
 * Strictly < 190 lines (Global Rule 3 compliant).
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

// 1. Phone Numbers (Supports dual numbers)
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

// 2. Clean Address (Max 2 lines)
$rawAddress = (string)$ord['shipping_address'];
$cleanAddress = preg_replace('/\s*(?:ফ্রি\s*ডেলিভারি|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge)[^,]*/iu', '', $rawAddress);
$cleanAddress = trim(preg_replace('/[,\s]+$/u', '', preg_replace('/\s+/', ' ', $cleanAddress)));
if (mb_strlen($cleanAddress) > 85) {
    $cleanAddress = mb_substr($cleanAddress, 0, 82) . '...';
}
$address = htmlspecialchars($cleanAddress);

// 3. Description parsing (Size, Product, Pcs, Exchange)
$fullDesc = trim(((string)($ord['items_summary'] ?? '')) . ' ' . ((string)($ord['last_note'] ?? '')) . ' ' . ((string)($ord['shipping_address'] ?? '')));

// Exchange Flag
$isExchange = !empty($ord['is_exchange']) 
    || stripos($fullDesc, 'exchange') !== false 
    || stripos($fullDesc, 'এক্সচেঞ্জ') !== false 
    || stripos($fullDesc, 'এক চে ঞ্জ') !== false;

// Size Detection
$sizeTag = '';
if (preg_match('/\b(\d+\s*(?:M|L|XL|XXL|S|Button)\s*[\+,]\s*\d+\s*(?:M|L|XL|XXL|S|Button))\b/i', $fullDesc, $sm)) {
    $sizeTag = strtoupper(str_replace(',', ' + ', $sm[1]));
} elseif (preg_match('/\b(Big\s*size|বড়\s*সাইজ)\b/iu', $fullDesc, $sm)) {
    $sizeTag = 'BIG SIZE';
} elseif (preg_match('/\((?:Size|সাইজ)\s*[:\-]?\s*([^\)]+)\)/iu', $fullDesc, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/(?:Size|সাইজ)\s*[:\-]?\s*([a-zA-Z0-9\+\-\/\s,]+?)(?=(?:\b(?:Codes|Code|Pcs|ta|পিস|নোট|\||$|\()|\n))/iu', $fullDesc, $sm)) {
    $sizeTag = strtoupper(trim($sm[1]));
} elseif (preg_match('/\b(2XL|XXL|XL|L|M|S)\b/i', $fullDesc, $sm)) {
    $sizeTag = strtoupper($sm[1]);
}
$sizeTag = trim($sizeTag, " ,;:-");

// 4. Dynamic Product Title (Prioritize Actual Order Items)
$rawItems = trim((string)($ord['items_summary'] ?? ''));
if ($rawItems !== '') {
    $productTitle = $rawItems;
} else {
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $fullDesc, $pm)) {
        $pcsNum = $pm[1];
    }
    $prodName = 'পণ্য পার্সেল';
    if (stripos($fullDesc, 'combo') !== false || (stripos($fullDesc, 'button') !== false && stripos($fullDesc, 'pant') !== false)) {
        $prodName = 'Combo Diaper';
    } elseif (stripos($fullDesc, 'button') !== false || stripos($fullDesc, 'বাটন') !== false) {
        $prodName = 'Button Diaper';
    } elseif (stripos($fullDesc, 'pant') !== false || stripos($fullDesc, 'প্যান্ট') !== false || stripos($fullDesc, 'diaper') !== false) {
        $prodName = 'Pant Diaper';
    } elseif (stripos($fullDesc, 'pad') !== false || stripos($fullDesc, 'প্যাড') !== false) {
        $prodName = (stripos($fullDesc, 'Dp1') !== false) ? 'Diaper + Pad' : 'Extra Pad';
    } elseif (stripos($fullDesc, 'katha') !== false || stripos($fullDesc, 'কাঁথা') !== false) {
        $prodName = 'বেবি কাঁথা';
    } elseif (stripos($fullDesc, 'pellow') !== false || stripos($fullDesc, 'pillow') !== false || stripos($fullDesc, 'বালিশ') !== false) {
        $prodName = 'বেবি পিলো';
    }
    $productTitle = $pcsNum . ' Pcs ' . $prodName;
}

$amount = number_format((float)$ord['total_amount'], 0);
$rawCid = trim((string)($ord['consignment_id'] ?? ''));
$provName = strtoupper((string)($ord['courier_provider'] ?? 'STEADFAST'));

// Shop Brand Name
$cardBrand = $getBrand((int)($ord['tenant_id'] ?? 1));
$brandName = strtoupper((string)($cardBrand['name'] ?: $shopName ?: 'JS KIDS MART'));
if ($brandName === 'MAYA MONI SHOP' || (int)($ord['tenant_id'] ?? 1) === 5) {
    $brandName = 'SHOPNO MART';
}
?>
<div class="sticker-card-24">
    <!-- TOP CROWN: LARGE PROMINENT CONSIGNMENT ID (GOD MODE) -->
    <div class="s24-cid-header">
        <div class="s24-cid-left">
            <span class="s24-cid-provider"><?= htmlspecialchars($provName) ?> CID</span>
            <span class="s24-cid-code font-mono"><?= $rawCid !== '' ? htmlspecialchars($rawCid) : ('#' . $ordNum) ?></span>
        </div>
        <div class="s24-cid-right">
            <span class="s24-serial-badge"><?= $serialTag ?></span>
        </div>
    </div>

    <!-- Sub Header: Shop Brand + Customer Phone -->
    <div class="s24-header">
        <div class="s24-header-left">
            <span class="s24-brand-name"><?= htmlspecialchars($brandName) ?></span>
        </div>
        <div class="s24-header-phone">
            <span class="s24-phone-icon">📞</span>
            <span class="s24-phone-text <?= strlen($custPhone) > 15 ? 's24-phone-sm' : '' ?>"><?= $custPhone ?></span>
        </div>
    </div>

    <!-- Recipient Name: 👤 Mina Begum -->
    <div class="s24-cust-row">
        <span class="s24-user-icon">👤</span>
        <span class="s24-cust-name"><?= $custName ?></span>
    </div>

    <!-- Address: 📍 Address text... -->
    <div class="s24-addr-row">
        <span class="s24-pin-icon">📍</span>
        <span class="s24-addr-text"><?= $address ?></span>
    </div>

    <!-- Optional Exchange Flag -->
    <?php if ($isExchange): ?>
        <div class="s24-exchange-badge">
            ⚠️ এক চে ঞ্জ পার্সেল
        </div>
    <?php endif; ?>

    <!-- Product Title -->
    <div class="s24-product-row">
        <span class="s24-box-icon">📦</span>
        <span class="s24-product-title"><?= htmlspecialchars($productTitle) ?></span>
    </div>

    <!-- Footer: [SIZE: M]  ৳ 650/- -->
    <div class="s24-footer">
        <div class="s24-size-badge">
            SIZE: <?= htmlspecialchars($sizeTag ?: 'STD') ?>
        </div>
        <div class="s24-price-text">
            ৳ <?= $amount ?>/-
        </div>
    </div>
</div>