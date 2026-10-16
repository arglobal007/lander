<?php
/**
 * Sukdeb 1500 Big Offer Package Items & Gallery Showcase Component
 * FAANG Modular Rule 3 Compliant (< 50 lines).
 */
$features = [
    ['count' => '৪', 'title' => 'পিস সুতি কাথা', 'desc' => '(সাইজ ৩২/২৬ ইঞ্চি)'], ['count' => '৪', 'title' => 'পিস নিমা', 'desc' => '(সফট কটন)'],
    ['count' => '৪', 'title' => 'পিস ন্যাপি', 'desc' => '(ওয়াশেবল)'], ['count' => '১', 'title' => 'পিস ক্যাপ টাওয়াল', 'desc' => '(মাথা মোছার জন্য)'],
    ['count' => '১', 'title' => 'পিস ইউরিন ম্যাট', 'desc' => '(লিক-প্রুফ)'], ['count' => '৮', 'title' => 'পিস বেবি রুমাল', 'desc' => '(নরম সুতি)']
];
$gallery = ['media_20260925_185004_1b501b7e.jpeg', 'media_20260925_185008_ff97dad5.jpeg', 'media_20260925_185013_c5f3d444.jpeg', 'media_20260925_185018_ed14c8bd.jpeg', 'media_20260925_185022_b2348208.jpeg', 'media_20260925_185026_bba6bcd6.jpeg'];
?>
<!-- SECTION 2: Package Items / Features -->
<section class="py-16 bg-[#F9FAFB] border-t border-gray-200">
  <div class="container mx-auto px-4 max-w-5xl">
      <div class="text-center mb-10 reveal">
          <h2 class="text-2xl md:text-3xl font-heading font-black text-gray-900 mb-3">এই স্পেশাল প্যাকেজে যা যা থাকছে</h2>
          <p class="text-gray-500 font-medium">আপনার শিশুর দৈনন্দিন ব্যবহারের জন্য প্রিমিয়াম কোয়ালিটির প্রোডাক্ট</p>
          <div class="w-16 h-1 bg-[#16A34A] mx-auto rounded-full mt-4"></div>
      </div>
      
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-4 reveal">
          <?php foreach ($features as $f): ?><div class="feature-box"><div class="w-10 h-10 rounded-full bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0 border border-[#16A34A]/20"><span class="font-black text-lg"><?= $f['count'] ?></span></div><p class="font-bold text-gray-800 text-lg"><?= $f['title'] ?> <span class="block text-xs text-gray-500 font-normal mt-0.5"><?= $f['desc'] ?></span></p></div><?php endforeach; ?>
      </div>

      <div class="text-center mt-10 reveal">
          <a href="#checkout" class="btn-main inline-flex items-center gap-2 px-8 py-3.5 rounded-lg text-lg font-bold">
              <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
          </a>
      </div>
  </div>
</section>

<!-- SECTION 3: Gallery (6 Images) -->
<section class="py-16 bg-white border-t border-gray-200">
    <div class="container mx-auto px-4 max-w-5xl">
        <div class="text-center mb-10 reveal">
            <h2 class="text-2xl md:text-3xl font-heading font-black text-gray-900 mb-2">প্রোডাক্টের রিয়েল ছবি</h2>
            <p class="text-gray-500 font-medium">নিচের ছবিগুলোতে প্রোডাক্টের কোয়ালিটি দেখে নিন</p>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 reveal">
            <?php foreach ($gallery as $g): ?><div class="bg-gray-50 p-2 rounded-xl shadow-sm border border-gray-100 group overflow-hidden"><img src="https://khajurabazar.store/storage/uploads/media/<?= $g ?>" alt="Package Image" class="w-full aspect-square object-cover rounded-lg group-hover:scale-105 transition-transform duration-500"></div><?php endforeach; ?>
        </div>
    </div>
</section>
