<?php
/**
 * Misty Pant Diaper Hotline & Call-To-Action Section Component
 * FAANG Modular Rule 3 Compliant (< 30 lines).
 * 
 * @var string $supportPhone
 * @var string $supportPhoneRaw
 */
?>
<!-- HOTLINE & CALL TO ACTION -->
<section class="py-12 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef] text-center border-b border-gray-200">
  <div class="max-w-4xl mx-auto px-4 space-y-4">
    <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 leading-tight">
      এখনই অর্ডার করুন – ফ্রি ডেলিভারি পাচ্ছেন!
    </h2>
    <p class="text-base sm:text-lg text-gray-600 max-w-xl mx-auto font-anek">
      নিচের ফর্মে আপনার নাম, মোবাইল নাম্বার এবং পূর্ণ ঠিকানা লিখে অর্ডার সম্পন্ন করুন।
    </p>
    <div class="flex flex-col sm:flex-row justify-center items-center gap-3 pt-2">
      <a href="#checkout" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg transition transform hover:scale-105">
        <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
      </a>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="inline-flex items-center gap-2 bg-white text-green-700 border-2 border-green-400 text-lg font-bold px-8 py-3.5 rounded-full shadow-sm hover:bg-green-50 transition">
        <i class="fa-solid fa-phone-volume text-green-600"></i> <?php echo $supportPhone; ?>
      </a>
    </div>
  </div>
</section>
