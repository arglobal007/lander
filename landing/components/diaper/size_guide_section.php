<?php
/**
 * Diaper Landing: Visual Baby Size Guide Component
 * Helps parents accurately choose size according to baby weight and age
 */
$__ayanHost = in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['ayanbrand.com', 'www.ayanbrand.com'], true);
$sizes = [
    [
        'size' => 'S সাইজ',
        'weight' => '০ – ৪ কেজি',
        'age' => '০ থেকে ৪ মাস',
        'badge' => 'নবজাতক সোনামণি',
        'color' => 'from-sky-500 to-blue-600',
        'bg' => 'bg-sky-50 border-sky-200'
    ],
    [
        'size' => 'M সাইজ',
        'weight' => '৪ – ৮ কেজি',
        'age' => '৪ থেকে ১২ মাস',
        'badge' => 'ছোট সোনামণি',
        'color' => 'from-blue-500 to-indigo-600',
        'bg' => 'bg-blue-50 border-blue-200'
    ],
    [
        'size' => 'L সাইজ',
        'weight' => '৮ – ১২ কেজি',
        'age' => '১ থেকে ২ বছর',
        'badge' => 'সবচেয়ে জনপ্রিয়',
        'color' => 'from-emerald-500 to-green-600',
        'bg' => 'bg-emerald-50 border-emerald-300 ring-2 ring-emerald-400/40'
    ],
    [
        'size' => 'XL সাইজ',
        'weight' => '১২ – ১৬ কেজি',
        'age' => '২ থেকে ৩+ বছর',
        'badge' => 'কিউট সোনামণি',
        'color' => 'from-amber-500 to-orange-600',
        'bg' => 'bg-amber-50 border-amber-200'
    ]
];
if ($__ayanHost) {
    // Ayan Shop's order form offers XXL (16+ kg); the guide must match.
    $sizes[] = [
        'size' => 'XXL সাইজ',
        'weight' => '১৬+ কেজি',
        'age' => '৩+ বছর',
        'badge' => 'বড় সোনামণি',
        'color' => 'from-rose-500 to-pink-600',
        'bg' => 'bg-rose-50 border-rose-200'
    ];
}
?>
<section class="pt-8 pb-6 sm:pt-10 sm:pb-8 bg-white border-b border-gray-100">
  <div class="max-w-5xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-6 sm:mb-8">
      <span class="inline-block text-xs font-bold text-green-700 bg-green-100 px-4 py-1.5 rounded-full mb-2">
        📏 সঠিক সাইজ নির্বাচন নির্দেশিকা
      </span>
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 font-anek">
        সোনামণির ওজন অনুযায়ী সঠিক সাইজ বেছে নিন
      </h2>
      <p class="text-gray-500 text-sm sm:text-base font-anek mt-1">
        আমাদের ডায়াপারে ৩-ধাপ স্ন্যাপ বাটন থাকায় শিশুর কম্ফোর্ট অনুযায়ী সহজে ছোট-বড় অ্যাডজাস্ট করা যায়
      </p>
    </div>

    <!-- 4 Size Cards Grid -->
    <div class="grid grid-cols-2 <?= $__ayanHost ? 'md:grid-cols-5' : 'md:grid-cols-4' ?> gap-3 sm:gap-4">
      <?php foreach ($sizes as $s): ?>
      <div class="rounded-2xl p-4 sm:p-5 border text-center shadow-xs hover:shadow-md transition <?php echo $s['bg']; ?> flex flex-col justify-between">
        <div>
          <span class="inline-block text-[10px] sm:text-xs font-bold text-white bg-gradient-to-r <?php echo $s['color']; ?> px-2.5 py-0.5 rounded-full shadow-2xs mb-2">
            <?php echo $s['badge']; ?>
          </span>
          <h3 class="text-xl sm:text-2xl font-black text-gray-900 font-anek"><?php echo $s['size']; ?></h3>
          <p class="text-sm sm:text-base font-bold text-green-700 mt-1">ওজন: <?php echo $s['weight']; ?></p>
          <p class="text-xs text-gray-600 font-medium">বয়স: <?php echo $s['age']; ?></p>
        </div>
        <div class="mt-3 pt-2 border-t border-gray-200/60 text-[11px] font-semibold text-gray-600">
          ✓ পারফেক্ট ফিটিং
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Reassurance callout -->
    <div class="mt-4 sm:mt-5 p-3.5 sm:p-4 bg-emerald-50/80 border border-emerald-200 rounded-2xl flex items-center gap-3 text-xs sm:text-sm text-emerald-900 font-anek">
      <span class="text-2xl">💡</span>
      <p>
        <strong>সাইজ নিয়ে একদম চিন্তা করবেন না:</strong> অর্ডার সাবমিট করার পর আমাদের সাপোর্ট টিম আপনাকে কল করে সোনামণির সঠিক বয়স ও ওজন নিশ্চিত করে সঠিক সাইজ পাঠিয়ে দেবে।
      </p>
    </div>
  </div>
</section>
