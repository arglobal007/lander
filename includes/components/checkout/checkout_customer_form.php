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
        <?php /* Misty Rani (tenant 2): no visible email field — most customers
                 (mothers) do not use email and the field can deter orders.
                 Phone is the matching signal; backend email handling stays. */
        $__checkoutFormHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $__hideEmailField = (int)($checkoutProfile['tenant_id'] ?? 0) === 2
            || (function_exists('baby_katha_current_tenant_id') && (int)baby_katha_current_tenant_id() === 2)
            || $__checkoutFormHost === 'mistyrani.store' || $__checkoutFormHost === 'www.mistyrani.store';
        if (!$__hideEmailField): ?>
        <div>
            <label for="email" class="block font-bold text-gray-700 text-xs sm:text-sm mb-1">ইমেইল <span class="text-gray-400 font-normal">(ঐচ্ছিক)</span></label>
            <input type="email" id="email" name="email" placeholder="example@gmail.com" value="<?php echo htmlspecialchars($oldInput['email'] ?? ''); ?>"
                   autocomplete="email" inputmode="email"
                   class="block w-full rounded-lg border border-gray-300 bg-gray-50/70 px-3.5 py-2 sm:py-2.5 text-sm sm:text-base text-gray-700 placeholder-gray-400 focus:bg-white focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/30 transition-all duration-200 <?php echo isset($errors['email']) ? 'border-red-500' : '' ?>">
            <?php if (isset($errors['email'])): ?>
                <p class="mt-1 text-xs text-[var(--error-color)]"><?php echo htmlspecialchars($errors['email']); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <div>
            <label for="address" class="block font-bold text-gray-700 text-xs sm:text-sm mb-1">আপনার ঠিকানা <span class="text-red-500">*</span></label>
            <textarea id="address" name="address" rows="2" placeholder="বাসা/গ্রাম, রোড, থানা/উপজেলা, জেলা" autocomplete="street-address"
                      class="block w-full rounded-lg border border-gray-300 bg-gray-50/70 px-3.5 py-2 sm:py-2.5 text-sm sm:text-base text-gray-700 placeholder-gray-400 focus:bg-white focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/30 transition-all duration-200 <?php echo isset($errors['address']) ? 'border-red-500' : '' ?>" required><?php echo htmlspecialchars($oldInput['address']); ?></textarea>
            <?php if (isset($errors['address'])): ?>
                <p class="mt-1 text-xs text-[var(--error-color)]"><?php echo htmlspecialchars($errors['address']); ?></p>
            <?php endif; ?>
        </div>

        <?php if (!$isFreeDelivery && !empty($deliveryOptions)): ?>
        <div class="pt-1" id="customer-form-delivery-area">
            <label class="block font-bold text-gray-700 text-xs sm:text-sm mb-1.5">
                <i class="fa-solid fa-location-dot text-[var(--primary-color)] mr-1"></i> ডেলিভারি এলাকা নির্ধারণ করুন <span class="text-red-500">*</span>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3">
                <?php foreach ($deliveryOptions as $key => $option): ?>
                <label class="flex items-center justify-between p-3 border-2 rounded-xl cursor-pointer transition-all duration-150 hover:bg-orange-50/60 hover:border-[var(--primary-color)] has-[:checked]:bg-orange-50 has-[:checked]:border-[var(--primary-color)] has-[:checked]:ring-1 has-[:checked]:ring-[var(--primary-color)]">
                    <div class="flex items-center gap-2.5">
                        <input type="radio" name="delivery_area" value="<?php echo htmlspecialchars(number_format($option['charge'], 2, '.', '')); ?>" data-option-key="<?php echo $key; ?>"
                               class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" <?php echo $defaultShippingOption === $key ? 'checked' : ''; ?>>
                        <span class="font-bold text-xs sm:text-sm text-gray-800"><?php echo htmlspecialchars($option['label']); ?></span>
                    </div>
                    <span class="font-extrabold text-xs sm:text-sm text-gray-900 bg-white px-2.5 py-1 rounded-lg border border-gray-200 shadow-xs">
                        <?php echo $option['charge'] > 0 ? '৳' . number_format($option['charge'], 0) : 'ফ্রি'; ?>
                    </span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
