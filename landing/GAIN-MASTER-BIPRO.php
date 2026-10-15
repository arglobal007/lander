<?php ob_start(); ?>
<?php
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
        $prod_stmt = $pdo->prepare("
            SELECT p.name, p.price, p.image_url FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL
        ");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$galleryImages = [
  'https://khajurabazar.store/storage/uploads/media/media_20260531_032017_896f6862.jpg',
  'https://khajurabazar.store/storage/uploads/media/media_20260531_032025_0236a8ab.jpg',
  'https://khajurabazar.store/storage/uploads/media/media_20260531_032103_107e50b3.jpg',
  'https://khajurabazar.store/storage/uploads/media/media_20260531_032107_db492a77.jpg',
  'https://khajurabazar.store/storage/uploads/media/media_20260531_032110_fb7c77c1.jpg',
  'https://khajurabazar.store/storage/uploads/media/media_20260531_032113_ddd7fa54.jpg'
];
$benefits = [
  'দ্রুত মাসল গ্রোথ ও রিকভারি নিশ্চিত করে', 'EnergyEdge Shake বানিয়ে খাওয়া যায়',
  'স্ট্যামিনা এবং এনার্জি বহুগুণ বাড়িয়ে দেয়', 'সম্পূর্ণ প্রিমিয়াম ও ১০০% অরিজিনাল ফর্মুলা',
  'কোনো প্রকার ক্ষতিকর সাইড-ইফেক্ট নেই', 'অগ্রিম টাকা নয় · ক্যাশ অন ডেলিভারি'
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🔥 Free Home Delivery! 🔥 Original Gain Master Protein Powder</title>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" /><link rel="alternate icon" href="/favicon.ico" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    :root { --brand: #dc2626; --brand-light: #fee2e2; --brand-dark: #991b1b; --accent-gold: #fbbf24; --accent-dark: #111827; --base-bg: #f8fafc; --base-text: #0f172a; }
    body { font-family: 'Anek Bangla', sans-serif; background-color: var(--base-bg); color: var(--base-text); } html { scroll-behavior: smooth; }
    h1, h2, h3, p, span, li, a, button { font-family: 'Anek Bangla', sans-serif; font-weight: 600; }
    .text-base-text { color: var(--base-text); } .shadow-soft { box-shadow: 0 20px 60px rgba(220, 38, 38, 0.15); }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    #stickyBar.hide { transform: translateY(120%); }
    .wa-float { position: fixed; bottom: 100px; right: 20px; background-color: #25d366; color: #FFF; border-radius: 50px; padding: 10px 18px; box-shadow: 2px 5px 15px rgba(0,0,0,0.2); z-index: 100; display: flex; align-items: center; gap: 8px; font-weight: bold; text-decoration: none; transition: transform 0.3s ease; }
    .wa-float:hover { transform: scale(1.05); }
    @media screen and (max-width: 767px) { .wa-float { bottom: 85px; right: 15px; padding: 8px 14px; } .wa-float span { display: none; } }
  </style>
</head>
<body class="text-base-text overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
  <a href="https://wa.me/8801836291136" target="_blank" class="wa-float" aria-label="WhatsApp Contact"><i class="fa-brands fa-whatsapp text-3xl"></i><span>Chat Korun: 01836-291136</span></a>
  <div id="offerTopbar" class="sticky top-0 z-[9999] w-full bg-gradient-to-r from-red-700 via-red-600 to-red-700 shadow-md">
    <div class="mx-auto flex max-w-md items-center justify-between gap-3 px-3 py-2">
      <p class="text-[18px] font-extrabold leading-snug text-white">🔥 অফার শেষ হওয়ার আগেই অর্ডার করুন</p>
      <div class="flex items-center gap-1.5">
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow border border-red-500"><div id="dd" class="text-[18px] font-extrabold leading-none text-white">00</div><div class="text-[10px] font-bold text-neutral-200">DAY</div></div>
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow border border-red-500"><div id="hh" class="text-[18px] font-extrabold leading-none text-white">00</div><div class="text-[10px] font-bold text-neutral-200">HRS</div></div>
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow border border-red-500"><div id="mm" class="text-[18px] font-extrabold leading-none text-white">00</div><div class="text-[10px] font-bold text-neutral-200">MIN</div></div>
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow border border-red-500"><div id="ss" class="text-[18px] font-extrabold leading-none text-white">00</div><div class="text-[10px] font-bold text-neutral-200">SEC</div></div>
      </div>
    </div>
  </div>
  <header class="relative overflow-hidden bg-white">
    <div class="absolute top-0 right-0 -mt-20 -mr-20 w-80 h-80 bg-red-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
    <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-80 h-80 bg-orange-100 rounded-full blur-3xl opacity-50"></div>
    <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-20">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center">
        <div class="order-2 lg:order-1 text-center lg:text-left space-y-6">
          <div class="inline-flex items-center gap-2 bg-slate-900 border border-slate-700 px-4 py-2 rounded-full mb-2"><span class="flex text-yellow-500 text-sm"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span><span class="text-xs font-bold text-white uppercase tracking-wide">১০০% অরিজিনাল প্রোটিন</span></div>
          <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight">দুর্বলতা কাটিয়ে মাসল গেইন করতে চান? <br class="hidden lg:block" /><span class="text-red-600">Gain Master Protein Powder</span> ব্যবহার করুন</h1>
          <ul class="space-y-3 text-lg text-gray-700 mt-6">
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-dumbbell text-red-600 text-xl"></i> দ্রুত মাসল গেইন ও রিকভারি নিশ্চিত করে</li>
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-bolt text-red-600 text-xl"></i> সারাদিনের স্ট্যামিনা এবং এনার্জি বহুগুণ বাড়ায়</li>
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-shield-halved text-red-600 text-xl"></i> ১০০% অরিজিনাল ও সাইড-ইফেক্ট মুক্ত</li>
          </ul>
          <div class="bg-white border-2 border-red-100 rounded-xl p-5 shadow-sm inline-block w-full lg:w-auto mt-6">
              <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
                  <div class="text-center sm:text-left"><span class="text-gray-400 line-through text-lg block">১৫০০ টাকা</span><span class="text-4xl font-extrabold text-red-600">৯৯০ টাকা</span></div>
                  <div class="h-10 w-px bg-gray-200 hidden sm:block"></div>
                  <div class="text-center sm:text-left space-y-1"><p class="text-green-700 font-extrabold text-sm bg-green-50 px-2 py-1 rounded inline-block"><i class="fa-solid fa-truck-fast"></i> সারা দেশে ফ্রি ডেলিভারি!</p><p class="text-slate-600 font-bold text-xs">✅ পন্য হাতে পেয়ে টাকা পরিশোধ করবেন</p></div>
              </div>
          </div>
          <div class="pt-4"><a href="#checkout" class="relative inline-flex items-center justify-center w-full sm:w-auto gap-3 bg-red-600 text-white text-xl font-bold px-10 py-4 rounded-full shadow-[0_8px_20px_rgba(220,38,38,0.35)] hover:bg-red-700 hover:-translate-y-1 transition-all duration-300"><i class="fa-solid fa-cart-shopping animate-bounce"></i> এখনই অর্ডার করুন</a></div>
        </div>
        <div class="order-1 lg:order-2 flex justify-center">
          <div class="relative w-full max-w-md mx-auto group">
              <div class="absolute inset-0 bg-gradient-to-tr from-red-100 to-orange-50 rounded-3xl transform rotate-3 scale-105 -z-10 transition-transform duration-500 group-hover:rotate-6"></div>
              <img src="https://khajurabazar.store/storage/uploads/media/media_20260531_032017_896f6862.jpg" alt="Gain Master Original" class="w-full h-auto drop-shadow-2xl rounded-3xl border-4 border-white object-cover" loading="lazy" />
          </div>
        </div>
      </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 pb-10">
      <p class="text-center text-gray-500 text-sm mb-4 font-bold uppercase tracking-wider">প্রোডাক্টের আরো ছবি</p>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-6 gap-4">
          <?php foreach ($galleryImages as $img): ?>
          <a href="<?php echo htmlspecialchars($img); ?>" class="glightbox block rounded-xl overflow-hidden bg-slate-100 border border-slate-200 shadow-sm hover:shadow-lg transition-all duration-300">
              <div class="w-full h-36 sm:h-44 overflow-hidden relative">
                  <img src="<?php echo htmlspecialchars($img); ?>" alt="Gallery Image" class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-300">
              </div>
              <div class="px-3 py-2 text-center text-xs text-gray-600 font-bold bg-white">বড় করে দেখুন</div>
          </a>
          <?php endforeach; ?>
      </div>
    </div>
  </header>

  <section class="bg-white py-16 border-t border-slate-100">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন Gain Master Protein বেছে নেবেন?</h2>
        <p class="text-lg text-gray-600">ফিটনেস এবং মাসল বিল্ডিংয়ের জন্য সবচেয়ে নির্ভরযোগ্য এবং প্রিমিয়াম ফর্মুলা।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?>
        <div class="bg-slate-50 rounded-2xl border border-slate-100 shadow-sm p-6 flex items-start gap-4 hover:shadow-md hover:border-red-200 transition-all duration-300">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-red-100 text-red-600 rounded-full text-2xl">
            <i class="fa-solid fa-circle-check"></i>
          </span>
          <p class="text-gray-900 font-bold text-lg leading-snug mt-1"><?php echo htmlspecialchars($benefit); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="bg-slate-900 py-16 relative overflow-hidden">
    <div class="absolute top-0 right-0 w-64 h-64 bg-red-600 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
    <div class="max-w-6xl mx-auto px-6 grid lg:grid-cols-3 gap-10 relative z-10">
      <div class="lg:col-start-1 lg:col-span-1 flex justify-center items-center">
          <img src="https://khajurabazar.store/storage/uploads/media/media_20260531_032107_db492a77.jpg" alt="Special Offer" class="rounded-3xl shadow-2xl border-4 border-slate-700 w-full max-w-[300px] object-cover">
      </div>
      <div class="bg-white rounded-3xl shadow-2xl p-10 flex flex-col justify-between hover:scale-105 transition-transform duration-300 lg:col-start-2 lg:col-span-2 border-t-4 border-red-600">
        <div class="text-center lg:text-left">
          <div class="inline-block bg-red-100 text-red-800 px-5 py-2 rounded-full font-extrabold mb-6 text-sm tracking-widest uppercase">🔥 স্পেশাল ডিসকাউন্ট</div>
          <h2 class="text-4xl font-extrabold text-gray-900 mb-4">১ কেজি জার <span class="text-red-600 block mt-2 text-6xl">৯৯০ টাকা</span></h2>
          <p class="text-gray-400 text-lg line-through mb-2 font-bold">পূর্বের মূল্য ১৫০০ টাকা</p>
          <div class="mt-4 mb-6">
              <span class="text-green-700 text-lg font-extrabold bg-green-50 border border-green-200 py-2 px-6 rounded-lg inline-flex items-center gap-2">
                  <i class="fa-solid fa-gift"></i> ডেলিভারি চার্জ: সারা দেশে সম্পূর্ণ ফ্রি!
              </span>
          </div>
          <div class="flex flex-wrap justify-center lg:justify-start gap-3 mb-6">
            <span class="px-4 py-1.5 rounded-md border border-slate-300 text-slate-600 font-bold text-sm bg-slate-50">১ কেজি জার</span>
            <span class="px-4 py-1.5 rounded-md border border-slate-300 text-slate-600 font-bold text-sm bg-slate-50">২ কেজি জার</span>
          </div>
        </div>
        <a href="#checkout" class="mt-2 inline-block bg-red-600 text-white font-bold text-xl px-10 py-4 rounded-xl shadow-lg hover:bg-red-700 hover:scale-105 transition-transform duration-300 text-center uppercase tracking-wide">
          🛒 এখনই অর্ডার করুন
        </a>
      </div>
    </div>
  </section>

  <section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-6 text-center space-y-6">
      <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 leading-snug">স্টক সীমিত! এখনই অর্ডার কনফার্ম করুন</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto font-bold">নিচের ফর্মে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডার সাবমিট করুন।</p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mt-6">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-red-600 hover:bg-red-700 text-white text-2xl font-bold px-12 py-4 rounded-full shadow-lg transition transform hover:scale-105">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার ফর্ম পূরণ করুন
        </a>
        <a href="tel:+8801836291136" class="inline-flex items-center gap-3 bg-white text-slate-900 border-2 border-slate-300 text-xl font-extrabold px-10 py-4 rounded-full shadow-sm hover:bg-slate-50 transition">
          <i class="fa-solid fa-phone-volume text-red-600"></i> 01836-291136
        </a>
      </div>
      <p class="text-base text-green-600 font-extrabold mt-6 bg-green-50 py-2 px-4 rounded-lg inline-block border border-green-100">
        <i class="fa-solid fa-truck-fast mr-1"></i> সারা দেশে ফ্রি হোম ডেলিভারি · পন্য হাতে পেয়ে টাকা দিবেন
      </p>
    </div>

    <div id="checkout" class="mt-10">
      <?php
        if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
            require __DIR__ . '/../includes/sections/checkout_section.php';
        } else {
            echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-red-50 text-red-800 border border-red-200 rounded-lg"><h2 class="text-2xl font-extrabold">Checkout Not Available</h2></div>';
        }
      ?>
    </div>
  </section>

  <div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-7xl mx-auto">
      <div class="w-full bg-slate-900/95 backdrop-blur border border-slate-700 rounded-full shadow-2xl flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-2 bg-red-600 text-white px-6 py-2.5 rounded-full font-extrabold hover:bg-red-700 transition shadow-[0_0_15px_rgba(220,38,38,0.5)]">
          <i class="fa-solid fa-bolt"></i> অর্ডার করুন
        </a>
        <a href="https://wa.me/8801836291136" class="inline-flex items-center gap-2 bg-[#25d366] text-white px-5 py-2.5 rounded-full font-extrabold transition">
          <i class="fa-brands fa-whatsapp text-lg"></i> WhatsApp
        </a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    (function () {
      const OFFER_HOURS = 6;
      let endTime = localStorage.getItem("offer_end_time_gm") || (Date.now() + OFFER_HOURS * 3600000);
      localStorage.setItem("offer_end_time_gm", endTime);
      function tick() {
        let diff = Math.max(0, endTime - Date.now());
        document.getElementById("dd").innerText = String(Math.floor(diff / 86400000)).padStart(2, "0");
        document.getElementById("hh").innerText = String(Math.floor((diff / 3600000) % 24)).padStart(2, "0");
        document.getElementById("mm").innerText = String(Math.floor((diff / 60000) % 60)).padStart(2, "0");
        document.getElementById("ss").innerText = String(Math.floor((diff / 1000) % 60)).padStart(2, "0");
      }
      tick(); setInterval(tick, 1000);
    })();
    const io = new IntersectionObserver((entries)=>{ entries.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('show'); io.unobserve(e.target); } }); }, {threshold: .1});
    document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
    const lightbox = GLightbox({ touchNavigation: true, loop: true, autoplayVideos: true });
    const stickyBar = document.getElementById("stickyBar"), checkout = document.getElementById("checkout");
    window.addEventListener("scroll", function () {
      if (!checkout || !stickyBar) return;
      const rect = checkout.getBoundingClientRect();
      stickyBar.classList.toggle("hide", rect.top < window.innerHeight && rect.bottom > 0);
    });
  </script>
</body>
</html>