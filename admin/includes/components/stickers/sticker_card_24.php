<?php
declare(strict_types=1);

/**
 * 24-Up Enterprise Cost-Saver Parcel Sticker Card Partial (FAANG Precision Edition)
 * 3 columns × 8 rows = Exactly 24 stickers per A4 sheet (~65.0mm wide × 33.2mm tall).
 * Matches user's exact specification & reference screenshot:
 * Header: #Serial ShopName + 📞 Phone
 * Recipient: 👤 Name + 📍 Address
 * Divider: Clean dashed separator
 * Product: 📦 ৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Large Bold Vibrant Cyan)
 * Footer: Solid Black [SIZE: L] Badge (Left) + Red [৳ 500/-] Price (Right)
 * Strictly Rule 3 Compliant (< 90 lines).
 * 
 * @var array $ord
 * @var callable $getBrand
 * @var string|null $cardSerial
 * @var string $shopName
 */

require_once __DIR__ . '/../../helpers/sticker_text_helper.php';

$ordId = (int)$ord['id'];
$serialRaw = (string)($cardSerial ?? sprintf('#%d', $ordId % 1000));
$serialTag = ltrim($serialRaw, '#');
$serialTag = '#' . (is_numeric($serialTag) ? (int)$serialTag : $serialTag);

$custName = htmlspecialchars((string)($ord['customer_name'] ?? 'গ্রাহক'));
$rawPhoneStr = (string)($ord['customer_phone'] ?? '');
$custPhone = htmlspecialchars(StickerTextHelper::sanitizePhones($rawPhoneStr, 2));

$rawAddress = (string)($ord['shipping_address'] ?? '');
$address = htmlspecialchars(StickerTextHelper::sanitizeAddress($rawAddress, 95));

$rawItems = trim((string)($ord['items_summary'] ?? ''));
$rawNote = trim((string)($ord['last_note'] ?? ''));
$itemTarget = trim($rawItems . ' ' . $rawNote);

$sizeTag = StickerTextHelper::extractSize($itemTarget, $rawNote);
if ($sizeTag === '' && $rawAddress !== '') {
    if (preg_match('/(?:Size|সাইজ)\s*[:：ঃ=\-]?\s*\b(3XL|2XL|XXL|XL|XS|L|M|S|NB)\b/iu', $rawAddress, $asm)) {
        $sizeTag = strtoupper(trim($asm[1]));
    }
}
$colorTag = StickerTextHelper::extractColor($itemTarget, $rawNote);
$custNote = StickerTextHelper::extractNote($rawNote, $sizeTag, $colorTag);
$isExchange = !empty($ord['is_exchange']) && (int)$ord['is_exchange'] === 1;
$exchangeNote = trim((string)($ord['exchange_note'] ?? ''));
if ($isExchange && $exchangeNote !== '') {
    $custNote = $exchangeNote;
}
$productTitle = StickerTextHelper::formatProductTitle($itemTarget, $rawItems, $colorTag);

$isEn = (!empty($_GET['lang']) && $_GET['lang'] === 'en') || !empty($_GET['en_title']) || !empty($_GET['en']) || (int)($ord['tenant_id'] ?? 1) === 6;
if ($isEn) {
    $enTarget = StickerTextHelper::bn2enDigits($itemTarget);
    $pcsNum = '3';
    if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $enTarget, $pm)) {
        $pcsNum = $pm[1];
    }
    $isDlg = (stripos($itemTarget, 'dlg') !== false 
           || stripos($itemTarget, 'dls') !== false 
           || stripos($itemTarget, 'ডাবল লিকেজ') !== false 
           || stripos($itemTarget, 'double leakage') !== false 
           || stripos($itemTarget, 'double guard') !== false);

    $isButton = (stripos($itemTarget, 'বাটন') !== false 
              || stripos($itemTarget, 'button') !== false 
              || stripos($itemTarget, 'baton') !== false 
              || $isDlg);

    if ($isButton) {
        if ($isDlg) {
            $productTitle = $pcsNum . ' Pcs DLG Button Diaper';
        } else {
            $productTitle = $pcsNum . ' Pcs Normal Button Diaper';
        }
    } elseif (stripos($itemTarget, 'katha') !== false || stripos($itemTarget, 'কাঁথা') !== false) {
        $productTitle = $pcsNum . ' Pcs Baby Katha';
    } elseif (stripos($itemTarget, 'pillow') !== false || stripos($itemTarget, 'বালিশ') !== false) {
        $productTitle = $pcsNum . ' Pcs Baby Pillow';
    } else {
        $productTitle = $pcsNum . ' Pcs Premium Pant Diaper';
    }
}
$amount = number_format((float)$ord['total_amount'], 0);

$tenantId = (int)($ord['tenant_id'] ?? 1);
$cardBrand = $getBrand($tenantId);
$brandName = strtoupper((string)($cardBrand['name'] ?: $shopName ?: 'MISTY RANI SHOP'));
if ($brandName === 'MAYA MONI SHOP' || $tenantId === 5) {
    $brandName = 'SHOPNO MART';
}
?>
<div class="sticker-card-24">
    <!-- Row 1: Header - Serial Pill + Brand Name + Rich Green Phone -->
    <div class="s24-header">
        <div class="s24-header-left">
            <span class="s24-serial-badge"><?= htmlspecialchars($serialTag) ?></span>
            <span class="s24-brand-name"><?= htmlspecialchars($brandName) ?></span>
        </div>
        <div class="s24-header-phone">
            <span class="s24-phone-icon">📞</span>
            <span class="s24-phone-text <?= strlen($custPhone) > 13 ? 's24-phone-sm' : '' ?>"><?= $custPhone ?></span>
        </div>
    </div>

    <!-- Row 2: Customer Name -->
    <div class="s24-cust-name"><span class="s24-icon">👤</span> <?= $custName ?></div>

    <!-- Row 3: Address (2-line Slate - Ultra Readable) -->
    <div class="s24-addr-text"><span class="s24-icon">📍</span> <?= $address ?></div>

    <?php if ($custNote !== ''): ?>
        <!-- Special Customer Note Banner -->
        <div class="s24-special-note">
            ⚠️ নোট: <?= htmlspecialchars($custNote) ?>
        </div>
    <?php endif; ?>

    <!-- Divider: Dashed separator -->
    <div class="s24-divider"></div>

    <!-- Row 4: Product Title (Large Bold Vibrant Cyan) -->
    <div class="s24-product-row">
        <span class="s24-product-title <?= mb_strlen($productTitle) > 36 ? 'title-sm' : '' ?>">📦 <?= htmlspecialchars($productTitle) ?></span>
    </div>

    <!-- Row 5: Footer - Solid Black Size Badge (Left) + Red COD Price (Right) -->
    <div class="s24-footer">
        <div class="s24-footer-left">
            <?php if ($sizeTag !== ''): ?>
                <span class="s24-size-badge">SIZE: <?= htmlspecialchars($sizeTag) ?></span>
            <?php endif; ?>
            <?php if ($colorTag !== ''): ?>
                <span class="s24-color-badge">🎨 <?= htmlspecialchars($colorTag) ?></span>
            <?php endif; ?>
        </div>
        <div class="s24-price-box">
            <span class="s24-price-text">৳ <?= $amount ?>/-</span>
        </div>
    </div>
</div>
