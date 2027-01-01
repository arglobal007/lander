<?php
/**
 * Diaper Landing: Customer Reviews Slider Component
 * Matches high-trust Sorisa Balis review carousel format
 */
$diaperReviews = [
    'media_20251119_031818_3a93d8fc.jpg',
    'media_20251119_031818_fdde0e1f.jpg',
    'media_20251119_031818_17d46f82.jpg',
    'media_20251119_031818_25f8d20d.jpg',
    'media_20251119_031818_6d913062.jpg',
    'media_20251119_031818_fbe95a96.jpg',
    'media_20251119_035805_d91a1967.jpg'
];
require_once __DIR__ . '/../../../includes/helpers/jskids_image_helper.php';
$reviewsIsJskids = jskids_is_host();
$reviewsIsAyan = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['ayanbrand.com', 'www.ayanbrand.com'], true);
?>
<section class="py-12 bg-[#F0F4F8] border-b border-gray-200">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-8">
      <span class="inline-block text-xs font-bold text-amber-700 bg-amber-100 px-3.5 py-1 rounded-full mb-1">
        <?= $reviewsIsAyan ? 'কাস্টমারদের মতামত' : '⭐ ৪.৯/৫ স্টার রেটিং · হাজারো মায়েদের রিভিউ' ?>
      </span>
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 font-anek">
        আমাদের সম্মানিত কাস্টমারদের রিভিউ
      </h2>
      <p class="text-gray-600 text-sm sm:text-base font-anek mt-1">
        স্ক্রিনশটগুলো স্ক্রল করে দেখুন, যেকোনো ছবিতে ট্যাপ করলে বড় করে দেখতে পারবেন
      </p>
    </div>

    <div class="swiper diaperReviewSlider p-3 rounded-3xl bg-white/80 backdrop-blur border border-gray-200 shadow-sm">
      <div class="swiper-wrapper">
        <?php foreach ($diaperReviews as $idx => $img): 
          $rUrl = $assetBase . '/storage/uploads/media/' . $img;
        ?>
        <div class="swiper-slide">
          <div class="rounded-2xl bg-white border border-gray-200 shadow-xs hover:shadow-xl overflow-hidden transition-all duration-300">
            <div class="flex items-center gap-2.5 px-3 py-2 bg-emerald-50/70 border-b border-emerald-100">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-green-600 text-white text-xs font-bold font-mono">
                <?php echo ($idx + 1); ?>
              </span>
              <span class="text-xs font-bold text-gray-800 font-anek">ভেরিফাইড কাস্টমার রিভিউ #<?php echo ($idx + 1); ?></span>
            </div>
            
            <a href="<?php echo htmlspecialchars($rUrl); ?>" class="glightbox block" data-gallery="diaper-reviews">
              <div class="w-full h-80 sm:h-96 overflow-hidden bg-gray-50 flex items-center justify-center">
                <img src="<?php echo htmlspecialchars($reviewsIsJskids ? jskids_img_url($rUrl, 400) : $rUrl); ?>" alt="কাস্টমার রিভিউ <?php echo ($idx + 1); ?>" width="480" height="640" class="w-full h-full object-cover object-center hover:scale-105 transition-transform duration-300" loading="lazy" decoding="async" fetchpriority="low" />
              </div>
            </a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination mt-4"></div>
    </div>
  </div>
</section>
