<?php
declare(strict_types=1);

/**
 * Checkout Package & Variant Size Selector Component (FAANG Dual-Tier Edition)
 * Modular (< 180 lines, FAANG Modular Rule 3).
 * Supports standard profiles and intelligent luxury tiered grouping.
 * @version 3.126.0
 */

$rawProducts = $checkoutProfile['products'] ?? [];
$productCount = count($rawProducts);

// Tenant 2 (Misty Rani) only: raw image-URL color labels render as swatch +
// human label instead of the URL. Other tenants render exactly as before.
if (!isset($isMistyTenant2Checkout)) {
    $selectorHost = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
    $selectorSource = strtolower(basename((string)($checkoutProfile['source_filename'] ?? $checkoutProfile['page_filename'] ?? '')));
    $isMistyTenant2Checkout = ((int)($checkoutProfile['tenant_id'] ?? 0) === 2)
        || in_array($selectorHost, ['mistyrani.store', 'www.mistyrani.store'], true)
        || str_starts_with($selectorSource, 'misty-')
        || str_contains($selectorSource, 'mistyrani');
}

$regularProducts = [];
$premiumProducts = [];
$hasTiers = false;

// Only enable dual-tier grouping on dedicated button diaper pages with double-leakage variants
$hasButtonDiaper = false;
$hasDoubleLeakage = false;
foreach ($rawProducts as $prod) {
    if (strpos($prod['name'], 'বাটন') !== false) $hasButtonDiaper = true;
    if (strpos($prod['name'], 'ডাবল লিকেজ') !== false) $hasDoubleLeakage = true;
}

if ($hasButtonDiaper && $hasDoubleLeakage) {
    foreach ($rawProducts as $prod) {
        if (strpos($prod['name'], 'ডাবল লিকেজ') !== false) {
            $hasTiers = true;
            $premiumProducts[] = $prod;
        } else {
            $regularProducts[] = $prod;
        }
    }
}

$tierGroups = [];
if ($hasTiers && !empty($premiumProducts) && !empty($regularProducts)) {
    $tierGroups[] = [
        'type' => 'regular',
        'title' => '☀️ রেগুলার বাটন ডায়াপার',
        'subtitle' => 'দিনের বেলার সাধারণ ব্যবহারে আরামদায়ক',
        'badge' => '১০০% ওয়াশেবল',
        'products' => $regularProducts
    ];
    $tierGroups[] = [
        'type' => 'premium',
        'title' => '👑 প্রিমিয়াম ডাবল লিকেজ গার্ড',
        'subtitle' => 'রাতভর ১০০% লিক-প্রুফ নিশ্চিন্ত ঘুম',
        'badge' => '⭐ ৫০% বেশি প্যাড',
        'products' => $premiumProducts
    ];
} else {
    $pantProducts = [];
    $skirtProducts = [];
    $otherProducts = [];
    foreach ($rawProducts as $prod) {
        $pName = $prod['name'] ?? '';
        if (strpos($pName, 'স্কার্ট') !== false || strpos($pName, 'skirt') !== false) {
            $skirtProducts[] = $prod;
        } elseif (strpos($pName, 'প্যান্ট') !== false || strpos($pName, 'pant') !== false) {
            $pantProducts[] = $prod;
        } else {
            $otherProducts[] = $prod;
        }
    }

    if (!empty($pantProducts)) {
        usort($pantProducts, fn($a, $b) => (float)($b['price'] ?? 0) <=> (float)($a['price'] ?? 0));
        $standardProducts = array_merge($pantProducts, $otherProducts, $skirtProducts);
    } else {
        $standardProducts = array_values($rawProducts);
        usort($standardProducts, fn($a, $b) => (float)($b['price'] ?? 0) <=> (float)($a['price'] ?? 0));
    }

    $tierGroups[] = [
        'type' => 'standard',
        'products' => $standardProducts
    ];
}
?>

<!-- Package Selection Flow (Standard & Dual-Tier Architecture) -->
<?php foreach ($tierGroups as $group): 
    $isPrem = ($group['type'] === 'premium');
    $isReg = ($group['type'] === 'regular');
    $gProducts = $group['products'];
    $gCount = count($gProducts);
    $gridClass = ($gCount >= 3) ? 'grid grid-cols-2 gap-2 sm:gap-3' : 'grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3';
?>
    <?php if ($isPrem): ?>
    <div class="mt-4 p-3 sm:p-4 bg-gradient-to-br from-purple-50/90 via-indigo-50/50 to-amber-50/40 rounded-2xl border-2 border-purple-400 shadow-sm relative">
        <div class="flex items-center justify-between pb-2 mb-3 border-b border-purple-200/90">
            <div class="flex items-center gap-1.5">
                <span class="bg-gradient-to-r from-purple-700 via-indigo-700 to-purple-800 text-white text-[11px] sm:text-xs font-black px-3 py-1 rounded-full shadow-2xs flex items-center gap-1">
                    <span>👑</span> <?php echo htmlspecialchars($group['title']); ?>
                </span>
                <span class="text-[11px] sm:text-xs text-purple-900 font-extrabold hidden sm:inline"><?php echo htmlspecialchars($group['subtitle']); ?></span>
            </div>
            <span class="bg-amber-100 text-amber-900 border border-amber-300 text-[10px] sm:text-[11px] font-black px-2 py-0.5 rounded shadow-2xs"><?php echo htmlspecialchars($group['badge']); ?></span>
        </div>
    <?php elseif ($isReg): ?>
    <div class="mb-3.5">
        <div class="flex items-center justify-between pb-1.5 mb-2.5 border-b-2 border-emerald-200">
            <div class="flex items-center gap-1.5">
                <span class="bg-emerald-600 text-white text-[11px] sm:text-xs font-black px-2.5 py-0.5 rounded-full shadow-2xs">
                    <?php echo htmlspecialchars($group['title']); ?>
                </span>
                <span class="text-[11px] sm:text-xs text-gray-600 font-bold hidden sm:inline"><?php echo htmlspecialchars($group['subtitle']); ?></span>
            </div>
            <span class="text-[10px] sm:text-[11px] font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200"><?php echo htmlspecialchars($group['badge']); ?></span>
        </div>
    <?php endif; ?>

    <div class="<?php echo $gridClass; ?>">
        <?php foreach ($gProducts as $pIdx => $product): 
            $productId = (int)$product['id'];
            $isChecked = $initialSelectedProductId === $productId;
            $hasCompare = ($product['compare_price'] ?? null) !== null && (float)$product['compare_price'] > (float)$product['price'];
            $isPopular = ($isReg && $pIdx === 1) || ($isPrem && $pIdx === 1) || strpos($product['name'], '৪ পিস') !== false;
            
            $cardBorder = $isPrem 
                ? 'border-2 border-purple-300 hover:border-purple-600 ring-1 ring-purple-100 bg-white' 
                : ($isReg ? 'border-2 border-emerald-200/80 hover:border-emerald-500 bg-white' : 'border-2 border-gray-200 hover:border-[var(--primary-color)]/60 bg-white');
            $premSelected = ($isPrem && $isChecked) ? 'selected border-purple-600 ring-2 ring-purple-400 shadow-md bg-purple-50/20' : ($isChecked ? 'selected' : '');
        ?>
        <label class="package-card-label <?php echo $isPrem ? 'package-card-premium' : ''; ?> relative p-2.5 sm:p-3 rounded-xl flex flex-col items-center text-center cursor-pointer transition-all duration-150 select-none <?php echo $cardBorder; ?> <?php echo $premSelected; ?>">
            <input type="radio" class="package-radio-input absolute inset-0 opacity-0 pointer-events-none" name="package"
                   value="<?php echo $productId; ?>" aria-label="<?php echo htmlspecialchars($product['name']); ?>"
                   data-price="<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', '')); ?>"
                   data-name="<?php echo htmlspecialchars($product['name']); ?>"
                   data-image="<?php echo htmlspecialchars(!empty($product['image_url']) ? $product['image_url'] : $checkoutImageFallback); ?>"
                   <?php echo $isChecked ? 'checked' : ''; ?>>

            <div class="radio-indicator absolute left-2 top-2 w-4 h-4 bg-white border-2 <?php echo $isPrem ? 'border-purple-600' : 'border-[var(--primary-color)]'; ?> rounded-full flex items-center justify-center z-10">
                <div class="w-2 h-2 rounded-full radio-indicator-dot transition-colors <?php echo ($isPrem && $isChecked) ? 'bg-purple-600' : ''; ?>"></div>
            </div>

            <?php if ($isPrem): ?>
            <span class="absolute right-1.5 top-1.5 bg-gradient-to-r from-purple-700 to-indigo-700 text-white text-[10px] font-black px-1.5 py-0.5 rounded shadow-xs">
                <?php echo $isPopular ? '👑 সেরা আলটিমেট' : '🛡️ ৩ডি ব্যারিয়ার'; ?>
            </span>
            <?php elseif ($isPopular): ?>
            <span class="absolute right-1.5 top-1.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-[10px] font-black px-1.5 py-0.5 rounded shadow-xs">
                🔥 সেরা অফার
            </span>
            <?php endif; ?>
            
            <div class="<?php echo $gCount === 1 ? 'w-24 h-24 sm:w-28 sm:h-28' : 'w-16 h-16 sm:w-20 sm:h-20'; ?> border border-gray-200 rounded-xl overflow-hidden bg-white shrink-0 mt-2 mb-2 shadow-2xs">
                <img src="<?php echo htmlspecialchars(!empty($product['image_url']) ? $product['image_url'] : $checkoutImageFallback); ?>"
                     class="w-full h-full object-cover" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
            </div>
            
            <div class="w-full min-w-0">
                <h3 class="font-bold text-gray-800 text-xs sm:text-sm leading-snug line-clamp-2">
                    <?php echo htmlspecialchars($product['name']); ?>
                </h3>
                <div class="flex items-center justify-center gap-1.5 mt-1.5">
                    <span class="<?php echo $isPrem ? 'bg-purple-700' : 'bg-[#F75B5B]'; ?> text-white font-extrabold text-sm sm:text-base py-0.5 px-2 rounded-md">
                        ৳<?php echo number_format((float)$product['price'], 0); ?>
                    </span>
                    <?php if ($hasCompare): ?>
                    <span class="text-[11px] text-gray-400 line-through">
                        ৳<?php echo number_format((float)$product['compare_price'], 0); ?>
                    </span>
                    <?php endif; ?>
                </div>
                <input type="hidden" class="qty-input" name="quantities[<?php echo $productId; ?>]" value="1">
            </div>
        </label>
        <?php endforeach; ?>
    </div>

    <?php if ($isPrem || $isReg): ?>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<!-- Size Selection Card (Conditional) -->
<?php if ($sizeSectionShouldRender): 
    $firstOptLabel = !empty($initialProductSizeOptions[0]['display_label']) ? $initialProductSizeOptions[0]['display_label'] : (!empty($initialProductSizeOptions[0]['label']) ? $initialProductSizeOptions[0]['label'] : '');
    $isSizeVariant = (bool)preg_match('/(কেজি|kg|সাইজ|size|\bS\b|\bM\b|\bL\b|\bXL\b)/iu', $firstOptLabel);
    $sizeBadgeText = $isSizeVariant ? 'সাইজ বাছাই করুন' : 'কালার বাছাই করুন';
?>
<div id="size-options-card" class="relative border-2 border-[var(--primary-color)] rounded-lg p-4 pt-9 bg-white shadow-xs"<?php echo $sizeCardInitialAttribute; ?>>
    <div class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-[var(--primary-color)] text-white font-semibold text-sm px-4 py-1 rounded-md shadow-md">
        <span id="size-card-title-text"><?php echo $sizeBadgeText; ?></span> <span class="text-white/80 font-bold">*</span>
    </div>
    <div id="size-options-list" class="flex flex-wrap gap-x-6 gap-y-3">
        <?php if (!empty($initialProductSizeOptions)): ?>
            <?php foreach ($initialProductSizeOptions as $idx => $sOpt):
                $sLabel = trim((string)($sOpt['label'] ?? ''));
                $sValue = trim((string)($sOpt['value'] ?? '')) ?: $sLabel;
                if ($sLabel === '') continue;
                $sDisplayLabel = $sLabel;
                $sSwatchUrl = '';
                if (!empty($isMistyTenant2Checkout)) {
                    if (!empty($sOpt['display_label'])) {
                        $sDisplayLabel = (string)$sOpt['display_label'];
                        $sSwatchUrl = (string)($sOpt['swatch_url'] ?? '');
                    } elseif (function_exists('baby_katha_misty_color_display')) {
                        $colorDisplay = baby_katha_misty_color_display($sLabel, (int)$idx);
                        if ($colorDisplay !== null) {
                            $sDisplayLabel = $colorDisplay['display_label'];
                            $sSwatchUrl = $colorDisplay['swatch_url'];
                        }
                    }
                }
                $optionId = "size-option-dynamic-{$idx}";
                $isChecked = ($selectedSizeValue !== '') ? ($selectedSizeValue === $sValue) : (empty($requireExplicitSelection) && $idx === 0);
            ?>
            <label class="flex items-center gap-2 text-base font-medium text-[var(--secondary-color)] cursor-pointer" for="<?php echo $optionId; ?>">
                <input type="radio" id="<?php echo $optionId; ?>" name="size" value="<?php echo htmlspecialchars($sValue); ?>" class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" <?php echo $isChecked ? 'checked' : ''; ?>>
                <?php if ($sSwatchUrl !== ''): ?>
                <img src="<?php echo htmlspecialchars($sSwatchUrl); ?>" alt="<?php echo htmlspecialchars($sDisplayLabel); ?>" width="28" height="28" loading="lazy" decoding="async" class="w-7 h-7 rounded-full object-cover border border-gray-300 shrink-0">
                <?php endif; ?>
                <span><?php echo htmlspecialchars($sDisplayLabel); ?></span>
            </label>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
