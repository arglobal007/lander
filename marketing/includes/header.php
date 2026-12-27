<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$marketingUser = marketing_require_auth();
$pageTitle = $pageTitle ?? 'Marketing Command Center';
$mktTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$mktBrand = 'BebshaBD';
if ($mktTenantId > 0 && function_exists('baby_katha_general_settings')) {
    $siteBrand = trim((string)(baby_katha_general_settings($mktTenantId)['site_name'] ?? ''));
    if ($siteBrand !== '' && stripos($siteBrand, 'khajura') === false) {
        $mktBrand = $siteBrand;
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> | <?php echo htmlspecialchars($mktBrand); ?> Growth Suite</title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
    <?php require_once __DIR__ . '/../../includes/components/pwa_meta.php'; ?>
    
    <!-- Compiled Static Production Tailwind CSS & Fonts -->
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css?v=<?= (string)(file_exists(__DIR__ . '/../../assets/css/tailwind.prod.css') ? filemtime(__DIR__ . '/../../assets/css/tailwind.prod.css') : time()) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Plus Jakarta Sans', 'Hind Siliguri', sans-serif; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #ea580c; border-radius: 4px; }
        .gradient-brand { background: linear-gradient(135deg, #f97316 0%, #ea580c 50%, #c2410c 100%); }
    </style>
</head>
<body class="h-full text-slate-100 bg-slate-950 flex flex-col md:flex-row antialiased selection:bg-orange-500 selection:text-white">

<!-- Include Sidebar Nav -->
<?php require_once __DIR__ . '/nav.php'; ?>

<!-- Main Content Area -->
<div class="flex-1 flex flex-col min-w-0 min-h-screen overflow-y-auto">
    <!-- Top Action Navbar -->
    <header class="h-16 bg-slate-900/90 backdrop-blur border-b border-slate-800 px-4 md:px-8 flex items-center justify-between gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-3 min-w-0">
            <button id="mobileMenuBtn" class="md:hidden text-slate-400 hover:text-white p-2 text-lg shrink-0" aria-label="Open Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="flex items-center gap-2 min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-400 text-xs font-bold tracking-wide shrink-0 whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse"></span>
                    LIVE MARKETING
                </span>
                <h1 class="text-sm md:text-base font-bold text-white hidden sm:block truncate">
                    <?php echo htmlspecialchars($pageTitle); ?>
                </h1>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="../" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-store text-orange-400"></i>
                <span class="hidden sm:inline">Storefront</span>
            </a>
            <?php if (($marketingUser['role'] ?? '') === 'admin'): ?>
                <a href="../admin/" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-gauge-high text-blue-400"></i>
                    <span class="hidden sm:inline">Admin Hub</span>
                </a>
            <?php endif; ?>

            <div class="flex items-center gap-2 pl-2 border-l border-slate-800">
                <div class="w-8 h-8 rounded-full gradient-brand flex items-center justify-center font-bold text-xs text-white shadow-sm">
                    <?php echo strtoupper(substr($marketingUser['name'] ?? 'M', 0, 1)); ?>
                </div>
                <div class="hidden lg:block text-left text-xs leading-tight">
                    <div class="font-bold text-white"><?php echo htmlspecialchars($marketingUser['name'] ?? 'Marketer'); ?></div>
                    <div class="text-[10px] text-orange-400 font-semibold"><?php echo htmlspecialchars($marketingUser['badge'] ?? 'Growth Pro'); ?></div>
                </div>
                <a href="logout.php" title="লগআউট" class="text-slate-400 hover:text-red-400 p-2 text-xs transition">
                    <i class="fa-solid fa-power-off"></i>
                </a>
            </div>
        </div>
    </header>
