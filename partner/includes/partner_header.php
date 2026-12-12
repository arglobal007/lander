<?php
declare(strict_types=1);

/**
 * Enterprise Partner Console - Executive Header Component
 * Integrates Left Sidebar Layout Shell & Top Command Navbar.
 * Strictly < 130 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */

$partner = $partner ?? (function_exists('partner_require_auth') ? partner_require_auth() : []);
$partnerName = trim((string)($partner['name'] ?? 'Partner'));
$branchName = trim((string)($partner['branch_name'] ?? 'Main Branch'));
$pageTitle = $pageTitle ?? 'পার্টনার কনসোল | KhajuraBazar';
$csrfToken = function_exists('partner_csrf_token') ? partner_csrf_token() : '';
$appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : '3.934.0';
?>
<!DOCTYPE html>
<html lang="bn" class="h-full bg-stone-50 text-slate-800">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <meta name="app-version" content="<?= htmlspecialchars((string)$appVer) ?>">
    
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=<?= htmlspecialchars($appVer) ?>" />
    <link rel="alternate icon" href="../favicon.ico?v=<?= htmlspecialchars($appVer) ?>" />
    <script src="/assets/js/brand_icon_engine.js?v=<?= htmlspecialchars($appVer) ?>" defer></script>
    <?php require_once __DIR__ . '/../../includes/components/pwa_meta.php'; ?>
    <script defer src="/assets/vendor/alpinejs/alpine.min.js?v=3.14.8"></script>
    
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= htmlspecialchars($appVer) ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'" />
    <link rel="stylesheet" href="/assets/css/vip_theme.css?v=<?= htmlspecialchars($appVer) ?>">
    <link rel="stylesheet" href="/assets/css/vip_premium_polish.css?v=<?= htmlspecialchars($appVer) ?>">
    
    <style>
        body, .font-sans {
            font-family: 'Inter', 'Noto Sans Bengali', 'Hind Siliguri', -apple-system, sans-serif !important;
            background-color: #fafaf9;
            color: #1e293b;
        }
        .executive-glass { background: #ffffff; border-bottom: 1px solid #e7e5e4; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); }
        .executive-card { background: #ffffff; border: 1px solid #e7e5e4; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04); }
        .executive-gradient { background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); }
        .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f5f5f4; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    </style>
</head>
<body class="h-full bg-stone-50 text-slate-800 flex flex-col antialiased selection:bg-amber-500 selection:text-white custom-scrollbar font-sans overflow-x-hidden">

<?php require_once __DIR__ . '/partner_sidebar.php'; ?>

<!-- Main Responsive Layout Wrapper (Offset by lg:ml-64 for Fixed Left Sidebar) -->
<div class="flex-1 lg:ml-64 flex flex-col min-w-0 max-w-full min-h-screen">
    
    <!-- Top Command Navbar -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-stone-200/90 px-3 sm:px-6 py-2.5 sm:py-3 flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 mr-2">
            <!-- Mobile Sidebar Hamburger Button -->
            <button type="button" onclick="togglePartnerSidebar(true)" class="lg:hidden text-slate-700 hover:text-orange-600 p-1.5 rounded-xl hover:bg-stone-100 transition active:scale-95 shrink-0" aria-label="Open Menu">
                <i class="fa-solid fa-bars text-base sm:text-lg"></i>
            </button>
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-sm font-black shrink-0 shadow-2xs">
                    <i class="fa-solid fa-handshake"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight truncate"><?= htmlspecialchars($pageTitle) ?></h1>
                    <p class="text-[11px] text-amber-700 font-bold hidden sm:block">
                        🏢 <?= htmlspecialchars($branchName) ?> • <span class="text-slate-500 font-normal">সহ-মালিক ও পার্টনার কনসোল</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Quick Actions & Top Header Controls -->
        <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0 ml-auto">
            <!-- AI Order Entry Quick Action -->
            <a href="/employee/bulk_orders.php" target="_blank" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 active:scale-95 text-white text-xs font-black shadow-xs transition flex items-center gap-1.5" title="নতুন অর্ডার এন্ট্রি">
                <i class="fa-solid fa-bolt text-[11px]"></i>
                <span class="hidden sm:inline">নতুন অর্ডার</span>
            </a>

            <!-- Storefront Live View -->
            <a href="../" target="_blank" class="hidden md:flex px-2.5 py-1.5 rounded-xl border border-stone-200 hover:bg-stone-100 text-slate-700 text-xs font-bold transition items-center gap-1.5" title="ওয়েবসাইট দেখুন">
                <i class="fa-solid fa-store text-[11px] text-amber-600"></i>
                <span>স্টোরফ্রন্ট</span>
            </a>

            <!-- Notification Center Bell -->
            <button type="button" data-kb-bell-trigger="1" class="relative w-8 h-8 rounded-xl border border-stone-200 bg-white hover:bg-stone-100 text-slate-700 hover:text-orange-600 flex items-center justify-center text-xs transition shadow-2xs cursor-pointer" title="নোটিফিকেশন ইনবক্স">
                <i class="fa-solid fa-bell"></i>
                <span data-kb-bell-badge="1" style="display:none" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-black items-center justify-center">0</span>
            </button>

            <!-- Master Admin Switch Back (If Impersonating) -->
            <?php if (!empty($_SESSION['admin_impersonating']) || !empty($_SESSION['superadmin_impersonating'])): ?>
                <a href="switch_back.php" class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs shadow-2xs transition flex items-center gap-1.5" title="অ্যাডমিনে ফিরুন">
                    <i class="fa-solid fa-crown text-amber-900"></i>
                    <span class="hidden sm:inline">অ্যাডমিন ব্যাক</span>
                </a>
            <?php endif; ?>

            <!-- Partner Avatar Pill -->
            <div class="flex items-center gap-2 pl-2 border-l border-stone-200">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-xs font-bold text-slate-900 leading-tight truncate max-w-[120px]"><?= htmlspecialchars($partnerName) ?></span>
                    <span class="text-[10px] text-emerald-600 font-extrabold">⭐ <?= number_format((float)($partner['profit_share_pct'] ?? 50), 0) ?>% লাভ</span>
                </div>
                <a href="logout.php" onclick="return confirm('লগআউট করতে চান?')" class="w-8 h-8 rounded-xl bg-stone-100 hover:bg-rose-50 hover:text-rose-600 text-slate-600 flex items-center justify-center text-xs font-bold transition border border-stone-200" title="লগআউট">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </header>
