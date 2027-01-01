<?php
/**
 * Ultra-Premium Double Leakage Guard Hero & Offer Packages Component (1 Diaper : 3 Pads)
 * Free Delivery All Bangladesh Campaign (৳750, ৳850, ৳950)
 * FAANG Modular Architecture (< 220 lines, Rule 3 Compliant)
 */
declare(strict_types=1);
$__ayanHost = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['ayanbrand.com', 'www.ayanbrand.com'], true);
// JS Kids Mart (tenant 3) DLG prices from 2027-01-01: 3/4/5 pcs
// 590/690/790 + delivery Dhaka 60 / outside 110 (no longer free).
// Other tenants keep their existing prices and free-delivery wording.
$__dlgIsJskids = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['jskidsmart.com', 'www.jskidsmart.com'], true);
$__dlgPrices = $__dlgIsJskids ? [590, 690, 790] : [750, 850, 950];
$__dlgPricesBn = $__dlgIsJskids ? ['৫৯০', '৬৯০', '৭৯০'] : ['৭৫০', '৮৫০', '৯৫০'];
$__dlgDeliveryLi = $__dlgIsJskids ? 'ডেলিভারি ঢাকা ৳৬০ | বাইরে ৳১১০' : 'ফ্রি হোম ডেলিভারি';
$__dlgNameSuffix = $__dlgIsJskids ? '' : ' (ফ্রি ডেলিভারি)';

$supportPhone = $supportPhone ?? '01836-291136';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<!-- ZERO-RISK TOP TRUST BANNER (ROYAL PURPLE & GOLD) -->
<div class="w-full bg-gradient-to-r from-purple-900 via-indigo-900 to-purple-950 text-white py-3 px-4 shadow-lg sticky top-0 z-40 border-b border-purple-700/50">
  <div class="max-w-6xl mx-auto flex items-center justify-between flex-wrap gap-2 text-xs sm:text-sm font-bold">
    <div class="flex items-center gap-2">
      <span class="text-yellow-300 text-base animate-pulse">🚚</span>
      <span><?= $__dlgIsJskids ? 'সারা বাংলাদেশে ক্যাশ অন ডেলিভারি — ঢাকায় ৳৬০, বাইরে ৳১১০! পণ্য চেক করে মূল্য পরিশোধ করবেন।' : 'সারা বাংলাদেশে ক্যাশ অন ডেলিভারি সম্পূর্ণ ফ্রি! পণ্য চেক করে মূল্য পরিশোধ করবেন।' ?></span>
    </div>
    <div class="flex items-center gap-4">
      <span class="hidden md:inline-flex items-center gap-1.5"><i class="fa-solid fa-moon text-yellow-300"></i> রাতভর ৮ ঘণ্টা নিশ্চিন্ত ঘুম</span>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="bg-gradient-to-r from-amber-400 to-yellow-400 text-gray-950 px-3.5 py-1 rounded-full text-xs font-black hover:opacity-90 transition-all inline-flex items-center gap-1.5 shadow-sm">
        <i class="fa-solid fa-phone"></i> <?php echo $supportPhone; ?>
      </a>
    </div>
  </div>
</div>

<!-- LUXURY HERO SHOWCASE SECTION -->
<style>
  .dlg-hero-badge { background: linear-gradient(135deg, #6b21a8 0%, #4338ca 50%, #581c87 100%) !important; color: #ffffff !important; }
  .dlg-gradient-title {
    color: #6b21a8;
    background: linear-gradient(135deg, #6b21a8 0%, #4f46e5 50%, #db2777 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    display: inline-block;
  }
  .dlg-cta-btn {
    background: linear-gradient(135deg, #6b21a8 0%, #4338ca 50%, #581c87 100%) !important;
    color: #ffffff !important;
    box-shadow: 0 10px 25px -5px rgba(107, 33, 168, 0.4), 0 8px 10px -6px rgba(107, 33, 168, 0.3) !important;
  }
  .dlg-card-badge { background: linear-gradient(135deg, #6b21a8 0%, #db2777 100%) !important; color: #ffffff !important; }
</style>
<header class="relative bg-gradient-to-b from-[#faf5ff] via-white to-purple-50/60 py-10 sm:py-16 border-b border-purple-100 overflow-hidden">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center space-y-4">
    
    <!-- Premium Double Guard Super Highlight Badge -->
    <div class="inline-flex items-center gap-2 dlg-hero-badge text-white text-xs sm:text-sm font-black px-5 py-2 rounded-full shadow-lg border border-purple-400/40 animate-pulse" style="background: linear-gradient(135deg, #6b21a8, #4338ca) !important; color: #ffffff !important;">
      <i class="fa-solid fa-shield-halved text-yellow-300 text-base"></i> <?= $__ayanHost ? 'স্পেশাল 3D ডাবল লিকেজ গার্ড — সাইড লিকেজ কমাতে সাহায্য করে' : 'স্পেশাল 3D ডাবল লিকেজ গার্ড — সাইড দিয়ে প্রস্রাব লিক করার কোনো সুযোগ নেই!' ?>
    </div>

    <h1 class="text-3xl sm:text-5xl font-black text-gray-950 leading-tight">
      রাতের নিশ্চিন্ত ঘুমের জন্য প্রিমিয়াম <br>
      <span class="dlg-gradient-title font-black" style="color: #6b21a8; background: linear-gradient(135deg, #6b21a8 0%, #4f46e5 50%, #db2777 100%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">ডাবল লিকেজ গার্ড ক্লথ ডায়াপার</span>
    </h1>

    <p class="text-base sm:text-lg text-gray-700 max-w-2xl mx-auto font-medium leading-relaxed">
      দুই পাশে স্পেশাল ডাবল প্রোটেকশন ব্যারিয়ার এবং প্রতি ডায়াপারে পাচ্ছেন ৩টি করে সুপার থিক প্যাড (৫০% এক্সট্রা প্যাড)! বাচ্চার কাপড় ও বিছানা থাকবে রাতভর শুকনো।
    </p>

    <!-- Key USP Pills -->
    <div class="flex items-center justify-center gap-2 sm:gap-3 flex-wrap text-xs sm:text-sm font-bold text-gray-800">
      <span class="bg-white border-2 border-purple-400 text-purple-900 px-3.5 py-1.5 rounded-xl shadow-xs inline-flex items-center gap-1.5"><i class="fa-solid fa-shield-heart text-purple-600"></i> ৩D সাইড লিকেজ বেরিয়ার</span>
      <span class="bg-white border-2 border-pink-400 text-pink-900 px-3.5 py-1.5 rounded-xl shadow-xs inline-flex items-center gap-1.5"><i class="fa-solid fa-layer-group text-pink-600"></i> ১ ডায়াপারে ৩ প্যাড (৫০% এক্সট্রা)</span>
      <span class="bg-white border-2 border-emerald-400 text-emerald-900 px-3.5 py-1.5 rounded-xl shadow-xs inline-flex items-center gap-1.5"><i class="fa-solid fa-truck text-emerald-600"></i> <?= $__dlgIsJskids ? 'ডেলিভারি ঢাকা ৳৬০ | বাইরে ৳১১০' : 'সারা দেশে ফ্রি ডেলিভারি' ?></span>
      <span class="bg-white border-2 border-indigo-400 text-indigo-900 px-3.5 py-1.5 rounded-xl shadow-xs inline-flex items-center gap-1.5"><i class="fa-solid fa-sliders text-indigo-600"></i> ০–৩ বছর ফ্রি সাইজ বাটন</span>
    </div>

    <!-- Quick CTA Button -->
    <div class="pt-3">
      <a href="#packages-section" class="inline-flex items-center gap-2 px-8 py-3.5 dlg-cta-btn text-white font-extrabold text-sm sm:text-base rounded-2xl shadow-xl hover:shadow-2xl hover:scale-105 transition-all ring-4 ring-purple-300" style="background: linear-gradient(135deg, #6b21a8 0%, #4338ca 50%, #581c87 100%) !important; color: #ffffff !important;">
        <i class="fa-solid fa-crown text-yellow-300"></i>
        <span>অফার প্যাকেজগুলো দেখুন (৳<?= $__dlgPricesBn[0] ?> থেকে শুরু)</span>
      </a>
    </div>

    <!-- Showcase Image -->
    <div class="pt-4 max-w-md sm:max-w-lg mx-auto relative">
      <div class="p-3.5 bg-white rounded-3xl shadow-2xl border-2 border-purple-200">
        <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_3doubleguard_9pads.jpg" alt="প্রিমিয়াম ডাবল লিকেজ গার্ড বাটন ডায়াপার" class="w-full rounded-2xl object-cover shadow-sm"/>
        <div class="mt-3 p-3 bg-gradient-to-r from-purple-50 to-indigo-50 rounded-xl border border-purple-200 text-center">
          <p class="text-xs sm:text-sm text-purple-950 font-black flex items-center justify-center gap-2">
            <i class="fa-solid fa-circle-check text-purple-600 text-base"></i> <?= $__ayanHost ? 'দুই পাশের ইলাস্টিক ব্যারিয়ার সাইড লিকেজ কমাতে সাহায্য করে' : 'দুই পাশের ইলাস্টিক বেরিয়ার সাইড লিকেজ শতভাগ আটকে দেয়!' ?>
          </p>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- PACKAGES & PRICING SECTION -->
<section id="packages-section" class="py-14 bg-slate-50 border-b border-gray-200">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    
    <div class="text-center max-w-2xl mx-auto mb-10 space-y-2">
      <span class="dlg-hero-badge text-white text-xs font-black px-4 py-1 rounded-full uppercase shadow-xs inline-block" style="background: linear-gradient(135deg, #6b21a8, #4338ca) !important; color: #ffffff !important;">👑 স্পেশাল মেগা ডিসকাউন্ট অফার</span>
      <h2 class="text-2xl sm:text-4xl font-black text-gray-950">ডাবল লিকেজ গার্ড প্যাকেজসমূহ</h2>
      <p class="text-sm sm:text-base text-purple-900 font-bold bg-purple-100/80 py-1 px-4 rounded-full inline-block border border-purple-300">🚚 <?= $__dlgIsJskids ? 'ডেলিভারি চার্জ: ঢাকায় ৳৬০ | ঢাকার বাইরে ৳১১০' : 'প্রতিটি প্যাকেজেই সারা বাংলাদেশে হোম ডেলিভারি সম্পূর্ণ ফ্রি!' ?></p>
    </div>

    <!-- Color & Assorted Print Notice Banner -->
    <div class="mb-10 p-4 bg-purple-50/90 border-2 border-purple-300 rounded-2xl flex items-start sm:items-center gap-3 text-xs sm:text-sm text-purple-950 font-bold max-w-3xl mx-auto shadow-2xs">
      <span class="text-2xl shrink-0">🎨</span>
      <div class="leading-relaxed">
        <span class="text-purple-900 font-black">কালার ও প্রিন্ট ডেলিভারি তথ্য:</span> প্রতিটি পার্সেলেই বাচ্চাদের উপযোগী অত্যন্ত আকর্ষণীয় প্রিমিয়াম কিউট প্রিন্ট ও ভাইব্রেন্ট কালার বাছাই করে দেওয়া হবে!
      </div>
    </div>

    <!-- 3 DOUBLE LEAKAGE PACKAGES GRID -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">
      
      <!-- Package 1: 3 Pcs (750 Tk) -->
      <div class="bg-white border-2 border-gray-200 hover:border-purple-500 rounded-2xl p-5 shadow-sm hover:shadow-xl transition-all flex flex-col justify-between group">
        <div class="space-y-3">
          <div class="w-full h-48 rounded-xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center">
            <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_3doubleguard_9pads.jpg" alt="৩ ডায়পার + ৯ প্যাড" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          </div>
          <span class="inline-block bg-purple-100 text-purple-900 text-xs font-black px-3 py-0.5 rounded-full">স্টার্টার প্যাক</span>
          <h3 class="text-lg font-black text-gray-900">৩ ডায়াপার + ৯ প্যাড</h3>
          <ul class="text-xs text-gray-600 space-y-2 font-medium">
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-purple-600 font-bold"></i> ৩ পিস ডাবল লিকেজ গার্ড ডায়াপার</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-purple-600 font-bold"></i> ৯ পিস সুপার থিক প্যাড (১:৩ রেশিও)</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-emerald-600 font-bold"></i> <?= $__dlgDeliveryLi ?></li>
          </ul>
          <div class="pt-2 flex items-baseline gap-2">
            <span class="text-3xl font-black text-purple-700">৳ <?= $__dlgPricesBn[0] ?></span>
            <span class="text-xs text-gray-400 line-through">৳ ১,১৫০</span>
          </div>
        </div>
        <button type="button" onclick="selectButtonPackage(0, <?= $__dlgPrices[0] ?>, '৩ ডায়পার + ৯ প্যাড<?= $__dlgNameSuffix ?>')" class="mt-5 w-full bg-purple-600 hover:bg-purple-700 text-white font-extrabold py-3 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
        </button>
      </div>

      <!-- Package 2: 4 Pcs (850 Tk) - Popular (Only 100 Tk More!) -->
      <div class="bg-gradient-to-b from-purple-50/80 to-white border-2 border-purple-500 rounded-2xl p-5 shadow-lg hover:shadow-2xl transition-all flex flex-col justify-between relative ring-4 ring-purple-300/50">
        <span class="absolute -top-3.5 right-4 dlg-card-badge text-white text-xs font-black px-3.5 py-1 rounded-full shadow-md flex items-center gap-1.5" style="background: linear-gradient(135deg, #6b21a8, #db2777) !important; color: #ffffff !important;">
          <i class="fa-solid fa-crown text-yellow-300"></i> সর্বাধিক বিক্রিত
        </span>
        <div class="space-y-3">
          <div class="w-full h-48 rounded-xl overflow-hidden border border-purple-200 bg-white flex items-center justify-center">
            <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_4doubleguard_12pads.jpg" alt="৪ ডায়পার + ১২ প্যাড" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
          </div>
          <span class="inline-block bg-pink-100 text-pink-900 text-xs font-black px-3 py-0.5 rounded-full">মাত্র ৳১০০ বেশিতে সেরা অফার!</span>
          <h3 class="text-lg font-black text-gray-900">৪ ডায়াপার + ১২ প্যাড</h3>
          <ul class="text-xs text-gray-700 space-y-2 font-semibold">
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-purple-700 font-bold"></i> ৪ পিস ডাবল লিকেজ গার্ড ডায়াপার</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-purple-700 font-bold"></i> ১২ পিস সুপার থিক প্যাড (৫০% এক্সট্রা প্যাড)</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-emerald-600 font-bold"></i> <?= $__dlgDeliveryLi ?></li>
          </ul>
          <div class="pt-2 flex items-baseline gap-2">
            <span class="text-3xl font-black text-purple-700">৳ <?= $__dlgPricesBn[1] ?></span>
            <span class="text-xs text-gray-400 line-through">৳ ১,৪৫০</span>
          </div>
        </div>
        <button type="button" onclick="selectButtonPackage(1, <?= $__dlgPrices[1] ?>, '৪ ডায়পার + ১২ প্যাড<?= $__dlgNameSuffix ?>')" class="mt-5 w-full dlg-cta-btn text-white font-black py-3 rounded-xl shadow-lg hover:shadow-xl transition-all flex items-center justify-center gap-2" style="background: linear-gradient(135deg, #6b21a8 0%, #4338ca 50%, #581c87 100%) !important; color: #ffffff !important;">
          <i class="fa-solid fa-bolt text-yellow-300"></i> দ্রুত অর্ডার করুন
        </button>
      </div>

      <!-- Package 3: 5 Pcs (950 Tk) - Mega Value (Only 100 Tk More!) -->
      <div class="bg-white border-2 border-gray-200 hover:border-purple-500 rounded-2xl p-5 shadow-sm hover:shadow-xl transition-all flex flex-col justify-between group">
        <div class="space-y-3">
          <div class="w-full h-48 rounded-xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center">
            <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_5doubleguard_15pads.jpg" alt="৫ ডায়পার + ১৫ প্যাড" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          </div>
          <span class="inline-block bg-purple-100 text-purple-900 text-xs font-black px-3 py-0.5 rounded-full">মেগা ভ্যালু সুপার প্যাক</span>
          <h3 class="text-lg font-black text-gray-900">৫ ডায়াপার + ১৫ প্যাড</h3>
          <ul class="text-xs text-gray-600 space-y-2 font-medium">
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-purple-600 font-bold"></i> ৫ পিস ডাবল লিকেজ গার্ড ডায়াপার</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-check text-purple-600 font-bold"></i> ১৫ পিস সুপার থিক প্যাড</li>
            <li class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-emerald-600 font-bold"></i> <?= $__dlgDeliveryLi ?></li>
          </ul>
          <div class="pt-2 flex items-baseline gap-2">
            <span class="text-3xl font-black text-purple-700">৳ <?= $__dlgPricesBn[2] ?></span>
            <span class="text-xs text-gray-400 line-through">৳ ১,৭৫০</span>
          </div>
        </div>
        <button type="button" onclick="selectButtonPackage(2, <?= $__dlgPrices[2] ?>, '৫ ডায়পার + ১৫ প্যাড<?= $__dlgNameSuffix ?>')" class="mt-5 w-full bg-purple-600 hover:bg-purple-700 text-white font-extrabold py-3 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
        </button>
      </div>

    </div>
  </div>
</section>
