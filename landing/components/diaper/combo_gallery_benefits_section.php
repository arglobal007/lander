<?php
/**
 * Diaper Combo Landing Page - Gallery, Benefits & Special Offer Section
 * Extracted for FAANG Rule 3 Modular Architecture compliance.
 */
defined('BASE_URL') || exit('Direct access not permitted');
?>
  <!-- Product Gallery Section -->
  <section class="py-12 bg-base-bg">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-10">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-3">আমাদের প্রোডাক্ট গ্যালারি</h2>
        <p class="text-lg text-gray-600">ছবিতে ট্যাপ করলে বড় হয়ে দেখাবে।</p>
      </div>

      <div class="bg-white p-6 rounded-3xl shadow-xl border border-gray-200">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
          <?php
            $galleryImages = [
              'https://khajurabazar.store/storage/uploads/media/media_20260525_033923_4b232392.png',
              'https://khajurabazar.store/storage/uploads/media/media_20260525_033917_de557ad5.jpg',
              'https://khajurabazar.store/storage/uploads/media/media_20260525_033913_1c88b44b.jpg',
              $assetBase . '/storage/uploads/media/media_20251119_013140_bfeade39.jpg'
            ];
            $idx = 1;
            foreach ($galleryImages as $img): ?>
          <div class="rounded-2xl border border-gray-200 shadow-sm hover:shadow-lg overflow-hidden transform hover:scale-105 transition duration-300 bg-gray-50 flex flex-col">
            <div class="flex items-center justify-center py-2 bg-green-50 border-b border-green-100">
                <span class="text-green-800 font-bold text-sm sm:text-base">ছবি <?php echo $idx; ?></span>
            </div>
            <a href="<?php echo htmlspecialchars($img); ?>" class="glightbox flex-grow flex items-center justify-center p-3" data-gallery="product-gallery">
              <img src="<?php echo htmlspecialchars($img); ?>" alt="Product <?php echo $idx; ?>" class="w-full h-32 sm:h-48 md:h-56 object-contain rounded-xl" />
            </a>
          </div>
          <?php $idx++; endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- Benefits Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের থেকে কিনবেন?</h2>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php
          $benefits = [
            '100% রঙ ও কোয়ালিটি গ্যারান্টি', 
            '100% কটন ফ্যাব্রিক্স · কেমিকেল ফ্রি', 
            'সম্পূর্ণ ওয়াটার প্রুফ · পানি লিক করবে না', 
            'অগ্রিম টাকা নয় · ক্যাশ অন ডেলিভারি', 
            'সারা দেশে ফ্রি হোম ডেলিভারি', 
            'অন্যান্য ডায়াপারের মত বারবার কিনতে ঝামেলা নেই'
          ];
          foreach ($benefits as $benefit):
        ?>
        <div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-2xl"><i class="fa-solid fa-circle-check"></i></span>
          <p class="text-gray-900 font-semibold text-lg"><?php echo htmlspecialchars($benefit); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Special Offer Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-2xl mx-auto px-6">
      <div class="bg-white rounded-3xl shadow-xl p-10 flex flex-col items-center text-center border-4 border-green-100">
          <div class="inline-block bg-green-100 text-green-800 px-6 py-2 rounded-full font-bold mb-6 text-xl">🔥 স্পেশাল কম্বো অফার</div>
          <h2 class="text-5xl font-extrabold text-gray-900 mb-4">৬ পিস প্যান্ট ডায়পার</h2>
          <p class="text-4xl font-extrabold text-green-600 mb-4">মাত্র ৯৫০ টাকা</p>
          <a href="#checkout" class="w-full bg-green-600 text-white font-bold text-2xl px-10 py-5 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">🛒 এখনই অর্ডার করুন</a>
      </div>
    </div>
  </section>
