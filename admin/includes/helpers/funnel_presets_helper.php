<?php
declare(strict_types=1);

/**
 * Built-in High-Converting Mobile Sales Funnel Section Presets
 * Optimized for 390px Mobile Phone Frame & Instant 1-Click Insertion
 */

if (!function_exists('lander_get_builtin_funnel_presets')) {
    /**
     * Return ready-to-use Bengali sales funnel section templates.
     *
     * @return array<int, array<string, mixed>>
     */
    function lander_get_builtin_funnel_presets(): array
    {
        return [
            [
                'id' => 'preset-hero',
                'name' => '🔥 ১. হাই-কনভার্টিং হিরো অফার ব্যানার',
                'category' => 'Funnel Presets',
                'created_at' => 'Built-in Ready',
                'html_code' => <<<'HTML'
<section class="py-8 px-4 bg-gradient-to-b from-slate-900 via-slate-800 to-slate-900 text-white text-center">
  <div class="max-w-xl mx-auto space-y-4">
    <span class="inline-block px-4 py-1 rounded-full bg-rose-600 text-white text-xs sm:text-sm font-bold tracking-wide animate-pulse shadow-lg">
      🎁 সীমিত সময়ের ধামাকা ডিসকাউন্ট অফার!
    </span>
    <h1 class="text-2xl sm:text-4xl font-extrabold leading-snug text-white">
      আপনার সোনামণির ও পরিবারের জন্য ১০০% প্রিমিয়াম কোয়ালিটি প্রোডাক্ট
    </h1>
    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
      ১ টাকাও অগ্রিম দিতে হবে না! প্রোডাক্ট হাতে পেয়ে, দেখে-বুঝে ডেলিভারি ম্যানের কাছে টাকা পরিশোধ করুন।
    </p>
    <div class="pt-2">
      <a href="#checkout" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-8 py-4 rounded-2xl bg-gradient-to-r from-rose-600 to-orange-500 hover:from-rose-500 hover:to-orange-400 text-white font-extrabold text-lg shadow-xl transition transform active:scale-95">
        <i class="fa-solid fa-cart-shopping"></i> অর্ডার করতে এখানে ক্লিক করুন
      </a>
    </div>
  </div>
</section>
HTML
            ],
            [
                'id' => 'preset-benefits',
                'name' => '✅ ২. কেন আমাদের থেকে কিনবেন? (Benefits)',
                'category' => 'Funnel Presets',
                'created_at' => 'Built-in Ready',
                'html_code' => <<<'HTML'
<section class="py-8 px-4 bg-white">
  <div class="max-w-xl mx-auto space-y-5">
    <div class="text-center space-y-1">
      <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">প্রিমিয়াম কোয়ালিটি</span>
      <h2 class="text-xl sm:text-2xl font-bold text-slate-900">কেন এই প্রোডাক্টটি আপনার জন্য সেরা?</h2>
    </div>
    <div class="grid grid-cols-1 gap-3">
      <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200">
        <span class="flex-shrink-0 w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs mt-0.5"><i class="fa-solid fa-check"></i></span>
        <div>
          <h3 class="font-bold text-slate-900 text-sm sm:text-base">১০০% অরিজিনাল ও পরীক্ষিত ফেব্রিক/মেটেরিয়াল</h3>
          <p class="text-xs text-slate-600 mt-0.5">দীর্ঘদিন ব্যবহারেও নষ্ট বা রঙ ফ্যাকাশে হবে না।</p>
        </div>
      </div>
      <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200">
        <span class="flex-shrink-0 w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs mt-0.5"><i class="fa-solid fa-check"></i></span>
        <div>
          <h3 class="font-bold text-slate-900 text-sm sm:text-base">সারা বাংলাদেশে দ্রুত হোম ডেলিভারি</h3>
          <p class="text-xs text-slate-600 mt-0.5">ঘরে বসেই ২৪-৭২ ঘণ্টার মধ্যে পার্সেল হাতে পাবেন।</p>
        </div>
      </div>
      <div class="flex items-start gap-3 p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200">
        <span class="flex-shrink-0 w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs mt-0.5"><i class="fa-solid fa-check"></i></span>
        <div>
          <h3 class="font-bold text-slate-900 text-sm sm:text-base">সম্পূর্ণ ক্যাশ অন ডেলিভারি সুবিধা</h3>
          <p class="text-xs text-slate-600 mt-0.5">পণ্য হাতে পেয়ে চেক করে পেমেন্ট করার শতভাগ নিশ্চয়তা।</p>
        </div>
      </div>
    </div>
  </div>
</section>
HTML
            ],
            [
                'id' => 'preset-pricing',
                'name' => '⏳ ৩. স্পেশাল ডিসকাউন্ট ও প্রাইস বক্স',
                'category' => 'Funnel Presets',
                'created_at' => 'Built-in Ready',
                'html_code' => <<<'HTML'
<section class="py-8 px-4 bg-rose-50/60">
  <div class="max-w-md mx-auto bg-white rounded-3xl border-2 border-rose-500 p-6 text-center shadow-xl space-y-4">
    <span class="inline-block px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-bold">
      🔥 আজকের বিশেষ ছাড়!
    </span>
    <div class="space-y-1">
      <p class="text-base text-slate-500 font-medium">রেগুলার মূল্য: <del class="text-rose-500 font-bold">৳১,২৫০ টাকা</del></p>
      <p class="text-3xl sm:text-4xl font-extrabold text-emerald-600">অফার মূল্য: ৳৮৫০ টাকা</p>
    </div>
    <p class="text-xs sm:text-sm text-slate-600 bg-slate-100 py-2 px-3 rounded-xl font-medium">
      ⚡ স্টক সীমিত! অফারটি শেষ হওয়ার আগেই অর্ডার কনফার্ম করুন।
    </p>
    <a href="#checkout" class="block w-full py-3.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-base shadow-lg transition">
      এখনই অর্ডার করুন <i class="fa-solid fa-arrow-down ml-1"></i>
    </a>
  </div>
</section>
HTML
            ],
            [
                'id' => 'preset-reviews',
                'name' => '⭐ ৪. গ্রাহকদের রিভিউ ও ট্রাস্ট ব্যাজ',
                'category' => 'Funnel Presets',
                'created_at' => 'Built-in Ready',
                'html_code' => <<<'HTML'
<section class="py-8 px-4 bg-slate-50">
  <div class="max-w-xl mx-auto space-y-4">
    <div class="text-center">
      <div class="text-amber-400 text-lg mb-1">
        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
      </div>
      <h2 class="text-xl font-bold text-slate-900">আমাদের সম্মানিত কাস্টমারদের মতামত</h2>
    </div>
    <div class="grid grid-cols-1 gap-3">
      <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-2">
        <div class="flex items-center justify-between">
          <span class="font-bold text-slate-800 text-sm">সাদিয়া ইসলাম (ঢাকা)</span>
          <span class="text-xs bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-semibold">Verified Buyer</span>
        </div>
        <p class="text-xs sm:text-sm text-slate-600">"আলহামদুলিল্লাহ, ছবির চেয়েও বাস্তবে প্রোডাক্টের কোয়ালিটি অনেক বেশি ভালো। ডেলিভারিও খুব দ্রুত পেয়েছি।"</p>
      </div>
      <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-2">
        <div class="flex items-center justify-between">
          <span class="font-bold text-slate-800 text-sm">মাহমুদুল হাসান (চট্টগ্রাম)</span>
          <span class="text-xs bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-semibold">Verified Buyer</span>
        </div>
        <p class="text-xs sm:text-sm text-slate-600">"হাতে পেয়ে চেক করে টাকা দিয়েছি। এই দামে এত সুন্দর জিনিস সত্যিই অসাধারণ। ধন্যবাদ।"</p>
      </div>
    </div>
  </div>
</section>
HTML
            ],
            [
                'id' => 'preset-faq',
                'name' => '❓ ৫. সাধারণ জিজ্ঞাসা (FAQ Accordion)',
                'category' => 'Funnel Presets',
                'created_at' => 'Built-in Ready',
                'html_code' => <<<'HTML'
<section class="py-8 px-4 bg-white">
  <div class="max-w-xl mx-auto space-y-4">
    <h2 class="text-xl font-bold text-center text-slate-900">সাধারণ কিছু প্রশ্নের উত্তর (FAQ)</h2>
    <div class="space-y-2.5 text-sm">
      <details class="group bg-slate-50 rounded-2xl border border-slate-200 p-4" open>
        <summary class="font-bold text-slate-800 cursor-pointer flex justify-between items-center">
          <span>অর্ডার করার পর কতদিনে ডেলিভারি পাবো?</span>
          <i class="fa-solid fa-chevron-down text-xs text-slate-400 group-open:rotate-180 transition"></i>
        </summary>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">ঢাকার ভেতরে ২৪-৪৮ ঘণ্টা এবং ঢাকার বাইরে ২-৩ কার্যদিবসের মধ্যে হোম ডেলিভারি পাবেন।</p>
      </details>
      <details class="group bg-slate-50 rounded-2xl border border-slate-200 p-4">
        <summary class="font-bold text-slate-800 cursor-pointer flex justify-between items-center">
          <span>অগ্রিম কি কোনো টাকা দিতে হবে?</span>
          <i class="fa-solid fa-chevron-down text-xs text-slate-400 group-open:rotate-180 transition"></i>
        </summary>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">না, ১ টাকাও অগ্রিম দিতে হবে না। পণ্য হাতে পেয়ে দেখে ডেলিভারি ম্যানের কাছে মূল্য পরিশোধ করবেন।</p>
      </details>
    </div>
  </div>
</section>
HTML
            ],
            [
                'id' => 'preset-checkout',
                'name' => '🛒 ৬. অটো চেকআউট অর্ডার ফর্ম (Auto Checkout)',
                'category' => 'Funnel Presets',
                'created_at' => 'Built-in Ready',
                'html_code' => <<<'HTML'
<section id="checkout" class="scroll-mt-6">
<?php
require_once __DIR__ . '/../includes/landing_checkout_helper.php';
baby_katha_render_landing_checkout(__FILE__);
?>
</section>
HTML
            ],
        ];
    }
}
