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
  <title>এক্সক্লুসিভ বেবি প্যাকেজ - সোনামণির সম্পূর্ণ যত্ন</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  
  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;600;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root {
      --brand: #16A34A; --brand-dark: #15803D; --brand-light: #DCFCE7; 
      --text-main: #111827; --text-muted: #4B5563;
    }
    html, body { width: 100%; margin: 0; padding: 0; }
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F3F4F6; color: var(--text-main); -webkit-font-smoothing: antialiased; }
    .main-wrapper { overflow-x: hidden; width: 100%; position: relative; }
    .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s all cubic-bezier(0.5, 0, 0, 1); }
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
      transition: all 0.3s; border: 1px solid #F3F4F6;
    }
    .feature-box:hover { border-color: var(--brand-light); box-shadow: 0 4px 12px rgba(22, 163, 74, 0.1); transform: translateY(-2px); }
  </style>
</head>

<body class="antialiased selection:bg-green-500 selection:text-white">
<div class="main-wrapper">

  <!-- Countdown / Top Bar -->
  <div class="bg-[#16A34A] text-white py-2 px-4 sticky top-0 z-50 shadow-md">
    <div class="container mx-auto flex flex-col sm:flex-row items-center justify-center gap-3 md:gap-6">
        <div class="flex items-center gap-2 text-sm font-bold text-yellow-300">
            <i class="fa-solid fa-fire animate-pulse"></i> অফার শেষ হতে সময় বাকি
        </div>
        <div class="flex gap-2">
            <div class="bg-black/30 px-2 py-1 rounded text-center min-w-[40px]"><span class="block font-black leading-none text-base">00</span><span class="text-[8px] uppercase font-bold">Day</span></div>
            <span class="font-black text-xl">:</span>
            <div class="bg-black/30 px-2 py-1 rounded text-center min-w-[40px]"><span class="block font-black leading-none text-base">05</span><span class="text-[8px] uppercase font-bold">Hrs</span></div>
            <span class="font-black text-xl">:</span>
            <div class="bg-black/30 px-2 py-1 rounded text-center min-w-[40px]"><span class="block font-black leading-none text-base">45</span><span class="text-[8px] uppercase font-bold">Min</span></div>
            <span class="font-black text-xl">:</span>
            <div class="bg-black/30 px-2 py-1 rounded text-center min-w-[40px]"><span class="block font-black leading-none text-base">30</span><span class="text-[8px] uppercase font-bold">Sec</span></div>
        </div>
    </div>
  </div>

  <!-- SECTION 1: Header / Main Hero -->
  <header class="bg-white pt-10 pb-16">
    <div class="container mx-auto px-4 max-w-6xl">
        <div class="flex flex-col lg:flex-row items-center gap-10">
            <div class="w-full lg:w-1/2 order-2 lg:order-1">
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.08)] border border-gray-100 p-8 animate__animated animate__fadeInLeft">
                    <div class="inline-block bg-[#FFFBEB] text-[#D97706] font-bold px-4 py-1.5 rounded-full text-xs mb-4 border border-[#FEF3C7]">
                        <i class="fa-solid fa-gift mr-1"></i> স্পেশাল বেবি কম্বো প্যাক
                    </div>
                    <h1 class="text-3xl md:text-4xl font-black text-gray-900 mb-2 leading-tight">নবজাতকের সম্পূর্ণ যত্নে <br><span class="text-[#16A34A]">এক্সক্লুসিভ বেবি প্যাকেজ</span></h1>
                    <p class="text-gray-500 font-medium mb-6">সোনামণির প্রয়োজনীয় সব কিছু এখন পাচ্ছেন এক প্যাকেজেই!</p>
                    <div class="bg-gray-50 border border-gray-100 p-6 rounded-xl mb-6 text-center">
                        <p class="text-gray-500 font-medium mb-1 line-through">রেগুলার মূল্য ২,৫০০ টাকা</p>
                        <h2 class="text-4xl md:text-5xl font-black text-gray-800 mb-2">অফার মূল্য: <span class="text-[#16A34A]">১৫০০৳</span></h2>
                        <div class="inline-block bg-[#16A34A] text-white font-bold px-5 py-2 rounded-full text-sm animate-pulse mt-2 shadow-md">
                            <i class="fa-solid fa-truck-fast"></i> সারা বাংলাদেশে ফ্রি হোম ডেলিভারি!
                        </div>
                    </div>
                    <a href="#checkout" class="btn-main w-full py-4 rounded-xl text-lg font-bold flex items-center justify-center gap-2 mb-4">
                        <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন
                    </a>
                    <p class="text-center text-sm font-bold text-gray-600">অর্ডার বা তথ্যের জন্য কল করুন: <a href="tel:01344054883" class="text-[#16A34A]">01344-054883</a></p>
                </div>
            </div>
            <div class="w-full lg:w-1/2 order-1 lg:order-2">
                <div class="animate__animated animate__fadeInRight">
                    <img src="https://khajurabazar.store/storage/uploads/media/media_20260925_184957_555c1445.jpeg" alt="Complete Baby Package" class="w-full rounded-2xl shadow-lg object-cover border-4 border-white">
                </div>
            </div>
        </div>
    </div>
  </header>

  <!-- SECTION 2: Package Items / Features -->
  <section class="py-16 bg-[#F9FAFB] border-t border-gray-200">
    <div class="container mx-auto px-4 max-w-5xl">
        <div class="text-center mb-10 reveal">
            <h2 class="text-2xl md:text-3xl font-heading font-black text-gray-900 mb-3">এই স্পেশাল প্যাকেজে যা যা থাকছে</h2>
            <p class="text-gray-500 font-medium">আপনার শিশুর দৈনন্দিন ব্যবহারের জন্য প্রিমিয়াম কোয়ালিটির প্রোডাক্ট</p>
            <div class="w-16 h-1 bg-[#16A34A] mx-auto rounded-full mt-4"></div>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-4 reveal">
            <?php foreach ($features as $f): ?>
            <div class="feature-box">
                <div class="w-10 h-10 rounded-full bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0 border border-[#16A34A]/20">
                    <span class="font-black text-lg"><?= $f['count'] ?></span>
                </div>
                <p class="font-bold text-gray-800 text-lg"><?= $f['title'] ?> <span class="block text-xs text-gray-500 font-normal mt-0.5"><?= $f['desc'] ?></span></p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-10 reveal">
            <a href="#checkout" class="btn-main inline-flex items-center gap-2 px-8 py-3.5 rounded-lg text-lg font-bold">
                <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
            </a>
        </div>
    </div>
  </section>

  <!-- SECTION 3: Gallery (6 Images) -->
  <section class="py-16 bg-white border-t border-gray-200">
      <div class="container mx-auto px-4 max-w-5xl">
          <div class="text-center mb-10 reveal">
              <h2 class="text-2xl md:text-3xl font-heading font-black text-gray-900 mb-2">প্রোডাক্টের রিয়েল ছবি</h2>
              <p class="text-gray-500 font-medium">নিচের ছবিগুলোতে প্রোডাক্টের কোয়ালিটি দেখে নিন</p>
          </div>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-4 reveal">
              <?php foreach ($gallery as $g): ?>
              <div class="bg-gray-50 p-2 rounded-xl shadow-sm border border-gray-100 group overflow-hidden">
                  <img src="https://khajurabazar.store/storage/uploads/media/<?= $g ?>" alt="Package Image" class="w-full aspect-square object-cover rounded-lg group-hover:scale-105 transition-transform duration-500">
              </div>
              <?php endforeach; ?>
          </div>
      </div>
  </section>

  <!-- SECTION 4: Checkout Target Header -->
  <section class="pt-16 pb-8 bg-[#F9FAFB] border-t border-gray-200">
      <div class="container mx-auto px-4 max-w-4xl text-center reveal">
          <h2 class="text-2xl md:text-4xl font-heading font-black text-gray-900 mb-4">অর্ডার করতে আপনার তথ্য দিন</h2>
          <p class="text-gray-500 font-medium mb-8">নিচের ফর্মে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডারটি কনফার্ম করুন।</p>
          
          <div class="flex flex-col sm:flex-row justify-center gap-4 mb-8">
              <a href="#checkout" class="btn-main px-8 py-3.5 rounded-lg text-lg font-bold flex items-center justify-center gap-2">
                  <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
              </a>
              <a href="tel:01344054883" class="bg-white text-[#16A34A] border-2 border-[#16A34A] hover:bg-[#16A34A] hover:text-white px-8 py-3.5 rounded-lg text-lg font-bold flex items-center justify-center gap-2 transition-all">
                  <i class="fa-solid fa-phone-volume"></i> 01344-054883
              </a>
          </div>
          <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">ক্যাশ অন ডেলিভারি | কোনো অগ্রিম পেমেন্ট লাগবে না</p>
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
  <a href="https://wa.me/+8801344054883" target="_blank" class="fixed bottom-6 right-6 bg-[#25D366] text-white px-5 py-3 rounded-full shadow-lg font-bold flex items-center gap-2 hover:bg-[#128C7E] transition-colors z-50" aria-label="WhatsApp Chat">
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