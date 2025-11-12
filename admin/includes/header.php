<?php
// এটি নিশ্চিত করে যে ফাইলটি সঠিক ডিরেক্টরি থেকে লোড হচ্ছে
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';

// অ্যাডমিন লগইন করা না থাকলে লগইন পেজে রিডাইরেক্ট করে দেওয়া হবে
baby_katha_require_admin();

// Get the current logged-in admin's information.
$adminUser = baby_katha_current_admin();
$projectName = trim((string)(defined('PROJECT_NAME') ? PROJECT_NAME : APP_NAME));
if ($projectName === '') {
    $projectName = APP_NAME;
}
$brandInitialSource = $projectName !== '' ? $projectName : 'L';
if (function_exists('mb_substr')) {
    $brandInitialSource = mb_substr($brandInitialSource, 0, 1, 'UTF-8');
} else {
    $brandInitialSource = substr($brandInitialSource, 0, 1);
}
$projectInitial = function_exists('mb_strtoupper')
    ? mb_strtoupper($brandInitialSource, 'UTF-8')
    : strtoupper($brandInitialSource);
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

// --- NEW: Avatar Logic ---
// Define the path to your default avatar image (make sure this file exists)
$defaultAvatarUrl = rtrim(BASE_URL, '/') . '/admin/assets/img/default-avatar.png'; 
// Use the admin's avatar_url if it exists, otherwise use the default
$avatarUrl = !empty($adminUser['avatar_url']) ? $adminUser['avatar_url'] : $defaultAvatarUrl;
// --- End New Logic ---


// সেশন থেকে ফ্ল্যাশ মেসেজ (যেমন: সফল লগইন বার্তা) পুনরুদ্ধার করা হচ্ছে
$authMessage = baby_katha_get_flash('auth_success');
$currentAdminScript = basename($_SERVER['PHP_SELF'] ?? '');
$navActiveClasses = 'flex items-center px-4 py-2 rounded-lg bg-gray-100 text-gray-700 transition duration-200';
$navInactiveClasses = 'flex items-center px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-700 transition duration-200';
$mobileActiveClasses = 'inline-flex flex-col items-center justify-center text-center px-2 text-indigo-600';
$mobileInactiveClasses = 'inline-flex flex-col items-center justify-center text-center px-2 text-gray-500 hover:text-indigo-600';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($projectName); ?> Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oswald:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Tom Select CSS & JS for advanced select inputs -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>    
   
   <script>
        // Tailwind CSS কাস্টম কনফিগারেশন
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui'],
                        oswald: ['Oswald', 'sans-serif'],
                    },
                },
            },
        };
    </script>
</head>
<body class="bg-gray-50 font-sans">
    <div class="flex h-screen overflow-hidden">
        <!-- সাইডবার শুরু -->
        <aside id="mobile-sidebar" class="fixed inset-y-0 left-0 z-30 w-64 bg-white border-r transform -translate-x-full transition-transform duration-300 ease-in-out md:relative md:translate-x-0 md:flex md:flex-shrink-0">
            <div class="flex flex-col w-full">
                <div class="flex items-center justify-center h-16 flex-shrink-0 bg-white shadow-md">
                    <div class="flex items-center gap-3">
                        <?php if ($hasBrandLogo): ?>
                            <img src="<?php echo htmlspecialchars($brandLogoUrl); ?>" alt="<?php echo htmlspecialchars($projectName); ?>" class="h-10 w-auto object-contain">
                        <?php else: ?>
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 font-semibold">
                                <?php echo htmlspecialchars($projectInitial); ?>
                            </div>
                        <?php endif; ?>
                        <span class="text-2xl font-bold text-gray-800 font-oswald"><?php echo htmlspecialchars($projectName); ?></span>
                    </div>
                </div>
                <div class="flex flex-col flex-grow overflow-y-auto">
                    <nav class="flex-1 px-2 py-4 space-y-1">
                        <a href="index.php" class="<?php echo $currentAdminScript === 'index.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-tachometer-alt w-6 text-center mr-3"></i>
                            Dashboard
                        </a>
                        <a href="orders.php" class="<?php echo $currentAdminScript === 'orders.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-shopping-cart w-6 text-center mr-3"></i>
                            Orders
                        </a>
                        <a href="products.php" class="<?php echo $currentAdminScript === 'products.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-box w-6 text-center mr-3"></i>
                            Products
                        </a>
                        <a href="media.php" class="<?php echo $currentAdminScript === 'media.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-photo-film w-6 text-center mr-3"></i>
                            Media Library
                        </a>

                        <a href="currire.php" class="<?php echo $currentAdminScript === 'currire.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-truck w-6 text-center mr-3"></i>
                            Currire
                        </a>

                        <a href="checkout_settings.php" class="<?php echo $currentAdminScript === 'checkout_settings.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-dolly-flatbed w-6 text-center mr-3"></i>
                            Checkout Settings
                        </a>
                        <a href="settings.php" class="<?php echo $currentAdminScript === 'settings.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-user-cog w-6 text-center mr-3"></i>
                            Admin Settings
                        </a>
                        <a href="landing_pages.php" class="<?php echo $currentAdminScript === 'landing_pages.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                        <i class="fas fa-file-alt w-6 text-center mr-3"></i>
                            Landing Pages
                        </a>
                        <a href="api_tracking.php" class="<?php echo $currentAdminScript === 'api_tracking.php' ? $navActiveClasses : $navInactiveClasses; ?>">
                            <i class="fas fa-satellite-dish w-6 text-center mr-3"></i>
                            Api &amp; Tracking
                        </a>
                        <a href="#" class="flex items-center px-4 py-2 text-gray-600 hover:bg-gray-100 hover:text-gray-700 rounded-lg transition duration-200">
                            <i class="fas fa-shield-alt w-6 text-center mr-3"></i>
                            Fraud Check
                        </a>
                        <a href="logout.php" class="flex items-center px-4 py-2 text-gray-600 hover:bg-red-100 hover:text-red-700 rounded-lg transition duration-200">
                             <i class="fas fa-sign-out-alt w-6 text-center mr-3"></i>
                            Logout
                        </a>
                    </nav>
                </div>
            </div>
        </aside>
        <!-- সাইডবার শেষ -->

        <!-- মোবাইল ভিউতে সাইডবারের জন্য ওভারলে -->
        <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-20 hidden md:hidden"></div>

        <div class="flex flex-col flex-1 w-0 overflow-hidden">
            <!-- টপ বার শুরু -->
            <header class="relative z-10 flex-shrink-0 flex h-16 bg-white border-b border-gray-200">
                <!-- মোবাইল মেনু বাটন -->
                <button id="mobile-menu-button" class="px-4 border-r border-gray-200 text-gray-500 focus:outline-none md:hidden">
                    <span class="sr-only">Open sidebar</span>
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div class="flex-1 px-4 flex justify-between">
                    <div class="flex-1 flex">
                        <form class="w-full flex md:ml-0" action="#" method="GET">
                            <label for="search-field" class="sr-only">Search</label>
                            <div class="relative w-full text-gray-400 focus-within:text-gray-600">
                                <div class="absolute inset-y-0 left-0 flex items-center pointer-events-none pl-2">
                                    <i class="fas fa-search"></i>
                                </div>
                                <input id="search-field" class="block w-full h-full pl-10 pr-3 py-2 border-transparent text-gray-900 placeholder-gray-500 focus:outline-none sm:text-sm" placeholder="Search orders, products..." type="search" name="search">
                            </div>
                        </form>
                    </div>
                    <div class="ml-4 flex items-center md:ml-6">
                        <button class="relative bg-white p-1 rounded-full text-gray-400 hover:text-gray-500 focus:outline-none">
                            <span class="sr-only">View notifications</span>
                            <i class="far fa-bell text-xl"></i>
                            <span class="absolute top-1 right-1 block h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-white"></span>
                        </button>

                        <!-- প্রোফাইল ড্রপডাউন -->
                        <div class="ml-3 relative">
                            <button
                                id="profile-menu-button"
                                type="button"
                                class="max-w-xs bg-white flex items-center text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                aria-haspopup="true"
                                aria-expanded="false"
                            >
                                <span class="sr-only">Open user menu</span>
                                <!-- MODIFIED: Dynamically set the avatar image source -->
                                <img class="h-8 w-8 rounded-full object-cover bg-gray-200" 
                                     src="<?php echo htmlspecialchars($avatarUrl); ?>" 
                                     alt="<?php echo htmlspecialchars($adminUser['name'] ?? 'Admin'); ?>">
                            </button>
                            <div
                                id="profile-dropdown"
                                class="hidden absolute right-0 mt-2 w-52 origin-top-right bg-white border border-gray-200 rounded-lg shadow-lg py-1"
                                role="menu"
                                aria-labelledby="profile-menu-button"
                            >
                                <div class="px-4 py-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 uppercase tracking-wide">Signed in as</p>
                                    <p class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($adminUser['name'] ?? 'Admin'); ?></p>
                                    <?php if (!empty($adminUser['email'])): ?>
                                        <p class="text-xs text-gray-500 truncate"><?php echo htmlspecialchars($adminUser['email']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <a href="settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">
                                    Account Settings
                                </a>
                                <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50" role="menuitem">
                                    Sign out
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <!-- টপ বার শেষ -->
            
            <!-- মূল কন্টেন্ট এখানে শুরু হবে -->
            <main class="flex-1 relative overflow-y-auto overflow-x-hidden focus:outline-none pb-20 md:pb-6">
                <div class="px-3 py-4 md:px-6 md:py-6 w-full max-w-full">
