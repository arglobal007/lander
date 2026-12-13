<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeName = $employee['name'] ?? 'Employee';

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>কাস্টমার ট্রাস্ট রাডার (কুরিয়ার স্কোর) | <?= htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'mistyrani.store') ?></title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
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
        <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-gray-200/80 dark:border-slate-800/80 px-4 py-3.5 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-sm font-black">
                        <i class="fas fa-satellite-dish"></i>
                    </span>
                    <div>
                        <h1 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">কাস্টমার ট্রাস্ট রাডার</h1>
                        <p class="text-[11px] text-gray-400">Steadfast ও Pathao ডাটাবেজ থেকে কাস্টমারের অতীত ডেলিভারি রেট যাচাই</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2">
                <!-- 1-Tap Dual-Language Switcher (EN / BN) -->
                <?php require __DIR__ . '/../includes/components/lang_switcher.php'; ?>

                <span class="px-2.5 sm:px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/70 text-indigo-800 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 flex items-center gap-1.5">
                    <i class="fas fa-shield-halved text-indigo-600 dark:text-indigo-400 text-xs"></i> <span class="hidden sm:inline">ফ্রড প্রটেকশন শিল্ড</span>
                </span>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 p-4 md:p-6 max-w-4xl w-full mx-auto space-y-6">
            <!-- Search Card -->
            <div class="bg-gradient-to-r from-indigo-900 via-slate-900 to-indigo-950 rounded-3xl p-6 md:p-8 text-white shadow-lg space-y-4">
                <div class="max-w-xl">
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-500/30 text-indigo-200 border border-indigo-400/30">
                        🔍 রিয়েলটাইম কুরিয়ার রেকর্ড চেক
                    </span>
                    <h2 class="text-xl md:text-2xl font-black mt-2">যেকোনো কাস্টমারের ফোন নম্বর যাচাই করুন</h2>
                    <p class="text-xs text-indigo-200/80 mt-1">
                        কল কনফার্ম করার আগে বা কুরিয়ারে বুকিং দেওয়ার আগে কাস্টমারের ফোন নম্বর লিখে সার্চ দিন।
                    </p>
                </div>

                <form onsubmit="handleTrustSearch(event)" class="flex flex-col sm:flex-row gap-2 max-w-xl pt-2">
                    <div class="relative flex-1">
                        <i class="fas fa-phone absolute left-4 top-3.5 text-gray-400 text-sm"></i>
                        <input type="tel" id="trustPhoneInput" required placeholder="01XXXXXXXXX" maxlength="14" class="w-full pl-11 pr-4 py-3 bg-white text-gray-900 placeholder-gray-400 font-mono text-sm font-bold rounded-2xl shadow-inner focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>
                    <button type="submit" id="trustSubmitBtn" class="px-6 py-3 bg-amber-500 hover:bg-amber-400 active:scale-95 text-slate-950 font-black rounded-2xl text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2 shrink-0">
                        <i class="fas fa-magnifying-glass"></i>
                        <span>স্কোর দেখুন</span>
                    </button>
                </form>
            </div>

            <!-- Result Card Area (Dynamic) -->
            <div id="trustResultBox" class="hidden">
                <!-- Result Card Loaded via JS -->
            </div>

            <!-- Guidance Info -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-3">
                <h3 class="font-bold text-gray-800 dark:text-gray-100 text-xs uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-circle-info text-indigo-600 dark:text-indigo-400"></i>
                    <span>ট্রাস্ট স্কোর পড়ার নির্দেশিকা</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3 bg-emerald-50 dark:bg-emerald-950/40 rounded-xl border border-emerald-200/60 dark:border-emerald-800">
                        <span class="font-bold text-emerald-800 dark:text-emerald-300 flex items-center gap-1.5"><i class="fas fa-circle-check"></i> গ্রিন ব্যাজ (৮০%-১০০%)</span>
                        <p class="text-[11px] text-gray-600 dark:text-slate-300 mt-1">অত্যন্ত বিশ্বস্ত কাস্টমার। নিশ্চিন্তে পণ্য বুকিং দিন।</p>
                    </div>
                    <div class="p-3 bg-amber-50 dark:bg-amber-950/40 rounded-xl border border-amber-200/60 dark:border-amber-800">
                        <span class="font-bold text-amber-800 dark:text-amber-300 flex items-center gap-1.5"><i class="fas fa-triangle-exclamation"></i> হলুদ ব্যাজ (৫০%-৭৯%)</span>
                        <p class="text-[11px] text-gray-600 dark:text-slate-300 mt-1">মাঝারি রিস্ক। কল করে ঠিকানা স্পষ্টভাবে কনফার্ম করুন।</p>
                    </div>
                    <div class="p-3 bg-rose-50 dark:bg-rose-950/40 rounded-xl border border-rose-200/60 dark:border-rose-800">
                        <span class="font-bold text-rose-800 dark:text-rose-300 flex items-center gap-1.5"><i class="fas fa-circle-xmark"></i> লাল ব্যাজ (৫০% এর কম)</span>
                        <p class="text-[11px] text-gray-600 dark:text-slate-300 mt-1">উচ্চ ঝুঁকি। অতীতে একাধিক পার্সেল ফেরত দিয়েছেন। সতর্ক থাকুন।</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/modules/employee_trust_radar.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_trust_radar.js') ?: time() ?>"></script>

    <?php require __DIR__ . '/includes/components/mobile_nav.php'; ?>
    <script src="../assets/js/i18n.js?v=<?= filemtime(__DIR__ . '/../assets/js/i18n.js') ?: time() ?>"></script>
    <script src="assets/js/modules/employee_instant_nav.js?v=<?= filemtime(__DIR__ . '/assets/js/modules/employee_instant_nav.js') ?: time() ?>"></script>
</body>
</html>
