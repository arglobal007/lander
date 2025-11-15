<?php
require_once __DIR__ . '/../../system/bootstrap.php';

baby_katha_require_admin();

if (!function_exists('lander_admin_initials')) {
    function lander_admin_initials(?string $name): string
    {
        $trimmed = trim((string)$name);
        if ($trimmed === '') {
            return 'AD';
        }

        $parts = preg_split('/\s+/', $trimmed);
        $initials = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $initials .= function_exists('mb_substr')
                ? mb_substr($part, 0, 1, 'UTF-8')
                : substr($part, 0, 1);
            if (strlen($initials) >= 2) {
                break;
            }
        }

        $initials = $initials !== '' ? $initials : strtoupper($trimmed[0]);

        return function_exists('mb_strtoupper')
            ? mb_strtoupper($initials, 'UTF-8')
            : strtoupper($initials);
    }
}

$adminUser = baby_katha_current_admin() ?? [];
$projectName = trim((string)(defined('PROJECT_NAME') ? PROJECT_NAME : APP_NAME));
if ($projectName === '') {
    $projectName = APP_NAME;
}

$rawLogoUrl = defined('PROJECT_LOGO_URL') ? trim((string)PROJECT_LOGO_URL) : '';
if ($rawLogoUrl === '' && !empty($_ENV['PROJECT_LOGO_URL'])) {
    $rawLogoUrl = trim((string)$_ENV['PROJECT_LOGO_URL']);
}
$brandLogoUrl = '';
if ($rawLogoUrl !== '') {
    $brandLogoUrl = preg_match('#^(https?:)?//#i', $rawLogoUrl)
        ? $rawLogoUrl
        : rtrim(BASE_URL, '/') . '/' . ltrim($rawLogoUrl, '/');
}
$hasBrandLogo = $brandLogoUrl !== '';
$fallbackBadge = lander_admin_initials($projectName);

$pendingOrdersBadgeCount = 0;
try {
    $pdo = baby_katha_db();
    $badgeStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) = 'pending'");
    if ($badgeStmt !== false) {
        $pendingOrdersBadgeCount = (int)$badgeStmt->fetchColumn();
    }
} catch (Throwable $e) {
    $pendingOrdersBadgeCount = 0;
}

$currentAdminScript = basename($_SERVER['PHP_SELF'] ?? '');
$navActiveClasses = 'flex items-center px-4 py-2 rounded-xl bg-indigo-100 text-indigo-700 font-medium shadow-sm';
$navInactiveClasses = 'flex items-center px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition';
$navLinkClass = static function (array $scripts) use ($currentAdminScript, $navActiveClasses, $navInactiveClasses): string {
    return in_array($currentAdminScript, $scripts, true) ? $navActiveClasses : $navInactiveClasses;
};
$mobileActiveClasses = 'inline-flex flex-col items-center justify-center px-4 text-indigo-600';
$mobileInactiveClasses = 'inline-flex flex-col items-center justify-center px-4 text-slate-500 hover:text-indigo-600';

$adminName = trim((string)($adminUser['name'] ?? 'Admin User'));
$avatarUrl = trim((string)($adminUser['avatar_url'] ?? ''));
if ($avatarUrl !== '' && !preg_match('#^(https?:)?//#i', $avatarUrl)) {
    $avatarUrl = rtrim(BASE_URL, '/') . '/' . ltrim($avatarUrl, '/');
}
$defaultAvatarUrl = rtrim(BASE_URL, '/') . '/admin/assets/img/default-avatar.png';
$hasAvatar = $avatarUrl !== '';
if (!$hasAvatar) {
    $avatarUrl = $defaultAvatarUrl;
}
$adminInitials = lander_admin_initials($adminName);

$navGroups = [
    'Main' => [
        ['label' => 'Dashboard',        'icon' => 'fa-solid fa-house',               'href' => 'index.php',               'match' => ['index.php']],
        ['label' => 'Orders',           'icon' => 'fa-solid fa-box-archive',         'href' => 'orders.php',              'match' => ['orders.php']],
        ['label' => 'Media Library',    'icon' => 'fa-solid fa-photo-film',          'href' => 'media.php',               'match' => ['media.php']],
    ],
    'Sales Funnel' => [
        ['label' => '1. Add Products',  'icon' => 'fa-solid fa-tags',                'href' => 'products.php',            'match' => ['products.php']],
        ['label' => '2. Create Checkout','icon' => 'fa-solid fa-dolly',              'href' => 'checkout_settings.php',   'match' => ['checkout_settings.php']],
        ['label' => '3. Build Page',    'icon' => 'fa-solid fa-plus-circle',         'href' => 'edit_landing_page.php?mode=create',   'match' => ['edit_landing_page.php']],
        ['label' => '4. Assign & Manage','icon' => 'fa-solid fa-file-lines',         'href' => 'landing_pages.php',       'match' => ['landing_pages.php']],
        ['label' => '5. Setup Tracking','icon' => 'fa-solid fa-satellite-dish',      'href' => 'api_tracking.php',        'match' => ['api_tracking.php']],
    ],
    'Builder Tools' => [
        ['label' => 'Section Library',  'icon' => 'fa-solid fa-layer-group',         'href' => 'section_library.php',     'match' => ['section_library.php']],
        ['label' => 'Section Builder',  'icon' => 'fa-solid fa-wand-magic-sparkles', 'href' => 'section_builder.php',     'match' => ['section_builder.php']],
        ['label' => 'Page Builder',     'icon' => 'fa-solid fa-cubes',               'href' => 'page_builder.php',        'match' => ['page_builder.php']],
    ],
    'Team' => [
        ['label' => 'Employees',        'icon' => 'fa-solid fa-users',               'href' => 'employees.php',           'match' => ['employees.php']],
    ],
    'System' => [
        ['label' => 'Currire',          'icon' => 'fa-solid fa-truck',               'href' => 'currire.php',             'match' => ['currire.php']],
        ['label' => 'System Logs',      'icon' => 'fa-solid fa-file-waveform',       'href' => 'system_logs.php',         'match' => ['system_logs.php']],
        ['label' => 'Admin Settings',   'icon' => 'fa-solid fa-user-cog',            'href' => 'settings.php',            'match' => ['settings.php']],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($projectName); ?> | Lander Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .sidebar-link i { width: 1.25rem; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800">
<div class="flex h-screen">
    <div
        id="mobile-sidebar"
        class="fixed inset-y-0 left-0 z-30 w-72 bg-white border-r border-slate-200 shadow-xl transform -translate-x-full transition-transform duration-200 md:relative md:translate-x-0 md:flex md:flex-col md:w-72"
    >
        <div class="h-16 flex items-center px-6 border-b border-slate-100">
            <?php if ($hasBrandLogo): ?>
                <img src="<?php echo htmlspecialchars($brandLogoUrl); ?>" alt="<?php echo htmlspecialchars($projectName); ?>" class="h-9 w-auto">
            <?php else: ?>
                <div class="h-11 w-11 rounded-2xl bg-indigo-600 text-white font-semibold flex items-center justify-center text-lg">
                    <?php echo htmlspecialchars($fallbackBadge); ?>
                </div>
                <span class="ml-3 font-semibold text-lg text-slate-900"><?php echo htmlspecialchars($projectName); ?></span>
            <?php endif; ?>
        </div>
        <div class="flex-1 overflow-y-auto px-4 py-6 space-y-6">
            <?php foreach ($navGroups as $groupLabel => $links): ?>
                <div>
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-400 px-2 mb-2"><?php echo htmlspecialchars($groupLabel); ?></p>
                    <nav class="space-y-1">
                        <?php foreach ($links as $link): ?>
                            <a
                                href="<?php echo htmlspecialchars($link['href']); ?>"
                                class="sidebar-link <?php echo $navLinkClass($link['match']); ?>"
                            >
                                <i class="<?php echo htmlspecialchars($link['icon']); ?> mr-3 text-base"></i>
                                <?php echo htmlspecialchars($link['label']); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            <?php endforeach; ?>
            <div class="pt-4 border-t border-slate-100">
                <a href="logout.php" class="flex items-center px-4 py-2 text-rose-600 hover:bg-rose-50 rounded-xl transition font-medium">
                    <i class="fa-solid fa-arrow-right-from-bracket mr-3"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <div id="sidebar-overlay" class="fixed inset-0 bg-black/40 z-20 hidden md:hidden"></div>

    <div class="flex flex-col flex-1 w-0 overflow-hidden">
        <header class="flex items-center justify-between h-16 bg-white border-b border-slate-200 px-4 md:px-6">
            <div class="flex items-center gap-3">
                <button id="mobile-menu-button" class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-600">
                    <span class="sr-only">Toggle Menu</span>
                    <i class="fa-solid fa-bars"></i>
                </button>
                <form action="#" method="get" class="hidden sm:block">
                    <label class="sr-only" for="global-search">Search</label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input
                            id="global-search"
                            type="search"
                            name="search"
                            placeholder="Search orders, products..."
                            class="w-72 rounded-2xl border border-slate-200 pl-10 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200"
                        >
                    </div>
                </form>
            </div>
            <div class="flex items-center gap-4">
                <button class="relative p-2 text-slate-500 hover:text-slate-900">
                    <span class="sr-only">Notifications</span>
                    <i class="fa-regular fa-bell text-lg"></i>
                    <?php if ($pendingOrdersBadgeCount > 0): ?>
                        <span class="absolute -top-1 -right-0 bg-rose-500 text-white text-[10px] font-semibold rounded-full px-1.5">
                            <?php echo $pendingOrdersBadgeCount > 99 ? '99+' : (int)$pendingOrdersBadgeCount; ?>
                        </span>
                    <?php endif; ?>
                </button>
                <div class="relative">
                    <button
                        id="profile-menu-button"
                        type="button"
                        class="flex items-center gap-3 rounded-full border border-slate-200 py-1 pl-1 pr-3 bg-white hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-300"
                        aria-haspopup="true"
                        aria-expanded="false"
                    >
                        <?php if ($hasAvatar): ?>
                            <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="<?php echo htmlspecialchars($adminName); ?>" class="h-9 w-9 rounded-full object-cover">
                        <?php else: ?>
                            <span class="h-9 w-9 rounded-full bg-indigo-100 text-indigo-700 font-semibold flex items-center justify-center">
                                <?php echo htmlspecialchars($adminInitials); ?>
                            </span>
                        <?php endif; ?>
                        <span class="hidden md:block text-sm font-medium text-slate-700"><?php echo htmlspecialchars($adminName); ?></span>
                        <i class="fa-solid fa-chevron-down text-xs text-slate-400 md:block hidden"></i>
                    </button>
                    <div id="profile-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-white border border-slate-100 rounded-xl shadow-lg overflow-hidden z-30">
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-xs text-slate-500 uppercase tracking-wide">Signed in as</p>
                            <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($adminName); ?></p>
                            <?php if (!empty($adminUser['email'])): ?>
                                <p class="text-xs text-slate-500 truncate"><?php echo htmlspecialchars($adminUser['email']); ?></p>
                            <?php endif; ?>
                        </div>
                        <a href="settings.php" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">Account Settings</a>
                        <a href="logout.php" class="block px-4 py-2 text-sm text-rose-600 hover:bg-rose-50">Sign out</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 relative overflow-y-auto overflow-x-hidden focus:outline-none pb-24 md:pb-10">
            <div class="px-3 py-4 md:px-6 md:py-6 w-full max-w-full">
