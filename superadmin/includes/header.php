<?php
declare(strict_types=1);

/**
 * Superadmin Master Header & Navigation
 * Royal Navy & Gold Theme
 * 
 * @version 1.0.0
 * Line limit: < 170 lines
 */

require_once __DIR__ . '/../../system/bootstrap.php';
require_once __DIR__ . '/auth.php';

superadmin_require();
$superUser = superadmin_current() ?? [];
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$saAppVer = function_exists('baby_katha_app_version') ? baby_katha_app_version() : (defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : '3.763.0');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SaaS Superadmin | Master Command Center</title>
    <meta name="app-version" content="<?= htmlspecialchars((string)$saAppVer) ?>">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <script src="/assets/js/app_lifecycle.js?v=<?= htmlspecialchars((string)$saAppVer) ?>" defer></script>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=<?= htmlspecialchars($saAppVer) ?>" />
    <link rel="alternate icon" href="/favicon.ico?v=<?= htmlspecialchars($saAppVer) ?>" />
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=<?= htmlspecialchars($saAppVer) ?>" />
    <script src="/assets/js/brand_icon_engine.js?v=<?= htmlspecialchars($saAppVer) ?>" defer></script>
    <!-- Compiled Static Production Tailwind CSS -->
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css?v=<?= htmlspecialchars($saAppVer) ?>">
    <script defer src="/assets/vendor/alpinejs/alpine.min.js?v=<?= htmlspecialchars($saAppVer) ?>"></script>
    <!-- Font Awesome Non-Blocking Asynchronous Load -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="assets/theme.css?v=<?= htmlspecialchars($saAppVer) ?>">
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('superadmin_theme') || 'orange-light';
                document.documentElement.setAttribute('data-theme', savedTheme);
                document.documentElement.classList.remove('theme-orange-light', 'theme-dark', 'theme-amber-light');
                document.documentElement.classList.add('theme-' + savedTheme);
            } catch(e) {}
        })();
    </script>
    <style>
        body, .font-sans { 
            font-family: 'Inter', 'Noto Sans Bengali', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Nirmala UI', sans-serif !important; 
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        [x-cloak] { display: none !important; }
    </style>
    <?php require_once __DIR__ . '/../../includes/components/pwa_meta.php'; ?>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen" x-data="{ sidebarOpen: false }">

    <!-- Top Navigation Bar -->
    <nav class="bg-slate-900 border-b border-slate-800 text-white fixed w-full z-50 h-16 flex items-center justify-between px-4 md:px-6 shadow-md">
        <div class="flex items-center gap-3">
            <button @click="sidebarOpen = !sidebarOpen" class="md:hidden p-2 rounded text-slate-400 hover:text-white">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-gradient-to-tr from-amber-500 to-amber-300 flex items-center justify-center text-slate-950 font-black shadow-lg text-base sm:text-lg shrink-0">
                    👑
                </div>
                <div class="min-w-0">
                    <h1 class="text-xs sm:text-base font-extrabold tracking-wide text-white leading-tight truncate max-w-[145px] sm:max-w-none">SaaS Command Center</h1>
                    <p class="hidden sm:block text-[10px] text-amber-300 font-bold uppercase tracking-wider truncate">Multi-Tenant Platform</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            <!-- Notification Center Bell -->
            <button type="button" data-kb-bell-trigger="1" class="relative w-8 h-8 rounded-xl bg-black/20 hover:bg-black/30 text-white border border-white/20 flex items-center justify-center text-xs transition shadow-xs cursor-pointer" title="নোটিফিকেশন ইনবক্স">
                <i class="fa-solid fa-bell"></i>
                <span data-kb-bell-badge="1" style="display:none" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-black items-center justify-center">0</span>
            </button>
            <!-- Theme & Color Switcher -->
            <div class="relative" x-data="{ 
                themeOpen: false, 
                currentTheme: localStorage.getItem('superadmin_theme') || 'orange-light',
                setTheme(t) {
                    this.currentTheme = t;
                    localStorage.setItem('superadmin_theme', t);
                    document.documentElement.setAttribute('data-theme', t);
                    document.documentElement.classList.remove('theme-orange-light', 'theme-dark', 'theme-amber-light');
                    document.documentElement.classList.add('theme-' + t);
                    this.themeOpen = false;
                }
            }">
                <button @click="themeOpen = !themeOpen" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-black/20 hover:bg-black/30 text-xs font-bold text-white transition border border-white/20 shadow-xs" title="থিম ও কালার পরিবর্তন করুন">
                    <i class="fa-solid fa-palette text-amber-300"></i>
                    <span class="hidden sm:inline" x-text="currentTheme === 'orange-light' ? 'কমলা লাইট' : (currentTheme === 'amber-light' ? 'অ্যাম্বার গোল্ড' : 'নাইট মোড')"></span>
                    <i class="fa-solid fa-chevron-down text-[10px] opacity-70"></i>
                </button>
                <div x-show="themeOpen" @click.outside="themeOpen = false" x-cloak class="absolute right-0 mt-2 w-48 bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-200 py-1.5 z-50 text-xs font-semibold">
                    <div class="px-3 py-1.5 text-[10px] uppercase font-bold text-slate-400 border-b border-slate-100">থিম ও কালার পরিবর্তন</div>
                    <button @click="setTheme('orange-light')" class="w-full text-left px-3 py-2 hover:bg-orange-50 flex items-center justify-between text-orange-600 transition">
                        <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-orange-500 border border-orange-600"></span> 🍊 কমলা লাইট (অ্যাডমিন)</span>
                        <i x-show="currentTheme === 'orange-light'" class="fa-solid fa-check text-xs"></i>
                    </button>
                    <button @click="setTheme('amber-light')" class="w-full text-left px-3 py-2 hover:bg-amber-50 flex items-center justify-between text-amber-700 transition">
                        <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-amber-400 border border-amber-500"></span> ☀️ অ্যাম্বার গোল্ড</span>
                        <i x-show="currentTheme === 'amber-light'" class="fa-solid fa-check text-xs"></i>
                    </button>
                    <button @click="setTheme('dark')" class="w-full text-left px-3 py-2 hover:bg-slate-100 flex items-center justify-between text-slate-800 transition">
                        <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-slate-900 border border-slate-700"></span> 🌙 নাইট মোড (ডার্ক)</span>
                        <i x-show="currentTheme === 'dark'" class="fa-solid fa-check text-xs"></i>
                    </button>
                </div>
            </div>

            <a href="../" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-300 transition border border-slate-700">
                <i class="fa-solid fa-store text-amber-400"></i> স্টোরফ্রন্ট
            </a>
            <div class="flex items-center gap-2 pl-2 border-l border-slate-800">
                <div class="w-8 h-8 rounded-full bg-amber-500/20 border border-amber-500/40 text-amber-400 flex items-center justify-center text-xs font-bold">
                    SA
                </div>
                <div class="hidden md:block text-left">
                    <p class="text-xs font-bold text-slate-200"><?= htmlspecialchars($superUser['name'] ?? 'Superadmin') ?></p>
                    <p class="text-[10px] text-slate-400"><?= htmlspecialchars($superUser['email'] ?? '') ?></p>
                </div>
                <a href="logout.php" class="p-2 text-slate-400 hover:text-rose-400 transition" title="লগআউট">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 bg-black/60 z-30 md:hidden backdrop-blur-xs transition-opacity duration-200"></div>

    <div class="flex pt-16 min-h-screen">
        <?php require_once __DIR__ . '/sidebar.php'; ?>

        <!-- Main Workspace -->
        <main class="flex-1 p-4 md:p-8 bg-slate-950 min-h-[calc(100vh-4rem)] overflow-y-auto">
