<?php
/**
 * Diaper Landing Helper: VIP Offer Blocks & Benefits Grid
 * Styled in authentic Khajurabazar VIP high-converting digital style
 */

function render_diaper_offer_card($pcs, $price, $oldPrice, $badge, $badgeClass, $btnClass, $prodId, $phone, $phoneRaw) {
?>
<section class="py-8 bg-transparent">
  <div class="max-w-3xl mx-auto px-4">
    <div class="bg-white rounded-3xl shadow-xl p-6 sm:p-8 text-center border-2 border-emerald-100 hover:border-green-400 hover:shadow-2xl transition-all duration-300 relative">
      <div class="inline-block <?php echo $badgeClass; ?> px-4 py-1.5 rounded-full font-bold text-xs sm:text-sm mb-4 shadow-xs">
        <?php echo $badge; ?>
      </div>
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 mb-2">
        <?php echo $pcs; ?> মাত্র <span class="text-green-600 animate-pulse"><?php echo $price; ?> টাকা</span>
      </h2>
      <p class="text-gray-400 text-base sm:text-lg line-through mb-1">পূর্বের মূল্য <?php echo $oldPrice; ?> টাকা</p>
      <p class="text-emerald-700 font-bold text-sm sm:text-base mb-4 font-anek">❤️ ডেলিভারি চার্জ সম্পূর্ণ ফ্রি | ক্যাশ অন ডেলিভারি</p>

      <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mb-5 font-anek">
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold text-xs sm:text-sm border border-green-200">০–১ বছর</span>
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold text-xs sm:text-sm border border-green-200">১–২ বছর</span>
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold text-xs sm:text-sm border border-green-200">২–৩ বছর</span>
      </div>

      <div class="mb-4">
        <a href="#checkout" onclick="selectOfferPackage(<?php echo (int)$prodId; ?>)" class="inline-flex items-center justify-center gap-2 <?php echo $btnClass; ?> text-white font-bold text-lg sm:text-xl px-8 sm:px-12 py-3.5 sm:py-4 rounded-2xl shadow-lg hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping"></i> <?php echo $pcs; ?> অর্ডার করুন (<?php echo $price; ?>৳)
        </a>
      </div>

      <p class="text-gray-600 text-xs sm:text-sm">
        অর্ডার বা তথ্যের জন্য কল করুন: 
        <a href="tel:<?php echo $phoneRaw; ?>" class="text-green-600 font-bold hover:underline"><?php echo $phone; ?></a>
      </p>
    </div>
  </div>
</section>
<?php
}

function render_diaper_benefits_grid(string $shopName = 'আমাদের শপ') {
  $benefits = [
    '১০০% কালার ও কোয়ালিটি গ্যারান্টি',
    '১০০% নরম সুতি কাপড় · কেমিক্যাল ফ্রি',
    'সম্পূর্ণ ওয়াটারপ্রুফ · এক ফোঁটাও লিক করবে না',
    'অগ্রিম কোনো টাকা নয় · ক্যাশ অন ডেলিভারি',
    'সারা বাংলাদেশে ফ্রি হোম ডেলিভারি',
    'বারবার কিনতে ঝামেলা নেই · ২০০+ বার ওয়াশযোগ্য'
  ];
?>
<section class="py-12 bg-white border-y border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-8">
      <span class="inline-block text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full mb-2">⭐ কেন আমাদের ডায়াপার সেরা?</span>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-gray-900">কেন <?php echo htmlspecialchars($shopName); ?> থেকে কিনবেন?</h2>
      <p class="text-gray-600 font-anek text-sm sm:text-base mt-1">সোনামণির সুস্থতা ও আপনার পরিবারের হাজার টাকা সাশ্রয়ের সেরা নিশ্চয়তা</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach ($benefits as $b): ?>
      <div class="bg-[#fefcf7] rounded-2xl p-4 sm:p-5 flex items-center gap-3.5 border border-amber-100 shadow-xs hover:shadow-md transition">
        <span class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-xl">
          <i class="fa-solid fa-circle-check"></i>
        </span>
        <p class="text-gray-900 font-bold text-sm sm:text-base"><?php echo $b; ?></p>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="text-center mt-8">
      <a href="#checkout" class="inline-flex items-center gap-2 bg-green-600 text-white text-lg sm:text-xl font-bold px-10 py-3.5 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">
        <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করতে ক্লিক করুন
      </a>
    </div>
  </div>
</section>
<?php
}

function render_diaper_story_step(array $step, string $assetBase): void {
  // JS Kids Mart (tenant 3) only: story photos were full-size originals;
  // serve 480px WebP variants. Other tenants unchanged.
  require_once __DIR__ . '/../../../includes/helpers/jskids_image_helper.php';
  $storyIsJskids = jskids_is_host();
?>
  <section class="py-10 <?php echo $step['bg'] ?? 'bg-white'; ?> border-b border-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
      <div class="text-center mb-6">
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 mb-2"><?php echo $step['title']; ?></h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base"><?php echo $step['desc']; ?></p>
      </div>
      <?php if (!empty($step['badges'])): ?>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-6 text-center text-xs sm:text-sm font-semibold">
        <?php foreach ($step['badges'] as $b): ?>
        <div class="p-2.5 <?php echo $b[1]; ?> rounded-xl border"><?php echo $b[0]; ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if (!empty($step['trust'])): ?>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6 text-left">
        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 flex items-center gap-3">
          <i class="fa-solid fa-truck-ramp-box text-2xl text-green-600"></i>
          <div><p class="font-bold text-gray-900 text-sm">ক্যাশ অন ডেলিভারি</p><p class="text-xs text-gray-500">পণ্য দেখে মূল্য পরিশোধ</p></div>
        </div>
        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 flex items-center gap-3">
          <i class="fa-solid fa-truck-fast text-2xl text-green-600"></i>
          <div><p class="font-bold text-gray-900 text-sm">ফ্রি ডেলিভারি</p><p class="text-xs text-gray-500">সারা বাংলাদেশে ডেলিভারি ফ্রি</p></div>
        </div>
        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 flex items-center gap-3">
          <i class="fa-solid fa-rotate-left text-2xl text-green-600"></i>
          <div><p class="font-bold text-gray-900 text-sm">সহজ এক্সচেঞ্জ</p><p class="text-xs text-gray-500">ত্রুটি থাকলে দ্রুত পরিবর্তন</p></div>
        </div>
      </div>
      <?php endif; ?>
      <div class="grid grid-cols-2 gap-3 sm:gap-4">
        <?php foreach ($step['images'] as $img): ?>
        <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" class="glightbox block rounded-2xl overflow-hidden bg-white shadow-xs border border-gray-200 hover:shadow-md transition" data-gallery="story-gallery">
          <div class="aspect-square w-full overflow-hidden bg-gray-50">
            <img src="<?php echo htmlspecialchars($storyIsJskids ? jskids_img_url('storage/uploads/media/' . $img, 480) : $assetBase . '/storage/uploads/media/' . $img); ?>" alt="ডায়াপার ফিচার" width="480" height="480" decoding="async" fetchpriority="low" class="w-full h-full object-cover hover:scale-105 transition duration-300" loading="lazy"/>
          </div>
          <p class="text-center text-[11px] sm:text-xs text-gray-500 py-1.5 font-medium bg-gray-50">ট্যাপ করে বড় দেখুন</p>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php
}

