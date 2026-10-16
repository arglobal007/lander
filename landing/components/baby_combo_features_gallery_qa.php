<?php
/**
 * Misty Baby Combo 1500 Landing Page - Package Elements, Photo Gallery & Quality Assurance Component
 * Extracted for FAANG Rule 3 Modular Architecture compliance.
 */
defined('BASE_URL') || exit('Direct access not permitted');
?>
  <!-- Package Elements List -->
  <section class="py-12 bg-white">
    <div class="container mx-auto px-4 max-w-4xl">
      <div class="text-center mb-10 reveal">
        <h2 class="text-2xl md:text-3xl font-black text-[#1F2937] mb-2 font-['Anek_Bangla']">প্যাকেজে যা যা পাচ্ছেন</h2>
        <div class="w-20 h-1 bg-[#16A34A] mx-auto rounded-full"></div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8"><?php foreach ($features as $f): ?><div class="feature-box reveal"><div class="w-12 h-12 rounded-full bg-emerald-50 text-[#16A34A] flex items-center justify-center font-black text-xl shrink-0"><?= $f['count'] ?></div><div><h4 class="font-bold text-gray-800 text-lg leading-tight"><?= $f['title'] ?></h4><span class="text-xs text-gray-500 font-semibold"><?= $f['desc'] ?></span></div></div><?php endforeach; ?></div>
    </div>
  </section>

  <!-- Photo Gallery Grid -->
  <section class="py-12 bg-gray-50 border-t border-b border-gray-100">
    <div class="container mx-auto px-4 max-w-4xl">
      <div class="text-center mb-10 reveal">
        <h2 class="text-2xl md:text-3xl font-black text-[#1F2937] mb-2 font-['Anek_Bangla']">প্রোডাক্টের রিয়েল ছবি সমূহ</h2>
        <p class="text-gray-500 text-sm">বাস্তবে পণ্যটি দেখতে কেমন তা দেখে অর্ডার নিশ্চিত করুন</p>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-4">
        <?php foreach ($gallery as $img): ?>
        <div class="rounded-xl overflow-hidden shadow-sm bg-white border border-gray-200 reveal aspect-square group">
          <img src="/../storage/uploads/media/<?= $img ?>" alt="বেবি কালেকশন" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Quality Assurance Section -->
  <section class="py-12 bg-white">
    <div class="container mx-auto px-4 max-w-4xl">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
        <div class="p-6 rounded-2xl bg-emerald-50/50 border border-emerald-100 reveal">
          <div class="w-14 h-14 mx-auto mb-4 bg-emerald-100 text-[#16A34A] rounded-full flex items-center justify-center text-2xl">
            <i class="fa-solid fa-feather-pointed"></i>
          </div>
          <h4 class="font-black text-gray-900 text-lg mb-2">১০০% কটন ফেব্রিক</h4>
          <p class="text-xs text-gray-600 leading-relaxed">বাচ্চার নরম ও স্পর্শকাতর ত্বকের জন্য শতভাগ নিরাপদ ও ঘাম শোষণকারী কাপড়ে তৈরি।</p>
        </div>
        <div class="p-6 rounded-2xl bg-emerald-50/50 border border-emerald-100 reveal">
          <div class="w-14 h-14 mx-auto mb-4 bg-emerald-100 text-[#16A34A] rounded-full flex items-center justify-center text-2xl">
            <i class="fa-solid fa-truck-fast"></i>
          </div>
          <h4 class="font-black text-gray-900 text-lg mb-2">ফ্রি হোম ডেলিভারি</h4>
          <p class="text-xs text-gray-600 leading-relaxed">সারা বাংলাদেশের যেকোনো প্রান্তে সরাসরি হোম ডেলিভারি একদম সম্পূর্ণ ফ্রি।</p>
        </div>
        <div class="p-6 rounded-2xl bg-emerald-50/50 border border-emerald-100 reveal">
          <div class="w-14 h-14 mx-auto mb-4 bg-emerald-100 text-[#16A34A] rounded-full flex items-center justify-center text-2xl">
            <i class="fa-solid fa-box-open"></i>
          </div>
          <h4 class="font-black text-gray-900 text-lg mb-2">চেক করে পেমেন্ট</h4>
          <p class="text-xs text-gray-600 leading-relaxed">ডেলিভারিম্যানের সামনে পার্সেল খুলে গুণমান দেখে শতভাগ নিশ্চিত হয়ে মূল্য পরিশোধ করুন।</p>
        </div>
      </div>
    </div>
  </section>
