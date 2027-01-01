<?php
/**
 * JS Kids Mart - Exclusive Skirt Diaper (2-10 Years) Section Component
 * FAANG Modular Architecture, Strictly Rule 3 Compliant (< 100 lines)
 * 
 * @var string $assetBase
 * @var int $pkgSkirtId
 * @var string $supportPhone
 * @var string $supportPhoneRaw
 */
$skirtImg1 = (!empty($assetBase) ? $assetBase : '') . '/storage/uploads/media/media_20260129_042447_1c6a6977.jpeg';
$skirtImg2 = (!empty($assetBase) ? $assetBase : '') . '/storage/uploads/media/media_20260514_004906_94c773b9.jpeg';
$targetSkirtId = !empty($pkgSkirtId) ? (int)$pkgSkirtId : 235;
require_once __DIR__ . '/../../includes/helpers/jskids_image_helper.php';
$skirtImg1 = jskids_img_url($skirtImg1, 640);
$skirtImg2 = jskids_img_url($skirtImg2, 640);
?>
<section class="py-10 bg-gradient-to-b from-emerald-50/60 via-white to-emerald-50/40 border-y-2 border-emerald-200/80">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <!-- Section Header Badge -->
    <div class="text-center mb-6">
      <span class="inline-flex items-center gap-2 bg-emerald-600 text-white font-bold text-xs sm:text-sm px-4 py-1.5 rounded-full shadow-md animate-pulse">
        <i class="fa-solid fa-sparkles"></i> বড় বাচ্চাদের জন্য বিশেষ অফার (২ থেকে ১০ বছর)
      </span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 mt-3 leading-tight">
        আপনার বাচ্চার বয়স কি ২ বছরের বেশি? <br class="hidden sm:inline" />
        <span class="text-emerald-700">ওয়াশেবল স্কার্ট ডায়াপার</span> এবার ২ থেকে ১০ বছর বয়সীদের জন্য!
      </h2>
      <p class="text-gray-600 font-anek text-sm sm:text-base mt-2 max-w-2xl mx-auto">
        যেসব বাচ্চার বয়স ২ বছরের বেশি তাদের সাধারণ ডায়াপারে ফিটিং বা অস্বস্তি হয়। আমাদের প্রিমিয়াম ওয়াশেবল স্কার্ট ডায়াপার রাতে বিছানা ভেজা রোধ করে এবং সোনামণিকে দেয় গভীর আরাম।
      </p>
    </div>

    <!-- Feature & Image Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center mb-8">
      <!-- Image Preview -->
      <div class="grid grid-cols-2 gap-3">
        <a href="<?php echo htmlspecialchars($skirtImg1); ?>" class="glightbox block relative group rounded-2xl overflow-hidden shadow-lg border-2 border-emerald-200" data-gallery="skirt-gallery">
          <img src="<?php echo htmlspecialchars($skirtImg1); ?>" alt="ওয়াশেবল স্কার্ট ডায়াপার" width="640" height="480" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-48 sm:h-56 object-cover group-hover:scale-105 transition-transform duration-300" />
          <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-semibold">🔍 জুম করে দেখুন</div>
        </a>
        <a href="<?php echo htmlspecialchars($skirtImg2); ?>" class="glightbox block relative group rounded-2xl overflow-hidden shadow-lg border-2 border-emerald-200" data-gallery="skirt-gallery">
          <img src="<?php echo htmlspecialchars($skirtImg2); ?>" alt="স্কার্ট ডায়াপার সাইজ" width="640" height="480" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-48 sm:h-56 object-cover group-hover:scale-105 transition-transform duration-300" />
          <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-semibold">🔍 জুম করে দেখুন</div>
        </a>
      </div>

      <!-- Highlights & Offer Details -->
      <div class="bg-white rounded-3xl p-6 shadow-xl border border-emerald-200 text-center sm:text-left space-y-4">
        <div class="flex flex-wrap gap-2 justify-center sm:justify-start">
          <span class="px-3 py-1 bg-emerald-100 text-emerald-800 text-xs font-bold rounded-lg"><i class="fa-solid fa-droplet-slash"></i> ১০০% লিকপ্রুফ</span>
          <span class="px-3 py-1 bg-amber-100 text-amber-800 text-xs font-bold rounded-lg"><i class="fa-solid fa-arrows-rotate"></i> ধুয়ে বারবার ব্যবহারযোগ্য</span>
          <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-bold rounded-lg"><i class="fa-solid fa-feather"></i> সুতি সফট কটন</span>
        </div>

        <div class="space-y-1">
          <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">উপলব্ধ সাইজসমূহ (বয়স অনুযায়ী):</p>
          <div class="flex flex-wrap gap-2 justify-center sm:justify-start font-anek">
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 font-bold text-xs sm:text-sm border border-emerald-300">M (২ – ৪ বছর)</span>
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 font-bold text-xs sm:text-sm border border-emerald-300">L (৪ – ৭ বছর)</span>
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 font-bold text-xs sm:text-sm border border-emerald-300">XL (৭ – ১০ বছর)</span>
          </div>
        </div>

        <div class="pt-2 border-t border-gray-100">
          <div class="flex items-center justify-center sm:justify-start gap-3">
            <span class="text-gray-400 line-through text-base sm:text-lg">১৪৫০৳</span>
            <span class="text-3xl sm:text-4xl font-extrabold text-emerald-600 animate-pulse">২ পিস ৯৯৯৳</span>
            <span class="bg-red-100 text-red-700 font-bold text-xs px-2 py-0.5 rounded-full">ফ্রি ডেলিভারি</span>
          </div>
        </div>

        <div class="pt-2">
          <a href="#checkout" onclick="selectOfferPackage(<?php echo $targetSkirtId; ?>)" class="w-full inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-lg px-6 py-3.5 rounded-2xl shadow-lg hover:scale-102 transition-transform duration-200">
            <i class="fa-solid fa-bag-shopping"></i> ২ পিস স্কার্ট ডায়াপার অর্ডার করুন (৯৯৯৳)
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
