<?php
declare(strict_types=1);

/**
 * Zayan Intelligence Book Visual Specs, Curriculum & Offer Component
 * Strict line limit (< 300 lines, FAANG Modular Rule 3).
 *
 * @version 3.587.0
 */

$kitItems = [
    ['num' => '১', 'name' => '৫২ পাতার ইন্টেলিজেন্ট বুক', 'desc' => 'বাংলা, ইংরেজি, আরবি ও সাধারণ জ্ঞানের অডিও বুক', 'tag' => 'সিঙ্গেল ও কম্বো'],
    ['num' => '২', 'name' => '৮.৫ ইঞ্চি LCD ট্যাব', 'desc' => 'আঁকাআঁকি ও লেখার জন্য ব্যাটারি যুক্ত ড্রয়িং প্যাড', 'tag' => '🎁 কম্বোতে ফ্রি'],
    ['num' => '৩', 'name' => 'ম্যাজিক ওয়াটার বুক', 'desc' => 'পানিতে রং ফুটে ওঠে, শুকিয়ে গেলে আবার সাদা হয়', 'tag' => '🎁 কম্বোতে ফ্রি'],
    ['num' => '৪', 'name' => 'ম্যাজিক ওয়াটার পেন', 'desc' => 'শুধু সাধারণ পানি ভরে বারবার পেইন্টিং করার কলম', 'tag' => 'কম্বো স্পেশাল'],
    ['num' => '৫', 'name' => 'মুছে ফেলার মার্কার পেন', 'desc' => 'বইয়ের পাতায় লিখে মুছে বারবার প্র্যাকটিস করা যায়', 'tag' => 'সব প্যাকেজে'],
    ['num' => '৬', 'name' => 'USB ফাস্ট চার্জিং কেবল', 'desc' => 'যেকোনো মোবাইল চার্জার বা পাওয়ার ব্যাংকে চার্জ হয়', 'tag' => 'রিচার্জেবল'],
];

$curriculumPills = [
    ['icon' => '🇧🇩', 'name' => 'বাংলা বর্ণমালা ও ছড়া'],
    ['icon' => '🇬🇧', 'name' => 'English Phonics & Words'],
    ['icon' => '🇸🇦', 'name' => 'আরবি হরফ ও সহীহ দোয়া'],
    ['icon' => '🔢', 'name' => '১-১০ সংখ্যা ও নামতা'],
    ['icon' => '🦁', 'name' => 'পশুপাখি ও সাধারণ জ্ঞান'],
    ['icon' => '🎙️', 'name' => 'ভয়েস রেকর্ড ও রিপিট'],
];

$lifestyleMoments = [
    ['img' => 'intelligence_book_screen_addiction.webp', 'title' => 'খাবার টেবিলে মোবাইল ছাড়াই শান্তি', 'tag' => '📵 নো মোবাইল'],
    ['img' => 'intelligence_book_siblings.webp', 'title' => 'ভাই-বোনের একসাথে আনন্দময় পড়াশোনা', 'tag' => '👧👦 যৌথ আনন্দ'],
    ['img' => 'intelligence_book_dadi_bonding.webp', 'title' => 'দাদি-নানির স্নেহের স্পর্শে শিক্ষা', 'tag' => '👵👶 পারিবারিক বন্ধন'],
    ['img' => 'intelligence_book_arabic_learning.webp', 'title' => 'ছোটবেলা থেকেই সহীহ আরবি ও দোয়া', 'tag' => '🕌 ইসলামিক শিক্ষা'],
];
?>

<!-- 1. Why Parents Love It -->
<section class="py-12 md:py-16 bg-white relative overflow-hidden">
  <div class="container mx-auto px-4 max-w-6xl">
    <div class="text-center max-w-3xl mx-auto mb-10 reveal">
      <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-gradient-to-r from-amber-100 to-rose-100 text-amber-950 text-xs sm:text-sm font-black mb-3 border border-amber-200">
        <i class="fa-solid fa-wand-magic-sparkles text-amber-600"></i> সন্তানের ভবিষ্যৎ গড়ার আধুনিক সিদ্ধান্ত | Misty Rani Shop
      </span>
      <h2 class="text-3xl md:text-5xl font-black text-slate-900 font-heading leading-tight mb-3">
        আজকের মোবাইল, কালকের <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-purple-600">অশান্তির কারণ</span> না হয়ে যায়!
      </h2>
      <p class="text-slate-600 text-sm md:text-base">
        সন্তানের খেলনার পেছনে আমরা হাজার টাকা খরচ করি, কিন্তু মেধা বিকাশের সেরা জিনিসে নয় কেন?
      </p>
    </div>

    <!-- Curriculum Badges Strip -->
    <div class="flex flex-wrap items-center justify-center gap-2.5 max-w-4xl mx-auto mb-10">
      <?php foreach ($curriculumPills as $cp): ?>
        <span class="bg-indigo-50/80 hover:bg-indigo-100 text-indigo-900 border border-indigo-200 px-3.5 py-1.5 rounded-full text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
          <span><?php echo $cp['icon']; ?></span> <?php echo $cp['name']; ?>
        </span>
      <?php endforeach; ?>
    </div>

    <!-- 3 Benefit Feature Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
      <div class="pop-card p-6 rounded-3xl border border-slate-100 flex flex-col items-start gap-3 reveal">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-rose-500 to-red-600 text-white flex items-center justify-center text-xl shadow-lg shrink-0">
          <i class="fa-solid fa-mobile-screen-button"></i>
        </div>
        <div>
          <h3 class="text-lg font-black text-slate-900 mb-1.5 font-heading">মোবাইল আসক্তি চিরতরে দূর করে</h3>
          <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">বাচ্চাকে ব্যস্ত রাখার জন্য আর ফোন দিতে হবে না। সুর ও লাইটের জাদুতে বাচ্চা নিজে থেকেই বই নিয়ে মেতে থাকবে।</p>
        </div>
      </div>

      <div class="pop-card p-6 rounded-3xl border border-slate-100 flex flex-col items-start gap-3 reveal">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-600 to-purple-700 text-white flex items-center justify-center text-xl shadow-lg shrink-0">
          <i class="fa-solid fa-volume-high"></i>
        </div>
        <div>
          <h3 class="text-lg font-black text-slate-900 mb-1.5 font-heading">স্পর্শে কথা বলে, সঠিক উচ্চারণ শেখায়</h3>
          <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">যেকোনো শব্দ বা ছবিতে চাপ দিলেই মিষ্টি কণ্ঠে স্পষ্ট উচ্চারণ শোনায়। ফলে বাচ্চা শুরু থেকেই সঠিক উচ্চারণ শেখে।</p>
        </div>
      </div>

      <div class="pop-card p-6 rounded-3xl border border-slate-100 flex flex-col items-start gap-3 reveal">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-xl shadow-lg shrink-0">
          <i class="fa-solid fa-bolt"></i>
        </div>
        <div>
          <h3 class="text-lg font-black text-slate-900 mb-1.5 font-heading">১০০% রিচার্জেবল, নো ব্যাটারি খরচ</h3>
          <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">পেন্সিল ব্যাটারি কেনার কোনো বাড়তি ঝামেলা নেই। মোবাইলের মতোই সাধারণ USB চার্জার দিয়ে সহজে রিচার্জ করা যায়।</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 2. What's Inside The Kit (Unboxing Breakdown) -->
<section class="py-12 md:py-16 bg-slate-50/70 border-y border-indigo-100">
  <div class="container mx-auto px-4 max-w-6xl">
    <div class="text-center max-w-2xl mx-auto mb-10 reveal">
      <span class="inline-block bg-indigo-100 text-indigo-700 px-4 py-1 rounded-full text-xs font-bold mb-2">
        📦 আনবক্সিং ডিটেইলস
      </span>
      <h2 class="text-2xl sm:text-4xl font-black text-slate-900 font-heading">
        প্যাকেজে যা যা পাচ্ছেন (সিঙ্গেল বনাম কম্বো)
      </h2>
      <p class="text-slate-600 text-xs sm:text-sm mt-2">
        আপনার বাজেট ও পছন্দ অনুযায়ী শুধু সিঙ্গেল বই (৳৯৯০) অথবা ফুল গিফট কম্বো প্যাক (৳১২৯০) বেছে নিন।
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach ($kitItems as $item): ?>
        <div class="bg-white rounded-2xl p-5 border border-indigo-100 shadow-sm flex items-start gap-3.5 transition hover:shadow-md">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-purple-700 text-white flex items-center justify-center font-black text-lg shrink-0 shadow-sm">
            <?php echo $item['num']; ?>
          </div>
          <div class="flex-1">
            <div class="flex items-center justify-between gap-2 mb-1">
              <h4 class="text-sm font-extrabold text-slate-900"><?php echo $item['name']; ?></h4>
              <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 shrink-0">
                <?php echo $item['tag']; ?>
              </span>
            </div>
            <p class="text-slate-600 text-xs leading-relaxed"><?php echo $item['desc']; ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 3. Real Lifestyle Photo Gallery -->
<section class="py-12 md:py-16 bg-white relative">
  <div class="container mx-auto px-4 max-w-6xl">
    <div class="text-center max-w-2xl mx-auto mb-10 reveal">
      <span class="inline-block bg-rose-100 text-rose-700 px-4 py-1 rounded-full text-xs font-bold mb-2">
        ❤️ বাস্তব মুহূর্তের প্রতিচ্ছবি
      </span>
      <h2 class="text-2xl sm:text-4xl font-black text-slate-900 font-heading">
        ছোট্ট সোনামণির হাসিই আমাদের আসল আনন্দ
      </h2>
      <p class="text-slate-600 text-xs sm:text-sm mt-2">
        হাজারো পরিবারের ঘরে ঘরে ছড়িয়ে পড়েছে পড়াশোনার নতুন আনন্দ।
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <?php foreach ($lifestyleMoments as $lm): ?>
        <div class="bg-white rounded-2xl overflow-hidden border border-slate-100 shadow-md flex flex-col group">
          <div class="w-full aspect-[4/5] bg-slate-100 overflow-hidden relative">
            <img src="/../storage/uploads/media/<?php echo $lm['img']; ?>" alt="<?php echo $lm['title']; ?>" class="w-full h-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
            <span class="absolute bottom-2 left-2 bg-slate-900/85 backdrop-blur-xs text-white text-[10px] font-black px-2.5 py-0.5 rounded-full shadow-xs">
              <?php echo $lm['tag']; ?>
            </span>
          </div>
          <div class="p-3 text-center flex-1 flex flex-col justify-center">
            <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 leading-snug"><?php echo $lm['title']; ?></h4>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 4. Pricing Packages Showcase -->
<section class="py-12 md:py-18 bg-indigo-50/40 border-t border-indigo-100 relative">
  <div class="container mx-auto px-4 max-w-4xl">
    <div class="text-center max-w-2xl mx-auto mb-10 reveal">
      <span class="inline-block bg-amber-100 text-amber-900 px-4 py-1.5 rounded-full text-xs sm:text-sm font-black mb-3 animate-pulse border border-amber-300">
        🔥 সীমিত স্টক ধামাকা অফার | Misty Rani Shop
      </span>
      <h2 class="text-3xl md:text-5xl font-black text-slate-900 font-heading">
        💥 আপনার পছন্দের প্যাকেজটি বেছে নিন 💥
      </h2>
      <p class="text-slate-600 text-sm md:text-base mt-2">
        ডেলিভারি চার্জ: ঢাকার ভিতরে মাত্র <strong>৬০৳</strong> এবং ঢাকার বাহিরে মাত্র <strong>১০০৳</strong>!
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 md:gap-6">
      <!-- Package 1: Single Book (990 Tk) -->
      <div class="bg-white border-2 border-indigo-400 rounded-3xl p-6 sm:p-8 text-center shadow-lg relative flex flex-col justify-between reveal hover:border-indigo-600 transition">
        <span style="background: linear-gradient(135deg, #4F46E5 0%, #3730A3 100%); color: #FFFFFF;" class="absolute -top-3.5 right-6 text-white text-xs font-black px-3.5 py-1 rounded-full shadow-md uppercase tracking-wider">
          📘 সিঙ্গেল অফার
        </span>
        <div>
          <h3 class="text-xl font-black text-slate-800 font-heading mb-1">১টি Zayan ইন্টেলিজেন্স অডিও বুক</h3>
          <p class="text-indigo-700 font-bold text-xs sm:text-sm mb-4">শুধু ৫২ পেইজের অডিও বুক + চার্জার + মার্কার পেন</p>
          <div class="my-4">
            <span class="text-slate-400 line-through text-base font-bold">পূর্বমূল্য: ৳ ১,৪৫০</span>
            <div class="text-5xl font-black text-indigo-600 tracking-tight mt-1">৳ ৯৯০</div>
            <div class="text-xs font-bold text-indigo-700 mt-2 bg-indigo-50 py-1 px-3 rounded-full inline-block">
              ৪৬০৳ সাশ্রয়! + ডেলিভারি চার্জ
            </div>
          </div>
        </div>
        <a href="#checkout" onclick="selectBookPackage(0)" style="background: linear-gradient(135deg, #4F46E5 0%, #3730A3 100%); color: #FFFFFF;" class="mt-4 block w-full py-3.5 rounded-2xl text-white font-extrabold text-lg shadow-lg hover:opacity-95 transition text-center">
          👉 সিঙ্গেল অর্ডার করুন (৳৯৯০)
        </a>
      </div>

      <!-- Package 2: Full Combo Pack (1290 Tk) -->
      <div class="bg-white border-2 border-rose-500 rounded-3xl p-6 sm:p-8 text-center shadow-xl relative flex flex-col justify-between reveal hover:border-rose-600 transition">
        <span style="background: linear-gradient(135deg, #E11D48 0%, #BE123C 100%); color: #FFFFFF;" class="absolute -top-3.5 right-6 text-white text-xs font-black px-3.5 py-1 rounded-full shadow-md uppercase tracking-wider animate-pulse">
          🔥 মেগা কম্বো (সেরা সাশ্রয়)
        </span>
        <div>
          <h3 class="text-xl font-black text-slate-800 font-heading mb-1">Zayan ইন্টেলিজেন্স বুক ফুল কম্বো</h3>
          <p class="text-rose-700 font-bold text-xs sm:text-sm mb-4">বই + ৮.৫" LCD ট্যাব + ম্যাজিক ওয়াটার বুক</p>
          <div class="my-4">
            <span class="text-slate-400 line-through text-base font-bold">পূর্বমূল্য: ৳ ১,৮৫০</span>
            <div class="text-5xl font-black text-rose-600 tracking-tight mt-1">৳ ১,২৯০</div>
            <div class="text-xs font-bold text-rose-800 mt-2 bg-rose-50 py-1 px-3 rounded-full inline-block">
              ৫৬০৳ মেগা ছাড়! (২টি ফ্রি গিফট সহ)
            </div>
          </div>
        </div>
        <a href="#checkout" onclick="selectBookPackage(1)" style="background: linear-gradient(135deg, #E11D48 0%, #BE123C 100%); color: #FFFFFF;" class="mt-4 block w-full py-3.5 rounded-2xl text-white font-extrabold text-lg shadow-lg hover:opacity-95 transition text-center">
          👉 ফুল কম্বো অর্ডার করুন (৳১২৯০)
        </a>
      </div>
    </div>

    <!-- Customer Confidence Guarantee Box -->
    <div class="mt-8 p-6 sm:p-7 bg-gradient-to-br from-amber-50 to-orange-50 border-2 border-amber-200 rounded-3xl shadow-xs reveal">
      <div class="flex flex-col sm:flex-row items-center gap-4 text-center sm:text-left">
        <div class="w-14 h-14 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-2xl shrink-0 shadow-md">
          <i class="fa-solid fa-shield-halved"></i>
        </div>
        <div class="flex-1">
          <h3 class="text-lg font-black text-slate-900 font-heading mb-1.5">🛑 Misty Rani Shop থেকে শতভাগ নিশ্চিন্তে অর্ডার করুন!</h3>
          <p class="text-slate-700 text-xs sm:text-sm leading-relaxed">
            আমরা গ্রাহকের সন্তুষ্টিকে সর্বোচ্চ প্রাধান্য দেই। <strong>কোনো প্রকার অগ্রিম টাকা ছাড়াই</strong> ক্যাশ অন ডেলিভারিতে প্রোডাক্ট হাতে পেয়ে ডেলিভারি ম্যানের সামনে খুলে চেক করে টাকা পরিশোধ করবেন।
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
function selectBookPackage(idx) {
    const inputs = document.querySelectorAll('.package-radio-input');
    if (inputs && inputs[idx]) {
        inputs[idx].click();
    }
}
</script>
