<?php
declare(strict_types=1);

/**
 * Return and Refund Policy Page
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
  <title>রিটার্ন ও রিফান্ড পলিসি — <?= htmlspecialchars($store['name']) ?></title>
  <meta name="description" content="<?= htmlspecialchars($store['name']) ?> এর ৭ দিনের সহজ রিটার্ন ও এক্সচেঞ্জ পলিসি।" />
  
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
      <span class="text-rose-600 font-bold">রিটার্ন পলিসি</span>
    </nav>
    <h1 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight">রিটার্ন ও রিফান্ড পলিসি</h1>
    <p class="text-xs text-neutral-500 mt-1">সর্বশেষ আপডেট: ৩০ সেপ্টেম্বর, ২০২৬</p>
  </div>

  <!-- Content Container -->
  <main class="mx-auto max-w-4xl px-4 lg:px-6 py-4">
    <div class="rounded-3xl border border-neutral-200/80 bg-white p-6 sm:p-10 shadow-xs space-y-6 text-sm text-neutral-700 leading-relaxed">
      
      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">১. ৭ দিনের সহজ রিটার্ন পলিসি</h2>
        <p>
          গ্রাহক সন্তুষ্টিই আমাদের প্রধান অগ্রাধিকার। আপনি পণ্যটি রিসিভ করার পর ৭ দিনের মধ্যে যেকোনো ত্রুটি বা অমিল থাকলে বিনা দ্বিধায় রিটার্ন অথবা এক্সচেঞ্জ করতে পারবেন।
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">২. রিটার্ন করার নিয়মাবলী</h2>
        <ul class="list-disc list-inside space-y-1 text-neutral-600 pl-2">
          <li>ডেলিভারির সময় কোনো পণ্য ভাঙা, ছেঁড়া বা ক্ষতিগ্রস্থ পাওয়া গেলে সাথে সাথে ডেলিভারিম্যানকে জানান।</li>
          <li>পণ্যটি অব্যবহৃত এবং মূল প্যাকেজিং সহ থাকতে হবে।</li>
          <li>আমাদের কাস্টমার কেয়ারে কল করে অথবা হোয়াটসঅ্যাপে পণ্যের ছবি পাঠিয়ে রিটার্ন রিকোয়েস্ট করুন।</li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">৩. রিফান্ড প্রসেস</h2>
        <p>
          রিটার্ন করা পণ্যটি আমাদের ঠিকানায় পৌঁছানোর এবং যাচাই করার ২৪ থেকে ৪৮ ঘণ্টার মধ্যে আপনার বিকাশ, নগদ বা ব্যাংক একাউন্টে রিফান্ডের টাকা প্রদান করা হবে।
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-base font-extrabold text-neutral-900">৪. হেল্পলাইন ও সাপোর্ট</h2>
        <p>
          রিটার্ন বা যেকোনো সহায়তার জন্য সরাসরি কল করুন আমাদের হটলাইনে: 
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
