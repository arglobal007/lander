<?php
declare(strict_types=1);

/**
 * Checkout Order Bump & Cross-Sell Add-On Component
 * FAANG-Grade Ergonomics: Compact, High-converting Add-On selector.
 * Rule 3 Compliant (< 90 lines).
 *
 * @version 1.0.0
 */

$callerPage = basename((string)($oldInput['source_filename'] ?? $detectedSourceFilename ?? $_SERVER['PHP_SELF'] ?? ''));
$isKathaLandingPage = in_array($callerPage, ['NAKSHI-KATHA-1500-COMBO.php', 'sukdeb-10pcs-katha-1500.php'], true)
    || (isset($checkoutProfile['id']) && (int)$checkoutProfile['id'] === 68);

if (!$isKathaLandingPage) {
    return;
}

$bumpProducts = [
    [
        'id' => 76,
        'name' => 'প্রাকৃতিক সরিষার দানা বেবি হেড গার্ড বালিশ',
        'badge' => 'সেরা অফার',
        'badge_class' => 'bg-emerald-500 text-white',
        'price' => 690,
        'compare_price' => 890,
        'image' => '/storage/uploads/media/media_20260702_004954_5dc92712.jpeg',
    ],
    [
        'id' => 230,
        'name' => '২ পিস প্রিমিয়াম বেবি ব্ল্যাংকেট (উইন্টার অফার)',
        'badge' => 'উইন্টার স্পেশাল',
        'badge_class' => 'bg-amber-500 text-white',
        'price' => 650,
        'compare_price' => 950,
        'image' => '/storage/uploads/media/baby_blanket_banner_650.jpg',
    ],
];
?>

<!-- Order Bump / Cross-Sell Add-On Box (Compact FAANG Ergonomics) -->
<div class="order-bump-container bg-gradient-to-br from-amber-50/70 to-orange-50/50 border-2 border-dashed border-amber-300 rounded-xl p-3 sm:p-3.5 transition-all duration-200">
    <div class="flex items-center gap-2 mb-2">
        <span class="w-6 h-6 rounded-full bg-orange-500 text-white flex items-center justify-center text-xs shrink-0 shadow-xs">
            <i class="fa-solid fa-gift"></i>
        </span>
        <div class="min-w-0">
            <h4 class="text-xs sm:text-sm font-extrabold text-gray-900 leading-tight">
                এক ডেলিভারি চার্জেই স্পেশাল অফার যুক্ত করুন!
            </h4>
            <p class="text-[11px] sm:text-xs text-gray-600 leading-snug">
                উপরের প্রোডাক্টের পাশাপাশি এই পণ্যগুলো নিতে চাইলে টিক দিয়ে একসাথে কনফার্ম করুন:
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        <?php foreach ($bumpProducts as $bump): ?>
        <label class="order-bump-card relative flex items-center gap-2.5 p-2 sm:p-2.5 bg-white border border-gray-200 rounded-lg cursor-pointer transition-all duration-150 hover:border-orange-400 select-none shadow-2xs">
            <input type="checkbox"
                   name="order_bumps[]"
                   value="<?php echo (int)$bump['id']; ?>"
                   data-price="<?php echo (float)$bump['price']; ?>"
                   data-name="<?php echo htmlspecialchars($bump['name']); ?>"
                   class="order-bump-checkbox h-4 w-4 rounded text-orange-600 border-gray-300 focus:ring-orange-500 shrink-0 cursor-pointer">

            <div class="w-11 h-11 rounded-md overflow-hidden bg-gray-100 shrink-0 border border-gray-200">
                <img src="<?php echo htmlspecialchars($bump['image']); ?>"
                     alt="<?php echo htmlspecialchars($bump['name']); ?>"
                     class="w-full h-full object-cover" loading="lazy">
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-[9px] font-black px-1.5 py-0.2 rounded <?php echo $bump['badge_class']; ?>">
                        <?php echo htmlspecialchars($bump['badge']); ?>
                    </span>
                    <span class="text-[11px] text-gray-400 line-through">৳<?php echo number_format($bump['compare_price']); ?></span>
                </div>
                <h5 class="text-xs font-bold text-gray-800 leading-snug truncate">
                    <?php echo htmlspecialchars($bump['name']); ?>
                </h5>
                <div class="text-xs font-extrabold text-orange-600">
                    + ৳<?php echo number_format($bump['price']); ?>
                </div>
            </div>
        </label>
        <?php endforeach; ?>
    </div>
</div>
