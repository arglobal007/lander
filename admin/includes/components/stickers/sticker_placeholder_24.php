<?php
declare(strict_types=1);

/**
 * Sticker Placeholder Card for Empty Grid Slots (24-Up A4)
 * Preserves 3x8 Cutting Grid Alignment on Last Sheet.
 * Strictly < 30 lines (FAANG Modular Rule 3).
 * 
 * @var string $shopName
 */
?>
<div class="sticker-card-24 placeholder-card">
    <div class="placeholder-watermark">
        <?= htmlspecialchars($shopName ?: 'MISTY RANI SHOP') ?>
    </div>
</div>
