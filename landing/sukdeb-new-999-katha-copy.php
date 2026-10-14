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

function img_url($name) { return '/../storage/uploads/media/' . $name; }

$images = [
    'media_20260531_035702_8d037e5f.jpg', 'media_20260314_054641_fa72f7ab.jpeg', 
    'media_20260314_054647_7561ce1e.jpeg', 'media_20260314_054655_a006245b.jpeg', 
    'media_20260314_054710_63b92e46.jpeg', 'media_20260314_054719_1be85ed5.jpeg', 
    'media_20260314_054726_c69b300e.jpeg', 'media_20260314_054738_be61dc4f.jpeg'
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>০-২ বছরের বেবিদের ৫ পিস মসলিন কাথা সেট (৩২/২৮ ইঞ্চি) - ৯৯৯ টাকা</title>
  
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
    :root {
      --brand: #0EA5E9; --brand-dark: #0284C7; --brand-light: #E0F2FE;
      --accent: #F97316; --accent-hover: #EA580C; --accent-light: #FFEDD5; --dark: #1F2937;
    }
    html { scroll-behavior: smooth; }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #F8FAFC; color: #334155; }
    h1, h2, h3, .price-tag, .phone-tag { font-family: 'Baloo Da 2', cursive; }
    .text-brand { color: var(--brand); } .bg-brand { background-color: var(--brand); }
    .border-brand { border-color: var(--brand); } .border-brand\/20 { border-color: rgba(14, 165, 233, 0.2); }
    .hover\:border-brand:hover { border-color: var(--brand); } .hover\:text-brand:hover { color: var(--brand); }
    .text-brand-dark { color: var(--brand-dark); } .bg-brand-dark { background-color: var(--brand-dark); }
    .bg-brand-light { background-color: var(--brand-light); }
    .from-brand-light { --tw-gradient-from: #E0F2FE var(--tw-gradient-from-position); --tw-gradient-to: rgba(224, 242, 254, 0) var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .text-accent { color: var(--accent); } .bg-accent { background-color: var(--accent); } .border-accent { border-color: var(--accent); }
    .reveal { opacity: 0; transform: translateY(20px); transition: all 0.6s ease; }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .pulse-btn { animation: pulse-orange 2s infinite; }
    @keyframes pulse-orange {
      0% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.7); }
      70% { box-shadow: 0 0 0 15px rgba(249, 115, 22, 0); }
      100% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0); }
    }
    #sticky-bar { transition: transform 0.3s ease; }
    #sticky-bar.hide { transform: translateY(100%); }
    .wa-float { position: fixed; width: 60px; height: 60px; bottom: 80px; right: 20px; background-color: #25d366; color: #FFF; border-radius: 50px; text-align: center; font-size: 35px; box-shadow: 2px 2px 10px rgba(0,0,0,0.2); z-index: 100; display: flex; align-items: center; justify-content: center; transition: transform 0.3s ease; }
    .wa-float:hover { transform: scale(1.1); color: white; }
    @media screen and (max-width: 767px) { .wa-float { width: 50px; height: 50px; font-size: 30px; bottom: 85px; right: 15px; } }
  </style>
</head>

<body class="overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <a href="https://wa.me/8801341004204" class="wa-float" target="_blank" aria-label="WhatsApp Contact">
      <i class="fa-brands fa-whatsapp"></i>
  </a>

  <div class="bg-brand-dark text-white text-center py-2 px-4 text-sm font-bold shadow-md">
    <i class="fa-solid fa-gift mr-2 animate-bounce"></i> ৫ পিস মসলিন কাথা কিনলেই ৫ পিস রুমাল একদম ফ্রি!
  </div>

  <header class="bg-white pb-10 shadow-sm border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 pt-6 lg:pt-10">
      <div class="flex flex-col lg:flex-row gap-8 lg:gap-12">
        <div class="w-full lg:w-1/2">
           <div class="sticky top-4">
               <a href="<?php echo img_url($images[0]); ?>" class="glightbox block rounded-xl overflow-hidden border border-gray-100 shadow-sm mb-3 relative group">
                   <img src="<?php echo img_url($images[0]); ?>" alt="Muslin Katha Set" class="w-full h-auto object-cover transform transition duration-500 group-hover:scale-105">
                   <div class="absolute top-4 left-4 bg-red-600 text-white px-4 py-2 rounded-lg font-bold shadow-lg animate-pulse">
                       🎁 ৫ পিস রুমাল ফ্রি!
                   </div>
               </a>
               <div class="grid grid-cols-4 gap-2">
                   <?php for($i=1; $i<5; $i++): ?>
                   <a href="<?php echo img_url($images[$i]); ?>" class="glightbox block border border-gray-200 rounded-lg overflow-hidden hover:border-brand transition">
                       <img src="<?php echo img_url($images[$i]); ?>" alt="Katha Detail <?= $i ?>" class="w-full h-full object-cover aspect-square">
                   </a>
                   <?php endfor; ?>
               </div>
           </div>
        </div>

        <div class="w-full lg:w-1/2 flex flex-col justify-center">
            <div class="mb-4">
                <span class="bg-brand-light text-brand-dark px-3 py-1 rounded-full text-sm font-bold border border-brand/20">বেস্ট সেলার</span>
            </div>
            
            <h1 class="text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight mb-4">
                ৫ পিস প্রিমিয়াম <span class="text-brand">মসলিন কাথা</span> সেট
            </h1>

            <div class="bg-orange-50 border-l-4 border-accent p-4 rounded-r-lg mb-6 text-lg">
                <p class="font-bold text-gray-800"><i class="fa-solid fa-fire text-accent mr-2"></i> স্পেশাল অফার:</p>
                <p class="text-gray-700 mt-1">আজকে অর্ডার করলেই <span class="text-red-600 font-extrabold text-2xl price-tag">৫ পিস রুমাল সেট একদম ফ্রি</span> পাচ্ছেন!</p>
            </div>
            
            <div class="flex items-end gap-3 mb-6">
                <span class="text-gray-400 line-through text-2xl font-bold price-tag">১৮৫০৳</span>
                <span class="text-6xl font-extrabold text-brand-dark price-tag">৯৯৯৳</span>
                <span class="text-sm text-green-600 font-bold mb-2"> (সেভিং ৮৫১৳)</span>
            </div>

            <ul class="space-y-3 mb-8 text-gray-700 text-lg font-medium">
                <li class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-brand text-xl"></i>
                    <span>প্রিমিয়াম মসলিন কটন: নবজাতকের জন্য খুবই সফট।</span>
                </li>
                <li class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-brand text-xl"></i>
                    <span><strong>সাইজ: ৩২/২৮ ইঞ্চি (০-২ বছরের বেবিদের জন্য)।</strong></span>
                </li>
                <li class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-brand text-xl"></i>
                    <span>উপহার: সাথে ৫ পিস বেবি রুমাল ফ্রি।</span>
                </li>
                <li class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-brand text-xl"></i>
                    <span>কালার গ্যারান্টি: ধোয়ার পরেও রঙ ১০০% ঠিক থাকবে।</span>
                </li>
            </ul>

            <div class="flex flex-col sm:flex-row gap-4">
                <a href="#checkout" class="pulse-btn flex-1 bg-accent hover:bg-orange-600 text-white text-center py-4 rounded-full font-bold text-xl shadow-lg transition transform hover:-translate-y-1">
                    <i class="fa-solid fa-bag-shopping mr-2"></i> অর্ডার করতে চাই
                </a>
                <a href="tel:01341004204" class="flex-1 bg-white border-2 border-brand text-brand hover:bg-brand-light text-center py-4 rounded-full font-bold text-xl transition phone-tag">
                    <i class="fa-solid fa-phone mr-2"></i> 01341-004204
                </a>
            </div>
            
            <div class="mt-6 flex items-center gap-6 text-sm text-gray-500 font-bold">
                <div class="flex items-center gap-2"><i class="fa-solid fa-truck text-brand"></i> ডেলিভারি চার্জ প্রযোজ্য</div>
                <div class="flex items-center gap-2"><i class="fa-solid fa-hand-holding-dollar text-brand"></i> ক্যাশ অন ডেলিভারি</div>
            </div>
        </div>
      </div>
    </div>
  </header>

  <section class="py-12 bg-gradient-to-r from-brand-light to-white">
      <div class="max-w-4xl mx-auto px-4 text-center reveal">
          <h2 class="text-3xl font-bold text-gray-800 mb-8">প্যাকেজে যা যা পাচ্ছেন</h2>
          <div class="flex flex-col md:flex-row justify-center items-center gap-8">
              <div class="bg-white p-6 rounded-2xl shadow-md w-full md:w-5/12">
                  <img src="<?php echo img_url($images[0]); ?>" alt="Muslin Katha" class="w-full h-48 object-cover rounded-lg mb-4">
                  <h3 class="text-2xl font-bold text-brand-dark">৫ পিস মসলিন কাথা</h3>
                  <p class="text-gray-500 font-bold">সাইজ: ৩২/২৮ ইঞ্চি</p>
              </div>
              <div class="text-4xl text-gray-400 font-bold"><i class="fa-solid fa-plus"></i></div>
              <div class="bg-white p-6 rounded-2xl shadow-md w-full md:w-5/12 border-2 border-accent relative">
                  <div class="absolute -top-3 -right-3 bg-accent text-white px-4 py-1 rounded-full font-bold shadow-md">ফ্রি!</div>
                  <img src="<?php echo img_url($images[1]); ?>" alt="Baby Rumal" class="w-full h-48 object-cover rounded-lg mb-4">
                  <h3 class="text-2xl font-bold text-accent">৫ পিস রুমাল সেট</h3>
                  <p class="text-gray-500 font-bold">০-২ বছরের বেবিদের জন্য</p>
              </div>
          </div>
          <div class="mt-8">
              <div class="inline-block bg-white px-10 py-3 rounded-full shadow-md text-3xl font-bold text-gray-800">
                  মোট ১০ পিস = <span class="text-accent price-tag">৯৯৯ টাকা</span>
              </div>
          </div>
      </div>
  </section>

  <section class="py-14 bg-white">
    <div class="max-w-6xl mx-auto px-4 text-center">
      <h2 class="text-4xl font-bold mb-10 text-gray-900">অরিজিনাল ছবির গ্যালারি</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 reveal">
         <?php foreach($images as $img): ?>
         <a href="<?php echo img_url($img); ?>" class="glightbox block rounded-lg overflow-hidden shadow-sm hover:shadow-xl transition transform hover:scale-105">
             <img src="<?php echo img_url($img); ?>" alt="Gallery Image" class="w-full h-48 object-cover">
         </a>
         <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="checkout" class="py-16 bg-gray-50 border-t border-gray-200">
      <div class="max-w-2xl mx-auto px-4">
          <div class="text-center mb-10">
              <h2 class="text-4xl font-extrabold text-accent mb-3 animate-bounce">অর্ডার কনফার্ম করুন</h2>
              <p class="text-gray-600 text-xl font-bold">নিচের ফর্মটি সঠিক তথ্য দিয়ে পূরণ করুন</p>
              <p class="text-brand-dark font-bold mt-2">ডেলিভারি চার্জ: ঢাকা ৬০৳ | ঢাকার বাইরে ১২০৳</p>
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
                  <a href="tel:01341004204" class="font-bold text-gray-900 hover:text-brand phone-tag">01341-004204</a>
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
          <p class="mb-2">&copy; <?= date('Y') ?> Baby Shop BD. All rights reserved.</p>
          <p class="text-xs">নবজাতকের জন্য প্রিমিয়াম মসলিন কাথা সেট - ৩২/২৮ ইঞ্চি সাইজ।</p>
      </div>
  </footer>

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
    const lightbox = GLightbox({ touchNavigation: true, loop: true });
    const stickyBar = document.getElementById('sticky-bar');
    const checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        const rect = checkoutSec.getBoundingClientRect();
        stickyBar.classList.toggle('hide', rect.top <= window.innerHeight && rect.bottom >= 0);
    });
  </script>
</body>
</html>