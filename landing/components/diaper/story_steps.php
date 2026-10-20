<?php
/**
 * Diaper Landing: Alternating Storytelling Steps Component
 * Renders details paired with 2 side-by-side square photos for mobile perfection
 */
$storySteps = [
  [
    'title' => 'সোনামণির ত্বকের জন্য ১০০% নরম ও র‍্যাশ-ফ্রি',
    'desc' => '১০০% সফট কটন ফেব্রিক ও ওয়াটারপ্রুফ ব্যারিয়ার থাকায় প্রস্রাব বা পানি বাইরে লিক করে না এবং বাচ্চার ত্বক থাকে শুষ্ক ও কোমল।',
    'bg' => 'bg-[#FFFDF9]',
    'badges' => ['🌿 কেমিক্যাল ফ্রি', '💧 সম্পূর্ণ ওয়াটারপ্রুফ', '🧼 সহজে ওয়াশযোগ্য', '👶 ০–৩ বছর ফিট'],
    'images' => ['media_20251119_013114_23a5a6a4.jpg', 'media_20251119_013134_3935eb5e.jpg']
  ],
  [
    'title' => 'প্রতি মাসে হাজার টাকার সাশ্রয় · বারবার ব্যবহারযোগ্য',
    'desc' => 'ওয়ান-টাইম ডায়াপারের পেছনে প্রতি মাসে হাজার হাজার টাকা অপচয় না করে, এই ওয়াশেবল ডায়াপার বারবার ধুয়ে শুকিয়ে মাসের পর মাস ব্যবহার করতে পারবেন।',
    'bg' => 'bg-white',
    'badges' => [],
    'images' => ['media_20251119_013145_ca5d5179.jpg', 'media_20251119_013114_010444b0.jpg']
  ],
  [
    'title' => 'মায়ামনি শপ থেকে শতভাগ নিশ্চিন্তে কিনুন',
    'desc' => 'অগ্রিম কোনো টাকা দিতে হবে না। পার্সেল হাতে পেয়ে কোয়ালিটি দেখে তারপর মূল্য পরিশোধ করবেন।',
    'bg' => 'bg-[#FFFDF9]',
    'badges' => [],
    'trust' => true,
    'images' => ['media_20251119_013115_0a74ebba.jpg', 'media_20251119_013115_d088485c.jpg']
  ]
];
?>
<?php foreach ($storySteps as $step): ?>
<section class="py-10 <?php echo $step['bg']; ?> border-b border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-6">
      <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mb-2"><?php echo $step['title']; ?></h2>
      <p class="text-gray-600 font-anek text-sm sm:text-base"><?php echo $step['desc']; ?></p>
    </div>

    <?php if (!empty($step['badges'])): ?>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-6 text-center text-xs sm:text-sm font-semibold">
      <?php foreach ($step['badges'] as $b): ?>
      <div class="p-2.5 bg-white text-gray-800 rounded-xl border border-gray-200 shadow-xs"><?php echo $b; ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($step['trust'])): ?>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6 text-left">
      <div class="p-3 bg-white rounded-xl border border-gray-200 flex items-center gap-3 shadow-xs">
        <i class="fa-solid fa-truck-ramp-box text-2xl text-green-600"></i>
        <div><p class="font-bold text-gray-900 text-xs sm:text-sm">ক্যাশ অন ডেলিভারি</p><p class="text-[11px] text-gray-500">পণ্য দেখে মূল্য পরিশোধ</p></div>
      </div>
      <div class="p-3 bg-white rounded-xl border border-gray-200 flex items-center gap-3 shadow-xs">
        <i class="fa-solid fa-truck-fast text-2xl text-green-600"></i>
        <div><p class="font-bold text-gray-900 text-xs sm:text-sm">ফ্রি ডেলিভারি</p><p class="text-[11px] text-gray-500">সারা বাংলাদেশে ডেলিভারি ফ্রি</p></div>
      </div>
      <div class="p-3 bg-white rounded-xl border border-gray-200 flex items-center gap-3 shadow-xs">
        <i class="fa-solid fa-rotate-left text-2xl text-green-600"></i>
        <div><p class="font-bold text-gray-900 text-xs sm:text-sm">সহজ এক্সচেঞ্জ</p><p class="text-[11px] text-gray-500">ত্রুটি থাকলে দ্রুত পরিবর্তন</p></div>
      </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-2 gap-3 sm:gap-4">
      <?php foreach ($step['images'] as $img): ?>
      <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" class="glightbox block rounded-2xl overflow-hidden bg-white shadow-xs border border-gray-200 hover:shadow-md transition" data-gallery="story-gallery">
        <div class="aspect-square w-full overflow-hidden bg-gray-50">
          <img src="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" alt="ডায়াপার ফিচার" class="w-full h-full object-cover hover:scale-105 transition duration-300" loading="lazy"/>
        </div>
        <p class="text-center text-[11px] sm:text-xs text-gray-500 py-1.5 font-medium bg-gray-50">ট্যাপ করে বড় দেখুন</p>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>
