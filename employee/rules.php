<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeName = $employee['name'] ?? 'Employee';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>এমপ্লয়ি রুলস ও এসওপি (SOP) | <?= htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'mistyrani.store') ?></title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kb_emp_theme');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
                if (!savedTheme) localStorage.setItem('kb_emp_theme', 'light');
            }
        })();
    </script>
    <script src="assets/js/employee_theme.js?v=<?= BABY_KATHA_APP_VER ?>"></script>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen font-sans text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0">
    <?php require __DIR__ . '/includes/components/sidebar.php'; ?>

    <!-- Main Workspace -->
    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
        <?php require __DIR__ . '/includes/components/impersonation_bar.php'; ?>
        <!-- Top Navigation -->
        <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-gray-200/80 dark:border-slate-800/80 px-4 py-3 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-sm font-black">
                        <i class="fas fa-book-bookmark"></i>
                    </span>
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">অপারেশনাল রুলস ও গাইডলাইন</h1>
                        <p class="text-[11px] text-gray-400">কল কনফার্মেশন, আপসেলিং, ফ্রড প্রিভেনশন ও কুরিয়ার এসওপি</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2">
                <!-- 1-Tap Dual-Language Switcher (EN / BN) -->
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>

                <a href="dashboard.php" class="px-2.5 sm:px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-[11px]"></i> <span>ড্যাশবোর্ড</span>
                </a>
            </div>
        </header>

        <!-- Content Body -->
        <main class="flex-1 p-4 md:p-6 max-w-5xl w-full mx-auto space-y-5">
            <!-- Hero Banner -->
            <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-5 md:p-6 text-white shadow-md relative overflow-hidden">
                <div class="relative z-10 flex flex-col sm:flex-row items-center sm:items-start justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-400 text-slate-950 mb-2 shadow-xs">
                            <i class="fas fa-star text-[10px]"></i> স্ট্যান্ডার্ড অপারেটিং প্রসিডিউর (SOP)
                        </div>
                        <h2 class="text-xl md:text-2xl font-black">প্রফেশনাল অর্ডার ফুলফিলমেন্ট রুলস</h2>
                        <p class="text-xs text-slate-300 mt-1 max-w-xl">
                            প্রতিটি সফল কনফার্মেশন আমাদের ব্যবসার ভিত্তি। এই নিয়মগুলো পুঙ্খানুপুঙ্খ অনুসরণ করলে রিটার্ন রেট শূন্যে নেমে আসবে এবং কাস্টমার সন্তুষ্টি বৃদ্ধি পাবে।
                        </p>
                    </div>
                    <div class="shrink-0 text-center sm:text-right bg-white/10 p-3.5 rounded-2xl border border-white/15">
                        <span class="text-2xl font-black text-amber-400">১০০%</span>
                        <p class="text-[10px] text-slate-300 font-semibold uppercase tracking-wider">কনফার্মেশন লক্ষ্যমাত্রা</p>
                    </div>
                </div>
            </div>

            <!-- Guidelines Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Protocol 1: Call Script -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-3">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-gray-100 dark:border-slate-800">
                        <span class="w-8 h-8 rounded-xl bg-orange-100 dark:bg-orange-950 text-orange-600 dark:text-orange-400 flex items-center justify-center text-sm font-black">
                            <i class="fas fa-phone"></i>
                        </span>
                        <div>
                            <h3 class="font-black text-sm text-gray-900 dark:text-white">১. কল কনফার্মেশন প্রটোকল</h3>
                            <p class="text-[10px] text-gray-400">কাস্টমারের সাথে সালাম ও কথা বলার নিয়ম</p>
                        </div>
                    </div>
                    <div class="p-3 bg-orange-50/60 dark:bg-orange-950/40 rounded-xl border border-orange-200/60 dark:border-orange-800 text-xs text-orange-950 dark:text-orange-200 space-y-1.5 font-medium">
                        <p class="font-bold text-orange-800 dark:text-orange-300">🗣️ স্ট্যান্ডার্ড কলিং স্ক্রিপ্ট:</p>
                        <p class="italic text-gray-700 dark:text-slate-300">"আসসালামু আলাইকুম স্যার/ম্যাম, আমি <?= htmlspecialchars((string)($_SERVER['HTTP_HOST'] ?? 'Misty Rani Shop')) ?> থেকে [আপনার নাম] বলছি। আপনি আমাদের ওয়েবসাইট থেকে [প্রোডাক্টের নাম]-এর একটি অর্ডার করেছেন। আপনি কি অর্ডারটি কনফার্ম করছেন?"</p>
                    </div>
                    <ul class="text-xs text-gray-600 dark:text-slate-300 space-y-1.5 list-disc list-inside">
                        <li>কাস্টমারের ঠিকানা (জেলা, থানা/উপজেলা ও আশেপাশের পরিচিত ল্যান্ডমার্ক) মুখে বলে মিলিয়ে নিন।</li>
                        <li>ডেলিভারি চার্জ ও মোট ক্যাশ অন ডেলিভারি (COD) এমাউন্ট স্পষ্ট করে জানিয়ে দিন।</li>
                    </ul>
                </div>

                <!-- Protocol 2: Product Upsell & Discounts -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-3">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-gray-100 dark:border-slate-800">
                        <span class="w-8 h-8 rounded-xl bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-sm font-black">
                            <i class="fas fa-cart-plus"></i>
                        </span>
                        <div>
                            <h3 class="font-black text-sm text-gray-900 dark:text-white">২. প্রোডাক্ট আপসেল ও প্রাইস এডিট</h3>
                            <p class="text-[10px] text-gray-400">কাস্টমার ডিসকাউন্ট চাইলে বা প্রোডাক্ট যোগ করলে</p>
                        </div>
                    </div>
                    <ul class="text-xs text-gray-600 dark:text-slate-300 space-y-2">
                        <li class="flex items-start gap-2">
                            <i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0"></i>
                            <span><strong>নতুন প্রোডাক্ট যুক্ত করা:</strong> কাস্টমার অন্য প্রোডাক্ট নিতে চাইলে এডিট মোডাল থেকে নতুন আইটেম যুক্ত করে তার দাম বসিয়ে সেভ করুন।</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0"></i>
                            <span><strong>ডিসকাউন্ট পলিসি:</strong> কাস্টমার বেশি পরিমাণের অর্ডার নিলে বা অনুরোধ করলে যৌক্তিক ডিসকাউন্ট দিয়ে ড্যাশবোর্ডে প্রাইস আপডেট করে দিন।</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0"></i>
                            <span><strong>কপি বাটন ব্যবহার:</strong> এডিট শেষে ১-ক্লিকে কপি বাটনে চাপ দিয়ে আপডেট করা চালান হোয়াটসঅ্যাপে পাঠিয়ে দিন।</span>
                        </li>
                    </ul>
                </div>

                <!-- Protocol 3: Fraud Radar -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-3">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-gray-100 dark:border-slate-800">
                        <span class="w-8 h-8 rounded-xl bg-rose-100 dark:bg-rose-950 text-rose-600 dark:text-rose-400 flex items-center justify-center text-sm font-black">
                            <i class="fas fa-shield-halved"></i>
                        </span>
                        <div>
                            <h3 class="font-black text-sm text-gray-900 dark:text-white">৩. ফ্রড ও ফেক অর্ডার প্রতিরোধ</h3>
                            <p class="text-[10px] text-gray-400">সন্দেহজনক নম্বর ও রিটার্ন প্রিভেনশন</p>
                        </div>
                    </div>
                    <ul class="text-xs text-gray-600 dark:text-slate-300 space-y-2">
                        <li class="flex items-start gap-2">
                            <i class="fas fa-triangle-exclamation text-rose-600 dark:text-rose-400 mt-0.5 shrink-0"></i>
                            <span><strong>ট্রাস্ট স্কোর ব্যাজ:</strong> অর্ডারের পাশে রেড ব্যাজ (কম ডেলিভারি সাকসেস রেট) থাকলে কাস্টমারকে বিশেষভাবে কনফার্ম করুন।</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-triangle-exclamation text-rose-600 dark:text-rose-400 mt-0.5 shrink-0"></i>
                            <span><strong>কল রিসিভ না হলে:</strong> সরাসরি ক্যানসেল না করে দিনে ৩ বার ভিন্ন ভিন্ন সময়ে ট্রাই করুন এবং ফলোআপ ডেস্কে নোট রাখুন।</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-triangle-exclamation text-rose-600 dark:text-rose-400 mt-0.5 shrink-0"></i>
                            <span>অসম্পূর্ণ ঠিকানা বা ভুল ফোন নাম্বারের অর্ডার কখনো কুরিয়ারে বুকিং দেওয়া যাবে না।</span>
                        </li>
                    </ul>
                </div>

                <!-- Protocol 4: Courier Desk -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-3">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-gray-100 dark:border-slate-800">
                        <span class="w-8 h-8 rounded-xl bg-blue-100 dark:bg-blue-950 text-blue-600 dark:text-blue-400 flex items-center justify-center text-sm font-black">
                            <i class="fas fa-truck-fast"></i>
                        </span>
                        <div>
                            <h3 class="font-black text-sm text-gray-900 dark:text-white">৪. কুরিয়ার বুকিং ও ট্র্যাকিং</h3>
                            <p class="text-[10px] text-gray-400">Steadfast ও Pathao Aladdin এসওপি</p>
                        </div>
                    </div>
                    <ul class="text-xs text-gray-600 dark:text-slate-300 space-y-2">
                        <li class="flex items-start gap-2">
                            <i class="fas fa-paper-plane text-blue-600 mt-0.5 shrink-0"></i>
                            <span><strong>মাই কুরিয়ার ডেস্ক:</strong> কনফার্ম করার পর সরাসরি "মাই কুরিয়ার" অপশনে গিয়ে নিজের অর্ডারের পার্সেল বুকিং দিয়ে দিন।</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-paper-plane text-blue-600 mt-0.5 shrink-0"></i>
                            <span><strong>লাইভ হাব ট্র্যাকিং:</strong> কাস্টমার পার্সেল কবে পাবে জানতে চাইলে ১-ক্লিকে ট্র্যাক বাটনে চাপ দিয়ে হাবের বর্তমান লোকেশন দেখে জানান।</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fas fa-paper-plane text-blue-600 mt-0.5 shrink-0"></i>
                            <span><strong>হোয়াটসঅ্যাপ ট্র্যাকিং লিংক:</strong> বুকিং শেষে কাস্টমারকে ১-ক্লিকে ট্র্যাকিং লিংক পাঠিয়ে নিশ্চিন্ত করুন।</span>
                        </li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>
    <script src="../assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../assets/js/i18n.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_instant_nav.js') ?: time() ?>"></script>
</body>
</html>
