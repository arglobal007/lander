<?php
/**
 * Diaper Landing Page - Messenger Reviews, Benefits & Package Offers Component
 * Extracted for FAANG Rule 3 Modular Architecture compliance.
 */
defined('BASE_URL') || exit('Direct access not permitted');
?>
  <!-- Messenger Review Section -->
  <section class="py-12 bg-base-bg">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-2">আমাদের কাস্টমার রিভিউ</h2>
        <p class="text-lg text-gray-600">রিভিউ স্ক্রিনশট স্ক্রল করে দেখুন, ট্যাপ করলে বড় হবে।</p>
      </div>
      <div class="swiper reviewSlider p-4 rounded-3xl shadow-xl bg-white border border-gray-200">
        <div class="swiper-wrapper">
          <?php $idx = 1; foreach ($reviewImages as $img): ?><div class="swiper-slide"><div class="rounded-2xl bg-white border border-gray-100 shadow-md hover:shadow-2xl overflow-hidden transform hover:scale-105 transition duration-300"><div class="flex items-center gap-3 px-4 pt-3 pb-2"><span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-green-600 text-white font-semibold"><?= $idx; ?></span><span class="text-gray-900 font-semibold">রিভিউ <?= $idx; ?></span></div><a href="<?= htmlspecialchars($img); ?>" class="glightbox" data-gallery="messenger-review"><div class="w-full h-[400px] overflow-hidden rounded-b-2xl"><img src="<?= htmlspecialchars($img); ?>" alt="রিভিউ <?= $idx; ?>" class="w-full h-full object-cover object-center" /></div></a></div></div><?php $idx++; endforeach; ?>
        </div>
        <div class="swiper-pagination mt-4"></div>
      </div>
    </div>
  </section>

  <!-- BENEFITS SECTION -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের থেকে কিনবেন?</h2>
        <p class="text-lg text-gray-600">প্রতিবারের জন্য সেফ আর লং-লাস্টিং সমাধান।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?>
        <div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4 hover:shadow-2xl transition-shadow duration-300">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-2xl"><i class="fa-solid fa-circle-check"></i></span>
          <p class="text-gray-900 font-semibold text-lg"><?php echo htmlspecialchars($benefit); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center mt-12">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 text-white text-xl font-bold px-12 py-4 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
        </a>
      </div>
    </div>
  </section>

  <!-- OFFER & SIZES SECTION -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6 grid lg:grid-cols-3 gap-10">
      <?php foreach ($offers as $offer): ?>
      <div class="bg-white rounded-3xl shadow-xl p-10 flex flex-col justify-between hover:scale-105 transition-transform duration-300">
        <div>
          <div class="inline-block <?= $offer['badge_bg'] ?> px-4 py-2 rounded-full font-semibold mb-6 text-lg"><?= $offer['badge'] ?></div>
          <h2 class="text-4xl font-extrabold text-gray-900 mb-4"><?= $offer['title'] ?> <span class="text-green-600 animate-pulse"><?= $offer['price'] ?></span></h2>
          <p class="text-gray-500 text-lg line-through mb-2"><?= $offer['prev_price'] ?></p>
          <p class="text-gray-600 text-base mb-4">ফ্রি ডেলিভারি | ক্যাশ অন ডেলিভারি</p>
          <div class="flex flex-wrap gap-3 mb-6" id="anek">
            <button class="px-5 py-2 rounded-full <?= $offer['age_color'] ?> font-semibold transition">০–১ বছর</button>
            <button class="px-5 py-2 rounded-full <?= $offer['age_color'] ?> font-semibold transition">১–২ বছর</button>
            <button class="px-5 py-2 rounded-full <?= $offer['age_color'] ?> font-semibold transition">২–৩ বছর</button>
          </div>
          <p class="text-gray-700 text-base mb-4">অর্ডার বা তথ্যের জন্য: <a href="tel:01342911508" class="text-green-600 font-bold hover:underline">01342-911508</a></p>
        </div>
        <a href="#checkout" class="mt-4 inline-block <?= $offer['btn_class'] ?> font-bold text-xl px-10 py-4 rounded-2xl shadow-lg hover:scale-105 transition-transform duration-300 text-center">🛒 এখনই অর্ডার করুন</a>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
