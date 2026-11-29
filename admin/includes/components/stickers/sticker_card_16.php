<?php
declare(strict_types=1);

/**
 * 16-Up FAANG Logistics Grade Parcel Sticker Card Partial (Apple/Amazon Precision Edition)
 * 4 Columns × 4 Rows = Exactly 16 stickers per standard A4 sheet (~47.5mm wide × 66.0mm tall).
 * Proportional Vertical Balance, 0% Dead Space, Sleek Laser Barcode, Prominent Phone & COD.
 * Zero Toner-Wasting Heavy Black Blobs, Ultra-Crisp Scanner Certified.
 * Strictly Rule 3 Compliant (< 150 lines).
 * 
 * @var array $ord
 * @var callable $getBrand
 * @var string|null $cardSerial
 * @var string $shopName
 */

require_once __DIR__ . '/../../helpers/sticker_text_helper.php';

$ordId = (int)$ord['id'];
$serialTag = htmlspecialchars((string)($cardSerial ?? sprintf('#%03d', $ordId % 1000)));
$custName = htmlspecialchars((string)($ord['customer_name'] ?? 'গ্রাহক'));

// 1. Phone number (Bengali digits auto-converted, standard BD format)
$rawPhoneStr = (string)($ord['customer_phone'] ?? '');
$custPhone = htmlspecialchars(StickerTextHelper::sanitizePhones($rawPhoneStr, 2));

// 2. Address & attributes (Sanitized & constrained)
$rawAddress = (string)($ord['shipping_address'] ?? '');
$address = htmlspecialchars(StickerTextHelper::sanitizeAddress($rawAddress, 110));

// 3. Item Data & Strict Attributes
$rawItems = trim((string)($ord['items_summary'] ?? ''));
$rawNote = trim((string)($ord['last_note'] ?? ''));
$itemTarget = trim($rawItems . ' ' . $rawNote . ' ' . $rawAddress);

$sizeTag = StickerTextHelper::extractSize($itemTarget, $rawNote);
$colorTag = StickerTextHelper::extractColor($itemTarget, $rawNote);
$custNote = StickerTextHelper::extractNote($rawNote, $sizeTag, $colorTag);
$productTitle = StickerTextHelper::formatProductTitle($itemTarget, $rawItems, $colorTag);
$amount = number_format((float)$ord['total_amount'], 0);

// 4. Shop Brand Name (Dynamic per tenant)
$tenantId = (int)($ord['tenant_id'] ?? 1);
$cardBrand = $getBrand($tenantId);
$brandName = strtoupper((string)($cardBrand['name'] ?: $shopName ?: 'SHOPNO MART'));
if ($brandName === 'MAYA MONI SHOP' || $tenantId === 5) {
    $brandName = 'SHOPNO MART';
}

$rawCid = trim((string)($ord['consignment_id'] ?? ''));
$scanCode = $rawCid !== '' ? $rawCid : (string)($ord['order_number'] ?: ('JS-' . $ordId));
$provName = strtoupper((string)($ord['courier_provider'] ?? 'PATHAO'));
?>
<div class="sticker-card-16">
    <!-- Zone 1: Elegant Brand Header -->
    <div class="s16-brand-header">
        <div class="s16-brand-left">
            <span class="s16-serial-pill"><?= $serialTag ?></span>
            <span class="s16-brand-name"><?= htmlspecialchars($brandName) ?></span>
        </div>
        <div class="s16-order-tag">#<?= htmlspecialchars((string)($ord['order_number'] ?: $ordId)) ?></div>
    </div>

    <!-- Zone 2: Delivery & Customer Info (Large Phone + Clear Address) -->
    <div class="s16-recipient-card">
        <div class="s16-phone-highlight">
            <span class="s16-phone-icon">📞</span>
            <span class="s16-phone-val"><?= $custPhone ?></span>
        </div>
        <div class="s16-name-line"><span class="s16-field-icon">👤</span> <?= $custName ?></div>
        <div class="s16-address-line"><span class="s16-field-icon">📍</span> <?= $address ?></div>
    </div>

    <?php if ($custNote !== ''): ?>
        <!-- Zone 3: Special Delivery Note Banner -->
        <div class="s16-note-banner">
            <span class="s16-note-icon">⚠️</span> <span>নোট: <?= htmlspecialchars($custNote) ?></span>
        </div>
    <?php endif; ?>

    <!-- Zone 4: Product & Packing Spec Card -->
    <div class="s16-spec-card">
        <div class="s16-prod-title">📦 <?= htmlspecialchars($productTitle) ?></div>
        <div class="s16-badges-row">
            <div class="s16-badges-left">
                <?php if ($sizeTag !== ''): ?>
                    <span class="s16-size-pill">SIZE: <?= htmlspecialchars($sizeTag) ?></span>
                <?php endif; ?>
                <?php if ($colorTag !== ''): ?>
                    <span class="s16-color-pill">🎨 <?= htmlspecialchars($colorTag) ?></span>
                <?php endif; ?>
            </div>
            <div class="s16-cod-mini-label">✓ ক্যাশ অন ডেলিভারি</div>
        </div>
    </div>

    <!-- Zone 5: COD Amount & Sleek High-Contrast Laser Scanner Dock -->
    <div class="s16-laser-dock">
        <div class="s16-dock-header">
            <span class="s16-courier-tag">🚚 <?= htmlspecialchars($provName) ?></span>
            <span class="s16-price-pill">৳ <?= $amount ?>/-</span>
        </div>
        <div class="s16-laser-svg-wrap">
            <svg id="barcode-<?= $ordId ?>" class="barcode-svg s16-laser-barcode-svg" data-barcode="<?= htmlspecialchars($scanCode) ?>"></svg>
        </div>
        <div class="s16-tracking-code-line"><?= htmlspecialchars($scanCode) ?></div>
    </div>
</div>
