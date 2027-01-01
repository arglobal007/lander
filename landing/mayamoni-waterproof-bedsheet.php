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
        $prod_stmt = $pdo->prepare("SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL ORDER BY p.id ASC");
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
  <title>৭x৮ ফিট জাম্বো কিং সাইজ 3D ওয়াটারপ্রুফ বিছানার চাদর - মায়ামনি শপ (৳৯৯০)</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>

  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800;900&family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root { 
      --primary: #0284C7; 
      --primary-dark: #0369A1; 
      --accent: #E11D48; 
      --accent-dark: #BE123C; 
      --highlight: #F59E0B; 
      --dark: #0F172A; 
    }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #F8FAFC; color: var(--dark); }
    .font-heading { font-family: 'Anek Bangla', sans-serif; }
    .text-primary { color: var(--primary); }
    .bg-primary { background-color: var(--primary); }
    .border-primary { border-color: var(--primary); }
    .hero-gradient { background: radial-gradient(circle at top right, #E0F2FE, transparent), radial-gradient(circle at bottom left, #FFE4E6, transparent), #F8FAFC; }
    .glass-card { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(14px); border: 1px solid rgba(255, 255, 255, 0.6); border-radius: 28px; }
    .pop-card { background: white; border-radius: 24px; transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275); border: 2px solid transparent; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05); }
    .pop-card:hover { transform: translateY(-8px); border-color: #0284C7; box-shadow: 0 20px 40px rgba(2, 132, 199, 0.15); }
    .btn-action { background: linear-gradient(45deg, #E11D48, #BE123C); box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.5); transition: all 0.3s; }
    .btn-action:hover { transform: scale(1.03); box-shadow: 0 15px 35px -5px rgba(225, 29, 72, 0.65); }
    .floating { animation: floating 3.5s ease-in-out infinite; }
    @keyframes floating { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
    .reveal { opacity: 0; transform: translateY(35px); transition: 0.8s ease-out; }
    .reveal.active { opacity: 1; transform: translateY(0); }
    #sticky-bar { transition: transform 0.3s ease-in-out; }
    #sticky-bar.hide { transform: translateY(100%); }
  </style>
</head>

<body class="text-dark antialiased selection:bg-rose-500 selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Announcement Bar -->
  <div class="bg-slate-900 text-white text-center py-2.5 px-4 text-xs sm:text-sm font-bold relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-r from-sky-500/20 to-rose-500/20 animate-pulse"></div>
    <span class="relative z-10 flex items-center justify-center gap-2">
      <i class="fa-solid fa-crown text-amber-400"></i>
      সবথেকে বড় খাটের জন্য ৭x৮ ফিট কিং সাইজ! মার্কেটে ১৭০০-১৮০০৳ এর চাদর আজ মাত্র ৯৯০৳!
    </span>
  </div>

  <!-- Hero Section -->
  <header class="hero-gradient pt-10 sm:pt-14 pb-16 sm:pb-20 overflow-hidden border-b border-slate-200/60">
    <div class="container mx-auto px-4 max-w-6xl">
      <div class="flex flex-col lg:flex-row items-center gap-10 lg:gap-14">
        
        <!-- Left Content -->
        <div class="w-full lg:w-1/2 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white shadow-xs text-blue-700 font-extrabold text-xs sm:text-sm mb-6 border border-blue-200">
            <span class="flex h-2 w-2 rounded-full bg-blue-600 animate-ping"></span>
            👑 সবথেকে বড় খাটের জন্য • ৭ x ৮ ফিট বিগ কিং সাইজ
          </div>
          
          <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 leading-tight mb-6 font-heading">
            আর নয় কষ্টকর রেক্সিন! <br/>
            নিয়ে এলাম <span style="color:#0284c7">৭x৮ ফিট ৩D কিং সাইজ চাদর</span>
          </h1>
          
          <p class="text-base sm:text-lg text-slate-600 mb-8 leading-relaxed font-medium">
            সবথেকে বড় খাটের তোশক ও ম্যাট্রেস চারপাশ থেকে নিখুঁতভাবে ঢেকে রাখবে। রেক্সিনের মতো ঘেমে উঠবে না, শীতে ঠান্ডাও লাগবে না। সম্পূর্ণ ওয়াটারপ্রুফ সুতি চাদরের মতো ১০০% প্রিমিয়াম আরামদায়ক অনুভূতি দেবে।
          </p>
          
          <!-- Pricing Badge & CTA -->
          <div class="glass-card p-6 sm:p-7 inline-flex flex-col sm:flex-row items-center gap-6 sm:gap-8 shadow-xl border-white max-w-md w-full justify-between">
             <div class="text-center sm:text-left">
                <span class="text-slate-400 line-through text-xs sm:text-sm font-bold block">মার্কেট রেট: ১৭০০-১৮০০৳</span>
                <div class="text-4xl sm:text-5xl font-black text-rose-600 tracking-tight">৳ ৯৯০</div>
                <div class="text-xs font-bold text-sky-900 mt-1.5 bg-sky-100 px-3 py-1 rounded-full inline-block">ডেলিভারি: ঢাকা ৬০৳ | বাইরে ১০০৳</div>
             </div>
             
             <a href="#checkout" class="btn-action text-white text-lg sm:text-xl font-black px-8 py-4 rounded-2xl flex items-center justify-center gap-3 w-full sm:w-auto">
               অর্ডার করুন <i class="fa-solid fa-arrow-down animate-bounce"></i>
             </a>
          </div>
        </div>
        
        <!-- Right Product Feature Showcase (Customer Uploaded Media) -->
        <div class="w-full lg:w-1/2 relative flex justify-center">
           <div class="relative z-10 floating max-w-md w-full">
               <div class="p-3 bg-white rounded-3xl shadow-2xl border border-slate-100 transform rotate-1">
                   <img src="<?php echo img_url('media_20261023_043501_863b621f.jpeg'); ?>" alt="৭x৮ ফিট জাম্বো কিং সাইজ 3D ওয়াটারপ্রুফ বিছানার চাদর" class="w-full h-auto rounded-2xl object-cover aspect-square">
               </div>
               
               <div class="absolute -top-5 -left-5 bg-gradient-to-br from-blue-600 to-indigo-700 text-white h-24 w-24 rounded-full flex flex-col items-center justify-center font-black shadow-xl border-4 border-white transform -rotate-12">
                   <span class="text-[10px] uppercase tracking-wider">কিং সাইজ</span>
                   <span class="text-lg">৭x৮ ফিট</span>
               </div>

               <div class="absolute -bottom-5 -right-3 bg-emerald-600 text-white px-4 py-2 rounded-2xl flex items-center gap-2 font-bold shadow-xl border-2 border-white text-xs sm:text-sm">
                   <i class="fa-solid fa-droplet-slash text-base"></i> ১০০% ওয়াটারপ্রুফ
               </div>
           </div>
           
           <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[110%] h-[110%] bg-sky-200/40 rounded-full blur-3xl -z-10"></div>
        </div>

      </div>
    </div>
  </header>

  <!-- Specifications, 6 Design Gallery & Packages -->
  <?php require __DIR__ . '/components/waterproof_bedsheet_specs_section.php'; ?>

  <!-- Checkout Section -->
  <section id="checkout" class="py-14 md:py-20 bg-slate-50 relative">
      <div class="container mx-auto px-4 max-w-4xl">
          <div class="text-center mb-8 reveal">
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-bold mb-2">
                <i class="fa-solid fa-crown text-amber-500"></i> ৭ x ৮ ফিট বিগ কিং সাইজ চাদর
              </span>
              <h2 class="text-3xl md:text-4xl font-heading font-black text-slate-900 mb-2">
                অর্ডার করতে নিচের ফর্মে আপনার তথ্য দিন
              </h2>
              <p class="text-slate-600 text-sm md:text-base">প্যাকেজ বাছাই করে নাম, মোবাইল নম্বর ও সম্পূর্ণ ঠিকানা লিখুন</p>
          </div>
          
          <div class="bg-white p-4 sm:p-8 md:p-10 rounded-3xl shadow-xl border border-slate-100">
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
              <a href="tel:01777239330" class="inline-flex items-center gap-3 bg-slate-900 hover:bg-black text-white px-8 py-3.5 rounded-full text-lg sm:text-xl font-black shadow-lg transition">
                  <i class="fa-solid fa-phone-volume text-rose-400 animate-pulse"></i> 01777-239330
              </a>
          </div>
      </div>
  </section>

  <!-- Sticky Mobile Bar -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md shadow-[0_-5px_20px_rgba(0,0,0,0.1)] z-50 px-4 py-2.5 md:hidden flex items-center justify-between border-t border-slate-200">
      <div class="flex flex-col">
          <span class="text-[10px] text-slate-500 font-bold uppercase">৭x৮ ফিট কিং সাইজ</span>
          <span class="text-xl font-extrabold text-rose-600 leading-tight">৳ ৯৯০ <span class="text-[10px] text-slate-400">ঢাকায় ৬০৳ / বাইরে ১০০৳</span></span>
      </div>
      <a href="#checkout" class="btn-action text-white px-6 py-2 rounded-full font-bold text-sm shadow-md flex items-center gap-2">
          অর্ডার করুন <i class="fa-solid fa-arrow-down"></i>
      </a>
  </div>

  <!-- Footer -->
  <footer class="bg-slate-950 text-slate-400 py-10 text-center text-xs sm:text-sm">
      <div class="container mx-auto px-4 max-w-4xl">
          <p class="mb-2 font-medium">&copy; <?php echo date('Y'); ?> মায়ামনি শপ. All rights reserved.</p>
          <p class="text-slate-500">৭x৮ ফিট জাম্বো কিং সাইজ 3D ওয়াটারপ্রুফ বিছানার চাদর কালেকশন</p>
          <p class="mt-2 space-x-3">
            <a href="/terms.php" class="hover:text-white underline">শর্তাবলী</a>
            <a href="/privacy-policy.php" class="hover:text-white underline">গোপনীয়তা নীতি</a>
            <a href="/return-policy.php" class="hover:text-white underline">রিটার্ন পলিসি</a>
          </p>
      </div>
  </footer>

  <script>
    // Smooth reveal animations
    const observer = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('active');
          observer.unobserve(e.target);
        }
      });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    // Sticky bar visibility toggle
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
