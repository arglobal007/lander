<?php
/**
 * Diaper Landing: Interactive Offer Packages Component (Right Above Checkout)
 */
?>
<section id="offer-packages" class="py-10 bg-gradient-to-b from-[#FFFDF9] to-[#F1F5F9] border-b border-gray-200">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-6">
      <span class="inline-block text-xs font-bold text-emerald-700 bg-emerald-100 px-3.5 py-1 rounded-full mb-2">🎁 স্পেশাল অফার · স্টক সীমিত</span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900">আপনার পছন্দের প্যাকেজটি সিলেক্ট করুন</h2>
      <p class="text-xs sm:text-sm text-green-700 font-semibold mt-1">যেকোনো প্যাকেজে ক্লিক করলেই নিচে স্বয়ংক্রিয়ভাবে ফর্ম আপডেট হয়ে যাবে (ডেলিভারি চার্জ সম্পূর্ণ ফ্রি)</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <?php foreach ($offerPackages as $idx => $pkg): 
          $prodId = (int)($pkg['product_id'] ?? 0);
          $isInitial = ($idx === 0);
      ?>
      <div data-product-id="<?php echo $prodId; ?>" onclick="selectOfferPackage(<?php echo $prodId; ?>)" class="offer-card cursor-pointer bg-white rounded-2xl p-3 sm:p-4 flex flex-col justify-between text-center border-2 border-gray-200 transition-all duration-200 hover:border-green-400 hover:shadow-md relative <?php echo $pkg['popular'] ? 'border-orange-400 bg-orange-50/20' : ''; ?> <?php echo $isInitial ? 'active' : ''; ?>">
        <?php if ($pkg['popular']): ?>
        <span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-orange-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full shadow-xs whitespace-nowrap">🔥 সেরা পছন্দ</span>
        <?php endif; ?>
        <div>
          <div class="flex items-center justify-between mb-1">
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-700"><?php echo $pkg['badge']; ?></span>
            <div class="radio-circle w-4 h-4 rounded-full border-2 border-gray-300 flex items-center justify-center text-white text-[9px] transition">
              <i class="fa-solid fa-check hidden"></i>
            </div>
          </div>
          <h3 class="text-base sm:text-xl font-extrabold text-gray-900"><?php echo $pkg['pcs']; ?></h3>
          <p class="text-[11px] text-gray-500"><?php echo $pkg['sub']; ?></p>
          <div class="text-2xl sm:text-3xl font-black text-green-600 my-1.5"><?php echo $pkg['price']; ?> ৳</div>
          <p class="text-gray-400 text-xs line-through"><?php echo $pkg['old']; ?> ৳</p>
          <div class="inline-block mt-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">ফ্রি ডেলিভারি</div>
        </div>
        <button type="button" class="w-full <?php echo $pkg['btn_color']; ?> text-white text-xs sm:text-sm font-bold py-2 px-2 rounded-xl mt-3 block hover:opacity-95 transition shadow-xs">
          এই প্যাকেজটি নিন
        </button>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
