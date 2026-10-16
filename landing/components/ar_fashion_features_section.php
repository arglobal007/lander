<?php
declare(strict_types=1);

/**
 * AR Fashion - Feature Sections & Showcase Gallery Partial
 * Modular landing component maintaining existing styles and DOM structure.
 * Global Rule 3: < 100 lines.
 */
?>
  <!-- Feature Section 1 -->
  <section class="py-16 bg-white overflow-hidden">
      <div class="container mx-auto px-4 max-w-md md:max-w-4xl text-center">
          <div class="reveal mb-10">
              <h3 class="text-gold font-bold uppercase tracking-widest text-[12px] mb-2"><i class="fa-solid fa-leaf"></i> Effortless Style</h3>
              <h2 class="text-2xl md:text-4xl font-serif-en font-bold text-brandDark mb-4">ঝামেলাহীন প্রিমিয়াম লাইফস্টাইল</h2>
              <p class="text-gray-600 text-[15px] leading-relaxed px-2 font-medium">
                  ফেব্রিক এতটাই উন্নত মানের যে, <strong>বারবার ইস্ত্রি (Iron) করার কোনো প্রয়োজন নেই</strong>। সহজে কুঁচকায় না এবং ময়লাও কম টানে, তাই <strong>বারবার ওয়াশ করার ঝামেলা থেকেও আপনি মুক্ত!</strong>
              </p>
          </div>

          <div class="grid grid-cols-2 gap-3 reveal"><div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]"><img src="<?php echo img_url('media_20260726_041821_df774b52.jpeg'); ?>" alt="Shirt Detail 1" class="w-full h-full object-cover"></div><div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]"><img src="<?php echo img_url('media_20260726_041829_d76847cd.jpeg'); ?>" alt="Shirt Detail 2" class="w-full h-full object-cover"></div></div>

          <div class="mt-6 bg-brandDark text-white p-5 rounded-2xl shadow-lg flex flex-col md:flex-row items-center justify-between gap-4 reveal border border-gray-800"><div class="text-center md:text-left w-full md:w-auto"><span class="text-gold text-[10px] font-bold uppercase tracking-widest bg-gold/10 px-2 py-1 rounded mb-2 inline-block"><i class="fa-solid fa-fire"></i> Hot Combo</span><p class="font-serif-en text-xl md:text-2xl mt-1">২ পিস মাত্র <span class="text-gold">১৩০০ টাকা</span></p><p class="text-xs text-green-400 font-bold mt-1"><i class="fa-solid fa-truck-fast"></i> ডেলিভারি চার্জ সম্পূর্ণ ফ্রি!</p></div><a href="#checkout" class="btn-gold w-full md:w-auto text-center px-8 py-3 rounded-xl text-sm font-bold uppercase tracking-widest shadow-md">অর্ডার করুন</a></div>
      </div>
  </section>

  <!-- Feature Section 2 -->
  <section class="py-16 bg-offWhite overflow-hidden">
      <div class="container mx-auto px-4 max-w-md md:max-w-4xl text-center">
          <div class="reveal mb-10">
              <h3 class="text-gold font-bold uppercase tracking-widest text-[12px] mb-2"><i class="fa-solid fa-crown"></i> Superior Quality</h3>
              <h2 class="text-2xl md:text-4xl font-serif-en font-bold text-brandDark mb-4">একদম সেই লেভেলের কাপড়!</h2>
              <p class="text-gray-600 text-[15px] leading-relaxed px-2 font-medium">
                  স্মার্ট ফিট ডিজাইনের এই সলিড শার্টগুলো ঘাম শুষে নেয় খুব দ্রুত। <strong>১০০% কালার গ্যারান্টি</strong> থাকায় রং ওঠার কোনো ভয় নেই। পরলেই বুঝতে পারবেন এর আসল আরাম!
              </p>
          </div>

          <div class="grid grid-cols-2 gap-3 reveal"><div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]"><img src="<?php echo img_url('media_20260726_041835_e27674af.jpeg'); ?>" alt="Shirt Fabric 1" class="w-full h-full object-cover"></div><div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]"><img src="<?php echo img_url('media_20260726_041842_6fd2c88e.jpeg'); ?>" alt="Shirt Fabric 2" class="w-full h-full object-cover"></div></div>

          <div class="mt-6 bg-white border border-gold p-5 rounded-2xl shadow-[0_10px_25px_rgba(212,175,55,0.15)] flex flex-col md:flex-row items-center justify-between gap-4 reveal"><div class="text-center md:text-left w-full md:w-auto"><span class="text-gray-500 text-[10px] font-bold uppercase tracking-widest border border-gray-200 px-2 py-1 rounded mb-2 inline-block">Best Deal</span><p class="font-serif-en text-xl md:text-2xl text-brandDark font-bold mt-1">২ পিস <span class="text-gold">১৩০০ টাকা</span></p><p class="text-xs text-green-600 font-bold mt-1"><i class="fa-solid fa-truck"></i> ডেলিভারি একদম ফ্রি!</p></div><a href="#checkout" class="btn-dark w-full md:w-auto text-center px-8 py-3 rounded-xl text-sm font-bold uppercase tracking-widest">কিনতে চাই</a></div>
      </div>
  </section>

  <!-- Showcase Gallery -->
  <section class="py-16 bg-brandDark text-white">
      <div class="container mx-auto px-4 max-w-md md:max-w-5xl">
          <div class="text-center mb-10 reveal">
              <h2 class="text-2xl md:text-4xl font-serif-en font-bold text-gold mb-2">More Premium Colors</h2>
              <p class="text-gray-400 text-sm">আপনার পছন্দের কালারটি বেছে নিন</p>
          </div>
          
          <div class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-5 reveal">
              <?php foreach ($gallery as $idx => $img): ?>
              <div class="<?= $idx === 0 ? 'col-span-2 md:col-span-1 ' : '' ?>overflow-hidden rounded-xl shadow-lg border border-gray-800 h-[220px] md:h-[300px]">
                  <img src="<?php echo img_url($img); ?>" alt="Color <?= $idx ?>" class="w-full h-full object-cover">
              </div>
              <?php endforeach; ?>
          </div>
          
          <div class="text-center mt-10 reveal">
             <p class="text-gray-300 mb-4 text-sm font-medium">যেকোনো ২ পিস পছন্দ করলেই ডেলিভারি ফ্রি!</p>
             <a href="#checkout" class="btn-gold inline-block px-10 py-3 rounded-full text-sm font-bold uppercase tracking-widest">অর্ডার কনফার্ম করুন</a>
          </div>
      </div>
  </section>
