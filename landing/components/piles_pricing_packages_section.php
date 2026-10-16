<?php
/**
 * Piles Pricing Packages Section Component
 * Extracted from landing/piles.php (Rule 3 Modularization: < 80 lines).
 */
?>
<section class="py-16 bg-brand-light">
  <div class="container mx-auto px-4">
    <div class="text-center mb-12">
      <h2 class="text-3xl lg:text-4xl font-bold text-brand-dark heading-font">আমাদের সাশ্রয়ী প্যাকেজ</h2>
      <p class="text-gray-600 mt-2 font-medium">নিচ থেকে আপনার পছন্দমতো প্যাকেজ অর্ডার করুন</p>
    </div>

    <div class="grid lg:grid-cols-2 gap-8 max-w-4xl mx-auto">
      <div class="bg-white rounded-2xl shadow-lg overflow-hidden border-2 border-green-200 hover:border-brand transition transform hover:-translate-y-2">
          <div class="bg-gray-100 p-4 text-center">
              <h3 class="text-xl font-bold text-gray-700">১ মাসের কোর্স</h3>
              <p class="text-sm text-gray-500">নতুন বা প্রাথমিক সমস্যার জন্য</p>
          </div>
          <div class="p-6 text-center">
              <div class="flex justify-center items-center gap-3 mb-4">
                  <span class="text-gray-400 line-through text-xl">১০০০৳</span>
                  <span class="text-4xl font-extrabold text-brand">৭৯০৳</span>
              </div>
              <ul class="text-left space-y-3 mb-6 bg-gray-50 p-4 rounded-xl">
                  <li class="flex items-center gap-2"><i class="fa-solid fa-check-circle text-green-600"></i> ১টি ফাইল (পাউডার/সিরাপ)</li>
                  <li class="flex items-center gap-2"><i class="fa-solid fa-check-circle text-green-600"></i> রক্ত পড়া বন্ধ করে</li>
                  <li class="flex items-center gap-2"><i class="fa-solid fa-check-circle text-green-600"></i> ফ্রি ডেলিভারি</li>
              </ul>
              <a href="#checkout" class="block w-full py-3 bg-brand hover:bg-brand-dark text-white font-bold rounded-xl shadow-md transition">
                  অর্ডার করুন - ৭৯০ টাকা
              </a>
          </div>
      </div>

      <div class="bg-white rounded-2xl shadow-2xl overflow-hidden border-4 border-brand transform scale-105 relative">
          <div class="absolute top-0 right-0">
              <div class="w-32 h-8 absolute top-4 -right-8">
                  <div class="h-full w-full bg-alert text-white text-center leading-8 font-bold transform rotate-45 text-xs shadow-md">BEST OFFER</div>
              </div>
          </div>
          <div class="bg-brand p-4 text-center">
              <h3 class="text-xl font-bold text-white">২ মাসের স্থায়ী কোর্স</h3>
              <p class="text-white/80 text-sm">পুরানো ও জটিল সমস্যার জন্য সেরা</p>
          </div>
          <div class="p-6 text-center">
              <div class="flex justify-center items-center gap-3 mb-4">
                  <span class="text-gray-400 line-through text-xl">১৫৮০৳</span>
                  <span class="text-5xl font-extrabold text-brand">১১৯০৳</span>
              </div>
              <ul class="text-left space-y-3 mb-6 bg-green-50 p-4 rounded-xl border border-green-200">
                  <li class="flex items-center gap-2 font-bold text-gray-700"><i class="fa-solid fa-check-circle text-brand"></i> ২টি ফাইল (ফুল কোর্স)</li>
                  <li class="flex items-center gap-2 text-gray-700"><i class="fa-solid fa-check-circle text-brand"></i> পেট ক্লিয়ার ও বলি শুকাবে</li>
                  <li class="flex items-center gap-2 text-gray-700"><i class="fa-solid fa-check-circle text-brand"></i> ৪০০ টাকা সাশ্রয়!</li>
              </ul>
              <a href="#checkout" class="pulse-btn block w-full py-4 bg-brand hover:bg-brand-dark text-white font-bold rounded-xl shadow-lg transition">
                  অর্ডার করুন - ১১৯০ টাকা
              </a>
          </div>
      </div>
    </div>
  </div>
</section>
