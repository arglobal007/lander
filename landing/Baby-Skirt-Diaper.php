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
if (!function_exists('skirt_diaper_img_url')) { function skirt_diaper_img_url($name) { return '/../storage/uploads/media/' . $name; } }
function img_url($name) { return skirt_diaper_img_url($name); }

$features = [
    ['icon' => 'fa-shield-halved', 'bg' => 'from-blue-50 to-blue-100', 'color' => 'text-blue-500', 'title' => 'সম্পূর্ণ লিকপ্রুফ গ্যারান্টি', 'desc' => 'ভেতরে উচ্চমানের ওয়াটারপ্রুফ লেয়ার থাকায় প্রস্রাব কোনোভাবেই বিছানায় লাগার সম্ভাবনা নেই। নিশ্চিন্তে ঘুমান আপনি ও আপনার শিশু।'],
    ['icon' => 'fa-leaf', 'bg' => 'from-rose-50 to-rose-100', 'color' => 'text-accent', 'title' => 'স্কিন ফ্রেন্ডলি ও র‍্যাশ-মুক্ত', 'desc' => '১০০% অরগানিক কটন ফেব্রিক ব্যবহার করায় বাচ্চার নরম ত্বকে কোনো র‍্যাশ বা চুলকানি হয় না। গরমেও দেয় প্রশান্তি।'],
    ['icon' => 'fa-money-bill-trend-up', 'bg' => 'from-teal-50 to-teal-100', 'color' => 'text-brand', 'title' => 'সাশ্রয়ী ও ওয়াশেবল', 'desc' => 'সহজেই সাবান পানি দিয়ে ধুয়ে বারবার ব্যবহার করা যায়। ফলে মাসে হাজার হাজার টাকার ওয়ান-টাইম ডায়াপার কেনার খরচ বাঁচায়।']
];

$skirtGallery = [
    'media_20260514_004906_94c773b9.jpeg', 'media_20260514_004902_e7313534.jpeg',
    'media_20260514_004858_2546c5fd.jpeg', 'media_20260514_004853_a22ab0a8.jpeg',
    'media_20260514_004834_f9c039a7.jpeg'
];

$sizes = [
    ['age' => '০ - ২ বছর', 'size' => 'S', 'popular' => false],
    ['age' => '২ - ৪ বছর', 'size' => 'M', 'popular' => true],
    ['age' => '৪ - ৬ বছর', 'size' => 'L', 'popular' => true],
    ['age' => '৬ - ৭ বছর', 'size' => 'XL', 'popular' => false]
];

$reviews = [
    ['avatar' => 'ফা', 'bg' => 'bg-brand/20', 'color' => 'text-brand', 'name' => 'ফাতেমা বেগম', 'rating' => 5, 'text' => 'আলহামদুলিল্লাহ, প্রোডাক্টটি হাতে পেয়েছি। কাপড়টা অনেক সফট। বাচ্চা রাতে খুব শান্তিতে ঘুমায়, আর বিছানা ভেজার ভয়ও নেই। থ্যাংকস।'],
    ['avatar' => 'না', 'bg' => 'bg-accent/20', 'color' => 'text-accent', 'name' => 'নাসরিন সুলতানা', 'rating' => 4.5, 'text' => 'আগে প্যাম্পার্স কিনে মাসে অনেক টাকা যেত। এই স্কার্ট ডায়াপার কেনার পর থেকে অনেক টাকা সেভ হচ্ছে। ধুয়ে দিলেই আবার নতুনের মতো হয়ে যায়।'],
    ['avatar' => 'তা', 'bg' => 'bg-blue-100', 'color' => 'text-blue-600', 'name' => 'তানিয়া আক্তার', 'rating' => 5, 'text' => 'কালারগুলো জাস্ট ওয়াও! আমি আমার মেয়ের জন্য L সাইজ নিয়েছিলাম, একদম পারফেক্ট হয়েছে। ডেলিভারিও খুব ফাস্ট ছিল। হাইলি রিকমেন্ডেড।']
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>প্রিমিয়াম স্কার্ট ডায়াপার - বাচ্চার আরামের সেরা সঙ্গী</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;600;800&family=Hind+Siliguri:wght@400;600;700&family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <script>
    tailwind.config = { theme: { extend: { fontFamily: { sans: ['Hind Siliguri', 'sans-serif'], heading: ['Anek Bangla', 'sans-serif'] }, colors: { brand: '#0f766e', brandLight: '#14b8a6', accent: '#e11d48', gold: '#fbbf24' }, animation: { 'bounce-slow': 'bounce 3s infinite', 'pulse-slow': 'pulse 2.5s cubic-bezier(0.4, 0, 0.6, 1) infinite' } } } };
  </script>
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #fafaf9; color: #334155; }
    .hero-bg { background: radial-gradient(circle at top left, #f0fdfa 0%, #ffffff 50%, #fff1f2 100%); } .section-bg-alt { background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); }
    .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s all cubic-bezier(0.5, 0, 0, 1); } .reveal.active { opacity: 1; transform: translateY(0); }
    .img-hover { transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1); } .img-hover:hover { transform: scale(1.08); }
    .premium-card { transition: all 0.3s ease; border: 1px solid transparent; } .premium-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); border-color: #14b8a6; }
    .btn-grad { background: linear-gradient(135deg, #0f766e 0%, #14b8a6 100%); background-size: 200% auto; transition: 0.5s; } .btn-grad:hover { background-position: right center; box-shadow: 0 10px 20px -5px rgba(20, 184, 166, 0.5); }
    .btn-accent { background: linear-gradient(135deg, #e11d48 0%, #f43f5e 100%); } .btn-accent:hover { box-shadow: 0 10px 20px -5px rgba(225, 29, 72, 0.5); transform: translateY(-2px); }
  </style>
</head>
<body class="antialiased overflow-x-hidden selection:bg-brand selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Announcement Bar -->
  <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white text-center py-3 px-4 text-xs md:text-sm font-bold tracking-wide shadow-md z-50 relative">
    <div class="flex items-center justify-center gap-2 animate__animated animate__fadeInDown">
        <span class="animate-bounce">🚚</span> <span>সারা দেশে ফ্রি হোম ডেলিভারি এবং ক্যাশ অন ডেলিভারি সুবিধা!</span>
    </div>
  </div>

  <!-- Hero Section -->
  <header class="hero-bg pt-12 pb-20 relative overflow-hidden">
    <div class="absolute top-0 right-0 -mr-20 -mt-20 w-96 h-96 rounded-full bg-teal-100/50 blur-3xl -z-10"></div>
    <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-80 h-80 rounded-full bg-rose-100/50 blur-3xl -z-10"></div>
    <div class="container mx-auto px-4 md:px-6">
      <div class="flex flex-col lg:flex-row items-center gap-12">
        <div class="w-full lg:w-1/2 text-center lg:text-left z-10">
          <div class="inline-flex items-center gap-2 bg-white/80 backdrop-blur-sm px-4 py-1.5 rounded-full shadow-sm border border-slate-100 mb-6 animate__animated animate__fadeInDown">
            <div class="text-gold text-xs"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
            <span class="text-slate-600 font-bold text-xs">১০,০০০+ মায়ের ভরসা</span>
          </div>
          <h1 class="text-4xl md:text-5xl xl:text-6xl font-black leading-[1.2] mb-6 font-heading text-slate-800 animate__animated animate__fadeInUp">
            আধুনিক মায়েদের স্মার্ট চয়েস <br class="hidden md:block"> 
            <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand to-brandLight relative">
              প্রিমিয়াম স্কার্ট ডায়াপার
              <svg class="absolute w-full h-3 -bottom-1 left-0 text-brandLight/30" viewBox="0 0 100 10" preserveAspectRatio="none"><path d="M0 5 Q 50 10 100 5" stroke="currentColor" stroke-width="4" fill="transparent"/></svg>
            </span>
          </h1>
          <p class="text-lg text-slate-600 mb-8 max-w-lg mx-auto lg:mx-0 font-medium leading-relaxed animate__animated animate__fadeInUp animate__delay-1s">
            বাচ্চার আরামদায়ক ঘুম এবং আপনার নিশ্চিন্ত রাত নিশ্চিত করতে ব্যবহার করুন আমাদের <span class="text-brand font-bold">১০০% লিকপ্রুফ</span> ও ওয়াশেবল স্কার্ট ডায়াপার।
          </p>
          <div class="flex flex-col sm:flex-row justify-center lg:justify-start gap-5 items-center animate__animated animate__fadeInUp animate__delay-1s">
            <a href="#checkout" class="btn-accent text-white px-8 py-4 rounded-full text-lg md:text-xl font-bold transition-all flex items-center justify-center gap-3 w-full sm:w-auto animate-pulse-slow">
              <i class="fa-solid fa-cart-shopping"></i> অর্ডার করুন
            </a>
            <div class="bg-white border-2 border-brand/10 px-6 py-3 rounded-full flex flex-col items-center shadow-sm w-full sm:w-auto">
                <span class="block text-[11px] text-accent font-black uppercase tracking-wider mb-0.5">🔥 ধামাকা অফার প্রাইস</span>
                <span class="text-2xl font-black text-slate-800 tracking-tighter leading-none">মাত্র ৯৯৯৳</span>
            </div>
          </div>
          <div class="mt-8 flex items-center justify-center lg:justify-start gap-4 text-sm text-slate-500 font-medium font-heading">
              <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-green-500"></i> ১০০% কটন</span> <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-green-500"></i> ওয়াশেবল</span> <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-green-500"></i> স্কিন ফ্রেন্ডলি</span>
          </div>
        </div>
        <div class="w-full lg:w-1/2 relative">
          <div class="absolute inset-0 bg-gradient-to-tr from-brand/20 to-transparent rounded-[40px] transform rotate-3 scale-105 -z-10"></div>
          <img src="<?= img_url('media_20260129_042447_1c6a6977.jpeg'); ?>" class="w-full h-auto rounded-[35px] shadow-2xl border-[6px] border-white animate__animated animate__zoomIn relative z-10 object-cover" alt="Hero">
          <div class="absolute -top-4 -right-4 md:top-4 md:-right-8 bg-white p-3 rounded-2xl shadow-xl border border-slate-100 flex items-center gap-3 animate-bounce-slow z-20">
              <div class="w-10 h-10 bg-rose-100 rounded-full flex items-center justify-center text-accent text-lg"><i class="fa-solid fa-heart"></i></div>
              <div><p class="text-xs text-slate-500 font-bold">বাচ্চার জন্য</p><p class="text-sm font-black text-slate-800">১০০% নিরাপদ</p></div>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Features Section -->
  <section class="py-20 section-bg-alt">
    <div class="container mx-auto px-4">
        <div class="text-center max-w-3xl mx-auto mb-14 reveal">
            <span class="text-brand font-bold tracking-widest uppercase text-sm mb-2 block">কেন বেছে নিবেন?</span>
            <h2 class="text-3xl md:text-4xl font-heading font-black text-slate-800">সাধারণ ডায়াপার থেকে এটি কেন সেরা?</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <?php foreach ($features as $f): ?>
            <div class="bg-white p-8 rounded-[30px] premium-card shadow-lg reveal">
                <div class="w-16 h-16 bg-gradient-to-br <?= $f['bg'] ?> rounded-2xl flex items-center justify-center <?= $f['color'] ?> text-3xl mb-6 shadow-inner"><i class="fa-solid <?= $f['icon'] ?>"></i></div>
                <h3 class="text-2xl font-bold mb-3 font-heading text-slate-800"><?= $f['title'] ?></h3>
                <p class="text-slate-500 text-base leading-relaxed"><?= $f['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
  </section>

  <!-- Gallery Section -->
  <section class="py-16 bg-slate-900 text-white relative overflow-hidden">
    <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 20px 20px;"></div>
    <div class="container mx-auto px-4 relative z-10">
        <div class="text-center mb-12 reveal">
            <h2 class="text-3xl md:text-4xl font-heading font-black text-white mb-4">চমৎকার কিউট কালেকশন</h2>
            <p class="text-slate-300 text-lg">প্রতিটি ডিজাইন আপনার সোনামণির জন্য বিশেষভাবে বাছাই করা</p>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 md:gap-6">
            <?php foreach ($skirtGallery as $idx => $img): ?>
            <div class="rounded-3xl overflow-hidden shadow-2xl reveal border-4 border-slate-700/50 <?= $idx === 4 ? 'col-span-2 md:col-span-1 md:col-start-2' : '' ?>">
                <img src="<?= img_url($img); ?>" class="w-full h-full object-cover img-hover <?= $idx === 4 ? 'aspect-[2/1] md:aspect-square' : 'aspect-square' ?>" alt="Skirt Collection">
            </div>
            <?php endforeach; ?>
        </div>
    </div>
  </section>

  <!-- Pricing & Sizes Section -->
  <section class="py-20 bg-rose-50/30">
      <div class="container mx-auto px-4">
          <div class="max-w-2xl mx-auto text-center mb-14 reveal">
              <div class="inline-block bg-accent/10 text-accent font-bold px-4 py-1.5 rounded-full text-sm mb-4">LIMITED TIME OFFER</div>
              <h2 class="text-3xl md:text-4xl font-heading font-black mb-4 text-slate-800">সব সাইজের দাম সমান!</h2>
              <p class="text-slate-600 text-lg">০ থেকে ৭ বছর বয়সের বাচ্চাদের জন্য পারফেক্ট সাইজ বেছে নিন</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 max-w-6xl mx-auto">
              <?php foreach ($sizes as $index => $item): ?>
              <div class="p-8 rounded-[30px] bg-white border-2 border-slate-100 text-center premium-card relative reveal" style="transition-delay: <?= $index * 0.1 ?>s">
                  <?php if ($item['popular']): ?><div class="absolute -top-3 left-1/2 transform -translate-x-1/2 bg-gradient-to-r from-accent to-pink-500 text-white text-[10px] font-black uppercase px-3 py-1 rounded-full shadow-md whitespace-nowrap">Most Popular</div><?php endif; ?>
                  <span class="text-slate-400 font-bold uppercase text-sm tracking-wider"><?= $item['age'] ?></span>
                  <h3 class="text-4xl font-heading font-black my-4 text-slate-800"><?= $item['size'] ?> <span class="text-xl">সাইজ</span></h3>
                  <div class="border-t border-dashed border-slate-200 my-4"></div>
                  <p class="text-3xl font-black text-brand">৯৯৯৳</p>
                  <p class="text-xs text-green-600 font-bold mt-1">ফ্রি ডেলিভারি</p>
              </div>
              <?php endforeach; ?>
          </div>
          <div class="text-center mt-12 reveal">
             <a href="#checkout" class="inline-flex items-center gap-2 text-brand font-bold hover:text-brandLight transition-colors text-lg">
                 আপনার সাইজটি অর্ডার করতে এখানে ক্লিক করুন <i class="fa-solid fa-arrow-down animate-bounce"></i>
             </a>
          </div>
      </div>
  </section>

  <!-- Social Proof / Reviews Section -->
  <section class="py-20 bg-white">
      <div class="container mx-auto px-4">
          <div class="text-center mb-12 reveal">
              <h2 class="text-3xl md:text-4xl font-heading font-black text-slate-800">মায়েদের মতামত</h2>
              <p class="text-slate-500 mt-2">যারা ব্যবহার করেছেন তারা কী বলছেন?</p>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-6xl mx-auto">
              <?php foreach ($reviews as $rev): ?>
              <div class="bg-slate-50 p-6 rounded-3xl reveal border border-slate-100 relative">
                  <i class="fa-solid fa-quote-right absolute top-6 right-6 text-4xl text-slate-200"></i>
                  <div class="text-gold text-sm mb-3"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star<?= $rev['rating'] == 4.5 ? '-half-stroke' : '' ?>"></i></div>
                  <p class="text-slate-600 mb-4 font-medium italic">"<?= htmlspecialchars($rev['text']) ?>"</p>
                  <div class="flex items-center gap-3">
                      <div class="w-10 h-10 <?= $rev['bg'] ?> rounded-full flex items-center justify-center <?= $rev['color'] ?> font-bold"><?= $rev['avatar'] ?></div>
                      <div><h4 class="font-bold text-slate-800 text-sm"><?= htmlspecialchars($rev['name']) ?></h4><span class="text-xs text-green-600 font-bold"><i class="fa-solid fa-circle-check"></i> ভেরিফাইড ক্রেতা</span></div>
                  </div>
              </div>
              <?php endforeach; ?>
          </div>
      </div>
  </section>

  <!-- Checkout Section -->
  <section id="checkout" class="py-20 section-bg-alt">
      <div class="container mx-auto px-4">
          <div class="max-w-4xl mx-auto">
              <div class="relative group">
                  <div class="absolute -inset-1 bg-gradient-to-r from-brand to-accent rounded-[45px] blur opacity-25 group-hover:opacity-40 transition duration-1000"></div>
                  <div class="bg-white p-6 md:p-14 rounded-[40px] shadow-2xl relative overflow-hidden border border-slate-100">
                      <div class="absolute top-6 -right-12 bg-accent text-white px-12 py-1 font-bold text-sm transform rotate-45 shadow-md">সীমিত অফার</div>
                      <div class="text-center mb-10 mt-4 md:mt-0">
                          <div class="w-16 h-16 bg-brand/10 text-brand rounded-full flex items-center justify-center text-2xl mx-auto mb-4"><i class="fa-solid fa-bag-shopping"></i></div>
                          <h2 class="text-3xl md:text-4xl font-heading font-black mb-3 text-slate-800">অর্ডার কনফার্ম করুন</h2>
                          <p class="text-slate-500 font-medium text-lg">নিচের ফর্মে আপনার সঠিক তথ্য দিয়ে অর্ডারটি সম্পন্ন করুন। <br class="hidden md:block">আমাদের প্রতিনিধি আপনাকে কল করে কনফার্ম করবেন।</p>
                      </div>
                      <div class="bg-slate-50 p-6 rounded-3xl border border-slate-200 mb-8">
                          <?php
                          if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                              require __DIR__ . '/../includes/sections/checkout_section.php';
                          } else {
                              echo '<div class="text-center p-8 bg-red-50 text-red-500 rounded-xl font-bold border border-red-200"><i class="fa-solid fa-triangle-exclamation text-2xl mb-2 block"></i>দুঃখিত! চেকআউট প্রোফাইল পাওয়া যায়নি।</div>';
                          }
                          ?>
                      </div>
                      <div class="flex flex-wrap justify-center items-center gap-4 md:gap-8 pt-4 border-t border-slate-100">
                          <div class="flex items-center gap-2 text-slate-500 text-sm font-bold"><i class="fa-solid fa-truck-fast text-2xl text-brand"></i> ফাস্ট ডেলিভারি</div> <div class="flex items-center gap-2 text-slate-500 text-sm font-bold"><i class="fa-solid fa-hand-holding-dollar text-2xl text-brand"></i> ক্যাশ অন ডেলিভারি</div> <div class="flex items-center gap-2 text-slate-500 text-sm font-bold"><i class="fa-solid fa-shield-check text-2xl text-brand"></i> ১০০% নিরাপদ</div>
                      </div>
                  </div>
              </div>
              <div class="mt-14 text-center reveal">
                  <p class="text-slate-500 mb-4 font-bold tracking-widest uppercase text-sm">অর্ডার করতে সমস্যা হচ্ছে? কল করুন</p>
                  <a href="tel:01344054883" class="inline-flex items-center gap-4 bg-white px-10 py-5 rounded-full shadow-xl text-slate-800 font-black hover:text-white hover:bg-brand transition-all duration-300 text-2xl border border-slate-100 group">
                      <div class="w-12 h-12 bg-green-100 group-hover:bg-white/20 rounded-full flex items-center justify-center text-green-600 group-hover:text-white transition-colors"><i class="fa-solid fa-phone-volume animate-pulse"></i></div>
                      01344-054883
                  </a>
              </div>
          </div>
      </div>
  </section>

  <!-- Sticky Bottom CTA for Mobile -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white/90 backdrop-blur-xl shadow-[0_-10px_40px_rgba(0,0,0,0.1)] z-50 px-4 py-3 md:hidden flex items-center justify-between border-t border-slate-100 transition-transform duration-300 translate-y-full">
      <div>
          <p class="text-[11px] text-slate-500 font-bold uppercase mb-0.5 line-through">রেগুলার ১৪৫০৳</p>
          <div class="flex items-end gap-2"><p class="text-2xl font-black text-slate-900 leading-none">৯৯৯৳</p><span class="text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded font-bold uppercase mb-0.5">ফ্রি ডেলিভারি</span></div>
      </div>
      <a href="#checkout" class="btn-accent text-white px-6 py-3.5 rounded-xl font-bold text-sm shadow-lg shadow-accent/30 flex items-center gap-2">অর্ডার করুন <i class="fa-solid fa-cart-arrow-down"></i></a>
  </div>

  <footer class="bg-slate-900 text-slate-400 py-10 text-center border-t border-slate-800">
      <div class="container mx-auto px-4">
          <p class="font-bold text-white mb-2 text-lg">Premium Baby Store</p>
          <p class="text-sm">&copy; <?= date('Y') ?> All rights reserved.</p>
      </div>
  </footer>

  <script>
    const observer = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('active'); }), { threshold: 0.1, rootMargin: "0px 0px -50px 0px" });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    const stickyBar = document.getElementById('sticky-bar'), checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        const rect = checkoutSec.getBoundingClientRect();
        if (rect.top <= window.innerHeight && rect.bottom >= 0) stickyBar.classList.add('translate-y-full');
        else if (window.scrollY > 300) stickyBar.classList.remove('translate-y-full');
        else stickyBar.classList.add('translate-y-full');
    });
    window.dispatchEvent(new Event('scroll'));
  </script>
</body>
</html>
<?php ob_end_flush(); ?>