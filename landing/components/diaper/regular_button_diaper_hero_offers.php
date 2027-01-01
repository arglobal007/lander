<?php
/**
 * Regular Button Diaper Hero & Offer Packages Component (1 Diaper : 2 Pads)
 * Free Delivery All Bangladesh Campaign
 * FAANG Modular Architecture (< 230 lines, Rule 3 Compliant)
 */
declare(strict_types=1);

$supportPhone = $supportPhone ?? '01836-291136';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$heroImg = $assetBase . '/assets/images/button_diaper/button_diaper_yellow_hero.jpg';
require_once __DIR__ . '/../../../includes/helpers/jskids_image_helper.php';
$heroIsJskids = jskids_is_host();
$heroSrcset = $heroIsJskids ? jskids_img_srcset('assets/images/button_diaper/button_diaper_yellow_hero.jpg', [480, 640, 800]) : '';
if ($heroIsJskids && $heroSrcset !== '') $heroImg = jskids_img_url('assets/images/button_diaper/button_diaper_yellow_hero.jpg', 640);
// JS Kids Mart (tenant 3) DLG/button prices from 2027-01-01: 3/4/5/6 pcs
// 590/690/790/850 + delivery Dhaka 60 / outside 110 (no longer free).
// Other tenants keep their existing prices and free-delivery wording.
$__btnPrices = $heroIsJskids ? [590, 690, 790, 850] : [550, 700, 850, 990];
$__btnPricesBn = $heroIsJskids ? ['৫৯০', '৬৯০', '৭৯০', '৮৫০'] : ['৫৫০', '৭০০', '৮৫০', '৯৯০'];
$__btnDeliveryLi = $heroIsJskids ? 'ডেলিভারি ঢাকা ৳৬০ | বাইরে ৳১১০' : 'ফ্রি হোম ডেলিভারি';
$__btnNameSuffix = $heroIsJskids ? '' : ' (ফ্রি ডেলিভারি)';
?>

<!-- ZERO-RISK TOP TRUST BANNER WITH FREE DELIVERY -->
<div class="w-full bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white py-3 px-4 shadow-md sticky top-0 z-40">
  <div class="max-w-6xl mx-auto flex items-center justify-between flex-wrap gap-2 text-xs sm:text-sm font-bold">
    <div class="flex items-center gap-2">
      <span class="animate-pulse text-yellow-300 text-base">🚚</span>
      <span><?= $heroIsJskids ? 'সারা বাংলাদেশে ক্যাশ অন ডেলিভারি — ঢাকায় ৳৬০, বাইরে ৳১১০! পণ্য চেক করে মূল্য পরিশোধ করবেন।' : 'সারা বাংলাদেশে ক্যাশ অন ডেলিভারি সম্পূর্ণ ফ্রি! পণ্য চেক করে মূল্য পরিশোধ করবেন।' ?></span>
    </div>
    <div class="flex items-center gap-4">
      <span class="hidden md:inline-flex items-center gap-1.5"><i class="fa-solid fa-shield-heart text-yellow-300"></i> ১০০% ওয়াশেবল ও সেফ</span>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="bg-yellow-400 text-gray-900 px-3 py-1 rounded-full text-xs font-black hover:bg-yellow-300 transition-colors inline-flex items-center gap-1">
        <i class="fa-solid fa-phone"></i> <?php echo $supportPhone; ?>
      </a>
    </div>
  </div>
</div>

<!-- HERO SHOWCASE SECTION -->
<header class="relative bg-gradient-to-b from-[#fefcf7] via-white to-emerald-50/40 py-10 sm:py-14 border-b border-gray-100 overflow-hidden">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center space-y-4">
    
    <!-- Free Delivery Super Highlight Badge -->
    <div class="inline-flex items-center gap-2 bg-gradient-to-r from-red-600 via-rose-600 to-red-600 text-white text-xs sm:text-sm font-black px-4 py-1.5 rounded-full shadow-md animate-pulse">
      <i class="fa-solid fa-truck-fast text-yellow-300 text-base"></i> <?= $heroIsJskids ? 'স্পেশাল অফার: ৩ পিস মাত্র ৳৫৯০ থেকে শুরু!' : 'স্পেশাল অফার: সারা বাংলাদেশে ডেলিভারি চার্জ সম্পূর্ণ ফ্রি!' ?>
    </div>

    <h1 class="text-3xl sm:text-5xl font-extrabold text-gray-900 leading-tight">
      দিনের বেলার জন্য সাশ্রয়ী ও আরামদায়ক <br><span class="text-emerald-600">ওয়াশেবল বাটন ডায়াপার</span>
    </h1>

    <p class="text-base sm:text-lg text-gray-600 max-w-2xl mx-auto font-medium">
      আলাদা সাইজের ঝামেলা নেই! স্ন্যাপ বাটনে বেবির ওজন অনুযায়ী সাইজ ছোট-বড় করে ধুয়ে বারবার ব্যবহার করুন। প্রতি ডায়াপারের সাথে পাচ্ছেন ২টি করে ওয়াশেবল প্যাড!
    </p>

    <!-- Key USP Pills -->
    <div class="flex items-center justify-center gap-2 sm:gap-3 flex-wrap text-xs sm:text-sm font-bold text-gray-700">
      <span class="bg-white border-2 border-emerald-500/40 text-emerald-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-600"></i> ১০০% ফ্রি সাইজ (০–৩ বছর)</span>
      <span class="bg-white border-2 border-red-500/40 text-red-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-truck text-red-600"></i> <?= $heroIsJskids ? 'ডেলিভারি ঢাকা ৳৬০ | বাইরে ৳১১০' : 'সারা দেশে ফ্রি ডেলিভারি' ?></span>
      <span class="bg-white border-2 border-purple-500/40 text-purple-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-hand-holding-dollar text-purple-600"></i> ক্যাশ অন ডেলিভারি</span>
      <span class="bg-white border-2 border-amber-500/40 text-amber-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-rotate-left text-amber-600"></i> ২০০+ বার ওয়াশেবল</span>
    </div>

    <!-- Quick CTA Button -->
    <div class="pt-2">
      <a href="#packages-section" class="inline-flex items-center gap-2 px-7 py-3 bg-gradient-to-r from-emerald-600 to-teal-700 text-white font-extrabold text-sm sm:text-base rounded-2xl shadow-lg hover:shadow-xl hover:scale-105 transition-all">
        <i class="fa-solid fa-bag-shopping"></i>
        <span>অফার প্যাকেজগুলো দেখুন (৳<?= $__btnPricesBn[0] ?> থেকে শুরু)</span>
      </a>
    </div>

    <!-- Real Button Diaper Showcase Image -->
    <div class="pt-3 max-w-md sm:max-w-lg mx-auto relative">
      <div class="p-3 bg-white rounded-3xl shadow-xl border-2 border-emerald-200">
        <img src="<?php echo htmlspecialchars($heroImg); ?>"<?php if ($heroSrcset !== ''): ?> srcset="<?= htmlspecialchars($heroSrcset) ?>" sizes="(max-width: 639px) 100vw, 512px"<?php endif; ?> alt="প্রিমিয়াম বাটন ডায়াপার" width="800" height="800" fetchpriority="high" decoding="async" class="w-full aspect-square rounded-2xl object-cover shadow-sm"/>
        <div class="mt-2.5 p-2.5 bg-emerald-50 rounded-xl border border-emerald-200 text-center">
          <p class="text-xs sm:text-sm text-emerald-900 font-extrabold flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-circle-nodes text-emerald-600"></i> সামনের স্ন্যাপ বাটন দিয়ে S, M, L যেকোনো মাপে সেট করা যায়!
          </p>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- PACKAGES & PRICING SECTION -->
<section id="packages-section" class="py-12 bg-slate-50 border-b border-gray-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    
    <div class="text-center max-w-2xl mx-auto mb-8 space-y-2">
      <span class="bg-emerald-100 text-emerald-900 text-xs font-black px-4 py-1 rounded-full uppercase"><?= $heroIsJskids ? 'স্পেশাল অফার' : 'স্পেশাল ফ্রি ডেলিভারি অফার' ?></span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900">আপনার পছন্দের প্যাকেজটি বেছে নিন</h2>
      <p class="text-sm text-emerald-800 font-bold bg-emerald-50 py-1 px-3 rounded-full inline-block border border-emerald-200">🚚 <?= $heroIsJskids ? 'ডেলিভারি চার্জ: ঢাকায় ৳৬০ | ঢাকার বাইরে ৳১১০' : 'প্রতিটি প্যাকেজেই সারা বাংলাদেশে হোম ডেলিভারি সম্পূর্ণ ফ্রি!' ?></p>
    </div>

    <!-- Color & Assorted Print Notice Banner -->
    <div class="mb-10 p-4 bg-amber-50/90 border-2 border-amber-300 rounded-2xl flex items-start sm:items-center gap-3 text-xs sm:text-sm text-amber-950 font-bold max-w-3xl mx-auto shadow-2xs">
      <span class="text-2xl shrink-0">🎨</span>
      <div class="leading-relaxed">
        <span class="text-amber-800 font-black">কালার ও প্রিন্ট ডেলিভারি তথ্য:</span> প্রতিটি পার্সেলে পাচ্ছেন প্রিমিয়াম ও আকর্ষণীয় কিউট প্রিন্টের বাটন ডায়াপার। আমাদের কালেকশন থেকে সেরা সেরা সুন্দর প্রিন্ট বাছাই করে দেওয়া হবে!
      </div>
    </div>

    <!-- 4 REGULAR PACKAGES GRID -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
      
      <!-- Package 1: 3 Pcs (550 Tk) -->
      <div class="bg-white border-2 border-gray-200 hover:border-emerald-500 rounded-2xl p-4 sm:p-5 shadow-sm hover:shadow-xl transition-all flex flex-col justify-between group">
        <div class="space-y-3">
          <div class="w-full h-44 rounded-xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center">
            <img src="<?php echo htmlspecialchars($heroIsJskids ? jskids_img_url('assets/images/button_diaper/bundle_3diapers_6pads.jpg', 480) : $assetBase . '/assets/images/button_diaper/bundle_3diapers_6pads.jpg'); ?>" width="600" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="৩ পিস বাটন ডায়াপার + ৬ পিস প্যাড" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          </div>
          <span class="inline-block bg-emerald-100 text-emerald-800 text-[11px] font-black px-2.5 py-0.5 rounded-full">ট্রায়াল প্যাক</span>
          <h3 class="text-base sm:text-lg font-extrabold text-gray-900 leading-snug">৩ পিস বাটন ডায়পার + ৬টা প্যাড</h3>
          <ul class="text-xs text-gray-600 space-y-1.5 font-medium">
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600"></i> ৩ পিস বাটন ডায়াপার</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600"></i> ৬টি হাই অ্যাবসর্বেন্ট প্যাড</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-emerald-600"></i> <?= $__btnDeliveryLi ?></li>
          </ul>
          <div class="pt-2 flex items-baseline gap-2">
            <span class="text-2xl sm:text-3xl font-black text-emerald-600">৳ <?= $__btnPricesBn[0] ?></span>
            <span class="text-xs text-gray-400 line-through">৳ ৮০০</span>
          </div>
        </div>
        <button type="button" onclick="selectButtonPackage(0, <?= $__btnPrices[0] ?>, '৩ পিস বাটন ডায়পার + ৬টা প্যাড<?= $__btnNameSuffix ?>')" class="mt-5 w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
        </button>
      </div>

      <!-- Package 2: 4 Pcs (700 Tk) - Popular -->
      <div class="bg-gradient-to-b from-amber-50/70 to-white border-2 border-amber-400 rounded-2xl p-4 sm:p-5 shadow-md hover:shadow-2xl transition-all flex flex-col justify-between relative ring-2 ring-amber-300/40">
        <span class="absolute -top-3.5 right-3 bg-gradient-to-r from-red-500 to-amber-500 text-white text-[11px] font-black px-3 py-0.5 rounded-full shadow-md">🔥 সর্বাধিক বিক্রিত</span>
        <div class="space-y-3">
          <div class="w-full h-44 rounded-xl overflow-hidden border border-amber-200 bg-white flex items-center justify-center">
            <img src="<?php echo htmlspecialchars($heroIsJskids ? jskids_img_url('assets/images/button_diaper/bundle_4diapers_8pads.jpg', 480) : $assetBase . '/assets/images/button_diaper/bundle_4diapers_8pads.jpg'); ?>" width="600" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="৪ পিস বাটন ডায়াপার + ৮ পিস প্যাড" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
          </div>
          <span class="inline-block bg-amber-100 text-amber-900 text-[11px] font-black px-2.5 py-0.5 rounded-full">সুপার সেভার</span>
          <h3 class="text-base sm:text-lg font-extrabold text-gray-900 leading-snug">৪ পিস বাটন ডায়পার + ৮টা প্যাড</h3>
          <ul class="text-xs text-gray-600 space-y-1.5 font-medium">
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-amber-600"></i> ৪ পিস বাটন ডায়াপার</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-amber-600"></i> ৮টি হাই অ্যাবসর্বেন্ট প্যাড</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-amber-600"></i> <?= $__btnDeliveryLi ?></li>
          </ul>
          <div class="pt-2 flex items-baseline gap-2">
            <span class="text-2xl sm:text-3xl font-black text-amber-600">৳ <?= $__btnPricesBn[1] ?></span>
            <span class="text-xs text-gray-400 line-through">৳ ১,০৫০</span>
          </div>
        </div>
        <button type="button" onclick="selectButtonPackage(1, <?= $__btnPrices[1] ?>, '৪ পিস বাটন ডায়পার + ৮টা প্যাড<?= $__btnNameSuffix ?>')" class="mt-5 w-full bg-amber-500 hover:bg-amber-600 text-gray-950 font-black py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
          <i class="fa-solid fa-bolt"></i> দ্রুত অর্ডার করুন
        </button>
      </div>

      <!-- Package 3: 5 Pcs (850 Tk) -->
      <div class="bg-white border-2 border-gray-200 hover:border-emerald-500 rounded-2xl p-4 sm:p-5 shadow-sm hover:shadow-xl transition-all flex flex-col justify-between group">
        <div class="space-y-3">
          <div class="w-full h-44 rounded-xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center">
            <img src="<?php echo htmlspecialchars($heroIsJskids ? jskids_img_url('assets/images/button_diaper/bundle_5diapers_10pads.jpg', 480) : $assetBase . '/assets/images/button_diaper/bundle_5diapers_10pads.jpg'); ?>" width="600" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="৫ পিস বাটন ডায়াপার" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          </div>
          <span class="inline-block bg-teal-100 text-teal-900 text-[11px] font-black px-2.5 py-0.5 rounded-full">মেগা সেভার</span>
          <h3 class="text-base sm:text-lg font-extrabold text-gray-900 leading-snug">৫ পিস বাটন ডায়পার + ১০টা প্যাড</h3>
          <ul class="text-xs text-gray-600 space-y-1.5 font-medium">
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600"></i> ৫ পিস বাটন ডায়াপার</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600"></i> ১০টি হাই অ্যাবসর্বেন্ট প্যাড</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-emerald-600"></i> <?= $__btnDeliveryLi ?></li>
          </ul>
          <div class="pt-2 flex items-baseline gap-2">
            <span class="text-2xl sm:text-3xl font-black text-emerald-600">৳ <?= $__btnPricesBn[2] ?></span>
            <span class="text-xs text-gray-400 line-through">৳ ১,৩০০</span>
          </div>
        </div>
        <button type="button" onclick="selectButtonPackage(2, <?= $__btnPrices[2] ?>, '৫ পিস বাটন ডায়পার + ১০টা প্যাড<?= $__btnNameSuffix ?>')" class="mt-5 w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
        </button>
      </div>

      <!-- Package 4: 6 Pcs (990 Tk) - Mega Value -->
      <div class="bg-gradient-to-b from-emerald-50/80 to-white border-2 border-emerald-500 rounded-2xl p-4 sm:p-5 shadow-md hover:shadow-2xl transition-all flex flex-col justify-between relative ring-2 ring-emerald-300/40">
        <span class="absolute -top-3.5 right-3 bg-gradient-to-r from-emerald-600 to-teal-700 text-white text-[11px] font-black px-3 py-0.5 rounded-full shadow-md">👑 বেস্ট ভ্যালু</span>
        <div class="space-y-3">
          <div class="w-full h-44 rounded-xl overflow-hidden border border-emerald-200 bg-white flex items-center justify-center">
            <img src="<?php echo htmlspecialchars($heroIsJskids ? jskids_img_url('assets/images/button_diaper/bundle_6diapers_12pads.jpg', 480) : $assetBase . '/assets/images/button_diaper/bundle_6diapers_12pads.jpg'); ?>" width="600" height="600" loading="lazy" decoding="async" fetchpriority="low" onerror="this.src='<?php echo $assetBase; ?>/assets/images/button_diaper/button_diaper_collage_8in1.jpg'" alt="৬ পিস বাটন ডায়াপার + ১২ পিস প্যাড" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
          </div>
          <span class="inline-block bg-emerald-100 text-emerald-900 text-[11px] font-black px-2.5 py-0.5 rounded-full">আলটিমেট প্যাক</span>
          <h3 class="text-base sm:text-lg font-extrabold text-gray-900 leading-snug">৬ পিস বাটন ডায়পার + ১২টা প্যাড</h3>
          <ul class="text-xs text-gray-600 space-y-1.5 font-medium">
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600"></i> ৬ পিস বাটন ডায়াপার</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600"></i> ১২টি হাই অ্যাবসর্বেন্ট প্যাড</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-emerald-600"></i> <?= $__btnDeliveryLi ?></li>
          </ul>
          <div class="pt-2 flex items-baseline gap-2">
            <span class="text-2xl sm:text-3xl font-black text-emerald-700">৳ <?= $__btnPricesBn[3] ?></span>
            <span class="text-xs text-gray-400 line-through">৳ ১,৬০০</span>
          </div>
        </div>
        <button type="button" onclick="selectButtonPackage(3, <?= $__btnPrices[3] ?>, '৬ পিস বাটন ডায়পার + ১২টা প্যাড<?= $__btnNameSuffix ?>')" class="mt-5 w-full bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
          <i class="fa-solid fa-bolt text-yellow-300"></i> দ্রুত অর্ডার করুন
        </button>
      </div>

    </div>
  </div>
</section>
