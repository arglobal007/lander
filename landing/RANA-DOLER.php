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
        $prod_stmt = $pdo->prepare("SELECT p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$benefits = [
    ['icon' => 'fa-bullseye', 'text' => 'সঠিক কাস্টমার টার্গেটিং ও রিটার্গেটিং সেটআপ'],
    ['icon' => 'fa-chart-line', 'text' => 'স্বচ্ছ রিপোর্ট এবং পারফরম্যান্স ট্র্যাকিং'],
    ['icon' => 'fa-dollar-sign', 'text' => 'সাশ্রয়ী মূল্য (১ ডলার = ১৩৫ টাকা, মিনিমাম ৫$)'],
    ['icon' => 'fa-headset', 'text' => 'ডেডিকেটেড ২৪/৭ কাস্টমার সাপোর্ট'],
    ['icon' => 'fa-shield-halved', 'text' => '১০০% নিরাপদ ট্রানজেকশন ও পলিসি মেইনটেইন'],
    ['icon' => 'fa-lightbulb', 'text' => 'পণ্য অনুযায়ী ফ্রি অ্যাডভান্সড কনসালটেন্সি']
];

$reviewImages = [
    "https://placehold.co/400x600/e2e8f0/1e293b?text=Result+1",
    "https://placehold.co/400x600/e2e8f0/1e293b?text=Result+2",
    "https://placehold.co/400x600/e2e8f0/1e293b?text=Result+3",
    "https://placehold.co/400x600/e2e8f0/1e293b?text=Result+4",
    "https://placehold.co/400x600/e2e8f0/1e293b?text=Result+5",
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🚀 প্রফেশনাল Facebook Boost & Ad Campaign সার্ভিস - সেলস বাড়ান বহুগুণ!</title>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { DEFAULT: '#1877F2', light: '#E7F3FF', dark: '#165EAB' }, accent: { orange: '#FF9F1C', blue: '#1877F2' }, base: { bg: '#F4F6F9', text: '#1C2B33' } }, boxShadow: { soft: '0 20px 60px rgba(24, 119, 242, 0.2)' } } } };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    body { font-family: 'Anek Bangla', sans-serif; background-color: #F4F6F9; color: #1C2B33; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%231877F2' fill-opacity='0.03'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41-1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    h1, h2, h3, p, span, li, a, button { font-family: 'Anek Bangla', sans-serif; font-weight: 600; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    #stickyBar.hide { transform: translateY(120%); }
    .wa-float { position: fixed; bottom: 100px; right: 20px; background-color: #25d366; color: #FFF; border-radius: 50px; padding: 10px 18px; box-shadow: 2px 5px 15px rgba(0,0,0,0.2); z-index: 100; display: flex; align-items: center; gap: 8px; font-weight: bold; text-decoration: none; transition: transform 0.3s ease; }
    .wa-float:hover { transform: scale(1.05); }
    @media screen and (max-width: 767px) { .wa-float { bottom: 85px; right: 15px; padding: 8px 14px; } .wa-float span { display: none; } }
  </style>
</head>
<body class="text-base-text overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- WhatsApp Floating Button -->
  <a href="https://wa.me/8801836291136" target="_blank" class="wa-float">
      <i class="fa-brands fa-whatsapp text-3xl"></i>
      <span>সার্ভিস সম্পর্কে জানতেঃ 01836-291136</span>
  </a>

  <!-- STICKY OFFER TOPBAR -->
  <div id="offerTopbar" class="sticky top-0 z-[9999] w-full bg-gradient-to-r from-blue-700 via-blue-600 to-blue-700 shadow-md">
    <div class="mx-auto flex max-w-lg items-center justify-between gap-3 px-3 py-2">
      <p class="text-[16px] md:text-[18px] font-extrabold leading-snug text-white">🔥 স্পেশাল ডলার রেট অফার শেষ হবে:</p>
      <div class="flex items-center gap-1.5">
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow"><div id="hh" class="text-[16px] md:text-[18px] font-extrabold leading-none text-white">০০</div><div class="text-[10px] font-bold text-neutral-200">HRS</div></div>
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow"><div id="mm" class="text-[16px] md:text-[18px] font-extrabold leading-none text-white">০০</div><div class="text-[10px] font-bold text-neutral-200">MIN</div></div>
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow"><div id="ss" class="text-[16px] md:text-[18px] font-extrabold leading-none text-white">০০</div><div class="text-[10px] font-bold text-neutral-200">SEC</div></div>
      </div>
    </div>
  </div>

  <!-- HERO SECTION WITH VIDEO POPUP -->
  <header class="relative overflow-hidden bg-white">
    <div class="absolute top-0 right-0 -mt-20 -mr-20 w-80 h-80 bg-blue-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
    <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-80 h-80 bg-orange-50 rounded-full blur-3xl opacity-50"></div>
    <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-20">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center">
        <!-- COLUMN 1: TEXT & OFFER -->
        <div class="order-2 lg:order-1 text-center lg:text-left space-y-6">
          <div class="inline-flex items-center gap-2 bg-blue-50 border border-blue-200 px-4 py-2 rounded-full mb-2">
              <span class="flex text-blue-600 text-sm"><i class="fa-solid fa-bullseye"></i></span>
              <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">১০০% টার্গেটেড অডিয়েন্স</span>
          </div>
          <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight">
            বিজনেসের সেলস নিয়ে চিন্তিত? <br class="hidden lg:block" />
            <span class="text-blue-600">প্রফেশনাল এড ক্যাম্পেইন</span> রান করুন!
          </h1>
          <ul class="space-y-3 text-lg text-gray-600">
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-blue-500 text-xl"></i> সঠিক কাস্টমার টার্গেটিংয়ের মাধ্যমে সেলস বৃদ্ধি</li>
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-blue-500 text-xl"></i> যেকোনো অ্যামাউন্টের বুস্ট (সর্বনিম্ন ৫ ডলার থেকে আনলিমিটেড)</li>
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-blue-500 text-xl"></i> ১০০% স্বচ্ছতা এবং প্রতিদিনের অ্যাড রিপোর্ট প্রদান</li>
          </ul>
          <div class="bg-white border-2 border-blue-50 rounded-xl p-5 shadow-sm inline-block w-full lg:w-auto">
              <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
                  <div class="text-center sm:text-left"><span class="text-gray-500 text-sm block">১ ডলারের মূল্য</span><span class="text-3xl font-extrabold text-blue-600">১৩৫ টাকা</span></div>
                  <div class="h-10 w-px bg-gray-200 hidden sm:block"></div>
                  <div class="text-center sm:text-left"><p class="text-gray-800 font-bold text-sm">✅ সর্বনিম্ন <span class="text-blue-600 text-lg">৫ ডলার</span> থেকে<br> আনলিমিটেড বুস্ট করা যাবে।</p></div>
              </div>
          </div>
          <div class="pt-2">
              <a href="#checkout" class="relative inline-flex items-center justify-center w-full sm:w-auto gap-3 bg-blue-600 text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg hover:bg-blue-700 hover:-translate-y-1 transition-all duration-300 overflow-hidden group">
                 <span class="absolute w-0 h-0 transition-all duration-500 ease-out bg-white rounded-full group-hover:w-56 group-hover:h-56 opacity-10"></span>
                 <i class="fa-solid fa-rocket animate-pulse"></i> ক্যাম্পেইন শুরু করুন
              </a>
          </div>
        </div>

        <!-- COLUMN 2: VIDEO THUMBNAIL -->
        <div class="order-1 lg:order-2 flex justify-center">
            <div class="relative w-full max-w-md mx-auto aspect-[9/16] lg:aspect-square group">
                <div class="absolute -top-4 -right-4 w-24 h-24 bg-blue-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob"></div>
                <div class="absolute -bottom-4 -left-4 w-24 h-24 bg-purple-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-2000"></div>
                <div class="relative w-full h-full rounded-3xl overflow-hidden shadow-2xl border-4 border-white bg-gray-100 flex items-center justify-center">
                    <?php $thumbSrc = file_exists(__DIR__ . '/../storage/uploads/media/media_fb_dashboard_placeholder.jpeg') ? htmlspecialchars($assetBase) . '/storage/uploads/media/media_fb_dashboard_placeholder.jpeg' : 'https://placehold.co/600x800/e2e8f0/1e293b?text=Ad+Manager+Results'; ?>
                    <img id="videoThumb" src="<?= $thumbSrc ?>" class="w-full h-full object-cover brightness-90 group-hover:brightness-75 transition-all duration-300 cursor-pointer" alt="Ad Results Thumbnail">
                    <div id="playButton" class="absolute inset-0 flex flex-col items-center justify-center z-20 cursor-pointer">
                         <span class="relative flex h-20 w-20">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-20 w-20 bg-white items-center justify-center shadow-lg"><i class="fa-solid fa-play text-blue-600 text-3xl ml-1"></i></span>
                         </span>
                         <span class="mt-4 text-white font-bold text-lg drop-shadow-md bg-black/40 px-4 py-1 rounded-full backdrop-blur-sm border border-white/30">আমাদের কাজের রেজাল্ট দেখুন <i class="fa-solid fa-arrow-right ml-1 text-sm"></i></span>
                    </div>
                    <div class="absolute top-4 left-4 z-20 bg-green-500 text-white text-xs font-bold px-3 py-1 rounded shadow-md animate-pulse">HIGH ROAS</div>
                </div>
            </div>
        </div>
      </div>
    </section>
  </header>

  <!-- BENEFITS / WHY US SECTION -->
  <section class="bg-[#F8FAFC] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের দিয়ে ক্যাম্পেইন করাবেন?</h2>
        <p class="text-lg text-gray-600">শুধুমাত্র বুস্ট করা নয়, আমাদের লক্ষ্য আপনার বিজনেসের প্রফিট নিশ্চিত করা।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-start gap-4 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-blue-50 text-blue-600 rounded-full text-xl"><i class="fa-solid <?php echo $benefit['icon']; ?>"></i></span>
          <p class="text-gray-800 font-bold text-lg leading-snug mt-2"><?php echo htmlspecialchars($benefit['text']); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Client Success / Screenshots Section -->
  <section class="py-16 bg-white">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-2">ক্লায়েন্টদের সফলতার কিছু চিত্র</h2>
        <p class="text-lg text-gray-600">মেসেজ এবং অ্যাড ম্যানেজারের স্ক্রিনশটগুলো স্ক্রল করে দেখুন।</p>
      </div>
      <div class="swiper reviewSlider p-4 rounded-3xl shadow-lg bg-gray-50 border border-gray-100">
        <div class="swiper-wrapper">
          <?php $idx = 1; foreach ($reviewImages as $img): ?>
          <div class="swiper-slide">
            <div class="rounded-2xl bg-white border border-gray-200 shadow-sm hover:shadow-xl overflow-hidden transform hover:scale-[1.02] transition duration-300">
              <div class="flex items-center gap-3 px-4 pt-3 pb-2 bg-blue-50">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-white font-semibold text-sm"><?php echo $idx; ?></span>
                <span class="text-gray-900 font-bold text-sm">সাকসেস স্টোরি <?php echo $idx; ?></span>
              </div>
              <a href="<?php echo htmlspecialchars($img); ?>" class="glightbox" data-gallery="client-review">
                <div class="w-full h-[350px] overflow-hidden"><img src="<?php echo htmlspecialchars($img); ?>" alt="Result <?php echo $idx; ?>" class="w-full h-full object-cover object-center" /></div>
              </a>
            </div>
          </div>
          <?php $idx++; endforeach; ?>
        </div>
        <div class="swiper-pagination mt-4"></div>
      </div>
    </div>
  </section>

  <!-- Pricing Info Box -->
  <section class="bg-[#F8FAFC] py-16">
    <div class="max-w-4xl mx-auto px-6">
      <div class="bg-gradient-to-br from-blue-600 to-blue-800 rounded-3xl shadow-2xl p-10 text-center text-white relative overflow-hidden">
        <i class="fa-brands fa-facebook absolute -right-10 -top-10 text-[150px] opacity-10"></i>
        <div class="inline-block bg-white text-blue-800 px-4 py-1.5 rounded-full font-extrabold mb-6 text-sm uppercase tracking-wide">অফারটি মিস করবেন না!</div>
        <h2 class="text-3xl md:text-5xl font-extrabold mb-4">মাত্র ১৩৫ টাকায় ১ ডলার!</h2>
        <p class="text-blue-100 text-lg mb-8 font-medium max-w-2xl mx-auto">কোনো হিডেন চার্জ নেই। আপনি ৫ ডলার থেকে শুরু করে আপনার বাজেট অনুযায়ী যেকোনো অ্যামাউন্টের বুস্ট এবং ক্যাম্পেইন রান করতে পারবেন।</p>
        <div class="flex flex-col sm:flex-row justify-center items-center gap-4">
          <a href="#checkout" class="w-full sm:w-auto bg-white text-blue-700 font-extrabold text-xl px-10 py-4 rounded-full shadow-lg hover:bg-gray-50 hover:scale-105 transition-transform duration-300"><i class="fa-solid fa-paper-plane mr-2"></i> অর্ডার সাবমিট করুন</a>
          <a href="tel:+8801836291136" class="w-full sm:w-auto bg-transparent border-2 border-white text-white font-extrabold text-xl px-10 py-4 rounded-full hover:bg-white/10 transition-colors duration-300"><i class="fa-solid fa-phone-volume mr-2"></i> কল করুন</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Checkout Section -->
  <section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-6 text-center space-y-4 mb-8">
      <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900">নিচের ফর্মটি পূরণ করে অর্ডার কনফার্ম করুন</h2>
      <p class="text-gray-600 font-medium">আপনার পেজের লিংক, বাজেট এবং লক্ষ্য সম্পর্কে আমাদের জানান। আমাদের টিম দ্রুত আপনার সাথে যোগাযোগ করবে।</p>
    </div>
    <div id="checkout">
      <?php
        if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
            require __DIR__ . '/../includes/sections/checkout_section.php';
        } else {
            echo '<div class="max-w-4xl mx-auto my-10 text-center p-10 bg-blue-50 text-blue-800 border border-blue-200 rounded-xl shadow-sm"><h2 class="text-2xl font-extrabold mb-2"><i class="fa-solid fa-triangle-exclamation"></i> ফর্ম লোড হচ্ছে না</h2><p class="text-lg">অ্যাডমিন প্যানেল থেকে এই পেজের জন্য চেকাউট প্রোফাইল সেটআপ করা হয়নি।</p></div>';
        }
      ?>
    </div>
  </section>

  <!-- Sticky Call Bar (Mobile Only) -->
  <div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-7xl mx-auto">
      <div class="w-full bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-[0_-5px_20px_rgba(0,0,0,0.1)] flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-2 bg-blue-600 text-white px-5 py-2.5 rounded-full font-extrabold hover:bg-blue-700 transition shadow-md"><i class="fa-solid fa-rocket"></i> ক্যাম্পেইন শুরু</a>
        <a href="https://wa.me/8801836291136" class="inline-flex items-center gap-2 bg-[#25d366] text-white px-4 py-2.5 rounded-full font-extrabold transition shadow-md"><i class="fa-brands fa-whatsapp text-lg"></i> WhatsApp</a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    (function () {
      const OFFER_HOURS = 12;
      let endTime = localStorage.getItem("fb_offer_end_time");
      if (!endTime) { endTime = Date.now() + OFFER_HOURS * 3600000; localStorage.setItem("fb_offer_end_time", endTime); }
      function tick() {
        const now = Date.now();
        let diff = Math.max(0, endTime - now);
        if (diff === 0) localStorage.removeItem("fb_offer_end_time");
        const h = Math.floor((diff / 3600000) % 24), m = Math.floor((diff / 60000) % 60), s = Math.floor((diff / 1000) % 60);
        const hh = document.getElementById("hh"), mm = document.getElementById("mm"), ss = document.getElementById("ss");
        if (hh) hh.innerText = String(h).padStart(2, "0");
        if (mm) mm.innerText = String(m).padStart(2, "0");
        if (ss) ss.innerText = String(s).padStart(2, "0");
      }
      tick(); setInterval(tick, 1000);
    })();
    document.addEventListener('DOMContentLoaded', () => {
      const pb = document.getElementById("playButton");
      if (pb) pb.addEventListener("click", function () {
        this.parentElement.innerHTML = `<iframe class="w-full h-full rounded-3xl" src="https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1&mute=0&controls=1&playsinline=1&modestbranding=1&rel=0" title="Agency Result Video" frameborder="0" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>`;
      });
      const io = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('show'); io.unobserve(e.target); } }), { threshold: .1 });
      document.querySelectorAll('.reveal').forEach(el => io.observe(el));
      new Swiper('.reviewSlider', { loop: true, autoplay: { delay: 3500, disableOnInteraction: false }, spaceBetween: 14, slidesPerView: 1.1, centeredSlides: true, breakpoints: { 640: { slidesPerView: 2, spaceBetween: 16 }, 1024: { slidesPerView: 3, spaceBetween: 20 } }, pagination: { el: '.reviewSlider .swiper-pagination', clickable: true } });
      GLightbox({ touchNavigation: true, loop: true, autoplayVideos: true });
      const sb = document.getElementById("stickyBar"), ob = document.getElementById("orderNowBtn"), co = document.getElementById("checkout");
      if (ob && co && sb) {
        ob.addEventListener("click", e => { e.preventDefault(); co.scrollIntoView({ behavior: "smooth" }); setTimeout(() => sb.classList.add("hide"), 600); });
        window.addEventListener("scroll", () => { const r = co.getBoundingClientRect(); if (r.top < window.innerHeight && r.bottom > 0) sb.classList.add("hide"); else sb.classList.remove("hide"); });
      }
    });
  </script>
</body>
</html>
<?php ob_end_flush(); ?>