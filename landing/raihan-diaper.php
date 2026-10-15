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
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🎁 ৬ পিস প্রিমিয়াম বেবি প্যান্ট ডায়াপার - কম্বো অফার</title>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} }; tailwind.config = { theme: { extend: { colors: { brand: { DEFAULT: '#29B6F6', light: '#E1F5FE', dark: '#0288D1' }, accent: { orange: '#FF9F1C', green: '#388E3C' }, base: { bg: '#F0F4F8', text: '#37474F' } }, boxShadow: { soft: '0 20px 60px rgba(41, 182, 246, 0.2)' } } } };</script>
  <style>
    #stickyBar.hide { transform: translateY(120%); }
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F0F4F8; color: #37474F; }
    p { font-family: 'Anek Bangla', sans-serif; font-weight: 600; }
    #anek { font-family: 'Anek Bangla', sans-serif; font-weight: 600; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; }
    .reveal.show { opacity: 1; transform: translateY(0); }
  </style>
  
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600&family=Noto+Sans+Bengali:wght@600&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
</head>

<body class="text-base-text overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
  
  <div class="w-full bg-green-600 text-white text-base md:text-lg"><div class="max-w-7xl mx-auto px-4 py-2.5 flex items-center justify-center gap-6"><span class="inline-flex items-center gap-2 font-semibold"><i class="fa-solid fa-truck-fast"></i> ফ্রি হোম ডেলিভারি</span> <span class="hidden md:inline">|</span> <span class="inline-flex items-center gap-2 font-semibold"><i class="fa-solid fa-shield-heart"></i> র‍্যাশ-ফ্রি সুরক্ষা</span></div></div>

  <header class="relative overflow-hidden bg-[#fefcf7]">
    <div class="absolute inset-0 bg-gradient-to-b from-green-50 to-transparent pointer-events-none"></div>
    <section class="relative max-w-7xl mx-auto px-6 lg:px-8 py-20 lg:py-28 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <div class="text-center lg:text-left space-y-6">
        <div class="inline-flex items-center gap-3 bg-yellow-100 px-6 py-3 rounded-full shadow-md border border-yellow-300 animate-pulse">
          <span class="text-yellow-800 text-lg font-semibold">দ্রুত ডেলিভারি পাবেন !✅</span>
        </div>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-gray-900">
          ৬ পিস প্যান্ট ডায়পার · <span class="text-green-600 animate-pulse">কম্বো অফার!</span> 🎁
        </h1>
        <div class="mt-6 space-y-3">
          <p class="text-lg text-gray-600">অগ্রিম একটাকাও দিতে হবে না · ক্যাশ অন ডেলিভারি</p>
          <div class="flex flex-col sm:flex-row items-center sm:items-baseline gap-4">
            <span class="text-4xl sm:text-5xl font-extrabold text-green-600 animate-pulse">৬ পিস মাত্র ৯৫০ টাকা</span>
          </div>
        </div>
        <div class="mt-8 flex flex-col sm:flex-row items-center gap-4 justify-center lg:justify-start"><a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-green-600 text-white text-2xl font-bold px-14 py-5 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300"><i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন</a></div>
      </div>

      <div class="relative flex items-center justify-center">
        <div class="absolute w-full h-full bg-green-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
        <a href="https://khajurabazar.store/storage/uploads/media/media_20260525_033923_4b232392.png" class="block z-10 glightbox" data-gallery="hero-gallery">
          <div class="p-4 bg-white rounded-3xl shadow-xl hover:scale-105 transition-transform duration-300">
            <img src="https://khajurabazar.store/storage/uploads/media/media_20260525_033923_4b232392.png" alt="প্রিমিয়াম বেবি প্যান্ট ডায়াপার" class="w-full max-w-lg mx-auto rounded-2xl cursor-pointer"/>
          </div>
        </a>
      </div>
    </section>
  </header>

  <section class="py-12 bg-base-bg">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-10">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-3">আমাদের প্রোডাক্ট গ্যালারি</h2>
        <p class="text-lg text-gray-600">ছবিতে ট্যাপ করলে বড় হয়ে দেখাবে।</p>
      </div>

      <div class="bg-white p-6 rounded-3xl shadow-xl border border-gray-200">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
          <?php
            $galleryImages = [
              'https://khajurabazar.store/storage/uploads/media/media_20260525_033923_4b232392.png',
              'https://khajurabazar.store/storage/uploads/media/media_20260525_033917_de557ad5.jpg',
              'https://khajurabazar.store/storage/uploads/media/media_20260525_033913_1c88b44b.jpg',
              $assetBase . '/storage/uploads/media/media_20251119_013140_bfeade39.jpg'
            ];
            $idx = 1;
            foreach ($galleryImages as $img): ?>
          <div class="rounded-2xl border border-gray-200 shadow-sm hover:shadow-lg overflow-hidden transform hover:scale-105 transition duration-300 bg-gray-50 flex flex-col">
            <div class="flex items-center justify-center py-2 bg-green-50 border-b border-green-100">
                <span class="text-green-800 font-bold text-sm sm:text-base">ছবি <?php echo $idx; ?></span>
            </div>
            <a href="<?php echo htmlspecialchars($img); ?>" class="glightbox flex-grow flex items-center justify-center p-3" data-gallery="product-gallery">
              <img src="<?php echo htmlspecialchars($img); ?>" alt="Product <?php echo $idx; ?>" class="w-full h-32 sm:h-48 md:h-56 object-contain rounded-xl" />
            </a>
          </div>
          <?php $idx++; endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের থেকে কিনবেন?</h2>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php
          $benefits = [
            '100% রঙ ও কোয়ালিটি গ্যারান্টি', 
            '100% কটন ফ্যাব্রিক্স · কেমিকেল ফ্রি', 
            'সম্পূর্ণ ওয়াটার প্রুফ · পানি লিক করবে না', 
            'অগ্রিম টাকা নয় · ক্যাশ অন ডেলিভারি', 
            'সারা দেশে ফ্রি হোম ডেলিভারি', 
            'অন্যান্য ডায়াপারের মত বারবার কিনতে ঝামেলা নেই'
          ];
          foreach ($benefits as $benefit):
        ?>
        <div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-2xl"><i class="fa-solid fa-circle-check"></i></span>
          <p class="text-gray-900 font-semibold text-lg"><?php echo htmlspecialchars($benefit); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-2xl mx-auto px-6">
      <div class="bg-white rounded-3xl shadow-xl p-10 flex flex-col items-center text-center border-4 border-green-100">
          <div class="inline-block bg-green-100 text-green-800 px-6 py-2 rounded-full font-bold mb-6 text-xl">🔥 স্পেশাল কম্বো অফার</div>
          <h2 class="text-5xl font-extrabold text-gray-900 mb-4">৬ পিস প্যান্ট ডায়পার</h2>
          <p class="text-4xl font-extrabold text-green-600 mb-4">মাত্র ৯৫০ টাকা</p>
          <a href="#checkout" class="w-full bg-green-600 text-white font-bold text-2xl px-10 py-5 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">🛒 এখনই অর্ডার করুন</a>
      </div>
    </div>
  </section>

  <section class="py-16 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef]">
    <div class="max-w-4xl mx-auto px-6 text-center space-y-6">
      <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 leading-snug">
        এখনই অর্ডার করুন – ফ্রি ডেলিভারি পাচ্ছেন!
      </h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto">
        নিচের বাটনে ক্লিক করে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডার সাবমিট করুন।
      </p>

      <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mt-6">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 hover:bg-green-700 text-white text-2xl font-bold px-12 py-4 rounded-full shadow-[0_8px_20px_rgba(16,185,129,0.35)] transition transform hover:scale-105">
          <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
        </a>
        <a href="tel:01836291136" class="inline-flex items-center gap-3 bg-white text-green-700 border-2 border-green-300 text-xl font-semibold px-10 py-4 rounded-full shadow-md hover:bg-green-50 transition">
          <i class="fa-solid fa-phone-volume"></i> 01836-291136
        </a>
      </div>

      <p class="text-sm text-gray-500">
        ক্যাশ অন ডেলিভারি · অগ্রিম লাগবে না · সারা দেশে ফ্রি ডেলিভারি
      </p>
    </div>

    <div id="checkout" class="mt-12">
      <?php
        if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
            require __DIR__ . '/../includes/sections/checkout_section.php';
        } else {
            echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
                    <h2 class="text-2xl font-semibold">Checkout Not Available</h2>
                    <p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p>
                  </div>';
        }
      ?>
    </div>
  </section>

  <div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-7xl mx-auto">
      <div class="w-full bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2.5 rounded-full font-semibold hover:bg-green-700 transition">
          <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার
        </a>
        <a href="tel:01836291136" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-semibold text-gray-800 hover:bg-gray-100 transition">
          <i class="fa-solid fa-phone text-green-600"></i> 01836-291136
        </a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    // Initialize GLightbox for image popup
    const lightbox = GLightbox({ touchNavigation: true, loop: true });

    // Sticky Bar Logic
    const stickyBar = document.getElementById("stickyBar");
    const orderBtn = document.getElementById("orderNowBtn");
    const checkout = document.getElementById("checkout");

    if(orderBtn && checkout && stickyBar) {
        orderBtn.addEventListener("click", function (e) {
            e.preventDefault();
            checkout.scrollIntoView({ behavior: "smooth" });
            setTimeout(() => stickyBar.classList.add("hide"), 600);
        });

        window.addEventListener("scroll", function () {
            const rect = checkout.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                stickyBar.classList.add("hide");
            } else {
                stickyBar.classList.remove("hide");
            }
        });
    }
  </script>
</body>
</html>