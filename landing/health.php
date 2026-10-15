<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// ডাটাবেস থেকে চেকআউট প্রোফাইল লোড করা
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

$features = [
    ['icon' => 'fa-utensils', 'color' => 'brand', 'title' => 'রুচি বৃদ্ধি'],
    ['icon' => 'fa-weight-scale', 'color' => 'cta', 'title' => 'ওজন বৃদ্ধি'],
    ['icon' => 'fa-bolt', 'color' => 'brand', 'title' => 'শক্তি বৃদ্ধি'],
    ['icon' => 'fa-moon', 'color' => 'cta', 'title' => 'ভালো ঘুম']
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ন্যাচারাল হেলথ - স্থায়ী সমাধান</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600;800&display=swap" rel="stylesheet" />

  <style>
    :root {
      --brand: #16a34a; --brand-dark: #15803d; --brand-light: #dcfce7;
      --cta: #f97316; --cta-hover: #ea580c; --cta-light: #ffedd5;
    }
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #f0fdf4; }
    h1, h2, h3, .heading-font { font-family: 'Anek Bangla', sans-serif; }
    .text-brand { color: var(--brand); } .bg-brand { background-color: var(--brand); }
    .border-brand { border-color: var(--brand); } .border-brand\/20 { border-color: rgba(22, 163, 74, 0.2); }
    .text-brand-dark { color: var(--brand-dark); } .bg-brand-dark { background-color: var(--brand-dark); }
    .bg-brand-light { background-color: var(--brand-light); }
    .bg-brand-light\/30 { background-color: rgba(220, 252, 231, 0.3); }
    .bg-brand\/10 { background-color: rgba(22, 163, 74, 0.1); }
    .text-cta { color: var(--cta); } .bg-cta { background-color: var(--cta); }
    .border-cta { border-color: var(--cta); } .border-cta\/20 { border-color: rgba(249, 115, 22, 0.2); }
    .text-cta-hover { color: var(--cta-hover); } .hover\:bg-cta-hover:hover { background-color: var(--cta-hover); }
    .bg-cta-light { background-color: var(--cta-light); }
    .shadow-card { box-shadow: 0 10px 40px -10px rgba(22, 163, 74, 0.2); }
    .shadow-orange { box-shadow: 0 10px 25px -5px rgba(249, 115, 22, 0.4); }
    .pulse-orange { animation: pulse-orange 2s infinite; }
    @keyframes pulse-orange {
      0% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.7); }
      70% { box-shadow: 0 0 0 10px rgba(249, 115, 22, 0); }
      100% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0); }
    }
    #stickyBar.hide { transform: translateY(100%); }
    .check-list li { margin-bottom: 10px; display: flex; align-items: center; gap: 10px; }
    .check-list i { color: #16a34a; background: #dcfce7; padding: 5px; border-radius: 50%; font-size: 14px; }
  </style>
</head>

<body class="text-gray-800 antialiased">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Banner -->
  <div class="bg-gradient-to-r from-brand-dark to-brand text-white text-sm py-2 text-center font-bold px-2 tracking-wide">
    🌿 ১০০% প্রাকৃতিক উপাদানে তৈরি • কোনো পার্শ্বপ্রতিক্রিয়া নেই
  </div>

  <!-- HERO SECTION -->
  <header class="relative bg-white pb-16 pt-8 lg:pt-12 overflow-hidden rounded-b-[3rem] shadow-sm">
    <div class="container mx-auto px-4 relative z-10">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
        <div class="text-center lg:text-left order-2 lg:order-1">
          <div class="inline-block bg-cta-light text-cta-hover px-4 py-1.5 rounded-full text-sm font-bold mb-6 border border-cta/20">
            <i class="fa-solid fa-fire mr-1"></i> ১০০০+ কাস্টমারের আস্থার প্রতীক
          </div>
          <h1 class="text-4xl lg:text-6xl font-extrabold leading-tight text-gray-900 mb-6 heading-font">
            স্থায়ীভাবে <span class="text-brand">স্বাস্থ্যবান হোন</span> <br>
            <span class="text-cta">ন্যাচারাল ফর্মুলায়</span>
          </h1>
          <p class="text-lg text-gray-600 mb-8 font-medium leading-relaxed">
            ক্ষুধামন্দা, দুর্বলতা এবং ওজনহীনতায় ভুগছেন? আমাদের ন্যাচারাল হেলথ সাপ্লিমেন্ট খেয়ে মাত্র ১৫ দিনেই নিজের পরিবর্তন দেখুন।
          </p>
          <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-6">
             <div class="text-center sm:text-left">
                <p class="text-gray-400 line-through font-bold text-lg">১৫০০৳</p>
                <p class="text-5xl font-extrabold text-brand">৭৯০৳</p>
             </div>
             <a href="#checkout" class="pulse-orange bg-cta hover:bg-cta-hover text-white text-xl font-bold px-10 py-4 rounded-full shadow-orange hover:-translate-y-1 transition duration-300 flex items-center gap-3">
                 অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
             </a>
          </div>
          <div class="mt-8 flex justify-center lg:justify-start gap-6 text-sm font-bold text-gray-500">
             <span class="flex items-center gap-2"><i class="fa-solid fa-shield-halved text-brand"></i> বিএসটিআই অনুমোদিত</span>
             <span class="flex items-center gap-2"><i class="fa-solid fa-truck text-brand"></i> ফ্রি ডেলিভারি</span>
          </div>
        </div>

        <div class="order-1 lg:order-2 flex justify-center relative">
            <div class="relative w-full max-w-sm mx-auto">
                <div class="absolute inset-0 bg-brand/10 rounded-full blur-3xl scale-110"></div>
                <img src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/health_main2.jpg" 
                     alt="Health Supplement" class="relative w-full rounded-2xl shadow-card border-4 border-white z-10"
                     onerror="this.src='https://placehold.co/600x600/16a34a/ffffff?text=Health+Pack'">
                <div class="absolute -top-4 -right-4 bg-cta text-white w-20 h-20 flex flex-col items-center justify-center rounded-full font-bold shadow-lg border-4 border-white z-20 rotate-12">
                    <span class="text-xs">SAVE</span><span class="text-xl">45%</span>
                </div>
            </div>
        </div>
      </div>
    </div>
  </header>

  <!-- FEATURES SECTION -->
  <section class="py-16 bg-brand-light/30">
    <div class="container mx-auto px-4">
      <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-brand-dark heading-font">কার্যকারিতা সমূহ</h2>
        <div class="h-1 w-20 bg-cta mx-auto mt-2 rounded"></div>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
        <?php foreach ($features as $f): ?>
        <div class="bg-white p-6 rounded-2xl text-center shadow-sm border-b-4 border-<?= $f['color'] ?> hover:-translate-y-2 transition">
          <i class="fa-solid <?= $f['icon'] ?> text-4xl text-<?= $f['color'] ?> mb-3"></i>
          <h3 class="font-bold text-gray-800"><?= $f['title'] ?></h3>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- PRICING SECTION -->
  <section class="py-16 bg-white">
    <div class="container mx-auto px-4">
      <div class="text-center mb-16">
        <h2 class="text-3xl lg:text-4xl font-bold text-gray-900 heading-font">সাশ্রয়ী প্যাকেজ সমূহ</h2>
        <p class="text-gray-500 mt-2">আপনার প্রয়োজন অনুযায়ী বেছে নিন</p>
      </div>
      <div class="grid lg:grid-cols-2 gap-8 max-w-4xl mx-auto">
        <div class="border-2 border-brand/20 rounded-3xl p-8 relative hover:border-brand transition shadow-lg">
            <h3 class="text-2xl font-bold text-brand-dark">১ মাসের কোর্স</h3>
            <p class="text-sm text-gray-500 mb-6">নতুনদের জন্য সেরা</p>
            <div class="flex items-baseline gap-3 mb-6">
                <span class="text-4xl font-extrabold text-brand">৭৯০৳</span>
                <span class="text-gray-400 line-through">১৫০০৳</span>
            </div>
            <ul class="check-list text-gray-600 mb-8">
                <li><i class="fa-solid fa-check"></i> ১টি ফাইল (ন্যাচারাল সাপ্লিমেন্ট)</li>
                <li><i class="fa-solid fa-check"></i> রুচি ও ওজন বাড়াতে সহায়ক</li>
                <li><i class="fa-solid fa-check"></i> ফ্রি হোম ডেলিভারি</li>
            </ul>
            <a href="#checkout" class="block w-full py-4 bg-brand-light text-brand-dark font-bold text-center rounded-xl hover:bg-brand hover:text-white transition">
                অর্ডার করুন
            </a>
        </div>

        <div class="border-4 border-cta rounded-3xl p-8 relative shadow-2xl transform lg:-translate-y-4 bg-white">
            <div class="absolute top-0 right-0 bg-cta text-white text-xs font-bold px-4 py-1.5 rounded-bl-xl uppercase tracking-wider">Most Popular</div>
            <h3 class="text-2xl font-bold text-gray-900">২ মাসের স্থায়ী কোর্স</h3>
            <p class="text-sm text-gray-500 mb-6">ফুল রেজাল্ট পেতে এটি সেরা</p>
            <div class="flex items-baseline gap-3 mb-6">
                <span class="text-5xl font-extrabold text-cta">১৩০০৳</span>
                <span class="text-gray-400 line-through">২৫০০৳</span>
            </div>
            <ul class="check-list text-gray-700 mb-8">
                <li><i class="fa-solid fa-check text-white !bg-cta"></i> ২টি ফাইল (ফুল কোর্স)</li>
                <li><i class="fa-solid fa-check text-white !bg-cta"></i> স্থায়ীভাবে স্বাস্থ্য ঠিক রাখে</li>
                <li><i class="fa-solid fa-check text-white !bg-cta"></i> ১২০০ টাকা সাশ্রয়!</li>
            </ul>
            <a href="#checkout" class="pulse-orange block w-full py-4 bg-cta text-white font-bold text-center rounded-xl hover:bg-orange-700 transition shadow-orange">
                ১৩০০ টাকায় অর্ডার করুন
            </a>
        </div>
      </div>
    </div>
  </section>

  <!-- CHECKOUT AREA -->
  <div id="checkout" class="py-16 bg-brand-light/30">
    <div class="container mx-auto px-4">
      <div class="max-w-3xl mx-auto border-2 border-brand rounded-[2rem] p-1 bg-white shadow-xl">
        <div class="rounded-[1.8rem] overflow-hidden">
            <div class="bg-brand-dark p-6 text-center">
                <h2 class="text-2xl font-bold text-white">অর্ডার কনফার্ম করুন</h2>
                <p class="text-green-100 text-sm mt-1">নিচের ফর্মটি পূরণ করুন, আমরাই আপনাকে কল করবো</p>
            </div>
            <div class="p-6 md:p-10">
              <?php
                if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                    require __DIR__ . '/../includes/sections/checkout_section.php';
                } else {
                    echo '<div class="text-center py-10 bg-red-50 rounded-xl border border-red-200"><p class="text-red-500 font-bold">চেকআউট প্রোফাইল লোড হয়নি।</p></div>';
                }
              ?>
            </div>
        </div>
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  <footer class="bg-gray-900 text-gray-400 py-8 text-center text-sm border-t border-gray-800">
    <p>Hotline: <span class="text-white font-bold">01783-764675</span></p>
    <p class="mt-2">&copy; <?php echo date('Y'); ?> Khajura Bazar.</p>
  </footer>

  <!-- STICKY MOBILE BAR -->
  <div id="stickyBar" class="fixed bottom-0 left-0 w-full z-50 md:hidden transition-transform duration-300 translate-y-0">
    <div class="bg-white border-t border-gray-200 p-3 flex items-center justify-between shadow-[0_-5px_20px_rgba(0,0,0,0.15)]">
        <div class="flex flex-col pl-2">
            <span class="text-[10px] text-gray-500 uppercase font-bold tracking-wider">Discount Price</span>
            <span class="text-xl font-extrabold text-brand">৭৯০৳</span>
        </div>
        <a href="#checkout" class="bg-cta hover:bg-orange-700 text-white px-8 py-2.5 rounded-lg font-bold shadow-lg animate-pulse">
            অর্ডার করুন
        </a>
    </div>
  </div>

  <script>
    const stickyBar = document.getElementById("stickyBar");
    const checkoutSection = document.getElementById("checkout");
    window.addEventListener("scroll", () => {
      if (!checkoutSection || !stickyBar) return;
      const rect = checkoutSection.getBoundingClientRect();
      stickyBar.classList.toggle("translate-y-full", rect.top < window.innerHeight && rect.bottom > 0);
    });
  </script>
</body>
</html>