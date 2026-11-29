<?php
declare(strict_types=1);

/**
 * Sticker Placeholder Card for Empty Grid Slots (24-Up A4)
 * Preserves 3x8 Cutting Grid Alignment on Last Sheet.
 * Displays Shop Brand watermark centered in light gray.
 * Strictly < 30 lines (FAANG Modular Rule 3).
 * 
 * @var string $shopName
 * @var int $activeTenantId
 */
$placeholderBrand = strtoupper((string)($shopName ?: 'SHOPNO MART'));
if ($placeholderBrand === 'MAYA MONI SHOP' || ($activeTenantId ?? 1) === 5) {
    $placeholderBrand = 'SHOPNO MART';
}
?>
<div class="sticker-card-24 placeholder-card">
    <div class="placeholder-watermark">
        <?= htmlspecialchars($placeholderBrand) ?>
    </div>
</div>
