<?php
declare(strict_types=1);

/**
 * Public Dedicated Landing Offers & Campaigns Page
 * Strictly multi-tenant isolated: showcases only the active shop's landing pages.
 * Fully compliant with FAANG Rule 3 (< 180 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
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
require_once __DIR__ . '/includes/i18n_helper.php';
require_once __DIR__ . '/includes/components/store_data.php';

$store = kintecay_store_info();
$curThemeColor = $store['theme_color'] ?? '#E11D48';
$storeName = $store['name'] ?? 'Online Shop';

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

$landingPages = [];
try {
    $pdo = baby_katha_db();
    $stmt = $pdo->prepare("SELECT id, filename, title, created_at FROM `landing_pages` WHERE `tenant_id` = ? ORDER BY `id` DESC");
    $stmt->execute([$activeTenantId]);
    $landingPages = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $_) {}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lander_current_lang()) ?>" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title><?= htmlspecialchars($storeName) ?> — স্পেশাল অফার ও ক্যাম্পেইন</title>
  <meta name="description" content="<?= htmlspecialchars($storeName) ?> এর সকল রানিং স্পেশাল অফার ও মেগা ডিসকাউন্ট ল্যান্ডিং পেজ।" />
  
  <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
  <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
  <link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" />
  <style>
    :root { --brand-color: <?= htmlspecialchars($curThemeColor) ?>; }
  </style>
  <script src="assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/i18n.js') ?: time()) ?>"></script>
</head>
<body class="bg-neutral-50 text-neutral-900 antialiased selection:bg-rose-500 selection:text-white">

  <?php require_once __DIR__ . '/includes/components/header.php'; ?>

  <main class="mx-auto max-w-7xl px-4 py-8 lg:px-6 pb-24">
    <!-- Header Hero Banner -->
    <div class="mb-8 rounded-2xl bg-gradient-to-r from-neutral-900 via-neutral-800 to-neutral-900 p-6 sm:p-8 text-white shadow-md relative overflow-hidden">
      <div class="relative z-10 max-w-2xl">
        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider text-white shadow-xs" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
          🔥 স্পেশাল অফার জোন
        </span>
        <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight">
          <?= htmlspecialchars($storeName) ?> — এক্সক্লুসিভ মেগা ডিলস
        </h1>
        <p class="mt-2 text-sm text-neutral-300">
          আমাদের রানিং সেরা সব স্পেশাল ক্যাম্পেইন ও ল্যান্ডিং পেজ অফার নিচে দেওয়া হলো। সরাসরি পেজে গিয়ে দ্রুত ক্যাশ অন ডেলিভারিতে অর্ডার করুন!
        </p>
      </div>
      <div class="absolute -right-10 -bottom-10 h-48 w-48 rounded-full opacity-20 blur-2xl" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;"></div>
    </div>

    <?php if (empty($landingPages)): ?>
      <div class="rounded-2xl border border-dashed border-neutral-300 bg-white p-12 text-center my-6 shadow-xs">
        <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-neutral-100 text-neutral-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
        </div>
        <h3 class="text-lg font-bold text-neutral-900">বর্তমানে কোনো ক্যাম্পেইন লাইভ নেই</h3>
        <p class="text-sm text-neutral-500 mt-1">খুব শীঘ্রই আকর্ষণীয় নতুন ল্যান্ডিং অফার যুক্ত করা হবে।</p>
        <a href="shop.php" class="mt-4 inline-flex items-center gap-2 rounded-full px-5 py-2 text-xs font-bold text-white shadow-sm" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
          <span>সকল শপ প্রোডাক্ট দেখুন</span>
        </a>
      </div>
    <?php else: ?>
      <!-- Grid of Landing Page Offer Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
        <?php foreach ($landingPages as $lp): ?>
          <?php 
            $cleanTitle = trim((string)($lp['title'] ?? 'স্পেশাল অফার'));
            $pageUrl = '/' . ltrim((string)$lp['filename'], '/');
          ?>
          <div class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-neutral-300 hover:shadow-md">
            <div>
              <div class="flex items-center justify-between mb-3">
                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md">
                  <span class="h-1.5 w-1.5 rounded-full bg-rose-500 animate-pulse"></span> লাইভ ডিল
                </span>
                <span class="text-[10px] text-neutral-400 font-medium">
                  <?= htmlspecialchars($storeName) ?>
                </span>
              </div>
              
              <h3 class="text-base font-bold text-neutral-900 line-clamp-2 leading-snug group-hover:text-rose-600 transition-colors">
                <a href="<?= htmlspecialchars($pageUrl) ?>">
                  <?= htmlspecialchars($cleanTitle) ?>
                </a>
              </h3>
              
              <p class="mt-2 text-xs text-neutral-500 line-clamp-2">
                ক্যাশ অন ডেলিভারিতে সারাদেশে দ্রুত হোম ডেলিভারি ও আকর্ষণীয় ডিসকাউন্ট অফার।
              </p>
            </div>

            <div class="mt-5 pt-4 border-t border-neutral-100 flex items-center justify-between gap-2">
              <a href="<?= htmlspecialchars($pageUrl) ?>" class="w-full text-center rounded-xl py-2 px-3 text-xs font-bold text-white shadow-sm transition-transform hover:scale-[1.02] active:scale-[0.98]" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
                অফারটি দেখুন ও অর্ডার করুন →
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/mobile_nav.php'; ?>

  <script src="assets/js/storefront.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/storefront.js') ?: time()) ?>"></script>
</body>
</html>
