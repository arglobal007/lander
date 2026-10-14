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
    global $assetBase;
    return $assetBase . '/storage/uploads/media/' . $name;
}
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>প্রিমিয়াম বেবি হেড অ্যান্ড নেক সাপোর্ট পিলো | নিশ্চিন্ত ঘুম</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root {
      --brand: #16A34A; --brand-dark: #15803D; --brand-light: #DCFCE7;
      --accent: #F43F5E; --gold: #F59E0B; --dark: #1E293B; --surface: #F8FAFC;
    }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #FFFFFF; color: var(--dark); overflow-x: hidden; }
    .text-brand { color: var(--brand); } .bg-brand { background-color: var(--brand); } .border-brand { border-color: var(--brand); }
    .text-brandDark { color: var(--brand-dark); } .bg-brandDark { background-color: var(--brand-dark); }
    .text-brandLight { color: var(--brand-light); } .bg-brandLight { background-color: var(--brand-light); }
    .bg-brandLight\/50 { background-color: rgba(220, 252, 231, 0.5); }
    .text-accent { color: var(--accent); } .bg-accent { background-color: var(--accent); }
    .text-gold { color: var(--gold); } .text-dark { color: var(--dark); } .bg-dark { background-color: var(--dark); }
    .soft-shadow { box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.05); }
    .btn-cta { background: linear-gradient(135deg, #16A34A 0%, #15803D 100%); box-shadow: 0 10px 25px -5px rgba(22, 163, 74, 0.4); transition: all 0.3s ease; }
    .btn-cta:hover { transform: translateY(-3px); box-shadow: 0 15px 30px -5px rgba(22, 163, 74, 0.5); }
    .image-frame { border-radius: 2rem; box-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.1); border: 4px solid #ffffff; overflow: hidden; background-color: #f8fafc; }
    .section-bg-soft { background-color: #F8FAFC; }
    .section-bg-rose { background-color: #FFF1F2; }
    .check-list li { position: relative; padding-left: 2rem; margin-bottom: 0.75rem; color: #334155; font-weight: 500; }
    .check-list li::before { content: '\f058'; font-family: 'Font Awesome 6 Free'; font-weight: 900; position: absolute; left: 0; top: 2px; color: #16A34A; font-size: 1.2rem; }
  </style>
</head>

<body class="text-dark antialiased">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Alert Bar -->
  <div class="bg-dark text-white text-center py-2.5 px-4 text-xs md:text-sm font-bold z-50 shadow-md">
    <span class="flex items-center justify-center gap-2">
        <i class="fa-solid fa-gift text-gold animate-bounce"></i> ধামাকা অফার: ডেলিভারি চার্জ ঢাকা ৮০৳ | ঢাকার বাইরে ১১০৳!
    </span>
  </div>

  <!-- SECTION 1: HERO -->
  <section class="pt-6 pb-12 bg-white">
      <div class="max-w-3xl mx-auto px-4 sm:px-6">
          <div class="image-frame mb-8 relative">
              <img src="<?php echo img_url('media_20260928_021138_c7602308.jpeg'); ?>" alt="Premium Baby Mustard Seed Pillow" class="w-full h-auto object-cover">
              <div class="absolute top-4 right-4 bg-accent text-white px-4 py-1.5 rounded-full text-sm font-black shadow-lg animate-pulse">
                  ৪৬% ডিসকাউন্ট
              </div>
          </div>

          <div class="text-center mb-8">
              <div class="inline-block bg-brandLight text-brandDark px-4 py-1 rounded-full text-xs font-extrabold mb-4 border border-green-200">
                  <i class="fa-solid fa-leaf"></i> ১০০% প্রাকৃতিক সরিষার দানা
              </div>
              <h1 class="text-3xl md:text-4xl lg:text-5xl font-black text-dark leading-snug mb-4">
                  সোনামণির মাথা চ্যাপ্টা হওয়া রোধে <br/> 
                  <span class="text-brand">প্রাকৃতিক সরিষা দানার পিলো!</span>
              </h1>
              <p class="text-slate-500 text-lg md:text-xl font-medium mb-6">
                  বাচ্চার সুন্দর গোল মাথার শেপ এবং শান্তিতে একটানা ঘুমের জন্য স্পেশাল ডিজাইন করা।
              </p>

              <div class="bg-slate-50 border border-slate-100 rounded-[2rem] p-6 max-w-sm mx-auto mb-8">
                  <p class="text-slate-400 line-through text-lg font-bold mb-1">রেগুলার মূল্য: ১৬৫০৳</p>
                  <div class="text-5xl font-black text-accent mb-2">৮৯০৳</div>
                  <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">ক্যাশ অন ডেলিভারি</p>
              </div>

              <a href="#checkout" class="btn-cta inline-flex items-center justify-center gap-3 w-full sm:w-auto text-white text-xl md:text-2xl font-black px-12 py-5 rounded-full">
                  <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন
              </a>
          </div>
      </div>
  </section>

  <!-- SECTION 2: 2 PHOTOS + DETAILS -->
  <section class="py-16 section-bg-soft border-t border-slate-100">
      <div class="max-w-4xl mx-auto px-4 sm:px-6">
          <div class="grid grid-cols-2 gap-4 md:gap-6 mb-10">
              <div class="image-frame">
                  <img src="<?php echo img_url('media_20260928_021145_6c1c5bc1.jpeg'); ?>" class="w-full h-full object-cover" alt="Detail Image 1">
              </div>
              <div class="image-frame">
                  <img src="<?php echo img_url('media_20260928_021241_cb5ee637.jpeg'); ?>" class="w-full h-full object-cover" alt="Detail Image 2">
              </div>
          </div>

          <div class="bg-white p-8 md:p-10 rounded-[2rem] soft-shadow border border-slate-100">
              <h2 class="text-2xl md:text-3xl font-black text-dark mb-6 text-center">কেন এই পিলোটি আপনার শিশুর জন্য জরুরি?</h2>
              <ul class="check-list text-lg">
                  <li><strong>ফ্ল্যাট হেড সিনড্রোম প্রতিরোধ:</strong> সাধারণ বালিশে বাচ্চার নরম মাথা চ্যাপ্টা হয়ে যেতে পারে। সরিষার দানা মাথার আকার অনুযায়ী এডজাস্ট হয়ে সুন্দর গোল শেপ তৈরি করে।</li>
                  <li><strong>ঘাড় ও মেরুদণ্ডের সুরক্ষা:</strong> এর বিশেষ 'U-Shape' ডিজাইন বাচ্চার ঘাড়কে সঠিক পজিশনে রাখে, যা মেরুদণ্ডের স্বাভাবিক বিকাশে সাহায্য করে।</li>
                  <li><strong>প্রাকৃতিকভাবে ঠান্ডা রাখে:</strong> সরিষার দানার ভেতর দিয়ে বাতাস চলাচল করতে পারে। ফলে বাচ্চার মাথা ঘেমে যায় না।</li>
              </ul>
              
              <div class="mt-8 text-center">
                  <a href="#checkout" class="inline-block border-2 border-brand text-brand hover:bg-brand hover:text-white transition-colors text-lg font-bold px-8 py-3 rounded-full">
                      অর্ডার করতে এখানে ক্লিক করুন
                  </a>
              </div>
          </div>
      </div>
  </section>

  <!-- SECTION 3: 2 PHOTOS + DETAILS -->
  <section class="py-16 section-bg-rose border-t border-rose-100">
      <div class="max-w-4xl mx-auto px-4 sm:px-6">
          <div class="grid grid-cols-2 gap-4 md:gap-6 mb-10">
              <div class="image-frame">
                  <img src="<?php echo img_url('media_20260928_021151_8e956725.jpeg'); ?>" class="w-full h-full object-cover" alt="Detail Image 3">
              </div>
              <div class="image-frame">
                  <img src="<?php echo img_url('media_20260928_021201_3e1e0197.jpeg'); ?>" class="w-full h-full object-cover" alt="Detail Image 4">
              </div>
          </div>

          <div class="bg-white p-8 md:p-10 rounded-[2rem] soft-shadow border border-rose-100 text-center">
              <div class="w-16 h-16 bg-rose-100 text-accent rounded-full flex items-center justify-center text-3xl mx-auto mb-6">
                  <i class="fa-solid fa-shield-halved"></i>
              </div>
              <h2 class="text-2xl md:text-3xl font-black text-dark mb-4">১০০% নিরাপদ ও আরামদায়ক</h2>
              <p class="text-slate-600 text-lg leading-relaxed mb-8">
                  আমরা জানি বাচ্চার ত্বক কতটা সেনসিটিভ। তাই এই বালিশটি তৈরি করা হয়েছে উন্নতমানের পরিষ্কার সরিষার দানা এবং অত্যন্ত নরম, স্কিন-ফ্রেন্ডলি অর্গানিক কটন ফেব্রিক দিয়ে। এতে কোনো ক্ষতিকর কেমিক্যাল নেই, র‍্যাশ বা এলার্জির কোনো ভয় নেই।
              </p>
              
              <a href="#checkout" class="btn-cta inline-flex items-center gap-2 text-white text-lg font-black px-10 py-4 rounded-full">
                  <i class="fa-solid fa-bag-shopping"></i> স্টক ফুরানোর আগেই নিন
              </a>
          </div>
      </div>
  </section>

  <!-- SECTION 4: COLOR VARIANTS & CHECKOUT -->
  <section id="checkout" class="py-16 bg-white border-t border-slate-100 relative">
      <div class="max-w-3xl mx-auto px-4 sm:px-6">
          <div class="image-frame mb-12 max-w-lg mx-auto">
              <img src="<?php echo img_url('media_20260928_021157_8d909c1c.jpeg'); ?>" class="w-full h-auto object-cover" alt="Final Product Look">
          </div>

          <div class="text-center mb-10">
              <h2 class="text-3xl md:text-4xl font-black text-dark mb-3">অর্ডার কনফার্ম করুন</h2>
              <p class="text-slate-500 font-medium">আপনার পছন্দের কালার সিলেক্ট করে নিচের ফর্মটি পূরণ করুন।</p>
          </div>

          <!-- Color Variants Selector Before Form -->
          <div class="bg-slate-50 p-6 rounded-[2rem] mb-10 border border-slate-100 text-center">
              <p class="text-sm font-bold text-slate-600 mb-4">সবগুলো কালার ডিজাইন দেখুন:</p>
              <div class="flex flex-wrap justify-center gap-3">
                  <?php
                  $variants = [
                      'media_20260928_021138_c7602308.jpeg', 'media_20260928_021145_6c1c5bc1.jpeg',
                      'media_20260928_021241_cb5ee637.jpeg', 'media_20260928_021151_8e956725.jpeg',
                      'media_20260928_021201_3e1e0197.jpeg', 'media_20260928_021157_8d909c1c.jpeg'
                  ];
                  foreach ($variants as $var):
                  ?>
                  <div class="w-14 h-14 rounded-full border-2 border-slate-200 overflow-hidden bg-white">
                      <img src="<?php echo htmlspecialchars(img_url($var)); ?>" alt="Color Variant" class="w-full h-full object-cover">
                  </div>
                  <?php endforeach; ?>
              </div>
          </div>
          
          <!-- Checkout Form -->
          <div class="bg-white p-6 md:p-10 rounded-[2rem] soft-shadow border border-slate-100 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-64 h-64 bg-brandLight/50 rounded-full blur-3xl -z-10 transform translate-x-1/2 -translate-y-1/2"></div>
            
            <div class="text-center mb-6">
                <span class="bg-brandLight text-brandDark px-4 py-1 rounded-full text-sm font-bold flex items-center justify-center gap-2 w-max mx-auto border border-green-200">
                    <i class="fa-solid fa-truck-fast"></i> ক্যাশ অন ডেলিভারি
                </span>
            </div>

            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              } else {
                  echo '<div class="text-center p-8 bg-red-50 text-red-600 rounded-xl font-bold border border-red-100">সিস্টেম এরর: চেকআউট প্রোফাইল পাওয়া যায়নি।</div>';
              }
            ?>
          </div>
          
          <div class="mt-12 text-center">
              <p class="text-slate-500 font-bold mb-4 uppercase tracking-widest text-sm">যেকোনো প্রয়োজনে কল করুন</p>
              <a href="tel:01341004204" class="inline-flex items-center gap-3 bg-slate-100 text-dark px-8 py-3 rounded-full text-xl font-black hover:bg-slate-200 transition">
                  <i class="fa-solid fa-phone-volume text-brand"></i> 01341-004204
              </a>
          </div>
      </div>
  </section>

  <!-- Mobile Sticky Bottom Bar -->
  <div class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md border-t border-slate-200 p-3 md:hidden flex items-center justify-between z-[100] shadow-[0_-10px_20px_rgba(0,0,0,0.05)] pb-safe">
      <div class="pl-2">
          <div class="text-2xl font-black text-accent leading-none">৮৯০৳</div>
          <div class="text-[10px] font-bold text-slate-500 mt-1 uppercase tracking-widest">ক্যাশ অন ডেলিভারি</div>
      </div>
      <a href="#checkout" class="btn-cta text-white px-8 py-3 rounded-xl font-black text-sm">
          অর্ডার করুন
      </a>
  </div>

  <footer class="bg-dark text-slate-400 py-12 text-center text-sm mb-16 md:mb-0">
      <div class="container mx-auto px-6">
          <p class="font-medium">© <?= date('Y') ?> Premium Baby Collection - All Rights Reserved.</p>
          <p class="text-xs text-slate-500 mt-2">আপনার সোনামণির হাসিতেই আমাদের আনন্দ।</p>
      </div>
  </footer>
</body>
</html>
<?php ob_end_flush(); ?>