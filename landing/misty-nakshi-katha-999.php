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
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function img_url($name) { return '/../storage/uploads/media/' . $name; }

$images = [
    'media_20260531_035702_8d037e5f.jpg', 'media_20260314_054641_fa72f7ab.jpeg', 'media_20260314_054647_7561ce1e.jpeg', 'media_20260314_054655_a006245b.jpeg', 
    'media_20260314_054710_63b92e46.jpeg', 'media_20260314_054719_1be85ed5.jpeg', 'media_20260314_054726_c69b300e.jpeg', 'media_20260314_054738_be61dc4f.jpeg'
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>০-২ বছরের বেবিদের ৫ পিস মসলিন কাথা সেট - মিষ্টি রাণী শপ (৯৯৯ টাকা)</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

  <style>
    :root { --primary: #FF5A79; --primary-dark: #E03355; --secondary: #FFF0F3; --accent: #FF8A00; --dark: #2B2D42; }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #FAFAFC; color: #2B2D42; }
    .font-baloo { font-family: 'Baloo Da 2', cursive; } .hero-bg { background: radial-gradient(circle at 80% 20%, #FFE3E8 0%, #FAFAFC 60%); }
    .text-brand { color: var(--primary); } .bg-brand { background-color: var(--primary); } .bg-brand-dark { background-color: var(--primary-dark); } .bg-brand-light { background-color: var(--secondary); } .border-brand { border-color: var(--primary); }
    .blob { border-radius: 42% 58% 70% 30% / 45% 45% 55% 55%; animation: morph 8s linear infinite; }
    @keyframes morph { 0%, 100% { border-radius: 42% 58% 70% 30% / 45% 45% 55% 55%; } 50% { border-radius: 70% 30% 46% 54% / 30% 29% 71% 70%; } }
    .floating { animation: float 3s ease-in-out infinite; }
    @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    .pulse-btn { animation: pulse 2s infinite; }
    @keyframes pulse { 0%, 100% { transform: scale(1); box-shadow: 0 4px 20px rgba(255, 90, 121, 0.4); } 50% { transform: scale(1.03); box-shadow: 0 8px 30px rgba(255, 90, 121, 0.7); } }
    .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s ease; } .reveal.active { opacity: 1; transform: translateY(0); }
    .price-tag { font-family: 'Baloo Da 2', cursive; } .phone-tag { font-family: monospace; letter-spacing: -0.5px; }
    #sticky-bar { transition: transform 0.3s ease-in-out; } #sticky-bar.hide { transform: translateY(100%); }
  </style>
</head>
<body class="flex flex-col min-h-screen">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <div class="bg-brand text-white text-center py-2 px-4 text-sm font-semibold tracking-wide shadow-sm">
    <i class="fa-solid fa-gift mr-1 animate-bounce"></i> মিষ্টি রাণী শপ অফার: ৫ পিস কাথার সাথে পাচ্ছেন ৫ পিস ম্যাচিং রুমাল একদম ফ্রি!
  </div>

  <header class="hero-bg py-8 md:py-16 overflow-hidden">
    <div class="max-w-6xl mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
        
        <div class="order-2 md:order-1 text-center md:text-left">
          <span class="inline-block bg-white text-brand border border-brand/20 px-4 py-1 rounded-full text-sm font-bold shadow-sm mb-4">
            মিষ্টি রাণী শপ - ১০০% প্রিমিয়াম সুতি মসলিন
          </span>
          <h1 class="text-3xl md:text-5xl font-extrabold text-dark leading-tight mb-4 font-baloo">
            নবজাতক সোনামণির জন্য <br class="hidden md:block"/>
            <span class="text-brand">প্রিমিয়াম মসলিন কাথা</span> সেট
          </h1>
          <p class="text-gray-600 text-lg mb-6 leading-relaxed">
            সফট এবং বাচ্চার ত্বকের সম্পূর্ণ উপযোগী ৪ লেয়ারের আরামদায়ক কাথা। ওয়াশ করার পর আরও নরম হয়। সাইজ: ৩২/২৮ ইঞ্চি (০-২ বছর পর্যন্ত ব্যবহার উপযোগী)।
          </p>
          
          <div class="flex flex-col sm:flex-row items-center justify-center md:justify-start gap-4 mb-8">
            <div class="text-left bg-white p-3 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-3">
              <span class="text-gray-400 line-through text-lg price-tag">১৪৫০৳</span>
              <span class="text-3xl font-extrabold text-brand price-tag">৯৯৯৳</span>
            </div>
            <a href="#checkout" class="w-full sm:w-auto bg-brand hover:bg-brand-dark text-white font-bold text-lg px-8 py-3.5 rounded-full shadow-lg pulse-btn flex items-center justify-center gap-2">
              <i class="fa-solid fa-cart-shopping"></i> অর্ডার করুন
            </a>
          </div>

          <div class="grid grid-cols-3 gap-2 border-t border-gray-200/60 pt-4">
            <div class="text-center md:text-left">
              <div class="text-brand font-bold"><i class="fa-solid fa-shield-halved"></i> ১০০% পিওর</div>
              <div class="text-xs text-gray-500">অর্গানিক কটন</div>
            </div>
            <div class="text-center md:text-left">
              <div class="text-brand font-bold"><i class="fa-solid fa-truck-fast"></i> ফাস্ট ডেলিভারি</div>
              <div class="text-xs text-gray-500">সারা বাংলাদেশে</div>
            </div>
            <div class="text-center md:text-left">
              <div class="text-brand font-bold"><i class="fa-solid fa-hand-holding-dollar"></i> ক্যাশ অন</div>
              <div class="text-xs text-gray-500">ডেলিভারি সুবিধা</div>
            </div>
          </div>
        </div>

        <div class="order-1 md:order-2 flex justify-center relative">
          <div class="relative w-72 h-72 sm:w-96 sm:h-96">
            <div class="absolute inset-0 bg-brand/10 blob"></div>
            <img src="<?php echo img_url($images[0]); ?>" alt="মসলিন কাথা সেট" class="relative z-10 w-full h-full object-cover rounded-3xl shadow-xl floating">
            <div class="absolute -bottom-4 -left-4 z-20 bg-white p-3 rounded-2xl shadow-lg border border-gray-100 flex items-center gap-2">
              <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center text-green-600 font-bold">
                <i class="fa-solid fa-check"></i>
              </div>
              <div class="text-left leading-tight">
                <div class="text-xs text-gray-400 font-bold">অফার প্রাইস</div>
                <div class="font-extrabold text-dark price-tag text-lg">৯৯৯ টাকা</div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </header>

  <section class="py-12 bg-white">
    <div class="max-w-6xl mx-auto px-4">
      <div class="text-center mb-10 reveal">
        <h2 class="text-2xl md:text-4xl font-extrabold text-dark mb-2 font-baloo">আমাদের প্রতিটি কাথার ডিজাইন</h2>
        <p class="text-gray-500">ছবিতে ক্লিক করে বড় করে দেখে নিন প্রিমিয়াম ফিনিশিং ও কালার</p>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
        <?php foreach ($images as $index => $img): ?>
          <a href="<?php echo img_url($img); ?>" class="glightbox group block overflow-hidden rounded-2xl shadow-sm border border-gray-100 relative reveal">
            <img src="<?php echo img_url($img); ?>" alt="কাথা ডিজাইন" class="w-full h-44 sm:h-52 object-cover group-hover:scale-105 transition-transform duration-300">
            <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
              <i class="fa-solid fa-magnifying-glass-plus text-white text-2xl"></i>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="py-12 bg-brand-light/40">
    <div class="max-w-4xl mx-auto px-4">
      <div class="text-center mb-10 reveal">
        <h2 class="text-2xl md:text-3xl font-extrabold text-dark font-baloo">কেন এই মসলিন কাথা সেট আপনার বাচ্চার জন্য সেরা?</h2>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-start gap-4 reveal">
          <div class="w-12 h-12 rounded-xl bg-brand/10 text-brand flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-feather"></i>
          </div>
          <div>
            <h3 class="font-bold text-lg mb-1">অতিরিক্ত সফট ও আরামদায়ক</h3>
            <p class="text-gray-600 text-sm">১০০% সুতি মসলিন ফেব্রিক যা সংবেদনশীল ত্বকে র‍্যাশ বা অ্যালার্জি হতে দেয় না।</p>
          </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-start gap-4 reveal">
          <div class="w-12 h-12 rounded-xl bg-brand/10 text-brand flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-maximize"></i>
          </div>
          <div>
            <h3 class="font-bold text-lg mb-1">পারফেক্ট সাইজ (৩২/২৮ ইঞ্চি)</h3>
            <p class="text-gray-600 text-sm">নবজাতক থেকে শুরু করে ২ বছর পর্যন্ত খুব স্বাচ্ছন্দে ব্যবহার করা যায়।</p>
          </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-start gap-4 reveal">
          <div class="w-12 h-12 rounded-xl bg-brand/10 text-brand flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-layer-group"></i>
          </div>
          <div>
            <h3 class="font-bold text-lg mb-1">৪ লেয়ারের দীর্ঘস্থায়ী কোয়ালিটি</h3>
            <p class="text-gray-600 text-sm">চারটি স্তরে তৈরি হওয়ায় গরমে ঘাম শুষে নেয় এবং হালকা শীতে দেয় পরিমিত ওম।</p>
          </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-start gap-4 reveal">
          <div class="w-12 h-12 rounded-xl bg-brand/10 text-brand flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
          </div>
          <div>
            <h3 class="font-bold text-lg mb-1">৫ পিস ম্যাচিং রুমাল ফ্রি</h3>
            <p class="text-gray-600 text-sm">বাচ্চার মুখ মোছার জন্য নরম ৫টি ম্যাচিং সুতি রুমাল পাচ্ছেন একদম ফ্রি।</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section id="checkout" class="py-12 md:py-16 bg-white">
      <div class="max-w-3xl mx-auto px-4">
          <div class="text-center mb-8 reveal">
              <h2 class="text-4xl font-extrabold text-accent mb-3 animate-bounce">অর্ডার কনফার্ম করুন</h2>
              <p class="text-gray-600 text-xl font-bold">নিচের ফর্মটি সঠিক তথ্য দিয়ে পূরণ করুন</p>
              <p class="text-brand-dark font-bold mt-2">ডেলিভারি চার্জ: ঢাকা ৬০৳ | ঢাকার বাইরে ১১০৳</p>
          </div>
          
          <div class="bg-white p-6 md:p-10 rounded-2xl shadow-lg border border-gray-100">
             <div class="bg-brand-light p-4 rounded-lg mb-6 flex justify-between items-center font-bold">
                 <span class="text-brand-dark text-lg">৫ পিস কাথা + ৫ পিস রুমাল</span>
                 <span class="text-brand-dark price-tag text-2xl">৯৯৯৳</span>
             </div>
             
            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              }
            ?>
          </div>
          
          <div class="mt-8 text-center">
              <p class="text-gray-500 font-bold text-lg">
                  <i class="fa-solid fa-headset mr-2 text-brand"></i> হেল্পলাইন: 
                  <a href="tel:01836291136" class="font-bold text-gray-900 hover:text-brand phone-tag">01836-291136</a>
              </p>
          </div>
      </div>
  </section>

  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white shadow-[0_-5px_15px_rgba(0,0,0,0.1)] z-50 px-4 py-3 md:hidden flex items-center justify-between border-t border-gray-200">
      <div class="flex flex-col">
          <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">স্পেশাল প্রাইস</span>
          <span class="text-3xl font-extrabold text-brand-dark price-tag">৯৯৯৳</span>
      </div>
      <a href="#checkout" class="bg-accent text-white px-8 py-2.5 rounded-full font-bold shadow-lg flex items-center gap-2 pulse-btn">
          অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
      </a>
  </div>

  <footer class="bg-gray-900 text-gray-400 py-10 text-center mt-auto">
      <div class="max-w-4xl mx-auto px-4">
          <p class="mb-2">&copy; <?= date('Y') ?> মিষ্টি রাণী শপ. All rights reserved.</p>
          <p class="text-xs">নবজাতকের জন্য প্রিমিয়াম মসলিন কাথা সেট - ৩২/২৮ ইঞ্চি সাইজ।</p>
      </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    const observer = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('active'); observer.unobserve(e.target); } }), { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    const lightbox = GLightbox({ touchNavigation: true, loop: true });
    const stickyBar = document.getElementById('sticky-bar'), checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        const rect = checkoutSec.getBoundingClientRect();
        stickyBar.classList.toggle('hide', rect.top <= window.innerHeight && rect.bottom >= 0);
    });
  </script>
</body>
</html>
