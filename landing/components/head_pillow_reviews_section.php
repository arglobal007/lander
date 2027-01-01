<?php
/**
 * Head Guard Pillow Landing Page - Reviews, Benefits & Pricing Offer Component
 * Extracted for FAANG Rule 3 Modular Architecture compliance.
 */
defined('BASE_URL') || exit('Direct access not permitted');
require_once __DIR__ . '/../../includes/helpers/jskids_image_helper.php';
$headReviewsIsJskids = jskids_is_host();
?>
  <!-- Customer Review Swiper -->
  <section class="py-12 bg-base-bg">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-2">আমাদের কাস্টমার রিভিউ</h2>
        <p class="text-lg text-gray-600">রিভিউ স্ক্রিনশট স্ক্রল করে দেখুন, ট্যাপ করলে বড় হবে।</p>
      </div>
      <div class="swiper reviewSlider p-4 rounded-3xl shadow-xl bg-white border border-gray-200">
        <div class="swiper-wrapper">
          <?php $idx = 1; foreach ($reviewImages as $imgName): $img = $assetBase . "/storage/uploads/media/" . $imgName; ?>
          <div class="swiper-slide"><div class="rounded-2xl bg-white border border-gray-100 shadow-md hover:shadow-2xl overflow-hidden transform hover:scale-105 transition duration-300"><div class="flex items-center gap-3 px-4 pt-3 pb-2"><span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-green-600 text-white font-semibold"><?= $idx; ?></span><span class="text-gray-900 font-semibold">রিভিউ <?= $idx; ?></span></div><a href="<?= htmlspecialchars($img); ?>" class="glightbox" data-gallery="messenger-review"><div class="w-full h-[400px] overflow-hidden rounded-b-2xl"><img src="<?= htmlspecialchars($headReviewsIsJskids ? jskids_img_url($img, 480) : $img); ?>" alt="কাস্টমার রিভিউ <?= $idx; ?>" width="480" height="640" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-full object-cover object-center" /></div></a></div></div>
          <?php $idx++; endforeach; ?>
        </div>
        <div class="swiper-pagination mt-4"></div>
      </div>
    </div>
  </section>

  <!-- Benefits Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের সরিষা দানার হেড গার্ড পিলো বেছে নেবেন?</h2>
        <p class="text-lg text-gray-600">আপনার শিশুর মাথা ও ঘাড়ের সঠিক সাপোর্টের সবচেয়ে নিরাপদ ও প্রাকৃতিক সমাধান।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?><div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4 hover:shadow-2xl hover:-translate-y-1 transition-all duration-300"><span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-2xl animate-pulse"><i class="fa-solid fa-circle-check"></i></span><p class="text-gray-900 font-extrabold text-lg leading-snug"><?= htmlspecialchars($benefit); ?></p></div><?php endforeach; ?>
      </div>
      <div class="text-center mt-12">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 text-white text-xl font-bold px-12 py-4 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping animate-bounce"></i> অর্ডার করতে ক্লিক করুন
        </a>
      </div>
    </div>
  </section>

  <!-- Offer & Pricing Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-4xl mx-auto px-6">
      <div class="bg-white rounded-3xl shadow-xl p-10 flex flex-col justify-between hover:scale-105 transition-transform duration-300 max-w-lg mx-auto">
        <div>
          <div class="inline-block bg-yellow-100 text-yellow-800 px-4 py-2 rounded-full font-extrabold mb-6 text-lg">🔥 সীমিত সময়ের অফার</div>
          <h2 class="text-4xl font-extrabold text-gray-900 mb-4">১ পিস মাত্র <span class="text-green-600 animate-pulse">৬৯০টাকা</span></h2>
          <p class="text-gray-500 text-lg line-through mb-2 font-extrabold">পূর্বের মূল্য ১৩৫০ টাকা</p>
          <p class="text-gray-600 text-base mb-4 font-extrabold">দ্রুত ডেলিভারি | ক্যাশ অন ডেলিভারি</p>
          <div class="flex flex-wrap gap-3 mb-6">
            <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">০–৬ মাস</button> <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">৬–১২ মাস</button> <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">১২+ মাস</button>
          </div>
          <p class="text-gray-700 text-base mb-4 font-extrabold">অর্ডার বা তথ্যের জন্য: <a href="tel:<?= htmlspecialchars($phoneRaw); ?>" class="text-green-600 font-extrabold hover:underline"><?= htmlspecialchars($phoneDisplay); ?></a></p>
        </div>
        <a href="#checkout" class="mt-4 inline-block bg-green-600 text-white font-bold text-xl px-10 py-4 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300 text-center">🛒 এখনই অর্ডার করুন</a>
      </div>
    </div>
  </section>
