<?php
declare(strict_types=1);

/**
 * Rana Dollar Campaign - Benefits, Success Stories & Pricing Box Component
 * Extracted from landing/RANA-DOLER.php (Rule 3 Modularization: < 60 lines).
 */
?>
  <!-- BENEFITS / WHY US SECTION -->
  <section class="bg-[#F8FAFC] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের দিয়ে ক্যাম্পেইন করাবেন?</h2>
        <p class="text-lg text-gray-600">শুধুমাত্র বুস্ট করা নয়, আমাদের লক্ষ্য আপনার বিজনেসের প্রফিট নিশ্চিত করা।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-start gap-4 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-blue-50 text-blue-600 rounded-full text-xl"><i class="fa-solid <?php echo $benefit['icon']; ?>"></i></span>
          <p class="text-gray-800 font-bold text-lg leading-snug mt-2"><?php echo htmlspecialchars($benefit['text']); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Client Success / Screenshots Section -->
  <section class="py-16 bg-white">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-2">ক্লায়েন্টদের সফলতার কিছু চিত্র</h2>
        <p class="text-lg text-gray-600">মেসেজ এবং অ্যাড ম্যানেজারের স্ক্রিনশটগুলো স্ক্রল করে দেখুন।</p>
      </div>
      <div class="swiper reviewSlider p-4 rounded-3xl shadow-lg bg-gray-50 border border-gray-100">
        <div class="swiper-wrapper">
          <?php $idx = 1; foreach ($reviewImages as $img): ?><div class="swiper-slide"><div class="rounded-2xl bg-white border border-gray-200 shadow-sm hover:shadow-xl overflow-hidden transform hover:scale-[1.02] transition duration-300"><div class="flex items-center gap-3 px-4 pt-3 pb-2 bg-blue-50"><span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-white font-semibold text-sm"><?php echo $idx; ?></span><span class="text-gray-900 font-bold text-sm">সাকসেস স্টোরি <?php echo $idx; ?></span></div><a href="<?php echo htmlspecialchars($img); ?>" class="glightbox" data-gallery="client-review"><div class="w-full h-[350px] overflow-hidden"><img src="<?php echo htmlspecialchars($img); ?>" alt="Result <?php echo $idx; ?>" class="w-full h-full object-cover object-center" /></div></a></div></div><?php $idx++; endforeach; ?>
        </div>
        <div class="swiper-pagination mt-4"></div>
      </div>
    </div>
  </section>

  <!-- Pricing Info Box -->
  <section class="bg-[#F8FAFC] py-16">
    <div class="max-w-4xl mx-auto px-6">
      <div class="bg-gradient-to-br from-blue-600 to-blue-800 rounded-3xl shadow-2xl p-10 text-center text-white relative overflow-hidden">
        <i class="fa-brands fa-facebook absolute -right-10 -top-10 text-[150px] opacity-10"></i>
        <div class="inline-block bg-white text-blue-800 px-4 py-1.5 rounded-full font-extrabold mb-6 text-sm uppercase tracking-wide">অফারটি মিস করবেন না!</div>
        <h2 class="text-3xl md:text-5xl font-extrabold mb-4">মাত্র ১৩৫ টাকায় ১ ডলার!</h2>
        <p class="text-blue-100 text-lg mb-8 font-medium max-w-2xl mx-auto">কোনো হিডেন চার্জ নেই। আপনি ৫ ডলার থেকে শুরু করে আপনার বাজেট অনুযায়ী যেকোনো অ্যামাউন্টের বুস্ট এবং ক্যাম্পেইন রান করতে পারবেন।</p>
        <div class="flex flex-col sm:flex-row justify-center items-center gap-4">
          <a href="#checkout" class="w-full sm:w-auto bg-white text-blue-700 font-extrabold text-xl px-10 py-4 rounded-full shadow-lg hover:bg-gray-50 hover:scale-105 transition-transform duration-300"><i class="fa-solid fa-paper-plane mr-2"></i> অর্ডার সাবমিট করুন</a>
          <a href="tel:+8801836291136" class="w-full sm:w-auto bg-transparent border-2 border-white text-white font-extrabold text-xl px-10 py-4 rounded-full hover:bg-white/10 transition-colors duration-300"><i class="fa-solid fa-phone-volume mr-2"></i> কল করুন</a>
        </div>
      </div>
    </div>
  </section>
