<?php
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';
$pdo = baby_katha_db();

$current_page_filename = basename(__FILE__);
$pageTracking = baby_katha_fetch_landing_page($pdo, $current_page_filename);
$pageTrackingOverrides = baby_katha_landing_tracking_overrides($pageTracking);
if ($pageTrackingOverrides !== []) {
    baby_katha_set_tracking_override($pageTrackingOverrides);
}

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
            SELECT p.name, p.price, p.image_url 
            FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ?");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$primaryProductPrice = null;
if (!empty($checkoutProfile['products']) && isset($checkoutProfile['products'][0]['price'])) {
    $primaryProductPrice = (float) $checkoutProfile['products'][0]['price'];
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Landing Page</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>
    body{font-family:'Hind Siliguri',sans-serif}
    .fade-in-up,
    [data-scroll]{
      opacity:0;
      transform:translate3d(0,32px,0);
      transition:transform .9s cubic-bezier(.22,1,.36,1),opacity .9s cubic-bezier(.22,1,.36,1);
      will-change:transform,opacity;
    }
    .fade-in-up.is-visible,
    [data-scroll].is-visible{opacity:1;transform:translate3d(0,0,0)}
    .fade-in-up.is-visible{animation:fadeInUp .9s ease-out .05s both}
    @keyframes fadeInUp{
      from{opacity:0;transform:translate3d(0,24px,0)}
      to{opacity:1;transform:translate3d(0,0,0)}
    }
    [data-scroll="fade-left"]{transform:translate3d(-48px,0,0)}
    [data-scroll="fade-right"]{transform:translate3d(48px,0,0)}
    [data-scroll="fade-up"]{transform:translate3d(0,48px,0)}
    [data-scroll="zoom-in"]{transform:scale(.9);opacity:0}
    [data-scroll="zoom-in"].is-visible{transform:scale(1);opacity:1}
    [data-scroll="blur-in"]{transform:none;filter:blur(12px);opacity:0}
    [data-scroll="blur-in"].is-visible{transform:none;filter:blur(0);opacity:1}
    [data-parallax]{will-change:transform}
    @media (prefers-reduced-motion:reduce){
      .fade-in-up,
      [data-scroll]{opacity:1!important;transform:none!important;transition:none!important;animation:none!important}
      .fade-in-up.is-visible{animation:none!important}
      [data-parallax]{transform:none!important}
    }
    .price-slash{position:relative;display:inline-flex;align-items:center;justify-content:center}
    .price-slash::after{
      content:"";
      position:absolute;
      left:-0.35rem;
      right:-0.35rem;
      height:2px;
      background:linear-gradient(90deg,#f87171,#ec4899);
      transform:rotate(-8deg) scaleX(0);
      transform-origin:left center;
      animation:slashIn .6s cubic-bezier(.4,.12,.2,1) .25s forwards;
    }
    @keyframes slashIn{
      from{transform:rotate(-8deg) scaleX(0)}
      to{transform:rotate(-8deg) scaleX(1)}
    }
    .hero-static{position:relative;display:flex;align-items:center;justify-content:center;min-height:90vh;background-image:url('../assets/images/products/hero-size-phone-version-clean-pastel.png');background-size:cover;background-position:center;overflow:hidden}
    .hero-static::after{
      content:"";
      position:absolute;
      inset:0;
      background:linear-gradient(to top,rgba(15,23,42,0.88) 0%,rgba(15,23,42,0.7) 30%,rgba(15,23,42,0.45) 60%,rgba(15,23,42,0.18) 80%,transparent 100%);
    }
    .hero-static::before{
      content:"";
      position:absolute;
      inset-x:0;
      bottom:-1px;
      height:140px;
      background:linear-gradient(to top,rgba(255,255,255,0.6),rgba(255,255,255,0));
      mix-blend-mode:screen;
      pointer-events:none;
    }
    .sticky-cta{
      position:fixed;
      left:50%;
      right:auto;
      bottom:calc(env(safe-area-inset-bottom,0px) + 12px);
      z-index:60;
      width:min(92%,420px);
      transform:translateX(-50%);
      transition:transform .5s cubic-bezier(.22,1,.36,1),opacity .5s cubic-bezier(.22,1,.36,1);
      opacity:1;
    }
    .sticky-cta.is-hidden{
      opacity:0;
      transform:translate3d(-50%,calc(100% + 28px),0);
      pointer-events:none;
    }
    .sticky-cta__inner{
      margin:0 auto;
      width:100%;
      max-width:1100px;
      display:flex;
      flex-wrap:wrap;
      align-items:center;
      justify-content:space-between;
      gap:0.9rem;
      padding:0.95rem 1.25rem;
      background:rgba(250, 245, 242, 0.92);
      border:1px solid rgba(120,113,108,0.3);
      border-radius:1rem;
      box-shadow:0 25px 55px rgba(15,23,42,0.18);
      backdrop-filter:blur(16px);
    }
    .sticky-cta__details{
      display:flex;
      align-items:center;
      gap:0.75rem;
      flex:1 1 auto;
      min-width:0;
    }
    .sticky-cta__inner .product-image{
      display:flex;
      flex-shrink:0;
    }
    .sticky-cta__inner .product-image img{
      width:56px;
      height:56px;
      border-radius:0.9rem;
      object-fit:cover;
      box-shadow:0 8px 20px rgba(15,23,42,0.2);
    }
    .sticky-cta__copy{
      flex:1 1 auto;
      text-align:left;
      color:#1f2937;
      min-width:0;
    }
    .sticky-cta__title{
      font-size:1rem;
      font-weight:700;
      color:#111827;
    }
    .sticky-cta__pricing{
      margin-top:.35rem;
      display:flex;
      gap:.85rem;
      align-items:baseline;
      justify-content:center;
      font-size:.9rem;
    }
    .sticky-cta__pricing .old{
      color:#6b7280;
    }
    .sticky-cta__pricing .old del{
      opacity:.8;
    }
    .sticky-cta__pricing .new{
      font-size:1.15rem;
      font-weight:700;
      color:#db2777;
    }
    .sticky-cta__cta{
      flex-shrink:0;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:.5rem;
      background:#ec4899;
      color:#fff;
      font-weight:700;
      font-size:.95rem;
      padding:.8rem 1.75rem;
      border-radius:.85rem;
      box-shadow:0 15px 32px rgba(236,72,153,0.35);
      transition:transform .2s ease,box-shadow .2s ease,background .2s ease;
    }
    .sticky-cta__cta:hover{
      background:#db2777;
      transform:translateY(-2px);
      box-shadow:0 20px 45px rgba(236,72,153,0.45);
    }
    .sticky-cta__cta:focus-visible{
      outline:2px solid rgba(236,72,153,0.75);
      outline-offset:2px;
    }
    body.has-sticky-bar{
      padding-bottom:120px;
    }
    @media(min-width:640px){
      .sticky-cta{width:min(92%,680px);bottom:18px}
      .sticky-cta.is-hidden{transform:translate3d(-50%,calc(100% + 32px),0)}
      .sticky-cta__inner{
        padding:1rem 1.75rem;
      }
      .sticky-cta__inner .product-image img{
        width:64px;
        height:64px;
        border-radius:0.95rem;
      }
      .sticky-cta__copy{text-align:left}
      .sticky-cta__pricing{justify-content:flex-start;font-size:1rem}
      .sticky-cta__pricing .new{font-size:1.35rem}
      body.has-sticky-bar{padding-bottom:120px}
    }
    @media(min-width:1024px){
      .sticky-cta__inner{gap:1.5rem}
      .sticky-cta__title{font-size:1.1rem}
    }
    @media(min-width:640px){
      .hero-static{background-image:url('../assets/images/products/hero-size-pc-version-clean-pastel.png')}
    }
  </style>
  <?php baby_katha_render_tracking_head_assets(); ?>
</head>
<body>
<?php baby_katha_render_tracking_body_assets(); ?>

<!--
<section class="relative overflow-hidden bg-sky-50">
  <div class="absolute inset-0">
    <div class="absolute inset-0 bg-[url('../assets/images/products/hero-size-pc-version-clean-pastel.png')] bg-cover bg-center opacity-90"></div>
    <div class="absolute inset-0 bg-gradient-to-br from-sky-900/50 via-indigo-900/30 to-rose-900/45 mix-blend-multiply"></div>
  </div>
  <div class="relative mx-auto flex max-w-6xl flex-col gap-12 px-6 py-20 sm:py-24 md:flex-row md:items-center md:justify-between lg:py-28">
    <div class="max-w-2xl text-white">
      <span class="inline-flex items-center gap-2 rounded-full bg-white/20 px-4 py-1 text-xs font-semibold uppercase tracking-widest text-white/80">
        🩵 নবজাতকের নিরাপদ ঘুম
      </span>
      <h1 class="mt-6 text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">
        নবজাতকের নিরাপদ ঘুমের জন্য ট্রায়াঙ্গুলার স্লোপ স্লিপিং পিলো
      </h1>
      <p class="mt-5 text-base leading-relaxed text-white/85 sm:text-lg">
        শিশুর আরামদায়ক ও নিরাপদ ঘুম নিশ্চিত করতে আমাদের বিশেষভাবে ডিজাইন করা ট্রায়াঙ্গুলার স্লোপ পিলো নিয়ে আসুন।
        নরম সাপোর্ট, সঠিক অ্যাঙ্গেল এবং বেবি-ফ্রেন্ডলি ফ্যাব্রিক শিশুকে দিবে আরামদায়ক, দীর্ঘ এবং নিরাপদ ঘুমের অভিজ্ঞতা।
      </p>
      <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center">
        <a href="#checkout" class="inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-r from-sky-400 via-indigo-500 to-rose-500 px-6 py-3 text-base font-semibold text-white shadow-lg transition duration-200 hover:scale-[1.02] hover:shadow-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0 6 0m-6 0H18.3a1.5 1.5 0 0 0 1.472-1.237l1.2-6.6A1.125 1.125 0 0 0 19.875 5.25H5.106m2.394 9h7.5" />
          </svg>
          এখনই অর্ডার করুন
        </a>
        <p class="text-sm text-white/80 sm:ml-4">
          <span class="font-semibold text-white">১০০% বেবি-সেফ উপকরণ</span> • হাতে ফোনে অর্ডার কনফার্মেশন
        </p>
      </div>
    </div>
    <div class="grid w-full max-w-sm gap-4 rounded-3xl border border-white/10 bg-white/15 p-6 text-white backdrop-blur-md sm:grid-cols-2 sm:gap-6 md:max-w-md">
      <div class="rounded-2xl bg-white/15 p-4 shadow-lg shadow-black/10">
        <p class="text-sm text-white/80">আরামদায়ক সাপোর্ট</p>
        <p class="mt-1 text-2xl font-semibold">৩৬০°</p>
      </div>
      <div class="rounded-2xl bg-white/15 p-4 shadow-lg shadow-black/10">
        <p class="text-sm text-white/80">অ্যান্টি-স্লিপ ডিজাইন</p>
        <p class="mt-1 text-2xl font-semibold">৯৫%</p>
      </div>
      <div class="rounded-2xl bg-white/15 p-4 shadow-lg shadow-black/10 sm:col-span-2">
        <p class="text-sm text-white/80">শিশুর জন্য ফ্রেশ এয়ার সার্কুলেশন</p>
        <p class="mt-1 text-2xl font-semibold">২৪/৭</p>
      </div>
    </div>
  </div>
</section>
-->

<section class="hero-static">
  <div class="pointer-events-none absolute inset-0">
    <div class="absolute left-12 top-32 hidden h-48 w-48 rounded-full bg-emerald-400/30 blur-[120px] md:block" data-parallax="0.12"></div>
    <div class="absolute -right-20 bottom-20 hidden h-64 w-64 rounded-full bg-indigo-500/30 blur-[140px] lg:block" data-parallax="-0.08"></div>
  </div>
  <div class="hero-content relative z-10 mx-auto w-full max-w-6xl px-6 pb-24 pt-32 text-white sm:pb-28 sm:pt-36 lg:pb-32 lg:pt-40">
    <div class="grid items-center gap-12 md:grid-cols-[1.1fr_minmax(0,0.9fr)]">
      <div class="order-2 space-y-8 text-left md:order-1" data-scroll="fade-up">
        <span class="inline-flex items-center gap-3 rounded-full bg-white/15 px-6 py-2 text-xs font-semibold uppercase tracking-[0.35em] text-white/80 shadow-lg shadow-black/10 backdrop-blur">
          নবজাতকের স্লোপ কেয়ার কালেকশন
        </span>
        <h1 class="text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">
          শিশুর নিরাপদ ও গভীর ঘুমের জন্য প্রিমিয়াম ট্রায়াঙ্গুলার স্লোপ পিলো কম্বো
        </h1>
        <p class="text-base leading-relaxed text-white/85 sm:text-lg">
          সঠিক স্লোপ এঙ্গেল, অ্যান্টি-স্লিপ সাপোর্ট আর শ্বাস-প্রশ্বাসবান্ধব ফ্যাব্রিকের কোমল স্পর্শ—সবকিছুই এখন এক কম্বো প্যাকে। বেবি কাথার বিশেষজ্ঞ টিমে ডিজাইন করা এই সল্যুশন আপনার নবজাতকের আরামদায়ক ও নিরাপদ ঘুম নিশ্চিত করে।
        </p>
        <ul class="grid max-w-2xl grid-cols-1 gap-4 sm:grid-cols-2">
          <li class="flex items-start gap-3 rounded-2xl bg-white/12 p-4 shadow-lg shadow-slate-900/10 backdrop-blur">
            <span class="mt-1 flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-400/20 text-emerald-200">
              <i class="fa-solid fa-shield-heart"></i>
            </span>
            <div>
              <p class="text-sm font-semibold text-white">অ্যান্টি-স্লিপ সেফটি গার্ড</p>
              <p class="mt-1 text-xs leading-relaxed text-white/75">ঝুঁকিমুক্ত সুরক্ষা ও আরাম একসাথে নিশ্চিত করে বেবির রাতের ঘুম।</p>
            </div>
          </li>
          <li class="flex items-start gap-3 rounded-2xl bg-white/12 p-4 shadow-lg shadow-slate-900/10 backdrop-blur">
            <span class="mt-1 flex h-9 w-9 items-center justify-center rounded-xl bg-sky-400/20 text-sky-200">
              <i class="fa-solid fa-wind"></i>
            </span>
            <div>
              <p class="text-sm font-semibold text-white">এয়ার-সার্কুলেটেড মেশ কভার</p>
              <p class="mt-1 text-xs leading-relaxed text-white/75">সারা রাত স্নিগ্ধ বাতাস চলাচল করে শিশুর শরীর রাখে ঠাণ্ডা ও স্বস্তিতে।</p>
            </div>
          </li>
          <li class="flex items-start gap-3 rounded-2xl bg-white/12 p-4 shadow-lg shadow-slate-900/10 backdrop-blur">
            <span class="mt-1 flex h-9 w-9 items-center justify-center rounded-xl bg-rose-400/20 text-rose-200">
              <i class="fa-solid fa-feather-pointed"></i>
            </span>
            <div>
              <p class="text-sm font-semibold text-white">অ্যালার্জি-ফ্রি মেমরি ফোম</p>
              <p class="mt-1 text-xs leading-relaxed text-white/75">ত্বক-বান্ধব উপকরণে তৈরি, যা যেকোনো বয়সের নবজাতকের জন্য সেফ।</p>
            </div>
          </li>
          <li class="flex items-start gap-3 rounded-2xl bg-white/12 p-4 shadow-lg shadow-slate-900/10 backdrop-blur">
            <span class="mt-1 flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-400/20 text-indigo-200">
              <i class="fa-solid fa-stethoscope"></i>
            </span>
            <div>
              <p class="text-sm font-semibold text-white">পেডিয়াট্রিশিয়ান টেস্টেড স্ট্রাকচার</p>
              <p class="mt-1 text-xs leading-relaxed text-white/75">১৫° কাস্টম স্লোপ পজিশনিং শিশুর শ্বাস-প্রশ্বাস ও ডাইজেস্টিভ কেয়ার সাপোর্ট দেয়।</p>
            </div>
          </li>
        </ul>
        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
          <a href="#checkout" class="inline-flex items-center justify-center gap-3 rounded-full bg-gradient-to-r from-sky-400 via-indigo-500 to-rose-500 px-8 py-3 text-base font-semibold text-white shadow-xl shadow-indigo-900/30 transition duration-200 hover:scale-[1.03] hover:shadow-2xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-200">
           <i class="fa-solid fa-cart-shopping"></i> অর্ডার করতে চাই
            <i class="fa-solid fa-arrow-right text-sm"></i>
          </a>
          <div class="flex items-center gap-3 rounded-full border border-white/30 bg-white/10 px-5 py-3 text-sm font-medium text-white/85 backdrop-blur">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-emerald-200">
              <i class="fa-solid fa-headset"></i>
            </span>
            <span>২৪/৭ বেবি স্লিপ কেয়ার সাপোর্ট টিম প্রস্তুত</span>
          </div>
        </div>
        <p class="text-sm text-white/75">
          সীমিত স্টক · ক্যাশ অন ডেলিভারি · হাতে ধরে অর্ডার কনফার্মেশন ও ডেলিভারি আপডেট
        </p>
      </div>
      <div class="order-1 relative md:order-2" data-scroll="zoom-in">
        <div class="absolute -top-14 left-1/2 hidden h-40 w-40 -translate-x-1/2 rounded-full bg-emerald-300/30 blur-[120px] sm:block"></div>
        <div class="relative overflow-hidden rounded-[1.25rem] border border-white/10 bg-black/30 p-6 shadow-[0_12px_30px_rgba(0,0,0,0.5)] backdrop-blur-md text-white/90">
<div class="text-center text-[15px] font-bold uppercase tracking-[0.5px] text-white">
  নবজাতকের নিরাপদ ঘুম
</div>

          <div class="mt-6 overflow-hidden rounded-2xl bg-white/15 shadow-inner shadow-black/20">
            <img src="../assets/images/products/product-image-with-baby-squre-clean-pastel.png" alt="ট্রায়াঙ্গুলার স্লোপ পিলো কম্বো" class="h-full w-full object-cover" loading="lazy">
          </div>
          <div class="mt-6 grid gap-4">
            <div class="flex items-start gap-3 rounded-2xl bg-slate-900/40 p-4 shadow-inner shadow-black/30">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-lg text-emerald-200">
                <i class="fa-solid fa-moon"></i>
              </span>
              <div>
                <p class="text-sm font-semibold text-white">সারা রাতের আরামের প্রতিশ্রুতি</p>
                <p class="mt-1 text-xs leading-relaxed text-white/70">অ্যান্টি-স্লিপ বেল্ট ও কনট্যুরড সাপোর্টে নবজাতকের ঘুম থাকে স্থির ও নিশ্চিন্ত।</p>
              </div>
            </div>
            <div class="flex items-center justify-between gap-4 rounded-2xl bg-white/12 p-4 text-sm font-semibold text-white">
              <div>
                <p class="text-xs uppercase tracking-[0.35em] text-white/60">শুরু মাত্র</p>
                <p class="text-2xl font-bold text-emerald-200">
                  <?php if ($primaryProductPrice !== null): ?>
                    ৳<?php echo number_format($primaryProductPrice, 0); ?>
                  <?php else: ?>
                    ৳২,৯৯০
                  <?php endif; ?>
                </p>
              </div>
              <a href="#checkout" class="inline-flex items-center gap-2 rounded-full bg-emerald-500 px-5 py-2 text-sm font-semibold text-slate-900 shadow-lg shadow-emerald-500/50 transition hover:bg-emerald-400">
               <i class="fa-solid fa-cart-shopping"></i> অর্ডার করতে চাই
                <i class="fa-solid fa-arrow-right text-xs"></i>
              </a>
            </div>
          </div>
        </div>
        <div class="absolute -bottom-12 left-1/2 hidden w-[calc(100%-4rem)] -translate-x-1/2 rounded-3xl border border-white/10 bg-white/10 px-6 py-4 text-center text-xs font-medium text-white/70 backdrop-blur sm:block">
          দ্রুত ডেলিভারি · বেবি-সেফ ফ্যাব্রিক · ৭ দিনের আফটার সাপোর্ট
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$productCarouselSlides = [
    [
        'src' => "../assets/images/products/product-image-with-baby-squre-clean-pastel.png",
        'alt' => 'শিশুকে নিয়ে ট্রায়াঙ্গুলার স্লোপ পিলোর ব্যবহার',
        'caption' => 'শিশুর আরামদায়ক ব্যবহার',
    ],
    [
        'src' => "../assets/images/products/product-image-squre1.png",
        'alt' => 'ট্রায়াঙ্গুলার স্লোপ পিলোর প্রথম ডিজাইন',
        'caption' => 'প্রিমিয়াম ফ্যাব্রিক ও স্লোপ ডিজাইন',
    ],
    [
        'src' => "../assets/images/products/product-image-squre2.png",
        'alt' => 'ট্রায়াঙ্গুলার স্লোপ পিলোর দ্বিতীয় ডিজাইন',
        'caption' => 'নিরাপদ এবং সাপোর্টিভ গঠন',
    ],
];
?>
<section class="relative overflow-hidden bg-gradient-to-br from-sky-100 via-white to-rose-100 py-16 sm:py-20">
  <div class="absolute inset-x-0 bottom-0 top-1/3 bg-[radial-gradient(circle_at_bottom,_rgba(79,70,229,0.12),_transparent_70%)] opacity-80 pointer-events-none"></div>
  <div class="relative mx-auto max-w-6xl px-6">
    <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
      <div class="space-y-5">
        <span class="inline-flex items-center gap-2 rounded-full bg-white/80 px-4 py-1 text-xs font-semibold uppercase tracking-[0.3em] text-sky-700 shadow-sm shadow-sky-200">carousel</span>
        <h2 class="text-3xl font-bold text-slate-900 sm:text-4xl">
          বাস্তব ছবিতে ট্রায়াঙ্গুলার স্লোপ পিলোর প্রিমিয়াম লুক
        </h2>
        <p class="text-base leading-relaxed text-slate-600 sm:text-lg">
          পণ্যের বিভিন্ন অ্যাঙ্গেল ও ব্যবহারিক অবস্থান দেখে নিশ্চিত হোন। প্রতিটি শটেই রয়েছে শিশুর নিরাপত্তা এবং আরামদায়কতার নিখুঁত সমন্বয়।
        </p>
        <div class="flex flex-wrap items-center gap-4 text-sm text-slate-500">
          <div class="flex items-center gap-2">
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
            লাইভ শুট থেকে নেওয়া বাস্তব ছবি
          </div>
          <div class="flex items-center gap-2">
            <span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>
            আপ-টু-ডেট ডিজাইন আপডেট
          </div>
        </div>
      </div>
      <div data-carousel class="relative overflow-hidden rounded-[2.5rem] bg-white shadow-2xl shadow-slate-900/15 ring-1 ring-white/80">
        <div class="relative aspect-[4/5] w-full sm:aspect-[3/2]">
          <div class="flex h-full w-full transition-transform duration-500 ease-out" data-carousel-track>
            <?php foreach ($productCarouselSlides as $slide): ?>
              <figure class="relative h-full w-full flex-shrink-0">
                <img src="<?php echo $slide['src']; ?>" alt="<?php echo $slide['alt']; ?>" class="h-full w-full object-cover" loading="lazy">
                <figcaption class="absolute inset-x-6 bottom-6 rounded-2xl bg-white/85 px-4 py-3 text-sm font-medium text-slate-800 shadow-md shadow-slate-900/10 backdrop-blur-lg sm:text-base">
                  <?php echo $slide['caption']; ?>
                </figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="absolute inset-x-0 bottom-0 flex items-center justify-between px-6 pb-6">
          <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow-lg shadow-sky-900/10 ring-1 ring-white transition hover:scale-105 hover:text-sky-600" aria-label="Previous slide" data-carousel-prev>
            <i class="fa-solid fa-arrow-left text-base"></i>
          </button>
          <div class="flex items-center gap-2" data-carousel-dots>
            <?php foreach ($productCarouselSlides as $index => $_): ?>
              <span class="h-2.5 w-8 rounded-full bg-slate-200 transition-[width,background]" data-carousel-dot data-index="<?php echo $index; ?>"></span>
            <?php endforeach; ?>
          </div>
          <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow-lg shadow-sky-900/10 ring-1 ring-white transition hover:scale-105 hover:text-sky-600" aria-label="Next slide" data-carousel-next>
            <i class="fa-solid fa-arrow-right text-base"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-white py-16 sm:py-20">
  <div class="mx-auto flex max-w-6xl flex-col gap-10 px-6 lg:flex-row lg:items-center lg:gap-16 fade-in-up">
  <div class="mx-auto flex max-w-6xl flex-col gap-10 px-6 lg:flex-row lg:items-center lg:gap-16 fade-in-up">
    <div class="w-full lg:w-1/2">
      <div class="relative overflow-hidden rounded-3xl shadow-2xl shadow-sky-900/10 ring-1 ring-sky-100/70">
        <div class="absolute inset-0 bg-gradient-to-br from-sky-500/10 via-rose-400/10 to-indigo-500/10"></div>
        <img src="../assets/images/products/product-image-with-baby-squre-clean-pastel.png" alt="ট্রায়াঙ্গুলার স্লোপ পিলো" class="relative w-full object-cover transition duration-500 ease-out hover:scale-[1.02]" loading="lazy">
      </div>
    </div>
    <div class="w-full lg:w-1/2 space-y-4">
      <span class="inline-flex items-center gap-2 rounded-full bg-sky-100 px-4 py-1 text-xs font-semibold text-sky-700">
        🌙 পণ্য সম্পর্কে
      </span>
      <h2 class="text-3xl font-bold text-slate-900 sm:text-4xl">
        ট্রায়াঙ্গুলার স্লোপ ডিজাইন শিশুকে দেয় স্বস্তির ঘুম
      </h2>
      <p class="text-base leading-relaxed text-slate-600 sm:text-lg">
        পিলোটির বিশেষ ট্রায়াঙ্গুলার স্লোপ শিশুর শারীরিক অবস্থান সঠিক রেখে ঘুমের সময় শ্বাস-প্রশ্বাস সহজ করে। এর ফলে শিশুর বুক ও মাথা সঠিক কোণে থাকে, গ্যাস বা রিফ্লাক্সের ঝুঁকি কমে এবং পুরো রাত জুড়ে আরামদায়ক ঘুম নিশ্চিত হয়।
      </p>
      <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-sky-100 bg-sky-50/60 p-5">
          <h3 class="text-lg font-semibold text-slate-900">সাপোর্টিভ অ্যাঙ্গেল</h3>
          <p class="mt-2 text-sm text-slate-600">মাথা এবং বুকের সুষম ভারসাম্য শিশুকে আরামে শুয়ে থাকতে সাহায্য করে।</p>
        </div>
        <div class="rounded-2xl border border-rose-100 bg-rose-50/60 p-5">
          <h3 class="text-lg font-semibold text-slate-900">সহজ শ্বাস-প্রশ্বাস</h3>
          <p class="mt-2 text-sm text-slate-600">উঁচু স্লোপ অ্যাঙ্গেল শ্বাস-প্রশ্বাস স্বাভাবিক রাখতে সহায়তা করে, বিশেষ করে নবজাতকের জন্য।</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-slate-50 py-16 sm:py-20">
  <div class="mx-auto max-w-6xl px-6">
    <div class="text-center fade-in-up">
      <span class="inline-flex items-center gap-2 rounded-full bg-indigo-100 px-4 py-1 text-xs font-semibold text-indigo-700">
        🧸 কেন ভালো লাগবে
      </span>
      <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">ট্রায়াঙ্গুলার স্লোপ পিলোর মূল বৈশিষ্ট্য</h2>
      <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg">
        শিশুর আরাম, নিরাপত্তা এবং স্টাইল—সব কিছুকে মাথায় রেখে তৈরি করা হয়েছে এই পিলোটি।
      </p>
    </div>
    <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <?php
      $features = [
        ['icon' => 'fa-mountain', 'title' => 'ট্রায়াঙ্গুলার স্লোপ ডিজাইন', 'desc' => 'সঠিক কোণে মাথা ও বুক রাখে, ফলে শ্বাস-প্রশ্বাস সহজ হয়।'],
        ['icon' => 'fa-heart', 'title' => 'আরামদায়ক কুশন ম্যাটেরিয়াল', 'desc' => 'হাইপো-অ্যালার্জিক নরম ফোম শিশুকে দেয় মোলায়েম স্পর্শ।'],
        ['icon' => 'fa-child', 'title' => 'পজিশন ফিক্সড সাপোর্ট', 'desc' => 'শিশুকে সঠিক অবস্থানে ধরে রাখে, অপ্রয়োজনীয় ঝুঁকি কমায়।'],
        ['icon' => 'fa-wind', 'title' => 'অ্যান্টি-রোল ডিজাইন', 'desc' => 'ডাবল সাইড সাপোর্ট শিশুকে গড়িয়ে পড়া থেকে রক্ষা করে।'],
        ['icon' => 'fa-water', 'title' => 'সহজে ধোয়া যায়', 'desc' => 'রিমুভেবল কাভার ধুয়ে রাখা যায়, হাইজিন বজায় থাকে।'],
        ['icon' => 'fa-star', 'title' => 'কিউট ও আকর্ষণীয় লুক', 'desc' => 'সফট কালার ও প্যাটার্ন শিশুর রুমে এনে দেয় প্রিমিয়াম লুক।'],
      ];
      foreach ($features as $index => $feature): ?>
        <div class="group rounded-3xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-900/5 transition duration-200 hover:-translate-y-1 hover:shadow-xl fade-in-up" data-scroll="<?php echo $index % 2 === 0 ? 'fade-up' : 'fade-right'; ?>">
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-100 via-sky-100 to-rose-100 text-indigo-600 shadow-inner">
            <i class="fa-solid <?php echo $feature['icon']; ?> text-xl"></i>
          </div>
          <h3 class="mt-6 text-lg font-semibold text-slate-900"><?php echo $feature['title']; ?></h3>
          <p class="mt-2 text-sm leading-relaxed text-slate-600"><?php echo $feature['desc']; ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="bg-gradient-to-b from-sky-50 via-white to-rose-50 py-16 sm:py-20">
  <div class="mx-auto max-w-6xl px-6">
    <div class="text-center fade-in-up">
      <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-4 py-1 text-xs font-semibold text-emerald-700">
        💚 শিশুর উপকারিতা
      </span>
      <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">শিশুর ঘুমে নিশ্চিত নিরাপত্তা ও আরাম</h2>
      <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg">
        প্রতিটি সুবিধা শিশুর নিঃশ্বাস, ঘুম ও স্বাস্থ্যের প্রতিটি মুহূর্তকে আরও নিরাপদ করে তুলতে সাহায্য করে।
      </p>
    </div>
    <div class="mt-12 grid gap-6 sm:grid-cols-2">
      <?php
      $benefits = [
        'শ্বাস-প্রশ্বাসে কোনো বাধা নেই',
        'মাথা ও ঘাড়ের সঠিক গঠন বজায় রাখে',
        'আরামদায়ক ঘুম নিশ্চিত করে',
        'দুর্ঘটনাজনিত শ্বাসরোধের ঝুঁকি কমায়',
      ];
      foreach ($benefits as $index => $benefit): ?>
        <article class="group flex items-center gap-4 rounded-3xl bg-white/80 p-6 shadow-lg shadow-slate-900/5 ring-1 ring-emerald-100 transition duration-200 hover:-translate-y-1 hover:shadow-xl hover:ring-emerald-200 fade-in-up" data-scroll="<?php echo $index % 2 === 0 ? 'fade-left' : 'fade-right'; ?>">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-200 via-green-200 to-sky-200 text-emerald-700 shadow-inner shadow-emerald-500/20">
            <i class="fa-solid fa-check text-xl"></i>
          </span>
          <div>
            <h3 class="text-lg font-semibold text-slate-900"><?php echo $benefit; ?></h3>
            <p class="mt-1 text-sm text-slate-600">নবজাতকের ঘুমের স্বাস্থ্য রক্ষা করতে বিশেষ সহায়ক।</p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="bg-white py-16 sm:py-20">
  <div class="mx-auto max-w-6xl px-6">
    <div class="text-center fade-in-up">
      <span class="inline-flex items-center gap-2 rounded-full bg-sky-100 px-4 py-1 text-xs font-semibold text-sky-700">
        🪶 ব্যবহার বিধি
      </span>
      <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">সহজ ৩ ধাপে শিশুর আরামদায়ক ব্যবহার</h2>
      <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg">
        কয়েকটি সহজ ধাপ অনুসরণ করলেই শিশুর জন্য নিরাপদ ও পরিচ্ছন্ন ব্যবহারের নিশ্চয়তা পাওয়া যাবে।
      </p>
    </div>
    <div class="mt-12 grid gap-6 sm:grid-cols-3">
      <?php
      $steps = [
        [
          'number' => 'স্টেপ ০১',
          'title' => 'পিলোটি সমতল স্থানে রাখুন',
          'desc' => 'বেড বা মাটিতে সমান জায়গায় রেখে সঠিকভাবে সাজিয়ে প্রস্তুত করুন।',
          'image' => "../assets/images/products/product-image-with-baby-squre-clean-pastel.png",
          'alt' => 'সমতল স্থানে ট্রায়াঙ্গুলার স্লোপ পিলো সাজিয়ে রাখা হয়েছে',
        ],
        [
          'number' => 'স্টেপ ০২',
          'title' => 'শিশুকে সাপোর্ট দিয়ে শুইয়ে দিন',
          'desc' => 'শিশুর মাথা ও বুককে পিলোর উপর রেখে সঠিক সাপোর্ট নিশ্চিত করুন।',
          'image' => "../assets/images/products/product-image-squre1.png",
          'alt' => 'শিশুর জন্য সাপোর্টিভ অ্যাঙ্গেলে পিলো ব্যবহার করা হচ্ছে',
        ],
        [
          'number' => 'স্টেপ ০৩',
          'title' => 'ব্যবহারের পর পরিষ্কার করুন',
          'desc' => 'সাবান ও পানি দিয়ে কাভার ধুয়ে নিন এবং ভালোভাবে শুকিয়ে আবার ব্যবহার করুন।',
          'image' => "../assets/images/products/product-image-squre2.png",
          'alt' => 'ধোয়া ও পরিষ্কার অবস্থায় পিলোর কাভার প্রস্তুত করা হয়েছে',
        ],
      ];
      foreach ($steps as $index => $step): ?>
        <div class="group flex flex-col gap-4 rounded-[2.2rem] bg-slate-50/85 p-6 shadow-lg shadow-slate-900/5 ring-1 ring-slate-100 transition duration-200 hover:-translate-y-1 hover:bg-white hover:shadow-xl fade-in-up" data-scroll="<?php echo ['fade-left', 'fade-up', 'fade-right'][$index % 3]; ?>">
          <figure class="relative overflow-hidden rounded-[1.8rem] bg-white">
            <img src="<?php echo $step['image']; ?>" alt="<?php echo $step['alt']; ?>" class="h-48 w-full object-cover transition duration-300 ease-out group-hover:scale-[1.03]" loading="lazy">
            <span class="absolute left-5 top-5 inline-flex items-center justify-center rounded-full bg-white/90 px-4 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-slate-900 shadow-md shadow-slate-900/10">
              <?php echo $step['number']; ?>
            </span>
          </figure>
          <div class="space-y-2">
            <h3 class="text-lg font-semibold text-slate-900"><?php echo $step['title']; ?></h3>
            <p class="text-sm leading-relaxed text-slate-600"><?php echo $step['desc']; ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="relative overflow-hidden bg-gradient-to-br from-rose-100 via-sky-100 to-indigo-100 py-16 sm:py-20">
  <div class="absolute inset-0 opacity-30">
    <div class="h-full w-full bg-[radial-gradient(circle_at_top,_rgba(255,255,255,0.65),_transparent_70%)]"></div>
  </div>
  <div class="relative mx-auto max-w-5xl px-6">
    <div class="fade-in-up overflow-hidden rounded-[2.5rem] bg-white/95 shadow-2xl shadow-rose-200/40 ring-1 ring-white/60">
      <div class="grid gap-10 lg:grid-cols-[1.1fr_0.9fr]">
        <div class="space-y-6 p-8 sm:p-10 lg:p-12">
          <span class="inline-flex items-center gap-2 rounded-full bg-rose-100 px-4 py-1 text-xs font-semibold uppercase tracking-[0.3em] text-rose-600">
            limited offer
          </span>
          <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-6">
            <div class="overflow-hidden rounded-3xl border border-rose-100/80 bg-rose-50/60 p-3 shadow-inner shadow-rose-200/60">
              <img src="../assets/images/products/product-image-with-baby-squre-clean-pastel.png" alt="ট্রায়াঙ্গুলার স্লোপ পিলো ব্যবহার করছেন মা ও শিশু" class="h-28 w-28 rounded-2xl object-cover sm:h-32 sm:w-32" loading="lazy">
            </div>
            <div>
              <h2 class="text-3xl font-bold text-slate-900 sm:text-4xl">
                নবজাতকের ট্রায়াঙ্গুলার স্লোপ পিলো এখন বিশেষ ডিসকাউন্টে
              </h2>
              <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg">
                শিশুর নিরাপদ ও আরামদায়ক ঘুমের জন্য তৈরি এই স্লোপ পিলোতে রয়েছে হাইপো-অ্যালার্জিক ফোম, অ্যান্টি-স্লিপ ডিজাইন এবং শ্বাস-প্রশ্বাস সহজ রাখার স্মার্ট কাঠামো।
              </p>
            </div>
          </div>
          <ul class="space-y-4 text-slate-600 sm:text-base">
            <li class="flex items-start gap-3">
              <span class="inline-flex h-8 w-8 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 shadow-inner"><i class="fa-solid fa-shield-heart text-sm"></i></span>
              <span>শিশুর শরীরের ওজন অনুযায়ী সাপোর্ট দেয় এবং সঠিক অ্যাঙ্গেল বজায় রাখে।</span>
            </li>
            <li class="flex items-start gap-3">
              <span class="inline-flex h-8 w-8 items-center justify-center rounded-2xl bg-sky-100 text-sky-600 shadow-inner"><i class="fa-solid fa-face-smile text-sm"></i></span>
              <span>নরম, শ্বাস-প্রশ্বাসবান্ধব ফ্যাব্রিক দীর্ঘ সময় আরাম নিশ্চিত করে।</span>
            </li>
            <li class="flex items-start gap-3">
              <span class="inline-flex h-8 w-8 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 shadow-inner"><i class="fa-solid fa-pump-medical text-sm"></i></span>
              <span>রিফ্লাক্স, কাশি বা শ্বাসকষ্টের ঝুঁকি কমাতে বিশেষজ্ঞদের পরামর্শক্রমে তৈরি।</span>
            </li>
          </ul>
        </div>
        <div class="relative isolate flex flex-col gap-6 rounded-[2.5rem] bg-gradient-to-br from-indigo-500 via-sky-500 to-emerald-500 p-8 sm:p-10 text-white">
          <div class="absolute -top-24 right-8 h-44 w-44 rounded-full bg-white/20 blur-3xl lg:block"></div>
          <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.35em] text-white/70">আজকের ডিল</p>
            <div class="flex items-baseline gap-3">
              <span class="text-sm text-white/75">পূর্বমূল্য</span>
              <span class="price-slash text-2xl font-semibold text-white/80">১,৮৯০ টাকা</span>
            </div>
            <div class="text-4xl font-black text-white sm:text-5xl">
              অফার মূল্য: <span class="text-emerald-200">৭৯০ টাকা</span>
            </div>
            <p class="text-sm leading-relaxed text-white/80">
              অফারটি স্টক ফুরানো পর্যন্ত কার্যকর। আজ অর্ডার করলেই রাজধানীতে ২৪ ঘণ্টার মধ্যে প্রিমিয়াম ডেলিভারি।
            </p>
          </div>
          <div class="rounded-3xl bg-white/15 p-4 text-sm leading-relaxed text-white/85 ring-1 ring-white/20">
            <div class="flex items-center gap-3 font-semibold">
              <i class="fa-solid fa-phone-volume text-lg"></i>
              হাতে কল করে অর্ডার কনফার্ম করা হবে।
            </div>
            <p class="mt-2 text-xs text-white/75">গ্রাহকের সুবিধামতো সময়ে ডেলিভারি ও ক্যাশ অন ডেলিভারি সুবিধা থাকছে।</p>
          </div>
          <div class="flex flex-col gap-3">
            <a href="#checkout" class="inline-flex items-center justify-center gap-3 rounded-full bg-white px-6 py-3 text-base font-semibold text-slate-900 shadow-lg shadow-slate-900/20 transition duration-200 hover:scale-[1.04] hover:shadow-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
              এখনই অর্ডার করুন
              <i class="fa-solid fa-arrow-right text-sm"></i>
            </a>
            <p class="text-xs text-white/70">প্রতিদিন সীমিত পরিমাণ অর্ডার গ্রহণ করা হয়। সুযোগ হাতছাড়া করবেন না!</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-slate-50 py-16 sm:py-20">
  <div class="mx-auto max-w-6xl px-6">
    <div class="text-center fade-in-up">
      <span class="inline-flex items-center gap-2 rounded-full bg-indigo-100 px-4 py-1 text-xs font-semibold text-indigo-700">
        🚚 কেন আমাদের বেছে নেবেন
      </span>
      <h2 class="mt-4 text-3xl font-bold text-slate-900 sm:text-4xl">বিশ্বাসযোগ্য সেবা ও প্রিমিয়াম অভিজ্ঞতা</h2>
      <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg">
        মান, সেবা ও সুবিধার সেরা সমন্বয় পেতে আমাদের সঙ্গেই থাকুন।
      </p>
    </div>
    <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
      <?php
      $reasons = [
        ['icon' => 'fa-star', 'title' => 'প্রিমিয়াম কোয়ালিটি', 'desc' => 'উচ্চমানের উপকরণে তৈরি, শিশুর নিরাপত্তা সবার আগে।'],
        ['icon' => 'fa-smile', 'title' => 'গ্রাহক সন্তুষ্টি', 'desc' => 'আমাদের গ্রাহকেরা প্রতিবারই সন্তুষ্ট অভিজ্ঞতা নিয়ে যাচ্ছেন।'],
        ['icon' => 'fa-truck', 'title' => 'দ্রুত শিপিং', 'desc' => 'দেশব্যাপী নিরাপদ ও দ্রুত ডেলিভারি সুবিধা।'],
        ['icon' => 'fa-hand-holding-box', 'title' => 'ক্যাশ অন ডেলিভারি', 'desc' => 'হাতে পণ্য পেয়ে পেমেন্ট করার নির্ভরযোগ্য সুযোগ।'],
      ];
      foreach ($reasons as $index => $reason): ?>
        <div class="group rounded-3xl bg-white p-6 text-center shadow-lg shadow-slate-900/5 ring-1 ring-slate-100 transition duration-200 hover:-translate-y-1 hover:scale-[1.02] hover:shadow-xl fade-in-up" data-scroll="<?php echo ['fade-up', 'fade-right', 'fade-up', 'fade-left'][$index % 4]; ?>">
          <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-100 via-sky-100 to-emerald-100 text-indigo-600 shadow-inner">
            <i class="fa-solid <?php echo $reason['icon']; ?> text-2xl"></i>
          </div>
          <h3 class="mt-6 text-lg font-semibold text-slate-900"><?php echo $reason['title']; ?></h3>
          <p class="mt-2 text-sm leading-relaxed text-slate-600"><?php echo $reason['desc']; ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<div class="sticky-cta" data-sticky-bar>
  <div class="sticky-cta__inner">
    <div class="sticky-cta__details">
      <div class="product-image">
        <img src="../assets/images/products/product-image-with-baby-squre-clean-pastel.png" alt="কমফোর্ট বেবি পিলো" loading="lazy">
      </div>
      <div class="sticky-cta__copy">
        <p class="sticky-cta__title">কমফোর্ট বেবি পিলো</p>
        <div class="sticky-cta__pricing">
          <p class="old">পূর্বমূল্য: <del>৳১,৮৯০</del></p>
          <p class="new">অফার মূল্য: ৳৭৯০</p>
        </div>
      </div>
    </div>
    <a href="#checkout" class="sticky-cta__cta">
      কার্টে যোগ করুন
      <i class="fa-solid fa-arrow-right text-sm"></i>
    </a>
  </div>
</div>

<section id="checkout" data-scroll="fade-up">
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
</section>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
    var track = carousel.querySelector('[data-carousel-track]');
    if (!track) {
      return;
    }
    var slides = Array.prototype.slice.call(track.children);
    if (slides.length === 0) {
      return;
    }

    var dots = carousel.querySelectorAll('[data-carousel-dot]');
    var prevBtn = carousel.querySelector('[data-carousel-prev]');
    var nextBtn = carousel.querySelector('[data-carousel-next]');
    var activeIndex = 0;
    var autoplayDelay = 6000;
    var timerId = null;

    function update(active) {
      activeIndex = (active + slides.length) % slides.length;
      track.style.transform = 'translateX(-' + activeIndex * 100 + '%)';
      dots.forEach(function (dot, idx) {
        dot.classList.toggle('bg-sky-500', idx === activeIndex);
        dot.classList.toggle('w-10', idx === activeIndex);
        dot.classList.toggle('bg-slate-200', idx !== activeIndex);
        dot.classList.toggle('w-8', idx !== activeIndex);
      });
    }

    function next() {
      update(activeIndex + 1);
    }

    function prev() {
      update(activeIndex - 1);
    }

    function restartAutoplay() {
      if (timerId) {
        clearInterval(timerId);
      }
      timerId = setInterval(next, autoplayDelay);
    }

    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var idx = parseInt(dot.getAttribute('data-index'), 10);
        if (!isNaN(idx)) {
          update(idx);
          restartAutoplay();
        }
      });
    });

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        prev();
        restartAutoplay();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        next();
        restartAutoplay();
      });
    }

    carousel.addEventListener('mouseenter', function () {
      if (timerId) {
        clearInterval(timerId);
        timerId = null;
      }
    });

    carousel.addEventListener('mouseleave', function () {
      restartAutoplay();
    });

    update(0);
    restartAutoplay();
  });

  var prefersReducedMotion = typeof window.matchMedia === 'function' ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  var reduceMotion = prefersReducedMotion ? prefersReducedMotion.matches : false;

  var animatedElements = document.querySelectorAll('[data-scroll], .fade-in-up');
  if (animatedElements.length) {
    if ('IntersectionObserver' in window && !reduceMotion) {
      var revealObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -10% 0px', threshold: 0.2 });

      animatedElements.forEach(function (el) {
        revealObserver.observe(el);
      });
    } else {
      animatedElements.forEach(function (el) {
        el.classList.add('is-visible');
      });
    }

    if (prefersReducedMotion && typeof prefersReducedMotion.addEventListener === 'function') {
      prefersReducedMotion.addEventListener('change', function (event) {
        reduceMotion = event.matches;
        if (event.matches) {
          animatedElements.forEach(function (el) {
            el.classList.add('is-visible');
          });
        }
      });
    }
  }

  var parallaxNodes = document.querySelectorAll('[data-parallax]');
  if (parallaxNodes.length) {
    var parallaxEnabled = false;
    var rafId = null;

    var updateParallax = function () {
      rafId = null;
      var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
      parallaxNodes.forEach(function (node) {
        var speed = parseFloat(node.getAttribute('data-parallax'));
        if (isNaN(speed)) {
          speed = 0.12;
        }
        node.style.transform = 'translate3d(0,' + scrollTop * speed + 'px,0)';
      });
    };

    var queueParallax = function () {
      if (rafId !== null) {
        return;
      }
      rafId = window.requestAnimationFrame(updateParallax);
    };

    var enableParallax = function () {
      if (parallaxEnabled) {
        return;
      }
      updateParallax();
      window.addEventListener('scroll', queueParallax);
      window.addEventListener('resize', queueParallax);
      parallaxEnabled = true;
    };

    var disableParallax = function () {
      if (!parallaxEnabled) {
        return;
      }
      window.removeEventListener('scroll', queueParallax);
      window.removeEventListener('resize', queueParallax);
      if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
        rafId = null;
      }
      parallaxNodes.forEach(function (node) {
        node.style.transform = '';
      });
      parallaxEnabled = false;
    };

    if (!reduceMotion) {
      enableParallax();
    } else {
      disableParallax();
    }

    if (prefersReducedMotion && typeof prefersReducedMotion.addEventListener === 'function') {
      prefersReducedMotion.addEventListener('change', function (event) {
        reduceMotion = event.matches;
        if (event.matches) {
          disableParallax();
        } else {
          enableParallax();
        }
      });
    }
  }

  var stickyBar = document.querySelector('[data-sticky-bar]');
  if (stickyBar) {
    document.body.classList.add('has-sticky-bar');
    var checkoutSection = document.querySelector('#checkout');
    var stickyVisible = true;

    var showSticky = function () {
      if (!stickyVisible) {
        stickyBar.classList.remove('is-hidden');
        stickyVisible = true;
      }
    };

    var hideSticky = function () {
      if (stickyVisible) {
        stickyBar.classList.add('is-hidden');
        stickyVisible = false;
      }
    };

    var evaluateStickyFallback = function () {
      if (!checkoutSection) {
        return;
      }
      var checkoutTop = checkoutSection.getBoundingClientRect().top;
      if (checkoutTop <= window.innerHeight * 0.65) {
        hideSticky();
      } else {
        showSticky();
      }
    };

    if (checkoutSection) {
      if ('IntersectionObserver' in window) {
        var checkoutObserver = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              hideSticky();
            } else {
              showSticky();
            }
          });
        }, { rootMargin: '0px 0px -25% 0px', threshold: 0.15 });
        checkoutObserver.observe(checkoutSection);
      } else {
        window.addEventListener('scroll', evaluateStickyFallback, { passive: true });
        window.addEventListener('resize', evaluateStickyFallback);
        evaluateStickyFallback();
      }
    }
  }
});
</script>
</body>
</html>


