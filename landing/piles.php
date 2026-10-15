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

$benefits = [
    ['icon' => 'fa-droplet-slash', 'title' => 'রক্ত পড়া বন্ধ', 'desc' => 'প্রথম ৩-৫ দিনেই রক্ত পড়া এবং জ্বালাপোড়া সম্পূর্ণ বন্ধ করতে সাহায্য করে।', 'border' => 'border-brand', 'hover' => 'hover:bg-brand'],
    ['icon' => 'fa-user-injured', 'title' => 'গ্যাস ও কোষ্ঠকাঠিন্য', 'desc' => 'এটি পেটের সমস্যা, গ্যাস ও কোষ্ঠকাঠিন্য দূর করে পেট পরিষ্কার রাখে।', 'border' => 'border-brand-dark', 'hover' => 'hover:bg-brand-dark'],
    ['icon' => 'fa-leaf', 'title' => 'অপারেশন লাগবে না', 'desc' => 'নিয়মিত সেবনে মাংসপিণ্ড বা বলি শুকিয়ে যায়, তাই অপারেশনের প্রয়োজন হয় না।', 'border' => 'border-brand', 'hover' => 'hover:bg-brand']
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>পাইলস ও অর্শ নিরাময় গ্যারান্টি</title>
  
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
      --brand: #109618; --brand-dark: #0b6e11; --brand-light: #e6f4ea;
      --offer: #FF6F00; --offer-light: #FFF3E0; --alert: #D32F2F;
    }
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F5F5F5; }
    h1, h2, h3, .heading-font { font-family: 'Anek Bangla', sans-serif; }
    .text-brand { color: var(--brand); } .bg-brand { background-color: var(--brand); }
    .border-brand { border-color: var(--brand); } .border-brand-dark { border-color: var(--brand-dark); }
    .text-brand-dark { color: var(--brand-dark); } .bg-brand-dark { background-color: var(--brand-dark); }
    .bg-brand-light { background-color: var(--brand-light); }
    .text-offer { color: var(--offer); } .bg-offer { background-color: var(--offer); }
    .border-offer { border-color: var(--offer); } .bg-offer-light { background-color: var(--offer-light); }
    .bg-alert { background-color: var(--alert); }
    .shadow-pop { box-shadow: 0 10px 25px -5px rgba(16, 150, 24, 0.25); }
    .pulse-btn { animation: pulse-green 2s infinite; }
    @keyframes pulse-green {
      0% { box-shadow: 0 0 0 0 rgba(16, 150, 24, 0.7); }
      70% { box-shadow: 0 0 0 10px rgba(16, 150, 24, 0); }
      100% { box-shadow: 0 0 0 0 rgba(16, 150, 24, 0); }
    }
    #stickyBar.hide { transform: translateY(100%); }
  </style>
</head>

<body class="text-gray-800">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <div class="bg-alert text-white text-sm py-2 text-center font-bold px-2">
    🔥 অপারেশন ছাড়াই সুস্থ হোন! স্টক সীমিত 🔥
  </div>

  <header class="relative bg-brand-light pb-10 pt-6 lg:pt-10 overflow-hidden">
    <div class="container mx-auto px-4 relative z-10">
      <div class="bg-white rounded-3xl p-6 lg:p-10 shadow-pop border-b-4 border-brand">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
            <div class="text-center lg:text-left order-2 lg:order-1">
                <span class="bg-brand text-white px-4 py-1 rounded-full text-sm font-bold mb-4 inline-block">
                    ১০০% কার্যকরী ও ভেষজ
                </span>
                <h1 class="text-4xl lg:text-6xl font-bold leading-tight text-brand-dark mb-4 heading-font">
                    পাইলস ও অর্শ থেকে <br><span class="text-offer">চিরতরে মুক্তি পান</span>
                </h1>
                <p class="text-lg text-gray-700 mb-6 font-medium">
                    অপারেশনের ভয় বা কষ্ট আর নয়! আমাদের প্রাকৃতিক ভেষজ ফর্মুলা ব্যবহারে মাত্র ৭ দিনেই রক্ত পড়া ও ব্যথা বন্ধ হবে ইনশাআল্লাহ।
                </p>

                <div class="flex flex-wrap justify-center lg:justify-start gap-4 mb-8">
                    <div class="flex items-center gap-2 bg-green-100 px-3 py-2 rounded-lg border border-green-200">
                        <i class="fa-solid fa-check-circle text-brand text-xl"></i> 
                        <span class="font-bold text-brand-dark">রক্ত পড়া বন্ধ</span>
                    </div>
                    <div class="flex items-center gap-2 bg-green-100 px-3 py-2 rounded-lg border border-green-200">
                        <i class="fa-solid fa-check-circle text-brand text-xl"></i> 
                        <span class="font-bold text-brand-dark">ব্যথামুক্ত জীবন</span>
                    </div>
                </div>

                <div class="bg-offer-light border-2 border-offer border-dashed rounded-2xl p-4 mb-6 inline-block w-full lg:w-auto">
                    <div class="flex items-center justify-center lg:justify-start gap-4">
                        <span class="text-gray-500 line-through text-lg font-bold">১০০০৳</span>
                        <span class="text-4xl font-extrabold text-offer">৭৯০ টাকা</span>
                    </div>
                    <p class="text-sm text-offer font-bold mt-1">সাথে সারা দেশে ফ্রি ডেলিভারি!</p>
                </div>

                <div>
                    <a href="#checkout" class="pulse-btn w-full lg:w-auto block lg:inline-block bg-brand hover:bg-brand-dark text-white text-xl font-bold px-12 py-4 rounded-full shadow-lg hover:scale-105 transition text-center">
                        <i class="fa-solid fa-cart-shopping mr-2"></i> অর্ডার করতে চাই
                    </a>
                </div>
            </div>

            <div class="order-1 lg:order-2 flex justify-center">
                <div class="relative">
                    <div class="absolute inset-0 bg-brand rounded-full opacity-10 animate-pulse"></div>
                    <img src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/piles_main.jpg" 
                         alt="Piles Care Medicine" class="relative rounded-2xl shadow-2xl border-4 border-white w-full max-w-sm mx-auto"
                         onerror="this.src='https://placehold.co/500x500/109618/ffffff?text=Piles+Medicine'">
                    <div class="absolute -top-4 -right-4 bg-alert text-white w-20 h-20 flex items-center justify-center rounded-full font-bold shadow-lg border-2 border-white transform rotate-12">
                        <div><span class="block text-xs">ছাড়</span><span class="text-xl">২১%</span></div>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>
  </header>

  <section class="py-12 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-bold text-brand-dark heading-font">কেন এটি ব্যবহার করবেন?</h2>
            <div class="h-1 w-20 bg-brand mx-auto mt-2 rounded"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($benefits as $b): ?>
            <div class="bg-white p-6 rounded-2xl shadow-pop border-t-4 <?= $b['border'] ?> text-center group <?= $b['hover'] ?> hover:text-white transition duration-300">
                <div class="w-16 h-16 bg-brand-light rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-white">
                    <i class="fa-solid <?= $b['icon'] ?> text-3xl text-brand"></i>
                </div>
                <h3 class="text-xl font-bold mb-2"><?= $b['title'] ?></h3>
                <p class="text-sm"><?= $b['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
  </section>

  <section class="py-16 bg-brand-light">
    <div class="container mx-auto px-4">
      <div class="text-center mb-12">
        <h2 class="text-3xl lg:text-4xl font-bold text-brand-dark heading-font">আমাদের সাশ্রয়ী প্যাকেজ</h2>
        <p class="text-gray-600 mt-2 font-medium">নিচ থেকে আপনার পছন্দমতো প্যাকেজ অর্ডার করুন</p>
      </div>

      <div class="grid lg:grid-cols-2 gap-8 max-w-4xl mx-auto">
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden border-2 border-green-200 hover:border-brand transition transform hover:-translate-y-2">
            <div class="bg-gray-100 p-4 text-center">
                <h3 class="text-xl font-bold text-gray-700">১ মাসের কোর্স</h3>
                <p class="text-sm text-gray-500">নতুন বা প্রাথমিক সমস্যার জন্য</p>
            </div>
            <div class="p-6 text-center">
                <div class="flex justify-center items-center gap-3 mb-4">
                    <span class="text-gray-400 line-through text-xl">১০০০৳</span>
                    <span class="text-4xl font-extrabold text-brand">৭৯০৳</span>
                </div>
                <ul class="text-left space-y-3 mb-6 bg-gray-50 p-4 rounded-xl">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check-circle text-green-600"></i> ১টি ফাইল (পাউডার/সিরাপ)</li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check-circle text-green-600"></i> রক্ত পড়া বন্ধ করে</li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check-circle text-green-600"></i> ফ্রি ডেলিভারি</li>
                </ul>
                <a href="#checkout" class="block w-full py-3 bg-brand hover:bg-brand-dark text-white font-bold rounded-xl shadow-md transition">
                    অর্ডার করুন - ৭৯০ টাকা
                </a>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden border-4 border-brand transform scale-105 relative">
            <div class="absolute top-0 right-0">
                <div class="w-32 h-8 absolute top-4 -right-8">
                    <div class="h-full w-full bg-alert text-white text-center leading-8 font-bold transform rotate-45 text-xs shadow-md">BEST OFFER</div>
                </div>
            </div>
            <div class="bg-brand p-4 text-center">
                <h3 class="text-xl font-bold text-white">২ মাসের স্থায়ী কোর্স</h3>
                <p class="text-white/80 text-sm">পুরানো ও জটিল সমস্যার জন্য সেরা</p>
            </div>
            <div class="p-6 text-center">
                <div class="flex justify-center items-center gap-3 mb-4">
                    <span class="text-gray-400 line-through text-xl">১৫৮০৳</span>
                    <span class="text-5xl font-extrabold text-brand">১১৯০৳</span>
                </div>
                <ul class="text-left space-y-3 mb-6 bg-green-50 p-4 rounded-xl border border-green-200">
                    <li class="flex items-center gap-2 font-bold text-gray-700"><i class="fa-solid fa-check-circle text-brand"></i> ২টি ফাইল (ফুল কোর্স)</li>
                    <li class="flex items-center gap-2 text-gray-700"><i class="fa-solid fa-check-circle text-brand"></i> পেট ক্লিয়ার ও বলি শুকাবে</li>
                    <li class="flex items-center gap-2 text-gray-700"><i class="fa-solid fa-check-circle text-brand"></i> ৪০০ টাকা সাশ্রয়!</li>
                </ul>
                <a href="#checkout" class="pulse-btn block w-full py-4 bg-brand hover:bg-brand-dark text-white font-bold rounded-xl shadow-lg transition">
                    অর্ডার করুন - ১১৯০ টাকা
                </a>
            </div>
        </div>
      </div>
    </div>
  </section>

  <div id="checkout" class="py-16 bg-white">
    <div class="container mx-auto px-4">
      <div class="max-w-3xl mx-auto border-4 border-brand-light rounded-3xl p-2">
        <div class="bg-white rounded-[1.2rem] shadow-xl overflow-hidden">
            <div class="bg-brand-dark p-6 text-center">
                <h2 class="text-2xl font-bold text-white">অর্ডার কনফার্ম করুন</h2>
                <p class="text-brand-light text-sm mt-1">নিচের ফর্মটি পূরণ করুন, আমরাই আপনাকে কল করবো</p>
            </div>
            <div class="p-6 md:p-10">
              <?php
                if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                    require __DIR__ . '/../includes/sections/checkout_section.php';
                } else {
                    echo '<div class="text-center py-10 bg-red-50 rounded-xl border border-red-200"><p class="text-red-500 font-bold">চেকআউট প্রোফাইল লোড হয়নি।</p></div>';
                }
              ?>
            </div>
        </div>
      </div>
    </div>
  </div>

  <footer class="bg-gray-900 text-gray-300 py-6 text-center text-sm">
    <p>Hotline: <span class="font-bold text-white">01783-764675</span></p>
    <p class="mt-2">&copy; <?php echo date('Y'); ?> Khajura Bazar.</p>
  </footer>

  <div id="stickyBar" class="fixed bottom-0 left-0 w-full z-50 md:hidden transition-transform duration-300 translate-y-0">
    <div class="bg-brand-dark text-white p-3 flex items-center justify-between shadow-[0_-5px_20px_rgba(0,0,0,0.2)]">
        <div class="flex flex-col pl-2">
            <span class="text-xs text-brand-light">অফার প্রাইস</span>
            <span class="text-xl font-bold">৭৯০ টাকা</span>
        </div>
        <a href="#checkout" class="bg-offer hover:bg-orange-600 text-white px-8 py-2 rounded-full font-bold shadow-lg animate-pulse">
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