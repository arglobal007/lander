<?php
/**
 * Naksi Katha Landing Page - Features & Package Summary Component
 * Extracted for FAANG Rule 3 Modular Architecture compliance.
 */
defined('BASE_URL') || exit('Direct access not permitted');
?>
  <!-- Feature 2: Nappy & Nima -->
  <section class="py-16 bg-brand-light/40 relative border-y border-blue-50">
      <div class="max-w-6xl mx-auto px-4">
          <div class="flex flex-col md:flex-row items-center gap-12 reveal">
              <div class="w-full md:w-1/2">
                  <div class="w-12 h-1 bg-accent mb-4"></div>
                  <h3 class="text-3xl md:text-4xl font-bold text-slate-900 mb-5">৫ পিস ন্যাপি ও ৫ পিস নিমা</h3>
                  <p class="text-lg text-slate-600 mb-6 text-justify leading-relaxed">শিশুর আরামের জন্য আমরা দিচ্ছি ৫ পিস রিইউজেবল কটন ন্যাপি এবং ৫ পিস সুতি নিমা। গরমে ব্যবহারের জন্য সেরা।</p>
                  <ul class="space-y-3 mb-8 text-slate-700 font-medium">
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-accent text-xl"></i> ন্যাপিগুলো বারবার ধুয়ে ব্যবহার করা যায়।</li>
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-accent text-xl"></i> সুতি নিমা বা জবলা ঘরে পরার জন্য সেরা।</li>
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-accent text-xl"></i> রাফ ইউজের জন্য পারফেক্ট।</li>
                  </ul>
                  <a href="#checkout" class="inline-block text-white bg-gold-gradient px-8 py-3 rounded-full font-semibold shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5">স্টক শেষ হওয়ার আগেই কিনুন</a>
              </div>
              <div class="w-full md:w-1/2 grid grid-cols-2 gap-4">
                  <a href="<?= img_url('media_20260125_010805_d924180e.jpeg'); ?>" class="glightbox rounded-2xl overflow-hidden shadow-soft border border-white group relative"><img src="<?= img_url('media_20260125_010805_d924180e.jpeg'); ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition duration-500" alt="Nappy"><div class="absolute bottom-0 left-0 w-full bg-black/60 backdrop-blur-sm text-white text-center py-2 text-sm font-bold">৫ পিস ন্যাপি</div></a>
                  <a href="<?= img_url('media_20260125_010931_8e515e03.jpeg'); ?>" class="glightbox rounded-2xl overflow-hidden shadow-soft border border-white group relative">
                    <img src="<?= img_url('media_20260125_010931_8e515e03.jpeg'); ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition duration-500" alt="Nima">
                    <div class="absolute bottom-0 left-0 w-full bg-black/60 backdrop-blur-sm text-white text-center py-2 text-sm font-bold">৫ পিস নিমা</div>
                  </a>
              </div>
          </div>
      </div>
  </section>

  <!-- Feature 3: Accessories -->
  <section class="py-16 bg-white relative">
      <div class="max-w-6xl mx-auto px-4">
          <div class="flex flex-col md:flex-row items-center gap-12 reveal">
              <div class="w-full md:w-1/2 order-2 md:order-1 relative group">
                   <a href="<?= img_url('media_20260125_010735_36b6f75f.jpeg'); ?>" class="glightbox block rounded-3xl overflow-hidden shadow-2xl border-4 border-white relative z-10" data-gallery="accessories">
                      <img src="<?= img_url('media_20260125_010735_36b6f75f.jpeg'); ?>" class="w-full h-auto object-cover transform transition duration-700 group-hover:scale-105" alt="Full Package">
                      <div class="absolute inset-0 bg-brand-dark/20 group-hover:bg-brand-dark/40 transition flex items-center justify-center">
                          <div class="bg-white/95 text-brand-dark px-8 py-3 rounded-full font-bold shadow-2xl flex items-center gap-3 transform group-hover:scale-110 transition"><i class="fa-solid fa-images text-accent text-xl"></i> আরও ছবি দেখুন</div>
                      </div>
                   </a>
                   <div class="absolute -inset-3 bg-premium-gradient rounded-[2rem] blur-xl opacity-20 -z-10"></div>
                   <div class="hidden"><a href="<?= img_url('media_20260125_010927_c7d5ce4c.jpeg'); ?>" class="glightbox" data-gallery="accessories"></a> <a href="<?= img_url('media_20260125_010814_53c386f1.jpeg'); ?>" class="glightbox" data-gallery="accessories"></a> <a href="<?= img_url('media_20260125_010823_2dd49119.jpeg'); ?>" class="glightbox" data-gallery="accessories"></a></div>
              </div>
              <div class="w-full md:w-1/2 order-1 md:order-2">
                  <div class="w-12 h-1 bg-accent mb-4"></div>
                  <h3 class="text-3xl md:text-4xl font-bold text-slate-900 mb-5">সাথে থাকছে ক্যাপ টাওয়াল ও রুমাল</h3>
                  <p class="text-lg text-slate-600 mb-6 text-justify leading-relaxed">এই প্যাকেজে আরও থাকছে ৮ পিস সফট বেবি রুমাল, ১টি প্রিমিয়াম চায়না ক্যাপ টাওয়াল এবং ১টি ইউরিন ম্যাট।</p>
                  <div class="bg-blue-50/50 p-6 rounded-2xl border border-blue-100 shadow-sm mb-8">
                      <h4 class="font-bold text-brand-dark mb-4 border-b border-blue-200 pb-2">প্যাকেজ সামারি (২৫ পিস):</h4>
                      <div class="grid grid-cols-2 gap-y-3 gap-x-2 text-sm md:text-base text-slate-700 font-medium">
                          <span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৫ পিস সুতি কাথা</span><span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৫ পিস নিমা</span><span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৫ পিস ন্যাপি</span><span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৮ পিস রুমাল সেট</span><span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ১ পিস ক্যাপ টাওয়াল</span><span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ১ পিস ইউরিন ম্যাট</span>
                      </div>
                  </div>
                  <a href="#checkout" class="w-full block text-center text-white bg-premium-gradient hover:opacity-90 px-6 py-4 rounded-xl font-bold shadow-lg transition text-lg">অর্ডার কনফার্ম করুন - ১৬০০৳</a>
              </div>
          </div>
      </div>
  </section>
