<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

$t3Settings = baby_katha_general_settings(3);
$supportPhone = !empty($t3Settings['support_phone']) ? $t3Settings['support_phone'] : '01344054883';
$supportWhatsApp = !empty($t3Settings['support_whatsapp']) ? $t3Settings['support_whatsapp'] : $supportPhone;
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$supportWhatsAppRaw = preg_replace('/[^0-9]/', '', $supportWhatsApp);
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>এক্সক্লুসিভ বেবি প্যাকেজ (১৬০০৳) - সোনামণির সম্পূর্ণ যত্ন | JS Kids Mart</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  
  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/><link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;600;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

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
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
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
                        <h2 class="text-4xl md:text-5xl font-black text-gray-800 mb-2">অফার মূল্য: <span class="text-[#16A34A]">১৬০০৳</span></h2>
                        <div class="inline-block bg-[#16A34A] text-white font-bold px-5 py-2 rounded-full text-sm animate-pulse mt-2 shadow-md">
                            <i class="fa-solid fa-truck-fast"></i> সারা বাংলাদেশে ফ্রি হোম ডেলিভারি!
                        </div>
                    </div>
                    <a href="#checkout" class="btn-main w-full py-4 rounded-xl text-lg font-bold flex items-center justify-center gap-2 mb-4">
                        <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন
                    </a>
                    <p class="text-center text-sm font-bold text-gray-600">অর্ডার বা তথ্যের জন্য কল করুন: <a href="tel:<?= htmlspecialchars($supportPhoneRaw); ?>" class="text-[#16A34A]"><?= htmlspecialchars($supportPhone); ?></a></p>
                </div>
            </div>
            <div class="w-full lg:w-1/2 order-1 lg:order-2">
                <div class="animate__animated animate__fadeInRight">
                    <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/combo_1600_hero_overview.jpg" alt="Complete Baby Package" class="w-full rounded-2xl shadow-lg object-cover border-4 border-white">
                </div>
            </div>
        </div>
    </div>
  </header>

  <!-- SECTION 2 & 3: PACKAGE ITEMS & GALLERY SHOWCASE -->
  <?php require __DIR__ . '/components/sukdeb_1600_combo_details_section.php'; ?>

  <!-- SECTION 4: Checkout Target Header -->
  <section class="pt-16 pb-8 bg-[#F9FAFB] border-t border-gray-200">
      <div class="container mx-auto px-4 max-w-4xl text-center reveal">
          <h2 class="text-2xl md:text-4xl font-heading font-black text-gray-900 mb-4">অর্ডার করতে আপনার তথ্য দিন</h2>
          <p class="text-gray-500 font-medium mb-8">নিচের ফর্মে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডারটি কনফার্ম করুন।</p>
          
          <div class="flex flex-col sm:flex-row justify-center gap-4 mb-8">
              <a href="#checkout" class="btn-main px-8 py-3.5 rounded-lg text-lg font-bold flex items-center justify-center gap-2">
                  <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
              </a>
              <a href="tel:<?= htmlspecialchars($supportPhoneRaw); ?>" class="bg-white text-[#16A34A] border-2 border-[#16A34A] hover:bg-[#16A34A] hover:text-white px-8 py-3.5 rounded-lg text-lg font-bold flex items-center justify-center gap-2 transition-all">
                  <i class="fa-solid fa-phone-volume"></i> <?= htmlspecialchars($supportPhone); ?>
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
  <a href="https://wa.me/+88<?= htmlspecialchars($supportWhatsAppRaw); ?>" target="_blank" class="fixed bottom-6 right-6 bg-[#25D366] text-white px-5 py-3 rounded-full shadow-lg font-bold flex items-center gap-2 hover:bg-[#128C7E] transition-colors z-50" aria-label="WhatsApp Chat">
      <i class="fa-brands fa-whatsapp text-xl"></i> চ্যাট করুন
  </a>

  <!-- Sticky Bottom CTA for Mobile -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white shadow-[0_-5px_15px_rgba(0,0,0,0.1)] z-40 px-4 py-3 md:hidden flex items-center justify-between transition-transform duration-300 translate-y-full border-t border-gray-200"><div class="flex flex-col"><span class="text-[10px] text-gray-500 font-bold">ফ্রি ডেলিভারি</span><div class="flex items-center gap-1"><span class="text-xl font-black text-[#16A34A] leading-none">১৬০০৳</span></div></div><a href="#checkout" class="btn-main px-6 py-2.5 rounded-lg font-bold text-sm flex items-center gap-2">অর্ডার করুন <i class="fa-solid fa-arrow-right"></i></a></div>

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
