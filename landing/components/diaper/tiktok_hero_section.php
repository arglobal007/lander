<?php
declare(strict_types=1);

/**
 * TikTok Diaper Hero Section Component
 * Complies with strict FAANG Modular Architecture (< 60 lines).
 */
?>
<!-- HERO SECTION -->
<header class="relative bg-[#fefcf7] py-12 sm:py-16 border-b border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center space-y-5">
    <div class="inline-flex items-center gap-2 bg-yellow-100 px-6 py-2 rounded-full shadow-xs border border-yellow-300 animate-pulse">
      <span class="text-yellow-800 text-sm sm:text-base font-bold">⚡ TikTok স্পেশাল অফার · দ্রুত ডেলিভারি! ✅</span>
    </div>

    <h1 class="text-4xl sm:text-6xl font-extrabold text-gray-900 leading-tight">
      ৩ পিস মাত্র <span class="text-green-600 animate-pulse">৪৯৯ টাকা</span> · <span class="text-green-600 font-bold">ফ্রি ডেলিভারি</span>
    </h1>

    <div class="space-y-2">
      <p class="text-base sm:text-xl text-gray-600 font-anek">আগে ১ টাকাও দেওয়া লাগবে না · পণ্য হাতে পেয়ে চেক করে টাকা দেবেন</p>
      <div class="flex items-center justify-center gap-4 flex-wrap">
        <span class="text-xl sm:text-2xl font-semibold line-through text-red-500">পূর্বের মূল্য ৮০০ টাকা</span>
        <span class="text-2xl sm:text-3xl font-extrabold text-green-600 animate-pulse">অফার: ৩ পিস ৪৯৯ টাকা</span>
      </div>
    </div>

    <div class="pt-2">
      <a href="#checkout" onclick="selectOfferPackage(<?php echo $pkg3Id; ?>)" class="inline-flex items-center justify-center gap-3 bg-green-600 text-white text-xl sm:text-2xl font-bold px-10 sm:px-14 py-4 rounded-2xl shadow-xl hover:bg-green-700 hover:scale-105 transition-transform duration-300">
        <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
      </a>
    </div>

    <!-- Hero Image -->
    <div class="pt-4 max-w-sm sm:max-w-md mx-auto relative">
      <div class="absolute inset-0 bg-green-100 rounded-full blur-3xl opacity-40 animate-pulse"></div>
      <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/media_20251119_013140_bfeade39.jpg'); ?>" class="glightbox block relative z-10" data-gallery="story-gallery">
        <div class="p-3 bg-white rounded-3xl shadow-xl border border-amber-100 hover:scale-105 transition-transform duration-300">
          <img src="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/media_20251119_013140_bfeade39.jpg'); ?>" alt="<?php echo htmlspecialchars($diaperStoreName); ?> ডায়াপার প্যাক" class="w-full rounded-2xl object-cover"/>
          <p class="text-center text-xs text-gray-400 mt-2 font-medium">🔍 ট্যাপ করে ফুল স্ক্রিনে দেখুন</p>
        </div>
      </a>
    </div>
  </div>
</header>
