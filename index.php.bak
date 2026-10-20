<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/tracking/helpers.php';

function baby_katha_asset(string $relativePath): string
{
    $cleanPath = ltrim($relativePath, '/');
    return BASE_URL . '/' . $cleanPath;
}

$heroGallery = [
    [
        'path' => 'assets/images/products/product-image-with-baby-squre-clean-pastel.png',
        'alt'  => 'মা ও শিশুর আদুরে কাথা',
    ],
    [
        'path' => 'assets/images/products/product-image-squre1.png',
        'alt'  => 'ফোল্ড করা নরম কাথা',
    ],
    [
        'path' => 'assets/images/products/product-image-squre2.png',
        'alt'  => 'রঙিন প্যাটার্ন',
    ],
    [
        'path' => 'assets/images/products/hero-size-phone-version-clean-pastel.png',
        'alt'  => 'প্যাস্টেল কাথা ডিসপ্লে',
    ],
];

$storyGallery = [
    [
        'path' => 'assets/images/products/hero-size-pc-version-clean-pastel.png',
        'alt'  => 'স্টিচ ম্যাপ',
    ],
    [
        'path' => 'assets/images/products/product-image-squre1.png',
        'alt'  => 'কারিগরের কাজ',
    ],
    [
        'path' => 'assets/images/products/product-image-squre2.png',
        'alt'  => 'প্যাকেজিং',
    ],
];

$collectionCards = [
    [
        'title' => 'মিনিমাল লতা',
        'desc'  => 'দুই স্তরের লাইটওয়েট কাথা, গ্রীষ্মে শিশুর দেহে বায়ু চলাচল ধরে রাখে।',
        'meta'  => 'ডেলিভারি ৫-৭ দিন',
        'image' => 'assets/images/products/product-image-squre2.png',
    ],
    [
        'title' => 'রংধনু স্বপ্ন',
        'desc'  => 'অর্গানিক ডাই ও নরম কটন ব্যাটিং—গিফট হিসেবে পারফেক্ট।',
        'meta'  => 'সাইজ ৯০×১০০ সেমি',
        'image' => 'assets/images/products/product-image-with-baby-squre-clean-pastel.png',
    ],
    [
        'title' => 'টাররাসো প্যাস্টেল',
        'desc'  => 'ত্রিভুজ প্যাটার্ন ও ডুয়াল-সাইড স্টিচিং শিশুকে আরাম দেয়।',
        'meta'  => 'হাইপো-অ্যালার্জেনিক',
        'image' => 'assets/images/products/product-image-squre1.png',
    ],
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth font-sans">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="বাংলাদেশি ঐতিহ্যের ছোঁয়ায় বেবি নকশিকাথা—নরম কাপড়, টেকসই সেলাই, আধুনিক যত্ন।">
    <title>বেবি নকশিকাথা ল্যান্ডার</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Hind Siliguri"', '"Noto Sans Bengali"', 'ui-sans-serif', 'system-ui']
                    },
                    colors: {
                        brand: '#a21c26',
                        brandDark: '#6b0d16',
                        herbal: '#166534',
                        leaf: '#15803d',
                        golden: '#c88d33'
                    },
                    backgroundImage: {
                        alpana: "radial-gradient(circle at 18px 18px, rgba(226,29,48,0.15) 5px, transparent 6px)",
                        textile: "linear-gradient(135deg, rgba(22,101,52,0.08), rgba(255,255,255,0.7))"
                    },
                    boxShadow: {
                        soft: '0 25px 60px -20px rgba(15,23,42,0.25)'
                    },
                    transitionTimingFunction: {
                        smooth: 'cubic-bezier(0.4, 0, 0.2, 1)'
                    }
                }
            }
        };
    </script>
    <script src="https://cdn.tailwindcss.com?plugins=typography,forms"></script>
    <?php if (baby_katha_tracking_requires_gtm()): ?>
        <script>
            window.dataLayer = window.dataLayer || [];
        </script>
    <?php endif; ?>
    <?php baby_katha_render_tracking_head_assets(); ?>
</head>
<body class="font-sans text-slate-900 bg-gradient-to-b from-[#fef6ee] via-white to-[#eef9f3] antialiased">
    <?php baby_katha_render_tracking_body_assets(); ?>
    <div class="relative min-h-screen overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-alpana opacity-60"></div>
        <header class="relative isolate overflow-hidden bg-white/95">
            <div class="absolute inset-0 -z-10">
                <img src="<?= baby_katha_asset('assets/images/products/hero-size-pc-version-clean-pastel.png'); ?>" alt="কারুশিল্পী ব্যাকগ্রাউন্ড" class="h-full w-full object-cover" loading="lazy">
                <div class="absolute inset-0 bg-textile"></div>
            </div>
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-10">
                <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
                    <div class="space-y-7 rounded-3xl border border-white/40 bg-white/90 p-6 shadow-soft backdrop-blur">
                        <p class="inline-flex items-center gap-2 rounded-full border border-brand/20 bg-brand/10 px-4 py-1 text-sm font-semibold text-brand">
                            <span class="h-2 w-2 rounded-full bg-brandDark"></span> নকশিকাথা · দেশি ঐতিহ্য
                        </p>
                        <h1 class="text-4xl font-semibold leading-tight text-slate-900 sm:text-5xl">
                            নরম সুতি ও লাল-সবুজ কাথায় মিশে থাকা আদি নকশা, আধুনিক যত্নে
                        </h1>
                        <p class="text-lg text-slate-700">
                            শিশুর কোমল ত্বক মাথায় রেখে আমরা বাছাই করি হাইপো-অ্যালার্জেনিক কাপড়, প্রাকৃতিক ডাই ও হাতে সেলাই করা বর্ডার। প্রতিটি কাথা তিন স্তরের মান পরীক্ষার পর আপনার হাতে পৌঁছায়।
                        </p>
                        <div class="flex flex-wrap gap-4">
                            <a href="#collections" class="rounded-xl bg-brand px-6 py-3 text-base font-semibold text-white shadow-lg transition duration-300 ease-smooth hover:-translate-y-1 hover:bg-brandDark">
                                সংগ্রহ দেখুন
                            </a>
                            <a href="#story" class="rounded-xl border border-brand px-6 py-3 text-base font-semibold text-brand transition duration-300 hover:-translate-y-1 hover:bg-brand/10">
                                ঐতিহ্যের গল্প
                            </a>
                        </div>
                        <dl class="grid grid-cols-3 gap-4 text-center text-sm text-slate-600">
                            <div class="rounded-2xl border border-slate-100 bg-white/95 p-4 shadow">
                                <dt class="text-2xl font-semibold text-brand">১,৮৫০+</dt>
                                <dd>মা-বেবি পরিবার</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-100 bg-white/95 p-4 shadow">
                                <dt class="text-2xl font-semibold text-brand">৩৫+</dt>
                                <dd>ডিজাইন মোটিফ</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-100 bg-white/95 p-4 shadow">
                                <dt class="text-2xl font-semibold text-brand">১০০%</dt>
                                <dd>হ্যান্ডক্রাফটেড</dd>
                            </div>
                        </dl>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <?php foreach ($heroGallery as $shot): ?>
                            <figure class="group h-64 w-full rounded-3xl bg-white shadow-lg transition duration-500 hover:-translate-y-2">
                                <img src="<?= baby_katha_asset($shot['path']); ?>" alt="<?= htmlspecialchars($shot['alt'], ENT_QUOTES, 'UTF-8'); ?>" class="h-full w-full rounded-3xl object-cover" loading="lazy">
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </header>

        <main class="relative mx-auto max-w-6xl space-y-16 px-4 py-16 sm:px-6 lg:px-10">
            <section class="rounded-3xl bg-white/95 p-6 shadow-soft ring-1 ring-brand/10">
                <div class="grid gap-6 md:grid-cols-3">
                    <article class="rounded-2xl border border-brand/10 bg-brand/5 p-5 text-center">
                        <p class="text-sm font-semibold text-brand">আল্পনা অনুপ্রেরণা</p>
                        <h3 class="mt-2 text-xl font-semibold text-slate-900">মণ্ডলা বর্ডার</h3>
                        <p class="text-sm text-slate-600">ঘুর্ণি লতা ও গোল আল্পনা থেকে নেওয়া স্টিচ, যা কাথার প্রান্ত শক্ত করে।</p>
                    </article>
                    <article class="rounded-2xl border border-herbal/10 bg-herbal/5 p-5 text-center">
                        <p class="text-sm font-semibold text-herbal">জামদানি সূতা</p>
                        <h3 class="mt-2 text-xl font-semibold text-slate-900">ফাইন হ্যাশিং</h3>
                        <p class="text-sm text-slate-600">ডায়াগোনাল স্টিচের মৃদু কনট্রাস্ট জামদানির মতো আলপনা গড়ে।</p>
                    </article>
                    <article class="rounded-2xl border border-golden/20 bg-golden/5 p-5 text-center">
                        <p class="text-sm font-semibold text-golden">শীতল পাটি</p>
                        <h3 class="mt-2 text-xl font-semibold text-slate-900">বোনা টেক্সচার</h3>
                        <p class="text-sm text-slate-600">রেখার স্তরগুলি শীতের রাতে উষ্ণতা ধরে রাখে, গরমে দেয় কুলিং।</p>
                    </article>
                </div>
            </section>

            <section id="story" class="rounded-3xl bg-white/95 p-6 shadow-soft ring-1 ring-brand/10 lg:p-10">
                <div class="grid gap-10 lg:grid-cols-2">
                    <div class="space-y-5">
                        <p class="text-sm font-semibold uppercase tracking-widest text-brand">ঐতিহ্যের গল্প</p>
                        <h2 class="text-3xl font-semibold text-slate-900">মাটির ঘ্রাণ, নদীর ঢেউ ও মােদের স্মৃতি মিশে যায় প্রতিটি কাথায়</h2>
                        <p class="text-slate-700 leading-relaxed">উত্তরবঙ্গের কারিগররা আল্পনা, পটচিত্র ও জামদানি মোটিফ দেখে হাতে স্টিচ ম্যাপ আঁকেন। এরপর তিন স্তরের কাপড় একত্রে বসিয়ে বর্ডার সেলাই সম্পন্ন হয়।</p>
                        <p class="text-slate-700 leading-relaxed">কটন-বাঁশ ফাইবারের অনুপাত সমন্বয় করে এমন একটি ওজন তৈরি করা হয় যা শীত ও গ্রীষ্ম উভয় মৌসুমেই আরাম দেয়।</p>
                        <div class="flex flex-wrap gap-3 text-sm">
                            <span class="rounded-full bg-brand/10 px-4 py-1 text-brand">প্রাকৃতিক ডাই</span>
                            <span class="rounded-full bg-herbal/10 px-4 py-1 text-herbal">ডুয়াল-সাইড স্টিচ</span>
                            <span class="rounded-full bg-golden/10 px-4 py-1 text-golden">বায়ু চলাচল</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <?php foreach ($storyGallery as $card): ?>
                            <figure class="h-64 w-full rounded-3xl bg-white shadow-lg transition duration-500 hover:-translate-y-2">
                                <img src="<?= baby_katha_asset($card['path']); ?>" alt="<?= htmlspecialchars($card['alt'], ENT_QUOTES, 'UTF-8'); ?>" class="h-full w-full rounded-3xl object-cover" loading="lazy">
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section id="collections" class="space-y-8 rounded-3xl bg-white/95 p-6 shadow-soft ring-1 ring-brand/10 lg:p-10">
                <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-widest text-brand">সংগ্রহ</p>
                        <h2 class="text-3xl font-semibold text-slate-900">বাংলাদেশি মোটিফে তৈরি প্রিমিয়াম বেবি কাথা</h2>
                        <p class="text-slate-700">স্টকে থাকা সিগনেচার ডিজাইন—সবগুলোতেই রং ফেড-প্রুফ আর হাইপো-অ্যালার্জেনিক ফাইবার।</p>
                    </div>
                    <a href="#contact" class="inline-flex items-center justify-center rounded-xl border border-brand px-5 py-3 text-sm font-semibold text-brand transition duration-300 hover:-translate-y-1 hover:bg-brand/10">
                        কাস্টম অর্ডার করুন
                    </a>
                </div>
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($collectionCards as $card): ?>
                        <article class="group rounded-3xl border border-slate-100 bg-white p-5 shadow-sm transition duration-300 hover:-translate-y-2 hover:shadow-xl">
                            <img src="<?= baby_katha_asset($card['image']); ?>" alt="<?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?>" class="h-52 w-full rounded-2xl object-cover" loading="lazy">
                            <div class="mt-4 space-y-2">
                                <h3 class="text-xl font-semibold text-slate-900"><?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p class="text-sm text-slate-600"><?= htmlspecialchars($card['desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <span class="text-sm font-semibold text-brand"><?= htmlspecialchars($card['meta'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="rounded-3xl bg-white/95 p-6 shadow-soft ring-1 ring-brand/10 lg:p-10">
                <div class="grid gap-8 md:grid-cols-2">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-widest text-brand">মান নিয়ন্ত্রণ</p>
                        <h2 class="mt-2 text-3xl font-semibold text-slate-900">হাতের কাজ, বৈজ্ঞানিক চেক</h2>
                        <ul class="mt-4 space-y-3 text-slate-700">
                            <li class="flex gap-3">
                                <span class="mt-2 h-2 w-2 rounded-full bg-brand"></span>
                                <span>স্টিচ ম্যাপিং শেষে প্রতিটি কাথা বিভিন্ন আলোতে রঙ পরীক্ষা পাস করে।</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2 h-2 w-2 rounded-full bg-herbal"></span>
                                <span>ফিউজড বর্ডার নিশ্চিত করে ধোয়ায় প্রান্ত খুলে না যাওয়া।</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2 h-2 w-2 rounded-full bg-golden"></span>
                                <span>হাইপো-অ্যালার্জেনিক কটন ও প্রাকৃতিক ডাইয়ের ল্যাব রিপোর্ট সংরক্ষিত থাকে।</span>
                            </li>
                        </ul>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <?php foreach ($heroGallery as $shot): ?>
                            <figure class="h-52 w-full rounded-2xl bg-white shadow-md transition duration-500 hover:-translate-y-2">
                                <img src="<?= baby_katha_asset($shot['path']); ?>" alt="<?= htmlspecialchars($shot['alt'], ENT_QUOTES, 'UTF-8'); ?>" class="h-full w-full rounded-2xl object-cover" loading="lazy">
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="grid gap-8 lg:grid-cols-2">
                <div class="rounded-3xl bg-gradient-to-br from-brandDark to-brand p-8 text-white shadow-soft">
                    <p class="text-sm uppercase tracking-widest">প্যারেন্টস রিভিউ</p>
                    <blockquote class="mt-5 space-y-4">
                        <p class="text-2xl font-semibold leading-9">“নরম আর শ্বাস-প্রশ্বাস নেওয়া ফাইবারের জন্য নবজাতককে জড়িয়ে রাখা খুবই আরামদায়ক। ধোয়ার পর সেলাই ঠিক থাকে, রংও ফিকে হয় না।”</p>
                        <footer class="text-sm text-white/80">— সায়মা রহমান, ঢাকা</footer>
                    </blockquote>
                    <div class="mt-8 flex items-center gap-4">
                        <img src="<?= baby_katha_asset('assets/images/products/product-image-squre1.png'); ?>" alt="গ্রাহক প্রতিনিধি" class="h-16 w-16 rounded-full object-cover shadow-md" loading="lazy">
                        <div>
                            <p class="text-base font-semibold">কাস্টমার কেয়ার</p>
                            <p class="text-white/80 text-sm">২৪/৭ ইনবক্স সাপোর্ট</p>
                        </div>
                    </div>
                </div>
                <div id="contact" class="rounded-3xl border border-brand/20 bg-white p-8 shadow-soft">
                    <p class="text-sm font-semibold uppercase tracking-widest text-brand">যোগাযোগ</p>
                    <h3 class="mt-4 text-2xl font-semibold text-slate-900">অর্ডার বা কাস্টম ডিজাইন নিয়ে কথা বলুন</h3>
                    <p class="mt-2 text-slate-700">ডাই কাস্টমাইজেশন, নাম এমব্রয়ডারি কিংবা আল্পনা গিফট প্যাক—যা দরকার জানালেই টিম সাজিয়ে দেবে।</p>
                    <div class="mt-6 space-y-2 text-sm text-slate-700">
                        <p><span class="font-semibold">ফোন:</span> +880 17XX-XXXXXX</p>
                        <p><span class="font-semibold">ইমেইল:</span> hello@naksikatha.studio</p>
                        <p><span class="font-semibold">ঠিকানা:</span> মিরপুর, ঢাকা (অ্যাপয়েন্টমেন্ট ভিত্তিক)</p>
                    </div>
                    <form class="mt-6 grid gap-4 text-sm" aria-label="যোগাযোগ ফর্ম">
                        <input type="text" placeholder="আপনার নাম" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 shadow-inner focus:border-brand focus:ring-brand" aria-label="আপনার নাম">
                        <input type="text" placeholder="ইমেইল বা ফোন" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 shadow-inner focus:border-brand focus:ring-brand" aria-label="ইমেইল বা ফোন">
                        <textarea rows="4" placeholder="কোন ডিজাইন খুঁজছেন?" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 shadow-inner focus:border-brand focus:ring-brand" aria-label="কোন ডিজাইন খুঁজছেন"></textarea>
                        <button type="submit" class="rounded-xl bg-brand px-6 py-3 text-base font-semibold text-white transition duration-300 ease-smooth hover:-translate-y-1 hover:bg-brandDark">বার্তা পাঠান</button>
                    </form>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200 bg-white/90">
            <div class="mx-auto flex flex-col gap-4 px-6 py-8 text-center text-sm text-slate-600 md:flex-row md:items-center md:justify-between">
                <p>© <?= date('Y'); ?> নকশিকাথা কালেকশন · সর্বস্বত্ব সংরক্ষিত</p>
                <div class="flex justify-center gap-4 text-brand">
                    <a href="#story" class="rounded-full px-3 py-1 transition duration-200 hover:bg-brand/10 hover:text-brandDark">গল্প</a>
                    <a href="#collections" class="rounded-full px-3 py-1 transition duration-200 hover:bg-brand/10 hover:text-brandDark">সংগ্রহ</a>
                    <a href="#contact" class="rounded-full px-3 py-1 transition duration-200 hover:bg-brand/10 hover:text-brandDark">যোগাযোগ</a>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>

