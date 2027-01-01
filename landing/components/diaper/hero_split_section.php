<?php
/**
 * Diaper Landing: Split Hero Section Component
 * Mobile-First Above-The-Fold Product Photography with Real-time Print Switcher
 */
$__ayanHost = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['ayanbrand.com', 'www.ayanbrand.com'], true);
$heroVariants = [
    ['img' => 'media_20251119_013140_bfeade39.jpg', 'name' => 'কম্বো প্যাক'],
    ['img' => 'media_20251119_013047_06d609f0.jpg', 'name' => 'প্রিন্ট ১'],
    ['img' => 'media_20251119_013058_6e4dd09f.jpg', 'name' => 'প্রিন্ট ২'],
    ['img' => 'media_20251119_013114_23a5a6a4.jpg', 'name' => 'প্রিন্ট ৩'],
    ['img' => 'media_20251119_013134_3935eb5e.jpg', 'name' => 'প্রিন্ট ৪'],
    ['img' => 'media_20251119_013145_ca5d5179.jpg', 'name' => 'প্রিন্ট ৫'],
];
$mainHeroImg = (!empty($assetBase) ? $assetBase : '') . '/storage/uploads/media/' . $heroVariants[0]['img'];
?>
<section class="relative overflow-hidden bg-[#fefcf7] py-6 sm:py-12 border-b border-amber-100/60">
  <div class="absolute top-0 right-0 -mt-16 -mr-16 w-80 h-80 bg-green-200 rounded-full blur-3xl opacity-40 animate-pulse"></div>
  <div class="absolute bottom-0 left-0 -mb-16 -ml-16 w-80 h-80 bg-yellow-200 rounded-full blur-3xl opacity-40"></div>

  <div class="relative max-w-6xl mx-auto px-4 sm:px-6">

    <!-- Mobile-Only Header (Title + Rating Above Photo) -->
    <div class="lg:hidden text-center space-y-2 mb-4">
      <div class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200 px-3.5 py-1 rounded-full shadow-2xs">
        <span class="text-amber-500 text-xs">⭐⭐⭐⭐⭐</span>
        <span class="text-xs font-bold text-emerald-900 font-anek"><?= $__ayanHost ? 'ক্যাশ অন ডেলিভারি · সারা দেশে হোম ডেলিভারি' : '৪.৯/৫ রেটিং · ৫,০০০+ মায়েদের পছন্দ' ?></span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight font-anek">
        সোনামণির কোমল ত্বকে দিন <br />
        <span class="text-green-600">১০০% র‍্যাশ-ফ্রি</span> ওয়াশেবল ডায়াপার
      </h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">

      <!-- Visual Frame Column (Mobile: Order 1 Top / Desktop: Order 2 Right 5 Cols) -->
      <div class="order-1 lg:order-2 lg:col-span-5 flex flex-col items-center">
        <div class="relative w-full max-w-xs sm:max-w-sm lg:max-w-md aspect-square">
          <div class="absolute -top-3 -right-3 w-28 h-28 bg-yellow-300 rounded-full mix-blend-multiply filter blur-xl opacity-60 animate-pulse"></div>
          <div class="absolute -bottom-3 -left-3 w-28 h-28 bg-green-300 rounded-full mix-blend-multiply filter blur-xl opacity-60"></div>

          <div class="relative w-full h-full rounded-3xl overflow-hidden shadow-2xl border-4 border-white bg-white group">
            <a id="mainHeroLink" href="<?php echo htmlspecialchars($mainHeroImg); ?>" class="glightbox block w-full h-full cursor-zoom-in" data-gallery="diaper-hero">
              <img id="mainHeroImage" src="<?php echo htmlspecialchars($mainHeroImg); ?>" alt="প্রিমিয়াম বেবি ডায়াপার" width="600" height="600" fetchpriority="high" decoding="async" class="w-full h-full object-cover transition-opacity duration-200" />
            </a>
            <div class="absolute top-3 left-3 bg-gradient-to-r from-emerald-600 to-green-600 text-white text-[11px] sm:text-xs font-extrabold px-3 py-1 rounded-full shadow-md">
              ✨ প্রিমিয়াম কোয়ালিটি
            </div>
            <div class="absolute bottom-2.5 inset-x-3 text-center bg-black/55 backdrop-blur-xs text-white text-[10px] sm:text-[11px] py-1 rounded-xl">
              🔍 ট্যাপ করে ফুল স্ক্রিনে দেখুন
            </div>
          </div>
        </div>

        <!-- Interactive Color / Print Selector Attached Directly to Photo -->
        <div class="w-full mt-3 text-center">
          <p class="text-[11px] sm:text-xs font-bold text-gray-600 mb-1.5 font-anek">
            🎨 ডায়াপারের কিউট প্রিন্টগুলো দেখুন (ছবিতে ট্যাপ করুন):
          </p>
          <div class="flex flex-wrap items-center justify-center gap-2" id="heroVariantPicker">
            <?php foreach ($heroVariants as $idx => $v): 
              $thumb = (!empty($assetBase) ? $assetBase : '') . '/storage/uploads/media/' . $v['img'];
              $ring = ($idx === 0) ? 'ring-3 ring-green-600 scale-105 shadow-md' : 'ring-1 ring-gray-300 opacity-80 hover:opacity-100 hover:scale-105';
            ?>
            <button type="button" onclick="switchDiaperHero(this, '<?php echo htmlspecialchars($thumb); ?>')" class="diaper-thumb-btn w-11 h-11 sm:w-12 sm:h-12 rounded-xl overflow-hidden <?php echo $ring; ?> transition-all duration-200 bg-white shadow-2xs">
              <img src="<?php echo htmlspecialchars($thumb); ?>" alt="<?php echo htmlspecialchars($v['name']); ?>" width="96" height="96" loading="lazy" decoding="async" class="w-full h-full object-cover" />
            </button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Copy, Highlights & CTA Column (Mobile: Order 2 Bottom / Desktop: Order 1 Left 7 Cols) -->
      <div class="order-2 lg:order-1 lg:col-span-7 space-y-4 text-center lg:text-left">
        <!-- Desktop-Only Header -->
        <div class="hidden lg:block space-y-3">
          <div class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200 px-4 py-1.5 rounded-full shadow-xs">
            <span class="text-amber-500 text-sm">⭐⭐⭐⭐⭐</span>
            <span class="text-xs sm:text-sm font-bold text-emerald-900 font-anek"><?= $__ayanHost ? 'ক্যাশ অন ডেলিভারি · সারা দেশে হোম ডেলিভারি' : '৪.৯/৫ রেটিং · ৫,০০০+ মায়েদের বিশ্বস্ত পছন্দ' ?></span>
          </div>

          <h1 class="text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight font-anek">
            সোনামণির কোমল ত্বকে দিন <br class="hidden sm:inline" />
            <span class="text-green-600">১০০% র‍্যাশ-ফ্রি</span> ওয়াশেবল ডায়াপার
          </h1>
        </div>

        <p class="text-sm sm:text-base lg:text-lg text-gray-600 font-anek leading-relaxed">
          ওয়ান-টাইম ডায়াপারে টাকা অপচয় আর বাচ্চার ত্বকে র‍্যাশ হওয়ার দিন শেষ! বারবার ধুয়ে মাসের পর মাস ব্যবহারযোগ্য নরম সুতি ডায়াপার।
        </p>

        <!-- Bullet Highlights -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 text-xs sm:text-sm font-bold text-gray-800 text-left font-anek">
          <div class="flex items-center gap-2 bg-white/80 backdrop-blur p-2.5 rounded-xl border border-gray-100 shadow-2xs">
            <i class="fa-solid fa-circle-check text-green-600 text-base"></i>
            <span>১০০% নরম সুতি কাপড় ও র‍্যাশ-ফ্রি</span>
          </div>
          <div class="flex items-center gap-2 bg-white/80 backdrop-blur p-2.5 rounded-xl border border-gray-100 shadow-2xs">
            <i class="fa-solid fa-circle-check text-green-600 text-base"></i>
            <span><?= $__ayanHost ? 'ট্রিপল ওয়াটারপ্রুফ · লিকেজ কমাতে সাহায্য করে' : 'ট্রিপল ওয়াটারপ্রুফ · ০% লিক গ্যারান্টি' ?></span>
          </div>
          <div class="flex items-center gap-2 bg-white/80 backdrop-blur p-2.5 rounded-xl border border-gray-100 shadow-2xs">
            <i class="fa-solid fa-circle-check text-green-600 text-base"></i>
            <span>সহজে ওয়াশেবল ও দ্রুত শুকায়</span>
          </div>
          <div class="flex items-center gap-2 bg-white/80 backdrop-blur p-2.5 rounded-xl border border-gray-100 shadow-2xs">
            <i class="fa-solid fa-circle-check text-green-600 text-base"></i>
            <span>০–৩ বছর ফিট (অ্যাডজাস্টেবল বাটন)</span>
          </div>
        </div>

        <!-- Price Banner Card & CTA Button -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border-2 border-green-100 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4 pt-3 mt-2">
          <div class="text-center sm:text-left">
            <span class="text-gray-400 line-through text-xs sm:text-sm font-semibold block">পূর্বের মূল্য ৮০০ টাকা</span>
            <div class="flex items-baseline gap-2 justify-center sm:justify-start">
              <span class="text-2xl sm:text-4xl font-black text-green-600 animate-pulse font-anek">৩ পিস ৪৯৯৳</span>
              <span class="text-xs font-bold bg-green-100 text-green-800 px-2 py-0.5 rounded-full">ফ্রি ডেলিভারি</span>
            </div>
          </div>
          <a href="#checkout" onclick="selectOfferPackage(<?php echo (int)$pkg3Id; ?>)" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-extrabold text-base sm:text-lg px-7 py-3.5 rounded-2xl shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-300 font-anek">
            <i class="fa-solid fa-cart-shopping animate-bounce"></i> এখনই অর্ডার করুন
          </a>
        </div>
      </div>

    </div>
  </div>
</section>

<script>
function switchDiaperHero(btn, src) {
  document.querySelectorAll('.diaper-thumb-btn').forEach(b => {
    b.className = 'diaper-thumb-btn w-11 h-11 sm:w-12 sm:h-12 rounded-xl overflow-hidden ring-1 ring-gray-300 opacity-80 hover:opacity-100 hover:scale-105 transition-all duration-200 bg-white shadow-2xs';
  });
  btn.className = 'diaper-thumb-btn w-11 h-11 sm:w-12 sm:h-12 rounded-xl overflow-hidden ring-3 ring-green-600 scale-105 shadow-md transition-all duration-200 bg-white shadow-2xs';

  const img = document.getElementById('mainHeroImage');
  const link = document.getElementById('mainHeroLink');
  if (img) {
    img.style.opacity = '0.3';
    setTimeout(() => {
      img.src = src;
      if (link) link.href = src;
      img.style.opacity = '1';
    }, 150);
  }
}
</script>
