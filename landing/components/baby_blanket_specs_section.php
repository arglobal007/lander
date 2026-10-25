<?php
declare(strict_types=1);

/**
 * China Baby Blanket Specifications, Color Variants & Pricing Component
 * Strict line limit (< 300 lines, FAANG Modular Rule 3).
 *
 * @version 3.583.0
 */

$featureList = [
    [
        'icon' => 'fa-shield-heart',
        'color' => 'bg-rose-500',
        'title' => '১০০% অরিজিনাল চায়না কোয়ালিটি',
        'desc' => 'প্রিমিয়াম সফট ফেদার ও ভেলভেট ফেব্রিক, বাচ্চার নরম সংবেদনশীল ত্বকে কোনো প্রকার র‍্যাশ বা এলার্জি হতে দেয় না।'
    ],
    [
        'icon' => 'fa-wind',
        'color' => 'bg-sky-500',
        'title' => 'শীত ও ঠান্ডা বাতাস থেকে পূর্ণ সুরক্ষা',
        'desc' => 'বাইরের কনকনে ঠান্ডা বাতাস ভেতরে ঢুকতে পারে না। বাচ্চার শরীরের স্বাভাবিক তাপমাত্রা ধরে রেখে দেয় মিষ্টি ও আরামদায়ক ঘুম।'
    ],
    [
        'icon' => 'fa-person-booth',
        'color' => 'bg-amber-500',
        'title' => 'কিউট বেয়ার ইয়ার হুড ডিজাইন',
        'desc' => 'মাথা, কান ও গলা একসাথে ঢেকে রাখে। আলাদা টুপি পরানোর ঝামেলা ছাড়াই সোনামণিকে দেখাবে এক টুকরো চাঁদের মতো কিউট।'
    ],
    [
        'icon' => 'fa-hands-holding-child',
        'color' => 'bg-emerald-500',
        'title' => 'বাচ্চা পা ছুড়ে ফেলে দিতে পারে না',
        'desc' => 'সাধারণ চাদর বা কম্বল বাচ্চা লাথি মেরে ফেলে দেয়। কিন্তু এই সোয়াডল ব্ল্যাঙ্কেটে বাচ্চা মায়ের কোলের মতো নিরাপদে মোড়ানো থাকে।'
    ],
    [
        'icon' => 'fa-baby',
        'color' => 'bg-indigo-500',
        'title' => '০ থেকে ১৮ মাস পর্যন্ত ব্যবহার উপযোগী',
        'desc' => 'নবজাতক থেকে শুরু করে দেড় বছর বয়স পর্যন্ত খুব সহজেই ঘরে, হাসপাতালে বা ভ্রমণের সময় ব্যবহার করা যায়।'
    ],
    [
        'icon' => 'fa-soap',
        'color' => 'bg-teal-500',
        'title' => 'সহজ ওয়াশ ও দীর্ঘস্থায়ী কোয়ালিটি',
        'desc' => 'হাতে বা ওয়াশিং মেশিনে সহজেই ধোয়া যায়। বারবার ওয়াশ করার পরেও রং ও নরম কোমলতা একদম নতুনের মতো অটুট থাকে।'
    ]
];

$colorVariants = [
    ['name' => 'মেরুন (Maroon)', 'img' => 'baby_blanket_merun.webp', 'tag' => 'টপ সেলিং'],
    ['name' => 'আকাশী নীল (Sky Blue)', 'img' => 'baby_blanket_blue.webp', 'tag' => 'কিউট কালার'],
    ['name' => 'বেবি পিংক (Baby Pink)', 'img' => 'baby_blanket_baby_pink.webp', 'tag' => 'বেস্ট চয়েস'],
    ['name' => 'চকলেট কফি (Coffee)', 'img' => 'baby_blanket_coffee_brown.webp', 'tag' => 'প্রিমিয়াম'],
    ['name' => 'মিন্ট পেস্ট (Paste Color)', 'img' => 'baby_blanket_paste.webp', 'tag' => 'ইউনিক শেড'],
    ['name' => 'সোনালি পিংক (Sonali Pink)', 'img' => 'baby_blanket_sonali_pink.webp', 'tag' => 'গর্জিয়াস'],
];
?>

<!-- 1. Why Choose Section -->
<section class="py-12 md:py-16 bg-white relative overflow-hidden">
  <div class="container mx-auto px-4 max-w-6xl">
    <div class="text-center max-w-3xl mx-auto mb-10 reveal">
      <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-rose-100 text-rose-800 text-xs sm:text-sm font-black mb-3">
        <i class="fa-solid fa-heart text-rose-600"></i> শীতের সেরা উপহার আপনার সোনামণির জন্য | Misty Rani Shop
      </span>
      <h2 class="text-3xl md:text-5xl font-black text-slate-900 font-heading leading-tight mb-3">
        কেন এই <span class="text-rose-600">চায়না বেবি ব্ল্যাংকেট</span> প্রতিটি মায়ের প্রথম পছন্দ?
      </h2>
      <p class="text-slate-600 text-sm md:text-base">
        শীতকালে বাচ্চার ঠান্ডা লাগা ও অসুস্থতা থেকে চিরতরে মুক্তি দিতে নিয়ে এলো ১০০% প্রিমিয়াম সেফটি ও আরামের নিশ্চয়তা।
      </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($featureList as $feat): ?>
        <div class="pop-card p-6 rounded-3xl border border-slate-100 flex flex-col items-start gap-3 reveal">
          <div class="w-12 h-12 rounded-2xl <?php echo $feat['color']; ?> text-white flex items-center justify-center text-xl shadow-lg shrink-0">
            <i class="fa-solid <?php echo $feat['icon']; ?>"></i>
          </div>
          <div>
            <h3 class="text-lg font-black text-slate-900 mb-1.5 font-heading"><?php echo $feat['title']; ?></h3>
            <p class="text-slate-600 text-xs sm:text-sm leading-relaxed"><?php echo $feat['desc']; ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 2. Rich Color Variant Showcase Section -->
<section class="py-12 md:py-16 bg-rose-50/50 border-y border-rose-100">
  <div class="container mx-auto px-4 max-w-6xl">
    <div class="text-center max-w-2xl mx-auto mb-10 reveal">
      <span class="inline-block bg-white text-rose-700 px-4 py-1 rounded-full text-xs font-bold shadow-xs mb-2 border border-rose-200">
        🎨 আকর্ষণীয় কালার কালেকশন
      </span>
      <h2 class="text-2xl sm:text-4xl font-black text-slate-900 font-heading">
        সোনামণির জন্য পছন্দের কালারটি বেছে নিন
      </h2>
      <p class="text-slate-600 text-xs sm:text-sm mt-2">
        প্রতিটি কালারই প্রিমিয়াম সফট শেরপা ফ্লিস। অর্ডারের সময় ঠিকানার সাথে আপনার পছন্দের কালার লিখে দিতে পারেন।
      </p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 sm:gap-4">
      <?php foreach ($colorVariants as $cv): ?>
        <div class="bg-white rounded-2xl p-2.5 sm:p-3 border border-rose-100 shadow-md flex flex-col items-center text-center transition hover:shadow-xl hover:-translate-y-1">
          <div class="w-full aspect-square rounded-xl overflow-hidden mb-2 bg-slate-50 relative group">
            <img src="/../storage/uploads/media/<?php echo $cv['img']; ?>" alt="<?php echo $cv['name']; ?>" class="w-full h-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
            <span class="absolute top-1.5 left-1.5 bg-rose-600/90 text-white text-[9px] font-black px-2 py-0.5 rounded-full">
              <?php echo $cv['tag']; ?>
            </span>
          </div>
          <span class="text-xs sm:text-sm font-extrabold text-slate-800 line-clamp-1"><?php echo $cv['name']; ?></span>
          <span class="text-[11px] text-rose-600 font-bold mt-0.5">৳৪০০</span>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Assurance Note -->
    <div class="mt-8 text-center text-xs sm:text-sm text-slate-600 bg-white p-4 rounded-2xl border border-rose-200/60 max-w-2xl mx-auto shadow-xs">
      <i class="fa-solid fa-circle-info text-rose-500 mr-1.5"></i>
      <strong>কালার কনফার্মেশন:</strong> অর্ডারের পর আমাদের কাস্টমার প্রতিনিধি কল করে আপনার পছন্দের কালার পুনরায় কনফার্ম করে নেবে।
    </div>
  </div>
</section>

<!-- 3. Pricing Packages Showcase -->
<section class="py-12 md:py-18 bg-white relative">
  <div class="container mx-auto px-4 max-w-4xl">
    <div class="text-center max-w-2xl mx-auto mb-10 reveal">
      <span class="inline-block bg-rose-100 text-rose-700 px-4 py-1.5 rounded-full text-xs sm:text-sm font-black mb-3 animate-pulse">
        🔥 সীমিত সময়ের জন্য ধামাকা অফার | Misty Rani Shop
      </span>
      <h2 class="text-3xl md:text-5xl font-black text-slate-900 font-heading">
        💥 আজকের বিশেষ ধামাকা প্রাইস 💥
      </h2>
      <p class="text-slate-600 text-sm md:text-base mt-2">
        ডেলিভারি চার্জ: ঢাকার ভিতরে মাত্র <strong>৬০৳</strong> এবং ঢাকার বাহিরে মাত্র <strong>১০০৳</strong>!
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 md:gap-6">
      <!-- Package 1: 1 Piece -->
      <div class="bg-white border-2 border-emerald-500 rounded-3xl p-6 sm:p-8 text-center shadow-lg relative flex flex-col justify-between reveal">
        <span style="background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #FFFFFF;" class="absolute -top-3.5 right-6 text-white text-xs font-black px-3.5 py-1 rounded-full shadow-md uppercase tracking-wider">
          🔥 ১ পিস অফার
        </span>
        <div>
          <h3 class="text-xl font-black text-slate-800 font-heading mb-1">১ পিস চায়না বেবি ব্ল্যাংকেট</h3>
          <p class="text-emerald-700 font-bold text-xs sm:text-sm mb-4">০-১৮ মাস বয়সের শিশুদের জন্য পারফেক্ট</p>
          <div class="my-4">
            <span class="text-slate-400 line-through text-base font-bold">পূর্বমূল্য: ৳ ৬৯০</span>
            <div class="text-5xl font-black text-rose-600 tracking-tight mt-1">৳ ৪০০</div>
            <div class="text-xs font-bold text-emerald-700 mt-2 bg-emerald-50 py-1 px-3 rounded-full inline-block">
              ২৯০৳ বিশাল ছাড়! + ডেলিভারি চার্জ
            </div>
          </div>
        </div>
        <a href="#checkout" onclick="selectBlanketPackage(0)" style="background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #FFFFFF;" class="mt-4 block w-full py-3.5 rounded-2xl text-white font-extrabold text-lg shadow-lg hover:opacity-95 transition text-center">
          👉 অর্ডার করুন (৳৪০০)
        </a>
      </div>

      <!-- Package 2: 2 Pieces Combo -->
      <div class="bg-white border-2 border-rose-600 rounded-3xl p-6 sm:p-8 text-center shadow-lg relative flex flex-col justify-between reveal">
        <span style="background: linear-gradient(135deg, #E11D48 0%, #BE123C 100%); color: #FFFFFF;" class="absolute -top-3.5 right-6 text-white text-xs font-black px-3.5 py-1 rounded-full shadow-md uppercase tracking-wider">
          ✨ মেগা সেভার কম্বো
        </span>
        <div>
          <h3 class="text-xl font-black text-slate-800 font-heading mb-1">২ পিস চায়না বেবি ব্ল্যাংকেট</h3>
          <p class="text-rose-700 font-bold text-xs sm:text-sm mb-4">একটি ব্যবহারের জন্য ও একটি ওয়াশের জন্য</p>
          <div class="my-4">
            <span class="text-slate-400 line-through text-base font-bold">পূর্বমূল্য: ৳ ১,৩৮০</span>
            <div class="text-5xl font-black text-rose-600 tracking-tight mt-1">৳ ৬৯০</div>
            <div class="text-xs font-bold text-rose-800 mt-2 bg-rose-50 py-1 px-3 rounded-full inline-block">
              বিশাল ৬৯০৳ সাশ্রয়! + ডেলিভারি চার্জ
            </div>
          </div>
        </div>
        <a href="#checkout" onclick="selectBlanketPackage(1)" style="background: linear-gradient(135deg, #E11D48 0%, #BE123C 100%); color: #FFFFFF;" class="mt-4 block w-full py-3.5 rounded-2xl text-white font-extrabold text-lg shadow-lg hover:opacity-95 transition text-center">
          👉 কম্বো অর্ডার করুন (৳৬৯০)
        </a>
      </div>
    </div>

    <!-- Customer Confidence Guarantee Box -->
    <div class="mt-8 p-6 sm:p-7 bg-gradient-to-br from-amber-50 to-orange-50 border-2 border-amber-200 rounded-3xl shadow-xs reveal">
      <div class="flex flex-col sm:flex-row items-center gap-4 text-center sm:text-left">
        <div class="w-14 h-14 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-2xl shrink-0 shadow-md">
          <i class="fa-solid fa-hand-holding-hand"></i>
        </div>
        <div class="flex-1">
          <h3 class="text-lg font-black text-slate-900 font-heading mb-1.5">🛑 Misty Rani Shop থেকে শতভাগ নিশ্চিন্তে অর্ডার করুন!</h3>
          <p class="text-slate-700 text-xs sm:text-sm leading-relaxed">
            আমরা গ্রাহকের সন্তুষ্টিকে সর্বোচ্চ প্রাধান্য দেই। <strong>কোনো প্রকার অগ্রিম টাকা ছাড়াই</strong> ক্যাশ অন ডেলিভারিতে প্রোডাক্ট হাতে পেয়ে ডেলিভারি ম্যানের সামনে চেক করে টাকা পরিশোধ করবেন।
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
function selectBlanketPackage(idx) {
    const inputs = document.querySelectorAll('.package-radio-input');
    if (inputs && inputs[idx]) {
        inputs[idx].click();
    }
}
</script>