<?php
declare(strict_types=1);

/**
 * Terms and Conditions Page
 * "কিনতে চাই শপ" (Kintecay Shop)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (file_exists(__DIR__ . '/system/bootstrap.php')) {
        require_once __DIR__ . '/system/bootstrap.php';
    }
} catch (Throwable $e) {}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/tracking/helpers.php';
require_once __DIR__ . '/includes/components/store_data.php';

$store = kintecay_store_info();
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title>শর্তাবলী ও নিয়মাবলী — <?= htmlspecialchars($store['name']) ?></title>
  <meta name="description" content="<?= htmlspecialchars($store['name']) ?> ব্যবহারের নিয়মাবলী ও শর্তসমূহ।" />
  
  <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
  <link rel="alternate icon" href="favicon.ico?v=3.708.0" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
  <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  
  <!-- FAANG-Grade Compiled Static Tailwind CSS -->
  <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
  <link rel="stylesheet" href="assets/css/storefront.css" />

  <?php if (function_exists('render_tracking_header')) { render_tracking_header(); } ?>
</head>

<body class="bg-neutral-50 text-neutral-900 antialiased selection:bg-rose-500 selection:text-white pb-24 lg:pb-12">

  <?php require_once __DIR__ . '/includes/components/header.php'; ?>

  <!-- Breadcrumbs & Heading -->
  <div class="mx-auto max-w-4xl px-4 pt-6 pb-2 lg:px-6">
    <nav class="flex items-center gap-1.5 text-xs text-neutral-500 mb-3">
      <a href="/" class="hover:text-rose-600 transition-colors">হোম</a>
      <span>/</span>
      <span class="text-rose-600 font-bold">শর্তাবলী</span>
    </nav>
    <h1 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight">শর্তাবলী ও নিয়মাবলী (Terms of Service)</h1>
    <p class="text-xs text-neutral-500 mt-1">সর্বশেষ আপডেট: ৩০ সেপ্টেম্বর, ২০২৬</p>
  </div>

  <!-- Content Container -->
  <main class="mx-auto max-w-4xl px-4 lg:px-6 py-4">
    <div class="rounded-3xl border border-neutral-200/80 bg-white p-6 sm:p-10 shadow-xs space-y-6 text-sm text-neutral-700 leading-relaxed">
      
      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">১. সাধারণ শর্তাবলী</h2>
        <p>
          <strong><?= htmlspecialchars($store['name']) ?></strong> এর মাধ্যমে যেকোনো অর্ডার সম্পন্ন করার অর্থ আপনি আমাদের সার্ভিস পলিসি ও নিয়মের সাথে একমত হয়েছেন।
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">২. অর্ডার ও পেমেন্ট</h2>
        <ul class="list-disc list-inside space-y-1 text-neutral-600 pl-2">
          <li>আমাদের সকল পণ্য ক্যাশ অন ডেলিভারিতে (Cash on Delivery) পাওয়া যায়।</li>
          <li>পণ্য ডেলিভারির সময় ডেলিভারি ম্যানের সামনে পণ্য দেখে মূল্য পরিশোধ করার সুবিধা রয়েছে।</li>
          <li>অর্ডারের স্টক শেষ হয়ে গেলে কাস্টমার সাপোর্টের পক্ষ থেকে আপনাকে অবহিত করা হবে।</li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">৩. ডেলিভারি সময়সীমা</h2>
        <p>
          ঢাকার ভেতরে সাধারণ ডেলিভারি ২৪-৪৮ ঘণ্টা এবং ঢাকার বাইরে ২-৩ কর্মদিবসের মধ্যে সম্পন্ন করা হয়। প্রাকৃতিক দুর্যোগ বা রাজনৈতিক কারণে ডেলিভারিতে বিলম্ব হতে পারে।
        </p>
      </section>

      <?php if ((int)($store['id'] ?? 0) === 5): ?>
      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">ডেলিভারি চার্জ (Maya Moni Shop)</h2>
        <ul class="list-disc list-inside space-y-1 text-neutral-600 pl-2">
          <li>প্যান্ট ডায়াপার: সারা বাংলাদেশে ফ্রি ডেলিভারি।</li>
          <li>অন্য সকল পণ্য (ওয়াটারপ্রুফ বেডশিট, বাটন/স্কার্ট ডায়াপার, নকশী কাঁথা): ঢাকার ভিতরে ৳৬০, ঢাকার বাইরে ৳১০০।</li>
          <li>ডেলিভারি সময়: ঢাকার ভিতরে সাধারণত ২৪–৪৮ ঘণ্টা, ঢাকার বাইরে ২–৩ কর্মদিবস।</li>
        </ul>
      </section>
      <?php endif; ?>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">৪. মূল্য ও পণ্যের বিবরণ</h2>
        <p>
          সকল পণ্যের মূল্য ওয়েবসাইটে বাংলাদেশি টাকায় (৳) প্রদর্শিত হয়। আমরা সর্বোচ্চ চেষ্টা করি যেন বিবরণ ও ছবি সবসময় নিখুঁত ও সঠিক থাকে।
        </p>
      </section>

    </div>
  </main>

  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/cart_drawer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/mobile_nav.php'; ?>
  <script src="assets/js/storefront.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/storefront.js') ?: time()) ?>"></script>
  <?php if (function_exists('render_tracking_footer')) { render_tracking_footer(); } ?>
</body>
</html>
