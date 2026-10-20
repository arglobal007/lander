<?php
/**
 * Diaper Landing: Premium Visual Gallery Section Component
 * Displays product closeups, stitching quality, snap buttons, and prints
 */
$galleryImgs = [
    ['img' => 'media_20251119_013140_bfeade39.jpg', 'title' => 'প্রিমিয়াম কম্বো প্যাক'],
    ['img' => 'media_20251119_013114_23a5a6a4.jpg', 'title' => '১০০% সফট কটন ফেব্রিক'],
    ['img' => 'media_20251119_013134_3935eb5e.jpg', 'title' => 'ওয়াটারপ্রুফ ইনার ব্যারিয়ার'],
    ['img' => 'media_20251119_013145_ca5d5179.jpg', 'title' => '৩-ধাপ অ্যাডজাস্টেবল বাটন'],
    ['img' => 'media_20251119_013115_0a74ebba.jpg', 'title' => 'আকর্ষণীয় কালারফুল প্রিন্ট'],
    ['img' => 'media_20251119_013115_d088485c.jpg', 'title' => 'নিরাপদ ও র‍্যাশ-ফ্রি ফিনিশিং'],
];
?>
<section class="py-12 bg-white border-b border-gray-100">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-8">
      <span class="inline-block text-xs font-bold text-green-700 bg-green-50 px-3.5 py-1 rounded-full mb-1">
        📸 রিয়েল প্রোডাক্টের ছবি
      </span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 font-anek">
        কাছ থেকে দেখুন ডায়াপারের প্রিমিয়াম কোয়ালিটি
      </h2>
      <p class="text-gray-500 text-xs sm:text-sm font-anek mt-1">
        যে কোনো ছবিতে ট্যাপ করে ফুল স্ক্রিন জুম করে ফিনিশিং দেখে নিতে পারেন
      </p>
    </div>

    <!-- 6-Image Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
      <?php foreach ($galleryImgs as $g): 
        $gUrl = $assetBase . '/storage/uploads/media/' . $g['img'];
      ?>
      <a href="<?php echo htmlspecialchars($gUrl); ?>" class="glightbox group block rounded-2xl overflow-hidden bg-white border border-gray-200 shadow-xs hover:shadow-lg transition-all duration-300" data-gallery="diaper-gallery">
        <div class="aspect-square w-full overflow-hidden bg-gray-50 flex items-center justify-center relative">
          <img src="<?php echo htmlspecialchars($gUrl); ?>" alt="<?php echo htmlspecialchars($g['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" />
          <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold gap-1.5">
            <i class="fa-solid fa-magnifying-glass-plus"></i> বড় করে দেখুন
          </div>
        </div>
        <div class="p-2 sm:p-2.5 text-center bg-gray-50/80 border-t border-gray-100">
          <p class="text-xs sm:text-sm font-bold text-gray-800 font-anek"><?php echo htmlspecialchars($g['title']); ?></p>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
