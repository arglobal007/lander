<?php
declare(strict_types=1);

/**
 * Winter Combo 25-piece Package Details & Delivery Timeline Section
 * Extracted from baby-naksi-katha-winter-blue.php (Global Rule 3: < 60 lines).
 */
?>
  <!-- Package Details Section (requested structure) -->
  <section class="py-14 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">
      <div class="reveal text-center mb-10">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-brand-dark leading-tight">
          <span class="text-brand">মাত্র ১৬৫০৳</span>—২৫টি আইটেমের ছবি ও বিবরণ
        </h2>
        <p class="mt-3 text-lg text-slate-600">সবগুলো একসাথে—শীতের সম্পূর্ণ প্রস্তুতি</p>
      </div>

      <!-- Grid items (2 col on phone) -->
      <div class="reveal grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <?php foreach([
          ['🥀 ৫ পিস ন্যাপি', '/../storage/uploads/media/8-c55db1.jpg', 'ন্যাপি'],
          ['🌹 ৫ পিসের টুপি সেট', '/../storage/uploads/media/10-130fac.jpg', 'টুপি সেট'],
          ['💥 ইউরিন ম্যাট', '/../storage/uploads/media/7-4a4272.jpg', 'ইউরিন ম্যাট'],
          ['💫 বেবি ব্লাংকেট', '/../storage/uploads/media/9-676563.jpg', 'বেবি ব্লাংকেট']
        ] as $it): ?>
        <div class="text-center">
          <h4 class="text-base font-bold text-slate-800 mb-2"><?php echo $it[0]; ?></h4>
          <a href="<?php echo $it[1]; ?>" class="glightbox block" data-gallery="pkg"><img src="<?php echo $it[1]; ?>" class="w-full rounded-xl shadow" alt="<?php echo $it[2]; ?>" loading="lazy"></a>
        </div>
        <?php endforeach; ?>
      </div>
      <!-- Single centered card -->
      <div class="reveal flex justify-center mt-8">
        <div class="w-full max-w-md text-center">
          <h4 class="text-xl font-bold text-slate-800 mb-3">🍀 ৮ পিসের রোমাল সেট</h4>
          <a href="/../storage/uploads/media/8-36eb0d.jpg" class="glightbox block" data-gallery="pkg">
            <img src="/../storage/uploads/media/8-36eb0d.jpg" class="w-full rounded-xl shadow" alt="রোমাল সেট" loading="lazy">
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Delivery Times -->
  <section class="py-14 bg-brand-light/50">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-4xl font-bold text-brand-dark">⏲ ডেলিভারি সময়</h2>
      <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach([['fa-city', 'ঢাকার ভিতরে', '১–২ দিন'], ['fa-route', 'ঢাকার বাইরে', '২–৩ দিন'], ['fa-calendar-day', 'ডেলিভারি শুরু', 'অর্ডারের পরদিন']] as $d): ?>
        <div class="reveal bg-white rounded-2xl p-5 border border-slate-200 shadow-sm text-center">
          <i class="fa-solid <?php echo $d[0]; ?> text-brand text-2xl"></i>
          <p class="mt-2 text-lg font-semibold"><?php echo $d[1]; ?></p>
          <p class="text-sm text-slate-600"><?php echo $d[2]; ?></p>
        </div>
        <?php endforeach; ?>
      </div></div></section>
