<?php
/**
 * Button Diaper Hero & Offer Packages Component (Authentic Snap Button Edition)
 * FAANG Modular Architecture (< 240 lines, Rule 3 Compliant)
 */
declare(strict_types=1);

$supportPhone = $supportPhone ?? '01836-291136';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$heroImg = $assetBase . '/assets/images/button_diaper/button_diaper_yellow_hero.jpg';
$collageImg = $assetBase . '/assets/images/button_diaper/button_diaper_collage_8in1.jpg';
?>

<!-- ZERO-RISK TOP TRUST BANNER -->
<div class="w-full bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white py-3 px-4 shadow-md sticky top-0 z-40">
  <div class="max-w-6xl mx-auto flex items-center justify-between flex-wrap gap-2 text-xs sm:text-sm font-bold">
    <div class="flex items-center gap-2">
      <span class="animate-pulse text-yellow-300 text-base">💥</span>
      <span>আগে ১ টাকাও দেওয়া লাগবে না — পণ্য হাতে পেয়ে চেক করে টাকা পরিশোধ করবেন!</span>
    </div>
    <div class="flex items-center gap-4">
      <span class="hidden md:inline-flex items-center gap-1.5"><i class="fa-solid fa-truck-fast text-yellow-300"></i> সারা দেশে দ্রুত ডেলিভারি</span>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="bg-yellow-400 text-gray-900 px-3 py-1 rounded-full text-xs font-black hover:bg-yellow-300 transition-colors inline-flex items-center gap-1">
        <i class="fa-solid fa-phone"></i> <?php echo $supportPhone; ?>
      </a>
    </div>
  </div>
</div>

<!-- HERO SHOWCASE SECTION -->
<header class="relative bg-gradient-to-b from-[#fefcf7] via-white to-emerald-50/30 py-10 sm:py-14 border-b border-gray-100 overflow-hidden">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center space-y-4">
    
    <!-- Free Size Super Highlight Badge -->
    <div class="inline-flex items-center gap-2 bg-gradient-to-r from-amber-400 to-yellow-500 text-gray-950 text-xs sm:text-sm font-black px-4 py-1.5 rounded-full shadow-md animate-pulse">
      <i class="fa-solid fa-sliders text-base"></i> ফ্রি সাইজ: বাটনের মাধ্যমে সাইজ ছোট-বড় করা যায় (০–৩ বছর)
    </div>

    <h1 class="text-3xl sm:text-5xl font-extrabold text-gray-900 leading-tight">
      বাটনে সাইজ অ্যাডজাস্টেবল <span class="text-emerald-600">প্রিমিয়াম ক্লথ বাটন ডায়াপার</span>
    </h1>

    <p class="text-base sm:text-lg text-gray-600 max-w-2xl mx-auto font-medium">
      আলাদা সাইজের ঝামেলা নেই! মাল্টিপল স্ন্যাপ বাটনে বেবির ওজন অনুযায়ী সাইজ ছোট-বড় করে ধুয়ে শতবার ব্যবহার করুন।
    </p>

    <!-- Key USP Pills -->
    <div class="flex items-center justify-center gap-2 sm:gap-3 flex-wrap text-xs sm:text-sm font-bold text-gray-700">
      <span class="bg-white border-2 border-emerald-500/40 text-emerald-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-600"></i> ১০০% ফ্রি সাইজ</span>
      <span class="bg-white border-2 border-blue-500/40 text-blue-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-baby text-blue-600"></i> ০ থেকে ৩ বছর</span>
      <span class="bg-white border-2 border-purple-500/40 text-purple-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-leaf text-purple-600"></i> কেমিক্যাল মুক্ত</span>
      <span class="bg-white border-2 border-amber-500/40 text-amber-800 px-3 py-1 rounded-xl shadow-2xs inline-flex items-center gap-1.5"><i class="fa-solid fa-rotate-left text-amber-600"></i> বারবার ওয়াশেবল</span>
    </div>

    <!-- Dual Quick Switcher -->
    <div class="flex items-center justify-center gap-3 pt-2 flex-wrap">
      <a href="#regular-offers" class="px-5 py-2.5 bg-white border-2 border-emerald-500 rounded-2xl text-emerald-900 font-extrabold text-xs sm:text-sm shadow-xs hover:bg-emerald-50 transition-all flex items-center gap-1.5">
        <span>☀️ রেগুলার ডে-প্যাক (৳৪৯০ থেকে)</span>
      </a>
      <a href="#double-offers" class="px-5 py-2.5 bg-gradient-to-r from-purple-600 to-rose-600 text-white rounded-2xl font-extrabold text-xs sm:text-sm shadow-md hover:opacity-95 transition-all flex items-center gap-1.5 ring-2 ring-purple-300">
        <i class="fa-solid fa-crown text-yellow-300"></i>
        <span>ডাবল লিকেজ গার্ড (৳৫৯০ থেকে)</span>
      </a>
    </div>

    <!-- Real Button Diaper Showcase Image -->
    <div class="pt-2 max-w-md sm:max-w-lg mx-auto relative">
      <div class="p-3 bg-white rounded-3xl shadow-xl border-2 border-amber-200">
        <img src="<?php echo htmlspecialchars($heroImg); ?>" alt="প্রিমিয়াম বাটন ডায়াপার" class="w-full rounded-2xl object-cover shadow-sm"/>
        <div class="mt-2.5 p-2 bg-emerald-50 rounded-xl border border-emerald-200 text-center">
          <p class="text-xs sm:text-sm text-emerald-900 font-extrabold flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-circle-nodes text-emerald-600"></i> সামনের স্ন্যাপ বাটন দিয়ে S, M, L যেকোনো মাপে সেট করা যায়!
          </p>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- PACKAGES & PRICING SECTION -->
<section id="packages-section" class="py-12 bg-slate-50 border-b border-gray-200">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    
    <!-- Color & Assorted Print Notice Banner -->
    <div class="mb-10 p-4 bg-amber-50/90 border-2 border-amber-300 rounded-2xl flex items-start sm:items-center gap-3 text-xs sm:text-sm text-amber-950 font-bold max-w-3xl mx-auto shadow-2xs">
      <span class="text-2xl shrink-0">🎨</span>
      <div class="leading-relaxed">
        <span class="text-amber-800 font-black">কালার ও প্রিন্ট ডেলিভারি তথ্য:</span> আমাদের প্রতিটি ডায়াপারেই শিশুদের উপযোগী অত্যন্ত আকর্ষণীয় কিউট প্রিন্ট রয়েছে। ছবিগুলোর মধ্য থেকে সেরা সেরা সুন্দর কিউট কালার ও প্রিন্ট প্রতিটি পার্সেলে দেওয়া হবে!
      </div>
    </div>

    <!-- 1. REGULAR BUTTON DIAPER OFFERS (DAY-TIME USE) -->
    <div id="regular-offers" class="mb-14 scroll-mt-20">
      <div class="flex items-center gap-2 mb-2 pb-2 border-b-2 border-emerald-500">
        <span class="text-xl">☀️</span>
        <div>
          <h3 class="text-lg sm:text-2xl font-black text-gray-900">রেগুলার বাটন ডায়াপার প্যাক</h3>
          <p class="text-xs text-gray-500 font-medium">দিনের বেলা সাধারণ ব্যবহারের জন্য সাশ্রয়ী ও আরামদায়ক</p>
        </div>
        <span class="ml-auto bg-emerald-100 text-emerald-800 text-xs font-black px-3 py-1 rounded-full">বাটনে ফ্রি সাইজ</span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-3">
        <!-- Package 1: 3 Pcs -->
        <div class="bg-white border-2 border-gray-200 hover:border-emerald-500 rounded-2xl p-5 shadow-sm hover:shadow-lg transition-all flex flex-col justify-between group">
          <div class="space-y-3">
            <div class="w-full h-44 rounded-xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center">
              <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_3diapers_6pads.jpg" alt="৩ পিস বাটন ডায়াপার + ৬ পিস প্যাড" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <h4 class="text-lg font-bold text-gray-900">৩ পিছ বাটন ডায়পার + ৬ পিস প্যাড</h4>
            <ul class="text-xs text-gray-600 space-y-1.5 font-medium">
              <li>✅ ৩ পিস ওয়াশেবল বাটন ডায়াপার</li>
              <li>✅ ৬ পিস সুপার অ্যাবসর্বেন্ট প্যাড</li>
              <li>✅ ০–৩ বছর ফ্রি সাইজ স্ন্যাপ বাটন</li>
            </ul>
            <div class="pt-2 flex items-baseline gap-2">
              <span class="text-2xl sm:text-3xl font-black text-emerald-600">৳ ৪৯০</span>
              <span class="text-sm text-gray-400 line-through">৳ ৮০০</span>
            </div>
          </div>
          <button type="button" onclick="selectButtonPackage(0, 490, '৩ পিছ বাটন ডায়পার + ৬ পিস প্যাড')" class="mt-4 w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
            <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
          </button>
        </div>

        <!-- Package 2: 4 Pcs (Popular) -->
        <div class="bg-gradient-to-b from-amber-50/50 to-white border-2 border-amber-400 rounded-2xl p-5 shadow-md hover:shadow-xl transition-all flex flex-col justify-between relative ring-2 ring-amber-300/40">
          <span class="absolute -top-3 right-4 bg-gradient-to-r from-red-500 to-amber-500 text-white text-[11px] font-black px-3 py-0.5 rounded-full shadow-xs">🔥 সেরা সাশ্রয়ী</span>
          <div class="space-y-3">
            <div class="w-full h-44 rounded-xl overflow-hidden border border-amber-200 bg-white flex items-center justify-center">
              <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_4diapers_8pads.jpg" alt="৪ পিস বাটন ডায়াপার + ৮ পিস প্যাড" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
            </div>
            <h4 class="text-lg font-bold text-gray-900">৪ পিছ বাটন ডায়পার + ৮ পিস প্যাড</h4>
            <ul class="text-xs text-gray-600 space-y-1.5 font-medium">
              <li>✅ ৪ পিস ওয়াশেবল বাটন ডায়াপার</li>
              <li>✅ ৮ পিস সুপার অ্যাবসর্বেন্ট প্যাড</li>
              <li>✅ আকর্ষণীয় প্রিন্ট ও বিভিন্ন কালার</li>
            </ul>
            <div class="pt-2 flex items-baseline gap-2">
              <span class="text-2xl sm:text-3xl font-black text-amber-600">৳ ৬৫০</span>
              <span class="text-sm text-gray-400 line-through">৳ ১,০৫০</span>
            </div>
          </div>
          <button type="button" onclick="selectButtonPackage(1, 650, '৪ পিছ বাটন ডায়পার + ৮ পিস প্যাড')" class="mt-4 w-full bg-amber-500 hover:bg-amber-600 text-gray-950 font-black py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
            <i class="fa-solid fa-bolt"></i> দ্রুত অর্ডার করুন
          </button>
        </div>

        <!-- Package 3: 5 Pcs -->
        <div class="bg-white border-2 border-gray-200 hover:border-emerald-500 rounded-2xl p-5 shadow-sm hover:shadow-lg transition-all flex flex-col justify-between group">
          <div class="space-y-3">
            <div class="w-full h-44 rounded-xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center">
              <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_5diapers_10pads.jpg" alt="৫ পিস বাটন ডায়াপার" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <h4 class="text-lg font-bold text-gray-900">৫ পিছ বাটন ডায়পার + ১০ পিস প্যাড</h4>
            <ul class="text-xs text-gray-600 space-y-1.5 font-medium">
              <li>✅ ৫ পিস ওয়াশেবল বাটন ডায়াপার</li>
              <li>✅ ১০ পিস হাই অ্যাবসর্বেন্ট প্যাড</li>
              <li>✅ মেগা সেভার ফ্যামিলি প্যাক</li>
            </ul>
            <div class="pt-2 flex items-baseline gap-2">
              <span class="text-2xl sm:text-3xl font-black text-emerald-600">৳ ৭৯০</span>
              <span class="text-sm text-gray-400 line-through">৳ ১,৩০০</span>
            </div>
          </div>
          <button type="button" onclick="selectButtonPackage(2, 790, '৫ পিছ বাটন ডায়পার + ১০ পিস প্যাড')" class="mt-4 w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
            <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
          </button>
        </div>
      </div>
    </div>

    <!-- 2. PREMIUM DOUBLE LEAKAGE GUARD OFFERS (NIGHT-TIME HEAVY DUTY) -->
    <div id="double-offers" class="scroll-mt-20">
      <div class="flex items-center gap-2 mb-2 pb-2 border-b-2 border-purple-500">
        <span class="text-xl">👑</span>
        <div>
          <h3 class="text-lg sm:text-2xl font-black text-gray-900">প্রিমিয়াম ডাবল লিকেজ গার্ড বাটন ডায়াপার</h3>
          <p class="text-xs text-purple-700 font-bold">🌙 রাতভর ১০০% লিক-প্রুফ নিশ্চিন্ত ঘুম + প্রতি ডায়াপারে ৩টি করে প্যাড (৫০% বেশি প্যাড)</p>
        </div>
        <span class="ml-auto bg-purple-100 text-purple-800 text-xs font-black px-3 py-1 rounded-full">রাতের রাজা</span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 max-w-3xl mx-auto pt-3">
        <!-- Package 4: 3 Pcs Double Leakage -->
        <div class="bg-white border-2 border-purple-300 hover:border-purple-600 rounded-3xl p-6 shadow-md hover:shadow-xl transition-all flex flex-col justify-between group relative">
          <span class="absolute -top-3 right-4 bg-purple-700 text-white text-[11px] font-black px-3 py-0.5 rounded-full shadow-xs">🌙 সেরা নাইট প্যাক</span>
          <div class="space-y-3">
            <div class="w-full h-48 rounded-2xl overflow-hidden border border-purple-100 bg-purple-50 flex items-center justify-center">
              <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_3doubleguard_9pads.jpg" alt="৩ পিস ডাবল লিকেজ গার্ড" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <h4 class="text-lg font-bold text-gray-900">৩ পিস ডাবল লিকেজ গার্ড বাটন ডায়পার + ৯ পিস প্যাড</h4>
            <ul class="text-xs text-gray-700 space-y-2 font-medium">
              <li>✅ ৩ পিস ডাবল লিকেজ গার্ড ওয়াশেবল ডায়াপার</li>
              <li>✅ <strong>৯ পিস সুপার অ্যাবসর্বেন্ট প্যাড</strong> (প্রতিটিতে ৩টি করে)</li>
              <li>🛡️ ভেতরে খাড়া ৩ডি ব্যারিয়ার — পাশ ফিরলেও লিক হবে না</li>
            </ul>
            <div class="pt-2 flex items-baseline gap-2">
              <span class="text-2xl sm:text-3xl font-black text-purple-700">৳ ৫৯০</span>
              <span class="text-sm text-gray-400 line-through">৳ ৯৫০</span>
            </div>
          </div>
          <button type="button" onclick="selectButtonPackage(3, 590, '৩ পিস ডাবল লিকেজ গার্ড বাটন ডায়পার + ৯ পিস প্যাড')" class="mt-4 w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
            <i class="fa-solid fa-moon text-yellow-300"></i> ডাবল লিকেজ প্যাক অর্ডার করুন
          </button>
        </div>

        <!-- Package 5: 4 Pcs Double Leakage (Ultimate) -->
        <div class="bg-gradient-to-b from-purple-50/60 to-white border-2 border-purple-500 rounded-3xl p-6 shadow-xl hover:shadow-2xl transition-all flex flex-col justify-between relative ring-2 ring-purple-300/60 group">
          <span class="absolute -top-3.5 right-4 bg-gradient-to-r from-purple-600 to-rose-600 text-white text-[11px] font-black px-3.5 py-1 rounded-full shadow-xs">👑 আলটিমেট সেট</span>
          <div class="space-y-3">
            <div class="w-full h-48 rounded-2xl overflow-hidden border border-purple-200 bg-white flex items-center justify-center">
              <img src="<?php echo $assetBase; ?>/assets/images/button_diaper/bundle_4doubleguard_12pads.jpg" alt="৪ পিস ডাবল লিকেজ গার্ড" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <h4 class="text-lg font-bold text-gray-900">৪ পিস ডাবল লিকেজ গার্ড বাটন ডায়পার + ১২ পিস প্যাড</h4>
            <ul class="text-xs text-gray-700 space-y-2 font-medium">
              <li>✅ ৪ পিস ডাবল লিকেজ গার্ড ওয়াশেবল ডায়াপার</li>
              <li>✅ <strong>১২ পিস লং লাস্টিং প্যাড</strong> (সম্পূর্ণ ফুল সেট)</li>
              <li>🛡️ রাতভর নিশ্চিন্ত ঘুম ও দীর্ঘ জার্নিতে সেরা সমাধান</li>
            </ul>
            <div class="pt-2 flex items-baseline gap-2">
              <span class="text-2xl sm:text-3xl font-black text-purple-700">৳ ৭৯০</span>
              <span class="text-sm text-gray-400 line-through">৳ ১,২৫০</span>
            </div>
          </div>
          <button type="button" onclick="selectButtonPackage(4, 790, '৪ পিস ডাবল লিকেজ গার্ড বাটন ডায়পার + ১২ পিস প্যাড')" class="mt-4 w-full bg-gradient-to-r from-purple-600 to-rose-600 hover:from-purple-700 hover:to-rose-700 text-white font-bold py-3 rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
            <i class="fa-solid fa-crown text-yellow-300"></i> সেরা আলটিমেট সেট অর্ডার করুন
          </button>
        </div>
      </div>
    </div>

  </div>
</section>
