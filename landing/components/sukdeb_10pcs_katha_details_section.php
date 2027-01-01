<?php require_once __DIR__ . '/../../includes/helpers/jskids_image_helper.php'; ?>
<?php
/**
 * Sukdeb 10 Pcs Katha Combo Details Component
 * FAANG Modular Rule 3 Compliant (< 200 lines).
 */
$assetBase = rtrim($assetBase ?? '', '/');
$features = [
    ['icon' => 'fa-certificate', 'count' => '১০', 'title' => 'পিস বেবি নকশী কাঁথা', 'desc' => 'সুন্দর নকশায় নিখুঁত হাতের কাজ'],
    ['icon' => 'fa-gift', 'count' => '১', 'title' => 'পিস ক্যাপ টাওয়াল ফ্রী', 'desc' => 'সোনামণির স্পেশাল উপহার'],
    ['icon' => 'fa-ruler-combined', 'count' => '৩২/২২', 'title' => 'ইঞ্চি বড় সাইজ', 'desc' => 'শিশুকে সুন্দরভাবে জড়িয়ে রাখার জন্য'],
    ['icon' => 'fa-baby', 'count' => '০-২', 'title' => 'বছর বয়সীদের জন্য', 'desc' => 'নবজাতক থেকে ২ বছর পর্যন্ত উপযোগী'],
    ['icon' => 'fa-shield-halved', 'count' => '১০০%', 'title' => 'কালার গ্যারান্টি', 'desc' => 'বারবার ধোয়ায় রঙ নষ্ট হবে না'],
    ['icon' => 'fa-feather-pointed', 'count' => '১০০%', 'title' => 'পিওর সফট কটন', 'desc' => 'শিশুর নরম ত্বকের জন্য নিরাপদ']
];

$modelKathas = [
    ['img' => 'katha_10pcs_model_maroon.jpg', 'title' => 'মেরুন ফ্লোরাল নকশী কাথা', 'badge' => 'হাতে সেলাই করা'],
    ['img' => 'katha_10pcs_model_yellow.jpg', 'title' => 'ব্রাইট ইয়েলো নকশী কাথা', 'badge' => 'সাইজ ৩২/২২ ইঞ্চি'],
    ['img' => 'katha_10pcs_model_blue.jpg', 'title' => 'রয়েল ব্লু ট্র্যাডিশনাল কাথা', 'badge' => '১০০% খাঁটি সুতি'],
    ['img' => 'katha_10pcs_model_purple.jpg', 'title' => 'ডিপ পার্পল প্রিমিয়াম কাথা', 'badge' => 'রঙ পাকা ও টেকসই']
];
?>

<!-- SECTION 1: Features Grid -->
<section class="py-12 bg-[#F9FAFB] border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#DCFCE7] text-[#16A34A] font-bold text-xs px-3.5 py-1 rounded-full mb-2">মেগা অফার প্যাকেজ</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">এই স্পেশাল প্যাকেজে যা যা পাচ্ছেন</h2>
          <p class="text-gray-500 font-medium">সোনামণির জন্মলগ্ন থেকে ২ বছর পর্যন্ত নিশ্চিন্ত ব্যবহারের সম্পূর্ণ আয়োজন</p>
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
              <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন (মাত্র ১৫০০৳)
          </a>
      </div>
  </div>
</section>

<!-- SECTION 2: Packaging & Presentation Showcase -->
<section class="py-14 bg-white border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#FEF3C7] text-[#D97706] font-bold text-xs px-3.5 py-1 rounded-full mb-2 border border-[#FDE68A]">উপহার ও আয়োজন</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">গিফট বক্স ও আকর্ষণীয় প্যাকেজিং</h2>
          <p class="text-gray-500 font-medium">নিজের সোনামণির জন্য অথবা প্রিয়জনকে উপহার দেওয়ার জন্য সেরা কালেকশন</p>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 reveal">
          <div class="bg-gray-50 rounded-2xl overflow-hidden border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
              <div class="relative overflow-hidden group aspect-[4/3]">
                  <img src="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/katha_10pcs_box_banner.jpg', 640)) ?>" srcset="<?= htmlspecialchars(jskids_img_srcset('storage/uploads/media/katha_10pcs_box_banner.jpg', [400, 640, 800])) ?>" sizes="(max-width: 767px) 100vw, 560px" width="800" height="600" decoding="async" fetchpriority="low" alt="১০ পিস কাথা গিফট বক্স প্যাকেজ" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                  <span class="absolute top-3 left-3 bg-[#E11D48] text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">গিফট বক্স কালেকশন</span>
              </div>
              <div class="p-4 text-center">
                  <h3 class="font-bold text-gray-800 text-lg">১০ পিস কালারফুল রোল কাথা</h3>
                  <p class="text-xs text-[#16A34A] font-semibold mt-1">সাথে থাকছে ১ পিস প্রিমিয়াম ক্যাপ টাওয়াল সম্পূর্ণ ফ্রী</p>
              </div>
          </div>
          <div class="bg-gray-50 rounded-2xl overflow-hidden border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
              <div class="relative overflow-hidden group aspect-[4/3]">
                  <img src="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/katha_10pcs_vase_banner.jpg', 640)) ?>" srcset="<?= htmlspecialchars(jskids_img_srcset('storage/uploads/media/katha_10pcs_vase_banner.jpg', [400, 640, 800])) ?>" sizes="(max-width: 767px) 100vw, 560px" width="800" height="600" decoding="async" fetchpriority="low" alt="১০ পিস কাথা ভ্যারাইটি" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                  <span class="absolute top-3 left-3 bg-[#16A34A] text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">১০টি ভিন্ন ভিন্ন কালার</span>
              </div>
              <div class="p-4 text-center">
                  <h3 class="font-bold text-gray-800 text-lg">সুন্দর ও বৈচিত্র্যময় নকশা</h3>
                  <p class="text-xs text-[#16A34A] font-semibold mt-1">প্রতিটি কাথায় রয়েছে ঐতিহ্যবাহী নিখুঁত হাতের কাজ</p>
              </div>
          </div>
      </div>
  </div>
</section>

<!-- SECTION 3: Model Size Proof Showcase -->
<section class="py-14 bg-[#F9FAFB] border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-8 reveal">
          <span class="inline-block bg-[#DCFCE7] text-[#16A34A] font-bold text-xs px-3.5 py-1 rounded-full mb-2">আসল সাইজ ও কোয়ালিটি</span>
          <h2 class="text-2xl md:text-3xl font-black text-gray-900 mb-2">মডেলের হাতে মেলে ধরা বড় সাইজ</h2>
          <p class="text-gray-500 font-medium">৩২/২২ ইঞ্চি সাইজের প্রমাণ ও প্রিমিয়াম নকশার লাইভ ছবি দেখে নিন</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 reveal">
          <?php foreach ($modelKathas as $mk): ?>
          <div class="bg-white rounded-2xl overflow-hidden border border-gray-200 shadow-sm hover:shadow-lg transition-all group flex flex-col">
              <div class="relative overflow-hidden aspect-[3/4] bg-gray-100">
                  <img src="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/' . $mk['img'], 480)) ?>" srcset="<?= htmlspecialchars(jskids_img_srcset('storage/uploads/media/' . $mk['img'], [320, 480, 640])) ?>" sizes="(max-width: 767px) 50vw, 280px" width="640" height="480" decoding="async" fetchpriority="low" alt="<?= htmlspecialchars($mk['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                  <span class="absolute top-2.5 right-2.5 bg-[#16A34A] text-white text-[11px] font-bold px-2.5 py-0.5 rounded-full shadow-md"><?= $mk['badge']; ?></span>
              </div>
              <div class="p-3 text-center bg-white flex-1 flex flex-col justify-center border-t border-gray-100">
                  <h3 class="font-bold text-gray-900 text-sm"><?= $mk['title']; ?></h3>
                  <p class="text-[11px] text-[#16A34A] font-medium mt-0.5">সাইজ: ৩২/২২ ইঞ্চি</p>
              </div>
          </div>
          <?php endforeach; ?>
      </div>

      <!-- Lifestyle Quality Banner -->
      <div class="mt-8 bg-gradient-to-r from-emerald-50 via-teal-50 to-green-50 rounded-2xl p-4 md:p-6 border border-emerald-100 flex flex-col md:flex-row items-center gap-6 shadow-sm reveal">
          <div class="w-full md:w-2/5 shrink-0 overflow-hidden rounded-xl shadow-md">
              <img src="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/katha_10pcs_outdoor_fan.jpg', 640)) ?>" srcset="<?= htmlspecialchars(jskids_img_srcset('storage/uploads/media/katha_10pcs_outdoor_fan.jpg', [400, 640, 800])) ?>" sizes="(max-width: 767px) 100vw, 560px" width="800" height="600" decoding="async" fetchpriority="low" alt="রঙিন নকশী কাথা কালেকশন" class="w-full aspect-[4/3] object-cover hover:scale-105 transition-transform duration-500" loading="lazy">
          </div>
          <div class="w-full md:w-3/5 text-center md:text-left">
              <span class="inline-block bg-[#16A34A] text-white text-[11px] font-bold px-3 py-1 rounded-full mb-2">১০০% কালার গ্যারান্টি</span>
              <h3 class="text-xl md:text-2xl font-black text-gray-900 mb-2">কোমল সুতি ও পাকা রঙের বিশ্বস্ত নিশ্চয়তা</h3>
              <p class="text-gray-600 text-sm leading-relaxed mb-4">আমাদের প্রতিটি কাথা খাঁটি সুতি কাপড়ে আরামদায়ক সেলাইয়ে তৈরি। বারবার ধুলেও রঙ উঠবে না এবং শিশুর কোমল ত্বক থাকবে সম্পূর্ণ র‍্যাশমুক্ত।</p>
              <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 text-xs font-bold text-gray-700">
                  <span class="flex items-center gap-1.5"><i class="fa-solid fa-check-circle text-[#16A34A]"></i> ০-২ বছর উপযোগী</span>
                  <span class="flex items-center gap-1.5"><i class="fa-solid fa-check-circle text-[#16A34A]"></i> ক্যাপ টাওয়াল ফ্রি</span>
                  <span class="flex items-center gap-1.5"><i class="fa-solid fa-check-circle text-[#16A34A]"></i> ক্যাশ অন ডেলিভারি</span>
              </div>
          </div>
      </div>
  </div>
</section>
