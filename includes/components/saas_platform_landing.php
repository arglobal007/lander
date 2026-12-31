<?php
declare(strict_types=1);

/**
 * Enterprise Multi-Tenant E-Commerce SaaS Platform Landing
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly Rule 3 Compliant (< 250 lines)
 */
$reqHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'bebshabd.com'));
$isLegacyKbHost = str_contains($reqHost, 'khajurabazar.store');
$platFull = $isLegacyKbHost ? 'KhajuraBazar' : 'BebshaBD';
$platLeft = $isLegacyKbHost ? 'Khajura' : 'Bebsha';
$platRight = $isLegacyKbHost ? 'Bazar' : 'BD';
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= $platFull ?> Platform | Next-Gen Multi-Tenant E-Commerce SaaS</title>
    <meta name="description" content="বাংলাদেশের আধুনিক মাল্টি-টেন্যান্ট ই-কমার্স সিএমএস ও অটোমেটেড ওএমএস প্ল্যাটফর্ম। আপনার ব্র্যান্ডের নিজস্ব ডোমেইন ও ফুল অটোমেশনে ব্যবসা পরিচালনা করুন।">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0">
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', 'Noto Sans Bengali', sans-serif; }
    </style>
    <?php require_once __DIR__ . '/pwa_meta.php'; ?>
</head>
<body class="bg-slate-950 text-slate-100 antialiased selection:bg-amber-500 selection:text-slate-950 min-h-screen flex flex-col justify-between">

    <!-- Header Navigation -->
    <header class="border-b border-slate-800/80 bg-slate-950/80 backdrop-blur-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 to-orange-500 flex items-center justify-between p-2 shadow-lg shadow-orange-500/20">
                    <i class="fa-solid fa-cubes text-slate-950 text-xl font-black"></i>
                </div>
                <div>
                    <span class="text-lg sm:text-xl font-black tracking-tight text-white"><?= $platLeft ?><span class="text-amber-400"><?= $platRight ?></span></span>
                    <span class="hidden sm:block text-[10px] text-slate-400 font-bold uppercase tracking-widest">Enterprise SaaS Platform</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <a href="/register.php" class="px-3 sm:px-4 py-2 rounded-xl text-[11px] sm:text-sm font-black bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 transition shadow-lg shadow-amber-500/20 flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-rocket"></i>
                    <span>ফ্রি দোকান খুলুন</span>
                </a>
                <a href="/admin/login.php" class="px-2.5 sm:px-3.5 py-2 rounded-xl text-[11px] sm:text-sm font-bold text-slate-300 hover:text-white hover:bg-slate-800 transition border border-slate-800 whitespace-nowrap">
                    <i class="fa-solid fa-store mr-1 text-amber-400"></i> লগইন
                </a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <main class="flex-1">
        <section class="relative pt-16 pb-20 overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_80%_80%_at_50%_-20%,rgba(245,158,11,0.15),rgba(255,255,255,0))]"></div>
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10 space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-500/10 border border-amber-500/20 text-amber-400 text-xs font-bold tracking-wide shadow-inner">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Multi-Tenant E-Commerce SaaS Architecture</span>
                </div>
                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight text-white leading-tight">
                    একটি সেন্ট্রাল সিস্টেমে পরিচালনা করুন <br class="hidden sm:inline" />
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-400 via-orange-400 to-rose-400">শত শত স্বাধীন ই-কমার্স ব্র্যান্ড</span>
                </h1>
                <p class="text-sm sm:text-lg text-slate-400 max-w-3xl mx-auto leading-relaxed">
                    প্রতিটি মার্চেন্টের নিজস্ব ডেডিকেটেড ডোমেইন, স্বাধীন অর্ডার ও ইনভেন্টরি হাব এবং কেন্দ্রীয় সুপার-অ্যাডমিন কমান্ড সেন্টারের সমন্বয়ে গড়ে ওঠা শক্তিশালী এন্টারপ্রাইজ সিস্টেম।
                </p>

                <!-- CTA Actions -->
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="/register.php" class="w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-sm transition shadow-xl shadow-amber-500/25 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-rocket"></i>
                        <span>২ মিনিটে ফ্রি দোকান খুলুন</span>
                    </a>
                    <a href="/admin/login.php" class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white border border-slate-700 font-bold text-sm transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-store text-amber-400"></i>
                        <span>মার্চেন্ট স্টোর লগইন</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Feature Pillars -->
        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Pillar 1 -->
                <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-amber-500/40 transition space-y-3">
                    <div class="w-12 h-12 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 flex items-center justify-center text-xl font-bold">
                        <i class="fa-solid fa-globe"></i>
                    </div>
                    <h3 class="text-base font-bold text-white">১০০% স্বাধীন কাস্টম ডোমেইন</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        প্রতিটি মার্চেন্টের সম্পূর্ণ নিজস্ব ব্যক্তিগত ডোমেইনে ব্রাউজ ও কেনাবেচা। এক শপের ডেটা অন্য শপের দেখার কোনো সুযোগ নেই।
                    </p>
                </div>

                <!-- Pillar 2 -->
                <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-amber-500/40 transition space-y-3">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl font-bold">
                        <i class="fa-solid fa-truck-fast"></i>
                    </div>
                    <h3 class="text-base font-bold text-white">অটোমেটেড ওএমএস ও কুরিয়ার হাব</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        পাঠাও, স্টেডফাস্ট এবং রেডএক্স এর রিয়েল-টাইম এপিআই সিঙ্ক। ১-ক্লিকে বাল্ক বুকিং, ট্র্যাকিং এবং পেমেন্ট রিকনসিলিয়েশন।
                    </p>
                </div>

                <!-- Pillar 3 -->
                <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 hover:border-amber-500/40 transition space-y-3">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-xl font-bold">
                        <i class="fa-solid fa-tower-broadcast"></i>
                    </div>
                    <h3 class="text-base font-bold text-white">সেন্ট্রাল সুপার-অ্যাডমিন প্যানেল</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        এক জায়গা থেকেই সকল শপের সেলস, অর্ডার ও কুরিয়ার পারফরম্যান্স পর্যবেক্ষণ। নিরাপদ ১-ক্লিক মার্চেন্ট সাপোর্ট ও ইন্সপেকশন।
                    </p>
                </div>
            </div>
        </section>

        <!-- SaaS Pricing Plans -->
        <section id="pricing" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="text-center mb-8 space-y-2">
                <h2 class="text-2xl sm:text-3xl font-black text-white">সহজ ও স্বচ্ছ সাবস্ক্রিপশন প্ল্যান</h2>
                <p class="text-xs sm:text-sm text-slate-400">সব প্ল্যানেই থাকছে ১৪ দিনের ফ্রি ট্রায়াল ও নিজস্ব সাবডোমেইন</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 flex flex-col justify-between space-y-5">
                    <div class="space-y-2">
                        <span class="text-xs font-bold text-slate-400 uppercase">Starter</span>
                        <div class="text-3xl font-black text-white">৳999<span class="text-xs font-semibold text-slate-400">/মাস</span></div>
                        <p class="text-xs text-slate-400">নতুন অনলাইন উদ্যোক্তাদের জন্য পারফেক্ট।</p>
                    </div>
                    <a href="/register.php?plan=starter" class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs text-center transition">শুরু করুন</a>
                </div>
                <div class="p-6 rounded-2xl bg-slate-900 border-2 border-amber-500 flex flex-col justify-between space-y-5 shadow-xl shadow-amber-500/10">
                    <div class="space-y-2">
                        <span class="text-xs font-black text-amber-400 uppercase">Growth Pro (জনপ্রিয়)</span>
                        <div class="text-3xl font-black text-white">৳1,999<span class="text-xs font-semibold text-slate-400">/মাস</span></div>
                        <p class="text-xs text-slate-300">একাধিক ব্রাঞ্চ, পার্টনার ও বাল্ক কুরিয়ার অটোমেশন।</p>
                    </div>
                    <a href="/register.php?plan=pro" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs text-center transition">১৪ দিন ফ্রি ট্রায়াল নিন</a>
                </div>
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 flex flex-col justify-between space-y-5">
                    <div class="space-y-2">
                        <span class="text-xs font-bold text-emerald-400 uppercase">Enterprise</span>
                        <div class="text-3xl font-black text-white">৳4,999<span class="text-xs font-semibold text-slate-400">/মাস</span></div>
                        <p class="text-xs text-slate-400">কাস্টম ডোমেইন, AI ব্রেইন ও আনলিমিটেড টিম।</p>
                    </div>
                    <a href="/register.php?plan=enterprise" class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs text-center transition">এন্টারপ্রাইজ নিন</a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800/80 py-8 bg-slate-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <p>&copy; <?= date('Y') ?> <?= $platFull ?> Platform. সর্বস্বত্ব সংরক্ষিত। Enterprise SaaS Architecture.</p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="tel:+8801783764675" class="hover:text-amber-400 transition"><i class="fa-solid fa-phone mr-1"></i>01783764675</a>
                <a href="https://wa.me/8801783764675" target="_blank" rel="noopener" class="hover:text-amber-400 transition"><i class="fa-brands fa-whatsapp mr-1"></i>WhatsApp</a>
                <a href="mailto:Contuct.aminur@gmail.com" class="hover:text-amber-400 transition"><i class="fa-solid fa-envelope mr-1"></i>Contuct.aminur@gmail.com</a>
                <a href="/terms.php" class="hover:text-amber-400 transition">শর্তাবলী</a>
                <a href="/privacy-policy.php" class="hover:text-amber-400 transition">গোপনীয়তা নীতি</a>
                <a href="/return-policy.php" class="hover:text-amber-400 transition">রিটার্ন পলিসি</a>
                <a href="/superadmin/login.php" class="hover:text-amber-400 transition">সুপার-অ্যাডমিন হাব</a>
                <span class="text-slate-700">&bull;</span>
                <a href="/admin/login.php" class="hover:text-amber-400 transition">মার্চেন্ট পোর্টাল</a>
            </div>
        </div>
    </footer>

</body>
</html>
