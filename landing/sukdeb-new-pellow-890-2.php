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
  <title>Baby Head & Neck Support Pillow - প্রিমিয়াম বেবি পিলো</title>
  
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
      --primary: #0EA5E9;
      --primary-dark: #0369A1;
      --accent: #F43F5E;
      --accent-dark: #BE123C;
      --highlight: #F59E0B;
      --dark: #0F172A;
    }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #F8FAFC; color: var(--dark); }
    .font-heading { font-family: 'Anek Bangla', sans-serif; }
    .text-primary { color: var(--primary); }
    .bg-primary { background-color: var(--primary); }
    .border-primary { border-color: var(--primary); }
    .border-primary\/10 { border-color: rgba(14, 165, 233, 0.1); }
    .bg-primary\/10 { background-color: rgba(14, 165, 233, 0.1); }
    .bg-primary\/20 { background-color: rgba(14, 165, 233, 0.2); }
    .from-primary\/20 { --tw-gradient-from: rgba(14, 165, 233, 0.2) var(--tw-gradient-from-position); --tw-gradient-to: rgba(14, 165, 233, 0) var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .text-primaryDark { color: var(--primary-dark); }
    .bg-primaryDark { background-color: var(--primary-dark); }
    .text-accent { color: var(--accent); }
    .bg-accent { background-color: var(--accent); }
    .border-accent { border-color: var(--accent); }
    .shadow-accent\/30 { box-shadow: 0 10px 15px -3px rgba(244, 63, 94, 0.3), 0 4px 6px -4px rgba(244, 63, 94, 0.3); }
    .to-accent\/20 { --tw-gradient-to: rgba(244, 63, 94, 0.2) var(--tw-gradient-to-position); }
    .bg-accent\/20 { background-color: rgba(244, 63, 94, 0.2); }
    .bg-highlight { background-color: var(--highlight); }
    .text-highlight { color: var(--highlight); }
    .text-dark { color: var(--dark); }
    .bg-dark { background-color: var(--dark); }

    .hero-gradient {
        background: radial-gradient(circle at top right, #E0F2FE, transparent),
                    radial-gradient(circle at bottom left, #FFE4E6, transparent),
                    #F8FAFC;
    }
    .glass-card {
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.5);
        border-radius: 32px;
    }
    .pop-card {
        background: white;
        border-radius: 28px;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        border: 2px solid transparent;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
    }
    .pop-card:hover { transform: translateY(-12px); border-color: #0EA5E9; box-shadow: 0 25px 50px rgba(14, 165, 233, 0.2); }
    
    .btn-action {
        background: linear-gradient(45deg, #F43F5E, #E11D48);
        box-shadow: 0 10px 20px -5px rgba(225, 29, 72, 0.5);
        transition: all 0.3s;
    }
    .btn-action:hover { transform: scale(1.05); box-shadow: 0 15px 30px -5px rgba(225, 29, 72, 0.6); }

    .floating { animation: floating 3s ease-in-out infinite; }
    @keyframes floating { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-15px); } }

    .reveal { opacity: 0; transform: translateY(40px); transition: 1s ease-out; }
    .reveal.active { opacity: 1; transform: translateY(0); }

    .price-tag { background: linear-gradient(135deg, #0EA5E9 0%, #0369A1 100%); }
  </style>
</head>

<body class="text-dark antialiased">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <div class="bg-dark text-white text-center py-3 px-4 text-sm md:text-base font-bold relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-r from-primary/20 to-accent/20 animate-pulse"></div>
    <span class="relative z-10">🔥 ধামাকা অফার: ডেলিভারি চার্জ ঢাকার ভিতরে ৮০৳ এবং ঢাকার বাইরে ১১০৳!</span>
  </div>

  <header class="hero-gradient pt-16 pb-24 overflow-hidden">
    <div class="container mx-auto px-6">
      <div class="flex flex-col lg:flex-row items-center gap-16">
        
        <div class="w-full lg:w-1/2 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-white shadow-sm text-primary font-extrabold text-sm mb-8 border border-primary/10">
              <span class="flex h-2 w-2 rounded-full bg-primary animate-ping"></span>
              পাবলিক ডিমান্ডে স্টক আউট হওয়ার আগে নিন
          </div>
          
          <h1 class="text-5xl md:text-6xl lg:text-7xl font-black text-dark leading-[1.1] mb-8 font-heading">
            সোনামণির <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-blue-600">নিশ্চিন্ত ঘুম</span> <br/> 
            এখন এক বালিশেই!
          </h1>
          
          <p class="text-xl text-slate-600 mb-10 leading-relaxed font-medium">
            আপনার বাচ্চার মাথার শেপ ঠিক রাখতে এবং ঘাড়ের ১০০% সুরক্ষা দিতে নিয়ে এলাম প্রিমিয়াম কোয়ালিটি বেবি পিলো। 
          </p>
          
          <div class="glass-card p-8 inline-flex flex-col sm:flex-row items-center gap-10 shadow-xl border-white">
             <div class="text-center sm:text-left">
                <span class="text-slate-400 line-through text-xl font-bold">১৬৫০৳</span>
                <div class="text-5xl font-black text-accent tracking-tighter">৮৯০৳</div>
                <div class="text-xs font-bold text-primaryDark mt-1 bg-primary/10 px-3 py-1 rounded-full">ডেলিভারি: ঢাকা ৮০৳ | ঢাকার বাইরে ১১০৳</div>
             </div>
             
             <a href="#checkout" class="btn-action text-white text-2xl font-black px-12 py-6 rounded-3xl flex items-center gap-4">
               অর্ডার করুন <i class="fa-solid fa-arrow-right animate-bounce-x"></i>
             </a>
          </div>
        </div>
        
        <div class="w-full lg:w-1/2 relative">
           <div class="relative z-10 floating">
               <div class="p-4 bg-white rounded-[50px] shadow-[0_50px_100px_-20px_rgba(0,0,0,0.2)] transform rotate-2">
                   <img src="<?php echo img_url('media_20260423_034315_ac23c129.jpeg'); ?>" class="w-full h-auto rounded-[40px]">
               </div>
               
               <div class="absolute -top-10 -left-10 bg-highlight text-white h-28 w-28 rounded-full flex flex-col items-center justify-center font-black shadow-2xl border-4 border-white transform -rotate-12">
                   <span class="text-sm uppercase">ডিসকাউন্ট</span>
                   <span class="text-2xl">৪৬%</span>
               </div>
           </div>
           
           <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[120%] h-[120%] bg-primary/10 rounded-full blur-3xl -z-10"></div>
        </div>
      </div>
    </div>
  </header>

  <section class="py-24 bg-white">
      <div class="container mx-auto px-6">
          <div class="text-center max-w-3xl mx-auto mb-20 reveal">
              <h2 class="text-4xl md:text-5xl font-heading font-black text-dark mb-6">আমাদের প্রিমিয়াম কালারগুলো দেখুন</h2>
              <p class="text-slate-500 text-lg">প্রতিটি কালারই বাচ্চার কোমল ত্বকের সাথে মানানসই এবং আকর্ষণীয়।</p>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-3 gap-10 reveal">
              <div class="group">
                  <div class="overflow-hidden rounded-[40px] shadow-lg border-4 border-white transition-all group-hover:shadow-2xl">
                    <img src="<?php echo img_url('media_20260423_034323_65771e3c.jpeg'); ?>" class="w-full h-auto transform group-hover:scale-110 transition duration-700">
                  </div>
                  <h3 class="text-2xl font-black text-center mt-6 text-slate-800">গ্লসি রোজ পিঙ্ক</h3>
              </div>
              
              <div class="group">
                  <div class="overflow-hidden rounded-[40px] shadow-lg border-4 border-white transition-all group-hover:shadow-2xl">
                    <img src="<?php echo img_url('media_20260423_034326_d597ad68.jpeg'); ?>" class="w-full h-auto transform group-hover:scale-110 transition duration-700">
                  </div>
                  <h3 class="text-2xl font-black text-center mt-6 text-slate-800">স্কাই বেবি ব্লু</h3>
              </div>
              
              <div class="group">
                  <div class="overflow-hidden rounded-[40px] shadow-lg border-4 border-white transition-all group-hover:shadow-2xl">
                    <img src="<?php echo img_url('media_20260423_034331_cb114c79.jpeg'); ?>" class="w-full h-auto transform group-hover:scale-110 transition duration-700">
                  </div>
                  <h3 class="text-2xl font-black text-center mt-6 text-slate-800">সফট মিল্কি হোয়াইট</h3>
              </div>
          </div>
      </div>
  </section>

  <section class="py-24 bg-slate-900 text-white overflow-hidden relative">
      <div class="absolute top-0 right-0 w-96 h-96 bg-primary/20 rounded-full blur-[120px]"></div>
      <div class="absolute bottom-0 left-0 w-96 h-96 bg-accent/20 rounded-full blur-[120px]"></div>
      
      <div class="container mx-auto px-6 relative z-10">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-12 reveal">
              <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 backdrop-blur-md">
                  <div class="text-primary text-5xl mb-6"><i class="fa-solid fa-wind"></i></div>
                  <h4 class="text-2xl font-black mb-4">ব্রিদেবল মেশ</h4>
                  <p class="text-slate-400">পিছনের অংশে উন্নত মেশ কাপড় দেওয়া হয়েছে যা বাতাস চলাচলে সাহায্য করে, ফলে বাচ্চা ঘেমে যায় না।</p>
              </div>
              
              <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 backdrop-blur-md">
                  <div class="text-accent text-5xl mb-6"><i class="fa-solid fa-shield-heart"></i></div>
                  <h4 class="text-2xl font-black mb-4">মাথার শেপ সুরক্ষা</h4>
                  <p class="text-slate-400">মাঝখানে বিশেষ গর্ত থাকায় বাচ্চার মাথা চ্যাপ্টা হয় না এবং ঘাড়ের হাড় সুরক্ষিত থাকে।</p>
              </div>
              
              <div class="bg-white/5 p-10 rounded-[40px] border border-white/10 backdrop-blur-md">
                  <div class="text-highlight text-5xl mb-6"><i class="fa-solid fa-leaf"></i></div>
                  <h4 class="text-2xl font-black mb-4">অর্গানিক কটন</h4>
                  <p class="text-slate-400">১০০% অর্গানিক কটন ও প্রিমিয়াম পার্ল কটন দিয়ে তৈরি, যা বাচ্চার ত্বকের জন্য পুরোপুরি নিরাপদ।</p>
              </div>
          </div>
      </div>
  </section>

  <section id="checkout" class="py-24 bg-white relative">
      <div class="container mx-auto px-6">
          <div class="max-w-4xl mx-auto">
              <div class="text-center mb-16 reveal">
                  <h2 class="text-4xl md:text-5xl font-heading font-black text-dark mb-6">অর্ডার কনফার্ম করতে ফর্মটি পূরণ করুন</h2>
                  <div class="flex items-center justify-center gap-6">
                      <div class="h-1 w-20 bg-slate-200"></div>
                      <i class="fa-solid fa-truck-fast text-primary text-2xl"></i>
                      <div class="h-1 w-20 bg-slate-200"></div>
                  </div>
              </div>
              
              <div class="bg-white p-8 md:p-16 rounded-[50px] shadow-[0_40px_100px_-20px_rgba(0,0,0,0.15)] border border-slate-100">
                <?php
                  if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                      require __DIR__ . '/../includes/sections/checkout_section.php';
                  } else {
                      echo '<div class="text-center p-12 bg-red-50 text-red-600 rounded-3xl font-black">Error: Checkout Profile Missing</div>';
                  }
                ?>
              </div>
              
              <div class="mt-16 text-center">
                  <p class="text-slate-500 font-bold mb-6">ফোনে অর্ডার করতে চাইলে সরাসরি কল করুন:</p>
                  <a href="tel:01341004204" class="inline-flex items-center gap-4 bg-dark text-white px-12 py-6 rounded-full text-2xl font-black shadow-2xl hover:bg-black transition">
                      <i class="fa-solid fa-phone-volume animate-shake"></i> 01341-004204
                  </a>
              </div>
          </div>
      </div>
  </section>

  <a href="https://wa.me/8801341004204" target="_blank" class="fixed bottom-24 md:bottom-10 right-6 z-50">
      <div class="w-20 h-20 bg-[#25D366] rounded-full shadow-2xl flex items-center justify-center text-white text-4xl animate-bounce">
          <i class="fa-brands fa-whatsapp"></i>
      </div>
  </a>

  <div class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md border-t border-slate-200 p-4 md:hidden flex items-center justify-between z-[100] shadow-[0_-10px_30px_rgba(0,0,0,0.1)]">
      <div>
          <div class="text-2xl font-black text-accent leading-none">৮৯০৳</div>
          <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">ডেলিভারি ৮০-১১০৳</div>
      </div>
      <a href="#checkout" class="bg-accent text-white px-8 py-4 rounded-2xl font-black text-sm shadow-lg shadow-accent/30">
          অর্ডার করুন
      </a>
  </div>

  <footer class="bg-slate-50 py-12 text-center border-t border-slate-200">
      <p class="text-slate-500 font-medium">© <?= date('Y') ?> Premium Baby Collection - All Rights Reserved</p>
  </footer>

  <script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) entry.target.classList.add('active');
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
  </script>
</body>
</html>