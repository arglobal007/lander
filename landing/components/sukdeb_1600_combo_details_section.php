<?php
/**
 * Sukdeb 1600 Combo Details & Model Showcase Component
 * FAANG Modular Rule 3 Compliant (< 200 lines).
 */
$assetBase = rtrim($assetBase ?? '', '/');
$features = [
    ['count' => '৫', 'title' => 'পিস নকশী কাথা', 'desc' => 'যার ভেতর ১ পিস ওয়েলকাম বেবি লেখা কাথা (৩২/২২ ইঞ্চি)'],
    ['count' => '৫', 'title' => 'পিস নরম নিমা', 'desc' => '১০০% পিওর কটন ফেব্রিক, শিশুর জন্য আরামদায়ক'],
    ['count' => '৫', 'title' => 'পিস সুতি ন্যাপি', 'desc' => 'ওয়াশেবল, স্কিন-ফ্রেন্ডলি ও নরম সুতা'],
    ['count' => '১', 'title' => 'পিস ক্যাপ টাওয়াল', 'desc' => 'মাথা মোছার সফট প্রিমিয়াম হুডেড টাওয়াল'],
    ['count' => '১', 'title' => 'পিস ইউরিন ম্যাট', 'desc' => 'ওয়াটারপ্রুফ ও লিক-প্রুফ কুইল্টেড ম্যাট'],
    ['count' => '৮', 'title' => 'পিস বেবি রুমাল', 'desc' => 'Gerber প্রিমিয়াম সফট কটন ওয়াশক্লথ']
];

$modelKathas = [
    ['img' => 'model_katha_maroon.jpg', 'title' => 'মেরুন ফ্লোরাল নকশী কাথা', 'badge' => 'হাতে সেলাই করা'],
    ['img' => 'model_katha_yellow.jpg', 'title' => 'ব্রাইট ইয়েলো নকশী কাথা', 'badge' => 'সাইজ ৩২/২২ ইঞ্চি'],
    ['img' => 'model_katha_blue.jpg', 'title' => 'রয়েল ব্লু ট্র্যাডিশনাল কাথা', 'badge' => '১০০% খাঁটি সুতি'],
    ['img' => 'model_katha_purple.jpg', 'title' => 'ডিপ পার্পল প্রিমিয়াম কাথা', 'badge' => 'রঙ পাকা ও টেকসই']
];

$welcomeKathas = [
    ['img' => 'katha_welcome_baby_purple.jpg', 'title' => 'রয়েল পার্পল ওয়েলকাম বেবি কাথা'],
    ['img' => 'katha_welcome_baby_yellow.jpg', 'title' => 'ব্রাইট ইয়েলো ওয়েলকাম বেবি কাথা']
];
?>

<!-- SECTION 1: Package Items / Features -->
<section class="py-12 bg-[#F9FAFB] border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#DCFCE7] text-[#16A34A] font-bold text-xs px-3.5 py-1 rounded-full mb-2">কমপ্লিট মেগা প্যাক</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">এই স্পেশাল প্যাকেজে যা যা থাকছে</h2>
          <p class="text-gray-500 font-medium">সোনামণির জন্মলগ্ন থেকেই প্রতিদিনের প্রয়োজনীয় সব কিছু এক সাথে</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 reveal">
          <?php foreach ($features as $f): ?>
          <div class="feature-box">
              <div class="w-10 h-10 rounded-full bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0 border border-[#16A34A]/20">
                  <span class="font-black text-lg"><?= $f['count'] ?></span>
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
              <i class="fa-solid fa-cart-shopping"></i> অর্ডার করতে এখানে ক্লিক করুন
          </a>
      </div>
  </div>
</section>

<!-- SECTION 2: Model Katha Showcase (Real Size & Quality Proof) -->
<section class="py-14 bg-white border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#DCFCE7] text-[#16A34A] font-bold text-xs px-3.5 py-1 rounded-full mb-2">১০০% রিয়েল ছবি</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">হাতে সেলাই করা প্রিমিয়াম নকশী কাঁথা</h2>
          <p class="text-gray-500 font-medium">আসল সাইজ (৩২/২২ ইঞ্চি), আকর্ষণীয় ডিজাইন ও নিখুঁত হাতের ফিনিশিং দেখে নিন</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 reveal">
          <?php foreach ($modelKathas as $mk): ?>
          <div class="bg-gray-50 rounded-2xl overflow-hidden border border-gray-200 shadow-sm hover:shadow-lg transition-all group flex flex-col">
              <div class="relative overflow-hidden aspect-[3/4] bg-gray-100">
                  <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/<?= $mk['img']; ?>" alt="<?= htmlspecialchars($mk['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                  <span class="absolute top-2.5 right-2.5 bg-[#16A34A] text-white text-[11px] font-bold px-2.5 py-0.5 rounded-full shadow-md"><?= $mk['badge']; ?></span>
              </div>
              <div class="p-3 text-center bg-white flex-1 flex flex-col justify-center border-t border-gray-100">
                  <h3 class="font-bold text-gray-900 text-sm"><?= $mk['title']; ?></h3>
                  <p class="text-[11px] text-[#16A34A] font-medium mt-0.5">সাইজ: ৩২/২২ ইঞ্চি</p>
              </div>
          </div>
          <?php endforeach; ?>
      </div>

      <!-- Outdoor Colorful Lifestyle Banner -->
      <div class="mt-8 bg-gradient-to-r from-emerald-50 via-teal-50 to-green-50 rounded-2xl p-4 md:p-6 border border-emerald-100 flex flex-col md:flex-row items-center gap-6 shadow-sm reveal">
          <div class="w-full md:w-2/5 shrink-0 overflow-hidden rounded-xl shadow-md">
              <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/katha_color_fan_outdoor.jpg" alt="রঙিন নকশী কাথা কালেকশন" class="w-full aspect-[4/3] object-cover hover:scale-105 transition-transform duration-500" loading="lazy">
          </div>
          <div class="w-full md:w-3/5 text-center md:text-left">
              <span class="inline-block bg-[#16A34A] text-white text-[11px] font-bold px-3 py-1 rounded-full mb-2">গ্যারান্টিযুক্ত কোয়ালিটি</span>
              <h3 class="text-xl md:text-2xl font-black text-gray-900 mb-2">শতভাগ সুতি ও স্থায়ী রঙের নিশ্চয়তা</h3>
              <p class="text-gray-600 text-sm leading-relaxed mb-4">আমাদের প্রতিটি কাথা খাঁটি সুতি কাপড়ে দক্ষ কারিগর দ্বারা সেলাই করা। বারবার ধোয়াতেও রঙ নষ্ট হবে না এবং প্রতি ধোয়ায় আরও বেশি নরম হবে।</p>
              <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 text-xs font-bold text-gray-700">
                  <span class="flex items-center gap-1.5"><i class="fa-solid fa-check-circle text-[#16A34A]"></i> স্কিন-ফ্রেন্ডলি</span>
                  <span class="flex items-center gap-1.5"><i class="fa-solid fa-check-circle text-[#16A34A]"></i> টেকসই সেলাই</span>
                  <span class="flex items-center gap-1.5"><i class="fa-solid fa-check-circle text-[#16A34A]"></i> ওয়াশেবল</span>
              </div>
          </div>
      </div>
  </div>
</section>

<!-- SECTION 3: Welcome Baby Katha Spotlight -->
<section class="py-14 bg-[#F9FAFB] border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#FEF3C7] text-[#D97706] font-bold text-xs px-3.5 py-1 rounded-full mb-2 border border-[#FDE68A]">প্যাকেজের স্পেশাল আকর্ষণ</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">১ পিস স্পেশাল "ওয়েলকাম বেবি" কাথা</h2>
          <p class="text-gray-500 font-medium">যার মাঝে বড় করে সুন্দর হরফে লেখা থাকবে "WELCOME BABY"</p>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 reveal">
          <?php foreach ($welcomeKathas as $wk): ?>
          <div class="bg-white rounded-2xl overflow-hidden border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
              <div class="relative overflow-hidden group aspect-[4/3]">
                  <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/<?= $wk['img']; ?>" alt="<?= htmlspecialchars($wk['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                  <span class="absolute top-3 right-3 bg-[#16A34A] text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">৩২/২২ ইঞ্চি</span>
              </div>
              <div class="p-4 text-center">
                  <h3 class="font-bold text-gray-800 text-lg"><?= $wk['title']; ?></h3>
                  <p class="text-xs text-[#16A34A] font-semibold mt-1">১০০% সুতি কাপড় ও নিখুঁত হাতের কাজ</p>
              </div>
          </div>
          <?php endforeach; ?>
      </div>
  </div>
</section>

<!-- SECTION 4: Nappy & Urine Mat Showcase -->
<section class="py-14 bg-white border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">নরম সুতি ন্যাপি ও ওয়াটারপ্রুফ ইউরিন ম্যাট</h2>
          <p class="text-gray-500 font-medium">শিশুর আরাম ও পরিচ্ছন্নতা নিশ্চিত করার জন্য প্রয়োজনীয় উপাদান</p>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 reveal">
          <div class="bg-gray-50 rounded-2xl overflow-hidden border border-gray-200 shadow-sm p-4">
              <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/nappy_color_fan.jpg" alt="৫ পিস সুতি ন্যাপি" class="w-full aspect-[4/3] object-cover rounded-xl" loading="lazy">
              <div class="mt-4 text-center">
                  <h3 class="font-bold text-gray-800 text-lg">৫ পিস প্রিমিয়াম সুতি ন্যাপি</h3>
                  <p class="text-xs text-gray-500 mt-1">হালকা, বাতাস চলাচলের উপযোগী ও শিশুর ত্বকে র‍্যাশমুক্ত আরামদায়ক অনুভূতি</p>
              </div>
          </div>
          <div class="bg-gray-50 rounded-2xl overflow-hidden border border-gray-200 shadow-sm p-4">
              <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/urine_mat_quilted_red.jpg" alt="১ পিস ইউরিন ম্যাট" class="w-full aspect-[4/3] object-cover rounded-xl" loading="lazy">
              <div class="mt-4 text-center">
                  <h3 class="font-bold text-gray-800 text-lg">১ পিস সফট কুইল্টেড ইউরিন ম্যাট</h3>
                  <p class="text-xs text-gray-500 mt-1">১০০% ওয়াটারপ্রুফ, বিছানা ভেজা থেকে সুরক্ষা দেয় এবং সহজে ধোয়া যায়</p>
              </div>
          </div>
      </div>
  </div>
</section>
