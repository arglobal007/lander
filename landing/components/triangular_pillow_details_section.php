<?php
/**
 * Triangular Slope Baby Sleeping Pillow Details Component
 * Extracted from landing/babay-pillow.php for Rule 3 Line Buffer Compliance
 *
 * @package KhajuraBazar
 * @version 3.403.0
 */
?>
  <!-- Product Image Showcase -->
  <section class="py-14 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">
      <h2 class="reveal text-4xl lg:text-5xl font-bold text-center mb-10 text-brand-dark">পিলো গ্যালারি</h2>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">

      </div>
    </div>
  </section>

  <!-- Benefits + How to use -->
  <section class="py-16 bg-base-bg">
    <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">আপনার শিশুর জন্য উপকারিতা</h3>
        <ul class="space-y-2 text-base text-base-text font-medium">
          <?php foreach(['পেডিয়াট্রিশিয়ান ও বিশেষজ্ঞদের পরামর্শ অনুযায়ী ডিজাইন', 'অ্যালার্জি-প্রুফ হাই-ডেনসিটি মেমোরি ফোম', '১০০% সফট সুতি ওয়াশেবল কভার', 'শিশুর গড়াগড়ি প্রতিরোধক অ্যাডজাস্টেবল সাইড বালিশ', 'জিরো প্রেশার স্পাইনাল সাপোর্ট'] as $t): ?>
            <li class="flex gap-2.5"><i class="fa-solid fa-circle-check text-accent-green text-lg mt-0.5"></i> <?php echo $t; ?></li>
          <?php endforeach; ?>
        </ul>
        <a href="#checkout" class="mt-4 inline-block bg-brand text-white text-xl px-8 py-3 rounded-xl font-semibold shadow-soft hover:bg-brand-dark transition">অর্ডার করতে চাই</a>
      </div>

      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">কিভাবে ব্যবহার করবেন?</h3>
        <div class="text-lg space-y-3 bg-white p-6 rounded-2xl shadow border border-brand/10">
            <p><strong class="text-brand">১.</strong> পিলোটি একটি সমতল ও নিরাপদ স্থানে বিছিয়ে রাখুন।</p>
            <p><strong class="text-brand">২.</strong> শিশুকে ধীরে ধীরে মাথা এবং শরীর সাপোর্ট দিয়ে পিলোর উপর শুইয়ে দিন।</p>
            <p><strong class="text-brand">৩.</strong> ব্যবহারের পর হালকা সাবান ও পানি দিয়ে পরিষ্কার করে শুকিয়ে নিন।</p>
        </div>
        <div>
          <img src="storage/uploads/pillows/how-to-use.jpg" alt="কিভাবে ব্যবহার করবেন" class="rounded-2xl shadow-lg">
        </div>
      </div>
    </div>
  </section>

  <!-- Messenger Review Section -->
  <section class="py-14 bg-white">
    <div class="max-w-6xl mx-auto px-4">
      <!-- Why Buy From Us Section -->
  <section class="py-14 bg-base-bg">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-4xl font-bold text-brand-dark">আমাদের থেকে কেন নিবেন?</h2>
      <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach([['fa-city', 'ঢাকার ভিতরে', '১–২ দিন'], ['fa-route', 'ঢাকার বাইরে', '২–৩ দিন'], ['fa-calendar-day', 'ডেলিভারি শুরু', 'অর্ডারের পরদিন']] as $d): ?>
        <div class="reveal bg-white rounded-2xl p-5 border border-brand/10 shadow-sm text-center">
          <i class="fa-solid <?php echo $d[0]; ?> text-brand text-2xl"></i>
          <p class="mt-2 text-lg font-semibold"><?php echo $d[1]; ?></p>
          <p class="text-sm text-base-text/70"><?php echo $d[2]; ?></p>
        </div>
        <?php endforeach; ?>
      </div></div></section>
