<?php
/**
 * Button Diaper Benefits, How-To-Use & Hotline Component
 * FAANG Modular Architecture (< 240 lines, Rule 3 Compliant)
 */
declare(strict_types=1);
$__ayanHost = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['ayanbrand.com', 'www.ayanbrand.com'], true);

$supportPhone = $supportPhone ?? '01836-291136';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
require_once __DIR__ . '/../../../includes/helpers/jskids_image_helper.php';
$benefitsIsJskids = jskids_is_host();
?>

<!-- 1. COLOR & PRINT VARIANT SHOWCASE GALLERY -->
<section class="py-12 bg-white border-b border-gray-100">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-8 space-y-2">
      <span class="bg-purple-100 text-purple-800 text-xs font-black px-3.5 py-1 rounded-full uppercase">প্রিমিয়াম কালার কালেকশন</span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900">আকর্ষণীয় সব কিউট প্রিন্ট ও কালার</h2>
      <p class="text-xs sm:text-sm text-emerald-800 font-bold bg-emerald-50 px-4 py-1.5 rounded-full inline-block border border-emerald-200">✨ প্রতিটি পার্সেলে পাচ্ছেন প্রিমিয়াম রুচিশীল ও সুন্দর সুন্দর কিউট প্রিন্ট</p>
    </div>

    <!-- 8-in-1 Main Showcase Banner -->
    <div class="max-w-3xl mx-auto mb-8 rounded-3xl overflow-hidden shadow-xl border-2 border-purple-200">
      <img src="<?php echo htmlspecialchars($benefitsIsJskids ? jskids_img_url('assets/images/button_diaper/button_diaper_collage_8in1.jpg', 640) : $assetBase . '/assets/images/button_diaper/button_diaper_collage_8in1.jpg'); ?>" width="800" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="বাটন ডায়াপারের ৮টি কালার ভ্যারিয়েন্ট" class="w-full object-cover">
    </div>

    <!-- Individual Variant Thumbs -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 max-w-4xl mx-auto">
      <div class="bg-slate-50 p-2.5 rounded-2xl border border-gray-200 text-center space-y-1.5 hover:shadow-md transition-shadow">
        <img src="<?php echo htmlspecialchars($benefitsIsJskids ? jskids_img_url('assets/images/button_diaper/button_diaper_penguin_cartoon.jpg', 640) : $assetBase . '/assets/images/button_diaper/button_diaper_penguin_cartoon.jpg'); ?>" width="800" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="পেঙ্গুইন কার্টুন প্রিন্ট" class="w-full h-36 object-cover rounded-xl">
        <span class="text-xs font-bold text-gray-800 block">🐧 কিউট পেঙ্গুইন</span>
      </div>
      <div class="bg-slate-50 p-2.5 rounded-2xl border border-gray-200 text-center space-y-1.5 hover:shadow-md transition-shadow">
        <img src="<?php echo htmlspecialchars($benefitsIsJskids ? jskids_img_url('assets/images/button_diaper/button_diaper_marble_blue.jpg', 640) : $assetBase . '/assets/images/button_diaper/button_diaper_marble_blue.jpg'); ?>" width="800" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="মার্বেল ব্লু" class="w-full h-36 object-cover rounded-xl">
        <span class="text-xs font-bold text-gray-800 block">🌊 মার্বেল ব্লু</span>
      </div>
      <div class="bg-slate-50 p-2.5 rounded-2xl border border-gray-200 text-center space-y-1.5 hover:shadow-md transition-shadow">
        <img src="<?php echo htmlspecialchars($benefitsIsJskids ? jskids_img_url('assets/images/button_diaper/button_diaper_orange_polka.jpg', 640) : $assetBase . '/assets/images/button_diaper/button_diaper_orange_polka.jpg'); ?>" width="800" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="পোলকা অরেঞ্জ" class="w-full h-36 object-cover rounded-xl">
        <span class="text-xs font-bold text-gray-800 block">🍊 পোলকা অরেঞ্জ</span>
      </div>
      <div class="bg-slate-50 p-2.5 rounded-2xl border border-gray-200 text-center space-y-1.5 hover:shadow-md transition-shadow">
        <img src="<?php echo htmlspecialchars($benefitsIsJskids ? jskids_img_url('assets/images/button_diaper/button_diaper_deep_teal.jpg', 640) : $assetBase . '/assets/images/button_diaper/button_diaper_deep_teal.jpg'); ?>" width="800" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="ডিপ টিল গ্রিন" class="w-full h-36 object-cover rounded-xl">
        <span class="text-xs font-bold text-gray-800 block">🌲 রয়েল টিল গ্রিন</span>
      </div>
    </div>
    <p class="text-center text-xs text-gray-500 font-medium mt-4">* ছবিতে প্রদর্শিত ছাড়াও আমাদের রয়েছে আরও অনেকগুলো মনকাড়া কিউট প্রিন্ট। প্রতিটি ডায়াপারই প্রিমিয়াম কোয়ালিটি ও ১০০% ওয়াশেবল। ডেলিভারিতে সেরা সেরা কিউট কালারগুলোই দেওয়া হবে।</p>
  </div>
</section>

<!-- 2. FREE SIZE SNAP ADJUSTMENT MECHANISM (0-3 YEARS) -->
<section class="py-12 sm:py-16 bg-gradient-to-b from-slate-50 to-emerald-50/40 border-b border-gray-200">
  <div class="max-w-5xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-10 space-y-2">
      <span class="bg-amber-100 text-amber-900 text-xs font-black px-4 py-1 rounded-full uppercase">স্মার্ট সাইজিং টেকনোলজি</span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900">বাটন দিয়ে কীভাবে সাইজ ছোট-বড় করবেন?</h2>
      <p class="text-sm sm:text-base text-gray-600">বাচ্চার ওজন বাড়লেও নতুন ডায়াপার কিনতে হবে না — একই ডায়াপার ০ থেকে ৩ বছর পর্যন্ত চলবে!</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 <?= $__ayanHost ? 'lg:grid-cols-5' : '' ?> gap-6">
      <!-- Step S -->
      <div class="bg-white p-6 rounded-2xl border-2 border-emerald-300 shadow-sm text-center space-y-3 relative">
        <span class="inline-block bg-emerald-600 text-white text-xs font-extrabold px-3 py-1 rounded-full">S সাইজ (০–৬ মাস)</span>
        <h4 class="text-lg font-bold text-gray-900">সবচেয়ে ছোট সাইজ</h4>
        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
          নিচের সারির বাটন স্ন্যাপ লাগিয়ে কোমর ও থাই ছোট করে নিন। ৩ থেকে ৬ কেজি ওজনের নবজাতকের জন্য একদম পারফেক্ট।
        </p>
      </div>

      <!-- Step M -->
      <div class="bg-white p-6 rounded-2xl border-2 border-blue-300 shadow-sm text-center space-y-3 relative">
        <span class="inline-block bg-blue-600 text-white text-xs font-extrabold px-3 py-1 rounded-full">M সাইজ (৬–১৮ মাস)</span>
        <h4 class="text-lg font-bold text-gray-900">মাঝারি সাইজ</h4>
        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
          মাঝের সারির বাটন স্ন্যাপ লাগিয়ে সাইজ মাঝারি করে নিন। ৬ থেকে ১১ কেজি ওজনের বাচ্চার জন্য অত্যন্ত আরামদায়ক ফিটিং।
        </p>
      </div>

      <!-- Step L -->
      <div class="bg-white p-6 rounded-2xl border-2 border-purple-300 shadow-sm text-center space-y-3 relative">
        <span class="inline-block bg-purple-600 text-white text-xs font-extrabold px-3 py-1 rounded-full">L সাইজ (১৮–৩৬ মাস)</span>
        <h4 class="text-lg font-bold text-gray-900">বড় সাইজ</h4>
        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
          বাটন সম্পূর্ণ ছেড়ে দিলে ডায়াপারটি বড় হয়ে যাবে। ১১ থেকে ১৫+ কেজি ওজনের শিশুদের জন্য সহজে ফিট হয়।
        </p>
      </div>
      <?php if ($__ayanHost): ?>
      <!-- Step XL (Ayan guide matches ayan-normal-diaper.php) -->
      <div class="bg-white p-6 rounded-2xl border-2 border-amber-300 shadow-sm text-center space-y-3 relative">
        <span class="inline-block bg-amber-600 text-white text-xs font-extrabold px-3 py-1 rounded-full">XL সাইজ (২–৩+ বছর)</span>
        <h4 class="text-lg font-bold text-gray-900">আরও বড় সাইজ</h4>
        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
          বাটন সম্পূর্ণ ছেড়ে সবচেয়ে বড় করে নিন। ১২ থেকে ১৬ কেজি ওজনের বাচ্চার জন্য উপযোগী।
        </p>
      </div>

      <!-- Step XXL -->
      <div class="bg-white p-6 rounded-2xl border-2 border-rose-300 shadow-sm text-center space-y-3 relative">
        <span class="inline-block bg-rose-600 text-white text-xs font-extrabold px-3 py-1 rounded-full">XXL সাইজ (৩+ বছর)</span>
        <h4 class="text-lg font-bold text-gray-900">সবচেয়ে বড় সাইজ</h4>
        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
          ১৬+ কেজি ওজনের বাচ্চার জন্য। অর্ডারের পর সাপোর্ট টিম কল করে বয়স ও ওজন নিশ্চিত করে সঠিক সাইজ পাঠিয়ে দেবে।
        </p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- 2.1 PAD USAGE & POCKET INSERT GUIDE -->
<section class="py-10 bg-white border-b border-gray-200">
  <div class="max-w-5xl mx-auto px-4 sm:px-6">
    <div class="bg-gradient-to-r from-emerald-50 via-teal-50 to-emerald-50 border-2 border-emerald-300 rounded-3xl p-6 sm:p-8 flex flex-col md:flex-row items-center gap-6 sm:gap-8 shadow-sm">
      <div class="w-full md:w-1/2 rounded-2xl overflow-hidden shadow-md border-2 border-white">
        <img src="<?php echo htmlspecialchars($benefitsIsJskids ? jskids_img_url('assets/images/button_diaper/button_diaper_pocket_insert_demo.jpg', 640) : $assetBase . '/assets/images/button_diaper/button_diaper_pocket_insert_demo.jpg'); ?>" width="800" height="600" loading="lazy" decoding="async" fetchpriority="low" alt="প্যাড ব্যবহারের সহজ নিয়ম" class="w-full h-auto object-cover">
      </div>
      <div class="w-full md:w-1/2 space-y-3">
        <span class="bg-emerald-600 text-white text-xs font-extrabold px-3 py-1 rounded-full uppercase">প্যাড ব্যবহারের সহজ নিয়ম</span>
        <h3 class="text-xl sm:text-2xl font-black text-gray-900">ডায়াপারের পকেটে প্যাড ঢুকিয়ে দিন</h3>
        <p class="text-xs sm:text-sm text-gray-700 leading-relaxed font-medium">
          বাটন ডায়াপারের পেছনে একটি নরম পকেট থাকে। ডায়াপারের সাথে দেওয়া সুপার অ্যাবসর্বেন্ট প্যাডটি ভাজ না করে সুন্দরভাবে পকেটের ভেতর ঢুকিয়ে দিন।
        </p>
        <ul class="text-xs sm:text-sm text-gray-700 space-y-2 font-semibold">
          <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-600"></i> অতিরিক্ত শোষণের জন্য প্রয়োজনে একসাথে ২টি প্যাডও ব্যবহার করা যায়।</li>
          <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-600"></i> সুপার শোষণক্ষমতা বেবির ত্বককে রাখে সবসময় নরম ও শুকনো।</li>
          <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-600"></i> ব্যবহারের পর প্যাড ও ডায়াপার দুটোই সাবান পানিতে ধুয়ে বারবার ব্যবহারযোগ্য।</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- 3. BENEFITS & USPs -->
<section class="py-12 bg-white border-b border-gray-100">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-8 space-y-2">
      <span class="bg-blue-100 text-blue-800 text-xs font-black px-3.5 py-1 rounded-full uppercase">নিরাপত্তা ও সাশ্রয়</span>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900">কেন মায়েরা বাটন ডায়াপার বেছে নিচ্ছেন?</h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
      <div class="p-5 bg-emerald-50/60 rounded-2xl border border-emerald-200 flex gap-4 items-start">
        <div class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 text-2xl shadow-sm">🍄</div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-gray-900"><?= $__ayanHost ? 'কেমিক্যালমুক্ত উপকরণে তৈরি' : '১০০% কেমিক্যাল মুক্ত' ?></h3>
          <p class="text-xs text-gray-600">কোনো ক্ষতিকারক জেল বা সিন্থেটিক উপাদান নেই, বাচ্চার নরম ত্বকে র‍্যাশ হবে না।</p>
        </div>
      </div>

      <div class="p-5 bg-blue-50/60 rounded-2xl border border-blue-200 flex gap-4 items-start">
        <div class="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 text-2xl shadow-sm">💰</div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-gray-900">বিপুল খরচ সাশ্রয়ী</h3>
          <p class="text-xs text-gray-600">একই ডায়াপার বারবার ধুয়ে ব্যবহার করায় প্রতি মাসে হাজার হাজার টাকা অপচয় বন্ধ।</p>
        </div>
      </div>

      <div class="p-5 bg-amber-50/60 rounded-2xl border border-amber-200 flex gap-4 items-start">
        <div class="w-12 h-12 rounded-xl bg-amber-600 text-white flex items-center justify-center shrink-0 text-2xl shadow-sm">🧺</div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-gray-900">সহজে ধুয়ে ব্যবহার উপযোগী</h3>
          <p class="text-xs text-gray-600">বাসার সাধারণ কাপড়ের মতোই সহজে সাবান-পানিতে ধুয়ে রোদে শুকিয়ে নেওয়া যায়।</p>
        </div>
      </div>

      <div class="p-5 bg-purple-50/60 rounded-2xl border border-purple-200 flex gap-4 items-start">
        <div class="w-12 h-12 rounded-xl bg-purple-600 text-white flex items-center justify-center shrink-0 text-2xl shadow-sm">📏</div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-gray-900">ফ্রি সাইজ অ্যাডজাস্টেবল</h3>
          <p class="text-xs text-gray-600">বাটন স্ন্যাপ দিয়ে কোমর ও থাই ছোট-বড় করে ০ থেকে ৩ বছর পর্যন্ত মানানসই।</p>
        </div>
      </div>

      <div class="p-5 bg-rose-50/60 rounded-2xl border border-rose-200 flex gap-4 items-start">
        <div class="w-12 h-12 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0 text-2xl shadow-sm">🛡️</div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-gray-900"><?= $__ayanHost ? 'লিকেজ-রোধী ইলাস্টিক ফিটিং' : 'লিক-প্রুফ ইলাস্টিক ফিটিং' ?></h3>
          <p class="text-xs text-gray-600">নরম ইলাস্টিক গ্রিপ থাকায় সাইড দিয়ে লিক হওয়া প্রতিরোধ করে এবং বেবির উরুতে দাগ পড়ে না।</p>
        </div>
      </div>

      <div class="p-5 bg-teal-50/60 rounded-2xl border border-teal-200 flex gap-4 items-start">
        <div class="w-12 h-12 rounded-xl bg-teal-600 text-white flex items-center justify-center shrink-0 text-2xl shadow-sm">🌬️</div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-gray-900">সফট ও ব্রিদেবল</h3>
          <p class="text-xs text-gray-600">পর্যাপ্ত বাতাস চলাচল করায় দিন-রাত বেবি থাকে সবসময় শুকনো, আরামদায়ক ও হাসিখুশি।</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 4. HOTLINE & DIRECT CALL CTA -->
<section class="py-10 bg-gradient-to-r from-slate-900 via-gray-900 to-slate-900 text-white text-center">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-4">
    <div class="inline-flex items-center gap-2 text-yellow-400 text-sm font-bold animate-pulse">
      <i class="fa-solid fa-headset"></i> ২৪/৭ গ্রাহক সেবা ও সরাসরি অর্ডার
    </div>
    <h2 class="text-2xl sm:text-4xl font-extrabold leading-tight">
      অর্ডার করতে কোনো সমস্যা হলে সরাসরি কল করুন
    </h2>
    <div class="pt-2">
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="inline-flex items-center gap-3 bg-gradient-to-r from-amber-500 to-orange-500 text-gray-950 font-black text-xl sm:text-2xl px-8 sm:px-12 py-3.5 rounded-full shadow-2xl hover:scale-105 transition-all">
        <i class="fa-solid fa-phone-volume animate-bounce"></i> <?php echo $supportPhone; ?>
      </a>
    </div>
  </div>
</section>

<!-- 5. MOBILE STICKY FLOATING BOTTOM BAR -->
<div id="stickyBar" class="fixed bottom-2 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
  <div class="max-w-md mx-auto bg-white/95 backdrop-blur-md border border-gray-200 rounded-full shadow-2xl flex items-center justify-between px-4 py-2">
    <a href="#checkout" class="inline-flex items-center gap-1.5 bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-xs px-4 py-2 rounded-full font-bold shadow-md hover:scale-105 transition-transform">
      <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
    </a>
    <a href="tel:<?php echo $supportPhoneRaw; ?>" class="text-xs font-black text-gray-800 hover:text-emerald-600 inline-flex items-center gap-1">
      <i class="fa-solid fa-phone text-emerald-600"></i> <?php echo $supportPhone; ?>
    </a>
  </div>
</div>
