<?php
/**
 * Triangular Slope & Baby Katha - Trust, Specs & Delivery Timeline Component
 * Extracted for FAANG Rule 3 Modular Architecture (v3.400.0).
 */
?>
  <!-- Trust + Specs (Right side slider uses product images) -->
  <section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">
      <div class="reveal space-y-4">
        <h3 class="text-3xl font-bold">আমাদের উপর কেন আস্থা রাখবেন?</h3>
        <ul class="space-y-2 text-base text-base-text font-medium">
          <?php foreach(['সম্পূর্ণ হাতে সেলাই করা, মেশিনের ছোঁয়া ছাড়া', 'পপলিন সুতি কাপড় ও মানসম্পন্ন সুতা', 'টেকসই, আরামদায়ক ও মসৃণ কাপড়', 'বিভিন্ন আকর্ষণীয় রঙে পাওয়া যায়', 'ডাবল লেয়ারড উভয় পাশে নকশা', 'ইউনিক ও আকর্ষণীয় ডিজাইন', 'রঙের ১০০% গ্যারান্টি', 'অ্যান্টি-অ্যালার্জেনিক ও সহজে ধোয়া যায়'] as $t): ?>
            <li class="flex gap-2.5"><i class="fa-solid fa-circle-check text-accent-green text-lg mt-0.5"></i> <?php echo $t; ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="reveal space-y-4">
        <h3 class="text-3xl font-bold">প্রোডাক্ট বিবরণঃ</h3>
        <div class="swiper specGallery rounded-xl overflow-hidden shadow-lg">
          <div class="swiper-wrapper">
            <div class="swiper-slide"><img class="w-full" src="storage/uploads/media/14-24a39d.jpg" alt=""></div>
            <div class="swiper-slide"><img class="w-full" src="storage/uploads/media/3-1c7368.jpg" alt=""></div>
            <div class="swiper-slide"><img class="w-full" src="storage/uploads/media/6-cce698.jpg" alt=""></div>
          </div>
          <div class="swiper-button-prev text-brand"></div>
          <div class="swiper-button-next text-brand"></div>
          <div class="swiper-pagination"></div>
        </div>

        <div class="flex flex-wrap gap-3">
          <a href="#checkout" class="bg-brand text-white px-6 py-3 rounded-xl font-semibold shadow hover:bg-brand-dark transition">অর্ডার করতে চাই</a>
          <a href="tel:01826427868" class="bg-white border border-brand/25 text-base-text px-6 py-3 rounded-xl font-semibold hover:shadow transition">📞 কল করুন</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Delivery Timeline -->
  <section class="py-14 bg-white">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-3xl lg:text-4xl font-bold">⏲ ডেলিভারি সময়</h2>
      <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="reveal bg-base-bg rounded-2xl p-6 border border-brand/10 shadow">
          <i class="fa-solid fa-city text-brand text-2xl"></i>
          <p class="mt-2 font-semibold">ঢাকার ভিতরে</p>
          <p class="text-base-text/70">১–২ দিন</p>
        </div>
        <div class="reveal bg-base-bg rounded-2xl p-6 border border-brand/10 shadow">
          <i class="fa-solid fa-route text-brand text-2xl"></i>
          <p class="mt-2 font-semibold">ঢাকার বাইরে</p>
          <p class="text-base-text/70">২–৩ দিন</p>
        </div>
        <div class="reveal bg-base-bg rounded-2xl p-6 border border-brand/10 shadow">
          <i class="fa-solid fa-calendar-day text-brand text-2xl"></i>
          <p class="mt-2 font-semibold">শুরু হবে</p>
          <p class="text-base-text/70">অর্ডারের পরের দিন থেকেই</p>
        </div>
      </div>
      <a href="#checkout" class="reveal inline-block mt-6 bg-brand text-white text-lg font-semibold px-8 py-3 rounded-xl shadow hover:bg-brand-dark transition">এখনই অর্ডার করুন</a>
    </div>
  </section>
