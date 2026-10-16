<?php
/**
 * Allergy Solution Benefits, Ingredients & Usage Guide Component
 * FAANG Modular Component Architecture
 */
$benefitsList = !empty($benefits) ? $benefits : [
    'রক্ত পরিষ্কার করে এবং শরীরকে সতেজ রাখে।', 'যে কোন ধরনের চুলকানি ও অ্যালার্জি দূর করে।',
    'র‍্যাশ বা চাকা হয়ে ফুলে ওঠা সমস্যা দূর করে।', 'কোল্ড এলার্জি এবং ডাস্ট এলার্জি দূর করতে কার্যকরী।',
    'হাঁচি, কাশি, নাক দিয়ে পানি পড়া ও শ্বাসকষ্ট শতভাগ নির্মূল করে।', 'সরিয়াসিস, দাউদ, একজিমা সহ সকল চর্মরোগে ম্যাজিকের মত কাজ করে।'
];
?>
  <!-- Benefits Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-[#054a23] mb-3"><i class="fa-solid fa-leaf text-green-500 mr-2"></i>উপকারিতা</h2>
        <p class="text-lg text-gray-600">কেন এলার্জি জম আপনার জন্য সেরা সমাধান?</p>
        <div class="h-1.5 w-24 bg-yellow-400 mx-auto mt-4 rounded-full"></div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefitsList as $benefit): ?><div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4 hover:shadow-2xl hover:-translate-y-1 transition-all duration-300 border border-gray-100"><span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-[#136906] rounded-full text-2xl animate-pulse"><i class="fa-solid fa-circle-check"></i></span><p class="text-gray-900 font-semibold text-lg leading-snug"><?= htmlspecialchars($benefit); ?></p></div><?php endforeach; ?>
      </div>
      <div class="text-center mt-12">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-[#136906] hover:bg-[#0f5205] text-white text-xl font-bold px-12 py-4 rounded-2xl shadow-lg hover:scale-105 transition-transform duration-300"><i class="fa-solid fa-cart-plus animate-bounce"></i> অর্ডার করতে ক্লিক করুন</a>
      </div>
    </div>
  </section>

  <!-- Ingredients Section -->
  <section class="relative bg-[#054a23] py-16 overflow-hidden">
    <div class="relative z-10 max-w-5xl mx-auto px-6 text-center">
      <div class="mb-8"><h2 class="text-3xl md:text-4xl font-bold text-white inline-block border-b-4 border-yellow-400 pb-2">শতভাগ কার্যকরী ভেষজ উপাদান সমূহ:</h2></div>
      <div class="bg-[#136906]/90 border-2 border-yellow-400/50 rounded-3xl p-8 md:p-12 shadow-2xl backdrop-blur-sm">
        <div class="mb-4"><span class="inline-block bg-white text-[#136906] rounded-full p-4 shadow-lg text-3xl"><i class="fa-solid fa-mortar-pestle"></i></span></div>
        <p class="text-white text-xl md:text-2xl font-medium leading-loose">রেউচিনি • কাল কাসুন্দি • তেউরিমুল • মুন্ডারিফুল • নীলকন্ঠী • খেতপাপড়া • চিরতা • অপরাজিতা • নাগদানা • শিশু পাতা • একাংঙ • রক্তকাঞ্চন • কালোমেঘ • নিম • হরতকী • গুলঞ্চ • হলুদ • সোনাপাতা • তুলসি • গোলাপ • শাপলা</p>
      </div>
      <p class="mt-4 text-green-200 text-sm font-light italic">* প্রতিটি উপাদান ল্যাব টেস্টেড এবং সম্পূর্ণ প্রাকৃতিক।</p>
    </div>
  </section>

  <!-- Usage Instructions Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-4xl mx-auto px-6">
      <div class="bg-white border-2 border-[#136906] rounded-3xl p-8 md:p-12 shadow-lg relative overflow-hidden">
        <div class="flex items-center gap-4 mb-4"><span class="bg-[#136906] text-white w-12 h-12 flex items-center justify-center rounded-full text-xl shadow-md"><i class="fa-solid fa-clipboard-list"></i></span><h2 class="text-3xl md:text-4xl font-bold text-[#054a23]">সেবন বিধিঃ</h2></div>
        <p class="text-xl md:text-2xl text-gray-800 font-medium leading-relaxed border-l-4 border-yellow-400 pl-6 bg-green-50/50 py-4 rounded-r-lg">১ ফাইলে <span class="text-[#136906] font-bold">৬০ পিস</span> করে বড়ি থাকবে, যা এক মাস পর্যন্ত যাবে। প্রতিদিন <span class="text-red-600 font-bold">সকালে খাবারের পর ১ টি</span> এবং <span class="text-red-600 font-bold">রাতে খাবারের পর ১ টি</span> খেতে হবে।</p>
      </div>
    </div>
  </section>
