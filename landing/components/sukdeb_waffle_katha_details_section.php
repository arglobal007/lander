<?php
/**
 * Sukdeb Waffle Katha Combo Details Component
 * FAANG Modular Rule 3 Compliant (< 200 lines).
 */
$assetBase = rtrim($assetBase ?? '', '/');
$features = [
    ['count' => '৫', 'title' => 'পিস ওয়াফেল সুতি কাথা', 'desc' => 'মৃদু ওয়াফেল টেক্সচার ও নরম ফেব্রিক'],
    ['count' => '৫', 'title' => 'পিস বেবি রুমাল', 'desc' => 'শিশুর মুখ মোছার নরম সুতি কাপড়'],
    ['count' => '১', 'title' => 'পিস ইউরিন ম্যাট ফ্রী', 'desc' => 'বিছানা সুরক্ষা ও ওয়াটারপ্রুফ ম্যাট'],
    ['count' => '৩২/২৮', 'title' => 'ইঞ্চি বড় সাইজ', 'desc' => '০ থেকে ২ বছর পর্যন্ত নিশ্চিন্ত ব্যবহার'],
    ['count' => '১০০%', 'title' => 'খাঁটি সুতি কাপড়', 'desc' => 'শিশুর সংবেদনশীল ত্বকে র‍্যাশমুক্ত আরাম'],
    ['count' => '❄️', 'title' => 'শীতের জন্য পারফেক্ট', 'desc' => 'শীতকালে শিশুকে দেবে উষ্ণ ও নরম স্পর্শ']
];

$galleryImages = [
    ['img' => 'media_20260314_054641_fa72f7ab.jpeg', 'title' => 'রঙিন ওয়াফেল কাথা'],
    ['img' => 'media_20260314_054647_7561ce1e.jpeg', 'title' => 'প্রিমিয়াম সুতি রুমাল'],
    ['img' => 'media_20260314_054655_a006245b.jpeg', 'title' => 'ক্লোজ-আপ ফেব্রিক্স'],
    ['img' => 'media_20260314_054710_63b92e46.jpeg', 'title' => 'নরম ওয়াফেল টেক্সচার'],
    ['img' => 'media_20260314_054719_1be85ed5.jpeg', 'title' => 'আকর্ষণীয় বেবি প্রিন্ট'],
    ['img' => 'media_20260314_054726_c69b300e.jpeg', 'title' => 'ফ্রি ইউরিন ম্যাট কোয়ালিটি']
];
?>

<!-- SECTION 1: Features Grid -->
<section class="py-12 bg-[#F9FAFB] border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#DCFCE7] text-[#16A34A] font-bold text-xs px-3.5 py-1 rounded-full mb-2">স্পেশাল কম্বো প্যাক</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">এই উইন্টার প্যাকেজে যা যা থাকছে</h2>
          <p class="text-gray-500 font-medium">শীতের দিনে আপনার সোনামণির সম্পূর্ণ আরাম ও যত্নে সেরা প্যাকেজ</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 reveal">
          <?php foreach ($features as $f): ?>
          <div class="feature-box">
              <div class="w-11 h-11 rounded-full bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0 border border-[#16A34A]/20">
                  <span class="font-black text-sm"><?= $f['count'] ?></span>
              </div>
              <div>
                  <p class="font-bold text-gray-800 text-base leading-snug"><?= $f['title'] ?></p>
                  <p class="text-xs text-gray-500 mt-0.5"><?= $f['desc'] ?></p>
              </div>
          </div>
          <?php endforeach; ?>
      </div>
      <div class="text-center mt-8 reveal">
          <a href="#checkout" class="btn-main inline-flex items-center gap-2 px-8 py-3.5 rounded-xl text-lg font-bold">
              <i class="fa-solid fa-cart-shopping"></i> অর্ডার করতে এখানে ক্লিক করুন (১১০০৳)
          </a>
      </div>
  </div>
</section>

<!-- SECTION 2: Waffle Fabric Winter Banner -->
<section class="py-14 bg-white border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="bg-gradient-to-r from-purple-50 via-pink-50 to-rose-50 rounded-3xl p-6 md:p-8 border border-purple-100 shadow-sm reveal">
          <div class="flex flex-col lg:flex-row items-center gap-8">
              <div class="w-full lg:w-1/2 rounded-2xl overflow-hidden shadow-md">
                  <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/waffle_katha_5pcs_baby_banner.jpg" alt="ওয়াফেল ফেব্রিক্স সুতি কাথা ৫ পিস" class="w-full h-auto object-cover" loading="lazy">
              </div>
              <div class="w-full lg:w-1/2 text-center lg:text-left">
                  <span class="inline-block bg-[#9333EA] text-white text-xs font-bold px-3.5 py-1 rounded-full mb-3 shadow-sm">শীতকালীন বিশেষ ফেব্রিক</span>
                  <h3 class="text-2xl md:text-3xl font-black text-gray-900 mb-3 leading-snug">ওয়াফেল ফেব্রিক্সের নরম ও উষ্ণ পরশ</h3>
                  <p class="text-gray-600 text-sm leading-relaxed mb-4">ওয়াফেল বুননের বিশেষ টেক্সচার বাতাসকে আটকে রেখে বাচ্চার শরীরে আরামদায়ক ও প্রাকৃতিক উষ্ণতা বজায় রাখে। এটি অতিরিক্ত ঘাম হতে দেয় না এবং ধোয়ার পর দ্রুত শুকিয়ে যায়।</p>
                  <div class="space-y-2 text-xs font-bold text-gray-700">
                      <p class="flex items-center justify-center lg:justify-start gap-2"><i class="fa-solid fa-circle-check text-[#16A34A]"></i> ১০০% পিওর সুতি ফেব্রিক — ত্বকে অ্যালার্জি বা র‍্যাশমুক্ত</p>
                      <p class="flex items-center justify-center lg:justify-start gap-2"><i class="fa-solid fa-circle-check text-[#16A34A]"></i> সাইজ ৩২/২৮ ইঞ্চি — বাচ্চাকে চমৎকারভাবে মুড়িয়ে রাখার উপযোগী</p>
                      <p class="flex items-center justify-center lg:justify-start gap-2"><i class="fa-solid fa-gift text-[#E11D48]"></i> ১ পিস ওয়াটারপ্রুফ ইউরিন ম্যাট সম্পূর্ণ ফ্রী উপহার!</p>
                  </div>
              </div>
          </div>
      </div>
  </div>
</section>

<!-- SECTION 3: Real Product Gallery (Storage Media) -->
<section class="py-14 bg-[#F9FAFB] border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#DCFCE7] text-[#16A34A] font-bold text-xs px-3.5 py-1 rounded-full mb-2">আসল ছবির গ্যালারি</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">প্রোডাক্টের রিয়েল ছবি ও ফেব্রিক্স ফিনিশিং</h2>
          <p class="text-gray-500 font-medium">নিচের ছবিগুলোতে কাথা, রুমাল ও ফেব্রিক্সের কোয়ালিটি দেখে নিন</p>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-3 gap-4 reveal">
          <?php foreach ($galleryImages as $gi): ?>
          <div class="bg-white rounded-xl overflow-hidden border border-gray-200 shadow-sm group">
              <div class="overflow-hidden aspect-square bg-gray-100">
                  <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/<?= $gi['img']; ?>" alt="<?= htmlspecialchars($gi['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
              </div>
              <div class="p-2.5 text-center bg-white border-t border-gray-100">
                  <p class="font-bold text-gray-800 text-xs md:text-sm"><?= $gi['title']; ?></p>
              </div>
          </div>
          <?php endforeach; ?>
      </div>
  </div>
</section>
