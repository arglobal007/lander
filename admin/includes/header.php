<?php
require_once __DIR__ . '/../../system/bootstrap.php';
baby_katha_require_admin();

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

if (!function_exists('lander_admin_initials')) {
    function lander_admin_initials(?string $name): string {
        $t = trim((string)$name);
        if ($t === '') return 'AD';
        $parts = preg_split('/\s+/', $t); $init = '';
        foreach ($parts as $p) {
            if ($p === '') continue;
            $init .= function_exists('mb_substr') ? mb_substr($p, 0, 1, 'UTF-8') : substr($p, 0, 1);
            if (strlen($init) >= 2) break;
        }
        return strtoupper($init ?: $t[0]);
    }
}

$adminUser = baby_katha_current_admin() ?? [];
$activeTenant = function_exists('baby_katha_current_tenant') ? baby_katha_current_tenant() : null;
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$projectName = !empty($activeTenant['name']) ? (string)$activeTenant['name'] : ($activeTenantId === 2 ? 'Misty Rani Shop' : (trim((string)(defined('PROJECT_NAME') ? PROJECT_NAME : APP_NAME)) ?: 'KhajuraBazar'));

$rawLogoUrl = !empty($activeTenant['logo_url']) ? (string)$activeTenant['logo_url'] : (defined('PROJECT_LOGO_URL') ? trim((string)PROJECT_LOGO_URL) : (!empty($_ENV['PROJECT_LOGO_URL']) ? trim((string)$_ENV['PROJECT_LOGO_URL']) : ''));
$brandLogoUrl = $rawLogoUrl !== '' ? (preg_match('#^(https?:)?//#i', $rawLogoUrl) ? $rawLogoUrl : rtrim(BASE_URL, '/') . '/' . ltrim($rawLogoUrl, '/')) : '';
$hasBrandLogo = $brandLogoUrl !== '';
$fallbackBadge = lander_admin_initials($projectName);

$storefrontUrl = '../';
if (!empty($activeTenant)) {
    if (!empty($activeTenant['custom_domain'])) $storefrontUrl = 'https://' . rtrim((string)$activeTenant['custom_domain'], '/') . '/';
    elseif (!empty($activeTenant['subdomain']) && $activeTenant['subdomain'] !== 'main') $storefrontUrl = 'https://' . rtrim((string)$activeTenant['subdomain'], '/') . '.khajurabazar.store/';
}

$pendingOrdersBadgeCount = 0;
try {
    $pdo = baby_katha_db();
    require_once __DIR__ . '/../../includes/services/fast_transient_cache.php';
    $isPartnerAdmin = !empty($adminUser['is_partner']) || (($adminUser['role'] ?? '') === 'partner_admin');
    if ($isPartnerAdmin) {
        $partnerId = (int)($adminUser['employee_id'] ?? ($adminUser['id'] ?? 0));
        require_once dirname(__DIR__, 2) . '/includes/services/branch_staff_service.php';
        $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
        $teamIds = array_merge([$partnerId], array_map(static fn($s) => (int)$s['id'], $subStaff));
        $teamIn = implode(',', $teamIds);
        $pBranchId = (int)($adminUser['branch_id'] ?? 0);
        $pendingOrdersBadgeCount = (int)FastTransientCache::remember("pending_badge_t{$activeTenantId}_p{$partnerId}", 15, function() use ($pdo, $activeTenantId, $teamIn, $pBranchId) {
            $w = "LOWER(status) IN ('pending', 'new') AND tenant_id = ? AND deleted_at IS NULL AND (is_duplicate = 0 OR is_duplicate IS NULL) AND (assigned_employee_id IN ({$teamIn})";
            if ($pBranchId > 0) {
                $w .= " OR (branch_id = {$pBranchId} AND (assigned_employee_id IS NULL OR assigned_employee_id = 0 OR assigned_employee_id IN ({$teamIn})))";
            }
            $w .= ")";
            $badgeStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE {$w}");
            $badgeStmt->execute([$activeTenantId]);
            return (int)$badgeStmt->fetchColumn();
        });
    } else {
        $pendingOrdersBadgeCount = (int)FastTransientCache::remember("pending_badge_t{$activeTenantId}", 15, function() use ($pdo, $activeTenantId) {
            $badgeStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE LOWER(status) IN ('pending', 'new') AND tenant_id = ? AND deleted_at IS NULL AND (is_duplicate = 0 OR is_duplicate IS NULL)");
            $badgeStmt->execute([$activeTenantId]);
            return (int)$badgeStmt->fetchColumn();
        });
    }
} catch (Throwable $e) { $pendingOrdersBadgeCount = 0; }

$currentAdminScript = basename($_SERVER['PHP_SELF'] ?? '');
$adminName = trim((string)($adminUser['name'] ?? '')) ?: (!empty($activeTenant['admin_name']) ? trim((string)$activeTenant['admin_name']) : 'Admin');
$avatarUrl = trim((string)($adminUser['avatar_url'] ?? ''));
$avatarUrl = ($avatarUrl !== '' && !preg_match('#^(https?:)?//#i', $avatarUrl)) ? rtrim(BASE_URL, '/') . '/' . ltrim($avatarUrl, '/') : ($avatarUrl ?: rtrim(BASE_URL, '/') . '/admin/assets/img/default-avatar.png');
$hasAvatar = !empty($adminUser['avatar_url']); $adminInitials = lander_admin_initials($adminName);

require_once __DIR__ . '/helpers/workspace_context_helper.php';
$wsContext = baby_katha_get_workspace_context($adminUser, $pdo ?? null);

require_once __DIR__ . '/helpers/admin_nav_config.php';
$navGroups = admin_get_nav_groups($pendingOrdersBadgeCount);

$adminEmail = strtolower(trim((string)($adminUser['email'] ?? '')));
$adminRole = strtolower(trim((string)($adminUser['role'] ?? '')));
$isMasterSuperAdmin = ($adminRole === 'super_admin') 
    || in_array($adminEmail, ['aminurverifyfbid@gmail.com', 'rahadverifyfbid@gmail.com', 'admin@buybestbd.com'], true);

// Strict White-Label: Only Super Admin OR Misty Rani Shop (Tenant 2) has Super Power to switch stores.
// Any other store (Ayan Shop 6, JS Kids Mart 3, Maya Moni 5, etc.) NEVER sees the store switcher.
$canSwitchStores = ($isMasterSuperAdmin || (int)$activeTenantId === 2) && empty($_SESSION['admin_impersonating']) && empty($adminUser['is_partner']) && empty($adminUser['is_employee']);

$tenantStores = $canSwitchStores ? [
    2 => '🌸 Misty Rani Shop',
    1 => '🏬 KhajuraBazar (মাস্টার)',
    6 => '🛒 Ayan Shop',
    5 => '✨ Maya Moni Shop',
    3 => '🧒 JS Kids Mart',
] : [];
?>
<!DOCTYPE html>
<html lang="en" class="h-full md:h-screen md:overflow-hidden">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($projectName) ?> | Admin Panel</title>
    <?php $adminAppVer = function_exists('baby_katha_app_version') ? baby_katha_app_version() : (defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time()); ?>
    <meta name="app-version" content="<?= htmlspecialchars((string)$adminAppVer) ?>">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=3.708.0" />
    <link rel="alternate icon" href="../favicon.ico?v=3.708.0" />
    <link rel="apple-touch-icon" href="../assets/icons/apple-touch-icon.png?v=3.708.0" />
    <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
    <?php require_once __DIR__ . '/../../includes/components/pwa_meta.php'; ?>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css?v=<?= (string)(file_exists(__DIR__ . '/../../assets/css/tailwind.prod.css') ? filemtime(__DIR__ . '/../../assets/css/tailwind.prod.css') : time()) ?>">
    <script defer src="/assets/vendor/alpinejs/alpine.min.js?v=3.14.8"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'" />
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="/assets/css/vip_theme.css?v=<?= (string)(file_exists(__DIR__ . '/../../assets/css/vip_theme.css') ? filemtime(__DIR__ . '/../../assets/css/vip_theme.css') : time()) ?>">
    <link rel="stylesheet" href="/assets/css/vip_premium_polish.css?v=<?= (string)(file_exists(__DIR__ . '/../../assets/css/vip_premium_polish.css') ? filemtime(__DIR__ . '/../../assets/css/vip_premium_polish.css') : time()) ?>">
    <script src="/assets/js/vip_theme_engine.js?v=<?= (string)(file_exists(__DIR__ . '/../../assets/js/vip_theme_engine.js') ? filemtime(__DIR__ . '/../../assets/js/vip_theme_engine.js') : time()) ?>"></script>
    <style>
        body, .font-sans { font-family: 'Inter', 'Noto Sans Bengali', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Nirmala UI', sans-serif !important; }
        ::-webkit-scrollbar { width: 5px; height: 5px; } ::-webkit-scrollbar-track { background: transparent; } ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .admin-sidebar-scroll::-webkit-scrollbar { width: 4px; } .admin-sidebar-scroll::-webkit-scrollbar-track { background: transparent; } .admin-sidebar-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 9999px; }
        [x-cloak] { display: none !important; }
    </style>
    <script src="../assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/../../assets/js/i18n.js') ?: time()) ?>"></script>
    <script src="/admin/assets/js/admin_instant_nav.js?v=<?= (string)(file_exists(__DIR__ . '/../assets/js/admin_instant_nav.js') ? filemtime(__DIR__ . '/../assets/js/admin_instant_nav.js') : time()) ?>"></script>
</head>
<body class="bg-gray-100 h-full md:h-screen md:overflow-hidden" x-data="{ sidebarOpen: false, profileOpen: false }">

    <!-- Top Navigation Bar (Orange Theme) -->
    <nav class="bg-orange-600 text-white shadow-lg fixed w-full z-30 h-16 flex items-center justify-between px-2.5 sm:px-4 md:px-6">
        <div class="flex items-center gap-1.5 sm:gap-3 min-w-0 flex-1 mr-2 sm:mr-3">
            <button @click="sidebarOpen = !sidebarOpen" class="md:hidden focus:outline-none hover:bg-orange-700 p-1.5 sm:p-2 rounded-lg transition shrink-0" aria-label="Toggle Menu"><i class="fas fa-bars text-base sm:text-lg"></i></button>
            <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                <?php if ($hasBrandLogo): ?>
                    <img src="<?= htmlspecialchars($brandLogoUrl) ?>" alt="<?= htmlspecialchars($projectName) ?>" class="h-6 sm:h-8 w-auto shrink-0">
                <?php else: ?>
                    <img src="/assets/img/kb_brand_mark.svg" alt="<?= htmlspecialchars($projectName) ?>" class="w-6 h-6 sm:w-8 sm:h-8 rounded-md sm:rounded-lg object-contain shadow-2xs shrink-0">
                <?php endif; ?>
                <?php if ($canSwitchStores): ?>
                <div class="relative min-w-0 flex-1 max-w-fit" x-data="{ storeMenu: false }">
                    <button @click="storeMenu = !storeMenu" type="button" class="flex items-center gap-1 min-w-0 max-w-full text-xs sm:text-base md:text-xl font-black tracking-tight hover:text-orange-200 transition focus:outline-none cursor-pointer">
                        <span class="truncate block min-w-0 max-w-[85px] xs:max-w-[110px] sm:max-w-[200px] md:max-w-none text-xs sm:text-base md:text-xl"><?= htmlspecialchars($projectName) ?></span>
                        <i class="fa-solid fa-chevron-down text-[9px] sm:text-[10px] opacity-75 shrink-0"></i>
                    </button>
                    <div x-show="storeMenu" @click.away="storeMenu = false" x-cloak class="absolute left-0 mt-2 w-60 rounded-xl bg-white shadow-2xl border border-slate-200 py-1.5 z-50 text-slate-800 text-xs font-bold divide-y divide-slate-100">
                        <div class="px-3 py-1.5 text-[10px] text-slate-400 uppercase tracking-wider flex items-center justify-between">
                            <span>🏢 অ্যাক্টিভ স্টোর পরিবর্তন</span>
                            <?php if ($isMasterSuperAdmin && (int)$activeTenantId !== 2): ?>
                            <span class="text-[9px] text-amber-600 font-extrabold bg-amber-50 px-1 py-0.5 rounded border border-amber-200">সুপার মোড</span>
                            <?php endif; ?>
                        </div>
                        <div class="py-1">
                            <?php foreach ($tenantStores as $tId => $tLabel): ?>
                            <a href="switch_store.php?tenant_id=<?= $tId ?>" class="flex items-center justify-between px-3 py-2 hover:bg-orange-50 <?= $activeTenantId === $tId ? 'text-orange-600 font-black bg-orange-50/70' : 'text-slate-700' ?>">
                                <span><?= $tLabel ?></span>
                                <?php if ($activeTenantId === $tId): ?><i class="fa-solid fa-check text-orange-600"></i><?php endif; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="min-w-0 flex-1 max-w-fit flex items-center gap-2">
                    <span class="truncate block min-w-0 max-w-[130px] xs:max-w-[160px] sm:max-w-[220px] md:max-w-none text-xs sm:text-base md:text-xl font-black tracking-tight select-none">
                        <?= htmlspecialchars($projectName) ?>
                    </span>
                    <?php if (!empty($wsContext['is_partner'])): ?>
                    <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-indigo-950/70 border border-indigo-300/40 text-indigo-100 text-[11px] font-black tracking-wide shadow-xs">
                        <i class="fa-solid fa-store text-indigo-300 text-[10px]"></i>
                        <span><?= htmlspecialchars($wsContext['primary_name']) ?></span>
                    </span>
                    <?php elseif (!empty($wsContext['is_employee'])): ?>
                    <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-sky-950/70 border border-sky-300/40 text-sky-100 text-[11px] font-black tracking-wide shadow-xs">
                        <i class="fa-solid fa-briefcase text-sky-300 text-[10px]"></i>
                        <span><?= htmlspecialchars($wsContext['primary_name']) ?></span>
                    </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Search Bar (Desktop) -->
        <form action="orders.php" method="get" class="hidden md:flex flex-1 max-w-lg mx-8 relative">
            <label for="globalHeaderSearch" class="sr-only">অর্ডার খুঁজুন</label>
            <input type="text" id="globalHeaderSearch" name="search" autocomplete="off" aria-label="অর্ডার খুঁজুন" placeholder="অর্ডার খুঁজুন (#আইডি, ফোন নম্বর, কাস্টমার)..." class="w-full pl-10 pr-4 py-2 rounded-xl bg-orange-700/80 text-white placeholder-orange-200 border border-transparent focus:outline-none focus:bg-white focus:text-gray-800 transition shadow-inner text-sm">
            <i class="fas fa-search absolute left-3 top-2.5 text-orange-200"></i>
        </form>

        <!-- Right Side Icons -->
        <div class="flex items-center gap-1 sm:gap-2 shrink-0 ml-auto">
            <?php if (!empty($_SESSION['superadmin_impersonating'])): ?>
                <a href="../superadmin/switch_back.php" class="flex items-center gap-1 px-1.5 sm:px-3 py-1 sm:py-1.5 rounded-lg bg-amber-400 hover:bg-amber-300 text-[11px] sm:text-xs font-black text-slate-950 transition shadow-md shrink-0" title="সুপার-অ্যাডমিন হাব">
                    <span>👑 <span class="hidden sm:inline">সুপার-অ্যাডমিন হাব</span></span>
                </a>
            <?php endif; ?>

            <a href="courier_entry.php" class="hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-400 via-orange-400 to-amber-500 hover:from-amber-300 hover:to-orange-500 text-xs font-black text-slate-950 shadow-md hover:shadow-lg transition shrink-0 transform hover:scale-105" title="⚡ AI পার্সেল এন্ট্রি">
                <i class="fa-solid fa-wand-magic-sparkles text-slate-950"></i>
                <span class="tracking-tight font-extrabold">⚡ AI পার্সেল এন্ট্রি</span>
            </a>

            <?php require_once __DIR__ . '/../../includes/components/lang_switcher.php'; ?>
            <?php require_once __DIR__ . '/../../includes/components/vip_theme_switcher.php'; ?>

            <a href="<?= htmlspecialchars($storefrontUrl) ?>" target="_blank" rel="noopener" class="hidden sm:flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-orange-700 hover:bg-orange-800 text-xs font-bold text-white transition shadow-sm shrink-0" title="View Storefront">
                <i class="fas fa-store"></i><span class="hidden md:inline" data-i18n="storefront">Storefront</span>
            </a>

            <a href="orders.php" class="relative hover:bg-orange-700 p-1.5 sm:p-2 rounded-full transition flex items-center justify-center shrink-0" title="Pending Orders">
                <i class="fas fa-bell text-xs sm:text-base"></i>
                <?php if ($pendingOrdersBadgeCount > 0): ?>
                    <span class="absolute top-1 right-1 bg-red-500 w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full border-2 border-orange-600 animate-pulse"></span>
                <?php endif; ?>
            </a>
            
            <div class="relative shrink-0">
                <button @click="profileOpen = !profileOpen" class="flex items-center gap-1 hover:bg-orange-700/80 p-0.5 sm:px-2.5 sm:py-1 rounded-full transition focus:outline-none">
                    <?php if ($hasAvatar): ?>
                        <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Admin" class="w-7 h-7 sm:w-8 sm:h-8 rounded-full border-2 border-white object-cover">
                    <?php else: ?>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full border-2 border-white bg-orange-500 flex items-center justify-center text-xs font-black"><?= htmlspecialchars($adminInitials) ?></div>
                    <?php endif; ?>
                    <span class="text-xs sm:text-sm font-bold hidden md:block max-w-[100px] truncate"><?= htmlspecialchars($adminName) ?></span>
                    <i class="fas fa-chevron-down text-[10px] hidden sm:block opacity-75"></i>
                </button>
                <div x-show="profileOpen" @click.away="profileOpen = false" x-cloak class="absolute right-0 mt-3 w-52 bg-white rounded-2xl shadow-2xl py-2 text-gray-800 border border-slate-100 z-50">
                    <div class="px-4 py-2 border-b border-gray-100">
                        <p class="text-sm font-black text-gray-900 truncate"><?= htmlspecialchars($adminName) ?></p>
                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($adminUser['email'] ?? '') ?></p>
                    </div>
                    <?php if (empty($adminUser['is_partner']) && empty($adminUser['is_employee'])): ?>
                    <a href="settings.php" class="block px-4 py-2 text-xs font-bold text-slate-700 hover:bg-orange-50 hover:text-orange-600 transition"><i class="fas fa-cog mr-2 text-gray-400"></i> <span data-i18n="settings">Settings</span></a>
                    <?php endif; ?>
                    <div class="border-t my-1 border-slate-100"></div>
                    <a href="logout.php" class="block px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50 transition"><i class="fas fa-sign-out-alt mr-2"></i> <span data-i18n="logout">Logout</span></a>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex relative pt-16 min-h-screen md:h-screen md:overflow-hidden">
        <?php require_once __DIR__ . '/components/sidebar.php'; ?>
        <main class="flex-1 min-w-0 relative overflow-x-hidden md:overflow-y-auto bg-gray-100 p-2.5 sm:p-4 md:p-8 pb-28 md:pb-8">
            <?php require_once __DIR__ . '/components/billing_guard.php'; ?>
            <?php if (!empty($_SESSION['admin_impersonating'])): ?>
            <div class="mb-4 rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white p-3 sm:px-4 sm:py-3 shadow-lg flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-user-shield text-base text-white"></i>
                    </span>
                    <div>
                        <div class="font-extrabold tracking-tight text-white flex items-center gap-1.5">
                            <span>ভিউয়িং মোড: <strong><?= htmlspecialchars($adminName) ?></strong></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/20 text-white"><?= !empty($adminUser['is_partner']) ? 'ব্রাঞ্চ ম্যানেজার (৫০% শেয়ার)' : 'এমপ্লয়ি' ?></span>
                            <?php if (!empty($wsContext['primary_name']) && ($wsContext['tier'] ?? '') !== 'owner'): ?>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-black/25 text-amber-100 border border-white/20">
                                <?= htmlspecialchars($wsContext['primary_name']) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-amber-100 hidden sm:block">আপনি মাস্টার অ্যাডমিন হিসেবে এই ইউজারের ইন্টারফেস ও পারমিশন প্রিভিউ করছেন।</p>
                    </div>
                </div>
                <a href="switch_employee.php?exit=1" class="px-3.5 py-2 bg-white text-orange-700 hover:bg-orange-50 hover:text-orange-800 rounded-xl text-xs font-black shadow-md transition active:scale-95 flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>মাস্টার অ্যাডমিনে ফিরুন</span>
                </a>
            </div>
            <?php endif; ?>
            <?php if ($currentAdminScript === 'index.php'): ?>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-2 border-b border-slate-200">
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold text-orange-600 uppercase tracking-wider mb-1"><i class="fa-solid fa-gauge-high"></i> ওভারভিউ ও পারফরম্যান্স</div>
                    <h2 class="text-2xl font-black text-slate-900 flex items-center gap-2"><span>ড্যাশবোর্ড ওভারভিউ</span><span class="text-xs bg-orange-100 text-orange-700 px-2.5 py-0.5 rounded-full font-bold">লাইভ</span></h2>
                    <p class="text-xs text-slate-500 mt-0.5">স্বাগতম, <strong class="text-slate-800 font-bold"><?= htmlspecialchars($adminName) ?></strong>! স্টোরের বর্তমান অবস্থা ও লাইভ মেট্রিক্স নিচে দেওয়া হলো।</p>
                </div>
                <div class="flex items-center gap-2 text-xs font-bold text-slate-600 bg-white px-3.5 py-2 rounded-xl border border-slate-200/80 shadow-xs">
                    <i class="fa-regular fa-calendar-days text-orange-600"></i><span><?= date('l, F j, Y') ?></span>
                </div>
            </div>
            <?php endif; ?>
