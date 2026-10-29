<?php
declare(strict_types=1);

/**
 * Checkout Order Summary & Confirm Action Component
 * Strictly modular (< 80 lines, FAANG Modular Rule 3).
 * @version 3.125.0
 */
?>
<!-- Right Column (Sticky Summary - Compact FAANG-Grade Ergonomics) -->
<div class="lg:sticky lg:top-6 h-fit">
    <div class="bg-white border border-[var(--border-color)] rounded-xl sm:rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="flex items-center gap-2 mb-2.5 sm:mb-3">
            <div class="w-1.5 h-5 bg-[var(--primary-color)] rounded"></div>
            <h3 class="text-base sm:text-lg font-bold text-[var(--secondary-color)]">অর্ডার সামারি</h3>
        </div>
        <div class="mt-2 space-y-1.5 sm:space-y-2">
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                <div class="flex items-center gap-2.5 min-w-0">
                    <img id="summary-img" src="<?php echo htmlspecialchars($defaultProductImage); ?>" alt="Product" class="w-11 h-11 rounded-lg object-cover border border-gray-200 shrink-0">
                    <div class="min-w-0">
                        <span id="summary-product-name" class="font-bold text-gray-800 text-xs sm:text-sm block leading-tight truncate"><?php echo htmlspecialchars($initialProductName); ?></span>
                        <?php if (empty($hideQuantityControls)): ?>
                        <small id="summary-product-qty" class="text-gray-500 text-[11px]">× <?php echo $initialQuantity; ?></small>
                        <?php else: ?>
                        <small id="summary-product-qty" class="text-gray-500 hidden"></small>
                        <?php endif; ?>
                    </div>
                </div>
                <span id="summary-product-price" class="font-extrabold text-gray-800 text-sm sm:text-base shrink-0 ml-2">৳<?php echo number_format($initialSubtotal, 0); ?></span>
            </div>
            <div class="flex justify-between items-center py-1 text-xs sm:text-sm text-gray-600">
                <span>সাবটোটাল</span>
                <span id="summary-subtotal" class="font-semibold text-gray-800">৳<?php echo number_format($initialSubtotal, 0); ?></span>
            </div>
            <div class="flex justify-between items-center py-1 text-xs sm:text-sm text-gray-600 border-b border-gray-100 <?php echo $isFreeDelivery ? 'hidden' : ''; ?>" id="delivery-charge-section">
                <span>ডেলিভারি চার্জ</span>
                <span id="summary-delivery" class="font-semibold text-gray-800">৳<?php echo number_format($initialDeliveryCharge, 0); ?></span>
            </div>
            <div class="flex justify-between items-center pt-2 text-base sm:text-lg font-black text-[var(--primary-color)]">
                <span>সর্বমোট মূল্য</span>
                <span id="summary-total" class="text-lg sm:text-xl font-black">৳<?php echo number_format($initialTotal, 0); ?></span>
            </div>
        </div>

        <div class="mt-3 <?php echo $isFreeDelivery ? 'hidden' : ''; ?>" id="delivery-options-container">
            <h4 class="font-bold mb-1.5 text-gray-700 text-xs sm:text-sm">ডেলিভারি এলাকা</h4>
            <div class="space-y-2">
                <?php foreach ($deliveryOptions as $key => $option): ?>
                <label class="flex items-center gap-2.5 p-2.5 border rounded-lg cursor-pointer transition-all duration-200 hover:bg-orange-50 hover:border-[var(--primary-color)] has-[:checked]:bg-orange-50 has-[:checked]:border-[var(--primary-color)] has-[:checked]:ring-1 has-[:checked]:ring-[var(--primary-color)]">
                    <input type="radio" name="delivery_area" value="<?php echo htmlspecialchars(number_format($option['charge'], 2, '.', '')); ?>" data-option-key="<?php echo $key; ?>"
                           class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" <?php echo $defaultShippingOption === $key ? 'checked' : ''; ?>>
                    <div class="flex justify-between w-full font-medium text-xs sm:text-sm text-gray-700">
                        <span><?php echo htmlspecialchars($option['label']); ?></span>
                        <span class="font-bold text-gray-800"><?php echo $option['charge'] > 0 ? number_format($option['charge'], 0) . ' টাকা' : 'ফ্রি'; ?></span>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="mt-2.5 py-1.5 px-3 text-center text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg <?php echo $isFreeDelivery ? '' : 'hidden'; ?>">
            <i class="fa-solid fa-truck-fast text-emerald-600 mr-1"></i> সারা বাংলাদেশে ফ্রি ডেলিভারি! 🎉
        </div>

        <?php if (!empty($sizeSectionShouldRender)): ?>
        <?php
        $resolvedSizeOptions = !empty($initialProductSizeOptions) 
            ? $initialProductSizeOptions 
            : (!empty($productSizeOptionsMap) ? (reset($productSizeOptionsMap) ?: []) : []);
        $firstOptLabel = !empty($resolvedSizeOptions[0]['label']) ? $resolvedSizeOptions[0]['label'] : '';
        $isSizeVariant = (bool)preg_match('/(কেজি|kg|সাইজ|size|\bS\b|\bM\b|\bL\b|\bXL\b)/iu', $firstOptLabel);
        $variantIcon = $isSizeVariant ? 'fa-ruler-combined' : 'fa-palette';
        $variantHeading = $isSizeVariant ? 'সাইজ নির্বাচন করুন:' : 'কালার নির্বাচন করুন:';
        ?>
        <!-- Color / Size Variant Selector (Directly Above Submit Button) -->
        <div id="summary-size-options-card" class="mt-3 p-3 bg-gradient-to-r from-orange-50/80 to-amber-50/80 border-2 border-orange-200 rounded-xl"<?php echo $sizeCardInitialAttribute; ?>>
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-gray-800 flex items-center gap-1.5">
                    <i class="fa-solid <?php echo $variantIcon; ?> text-orange-500 text-sm"></i>
                    <span id="summary-variant-title"><?php echo $variantHeading; ?></span>
                    <span class="text-red-500 font-bold">*</span>
                </span>
                <span class="text-[11px] font-semibold text-orange-600 bg-orange-100 px-2 py-0.5 rounded-full">পছন্দমতো সিলেক্ট করুন</span>
            </div>
            <div id="summary-size-options-list" class="flex flex-wrap gap-2">
                <?php if (!empty($resolvedSizeOptions)): ?>
                    <?php foreach ($resolvedSizeOptions as $sIdx => $sOpt): 
                        $sLabel = trim((string)($sOpt['label'] ?? ''));
                        $sValue = trim((string)($sOpt['value'] ?? '')) ?: $sLabel;
                        if ($sLabel === '') continue;
                        $sChecked = ($selectedSizeValue !== '') ? ($selectedSizeValue === $sValue) : ($sIdx === 0);
                    ?>
                    <label class="summary-size-pill flex items-center gap-1.5 px-3 py-1.5 rounded-lg border-2 border-gray-200 bg-white text-xs font-bold text-gray-700 cursor-pointer transition-all duration-150 hover:border-orange-400 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-500 has-[:checked]:text-white has-[:checked]:shadow-xs">
                        <input type="radio" name="size_summary" value="<?php echo htmlspecialchars($sValue); ?>" class="h-3.5 w-3.5 accent-orange-500 cursor-pointer" <?php echo $sChecked ? 'checked' : ''; ?>>
                        <span><?php echo htmlspecialchars($sLabel); ?></span>
                    </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (isset($errors['size'])): ?>
                <p class="mt-1.5 text-xs text-red-600 font-bold"><?php echo htmlspecialchars($errors['size']); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="mt-3 sm:mt-4">
            <button type="submit" id="submit-order-btn" class="w-full flex justify-between items-center bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white text-base sm:text-lg font-black py-3 sm:py-3.5 px-4 sm:px-5 rounded-xl shadow-lg hover:shadow-xl transition-all transform active:scale-[0.98] cursor-pointer">
                <span id="submit-btn-text"><i class="fa-solid fa-lock mr-1.5"></i> অর্ডার কনফার্ম করুন</span>
                <span id="btn-total" class="font-black bg-white/20 px-2 py-0.5 rounded-md text-sm sm:text-base">৳<?php echo number_format($initialTotal, 0); ?></span>
            </button>
            <div class="flex items-center justify-center gap-3 text-[11px] text-gray-500 mt-2 font-medium">
                <span><i class="fa-solid fa-shield-halved text-green-600"></i> নিরাপদ চেকআউট</span>
                <span>•</span>
                <span><i class="fa-solid fa-hand-holding-dollar text-green-600"></i> ক্যাশ অন ডেলিভারি</span>
            </div>
        </div>
    </div>
</div>
