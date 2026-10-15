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
if (!function_exists('new_naksi_img_url')) { function new_naksi_img_url($name) { return '/../storage/uploads/media/' . $name; } }
function img_url($name) { return new_naksi_img_url($name); }
$gallery_images = [
    'media_20260125_010823_2dd49119.jpeg', 'media_20260125_010810_24d8f0f3.jpeg', 'media_20260125_010818_fa721688.jpeg',
    'media_20260125_010805_d924180e.jpeg', 'media_20260125_010931_8e515e03.jpeg', 'media_20260125_010735_36b6f75f.jpeg',
    'media_20260125_010927_c7d5ce4c.jpeg', 'media_20260125_010801_05485051.jpeg'
];

$whyUs = [
    ['icon' => 'fa-ribbon', 'bg' => 'bg-blue-50/50', 'border' => 'border-blue-100', 'color' => 'text-brand', 'title' => 'সেরা কোয়ালিটি', 'desc' => 'আমরা কাপড়ের মানের সাথে আপোষ করি না। বাচ্চার আরামই আমাদের অগ্রাধিকার।'],
    ['icon' => 'fa-tag', 'bg' => 'bg-orange-50/50', 'border' => 'border-orange-100', 'color' => 'text-accent', 'title' => 'সাশ্রয়ী মূল্য', 'desc' => 'আলাদাভাবে এই ২৫টি আইটেম কিনতে গেলে প্রায় ২৫০০ টাকা লাগত, আমরা দিচ্ছি ১৬০০ টাকায়।'],
    ['icon' => 'fa-rocket', 'bg' => 'bg-emerald-50/50', 'border' => 'border-emerald-100', 'color' => 'text-emerald-600', 'title' => 'দ্রুত ডেলিভারি', 'desc' => 'অর্ডার করার ২-৩ দিনের মধ্যে আপনার হাতে প্রোডাক্ট পৌঁছে যাবে ইনশাআল্লাহ।']
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>২৫ পিস প্রিমিয়াম বেবি সেট - মাত্র ১৬০০ টাকা (ফ্রি ডেলিভারি)</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <script>
    tailwind.config = { theme: { extend: { fontFamily: { sans: ['Hind Siliguri', 'sans-serif'], display: ['Anek Bangla', 'sans-serif'] }, colors: { brand: { DEFAULT: '#0F52BA', dark: '#0A3D8F', light: '#E8F1FF' }, accent: { DEFAULT: '#F59E0B', hover: '#D97706', light: '#FFFBEB' }, base: { text: '#1E293B', muted: '#64748B' } }, backgroundImage: { 'hero-pattern': "linear-gradient(to bottom right, #E8F1FF, #FFFFFF)", 'premium-gradient': "linear-gradient(135deg, #0F52BA 0%, #0A3D8F 100%)", 'gold-gradient': "linear-gradient(135deg, #F59E0B 0%, #D97706 100%)" }, boxShadow: { 'soft': '0 10px 40px -10px rgba(15, 82, 186, 0.15)', 'glow': '0 0 20px rgba(245, 158, 11, 0.3)' } } } };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700;800&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    html { scroll-behavior: smooth; } body { font-family: 'Hind Siliguri', sans-serif; background-color: #F8FAFC; color: #1E293B; }
    h1, h2, h3, h4 { font-family: 'Anek Bangla', sans-serif; } .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s ease; } .reveal.active { opacity: 1; transform: translateY(0); }
    .btn-pulse { animation: pulse-gold 2s infinite; } @keyframes pulse-gold { 0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); } 70% { box-shadow: 0 0 0 15px rgba(245, 158, 11, 0); } 100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); } }
    #sticky-bar { transition: transform 0.3s ease; } #sticky-bar.hide { transform: translateY(100%); }
    .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3); }
  </style>
</head>
<body class="overflow-x-hidden selection:bg-brand selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <div class="bg-premium-gradient text-white text-center py-2.5 px-4 text-sm font-semibold tracking-wide shadow-md z-50 relative">
    <i class="fa-solid fa-gift mr-2 text-yellow-300"></i> স্টক সীমিত! ১৬০০ টাকার অফারটি আজকেই লুফে নিন
  </div>

  <header class="bg-hero-pattern pb-8 lg:pb-16 relative overflow-hidden">
    <div class="absolute top-0 right-0 w-1/3 h-full bg-blue-50/50 skew-x-12 transform origin-top-right"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 lg:pt-16 relative z-10">
      <div class="flex flex-col lg:flex-row items-center gap-10 lg:gap-20">
        <div class="w-full lg:w-1/2 text-center lg:text-left">
          <span class="inline-block px-4 py-1.5 rounded-full bg-accent-light text-accent-hover font-bold text-sm mb-5 border border-accent/20 shadow-sm">🔥 বেস্ট সেলার বেবি কম্বো</span>
          <h1 class="text-4xl sm:text-5xl lg:text-7xl font-extrabold text-slate-900 leading-tight mb-6">২৫ পিসের <span class="text-transparent bg-clip-text bg-premium-gradient">রাজকীয় বেবি সেট</span></h1>
          <p class="text-lg text-slate-600 mb-8 leading-relaxed max-w-lg mx-auto lg:mx-0">আপনার সোনামণির জন্য আমরা নিয়ে এসেছি ২৫টি প্রয়োজনীয় আইটেমের একটি কমপ্লিট প্যাকেজ। সুতি নিমা, কাঁথা এবং টাওয়াল সহ সেরা কালেকশন।</p>
          <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-6 mb-10">
             <div class="text-center sm:text-left bg-white px-6 py-3 rounded-xl shadow-soft border border-blue-50">
                <p class="text-slate-400 line-through text-sm font-medium">রেগুলার মূল্য: ২২৫০৳</p>
                <p class="text-3xl font-extrabold text-brand-dark">১৬০০৳</p>
             </div>
             <div class="h-12 w-px bg-slate-200 hidden sm:block"></div>
             <div class="text-emerald-600 font-bold text-sm sm:text-base space-y-1">
                <p class="flex items-center gap-2"><i class="fa-solid fa-truck p-1.5 bg-emerald-100 rounded-full text-xs"></i> ডেলিভারি চার্জ ফ্রি</p>
                <p class="flex items-center gap-2"><i class="fa-solid fa-hand-holding-dollar p-1.5 bg-emerald-100 rounded-full text-xs"></i> ক্যাশ অন ডেলিভারি</p>
             </div>
          </div>
          <a href="#checkout" class="btn-pulse inline-flex items-center justify-center gap-3 bg-gold-gradient text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg hover:shadow-glow transition transform hover:-translate-y-1 w-full sm:w-auto">
            <i class="fa-solid fa-cart-shopping"></i> অর্ডার করতে চাই
          </a>
        </div>
        <div class="w-full lg:w-1/2 relative group">
           <div class="absolute -inset-1 bg-premium-gradient rounded-[2.5rem] blur opacity-30 group-hover:opacity-50 transition duration-1000"></div>
           <div class="relative rounded-[2rem] overflow-hidden shadow-2xl border-[6px] border-white">
               <img src="<?= img_url('media_20260125_010735_36b6f75f.jpeg'); ?>" alt="Baby Combo Hero" class="w-full h-auto object-cover transform transition duration-700 group-hover:scale-105">
               <div class="absolute bottom-5 right-5 bg-white/95 backdrop-blur text-brand-dark px-6 py-2.5 rounded-full font-bold shadow-lg border border-blue-100 flex items-center gap-2">
                   <i class="fa-solid fa-layer-group text-accent"></i> ২৫ পিস কম্বো
               </div>
           </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Feature 1: Katha -->
  <section class="py-16 bg-white relative">
      <div class="max-w-6xl mx-auto px-4">
          <div class="flex flex-col md:flex-row items-center gap-12 reveal">
              <div class="w-full md:w-1/2 order-2 md:order-1 grid grid-cols-2 gap-4">
                  <a href="<?= img_url('media_20260125_010754_ff98a2f8.jpeg'); ?>" class="glightbox rounded-2xl overflow-hidden shadow-soft border border-slate-100 group"><img src="<?= img_url('media_20260125_010754_ff98a2f8.jpeg'); ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition duration-500" alt="Katha 1"></a>
                  <a href="<?= img_url('media_20260125_010801_05485051.jpeg'); ?>" class="glightbox rounded-2xl overflow-hidden shadow-soft border border-slate-100 group"><img src="<?= img_url('media_20260125_010801_05485051.jpeg'); ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition duration-500" alt="Katha 2"></a>
              </div>
              <div class="w-full md:w-1/2 order-1 md:order-2">
                  <div class="w-12 h-1 bg-accent mb-4"></div>
                  <h3 class="text-3xl md:text-4xl font-bold text-slate-900 mb-5">৫ পিস প্রিমিয়াম সুতি কাঁথা</h3>
                  <p class="text-lg text-slate-600 mb-6 text-justify leading-relaxed">নবজাতকের জন্য কাঁথা সবচেয়ে জরুরি। আমাদের প্যাকেজে পাচ্ছেন বড় সাইজের ৫টি সুতি নকশি কাঁথা। এগুলো সম্পূর্ণ হাতের কাজে তৈরি এবং খুবই নরম।</p>
                  <ul class="space-y-3 mb-8 text-slate-700 font-medium">
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-brand text-xl"></i> ১০০% কটন কাপড়, কোনো অ্যালার্জি হবে না।</li>
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-brand text-xl"></i> পানি শোষণ ক্ষমতা অনেক বেশি।</li>
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-brand text-xl"></i> রঙ ওঠার কোনো ভয় নেই।</li>
                  </ul>
                  <a href="#checkout" class="inline-block text-white bg-premium-gradient px-8 py-3 rounded-full font-semibold shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5">এখনই অর্ডার করুন</a>
              </div>
          </div>
      </div>
  </section>

  <!-- Feature 2: Nappy & Nima -->
  <section class="py-16 bg-brand-light/40 relative border-y border-blue-50">
      <div class="max-w-6xl mx-auto px-4">
          <div class="flex flex-col md:flex-row items-center gap-12 reveal">
              <div class="w-full md:w-1/2">
                  <div class="w-12 h-1 bg-accent mb-4"></div>
                  <h3 class="text-3xl md:text-4xl font-bold text-slate-900 mb-5">৫ পিস ন্যাপি ও ৫ পিস নিমা</h3>
                  <p class="text-lg text-slate-600 mb-6 text-justify leading-relaxed">শিশুর আরামের জন্য আমরা দিচ্ছি ৫ পিস রিইউজেবল কটন ন্যাপি এবং ৫ পিস সুতি নিমা। গরমে ব্যবহারের জন্য সেরা।</p>
                  <ul class="space-y-3 mb-8 text-slate-700 font-medium">
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-accent text-xl"></i> ন্যাপিগুলো বারবার ধুয়ে ব্যবহার করা যায়।</li>
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-accent text-xl"></i> সুতি নিমা বা জবলা ঘরে পরার জন্য সেরা।</li>
                      <li class="flex items-center gap-3"><i class="fa-solid fa-circle-check text-accent text-xl"></i> রাফ ইউজের জন্য পারফেক্ট।</li>
                  </ul>
                  <a href="#checkout" class="inline-block text-white bg-gold-gradient px-8 py-3 rounded-full font-semibold shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5">স্টক শেষ হওয়ার আগেই কিনুন</a>
              </div>
              <div class="w-full md:w-1/2 grid grid-cols-2 gap-4">
                  <a href="<?= img_url('media_20260125_010805_d924180e.jpeg'); ?>" class="glightbox rounded-2xl overflow-hidden shadow-soft border border-white group relative">
                    <img src="<?= img_url('media_20260125_010805_d924180e.jpeg'); ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition duration-500" alt="Nappy">
                    <div class="absolute bottom-0 left-0 w-full bg-black/60 backdrop-blur-sm text-white text-center py-2 text-sm font-bold">৫ পিস ন্যাপি</div>
                  </a>
                  <a href="<?= img_url('media_20260125_010931_8e515e03.jpeg'); ?>" class="glightbox rounded-2xl overflow-hidden shadow-soft border border-white group relative">
                    <img src="<?= img_url('media_20260125_010931_8e515e03.jpeg'); ?>" class="w-full h-full object-cover transform group-hover:scale-110 transition duration-500" alt="Nima">
                    <div class="absolute bottom-0 left-0 w-full bg-black/60 backdrop-blur-sm text-white text-center py-2 text-sm font-bold">৫ পিস নিমা</div>
                  </a>
              </div>
          </div>
      </div>
  </section>

  <!-- Feature 3: Accessories -->
  <section class="py-16 bg-white relative">
      <div class="max-w-6xl mx-auto px-4">
          <div class="flex flex-col md:flex-row items-center gap-12 reveal">
              <div class="w-full md:w-1/2 order-2 md:order-1 relative group">
                   <a href="<?= img_url('media_20260125_010735_36b6f75f.jpeg'); ?>" class="glightbox block rounded-3xl overflow-hidden shadow-2xl border-4 border-white relative z-10" data-gallery="accessories">
                      <img src="<?= img_url('media_20260125_010735_36b6f75f.jpeg'); ?>" class="w-full h-auto object-cover transform transition duration-700 group-hover:scale-105" alt="Full Package">
                      <div class="absolute inset-0 bg-brand-dark/20 group-hover:bg-brand-dark/40 transition flex items-center justify-center">
                          <div class="bg-white/95 text-brand-dark px-8 py-3 rounded-full font-bold shadow-2xl flex items-center gap-3 transform group-hover:scale-110 transition"><i class="fa-solid fa-images text-accent text-xl"></i> আরও ছবি দেখুন</div>
                      </div>
                   </a>
                   <div class="absolute -inset-3 bg-premium-gradient rounded-[2rem] blur-xl opacity-20 -z-10"></div>
                   <div class="hidden">
                       <a href="<?= img_url('media_20260125_010927_c7d5ce4c.jpeg'); ?>" class="glightbox" data-gallery="accessories"></a>
                       <a href="<?= img_url('media_20260125_010814_53c386f1.jpeg'); ?>" class="glightbox" data-gallery="accessories"></a>
                       <a href="<?= img_url('media_20260125_010823_2dd49119.jpeg'); ?>" class="glightbox" data-gallery="accessories"></a>
                   </div>
              </div>
              <div class="w-full md:w-1/2 order-1 md:order-2">
                  <div class="w-12 h-1 bg-accent mb-4"></div>
                  <h3 class="text-3xl md:text-4xl font-bold text-slate-900 mb-5">সাথে থাকছে ক্যাপ টাওয়াল ও রুমাল</h3>
                  <p class="text-lg text-slate-600 mb-6 text-justify leading-relaxed">এই প্যাকেজে আরও থাকছে ৮ পিস সফট বেবি রুমাল, ১টি প্রিমিয়াম চায়না ক্যাপ টাওয়াল এবং ১টি ইউরিন ম্যাট।</p>
                  <div class="bg-blue-50/50 p-6 rounded-2xl border border-blue-100 shadow-sm mb-8">
                      <h4 class="font-bold text-brand-dark mb-4 border-b border-blue-200 pb-2">প্যাকেজ সামারি (২৫ পিস):</h4>
                      <div class="grid grid-cols-2 gap-y-3 gap-x-2 text-sm md:text-base text-slate-700 font-medium">
                          <span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৫ পিস সুতি কাথা</span>
                          <span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৫ পিস নিমা</span>
                          <span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৫ পিস ন্যাপি</span>
                          <span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ৮ পিস রুমাল সেট</span>
                          <span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ১ পিস ক্যাপ টাওয়াল</span>
                          <span class="flex items-center gap-2"><i class="fa-solid fa-check text-green-500"></i> ১ পিস ইউরিন ম্যাট</span>
                      </div>
                  </div>
                  <a href="#checkout" class="w-full block text-center text-white bg-premium-gradient hover:opacity-90 px-6 py-4 rounded-xl font-bold shadow-lg transition text-lg">অর্ডার কনফার্ম করুন - ১৬০০৳</a>
              </div>
          </div>
      </div>
  </section>

  <!-- Gallery Section -->
  <section class="py-16 bg-brand-light/20 relative">
    <div class="max-w-7xl mx-auto px-4">
      <div class="text-center mb-12 reveal">
        <h2 class="text-3xl md:text-5xl font-extrabold text-slate-900">অরিজিনাল ছবির গ্যালারি</h2>
        <p class="text-slate-600 mt-3 text-lg">কোনো এডিট ছাড়া সরাসরি মোবাইল দিয়ে তোলা ছবি</p>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5 reveal">
         <?php foreach($gallery_images as $img): ?>
         <a href="<?= img_url($img); ?>" class="glightbox group relative overflow-hidden rounded-xl shadow-md aspect-square bg-white border border-slate-100">
             <img src="<?= img_url($img); ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-700" alt="Gallery">
             <div class="absolute inset-0 bg-brand-dark/30 opacity-0 group-hover:opacity-100 transition flex items-center justify-center backdrop-blur-[2px]">
                 <i class="fa-solid fa-magnifying-glass-plus text-white text-3xl drop-shadow-lg"></i>
             </div>
         </a>
         <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Why Buy From Us -->
  <section class="py-16 bg-white">
      <div class="max-w-6xl mx-auto px-4 text-center">
          <h2 class="text-3xl font-bold mb-10 text-slate-800">কেন আমাদের থেকেই নিবেন?</h2>
          <div class="grid md:grid-cols-3 gap-8">
              <?php foreach ($whyUs as $card): ?>
              <div class="<?= $card['bg'] ?> p-8 rounded-3xl border <?= $card['border'] ?> shadow-sm hover:shadow-md transition">
                  <div class="w-16 h-16 bg-white <?= $card['color'] ?> rounded-full flex items-center justify-center mx-auto mb-5 text-3xl shadow-soft"><i class="fa-solid <?= $card['icon'] ?>"></i></div>
                  <h4 class="text-xl font-bold mb-3 text-slate-900"><?= $card['title'] ?></h4>
                  <p class="text-slate-600"><?= $card['desc'] ?></p>
              </div>
              <?php endforeach; ?>
          </div>
      </div>
  </section>

  <!-- Checkout Section -->
  <section id="checkout" class="py-16 bg-slate-50 border-t border-slate-200 relative overflow-hidden">
      <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-brand via-accent to-brand"></div>
      <div class="max-w-2xl mx-auto px-4 relative z-10">
          <div class="text-center mb-10">
              <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">অর্ডার কনফার্ম করুন</h2>
              <div class="inline-block bg-white px-6 py-2 rounded-full shadow-sm border border-slate-200"><span class="text-lg font-bold text-accent">মোট বিল: ১৬০০ টাকা (ফ্রি ডেলিভারি)</span></div>
          </div>
          <div class="bg-white p-6 md:p-10 rounded-3xl shadow-2xl border border-slate-100">
            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              } else {
                  echo '<div class="text-center p-8 bg-red-50 text-red-600 rounded-lg"><h3 class="font-bold text-xl">System Error</h3><p>Checkout profile needs to be assigned from admin panel.</p></div>';
              }
            ?>
          </div>
          <div class="mt-8 text-center">
              <p class="text-slate-500 font-medium"><i class="fa-solid fa-phone-volume mr-2 text-brand"></i> প্রয়োজনে কল করুন: <a href="tel:01344054883" class="font-bold text-slate-800 hover:text-brand underline">01344-054883</a></p>
          </div>
      </div>
  </section>

  <!-- Sticky Bar -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur shadow-[0_-5px_20px_rgba(0,0,0,0.1)] z-50 px-4 py-3 md:hidden flex items-center justify-between border-t border-slate-200">
      <div>
          <p class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">অফার প্রাইস</p>
          <p class="text-2xl font-extrabold text-brand-dark">১৬০০৳</p>
      </div>
      <a href="#checkout" class="bg-gold-gradient text-white px-8 py-3 rounded-full font-bold shadow-lg shadow-orange-200 flex items-center gap-2 animate-pulse">
          অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
      </a>
  </div>

  <footer class="bg-slate-900 text-slate-400 py-10 text-center mt-auto border-t-4 border-brand">
      <p class="font-medium">&copy; <?= date('Y') ?> Baby Shop BD. All rights reserved.</p>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('active'); observer.unobserve(entry.target); } });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    const lightbox = GLightbox({ touchNavigation: true, loop: true, zoomable: true });
    const stickyBar = document.getElementById('sticky-bar'), checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        const rect = checkoutSec.getBoundingClientRect();
        if (rect.top <= window.innerHeight && rect.bottom >= 0) stickyBar.classList.add('hide');
        else stickyBar.classList.remove('hide');
    });
  </script>
</body>
</html>
<?php ob_end_flush(); ?>