<?php ob_start();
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
        $prod_stmt = $pdo->prepare("SELECT p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL");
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
  <title>১৫ পিসের নবজাতক কম্বো - অবিশ্বাস্য অফার ১৬০০৳</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />

  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800;900&family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root {
      --primary: #0891B2;
      --primary-dark: #164E63;
      --accent: #E11D48;
      --accent-hover: #BE185D;
      --highlight: #F59E0B;
      --dark: #0F172A;
    }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #F8FAFC; color: var(--dark); }
    .font-heading { font-family: 'Anek Bangla', sans-serif; }
    .text-primary { color: var(--primary); }
    .bg-primary { background-color: var(--primary); }
    .border-primary { border-color: var(--primary); }
    .border-primary\/20 { border-color: rgba(8, 145, 178, 0.2); }
    .bg-primary\/10 { background-color: rgba(8, 145, 178, 0.1); }
    .bg-primary\/20 { background-color: rgba(8, 145, 178, 0.2); }
    .from-primary\/20 { --tw-gradient-from: rgba(8, 145, 178, 0.2) var(--tw-gradient-from-position); --tw-gradient-to: rgba(8, 145, 178, 0) var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .text-primaryDark { color: var(--primary-dark); }
    .bg-primaryDark { background-color: var(--primary-dark); }
    .text-accent { color: var(--accent); }
    .bg-accent { background-color: var(--accent); }
    .border-accent { border-color: var(--accent); }
    .hover\:bg-accentHover:hover { background-color: var(--accent-hover); }
    .bg-highlight { background-color: var(--highlight); }
    .text-highlight { color: var(--highlight); }
    .text-dark { color: var(--dark); }
    .bg-dark { background-color: var(--dark); }
    
    .pop-card {
        background: white;
        border-radius: 24px;
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        border: 2px solid transparent;
        box-shadow: 0 10px 25px rgba(8, 145, 178, 0.08);
    }
    .pop-card:hover { 
        transform: translateY(-8px) scale(1.02); 
        border-color: #E11D48;
        box-shadow: 0 20px 40px rgba(225, 29, 72, 0.2);
    }
    
    .btn-pulse {
        background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%);
        box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.5);
        animation: pulse-glow 2s infinite;
    }
    .btn-pulse:hover { background: linear-gradient(135deg, #E11D48 0%, #BE185D 100%); }
    @keyframes pulse-glow {
        0% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.5); }
        70% { box-shadow: 0 0 0 15px rgba(225, 29, 72, 0); }
        100% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0); }
    }

    .hero-bg {
        background: linear-gradient(135deg, #ECFEFF 0%, #FDF2F8 100%);
        position: relative;
    }
    
    .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s ease-out; }
    .reveal.active { opacity: 1; transform: translateY(0); }
  </style>
</head>

<body class="text-dark antialiased selection:bg-rose-500 selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <div class="bg-dark text-white text-center py-2 px-4 text-xs md:text-sm font-bold flex items-center justify-center gap-2">
    <span class="inline-block w-2 h-2 rounded-full bg-accent animate-ping"></span>
    <span>🔥 ধামাকা অফার: আজকের অর্ডারে হোম ডেলিভারি সম্পূর্ণ ফ্রি! স্টক সীমিত।</span>
  </div>

  <header class="hero-bg pt-12 pb-20 border-b border-cyan-100/50">
    <div class="container mx-auto px-4 max-w-6xl">
      <div class="flex flex-col lg:flex-row items-center gap-12">
        
        <div class="w-full lg:w-3/5 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white text-primary font-black text-xs md:text-sm mb-6 shadow-sm border border-cyan-100">
              <i class="fa-solid fa-crown text-highlight"></i> প্রিমিয়াম মেগা বেবি কম্বো প্যাকেজ
          </div>
          
          <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-dark leading-tight mb-6 font-heading">
            নবজাতক সোনামণির জন্য <br/>
            <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-accent">১৫ পিসের সেরা রাজকীয় সেট!</span>
          </h1>
          
          <p class="text-base md:text-lg text-slate-600 mb-8 font-medium leading-relaxed">
            ১০০% প্রিমিয়াম কটন, নরম ও আরামদায়ক। বাচ্চার ত্বকে কোনো র‍্যাশ বা অস্বস্তি হবে না। এক প্যাকেজেই বাচ্চার প্রয়োজনীয় সব কিছু!
          </p>
          
          <div class="bg-white p-6 rounded-3xl shadow-xl inline-flex flex-col sm:flex-row items-center gap-8 border border-cyan-50">
             <div class="text-center sm:text-left">
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl md:text-4xl font-black text-accent font-heading">১৬০০৳</span>
                    <span class="text-slate-400 line-through text-lg font-bold">২৪০০৳</span>
                </div>
                <div class="text-xs font-black text-primary uppercase tracking-wider mt-1 bg-cyan-50 px-2.5 py-1 rounded-md inline-block">
                    ৮০০৳ সেভ + ফ্রি ডেলিভারি!
                </div>
             </div>
             
             <a href="#checkout" class="btn-pulse text-white text-lg font-black px-8 py-4 rounded-2xl flex items-center gap-3 w-full sm:w-auto justify-center">
               অর্ডার করুন <i class="fa-solid fa-cart-shopping"></i>
             </a>
          </div>
        </div>
        
        <div class="w-full lg:w-2/5">
           <div class="relative group">
               <div class="p-3 bg-white rounded-3xl shadow-2xl border-4 border-white transform lg:rotate-1 hover:rotate-0 transition duration-500">
                   <img src="<?php echo img_url('media_20260725_172126_4f8522ae.jpeg'); ?>" class="w-full h-auto rounded-2xl">
               </div>
               <div class="absolute -top-4 -right-4 bg-accent text-white h-20 w-20 rounded-full flex flex-col items-center justify-center font-black shadow-lg border-2 border-white animate-bounce">
                   <span class="text-[10px] uppercase">সেভ</span>
                   <span class="text-lg">৮০০৳</span>
               </div>
           </div>
        </div>
      </div>
    </div>
  </header>

  <section class="py-16 bg-white">
      <div class="container mx-auto px-4 max-w-6xl">
          <div class="text-center max-w-2xl mx-auto mb-12 reveal">
              <span class="text-primary font-black text-sm uppercase tracking-wider">প্যাকেজ ডিটেইলস</span>
              <h2 class="text-3xl md:text-4xl font-heading font-black text-dark mt-2 mb-4">১৫ পিস কম্বোতে যা যা থাকছে</h2>
              <div class="w-20 h-1 bg-accent mx-auto rounded-full"></div>
          </div>
          
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6 reveal">
              <div class="pop-card p-5 text-center"><div class="w-14 h-14 bg-cyan-50 text-primary rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3"><i class="fa-solid fa-layer-group"></i></div><h3 class="text-xl font-black text-slate-800 font-heading">৪টি বড় কাথা</h3><p class="text-xs text-slate-500 mt-1 font-semibold">৩৬x৩৬ ইঞ্চি বড় সাইজ</p></div>
              <div class="pop-card p-5 text-center"><div class="w-14 h-14 bg-rose-50 text-accent rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3"><i class="fa-solid fa-moon"></i></div><h3 class="text-xl font-black text-slate-800 font-heading">১টি কোলবালিশ</h3><p class="text-xs text-slate-500 mt-1 font-semibold">আরামদায়ক সাপোর্ট</p></div>
              <div class="pop-card p-5 text-center"><div class="w-14 h-14 bg-amber-50 text-highlight rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3"><i class="fa-solid fa-cloud"></i></div><h3 class="text-xl font-black text-slate-800 font-heading">১টি মাথার বালিশ</h3><p class="text-xs text-slate-500 mt-1 font-semibold">সফট ও আরামদায়ক</p></div>
              <div class="pop-card p-5 text-center"><div class="w-14 h-14 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3"><i class="fa-solid fa-vest"></i></div><h3 class="text-xl font-black text-slate-800 font-heading">৩ জোড়া জামা-প্যান্ট</h3><p class="text-xs text-slate-500 mt-1 font-semibold">৬ পিস আরামদায়ক কটন</p></div>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 mt-6 reveal">
              <div class="pop-card p-5 text-center"><div class="w-14 h-14 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3"><i class="fa-solid fa-mitten"></i></div><h3 class="text-xl font-black text-slate-800 font-heading">১ জোড়া হাতের মোজা</h3><p class="text-xs text-slate-500 mt-1 font-semibold">নরম ইলাস্টিক গ্রিপ</p></div>
              <div class="pop-card p-5 text-center"><div class="w-14 h-14 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3"><i class="fa-solid fa-socks"></i></div><h3 class="text-xl font-black text-slate-800 font-heading">১ জোড়া পায়ের মোজা</h3><p class="text-xs text-slate-500 mt-1 font-semibold">উষ্ণ ও সুরক্ষিত</p></div>
              <div class="pop-card p-5 text-center"><div class="w-14 h-14 bg-purple-50 text-purple-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3"><i class="fa-solid fa-hat-cowboy"></i></div><h3 class="text-xl font-black text-slate-800 font-heading">১টি ম্যাচিং টুপি</h3><p class="text-xs text-slate-500 mt-1 font-semibold">মাথা সুরক্ষার জন্য</p></div>
          </div>
      </div>
  </section>

  <section class="py-16 bg-slate-50">
      <div class="container mx-auto px-4 max-w-6xl">
          <div class="text-center max-w-2xl mx-auto mb-12 reveal">
              <span class="text-accent font-black text-sm uppercase tracking-wider">গ্যালারি ভিউ</span>
              <h2 class="text-3xl md:text-4xl font-heading font-black text-dark mt-2 mb-4">বাস্তব প্রোডাক্টের ছবিসমূহ</h2>
              <p class="text-slate-500 text-sm">আমাদের প্রতিটি প্রোডাক্টের নিখুঁত ফিনিশিং দেখে নিন</p>
          </div>
          
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4 reveal">
            <img src="<?php echo img_url('media_20260725_172137_ff302dba.jpeg'); ?>" class="w-full h-72 object-cover rounded-2xl shadow-md hover:scale-105 transition duration-300">
            <img src="<?php echo img_url('media_20260725_172132_2692276c.jpeg'); ?>" class="w-full h-72 object-cover rounded-2xl shadow-md hover:scale-105 transition duration-300">
            <img src="<?php echo img_url('media_20260725_172142_5740b40d.jpeg'); ?>" class="w-full h-72 object-cover rounded-2xl shadow-md hover:scale-105 transition duration-300">
            <img src="<?php echo img_url('media_20260725_172408_b87cfb68.jpeg'); ?>" class="w-full h-72 object-cover rounded-2xl shadow-md hover:scale-105 transition duration-300">
          </div>
      </div>
  </section>

  <section id="checkout" class="py-16 bg-white relative">
      <div class="container mx-auto px-4 max-w-4xl">
          <div class="text-center mb-10 reveal">
              <span class="text-primary font-black text-sm uppercase tracking-wider">অর্ডার ফর্ম</span>
              <h2 class="text-3xl md:text-4xl font-heading font-black text-dark mt-2 mb-4">অর্ডার কনফার্ম করতে নিচের ফর্মটি পূরণ করুন</h2>
              <p class="text-slate-500 text-sm font-semibold">ডেলিভারি ম্যানের সামনে দেখে চেক করে মূল্য পরিশোধ করবেন।</p>
          </div>
          
          <div class="bg-white p-6 md:p-10 rounded-3xl shadow-2xl border border-cyan-100">
            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              } else {
                  echo '<div class="text-center p-8 bg-red-50 text-red-600 rounded-2xl font-black">Error: Checkout Profile Missing</div>';
              }
            ?>
          </div>
          
          <div class="mt-8 text-center">
              <p class="text-slate-500 font-bold mb-3 text-sm">সরাসরি ফোনে অর্ডার করতে কল করুন:</p>
              <a href="tel:01341004204" class="inline-flex items-center gap-3 bg-dark text-white px-8 py-3.5 rounded-full text-lg font-black shadow-xl hover:bg-black transition">
                  <i class="fa-solid fa-phone-volume text-accent animate-pulse"></i> 01341-004204
              </a>
          </div>
      </div>
  </section>

  <a href="https://wa.me/8801341004204" target="_blank" class="fixed bottom-20 md:bottom-8 right-5 z-40">
      <div class="w-14 h-14 bg-[#25D366] rounded-full shadow-2xl flex items-center justify-center text-white text-3xl hover:scale-110 transition">
          <i class="fa-brands fa-whatsapp"></i>
      </div>
  </a>

  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md border-t border-slate-200 p-3 md:hidden flex items-center justify-between z-50 shadow-2xl transition-transform duration-300">
      <div>
          <div class="text-xl font-black text-accent font-heading leading-tight">১৬০০৳</div>
          <p class="text-xs font-black text-highlight animate-pulse"><i class="fa-solid fa-truck-fast"></i> ফ্রি ডেলিভারি!</p>
      </div>
      <a href="#checkout" class="btn-pulse text-white px-8 py-3.5 rounded-2xl font-black text-sm shadow-xl flex items-center gap-2">
          অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
      </a>
  </div>

  <footer class="bg-slate-900 text-slate-400 py-12 text-center">
      <p class="text-sm font-medium">&copy; <?= date('Y') ?> Premium Baby Collection. All rights reserved.</p>
  </footer>

  <script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('active'); });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    const stickyBar = document.getElementById('sticky-bar');
    const checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        if (window.scrollY > 300) {
            const rect = checkoutSec.getBoundingClientRect();
            stickyBar.style.transform = (rect.top <= window.innerHeight && rect.bottom >= 0) ? 'translateY(100%)' : 'translateY(0)';
        } else {
            stickyBar.style.transform = 'translateY(100%)';
        }
    });
  </script>
</body>
</html>