<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

$features = [
    ['count' => '৪', 'title' => 'পিস সুতি কাথা', 'desc' => '(সাইজ ৩২/২৬ ইঞ্চি)'],
    ['count' => '৪', 'title' => 'পিস নিমা', 'desc' => '(সফট কটন)'],
    ['count' => '৪', 'title' => 'পিস ন্যাপি', 'desc' => '(ওয়াশেবল)'],
    ['count' => '১', 'title' => 'পিস ক্যাপ টাওয়াল', 'desc' => '(মাথা মোছার জন্য)'],
    ['count' => '১', 'title' => 'পিস ইউরিন ম্যাট', 'desc' => '(লিক-প্রুফ)'],
    ['count' => '৮', 'title' => 'পিস বেবি রুমাল', 'desc' => '(নরম সুতি)']
];
$gallery = [
    'media_20260925_185004_1b501b7e.jpeg', 'media_20260925_185008_ff97dad5.jpeg',
    'media_20260925_185013_c5f3d444.jpeg', 'media_20260925_185018_ed14c8bd.jpeg',
    'media_20260925_185022_b2348208.jpeg', 'media_20260925_185026_bba6bcd6.jpeg'
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>এক্সক্লুসিভ বেবি প্যাকেজ - মিষ্টি রাণী শপ (১৫০০৳)</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" /><link rel="alternate icon" href="/favicon.ico" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  
  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/><link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;600;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root {
      --brand: #16A34A; --brand-dark: #15803D; --brand-light: #DCFCE7; 
      --text-main: #111827; --text-muted: #4B5563;
    }
    html, body { width: 100%; margin: 0; padding: 0; }
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F3F4F6; color: var(--text-main); -webkit-font-smoothing: antialiased; }
    .main-wrapper { overflow-x: hidden; width: 100%; position: relative; }
    .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s all cubic-bezier(0.5, 0, 1); }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .btn-main {
      background-color: var(--brand); color: white; transition: all 0.3s ease;
      box-shadow: 0 4px 6px -1px rgba(22, 163, 74, 0.3), 0 2px 4px -1px rgba(22, 163, 74, 0.06);
    }
    .btn-main:hover {
      background-color: var(--brand-dark); transform: translateY(-2px);
      box-shadow: 0 10px 15px -3px rgba(22, 163, 74, 0.4), 0 4px 6px -2px rgba(22, 163, 74, 0.1);
    }
    .feature-box {
      background: white; border-radius: 12px; padding: 16px 20px; display: flex;
      align-items: center; gap: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);
      border-left: 4px solid var(--brand);
    }
  </style>
</head>
<body>
<?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

<div class="main-wrapper">
  <!-- Top Bar -->
  <div class="bg-gradient-to-r from-emerald-600 to-green-700 text-white text-center py-2.5 px-4 font-bold text-sm tracking-wide shadow-sm flex items-center justify-center gap-2">
    <i class="fa-solid fa-gift animate-bounce"></i> মিষ্টি রাণী শপ মেগা অফার: সারা বাংলাদেশে ক্যাশ অন হোম ডেলিভারি একদম ফ্রি!
  </div>

  <!-- Hero Section -->
  <section class="bg-gradient-to-b from-white via-green-50/20 to-white pt-8 pb-12 border-b border-gray-100">
    <div class="container mx-auto px-4 max-w-4xl text-center">
      <span class="inline-flex items-center gap-2 bg-emerald-100 text-emerald-800 text-xs md:text-sm font-bold px-4 py-1.5 rounded-full mb-4">
        <i class="fa-solid fa-shield-heart"></i> মিষ্টি রাণী শপ - প্রিমিয়াম এক্সক্লুসিভ কালেকশন
      </span>
      <h1 class="text-3xl md:text-5xl font-extrabold text-[#1F2937] leading-tight mb-4 font-['Anek_Bangla']">
        নবজাতক সোনামণির সম্পূর্ণ যত্ন ও সুরক্ষায় <br class="hidden md:inline"/>
        <span class="text-[#16A34A]">২২ পিসের এক্সক্লুসিভ মেগা প্যাকেজ</span>
      </h1>
      <p class="text-gray-600 text-base md:text-lg mb-8 max-w-2xl mx-auto">
        ১০০% নরম সুতি কাপড়ে তৈরি অত্যন্ত আরামদায়ক ও সংবেদনশীল ত্বকের জন্য সম্পূর্ণ নিরাপদ প্যাকেজ।
      </p>

      <!-- Video / Hero Media Embed -->
      <div class="relative rounded-2xl overflow-hidden shadow-2xl border-4 border-white mb-8 mx-auto max-w-2xl bg-black">
        <div class="aspect-video w-full flex items-center justify-center">
           <video class="w-full h-full object-cover" controls autoplay muted loop playsinline preload="metadata" poster="/../storage/uploads/media/media_20260925_185004_1b501b7e.jpeg">
             <source src="/../storage/uploads/media/video_20260925_190708_d1066c92.mp4" type="video/mp4">
             Your browser does not support video.
           </video>
        </div>
      </div>

      <!-- Price & Order CTA Bar -->
      <div class="bg-white rounded-2xl shadow-xl p-6 border border-gray-100 flex flex-col md:flex-row items-center justify-between gap-6 max-w-2xl mx-auto"><div class="text-center md:text-left"><span class="text-gray-400 line-through text-lg font-bold">২৪০০৳</span><div class="flex items-center justify-center md:justify-start gap-2"><span class="text-3xl md:text-4xl font-black text-[#16A34A] leading-none">১৫০০৳</span><span class="bg-emerald-100 text-emerald-700 text-xs font-black px-2.5 py-1 rounded-full uppercase">ফ্রি ডেলিভারি</span></div></div><a href="#checkout" class="btn-main w-full md:w-auto px-8 py-3.5 rounded-xl font-bold text-lg flex items-center justify-center gap-3"><i class="fa-solid fa-bag-shopping"></i> সরাসরি অর্ডার করুন</a></div>
    </div>
  </section>

  <!-- Package Elements List -->
  <section class="py-12 bg-white">
    <div class="container mx-auto px-4 max-w-4xl">
      <div class="text-center mb-10 reveal">
        <h2 class="text-2xl md:text-3xl font-black text-[#1F2937] mb-2 font-['Anek_Bangla']">প্যাকেজে যা যা পাচ্ছেন</h2>
        <div class="w-20 h-1 bg-[#16A34A] mx-auto rounded-full"></div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8"><?php foreach ($features as $f): ?><div class="feature-box reveal"><div class="w-12 h-12 rounded-full bg-emerald-50 text-[#16A34A] flex items-center justify-center font-black text-xl shrink-0"><?= $f['count'] ?></div><div><h4 class="font-bold text-gray-800 text-lg leading-tight"><?= $f['title'] ?></h4><span class="text-xs text-gray-500 font-semibold"><?= $f['desc'] ?></span></div></div><?php endforeach; ?></div>
    </div>
  </section>

  <!-- Photo Gallery Grid -->
  <section class="py-12 bg-gray-50 border-t border-b border-gray-100">
    <div class="container mx-auto px-4 max-w-4xl">
      <div class="text-center mb-10 reveal">
        <h2 class="text-2xl md:text-3xl font-black text-[#1F2937] mb-2 font-['Anek_Bangla']">প্রোডাক্টের রিয়েল ছবি সমূহ</h2>
        <p class="text-gray-500 text-sm">বাস্তবে পণ্যটি দেখতে কেমন তা দেখে অর্ডার নিশ্চিত করুন</p>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-4">
        <?php foreach ($gallery as $img): ?>
        <div class="rounded-xl overflow-hidden shadow-sm bg-white border border-gray-200 reveal aspect-square group">
          <img src="/../storage/uploads/media/<?= $img ?>" alt="বেবি কালেকশন" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Quality Assurance Section -->
  <section class="py-12 bg-white">
    <div class="container mx-auto px-4 max-w-4xl">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
        <div class="p-6 rounded-2xl bg-emerald-50/50 border border-emerald-100 reveal">
          <div class="w-14 h-14 mx-auto mb-4 bg-emerald-100 text-[#16A34A] rounded-full flex items-center justify-center text-2xl">
            <i class="fa-solid fa-feather-pointed"></i>
          </div>
          <h4 class="font-black text-gray-900 text-lg mb-2">১০০% কটন ফেব্রিক</h4>
          <p class="text-xs text-gray-600 leading-relaxed">বাচ্চার নরম ও স্পর্শকাতর ত্বকের জন্য শতভাগ নিরাপদ ও ঘাম শোষণকারী কাপড়ে তৈরি।</p>
        </div>
        <div class="p-6 rounded-2xl bg-emerald-50/50 border border-emerald-100 reveal">
          <div class="w-14 h-14 mx-auto mb-4 bg-emerald-100 text-[#16A34A] rounded-full flex items-center justify-center text-2xl">
            <i class="fa-solid fa-truck-fast"></i>
          </div>
          <h4 class="font-black text-gray-900 text-lg mb-2">ফ্রি হোম ডেলিভারি</h4>
          <p class="text-xs text-gray-600 leading-relaxed">সারা বাংলাদেশের যেকোনো প্রান্তে সরাসরি হোম ডেলিভারি একদম সম্পূর্ণ ফ্রি।</p>
        </div>
        <div class="p-6 rounded-2xl bg-emerald-50/50 border border-emerald-100 reveal">
          <div class="w-14 h-14 mx-auto mb-4 bg-emerald-100 text-[#16A34A] rounded-full flex items-center justify-center text-2xl">
            <i class="fa-solid fa-box-open"></i>
          </div>
          <h4 class="font-black text-gray-900 text-lg mb-2">চেক করে পেমেন্ট</h4>
          <p class="text-xs text-gray-600 leading-relaxed">ডেলিভারিম্যানের সামনে পার্সেল খুলে গুণমান দেখে শতভাগ নিশ্চিত হয়ে মূল্য পরিশোধ করুন।</p>
        </div>
      </div>
    </div>
  </section>

  <!-- CTA Banner -->
  <section class="bg-gradient-to-r from-emerald-700 to-green-800 text-white py-10 px-4">
      <div class="container mx-auto max-w-3xl text-center">
          <h3 class="text-2xl md:text-3xl font-black mb-3 font-['Anek_Bangla']">সীমিত সময়ের জন্য অফারটি চালু রয়েছে</h3>
          <p class="text-emerald-100 text-sm md:text-base mb-6">স্টক ফুরিয়ে যাওয়ার আগেই আপনার সোনামণির প্যাকেজটি এখনই বুকিং করে নিন</p>
          <a href="#checkout" class="inline-flex items-center gap-2 bg-white text-[#15803D] hover:bg-emerald-50 font-black px-8 py-3.5 rounded-full shadow-lg transition-transform hover:scale-105">
              <i class="fa-solid fa-cart-arrow-down text-lg"></i> এখনই অর্ডার সম্পন্ন করুন
          </a>
          <p class="text-xs font-bold text-gray-300 uppercase tracking-widest mt-4">ক্যাশ অন ডেলিভারি | কোনো অগ্রিম পেমেন্ট লাগবে না</p>
      </div>
  </section>

  <!-- CHECKOUT TARGET ANCHOR -->
  <div id="checkout" class="w-full bg-[#F9FAFB] pb-20">
      <div class="container mx-auto px-4 max-w-4xl text-center">
          <div class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-gray-200">
              <h3 class="text-xl md:text-2xl font-black text-[#1F2937] mb-6 border-b border-gray-100 pb-4">অর্ডার করতে নিচের ফর্মটি পূরণ করুন</h3>
              <!-- ORDER_FORM_PLACEHOLDER -->
          </div>
      </div>
  </div>

  <!-- WhatsApp Floating Button -->
  <a href="https://wa.me/8801836291136" target="_blank" class="fixed bottom-6 right-6 bg-[#25D366] text-white px-5 py-3 rounded-full shadow-lg font-bold flex items-center gap-2 hover:bg-[#128C7E] transition-colors z-50" aria-label="WhatsApp Chat">
      <i class="fa-brands fa-whatsapp text-xl"></i> চ্যাট করুন
  </a>

  <!-- Sticky Bottom CTA for Mobile -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white shadow-[0_-5px_15px_rgba(0,0,0,0.1)] z-40 px-4 py-3 md:hidden flex items-center justify-between transition-transform duration-300 translate-y-full border-t border-gray-200">
      <div class="flex flex-col">
          <span class="text-[10px] text-gray-500 font-bold">ফ্রি ডেলিভারি</span>
          <div class="flex items-center gap-1">
              <span class="text-xl font-black text-[#16A34A] leading-none">১৫০০৳</span>
          </div>
      </div>
      <a href="#checkout" class="btn-main px-6 py-2.5 rounded-lg font-bold text-sm flex items-center gap-2">
          অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
      </a>
  </div>

</div> <!-- End Main Wrapper -->

  <script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => { 
            if (entry.isIntersecting) entry.target.classList.add('active'); 
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    const stickyBar = document.getElementById('sticky-bar');
    const checkoutTarget = document.getElementById('checkout');
    
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutTarget) return;
        const rect = checkoutTarget.getBoundingClientRect();
        const hasScrolled = window.scrollY > 300; 
        if (rect.top <= window.innerHeight || !hasScrolled) {
            stickyBar.classList.add('translate-y-full');
        } else {
            stickyBar.classList.remove('translate-y-full');
        }
    });
    window.dispatchEvent(new Event('scroll'));
  </script>

<?php
require_once __DIR__ . '/../includes/landing_checkout_helper.php';
baby_katha_render_landing_checkout(__FILE__);
?>
</body>
</html>
