<?php
declare(strict_types=1);

/**
 * Health Landing - Features & Pricing Section Component
 * Extracted from landing/health.php (Rule 3 Modularization: < 60 lines).
 */
?>
  <!-- FEATURES SECTION -->
  <section class="py-16 bg-brand-light/30">
    <div class="container mx-auto px-4">
      <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-brand-dark heading-font">কার্যকারিতা সমূহ</h2>
        <div class="h-1 w-20 bg-cta mx-auto mt-2 rounded"></div>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
        <?php foreach ($features as $f): ?><div class="bg-white p-6 rounded-2xl text-center shadow-sm border-b-4 border-<?= $f['color'] ?> hover:-translate-y-2 transition"><i class="fa-solid <?= $f['icon'] ?> text-4xl text-<?= $f['color'] ?> mb-3"></i><h3 class="font-bold text-gray-800"><?= $f['title'] ?></h3></div><?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- PRICING SECTION -->
  <section class="py-16 bg-white">
    <div class="container mx-auto px-4">
      <div class="text-center mb-16">
        <h2 class="text-3xl lg:text-4xl font-bold text-gray-900 heading-font">সাশ্রয়ী প্যাকেজ সমূহ</h2>
        <p class="text-gray-500 mt-2">আপনার প্রয়োজন অনুযায়ী বেছে নিন</p>
      </div>
      <div class="grid lg:grid-cols-2 gap-8 max-w-4xl mx-auto">
        <div class="border-2 border-brand/20 rounded-3xl p-8 relative hover:border-brand transition shadow-lg">
            <h3 class="text-2xl font-bold text-brand-dark">১ মাসের কোর্স</h3>
            <p class="text-sm text-gray-500 mb-6">নতুনদের জন্য সেরা</p>
            <div class="flex items-baseline gap-3 mb-6">
                <span class="text-4xl font-extrabold text-brand">৭৯০৳</span>
                <span class="text-gray-400 line-through">১৫০০৳</span>
            </div>
            <ul class="check-list text-gray-600 mb-8"><li><i class="fa-solid fa-check"></i> ১টি ফাইল (ন্যাচারাল সাপ্লিমেন্ট)</li><li><i class="fa-solid fa-check"></i> রুচি ও ওজন বাড়াতে সহায়ক</li><li><i class="fa-solid fa-check"></i> ফ্রি হোম ডেলিভারি</li></ul>
            <a href="#checkout" class="block w-full py-4 bg-brand-light text-brand-dark font-bold text-center rounded-xl hover:bg-brand hover:text-white transition">
                অর্ডার করুন
            </a>
        </div>

        <div class="border-4 border-cta rounded-3xl p-8 relative shadow-2xl transform lg:-translate-y-4 bg-white">
            <div class="absolute top-0 right-0 bg-cta text-white text-xs font-bold px-4 py-1.5 rounded-bl-xl uppercase tracking-wider">Most Popular</div>
            <h3 class="text-2xl font-bold text-gray-900">২ মাসের স্থায়ী কোর্স</h3>
            <p class="text-sm text-gray-500 mb-6">ফুল রেজাল্ট পেতে এটি সেরা</p>
            <div class="flex items-baseline gap-3 mb-6">
                <span class="text-5xl font-extrabold text-cta">১৩০০৳</span>
                <span class="text-gray-400 line-through">২৫০০৳</span>
            </div>
            <ul class="check-list text-gray-700 mb-8"><li><i class="fa-solid fa-check text-white !bg-cta"></i> ২টি ফাইল (ফুল কোর্স)</li><li><i class="fa-solid fa-check text-white !bg-cta"></i> স্থায়ীভাবে স্বাস্থ্য ঠিক রাখে</li><li><i class="fa-solid fa-check text-white !bg-cta"></i> ১২০০ টাকা সাশ্রয়!</li></ul>
            <a href="#checkout" class="pulse-orange block w-full py-4 bg-cta text-white font-bold text-center rounded-xl hover:bg-orange-700 transition shadow-orange">
                ১৩০০ টাকায় অর্ডার করুন
            </a>
        </div>
      </div>
    </div>
  </section>
