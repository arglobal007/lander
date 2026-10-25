<?php
/**
 * Gain Master Bipro Benefits & Special Offer Section Component
 * FAANG Modular Rule 3 Compliant (< 45 lines).
 * 
 * @var array $benefits
 */
?>
<section class="bg-white py-16 border-t border-slate-100">
  <div class="max-w-6xl mx-auto px-6">
    <div class="text-center mb-12">
      <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন Gain Master Protein বেছে নেবেন?</h2>
      <p class="text-lg text-gray-600">ফিটনেস এবং মাসল বিল্ডিংয়ের জন্য সবচেয়ে নির্ভরযোগ্য এবং প্রিমিয়াম ফর্মুলা।</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($benefits as $benefit): ?><div class="bg-slate-50 rounded-2xl border border-slate-100 shadow-sm p-6 flex items-start gap-4 hover:shadow-md hover:border-red-200 transition-all duration-300"><span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-red-100 text-red-600 rounded-full text-2xl"><i class="fa-solid fa-circle-check"></i></span><p class="text-gray-900 font-bold text-lg leading-snug mt-1"><?php echo htmlspecialchars($benefit); ?></p></div><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="bg-slate-900 py-16 relative overflow-hidden">
  <div class="absolute top-0 right-0 w-64 h-64 bg-red-600 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
  <div class="max-w-6xl mx-auto px-6 grid lg:grid-cols-3 gap-10 relative z-10">
    <div class="lg:col-start-1 lg:col-span-1 flex justify-center items-center">
        <img src="<?php echo htmlspecialchars(($assetBase ?? '') . '/storage/uploads/media/media_20260531_032107_db492a77.jpg'); ?>" alt="Special Offer" class="rounded-3xl shadow-2xl border-4 border-slate-700 w-full max-w-[300px] object-cover">
    </div>
    <div class="bg-white rounded-3xl shadow-2xl p-10 flex flex-col justify-between hover:scale-105 transition-transform duration-300 lg:col-start-2 lg:col-span-2 border-t-4 border-red-600">
      <div class="text-center lg:text-left">
        <div class="inline-block bg-red-100 text-red-800 px-5 py-2 rounded-full font-extrabold mb-6 text-sm tracking-widest uppercase">🔥 স্পেশাল ডিসকাউন্ট</div>
        <h2 class="text-4xl font-extrabold text-gray-900 mb-4">১ কেজি জার <span class="text-red-600 block mt-2 text-6xl">৯৯০ টাকা</span></h2>
        <p class="text-gray-400 text-lg line-through mb-2 font-bold">পূর্বের মূল্য ১৫০০ টাকা</p>
        <div class="mt-4 mb-6">
            <span class="text-green-700 text-lg font-extrabold bg-green-50 border border-green-200 py-2 px-6 rounded-lg inline-flex items-center gap-2">
                <i class="fa-solid fa-gift"></i> ডেলিভারি চার্জ: সারা দেশে সম্পূর্ণ ফ্রি!
            </span>
        </div>
        <div class="flex flex-wrap justify-center lg:justify-start gap-3 mb-6">
          <span class="px-4 py-1.5 rounded-md border border-slate-300 text-slate-600 font-bold text-sm bg-slate-50">১ কেজি জার</span>
          <span class="px-4 py-1.5 rounded-md border border-slate-300 text-slate-600 font-bold text-sm bg-slate-50">২ কেজি জার</span>
        </div>
      </div>
      <a href="#checkout" class="mt-2 inline-block bg-red-600 text-white font-bold text-xl px-10 py-4 rounded-xl shadow-lg hover:bg-red-700 hover:scale-105 transition-transform duration-300 text-center uppercase tracking-wide">
        🛒 এখনই অর্ডার করুন
      </a>
    </div>
  </div>
</section>
