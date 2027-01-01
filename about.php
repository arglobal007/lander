<?php
declare(strict_types=1);

/**
 * About Us page. Linked from the Ayan Shop (tenant 6) footer; other
 * tenants keep their previous footer behaviour and never link here,
 * but the page itself renders their own store info if visited.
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
$aboutTenantId = (int)($store['id'] ?? 0);
$aboutIsAyan = $aboutTenantId === 6;
$aboutIsMayaMoni = $aboutTenantId === 5;
$aboutPhone = trim((string)($store['phone'] ?? ''));
if ($aboutIsAyan && $aboutPhone === '') $aboutPhone = '01763181123';
if ($aboutIsMayaMoni && $aboutPhone === '') $aboutPhone = '01777239330';
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title>আমাদের সম্পর্কে — <?= htmlspecialchars($store['name']) ?></title>
  <meta name="description" content="<?= htmlspecialchars($store['name']) ?> সম্পর্কে জানুন। ক্যাশ অন ডেলিভারি সারা বাংলাদেশে।" />
  <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
  <link rel="alternate icon" href="favicon.ico?v=3.708.0" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
  <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
  <link rel="stylesheet" href="assets/css/storefront.css" />
  <?php if (function_exists('render_tracking_header')) { render_tracking_header(); } ?>
</head>

<body class="bg-neutral-50 text-neutral-900 antialiased selection:bg-rose-500 selection:text-white pb-24 lg:pb-12">

  <?php require_once __DIR__ . '/includes/components/header.php'; ?>

  <div class="mx-auto max-w-4xl px-4 pt-6 pb-2 lg:px-6">
    <nav class="flex items-center gap-1.5 text-xs text-neutral-500 mb-3">
      <a href="/" class="hover:text-rose-600 transition-colors">হোম</a>
      <span>/</span>
      <span class="text-rose-600 font-bold">আমাদের সম্পর্কে</span>
    </nav>
    <h1 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight"><?= htmlspecialchars($store['name']) ?> সম্পর্কে</h1>
  </div>

  <main class="mx-auto max-w-4xl px-4 lg:px-6 pb-10">
    <div class="rounded-2xl border border-neutral-200 bg-white p-5 sm:p-7 space-y-4 text-sm leading-relaxed text-neutral-700">
      <?php if ($aboutIsAyan): ?>
      <p><strong>Ayan Shop</strong> বাচ্চাদের যত্নের পণ্যের অনলাইন শপ। আমাদের প্রধান পণ্য ধুয়ে বারবার ব্যবহারযোগ্য কাপড়ের ডায়াপার (প্যান্ট ও বাটন), নকশী কাঁথা এবং প্রাকৃতিক সরিষার দানা দিয়ে তৈরি সরিষা বালিশ।</p>
      <p>সারা বাংলাদেশে ক্যাশ অন ডেলিভারিতে হোম ডেলিভারি দেওয়া হয় — পণ্য হাতে পেয়ে চেক করে তারপর টাকা পরিশোধ করুন, অগ্রিম টাকা লাগে না। সাধারণত ২–৩ দিনে ডেলিভারি পৌঁছে যায়।</p>
      <ul class="list-disc pl-5 space-y-1">
        <li>ঠিকানা: যশোর সদর, যশোর — ৭৪০০</li>
        <?php if ($aboutPhone !== ''): ?><li>হটলাইন / WhatsApp: <a class="font-bold text-rose-600" href="tel:<?= htmlspecialchars($aboutPhone) ?>"><?= htmlspecialchars($aboutPhone) ?></a></li><?php endif; ?>
        <li>Facebook Page: <a class="font-bold text-rose-600" href="https://www.facebook.com/ayanshops" target="_blank" rel="noopener">facebook.com/ayanshops</a></li>
      </ul>
      <p>অর্ডার, ডেলিভারি বা পণ্য সম্পর্কে যেকোনো প্রশ্নে হটলাইনে কল করুন অথবা Facebook Page-এ মেসেজ দিন। রিটার্ন ও রিফান্ডের নিয়ম <a class="font-bold text-rose-600" href="return-policy.php">রিফান্ড পলিসি</a> পেজে দেওয়া আছে।</p>
      <?php elseif ($aboutIsMayaMoni): ?>
      <p><strong>Maya Moni Shop (মায়ামনি শপ)</strong> বাচ্চাদের যত্নের পণ্যের অনলাইন শপ। আমাদের প্রধান পণ্য ধুয়ে বারবার ব্যবহারযোগ্য কাপড়ের ডায়াপার (প্যান্ট, বাটন ও স্কার্ট), নকশী কাঁথা এবং ওয়াটারপ্রুফ বেডশিট।</p>
      <p>সারা বাংলাদেশে ক্যাশ অন ডেলিভারিতে হোম ডেলিভারি দেওয়া হয় — পণ্য হাতে পেয়ে চেক করে তারপর টাকা পরিশোধ করুন। ডেলিভারি চার্জ: প্যান্ট ডায়াপারে সারা দেশে ফ্রি; অন্য পণ্যে ঢাকায় ৳৬০, ঢাকার বাইরে ৳১০০। সাধারণত ঢাকায় ২৪–৪৮ ঘণ্টা ও ঢাকার বাইরে ২–৩ কর্মদিবসে ডেলিভারি পৌঁছে যায়।</p>
      <ul class="list-disc pl-5 space-y-1">
        <?php if ($aboutPhone !== ''): ?><li>হটলাইন / WhatsApp: <a class="font-bold text-rose-600" href="tel:<?= htmlspecialchars($aboutPhone) ?>"><?= htmlspecialchars($aboutPhone) ?></a></li><?php endif; ?>
        <li>ভুল বা নষ্ট পণ্য পেলে ডেলিভারির ২৪ ঘণ্টার মধ্যে জানালে রিটার্নের ব্যবস্থা করা হয়।</li>
      </ul>
      <p>অর্ডার, ডেলিভারি বা পণ্য সম্পর্কে যেকোনো প্রশ্নে হটলাইনে কল করুন। রিটার্ন ও রিফান্ডের নিয়ম <a class="font-bold text-rose-600" href="return-policy.php">রিটার্ন পলিসি</a> পেজে দেওয়া আছে।</p>
      <?php else: ?>
      <p><strong><?= htmlspecialchars($store['name']) ?></strong> — <?= htmlspecialchars((string)($store['tagline'] ?? '')) ?>। সারা বাংলাদেশে ক্যাশ অন ডেলিভারিতে হোম ডেলিভারি দেওয়া হয়।</p>
      <?php if ($aboutPhone !== ''): ?>
      <p>হটলাইন: <a class="font-bold text-rose-600" href="tel:<?= htmlspecialchars($aboutPhone) ?>"><?= htmlspecialchars($aboutPhone) ?></a></p>
      <?php endif; ?>
      <?php endif; ?>
      <p><a href="shop.php" class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 px-5 py-2 text-xs font-bold text-white hover:bg-rose-700 transition-colors">সকল পণ্য দেখুন →</a></p>
    </div>
  </main>

  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/mobile_nav.php'; ?>
  <?php if (function_exists('render_tracking_footer')) { render_tracking_footer(); } ?>
</body>
</html>
