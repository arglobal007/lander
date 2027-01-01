<?php
/**
 * Diaper Landing: 6-Benefit Cards Grid Component
 * Matches high-trust 3D benefits cards with checkmark icons
 */
$__ayanHost = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['ayanbrand.com', 'www.ayanbrand.com'], true);
$benefitsList = [
    '১০০% নরম ও স্কিন-ফ্রেন্ডলি সুতি ফেব্রিক · র‍্যাশ ফ্রি',
    $__ayanHost ? 'ট্রিপল ওয়াটারপ্রুফ ব্যারিয়ার · লিকেজ কমাতে সাহায্য করে' : 'ট্রিপল ওয়াটারপ্রুফ ব্যারিয়ার · ০% লিক গ্যারান্টি',
    'সহজে ধোয়া যায় ও দ্রুত শুকায় · ২০০+ বার ব্যবহারযোগ্য',
    'প্রতি মাসে ডায়াপারে হাজার হাজার টাকার সাশ্রয়',
    '০ থেকে ৩ বছর পর্যন্ত অ্যাডজাস্টেবল স্ন্যাপ বাটন',
    'অগ্রিম কোনো টাকা নয় · ক্যাশ অন ডেলিভারি সুবিধা'
];
?>
<section class="py-12 bg-[#fefcf7] border-b border-amber-100">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-10">
      <span class="inline-block text-xs font-bold text-green-700 bg-green-100 px-4 py-1.5 rounded-full mb-2">
        💎 সেরা কোয়ালিটি ও সাশ্রয়
      </span>
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 font-anek">
        কেন আমাদের ওয়াশেবল ডায়াপার বেছে নেবেন?
      </h2>
      <p class="text-gray-600 text-sm sm:text-base font-anek mt-2">
        আপনার সোনামণির কোমল ত্বকের যত্ন এবং পরিবারের টাকা বাঁচানোর সবচেয়ে নিরাপদ সমাধান
      </p>
    </div>

    <!-- 6 Benefit Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
      <?php foreach ($benefitsList as $b): ?>
      <div class="bg-white rounded-3xl p-5 sm:p-6 shadow-md border border-amber-100/80 flex items-start gap-3.5 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
        <span class="flex-shrink-0 w-11 h-11 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-xl shadow-2xs">
          <i class="fa-solid fa-circle-check"></i>
        </span>
        <p class="text-gray-900 font-extrabold text-base sm:text-lg leading-snug font-anek pt-1">
          <?php echo htmlspecialchars($b); ?>
        </p>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Bottom CTA Button -->
    <div class="text-center mt-10">
      <a href="#checkout" onclick="selectOfferPackage(<?php echo (int)$pkg4Id; ?>)" class="inline-flex items-center gap-2.5 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white text-lg sm:text-xl font-black px-10 py-4 rounded-2xl shadow-xl hover:scale-105 transition-transform duration-300 font-anek">
        <i class="fa-solid fa-bag-shopping animate-bounce"></i> পছন্দের প্যাকেজ অর্ডার করুন
      </a>
    </div>
  </div>
</section>
