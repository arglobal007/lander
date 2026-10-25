<?php
ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db(); 
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = (int)($config_stmt->fetchColumn() ?: 0);

$checkoutProfile = null;
if ($profile_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_url, p.size_options FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL ORDER BY p.id ASC");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function img_url($name) {
    return '/../storage/uploads/media/' . $name;
}
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ওরিজিনাল চায়না Baby Blanket - Misty Rani Shop (৳৪০০)</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>

  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800;900&family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root { 
      --primary: #E11D48; 
      --primary-dark: #BE123C; 
      --accent: #F43F5E; 
      --dark: #0F172A; 
    }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #FFF5F7; color: var(--dark); }
    .font-heading { font-family: 'Anek Bangla', sans-serif; }
    .text-primary { color: var(--primary); }
    .bg-primary { background-color: var(--primary); }
    .border-primary { border-color: var(--primary); }
    .hero-gradient { background: radial-gradient(circle at top right, #FFE4E6, transparent), radial-gradient(circle at bottom left, #FFF1F2, transparent), #FFF5F7; }
    .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(14px); border: 1px solid rgba(255, 255, 255, 0.7); border-radius: 28px; }
    .pop-card { background: white; border-radius: 24px; transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275); border: 2px solid transparent; box-shadow: 0 10px 30px rgba(225, 29, 72, 0.05); }
    .pop-card:hover { transform: translateY(-8px); border-color: #E11D48; box-shadow: 0 20px 40px rgba(225, 29, 72, 0.15); }
    .btn-action { background: linear-gradient(45deg, #E11D48, #BE123C); box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.5); transition: all 0.3s; }
    .btn-action:hover { transform: scale(1.03); box-shadow: 0 15px 35px -5px rgba(225, 29, 72, 0.65); }
    .floating { animation: floating 3.5s ease-in-out infinite; }
    @keyframes floating { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
    .reveal { opacity: 0; transform: translateY(35px); transition: 0.8s ease-out; }
    .reveal.active { opacity: 1; transform: translateY(0); }
    #sticky-bar { transition: transform 0.3s ease-in-out; }
    #sticky-bar.hide { transform: translateY(100%); }
    .thumb-btn.active { border-color: #E11D48; box-shadow: 0 0 0 2px rgba(225, 29, 72, 0.3); }
  </style>
</head>

<body class="text-dark antialiased selection:bg-rose-500 selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Announcement Bar -->
  <div class="bg-rose-900 text-white text-center py-2.5 px-4 text-xs sm:text-sm font-bold relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-r from-rose-500/20 to-amber-500/20 animate-pulse"></div>
    <span class="relative z-10 flex items-center justify-center gap-2">
      <i class="fa-solid fa-gift text-rose-300 animate-bounce"></i>
      Misty Rani Shop স্পেশাল অফার: চায়না বেবি ব্ল্যাংকেট মাত্র ৪০০৳! ডেলিভারি: ঢাকা ৬০৳ | বাইরে ১০০৳!
    </span>
  </div>

  <!-- Hero Section -->
  <header class="hero-gradient pt-8 sm:pt-12 pb-14 sm:pb-18 overflow-hidden border-b border-rose-200/60">
    <div class="container mx-auto px-4 max-w-6xl">
      <div class="flex flex-col lg:flex-row items-center gap-10 lg:gap-14">
        
        <!-- Left Content -->
        <div class="w-full lg:w-1/2 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white shadow-xs text-rose-700 font-extrabold text-xs sm:text-sm mb-4 border border-rose-200">
            <span class="flex h-2 w-2 rounded-full bg-rose-600 animate-ping"></span>
            ❄️ Misty Rani Shop | শীতে সোনামণির ১০০% উষ্ণ আরাম ও সুরক্ষা
          </div>
          
          <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 leading-tight mb-5 font-heading">
            মন খুশি করার মতো <br/>
            <span class="text-transparent bg-clip-text bg-gradient-to-r from-rose-600 to-red-700">ওরিজিনাল চায়না Baby Blanket</span>
          </h1>
          
          <p class="text-base sm:text-lg text-slate-600 mb-6 leading-relaxed font-medium">
            সুপার সফট ও আরামদায়ক হুডেড সোয়াডল ব্ল্যাঙ্কেট। মাথা, কান ও পুরো শরীর সুরক্ষিত রাখবে, বাচ্চা পা ছুড়ে ফেলে দেওয়ার ভয় নেই!
          </p>
          
          <!-- Pricing Badge & CTA -->
          <div class="glass-card p-5 sm:p-6 inline-flex flex-col sm:flex-row items-center gap-5 sm:gap-6 shadow-xl border-white max-w-md w-full justify-between">
             <div class="text-center sm:text-left">
                <span class="text-slate-400 line-through text-xs sm:text-sm font-bold block">পূর্বমূল্য: ৳ ৬৯০</span>
                <div class="text-4xl sm:text-5xl font-black text-rose-600 tracking-tight">৳ ৪০০</div>
                <div class="text-[11px] font-bold text-rose-900 mt-1 bg-rose-100 px-3 py-0.5 rounded-full inline-block">ডেলিভারি: ঢাকা ৬০৳ | বাইরে ১০০৳</div>
             </div>
             
             <a href="#checkout" class="btn-action text-white text-base sm:text-lg font-black px-7 py-3.5 rounded-2xl flex items-center justify-center gap-2 w-full sm:w-auto">
               অর্ডার করুন <i class="fa-solid fa-arrow-down animate-bounce"></i>
             </a>
          </div>
        </div>
        
        <!-- Right Product Showcase -->
        <div class="w-full lg:w-1/2 relative flex flex-col items-center">
           <div class="relative z-10 floating max-w-sm w-full">
               <div class="p-3 bg-white rounded-3xl shadow-2xl border border-rose-100 transform rotate-1">
                   <img id="hero-main-img" src="<?php echo img_url('baby_blanket_merun.webp'); ?>" alt="ওরিজিনাল চায়না Baby Blanket" class="w-full h-auto rounded-2xl object-cover aspect-square transition duration-300">
               </div>
               
               <div class="absolute -top-4 -left-4 bg-gradient-to-br from-rose-600 to-red-700 text-white h-20 w-20 rounded-full flex flex-col items-center justify-center font-black shadow-xl border-4 border-white transform -rotate-12">
                   <span class="text-[9px] uppercase tracking-wider">মাত্র</span>
                   <span class="text-lg">৪০০৳</span>
               </div>

               <div class="absolute -bottom-4 -right-2 bg-emerald-600 text-white px-3.5 py-1.5 rounded-2xl flex items-center gap-1.5 font-bold shadow-xl border-2 border-white text-xs">
                   <i class="fa-solid fa-circle-check text-sm"></i> Misty Rani Shop
               </div>
           </div>
           
           <!-- Quick Color Thumbnails Strip -->
           <div class="mt-6 flex flex-wrap items-center justify-center gap-2 max-w-md z-10">
              <span class="text-xs font-bold text-slate-700 mr-1">কালার প্রিভিউ:</span>
              <button onclick="setHeroThumb(this, 'baby_blanket_merun.webp')" class="thumb-btn active w-9 h-9 rounded-xl overflow-hidden border-2 border-rose-500 shadow-xs" title="মেরুন"><img src="<?php echo img_url('baby_blanket_merun.webp'); ?>" class="w-full h-full object-cover"></button>
              <button onclick="setHeroThumb(this, 'baby_blanket_blue.webp')" class="thumb-btn w-9 h-9 rounded-xl overflow-hidden border-2 border-slate-200 shadow-xs" title="আকাশি নীল"><img src="<?php echo img_url('baby_blanket_blue.webp'); ?>" class="w-full h-full object-cover"></button>
              <button onclick="setHeroThumb(this, 'baby_blanket_baby_pink.webp')" class="thumb-btn w-9 h-9 rounded-xl overflow-hidden border-2 border-slate-200 shadow-xs" title="বেবি পিংক"><img src="<?php echo img_url('baby_blanket_baby_pink.webp'); ?>" class="w-full h-full object-cover"></button>
              <button onclick="setHeroThumb(this, 'baby_blanket_coffee_brown.webp')" class="thumb-btn w-9 h-9 rounded-xl overflow-hidden border-2 border-slate-200 shadow-xs" title="কফি ব্রাউন"><img src="<?php echo img_url('baby_blanket_coffee_brown.webp'); ?>" class="w-full h-full object-cover"></button>
              <button onclick="setHeroThumb(this, 'baby_blanket_paste.webp')" class="thumb-btn w-9 h-9 rounded-xl overflow-hidden border-2 border-slate-200 shadow-xs" title="মিন্ট পেস্ট"><img src="<?php echo img_url('baby_blanket_paste.webp'); ?>" class="w-full h-full object-cover"></button>
              <button onclick="setHeroThumb(this, 'baby_blanket_sonali_pink.webp')" class="thumb-btn w-9 h-9 rounded-xl overflow-hidden border-2 border-slate-200 shadow-xs" title="সোনালি পিংক"><img src="<?php echo img_url('baby_blanket_sonali_pink.webp'); ?>" class="w-full h-full object-cover"></button>
           </div>

           <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[110%] h-[110%] bg-rose-200/40 rounded-full blur-3xl -z-10"></div>
        </div>

      </div>
    </div>
  </header>

  <!-- Specifications & Packages -->
  <?php require __DIR__ . '/components/baby_blanket_specs_section.php'; ?>

  <!-- Checkout Section -->
  <section id="checkout" class="py-14 md:py-20 bg-rose-50/40 relative">
      <div class="container mx-auto px-4 max-w-4xl">
          <div class="text-center mb-8 reveal">
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-bold mb-2">
                <i class="fa-solid fa-cart-shopping"></i> ক্যাশ অন ডেলিভারি | Misty Rani Shop
              </span>
              <h2 class="text-3xl md:text-4xl font-heading font-black text-slate-900 mb-2">
                অর্ডার করতে নিচের ফর্মে আপনার তথ্য দিন
              </h2>
              <p class="text-slate-600 text-sm md:text-base">প্যাকেজ বাছাই করে নাম, মোবাইল নম্বর ও সম্পূর্ণ ঠিকানা লিখুন</p>
          </div>
          
          <div class="bg-white p-4 sm:p-8 md:p-10 rounded-3xl shadow-xl border border-rose-100">
            <?php 
            if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) { 
                require __DIR__ . '/../includes/sections/checkout_section.php'; 
            } else { 
                echo '<div class="text-center p-8 bg-amber-50 text-amber-800 rounded-2xl font-bold">
                        <i class="fa-solid fa-circle-exclamation text-2xl mb-2"></i><br>
                        অর্ডারের প্যাকেজ লোড হচ্ছে... অনুগ্রহ করে একটু পর রিফ্রেশ করুন।
                      </div>'; 
            } 
            ?>
          </div>
          
          <div class="mt-8 text-center">
              <p class="text-slate-600 font-bold mb-2">যেকোনো তথ্যের জন্য সরাসরি কল করুন:</p>
              <a href="tel:01836291136" class="inline-flex items-center gap-3 bg-slate-900 hover:bg-black text-white px-8 py-3.5 rounded-full text-lg sm:text-xl font-black shadow-lg transition">
                  <i class="fa-solid fa-phone-volume text-rose-400 animate-pulse"></i> 01836-291136
              </a>
          </div>
      </div>
  </section>

  <!-- Sticky Mobile Bar -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md shadow-[0_-5px_20px_rgba(0,0,0,0.1)] z-50 px-4 py-2.5 md:hidden flex items-center justify-between border-t border-rose-100">
      <div class="flex flex-col">
          <span class="text-[10px] text-slate-500 font-bold uppercase">Misty Rani Shop</span>
          <span class="text-xl font-extrabold text-rose-600 leading-tight">৳ ৪০০ <span class="text-[10px] text-slate-400">ডেলিভারি ৬০৳</span></span>
      </div>
      <a href="#checkout" class="btn-action text-white px-6 py-2 rounded-full font-bold text-sm shadow-md flex items-center gap-2">
          অর্ডার করুন <i class="fa-solid fa-arrow-down"></i>
      </a>
  </div>

  <!-- Footer -->
  <footer class="bg-slate-950 text-slate-400 py-10 text-center text-xs sm:text-sm">
      <div class="container mx-auto px-4 max-w-4xl">
          <p class="mb-2 font-medium">&copy; <?php echo date('Y'); ?> Misty Rani Shop (মিষ্টি রাণী শপ). All rights reserved.</p>
          <p class="text-slate-500">ওরিজিনাল চায়না Baby Blanket - এক্সক্লুসিভ উইন্টার কালেকশন</p>
      </div>
  </footer>

  <script>
    function setHeroThumb(btn, imgName) {
      const heroImg = document.getElementById('hero-main-img');
      if (heroImg) {
        heroImg.src = '/../storage/uploads/media/' + imgName;
      }
      document.querySelectorAll('.thumb-btn').forEach(b => {
        b.classList.remove('active', 'border-rose-500');
        b.classList.add('border-slate-200');
      });
      btn.classList.add('active', 'border-rose-500');
      btn.classList.remove('border-slate-200');
    }

    const observer = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('active');
          observer.unobserve(e.target);
        }
      });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    const stickyBar = document.getElementById('sticky-bar');
    const checkoutSec = document.getElementById('checkout');
    if (stickyBar && checkoutSec) {
      window.addEventListener('scroll', () => {
        const rect = checkoutSec.getBoundingClientRect();
        stickyBar.classList.toggle('hide', rect.top <= window.innerHeight && rect.bottom >= 0);
      });
    }
  </script>
</body>
</html>