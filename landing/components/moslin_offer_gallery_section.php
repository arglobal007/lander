<?php
/**
 * Muslin Katha 999 Combo Offer Breakdown & Original Gallery Component
 * Shared across bipro-moslin-999.php, sukdeb-new-999-katha.php, and sukdeb-new-999-katha-copy.php
 *
 * @package KhajuraBazar
 * @version 3.403.0
 */
require_once __DIR__ . '/../../includes/helpers/jskids_image_helper.php';
$moslinIsJskids = jskids_is_host();
$moslinImg = static fn($name, $w) => $moslinIsJskids ? jskids_img_url(img_url($name), $w) : img_url($name);
?>
  <!-- Offer Breakdown -->
  <section class="py-12 bg-gradient-to-r from-brand-light to-white">
    <div class="max-w-4xl mx-auto px-4 text-center reveal">
      <h2 class="text-3xl font-bold text-gray-800 mb-8">প্যাকেজে যা যা পাচ্ছেন</h2>
      <div class="flex flex-col md:flex-row justify-center items-center gap-8">
        <div class="bg-white p-6 rounded-2xl shadow-md w-full md:w-5/12 relative">
          <img src="<?php echo htmlspecialchars($moslinImg($images[0], 480)); ?>" alt="৫ পিস মসলিন কাঁথা" width="640" height="480" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-48 object-cover rounded-lg mb-4">
          <h3 class="text-2xl font-bold text-brand-dark">৫ পিস মসলিন কাথা</h3>
          <p class="text-gray-500 font-bold">সাইজ: ৩২/২৮ ইঞ্চি</p>
        </div>
        <div class="text-4xl text-gray-400 font-bold"><i class="fa-solid fa-plus"></i></div>
        <div class="bg-white p-6 rounded-2xl shadow-md w-full md:w-5/12 relative border-2 border-accent">
          <div class="absolute -top-3 -right-3 bg-accent text-white px-4 py-1 rounded-full font-bold shadow-md animate-bounce">ফ্রি!</div>
          <img src="<?php echo htmlspecialchars($moslinImg($images[1], 480)); ?>" alt="৫ পিস রুমাল সেট" width="640" height="480" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-48 object-cover rounded-lg mb-4">
          <h3 class="text-2xl font-bold text-accent">৫ পিস রুমাল সেট</h3>
          <p class="text-gray-500 font-bold">০-২ বছরের বেবিদের জন্য</p>
        </div>
      </div>
      <div class="mt-8">
        <div class="inline-block bg-white px-10 py-3 rounded-full shadow-md text-3xl font-bold text-gray-800">
          মোট ১০ পিস = <span class="text-accent price-tag">৯৯৯ টাকা</span>
        </div>
      </div>
    </div>
  </section>

  <!-- Gallery Section -->
  <section class="py-14 bg-white">
    <div class="max-w-6xl mx-auto px-4 text-center">
      <h2 class="text-4xl font-bold mb-10 text-gray-900">অরিজিনাল ছবির গ্যালারি</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 reveal">
        <?php foreach($images as $img): ?>
        <a href="<?php echo img_url($img); ?>" class="glightbox block rounded-lg overflow-hidden shadow-sm hover:shadow-xl transition transform hover:scale-105">
          <img src="<?php echo htmlspecialchars($moslinImg($img, 400)); ?>" alt="মসলিন কাঁথার ছবি" width="640" height="480" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-48 object-cover">
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
