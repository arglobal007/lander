<?php
declare(strict_types=1);

/**
 * Checkout Customer Delivery Information Form Component
 * Strictly modular (< 60 lines, FAANG Modular Rule 3).
 * @version 3.125.0
 */
?>
<!-- Delivery Information Card (Compact FAANG-Grade Ergonomics) -->
<div class="bg-white border border-[var(--border-color)] rounded-xl sm:rounded-2xl p-4 sm:p-6 shadow-sm" id="order-form">
    <div class="flex items-center gap-2 mb-3.5 sm:mb-4">
        <div class="w-1.5 h-5 bg-[var(--primary-color)] rounded"></div>
        <h3 class="text-lg sm:text-xl font-bold text-[var(--secondary-color)]">ডেলিভারি তথ্য</h3>
    </div>
    <div class="space-y-3 sm:space-y-3.5">
        <div>
            <label for="name" class="block font-bold text-gray-700 text-xs sm:text-sm mb-1">আপনার নাম <span class="text-red-500">*</span></label>
            <input type="text" id="name" name="full_name" placeholder="এখানে আপনার সম্পূর্ণ নাম লিখুন" value="<?php echo htmlspecialchars($oldInput['full_name']); ?>"
                   autocomplete="name" autocapitalize="words"
                   class="block w-full rounded-lg border border-gray-300 bg-gray-50/70 px-3.5 py-2 sm:py-2.5 text-sm sm:text-base text-gray-700 placeholder-gray-400 focus:bg-white focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/30 transition-all duration-200 <?php echo isset($errors['full_name']) ? 'border-red-500' : '' ?>" required>
            <?php if (isset($errors['full_name'])): ?>
                <p class="mt-1 text-xs text-[var(--error-color)]"><?php echo htmlspecialchars($errors['full_name']); ?></p>
            <?php endif; ?>
        </div>
        <div>
            <label for="phone" class="block font-bold text-gray-700 text-xs sm:text-sm mb-1">আপনার মোবাইল নাম্বার <span class="text-red-500">*</span></label>
            <input type="tel" id="phone" name="phone" placeholder="০১৭XXXXXXXX (১১ ডিজিট)" value="<?php echo htmlspecialchars($oldInput['phone']); ?>"
                   inputmode="numeric" autocomplete="tel"
                   class="block w-full rounded-lg border border-gray-300 bg-gray-50/70 px-3.5 py-2 sm:py-2.5 text-sm sm:text-base text-gray-700 placeholder-gray-400 font-mono tracking-wide focus:bg-white focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/30 transition-all duration-200 <?php echo isset($errors['phone']) ? 'border-red-500' : '' ?>" required>
            <span id="phone-feedback" class="text-[10px] sm:text-[11px] text-gray-400 block mt-0.5">১১ ডিজিটের সচল মোবাইল নম্বর লিখুন</span>
            <?php if (isset($errors['phone'])): ?>
                <p class="mt-1 text-xs text-[var(--error-color)]"><?php echo htmlspecialchars($errors['phone']); ?></p>
            <?php endif; ?>
        </div>
        <div>
            <label for="address" class="block font-bold text-gray-700 text-xs sm:text-sm mb-1">আপনার ঠিকানা <span class="text-red-500">*</span></label>
            <textarea id="address" name="address" rows="2" placeholder="বাসা/গ্রাম, রোড, থানা/উপজেলা, জেলা" autocomplete="street-address"
                      class="block w-full rounded-lg border border-gray-300 bg-gray-50/70 px-3.5 py-2 sm:py-2.5 text-sm sm:text-base text-gray-700 placeholder-gray-400 focus:bg-white focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/30 transition-all duration-200 <?php echo isset($errors['address']) ? 'border-red-500' : '' ?>" required><?php echo htmlspecialchars($oldInput['address']); ?></textarea>
            <?php if (isset($errors['address'])): ?>
                <p class="mt-1 text-xs text-[var(--error-color)]"><?php echo htmlspecialchars($errors['address']); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
