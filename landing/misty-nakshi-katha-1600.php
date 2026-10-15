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
  <title>১৫ পিসের নবজাতক কম্বো - মিষ্টি রাণী শপ (১৬০০৳)</title>
  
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
    :root { --primary: #0891B2; --primary-dark: #164E63; --accent: #E11D48; --accent-hover: #BE185D; --highlight: #F59E0B; --dark: #0F172A; }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #F8FAFC; color: var(--dark); }
    .font-heading { font-family: 'Anek Bangla', sans-serif; }
    .gradient-hero { background: radial-gradient(circle at 10% 20%, rgba(8, 145, 178, 0.08) 0%, transparent 40%), radial-gradient(circle at 90% 80%, rgba(225, 29, 72, 0.08) 0%, transparent 40%), #F8FAFC; }
    .badge-blur { background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); }
    .card-hover { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); } .card-hover:hover { transform: translateY(-8px); box-shadow: 0 20px 30px -10px rgba(8, 145, 178, 0.15); }
    .btn-pulse { background: linear-gradient(135deg, #E11D48 0%, #BE185D 100%); box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.4); transition: all 0.3s ease; }
    .btn-pulse:hover { transform: translateY(-2px) scale(1.02); box-shadow: 0 15px 30px -5px rgba(225, 29, 72, 0.5); }
    .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s ease-out; } .reveal.active { opacity: 1; transform: translateY(0); }
  </style>
</head>

<body class="text-dark antialiased">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <div class="bg-gradient-to-r from-cyan-600 via-teal-600 to-cyan-700 text-white text-center py-2.5 px-4 text-xs md:text-sm font-black tracking-wide shadow-md">
    <span>🎉 মিষ্টি রাণী শপ ধামাকা অফার: মাত্র ১৬০০ টাকায় ডেলিভারি একদম ফ্রি! ক্যাশ অন ডেলিভারি সুবিধা!</span>
  </div>

  <header class="gradient-hero pt-10 pb-16 md:pt-16 md:pb-24 border-b border-cyan-50">
    <div class="container mx-auto px-4 max-w-6xl">
      <div class="flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        
        <div class="w-full lg:w-1/2 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full badge-blur text-cyan-700 font-extrabold text-xs md:text-sm mb-6 border border-cyan-100 shadow-sm">
              <span class="flex h-2 w-2 rounded-full bg-accent animate-ping"></span>
              মিষ্টি রাণী শপ - প্রিমিয়াম বেবি কালেকশন ২০২৬
          </div>
          
          <h1 class="text-3xl md:text-5xl lg:text-5xl font-black text-slate-900 leading-[1.2] mb-6 font-heading">
            নবজাতকের সম্পূর্ণ যত্ন <br/>
            <span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-600 to-teal-600">১৫ পিসের সুপার মেগা কম্বো</span> 
          </h1>
          
          <p class="text-base md:text-lg text-slate-600 mb-8 leading-relaxed font-medium">
            সোনামণির প্রয়োজনীয় পোশাক ও বিছানার সবকিছু পাচ্ছেন একসাথে ১০০% সুতি ও আরামদায়ক কাপড়ে। কোনো অগ্রিম টাকা ছাড়া ঘরে বসেই নিন।
          </p>
          
          <div class="badge-blur p-6 rounded-3xl inline-flex flex-col sm:flex-row items-center gap-6 shadow-xl border border-white max-w-full">
             <div class="text-center sm:text-left">
                <span class="text-slate-400 line-through text-lg font-bold">২৪০০৳</span>
                <div class="text-4xl md:text-5xl font-black text-accent tracking-tight font-heading">১৬০০৳</div>
                <div class="text-xs font-black text-teal-700 mt-1 bg-teal-50 px-3 py-1 rounded-full border border-teal-100 flex items-center gap-1 justify-center sm:justify-start">
                  <i class="fa-solid fa-truck-fast"></i> সারাদেশে ফ্রি ডেলিভারি!
                </div>
             </div>
             
             <a href="#checkout" class="btn-pulse text-white text-lg md:text-xl font-black px-8 py-4 rounded-2xl flex items-center justify-center gap-3 w-full sm:w-auto">
               অর্ডার করুন <i class="fa-solid fa-arrow-down-long animate-bounce"></i>
             </a>
          </div>
        </div>
        
        <div class="w-full lg:w-1/2 relative">
           <div class="relative z-10">
               <div class="p-3 bg-white rounded-3xl shadow-2xl border border-cyan-100 overflow-hidden group">
                   <img src="<?php echo img_url('media_20260422_002347_29910d6d.jpeg'); ?>" alt="১৫ পিস নবজাতক কম্বো" class="w-full h-auto rounded-2xl transform group-hover:scale-105 transition duration-700">
               </div>
               
               <div class="absolute -bottom-6 -left-6 bg-accent text-white p-4 rounded-2xl shadow-xl flex items-center gap-3 border-2 border-white">
                   <i class="fa-solid fa-award text-3xl"></i>
                   <div>
                       <div class="text-xs font-bold uppercase tracking-wider">১০০% গ্যারান্টি</div>
                       <div class="text-base font-black">প্রিমিয়াম কোয়ালিটি</div>
                   </div>
               </div>
           </div>
           
           <div class="absolute -top-10 -right-10 w-72 h-72 bg-cyan-200/40 rounded-full blur-3xl -z-10"></div>
        </div>
      </div>
    </div>
  </header>

  <section class="py-16 md:py-24 bg-white">
      <div class="container mx-auto px-4 max-w-6xl">
          <div class="text-center max-w-2xl mx-auto mb-16 reveal">
              <span class="text-cyan-600 font-extrabold text-sm uppercase tracking-wider">প্যাকেজে যা যা পাচ্ছেন</span>
              <h2 class="text-3xl md:text-4xl font-heading font-black text-slate-900 mt-2">১৫ পিস মেগা কম্বোর বিস্তারিত</h2>
              <div class="w-16 h-1 bg-cyan-500 mx-auto mt-4 rounded-full"></div>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
              <div class="bg-slate-50 p-6 rounded-3xl border border-slate-100 card-hover reveal">
                  <div class="overflow-hidden rounded-2xl mb-5 shadow-sm">
                    <img src="<?php echo img_url('media_20260422_002353_5583fe0e.jpeg'); ?>" class="w-full h-56 object-cover hover:scale-110 transition duration-500">
                  </div>
                  <h3 class="text-xl font-black text-slate-800 font-heading mb-2">৫ পিস প্রিমিয়াম কাথা</h3>
                  <p class="text-slate-600 text-sm">নবজাতকের নরম ত্বকের উপযোগী ১০০% সুতি ও আরামদায়ক নকশি কাথা সেট।</p>
              </div>
              
              <div class="bg-slate-50 p-6 rounded-3xl border border-slate-100 card-hover reveal">
                  <div class="overflow-hidden rounded-2xl mb-5 shadow-sm">
                    <img src="<?php echo img_url('media_20260422_002357_4f11453c.jpeg'); ?>" class="w-full h-56 object-cover hover:scale-110 transition duration-500">
                  </div>
                  <h3 class="text-xl font-black text-slate-800 font-heading mb-2">৫ পিস সুতি নিমা ও ফ্রক</h3>
                  <p class="text-slate-600 text-sm">বাচ্চার দৈনন্দিন ব্যবহারের জন্য নিখুঁত সেলাইয়ের নরম সুতি পোশাক।</p>
              </div>
              
              <div class="bg-slate-50 p-6 rounded-3xl border border-slate-100 card-hover reveal">
                  <div class="overflow-hidden rounded-2xl mb-5 shadow-sm">
                    <img src="<?php echo img_url('media_20260422_002401_0ca5c17d.jpeg'); ?>" class="w-full h-56 object-cover hover:scale-110 transition duration-500">
                  </div>
                  <h3 class="text-xl font-black text-slate-800 font-heading mb-2">৫ পিস ডায়াপার ও রুমাল</h3>
                  <p class="text-slate-600 text-sm">সহজে ধোয়া যায় এমন স্বাস্থ্যসম্মত সুতি কাপড় ও নরম ফেস টাওয়েল।</p>
              </div>
          </div>
      </div>
  </section>

  <section class="py-16 md:py-20 bg-cyan-900 text-white relative overflow-hidden">
      <div class="container mx-auto px-4 max-w-5xl relative z-10">
          <div class="text-center mb-12 reveal">
              <h2 class="text-3xl md:text-4xl font-heading font-black">আমাদের কম্বো কেন সেরা?</h2>
              <p class="text-cyan-200 mt-2 text-sm md:text-base">বাচ্চাদের পণ্য নির্বাচনের ক্ষেত্রে আমরা মানের সাথে কোনো আপোষ করি না</p>
          </div>
          
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 text-center reveal">
              <div class="p-6 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                  <i class="fa-solid fa-leaf text-3xl text-teal-300 mb-3"></i>
                  <h4 class="font-bold text-base mb-1">১০০% পিওর কটন</h4>
                  <p class="text-xs text-cyan-200">শিশুর ত্বকে চুলকানি বা র‍্যাশ মুক্ত রাখে</p>
              </div>
              <div class="p-6 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                  <i class="fa-solid fa-droplet text-3xl text-cyan-300 mb-3"></i>
                  <h4 class="font-bold text-base mb-1">সহজে ধোয়া যায়</h4>
                  <p class="text-xs text-cyan-200">বারবার ধোয়ায় নষ্ট হয় না বা রং উঠে না</p>
              </div>
              <div class="p-6 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                  <i class="fa-solid fa-gift text-3xl text-pink-300 mb-3"></i>
                  <h4 class="font-bold text-base mb-1">গিফটের জন্য সেরা</h4>
                  <p class="text-xs text-cyan-200">যে কারো বাচ্চার অনুষ্ঠানে উপহারের উপযুক্ত</p>
              </div>
              <div class="p-6 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                  <i class="fa-solid fa-shield-halved text-3xl text-yellow-300 mb-3"></i>
                  <h4 class="font-bold text-base mb-1">দেখে পেমেন্ট</h4>
                  <p class="text-xs text-cyan-200">পণ্য হাতে পেয়ে চেক করে টাকা দিন</p>
              </div>
          </div>
      </div>
  </section>

  <section id="checkout" class="py-16 md:py-24 bg-slate-50 relative">
      <div class="container mx-auto px-4 max-w-3xl">
          <div class="text-center mb-10 reveal">
              <h2 class="text-3xl md:text-4xl font-heading font-black text-slate-900 mb-3">অর্ডার কনফার্ম করতে ফর্মটি পূরণ করুন</h2>
              <p class="text-slate-600 text-sm md:text-base font-medium">আপনার নাম, ঠিকানা ও মোবাইল নাম্বার সঠিকভাবে দিন</p>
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
              <a href="tel:01836291136" class="inline-flex items-center gap-3 bg-dark text-white px-8 py-3.5 rounded-full text-lg font-black shadow-xl hover:bg-black transition">
                  <i class="fa-solid fa-phone-volume text-accent animate-pulse"></i> 01836-291136
              </a>
          </div>
      </div>
  </section>

  <a href="https://wa.me/8801836291136" target="_blank" class="fixed bottom-20 md:bottom-8 right-5 z-40">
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
      <p class="text-sm font-medium">&copy; <?= date('Y') ?> মিষ্টি রাণী শপ. All rights reserved.</p>
  </footer>

  <script>
    const observer = new IntersectionObserver((entries) => { entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('active'); }); }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    const stickyBar = document.getElementById('sticky-bar'), checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        const rect = checkoutSec.getBoundingClientRect();
        stickyBar.style.transform = (window.scrollY > 300 && !(rect.top <= window.innerHeight && rect.bottom >= 0)) ? 'translateY(0)' : 'translateY(100%)';
    });
  </script>
</body>
</html>
