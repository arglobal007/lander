<?php
declare(strict_types=1);

require_once __DIR__ . '/../../system/bootstrap.php';

$employeeData = baby_katha_current_employee() ?? [];
$employeeName = $employeeData['name'] ?? 'Employee';
$pageTitle = isset($pageTitle) && is_string($pageTitle) && trim($pageTitle) !== ''
    ? trim($pageTitle)
    : 'Employee Dashboard | khajurabazar.store';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=3.708.0" />
    <link rel="alternate icon" href="../favicon.ico?v=3.708.0" />
    <link rel="apple-touch-icon" href="../assets/icons/apple-touch-icon.png?v=3.708.0" />
    <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
    <?php require_once __DIR__ . '/components/auto_update_head.php'; ?>
    <?php require_once __DIR__ . '/../../includes/components/pwa_meta.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- VIP Customizable Theme Engine & FAANG Design Tokens -->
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
    <link rel="stylesheet" href="/assets/css/vip_theme.css?v=<?= (string)(file_exists(__DIR__ . '/../../assets/css/vip_theme.css') ? filemtime(__DIR__ . '/../../assets/css/vip_theme.css') : time()) ?>">
    <link rel="stylesheet" href="/assets/css/vip_premium_polish.css?v=<?= (string)(file_exists(__DIR__ . '/../../assets/css/vip_premium_polish.css') ? filemtime(__DIR__ . '/../../assets/css/vip_premium_polish.css') : time()) ?>">
    <script src="/assets/js/vip_theme_engine.js?v=<?= (string)(file_exists(__DIR__ . '/../../assets/js/vip_theme_engine.js') ? filemtime(__DIR__ . '/../../assets/js/vip_theme_engine.js') : time()) ?>"></script>
    <script defer src="/assets/vendor/alpinejs/alpine.min.js?v=3.14.8"></script>

    <link rel="stylesheet" href="/assets/css/tailwind.prod.css?v=<?= (string)(file_exists(__DIR__ . '/../../assets/css/tailwind.prod.css') ? filemtime(__DIR__ . '/../../assets/css/tailwind.prod.css') : time()) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <style>
        body, .font-sans { 
            font-family: 'Inter', 'Noto Sans Bengali', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Nirmala UI', sans-serif !important; 
        }
    </style>
</head>
<body class="bg-gray-50/70 dark:bg-slate-950 min-h-screen text-gray-800 dark:text-slate-100 antialiased pb-20 lg:pb-0 overflow-x-hidden">
<?php require_once __DIR__ . '/components/sidebar.php'; ?>

<div class="flex-1 lg:ml-64 flex flex-col min-w-0 max-w-full overflow-x-hidden">
    <?php require_once __DIR__ . '/components/impersonation_bar.php'; ?>
    <!-- Top Navigation Bar -->
    <header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-gray-200/80 dark:border-slate-800/80 px-2.5 sm:px-4 py-2 sm:py-3.5 flex items-center justify-between sticky top-0 z-30 shadow-2xs transition-colors">
        <div class="flex items-center gap-1.5 sm:gap-3 min-w-0 flex-1 mr-2">
            <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition active:scale-95 shrink-0" aria-label="Open Menu">
                <i class="fas fa-bars text-base sm:text-lg"></i>
            </button>
            <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-orange-100 dark:bg-orange-950 text-orange-600 dark:text-orange-400 flex items-center justify-center text-xs sm:text-sm font-black shrink-0">
                    <i class="fas fa-layer-group"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="text-xs sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight truncate"><?= htmlspecialchars($pageTitle) ?></h1>
                    <?php if (!empty($employeeData['is_partner']) && (int)$employeeData['is_partner'] === 1): ?>
                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-bold hidden sm:block">🏢 <?= htmlspecialchars($employeeData['role_name'] ?? 'ব্রাঞ্চ ম্যানেজার') ?> কনসোল</p>
                    <?php else: ?>
                        <p class="text-[11px] text-gray-400 hidden sm:block">এমপ্লয়ি অর্ডার ম্যানেজমেন্ট প্যানেল</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-1 sm:gap-2 shrink-0 ml-auto">
            <!-- ⚡ AI পার্সেল এন্ট্রি (Smart Bulk/Single Quick Link) -->
            <a href="bulk_orders.php?tab=bulk" class="hidden md:flex px-2.5 sm:px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 active:scale-95 text-white text-xs font-extrabold shadow-2xs transition items-center gap-1.5" title="AI পার্সেল এন্ট্রি">
                <i class="fas fa-bolt text-[11px]"></i> <span>AI পার্সেল এন্ট্রি</span>
            </a>
            <a href="dashboard.php" class="hidden md:flex px-2 sm:px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition items-center gap-1.5" title="ড্যাশবোর্ড">
                <i class="fas fa-house text-[11px] text-orange-600"></i> <span>ড্যাশবোর্ড</span>
            </a>
            <a href="orders.php" class="hidden md:flex px-2 sm:px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition items-center gap-1.5" title="অল অর্ডার">
                <i class="fas fa-boxes-stacked text-[11px] text-indigo-600"></i> <span>অল অর্ডার</span>
            </a>
            <a href="profile.php" class="hidden sm:flex px-2 sm:px-3 py-1.5 rounded-xl bg-orange-50 dark:bg-slate-800 hover:bg-orange-100 text-orange-700 dark:text-orange-400 text-xs font-bold transition items-center gap-1.5" title="প্রোফাইল">
                <i class="fas fa-user-gear text-[11px]"></i> <span><?= htmlspecialchars($employeeName) ?></span>
            </a>
            <?php if (!empty($_SESSION['admin_impersonating'])): ?>
                <a href="switch_back.php" class="flex px-2.5 sm:px-3 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs shadow-2xs transition items-center gap-1.5" title="অ্যাডমিনে ফিরে যান">
                    <i class="fas fa-crown text-amber-900"></i> <span>অ্যাডমিন</span>
                </a>
            <?php else: ?>
                <a href="logout.php" onclick="return confirm('আপনি কি নিশ্চিত যে লগআউট করতে চান?')" class="hidden sm:flex p-2 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-600 dark:text-gray-300 hover:bg-rose-50 hover:text-rose-600 text-xs transition" title="লগআউট">
                    <i class="fas fa-power-off"></i>
                </a>
            <?php endif; ?>
            <!-- 1-Tap Dual-Language Switcher (EN / BN) -->
            <?php require __DIR__ . '/../../includes/components/lang_switcher.php'; ?>
            <!-- VIP Theme Switcher Popover -->
            <?php require __DIR__ . '/../../includes/components/vip_theme_switcher.php'; ?>
        </div>
    </header>

    <main class="mx-auto w-full max-w-7xl flex-1 px-3 sm:px-6 py-4 sm:py-6 pb-28 sm:pb-8 overflow-x-hidden">
