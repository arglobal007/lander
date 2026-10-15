<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db(); 
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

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

if (!function_exists('rana_mithay_img_url')) {
    function rana_mithay_img_url($name) { return '/../storage/uploads/media/' . $name; }
}
function img_url($name) { return rana_mithay_img_url($name); }

$comboItems = [
    ['name' => 'শনপাপড়ি', 'qty' => '১৭ পিস'], ['name' => 'তিল বাদাম নাড়ু', 'qty' => '২০ পিস'],
    ['name' => 'নারকেল কাঁচাগোল্লা', 'qty' => '২০ পিস'], ['name' => 'তিলের নাড়ু', 'qty' => '২০ পিস'],
    ['name' => 'চাকি কটকটি', 'qty' => '১৫ পিস'], ['name' => 'পিনাট বার', 'qty' => '১০ পিস'],
    ['name' => 'জিলাপি পিঠা', 'qty' => '০৬ পিস']
];

$galleryImages = [
    'media_20260129_033501_cd8b70d0.jpeg', 'media_20260129_033505_085974cb.jpeg',
    'media_20260129_033509_7e79d0c3.jpeg', 'media_20260129_033455_908a57e1.jpeg',
    'media_20260129_033513_b28918cb.jpeg', 'media_20260129_033516_54e1b134.jpeg',
    'media_20260129_033520_616284b1.jpeg', 'media_20260129_033524_c5bf196c.jpeg'
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>শাহী পিঠা উৎসব - মেগা কম্বো ৯৯০ টাকা</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Hind Siliguri', 'sans-serif'], heading: ['Anek Bangla', 'sans-serif'] },
          colors: { brand: { DEFAULT: '#EA580C', dark: '#C2410C', light: '#FFEDD5' }, whatsapp: '#25D366' },
          animation: { float: 'float 6s ease-in-out infinite', wiggle: 'wiggle 1s ease-in-out infinite' },
          keyframes: {
            float: { '0%, 100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-20px)' } },
            wiggle: { '0%, 100%': { transform: 'rotate(-3deg)' }, '50%': { transform: 'rotate(3deg)' } }
          }
        }
      }
    };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #FFF7ED; }
    h1, h2, h3, h4, .font-heading { font-family: 'Anek Bangla', sans-serif; }
    .glass-card { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); box-shadow: 0 8px 32px 0 rgba(234, 88, 12, 0.15); }
    .reveal { opacity: 0; transform: translateY(40px); transition: all 0.8s ease; }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .custom-shape-divider-bottom-1685023946 { position: absolute; top: 0; left: 0; width: 100%; overflow: hidden; line-height: 0; transform: rotate(180deg); }
    .custom-shape-divider-bottom-1685023946 svg { position: relative; display: block; width: calc(100% + 1.3px); height: 80px; }
    .custom-shape-divider-bottom-1685023946 .shape-fill { fill: #FFF7ED; }
    #sticky-bar { transition: transform 0.3s ease; }
    #sticky-bar.hide { transform: translateY(100%); }
  </style>
</head>
<body class="text-gray-800 antialiased overflow-x-hidden relative">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Floating WhatsApp Button -->
  <a href="https://wa.me/8801836291136" target="_blank" class="fixed bottom-24 md:bottom-10 right-4 z-[9999] group">
      <div class="relative flex items-center justify-center w-14 h-14 bg-whatsapp rounded-full shadow-2xl hover:scale-110 transition duration-300 animate-bounce">
          <i class="fa-brands fa-whatsapp text-white text-3xl"></i>
          <span class="absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75 animate-ping"></span>
      </div>
      <div class="absolute right-16 top-3 bg-white px-3 py-1 rounded shadow-lg text-xs font-bold whitespace-nowrap opacity-0 group-hover:opacity-100 transition duration-300 transform translate-x-4 group-hover:translate-x-0">
          WhatsApp করুন
      </div>
  </a>

  <!-- Urgent Top Bar -->
  <div class="bg-gradient-to-r from-brand-dark to-brand text-white text-center py-2 px-4 text-sm font-bold shadow-lg z-50 relative flex justify-center items-center gap-2">
    <span class="animate-pulse bg-white text-brand px-2 py-0.5 rounded text-xs uppercase tracking-wider">Offer</span>
    <span>স্টক ফুরিয়ে যাচ্ছে! অফারটি লুফে নিতে এখনই অর্ডার করুন</span>
  </div>

  <!-- Hero Section -->
  <header class="relative pt-10 pb-20 lg:pt-20 overflow-hidden">
    <div class="absolute -top-20 -right-20 w-96 h-96 bg-orange-200 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-float"></div>
    <div class="absolute top-40 -left-20 w-72 h-72 bg-yellow-200 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-float" style="animation-delay: 2s;"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 relative">
      <div class="flex flex-col-reverse lg:flex-row items-center gap-12">
        <div class="w-full lg:w-1/2 text-center lg:text-left z-10">
          <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/80 border border-brand/20 shadow-sm mb-6">
            <i class="fa-solid fa-star text-yellow-500"></i><span class="text-brand-dark font-bold text-sm">১০০% ঘরোয়া ও প্রিমিয়াম</span>
          </div>
          <h1 class="text-5xl sm:text-6xl lg:text-7xl font-extrabold text-gray-900 leading-tight mb-6 animate__animated animate__fadeInUp">
            গ্রাম বাংলার <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand to-brand-dark">শাহী পিঠা</span> ও নাড়ুর উৎসব
          </h1>
          <p class="text-lg sm:text-xl text-gray-600 mb-8 leading-relaxed animate__animated animate__fadeInUp animate__delay-1s">
            শহরের যান্ত্রিকতায় হারিয়ে যাওয়া সেই নানীর হাতের স্বাদ! খাঁটি গুড় ও দেশি উপকরণে তৈরি <span class="font-bold text-brand">১০৮ পিসের</span> বিশাল আয়োজন।
          </p>
          <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-6 animate__animated animate__fadeInUp animate__delay-2s">
             <div class="glass-card px-8 py-4 rounded-2xl shadow-xl border-l-4 border-brand relative overflow-hidden group">
                <div class="absolute top-0 right-0 bg-brand text-white text-[10px] px-2 py-1 rounded-bl-lg">SAVE 35%</div>
                <p class="text-gray-500 line-through text-sm">১৫৫০৳</p>
                <p class="text-4xl font-extrabold text-brand-dark group-hover:scale-110 transition duration-300">৯৯০৳</p>
             </div>
             <a href="#checkout" class="relative group overflow-hidden bg-brand text-white text-xl font-bold px-10 py-5 rounded-full shadow-lg shadow-orange-300/50 hover:shadow-orange-500/50 transition-all duration-300">
               <span class="relative z-10 flex items-center gap-3">অর্ডার করুন <i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition"></i></span>
               <div class="absolute inset-0 h-full w-full bg-gradient-to-r from-transparent via-white/30 to-transparent -translate-x-full group-hover:animate-[shimmer_1.5s_infinite]"></div>
             </a>
          </div>
        </div>
        <div class="w-full lg:w-1/2 relative group animate__animated animate__zoomIn">
           <img src="<?= img_url('media_20260129_033455_908a57e1.jpeg'); ?>" alt="Sweet Village BD Combo" class="w-full h-auto drop-shadow-2xl rounded-3xl border-4 border-white/50">
           <div class="absolute -bottom-6 -right-4 md:right-10 bg-white p-4 rounded-2xl shadow-2xl border border-orange-100 flex items-center gap-4 animate-float">
               <div class="bg-orange-100 p-3 rounded-full text-brand text-2xl"><i class="fa-solid fa-gift"></i></div>
               <div><p class="text-xs text-gray-500 uppercase font-bold">Total Items</p><p class="text-xl font-black text-gray-800">১০৮ পিস</p></div>
           </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Items Showcase -->
  <section class="py-20 bg-white relative">
      <div class="max-w-7xl mx-auto px-4">
          <div class="text-center mb-16 reveal">
              <span class="text-brand font-bold tracking-widest uppercase text-sm">Delicious Menu</span>
              <h2 class="text-4xl md:text-5xl font-heading font-bold text-gray-900 mt-2">এক বক্সে <span class="text-brand">৭টি রাজকীয়</span> আইটেম</h2>
              <div class="w-24 h-1.5 bg-gradient-to-r from-brand to-yellow-400 mx-auto mt-6 rounded-full"></div>
          </div>
          <div class="flex flex-col lg:flex-row gap-10 items-start reveal">
              <div class="w-full lg:w-1/2 order-2 lg:order-1">
                  <div class="bg-orange-50 rounded-3xl p-8 border border-orange-100 shadow-inner">
                      <div class="space-y-4">
                          <?php foreach ($comboItems as $item): ?>
                          <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow-sm hover:shadow-md transition">
                              <span class="font-bold text-gray-700 text-lg flex items-center gap-2"><i class="fa-solid fa-circle-check text-brand"></i> <?= htmlspecialchars($item['name']) ?></span>
                              <span class="bg-brand text-white px-3 py-1 rounded-full text-sm font-bold"><?= htmlspecialchars($item['qty']) ?></span>
                          </div>
                          <?php endforeach; ?>
                      </div>
                  </div>
              </div>
              <div class="w-full lg:w-1/2 grid grid-cols-2 gap-4 order-1 lg:order-2">
                  <div class="space-y-4 mt-8">
                      <img src="<?= img_url('media_20260129_033513_b28918cb.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-48 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 1">
                      <img src="<?= img_url('media_20260129_033516_54e1b134.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-64 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 2">
                  </div>
                  <div class="space-y-4">
                      <img src="<?= img_url('media_20260129_033520_616284b1.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-64 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 3">
                      <img src="<?= img_url('media_20260129_033524_c5bf196c.jpeg'); ?>" class="rounded-2xl shadow-lg w-full h-48 object-cover hover:scale-105 transition duration-500 border border-gray-100" alt="Sweet item 4">
                  </div>
              </div>
          </div>
      </div>
  </section>

  <!-- Photo Gallery -->
  <section class="py-20 bg-gradient-to-b from-orange-50 to-white">
      <div class="max-w-7xl mx-auto px-4">
        <div class="text-center mb-12 reveal">
            <h2 class="text-3xl md:text-5xl font-heading font-bold text-gray-900">গ্যালারি থেকে দেখুন</h2>
            <p class="text-gray-600 mt-2">কোনো এডিট ছাড়া সরাসরি মোবাইল ক্যামেরায় তোলা ছবি</p>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 reveal">
            <?php foreach ($galleryImages as $img): ?>
            <a href="<?= img_url($img); ?>" class="glightbox block overflow-hidden rounded-xl shadow-md border border-gray-200 group relative">
                <img src="<?= img_url($img); ?>" class="w-full aspect-square object-cover transition duration-700 group-hover:scale-110" alt="Gallery Photo">
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                    <i class="fa-solid fa-plus text-white text-3xl"></i>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
      </div>
  </section>

  <!-- Checkout Section -->
  <section id="checkout" class="py-20 relative overflow-hidden bg-gradient-to-br from-gray-50 to-orange-50/30">
      <div class="max-w-3xl mx-auto px-4 relative z-10">
          <div class="text-center mb-10">
              <h2 class="text-4xl font-heading font-bold text-gray-900 mb-2">অর্ডার কনফার্ম করুন</h2>
              <p class="text-gray-600">নিচের ফর্মে আপনার সঠিক তথ্য দিন, আমরাই আপনাকে কল করবো</p>
              <div class="mt-6 inline-block bg-white border-2 border-brand/20 px-8 py-4 rounded-xl shadow-lg relative overflow-hidden">
                  <span class="block text-sm text-gray-500 uppercase tracking-wider font-bold">Total Payable</span>
                  <span class="block text-4xl font-extrabold text-brand-dark mt-1">৯৯০ টাকা</span>
              </div>
          </div>
          <div class="glass-card p-6 md:p-10 rounded-3xl shadow-2xl relative mb-10">
            <div class="absolute top-0 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-brand text-white w-12 h-12 rounded-full flex items-center justify-center border-4 border-white shadow-lg z-20">
                <i class="fa-solid fa-cart-arrow-down"></i>
            </div>
            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              } else {
                  echo '<div class="text-center p-8 bg-red-50 text-red-600 rounded-xl border border-red-200 font-bold"><i class="fa-solid fa-triangle-exclamation text-3xl mb-3"></i><h3>Setup Required</h3><p>Please assign a checkout profile from admin panel.</p></div>';
              }
            ?>
          </div>
          <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
              <a href="tel:01836291136" class="w-full sm:w-auto flex items-center justify-center gap-3 bg-white px-8 py-4 rounded-full shadow-md text-gray-800 font-bold hover:text-brand hover:shadow-lg transition border border-gray-100">
                  <i class="fa-solid fa-phone-volume text-brand text-xl animate-wiggle"></i> হেল্পলাইন: 01836-291136
              </a>
              <a href="https://wa.me/8801836291136" class="w-full sm:w-auto flex items-center justify-center gap-3 bg-[#25D366]/10 px-8 py-4 rounded-full shadow-md text-[#25D366] font-bold hover:bg-[#25D366] hover:text-white transition border border-[#25D366]/20">
                  <i class="fa-brands fa-whatsapp text-2xl"></i> WhatsApp-এ মেসেজ করুন
              </a>
          </div>
      </div>
  </section>

  <!-- Mobile Sticky Bottom Bar -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md shadow-[0_-4px_20px_rgba(0,0,0,0.1)] z-[100] px-4 py-3 md:hidden flex items-center justify-between border-t border-gray-200">
      <div>
          <p class="text-[10px] text-gray-500 uppercase font-bold tracking-wider">Discount Price</p>
          <p class="text-2xl font-extrabold text-brand">৯৯০৳</p>
      </div>
      <a href="#checkout" class="bg-gradient-to-r from-brand to-brand-dark text-white px-8 py-3 rounded-full font-bold shadow-lg shadow-orange-200 flex items-center gap-2 animate-pulse">
          অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
      </a>
  </div>

  <!-- Footer with Wave Effect -->
  <footer class="bg-gray-900 text-gray-400 pb-12 pt-32 relative mt-auto">
      <div class="custom-shape-divider-bottom-1685023946 top-0 transform rotate-180 absolute w-full">
        <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
            <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" class="shape-fill" fill="#FFF7ED"></path>
        </svg>
      </div>
      <div class="max-w-6xl mx-auto px-4 text-center relative z-10">
          <div class="mb-8">
              <h2 class="text-3xl text-white font-heading font-bold mb-2">Sweet Village BD</h2>
              <p class="text-sm opacity-70">ঐতিহ্যবাহী স্বাদের বিশ্বস্ত প্রতিষ্ঠান</p>
          </div>
          <div class="flex justify-center gap-6 mb-8">
              <a href="#" class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-brand hover:text-white transition"><i class="fa-brands fa-facebook-f"></i></a>
              <a href="#" class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-[#25D366] hover:text-white transition"><i class="fa-brands fa-whatsapp"></i></a>
          </div>
          <div class="w-full h-px bg-gray-800 my-6"></div>
          <div class="flex flex-col md:flex-row justify-between items-center text-sm">
             <p>&copy; <?= date('Y') ?> Sweet Village BD. All rights reserved.</p>
             <p class="mt-2 md:mt-0">Developed with ❤️</p>
          </div>
      </div>
  </footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    const lightbox = GLightbox({ touchNavigation: true, loop: true, zoomable: true });
    const stickyBar = document.getElementById('sticky-bar');
    const checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        const rect = checkoutSec.getBoundingClientRect();
        if (rect.top <= window.innerHeight && rect.bottom >= 0) {
            stickyBar.classList.add('hide');
        } else {
            stickyBar.classList.remove('hide');
        }
    });
  </script>
</body>
</html>
<?php ob_end_flush(); ?>