<?php
/**
 * Rana Mithay Landing Page - Items Showcase & Photo Gallery Component
 * Extracted for FAANG Rule 3 Modular Architecture compliance.
 */
defined('BASE_URL') || exit('Direct access not permitted');
?>
  <!-- Items Showcase -->
  <section class="py-20 bg-white relative">
      <div class="max-w-7xl mx-auto px-4">
          <div class="text-center mb-16 reveal">
              <span class="text-brand font-bold tracking-widest uppercase text-sm">Delicious Menu</span>
              <h2 class="text-4xl md:text-5xl font-heading font-bold text-gray-900 mt-2">এক বক্সে <span class="text-brand">৭টি রাজকীয়</span> আইটেম</h2>
              <div class="w-24 h-1.5 bg-gradient-to-r from-brand to-yellow-400 mx-auto mt-6 rounded-full"></div>
          </div>
          <div class="flex flex-col lg:flex-row gap-10 items-start reveal">
              <div class="w-full lg:w-1/2 order-2 lg:order-1">
                  <div class="bg-orange-50 rounded-3xl p-8 border border-orange-100 shadow-inner">
                      <div class="space-y-4">
                          <?php foreach ($comboItems as $item): ?>
                          <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow-sm hover:shadow-md transition">
                              <span class="font-bold text-gray-700 text-lg flex items-center gap-2"><i class="fa-solid fa-circle-check text-brand"></i> <?= htmlspecialchars($item['name']) ?></span>
                              <span class="bg-brand text-white px-3 py-1 rounded-full text-sm font-bold"><?= htmlspecialchars($item['qty']) ?></span>
                          </div>
                          <?php endforeach; ?>
                      </div>
                  </div>
              </div>
              <div class="w-full lg:w-1/2 grid grid-cols-2 gap-4 order-1 lg:order-2">
                  <div class="space-y-4 mt-8">
                      <img src="<?= img_url('media_20260129_033513_b28918cb.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-48 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 1">
                      <img src="<?= img_url('media_20260129_033516_54e1b134.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-64 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 2">
                  </div>
                  <div class="space-y-4">
                      <img src="<?= img_url('media_20260129_033520_616284b1.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-64 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 3">
                      <img src="<?= img_url('media_20260129_033524_c5bf196c.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-48 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 4">
                  </div>
              </div>
          </div>
      </div>
  </section>

  <!-- Photo Gallery -->
  <section class="py-20 bg-gradient-to-b from-orange-50 to-white">
      <div class="max-w-7xl mx-auto px-4">
        <div class="text-center mb-12 reveal">
            <h2 class="text-3xl md:text-5xl font-heading font-bold text-gray-900">গ্যালারি থেকে দেখুন</h2>
            <p class="text-gray-600 mt-2">কোনো এডিট ছাড়া সরাসরি মোবাইল ক্যামেরায় তোলা ছবি</p>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 reveal">
            <?php foreach ($galleryImages as $img): ?>
            <a href="<?= img_url($img); ?>" class="glightbox block overflow-hidden rounded-xl shadow-md border border-gray-200 group relative">
                <img src="<?= img_url($img); ?>" class="w-full aspect-square object-cover transition duration-700 group-hover:scale-110" alt="Gallery Photo">
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                    <i class="fa-solid fa-plus text-white text-3xl"></i>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
      </div>
  </section>
