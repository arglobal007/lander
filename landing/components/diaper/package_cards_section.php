<?php
/**
 * Diaper Landing: Multi-Tier Package Cards Section
 * Beautiful pricing cards allowing 1-click package selection & smooth scroll
 */
$mediaBase = (!empty($assetBase) ? $assetBase : '') . '/storage/uploads/media';
$pkg3Id = $pkg3Id ?? '';
$pkg4Id = $pkg4Id ?? '';
$pkg5Id = $pkg5Id ?? '';
$pkg6Id = $pkg6Id ?? '';

// Tenant 5 (Maya Moni): canonical previous prices, identical to the main
// mayamoni landing page. Other tenants keep their existing anchors.
$pkgHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$pkgFile = strtolower(basename((string)($current_page_filename ?? '')));
$isMayaMoniPkg = str_contains($pkgHost, 'mayamonibd')
    || in_array($pkgFile, ['hasibul-pant-dp.php', 'rabeya-pant-dp.php', 'janis-pant-dp.php'], true);
$oldPrice3 = $isMayaMoniPkg ? 800 : 800;
$oldPrice4 = $isMayaMoniPkg ? 950 : 1000;
$oldPrice5 = $isMayaMoniPkg ? 1150 : 1350;
$oldPrice6 = $isMayaMoniPkg ? 1300 : 1600;

$packages = [
    [
        'pcs' => '৩ পিস',
        'price' => 499,
        'oldPrice' => $oldPrice3,
        'badge' => '🔥 সবচেয়ে বেশি অর্ডার হওয়া',
        'badgeClass' => 'bg-emerald-600 text-white shadow-sm',
        'prodId' => $pkg3Id,
        'highlight' => true,
        'cta' => '৩ পিস অর্ডার করুন',
        'image' => $mediaBase . '/diaper_bundle_3pcs.webp'
    ],
    [
        'pcs' => '৪ পিস',
        'price' => 650,
        'oldPrice' => $oldPrice4,
        'badge' => '⭐ ভ্যালু সেভার প্যাক',
        'badgeClass' => 'bg-amber-100 text-amber-900 border border-amber-300',
        'prodId' => $pkg4Id,
        'highlight' => false,
        'cta' => '৪ পিস অর্ডার করুন',
        'image' => $mediaBase . '/diaper_bundle_4pcs.webp'
    ],
    [
        'pcs' => '৫ পিস',
        'price' => 799,
        'oldPrice' => $oldPrice5,
        'badge' => '💎 মেগা সেভিংস প্যাক',
        'badgeClass' => 'bg-blue-100 text-blue-800 border border-blue-200',
        'prodId' => $pkg5Id,
        'highlight' => false,
        'cta' => '৫ পিস অর্ডার করুন',
        'image' => $mediaBase . '/diaper_bundle_5pcs.webp'
    ],
    [
        'pcs' => '৬ পিস',
        'price' => 899,
        'oldPrice' => $oldPrice6,
        'badge' => '👑 সুপার ফ্যামিলি প্যাক',
        'badgeClass' => 'bg-purple-100 text-purple-800 border border-purple-200',
        'prodId' => $pkg6Id,
        'highlight' => false,
        'cta' => '৬ পিস অর্ডার করুন',
        'image' => $mediaBase . '/diaper_bundle_6pcs.webp'
    ]
];
?>
<section class="py-8 sm:py-12 bg-[#fefcf7] border-b border-amber-100" id="packages">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-6 sm:mb-8">
      <span class="inline-block text-xs font-bold text-emerald-800 bg-emerald-100 px-4 py-1.5 rounded-full mb-2">
        🎁 স্পেশাল কম্বো ডিসকাউন্ট
      </span>
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 font-anek">
        আপনার পছন্দের প্যাকেজটি নির্বাচন করুন
      </h2>
      <p class="text-gray-600 text-sm sm:text-base font-anek mt-2">
        প্রতিটি প্যাকেজের সাথেই ডেলিভারি চার্জ সম্পূর্ণ ফ্রি এবং ক্যাশ অন ডেলিভারি সুবিধা
      </p>
    </div>

    <!-- 4 Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-5 pt-2.5">
      <?php foreach ($packages as $pkg): 
        $cardBorder = $pkg['highlight'] ? 'border-2 border-green-500 shadow-xl ring-2 ring-green-400/30 lg:-translate-y-2 mt-2.5 sm:mt-0' : 'border border-gray-200 shadow-md hover:shadow-xl hover:-translate-y-1';
        $btnBg = $pkg['highlight'] ? 'bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white shadow-md' : 'bg-gray-900 hover:bg-gray-800 text-white';
      ?>
      <div class="bg-white rounded-3xl p-5 sm:p-6 flex flex-col justify-between transition-all duration-300 relative <?php echo $cardBorder; ?>">
        <?php if ($pkg['highlight']): ?>
        <div class="absolute -top-3.5 inset-x-0 mx-auto w-fit bg-emerald-600 text-white text-[11px] font-black uppercase tracking-wider px-3.5 py-1 rounded-full shadow-md animate-pulse">
          সবচেয়ে বেশি বিক্রি হওয়া
        </div>
        <?php endif; ?>

        <div>
          <!-- Badge & Title -->
          <div class="text-center mb-3">
            <span class="inline-block text-xs font-bold px-3 py-1 rounded-full <?php echo $pkg['badgeClass']; ?>">
              <?php echo $pkg['badge']; ?>
            </span>
            <h3 class="text-2xl sm:text-3xl font-black text-gray-900 font-anek mt-2"><?php echo $pkg['pcs']; ?></h3>
          </div>

          <!-- Bundle Studio Photo (Exact Piece Count) -->
          <div class="relative w-full h-44 sm:h-48 mb-3.5 rounded-2xl overflow-hidden bg-[#fafafa] flex items-center justify-center border border-gray-100 p-2.5 shadow-2xs group">
            <img src="<?php echo htmlspecialchars($pkg['image']); ?>" alt="<?php echo htmlspecialchars($pkg['pcs']); ?>" class="h-full w-full object-contain group-hover:scale-105 transition-transform duration-300">
            <span class="absolute bottom-2 right-2 bg-black/60 text-white text-[10px] font-bold px-2 py-0.5 rounded-md backdrop-blur-xs font-anek">
              <?php echo $pkg['pcs']; ?> কম্বো
            </span>
          </div>

          <!-- Pricing Info -->
          <div class="text-center mb-3">
            <p class="text-gray-400 line-through text-xs sm:text-sm font-semibold">পূর্বের মূল্য <?php echo $pkg['oldPrice']; ?>৳</p>
            <div class="text-3xl sm:text-4xl font-extrabold text-green-600 font-anek mt-0.5">
              <?php echo $pkg['price']; ?> ৳
            </div>
            <p class="text-[11px] font-bold text-emerald-700 mt-1">✓ ফ্রি হোম ডেলিভারি</p>
          </div>

          <!-- Bullet Points -->
          <ul class="space-y-1.5 text-xs sm:text-sm text-gray-600 border-t border-gray-100 pt-3 mb-5 font-anek">
            <li class="flex items-center gap-2">
              <i class="fa-solid fa-check text-green-600 text-xs"></i> ১০০% সফট কটন ফেব্রিক
            </li>
            <li class="flex items-center gap-2">
              <i class="fa-solid fa-check text-green-600 text-xs"></i> সম্পূর্ণ ওয়াটারপ্রুফ ব্যারিয়ার
            </li>
            <li class="flex items-center gap-2">
              <i class="fa-solid fa-check text-green-600 text-xs"></i> বারবার ওয়াশেবল ও টেকসই
            </li>
            <li class="flex items-center gap-2">
              <i class="fa-solid fa-check text-green-600 text-xs"></i> ০–৩ বছর অ্যাডজাস্টেবল সাইজ
            </li>
          </ul>
        </div>

        <button type="button" onclick="selectOfferPackage(<?php echo (int)$pkg['prodId']; ?>)" class="w-full py-3.5 px-4 rounded-2xl font-black text-sm sm:text-base transition-all duration-200 flex items-center justify-center gap-2 <?php echo $btnBg; ?> font-anek">
          <i class="fa-solid fa-cart-shopping"></i> <?php echo $pkg['cta']; ?>
        </button>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Phone Support Link -->
    <div class="text-center mt-8 text-sm text-gray-600 font-anek">
      প্যাকেজ সম্পর্কে বিস্তারিত জানতে বা ফোনে অর্ডার করতে কল করুন: 
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="text-green-700 font-extrabold hover:underline">
        <i class="fa-solid fa-phone text-green-600 ml-1"></i> <?php echo $supportPhone; ?>
      </a>
    </div>
  </div>
</section>
