<?php
/**
 * Sukdeb Baby Pillow Specs & Color Showcase Component
 * FAANG Modular Component Architecture
 */
if (!function_exists('img_url')) {
    function img_url($name) {
        return '/../storage/uploads/media/' . $name;
    }
}
?>
  <section class="py-24 bg-white">
      <div class="container mx-auto px-6">
          <div class="text-center max-w-3xl mx-auto mb-20 reveal">
              <h2 class="text-4xl md:text-5xl font-heading font-black text-dark mb-6">আমাদের প্রিমিয়াম কালারগুলো দেখুন</h2>
              <p class="text-slate-500 text-lg">প্রতিটি কালারই বাচ্চার কোমল ত্বকের সাথে মানানসই এবং আকর্ষণীয়।</p>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-3 gap-10 reveal">
              <div class="group"><div class="overflow-hidden rounded-[40px] shadow-lg border-4 border-white transition-all group-hover:shadow-2xl"><img src="<?php echo img_url('media_20260423_034323_65771e3c.jpeg'); ?>" class="w-full h-auto transform group-hover:scale-110 transition duration-700"></div><h3 class="text-2xl font-black text-center mt-6 text-slate-800">গ্লসি রোজ পিঙ্ক</h3></div>
              <div class="group"><div class="overflow-hidden rounded-[40px] shadow-lg border-4 border-white transition-all group-hover:shadow-2xl"><img src="<?php echo img_url('media_20260423_034326_d597ad68.jpeg'); ?>" class="w-full h-auto transform group-hover:scale-110 transition duration-700"></div><h3 class="text-2xl font-black text-center mt-6 text-slate-800">স্কাই বেবি ব্লু</h3></div>
              <div class="group"><div class="overflow-hidden rounded-[40px] shadow-lg border-4 border-white transition-all group-hover:shadow-2xl"><img src="<?php echo img_url('media_20260423_034331_cb114c79.jpeg'); ?>" class="w-full h-auto transform group-hover:scale-110 transition duration-700"></div><h3 class="text-2xl font-black text-center mt-6 text-slate-800">সফট মিল্কি হোয়াইট</h3></div>
          </div>
      </div>
  </section>

  <section class="py-24 bg-slate-900 text-white overflow-hidden relative">
      <div class="absolute top-0 right-0 w-96 h-96 bg-primary/20 rounded-full blur-[120px]"></div>
      <div class="absolute bottom-0 left-0 w-96 h-96 bg-accent/20 rounded-full blur-[120px]"></div>
      
      <div class="container mx-auto px-6 relative z-10">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-12 reveal">
              <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 backdrop-blur-md"><div class="text-primary text-5xl mb-6"><i class="fa-solid fa-wind"></i></div><h4 class="text-2xl font-black mb-4">ব্রিদেবল মেশ</h4><p class="text-slate-400">পিছনের অংশে উন্নত মেশ কাপড় দেওয়া হয়েছে যা বাতাস চলাচলে সাহায্য করে, ফলে বাচ্চা ঘেমে যায় না।</p></div>
              <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 backdrop-blur-md"><div class="text-accent text-5xl mb-6"><i class="fa-solid fa-shield-heart"></i></div><h4 class="text-2xl font-black mb-4">মাথার শেপ সুরক্ষা</h4><p class="text-slate-400">মাঝখানে বিশেষ গর্ত থাকায় বাচ্চার মাথা চ্যাপ্টা হয় না এবং ঘাড়ের হাড় সুরক্ষিত থাকে।</p></div>
              <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 backdrop-blur-md"><div class="text-highlight text-5xl mb-6"><i class="fa-solid fa-leaf"></i></div><h4 class="text-2xl font-black mb-4">অর্গানিক কটন</h4><p class="text-slate-400">১০০% অর্গানিক কটন ও প্রিমিয়াম পার্ল কটন দিয়ে তৈরি, যা বাচ্চার ত্বকের জন্য পুরোপুরি নিরাপদ।</p></div>
          </div>
      </div>
  </section>
