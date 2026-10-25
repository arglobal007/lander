<?php
declare(strict_types=1);

/**
 * Iqra Intelligence Book Benefits Grid Component
 * Styled in authentic Misty Rani Shop Diaper High-Converting Style
 * Reviews and FAQ removed per user explicit instruction.
 * Strictly Rule 3 Compliant (< 300 lines limit).
 *
 * @version 3.600.0
 */

$benefits = [
    '১০০% অরিজিনাল সাউন্ড ও সেরা কোয়ালিটি গ্যারান্টি',
    'চোখের জন্য শতভাগ নিরাপদ (১০০% ব্লু-লাইট মুক্ত)',
    'পার্সেল খুলে দেখে চেক করে পেমেন্ট করার সুযোগ',
    'অগ্রিম কোনো টাকা নয় · সম্পূর্ণ ক্যাশ অন ডেলিভারি',
    'কোনো সমস্যা হলে ৩ দিনের সহজ রিপ্লেসমেন্ট সুবিধা',
    'ডেলিভারি চার্জ: ঢাকা মাত্র ৬০৳ | সারা বাংলাদেশ ১০০৳'
];
?>

<!-- কেন মিষ্টি রাণী শপ থেকে কিনবেন? (Benefits Grid - Exact Diaper Style) -->
<section class="py-12 bg-white border-y border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-8">
      <span class="inline-block text-xs font-bold text-emerald-700 bg-emerald-50 px-3.5 py-1 rounded-full mb-2">
        ⭐ কেন আমাদের ইকরা বুক সেরা?
      </span>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-gray-900">
        কেন মিষ্টি রাণী শপ থেকে কিনবেন?
      </h2>
      <p class="text-gray-600 font-anek text-sm sm:text-base mt-1">
        সোনামণির সুস্থ মানসিক বিকাশ ও আপনার পরিবারের শতভাগ আস্থার সেরা নিশ্চয়তা
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach ($benefits as $b): ?>
      <div class="bg-[#fefcf7] rounded-2xl p-4 sm:p-5 flex items-center gap-3.5 border border-amber-100 shadow-xs hover:shadow-md transition">
        <span class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-xl">
          <i class="fa-solid fa-circle-check"></i>
        </span>
        <p class="text-gray-900 font-bold text-sm sm:text-base font-anek"><?php echo $b; ?></p>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="text-center mt-8">
      <a href="#checkout" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-lg sm:text-xl font-bold px-10 py-3.5 rounded-2xl shadow-lg hover:scale-105 transition-transform duration-300">
        <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করতে ক্লিক করুন
      </a>
    </div>
  </div>
</section>
