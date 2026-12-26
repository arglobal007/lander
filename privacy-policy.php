<?php
declare(strict_types=1);

/**
 * Privacy Policy Page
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
  <title>প্রাইভেসি পলিসি — <?= htmlspecialchars($store['name']) ?></title>
  <meta name="description" content="<?= htmlspecialchars($store['name']) ?> এর গোপনীয়তা নীতি ও তথ্যের সুরক্ষা নির্দেশিকা।" />
  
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
      <span class="text-rose-600 font-bold">প্রাইভেসি পলিসি</span>
    </nav>
    <h1 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight">গোপনীয়তা ও প্রাইভেসি পলিসি</h1>
    <p class="text-xs text-neutral-500 mt-1">সর্বশেষ আপডেট: ৩০ সেপ্টেম্বর, ২০২৬</p>
  </div>

  <!-- Content Container -->
  <main class="mx-auto max-w-4xl px-4 lg:px-6 py-4">
    <div class="rounded-3xl border border-neutral-200/80 bg-white p-6 sm:p-10 shadow-xs space-y-6 text-sm text-neutral-700 leading-relaxed">
      
      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">১. ভূমিকা</h2>
        <p>
          <strong><?= htmlspecialchars($store['name']) ?></strong> (<?= htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'bebshabd.com') ?>) গ্রাহকদের তথ্যের সর্বোচ্চ সুরক্ষা নিশ্চিত করতে প্রতিশ্রুতিবদ্ধ। আমাদের ওয়েবসাইট ব্যবহারের মাধ্যমে আপনি আমাদের এই প্রাইভেসি পলিসির শর্তাবলীর সাথে সম্মতি প্রকাশ করছেন।
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">২. আমরা কোন তথ্য সংগ্রহ করি?</h2>
        <p>অর্ডার প্রক্রিয়াকরণ ও হোম ডেলিভারি নিশ্চিত করতে আমরা নিচের তথ্যগুলো সংগ্রহ করি:</p>
        <ul class="list-disc list-inside space-y-1 text-neutral-600 pl-2">
          <li>গ্রাহকের নাম ও মোবাইল নম্বর।</li>
          <li>পণ্য ডেলিভারির সম্পূর্ণ ঠিকানা ও জেলা।</li>
          <li>অর্ডারের পণ্য বিবরণী ও ডেলিভারি সংক্রান্ত বিশেষ নোট।</li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">৩. তথ্যের ব্যবহার</h2>
        <p>আপনার প্রদত্ত তথ্য শুধুমাত্র নিম্নোক্ত উদ্দেশ্যে ব্যবহৃত হয়:</p>
        <ul class="list-disc list-inside space-y-1 text-neutral-600 pl-2">
          <li>আপনার অর্ডার নিশ্চিত করা ও কুরিয়ার সার্ভিসের মাধ্যমে ডেলিভারি পৌঁছে দেওয়া।</li>
          <li>অর্ডার সংক্রান্ত আপডেট ও কাস্টমার সার্ভিস সহায়তা প্রদান।</li>
          <li>আমাদের প্ল্যাটফর্মের নিরাপত্তা ও সার্ভিস উন্নয়ন।</li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">৪. তথ্যের নিরাপত্তা ও তৃতীয় পক্ষ</h2>
        <p>
          আমরা আপনার ব্যক্তিগত তথ্য কোনো তৃতীয় পক্ষের কাছে বিক্রি বা অপব্যবহার করি না। শুধুমাত্র ডেলিভারি সম্পন্ন করার জন্য আমাদের অনুমোদিত কুরিয়ার পার্টনারদের (যেমন: Steadfast, Pathao) সাথে প্রয়োজনীয় নাম, ফোন ও ঠিকানা শেয়ার করা হয়।
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">৫. যোগাযোগ</h2>
        <p>
          প্রাইভেসি পলিসি সংক্রান্ত যেকোনো জিজ্ঞাসা বা অনুরোধের জন্য আমাদের হটলাইনে যোগাযোগ করুন: 
          <a href="tel:<?= htmlspecialchars($store['phone']) ?>" class="font-bold text-rose-600 hover:underline"><?= htmlspecialchars($store['phone']) ?></a>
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
