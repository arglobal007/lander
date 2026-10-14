<?php ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Fetch Profile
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
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>চুল পড়া বন্ধ ও নতুন চুল গজানোর গ্যারান্টি</title>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS & Google Fonts -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root { --brand-color: #365314; --brand-light: #bef264; --brand-accent: #4d7c0f; --gold-color: #ca8a04; }
    body { font-family: 'Hind Siliguri', sans-serif; background: linear-gradient(180deg, #f7fee7 0%, #ffffff 100%); min-height: 100vh; }
    .bg-pattern { background-image: radial-gradient(#65a30d 0.5px, transparent 0.5px); background-size: 20px 20px; opacity: 0.2; }
    h1, h2, h3, .heading-font { font-family: 'Anek Bangla', sans-serif; }
    .bg-gradient-herbal { background: linear-gradient(135deg, #365314 0%, #1a2e05 100%); }
    .bg-gradient-gold { background: linear-gradient(to right, #eab308, #ca8a04); }
    .text-brand { color: #365314; }
    .bg-brand { background-color: #365314; }
    .border-brand { border-color: #365314; }
    .bg-brand-light { background-color: #bef264; }
    .text-brand-accent { color: #4d7c0f; }
    .border-brand-accent\/20 { border-color: rgba(77, 124, 15, 0.2); }
    .border-brand\/10 { border-color: rgba(54, 83, 20, 0.1); }
    .border-brand\/20 { border-color: rgba(54, 83, 20, 0.2); }
    .from-brand { --tw-gradient-from: #365314 var(--tw-gradient-from-position, ); --tw-gradient-to: rgb(54 83 20 / 0) var(--tw-gradient-to-position, ); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .to-brand-accent { --tw-gradient-to: #4d7c0f var(--tw-gradient-to-position, ); }
    .to-brand-light { --tw-gradient-to: #bef264 var(--tw-gradient-to-position, ); }
    .from-brand-light\/40 { --tw-gradient-from: rgba(190, 242, 100, 0.4) var(--tw-gradient-from-position, ); --tw-gradient-to: rgb(190 242 100 / 0) var(--tw-gradient-to-position, ); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .text-gold { color: #ca8a04; }
    .bg-gold { background-color: #ca8a04; }
    .bg-gold-light { background-color: #fef08a; }
    .border-gold { border-color: #ca8a04; }
    .border-gold\/10 { border-color: rgba(202, 138, 4, 0.1); }
    .from-gold { --tw-gradient-from: #ca8a04 var(--tw-gradient-from-position, ); --tw-gradient-to: rgb(202 138 4 / 0) var(--tw-gradient-to-position, ); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .shadow-glow { box-shadow: 0 0 20px rgba(101, 163, 13, 0.4); }
    .shadow-card { box-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.1); }
    .pulse-custom { animation: pulse-c 2s infinite; }
    @keyframes pulse-c { 0% { box-shadow: 0 0 0 0 rgba(202, 138, 4, 0.7); } 70% { box-shadow: 0 0 0 10px rgba(202, 138, 4, 0); } 100% { box-shadow: 0 0 0 0 rgba(202, 138, 4, 0); } }
    .float-img { animation: float 6s ease-in-out infinite; }
    @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-15px); } }
    #stickyBar.hide { transform: translateY(100%); }
    .check-list li { margin-bottom: 12px; display: flex; align-items: center; gap: 10px; }
    .check-list i { color: #fff; background: #65a30d; padding: 4px; border-radius: 50%; font-size: 12px; }
  </style>
</head>

<body class="text-gray-800 antialiased relative">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
  <div class="fixed inset-0 bg-pattern pointer-events-none z-0"></div>

  <!-- Top Alert Bar -->
  <div class="bg-gradient-herbal text-white text-sm py-2 text-center font-bold px-2 tracking-wide relative z-10">
    🌿 ১০০% প্রাকৃতিক উপাদান • বিএসটিআই অনুমোদিত • কেমিকেল মুক্ত 🌿
  </div>

  <!-- HERO SECTION -->
  <header class="relative pb-12 pt-8 lg:pt-16 overflow-hidden rounded-b-[3rem] shadow-sm z-10">
    <div class="container mx-auto px-4 relative">
      <div class="bg-white/60 backdrop-blur-md rounded-[2.5rem] p-6 lg:p-12 border border-brand-light shadow-xl">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
          
          <!-- Text Content -->
          <div class="text-center lg:text-left order-2 lg:order-1">
            <span class="bg-brand-light text-brand-accent px-5 py-1.5 rounded-full text-sm font-bold mb-6 inline-block border border-brand-accent/20">
              <i class="fa-solid fa-leaf"></i> Misty Herbal Hair Oil
            </span>
            
            <h1 class="text-4xl lg:text-6xl font-bold leading-tight text-gray-900 mb-6 heading-font">
              চুল পড়া বন্ধ হবে <br><span class="text-brand">১০০% গ্যারান্টি</span>
            </h1>
            
            <p class="text-lg text-gray-700 mb-8 font-medium leading-relaxed">
              Misty Hair Oil-এর ভেষজ উপাদান চুলের গোড়ায় পুষ্টি যোগায়, চুল পড়া বন্ধ করে এবং নতুন চুল গজাতে সাহায্য করে। মাত্র ১টি ফাইলেই পরিবর্তন দেখুন।
            </p>

            <div class="flex flex-wrap justify-center lg:justify-start gap-4 mb-8 text-sm md:text-base">
              <div class="flex items-center gap-2 bg-white px-4 py-2 rounded-xl shadow-sm border border-green-200">
                <i class="fa-solid fa-check text-brand-accent text-xl"></i><span class="font-bold text-gray-800">চুল পড়া বন্ধ</span>
              </div>
              <div class="flex items-center gap-2 bg-white px-4 py-2 rounded-xl shadow-sm border border-green-200">
                <i class="fa-solid fa-check text-brand-accent text-xl"></i><span class="font-bold text-gray-800">নতুন চুল গজায়</span>
              </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-6">
              <div class="text-center sm:text-left">
                <p class="text-gray-400 line-through font-bold">১৫০০৳</p>
                <p class="text-4xl font-extrabold text-gold">৯০০ টাকা</p>
              </div>
              <a href="#checkout" class="pulse-custom bg-gradient-gold text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg hover:scale-105 transition flex items-center gap-3">
                <i class="fa-solid fa-cart-shopping"></i> অর্ডার করুন
              </a>
            </div>
          </div>

          <!-- Product Image -->
          <div class="order-1 lg:order-2 flex justify-center relative">
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-80 h-80 bg-brand-light rounded-full opacity-50 blur-3xl animate-pulse"></div>
            <img src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20260114_040536_534ec3cb.jpg" 
                 alt="Misty Hair Oil" fetchpriority="high" loading="eager"
                 class="relative w-full max-w-sm rounded-2xl shadow-card border-4 border-white float-img z-10 bg-white"
                 onerror="this.src='https://placehold.co/500x500/365314/ffffff?text=Misty+Hair+Oil'">
            <div class="absolute -bottom-6 -left-4 bg-white px-5 py-3 rounded-xl shadow-lg border-l-4 border-gold flex items-center gap-3 z-20">
              <div class="bg-yellow-100 p-2 rounded-full text-gold"><i class="fa-solid fa-star text-2xl"></i></div>
              <div><p class="text-xs text-gray-500 font-bold uppercase">Original</p><p class="text-sm font-extrabold text-gray-800">Brand</p></div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </header>

  <!-- PAIN POINTS SECTION -->
  <section class="py-16 relative z-10">
    <div class="container mx-auto px-4">
      <div class="text-center mb-10">
        <h2 class="text-3xl lg:text-4xl font-bold text-gray-900 heading-font">আপনি কি এই সমস্যাগুলোয় ভুগছেন?</h2>
        <div class="h-1 w-20 bg-gold mx-auto mt-3 rounded"></div>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
        <div class="flex items-center gap-4 p-5 rounded-2xl bg-white border-l-4 border-red-500 shadow-md hover:shadow-xl transition">
          <i class="fa-solid fa-xmark text-white bg-red-500 rounded-full w-8 h-8 flex items-center justify-center"></i><p class="text-gray-700 font-medium">প্রতিদিন প্রচুর পরিমাণে চুল পড়ে যাচ্ছে?</p>
        </div>
        <div class="flex items-center gap-4 p-5 rounded-2xl bg-white border-l-4 border-red-500 shadow-md hover:shadow-xl transition">
          <i class="fa-solid fa-xmark text-white bg-red-500 rounded-full w-8 h-8 flex items-center justify-center"></i><p class="text-gray-700 font-medium">মাথার সামনে বা মাঝখানে টাক পড়ে যাচ্ছে?</p>
        </div>
        <div class="flex items-center gap-4 p-5 rounded-2xl bg-white border-l-4 border-red-500 shadow-md hover:shadow-xl transition">
          <i class="fa-solid fa-xmark text-white bg-red-500 rounded-full w-8 h-8 flex items-center justify-center"></i><p class="text-gray-700 font-medium">অকালে চুল পেকে সাদা হয়ে যাচ্ছে?</p>
        </div>
        <div class="flex items-center gap-4 p-5 rounded-2xl bg-white border-l-4 border-red-500 shadow-md hover:shadow-xl transition">
          <i class="fa-solid fa-xmark text-white bg-red-500 rounded-full w-8 h-8 flex items-center justify-center"></i><p class="text-gray-700 font-medium">খুশকির কারণে চুল রুক্ষ হয়ে গেছে?</p>
        </div>
      </div>
    </div>
  </section>

  <!-- BENEFITS -->
  <section class="py-16 bg-gradient-to-b from-brand-light/40 to-white">
    <div class="container mx-auto px-4">
      <div class="text-center mb-12">
        <h2 class="text-3xl lg:text-4xl font-bold text-brand heading-font">কেন এটি সেরা?</h2>
        <p class="text-gray-600 mt-2 font-medium">আমাদের অয়েলের বিশেষ কার্যকারিতা</p>
        <div class="h-1 w-20 bg-gold mx-auto mt-3 rounded-full"></div>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
        <div class="bg-white p-5 rounded-2xl text-center shadow-lg border border-brand/10 relative overflow-hidden group hover:-translate-y-2 transition duration-300">
          <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-brand to-brand-accent"></div>
          <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-brand-light flex items-center justify-center shadow-md group-hover:scale-110 transition"><i class="fa-solid fa-shield-halved text-2xl text-brand"></i></div>
          <h3 class="font-bold text-lg text-gray-800 mb-1">চুল পড়া রোধ</h3><p class="text-xs text-gray-500">৩-৭ দিনেই চুল পড়া কমায়</p>
        </div>
        <div class="bg-white p-5 rounded-2xl text-center shadow-lg border border-gold/10 relative overflow-hidden group hover:-translate-y-2 transition duration-300">
          <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-gold to-yellow-400"></div>
          <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-yellow-100 flex items-center justify-center shadow-md group-hover:scale-110 transition"><i class="fa-solid fa-seedling text-2xl text-gold"></i></div>
          <h3 class="font-bold text-lg text-gray-800 mb-1">নতুন চুল</h3><p class="text-xs text-gray-500">চুলের গোড়া শক্ত করে</p>
        </div>
        <div class="bg-white p-5 rounded-2xl text-center shadow-lg border border-brand/10 relative overflow-hidden group hover:-translate-y-2 transition duration-300">
          <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-brand to-brand-light"></div>
          <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-brand-light flex items-center justify-center shadow-md group-hover:scale-110 transition"><i class="fa-solid fa-wand-magic-sparkles text-2xl text-brand"></i></div>
          <h3 class="font-bold text-lg text-gray-800 mb-1">কালো ও উজ্জ্বল</h3><p class="text-xs text-gray-500">চুলকে করে ঘন ও সিল্কি</p>
        </div>
        <div class="bg-white p-5 rounded-2xl text-center shadow-lg border border-gold/10 relative overflow-hidden group hover:-translate-y-2 transition duration-300">
          <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-gold to-yellow-400"></div>
          <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gold-light flex items-center justify-center shadow-md group-hover:scale-110 transition"><i class="fa-solid fa-snowflake text-2xl text-gold"></i></div>
          <h3 class="font-bold text-lg text-gray-800 mb-1">খুশকি মুক্ত</h3><p class="text-xs text-gray-500">মাথার ত্বক পরিষ্কার রাখে</p>
        </div>
      </div>
    </div>
  </section>

  <!-- PRICING SECTION -->
  <section class="py-20 relative z-10">
    <div class="container mx-auto px-4">
      <div class="text-center mb-16">
        <h2 class="text-3xl lg:text-4xl font-bold text-gray-900 heading-font">সাশ্রয়ী প্যাকেজ সমূহ</h2>
        <p class="text-gray-600 mt-2 font-medium">আপনার প্রয়োজন অনুযায়ী বেছে নিন</p>
      </div>

      <div class="grid lg:grid-cols-2 gap-8 max-w-4xl mx-auto">
        <!-- Starter Plan -->
        <div class="bg-white border-2 border-green-100 rounded-3xl p-8 hover:border-brand transition relative shadow-lg">
          <h3 class="text-2xl font-bold text-gray-700">১ মাসের কোর্স</h3>
          <p class="text-sm text-gray-500 mb-6">চুল পড়া বন্ধ করতে</p>
          <div class="flex items-baseline gap-3 mb-6">
            <span class="text-4xl font-extrabold text-brand">৯০০৳</span>
            <span class="text-gray-400 line-through">১৫০০৳</span>
          </div>
          <ul class="check-list text-gray-600 mb-8">
            <li><i class="fa-solid fa-check"></i> ১টি ফাইল (Misty Hair Oil)</li>
            <li><i class="fa-solid fa-check"></i> চুল পড়া বন্ধ করে</li>
            <li><i class="fa-solid fa-check"></i> ফ্রি হোম ডেলিভারি</li>
          </ul>
          <a href="#checkout" class="block w-full py-3.5 bg-gray-50 text-brand font-bold text-center rounded-xl hover:bg-brand hover:text-white transition border border-brand">অর্ডার করুন</a>
        </div>

        <!-- Best Value -->
        <div class="bg-brand text-white rounded-3xl p-8 shadow-2xl relative overflow-hidden transform lg:-translate-y-4 border-4 border-gold">
          <div class="absolute top-0 right-0 bg-gold text-white text-xs font-bold px-4 py-1.5 rounded-bl-xl uppercase tracking-wider shadow-sm">Most Popular</div>
          <h3 class="text-2xl font-bold mb-1">২ মাসের ফুল কোর্স</h3>
          <p class="text-sm text-green-200 mb-6">নতুন চুল গজানোর জন্য সেরা</p>
          <div class="flex items-baseline gap-3 mb-6">
            <span class="text-5xl font-extrabold text-gold">১৫০০৳</span>
            <span class="text-green-200 line-through">২৫০০৳</span>
          </div>
          <ul class="check-list text-gray-100 mb-8">
            <li><i class="fa-solid fa-check !bg-gold text-black"></i> ২টি ফাইল (স্থায়ী সমাধান)</li>
            <li><i class="fa-solid fa-check !bg-gold text-black"></i> নতুন চুল গজাতে সাহায্য করে</li>
            <li><i class="fa-solid fa-check !bg-gold text-black"></i> ১০০০ টাকা সাশ্রয়!</li>
          </ul>
          <a href="#checkout" class="pulse-custom block w-full py-4 bg-gold text-white font-bold text-center rounded-xl hover:bg-white hover:text-gold transition shadow-lg">১৫০০ টাকায় অর্ডার করুন</a>
        </div>
      </div>
    </div>
  </section>

  <!-- CHECKOUT AREA -->
  <div id="checkout" class="py-16 relative z-10">
    <div class="container mx-auto px-4">
      <div class="max-w-6xl mx-auto border-2 border-brand/20 rounded-[2rem] p-1 bg-white/50 backdrop-blur-sm shadow-xl">
        <div class="rounded-[1.8rem] overflow-hidden bg-white">
          <div class="bg-brand p-6 text-center">
            <h2 class="text-2xl font-bold text-white">অর্ডার কনফার্ম করুন</h2>
            <p class="text-green-100 text-sm mt-1">নিচের ফর্মটি পূরণ করুন, আমরা যোগাযোগ করবো</p>
          </div>
          <div class="p-6 md:p-10">
            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              } else {
                  echo '<div class="text-center py-10 bg-red-50 rounded-xl border border-red-200"><p class="text-red-500 font-bold">চেকআউট প্রোফাইল লোড হয়নি!</p></div>';
              }
            ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  <footer class="bg-black text-gray-400 py-8 text-center text-sm border-t border-gray-800 relative z-10">
    <p>&copy; <?php echo date('Y'); ?> Khajura Bazar. All rights reserved.</p>
  </footer>

  <!-- STICKY MOBILE BAR -->
  <div id="stickyBar" class="fixed bottom-0 left-0 w-full z-50 md:hidden transition-transform duration-300 translate-y-0">
    <div class="bg-white border-t border-gray-200 p-3 flex items-center justify-between shadow-[0_-5px_20px_rgba(0,0,0,0.15)]">
      <div class="flex flex-col pl-2">
        <span class="text-[10px] text-gray-500 uppercase font-bold tracking-wider">Discount Price</span>
        <span class="text-xl font-extrabold text-brand">৯০০৳</span>
      </div>
      <a href="#checkout" class="bg-gold hover:bg-orange-600 text-white px-8 py-2.5 rounded-lg font-bold shadow-lg animate-pulse">অর্ডার করুন</a>
    </div>
  </div>

  <script>
    const stickyBar = document.getElementById("stickyBar");
    const checkoutSection = document.getElementById("checkout");
    window.addEventListener("scroll", () => {
      const rect = checkoutSection.getBoundingClientRect();
      stickyBar.classList.toggle("translate-y-full", rect.top < window.innerHeight && rect.bottom > 0);
    });
  </script>
</body>
</html>