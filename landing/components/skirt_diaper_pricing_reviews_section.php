<?php
declare(strict_types=1);

/**
 * Skirt Diaper Pricing & Reviews Section
 * Renders uniform pricing by size and verified customer testimonials.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.424.0
 */
?>
  <!-- Pricing & Sizes Section -->
  <section class="py-20 bg-rose-50/30">
      <div class="container mx-auto px-4">
          <div class="max-w-2xl mx-auto text-center mb-14 reveal">
              <div class="inline-block bg-accent/10 text-accent font-bold px-4 py-1.5 rounded-full text-sm mb-4">LIMITED TIME OFFER</div>
              <h2 class="text-3xl md:text-4xl font-heading font-black mb-4 text-slate-800">সব সাইজের দাম সমান!</h2>
              <p class="text-slate-600 text-lg">০ থেকে ৭ বছর বয়সের বাচ্চাদের জন্য পারফেক্ট সাইজ বেছে নিন</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 max-w-6xl mx-auto">
              <?php foreach ($sizes as $index => $item): ?>
              <div onclick="selectSkirtSize('<?= $item['size'] ?>')" class="p-6 sm:p-8 rounded-[30px] bg-white border-2 border-slate-100 text-center premium-card relative reveal cursor-pointer hover:border-brand transition-all flex flex-col justify-between" style="transition-delay: <?= $index * 0.1 ?>s">
                  <?php if ($item['popular']): ?>
                  <div class="absolute -top-3 left-1/2 transform -translate-x-1/2 bg-gradient-to-r from-accent to-pink-500 text-white text-[10px] font-black uppercase px-3 py-1 rounded-full shadow-md whitespace-nowrap">Most Popular</div>
                  <?php endif; ?>
                  <div>
                      <span class="text-slate-400 font-bold uppercase text-sm tracking-wider"><?= $item['age'] ?></span>
                      <h3 class="text-4xl font-heading font-black my-3 text-slate-800"><?= $item['size'] ?> <span class="text-xl">সাইজ</span></h3>
                      <div class="border-t border-dashed border-slate-200 my-3"></div>
                      <p class="text-3xl font-black text-brand">৯৯৯৳</p>
                      <p class="text-xs text-green-600 font-bold mt-1">ফ্রি ডেলিভারি</p>
                  </div>
                  <button type="button" onclick="event.stopPropagation(); selectSkirtSize('<?= $item['size'] ?>');" class="mt-4 w-full py-2.5 px-3 rounded-2xl bg-gradient-to-r from-brand to-brandLight hover:from-teal-700 hover:to-teal-600 text-white font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all duration-200 flex items-center justify-center gap-1.5 cursor-pointer">
                      <span>এই সাইজটি নিন</span> <i class="fa-solid fa-cart-shopping text-xs"></i>
                  </button>
              </div>
              <?php endforeach; ?>
          </div>
          <div class="text-center mt-12 reveal">
             <a href="#checkout" class="inline-flex items-center gap-2 text-brand font-bold hover:text-brandLight transition-colors text-lg">
                 আপনার সাইজটি অর্ডার করতে এখানে ক্লিক করুন <i class="fa-solid fa-arrow-down animate-bounce"></i>
             </a>
          </div>
      </div>
  </section>

  <!-- Social Proof / Reviews Section -->
  <section class="py-20 bg-white">
      <div class="container mx-auto px-4">
          <div class="text-center mb-12 reveal">
              <h2 class="text-3xl md:text-4xl font-heading font-black text-slate-800">মায়েদের মতামত</h2>
              <p class="text-slate-500 mt-2">যারা ব্যবহার করেছেন তারা কী বলছেন?</p>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-6xl mx-auto">
              <?php foreach ($reviews as $rev): ?><div class="bg-slate-50 p-6 rounded-3xl reveal border border-slate-100 relative"><i class="fa-solid fa-quote-right absolute top-6 right-6 text-4xl text-slate-200"></i><div class="text-gold text-sm mb-3"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star<?= $rev['rating'] == 4.5 ? '-half-stroke' : '' ?>"></i></div><p class="text-slate-600 mb-4 font-medium italic">"<?= htmlspecialchars($rev['text']) ?>"</p><div class="flex items-center gap-3"><div class="w-10 h-10 <?= $rev['bg'] ?> rounded-full flex items-center justify-center <?= $rev['color'] ?> font-bold"><?= $rev['avatar'] ?></div><div><h4 class="font-bold text-slate-800 text-sm"><?= htmlspecialchars($rev['name']) ?></h4><span class="text-xs text-green-600 font-bold"><i class="fa-solid fa-circle-check"></i> ভেরিফাইড ক্রেতা</span></div></div></div><?php endforeach; ?>
          </div>
      </div>
  </section>
