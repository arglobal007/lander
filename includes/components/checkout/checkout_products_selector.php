<?php
declare(strict_types=1);

/**
 * Checkout Package & Variant Size Selector Component
 * Strictly modular (< 100 lines, FAANG Modular Rule 3).
 * @version 3.125.0
 */
?>
<?php
$productCount = count($checkoutProfile['products'] ?? []);
$gridClass = ($productCount >= 3) ? 'grid grid-cols-2 gap-2 sm:gap-3' : 'grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3';
?>
<!-- Package Selection Grid (Compact FAANG-Grade Ergonomics) -->
<div class="<?php echo $gridClass; ?>">
    <?php 
    $pIdx = 0;
    foreach ($checkoutProfile['products'] as $product): 
        $pIdx++;
        $productId = (int)$product['id'];
        $isChecked = $initialSelectedProductId === $productId;
        $hasCompare = ($product['compare_price'] ?? null) !== null 
                      && (float)$product['compare_price'] > (float)$product['price'];
        $isPopular = ($pIdx === 2 || strpos($product['name'], '৪ পিস') !== false);
    ?>
    <label class="package-card-label relative p-2.5 sm:p-3 bg-white border-2 border-gray-200 rounded-xl flex flex-col items-center text-center cursor-pointer transition-all duration-150 hover:border-[var(--primary-color)]/60 select-none <?php echo $isChecked ? 'selected' : ''; ?>">
        
        <input type="radio"
               class="package-radio-input absolute inset-0 opacity-0 pointer-events-none"
               name="package"
               value="<?php echo $productId; ?>"
               aria-label="<?php echo htmlspecialchars($product['name']); ?>"
               data-price="<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', '')); ?>"
               data-name="<?php echo htmlspecialchars($product['name']); ?>"
               data-image="<?php echo htmlspecialchars(!empty($product['image_url']) ? $product['image_url'] : $checkoutImageFallback); ?>"
            <?php echo $isChecked ? 'checked' : ''; ?>>

        <!-- Radio Circle -->
        <div class="radio-indicator absolute left-2 top-2 w-4 h-4 bg-white border-2 border-[var(--primary-color)] rounded-full flex items-center justify-center z-10">
            <div class="w-2 h-2 rounded-full radio-indicator-dot transition-colors"></div>
        </div>

        <?php if ($isPopular): ?>
        <span class="absolute right-1.5 top-1.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-[10px] font-black px-1.5 py-0.5 rounded shadow-xs">
            🔥 সেরা অফার
        </span>
        <?php endif; ?>
        
        <!-- Image Box -->
        <div class="w-14 h-14 sm:w-16 sm:h-16 border border-gray-200 rounded-lg overflow-hidden bg-gray-50 shrink-0 mt-2 mb-1.5">
            <img src="<?php echo htmlspecialchars(!empty($product['image_url']) ? $product['image_url'] : $checkoutImageFallback); ?>"
                 class="w-full h-full object-cover" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
        </div>
        
        <!-- Content -->
        <div class="w-full min-w-0">
            <h3 class="font-bold text-gray-800 text-xs sm:text-sm leading-snug line-clamp-2">
                <?php echo htmlspecialchars($product['name']); ?>
            </h3>
            <div class="flex items-center justify-center gap-1.5 mt-1.5">
                <span class="bg-[#F75B5B] text-white font-extrabold text-sm sm:text-base py-0.5 px-2 rounded-md">
                    ৳<?php echo number_format((float)$product['price'], 0); ?>
                </span>
                <?php if ($hasCompare): ?>
                <span class="text-[11px] text-gray-400 line-through">
                    ৳<?php echo number_format((float)$product['compare_price'], 0); ?>
                </span>
                <?php endif; ?>
            </div>
            <?php if (empty($hideQuantityControls)): ?>
            <div class="flex items-center justify-center mt-1.5">
                <span class="text-gray-500 text-[11px] mr-1">Qty:</span>
                <button type="button" class="qty-btn w-5 h-5 flex items-center justify-center rounded border text-gray-600 cursor-pointer" data-action="decrease">-</button>
                <input type="number"
                       class="qty-input w-8 h-6 text-center border-x-0 focus:ring-0 text-xs text-gray-700"
                       name="quantities[<?php echo $productId; ?>]"
                       aria-label="<?php echo htmlspecialchars($product['name']); ?> পরিমাণ"
                       value="<?php echo $quantityDefaults[$productId] ?? 1; ?>" min="1">
                <button type="button" class="qty-btn w-5 h-5 flex items-center justify-center rounded border text-gray-600 cursor-pointer" data-action="increase">+</button>
            </div>
            <?php else: ?>
            <input type="hidden" class="qty-input" name="quantities[<?php echo $productId; ?>]" value="1">
            <?php endif; ?>
        </div>
    </label>
    <?php endforeach; ?>
</div>

<!-- Size Selection Card (Conditional) -->
<?php if ($sizeSectionShouldRender): ?>
<div id="size-options-card" class="relative border-2 border-[var(--primary-color)] rounded-lg p-4 pt-9 bg-white shadow-xs"<?php echo $sizeCardInitialAttribute; ?>>
    <div class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-[var(--primary-color)] text-white font-semibold text-sm px-4 py-1 rounded-md shadow-md">
        সাইজ বাছাই করুন <span class="text-white/80 font-bold">*</span>
    </div>
    <div id="size-options-list" class="flex flex-wrap gap-x-6 gap-y-3">
        <!-- JS will dynamically render size radio options here -->
    </div>
    <?php if (isset($errors['size'])): ?>
        <p class="mt-2 text-sm text-[var(--error-color)]"><?php echo htmlspecialchars($errors['size']); ?></p>
    <?php endif; ?>
</div>
<?php endif; ?>
