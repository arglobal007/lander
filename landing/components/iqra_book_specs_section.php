<?php
declare(strict_types=1);

/**
 * Iqra Intelligence Book Specs & Story Steps Component
 * Authentic Misty Rani Shop Diaper High-Converting Style
 * Strictly Rule 3 Compliant (< 300 lines limit).
 *
 * @version 3.599.0
 */

$kitBadges = [
    ['icon' => '📘', 'name' => 'ইন্টেলিজেন্স বুক (৩২/৬৪ পৃষ্ঠা)'],
    ['icon' => '📱', 'name' => '৮.৫" LCD রাইটিং ট্যাব'],
    ['icon' => '🎨', 'name' => 'ম্যাজিক ওয়াটার বুক'],
    ['icon' => '🖌️', 'name' => 'ম্যাজিক ওয়াটার পেন'],
    ['icon' => '✏️', 'name' => 'ইরেজেবল মার্কার পেন'],
    ['icon' => '🔌', 'name' => 'USB চার্জিং কেবল'],
    ['icon' => '🖊️', 'name' => 'ম্যাগনেটিক ড্রয়িং পেন'],
    ['icon' => '🃏', 'name' => '২৫টি ফ্লাশ কার্ড (৫০ বিষয়)'],
];
?>

<!-- 1. All-Inclusive 8-Kit Badge Ribbon (Diaper Style) -->
<section class="py-10 bg-white border-b border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-6">
      <span class="inline-block text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3.5 py-1 rounded-full mb-2">
        🎁 প্রতিটি সেটে ৮টি আকর্ষণীয় গিফট
      </span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 mb-2">
        প্যাকেজে সম্পূর্ণ যা যা পাচ্ছেন
      </h2>
      <p class="text-gray-600 font-anek text-sm sm:text-base">
        প্রতিটি কম্বো সেটের সাথে সোনামণির জন্য থাকছে আকর্ষণীয় ৮টি আইটেমের ফুল সেট
      </p>
    </div>
    
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 max-w-3xl mx-auto text-center text-xs sm:text-sm font-semibold">
      <?php foreach ($kitBadges as $kb): ?>
        <div class="p-3 bg-[#fefcf7] hover:bg-white border border-amber-100 rounded-2xl flex items-center justify-center gap-2 shadow-2xs hover:shadow-sm transition">
          <span class="text-xl shrink-0"><?php echo $kb['icon']; ?></span>
          <span class="font-bold text-gray-800"><?php echo $kb['name']; ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- STEP 1: Screen Addiction (Diaper Story Step Style) -->
<section class="py-12 bg-[#fefcf7] border-b border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
      <div class="rounded-3xl overflow-hidden shadow-xl border border-amber-100 bg-white p-2">
        <img src="/storage/uploads/media/intelligence_book_screen_addiction.webp" alt="খাবার টেবিলে মোবাইল ছাড়াই শান্তি" class="w-full h-auto object-cover rounded-2xl aspect-[4/3]" loading="lazy">
      </div>
      <div class="space-y-4">
        <span class="inline-block bg-red-100 text-red-800 border border-red-200 px-3.5 py-1 rounded-full text-xs font-bold">
          📵 নো মোবাইল হ্যাবিট
        </span>
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 leading-tight">
          খাবার টেবিলে মোবাইল কান্না? <br/>
          <span class="text-green-600">আর নয় কোনো দুশ্চিন্তা!</span>
        </h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base leading-relaxed">
          বাচ্চাকে শান্ত রাখতে আর ক্ষতিকর মোবাইল দিতে হবে না। সুর, আলো ও মিষ্টি কণ্ঠের ইকরা অডিও বুক বাচ্চার মনোযোগ আটকে রাখে—ফলে কোনো বায়না ছাড়াই খাবার খাওয়া শেষ হবে হাসিমুখে।
        </p>
        <div class="space-y-2.5 font-anek text-sm sm:text-base">
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">১০০% ব্লু-লাইট মুক্ত:</strong> চোখের কোনো ক্ষতি নেই</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">মিষ্টি ছড়া ও সুর:</strong> নিজে থেকেই শুনতে ভালোবাসে</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">প্যারেন্টিং সঙ্গী:</strong> খাবার টেবিলে ও ঘুমের আগে পরম বন্ধু</div>
        </div>
        <div class="pt-2">
          <a href="#checkout" onclick="selectIqraPackage(0)" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold text-sm sm:text-base px-7 py-3 rounded-2xl shadow-lg hover:scale-103 transition-transform duration-300">
            <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- খন্ড ১: ৩২ পৃষ্ঠা অফার ব্লক (Exact Diaper Offer Card Style) -->
<section class="py-8 bg-transparent">
  <div class="max-w-3xl mx-auto px-4">
    <div class="bg-white rounded-3xl shadow-xl p-6 sm:p-8 text-center border-2 border-emerald-100 hover:border-green-400 hover:shadow-2xl transition-all duration-300 relative">
      <div class="inline-block bg-orange-100 text-orange-800 px-4 py-1.5 rounded-full font-bold text-xs sm:text-sm mb-4 shadow-xs">
        ⭐ বেস্ট ভ্যালু অফার
      </div>
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 mb-2">
        ৩২ পৃষ্ঠা কম্বো মাত্র <span class="text-green-600 animate-pulse">৯৯৯ টাকা</span>
      </h2>
      <p class="text-gray-400 text-base sm:text-lg line-through mb-1">পূর্বের মূল্য ১৪৫০ টাকা</p>
      <p class="text-emerald-700 font-bold text-sm sm:text-base mb-4 font-anek">❤️ ডেলিভারি চার্জ: ঢাকা ৬০৳ | বাইরে ১০০৳ | ১০০% ক্যাশ অন ডেলিভারি</p>

      <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mb-5 font-anek text-xs sm:text-sm">
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold border border-green-200">বুক + ৮.৫" LCD ট্যাব</span>
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold border border-green-200">ম্যাজিক খাতা ও পেন</span>
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold border border-green-200">২৫টি ফ্লাশ কার্ড</span>
      </div>

      <div class="mb-4">
        <a href="#checkout" onclick="selectIqraPackage(0)" class="inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold text-lg sm:text-xl px-8 sm:px-12 py-3.5 sm:py-4 rounded-2xl shadow-lg hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping"></i> ৩২ পৃষ্ঠা কম্বো অর্ডার করুন (৯৯৯৳)
        </a>
      </div>

      <p class="text-gray-600 text-xs sm:text-sm font-anek">
        অর্ডার বা তথ্যের জন্য কল করুন: 
        <a href="tel:01836291136" class="text-green-600 font-bold hover:underline">01836-291136</a>
      </p>
    </div>
  </div>
</section>

<!-- STEP 2: Talking Book Phonics & Arabic (Diaper Step Style) -->
<section class="py-12 bg-white border-b border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
      <div class="space-y-4 order-2 md:order-1">
        <span class="inline-block bg-blue-100 text-blue-800 border border-blue-200 px-3.5 py-1 rounded-full text-xs font-bold">
          🕌 সহীহ উচ্চারণ ও ইসলামিক শিক্ষা
        </span>
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 leading-tight">
          আঙুল ছোঁয়ালেই মিষ্টি সুরে <br/>
          <span class="text-green-600">কথা বলে ওঠে প্রতিটি পাতা!</span>
        </h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base leading-relaxed">
          যেকোনো অক্ষর বা ছবিতে চাপ দিলেই স্পষ্ট ও শুদ্ধ উচ্চারণে কথা বলে। বাচ্চা নিজে নিজে শুনে দ্রুত স্পষ্ট কথা বলতে শেখে এবং ভাষা ও পড়ার প্রতি আগ্রহ দ্বিগুণ হয়ে যায়।
        </p>
        <div class="space-y-2.5 font-anek text-sm sm:text-base">
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> 🇸🇦 <strong class="text-gray-800">সহীহ আরবি:</strong> কালিমাহ, হরফ ও জরুরি দোয়া</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> 🇧🇩 <strong class="text-gray-800">বাংলা ও গণিত:</strong> বর্ণমালা, নামতা ও মজার ছড়া</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> 🇬🇧 <strong class="text-gray-800">English Phonics:</strong> Alphabet ও শব্দভাণ্ডার</div>
        </div>
        <div class="pt-2">
          <a href="#checkout" onclick="selectIqraPackage(1)" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold text-sm sm:text-base px-7 py-3 rounded-2xl shadow-lg hover:scale-103 transition-transform duration-300">
            <i class="fa-solid fa-bag-shopping"></i> সোনামণির জন্য অর্ডার করুন
          </a>
        </div>
      </div>
      <div class="rounded-3xl overflow-hidden shadow-xl border border-gray-200 bg-white p-2 order-1 md:order-2">
        <img src="/storage/uploads/media/intelligence_book_arabic_learning.webp" alt="সহীহ আরবি ও দোয়া শিক্ষা" class="w-full h-auto object-cover rounded-2xl aspect-[4/3]" loading="lazy">
      </div>
    </div>
  </div>
</section>

<!-- STEP 3: Siblings Play & LCD Tab (Diaper Step Style) -->
<section class="py-12 bg-[#fefcf7] border-b border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
      <div class="rounded-3xl overflow-hidden shadow-xl border border-amber-100 bg-white p-2">
        <img src="/storage/uploads/media/intelligence_book_siblings.webp" alt="ভাই-বোনের একসাথে পড়াশোনা" class="w-full h-auto object-cover rounded-2xl aspect-[4/3]" loading="lazy">
      </div>
      <div class="space-y-4">
        <span class="inline-block bg-amber-100 text-amber-800 border border-amber-200 px-3.5 py-1 rounded-full text-xs font-bold">
          👧👦 যৌথ আনন্দ ও নো মারামারি
        </span>
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 leading-tight">
          একই প্যাকেজে ফুল সেট — <br/>
          <span class="text-green-600">দুই সন্তান মেতে থাকবে খেলায়!</span>
        </h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base leading-relaxed">
          একজন যখন অডিও বুক নিয়ে পড়বে, অন্যজন তখন ৮.৫" LCD ট্যাবে ড্রয়িং করবে কিংবা ম্যাজিক ওয়াটার বুকে পানি দিয়ে ছবি আঁকবে। ঘরে কোনো কান্নাকাটি বা মারামারি হবে না।
        </p>
        <div class="space-y-2.5 font-anek text-sm sm:text-base">
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">৮.৫" LCD ট্যাব:</strong> লিখে ১ ক্লিকে মুছে নতুন ড্রয়িং</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">ম্যাজিক খাতা:</strong> পানিতে ছবি ভাসে, শুকিয়ে গেলে সাদা</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">২৫টি ফ্লাশ কার্ড:</strong> ৫০টি বাস্তব বিষয় সহজে চেনা</div>
        </div>
        <div class="pt-2">
          <a href="#checkout" onclick="selectIqraPackage(1)" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold text-sm sm:text-base px-7 py-3 rounded-2xl shadow-lg hover:scale-103 transition-transform duration-300">
            <i class="fa-solid fa-bag-shopping"></i> ফুল কম্বো সেট অর্ডার করুন
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- খন্ড ২: ৬৪ পৃষ্ঠা মেগা কম্বো অফার ব্লক (Exact Diaper Offer Card Style) -->
<section class="py-8 bg-transparent">
  <div class="max-w-3xl mx-auto px-4">
    <div class="bg-white rounded-3xl shadow-xl p-6 sm:p-8 text-center border-2 border-green-500 hover:border-green-600 hover:shadow-2xl transition-all duration-300 relative ring-4 ring-green-500/10">
      <div class="inline-block bg-orange-500 text-white px-4 py-1.5 rounded-full font-bold text-xs sm:text-sm mb-4 shadow-xs animate-pulse">
        👑 মেগা সেভিংস অফার (সবচেয়ে জনপ্রিয়)
      </div>
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 mb-2">
        ৬৪ পৃষ্ঠা মেগা কম্বো मात्र <span class="text-green-600 animate-pulse">১,১৯৯ টাকা</span>
      </h2>
      <p class="text-gray-400 text-base sm:text-lg line-through mb-1">পূর্বের মূল্য ১৭৫০ টাকা</p>
      <p class="text-emerald-700 font-bold text-sm sm:text-base mb-4 font-anek">❤️ ডেলিভারি চার্জ: ঢাকা ৬০৳ | বাইরে ১০০৳ | ১০০% ক্যাশ অন ডেলিভারি</p>

      <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mb-5 font-anek text-xs sm:text-sm">
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold border border-green-200">৬৪ পাতার ডাবল বুক</span>
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold border border-green-200">৮.৫" LCD ট্যাব</span>
        <span class="px-4 py-1 rounded-full bg-green-50 text-green-700 font-semibold border border-green-200">৮টি কিটের ফুল প্যাকেজ</span>
      </div>

      <div class="mb-4">
        <a href="#checkout" onclick="selectIqraPackage(1)" class="inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold text-lg sm:text-xl px-8 sm:px-12 py-3.5 sm:py-4 rounded-2xl shadow-xl hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping"></i> ৬৪ পৃষ্ঠা মেগা কম্বো অর্ডার করুন (১১৯৯৳)
        </a>
      </div>

      <p class="text-gray-600 text-xs sm:text-sm font-anek">
        অর্ডার বা তথ্যের জন্য কল করুন: 
        <a href="tel:01836291136" class="text-green-600 font-bold hover:underline">01836-291136</a>
      </p>
    </div>
  </div>
</section>

<!-- STEP 4: Rechargeable Tech & Durability -->
<section class="py-12 bg-white border-b border-gray-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
      <div class="space-y-4 order-2 md:order-1">
        <span class="inline-block bg-green-100 text-green-800 border border-green-200 px-3.5 py-1 rounded-full text-xs font-bold">
          ⚡ ১০০% USB রিচার্জেবল
        </span>
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 leading-tight">
          বারবার ব্যাটারি কেনার ঝামেলা নেই, <br/>
          <span class="text-green-600">১ চার্জেই চলবে দিনভর!</span>
        </h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base leading-relaxed">
          সাধারণ মোবাইল চার্জার বা পাওয়ার ব্যাংক দিয়ে ইউএসবি কেবল লাগিয়ে সহজেই দ্রুত চার্জ করা যায়। ওয়াটার-রেজিস্ট্যান্ট কোটিং থাকায় সহজে নষ্ট হয় না বা ছেঁড়ে না।
        </p>
        <div class="space-y-2.5 font-anek text-sm sm:text-base">
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">জিরো ব্যাটারি খরচ:</strong> কোনো ব্যাটারি কেনার ঝামেলা নেই</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">পারিবারিক বন্ধন:</strong> দাদা-দাদি ও মা-বাবার সাথে আন্তরিক মুহূর্ত</div>
          <div class="flex items-center gap-3"><span class="w-7 h-7 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-sm"><i class="fa-solid fa-check"></i></span> <strong class="text-gray-800">ভ্রমণ উপযোগী:</strong> বেড়াতে যাওয়ার সময় সাথে নেওয়ার পারফেক্ট সাইজ</div>
        </div>
      </div>
      <div class="rounded-3xl overflow-hidden shadow-xl border border-gray-200 bg-white p-2 order-1 md:order-2">
        <img src="/storage/uploads/media/intelligence_book_dadi_bonding.webp" alt="পারিবারিক বন্ধন ও রিচার্জেবল" class="w-full h-auto object-cover rounded-2xl aspect-[4/3]" loading="lazy">
      </div>
    </div>
  </div>
</section>
