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

function img_url($name) {
    if (!strpos($name, '.')) $name .= '.jpeg';
    return '/../storage/uploads/media/' . $name;
}

$gallery = [
    'media_20260726_041850_534fc519.jpeg', 'media_20260726_041855_1bf57a78.jpeg',
    'media_20260726_041905_e41827a5.jpeg', 'media_20260726_041910_25aea726.jpeg',
    'media_20260726_041916_6168e0ee.jpeg'
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>AR Fashion | Premium Micro Fabric Shirt</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root {
      --brandDark: #0f172a; --brandGray: #1e293b; --gold: #D4AF37;
      --goldLight: #fbf5e6; --paper: #ffffff; --offWhite: #f8fafc;
    }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #f8fafc; color: #1e293b; -webkit-tap-highlight-color: transparent; }
    .font-serif-en { font-family: 'Playfair Display', serif; }
    .text-brandDark { color: var(--brandDark); } .bg-brandDark { background-color: var(--brandDark); }
    .text-gold { color: var(--gold); } .bg-gold { background-color: var(--gold); }
    .border-gold { border-color: var(--gold); } .bg-gold\/10 { background-color: rgba(212, 175, 55, 0.1); }
    .bg-offWhite { background-color: var(--offWhite); }
    .btn-gold { background: linear-gradient(135deg, #D4AF37 0%, #B89020 100%); color: #0f172a; box-shadow: 0 8px 20px rgba(212, 175, 55, 0.4); transition: transform 0.2s ease, box-shadow 0.2s ease; }
    .btn-gold:active { transform: scale(0.96); }
    .btn-dark { background: linear-gradient(135deg, #0f172a 0%, #020617 100%); color: #D4AF37; box-shadow: 0 8px 20px rgba(15, 23, 42, 0.3); }
    .btn-dark:active { transform: scale(0.96); }
    .reveal { opacity: 0; transform: translateY(20px); transition: 0.8s ease-out; }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .wa-float { position: fixed; bottom: 85px; right: 15px; background-color: #25d366; color: #FFF; border-radius: 50px; width: 50px; height: 50px; box-shadow: 0 10px 20px rgba(37, 211, 102, 0.4); z-index: 100; display: flex; align-items: center; justify-content: center; font-size: 28px; }
    .img-premium { box-shadow: 0 15px 35px -5px rgba(0,0,0,0.1); border: 1px solid #f1f5f9; }
  </style>
</head>

<body class="antialiased overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <a href="https://wa.me/8801836291136" target="_blank" class="wa-float" aria-label="WhatsApp Contact">
      <i class="fa-brands fa-whatsapp"></i>
  </a>

  <!-- Top Announcement Bar -->
  <div class="bg-brandDark text-white text-center py-2.5 px-2 text-[12px] md:text-sm font-bold tracking-widest flex items-center justify-center gap-2 relative z-[60]">
    <span class="text-gold"><i class="fa-solid fa-bolt animate-pulse"></i></span> 
    মেগা অফার: ২ পিস বা তার বেশি অর্ডারে ডেলিভারি ফ্রি!
    <span class="text-gold"><i class="fa-solid fa-bolt animate-pulse"></i></span>
  </div>

  <nav class="bg-white/95 backdrop-blur-sm border-b border-gray-100 py-4 sticky top-0 z-50 shadow-sm">
      <div class="container mx-auto px-4 text-center">
          <h1 class="text-2xl font-serif-en font-black text-brandDark tracking-[0.15em] uppercase">
              AR <span class="text-gold">Fashion</span>
          </h1>
      </div>
  </nav>

  <!-- Hero Section -->
  <header class="bg-offWhite pb-10 pt-8 lg:py-16">
    <div class="container mx-auto px-4 max-w-md md:max-w-4xl text-center">
      <div class="reveal">
          <div class="inline-block border border-gray-300 text-brandDark px-4 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest mb-4">Premium Collection</div>
          <h2 class="text-3xl md:text-5xl font-serif-en font-black text-brandDark mb-4 leading-tight">
            Look Sharp, <span class="text-gold italic font-light">Stay Classic.</span>
          </h2>
          <p class="text-base text-gray-600 mb-8 leading-relaxed px-2 font-medium">
            আপনার ব্যক্তিত্বকে আরও আকর্ষণীয় করতে AR Fashion নিয়ে এলো এক্সক্লুসিভ মাইক্রো ফেব্রিক শার্ট। কাপড়টা ধরলেই বুঝতে পারবেন এর আভিজাত্য!
          </p>
      </div>

      <div class="relative mb-10 reveal">
          <div class="bg-white p-3 rounded-3xl img-premium relative z-10">
              <img src="<?php echo img_url('media_20260726_041815_9d3f3e6d.jpeg'); ?>" alt="White Shirt" class="w-full h-[450px] md:h-[600px] object-cover rounded-2xl object-top">
          </div>
          <div class="absolute -bottom-6 right-4 bg-brandDark text-white px-5 py-3 rounded-xl shadow-xl font-bold flex flex-col items-center z-20 border border-gray-700">
              <span class="text-[10px] text-gray-400 uppercase tracking-widest mb-1">১ পিস শার্ট</span>
              <span class="text-2xl font-serif-en text-gold">৳৬৫০</span>
          </div>
      </div>

      <div class="px-2 reveal mt-12">
          <a href="#checkout" class="btn-dark w-full block text-center text-lg font-bold py-4 rounded-full uppercase tracking-widest">
            <i class="fa-solid fa-bag-shopping mr-2"></i> এখনই অর্ডার করুন
          </a>
      </div>
    </div>
  </header>

  <!-- Feature Section 1 -->
  <section class="py-16 bg-white overflow-hidden">
      <div class="container mx-auto px-4 max-w-md md:max-w-4xl text-center">
          <div class="reveal mb-10">
              <h3 class="text-gold font-bold uppercase tracking-widest text-[12px] mb-2"><i class="fa-solid fa-leaf"></i> Effortless Style</h3>
              <h2 class="text-2xl md:text-4xl font-serif-en font-bold text-brandDark mb-4">ঝামেলাহীন প্রিমিয়াম লাইফস্টাইল</h2>
              <p class="text-gray-600 text-[15px] leading-relaxed px-2 font-medium">
                  ফেব্রিক এতটাই উন্নত মানের যে, <strong>বারবার ইস্ত্রি (Iron) করার কোনো প্রয়োজন নেই</strong>। সহজে কুঁচকায় না এবং ময়লাও কম টানে, তাই <strong>বারবার ওয়াশ করার ঝামেলা থেকেও আপনি মুক্ত!</strong>
              </p>
          </div>

          <div class="grid grid-cols-2 gap-3 reveal">
              <div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]">
                  <img src="<?php echo img_url('media_20260726_041821_df774b52.jpeg'); ?>" alt="Shirt Detail 1" class="w-full h-full object-cover">
              </div>
              <div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]">
                  <img src="<?php echo img_url('media_20260726_041829_d76847cd.jpeg'); ?>" alt="Shirt Detail 2" class="w-full h-full object-cover">
              </div>
          </div>

          <div class="mt-6 bg-brandDark text-white p-5 rounded-2xl shadow-lg flex flex-col md:flex-row items-center justify-between gap-4 reveal border border-gray-800">
             <div class="text-center md:text-left w-full md:w-auto">
                <span class="text-gold text-[10px] font-bold uppercase tracking-widest bg-gold/10 px-2 py-1 rounded mb-2 inline-block"><i class="fa-solid fa-fire"></i> Hot Combo</span>
                <p class="font-serif-en text-xl md:text-2xl mt-1">২ পিস মাত্র <span class="text-gold">১৩০০ টাকা</span></p>
                <p class="text-xs text-green-400 font-bold mt-1"><i class="fa-solid fa-truck-fast"></i> ডেলিভারি চার্জ সম্পূর্ণ ফ্রি!</p>
             </div>
             <a href="#checkout" class="btn-gold w-full md:w-auto text-center px-8 py-3 rounded-xl text-sm font-bold uppercase tracking-widest shadow-md">অর্ডার করুন</a>
          </div>
      </div>
  </section>

  <!-- Feature Section 2 -->
  <section class="py-16 bg-offWhite overflow-hidden">
      <div class="container mx-auto px-4 max-w-md md:max-w-4xl text-center">
          <div class="reveal mb-10">
              <h3 class="text-gold font-bold uppercase tracking-widest text-[12px] mb-2"><i class="fa-solid fa-crown"></i> Superior Quality</h3>
              <h2 class="text-2xl md:text-4xl font-serif-en font-bold text-brandDark mb-4">একদম সেই লেভেলের কাপড়!</h2>
              <p class="text-gray-600 text-[15px] leading-relaxed px-2 font-medium">
                  স্মার্ট ফিট ডিজাইনের এই সলিড শার্টগুলো ঘাম শুষে নেয় খুব দ্রুত। <strong>১০০% কালার গ্যারান্টি</strong> থাকায় রং ওঠার কোনো ভয় নেই। পরলেই বুঝতে পারবেন এর আসল আরাম!
              </p>
          </div>

          <div class="grid grid-cols-2 gap-3 reveal">
              <div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]">
                  <img src="<?php echo img_url('media_20260726_041835_e27674af.jpeg'); ?>" alt="Shirt Fabric 1" class="w-full h-full object-cover">
              </div>
              <div class="rounded-2xl overflow-hidden img-premium h-[220px] md:h-[400px]">
                  <img src="<?php echo img_url('media_20260726_041842_6fd2c88e.jpeg'); ?>" alt="Shirt Fabric 2" class="w-full h-full object-cover">
              </div>
          </div>

          <div class="mt-6 bg-white border border-gold p-5 rounded-2xl shadow-[0_10px_25px_rgba(212,175,55,0.15)] flex flex-col md:flex-row items-center justify-between gap-4 reveal">
             <div class="text-center md:text-left w-full md:w-auto">
                <span class="text-gray-500 text-[10px] font-bold uppercase tracking-widest border border-gray-200 px-2 py-1 rounded mb-2 inline-block">Best Deal</span>
                <p class="font-serif-en text-xl md:text-2xl text-brandDark font-bold mt-1">২ পিস <span class="text-gold">১৩০০ টাকা</span></p>
                <p class="text-xs text-green-600 font-bold mt-1"><i class="fa-solid fa-truck"></i> ডেলিভারি একদম ফ্রি!</p>
             </div>
             <a href="#checkout" class="btn-dark w-full md:w-auto text-center px-8 py-3 rounded-xl text-sm font-bold uppercase tracking-widest">কিনতে চাই</a>
          </div>
      </div>
  </section>

  <!-- Showcase Gallery -->
  <section class="py-16 bg-brandDark text-white">
      <div class="container mx-auto px-4 max-w-md md:max-w-5xl">
          <div class="text-center mb-10 reveal">
              <h2 class="text-2xl md:text-4xl font-serif-en font-bold text-gold mb-2">More Premium Colors</h2>
              <p class="text-gray-400 text-sm">আপনার পছন্দের কালারটি বেছে নিন</p>
          </div>
          
          <div class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-5 reveal">
              <?php foreach ($gallery as $idx => $img): ?>
              <div class="<?= $idx === 0 ? 'col-span-2 md:col-span-1 ' : '' ?>overflow-hidden rounded-xl shadow-lg border border-gray-800 h-[220px] md:h-[300px]">
                  <img src="<?php echo img_url($img); ?>" alt="Color <?= $idx ?>" class="w-full h-full object-cover">
              </div>
              <?php endforeach; ?>
          </div>
          
          <div class="text-center mt-10 reveal">
             <p class="text-gray-300 mb-4 text-sm font-medium">যেকোনো ২ পিস পছন্দ করলেই ডেলিভারি ফ্রি!</p>
             <a href="#checkout" class="btn-gold inline-block px-10 py-3 rounded-full text-sm font-bold uppercase tracking-widest">অর্ডার কনফার্ম করুন</a>
          </div>
      </div>
  </section>

  <!-- Checkout Section -->
  <section id="checkout" class="py-16 bg-offWhite border-t border-gray-200 scroll-mt-20 relative z-10">
      <div class="container mx-auto px-4 relative z-20">
          <div class="max-w-md mx-auto reveal">
              <div class="bg-brandDark text-center p-6 rounded-t-2xl border-b-4 border-gold">
                  <h3 class="text-lg font-bold text-white mb-1"><i class="fa-solid fa-gift text-gold mr-1"></i> ফাইনাল অফার!</h3>
                  <p class="text-gray-300 text-sm">১ পিস ৬৫০ টাকা। ২ পিস বা তার বেশি শার্ট অর্ডার করলেই ডেলিভারি চার্জ একদম ফ্রি।</p>
              </div>

              <div class="bg-white p-5 shadow-2xl rounded-b-2xl border border-gray-200 border-t-0 relative z-30 w-full overflow-hidden">
                <div class="text-center mb-6">
                    <h2 class="text-xl font-bold text-brandDark mb-1 uppercase tracking-widest">অর্ডার ফর্ম</h2>
                    <p class="text-gray-500 text-[11px] font-bold">পণ্য হাতে পেয়ে পেমেন্ট করবেন</p>
                </div>
                <div class="w-full relative z-40">
                    <?php
                    if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                        require __DIR__ . '/../includes/sections/checkout_section.php';
                    } else {
                        echo '<div class="text-center p-6 bg-red-50 text-red-600 border border-red-200 rounded-xl"><h3 class="font-bold text-lg">System Error</h3><p class="text-xs mt-1">Checkout Profile Missing.</p></div>';
                    }
                    ?>
                </div>
              </div>
              
              <div class="mt-8 text-center">
                  <p class="text-gray-400 font-bold mb-3 uppercase tracking-widest text-[10px]">সরাসরি কল করে অর্ডার করুন</p>
                  <a href="tel:01836291136" class="w-full flex justify-center items-center gap-3 bg-white text-brandDark border border-gray-300 rounded-xl py-4 shadow-sm font-bold text-lg active:bg-gray-50">
                      <i class="fa-solid fa-phone text-gold animate-bounce"></i> 01836-291136
                  </a>
              </div>
          </div>
      </div>
  </section>

  <!-- Sticky Bottom Bar -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white shadow-[0_-5px_20px_rgba(0,0,0,0.15)] z-40 px-4 py-3 md:hidden flex items-center justify-between transition-transform duration-300 transform translate-y-full border-t border-gray-200 rounded-t-2xl">
      <div>
          <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest mb-0.5">২ পিসে ডেলিভারি ফ্রি</p>
          <p class="text-xl font-serif-en font-bold text-brandDark leading-none">৳১৩০০</p>
      </div>
      <a href="#checkout" class="btn-dark px-6 py-3 font-bold text-xs uppercase tracking-widest rounded-full shadow-lg flex items-center gap-2">
          অর্ডার করুন
      </a>
  </div>

  <footer class="bg-brandDark text-gray-500 py-10 text-center pb-24 md:pb-10 relative z-10 border-t-4 border-gold">
      <h2 class="text-xl font-serif-en font-black text-white tracking-widest uppercase mb-1">AR <span class="text-gold">Fashion</span></h2>
      <p class="text-[9px] tracking-[0.2em] uppercase mb-6">Look Sharp, Stay Classic</p>
      <p class="text-[10px]">&copy; <?= date('Y') ?> AR Fashion. All rights reserved.</p>
  </footer>

  <script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => { 
            if (entry.isIntersecting) entry.target.classList.add('active'); 
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    const stickyBar = document.getElementById('sticky-bar');
    const checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        if (window.scrollY > 150) {
            const rect = checkoutSec.getBoundingClientRect();
            stickyBar.style.transform = (rect.top <= window.innerHeight && rect.bottom >= 0) ? 'translateY(100%)' : 'translateY(0)';
        } else {
            stickyBar.style.transform = 'translateY(100%)';
        }
    });
  </script>
</body>
</html>